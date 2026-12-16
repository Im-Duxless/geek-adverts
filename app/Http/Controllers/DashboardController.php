<?php

namespace App\Http\Controllers;

use App\Enums\AdvertStatus;
use App\Models\Advert;
use App\Models\AdvertService;
use App\Models\ExportLog;
use App\Models\User;

class DashboardController
{
    public function __invoke()
    {
        $at = now();
        $month = $at->copy()->setTimezone(config('geek.timezone'))->startOfMonth();
        $statuses = Advert::selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $roles = User::selectRaw('role, COUNT(*) AS total')->groupBy('role')->pluck('total', 'role');
        $top = Advert::where('status', AdvertStatus::Published)->whereNotNull('published_at')
            ->selectRaw('adverts.*, views / GREATEST(1, TIMESTAMPDIFF(DAY, published_at, ?)) AS daily_views', [$at])
            ->orderByDesc('daily_views')->orderByDesc('published_at')->orderByDesc('id')->limit(5)->get();
        $active = AdvertService::active($at)->selectRaw('type, COUNT(*) AS total')->groupBy('type')->pluck('total', 'type');
        $income = AdvertService::where('attached_at', '>=', $month->copy()->utc())
            ->where('attached_at', '<', $month->copy()->addMonth()->utc())
            ->selectRaw('type, SUM(price) AS total')->groupBy('type')->pluck('total', 'type');
        $exports = ExportLog::with('moderator')->latest('created_at')->orderByDesc('id')->limit(5)->get();

        return view('dashboard', compact('statuses', 'roles', 'top', 'active', 'income', 'exports'));
    }
}
