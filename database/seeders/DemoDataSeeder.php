<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Modules\Pos\Models\Product;
use App\Modules\Pos\Models\ProductBatch;
use App\Modules\Pos\Models\Customer;
use App\Modules\Pos\Models\Sale;
use App\Modules\Pos\Models\SaleItem;
use App\Modules\Pos\Models\Payment;
use App\Modules\Purchase\Models\Vendor;
use App\Modules\Purchase\Models\Purchase;
use App\Modules\Purchase\Models\PurchaseItem;
use App\Modules\Prescription\Models\Doctor;
use App\Modules\Prescription\Models\Prescription;
use App\Models\User;
use Illuminate\Support\Str;
use Carbon\Carbon;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::first();
        if (!$user) {
            $this->command->error('No user found. Please create a user first.');
            return;
        }

        // 1. Create 10 Customers (idempotent)
        $customers = [];
        for ($i = 1; $i <= 10; $i++) {
            $phone = '017' . str_pad($i, 8, '0', STR_PAD_LEFT);
            $email = "customer$i@example.com";
            $customers[] = Customer::updateOrCreate(
                ['email' => $email], // Unique key
                [
                    'name' => "Customer $i",
                    'phone' => $phone,
                    'address' => "Address $i, City",
                    'date_of_birth' => Carbon::now()->subYears(rand(20, 60)),
                    'gender' => rand(0, 1) ? 'male' : 'female',
                    'is_active' => true,
                ]
            );
        }
        $this->command->info('10 customers created/updated');

        // 2. Create 10 Doctors (idempotent - use license_number as unique key)
        $doctors = [];
        $specializations = ['Cardiologist', 'Neurologist', 'Pediatrician', 'Dermatologist', 'Orthopedic', 'General Physician'];
        for ($i = 1; $i <= 10; $i++) {
            $licenseNumber = 'LIC-' . str_pad($i, 6, '0', STR_PAD_LEFT);
            $doctors[] = Doctor::updateOrCreate(
                ['license_number' => $licenseNumber], // Unique key
                [
                    'name' => "Dr. " . ['John', 'Sarah', 'Michael', 'Emily', 'David', 'Lisa', 'Robert', 'Anna', 'James', 'Maria'][$i - 1],
                    'specialization' => $specializations[array_rand($specializations)],
                    'email' => "doctor$i@example.com",
                    'phone' => '018' . str_pad($i, 8, '0', STR_PAD_LEFT),
                    'address' => "Clinic Address $i",
                    'is_active' => true,
                ]
            );
        }
        $this->command->info('10 doctors created/updated');

        // 3. Create 10 Vendors (idempotent - use email as unique key)
        $vendors = [];
        for ($i = 1; $i <= 10; $i++) {
            $email = "vendor$i@example.com";
            $vendors[] = Vendor::updateOrCreate(
                ['email' => $email], // Unique key
                [
                    'name' => "Vendor $i",
                    'company_name' => "Pharma Company $i Ltd",
                    'phone' => '019' . str_pad($i, 8, '0', STR_PAD_LEFT),
                    'address' => "Vendor Address $i",
                    'city' => 'City ' . $i,
                    'state' => 'State',
                    'zip_code' => str_pad($i, 5, '0', STR_PAD_LEFT),
                    'country' => 'Country',
                    'tax_id' => 'TAX-' . str_pad($i, 8, '0', STR_PAD_LEFT),
                    'is_active' => true,
                ]
            );
        }
        $this->command->info('10 vendors created/updated');

        // 4. Create Product Batches for all products (so they show in POS)
        $products = Product::where('is_active', true)->get();
        foreach ($products as $product) {
            // Create 1-3 batches per product
            $batchCount = rand(1, 3);
            for ($b = 1; $b <= $batchCount; $b++) {
                ProductBatch::create([
                    'product_id' => $product->id,
                    'batch_no' => 'BATCH-' . strtoupper(Str::random(6)),
                    'expiry_date' => Carbon::now()->addMonths(rand(3, 24)),
                    'stock' => rand(10, 100),
                ]);
            }
            // Update product stock
            $product->update([
                'stock' => ProductBatch::where('product_id', $product->id)->sum('stock')
            ]);
        }
        $this->command->info('Product batches created for all products');

        // 5. Create 10 Purchase Invoices
        for ($i = 1; $i <= 10; $i++) {
            $vendor = $vendors[array_rand($vendors)];
            $subtotal = 0;
            $items = [];

            // 2-5 items per purchase
            $itemCount = rand(2, 5);
            $selectedProducts = $products->random($itemCount);

            foreach ($selectedProducts as $product) {
                $qty = rand(10, 50);
                $price = $product->purchase_price;
                $total = $qty * $price;
                $subtotal += $total;

                $items[] = [
                    'product_id' => $product->id,
                    'quantity' => $qty,
                    'purchase_price' => $price,
                    'total' => $total,
                ];
            }

            $taxPercent = 5;
            $taxAmount = ($subtotal * $taxPercent) / 100;
            $discountAmount = rand(0, $subtotal * 0.1);
            $grandTotal = $subtotal + $taxAmount - $discountAmount;

            // Generate unique invoice number
            $invoiceNo = 'PUR-' . now()->format('Ymd') . '-' . str_pad($i, 4, '0', STR_PAD_LEFT) . '-' . strtoupper(Str::random(4));
            // Ensure uniqueness
            while (Purchase::where('invoice_no', $invoiceNo)->exists()) {
                $invoiceNo = 'PUR-' . now()->format('Ymd') . '-' . str_pad($i, 4, '0', STR_PAD_LEFT) . '-' . strtoupper(Str::random(4));
            }

            $purchase = Purchase::create([
                'vendor_id' => $vendor->id,
                'invoice_no' => $invoiceNo,
                'purchase_date' => Carbon::now()->subDays(rand(0, 30)),
                'due_date' => Carbon::now()->addDays(rand(15, 45)),
                'subtotal' => $subtotal,
                'tax_percent' => $taxPercent,
                'tax_amount' => $taxAmount,
                'discount_amount' => $discountAmount,
                'grand_total' => $grandTotal,
                'payment_status' => rand(0, 1) ? 'paid' : 'pending',
                'payment_method' => ['cash', 'bank_transfer', 'cheque'][array_rand(['cash', 'bank_transfer', 'cheque'])],
                'created_by' => $user->id,
            ]);

            foreach ($items as $item) {
                $product = Product::find($item['product_id']);
                $batch = ProductBatch::create([
                    'product_id' => $product->id,
                    'batch_no' => 'BATCH-' . strtoupper(Str::random(6)),
                    'expiry_date' => Carbon::now()->addMonths(rand(6, 24)),
                    'stock' => $item['quantity'],
                ]);

                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $item['product_id'],
                    'batch_id' => $batch->id,
                    'batch_no' => $batch->batch_no,
                    'expiry_date' => $batch->expiry_date,
                    'purchase_price' => $item['purchase_price'],
                    'quantity' => $item['quantity'],
                    'total' => $item['total'],
                ]);

                // Update product stock
                $product->increment('stock', $item['quantity']);
            }
        }
        $this->command->info('10 purchase invoices created');

        // 6. Create 10 Sales Invoices (including some refunded/voided)
        for ($i = 1; $i <= 10; $i++) {
            $customer = rand(0, 1) ? $customers[array_rand($customers)] : null;
            $subtotal = 0;
            $items = [];

            // 1-4 items per sale
            $itemCount = rand(1, 4);
            $selectedProducts = $products->random($itemCount);

            foreach ($selectedProducts as $product) {
                $batches = $product->batches()->where('stock', '>', 0)->get();
                if ($batches->isEmpty()) continue;

                $batch = $batches->random();
                $qty = rand(1, min(5, $batch->stock));
                $price = $product->price;
                $total = $qty * $price;
                $subtotal += $total;

                $items[] = [
                    'product_id' => $product->id,
                    'batch_id' => $batch->id,
                    'quantity' => $qty,
                    'price' => $price,
                    'total' => $total,
                ];
            }

            if (empty($items)) continue;

            $discountType = rand(0, 1) ? 'percent' : 'fixed';
            $discountValue = $discountType === 'percent' ? rand(5, 15) : rand(10, 50);
            $discountAmount = $discountType === 'percent'
                ? ($subtotal * $discountValue) / 100
                : min($discountValue, $subtotal);

            $taxPercent = 5;
            $taxAmount = (($subtotal - $discountAmount) * $taxPercent) / 100;
            $grandTotal = ($subtotal - $discountAmount) + $taxAmount;

            $status = ['completed', 'completed', 'completed', 'refunded', 'voided'][array_rand(['completed', 'completed', 'completed', 'refunded', 'voided'])];

            // Generate unique invoice number
            $invoiceNo = 'INV-' . now()->format('Ymd') . '-' . str_pad($i, 4, '0', STR_PAD_LEFT) . '-' . strtoupper(Str::random(4));
            // Ensure uniqueness
            while (Sale::where('invoice_no', $invoiceNo)->exists()) {
                $invoiceNo = 'INV-' . now()->format('Ymd') . '-' . str_pad($i, 4, '0', STR_PAD_LEFT) . '-' . strtoupper(Str::random(4));
            }

            $sale = Sale::create([
                'customer_id' => $customer?->id,
                'invoice_no' => $invoiceNo,
                'subtotal' => $subtotal,
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'discount_amount' => $discountAmount,
                'tax_percent' => $taxPercent,
                'tax_amount' => $taxAmount,
                'grand_total' => $grandTotal,
                'status' => $status,
                'voided_at' => $status === 'voided' ? Carbon::now() : null,
                'refunded_at' => $status === 'refunded' ? Carbon::now() : null,
                'action_by' => $status !== 'completed' ? $user->id : null,
            ]);

            foreach ($items as $item) {
                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $item['product_id'],
                    'batch_id' => $item['batch_id'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'total' => $item['total'],
                ]);

                // Deduct stock only if completed
                if ($status === 'completed') {
                    $batch = ProductBatch::find($item['batch_id']);
                    $batch->decrement('stock', $item['quantity']);
                    Product::find($item['product_id'])->decrement('stock', $item['quantity']);
                }
            }

            if ($status === 'completed') {
                Payment::create([
                    'sale_id' => $sale->id,
                    'method' => ['cash', 'card'][array_rand(['cash', 'card'])],
                    'amount' => $grandTotal,
                    'status' => 'paid',
                ]);
            }
        }
        $this->command->info('10 sales invoices created');

        // 7. Create 10 Prescriptions
        for ($i = 1; $i <= 10; $i++) {
            $doctor = $doctors[array_rand($doctors)];
            $customer = $customers[array_rand($customers)];

            // Generate unique prescription number
            $prescriptionNo = 'PRES-' . now()->format('Ymd') . '-' . str_pad($i, 4, '0', STR_PAD_LEFT) . '-' . strtoupper(Str::random(4));
            // Ensure uniqueness
            while (Prescription::where('prescription_no', $prescriptionNo)->exists()) {
                $prescriptionNo = 'PRES-' . now()->format('Ymd') . '-' . str_pad($i, 4, '0', STR_PAD_LEFT) . '-' . strtoupper(Str::random(4));
            }

            Prescription::create([
                'doctor_id' => $doctor->id,
                'prescription_no' => $prescriptionNo,
                'patient_name' => $customer->name,
                'patient_age' => rand(18, 70),
                'patient_gender' => $customer->gender,
                'patient_address' => $customer->address,
                'patient_phone' => $customer->phone,
                'prescription_date' => Carbon::now()->subDays(rand(0, 30)),
                'diagnosis' => ['Fever', 'Cough', 'Headache', 'Cold', 'Pain'][array_rand(['Fever', 'Cough', 'Headache', 'Cold', 'Pain'])],
                'notes' => 'Follow up in 7 days',
                'status' => rand(0, 1) ? 'active' : 'completed',
                'created_by' => $user->id,
            ]);
        }
        $this->command->info('10 prescriptions created');

        $this->command->info('Demo data seeding completed!');
    }
}
