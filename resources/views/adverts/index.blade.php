@extends('layout')
@section('title', 'Объявления')
@section('content')
<div class="heading"><h1>Объявления</h1><a class="button secondary" href="{{ route('adverts.export', $filters) }}">Скачать CSV</a></div>
<form class="card filter-grid" action="{{ route('adverts.index') }}" method="get">
    <label class="span-2">Поиск<input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Заголовок, текст, категория или автор"></label>
    <label class="span-2">Категория<select name="category_id"><option value="">Все категории</option>
        @foreach($categories as $category)<option value="{{ $category->id }}" @selected((int) ($filters['category_id'] ?? 0) === $category->id)>{{ $category->path() }}</option>@endforeach
    </select></label>
    <label>Цена от<input type="number" name="price_from" min="0" step="0.01" value="{{ $filters['price_from'] ?? '' }}"></label>
    <label>Цена до<input type="number" name="price_to" min="0" step="0.01" value="{{ $filters['price_to'] ?? '' }}"></label>
    <label>Создано с<input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"></label>
    <label>Создано по<input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"></label>
    <label>Сортировать по<select name="sort">
        @foreach(['created_at' => 'Дате создания', 'price' => 'Цене', 'views' => 'Просмотрам'] as $key => $label)
        <option value="{{ $key }}" @selected(($filters['sort'] ?? 'created_at') === $key)>{{ $label }}</option>
        @endforeach
    </select></label>
    <label>Порядок<select name="direction"><option value="desc">По убыванию</option><option value="asc" @selected(($filters['direction'] ?? '') === 'asc')>По возрастанию</option></select></label>
    <fieldset class="span-2"><legend>Статус</legend><div class="chips">
        @foreach(\App\Enums\AdvertStatus::cases() as $status)
        <label class="check"><input type="checkbox" name="status[]" value="{{ $status->value }}" @checked(in_array($status->value, $filters['status'] ?? [], true))>{{ $status->label() }}</label>
        @endforeach
    </div></fieldset>
    <label class="check span-2"><input type="checkbox" name="active" value="1" @checked($filters['active'] ?? false)>Только с активными платными услугами</label>
    <div class="actions span-2"><button>Показать</button><a class="button secondary" href="{{ route('adverts.index') }}">Сбросить</a></div>
</form>
<section class="card">
<div class="table-scroll"><table><thead><tr><th>ID</th><th>Фото</th><th>Заголовок</th><th>Категория</th><th>Цена</th><th>Автор</th><th>Статус</th><th>Просмотры</th><th>Создано</th><th>Услуги</th></tr></thead><tbody>
@forelse($adverts as $advert)
<tr>
    <td>{{ $advert->id }}</td><td>@if($advert->firstPhoto)<a href="{{ route('adverts.show', $advert) }}"><img class="thumb" src="{{ asset($advert->firstPhoto->path) }}" alt="Фото объявления" loading="lazy"></a>@else — @endif</td>
    <td><a href="{{ route('adverts.show', $advert) }}">{{ $advert->title }}</a></td><td>{{ $advert->category->path() }}</td>
    <td class="nowrap">{{ number_format($advert->price, 2, ',', ' ') }} ₸</td><td><a href="{{ route('users.show', $advert->author) }}">{{ $advert->author->name }}</a></td>
    <td><span class="pill {{ $advert->status->value }}">{{ $advert->status->label() }}</span></td>
    <td>{{ $advert->views }}</td><td>{{ \App\Support\Display::date($advert->created_at) }}</td>
    <td><div class="chips">@forelse($advert->services->unique('type') as $service)<span class="pill paid">{{ $service->type->label() }}</span>@empty — @endforelse</div></td>
</tr>
@empty <tr><td colspan="10">Объявления не найдены.</td></tr> @endforelse
</tbody></table></div>
@include('partials.pager', ['paginator' => $adverts])
</section>
@endsection
