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
        Schema::table('device_notification_configuration', function (Blueprint $table) {
            $table->string('notifications')->nullable()->after('configuration');
            $table->string('notification')->nullable()->after('notifications');
            $table->string('feedback')->nullable()->after('notification');
            $table->string('status')->nullable()->after('feedback');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('device_notification_configuration', function (Blueprint $table) {
            //
        });
    }
};
