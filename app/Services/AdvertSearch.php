<?php

namespace App\Services;

use App\Models\Advert;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class AdvertSearch
{
    public function query(array $filters, ?DateTimeInterface $at = null): Builder
    {
        $query = Advert::query();
        $at ??= now();
        if (! empty($filters['status'])) {
            $query->whereIn('status', $filters['status']);
        }
        if ($id = $filters['category_id'] ?? null) {
            $query->where(fn ($q) => $q->where('category_id', $id)
                ->orWhereHas('category', fn ($category) => $category->where('parent_id', $id)));
        }

        foreach (['from' => '>=', 'to' => '<='] as $edge => $operator) {
            if (isset($filters['price_'.$edge])) {
                $query->where('price', $operator, $filters['price_'.$edge]);
            }
        }
        $tz = config('geek.timezone');
        if (! empty($filters['date_from'])) {
            $query->where('created_at', '>=', Carbon::parse($filters['date_from'], $tz)->utc());
        }
        if (! empty($filters['date_to'])) {
            $query->where('created_at', '<', Carbon::parse($filters['date_to'], $tz)->addDay()->utc());
        }
        if (! empty($filters['active'])) {
            $query->whereHas('services', fn ($services) => $services->active($at));
        }

        foreach (preg_split('/\s+/u', trim($filters['q'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $pattern = '%'.strtr(mb_strtolower($word), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(function (Builder $term) use ($pattern) {
                $term->whereRaw("LOWER(title) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(body) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('author', fn ($author) => $author->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern]))
                    ->orWhereHas('category', fn ($category) => $category
                        ->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereHas('parent', fn ($parent) => $parent->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern])));
            });
        }

        return $query;
    }

    public function ordering(array $filters): array
    {
        return [$filters['sort'] ?? 'created_at', $filters['direction'] ?? 'desc'];
    }

    public function ordered(Builder $query, array $filters): Builder
    {
        [$column, $direction] = $this->ordering($filters);

        return $query->orderBy($column, $direction)->orderBy('id', $direction);
    }
}
