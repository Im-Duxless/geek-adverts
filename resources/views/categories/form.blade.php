@extends('layout')
@section('title', $category->exists ? 'Редактирование категории' : 'Новая категория')
@section('content')
<a class="back" href="{{ route('categories.index') }}">← Категории</a>
<h1>{{ $category->exists ? 'Редактирование категории' : 'Новая категория' }}</h1>
<section class="card narrow">
<form class="stack" action="{{ $category->exists ? route('categories.update', $category) : route('categories.store') }}" method="post">
    @csrf @if($category->exists) @method('PUT') @endif
    <label>Название<input name="name" maxlength="120" required value="{{ old('name', $category->name) }}"></label>
    <label>Родительская категория<select name="parent_id"><option value="">Корневая категория</option>
        @foreach($parents as $parent)<option value="{{ $parent->id }}" @selected((int) old('parent_id', $category->parent_id) === $parent->id)>{{ $parent->name }}</option>@endforeach
    </select></label>
    <div class="actions"><button>Сохранить</button><a class="button secondary" href="{{ route('categories.index') }}">Отмена</a></div>
</form>
</section>
@endsection
