<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ContactController
{
    public function store(Request $request, string $slug): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:254'],
            'subject' => ['required', 'string', 'max:120'],
            'message' => ['required', 'string', 'max:1500'],
        ]);

        $contact = ContactMessage::create([
            ...$data,
            'slug' => $slug,
            'ip' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
        ]);

        try {
            Mail::raw(
                "Nouveau message depuis le site\n\n"
                ."Nom : {$contact->name}\n"
                ."E-mail : {$contact->email}\n"
                ."Sujet : {$contact->subject}\n"
                ."Page : {$contact->slug}\n\n"
                .$contact->message,
                function ($mail) use ($contact): void {
                    $mail->to(config('tcf.email'))
                        ->replyTo($contact->email, $contact->name)
                        ->subject('Site — '.$contact->subject);
                },
            );
        } catch (Throwable $exception) {
            Log::warning('Contact email delivery failed', [
                'contact_message_id' => $contact->id,
                'error' => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('page', $slug)
            ->with('contact_success', true);
    }
}
