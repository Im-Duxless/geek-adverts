<?php

namespace App\Services;

use App\Models\Advert;
use App\Models\ExportLog;
use App\Models\User;
use App\Support\Display;
use Illuminate\Support\Facades\DB;

class AdvertExport
{
    public function __construct(private AdvertSearch $search) {}

    public function download(array $filters, User $actor)
    {
        $at = now();
        $filename = 'export_adverts_'.Display::date($at, 'Y-m-d_H-i').'.csv';

        return response()->streamDownload(function () use ($filters, $actor, $at) {
            [$column, $direction] = $this->search->ordering($filters);
            $query = $this->search->query($filters, $at)->toBase()
                ->selectRaw("ROW_NUMBER() OVER (ORDER BY {$column} {$direction}, id {$direction}) AS position, id AS advert_id");
            $table = 'advert_export_rows';

            // Materialize only IDs and their positions so MySQL can retain the requested sort across batches.
            DB::statement("CREATE TEMPORARY TABLE {$table} (position BIGINT PRIMARY KEY, advert_id BIGINT NOT NULL)");
            $output = fopen('php://output', 'wb');
            try {
                DB::table($table)->insertUsing(['position', 'advert_id'], $query);
                fwrite($output, "\xEF\xBB\xBF");
                $this->row($output, ['ID', 'Заголовок', 'Категория', 'Цена', 'Статус', 'Телефон', 'Email', 'Текст', 'Дата размещения', 'Услуги']);
                $count = 0;

                DB::table($table)->chunkById(500, function ($positions) use ($output, $at, &$count) {
                    $adverts = Advert::with([
                        'category.parent', 'author', 'services' => fn ($services) => $services->active($at),
                    ])->whereKey($positions->pluck('advert_id')->all())->get()->keyBy('id');

                    foreach ($positions as $position) {
                        $advert = $adverts->get($position->advert_id);
                        if (! $advert) {
                            continue;
                        }
                        $this->row($output, [
                            $advert->id, $advert->title, $advert->category->path(), $advert->price,
                            $advert->status->value, Display::phone($advert->author->phone), $advert->author->email,
                            $advert->body, Display::date($advert->published_at, 'Y-m-d H:i'),
                            $advert->services->map(fn ($service) => $service->type->value)->unique()->sort()->implode(' '),
                        ]);
                        $count++;
                    }
                }, 'position');

                ExportLog::create([
                    'moderator_id' => $actor->id, 'filters' => $filters, 'row_count' => $count, 'created_at' => $at,
                ]);
            } finally {
                fclose($output);
                DB::statement("DROP TEMPORARY TABLE IF EXISTS {$table}");
            }
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function row($output, array $values): void
    {
        fputcsv($output, $values, ';', '"', '', "\r\n");
    }
}
