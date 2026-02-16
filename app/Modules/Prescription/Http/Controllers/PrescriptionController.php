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

namespace App\Modules\Prescription\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Prescription\Models\Prescription;
use App\Modules\Prescription\Models\PrescriptionItem;
use App\Modules\Prescription\Models\Doctor;
use App\Modules\Prescription\Models\LabTest;
use App\Modules\Pos\Models\Sale;
use App\Modules\Pos\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class PrescriptionController extends Controller
{
    /**
     * Display a listing of prescriptions
     */
    public function index(Request $request)
    {
        $query = Prescription::with(['doctor', 'sale']);

        // Search
        if ($request->has('search') && $request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('prescription_no', 'like', '%' . $request->search . '%')
                    ->orWhere('patient_name', 'like', '%' . $request->search . '%')
                    ->orWhere('patient_phone', 'like', '%' . $request->search . '%');
            });
        }

        // Status filter
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        // Doctor filter
        if ($request->has('doctor_id') && $request->doctor_id) {
            $query->where('doctor_id', $request->doctor_id);
        }

        // Date range filter
        if ($request->has('date_from') && $request->date_from) {
            $query->whereDate('prescription_date', '>=', $request->date_from);
        }
        if ($request->has('date_to') && $request->date_to) {
            $query->whereDate('prescription_date', '<=', $request->date_to);
        }

        // Always order alphabetically by patient name (A-Z) for consistent sorting
        // This ensures results are sorted immediately as user types
        $query->orderBy('patient_name', 'asc');

        $prescriptions = $query->paginate(20);
        $doctors = Doctor::active()->get();

        return view('prescription::prescriptions.index', compact('prescriptions', 'doctors'));
    }

    /**
     * Show the form for creating a new prescription
     */
    public function create()
    {
        $doctors = Doctor::active()->get();
        $products = Product::active()->orderBy('name')->get();
        $labTests = LabTest::active()->orderBy('name')->get();
        return view('prescription::prescriptions.create', compact('doctors', 'products', 'labTests'));
    }

    /**
     * Store a newly created prescription
     */
    public function store(Request $request)
    {
        $request->validate([
            'doctor_id' => 'nullable|exists:doctors,id',
            'patient_name' => 'required|string|max:255',
            'patient_age' => 'nullable|string|max:10',
            'patient_gender' => 'nullable|in:male,female,other',
            'patient_address' => 'nullable|string',
            'patient_phone' => 'nullable|string|max:50',
            'prescription_date' => 'required|date',
            'diagnosis' => 'nullable|string',
            'notes' => 'nullable|string',
            'items' => 'nullable|array',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.strength' => 'nullable|string|max:255',
            'items.*.dosage' => 'nullable|string|max:255',
            'items.*.time_of_day' => 'nullable|array',
            'items.*.meal_relation' => 'nullable|in:before_meal,after_meal,with_food,empty_stomach',
            'items.*.instructions' => 'nullable|string',
            'items.*.duration_days' => 'nullable|integer|min:1',
            'items.*.total_quantity' => 'nullable|integer|min:1',
            'lab_tests' => 'nullable|array',
            'lab_tests.*' => 'exists:lab_tests,id',
        ]);

        DB::beginTransaction();
        try {
            $prescription = Prescription::create([
                'doctor_id' => $request->doctor_id,
                'prescription_no' => 'RX-' . now()->format('Ymd') . '-' . Str::upper(Str::random(6)),
                'patient_name' => $request->patient_name,
                'patient_age' => $request->patient_age,
                'patient_gender' => $request->patient_gender,
                'patient_address' => $request->patient_address,
                'patient_phone' => $request->patient_phone,
                'prescription_date' => $request->prescription_date,
                'diagnosis' => $request->diagnosis,
                'notes' => $request->notes,
                'status' => 'active',
                'created_by' => Auth::id(),
            ]);

            // Save prescription items (medicines)
            if ($request->has('items') && is_array($request->items)) {
                foreach ($request->items as $index => $item) {
                    if (!empty($item['product_id'])) {
                        $prescriptionItem = PrescriptionItem::create([
                            'prescription_id' => $prescription->id,
                            'product_id' => $item['product_id'],
                            'strength' => $item['strength'] ?? null,
                            'dosage' => $item['dosage'] ?? null,
                            'time_of_day' => $item['time_of_day'] ?? null,
                            'meal_relation' => $item['meal_relation'] ?? null,
                            'instructions' => $item['instructions'] ?? null,
                            'duration_days' => $item['duration_days'] ?? null,
                            'total_quantity' => $item['total_quantity'] ?? null,
                            'sort_order' => $index,
                        ]);

                        // Auto-generate instructions if not provided
                        if (empty($prescriptionItem->instructions)) {
                            $prescriptionItem->instructions = $prescriptionItem->generateInstructions();
                            $prescriptionItem->save();
                        }
                    }
                }
            }

            // Save lab tests
            if ($request->has('lab_tests') && is_array($request->lab_tests)) {
                foreach ($request->lab_tests as $index => $labTestId) {
                    $prescription->labTests()->attach($labTestId, [
                        'sort_order' => $index,
                    ]);
                }
            }

            DB::commit();

            return redirect()
                ->route('admin.prescription.show', $prescription)
                ->with('success', 'Prescription created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()
                ->withInput()
                ->with('error', 'Failed to create prescription: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified prescription
     */
    public function show(Prescription $prescription)
    {
        $prescription->load(['doctor', 'sale.items.product', 'creator', 'items.product', 'labTests']);

        // Get available sales for linking (if not already linked)
        $availableSales = null;
        if (!$prescription->sale_id) {
            $availableSales = Sale::where('status', 'completed')
                ->whereDoesntHave('prescription')
                ->latest()
                ->take(10)
                ->get();
        }

        return view('prescription::prescriptions.show', compact('prescription', 'availableSales'));
    }

    /**
     * Print prescription
     */
    public function print(Prescription $prescription)
    {
        $prescription->load(['doctor', 'items.product', 'labTests', 'creator']);
        return view('prescription::prescriptions.print', compact('prescription'));
    }

    /**
     * Show the form for editing the specified prescription
     */
    public function edit(Prescription $prescription)
    {
        // Don't allow editing if prescription is linked to a sale
        if ($prescription->sale_id) {
            return redirect()
                ->route('admin.prescription.show', $prescription)
                ->with('error', 'Cannot edit prescription that is linked to a sale.');
        }

        $doctors = Doctor::active()->get();
        return view('prescription::prescriptions.edit', compact('prescription', 'doctors'));
    }

    /**
     * Update the specified prescription
     */
    public function update(Request $request, Prescription $prescription)
    {
        // Don't allow updating if prescription is linked to a sale
        if ($prescription->sale_id) {
            return redirect()
                ->route('admin.prescription.show', $prescription)
                ->with('error', 'Cannot update prescription that is linked to a sale.');
        }

        $request->validate([
            'doctor_id' => 'nullable|exists:doctors,id',
            'patient_name' => 'required|string|max:255',
            'patient_age' => 'nullable|string|max:10',
            'patient_gender' => 'nullable|in:male,female,other',
            'patient_address' => 'nullable|string',
            'patient_phone' => 'nullable|string|max:50',
            'prescription_date' => 'required|date',
            'diagnosis' => 'nullable|string',
            'notes' => 'nullable|string',
            'status' => 'required|in:active,completed,cancelled',
        ]);

        $prescription->update($request->all());

        return redirect()
            ->route('admin.prescription.show', $prescription)
            ->with('success', 'Prescription updated successfully.');
    }

    /**
     * Link prescription to a sale
     */
    public function linkSale(Request $request, Prescription $prescription)
    {
        $request->validate([
            'sale_id' => 'required|exists:sales,id',
        ]);

        // Check if sale is already linked to another prescription
        $existingPrescription = Prescription::where('sale_id', $request->sale_id)->first();
        if ($existingPrescription && $existingPrescription->id !== $prescription->id) {
            return back()->with('error', 'This sale is already linked to another prescription.');
        }

        // Check if prescription is already linked
        if ($prescription->sale_id) {
            return back()->with('error', 'Prescription is already linked to a sale.');
        }

        $prescription->update([
            'sale_id' => $request->sale_id,
            'status' => 'completed',
        ]);

        return redirect()
            ->route('admin.prescription.show', $prescription)
            ->with('success', 'Prescription linked to sale successfully.');
    }
}










