<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Bill\StoreBillRequest;
use App\Http\Requests\Bill\UpdateBillRequest;
use App\Http\Resources\BillResource;
use App\Models\Bill;
use App\Models\BillLine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BillController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $bills = Bill::where('business_id', $request->current_business_id)
            ->with(['vendor', 'lines'])
            ->orderBy('date', 'desc')
            ->paginate(15);

        return response()->json([
            'data' => BillResource::collection($bills->items()),
            'meta' => [
                'current_page' => $bills->currentPage(),
                'last_page' => $bills->lastPage(),
                'per_page' => $bills->perPage(),
                'total' => $bills->total(),
            ],
        ]);
    }

    public function store(StoreBillRequest $request): JsonResponse
    {
        return DB::transaction(function () use ($request) {
            $bill = Bill::create([
                'business_id' => $request->current_business_id,
                'vendor_id' => $request->vendor_id,
                'date' => $request->date,
                'due_date' => $request->due_date,
                'status' => $request->status ?? 'Draft',
                'tax' => $request->tax ?? 0,
            ]);

            foreach ($request->lines as $lineData) {
                BillLine::create([
                    'bill_id' => $bill->id,
                    'description' => $lineData['description'],
                    'quantity' => $lineData['quantity'],
                    'unit_price' => $lineData['unit_price'],
                ]);
            }

            $bill->calculateTotals();
            $bill->load(['vendor', 'lines']);

            return response()->json([
                'data' => new BillResource($bill)
            ], 201);
        });
    }

    public function show(Request $request, Bill $bill): JsonResponse
    {
        if ($bill->business_id !== $request->current_business_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $bill->load(['vendor', 'lines']);

        return response()->json([
            'data' => new BillResource($bill)
        ]);
    }

    public function update(UpdateBillRequest $request, Bill $bill): JsonResponse
    {
        if ($bill->business_id !== $request->current_business_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return DB::transaction(function () use ($request, $bill) {
            $bill->update($request->only(['vendor_id', 'date', 'due_date', 'status', 'tax']));

            if ($request->has('lines')) {
                // Delete existing lines and recreate
                $bill->lines()->delete();

                foreach ($request->lines as $lineData) {
                    BillLine::create([
                        'bill_id' => $bill->id,
                        'description' => $lineData['description'],
                        'quantity' => $lineData['quantity'],
                        'unit_price' => $lineData['unit_price'],
                    ]);
                }

                $bill->calculateTotals();
            }

            $bill->load(['vendor', 'lines']);

            return response()->json([
                'data' => new BillResource($bill)
            ]);
        });
    }

    public function destroy(Request $request, Bill $bill): JsonResponse
    {
        if ($bill->business_id !== $request->current_business_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $bill->delete();

        return response()->json(null, 204);
    }
}
