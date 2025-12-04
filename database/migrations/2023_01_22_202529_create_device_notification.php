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
        Schema::create('device_notification', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('device')->nullable();
            $table->unsignedBigInteger('device_type')->nullable();
            $table->float('device_status')->nullable();
            
            $table->json('notification')->nullable();
            
            $table->timestamps();

            // $table->foreign('device')->references('id')->on('devices')->onDelete('cascade');
            // $table->foreign('device_type')->references('id')->on('device_type')->onDelete('cascade');

        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('device_notification');
    }
};
