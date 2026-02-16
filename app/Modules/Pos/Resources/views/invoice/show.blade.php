<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Invoice #{{ $sale->invoice_no }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
            color: #111;
        }

        .row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .card {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 16px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
        }

        th,
        td {
            padding: 10px;
            border-bottom: 1px solid #e5e7eb;
            text-align: left;
            vertical-align: top;
        }

        .muted {
            color: #6b7280;
            font-size: 12px;
        }

        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: bold;
            color: #fff;
        }

        .totals {
            margin-top: 12px;
            max-width: 320px;
            margin-left: auto;
        }

        .totals .line {
            display: flex;
            justify-content: space-between;
            padding: 4px 0;
        }

        .grand {
            font-weight: bold;
            font-size: 16px;
        }

        @media print {
            .no-print {
                display: none;
            }
        }
    </style>
</head>

<body>

    <div class="row">
        <div>
            @php
            // Use Global Logo from Default Store (Centralized Settings)
            $logo = \App\Services\CentralizedSettingsService::getGlobalLogo();
            $companyName = \App\Services\CentralizedSettingsService::getCompanyName();
            // Footer Address & Phone from individual store's record
            $storeContact = \App\Services\CentralizedSettingsService::getStoreContactInfo();
            @endphp
            @if($logo && file_exists(storage_path('app/public/' . $logo)))
            <img src="{{ asset('storage/' . $logo) }}" alt="Logo"
                style="max-height:60px; max-width:200px; object-fit: contain; margin-bottom: 10px;">
            @else
            <h2 style="margin:0;">{{ $companyName }}</h2>
            @endif
            <div style="position: relative;">
                <h2 style="margin:0;">INVOICE</h2>
                @if($sale->status === 'voided')
                <div style="position: absolute; top: -10px; right: -20px; background: #dc2626; color: white; padding: 8px 16px; border-radius: 4px; font-weight: bold; font-size: 14px; transform: rotate(5deg); box-shadow: 0 2px 8px rgba(0,0,0,0.3);">
                    VOIDED
                </div>
                @endif
            </div>
            <div class="muted">Invoice No: <strong>{{ $sale->invoice_no }}</strong></div>
            @if($sale->status === 'voided')
            <div style="margin-top: 8px; padding: 8px; background: #fee2e2; border-left: 4px solid #dc2626; border-radius: 4px;">
                <strong style="color: #dc2626;">⚠️ This invoice has been voided</strong>
                @if($sale->voided_at)
                <div style="font-size: 12px; color: #991b1b; margin-top: 4px;">
                    Voided on: {{ $sale->voided_at->format('Y-m-d H:i') }}
                    @if($sale->actionBy)
                        by {{ $sale->actionBy->name }}
                    @endif
                </div>
                @endif
                @if($sale->action_note)
                <div style="font-size: 12px; color: #991b1b; margin-top: 4px;">
                    Reason: {{ $sale->action_note }}
                </div>
                @endif
            </div>
            @endif
            @php
            // Use centralized settings for timezone and currency
            $timezone = \App\Services\CentralizedSettingsService::getTimezone();
            $invoiceDate = optional($sale->created_at)->setTimezone($timezone);
            $currency = $sale->currency ?? \App\Services\CentralizedSettingsService::getCurrency();
            $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
            @endphp
            <div class="muted">Date: {{ $invoiceDate ? $invoiceDate->format('Y-m-d H:i') : '' }}</div>
            <div style="margin-top: 10px; font-size: 12px; color: #6b7280;">
                @php
                // Get store-specific information
                $store = null;
                if ($sale->store_id && \App\Support\MultiStoreHelper::available()) {
                    $store = \Modules\MultiStore\Models\Store::find($sale->store_id);
                }
                
                // Store-specific information
                $displayName = $store ? $store->name : $companyName;
                $displayAddress = $store ? $store->address : $storeContact['address'];
                $displayPhone = $store ? $store->phone : $storeContact['phone'];
                $displayEmail = $store ? $store->email : $storeContact['email'];
                @endphp
                {{-- Main PMS Company Name --}}
                <strong>{{ $companyName }}</strong><br>
                {{-- Branch/Store Name (if different from company name) --}}
                @if($store && $store->name != $companyName)
                <strong style="font-size: 11px;">{{ $displayName }}</strong><br>
                @endif
                @if($displayAddress)
                {{ $displayAddress }}<br>
                @endif
                @if($displayPhone)
                Phone: {{ $displayPhone }}
                @endif
                @if($displayEmail)
                @if($displayPhone) | @endif
                Email: {{ $displayEmail }}
                @endif
            </div>
        </div>

        <div class="card">
            <div style="font-weight:bold; margin-bottom:6px;">Customer</div>
            <div style="margin-bottom:12px;">
                @if($sale->customer_id && $sale->customer)
                    <div style="font-weight:500;">{{ $sale->customer->name }}</div>
                    @if($sale->customer->phone)
                        <div class="muted" style="margin-top:3px;">{{ $sale->customer->phone }}</div>
                    @endif
                @else
                    <div style="font-weight:500;">Walking Customer</div>
                @endif
            </div>
            <div style="border-top:1px solid #e5e7eb; padding-top:12px; margin-top:12px;">
                <div style="font-weight:bold; margin-bottom:6px;">Summary</div>
                <div class="muted">Subtotal: {{ $currencySymbol }}{{ number_format($sale->subtotal, 2) }}</div>
                @if($sale->discount_amount > 0)
                <div class="muted">Discount: {{ $currencySymbol }}{{ number_format($sale->discount_amount, 2) }}</div>
                @endif
                @if($sale->vat_amount > 0)
                <div class="muted">VAT ({{ number_format($sale->vat_percent ?? 0, 2) }}%): {{ $currencySymbol }}{{
                    number_format($sale->vat_amount, 2) }}</div>
                @endif
                @if($sale->tax_amount > 0)
                <div class="muted">GST/Tax ({{ number_format($sale->tax_percent ?? 0, 2) }}%): {{ $currencySymbol }}{{
                    number_format($sale->tax_amount, 2) }}</div>
                @endif
                <div style="margin-top:6px; font-weight:bold;">Grand Total: {{ $currencySymbol }}{{
                    number_format($sale->grand_total, 2) }}
                </div>
                @if(isset($dueAmount) && $dueAmount > 0)
                <div style="margin-top:8px; padding-top:8px; border-top:1px solid #e5e7eb;">
                    <div class="muted">Paid Amount: {{ $currencySymbol }}{{ number_format($paidAmount ?? 0, 2) }}</div>
                    <div style="color: #dc2626; font-weight:bold; margin-top:4px;">Due Amount: {{ $currencySymbol }}{{
                        number_format($dueAmount, 2) }}</div>
                </div>
                @endif
            </div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:55%;">Item</th>
                <th style="width:15%;">Qty</th>
                <th style="width:15%;">Price</th>
                <th style="width:15%;">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sale->items as $item)
            @php
            $batch = $item->batch;
            $badgeColor = $batch ? $batch->expiryColor() : '#6b7280';
            $badgeText = $batch ? $batch->expiryBadgeText() : 'NO BATCH';
            @endphp
            <tr>
                <td>
                    <div style="font-weight:bold;">{{ $item->product?->name ?? 'Unknown Product' }}</div>

                    {{-- ✅ Separate line for batch + expiry (your choice B) --}}
                    <div class="muted" style="margin-top:3px;">
                        Batch: <strong>{{ $batch?->batch_no ?? '-' }}</strong>
                        &nbsp;|&nbsp;
                        Exp: <strong>{{ $batch?->expiry_date?->format('Y-m-d') ?? '-' }}</strong>
                        &nbsp;|&nbsp;
                        <span class="badge" style="background: {{ $badgeColor }};">{{ $badgeText }}</span>
                    </div>
                </td>
                <td>{{ $item->quantity }}</td>
                <td>{{ $currencySymbol }}{{ number_format($item->price, 2) }}</td>
                <td>{{ $currencySymbol }}{{ number_format($item->total, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div class="line"><span>Subtotal</span><span>{{ $currencySymbol }}{{ number_format($sale->subtotal, 2) }}</span>
        </div>
        @if($sale->discount_amount > 0)
        <div class="line"><span>Discount</span><span>{{ $currencySymbol }}{{ number_format($sale->discount_amount, 2)
                }}</span></div>
        @endif
        @if($sale->vat_amount > 0)
        <div class="line"><span>VAT ({{ number_format($sale->vat_percent ?? 0, 2) }}%)</span><span>{{ $currencySymbol
                }}{{ number_format($sale->vat_amount, 2) }}</span></div>
        @endif
        @if($sale->tax_amount > 0)
        <div class="line"><span>GST/Tax ({{ number_format($sale->tax_percent ?? 0, 2) }}%)</span><span>{{
                $currencySymbol }}{{ number_format($sale->tax_amount, 2) }}</span></div>
        @endif
        <div class="line grand"><span>Grand Total</span><span>{{ $currencySymbol }}{{ number_format($sale->grand_total,
                2) }}</span></div>
    </div>

    {{-- QR CODE --}}
    <div style="text-align: center; margin: 30px 0;">
        <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data={{ url('/admin/pos/invoice/'.$sale->id) }}"
            style="border: 2px solid #e5e7eb; padding: 8px; border-radius: 8px;">
        <br>
        <small style="color: #6b7280; margin-top: 8px; display: block;">Scan for online invoice</small>
    </div>

    @php
    $footerText = \App\Services\CentralizedSettingsService::get('invoice_footer_text');
    $invoiceTerms = \App\Services\CentralizedSettingsService::get('invoice_terms');
    @endphp
    @if($footerText)
    <div style="text-align: center; font-size: 12px; color: #6b7280; margin-top: 20px;">
        {{ $footerText }}
    </div>
    @endif

    @if($invoiceTerms)
    <div
        style="font-size: 11px; color: #6b7280; margin-top: 15px; padding: 10px; background: #f9fafb; border-radius: 4px;">
        <strong>Terms & Conditions:</strong><br>
        {{ $invoiceTerms }}
    </div>
    @endif

    <div class="no-print" style="margin-top:18px; display: flex; gap: 10px; align-items: center;">
        <a href="{{ route('dashboard') }}"
            style="padding: 8px 16px; background: #6b7280; color: white; text-decoration: none; border-radius: 4px; font-weight: 500;">
            ← Return to Dashboard
        </a>
        <a href="{{ route('admin.pos.invoice.pdf', $sale->id) }}"
            style="padding: 8px 16px; background: #dc2626; color: white; text-decoration: none; border-radius: 4px; font-weight: 500;">
            📄 Download PDF
        </a>
        <a href="{{ route('admin.pos.invoice.thermal', $sale->id) }}" target="_blank"
            style="padding: 8px 16px; background: #059669; color: white; text-decoration: none; border-radius: 4px; font-weight: 500;">
            🧾 Thermal Print
        </a>
        <button onclick="window.print()"
            style="padding: 8px 16px; background: #2563eb; color: white; border: none; border-radius: 4px; font-weight: 500; cursor: pointer;">
            🖨️ Print
        </button>
    </div>

</body>

</html>
