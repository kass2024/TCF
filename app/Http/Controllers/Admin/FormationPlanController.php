<?php

namespace App\Http\Controllers\Admin;

use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FormationPlanController
{
    public function index(): View
    {
        $plans = Plan::where('group_key', 'formations')
            ->withCount([
                'enrollments as sales_count' => fn ($enrollments) => $enrollments
                    ->whereNotNull('payment_provider')->whereIn('payment_status', ['paid', 'partially_refunded']),
                'enrollments as active_count' => fn ($enrollments) => $enrollments->active(),
            ])
            ->orderBy('sort')->orderBy('id')->get();

        return view('admin.formation-plans.index', [
            'title' => 'Forfaits Formation',
            'plans' => $plans,
        ]);
    }

    public function create(): View
    {
        return view('admin.formation-plans.form', [
            'title' => 'Créer un forfait Formation',
            'plan' => new Plan([
                'group_key' => 'formations',
                'currency' => 'cad',
                'lessons_count' => 4,
                'lesson_minutes' => 60,
                'duration_days' => 30,
                'active' => true,
                'popular' => false,
                'sort' => (int) Plan::where('group_key', 'formations')->max('sort') + 1,
            ]),
            'editing' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $plan = Plan::create([
            'slug' => $this->uniqueSlug($data['name']),
            'name' => $data['name'],
            'group_key' => 'formations',
            'currency' => 'cad',
            'price_cents' => $this->priceCents($data['price'], 999),
            'duration_days' => $data['duration_days'],
            'duration_label' => $this->durationLabel((int) $data['duration_days']),
            'lessons_count' => $data['lessons_count'],
            'lesson_minutes' => $data['lesson_minutes'],
            'description' => $data['description'] ?? null,
            'features' => $this->features($request),
            'popular' => $request->boolean('popular'),
            'active' => $request->has('active') ? $request->boolean('active') : true,
            'sort' => $data['sort'] ?? ((int) Plan::where('group_key', 'formations')->max('sort') + 1),
        ]);

        return redirect()->route('admin.formation-plans.edit', $plan)->with('status', 'Forfait Formation créé.');
    }

    public function edit(Plan $plan): View
    {
        abort_unless($plan->isFormation(), 404);
        $plan->loadCount([
            'enrollments as sales_count' => fn ($enrollments) => $enrollments
                ->whereNotNull('payment_provider')->whereIn('payment_status', ['paid', 'partially_refunded']),
            'enrollments as active_count' => fn ($enrollments) => $enrollments->active(),
        ]);

        return view('admin.formation-plans.form', [
            'title' => 'Modifier '.$plan->name,
            'plan' => $plan,
            'editing' => true,
        ]);
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        abort_unless($plan->isFormation(), 404);
        $data = $this->validated($request);

        $plan->update([
            'name' => $data['name'],
            'price_cents' => $this->priceCents($data['price'], (int) $plan->price_cents),
            'duration_days' => $data['duration_days'],
            'duration_label' => $this->durationLabel((int) $data['duration_days']),
            'lessons_count' => $data['lessons_count'],
            'lesson_minutes' => $data['lesson_minutes'],
            'description' => $data['description'] ?? null,
            'features' => $this->features($request),
            'popular' => $request->boolean('popular'),
            'active' => $request->boolean('active'),
            'sort' => $data['sort'] ?? $plan->sort,
        ]);
        app(\App\Services\Payments\DodoClient::class)->syncProductPrice($plan->fresh());

        return redirect()->route('admin.formation-plans.edit', $plan)->with('status', 'Forfait Formation enregistré.');
    }

    public function duplicate(Plan $plan): RedirectResponse
    {
        abort_unless($plan->isFormation(), 404);
        $copy = $plan->replicate(['slug']);
        $copy->forceFill([
            'slug' => $this->uniqueSlug('copie-'.$plan->slug),
            'name' => 'Copie de '.$plan->name,
            'active' => false,
            'popular' => false,
            'sort' => (int) Plan::where('group_key', 'formations')->max('sort') + 1,
        ])->save();

        return redirect()->route('admin.formation-plans.edit', $copy)->with('status', 'Forfait dupliqué. Il est inactif jusqu’à sa publication.');
    }

    public function toggle(Plan $plan): RedirectResponse
    {
        abort_unless($plan->isFormation(), 404);
        $plan->update(['active' => ! $plan->active]);

        return back()->with('status', $plan->active ? 'Forfait activé.' : 'Forfait désactivé. Les clients existants gardent leurs cours.');
    }

    public function destroy(Plan $plan): RedirectResponse
    {
        abort_unless($plan->isFormation(), 404);

        if ($plan->enrollments()->exists()) {
            return back()->withErrors(['plan' => 'Impossible de supprimer ce forfait : des clients y sont rattachés. Désactivez-le à la place.']);
        }

        $plan->delete();

        return redirect()->route('admin.formation-plans.index')->with('status', 'Forfait supprimé.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'price' => ['bail', 'required', 'string', 'regex:/\A[0-9]{1,6}(?:[.,][0-9]{1,2})?\z/'],
            'lessons_count' => ['required', 'integer', 'between:1,100'],
            'lesson_minutes' => ['required', 'integer', 'between:15,240'],
            'duration_days' => ['required', 'integer', 'between:1,'.Plan::MAX_DURATION_DAYS],
            'description' => ['nullable', 'string', 'max:2000'],
            'popular' => ['nullable', 'boolean'],
            'active' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'integer', 'between:0,65535'],
        ], [
            'name.required' => 'Saisissez le nom du forfait.',
            'price.required' => 'Saisissez le prix du forfait.',
            'price.regex' => 'Saisissez un prix au format 99,99 ou 99.99.',
            'lessons_count.required' => 'Indiquez le nombre de cours.',
            'lessons_count.between' => 'Le nombre de cours doit être compris entre 1 et 100.',
            'lesson_minutes.required' => 'Indiquez la durée d’un cours.',
            'lesson_minutes.between' => 'La durée d’un cours doit être comprise entre 15 et 240 minutes.',
            'duration_days.required' => 'Indiquez la durée de validité en jours.',
            'duration_days.between' => 'La validité doit être comprise entre 1 et :max jours.',
        ]);

        $this->priceCents($data['price'], 999);

        return $data;
    }

    private function priceCents(string $price, int $fallback): int
    {
        [$whole, $fraction] = array_pad(explode('.', str_replace(',', '.', $price), 2), 2, '');
        $cents = (int) $whole * 100 + (int) str_pad($fraction, 2, '0');

        if ($cents < 50) {
            throw ValidationException::withMessages(['price' => 'Le prix doit être d’au moins 0,50 CAD.']);
        }

        return $cents;
    }

    private function durationLabel(int $days): string
    {
        return $days === 1 ? '1 jour' : $days.' jours';
    }

    private function features(Request $request): array
    {
        $raw = $request->input('features', '');
        if (is_array($raw)) {
            return array_values(array_filter(array_map('trim', $raw)));
        }

        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $raw) ?: [])));
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'forfait-formation';
        $slug = Str::limit($base, 80, '');
        $candidate = $slug;
        $i = 2;
        while (Plan::where('slug', $candidate)->exists()) {
            $candidate = $slug.'-'.$i++;
        }

        return $candidate;
    }
}
