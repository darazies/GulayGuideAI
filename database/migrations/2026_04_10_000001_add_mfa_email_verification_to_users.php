<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('email_verified_at')->nullable()->after('email');
            $table->string('email_verification_token')->nullable()->after('email_verified_at');
            $table->boolean('mfa_enabled')->default(false)->after('remember_token');
            $table->string('mfa_otp_code')->nullable()->after('mfa_enabled');
            $table->timestamp('mfa_otp_expires_at')->nullable()->after('mfa_otp_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'email_verified_at',
                'email_verification_token',
                'mfa_enabled',
                'mfa_otp_code',
                'mfa_otp_expires_at',
            ]);
        });
    }
};
