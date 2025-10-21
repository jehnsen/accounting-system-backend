<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\StoreVendorRequest;
use App\Http\Requests\Vendor\UpdateVendorRequest;
use App\Http\Resources\VendorResource;
use App\Models\Vendor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VendorController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $vendors = Vendor::where('business_id', $request->current_business_id)
            ->orderBy('name')
            ->paginate(15);

        return response()->json([
            'data' => VendorResource::collection($vendors->items()),
            'meta' => [
                'current_page' => $vendors->currentPage(),
                'last_page' => $vendors->lastPage(),
                'per_page' => $vendors->perPage(),
                'total' => $vendors->total(),
            ],
        ]);
    }

    public function store(StoreVendorRequest $request): JsonResponse
    {
        $vendor = Vendor::create([
            'business_id' => $request->current_business_id,
            ...$request->validated(),
        ]);

        return response()->json([
            'data' => new VendorResource($vendor)
        ], 201);
    }

    public function show(Request $request, Vendor $vendor): JsonResponse
    {
        if ($vendor->business_id !== $request->current_business_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return response()->json([
            'data' => new VendorResource($vendor)
        ]);
    }

    public function update(UpdateVendorRequest $request, Vendor $vendor): JsonResponse
    {
        if ($vendor->business_id !== $request->current_business_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $vendor->update($request->validated());

        return response()->json([
            'data' => new VendorResource($vendor)
        ]);
    }

    public function destroy(Request $request, Vendor $vendor): JsonResponse
    {
        if ($vendor->business_id !== $request->current_business_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $vendor->delete();

        return response()->json(null, 204);
    }
}
