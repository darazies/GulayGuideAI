<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('saved_schedule_tasks', function (Blueprint $table) {
            $table->longText('task_image_data')->nullable()->after('task_image_path')->comment('Base64-encoded uploaded image data for task');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('saved_schedule_tasks', function (Blueprint $table) {
            $table->dropColumn('task_image_data');
        });
    }
};
