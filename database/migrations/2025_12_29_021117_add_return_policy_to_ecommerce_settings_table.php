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

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('ecommerce_settings')) {
            return;
        }

        // Add return policy setting
        \DB::table('ecommerce_settings')->insertOrIgnore([
            [
                'key' => 'return_policy_content',
                'value' => '<h2>Return Policy</h2>
<p>We want you to be completely satisfied with your purchase. If you are not happy with your order, you can return it within 30 days of delivery.</p>

<h3>Eligible Items</h3>
<ul>
    <li>Items must be unopened and in original packaging</li>
    <li>Items must be in the same condition as when received</li>
    <li>Prescription medications cannot be returned for safety reasons</li>
</ul>

<h3>Return Process</h3>
<ol>
    <li>Contact our customer service team to initiate a return</li>
    <li>Receive a return authorization number</li>
    <li>Package the item securely with the original packaging</li>
    <li>Ship the item back to us using a trackable method</li>
</ol>

<h3>Refund Processing</h3>
<p>Once we receive and inspect your returned item, we will process your refund within 5-7 business days. The refund will be issued to your original payment method.</p>

<h3>Contact Us</h3>
<p>For any questions about returns, please contact us at our customer service email or phone number.</p>',
                'group' => 'frontend',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('ecommerce_settings')) {
            return;
        }

        \DB::table('ecommerce_settings')->where('key', 'return_policy_content')->delete();
    }
};
