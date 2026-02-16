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

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Pos\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MarkupController extends Controller
{
    public function index()
    {
        $products = Product::with('category')->paginate(20);

        return view('admin.markup.index', compact('products'));
    }

    public function updateProductMarkup(Request $request, Product $product)
    {
        $request->validate([
            'markup_percent' => 'required|numeric|min:0|max:1000',
            'recalculate_price' => 'boolean',
        ]);

        $product->update([
            'markup_percent' => $request->markup_percent,
        ]);

        // Recalculate selling price if requested and purchase_price exists
        if ($request->recalculate_price && $product->purchase_price > 0) {
            $sellingPrice = $product->purchase_price * (1 + ($request->markup_percent / 100));
            $product->update(['price' => round($sellingPrice, 2)]);
        }

        return redirect()->route('admin.markup.index')
            ->with('success', 'Product markup updated successfully.');
    }

    public function applyToAll(Request $request)
    {
        $request->validate([
            'markup_percent' => 'required|numeric|min:0|max:1000',
            'recalculate_prices' => 'boolean',
        ]);

        $markup = $request->markup_percent;
        $recalculate = $request->has('recalculate_prices');

        DB::transaction(function () use ($markup, $recalculate) {
            $query = Product::query();

            if ($recalculate) {
                $products = $query->where('purchase_price', '>', 0)->get();
                foreach ($products as $product) {
                    $sellingPrice = $product->purchase_price * (1 + ($markup / 100));
                    $product->update([
                        'markup_percent' => $markup,
                        'price' => round($sellingPrice, 2),
                    ]);
                }
            } else {
                $query->update(['markup_percent' => $markup]);
            }
        });

        return redirect()->route('admin.markup.index')
            ->with('success', 'Markup applied to all products successfully.');
    }
}
