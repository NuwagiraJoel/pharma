<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Modules\Prescription\Models\LabTest;

class LabTestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $labTests = [
            ['name' => 'Complete Blood Count (CBC)', 'code' => 'CBC', 'description' => 'Complete blood count with differential'],
            ['name' => 'Lipid Profile', 'code' => 'LIPID', 'description' => 'Total cholesterol, HDL, LDL, Triglycerides'],
            ['name' => 'Blood Glucose (Fasting)', 'code' => 'BG-F', 'description' => 'Fasting blood glucose test'],
            ['name' => 'Blood Glucose (Random)', 'code' => 'BG-R', 'description' => 'Random blood glucose test'],
            ['name' => 'HbA1c (Glycated Hemoglobin)', 'code' => 'HBA1C', 'description' => 'Average blood sugar over 2-3 months'],
            ['name' => 'Liver Function Test (LFT)', 'code' => 'LFT', 'description' => 'ALT, AST, Bilirubin, Albumin'],
            ['name' => 'Kidney Function Test (KFT)', 'code' => 'KFT', 'description' => 'Creatinine, Urea, Uric Acid'],
            ['name' => 'Thyroid Function Test (TFT)', 'code' => 'TFT', 'description' => 'TSH, T3, T4'],
            ['name' => 'Urine Analysis', 'code' => 'UA', 'description' => 'Complete urine examination'],
            ['name' => 'ECG (Electrocardiogram)', 'code' => 'ECG', 'description' => 'Heart rhythm and electrical activity'],
            ['name' => 'Chest X-Ray', 'code' => 'CXR', 'description' => 'Chest radiography'],
            ['name' => 'Ultrasound Abdomen', 'code' => 'USG-ABD', 'description' => 'Abdominal ultrasound'],
            ['name' => 'Vitamin D', 'code' => 'VIT-D', 'description' => '25-Hydroxyvitamin D test'],
            ['name' => 'Vitamin B12', 'code' => 'VIT-B12', 'description' => 'Vitamin B12 level'],
            ['name' => 'Hemoglobin', 'code' => 'HB', 'description' => 'Hemoglobin level'],
        ];

        foreach ($labTests as $index => $test) {
            LabTest::create([
                'name' => $test['name'],
                'code' => $test['code'],
                'description' => $test['description'],
                'is_active' => true,
                'sort_order' => $index,
            ]);
        }
    }
}

