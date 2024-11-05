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
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('social_name')->nullable();
            $table->string('surname')->nullable();
            $table->string('taxid')->nullable();
            $table->string('ie')->nullable();
            $table->string('im')->nullable();
            $table->string('email')->nullable();
            $table->string('site')->nullable();
            
            $table->unsignedBigInteger('addresses_list_id')->nullable();
            $table->unsignedBigInteger('organization_type_id')->nullable();
            $table->unsignedBigInteger('organization_status_id')->nullable();

            $table->unsignedBigInteger('owner')->nullable();
            $table->unsignedBigInteger('update_by')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('organization_type_id')->references('id')->on('organization_type')->onDelete('cascade');
            $table->foreign('organization_status_id')->references('id')->on('organization_status')->onDelete('cascade');
            $table->foreign('addresses_list_id')->references('id')->on('addresses_list')->onDelete('cascade');

        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('organization');
    }
};
