<?php

namespace App\Traits;

use App\Models\Invoice;

/**
 * Trait for models that generate invoices (Sales, E-commerce Orders, etc.)
 * This ensures all invoices are centralized in one table for unified reporting
 */
trait HasInvoice
{
    /**
     * Get the invoice record for this model
     */
    public function invoice()
    {
        return $this->morphOne(Invoice::class, 'invoiceable');
    }

    /**
     * Create or update invoice record
     */
    public function syncInvoice(array $data = []): Invoice
    {
        $invoiceData = array_merge([
            'invoice_no' => $this->invoice_no ?? $this->generateInvoiceNo(),
            'type' => $this->getInvoiceType(),
            'subtotal' => $this->subtotal ?? 0,
            'tax_amount' => $this->tax_amount ?? 0,
            'discount_amount' => $this->discount_amount ?? 0,
            'grand_total' => $this->grand_total ?? 0,
            'currency' => $this->currency ?? 'USD',
            'status' => $this->status ?? 'completed',
            'store_id' => $this->store_id ?? null,
            'invoiceable_type' => get_class($this),
            'invoiceable_id' => $this->id,
        ], $data);

        return $this->invoice()->updateOrCreate(
            [
                'invoiceable_type' => get_class($this),
                'invoiceable_id' => $this->id,
            ],
            $invoiceData
        );
    }

    /**
     * Get invoice type (e.g., 'sale', 'purchase', 'order')
     */
    protected function getInvoiceType(): string
    {
        // Default implementation - can be overridden in model
        $className = class_basename($this);
        return strtolower($className);
    }

    /**
     * Generate invoice number if not exists
     */
    protected function generateInvoiceNo(): string
    {
        $prefix = strtoupper(substr($this->getInvoiceType(), 0, 3));
        return $prefix . '-' . now()->format('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(6));
    }
}

