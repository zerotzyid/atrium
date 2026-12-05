<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('billing_plans')) {
            Schema::create('billing_plans', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tier_id');
                $table->unsignedInteger('ram_gb');
                $table->unsignedInteger('cpu')->default(100); // persen
                $table->unsignedInteger('disk_gb')->default(10);
                $table->unsignedInteger('databases')->default(0);
                $table->unsignedInteger('backups')->default(0);
                $table->unsignedInteger('swap')->default(0); // MB
                $table->unsignedInteger('io')->default(500);
                $table->unsignedInteger('allocations')->default(1);
                $table->unsignedInteger('threads')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();

                $table->foreign('tier_id')->references('id')->on('billing_tiers')->cascadeOnDelete();
                $table->unique(['tier_id', 'ram_gb']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_plans');
    }
};