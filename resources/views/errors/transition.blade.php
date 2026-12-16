@extends('layout')
@section('title', 'Ошибка смены статуса')
@section('content')
<h1>Статус не изменён</h1>
<div class="error" role="alert">
    <ul>@foreach($messages as $message)<li>{{ $message }}</li>@endforeach</ul>
</div>
<a class="button secondary" href="{{ route('adverts.show', $advert) }}">Вернуться к объявлению</a>
@endsection
