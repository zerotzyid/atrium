<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('billing_subscriptions', function (Blueprint $table) {
            $table->unsignedBigInteger('package_id')->nullable()->change();
            $table->unsignedBigInteger('tier_id')->nullable()->after('package_id');
            $table->unsignedBigInteger('plan_id')->nullable()->after('tier_id');

            $table->foreign('tier_id')->references('id')->on('billing_tiers')->nullOnDelete();
            $table->foreign('plan_id')->references('id')->on('billing_plans')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('billing_subscriptions', function (Blueprint $table) {
            $table->dropForeign(['tier_id']);
            $table->dropForeign(['plan_id']);
            $table->dropColumn(['tier_id', 'plan_id']);
            $table->unsignedBigInteger('package_id')->nullable(false)->change();
        });
    }
};