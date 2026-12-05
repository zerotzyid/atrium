<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('billing_invoices', function (Blueprint $table) {
            $table->string('provision_status')->nullable()->after('metadata'); // pending|success|failed
            $table->string('provision_error')->nullable()->after('provision_status');
            $table->unsignedInteger('server_id')->nullable()->after('provision_error');
            $table->string('server_uuid')->nullable()->after('server_id');

            $table->foreign('server_id')->references('id')->on('servers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('billing_invoices', function (Blueprint $table) {
            $table->dropForeign(['server_id']);
            $table->dropColumn(['provision_status', 'provision_error', 'server_id', 'server_uuid']);
        });
    }
};