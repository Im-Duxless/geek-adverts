@extends('layout')
@section('title', 'Категории')
@section('content')
<div class="heading"><h1>Категории</h1><a class="button" href="{{ route('categories.create') }}">Добавить категорию</a></div>
<section class="card">
<div class="table-scroll"><table><thead><tr><th>ID</th><th>Название</th><th>Slug</th><th>Опубликовано</th><th>Всего</th><th>Действия</th></tr></thead><tbody>
@forelse($categories as $category)
<tr>
    <td>{{ $category->id }}</td>
    <td @class(['child' => $category->parent_id])>
        @if($category->parent)<span aria-hidden="true">↳</span> <span class="muted">{{ $category->parent->name }} /</span> @endif
        {{ $category->name }}
    </td>
    <td><code>{{ $category->slug }}</code></td><td>{{ $category->published }}</td><td>{{ $category->total }}</td>
    <td class="actions"><a href="{{ route('categories.edit', $category) }}">Изменить</a>
        <form action="{{ route('categories.destroy', $category) }}" method="post" onsubmit="return confirm('Удалить категорию?')">
            @csrf @method('DELETE') <button class="danger compact">Удалить</button>
        </form>
    </td>
</tr>
@empty <tr><td colspan="6">Категорий пока нет.</td></tr> @endforelse
</tbody></table></div>
@include('partials.pager', ['paginator' => $categories])
</section>
@endsection
