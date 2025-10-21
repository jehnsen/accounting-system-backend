<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Business\StoreBusinessRequest;
use App\Http\Requests\Business\UpdateBusinessRequest;
use App\Http\Resources\BusinessResource;
use App\Models\Business;
use App\Services\ChartOfAccountSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BusinessController extends Controller
{
    /**
     * Display a listing of the user's businesses.
     */
    public function index(Request $request): JsonResponse
    {
        $businesses = $request->user()->businesses()->with('owner')->get();

        return response()->json([
            'data' => BusinessResource::collection($businesses)
        ]);
    }

    /**
     * Store a newly created business.
     */
    public function store(StoreBusinessRequest $request): JsonResponse
    {
        DB::beginTransaction();

        try {
            $business = Business::create([
                'name' => $request->name,
                'owner_id' => $request->user()->id,
            ]);

            // Attach the owner as an admin member
            $business->users()->attach($request->user()->id, ['role' => 'admin']);

            // Seed default chart of accounts
            ChartOfAccountSeeder::seedForBusiness($business);

            DB::commit();

            return response()->json([
                'data' => new BusinessResource($business->load('owner'))
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Display the specified business.
     */
    public function show(Business $business): JsonResponse
    {
        $this->authorize('view', $business);

        return response()->json([
            'data' => new BusinessResource($business->load('owner'))
        ]);
    }

    /**
     * Update the specified business.
     */
    public function update(UpdateBusinessRequest $request, Business $business): JsonResponse
    {
        $this->authorize('update', $business);

        $business->update($request->validated());

        return response()->json([
            'data' => new BusinessResource($business->load('owner'))
        ]);
    }

    /**
     * Remove the specified business.
     */
    public function destroy(Business $business): JsonResponse
    {
        $this->authorize('delete', $business);

        $business->delete();

        return response()->json(null, 204);
    }

    /**
     * Set the active business for the user.
     */
    public function select(Request $request, Business $business): JsonResponse
    {
        // Verify user is a member of this business
        if (!$request->user()->businesses->contains($business->id)) {
            return response()->json([
                'message' => 'You are not a member of this business'
            ], 403);
        }

        // Store the active business ID in the session or token
        session(['active_business_id' => $business->id]);

        return response()->json([
            'message' => 'Active business set successfully',
            'active_business' => new BusinessResource($business->load('owner'))
        ]);
    }
}
