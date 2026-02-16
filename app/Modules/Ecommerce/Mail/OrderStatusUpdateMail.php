<?php

namespace App\Modules\Ecommerce\Mail;

use App\Modules\Ecommerce\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OrderStatusUpdateMail extends Mailable
{
    use Queueable, SerializesModels;

    public $order;
    public $companyName;
    public $currencySymbol;
    public $oldStatus;
    public $newStatus;

    /**
     * Create a new message instance.
     */
    public function __construct(Order $order, $oldStatus = null)
    {
        $this->order = $order;
        $this->oldStatus = $oldStatus;
        $this->newStatus = $order->order_status;
        $this->companyName = \App\Models\Setting::get('company_name', 'Pharmacy Care');
        $currency = \App\Models\Setting::get('currency', 'USD');
        $this->currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
    }

    /**
     * Build the message.
     */
    public function build()
    {
        $subject = 'Order Status Updated - ' . $this->order->order_number;
        
        return $this->subject($subject)
            ->view('ecommerce::mail.order-status-update')
            ->with([
                'order' => $this->order,
                'companyName' => $this->companyName,
                'currencySymbol' => $this->currencySymbol,
                'oldStatus' => $this->oldStatus,
                'newStatus' => $this->newStatus,
            ]);
    }
}

