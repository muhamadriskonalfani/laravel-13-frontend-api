<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * Display all products belonging to authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $products = $request->user()
            ->products()
            ->latest()
            ->paginate(10);

        return response()->json([
            'success' => true,
            'message' => 'Data produk berhasil diambil',
            'data' => [
                'products' => $products->getCollection()
                    ->map(fn ($product) => (new ProductResource($product))->resolve())
                    ->all(),

                'pagination' => [
                    'current_page' => $products->currentPage(),
                    'last_page' => $products->lastPage(),
                    'per_page' => $products->perPage(),
                    'total' => $products->total(),
                ],
            ],
        ]);
    }

    /**
     * Store a new product.
     */
    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = $request->user()
            ->products()
            ->create($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil dibuat',
            'data' => [
                'product' => (new ProductResource($product))->resolve(),
            ],
        ], 201);
    }

    /**
     * Display a specific product.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $product = $request->user()
            ->products()
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'message' => 'Detail produk berhasil diambil',
            'data' => [
                'product' => (new ProductResource($product))->resolve(),
            ],
        ]);
    }

    /**
     * Update a specific product.
     */
    public function update(
        UpdateProductRequest $request,
        int $id
    ): JsonResponse {
        $product = $request->user()
            ->products()
            ->findOrFail($id);

        $product->update($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil diperbarui',
            'data' => [
                'product' => (new ProductResource($product->refresh()))->resolve(),
            ],
        ]);
    }

    /**
     * Delete a specific product.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $product = $request->user()
            ->products()
            ->findOrFail($id);

        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil dihapus',
            'data' => null,
        ]);
    }
}
