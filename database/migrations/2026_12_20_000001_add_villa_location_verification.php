<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('villas','location_verified')) {
            Schema::table('villas', function (Blueprint $table) {
                $table->boolean('location_verified')->default(false)->after('longitude');
            });
        }
    }

    public function down(): void
    {
        Schema::table('villas', fn (Blueprint $table) => $table->dropColumn('location_verified'));
    }
};
