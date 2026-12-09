<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'naslov' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'required_if:action,posalji', Rule::exists('categories', 'id')->where('type', 'price')],
            'izvod' => ['nullable', 'string', 'max:300'],
            'sadrzaj' => ['nullable', 'required_if:action,posalji', 'string'],
            'veze' => ['nullable', 'array'],
            'veze.biznis' => ['nullable', 'integer', Rule::exists('businesses', 'id')->where('status', 'objavljeno')],
            'veze.lokacija' => ['nullable', 'integer', Rule::exists('locations', 'id')->where('status', 'objavljeno')],
            'veze.dogadjaj' => ['nullable', 'integer', Rule::exists('events', 'id')->where('status', 'objavljeno')],
            'naslovna' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'galerija' => ['nullable', 'array', 'max:12'],
            'galerija.*' => ['image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'action' => ['required', 'in:nacrt,posalji'],
        ];
    }
}
