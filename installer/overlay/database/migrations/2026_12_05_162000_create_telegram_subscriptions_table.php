<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('telegram_subscriptions')) {
            Schema::create('telegram_subscriptions', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('user_id');
                $table->string('chat_id');
                $table->json('events');
                $table->timestamps();

                $table->unique(['user_id', 'chat_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('telegram_subscriptions');
    }
};