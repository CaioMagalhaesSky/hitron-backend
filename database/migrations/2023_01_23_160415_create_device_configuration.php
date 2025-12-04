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
        Schema::create('device_configuration', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('device')->nullable();

            $table->json('configuration')->nullable();

            $table->timestamps();

            $table->foreign('device')->references('id')->on('devices')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('device_configuration');
    }
};
