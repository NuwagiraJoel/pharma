<?php

namespace App\Modules\Ecommerce\Mail;

use App\Modules\Ecommerce\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OrderShippedMail extends Mailable
{
    use Queueable, SerializesModels;

    public $order;
    public $companyName;
    public $currencySymbol;
    public $trackingNumber;

    /**
     * Create a new message instance.
     */
    public function __construct(Order $order, $trackingNumber = null)
    {
        $this->order = $order;
        $this->trackingNumber = $trackingNumber;
        $this->companyName = \App\Models\Setting::get('company_name', 'Pharmacy Care');
        $currency = \App\Models\Setting::get('currency', 'USD');
        $this->currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
    }

    /**
     * Build the message.
     */
    public function build()
    {
        return $this->subject('Your Order Has Been Shipped - ' . $this->order->order_number)
            ->view('ecommerce::mail.order-shipped')
            ->with([
                'order' => $this->order,
                'companyName' => $this->companyName,
                'currencySymbol' => $this->currencySymbol,
                'trackingNumber' => $this->trackingNumber,
            ]);
    }
}

