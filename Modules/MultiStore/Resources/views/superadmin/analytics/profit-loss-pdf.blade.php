<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Enterprise Profit & Loss Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            margin: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
            color: #333;
        }
        .header p {
            margin: 5px 0;
            color: #666;
        }
        .summary {
            margin-bottom: 20px;
        }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .summary-table th,
        .summary-table td {
            padding: 8px;
            text-align: left;
            border: 1px solid #ddd;
        }
        .summary-table th {
            background-color: #f5f5f5;
            font-weight: bold;
        }
        .summary-table .label {
            font-weight: bold;
            width: 30%;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .data-table th,
        .data-table td {
            padding: 8px;
            text-align: left;
            border: 1px solid #ddd;
        }
        .data-table th {
            background-color: #4CAF50;
            color: white;
            font-weight: bold;
        }
        .data-table tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .positive {
            color: #4CAF50;
        }
        .negative {
            color: #f44336;
        }
        .footer {
            margin-top: 30px;
            padding-top: 10px;
            border-top: 1px solid #ddd;
            text-align: center;
            font-size: 10px;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $companyName }}</h1>
        <p>Enterprise Profit & Loss Report</p>
        <p>Period: {{ \Carbon\Carbon::parse($startDate)->format('M d, Y') }} to {{ \Carbon\Carbon::parse($endDate)->format('M d, Y') }}</p>
        <p>Generated: {{ now()->format('M d, Y h:i A') }}</p>
    </div>

    <div class="summary">
        <table class="summary-table">
            <tr>
                <td class="label">Total Revenue:</td>
                <td class="text-right">{{ $currencySymbol }}{{ number_format($revenue, 2) }}</td>
            </tr>
            <tr>
                <td class="label">Total Cost:</td>
                <td class="text-right">{{ $currencySymbol }}{{ number_format($cost, 2) }}</td>
            </tr>
            <tr>
                <td class="label">Total Expenses:</td>
                <td class="text-right">{{ $currencySymbol }}{{ number_format($expenses, 2) }}</td>
            </tr>
            <tr>
                <td class="label">Gross Profit:</td>
                <td class="text-right {{ $grossProfit >= 0 ? 'positive' : 'negative' }}">{{ $currencySymbol }}{{ number_format($grossProfit, 2) }}</td>
            </tr>
            <tr>
                <td class="label">Net Profit:</td>
                <td class="text-right {{ $netProfit >= 0 ? 'positive' : 'negative' }}">{{ $currencySymbol }}{{ number_format($netProfit, 2) }}</td>
            </tr>
            <tr>
                <td class="label">Profit Margin:</td>
                <td class="text-right {{ $profitMargin >= 0 ? 'positive' : 'negative' }}">{{ number_format($profitMargin, 2) }}%</td>
            </tr>
        </table>
    </div>

    <h3 style="margin-top: 30px; margin-bottom: 10px;">Profit & Loss by Branch</h3>
    <table class="data-table">
        <thead>
            <tr>
                <th>Branch</th>
                <th class="text-right">Revenue</th>
                <th class="text-right">Cost</th>
                <th class="text-right">Expenses</th>
                <th class="text-right">Gross Profit</th>
                <th class="text-right">Net Profit</th>
                <th class="text-right">Margin (%)</th>
            </tr>
        </thead>
        <tbody>
            @if($mainPmsRevenue > 0 || $mainPmsCost > 0 || $mainPmsExpenses > 0)
            <tr>
                <td><strong>Main PMS Store</strong></td>
                <td class="text-right">{{ $currencySymbol }}{{ number_format($mainPmsRevenue, 2) }}</td>
                <td class="text-right">{{ $currencySymbol }}{{ number_format($mainPmsCost, 2) }}</td>
                <td class="text-right">{{ $currencySymbol }}{{ number_format($mainPmsExpenses, 2) }}</td>
                <td class="text-right {{ $mainPmsGrossProfit >= 0 ? 'positive' : 'negative' }}">{{ $currencySymbol }}{{ number_format($mainPmsGrossProfit, 2) }}</td>
                <td class="text-right {{ $mainPmsNetProfit >= 0 ? 'positive' : 'negative' }}">{{ $currencySymbol }}{{ number_format($mainPmsNetProfit, 2) }}</td>
                <td class="text-right {{ $mainPmsProfitMargin >= 0 ? 'positive' : 'negative' }}">{{ number_format($mainPmsProfitMargin, 2) }}%</td>
            </tr>
            @endif
            @foreach($storeBreakdown as $store)
            <tr>
                <td><strong>{{ $store['store']->name }}</strong></td>
                <td class="text-right">{{ $currencySymbol }}{{ number_format($store['revenue'], 2) }}</td>
                <td class="text-right">{{ $currencySymbol }}{{ number_format($store['cost'], 2) }}</td>
                <td class="text-right">{{ $currencySymbol }}{{ number_format($store['expenses'], 2) }}</td>
                <td class="text-right {{ $store['gross_profit'] >= 0 ? 'positive' : 'negative' }}">{{ $currencySymbol }}{{ number_format($store['gross_profit'], 2) }}</td>
                <td class="text-right {{ $store['net_profit'] >= 0 ? 'positive' : 'negative' }}">{{ $currencySymbol }}{{ number_format($store['net_profit'], 2) }}</td>
                <td class="text-right {{ $store['profit_margin'] >= 0 ? 'positive' : 'negative' }}">{{ number_format($store['profit_margin'], 2) }}%</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        <p>This is a computer-generated report. No signature required.</p>
        <p>{{ $companyName }} - Multi-Store Control Hub</p>
    </div>
</body>
</html>

