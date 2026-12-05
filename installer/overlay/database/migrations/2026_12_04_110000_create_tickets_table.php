<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('tickets')) {
            Schema::create('tickets', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('user_id');
                $table->string('subject');
                $table->string('category')->default('general');
                $table->string('priority')->default('normal'); // low|normal|high
                $table->string('status')->default('open'); // open|answered|closed
                $table->timestamp('last_reply_at')->nullable();
                $table->timestamps();

                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                $table->index(['user_id', 'status']);
            });
        }

        if (!Schema::hasTable('ticket_replies')) {
            Schema::create('ticket_replies', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('ticket_id');
                $table->unsignedInteger('user_id')->nullable(); // null = staff/admin reply
                $table->boolean('is_staff')->default(false);
                $table->text('body');
                $table->timestamps();

                $table->foreign('ticket_id')->references('id')->on('tickets')->cascadeOnDelete();
                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_replies');
        Schema::dropIfExists('tickets');
    }
};