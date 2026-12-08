<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateQualityEvaluationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('quality_evaluations', function (Blueprint $table) {
            $table->id();
            $table->string('evaluation_id');
            $table->boolean('intro');
            $table->boolean('record_mention');
            $table->boolean('confrim_data');
            $table->boolean('delay_question');
            $table->boolean('mention_msg');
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
        Schema::dropIfExists('quality_evaluations');
    }
}
