<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Region extends Model
{
    protected $fillable = ['governorate_id', 'name', 'name_en'];

    public function governorate()
    {
        return $this->belongsTo(Governorate::class);
    }

    public function plots()
    {
        return $this->hasMany(Plot::class);
    }
}
