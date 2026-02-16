<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Batch Stock Report</title>
    <style>
        body {
            font-family: DejaVu Sans;
            font-size: 11px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 6px;
            text-align: left;
        }

        th {
            background: #f4f4f4;
            font-weight: bold;
        }

        .product-header {
            background: #e5e7eb;
            font-weight: bold;
        }
    </style>
</head>

<body>
    <h2 style="text-align: center;">Batch Stock Report</h2>
    <p style="text-align: center;">Generated on: {{ now()->format('Y-m-d H:i') }}</p>

    <table>
        <thead>
            <tr>
                <th>Product Name</th>
                <th>Batch No</th>
                <th>Expiry Date</th>
                <th>Status</th>
                <th>Stock</th>
            </tr>
        </thead>
        <tbody>
            @foreach($products as $product)
            @if($product->batches->isEmpty())
            <tr>
                <td class="product-header">{{ $product->name }}</td>
                <td>N/A</td>
                <td>N/A</td>
                <td>N/A</td>
                <td>{{ $product->stock }}</td>
            </tr>
            @else
            @foreach($product->batches as $batch)
            <tr>
                <td class="product-header">{{ $product->name }}</td>
                <td>{{ $batch->batch_no }}</td>
                <td>{{ $batch->expiry_date?->format('Y-m-d') }}</td>
                <td>{{ $batch->expiryBadgeText() }}</td>
                <td>{{ $batch->stock }}</td>
            </tr>
            @endforeach
            @endif
            @endforeach
        </tbody>
    </table>
</body>

</html>