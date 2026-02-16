<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * TransactionEvent - Fired for all financial transactions
 * 
 * This event is triggered for:
 * - Sales (income)
 * - Purchases (expenses)
 * - Refunds
 * - Payments
 * 
 * Modules like Accounting can listen to this event to create ledger entries automatically.
 */
class TransactionEvent
{
    use Dispatchable, SerializesModels;

    public string $type; // 'sale', 'purchase', 'refund', 'payment', etc.
    public float $amount;
    public string $currency;
    public ?int $storeId;
    public string $referenceType; // Model class name (e.g., 'App\Modules\Pos\Models\Sale')
    public int $referenceId; // Model ID
    public array $metadata; // Additional transaction data

    /**
     * Create a new event instance.
     */
    public function __construct(
        string $type,
        float $amount,
        string $currency = 'USD',
        ?int $storeId = null,
        string $referenceType = '',
        int $referenceId = 0,
        array $metadata = []
    ) {
        $this->type = $type;
        $this->amount = $amount;
        $this->currency = $currency;
        $this->storeId = $storeId;
        $this->referenceType = $referenceType;
        $this->referenceId = $referenceId;
        $this->metadata = $metadata;
    }
}
