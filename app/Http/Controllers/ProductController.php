<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeleteProductRequest;
use App\Http\Requests\ListProductsRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    public function __construct(private readonly ProductService $productService) {}

    public function import(): JsonResponse
    {
        $result = $this->productService->import();

        $status = ($result['status'] ?? null) === 'superseded' ? 202 : 200;

        return response()->json($result, $status);
    }

    public function index(ListProductsRequest $request): AnonymousResourceCollection
    {
        $products = $this->productService->list($request->validated());

        return ProductResource::collection($products);
    }

    public function show(Product $product): ProductResource
    {
        return new ProductResource($product);
    }

    public function update(UpdateProductRequest $request, Product $product): ProductResource
    {
        $product = $this->productService->update($product, $request->validated());

        return new ProductResource($product);
    }

    public function destroy(DeleteProductRequest $request, Product $product): JsonResponse
    {
        $this->productService->delete($product, $request->validated('reason'));

        return response()->json(null, 204);
    }

    public function statistics(): JsonResponse
    {
        return response()->json($this->productService->statistics());
    }
}
