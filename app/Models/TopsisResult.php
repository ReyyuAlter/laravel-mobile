<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TopsisResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'alternative_id',
        'score',
        'rank',
    ];

    public function alternative()
    {
        return $this->belongsTo(Alternative::class);
    }
}
