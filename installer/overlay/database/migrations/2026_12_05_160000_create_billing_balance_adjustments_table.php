<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('billing_balance_adjustments')) {
            Schema::create('billing_balance_adjustments', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('user_id');
                $table->unsignedInteger('admin_id');
                $table->integer('amount');
                $table->integer('balance_before');
                $table->integer('balance_after');
                $table->string('reason');
                $table->timestamps();

                $table->index('user_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_balance_adjustments');
    }
};