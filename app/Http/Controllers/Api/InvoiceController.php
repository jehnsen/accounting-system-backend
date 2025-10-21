<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Invoice\StoreInvoiceRequest;
use App\Http\Requests\Invoice\UpdateInvoiceRequest;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $invoices = Invoice::where('business_id', $request->current_business_id)
            ->with(['customer', 'lines'])
            ->orderBy('date', 'desc')
            ->paginate(15);

        return response()->json([
            'data' => InvoiceResource::collection($invoices->items()),
            'meta' => [
                'current_page' => $invoices->currentPage(),
                'last_page' => $invoices->lastPage(),
                'per_page' => $invoices->perPage(),
                'total' => $invoices->total(),
            ],
        ]);
    }

    public function store(StoreInvoiceRequest $request): JsonResponse
    {
        return DB::transaction(function () use ($request) {
            $invoice = Invoice::create([
                'business_id' => $request->current_business_id,
                'customer_id' => $request->customer_id,
                'date' => $request->date,
                'due_date' => $request->due_date,
                'status' => $request->status ?? 'Draft',
                'tax' => $request->tax ?? 0,
            ]);

            foreach ($request->lines as $lineData) {
                InvoiceLine::create([
                    'invoice_id' => $invoice->id,
                    'description' => $lineData['description'],
                    'quantity' => $lineData['quantity'],
                    'unit_price' => $lineData['unit_price'],
                ]);
            }

            $invoice->calculateTotals();
            $invoice->load(['customer', 'lines']);

            return response()->json([
                'data' => new InvoiceResource($invoice)
            ], 201);
        });
    }

    public function show(Request $request, Invoice $invoice): JsonResponse
    {
        if ($invoice->business_id !== $request->current_business_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $invoice->load(['customer', 'lines']);

        return response()->json([
            'data' => new InvoiceResource($invoice)
        ]);
    }

    public function update(UpdateInvoiceRequest $request, Invoice $invoice): JsonResponse
    {
        if ($invoice->business_id !== $request->current_business_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return DB::transaction(function () use ($request, $invoice) {
            $invoice->update($request->only(['customer_id', 'date', 'due_date', 'status', 'tax']));

            if ($request->has('lines')) {
                // Delete existing lines and recreate
                $invoice->lines()->delete();

                foreach ($request->lines as $lineData) {
                    InvoiceLine::create([
                        'invoice_id' => $invoice->id,
                        'description' => $lineData['description'],
                        'quantity' => $lineData['quantity'],
                        'unit_price' => $lineData['unit_price'],
                    ]);
                }

                $invoice->calculateTotals();
            }

            $invoice->load(['customer', 'lines']);

            return response()->json([
                'data' => new InvoiceResource($invoice)
            ]);
        });
    }

    public function destroy(Request $request, Invoice $invoice): JsonResponse
    {
        if ($invoice->business_id !== $request->current_business_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $invoice->delete();

        return response()->json(null, 204);
    }
}
