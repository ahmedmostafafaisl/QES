<?php

namespace App\Models;

use App\Models\Evaluation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SalesEvaluation extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'evaluation_id',
        'intro',
        'record_mention',
        'confrim_data',
        'confrim_order_data',
        'products_price',
        'installation_site_check',
        'other_products_mention',
        'date_data_check',
        'other_services_check',
        'mention_msg',
        'social_media_rate',
        'outro',
        
    ];

    public function evaluation()
    {
        return $this->belongsTo(Evaluation::class);
    }
    
}
