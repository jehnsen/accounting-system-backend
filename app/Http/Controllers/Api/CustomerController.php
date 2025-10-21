<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreCustomerRequest;
use App\Http\Requests\Customer\UpdateCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $customers = Customer::where('business_id', $request->current_business_id)
            ->orderBy('name')
            ->paginate(15);

        return response()->json([
            'data' => CustomerResource::collection($customers->items()),
            'meta' => [
                'current_page' => $customers->currentPage(),
                'last_page' => $customers->lastPage(),
                'per_page' => $customers->perPage(),
                'total' => $customers->total(),
            ],
        ]);
    }

    public function store(StoreCustomerRequest $request): JsonResponse
    {
        $customer = Customer::create([
            'business_id' => $request->current_business_id,
            ...$request->validated(),
        ]);

        return response()->json([
            'data' => new CustomerResource($customer)
        ], 201);
    }

    public function show(Request $request, Customer $customer): JsonResponse
    {
        if ($customer->business_id !== $request->current_business_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return response()->json([
            'data' => new CustomerResource($customer)
        ]);
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): JsonResponse
    {
        if ($customer->business_id !== $request->current_business_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $customer->update($request->validated());

        return response()->json([
            'data' => new CustomerResource($customer)
        ]);
    }

    public function destroy(Request $request, Customer $customer): JsonResponse
    {
        if ($customer->business_id !== $request->current_business_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $customer->delete();

        return response()->json(null, 204);
    }
}
