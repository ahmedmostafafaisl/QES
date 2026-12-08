<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class QualityEvaluation extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'evaluation_id',
        'intro',
        'record_mention',
        'confrim_data',
        'delay_question',
        'mention_msg',
        'other_services_check',
        'outro',
    ];

    public function evaluation()
    {
        return $this->belongsTo(Evaluation::class);
    }
}
