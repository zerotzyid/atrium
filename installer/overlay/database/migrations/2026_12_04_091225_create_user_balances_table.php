<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('user_balances')) {
            return;
        }

        Schema::create('user_balances', function (Blueprint $table) {
            $table->unsignedInteger('user_id')->primary();
            $table->unsignedBigInteger('balance')->default(0); // IDR
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_balances');
    }
};