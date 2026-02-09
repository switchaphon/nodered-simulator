<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     * Adds measurement and type fields to device_templates table for filtering.
     */
    public function up(): void
    {
        Schema::table('device_templates', function (Blueprint $table) {
            $table->string('measurement')->nullable()->after('template_name');
            $table->string('type')->nullable()->after('measurement');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('device_templates', function (Blueprint $table) {
            $table->dropColumn(['measurement', 'type']);
        });
    }
};
