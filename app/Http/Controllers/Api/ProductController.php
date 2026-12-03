<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;
use Illuminate\Http\Request;
use Intervention\Image\Encoders\WebpEncoder;

class ProductController extends Controller
{
    /**
     * Display all products belonging to authenticated user.
     */
    // public function index(Request $request): JsonResponse
    // {
    //     $products = $request->user()
    //         ->products()
    //         ->latest()
    //         ->paginate(10);

    //     return response()->json([
    //         'success' => true,
    //         'message' => 'Data produk berhasil diambil',
    //         'data' => [
    //             'products' => $products->getCollection()
    //                 ->map(fn ($product) => (new ProductResource($product))->resolve())
    //                 ->all(),

    //             'pagination' => [
    //                 'current_page' => $products->currentPage(),
    //                 'last_page' => $products->lastPage(),
    //                 'per_page' => $products->perPage(),
    //                 'total' => $products->total(),
    //             ],
    //         ],
    //     ]);
    // }
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => [ 'nullable', 'numeric', 'min:0', 'gte:min_price', ],
            'stock' => ['nullable', 'in:available,out_of_stock'],
            'sort_by' => [ 'nullable', 'in:name,price,stock,created_at', ],
            'sort_direction' => [ 'nullable', 'in:asc,desc', ],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'category_id' => ['nullable', 'integer'],
        ]);

        $query = $request->user()->products();

        $query->with('category');

        // Search
        if (!empty($validated['search'])) {
            $search = $validated['search'];

            $query->where(function ($q) use ($search) {
                $q->where('name', 'ILIKE', "%{$search}%")
                    ->orWhere('description', 'ILIKE', "%{$search}%");
            });
        }

        // Filter harga minimum
        if (isset($validated['min_price'])) {
            $query->where('price', '>=', $validated['min_price']);
        }

        // Filter harga maksimum
        if (isset($validated['max_price'])) {
            $query->where('price', '<=', $validated['max_price']);
        }

        // Filter stok
        if (isset($validated['stock'])) {
            if ($validated['stock'] === 'available') {
                $query->where('stock', '>', 0);
            } else {
                $query->where('stock', 0);
            }
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // Sorting
        $sortBy = $validated['sort_by'] ?? 'created_at';
        $sortDirection = $validated['sort_direction'] ?? 'desc';

        $query->orderBy($sortBy, $sortDirection);

        // Pagination
        $products = $query->paginate( $validated['per_page'] ?? 10 );

        return response()->json([
            'success' => true,
            'message' => 'Data produk berhasil diambil',
            'data' => ProductResource::collection($products->items()),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    /**
     * Store a new product.
     */
    // public function store(StoreProductRequest $request): JsonResponse
    // {
    //     $product = $request->user()
    //         ->products()
    //         ->create($request->validated());

    //     return response()->json([
    //         'success' => true,
    //         'message' => 'Produk berhasil dibuat',
    //         'data' => [
    //             'product' => (new ProductResource($product))->resolve(),
    //         ],
    //     ], 201);
    // }
    public function store(StoreProductRequest $request): JsonResponse
    {
        $data = $request->validated();

        if ($request->hasFile('image')) {
            $data['image'] = $this->uploadImage(
                $request->file('image')
            );
        }

        $product = $request->user()
            ->products()
            ->create($data);

        $product->load('category');

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil dibuat.',
            'data' => new ProductResource($product),
        ], 201);
    }

    /**
     * Display a specific product.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $product = $request->user()
            ->products()
            ->with('category')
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
    // public function update(
    //     UpdateProductRequest $request,
    //     int $id
    // ): JsonResponse {
    //     $product = $request->user()
    //         ->products()
    //         ->findOrFail($id);

    //     $product->update($request->validated());

    //     return response()->json([
    //         'success' => true,
    //         'message' => 'Produk berhasil diperbarui',
    //         'data' => [
    //             'product' => (new ProductResource($product->refresh()))->resolve(),
    //         ],
    //     ]);
    // }
    public function update(UpdateProductRequest $request, int $id): JsonResponse 
    {
        $product = $request->user()
            ->products()
            ->findOrFail($id);

        $data = $request->validated();

        if ($request->hasFile('image')) {
            $newImage = $this->uploadImage(
                $request->file('image')
            );

            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }

            $data['image'] = $newImage;
        } elseif (array_key_exists('image', $data) && $data['image'] === null) {
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }

            $data['image'] = null;
        }

        $product->update($data);

        $product->load('category');

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil diperbarui.',
            'data' => new ProductResource($product->refresh()),
        ]);
    }

    /**
     * Delete a specific product.
     */
    // public function destroy(Request $request, int $id): JsonResponse
    // {
    //     $product = $request->user()
    //         ->products()
    //         ->findOrFail($id);

    //     $product->delete();

    //     return response()->json([
    //         'success' => true,
    //         'message' => 'Produk berhasil dihapus',
    //         'data' => null,
    //     ]);
    // }
    public function destroy(Request $request, int $id): JsonResponse
    {
        $product = $request->user()
            ->products()
            ->findOrFail($id);

        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'Product deleted successfully.',
            'data' => null,
        ]);
    }

    /**
     * Method for upload image 
     */
    private function uploadImage($file): string
    {
        $filename = Str::uuid() . '.webp';

        $image = Image::decode($file)
            ->cover(800, 800)
            ->encode(new WebpEncoder(quality: 80));

        $path = 'products/' . $filename;

        Storage::disk('public')->put($path, (string) $image);

        return $path;
    }
}
