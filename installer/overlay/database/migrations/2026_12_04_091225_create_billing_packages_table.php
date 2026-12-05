<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('billing_packages')) { return; }
        Schema::create('billing_packages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('egg_id');
            $table->unsignedInteger('node_id')->nullable();
            $table->unsignedInteger('memory')->default(1024);
            $table->unsignedInteger('swap')->default(0);
            $table->unsignedInteger('disk')->default(10240);
            $table->unsignedInteger('io')->default(500);
            $table->unsignedInteger('cpu')->default(100);
            $table->unsignedInteger('threads')->nullable();
            $table->unsignedInteger('databases')->default(0);
            $table->unsignedInteger('allocations')->default(1);
            $table->unsignedInteger('backups')->default(0);
            $table->unsignedBigInteger('price')->default(0); // IDR
            $table->string('period')->default('monthly'); // monthly
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->foreign('egg_id')->references('id')->on('eggs');
            $table->foreign('node_id')->references('id')->on('nodes')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_packages');
    }
};