<?php

namespace App\Models;

use App\Models\Evaluation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Call extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = [
        'department_id',
        'duration',
        'call_from',
        'call_to',
        'uid',
        'call_date',
        'status',
    ];

    public function evaluation()
    {
        return $this->hasOne(Evaluation::class);
    }
    public function department()
    {
        return $this->belongsTo(Department::class);
    }
}
