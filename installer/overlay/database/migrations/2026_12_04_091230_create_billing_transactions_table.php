<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('billing_transactions')) { return; }
        Schema::create('billing_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->unsignedBigInteger('invoice_id')->nullable();
            $table->enum('type', ['credit', 'debit'])->default('credit');
            $table->unsignedBigInteger('amount')->default(0);
            $table->unsignedBigInteger('balance_after')->default(0);
            $table->string('description')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('invoice_id')->references('id')->on('billing_invoices')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_transactions');
    }
};