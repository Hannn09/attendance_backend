<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'date', 'shift_name'])]
class Schedule extends Model
{
    protected $table = 'schedules';

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
