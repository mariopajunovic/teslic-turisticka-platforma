<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BiznisDogadjajRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'naslov' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'required_if:action,posalji', Rule::exists('categories', 'id')->where('type', 'dogadjaj')],
            'datum' => ['required', 'date'],
            'vrijeme' => ['nullable', 'date_format:H:i'],
            'lokacija' => ['nullable', 'string', 'max:255'],
            'organizator' => ['nullable', 'string', 'max:255'],
            'opis_dug' => ['nullable', 'string'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'naslovna' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'galerija' => ['nullable', 'array', 'max:12'],
            'galerija.*' => ['image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'action' => ['required', 'in:nacrt,posalji'],
        ];
    }
}
