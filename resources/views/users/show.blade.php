@extends('layout')
@section('title', $user->name)
@section('content')
<a class="back" href="{{ route('users.index') }}">← Пользователи</a>
<h1>{{ $user->name }}</h1>
<section class="card">
<dl class="facts"><div><dt>ID</dt><dd>{{ $user->id }}</dd></div><div><dt>Телефон</dt><dd>{{ \App\Support\Display::phone($user->phone) }}</dd></div>
<div><dt>Email</dt><dd>{{ $user->email }}</dd></div><div><dt>Роль</dt><dd>{{ $user->role->label() }}</dd></div><div><dt>Регистрация</dt><dd>{{ \App\Support\Display::date($user->created_at) }}</dd></div></dl>
<p class="chips">@foreach(\App\Enums\AdvertStatus::cases() as $status)<span class="pill {{ $status->value }}">{{ $status->label() }} · {{ $counts[$status->value] ?? 0 }}</span>@endforeach</p>
</section>
<section class="card"><h2>Объявления пользователя</h2>
<div class="table-scroll"><table><thead><tr><th>ID</th><th>Заголовок</th><th>Статус</th><th>Создано</th></tr></thead><tbody>
@forelse($adverts as $advert)<tr><td>{{ $advert->id }}</td><td><a href="{{ route('adverts.show', $advert) }}">{{ $advert->title }}</a></td><td>{{ $advert->status->label() }}</td><td>{{ \App\Support\Display::date($advert->created_at) }}</td></tr>
@empty <tr><td colspan="4">У пользователя пока нет объявлений.</td></tr>@endforelse
</tbody></table></div>
@include('partials.pager', ['paginator' => $adverts])
</section>
@endsection
