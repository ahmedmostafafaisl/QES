<?php

namespace App\Models;

use App\Models\Call;
use App\Models\Extension;
use App\Models\Department;
use App\Models\MultiEvaluation;
use App\Models\SalesEvaluation;
use App\Models\QualityEvaluation;
use App\Models\CoordinationEvaluation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Evaluation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'call_id',
        'department_id',
        'extension_id',
        'evaluator_id',
        'supervisor_id',
        'auditor_id',
        'is_violation_evaluator',
        'is_violation_supervisor',
        'is_violation_auditor',
        'violation_status',
        'evaluator_note',
        'supervisor_note',
        'auditor_note',
    ];


    // Accessor for created_at
    public function getCreatedAtAttribute($value)
    {
        return \Carbon\Carbon::parse($value)->format('Y-m-d H:i:s');
    }

    // Accessor for updated_at
    public function getUpdatedAtAttribute($value)
    {
        return \Carbon\Carbon::parse($value)->format('Y-m-d H:i:s');
    }


    public function call()
    {
        return $this->belongsTo(Call::class);
    }
    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function extension()
    {
        return $this->belongsTo(Extension::class);
    }

    public function multiEvaluations()
    {
        return $this->hasOne(MultiEvaluation::class);
    }

    public function salesEvaluations()
    {
        return $this->hasOne(SalesEvaluation::class);
    }

    public function coordinationEvaluations()
    {
        return $this->hasOne(CoordinationEvaluation::class);
    }

    public function qualityEvaluations()
    {
        return $this->hasOne(QualityEvaluation::class);
    }
}
