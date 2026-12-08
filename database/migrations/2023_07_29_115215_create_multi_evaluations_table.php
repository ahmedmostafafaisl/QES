<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMultiEvaluationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('multi_evaluations', function (Blueprint $table) {
            $table->id();
            $table->string('evaluation_id');
            $table->boolean('intro');
            $table->boolean('record_mention');
            $table->boolean('confrim_data');
            $table->boolean('cur_last_maintenance');
            $table->boolean('maintenance_price');
            $table->boolean('date_data_check');
            $table->boolean('mention_msg');
            $table->boolean('other_services_mention');
            $table->boolean('social_media_rate');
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
        Schema::dropIfExists('multi_evaluations');
    }
}
