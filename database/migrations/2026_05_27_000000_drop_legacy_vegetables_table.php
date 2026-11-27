<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('recommendations') && Schema::hasColumn('recommendations', 'vegetable_id')) {
            Schema::table('recommendations', function (Blueprint $table) {
                $table->dropForeign(['vegetable_id']);
                $table->dropColumn('vegetable_id');
            });
        }

        Schema::dropIfExists('vegetables');
    }

    public function down(): void
    {
        // Legacy vegetables table has been removed. Restoration is not supported in this migration.
    }
};
