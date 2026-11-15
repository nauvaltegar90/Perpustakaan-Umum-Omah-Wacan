<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;

class CategoryController extends Controller
{
    public function index()
    {
        return CategoryResource::collection(
            Category::withCount('books')->orderBy('name')->get()
        );
    }

    public function store(StoreCategoryRequest $request)
    {
        $category = Category::create($request->validated())->loadCount('books');

        return (new CategoryResource($category))->response()->setStatusCode(201);
    }

    public function update(UpdateCategoryRequest $request, Category $category)
    {
        $category->update($request->validated());

        return new CategoryResource($category->loadCount('books'));
    }

    /** BR-50: jenis yang masih dipakai buku tidak boleh dihapus. */
    public function destroy(Category $category)
    {
        if ($category->books()->exists()) {
            throw BusinessRuleException::inUse();
        }

        $category->delete();

        return $this->deleted();
    }
}
