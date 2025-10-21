<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Repositories\Contracts\InvoiceRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class InvoiceService
{
    public function __construct(
        private InvoiceRepositoryInterface $invoiceRepository
    ) {}

    public function getAllInvoices(int $businessId, ?string $status = null): Collection
    {
        return $this->invoiceRepository->getAllForBusiness($businessId, $status);
    }

    public function getInvoiceById(int $id, int $businessId): ?Invoice
    {
        return $this->invoiceRepository->findById($id, $businessId);
    }

    public function createInvoice(array $data, array $lines, int $businessId): Invoice
    {
        $data['business_id'] = $businessId;
        $data['status'] = $data['status'] ?? InvoiceStatus::Draft->value;

        return $this->invoiceRepository->create($data, $lines);
    }

    public function updateInvoice(int $id, array $data, ?array $lines, int $businessId): Invoice
    {
        $invoice = $this->invoiceRepository->findById($id, $businessId);

        if (!$invoice) {
            throw new \Exception('Invoice not found');
        }

        return $this->invoiceRepository->update($id, $data, $lines);
    }

    public function deleteInvoice(int $id, int $businessId): bool
    {
        $invoice = $this->invoiceRepository->findById($id, $businessId);

        if (!$invoice) {
            throw new \Exception('Invoice not found');
        }

        return $this->invoiceRepository->delete($id);
    }

    public function updateInvoiceStatus(int $id, string $status, int $businessId): Invoice
    {
        $invoice = $this->invoiceRepository->findById($id, $businessId);

        if (!$invoice) {
            throw new \Exception('Invoice not found');
        }

        return $this->invoiceRepository->updateStatus($id, $status);
    }
}
