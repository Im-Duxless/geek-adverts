@extends('layout')
@section('title', $advert->title)
@section('content')
<a class="back" href="{{ route('adverts.index') }}">← Объявления</a>
<div class="heading"><h1>{{ $advert->title }}</h1><span class="pill {{ $advert->status->value }}">{{ $advert->status->label() }}</span></div>
<div class="columns detail">
    <section class="card">
        <h2>Объявление №{{ $advert->id }}</h2>
        <dl class="facts">
            <div><dt>Категория</dt><dd>{{ $advert->category->path() }}</dd></div><div><dt>Цена</dt><dd>{{ number_format($advert->price, 2, ',', ' ') }} ₸</dd></div>
            <div><dt>Просмотров</dt><dd>{{ $advert->views }}</dd></div><div><dt>Создано</dt><dd>{{ \App\Support\Display::date($advert->created_at) }}</dd></div>
            <div><dt>Опубликовано</dt><dd>{{ \App\Support\Display::date($advert->published_at) ?: '—' }}</dd></div>
        </dl>
        <p class="body-text">{{ $advert->body }}</p>
        <div class="gallery">@foreach($advert->photos as $photo)<a href="{{ asset($photo->path) }}" target="_blank" rel="noopener"><img src="{{ asset($photo->path) }}" alt="Открыть фото {{ $loop->iteration }}"></a>@endforeach</div>
    </section>
    <section class="card">
        <h2>Автор</h2>
        <p><a href="{{ route('users.show', $advert->author) }}">{{ $advert->author->name }}</a> · ID {{ $advert->author->id }}</p>
        <p>{{ \App\Support\Display::phone($advert->author->phone) }}<br>{{ $advert->author->email }}</p>
        <div class="chips">@foreach(\App\Enums\AdvertStatus::cases() as $status)<span class="pill {{ $status->value }}">{{ $status->label() }} · {{ $counts[$status->value] ?? 0 }}</span>@endforeach</div>
    </section>
</div>
@if($advert->status->targets())
<section class="card"><h2>Смена статуса</h2>
    @foreach($advert->status->targets() as $target)
    <form class="filters transition" action="{{ route('adverts.status', $advert) }}" method="post">
        @csrf
        <input type="hidden" name="expected_status" value="{{ $advert->status->value }}">
        <input type="hidden" name="status" value="{{ $target->value }}">
        @if($target === \App\Enums\AdvertStatus::Declined)
            <label>Причина<select name="decline_reason_id" required><option value="">Выберите причину</option>
            @foreach($reasons as $reason)<option value="{{ $reason->id }}" @selected((int) old('decline_reason_id') === $reason->id)>{{ $reason->name }}</option>@endforeach
            </select></label>
            <label>Комментарий (обязателен для «Другое»)<textarea name="comment" rows="2" maxlength="2000">{{ old('comment') }}</textarea></label>
            <button class="danger">Отклонить</button>
        @else <button>Опубликовать</button> @endif
    </form>
    @endforeach
</section>
@endif
<section class="card"><h2>История статусов</h2>
    <div class="table-scroll"><table><thead><tr><th>Дата</th><th>Модератор</th><th>Было</th><th>Стало</th><th>Причина и комментарий</th></tr></thead><tbody>
    @forelse($history as $entry)<tr><td>{{ \App\Support\Display::date($entry->created_at) }}</td><td>{{ $entry->moderator->name }}</td><td>{{ $entry->from_status->label() }}</td><td>{{ $entry->to_status->label() }}</td><td>{{ $entry->declineReason?->name }}@if($entry->comment)<br>{{ $entry->comment }}@endif</td></tr>
    @empty <tr><td colspan="5">Статус ещё не менялся.</td></tr>@endforelse
    </tbody></table></div>
    @include('partials.pager', ['paginator' => $history, 'label' => 'Страницы истории'])
</section>
<section class="card"><h2>Платные услуги</h2>
@if($advert->status === \App\Enums\AdvertStatus::Published)
    <form class="filters transition" method="post" action="{{ route('adverts.services.attach', $advert) }}">
        @csrf <label>Тариф<select name="type" required>
        @foreach(\App\Enums\ServiceType::cases() as $type)
        @php($tariff = config('geek.services.'.$type->value))
        <option value="{{ $type->value }}">{{ $type->label() }} · {{ $tariff['days'] }} дн. · {{ $tariff['price'] }} ₸</option>
        @endforeach
        </select></label><button>Подключить</button>
    </form>
@endif
<div class="table-scroll"><table><thead><tr><th>Услуга</th><th>Начало</th><th>Окончание</th><th>Цена</th><th>Подключил</th><th>Состояние</th><th>Действия</th></tr></thead><tbody>
@php($at = now())
@forelse($services as $service)
<tr><td>{{ $service->type->label() }}</td><td>{{ \App\Support\Display::date($service->starts_at) }}</td><td>{{ \App\Support\Display::date($service->ends_at) }}</td>
<td>{{ $service->price }} ₸</td><td>{{ $service->creator->name }}</td>
<td>{{ $service->state($at) }} @if($service->disabled_at)<br>{{ \App\Support\Display::date($service->disabled_at) }} · {{ $service->disabler?->name }}@endif</td>
<td>@if(!$service->disabled_at && $service->ends_at > $at)
    <form method="post" action="{{ route('adverts.services.disable', [$advert, $service->id]) }}" onsubmit="return confirm('Отключить услугу и её запланированные продления?')">@csrf @method('DELETE')<button class="danger compact">Отключить</button></form>
@else — @endif</td></tr>
@empty <tr><td colspan="7">Услуг пока нет.</td></tr>@endforelse
</tbody></table></div>
@include('partials.pager', ['paginator' => $services, 'label' => 'Страницы услуг'])
</section>
@endsection
