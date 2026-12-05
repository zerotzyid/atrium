<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('billing_promo_codes', 'max_uses_per_user')) {
            Schema::table('billing_promo_codes', function (Blueprint $table) {
                $table->unsignedInteger('max_uses_per_user')->nullable()->after('max_uses'); // null = tanpa batas per user
            });
        }

        if (!Schema::hasTable('billing_promo_redemptions')) {
            Schema::create('billing_promo_redemptions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('promo_code_id');
                $table->unsignedInteger('user_id');
                $table->unsignedBigInteger('invoice_id')->nullable();
                $table->unsignedBigInteger('amount')->default(0);
                $table->timestamps();

                $table->foreign('promo_code_id')->references('id')->on('billing_promo_codes')->cascadeOnDelete();
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                $table->foreign('invoice_id')->references('id')->on('billing_invoices')->nullOnDelete();
                $table->index(['promo_code_id', 'user_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_promo_redemptions');

        Schema::table('billing_promo_codes', function (Blueprint $table) {
            $table->dropColumn('max_uses_per_user');
        });
    }
};