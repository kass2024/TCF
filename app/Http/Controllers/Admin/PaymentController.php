<?php

namespace App\Http\Controllers\Admin;

use App\Models\Enrollment;
use App\Models\PaymentSetting;
use App\Models\Plan;
use App\Models\User;
use App\Services\Payments\DodoClient;
use App\Services\Payments\MopayClient;
use App\Services\Payments\PaymentReconciler;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentController
{
    private const SUCCESS_SQL = "('paid','partially_refunded','refunded')";

    private const ACTIVE_SQL = "('paid','partially_refunded')";

    public function index(Request $request): View
    {
        $periods = [7 => '7 jours', 30 => '30 jours', 90 => '90 jours', 365 => '12 mois'];
        $period = (int) $request->integer('period', 30);
        if (! array_key_exists($period, $periods)) {
            $period = 30;
        }

        $base = Enrollment::whereNotNull('payment_provider');
        $currencyCodes = (clone $base)
            ->selectRaw('LOWER(COALESCE(payment_currency, currency)) as currency_code')
            ->distinct()
            ->pluck('currency_code')
            ->filter()
            ->map(fn ($code) => strtolower((string) $code))
            ->unique()
            ->sort()
            ->values();
        if ($currencyCodes->isEmpty()) {
            $currencyCodes = collect(['cad']);
        }

        $requestedCurrency = strtolower((string) $request->query('currency', ''));
        $defaultCurrency = (string) ((clone $base)
            ->selectRaw('LOWER(COALESCE(payment_currency, currency)) as currency_code, COUNT(*) as total')
            ->groupByRaw('LOWER(COALESCE(payment_currency, currency))')
            ->orderByDesc('total')
            ->orderBy('currency_code')
            ->value('currency_code') ?? 'cad');
        $currency = in_array($requestedCurrency, $currencyCodes->all(), true)
            ? $requestedCurrency
            : (in_array($defaultCurrency, $currencyCodes->all(), true) ? $defaultCurrency : $currencyCodes->first());

        $today = today();
        $start = $today->copy()->subDays($period - 1)->startOfDay();
        $end = $today->copy()->endOfDay();
        $previousEnd = $start->copy()->subSecond();
        $previousStart = $previousEnd->copy()->subDays($period - 1)->startOfDay();

        $metrics = $this->aggregatePayments($start->toDateTimeString(), $end->toDateTimeString(), $currency);
        $previous = $this->aggregatePayments($previousStart->toDateTimeString(), $previousEnd->toDateTimeString(), $currency);

        $netChange = $previous['net'] > 0
            ? round(($metrics['net'] - $previous['net']) * 100 / $previous['net'], 1)
            : null;
        $netIsNew = $previous['net'] === 0 && $metrics['net'] > 0;

        $statusMeta = [
            'paid' => ['label' => 'Payé', 'color' => '#059669'],
            'partially_refunded' => ['label' => 'Remboursé en partie', 'color' => '#d97706'],
            'pending' => ['label' => 'En attente', 'color' => '#0ea5e9'],
            'failed' => ['label' => 'Échoué', 'color' => '#dc2626'],
            'cancelled' => ['label' => 'Annulé', 'color' => '#94a3b8'],
            'refunded' => ['label' => 'Remboursé', 'color' => '#7c3aed'],
        ];
        $statusCounts = [
            'paid' => $metrics['paid'],
            'partially_refunded' => $metrics['partially_refunded'],
            'pending' => $metrics['pending'],
            'failed' => $metrics['failed'],
            'cancelled' => $metrics['cancelled'],
            'refunded' => $metrics['refunded_count'],
        ];
        $statusBreakdown = collect($statusMeta)->map(function (array $meta, string $key) use ($statusCounts, $metrics): array {
            $count = (int) ($statusCounts[$key] ?? 0);

            return [
                'key' => $key,
                'label' => Enrollment::PAYMENT_STATUSES[$key] ?? $meta['label'],
                'color' => $meta['color'],
                'count' => $count,
                'percent' => $metrics['total'] > 0 ? round($count * 100 / $metrics['total'], 1) : 0.0,
            ];
        })->values();

        $currencyTotals = (clone $base)
            ->whereRaw('COALESCE(paid_at, created_at) BETWEEN ? AND ?', [$start->toDateTimeString(), $end->toDateTimeString()])
            ->selectRaw('LOWER(COALESCE(payment_currency, currency)) as currency_code')
            ->selectRaw('COUNT(*) as total_count')
            ->selectRaw('SUM(CASE WHEN payment_status IN '.self::SUCCESS_SQL.' THEN 1 ELSE 0 END) as successful')
            ->selectRaw('SUM(CASE WHEN paid_at IS NOT NULL AND payment_status IN '.self::SUCCESS_SQL.' THEN COALESCE(payment_amount_minor, amount_cents) ELSE 0 END) as gross')
            ->selectRaw('SUM(CASE WHEN paid_at IS NOT NULL AND payment_status IN '.self::SUCCESS_SQL.' THEN COALESCE(refunded_amount_minor, 0) ELSE 0 END) as refunded')
            ->groupByRaw('LOWER(COALESCE(payment_currency, currency))')
            ->get()
            ->map(function ($row): array {
                $gross = (int) $row->gross;
                $refunded = (int) $row->refunded;

                return [
                    'code' => strtolower((string) $row->currency_code),
                    'total' => (int) $row->total_count,
                    'successful' => (int) $row->successful,
                    'gross' => $gross,
                    'refunded' => $refunded,
                    'net' => $gross - $refunded,
                ];
            })
            ->sortBy('code')
            ->values();

        $daily = $this->dailyRevenue($start, $end, $currency);
        $chart = $this->buildTrendChart($daily, $currency);

        $providerMeta = [
            'dodo' => ['label' => 'Dodo Payments', 'color' => '#0ea5e9'],
            'stripe' => ['label' => 'Carte bancaire', 'color' => '#6366f1'],
            'mopay' => ['label' => 'MoPay', 'color' => '#f59e0b'],
            'promo' => ['label' => 'Code promo', 'color' => '#10b981'],
        ];
        $providerRows = (clone $base)
            ->whereRaw('COALESCE(paid_at, created_at) BETWEEN ? AND ?', [$start->toDateTimeString(), $end->toDateTimeString()])
            ->whereRaw('LOWER(COALESCE(payment_currency, currency)) = ?', [$currency])
            ->selectRaw('payment_provider as provider, COUNT(*) as total_count')
            ->selectRaw('SUM(CASE WHEN paid_at IS NOT NULL AND payment_status IN '.self::SUCCESS_SQL.' THEN COALESCE(payment_amount_minor, amount_cents) ELSE 0 END) as gross')
            ->selectRaw('SUM(CASE WHEN paid_at IS NOT NULL AND payment_status IN '.self::SUCCESS_SQL.' THEN COALESCE(refunded_amount_minor, 0) ELSE 0 END) as refunded')
            ->groupBy('payment_provider')
            ->get();
        $providers = $providerRows->map(function ($row) use ($providerMeta): array {
            $provider = (string) $row->provider;
            $meta = $providerMeta[$provider] ?? ['label' => 'Autre', 'color' => '#64748b'];
            $gross = (int) $row->gross;
            $refunded = (int) $row->refunded;
            $net = $gross - $refunded;

            return [
                'provider' => $provider,
                'label' => $meta['label'],
                'color' => $meta['color'],
                'count' => (int) $row->total_count,
                'gross' => $gross,
                'refunded' => $refunded,
                'net' => $net,
                'weight' => $gross > 0 ? $gross : (int) $row->total_count,
            ];
        })->sortByDesc('weight')->values();

        $providerWeight = (int) $providers->sum('weight');
        $providerCircumference = 2 * M_PI * 62;
        $offset = 0.0;
        $providers = $providers->map(function (array $provider) use ($providerWeight, $providerCircumference, &$offset): array {
            $fraction = $providerWeight > 0 ? $provider['weight'] / $providerWeight : 0;
            $length = $fraction * $providerCircumference;
            $gap = min(2.5, $length * 0.06);
            $dash = max(0, $length - $gap);
            $provider['percent'] = round($fraction * 100, 1);
            $provider['dash'] = round($dash, 2);
            $provider['gap'] = round($providerCircumference - $dash, 2);
            $provider['offset'] = round(-$offset, 2);
            $offset += $length;

            return $provider;
        });
        $providerSegments = $providers->map(fn (array $provider): array => [
            'color' => $provider['color'],
            'dash' => $provider['dash'],
            'gap' => $provider['gap'],
            'offset' => $provider['offset'],
            'label' => $provider['label'],
            'percent' => $provider['percent'],
        ])->all();
        $providerTotalNet = (int) $providers->sum('net');
        $providerCount = (int) $providers->sum('count');

        $planRows = (clone $base)
            ->whereRaw('COALESCE(paid_at, created_at) BETWEEN ? AND ?', [$start->toDateTimeString(), $end->toDateTimeString()])
            ->whereRaw('LOWER(COALESCE(payment_currency, currency)) = ?', [$currency])
            ->selectRaw('plan_id, COUNT(*) as total_count')
            ->selectRaw('SUM(CASE WHEN paid_at IS NOT NULL AND payment_status IN '.self::SUCCESS_SQL.' THEN COALESCE(payment_amount_minor, amount_cents) ELSE 0 END) as gross')
            ->selectRaw('SUM(CASE WHEN paid_at IS NOT NULL AND payment_status IN '.self::SUCCESS_SQL.' THEN COALESCE(refunded_amount_minor, 0) ELSE 0 END) as refunded')
            ->groupBy('plan_id')
            ->get();
        $planNames = Plan::whereIn('id', $planRows->pluck('plan_id'))->pluck('name', 'id');
        $planBreakdown = $planRows->map(function ($row) use ($planNames): array {
            $gross = (int) $row->gross;
            $refunded = (int) $row->refunded;
            $net = $gross - $refunded;
            $count = (int) $row->total_count;

            return [
                'plan_id' => (int) $row->plan_id,
                'name' => (string) ($planNames[$row->plan_id] ?? 'Forfait supprimé'),
                'count' => $count,
                'net' => $net,
                'weight' => $net > 0 ? $net : $count,
            ];
        })->sortByDesc('weight')->values();
        $planWeight = (int) $planBreakdown->sum('weight');
        $planBreakdown = $planBreakdown->take(6)->map(function (array $plan) use ($planWeight): array {
            $plan['percent'] = $planWeight > 0 ? round($plan['weight'] * 100 / $planWeight, 1) : 0.0;
            $plan['bar'] = $planWeight > 0 ? max(3, (int) round($plan['weight'] * 100 / $planWeight)) : 0;

            return $plan;
        })->values();

        $modeMeta = [
            'live' => ['label' => 'Réel', 'color' => '#059669'],
            'test' => ['label' => 'Test', 'color' => '#0ea5e9'],
            'promo' => ['label' => 'Code promo', 'color' => '#7c3aed'],
            'legacy' => ['label' => 'Historique', 'color' => '#94a3b8'],
        ];
        $modeRows = (clone $base)
            ->whereRaw('COALESCE(paid_at, created_at) BETWEEN ? AND ?', [$start->toDateTimeString(), $end->toDateTimeString()])
            ->whereRaw('LOWER(COALESCE(payment_currency, currency)) = ?', [$currency])
            ->selectRaw("COALESCE(payment_mode, 'legacy') as mode, COUNT(*) as total_count")
            ->selectRaw('SUM(CASE WHEN paid_at IS NOT NULL AND payment_status IN '.self::SUCCESS_SQL.' THEN COALESCE(payment_amount_minor, amount_cents) ELSE 0 END) as gross')
            ->selectRaw('SUM(CASE WHEN paid_at IS NOT NULL AND payment_status IN '.self::SUCCESS_SQL.' THEN COALESCE(refunded_amount_minor, 0) ELSE 0 END) as refunded')
            ->groupByRaw("COALESCE(payment_mode, 'legacy')")
            ->get()
            ->keyBy('mode');
        $modeBreakdown = collect($modeMeta)->map(function (array $meta, string $key) use ($modeRows): ?array {
            $row = $modeRows->get($key);
            if ($row === null) {
                return null;
            }

            return [
                'key' => $key,
                'label' => $meta['label'],
                'color' => $meta['color'],
                'count' => (int) $row->total_count,
                'net' => (int) $row->gross - (int) $row->refunded,
            ];
        })->filter()->values();
        $modeTotal = max(1, (int) $modeBreakdown->sum('count'));
        $modeBreakdown = $modeBreakdown->map(function (array $mode) use ($modeTotal): array {
            $mode['percent'] = round($mode['count'] * 100 / $modeTotal, 1);

            return $mode;
        });

        $lifetimeRows = (clone $base)
            ->whereNotNull('paid_at')
            ->whereIn('payment_status', ['paid', 'partially_refunded', 'refunded'])
            ->selectRaw('LOWER(COALESCE(payment_currency, currency)) as currency_code, COUNT(*) as total_count')
            ->selectRaw('SUM(COALESCE(payment_amount_minor, amount_cents)) as gross')
            ->selectRaw('SUM(COALESCE(refunded_amount_minor, 0)) as refunded')
            ->groupByRaw('LOWER(COALESCE(payment_currency, currency))')
            ->get()
            ->keyBy(fn ($row) => strtolower((string) $row->currency_code));

        $currencyRows = (clone $base)
            ->whereRaw('COALESCE(paid_at, created_at) BETWEEN ? AND ?', [$start->toDateTimeString(), $end->toDateTimeString()])
            ->selectRaw('LOWER(COALESCE(payment_currency, currency)) as currency_code, COUNT(*) as total_count')
            ->selectRaw('SUM(CASE WHEN paid_at IS NOT NULL AND payment_status IN '.self::SUCCESS_SQL.' THEN COALESCE(payment_amount_minor, amount_cents) ELSE 0 END) as gross')
            ->selectRaw('SUM(CASE WHEN paid_at IS NOT NULL AND payment_status IN '.self::SUCCESS_SQL.' THEN COALESCE(refunded_amount_minor, 0) ELSE 0 END) as refunded')
            ->groupByRaw('LOWER(COALESCE(payment_currency, currency))')
            ->get()
            ->map(function ($row) use ($lifetimeRows): array {
                $code = strtolower((string) $row->currency_code);
                $lifetime = $lifetimeRows->get($code);

                return [
                    'code' => $code,
                    'count' => (int) $row->total_count,
                    'net' => (int) $row->gross - (int) $row->refunded,
                    'lifetime_net' => $lifetime ? (int) $lifetime->gross - (int) $lifetime->refunded : 0,
                    'lifetime_count' => $lifetime ? (int) $lifetime->total_count : 0,
                ];
            })
            ->sortByDesc('count')
            ->values();

        $topCustomerRows = (clone $base)
            ->whereRaw('COALESCE(paid_at, created_at) BETWEEN ? AND ?', [$start->toDateTimeString(), $end->toDateTimeString()])
            ->whereRaw('LOWER(COALESCE(payment_currency, currency)) = ?', [$currency])
            ->whereNotNull('paid_at')
            ->whereIn('payment_status', ['paid', 'partially_refunded', 'refunded'])
            ->selectRaw('user_id, COUNT(*) as payments_count')
            ->selectRaw('SUM(COALESCE(payment_amount_minor, amount_cents)) as gross')
            ->selectRaw('SUM(COALESCE(refunded_amount_minor, 0)) as refunded')
            ->selectRaw('MAX(paid_at) as last_paid_at')
            ->groupBy('user_id')
            ->orderByDesc('gross')
            ->limit(5)
            ->get();
        $topUsers = User::whereIn('id', $topCustomerRows->pluck('user_id'))->get()->keyBy('id');
        $topCustomers = $topCustomerRows->map(function ($row) use ($topUsers): array {
            $user = $topUsers->get($row->user_id);

            return [
                'name' => $user?->name ?? 'Compte supprimé',
                'email' => $user?->email,
                'count' => (int) $row->payments_count,
                'net' => (int) $row->gross - (int) $row->refunded,
                'last_paid_at' => $row->last_paid_at ? Carbon::parse($row->last_paid_at) : null,
            ];
        })->values();

        $recentPayments = Enrollment::whereNotNull('payment_provider')
            ->with(['user', 'plan'])
            ->latest()
            ->limit(6)
            ->get();

        return view('admin.payments', [
            'title' => 'Paiements',
            'periods' => $periods,
            'period' => $period,
            'periodLabel' => $periods[$period],
            'currencies' => $currencyCodes,
            'currency' => $currency,
            'metrics' => $metrics,
            'currencyTotals' => $currencyTotals,
            'previous' => $previous,
            'netChange' => $netChange,
            'netIsNew' => $netIsNew,
            'statusBreakdown' => $statusBreakdown,
            'chart' => $chart,
            'trend' => $chart['stats'],
            'providers' => $providers,
            'providerSegments' => $providerSegments,
            'providerTotalNet' => $providerTotalNet,
            'providerCount' => $providerCount,
            'providerCircumference' => $providerCircumference,
            'planBreakdown' => $planBreakdown,
            'modeBreakdown' => $modeBreakdown,
            'currencyRows' => $currencyRows,
            'topCustomers' => $topCustomers,
            'recentPayments' => $recentPayments,
        ]);
    }

    public function transactions(Request $request): View
    {
        $provider = $request->string('provider')->toString();
        $status = $request->string('status')->toString();
        $mode = $request->string('mode')->toString();
        $search = $request->string('q')->trim()->limit(100, '')->toString();
        $payments = Enrollment::whereNotNull('payment_provider')
            ->with(['user', 'plan'])->withCount('attempts')->latest()
            ->when(in_array($provider, ['dodo', 'stripe', 'mopay', 'promo'], true), fn ($query) => $query->where('payment_provider', $provider))
            ->when(array_key_exists($status, Enrollment::PAYMENT_STATUSES), fn ($query) => $query->where('payment_status', $status))
            ->when(in_array($mode, ['test', 'live'], true), fn ($query) => $query->where('payment_mode', $mode))
            ->when($search !== '', fn ($query) => $query->where(function ($matches) use ($search): void {
                $search = '%'.$search.'%';
                $matches->where('provider_reference', 'like', $search)
                    ->orWhere('dodo_checkout_session_id', 'like', $search)
                    ->orWhere('stripe_checkout_session_id', 'like', $search)
                    ->orWhere('stripe_payment_intent_id', 'like', $search)
                    ->orWhereHas('user', fn ($user) => $user->where('email', 'like', $search)->orWhere('name', 'like', $search));
            }));

        return view('admin.payments-transactions', [
            'title' => 'Paiements · Transactions',
            'payments' => $payments->paginate(25)->withQueryString(),
            'provider' => $provider,
            'status' => $status,
            'mode' => $mode,
            'search' => $search,
        ]);
    }

    public function settings(DodoClient $dodo, MopayClient $mopay): View
    {
        return view('admin.settings', [
            'title' => 'Réglages',
            'dodoEnabled' => (bool) config('services.dodo.enabled', false),
            'dodoMode' => $dodo->paymentMode(),
            'dodoWebhook' => $dodo->webhookConfigured(),
            'dodoReady' => $dodo->isConfigured(),
            'mopayReady' => $mopay->configured(),
            'mopaySettings' => PaymentSetting::find(PaymentSetting::CURRENT),
            'mopayHasCredential' => $mopay->hasCredential(),
        ]);
    }

    public function updateMopayReceiver(Request $request): RedirectResponse
    {
        $data = $request->validate(['mopay_receiver' => ['required', 'string', 'max:30']]);
        $receiver = MopayClient::normalizeMsisdn($data['mopay_receiver']);
        if ($receiver === null) {
            throw ValidationException::withMessages(['mopay_receiver' => 'Saisissez un numéro Mobile Money du Rwanda valide.']);
        }

        PaymentSetting::updateOrCreate(
            ['id' => PaymentSetting::CURRENT],
            ['mopay_receiver' => $receiver, 'updated_by' => $request->user()->id],
        );

        return redirect(route('admin.settings').'#mopay-settings')->with('status', 'Numéro de réception MoPay enregistré.');
    }

    public function refresh(Enrollment $enrollment, PaymentReconciler $payments): RedirectResponse
    {
        abort_unless($enrollment->payment_provider !== null, 404);
        $payment = $payments->refresh($enrollment);
        $label = Enrollment::PAYMENT_STATUSES[$payment->payment_status] ?? 'À vérifier';

        return back()->with('status', 'Statut du paiement : '.$label.'.');
    }

    private function aggregatePayments(string $start, string $end, string $currency): array
    {
        $row = Enrollment::whereNotNull('payment_provider')
            ->whereRaw('COALESCE(paid_at, created_at) BETWEEN ? AND ?', [$start, $end])
            ->whereRaw('LOWER(COALESCE(payment_currency, currency)) = ?', [$currency])
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN payment_status IN '.self::SUCCESS_SQL.' THEN 1 ELSE 0 END) as successful')
            ->selectRaw('SUM(CASE WHEN payment_status IN '.self::ACTIVE_SQL.' THEN 1 ELSE 0 END) as active_paid')
            ->selectRaw("SUM(CASE WHEN payment_status = 'paid' THEN 1 ELSE 0 END) as paid")
            ->selectRaw("SUM(CASE WHEN payment_status = 'partially_refunded' THEN 1 ELSE 0 END) as partially_refunded")
            ->selectRaw("SUM(CASE WHEN payment_status = 'pending' THEN 1 ELSE 0 END) as pending")
            ->selectRaw("SUM(CASE WHEN payment_status = 'failed' THEN 1 ELSE 0 END) as failed")
            ->selectRaw("SUM(CASE WHEN payment_status = 'cancelled' THEN 1 ELSE 0 END) as cancelled")
            ->selectRaw("SUM(CASE WHEN payment_status = 'refunded' THEN 1 ELSE 0 END) as refunded_count")
            ->selectRaw('COUNT(DISTINCT CASE WHEN payment_status IN '.self::SUCCESS_SQL.' THEN user_id END) as payers')
            ->selectRaw('SUM(CASE WHEN paid_at IS NOT NULL AND payment_status IN '.self::SUCCESS_SQL.' THEN COALESCE(payment_amount_minor, amount_cents) ELSE 0 END) as gross')
            ->selectRaw('SUM(CASE WHEN paid_at IS NOT NULL AND payment_status IN '.self::SUCCESS_SQL.' THEN COALESCE(refunded_amount_minor, 0) ELSE 0 END) as refunded')
            ->selectRaw('MAX(CASE WHEN paid_at IS NOT NULL AND payment_status IN '.self::SUCCESS_SQL.' THEN COALESCE(payment_amount_minor, amount_cents) ELSE NULL END) as max_paid')
            ->first();

        $total = (int) ($row->total ?? 0);
        $successful = (int) ($row->successful ?? 0);
        $gross = (int) ($row->gross ?? 0);
        $refunded = (int) ($row->refunded ?? 0);

        return [
            'total' => $total,
            'successful' => $successful,
            'active_paid' => (int) ($row->active_paid ?? 0),
            'paid' => (int) ($row->paid ?? 0),
            'partially_refunded' => (int) ($row->partially_refunded ?? 0),
            'pending' => (int) ($row->pending ?? 0),
            'failed' => (int) ($row->failed ?? 0),
            'cancelled' => (int) ($row->cancelled ?? 0),
            'refunded_count' => (int) ($row->refunded_count ?? 0),
            'payers' => (int) ($row->payers ?? 0),
            'gross' => $gross,
            'refunded' => $refunded,
            'net' => $gross - $refunded,
            'max_paid' => (int) ($row->max_paid ?? 0),
            'aov' => $successful > 0 ? (int) round($gross / $successful) : 0,
            'success_rate' => $total > 0 ? round($successful * 100 / $total, 1) : 0.0,
            'refund_rate' => $gross > 0 ? round($refunded * 100 / $gross, 1) : 0.0,
        ];
    }

    private function dailyRevenue(Carbon $start, Carbon $end, string $currency): array
    {
        $rows = Enrollment::whereNotNull('payment_provider')
            ->whereNotNull('paid_at')
            ->whereIn('payment_status', ['paid', 'partially_refunded', 'refunded'])
            ->whereBetween('paid_at', [$start->toDateTimeString(), $end->toDateTimeString()])
            ->whereRaw('LOWER(COALESCE(payment_currency, currency)) = ?', [$currency])
            ->selectRaw('DATE(paid_at) as day')
            ->selectRaw('SUM(COALESCE(payment_amount_minor, amount_cents)) as gross')
            ->selectRaw('SUM(COALESCE(refunded_amount_minor, 0)) as refunded')
            ->selectRaw('COUNT(*) as payments')
            ->groupByRaw('DATE(paid_at)')
            ->get()
            ->keyBy(fn ($row) => substr((string) $row->day, 0, 10));

        $daily = [];
        $cursor = $start->copy();
        $days = (int) $start->diffInDays($end) + 1;
        for ($i = 0; $i < $days; $i++) {
            $key = $cursor->toDateString();
            $row = $rows->get($key);
            $gross = (int) ($row->gross ?? 0);
            $refunded = (int) ($row->refunded ?? 0);

            $daily[] = [
                'date' => $key,
                'label' => $days <= 31 ? $cursor->format('d/m') : $cursor->translatedFormat('j M'),
                'value' => $gross - $refunded,
                'count' => (int) ($row->payments ?? 0),
            ];
            $cursor->addDay();
        }

        return $daily;
    }

    private function buildTrendChart(array $daily, string $currency): array
    {
        $width = 720;
        $height = 252;
        $left = 58;
        $right = 14;
        $top = 16;
        $bottom = 34;
        $plotW = $width - $left - $right;
        $plotH = $height - $top - $bottom;

        $count = count($daily);
        $values = array_map(fn (array $day) => max(0, (int) $day['value']), $daily);
        $max = max(1, ...$values);
        [$step, $yMax] = $this->niceScale($max);

        $points = [];
        foreach ($daily as $index => $day) {
            $value = max(0, (int) $day['value']);
            $x = $count <= 1 ? $left + $plotW / 2 : $left + ($index * $plotW / ($count - 1));
            $y = $top + $plotH - ($value / $yMax) * $plotH;
            $date = Carbon::parse($day['date']);
            $tooltip = $date->translatedFormat('j M Y').' · '.Enrollment::formatMoney($value, $currency);
            if ($day['count'] > 0) {
                $tooltip .= ' · '.$day['count'].' paiement'.($day['count'] > 1 ? 's' : '');
            }

            $points[] = [
                'x' => round($x, 2),
                'y' => round($y, 2),
                'value' => $value,
                'count' => (int) $day['count'],
                'tooltip' => $tooltip,
            ];
        }

        $line = '';
        foreach ($points as $index => $point) {
            $line .= ($index === 0 ? 'M' : 'L').$point['x'].' '.$point['y'].' ';
        }
        $line = trim($line);
        $baseline = $top + $plotH;
        $first = $points[0];
        $last = $points[$count - 1];
        $area = $line.' L '.$last['x'].' '.$baseline.' L '.$first['x'].' '.$baseline.' Z';

        $grid = [];
        for ($i = 0; $i <= 4; $i++) {
            $grid[] = [
                'y' => round($top + ($plotH * $i / 4), 2),
                'label' => $this->compactMoney($step * (4 - $i), $currency),
            ];
        }

        $tickCount = min(6, $count);
        $tickIndexes = [];
        for ($i = 0; $i < $tickCount; $i++) {
            $tickIndexes[] = $tickCount === 1 ? 0 : (int) round($i * ($count - 1) / ($tickCount - 1));
        }
        $tickIndexes = array_values(array_unique($tickIndexes));
        $xLabels = array_map(fn (int $index): array => [
            'x' => $points[$index]['x'],
            'label' => $daily[$index]['label'],
        ], $tickIndexes);

        $total = array_sum($values);
        $bestIndex = $total > 0 ? array_search(max($values), $values, true) : null;
        $best = $bestIndex !== false && $bestIndex !== null ? [
            'label' => Carbon::parse($daily[$bestIndex]['date'])->translatedFormat('j M'),
            'value' => (int) $values[$bestIndex],
        ] : null;

        return [
            'width' => $width,
            'height' => $height,
            'line' => $line,
            'area' => $area,
            'points' => $points,
            'grid' => $grid,
            'x_labels' => $xLabels,
            'stats' => [
                'total' => $total,
                'average' => (int) round($total / max(1, $count)),
                'best' => $best,
            ],
        ];
    }

    private function niceScale(int $max): array
    {
        $raw = max(1, $max) / 4;
        $magnitude = 10 ** floor(log10($raw));
        $residual = $raw / $magnitude;
        $niceResidual = $residual <= 1 ? 1 : ($residual <= 2 ? 2 : ($residual <= 2.5 ? 2.5 : ($residual <= 5 ? 5 : 10)));
        $step = (int) max(1, ceil($niceResidual * $magnitude));

        return [$step, $step * 4];
    }

    private function compactMoney(int $minor, string $currency): string
    {
        $amount = strtoupper($currency) === 'RWF' ? $minor : $minor / 100;
        if ($amount >= 1000000) {
            return number_format($amount / 1000000, 1, ',', ' ').' M';
        }
        if ($amount >= 1000) {
            return number_format($amount / 1000, $amount >= 10000 ? 0 : 1, ',', ' ').' k';
        }
        if ($amount >= 100) {
            return number_format($amount, 0, ',', ' ');
        }

        return number_format($amount, $amount == (int) $amount ? 0 : 1, ',', ' ');
    }
}
