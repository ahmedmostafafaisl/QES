<?php

namespace App\Models;

use App\Models\Department;
use App\Models\Evaluation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Extension extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'department_id',
        'route',
        'employee_number',
        'name',
    ];

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function evaluations()
    {
        return $this->belongsTo(Evaluation::class);
    }
}
