<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class () extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('license_checks')) { return; }
        Schema::create('license_checks', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('license_id')->nullable();
            $table->timestamp('checked_at');
            $table->string('result', 32);
            $table->text('message')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->foreign('license_id')->references('id')->on('licenses')->onDelete('cascade');
            $table->index(['license_id', 'checked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('license_checks');
    }
};
