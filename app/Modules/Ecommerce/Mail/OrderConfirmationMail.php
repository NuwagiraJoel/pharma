<?php

namespace App\Modules\Ecommerce\Mail;

use App\Modules\Ecommerce\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OrderConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public $order;
    public $companyName;
    public $currencySymbol;

    /**
     * Create a new message instance.
     */
    public function __construct(Order $order)
    {
        $this->order = $order;
        $this->companyName = \App\Models\Setting::get('company_name', 'Pharmacy Care');
        $currency = \App\Models\Setting::get('currency', 'USD');
        $this->currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
    }

    /**
     * Build the message.
     */
    public function build()
    {
        return $this->subject('Order Confirmation - ' . $this->order->order_number)
            ->view('ecommerce::mail.order-confirmation')
            ->with([
                'order' => $this->order,
                'companyName' => $this->companyName,
                'currencySymbol' => $this->currencySymbol,
            ]);
    }
}

