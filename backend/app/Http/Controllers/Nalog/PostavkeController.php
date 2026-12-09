<?php

namespace App\Http\Controllers\Nalog;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class PostavkeController extends Controller
{
    public function edit(): Response
    {
        $u = auth()->user();

        return Inertia::render('account/Postavke', [
            'postavke' => [
                'email' => $u->email,
                'emailPotvrden' => $u->email_verified_at !== null,
                'obavijesti_status' => (bool) $u->obavijesti_status,
                'newsletter' => (bool) $u->newsletter,
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $u = $request->user();

        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($u->id)],
            'current_password' => ['nullable', 'required_with:password', 'current_password:web'],
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'obavijesti_status' => ['boolean'],
            'newsletter' => ['boolean'],
        ]);

        foreach (['obavijesti_status', 'newsletter'] as $polje) {
            if (array_key_exists($polje, $data)) {
                $u->{$polje} = (bool) $data[$polje];
            }
        }

        $emailPromijenjen = $data['email'] !== $u->email;
        if ($emailPromijenjen) {
            $u->email = $data['email'];
            $u->email_verified_at = null;
        }

        if (! empty($data['password'])) {
            $u->password = Hash::make($data['password']);
        }

        $u->save();

        if ($emailPromijenjen) {
            $u->sendEmailVerificationNotification();
        }

        return back()->with('status', $emailPromijenjen
            ? 'Izmjene su sačuvane. Poslali smo link za potvrdu na novu e-mail adresu.'
            : 'Izmjene su sačuvane.');
    }
}
