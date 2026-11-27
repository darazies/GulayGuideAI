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
            $table->string('task_image_path')->nullable()->after('completed_at')->comment('Path to uploaded progress image for task');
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
            $table->dropColumn('task_image_path');
        });
    }
};
