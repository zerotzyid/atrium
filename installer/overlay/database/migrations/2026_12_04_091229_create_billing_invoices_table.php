<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('billing_invoices')) { return; }
        Schema::create('billing_invoices', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->unsignedBigInteger('package_id')->nullable();
            $table->unsignedBigInteger('promo_code_id')->nullable();
            $table->enum('type', ['package', 'topup'])->default('package');
            $table->unsignedBigInteger('amount')->default(0); // final amount IDR
            $table->unsignedBigInteger('discount')->default(0);
            $table->string('status')->default('pending'); // pending|paid|expired|cancelled
            $table->string('payment_provider')->default('pixpayz');
            $table->string('provider_invoice_id')->nullable();
            $table->string('payment_url')->nullable();
            $table->string('idempotency_key')->unique();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('package_id')->references('id')->on('billing_packages')->nullOnDelete();
            $table->foreign('promo_code_id')->references('id')->on('billing_promo_codes')->nullOnDelete();
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_invoices');
    }
};