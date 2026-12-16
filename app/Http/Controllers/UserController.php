<?php

namespace App\Http\Controllers;

use App\Enums\AdvertStatus;
use App\Http\Requests\UserSearchRequest;
use App\Models\User;
use App\Support\Display;

class UserController
{
    public function index(UserSearchRequest $request)
    {
        $filters = $request->validated();
        $text = $filters['q'] ?? '';
        $query = User::withCount(['adverts as published' => fn ($adverts) => $adverts->where('status', AdvertStatus::Published)]);
        if ($text !== '') {
            $phone = Display::normalizePhone($text);
            $numericId = preg_match('/^[0-9]{1,18}$/D', $text);
            $query->where(function ($match) use ($text, $phone, $numericId) {
                $match->where('email', mb_strtolower($text));
                if ($phone) {
                    $match->orWhere('phone', $phone);
                }
                if ($numericId) {
                    $match->orWhere('id', (int) $text);
                }
            });
        }
        if (! empty($filters['direction'])) {
            $query->orderBy('published', $filters['direction']);
        }
        $users = $query->orderBy('id')->paginate(20)->withQueryString();

        return view('users.index', compact('users', 'filters'));
    }

    public function show(User $user)
    {
        $counts = $user->adverts()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $adverts = $user->adverts()->latest()->orderByDesc('id')->paginate(20);

        return view('users.show', compact('user', 'counts', 'adverts'));
    }
}
