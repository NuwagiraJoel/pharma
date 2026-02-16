@extends('multistore::layouts.superadmin')

@section('title')
Bulk Upload Products - Multi-Store Control Hub
@endsection

@section('content')
<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h2 class="text-2xl font-bold text-gray-800">Bulk Upload Products</h2>
        <a href="{{ route('superadmin.products.bulk-upload.template') }}" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg font-medium">
            <i class="fas fa-download"></i> Download Template
        </a>
    </div>

    <div class="bg-white rounded-lg shadow-md p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">Upload Product File</h3>
        
        <form action="{{ route('superadmin.products.bulk-upload.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            
            <div class="mb-4">
                <label for="store_id" class="block text-sm font-medium text-gray-700 mb-2">
                    Select Store <span class="text-red-500">*</span>
                </label>
                <select name="store_id" id="store_id" required
                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Select a store</option>
                    @foreach($stores as $store)
                    <option value="{{ $store->id }}">{{ $store->name }} ({{ $store->code }})</option>
                    @endforeach
                </select>
                @error('store_id')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
            
            <div class="mb-4">
                <label for="file" class="block text-sm font-medium text-gray-700 mb-2">
                    Select File (CSV) <span class="text-red-500">*</span>
                </label>
                <input type="file" name="file" id="file" accept=".csv,.txt" required
                    class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                @error('file')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
            
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">
                <h4 class="text-sm font-semibold text-blue-800 mb-2">File Format Requirements:</h4>
                <p class="text-sm text-blue-700 mb-2">
                    <strong>Columns:</strong> Name*, Category, SKU, Barcode, Strength, Unit Type*, Price*, Purchase Price*, Stock*, Batch No*, Expiry Date*, Vendor, Description
                </p>
                <p class="text-xs text-red-600 font-medium mb-2">* Required fields</p>
                <ul class="text-sm text-blue-700 space-y-1 list-disc list-inside">
                    <li>File must be in CSV format</li>
                    <li>Required fields: Name, Unit Type, Price (Selling Price), Purchase Price, Stock, Batch No, Expiry Date</li>
                    <li>Optional fields: Category, SKU, Barcode, Strength, Vendor, Description</li>
                    <li>Download the template for the correct format with example data</li>
                    <li>Batch numbers must be unique across all stores</li>
                </ul>
            </div>
            
            <div class="flex justify-end space-x-3">
                <a href="{{ route('superadmin.dashboard') }}" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                    Cancel
                </a>
                <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-md">
                    <i class="fas fa-upload"></i> Upload Products
                </button>
            </div>
        </form>
    </div>
    
    @if(session('success'))
    <div class="bg-green-50 border border-green-200 rounded-lg p-4">
        <p class="text-sm text-green-800 whitespace-pre-line">{{ session('success') }}</p>
    </div>
    @endif
    
    @if(session('warning'))
    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
        <p class="text-sm text-yellow-800 whitespace-pre-line">{{ session('warning') }}</p>
    </div>
    @endif
    
    @if(session('error'))
    <div class="bg-red-50 border border-red-200 rounded-lg p-4">
        <p class="text-sm text-red-800">{{ session('error') }}</p>
    </div>
    @endif
</div>
@endsection
