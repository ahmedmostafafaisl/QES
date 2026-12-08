<?php

namespace App\Models;

use App\Models\Evaluation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CoordinationEvaluation extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'evaluation_id',
        'intro',
        'record_mention',
        'confrim_data',
        'confrim_order_data_price',
        'installation_site_check',
        'date_data_check',
        'other_services_check',
        'outro',
    ];
    
    public function evaluation()
    {
        return $this->belongsTo(Evaluation::class);
    }
    
}
