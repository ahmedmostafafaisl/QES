<?php

namespace App\Models;

use App\Models\Evaluation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MultiEvaluation extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'evaluation_id',
        'intro',
        'record_mention',
        'confrim_data',
        'cur_last_maintenance',
        'maintenance_price',
        'date_data_check',
        'mention_msg',
        'other_services_mention',
        'social_media_rate',
        'outro',
    ];

    public function evaluation()
    {
        return $this->belongsTo(Evaluation::class);
    }
}
