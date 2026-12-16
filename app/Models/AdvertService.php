<?php

namespace App\Models;

use App\Enums\ServiceType;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AdvertService extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'type' => ServiceType::class, 'price' => 'decimal:2', 'starts_at' => 'datetime',
            'ends_at' => 'datetime', 'disabled_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query, ?DateTimeInterface $at = null): Builder
    {
        $at ??= now();

        return $query->whereNull('disabled_at')->where('starts_at', '<=', $at)->where('ends_at', '>', $at);
    }

    public function scopeRemaining(Builder $query, DateTimeInterface $at): Builder
    {
        return $query->whereNull('disabled_at')->where('ends_at', '>', $at);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function disabler()
    {
        return $this->belongsTo(User::class, 'disabled_by');
    }

    public function state(DateTimeInterface $at): string
    {
        return match (true) {
            $this->disabled_at !== null => 'Отключена',
            $this->ends_at <= $at => 'Истекла',
            $this->starts_at > $at => 'Запланирована',
            default => 'Активна',
        };
    }
}
