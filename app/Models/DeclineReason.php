<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeclineReason extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['requires_comment' => 'boolean'];
    }
}
