<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // Add as nullable first — SQLite cannot add NOT NULL columns without
        // a default to tables that already contain rows.
        Schema::table('stations', function (Blueprint $table) {
            $table->string('station_code')->nullable()->after('station_id');
        });

        // Backfill existing stations: derive station_code from station_name
        $stations = DB::table('stations')->whereNull('station_code')->get();
        foreach ($stations as $station) {
            DB::table('stations')
                ->where('id', $station->id)
                ->update(['station_code' => Str::slug($station->station_name, '')]);
        }

        // Now add unique index (all rows have values after backfill)
        Schema::table('stations', function (Blueprint $table) {
            $table->unique('station_code');
        });
    }

    public function down(): void
    {
        Schema::table('stations', function (Blueprint $table) {
            $table->dropColumn('station_code');
        });
    }
};
