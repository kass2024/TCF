<?php

namespace App\Http\Controllers\Admin;

use App\Models\Plan;
use App\Models\PromoCode;
use App\Services\Payments\PromoCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PromoCodeController
{
    public function store(Request $request, PromoCodeService $promos): RedirectResponse
    {
        $data = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'assigned_email' => ['nullable', 'email', 'max:254'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $plan = Plan::findOrFail($data['plan_id']);
        $promo = $promos->generate(
            $plan,
            $data['assigned_email'] ?? null,
            $data['note'] ?? null,
            $request->user()->id,
        );

        return back()->with('status', 'Code promo généré : '.$promo->code);
    }

    public function destroy(PromoCode $promo): RedirectResponse
    {
        if ($promo->used_at !== null) {
            return back()->withErrors(['promo' => 'Un code promo déjà utilisé ne peut pas être supprimé.']);
        }

        $promo->delete();

        return back()->with('status', 'Code promo supprimé.');
    }
}
