<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('billing_subscriptions', function (Blueprint $table) {
            $table->boolean('auto_topup')->default(false)->after('auto_renew');
            $table->timestamp('grace_until')->nullable()->after('current_period_end');
            $table->string('last_renew_result')->nullable()->after('grace_until');
            $table->timestamp('last_renew_at')->nullable()->after('last_renew_result');
            $table->json('metadata')->nullable()->after('last_renew_at');
        });
    }

    public function down(): void
    {
        Schema::table('billing_subscriptions', function (Blueprint $table) {
            $table->dropColumn([
                'auto_topup',
                'grace_until',
                'last_renew_result',
                'last_renew_at',
                'metadata',
            ]);
        });
    }
};