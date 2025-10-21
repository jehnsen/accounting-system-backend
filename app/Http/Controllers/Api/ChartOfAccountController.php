<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChartOfAccount\StoreChartOfAccountRequest;
use App\Http\Requests\ChartOfAccount\UpdateChartOfAccountRequest;
use App\Http\Resources\ChartOfAccountResource;
use App\Models\ChartOfAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChartOfAccountController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $accounts = ChartOfAccount::where('business_id', $request->current_business_id)
            ->orderBy('code')
            ->get();

        return response()->json([
            'data' => ChartOfAccountResource::collection($accounts)
        ]);
    }

    public function store(StoreChartOfAccountRequest $request): JsonResponse
    {
        $account = ChartOfAccount::create([
            'business_id' => $request->current_business_id,
            'is_system_account' => false,
            ...$request->validated(),
        ]);

        return response()->json([
            'data' => new ChartOfAccountResource($account)
        ], 201);
    }

    public function show(Request $request, ChartOfAccount $chartOfAccount): JsonResponse
    {
        if ($chartOfAccount->business_id !== $request->current_business_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return response()->json([
            'data' => new ChartOfAccountResource($chartOfAccount)
        ]);
    }

    public function update(UpdateChartOfAccountRequest $request, ChartOfAccount $chartOfAccount): JsonResponse
    {
        if ($chartOfAccount->business_id !== $request->current_business_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if ($chartOfAccount->is_system_account) {
            return response()->json([
                'message' => 'Cannot modify system accounts'
            ], 403);
        }

        $chartOfAccount->update($request->validated());

        return response()->json([
            'data' => new ChartOfAccountResource($chartOfAccount)
        ]);
    }

    public function destroy(Request $request, ChartOfAccount $chartOfAccount): JsonResponse
    {
        if ($chartOfAccount->business_id !== $request->current_business_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if ($chartOfAccount->is_system_account) {
            return response()->json([
                'message' => 'Cannot delete system accounts'
            ], 403);
        }

        $chartOfAccount->delete();

        return response()->json(null, 204);
    }
}
