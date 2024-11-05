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
        Schema::create('ambients', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('ambient_status_id')->nullable();
            $table->unsignedBigInteger('ambient_type_id')->nullable();

            $table->string('name')->nullable();
            $table->string('icon')->nullable();
            $table->string('color')->nullable();

            $table->boolean('has_password')->nullable()->default(false);
            $table->string('password')->nullable()->default(false);

            $table->unsignedBigInteger('owner')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('ambient_status_id')->references('id')->on('ambient_status')->onDelete('cascade');
            $table->foreign('ambient_type_id')->references('id')->on('ambient_type')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('ambients');
    }
};
