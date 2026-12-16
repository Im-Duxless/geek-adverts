@if($paginator->hasPages())
<nav class="pager" aria-label="{{ $label ?? 'Страницы' }}">
    @if($paginator->previousPageUrl())<a class="button secondary" href="{{ $paginator->previousPageUrl() }}">← Назад</a>@endif
    <span>Страница {{ $paginator->currentPage() }} из {{ $paginator->lastPage() }} · всего {{ $paginator->total() }}</span>
    @if($paginator->nextPageUrl())<a class="button secondary" href="{{ $paginator->nextPageUrl() }}">Дальше →</a>@endif
</nav>
@endif
