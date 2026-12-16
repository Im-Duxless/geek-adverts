<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Панель модерации') · Гик-барахолка</title>
    <link rel="stylesheet" href="{{ asset('panel.css') }}">
</head>
<body>
@auth
<header class="topbar">
    <div class="wrap nav">
        <a class="brand" href="{{ route('home') }}"><span class="brand-icon" aria-hidden="true">Г</span> Гик-барахолка</a>
        <nav aria-label="Главное меню">
            <a @class(['current' => request()->routeIs('home')]) href="{{ route('home') }}">Главная</a>
            <a @class(['current' => request()->routeIs('adverts.*')]) href="{{ route('adverts.index') }}">Объявления
                <span class="number">{{ $moderationCount ?? $statuses[\App\Enums\AdvertStatus::Moderation->value] ?? \App\Models\Advert::where('status', \App\Enums\AdvertStatus::Moderation)->count() }}</span>
            </a>
            <a @class(['current' => request()->routeIs('categories.*')]) href="{{ route('categories.index') }}">Категории</a>
            <a @class(['current' => request()->routeIs('users.*')]) href="{{ route('users.index') }}">Пользователи</a>
        </nav>
        <form class="account" action="{{ route('logout') }}" method="post">
            @csrf <span>{{ auth()->user()->name }}</span><button class="secondary" type="submit">Выйти</button>
        </form>
    </div>
</header>
@endauth
<main @class(['wrap content', 'guest' => auth()->guest()])>
    @if(session('notice')) <div class="notice" role="status">{{ session('notice') }}</div> @endif
    @if($errors->any())
        <div class="error" role="alert"><ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>
    @endif
    @yield('content')
</main>
</body>
</html>
