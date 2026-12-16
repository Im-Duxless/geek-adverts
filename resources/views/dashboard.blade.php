@extends('layout')
@section('title', 'Главная')
@section('content')
<h1>Панель модерации</h1>
<p class="muted">{{ auth()->user()->name }}, здесь сводка по объявлениям и услугам.</p>
<div class="metrics">
    @foreach(\App\Enums\AdvertStatus::cases() as $status)
    <a class="card metric" href="{{ route('adverts.index', ['status' => [$status->value]]) }}"><span>{{ $status->label() }}</span><strong>{{ $statuses[$status->value] ?? 0 }}</strong></a>
    @endforeach
    @foreach(\App\Enums\Role::cases() as $role)
    <a class="card metric" href="{{ route('users.index') }}"><span>{{ $role->label() }}</span><strong>{{ $roles[$role->value] ?? 0 }}</strong></a>
    @endforeach
</div>
<div class="columns">
    <section class="card">
        <h2>Топ-5 по просмотрам в сутки</h2>
        <div class="table-scroll"><table><thead><tr><th>Объявление</th><th>Просмотров в сутки</th></tr></thead><tbody>
        @forelse($top as $advert)
        <tr><td><a href="{{ route('adverts.show', $advert) }}">{{ $advert->title }}</a></td><td>{{ number_format($advert->daily_views, 2, ',', ' ') }}</td></tr>
        @empty <tr><td colspan="2">Пока нет опубликованных объявлений.</td></tr> @endforelse
        </tbody></table></div>
    </section>
    <section class="card">
        <h2>Платные услуги</h2>
        <div class="table-scroll"><table><thead><tr><th>Услуга</th><th>Активно</th><th>Выручка за месяц</th></tr></thead><tbody>
        @foreach(\App\Enums\ServiceType::cases() as $type)
        <tr><td>{{ $type->label() }}</td><td>{{ $active[$type->value] ?? 0 }}</td><td>{{ number_format($income[$type->value] ?? 0, 2, ',', ' ') }} ₸</td></tr>
        @endforeach
        </tbody></table></div>
    </section>
</div>
<section class="card">
    <h2>Последние выгрузки</h2>
    <div class="table-scroll"><table><thead><tr><th>Модератор</th><th>Строк</th><th>Дата</th><th>Фильтры и сортировка</th></tr></thead><tbody>
    @forelse($exports as $export)
    <tr><td>{{ $export->moderator->name }}</td><td>{{ $export->row_count }}</td><td>{{ \App\Support\Display::date($export->created_at) }}</td><td>
        @if(array_filter($export->filters, fn ($value) => $value !== null && $value !== ''))
            <a href="{{ route('adverts.index', $export->filters) }}">Посмотреть выборку</a>
        @else Все объявления @endif
    </td></tr>
    @empty <tr><td colspan="4">Выгрузок пока нет.</td></tr> @endforelse
    </tbody></table></div>
</section>
@endsection
