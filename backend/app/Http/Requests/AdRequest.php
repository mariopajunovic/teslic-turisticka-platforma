<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'naslov' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'required_if:action,posalji', Rule::exists('categories', 'id')->where('type', 'oglasi')],
            'izdavac' => ['nullable', 'string', 'max:255'],
            'lokacija' => ['nullable', 'string', 'max:255'],
            'rok' => ['nullable', 'required_if:action,posalji', 'date', 'after_or_equal:today'],
            'opis_dug' => ['nullable', 'string'],
            'kontakt' => ['nullable', 'array'],
            'kontakt.telefon' => ['nullable', 'string', 'max:50'],
            'kontakt.email' => ['nullable', 'email', 'max:255'],
            'naslovna' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'galerija' => ['nullable', 'array', 'max:12'],
            'galerija.*' => ['image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'action' => ['required', 'in:nacrt,posalji'],
        ];
    }
}
