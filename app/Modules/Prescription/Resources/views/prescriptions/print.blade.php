<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prescription - {{ $prescription->prescription_no }}</title>
    <style>
        @media print {
            @page {
                size: A4;
                margin: 15mm;
            }
            body {
                margin: 0;
                padding: 0;
            }
            .no-print {
                display: none;
            }
        }
        
        body {
            font-family: 'Arial', sans-serif;
            font-size: 12px;
            line-height: 1.5;
            color: #000;
            max-width: 210mm;
            margin: 0 auto;
            padding: 20px;
            background: white;
        }
        
        .header {
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        
        .header h1 {
            margin: 0;
            font-size: 18px;
            font-weight: bold;
        }
        
        .prescription-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        
        .info-section {
            flex: 1;
        }
        
        .info-section h3 {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 8px;
            border-bottom: 1px solid #ccc;
            padding-bottom: 4px;
        }
        
        .info-row {
            margin-bottom: 4px;
        }
        
        .info-label {
            font-weight: bold;
            display: inline-block;
            width: 100px;
        }
        
        .medicines-section, .lab-tests-section {
            margin-top: 20px;
            margin-bottom: 20px;
        }
        
        .section-title {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 10px;
            border-bottom: 1px solid #000;
            padding-bottom: 4px;
        }
        
        .medicines-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        
        .medicines-table th,
        .medicines-table td {
            border: 1px solid #000;
            padding: 6px;
            text-align: left;
            font-size: 11px;
        }
        
        .medicines-table th {
            background-color: #f0f0f0;
            font-weight: bold;
        }
        
        .medicines-table td {
            vertical-align: top;
        }
        
        .lab-tests-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .lab-tests-list li {
            padding: 4px 0;
            border-bottom: 1px dotted #ccc;
        }
        
        .lab-tests-list li:last-child {
            border-bottom: none;
        }
        
        .diagnosis-notes {
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px solid #000;
        }
        
        .diagnosis-notes h4 {
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .diagnosis-notes p {
            margin: 0 0 10px 0;
            font-size: 11px;
        }
        
        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 2px solid #000;
            display: flex;
            justify-content: space-between;
            font-size: 10px;
        }
        
        .signature {
            margin-top: 40px;
        }
        
        .signature-line {
            border-top: 1px solid #000;
            width: 200px;
            margin-top: 40px;
        }
        
        .print-button {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #4CAF50;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            z-index: 1000;
        }
        
        .print-button:hover {
            background: #45a049;
        }
    </style>
</head>
<body>
    <button onclick="window.print()" class="print-button no-print">Print Prescription</button>
    
    <div class="header">
        @php
        // Get store-specific information
        $store = null;
        if ($prescription->store_id && \App\Support\MultiStoreHelper::available()) {
            $store = \Modules\MultiStore\Models\Store::find($prescription->store_id);
        }
        
        // Get company name (global - Main PMS) and store contact info
        $companyName = \App\Services\CentralizedSettingsService::getCompanyName();
        $storeContact = \App\Services\CentralizedSettingsService::getStoreContactInfo();
        
        // Store-specific information
        $displayName = $store ? $store->name : $companyName;
        $displayAddress = $store ? $store->address : $storeContact['address'];
        $displayPhone = $store ? $store->phone : $storeContact['phone'];
        $displayEmail = $store ? $store->email : $storeContact['email'];
        @endphp
        
        {{-- Main PMS Company Name --}}
        <div style="text-align: center; margin-bottom: 10px;">
            <strong style="font-size: 16px;">{{ $companyName }}</strong>
        </div>
        
        {{-- Branch/Store Name (if different from company name) --}}
        @if($store && $store->name != $companyName)
        <div style="text-align: center; margin-bottom: 8px;">
            <strong style="font-size: 14px;">{{ $displayName }}</strong>
        </div>
        @endif
        
        {{-- Store Address and Phone --}}
        @if($displayAddress || $displayPhone)
        <div style="text-align: center; margin-bottom: 10px; font-size: 11px;">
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
        @endif
        
        <h1>PRESCRIPTION</h1>
    </div>
    
    <div class="prescription-info">
        <div class="info-section">
            <h3>Prescription Details</h3>
            <div class="info-row">
                <span class="info-label">Prescription No:</span>
                <span>{{ $prescription->prescription_no }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Date:</span>
                <span>{{ $prescription->prescription_date->format('F d, Y') }}</span>
            </div>
            @if ($prescription->doctor)
            <div class="info-row">
                <span class="info-label">Doctor:</span>
                <span>{{ $prescription->doctor->name }}
                    @if ($prescription->doctor->specialization)
                        - {{ $prescription->doctor->specialization }}
                    @endif
                </span>
            </div>
            @endif
        </div>
        
        <div class="info-section">
            <h3>Patient Information</h3>
            <div class="info-row">
                <span class="info-label">Name:</span>
                <span>{{ $prescription->patient_name }}</span>
            </div>
            @if ($prescription->patient_age)
            <div class="info-row">
                <span class="info-label">Age:</span>
                <span>{{ $prescription->patient_age }}</span>
            </div>
            @endif
            @if ($prescription->patient_gender)
            <div class="info-row">
                <span class="info-label">Gender:</span>
                <span>{{ ucfirst($prescription->patient_gender) }}</span>
            </div>
            @endif
            @if ($prescription->patient_phone)
            <div class="info-row">
                <span class="info-label">Phone:</span>
                <span>{{ $prescription->patient_phone }}</span>
            </div>
            @endif
            @if ($prescription->patient_address)
            <div class="info-row">
                <span class="info-label">Address:</span>
                <span>{{ $prescription->patient_address }}</span>
            </div>
            @endif
        </div>
    </div>
    
    @if ($prescription->items && $prescription->items->count() > 0)
    <div class="medicines-section">
        <div class="section-title">MEDICINES</div>
        <table class="medicines-table">
            <thead>
                <tr>
                    <th style="width: 25%;">Medicine</th>
                    <th style="width: 12%;">Strength</th>
                    <th style="width: 15%;">Dosage</th>
                    <th style="width: 28%;">Instructions (Sig)</th>
                    <th style="width: 10%;">Duration</th>
                    <th style="width: 10%;">Quantity</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($prescription->items as $item)
                <tr>
                    <td><strong>{{ $item->product->name }}</strong></td>
                    <td>{{ $item->strength ?? $item->product->strength ?? '-' }}</td>
                    <td>{{ $item->dosage ?? '-' }}</td>
                    <td>
                        @if ($item->instructions)
                            {{ $item->instructions }}
                        @elseif ($item->time_of_day || $item->meal_relation)
                            {{ $item->generateInstructions() }}
                        @else
                            -
                        @endif
                    </td>
                    <td>
                        @if ($item->duration_days)
                            {{ $item->duration_days }} {{ $item->duration_days == 1 ? 'Day' : 'Days' }}
                        @else
                            -
                        @endif
                    </td>
                    <td>{{ $item->total_quantity ?? '-' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
    
    @if ($prescription->labTests && $prescription->labTests->count() > 0)
    <div class="lab-tests-section">
        <div class="section-title">RECOMMENDED LAB TESTS & DIAGNOSTICS</div>
        <ul class="lab-tests-list">
            @foreach ($prescription->labTests as $labTest)
            <li>
                <strong>{{ $labTest->name }}</strong>
                @if ($labTest->code)
                    ({{ $labTest->code }})
                @endif
                @if ($labTest->pivot->notes)
                    - {{ $labTest->pivot->notes }}
                @endif
            </li>
            @endforeach
        </ul>
    </div>
    @endif
    
    @if ($prescription->diagnosis || $prescription->notes)
    <div class="diagnosis-notes">
        @if ($prescription->diagnosis)
        <div>
            <h4>Diagnosis:</h4>
            <p>{{ $prescription->diagnosis }}</p>
        </div>
        @endif
        @if ($prescription->notes)
        <div>
            <h4>Notes:</h4>
            <p>{{ $prescription->notes }}</p>
        </div>
        @endif
    </div>
    @endif
    
    <div class="footer">
        <div>
            <div>Generated on: {{ now()->format('F d, Y h:i A') }}</div>
            @if ($prescription->creator)
            <div>Created by: {{ $prescription->creator->name }}</div>
            @endif
        </div>
        <div class="signature">
            <div class="signature-line"></div>
            <div style="text-align: center; margin-top: 5px;">Doctor's Signature</div>
        </div>
    </div>
</body>
</html>
