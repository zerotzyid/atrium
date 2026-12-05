<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('billing_invoices', function (Blueprint $table) {
            $table->unsignedBigInteger('tier_id')->nullable()->after('package_id');
            $table->unsignedBigInteger('plan_id')->nullable()->after('tier_id');
            $table->unsignedInteger('ram_gb')->nullable()->after('plan_id');
            $table->unsignedBigInteger('subscription_id')->nullable()->after('ram_gb');
            $table->json('snapshot')->nullable()->after('metadata');

            $table->foreign('tier_id')->references('id')->on('billing_tiers')->nullOnDelete();
            $table->foreign('plan_id')->references('id')->on('billing_plans')->nullOnDelete();
            $table->foreign('subscription_id')->references('id')->on('billing_subscriptions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('billing_invoices', function (Blueprint $table) {
            $table->dropForeign(['tier_id']);
            $table->dropForeign(['plan_id']);
            $table->dropForeign(['subscription_id']);
            $table->dropColumn(['tier_id', 'plan_id', 'ram_gb', 'subscription_id', 'snapshot']);
        });
    }
};