<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Services\Payments\PromoCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PromoCodeController
{
    public function redeem(Request $request, Plan $plan, PromoCodeService $promos): RedirectResponse
    {
        if ($request->user()->isAdmin()) {
            abort(403);
        }

        $data = $request->validate([
            'promo_code' => ['required', 'string', 'max:40'],
        ], [
            'promo_code.required' => 'Saisissez un code promo.',
        ]);

        $promos->redeem($request->user(), $plan, $data['promo_code']);

        return redirect()->route('dashboard')->with(
            'status',
            'Code promo appliqué : votre forfait '.$plan->name.' est maintenant actif.',
        );
    }
}
