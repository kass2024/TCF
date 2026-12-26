<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserDevice;
use App\Services\AccountProfileService;
use App\Services\SessionSecurity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController
{
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('member.account', [
            'title' => 'Mon compte',
            'enrollment' => $user->activeEnrollment()?->load('plan'),
            'user' => $user,
            'devices' => $user->devices()->latest('last_seen_at')->latest('id')->get(),
            'currentSessionId' => $request->session()->getId(),
        ]);
    }

    public function revokeDevice(Request $request, UserDevice $device, SessionSecurity $security): RedirectResponse
    {
        $user = $request->user();
        abort_unless($device->user_id === $user->id && ! $device->isCurrent($request->session()->getId()), 404);

        $security->revoke($user, $device);

        return redirect()->route('member.account')->with('status', 'Appareil déconnecté.');
    }

    public function updateProfile(Request $request, AccountProfileService $profiles): RedirectResponse
    {
        $user = $request->user();
        $data = $this->validateProfile($request, $user);

        try {
            $profiles->updateProfile(
                $user,
                $data,
                $request->file('avatar'),
                $request->boolean('remove_avatar'),
            );
        } catch (\Throwable $exception) {
            Log::error('Member profile update failed', [
                'user_id' => $user->id,
                'message' => $exception->getMessage(),
            ]);

            return back()->withInput()->withErrors([
                'avatar' => 'Impossible d’enregistrer la photo de profil. Réessayez avec une image plus légère.',
            ]);
        }

        return redirect()->route('member.account')->with('status', 'Profil mis à jour.');
    }

    public function updatePassword(Request $request, AccountProfileService $profiles): RedirectResponse
    {
        $data = $this->validatePassword($request);
        $profiles->updatePassword($request->user(), $data['password']);

        return redirect()->route('member.account')->with('status', 'Mot de passe mis à jour.');
    }

    private function validateProfile(Request $request, User $user): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:254', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'remove_avatar' => ['nullable', 'boolean'],
        ], [
            'avatar.image' => 'Le fichier choisi doit être une image valide.',
            'avatar.mimes' => 'La photo doit être au format JPG, PNG ou WebP.',
            'avatar.max' => 'La photo ne doit pas dépasser 8 Mo.',
            'avatar.uploaded' => 'La photo n’a pas pu être envoyée. Vérifiez sa taille (8 Mo maximum).',
        ]);
    }

    private function validatePassword(Request $request): array
    {
        return $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(6)->letters()->numbers()],
        ], [
            'current_password.current_password' => 'Le mot de passe actuel est incorrect.',
            'password.required' => 'Saisissez un nouveau mot de passe.',
            'password.min' => 'Le mot de passe doit contenir au moins :min caractères.',
            'password.letters' => 'Le mot de passe doit contenir au moins une lettre.',
            'password.numbers' => 'Le mot de passe doit contenir au moins un chiffre.',
            'password.confirmed' => 'La confirmation du mot de passe ne correspond pas.',
        ]);
    }
}
