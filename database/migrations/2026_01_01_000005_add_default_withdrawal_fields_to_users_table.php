<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('default_bank_name', 60)->nullable()->after('default_payment_method');
            $table->string('default_account_number', 50)->nullable()->after('default_bank_name');
            $table->string('default_account_holder', 120)->nullable()->after('default_account_number');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'default_bank_name',
                'default_account_number',
                'default_account_holder',
            ]);
        });
    }
};
