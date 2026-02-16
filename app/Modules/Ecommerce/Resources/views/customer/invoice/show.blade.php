<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Invoice #{{ $order->order_number }} - {{ \App\Models\Setting::get('company_name', 'Pharmacy Care') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @vite(['resources/css/vendor/fontawesome.css'])
</head>
<body class="bg-gray-50">
    <header class="bg-white shadow-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <a href="{{ route('customer.orders.show', $order) }}" class="flex items-center space-x-2">
                    <i class="fas fa-arrow-left text-gray-600"></i>
                    <span class="text-gray-600">Back to Order</span>
                </a>
                <div class="flex gap-4">
                    <a href="{{ route('customer.orders.invoice.pdf', $order) }}" 
                        class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                        <i class="fas fa-file-pdf mr-2"></i>Download PDF
                    </a>
                    <button onclick="window.print()" 
                        class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700">
                        <i class="fas fa-print mr-2"></i>Print
                    </button>
                </div>
            </div>
        </div>
    </header>

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="bg-white rounded-lg shadow p-8" id="invoice-content">
            <div class="text-center mb-8 pb-6 border-b-2 border-gray-300">
                <h1 class="text-3xl font-bold text-gray-900">{{ $companyName }}</h1>
                @if($companyAddress)
                <p class="text-gray-600 mt-2">{{ $companyAddress }}</p>
                @endif
                @if($companyPhone)
                <p class="text-gray-600">Phone: {{ $companyPhone }}</p>
                @endif
                @if($companyEmail)
                <p class="text-gray-600">Email: {{ $companyEmail }}</p>
                @endif
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 mb-3">Bill To:</h3>
                    <p class="text-gray-900 font-semibold">{{ $order->customer_name }}</p>
                    <p class="text-gray-600">{{ $order->shipping_address }}</p>
                    <p class="text-gray-600">{{ $order->shipping_city }}, {{ $order->shipping_state }} {{ $order->shipping_postal_code }}</p>
                    <p class="text-gray-600">{{ $order->shipping_country }}</p>
                    <p class="text-gray-600 mt-2">Phone: {{ $order->customer_phone }}</p>
                    <p class="text-gray-600">Email: {{ $order->customer_email }}</p>
                </div>
                <div class="text-right">
                    <h3 class="text-lg font-semibold text-gray-900 mb-3">Invoice Details:</h3>
                    <p class="text-gray-600"><strong>Order Number:</strong> {{ $order->order_number }}</p>
                    <p class="text-gray-600"><strong>Order Date:</strong> {{ $order->created_at->format('F d, Y') }}</p>
                    <p class="text-gray-600"><strong>Order Status:</strong> 
                        <span class="px-2 py-1 rounded-full text-xs font-semibold
                            @if($order->order_status == 'pending') bg-yellow-100 text-yellow-800
                            @elseif($order->order_status == 'processing') bg-blue-100 text-blue-800
                            @elseif($order->order_status == 'shipped') bg-purple-100 text-purple-800
                            @elseif($order->order_status == 'delivered') bg-green-100 text-green-800
                            @else bg-gray-100 text-gray-800
                            @endif">
                            {{ ucfirst($order->order_status) }}
                        </span>
                    </p>
                    <p class="text-gray-600"><strong>Payment Status:</strong> {{ ucfirst($order->payment_status) }}</p>
                    <p class="text-gray-600"><strong>Payment Method:</strong> {{ ucfirst(str_replace('_', ' ', $order->payment_method)) }}</p>
                </div>
            </div>

            <table class="w-full border-collapse border border-gray-300 mb-6">
                <thead>
                    <tr class="bg-gray-100">
                        <th class="border border-gray-300 px-4 py-2 text-left">#</th>
                        <th class="border border-gray-300 px-4 py-2 text-left">Product</th>
                        <th class="border border-gray-300 px-4 py-2 text-left">SKU</th>
                        <th class="border border-gray-300 px-4 py-2 text-center">Quantity</th>
                        <th class="border border-gray-300 px-4 py-2 text-right">Unit Price</th>
                        <th class="border border-gray-300 px-4 py-2 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $index => $item)
                    <tr>
                        <td class="border border-gray-300 px-4 py-2">{{ $index + 1 }}</td>
                        <td class="border border-gray-300 px-4 py-2 text-gray-900">{{ $item->product_name }}</td>
                        <td class="border border-gray-300 px-4 py-2 text-gray-600">{{ $item->product_sku }}</td>
                        <td class="border border-gray-300 px-4 py-2 text-center">{{ $item->quantity }}</td>
                        <td class="border border-gray-300 px-4 py-2 text-right">{{ $currencySymbol }}{{ number_format($item->price, 2) }}</td>
                        <td class="border border-gray-300 px-4 py-2 text-right font-semibold">{{ $currencySymbol }}{{ number_format($item->subtotal, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="flex justify-end">
                <div class="w-80 space-y-2">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Subtotal:</span>
                        <span class="text-gray-900">{{ $currencySymbol }}{{ number_format($order->subtotal, 2) }}</span>
                    </div>
                    @if($order->shipping_cost > 0)
                    <div class="flex justify-between">
                        <span class="text-gray-600">Shipping:</span>
                        <span class="text-gray-900">{{ $currencySymbol }}{{ number_format($order->shipping_cost, 2) }}</span>
                    </div>
                    @endif
                    @if($order->vat_amount > 0)
                    <div class="flex justify-between">
                        <span class="text-gray-600">VAT:</span>
                        <span class="text-gray-900">{{ $currencySymbol }}{{ number_format($order->vat_amount, 2) }}</span>
                    </div>
                    @endif
                    @if($order->tax_amount > 0)
                    <div class="flex justify-between">
                        <span class="text-gray-600">TAX/GST:</span>
                        <span class="text-gray-900">{{ $currencySymbol }}{{ number_format($order->tax_amount, 2) }}</span>
                    </div>
                    @endif
                    @if($order->discount_amount > 0)
                    <div class="flex justify-between text-green-600">
                        <span>Discount:</span>
                        <span>-{{ $currencySymbol }}{{ number_format($order->discount_amount, 2) }}</span>
                    </div>
                    @endif
                    <div class="flex justify-between pt-4 border-t-2 border-gray-300 mt-4">
                        <span class="text-xl font-bold text-gray-900">Total:</span>
                        <span class="text-xl font-bold text-primary-brand">{{ $currencySymbol }}{{ number_format($order->total, 2) }}</span>
                    </div>
                </div>
            </div>

            @if($order->notes)
            <div class="mt-8 p-4 bg-blue-50 border-l-4 border-blue-500">
                <strong class="text-gray-900">Notes:</strong>
                <p class="text-gray-700 mt-2">{{ $order->notes }}</p>
            </div>
            @endif

            <div class="mt-8 pt-6 border-t border-gray-300 text-center text-gray-600 text-sm">
                <p>Thank you for your business!</p>
                <p class="mt-2">This is a computer-generated invoice. No signature required.</p>
            </div>
        </div>
    </div>

    <style>
        @media print {
            body * {
                visibility: hidden;
            }
            #invoice-content, #invoice-content * {
                visibility: visible;
            }
            #invoice-content {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
            header {
                display: none;
            }
        }
    </style>
</body>
</html>

