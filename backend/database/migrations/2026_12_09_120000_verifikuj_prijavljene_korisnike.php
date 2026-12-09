<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->whereNull('email_verified_at')
            ->whereNotNull('last_login_at')
            ->update(['email_verified_at' => DB::raw('last_login_at')]);
    }

    public function down(): void
    {
    }
};
