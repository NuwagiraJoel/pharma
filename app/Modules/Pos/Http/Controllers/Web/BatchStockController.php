<?php

namespace App\Modules\Pos\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Pos\Models\Product;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;

class BatchStockController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with([
            'batches' => function ($q) {
                $q->orderBy('expiry_date'); // FEFO
            }
        ])->where('is_active', 1);

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhereHas('batches', function ($batchQuery) use ($search) {
                        $batchQuery->where('batch_no', 'like', "%{$search}%")
                            ->orWhereDate('expiry_date', 'like', "%{$search}%");
                    });
            });
        }

        // Expiry status filter
        if ($request->filled('expiry_status')) {
            $today = now();
            $query->whereHas('batches', function ($batchQuery) use ($request, $today) {
                if ($request->expiry_status === 'expired') {
                    $batchQuery->whereDate('expiry_date', '<', $today);
                } elseif ($request->expiry_status === 'near_expiry') {
                    $warningDays = (int) \App\Models\Setting::where('key', 'expiry_warning_days')
                        ->value('value') ?? 60;
                    $batchQuery->whereDate('expiry_date', '>=', $today)
                        ->whereDate('expiry_date', '<=', $today->copy()->addDays($warningDays));
                } elseif ($request->expiry_status === 'valid') {
                    $warningDays = (int) \App\Models\Setting::where('key', 'expiry_warning_days')
                        ->value('value') ?? 60;
                    $batchQuery->whereDate('expiry_date', '>', $today->copy()->addDays($warningDays));
                }
            });
        }

        $products = $query->get();

        return view(
            'pos::batch_stock.index',
            compact('products')
        );
    }

    public function export(Request $request)
    {
        $format = $request->get('format', 'excel');
        $products = Product::with([
            'batches' => function ($q) {
                $q->orderBy('expiry_date');
            }
        ])->where('is_active', 1)->get();

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('pos::batch_stock.pdf', compact('products'))
                ->setPaper('a4', 'landscape');
            return $pdf->download('Batch-Stock-Report-' . now()->format('Y-m-d') . '.pdf');
        } else {
            // Excel export
            $data = [];
            foreach ($products as $product) {
                if ($product->batches->isEmpty()) {
                    $data[] = [
                        'Product Name' => $product->name,
                        'Batch No' => 'N/A',
                        'Expiry Date' => 'N/A',
                        'Status' => 'N/A',
                        'Stock' => $product->stock,
                    ];
                } else {
                    foreach ($product->batches as $batch) {
                        $data[] = [
                            'Product Name' => $product->name,
                            'Batch No' => $batch->batch_no,
                            'Expiry Date' => $batch->expiry_date?->format('Y-m-d'),
                            'Status' => $batch->expiryBadgeText(),
                            'Stock' => $batch->stock,
                        ];
                    }
                }
            }

            $export = new \App\Exports\BatchStockExport($data);
            return Excel::download($export, 'Batch-Stock-Report-' . now()->format('Y-m-d') . '.xlsx');
        }
    }
}
