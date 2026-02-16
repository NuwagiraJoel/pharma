<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\MultiStore\Models\Store;
use App\Modules\Pos\Models\Product;
use App\Modules\Pos\Models\ProductBatch;
use App\Modules\Pos\Models\Customer;
use App\Modules\ProductManagement\Models\Category;
use App\Modules\Purchase\Models\Vendor;
use App\Modules\Purchase\Models\Purchase;
use App\Modules\Purchase\Models\PurchaseItem;
use App\Modules\Pos\Models\Sale;
use App\Modules\Pos\Models\SaleItem;
use App\Modules\Pos\Models\Payment;
use App\Models\User;
use Illuminate\Support\Str;
use Carbon\Carbon;

class DemoDataForAllStoresSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('🚀 Starting Demo Data Generation for All Stores...');
        
        // Get all active stores
        $stores = Store::where('is_active', true)->get();
        
        if ($stores->isEmpty()) {
            $this->command->warn('⚠️  No active stores found. Please create stores first.');
            return;
        }
        
        $this->command->info("📦 Found {$stores->count()} active store(s)");
        $this->command->newLine();
        
        foreach ($stores as $store) {
            $this->command->info("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
            $this->command->info("🏪 Processing Store: {$store->name} (ID: {$store->id})");
            $this->command->info("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
            
            DB::transaction(function () use ($store) {
                // Set store context for this transaction
                session(['current_store_id' => $store->id, 'store_context' => 'store']);
                
                // 1. Categories (shared across stores, but we'll create store-specific ones)
                $this->createCategories($store);
                
                // 2. Products with Batches (10 per store)
                $products = $this->createProducts($store);
                
                // 3. Customers (10 per store)
                $customers = $this->createCustomers($store);
                
                // 4. Vendors (10 per store)
                $vendors = $this->createVendors($store);
                
                // 5. Purchases (10 per store)
                $this->createPurchases($store, $vendors, $products);
                
                // 6. Sales (10 per store)
                $this->createSales($store, $customers, $products);
                
                // Clear session after transaction
                session()->forget(['current_store_id', 'store_context']);
            });
            
            $this->command->info("✅ Completed demo data for {$store->name}");
            $this->command->newLine();
        }
        
        $this->command->info('🎉 Demo data generation completed for all stores!');
    }
    
    /**
     * Create categories for a store
     */
    private function createCategories(Store $store): array
    {
        $categories = [];
        $categoryNames = [
            'Antibiotics', 'Pain Relief', 'Vitamins', 'Cardiovascular', 
            'Diabetes', 'Respiratory', 'Digestive', 'Skin Care', 
            'Eye Care', 'Dental Care'
        ];
        
        foreach ($categoryNames as $name) {
            $category = Category::firstOrCreate(
                ['name' => $name],
                [
                    'description' => "Category for {$name} products",
                    'is_active' => true,
                ]
            );
            $categories[] = $category;
        }
        
        $this->command->info("  ✓ Created/Found " . count($categoryNames) . " categories");
        return $categories;
    }
    
    /**
     * Create products with batches for a store
     */
    private function createProducts(Store $store): array
    {
        $products = [];
        $productData = [
            ['name' => 'Paracetamol 500mg', 'strength' => '500mg', 'unit_type' => 'tablets', 'price' => 2.00, 'purchase_price' => 1.50],
            ['name' => 'Amoxicillin 250mg', 'strength' => '250mg', 'unit_type' => 'capsules', 'price' => 15.00, 'purchase_price' => 11.00],
            ['name' => 'Ibuprofen 400mg', 'strength' => '400mg', 'unit_type' => 'tablets', 'price' => 4.50, 'purchase_price' => 3.50],
            ['name' => 'Metformin 500mg', 'strength' => '500mg', 'unit_type' => 'tablets', 'price' => 4.00, 'purchase_price' => 3.00],
            ['name' => 'Atorvastatin 10mg', 'strength' => '10mg', 'unit_type' => 'tablets', 'price' => 12.00, 'purchase_price' => 9.00],
            ['name' => 'Cetirizine 10mg', 'strength' => '10mg', 'unit_type' => 'tablets', 'price' => 3.00, 'purchase_price' => 2.20],
            ['name' => 'Amlodipine 5mg', 'strength' => '5mg', 'unit_type' => 'tablets', 'price' => 6.00, 'purchase_price' => 4.50],
            ['name' => 'Losartan 50mg', 'strength' => '50mg', 'unit_type' => 'tablets', 'price' => 10.00, 'purchase_price' => 7.50],
            ['name' => 'Omeprazole 20mg', 'strength' => '20mg', 'unit_type' => 'capsules', 'price' => 8.00, 'purchase_price' => 6.00],
            ['name' => 'Salbutamol Inhaler', 'strength' => '100mcg', 'unit_type' => 'puff', 'price' => 25.00, 'purchase_price' => 18.00],
        ];
        
        $categories = Category::all();
        
        foreach ($productData as $index => $data) {
            $category = $categories->random();
            
            // Generate unique barcode and SKU
            $barcode = 'BC-' . $store->code . '-' . str_pad($index + 1, 6, '0', STR_PAD_LEFT);
            $sku = 'SKU-' . $store->code . '-' . strtoupper(Str::random(6));
            
            // Check if barcode exists globally
            $existingBarcode = Product::withoutGlobalScopes()->where('barcode', $barcode)->first();
            if ($existingBarcode) {
                $barcode = 'BC-' . $store->code . '-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));
            }
            
            // Check if SKU exists globally
            $existingSku = Product::withoutGlobalScopes()->where('sku', $sku)->first();
            if ($existingSku) {
                $sku = 'SKU-' . $store->code . '-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));
            }
            
            $stock = rand(50, 500);
            $markupPercent = (($data['price'] / $data['purchase_price']) - 1) * 100;
            
            $product = Product::withoutGlobalScopes()->create([
                'name' => $data['name'],
                'category_id' => $category->id,
                'sku' => $sku,
                'barcode' => $barcode,
                'strength' => $data['strength'],
                'unit_type' => $data['unit_type'],
                'price' => $data['price'],
                'purchase_price' => $data['purchase_price'],
                'markup_percent' => round($markupPercent, 2),
                'stock' => $stock,
                'low_stock_threshold' => 10,
                'description' => "Demo product for {$store->name}",
                'is_active' => true,
                'store_id' => $store->id,
            ]);
            
            // Create batch for product
            $batchNo = 'BATCH-' . $store->code . '-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));
            
            // Check if batch number exists globally
            $existingBatch = ProductBatch::withoutGlobalScopes()->where('batch_no', $batchNo)->first();
            if ($existingBatch) {
                $batchNo = 'BATCH-' . $store->code . '-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4));
            }
            
            $expiryDate = Carbon::now()->addMonths(rand(6, 24));
            
            ProductBatch::withoutGlobalScopes()->create([
                'product_id' => $product->id,
                'store_id' => $store->id,
                'batch_no' => $batchNo,
                'expiry_date' => $expiryDate,
                'stock' => $stock,
            ]);
            
            $products[] = $product;
        }
        
        $this->command->info("  ✓ Created 10 products with batches");
        return $products;
    }
    
    /**
     * Create customers for a store
     */
    private function createCustomers(Store $store): array
    {
        $customers = [];
        $firstNames = ['John', 'Jane', 'Michael', 'Sarah', 'David', 'Emily', 'Robert', 'Lisa', 'James', 'Mary'];
        $lastNames = ['Smith', 'Johnson', 'Williams', 'Brown', 'Jones', 'Garcia', 'Miller', 'Davis', 'Rodriguez', 'Martinez'];
        
        for ($i = 0; $i < 10; $i++) {
            $firstName = $firstNames[array_rand($firstNames)];
            $lastName = $lastNames[array_rand($lastNames)];
            $name = "{$firstName} {$lastName}";
            $phone = '555-' . str_pad($store->id, 3, '0', STR_PAD_LEFT) . '-' . str_pad($i + 1, 4, '0', STR_PAD_LEFT);
            
            // Check if customer exists
            $existing = Customer::withoutGlobalScopes()
                ->where('store_id', $store->id)
                ->where(function($q) use ($name, $phone) {
                    $q->where('name', $name)->orWhere('phone', $phone);
                })
                ->first();
            
            if ($existing) {
                $customers[] = $existing;
                continue;
            }
            
            $customer = Customer::withoutGlobalScopes()->create([
                'name' => $name,
                'phone' => $phone,
                'email' => strtolower($firstName . '.' . $lastName . '@example.com'),
                'address' => "Demo Address " . ($i + 1) . ", Store {$store->name}",
                'store_id' => $store->id,
            ]);
            
            $customers[] = $customer;
        }
        
        $this->command->info("  ✓ Created/Found 10 customers");
        return $customers;
    }
    
    /**
     * Create vendors for a store
     */
    private function createVendors(Store $store): array
    {
        $vendors = [];
        $vendorNames = [
            'MedSupply Co.', 'PharmaDist Inc.', 'HealthCare Suppliers', 'Medical Express', 
            'Global Pharma', 'MediCorp Ltd.', 'PharmaLink Solutions', 'HealthMart Distributors',
            'MediSource International', 'PharmaDirect Wholesale'
        ];
        
        foreach ($vendorNames as $index => $name) {
            $vendor = Vendor::withoutGlobalScopes()->firstOrCreate(
                ['name' => $name, 'store_id' => $store->id],
                [
                    'company_name' => $name,
                    'email' => strtolower(str_replace(' ', '', $name)) . '@vendor.com',
                    'phone' => '555-VEN-' . str_pad($store->id, 2, '0', STR_PAD_LEFT) . str_pad($index + 1, 2, '0', STR_PAD_LEFT),
                    'address' => "Vendor Address " . ($index + 1),
                    'city' => 'Demo City',
                    'state' => 'Demo State',
                    'zip_code' => str_pad($store->id, 5, '0', STR_PAD_LEFT),
                    'country' => 'USA',
                    'is_active' => true,
                    'store_id' => $store->id,
                ]
            );
            
            $vendors[] = $vendor;
        }
        
        $this->command->info("  ✓ Created/Found 10 vendors");
        return $vendors;
    }
    
    /**
     * Create purchases for a store
     */
    private function createPurchases(Store $store, array $vendors, array $products): void
    {
        for ($i = 0; $i < 10; $i++) {
            $vendor = $vendors[array_rand($vendors)];
            $purchaseDate = Carbon::now()->subDays(rand(1, 90));
            $dueDate = $purchaseDate->copy()->addDays(rand(15, 45));
            
            $invoiceNo = 'PUR-' . $store->code . '-' . $purchaseDate->format('Ymd') . '-' . strtoupper(Str::random(6));
            
            // Check if invoice exists
            $existing = Purchase::withoutGlobalScopes()->where('invoice_no', $invoiceNo)->first();
            if ($existing) {
                $invoiceNo = 'PUR-' . $store->code . '-' . $purchaseDate->format('YmdHis') . '-' . strtoupper(Str::random(4));
            }
            
            $subtotal = 0;
            $items = [];
            
            // Create 2-5 items per purchase
            $itemCount = rand(2, 5);
            $selectedProducts = collect($products)->random($itemCount);
            
            foreach ($selectedProducts as $product) {
                $quantity = rand(10, 100);
                $purchasePrice = $product->purchase_price;
                $total = $purchasePrice * $quantity;
                $subtotal += $total;
                
                // Get or create batch
                $batch = ProductBatch::withoutGlobalScopes()
                    ->where('product_id', $product->id)
                    ->where('store_id', $store->id)
                    ->first();
                
                if (!$batch) {
                    $batchNo = 'BATCH-' . $store->code . '-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4));
                    $expiryDate = Carbon::now()->addMonths(rand(6, 24));
                    
                    $batch = ProductBatch::withoutGlobalScopes()->create([
                        'product_id' => $product->id,
                        'store_id' => $store->id,
                        'batch_no' => $batchNo,
                        'expiry_date' => $expiryDate,
                        'stock' => $quantity,
                    ]);
                }
                
                $items[] = [
                    'product' => $product,
                    'batch' => $batch,
                    'quantity' => $quantity,
                    'purchase_price' => $purchasePrice,
                    'total' => $total,
                ];
            }
            
            $taxPercent = rand(0, 10);
            $taxAmount = ($subtotal * $taxPercent) / 100;
            $discountAmount = rand(0, 50);
            $grandTotal = ($subtotal - $discountAmount) + $taxAmount;
            
            $paymentStatuses = ['pending', 'partial', 'paid'];
            $paymentStatus = $paymentStatuses[array_rand($paymentStatuses)];
            $paidAmount = $paymentStatus === 'paid' ? $grandTotal : ($paymentStatus === 'partial' ? $grandTotal * 0.5 : 0);
            
            $purchase = Purchase::withoutGlobalScopes()->create([
                'vendor_id' => $vendor->id,
                'store_id' => $store->id,
                'invoice_no' => $invoiceNo,
                'purchase_date' => $purchaseDate,
                'due_date' => $dueDate,
                'subtotal' => $subtotal,
                'tax_percent' => $taxPercent,
                'tax_amount' => $taxAmount,
                'discount_amount' => $discountAmount,
                'grand_total' => $grandTotal,
                'paid_amount' => $paidAmount,
                'payment_status' => $paymentStatus,
                'payment_method' => $paymentStatus === 'paid' ? ['cash', 'bank_transfer', 'cheque'][array_rand(['cash', 'bank_transfer', 'cheque'])] : null,
                'notes' => "Demo purchase for {$store->name}",
                'created_by' => User::first()->id ?? 1,
            ]);
            
            // Create purchase items
            foreach ($items as $item) {
                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $item['product']->id,
                    'batch_no' => $item['batch']->batch_no,
                    'expiry_date' => $item['batch']->expiry_date,
                    'purchase_price' => $item['purchase_price'],
                    'quantity' => $item['quantity'],
                    'total' => $item['total'],
                    'batch_id' => $item['batch']->id,
                ]);
            }
        }
        
        $this->command->info("  ✓ Created 10 purchases");
    }
    
    /**
     * Create sales for a store
     */
    private function createSales(Store $store, array $customers, array $products): void
    {
        for ($i = 0; $i < 10; $i++) {
            $saleDate = Carbon::now()->subDays(rand(1, 30));
            
            // Randomly select customer or use null for walking customer
            $customer = rand(0, 1) ? $customers[array_rand($customers)] : null;
            
            $invoiceNo = 'INV-' . $store->code . '-' . $saleDate->format('Ymd') . '-' . strtoupper(Str::random(6));
            
            // Check if invoice exists
            $existing = Sale::withoutGlobalScopes()->where('invoice_no', $invoiceNo)->first();
            if ($existing) {
                $invoiceNo = 'INV-' . $store->code . '-' . $saleDate->format('YmdHis') . '-' . strtoupper(Str::random(4));
            }
            
            $subtotal = 0;
            $items = [];
            
            // Create 1-4 items per sale
            $itemCount = rand(1, 4);
            $selectedProducts = collect($products)->random($itemCount);
            
            foreach ($selectedProducts as $product) {
                $quantity = rand(1, 5);
                $price = $product->price;
                $total = $price * $quantity;
                $subtotal += $total;
                
                // Get batch
                $batch = ProductBatch::withoutGlobalScopes()
                    ->where('product_id', $product->id)
                    ->where('store_id', $store->id)
                    ->where('stock', '>', 0)
                    ->first();
                
                if (!$batch) {
                    continue; // Skip if no batch available
                }
                
                $items[] = [
                    'product' => $product,
                    'batch' => $batch,
                    'quantity' => $quantity,
                    'price' => $price,
                    'total' => $total,
                ];
            }
            
            if (empty($items)) {
                continue; // Skip if no items
            }
            
            $taxPercent = 0; // Can be configured
            $taxAmount = ($subtotal * $taxPercent) / 100;
            $discountAmount = rand(0, 20);
            $grandTotal = ($subtotal - $discountAmount) + $taxAmount;
            
            $sale = Sale::withoutGlobalScopes()->create([
                'store_id' => $store->id,
                'customer_id' => $customer?->id,
                'invoice_no' => $invoiceNo,
                'subtotal' => $subtotal,
                'tax_percent' => $taxPercent,
                'tax_amount' => $taxAmount,
                'discount_amount' => $discountAmount,
                'grand_total' => $grandTotal,
                'status' => 'completed',
                'currency' => 'USD',
                'created_at' => $saleDate,
                'updated_at' => $saleDate,
            ]);
            
            // Create sale items and reduce stock
            foreach ($items as $item) {
                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $item['product']->id,
                    'batch_id' => $item['batch']->id,
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'total' => $item['total'],
                ]);
                
                // Reduce batch stock
                $item['batch']->decrement('stock', $item['quantity']);
                
                // Reduce product stock
                $item['product']->decrement('stock', $item['quantity']);
            }
            
            // Create payment
            $paymentMethods = ['cash', 'card', 'mfs'];
            $paymentMethod = $paymentMethods[array_rand($paymentMethods)];
            
            Payment::create([
                'sale_id' => $sale->id,
                'store_id' => $store->id,
                'amount' => $grandTotal,
                'method' => $paymentMethod,
                'status' => 'paid',
                'created_at' => $saleDate,
                'updated_at' => $saleDate,
            ]);
        }
        
        $this->command->info("  ✓ Created 10 sales");
    }
}
