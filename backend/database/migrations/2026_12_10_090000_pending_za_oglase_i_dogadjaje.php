<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['ads', 'events'] as $tabela) {
            Schema::table($tabela, function (Blueprint $table) {
                $table->json('pending')->nullable();
                $table->text('pending_reason')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['ads', 'events'] as $tabela) {
            Schema::table($tabela, function (Blueprint $table) {
                $table->dropColumn(['pending', 'pending_reason']);
            });
        }
    }
};
