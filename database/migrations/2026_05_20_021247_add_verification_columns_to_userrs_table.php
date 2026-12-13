<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('userrs', function (Blueprint $table) {
            $table->boolean('email_verified')->default(false)->after('role');
            $table->string('verification_token')->nullable()->after('email_verified');
        });
    }

    public function down(): void
    {
        Schema::table('userrs', function (Blueprint $table) {
            $table->dropColumn(['email_verified', 'verification_token']);
        });
    }
};