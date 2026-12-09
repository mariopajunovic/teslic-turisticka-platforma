<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('profil_pending')->nullable();
            $table->string('profil_pending_status')->nullable();
            $table->text('profil_pending_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['profil_pending', 'profil_pending_status', 'profil_pending_reason']);
        });
    }
};
