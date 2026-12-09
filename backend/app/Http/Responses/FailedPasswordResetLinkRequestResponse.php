<?php

namespace App\Http\Responses;

use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse as Contract;

class FailedPasswordResetLinkRequestResponse implements Contract
{
    public function __construct(protected string $status) {}

    public function toResponse($request)
    {
        if ($this->status === Password::INVALID_USER) {
            return back()->with('status', trans(Password::RESET_LINK_SENT));
        }

        throw ValidationException::withMessages(['email' => [trans($this->status)]]);
    }
}
