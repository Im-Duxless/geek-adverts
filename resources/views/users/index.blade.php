@extends('layout')
@section('title', 'Пользователи')
@section('content')
<h1>Пользователи</h1>
<form class="card filters" method="get">
    <label>Поиск по ID, телефону или email<input name="q" value="{{ $filters['q'] ?? '' }}"></label>
    <label>Опубликованные объявления<select name="direction">
        <option value="">По ID пользователя</option>
        <option value="desc" @selected(($filters['direction'] ?? '') === 'desc')>Сначала больше</option>
        <option value="asc" @selected(($filters['direction'] ?? '') === 'asc')>Сначала меньше</option>
    </select></label><button>Найти</button><a class="button secondary" href="{{ route('users.index') }}">Сбросить</a>
</form>
<section class="card">
<div class="table-scroll"><table><thead><tr><th>ID</th><th>Имя</th><th>Телефон</th><th>Email</th><th>Роль</th><th>Опубликовано</th><th>Регистрация</th></tr></thead><tbody>
@forelse($users as $user)
<tr><td>{{ $user->id }}</td><td><a href="{{ route('users.show', $user) }}">{{ $user->name }}</a></td>
    <td>{{ \App\Support\Display::phone($user->phone) }}</td><td>{{ $user->email }}</td><td>{{ $user->role->label() }}</td>
    <td>{{ $user->published }}</td><td>{{ \App\Support\Display::date($user->created_at) }}</td></tr>
@empty <tr><td colspan="7">Пользователи не найдены.</td></tr> @endforelse
</tbody></table></div>
@include('partials.pager', ['paginator' => $users])
</section>
@endsection
