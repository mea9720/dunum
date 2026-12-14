<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'phone',
        'email',
        'type', // individual | office
        'notes',
        'location',
        'user_id',
        'is_suspended'
    ];

    protected $casts = [
        'is_suspended' => 'boolean'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
