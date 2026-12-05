<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('billing_tiers')) {
            Schema::create('billing_tiers', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->text('description')->nullable();
                $table->unsignedBigInteger('base_price')->default(0); // IDR
                $table->unsignedBigInteger('per_gb_price')->default(0); // IDR per GB RAM
                $table->json('features')->nullable();
                $table->json('allowed_egg_ids')->nullable(); // null = semua egg tersedia
                $table->unsignedInteger('purchase_limit_per_user')->nullable(); // null = tanpa batas
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(false);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_tiers');
    }
};