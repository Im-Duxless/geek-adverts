<?php

namespace App\Models;

use App\Enums\AdvertStatus;
use Illuminate\Database\Eloquent\Model;

class AdvertStatusHistory extends Model
{
    protected $table = 'advert_status_history';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'from_status' => AdvertStatus::class, 'to_status' => AdvertStatus::class,
            'created_at' => 'datetime',
        ];
    }

    public function moderator()
    {
        return $this->belongsTo(User::class);
    }

    public function declineReason()
    {
        return $this->belongsTo(DeclineReason::class);
    }
}
