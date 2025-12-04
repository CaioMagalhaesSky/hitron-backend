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
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('password');
            $table->string('avatar')->nullable();
            
            $table->string('email_verify_token')->nullable();
            $table->timestamp('email_verified_at')->nullable();

            $table->rememberToken();
            $table->timestamps();

            $table->enum('status', ['Approved', 'Disapproved', 'Suspended', 'Pending'])->default('Pending');
            $table->enum('role', ['Master', 'Admin', 'Customer', 'Client', 'Tester'])->default('Client');

            $table->json('rules')->nullable();

            $table->unsignedBigInteger('owner')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();

            $table->index('name');
            $table->index('email');
            $table->index('email_verify_token');
            $table->index('password');
            $table->index('role');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('users');
    }
};
