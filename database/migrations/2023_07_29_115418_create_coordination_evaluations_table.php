<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCoordinationEvaluationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('coordination_evaluations', function (Blueprint $table) {
            $table->id();
            $table->string('evaluation_id');
            $table->boolean('intro');
            $table->boolean('record_mention');
            $table->boolean('confrim_data');
            $table->boolean('confrim_order_data_price');
            $table->boolean('installation_site_check');
            $table->boolean('date_data_check');
            $table->boolean('other_services_check');
            $table->boolean('outro');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('coordination_evaluations');
    }
}
