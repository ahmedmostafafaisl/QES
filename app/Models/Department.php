<?php

namespace App\Models;

use App\Models\Call;
use App\Models\Extension;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Department extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'form_type',
    ];

    public function extensions()
    {
        return $this->hasMany(Extension::class);
    }
    public function calls()
    {
        return $this->hasMany(Call::class);
    }
    public function users()
    {
        return $this->hasMany(User::class);
    }
    public function evaluations()
    {
        return $this->hasMany(Evaluation::class);
    }
    
}

