<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BusinessObjavaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'naslov' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'required_if:action,posalji', \Illuminate\Validation\Rule::exists('categories', 'id')->where('type', 'domace')],
            'opis' => ['nullable', 'string', 'max:500'],
            'opis_dug' => ['nullable', 'string'],
            'lokacija' => ['nullable', 'string', 'max:255'],
            'kontakt' => ['nullable', 'array'],
            'kontakt.telefon' => ['nullable', 'string', 'max:50'],
            'kontakt.email' => ['nullable', 'email', 'max:255'],
            'kontakt.web' => ['nullable', 'string', 'max:255'],
            'kontakt.viber' => ['nullable', 'string', 'max:50'],
            'kontakt.whatsapp' => ['nullable', 'string', 'max:50'],
            'drustvene' => ['nullable', 'array'],
            'drustvene.facebook' => ['nullable', 'string', 'max:255'],
            'drustvene.instagram' => ['nullable', 'string', 'max:255'],
            'drustvene.youtube' => ['nullable', 'string', 'max:255'],
            'drustvene.tiktok' => ['nullable', 'string', 'max:255'],
            'usluge' => ['nullable', 'string', 'max:2000'],
            'nacin_placanja' => ['nullable', 'array'],
            'nacin_placanja.gotovina' => ['boolean'],
            'nacin_placanja.kartica' => ['boolean'],
            'nacin_placanja.virman' => ['boolean'],
            'cijena_raspon' => ['nullable', 'in:€,€€,€€€'],
            'godina_osnivanja' => ['nullable', 'integer', 'min:1800', 'max:2100'],
            'jib' => ['nullable', 'digits:13'],
            'radno_vrijeme' => ['nullable', 'array'],
            'radno_vrijeme.*.zatvoreno' => ['boolean'],
            'radno_vrijeme.*.od' => ['nullable', 'string', 'max:10'],
            'radno_vrijeme.*.do' => ['nullable', 'string', 'max:10'],
            'lat' => ['nullable', 'numeric'],
            'lng' => ['nullable', 'numeric'],
            'action' => ['required', 'in:nacrt,posalji'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'naslovna' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'galerija' => ['nullable', 'array', 'max:18'],
            'galerija.*' => ['image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ];
    }
}
