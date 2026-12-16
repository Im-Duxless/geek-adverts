<?php

namespace App\Models;

use App\Enums\AdvertStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Advert extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['status' => AdvertStatus::class, 'price' => 'decimal:2', 'published_at' => 'datetime'];
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function photos()
    {
        return $this->hasMany(AdvertPhoto::class)->orderBy('position');
    }

    public function firstPhoto()
    {
        return $this->hasOne(AdvertPhoto::class)->ofMany('position', 'min');
    }

    public function services()
    {
        return $this->hasMany(AdvertService::class);
    }

    public function activeServices()
    {
        return $this->services()->active();
    }

    public function history()
    {
        return $this->hasMany(AdvertStatusHistory::class)->latest('created_at')->orderByDesc('id');
    }
}
