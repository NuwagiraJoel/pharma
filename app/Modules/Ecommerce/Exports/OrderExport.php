<?php

namespace App\Modules\Ecommerce\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithMapping;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Illuminate\Support\Collection;

class OrderExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithColumnWidths
{
    protected $orders;

    public function __construct(Collection $orders)
    {
        $this->orders = $orders;
    }

    public function collection()
    {
        return $this->orders;
    }

    public function headings(): array
    {
        return [
            'Order Number',
            'Order Date',
            'Customer Name',
            'Customer Email',
            'Customer Phone',
            'Shipping Address',
            'City',
            'State',
            'Postal Code',
            'Country',
            'Subtotal',
            'Shipping Cost',
            'VAT',
            'TAX/GST',
            'Discount',
            'Total',
            'Payment Method',
            'Payment Status',
            'Order Status',
            'Tracking Number',
            'Items Count',
            'Items',
        ];
    }

    public function map($order): array
    {
        $items = $order->items->map(function ($item) {
            return $item->product_name . ' (Qty: ' . $item->quantity . ')';
        })->implode('; ');

        return [
            $order->order_number,
            $order->created_at->format('Y-m-d H:i:s'),
            $order->customer_name,
            $order->customer_email,
            $order->customer_phone,
            $order->shipping_address,
            $order->shipping_city,
            $order->shipping_state ?? '',
            $order->shipping_postal_code ?? '',
            $order->shipping_country,
            number_format($order->subtotal, 2),
            number_format($order->shipping_cost, 2),
            number_format($order->vat_amount, 2),
            number_format($order->tax_amount, 2),
            number_format($order->discount_amount, 2),
            number_format($order->total, 2),
            ucfirst(str_replace('_', ' ', $order->payment_method)),
            ucfirst($order->payment_status),
            ucfirst($order->order_status),
            $order->tracking_number ?? '',
            $order->items->count(),
            $items,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E3F2FD']
                ],
            ],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 18, // Order Number
            'B' => 20, // Order Date
            'C' => 25, // Customer Name
            'D' => 30, // Customer Email
            'E' => 18, // Customer Phone
            'F' => 40, // Shipping Address
            'G' => 15, // City
            'H' => 15, // State
            'I' => 12, // Postal Code
            'J' => 15, // Country
            'K' => 12, // Subtotal
            'L' => 15, // Shipping Cost
            'M' => 10, // VAT
            'N' => 12, // TAX/GST
            'O' => 12, // Discount
            'P' => 12, // Total
            'Q' => 18, // Payment Method
            'R' => 15, // Payment Status
            'S' => 15, // Order Status
            'T' => 18, // Tracking Number
            'U' => 12, // Items Count
            'V' => 60, // Items
        ];
    }
}

