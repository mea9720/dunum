<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Governorate extends Model
{
    protected $fillable = ['name', 'name_en', 'code'];

    public function regions()
    {
        return $this->hasMany(Region::class);
    }

    public function plots()
    {
        return $this->hasMany(Plot::class);
    }
}
