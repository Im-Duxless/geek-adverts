<?php

namespace App\Services;

use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CategoryService
{
    public function save(?Category $category, array $data): Category
    {
        return DB::transaction(function () use ($category, $data) {
            // Lock the catalog in ID order so concurrent changes preserve the tree and slug uniqueness.
            $catalog = Category::orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $category = $category ? $catalog->get($category->id) ?? abort(404) : new Category;
            $parentId = empty($data['parent_id']) ? null : (int) $data['parent_id'];
            $parent = $catalog->get($parentId);

            if ($parentId && (! $parent || $parent->parent_id || $parentId === $category->id)) {
                throw ValidationException::withMessages(['parent_id' => 'Выберите корневую категорию.']);
            }
            if ($category->exists && $parentId !== $category->parent_id
                && $catalog->contains(fn (Category $item) => $item->parent_id === $category->id)) {
                throw ValidationException::withMessages(['parent_id' => 'Сначала перенесите подкатегории.']);
            }
            $duplicate = Category::where('parent_scope', $parentId ?? 0)->where('name', $data['name'])
                ->when($category->exists, fn ($query) => $query->whereKeyNot($category->id))->exists();
            if ($duplicate) {
                throw ValidationException::withMessages(['name' => 'У этой категории уже есть такое название.']);
            }

            $category->fill(['name' => $data['name'], 'parent_id' => $parentId]);
            if (! $category->exists) {
                $base = Str::limit(Str::slug($data['name'], '-', 'ru') ?: 'category', 125, '');
                $taken = $catalog->pluck('slug')->flip();
                $slug = $base;
                for ($suffix = 2; $taken->has($slug); $suffix++) {
                    $slug = $base.'-'.$suffix;
                }
                $category->slug = $slug;
            }
            $category->save();

            return $category;
        }, 5);
    }

    public function delete(Category $category): void
    {
        DB::transaction(function () use ($category) {
            $category = Category::lockForUpdate()->findOrFail($category->id);
            $adverts = $category->adverts()->count();
            $children = $category->children()->count();
            if ($adverts || $children) {
                throw ValidationException::withMessages([
                    'category' => "Нельзя удалить: объявлений — {$adverts}, подкатегорий — {$children}.",
                ]);
            }
            $category->delete();
        }, 5);
    }
}
