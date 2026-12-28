<?php

namespace App\Http\Controllers\Admin;

use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PlanController
{
    public function index(): View
    {
        return view('admin.plans.index', [
            'title' => 'Forfaits',
            'plans' => Plan::withCount([
                'enrollments as sales_count' => fn ($enrollments) => $enrollments
                    ->whereNotNull('payment_provider')->whereIn('payment_status', ['paid', 'partially_refunded']),
                'enrollments as active_count' => fn ($enrollments) => $enrollments->active(),
            ])->orderBy('sort')->orderBy('id')->get(),
            'groupLabels' => ['formations' => 'Formation', 'entrainement' => 'Entraînement et Simulateur', 'simulateur' => 'Entraînement et Simulateur'],
        ]);
    }

    public function edit(Plan $plan): View
    {
        $plan->loadCount([
            'enrollments as sales_count' => fn ($enrollments) => $enrollments
                ->whereNotNull('payment_provider')->whereIn('payment_status', ['paid', 'partially_refunded']),
            'enrollments as active_count' => fn ($enrollments) => $enrollments->active(),
        ]);

        return view('admin.plans.edit', [
            'title' => 'Modifier le forfait',
            'plan' => $plan,
            'groupLabels' => ['formations' => 'Formation', 'entrainement' => 'Entraînement et Simulateur', 'simulateur' => 'Entraînement et Simulateur'],
        ]);
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'duration_days' => ['sometimes', 'required', 'integer', 'between:0,'.Plan::MAX_DURATION_DAYS],
            'price' => ['bail', 'required', 'string', 'regex:/\A[0-9]{1,6}(?:[.,][0-9]{1,2})?\z/'],
            'description' => ['nullable', 'string', 'max:2000'],
            'features' => ['nullable'],
        ], [
            'name.required' => 'Saisissez le nom du forfait.',
            'name.string' => 'Saisissez le nom du forfait.',
            'name.max' => 'Le nom du forfait doit contenir au plus 255 caractères.',
            'duration_days.required' => 'Saisissez la durée d’accès en jours.',
            'duration_days.integer' => 'Saisissez un nombre entier de jours.',
            'duration_days.between' => 'La durée d’accès doit être comprise entre :min et :max jours.',
            'price.required' => 'Saisissez le prix du forfait.',
            'price.string' => 'Saisissez un prix au format 129,99 ou 129.99.',
            'price.regex' => 'Saisissez un prix inférieur à 1 000 000 avec au plus deux décimales.',
        ]);

        [$whole, $fraction] = array_pad(explode('.', str_replace(',', '.', $data['price']), 2), 2, '');
        $priceCents = (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
        if ($priceCents < 50) {
            throw ValidationException::withMessages([
                'price' => 'Le prix doit être d’au moins 0,50 '.strtoupper((string) $plan->currency).'.',
            ]);
        }

        if (isset($data['duration_days'])) {
            $plan->changeAccessDuration((int) $data['duration_days']);
        }

        $updates = [
            'name' => $data['name'],
            'price_cents' => $priceCents,
            'description' => $data['description'] ?? $plan->description,
        ];

        if ($request->has('features')) {
            $raw = $request->input('features', '');
            $updates['features'] = is_array($raw)
                ? array_values(array_filter(array_map('trim', $raw)))
                : array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $raw) ?: [])));
        }

        $plan->update($updates);
        app(\App\Services\Payments\DodoClient::class)->syncProductPrice($plan->fresh());

        return redirect()->route('admin.plans.index')->with('status', 'Le forfait a été enregistré.');
    }

    public function destroy(Plan $plan): RedirectResponse
    {
        if ($plan->enrollments()->exists()) {
            return back()->withErrors(['plan' => 'Impossible de supprimer ce forfait : des clients y sont rattachés. Désactivez-le à la place.']);
        }

        if ($plan->tests()->exists()) {
            $plan->tests()->detach();
        }

        $plan->delete();

        return redirect()->route('admin.plans.index')->with('status', 'Forfait supprimé.');
    }
}
