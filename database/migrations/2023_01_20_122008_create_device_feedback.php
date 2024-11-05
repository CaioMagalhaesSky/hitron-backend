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
        Schema::create('device_feedback', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('device')->nullable();
            $table->unsignedBigInteger('device_secondary')->nullable();
            $table->string('function')->nullable();
            $table->string('name')->nullable();
            $table->string('alias')->nullable();
            $table->integer('status')->nullable();
            $table->boolean('critical_alert')->nullable();
            $table->string('type')->nullable();
            $table->json('configuration')->nullable();
            $table->dateTime('last_update')->nullable();

            $table->unsignedBigInteger('owner')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();

            $table->timestamps();

            $table->foreign('device')->references('id')->on('devices')->onDelete('cascade');
            $table->foreign('device_secondary')->references('id')->on('devices')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return voidd
     */
    public function down()
    {
        Schema::dropIfExists('devices_feedback');
    }
};
