<?php

namespace App\Http\Controllers;

use App\Enums\AdvertStatus;
use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Support\Facades\DB;

class CategoryController
{
    public function index()
    {
        $count = DB::table('adverts')->join('categories as attached', 'attached.id', '=', 'adverts.category_id')
            ->where(fn ($query) => $query->whereColumn('attached.id', 'categories.id')
                ->orWhereColumn('attached.parent_id', 'categories.id'))->selectRaw('COUNT(*)');
        $categories = Category::with('parent')->addSelect(['total' => clone $count,
            'published' => $count->where('adverts.status', AdvertStatus::Published->value)])
            ->orderByRaw('COALESCE(parent_id, id)')->orderByRaw('parent_id IS NOT NULL')->orderBy('id')->paginate(20);

        return view('categories.index', compact('categories'));
    }

    public function create()
    {
        return $this->form(new Category);
    }

    public function edit(Category $category)
    {
        return $this->form($category);
    }

    public function store(CategoryRequest $request, CategoryService $service)
    {
        $category = $service->save(null, $request->validated());

        return $request->expectsJson() ? response()->json($category, 201) : $this->backToList('Категория создана.');
    }

    public function update(CategoryRequest $request, Category $category, CategoryService $service)
    {
        $category = $service->save($category, $request->validated());

        return $request->expectsJson() ? response()->json($category) : $this->backToList('Категория обновлена.');
    }

    public function destroy(Category $category, CategoryService $service)
    {
        $service->delete($category);

        return request()->expectsJson() ? response()->noContent() : $this->backToList('Категория удалена.');
    }

    private function form(Category $category)
    {
        $parents = Category::whereNull('parent_id')->when($category->exists, fn ($query) => $query->whereKeyNot($category->id))
            ->orderBy('name')->get();

        return view('categories.form', compact('category', 'parents'));
    }

    private function backToList(string $message)
    {
        return redirect()->route('categories.index')->with('notice', $message);
    }
}
