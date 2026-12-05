<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('billing_subscriptions')) { return; }
        Schema::create('billing_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('server_id')->nullable();
            $table->unsignedBigInteger('package_id');
            $table->unsignedBigInteger('invoice_id')->nullable();
            $table->string('status')->default('active'); // active|suspended|cancelled|expired
            $table->boolean('auto_renew')->default(false);
            $table->timestamp('current_period_start')->nullable();
            $table->timestamp('current_period_end')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('server_id')->references('id')->on('servers')->nullOnDelete();
            $table->foreign('package_id')->references('id')->on('billing_packages')->cascadeOnDelete();
            $table->foreign('invoice_id')->references('id')->on('billing_invoices')->nullOnDelete();
            $table->index(['status', 'current_period_end']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_subscriptions');
    }
};