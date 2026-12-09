<?php

use App\Models\Translation;
use App\Support\Translations;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $kljucevi = [
            'acc.returnedReason' => ['sr' => 'Vraćeno na doradu:', 'en' => 'Returned for revision:', 'de' => 'Zur Überarbeitung zurückgegeben:'],
            'acc.adTitleExample' => ['sr' => 'npr. Sezonski radnik u pčelinjaku', 'en' => 'e.g. Seasonal worker at an apiary', 'de' => 'z. B. Saisonarbeiter in der Imkerei'],
        ];

        foreach ($kljucevi as $key => $values) {
            Translation::firstOrCreate(['key' => $key], ['group' => 'acc', 'values' => $values]);
        }

        app(Translations::class)->forget();
    }

    public function down(): void
    {
    }
};
