<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Modules\Pos\Models\Product;
use App\Modules\ProductManagement\Models\Category;

class SampleProductsSeeder extends Seeder
{
    public function run(): void
    {
        // Create 7 categories
        $categories = [
            ['name' => 'Medicines', 'description' => 'General medicines and prescription drugs'],
            ['name' => 'Vitamins & Supplements', 'description' => 'Vitamins, minerals, and dietary supplements'],
            ['name' => 'Personal Care', 'description' => 'Personal hygiene and care products'],
            ['name' => 'Baby Care', 'description' => 'Baby products and infant care items'],
            ['name' => 'Health Devices', 'description' => 'Medical devices and health monitoring equipment'],
            ['name' => 'Wellness Products', 'description' => 'Wellness and lifestyle health products'],
            ['name' => 'First Aid', 'description' => 'First aid supplies and emergency care products'],
        ];

        $categoryMap = [];
        foreach ($categories as $catData) {
            $category = Category::firstOrCreate(
                ['name' => $catData['name']],
                [
                    'description' => $catData['description'],
                    'is_active' => true
                ]
            );
            $categoryMap[$catData['name']] = $category->id;
        }

        // Default category for products without specific category
        $defaultCategory = $categoryMap['Medicines'];

        $products = [
            // Medicines category
            ['name' => 'Paracetamol 500mg', 'strength' => '500mg', 'unit_type' => 'tablets', 'price' => 5.00, 'purchase_price' => 3.00, 'stock' => 500, 'low_stock_threshold' => 50, 'category' => 'Medicines'],
            ['name' => 'Amoxicillin 250mg', 'strength' => '250mg', 'unit_type' => 'capsules', 'price' => 45.00, 'purchase_price' => 30.00, 'stock' => 200, 'low_stock_threshold' => 20, 'category' => 'Medicines'],
            ['name' => 'Ibuprofen 400mg', 'strength' => '400mg', 'unit_type' => 'tablets', 'price' => 8.00, 'purchase_price' => 5.00, 'stock' => 300, 'low_stock_threshold' => 30, 'category' => 'Medicines'],
            ['name' => 'Ciprofloxacin 500mg', 'strength' => '500mg', 'unit_type' => 'tablets', 'price' => 38.00, 'purchase_price' => 28.00, 'stock' => 140, 'low_stock_threshold' => 14, 'category' => 'Medicines'],
            ['name' => 'Azithromycin 500mg', 'strength' => '500mg', 'unit_type' => 'tablets', 'price' => 65.00, 'purchase_price' => 45.00, 'stock' => 100, 'low_stock_threshold' => 10, 'category' => 'Medicines'],
            
            // Vitamins & Supplements
            ['name' => 'Multivitamin Tablets', 'strength' => 'Multi', 'unit_type' => 'tablets', 'price' => 48.00, 'purchase_price' => 35.00, 'stock' => 240, 'low_stock_threshold' => 24, 'category' => 'Vitamins & Supplements'],
            ['name' => 'Calcium Carbonate 500mg', 'strength' => '500mg', 'unit_type' => 'tablets', 'price' => 10.00, 'purchase_price' => 7.00, 'stock' => 350, 'low_stock_threshold' => 35, 'category' => 'Vitamins & Supplements'],
            
            // Personal Care
            ['name' => 'Cetirizine 10mg', 'strength' => '10mg', 'unit_type' => 'tablets', 'price' => 12.00, 'purchase_price' => 8.00, 'stock' => 250, 'low_stock_threshold' => 25, 'category' => 'Personal Care'],
            
            // Baby Care
            ['name' => 'Baby Paracetamol Syrup', 'strength' => '120mg/5ml', 'unit_type' => 'ml', 'price' => 45.00, 'purchase_price' => 30.00, 'stock' => 150, 'low_stock_threshold' => 15, 'category' => 'Baby Care'],
            
            // Health Devices
            ['name' => 'Digital Thermometer', 'strength' => 'N/A', 'unit_type' => 'pieces', 'price' => 250.00, 'purchase_price' => 180.00, 'stock' => 50, 'low_stock_threshold' => 5, 'category' => 'Health Devices'],
            ['name' => 'Blood Pressure Monitor', 'strength' => 'N/A', 'unit_type' => 'pieces', 'price' => 1200.00, 'purchase_price' => 900.00, 'stock' => 20, 'low_stock_threshold' => 2, 'category' => 'Health Devices'],
            
            // Wellness Products
            ['name' => 'Omeprazole 20mg', 'strength' => '20mg', 'unit_type' => 'capsules', 'price' => 35.00, 'purchase_price' => 25.00, 'stock' => 150, 'low_stock_threshold' => 15, 'category' => 'Wellness Products'],
            
            // First Aid
            ['name' => 'Bandage Roll', 'strength' => '5cm x 5m', 'unit_type' => 'pieces', 'price' => 25.00, 'purchase_price' => 15.00, 'stock' => 200, 'low_stock_threshold' => 20, 'category' => 'First Aid'],
            ['name' => 'Antiseptic Solution', 'strength' => '100ml', 'unit_type' => 'ml', 'price' => 55.00, 'purchase_price' => 40.00, 'stock' => 100, 'low_stock_threshold' => 10, 'category' => 'First Aid'],
            
            // More Medicines
            ['name' => 'Metformin 500mg', 'strength' => '500mg', 'unit_type' => 'tablets', 'price' => 15.00, 'purchase_price' => 10.00, 'stock' => 400, 'low_stock_threshold' => 40, 'category' => 'Medicines'],
            ['name' => 'Amlodipine 5mg', 'strength' => '5mg', 'unit_type' => 'tablets', 'price' => 25.00, 'purchase_price' => 18.00, 'stock' => 180, 'low_stock_threshold' => 18, 'category' => 'Medicines'],
            ['name' => 'Atorvastatin 20mg', 'strength' => '20mg', 'unit_type' => 'tablets', 'price' => 55.00, 'purchase_price' => 40.00, 'stock' => 120, 'low_stock_threshold' => 12, 'category' => 'Medicines'],
            ['name' => 'Losartan 50mg', 'strength' => '50mg', 'unit_type' => 'tablets', 'price' => 42.00, 'purchase_price' => 30.00, 'stock' => 160, 'low_stock_threshold' => 16, 'category' => 'Medicines'],
            ['name' => 'Aspirin 75mg', 'strength' => '75mg', 'unit_type' => 'tablets', 'price' => 6.00, 'purchase_price' => 4.00, 'stock' => 600, 'low_stock_threshold' => 60, 'category' => 'Medicines'],
            ['name' => 'Doxycycline 100mg', 'strength' => '100mg', 'unit_type' => 'capsules', 'price' => 28.00, 'purchase_price' => 20.00, 'stock' => 220, 'low_stock_threshold' => 22, 'category' => 'Medicines'],
            ['name' => 'Levothyroxine 50mcg', 'strength' => '50mcg', 'unit_type' => 'tablets', 'price' => 32.00, 'purchase_price' => 22.00, 'stock' => 190, 'low_stock_threshold' => 19, 'category' => 'Medicines'],
            ['name' => 'Furosemide 40mg', 'strength' => '40mg', 'unit_type' => 'tablets', 'price' => 18.00, 'purchase_price' => 12.00, 'stock' => 280, 'low_stock_threshold' => 28, 'category' => 'Medicines'],
            ['name' => 'Warfarin 5mg', 'strength' => '5mg', 'unit_type' => 'tablets', 'price' => 22.00, 'purchase_price' => 15.00, 'stock' => 170, 'low_stock_threshold' => 17, 'category' => 'Medicines'],
            ['name' => 'Insulin Glargine 100IU', 'strength' => '100IU/ml', 'unit_type' => 'ml', 'price' => 850.00, 'purchase_price' => 650.00, 'stock' => 50, 'low_stock_threshold' => 5, 'category' => 'Medicines'],
            ['name' => 'Salbutamol Inhaler', 'strength' => '100mcg', 'unit_type' => 'pieces', 'price' => 125.00, 'purchase_price' => 90.00, 'stock' => 80, 'low_stock_threshold' => 8, 'category' => 'Medicines'],
        ];

        foreach ($products as $index => $productData) {
            // Get category ID from category name
            $categoryName = $productData['category'] ?? 'Medicines';
            $categoryId = $categoryMap[$categoryName] ?? $defaultCategory;
            
            // Remove category from productData before creating
            unset($productData['category']);
            
            Product::firstOrCreate(
                [
                    'name' => $productData['name'],
                ],
                array_merge($productData, [
                    'category_id' => $categoryId,
                    'is_active' => true,
                ])
            );
        }

        $this->command->info('7 categories created successfully!');
        $this->command->info('20 sample products created successfully!');
    }
}






















