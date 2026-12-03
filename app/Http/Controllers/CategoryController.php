<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    // Menampilkan semua kategori
    public function index(Request $request)
    {
        $categories = $request->user()
            ->categories()
            ->withCount('products')
            ->latest()
            ->paginate(10);

        return response()->json([
            'success' => true,
            'message' => 'Categories retrieved successfully',
            'data' => CategoryResource::collection($categories),
            'meta' => [
                'current_page' => $categories->currentPage(),
                'last_page' => $categories->lastPage(),
                'per_page' => $categories->perPage(),
                'total' => $categories->total(),
            ],
        ]);
    }

    // Menambahkan kategori
    public function store(StoreCategoryRequest $request)
    {
        $category = $request->user()
            ->categories()
            ->create($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Category created successfully',
            'data' => new CategoryResource($category),
        ], 201);
    }

    // Menampilkan detail kategori
    public function show(Request $request, int $id)
    {
        $category = $request->user()
            ->categories()
            ->withCount('products')
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'message' => 'Category retrieved successfully',
            'data' => new CategoryResource($category),
        ]);
    }

    // Memperbarui kategori
    public function update(UpdateCategoryRequest $request, int $id)
    {
        $category = $request->user()
            ->categories()
            ->findOrFail($id);

        $category->update($request->validated());

        $category->loadCount('products');

        return response()->json([
            'success' => true,
            'message' => 'Category updated successfully',
            'data' => new CategoryResource($category),
        ]);
    }

    // Menghapus kategori
    public function destroy(Request $request, int $id)
    {
        $category = $request->user()
            ->categories()
            ->findOrFail($id);

        $category->delete();

        return response()->json([
            'success' => true,
            'message' => 'Category deleted successfully',
            'data' => null,
        ]);
    }
}
