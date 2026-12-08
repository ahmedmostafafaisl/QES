<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEvaluationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();
            $table->string('call_id');
            $table->string('extension_id');
            $table->string('evaluator_id')->nullable();
            $table->string('supervisor_id')->nullable();
            $table->string('auditor_id')->nullable();
            $table->boolean('is_violation_evaluator')->nullable();
            $table->enum('is_violation_supervisor', ['confirmed', 'not_confirmed', 'warning'])->nullable();
            $table->enum('is_violation_auditor', ['confirmed', 'not_confirmed', 'warning'])->nullable();
            $table->text('evaluator_note')->nullable();
            $table->text('supervisor_note')->nullable();
            $table->text('auditor_note')->nullable();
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
        Schema::dropIfExists('evaluations');
    }
}
