<?php

/**
 * Medicine Care - Pharmacy Management System
 * * This file is part of the Medicine Care PMS project.
 *
 * @package    MedicineCare
 * @author     Masud Hossen <https://codecanyon.net/user/ayaantec>
 * @copyright  2025 Masud Hossen (ayaantec)
 * @license    Envato Market Regular/Extended License
 * @version    2.0.0
 * @link       https://codecanyon.net/user/ayaantec
 */

namespace App\Modules\ProductManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Pos\Models\Product;
use App\Modules\Pos\Models\ProductBatch;
use App\Modules\ProductManagement\Models\Category;
use App\Modules\Purchase\Models\Vendor;
use App\Models\Setting;
use App\Support\MultiStoreHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Response;

class ProductController extends Controller
{
    /**
     * Display a listing of products
     */
    public function index(Request $request)
    {
        $query = Product::with(['category', 'batches' => function($q) {
            $q->orderBy('expiry_date', 'asc');
        }]);

        // Search
        if ($request->has('search') && $request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                    ->orWhere('sku', 'like', '%' . $request->search . '%')
                    ->orWhere('barcode', 'like', '%' . $request->search . '%')
                    ->orWhereHas('batches', function ($batchQuery) use ($request) {
                        $batchQuery->where('batch_no', 'like', '%' . $request->search . '%');
                    });
            });
        }

        // Category filter
        if ($request->has('category_id') && $request->category_id) {
            $query->where('category_id', $request->category_id);
        }

        // Status filter
        if ($request->has('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        // Low stock filter
        if ($request->has('low_stock') && $request->low_stock) {
            $query->whereRaw('stock <= low_stock_threshold');
        }

        // Always order alphabetically by name (A-Z) for consistent sorting
        // This ensures results are sorted immediately as user types
        $query->orderBy('name', 'asc');

        $products = $query->paginate(20);
        $categories = Category::active()->get();

        return view('product-management::products.index', compact('products', 'categories'));
    }

    /**
     * Show the form for creating a new product
     */
    public function create()
    {
        $categories = Category::active()->get();
        $vendors = Vendor::active()->get();

        // Get unit types from settings or use defaults
        $unitTypesJson = \App\Models\Setting::where('key', 'unit_types')->value('value');
        $unitTypes = $unitTypesJson ? json_decode($unitTypesJson, true) : ['tablets', 'ml', 'g', 'mg', 'units', 'pieces', 'bottles', 'boxes'];

        return view('product-management::products.create', compact('categories', 'vendors', 'unitTypes'));
    }

    /**
     * Store a newly created product
     */
    public function store(Request $request)
    {
        // Get valid unit types from settings
        $unitTypesJson = Setting::where('key', 'unit_types')->value('value');
        $validUnitTypes = $unitTypesJson ? json_decode($unitTypesJson, true) : ['tablets', 'ml', 'g', 'mg', 'units', 'pieces', 'bottles', 'boxes'];

        $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'nullable|exists:categories,id',
            'vendor_id' => 'nullable|exists:vendors,id',
            'sku' => 'nullable|string|unique:products,sku',
            'barcode' => 'nullable|string|unique:products,barcode',
            'strength' => 'nullable|string|max:100',
            'unit_type' => ['required', 'string', 'in:' . implode(',', $validUnitTypes)],
            'price' => 'required|numeric|min:0',
            'purchase_price' => 'required|numeric|min:0', // MANDATORY for profit/loss tracking
            'expiry_date' => 'required|date|after:today', // MANDATORY for inventory control
            'batch_no' => 'required|string|max:100', // MANDATORY - every product must have a batch
            'stock' => 'required|integer|min:0', // MANDATORY - initial stock required
            'low_stock_threshold' => 'nullable|integer|min:0',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        DB::beginTransaction();
        try {
            // Auto-generate SKU if not provided
            if (!$request->filled('sku')) {
                $request->merge(['sku' => 'SKU-' . Str::upper(Str::random(8))]);
            }

            // Auto-generate barcode if not provided
            if (!$request->filled('barcode')) {
                $request->merge(['barcode' => 'BC-' . now()->format('Ymd') . '-' . Str::upper(Str::random(6))]);
            }

            $markupPercent = null;
            if ($request->purchase_price > 0 && $request->price > 0) {
                $markupPercent = (($request->price / $request->purchase_price) - 1) * 100;
            }

            // Create product with user-provided price
            $productData = $request->all();
            if ($markupPercent !== null) {
                $productData['markup_percent'] = round($markupPercent, 2);
            } else {
                unset($productData['markup_percent']);
            }
            $productData['stock'] = $request->stock; // Set initial stock
            
            $product = Product::create($productData);

            // ✅ MANDATORY: CREATE BATCH for every product (strict inventory control)
            ProductBatch::create([
                'product_id' => $product->id,
                'batch_no' => $request->batch_no,
                'expiry_date' => $request->expiry_date,
                'stock' => $request->stock,
            ]);

            DB::commit();

            return redirect()
                ->route('admin.products.index')
                ->with('success', 'Product created successfully.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()
                ->withInput()
                ->with('error', 'Product creation failed: ' . $e->getMessage());
        }
    }

    /**
     * Show the form for editing the specified product
     */
    public function edit(Product $product)
    {
        $product->load('category');
        $categories = Category::active()->get();
        $vendors = Vendor::active()->get();

        // Get unit types from settings or use defaults
        $unitTypesJson = Setting::where('key', 'unit_types')->value('value');
        $unitTypes = $unitTypesJson ? json_decode($unitTypesJson, true) : ['tablets', 'ml', 'g', 'mg', 'units', 'pieces', 'bottles', 'boxes'];

        return view('product-management::products.edit', compact('product', 'categories', 'vendors', 'unitTypes'));
    }

    /**
     * Update the specified product
     */
    public function update(Request $request, Product $product)
    {
        // Get valid unit types from settings
        $unitTypesJson = Setting::where('key', 'unit_types')->value('value');
        $validUnitTypes = $unitTypesJson ? json_decode($unitTypesJson, true) : ['tablets', 'ml', 'g', 'mg', 'units', 'pieces', 'bottles', 'boxes'];

        $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'nullable|exists:categories,id',
            'vendor_id' => 'nullable|exists:vendors,id',
            'sku' => 'nullable|string|unique:products,sku,' . $product->id,
            'barcode' => 'nullable|string|unique:products,barcode,' . $product->id,
            'strength' => 'nullable|string|max:100',
            'unit_type' => ['required', 'string', 'in:' . implode(',', $validUnitTypes)],
            'price' => 'required|numeric|min:0',
            'purchase_price' => 'nullable|numeric|min:0',
            'stock' => 'nullable|integer|min:0',
            'low_stock_threshold' => 'nullable|integer|min:0',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $product->update($request->all());

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Product updated successfully.');
    }

    /**
     * Remove the specified product
     */
    public function destroy(Product $product)
    {
        // Check if product has batches or sales
        if ($product->batches()->count() > 0) {
            return redirect()
                ->route('admin.products.index')
                ->with('error', 'Cannot delete product with existing batches.');
        }

        $product->delete();

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Product deleted successfully.');
    }

    /**
     * Bulk delete products
     */
    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'products' => 'required|array',
            'products.*' => 'exists:products,id',
        ]);

        $productIds = $request->input('products', []);
        $deletedCount = 0;
        $skippedCount = 0;
        $errors = [];

        foreach ($productIds as $productId) {
            try {
                $product = Product::find($productId);
                
                if (!$product) {
                    $skippedCount++;
                    continue;
                }

                // Check if product has batches
                if ($product->batches()->count() > 0) {
                    $skippedCount++;
                    $errors[] = "Product '{$product->name}' has existing batches and cannot be deleted.";
                    continue;
                }

                // Check if product has sales
                if (class_exists(\App\Modules\Pos\Models\SaleItem::class)) {
                    $hasSales = \App\Modules\Pos\Models\SaleItem::where('product_id', $product->id)->exists();
                    if ($hasSales) {
                        $skippedCount++;
                        $errors[] = "Product '{$product->name}' has associated sales and cannot be deleted.";
                        continue;
                    }
                }

                $product->delete();
                $deletedCount++;
            } catch (\Exception $e) {
                $skippedCount++;
                $errors[] = "Error deleting product ID {$productId}: " . $e->getMessage();
            }
        }

        $message = "Bulk delete completed. {$deletedCount} product(s) deleted.";
        if ($skippedCount > 0) {
            $message .= " {$skippedCount} product(s) skipped.";
            if (count($errors) > 0) {
                $message .= "\n" . implode("\n", array_slice($errors, 0, 5));
                if (count($errors) > 5) {
                    $message .= "\n... and " . (count($errors) - 5) . " more errors";
                }
            }
            return redirect()
                ->route('admin.products.index')
                ->with('warning', $message);
        }

        return redirect()
            ->route('admin.products.index')
            ->with('success', $message);
    }

    /**
     * Show bulk upload form
     */
    public function bulkUpload()
    {
        return view('product-management::products.bulk-upload');
    }

    /**
     * Process bulk upload
     */
    public function bulkUploadStore(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:csv,txt,xlsx,xls|max:10240', // 10MB max
        ]);

        $file = $request->file('file');
        $extension = $file->getClientOriginalExtension();

        DB::beginTransaction();
        try {
            $successCount = 0;
            $errorCount = 0;
            $errors = [];

            if (in_array($extension, ['csv', 'txt'])) {
                $data = array_map('str_getcsv', file($file->getRealPath()));
                $headers = array_shift($data); // Remove header row
            } else {
                // For Excel files, you would use PhpSpreadsheet
                return back()->with('error', 'Excel file support coming soon. Please use CSV format.');
            }

            // Get valid unit types from settings (same as Add Product form)
            $unitTypesJson = Setting::where('key', 'unit_types')->value('value');
            $validUnitTypes = $unitTypesJson ? json_decode($unitTypesJson, true) : ['tablets', 'ml', 'g', 'mg', 'units', 'pieces', 'bottles', 'boxes'];

            foreach ($data as $index => $row) {
                try {
                    // Map CSV columns (adjust based on your CSV format)
                    // Expected: Name*, Category, SKU, Barcode, Strength, Unit Type*, Price*, Purchase Price*, Stock*, Batch No*, Expiry Date*, Vendor, Description
                    // * = Required fields
                    $productData = [
                        'name' => $row[0] ?? null,
                        'category_id' => $this->findOrCreateCategory($row[1] ?? null),
                        'sku' => $row[2] ?? null,
                        'barcode' => $row[3] ?? null,
                        'strength' => $row[4] ?? null,
                        'unit_type' => $row[5] ?? 'units',
                        'price' => $row[6] ?? 0,
                        'purchase_price' => $row[7] ?? 0,
                        'stock' => $row[8] ?? 0,
                        'batch_no' => $row[9] ?? null,
                        'expiry_date' => $row[10] ?? null,
                        'vendor_id' => $this->findVendor($row[11] ?? null),
                        'description' => $row[12] ?? null,
                        'low_stock_threshold' => 10,
                        'is_active' => true,
                    ];

                    // Validate all required fields (matching Add Product form requirements)
                    $requiredFields = [
                        'name' => 'Product Name',
                        'unit_type' => 'Unit Type',
                        'price' => 'Selling Price',
                        'purchase_price' => 'Purchase Price',
                        'stock' => 'Stock',
                        'batch_no' => 'Batch Number',
                        'expiry_date' => 'Expiry Date',
                    ];

                    $missingFields = [];
                    foreach ($requiredFields as $field => $label) {
                        if (empty($productData[$field])) {
                            $missingFields[] = $label;
                        }
                    }

                    if (!empty($missingFields)) {
                        throw new \Exception('Required fields missing: ' . implode(', ', $missingFields));
                    }

                    // Validate numeric fields
                    if (!is_numeric($productData['price']) || $productData['price'] < 0) {
                        throw new \Exception('Selling Price must be a valid number greater than or equal to 0');
                    }

                    if (!is_numeric($productData['purchase_price']) || $productData['purchase_price'] < 0) {
                        throw new \Exception('Purchase Price must be a valid number greater than or equal to 0');
                    }

                    if (!is_numeric($productData['stock']) || $productData['stock'] < 0) {
                        throw new \Exception('Stock must be a valid number greater than or equal to 0');
                    }

                    // Validate expiry date format and that it's in the future
                    if (!empty($productData['expiry_date'])) {
                        try {
                            $expiryDate = \Carbon\Carbon::parse($productData['expiry_date']);
                            if ($expiryDate->isPast()) {
                                throw new \Exception('Expiry Date must be a future date');
                            }
                        } catch (\Exception $e) {
                            throw new \Exception('Invalid Expiry Date format. Use YYYY-MM-DD format (e.g., 2026-12-31)');
                        }
                    }

                    // Normalize and validate unit_type
                    $normalizedUnitType = strtolower(trim($productData['unit_type']));
                    
                    // Handle common variations (singular/plural and pharmaceutical terms)
                    $unitTypeMap = [
                        // Standard variations
                        'tablet' => 'tablets',
                        'milliliter' => 'ml',
                        'millilitre' => 'ml',
                        'gram' => 'g',
                        'milligram' => 'mg',
                        'milligramme' => 'mg',
                        'unit' => 'units',
                        'piece' => 'pieces',
                        'bottle' => 'bottles',
                        'box' => 'boxes',
                        // Pharmaceutical unit types
                        'capsule' => 'capsules',
                        'capsules' => 'capsules',
                        'puff' => 'puff',
                        'puffs' => 'puff',
                        'tube' => 'tube',
                        'tubes' => 'tube',
                        'vial' => 'vial',
                        'vials' => 'vial',
                        'pen' => 'pen',
                        'pens' => 'pen',
                        'syringe' => 'syringes',
                        'syringes' => 'syringes',
                        'sachet' => 'sachets',
                        'sachets' => 'sachets',
                        'pack' => 'packs',
                        'packs' => 'packs',
                        'strip' => 'strips',
                        'strips' => 'strips',
                    ];
                    
                    // Map the unit type if it exists in the map
                    if (isset($unitTypeMap[$normalizedUnitType])) {
                        $normalizedUnitType = $unitTypeMap[$normalizedUnitType];
                    }
                    
                    // Extended valid unit types (including pharmaceutical types)
                    $extendedValidTypes = array_merge($validUnitTypes, [
                        'capsules', 'puff', 'tube', 'vial', 'pen', 'syringes', 
                        'sachets', 'packs', 'strips'
                    ]);
                    $extendedValidTypesLower = array_map('strtolower', $extendedValidTypes);
                    
                    // Check if the normalized type is valid
                    if (!in_array($normalizedUnitType, $extendedValidTypesLower)) {
                        throw new \Exception('Invalid Unit Type "' . $productData['unit_type'] . '". Valid types: ' . implode(', ', $extendedValidTypes));
                    }
                    $productData['unit_type'] = $normalizedUnitType;

                    // Auto-generate SKU if empty
                    if (empty($productData['sku'])) {
                        $productData['sku'] = 'SKU-' . Str::upper(Str::random(8));
                    }

                    // Auto-generate barcode if empty
                    if (empty($productData['barcode'])) {
                        $productData['barcode'] = 'BC-' . now()->format('Ymd') . '-' . Str::upper(Str::random(6));
                    }

                    if ($productData['purchase_price'] > 0 && $productData['price'] > 0) {
                        $markupPercent = (($productData['price'] / $productData['purchase_price']) - 1) * 100;
                        $productData['markup_percent'] = round($markupPercent, 2);
                    } else {
                        unset($productData['markup_percent']);
                    }

                    // Create product
                    $product = Product::create([
                        'name' => $productData['name'],
                        'category_id' => $productData['category_id'],
                        'vendor_id' => $productData['vendor_id'],
                        'sku' => $productData['sku'],
                        'barcode' => $productData['barcode'],
                        'strength' => $productData['strength'],
                        'unit_type' => $productData['unit_type'],
                        'price' => $productData['price'],
                        'purchase_price' => $productData['purchase_price'],
                        'markup_percent' => $productData['markup_percent'] ?? null,
                        'stock' => $productData['stock'],
                        'low_stock_threshold' => $productData['low_stock_threshold'],
                        'description' => $productData['description'],
                        'is_active' => $productData['is_active'],
                    ]);

                    // ✅ MANDATORY: CREATE BATCH for every product (batch_no and expiry_date are required)
                    if (empty($productData['batch_no']) || empty($productData['expiry_date'])) {
                        throw new \Exception('Batch Number and Expiry Date are mandatory for all products');
                    }

                    // Check if batch number already exists globally (across all stores)
                    $existingBatch = ProductBatch::withoutGlobalScopes()
                        ->where('batch_no', $productData['batch_no'])
                        ->first();
                    
                    if ($existingBatch) {
                        // Get store name if available
                        $storeName = 'Unknown Store';
                        if ($existingBatch->store_id && MultiStoreHelper::available()) {
                            try {
                                $existingStore = \Modules\MultiStore\Models\Store::find($existingBatch->store_id);
                                if ($existingStore) {
                                    $storeName = $existingStore->name;
                                }
                            } catch (\Exception $e) {
                                // Store model might not be available, use default
                            }
                        }
                        throw new \Exception('Batch Number "' . $productData['batch_no'] . '" already exists in ' . $storeName . '. Batch numbers must be unique across all stores.');
                    }

                    // Get current store_id from session or product
                    $storeId = null;
                    if (session('current_store_id') && session('store_context') === 'store') {
                        $storeId = session('current_store_id');
                    } elseif ($product->store_id) {
                        $storeId = $product->store_id;
                    }

                    // Create batch - MANDATORY for all products (even if stock is 0)
                    ProductBatch::create([
                        'product_id' => $product->id,
                        'store_id' => $storeId, // Set store_id if available
                        'batch_no' => $productData['batch_no'],
                        'expiry_date' => $productData['expiry_date'],
                        'stock' => $productData['stock'], // Can be 0, but batch must exist
                    ]);

                    $successCount++;
                } catch (\Exception $e) {
                    $errorCount++;
                    $errors[] = "Row " . ($index + 2) . ": " . $e->getMessage();
                }
            }

            DB::commit();

            $message = "Bulk upload completed. Success: {$successCount}, Errors: {$errorCount}";
            if ($errorCount > 0) {
                $message .= "\nErrors:\n" . implode("\n", array_slice($errors, 0, 10));
                if (count($errors) > 10) {
                    $message .= "\n... and " . (count($errors) - 10) . " more errors";
                }
            }

            return redirect()
                ->route('admin.products.index')
                ->with($errorCount > 0 ? 'warning' : 'success', $message);
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()
                ->with('error', 'Bulk upload failed: ' . $e->getMessage());
        }
    }

    /**
     * Helper: Find or create category
     */
    private function findOrCreateCategory($categoryName)
    {
        if (empty($categoryName)) {
            return null;
        }

        $category = Category::where('name', $categoryName)->first();
        if (!$category) {
            $category = Category::create([
                'name' => $categoryName,
                'is_active' => true,
            ]);
        }

        return $category->id;
    }

    /**
     * Helper: Find vendor by name
     */
    private function findVendor($vendorName)
    {
        if (empty($vendorName)) {
            return null;
        }

        $vendor = Vendor::where('name', 'like', "%{$vendorName}%")
            ->orWhere('company_name', 'like', "%{$vendorName}%")
            ->first();

        return $vendor ? $vendor->id : null;
    }

    /**
     * Download CSV template
     */
    public function bulkUploadTemplate()
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="products_template.csv"',
        ];

        $callback = function () {
            $file = fopen('php://output', 'w');

            // Header row with mandatory fields marked with asterisk
            fputcsv($file, [
                'Name*',
                'Category',
                'SKU',
                'Barcode',
                'Strength',
                'Unit Type*',
                'Price*',
                'Purchase Price*',
                'Stock*',
                'Batch No*',
                'Expiry Date*',
                'Vendor',
                'Description'
            ]);

            // Example rows
            fputcsv($file, [
                'Paracetamol 500mg',
                'Medicine',
                'SKU-001',
                'BC-001',
                '500mg',
                'tablets',
                '10.00',
                '7.50',
                '100',
                'BATCH-001',
                '2026-12-31',
                'ABC Pharma',
                'Common pain reliever'
            ]);

            fputcsv($file, [
                'Aspirin 100mg',
                'Medicine',
                'SKU-002',
                'BC-002',
                '100mg',
                'tablets',
                '8.00',
                '6.00',
                '50',
                'BATCH-002',
                '2026-06-30',
                'XYZ Medical',
                'Blood thinner'
            ]);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export products to CSV
     */
    public function export(Request $request)
    {
        $query = Product::with(['category', 'vendor', 'batches' => function($q) {
            $q->where('stock', '>', 0)->orderBy('expiry_date', 'asc');
        }]);

        // Apply same filters as index
        if ($request->has('search') && $request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                    ->orWhere('sku', 'like', '%' . $request->search . '%')
                    ->orWhere('barcode', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->has('category_id') && $request->category_id) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->has('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        if ($request->has('low_stock') && $request->low_stock) {
            $query->whereRaw('stock <= low_stock_threshold');
        }

        $products = $query->orderBy('name', 'asc')->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="products_' . date('Y-m-d_His') . '.csv"',
        ];

        $callback = function () use ($products) {
            $file = fopen('php://output', 'w');

            // BOM for Excel UTF-8 support
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

            // Header row
            fputcsv($file, [
                'Name',
                'Category',
                'SKU',
                'Barcode',
                'Strength',
                'Unit Type',
                'Price',
                'Purchase Price',
                'Stock',
                'Low Stock Threshold',
                'Earliest Expiry Date',
                'Vendor',
                'Status',
                'Description'
            ]);

            // Data rows
            foreach ($products as $product) {
                $earliestBatch = $product->batches->first();
                fputcsv($file, [
                    $product->name,
                    optional($product->category)->name ?? '',
                    $product->sku ?? '',
                    $product->barcode ?? '',
                    $product->strength ?? '',
                    $product->unit_type ?? '',
                    number_format($product->price, 2),
                    number_format($product->purchase_price ?? 0, 2),
                    $product->stock,
                    $product->low_stock_threshold ?? '',
                    $earliestBatch ? $earliestBatch->expiry_date->format('Y-m-d') : '',
                    optional($product->vendor)->name ?? '',
                    $product->is_active ? 'Active' : 'Inactive',
                    $product->description ?? ''
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Store a new unit type
     */
    public function storeUnitType(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:50|regex:/^[a-z]+$/',
        ]);

        // Get current unit types from settings
        $unitTypesJson = Setting::where('key', 'unit_types')->value('value');
        $unitTypes = $unitTypesJson ? json_decode($unitTypesJson, true) : ['tablets', 'ml', 'g', 'mg', 'units', 'pieces', 'bottles', 'boxes'];

        $newUnitType = strtolower(trim($request->name));

        // Check if unit type already exists
        if (in_array($newUnitType, $unitTypes)) {
            return response()->json([
                'success' => false,
                'message' => 'Unit type already exists'
            ], 400);
        }

        // Add new unit type
        $unitTypes[] = $newUnitType;
        sort($unitTypes); // Keep sorted

        // Save to settings
        Setting::updateOrCreate(
            ['key' => 'unit_types'],
            [
                'value' => json_encode($unitTypes),
                'group' => 'products',
                'description' => 'Available unit types for products'
            ]
        );

        // Return JSON response for AJAX requests
        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Unit type added successfully.',
                'unit_type' => $newUnitType
            ]);
        }

        return redirect()
            ->back()
            ->with('success', 'Unit type added successfully.');
    }
}
