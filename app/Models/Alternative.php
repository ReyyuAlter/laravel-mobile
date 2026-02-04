<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Alternative extends Model
{
    protected $fillable = ['name','description','latitude','longitude','address'];

    public function values()
    {
        return $this->hasMany(AlternativeValue::class);
    }
}
