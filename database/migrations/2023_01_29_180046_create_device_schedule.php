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
        Schema::create('device_schedule', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('device')->nullable();
            $table->longText('description')->nullable();
            $table->mediumText('command')->nullable();
            $table->json('configuration')->nullable();
            $table->unsignedBigInteger('owner')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();

            $table->datetime('last_execution')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('device')->references('id')->on('devices')->onDelete('cascade');
            $table->foreign('owner')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('device_schedule');
    }
};
