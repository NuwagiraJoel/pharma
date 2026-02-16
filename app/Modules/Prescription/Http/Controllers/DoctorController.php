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
use App\Modules\Prescription\Models\Doctor;
use Illuminate\Http\Request;

class DoctorController extends Controller
{
    /**
     * Display a listing of doctors
     */
    public function index(Request $request)
    {
        $query = Doctor::withCount('prescriptions');

        // Search
        if ($request->has('search') && $request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                    ->orWhere('specialization', 'like', '%' . $request->search . '%')
                    ->orWhere('license_number', 'like', '%' . $request->search . '%');
            });
        }

        // Status filter
        if ($request->has('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        // Order by name alphabetically when searching, otherwise by name (always alphabetical)
        if ($request->has('search') && $request->search) {
            $query->orderBy('name', 'asc');
        } else {
            $query->orderBy('name', 'asc');
        }

        $doctors = $query->paginate(20);

        return view('prescription::doctors.index', compact('doctors'));
    }

    /**
     * Show the form for creating a new doctor
     */
    public function create()
    {
        return view('prescription::doctors.create');
    }

    /**
     * Store a newly created doctor
     */
    public function store(Request $request)
    {
        // Check if this is a JSON request (AJAX from modal)
        $isJsonRequest = $request->expectsJson() 
            || $request->ajax() 
            || $request->wantsJson()
            || $request->header('Content-Type') === 'application/json'
            || $request->header('Accept') === 'application/json';

        try {
            // Check for existing doctor by license_number if provided
            $existingDoctor = null;
            if ($request->filled('license_number')) {
                $existingDoctor = Doctor::where('license_number', $request->license_number)->first();
            }
            
            // If no license_number, check by name + phone combination
            if (!$existingDoctor && $request->filled('name') && $request->filled('phone')) {
                $existingDoctor = Doctor::where('name', $request->name)
                    ->where('phone', $request->phone)
                    ->first();
            }
            
            // If doctor exists, return existing doctor for JSON requests
            if ($existingDoctor && $isJsonRequest) {
                return response()->json([
                    'success' => true,
                    'message' => 'Doctor already exists.',
                    'doctor' => $existingDoctor,
                    'existing' => true
                ]);
            }
            
            // For non-JSON requests, show error if duplicate
            if ($existingDoctor && !$isJsonRequest) {
                return back()
                    ->withInput()
                    ->with('error', 'Doctor with this license number or name+phone combination already exists.');
            }
            
            $request->validate([
                'name' => 'required|string|max:255',
                'specialization' => 'nullable|string|max:255',
                'license_number' => 'nullable|string|max:100',
                'email' => 'nullable|email|max:255',
                'phone' => 'nullable|string|max:50',
                'address' => 'nullable|string',
                'notes' => 'nullable|string',
                'is_active' => 'boolean',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            // Return JSON validation errors for AJAX requests
            if ($isJsonRequest) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $e->errors()
                ], 422);
            }
            throw $e;
        }

        $doctor = Doctor::create(array_merge($request->all(), ['is_active' => $request->input('is_active', true)]));

        // Return JSON for AJAX requests
        if ($isJsonRequest) {
            return response()->json([
                'success' => true,
                'message' => 'Doctor created successfully.',
                'doctor' => $doctor
            ]);
        }

        return redirect()
            ->route('admin.prescription.doctors.index')
            ->with('success', 'Doctor created successfully.');
    }

    /**
     * Display the specified doctor
     */
    public function show(Doctor $doctor)
    {
        $doctor->load(['prescriptions' => function ($query) {
            $query->latest()->take(10);
        }]);

        return view('prescription::doctors.show', compact('doctor'));
    }

    /**
     * Show the form for editing the specified doctor
     */
    public function edit(Doctor $doctor)
    {
        return view('prescription::doctors.edit', compact('doctor'));
    }

    /**
     * Update the specified doctor
     */
    public function update(Request $request, Doctor $doctor)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'specialization' => 'nullable|string|max:255',
            'license_number' => 'nullable|string|max:100',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'notes' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $doctor->update($request->all());

        return redirect()
            ->route('admin.prescription.doctors.index')
            ->with('success', 'Doctor updated successfully.');
    }

    /**
     * Remove the specified doctor
     */
    public function destroy(Doctor $doctor)
    {
        // Check if doctor has prescriptions
        if ($doctor->prescriptions()->count() > 0) {
            return redirect()
                ->route('admin.prescription.doctors.index')
                ->with('error', 'Cannot delete doctor with existing prescriptions.');
        }

        $doctor->delete();

        return redirect()
            ->route('admin.prescription.doctors.index')
            ->with('success', 'Doctor deleted successfully.');
    }
}
