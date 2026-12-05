<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('billing_tier_audits')) {
            Schema::create('billing_tier_audits', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tier_id')->nullable();
                $table->unsignedBigInteger('plan_id')->nullable();
                $table->string('action');
                $table->json('before')->nullable();
                $table->json('after')->nullable();
                $table->unsignedInteger('admin_id')->nullable();
                $table->timestamps();

                $table->foreign('tier_id')->references('id')->on('billing_tiers')->nullOnDelete();
                $table->foreign('plan_id')->references('id')->on('billing_plans')->nullOnDelete();
                $table->foreign('admin_id')->references('id')->on('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_tier_audits');
    }
};