@extends('layout')
@section('title', 'Вход')
@section('content')
<section class="login card">
    <div class="brand"><span class="brand-icon" aria-hidden="true">Г</span> Гик-барахолка</div>
    <h1>Вход для модератора</h1>
    @isset($lockMessage) <div class="error" role="alert">{{ $lockMessage }}</div> @endisset
    <form class="stack" method="post" action="{{ route('login') }}">
        @csrf
        <label>Телефон или email<input name="login" value="{{ old('login') }}" autocomplete="username" required autofocus></label>
        <label>Пароль<input type="password" name="password" autocomplete="current-password" required></label>
        <button>Войти</button>
    </form>
</section>
@endsection
