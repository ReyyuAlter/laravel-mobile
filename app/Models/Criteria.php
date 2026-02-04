<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Criteria extends Model
{
    use HasFactory;

   
    protected $table = 'criterias';

    protected $fillable = ['code', 'name', 'weight', 'type'];

    public function values()
    {
        return $this->hasMany(AlternativeValue::class);
    }
}
