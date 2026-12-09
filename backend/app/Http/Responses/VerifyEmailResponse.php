<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\VerifyEmailResponse as VerifyEmailResponseContract;

class VerifyEmailResponse implements VerifyEmailResponseContract
{
    public function toResponse($request)
    {
        $uloga = $request->user()?->role?->value === 'autor' ? 'autor' : 'biznis';

        return redirect("/nalog/{$uloga}/pregled")->with('status', 'E-mail adresa je potvrđena.');
    }
}
