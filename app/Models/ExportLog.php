<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExportLog extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['filters' => 'array', 'created_at' => 'datetime'];
    }

    public function moderator()
    {
        return $this->belongsTo(User::class);
    }
}
