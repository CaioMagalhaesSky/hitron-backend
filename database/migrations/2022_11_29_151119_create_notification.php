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
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('to_user_id')->nullable();
            $table->unsignedBigInteger('from_user_id')->nullable();

            $table->string('title')->nullable();
            $table->string('subtitle')->nullable();
            $table->longText('body')->nullable();
            $table->json('data')->nullable();

            $table->enum('status', ['Read', 'Unread'])->default('Unread');

            $table->timestamps();
            $table->softDeletes();

            // $table->foreign('from_user_id')->references('id')->on('users')->onDelete('cascade');
            // $table->foreign('to_user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('notification');
    }
};
