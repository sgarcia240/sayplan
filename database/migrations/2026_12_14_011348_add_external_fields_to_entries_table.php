<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entries', function (Blueprint $table) {
            if (! Schema::hasColumn('entries', 'external_event_id')) {
                $table->string('external_event_id')->nullable();
            }
            if (! Schema::hasColumn('entries', 'external_provider')) {
                $table->string('external_provider')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('entries', function (Blueprint $table) {
            $table->dropColumn(['external_event_id', 'external_provider']);
        });
    }
};
