<?php
namespace App\Services;

use App\Enums\AdvertStatus;
use App\Enums\ServiceType;
use App\Models\Advert;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ModerationService
{
    public function changeStatus(Advert $advert, User $actor, array $data): void
    {
        DB::transaction(function () use ($advert, $actor, $data) {
            $advert = Advert::lockForUpdate()->findOrFail($advert->id);
            $before = $advert->status;
            $target = AdvertStatus::from($data['status']);
            if ($before->value !== $data['expected_status']) {
                throw ValidationException::withMessages(['status' => 'Статус объявления уже изменён другим модератором']);
            }
            if (!in_array($target, $before->targets(), true)) {
                throw ValidationException::withMessages(['status' => 'Этот переход статуса недоступен.']);
            }

            $at = now();
            $advert->status = $target;
            if ($target === AdvertStatus::Published) {
                $advert->published_at ??= $at;
            }
            if ($before === AdvertStatus::Published && $target === AdvertStatus::Declined) {
                $advert->services()->remaining($at)->update(['disabled_at' => $at, 'disabled_by' => $actor->id]);
            }
            $advert->save();
            $advert->history()->create([
                'moderator_id' => $actor->id, 'from_status' => $before, 'to_status' => $target,
                'decline_reason_id' => $data['decline_reason_id'] ?? null,
                'comment' => $target === AdvertStatus::Declined ? ($data['comment'] ?? null) : null,
                'created_at' => $at,
            ]);
        }, 5);
    }

    public function attach(Advert $advert, User $actor, ServiceType $type): int
    {
        return DB::transaction(function () use ($advert, $actor, $type) {
            $advert = Advert::lockForUpdate()->findOrFail($advert->id);
            if ($advert->status !== AdvertStatus::Published) {
                throw ValidationException::withMessages(['type' => 'Услуги доступны опубликованным объявлениям.']);
            }
            $at = now();
            $last = $advert->services()->remaining($at)->where('type', $type)->orderByDesc('ends_at')->first();
            $start = $last?->ends_at ?? $at;
            $tariff = config('geek.services.'.$type->value);

            return $advert->services()->create([
                'type' => $type, 'starts_at' => $start, 'ends_at' => $start->copy()->addDays($tariff['days']),
                'price' => $tariff['price'], 'created_by' => $actor->id, 'attached_at' => $at,
            ])->id;
        }, 5);
    }

    public function disable(Advert $advert, User $actor, int $serviceId): void
    {
        DB::transaction(function () use ($advert, $actor, $serviceId) {
            $advert = Advert::lockForUpdate()->findOrFail($advert->id);
            $service = $advert->services()->findOrFail($serviceId);
            $at = now();
            if ($service->disabled_at || $service->ends_at <= $at) {
                return;
            }
            $advert->services()->remaining($at)->where('type', $service->type)
                ->where(fn ($query) => $query->whereKey($serviceId)->orWhere('starts_at', '>', $at))
                ->update(['disabled_at' => $at, 'disabled_by' => $actor->id]);
        }, 5);
    }
}


