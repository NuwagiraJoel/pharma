@extends('multistore::layouts.superadmin')

@section('title')
Create Transfer - Multi-Store Control Hub
@endsection

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="bg-white rounded-lg shadow-md p-6">
        <h2 class="text-2xl font-bold text-gray-800 mb-6">Create Stock Transfer</h2>
        
        <form action="{{ route('superadmin.transfer.store') }}" method="POST" id="transferForm" onsubmit="return preventDoubleSubmit(this)">
            @csrf
            
            <div class="grid grid-cols-2 gap-6 mb-6">
                <div>
                    <label for="from_store_id" class="block text-sm font-medium text-gray-700 mb-2">From Store *</label>
                    <select name="from_store_id" id="from_store_id" required
                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">Select Store</option>
                        @foreach($stores as $store)
                        <option value="{{ $store->id }}">{{ $store->name }} ({{ $store->code }})</option>
                        @endforeach
                    </select>
                    @error('from_store_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                
                <div>
                    <label for="to_store_id" class="block text-sm font-medium text-gray-700 mb-2">To Store *</label>
                    <select name="to_store_id" id="to_store_id" required
                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">Select Store</option>
                        @foreach($stores as $store)
                        <option value="{{ $store->id }}">{{ $store->name }} ({{ $store->code }})</option>
                        @endforeach
                    </select>
                    @error('to_store_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
            
            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-2">Transfer Items *</label>
                <div id="items-container" class="space-y-3">
                    <div class="item-row flex gap-3">
                        <select name="items[0][product_id]" required
                            class="flex-1 rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="">Select Product</option>
                            @foreach($products as $product)
                            <option value="{{ $product->id }}" data-stock="{{ $product->stock ?? 0 }}" data-store-id="{{ $product->store_id }}">
                                {{ $product->name }} ({{ $product->sku ?? 'N/A' }}) - Stock: {{ $product->stock ?? 0 }}
                            </option>
                            @endforeach
                        </select>
                        <input type="number" name="items[0][quantity]" placeholder="Qty" min="1" required
                            class="w-24 rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <button type="button" onclick="removeItem(this)" class="px-3 py-2 bg-red-600 text-white rounded-md hover:bg-red-700">Remove</button>
                    </div>
                </div>
                <button type="button" onclick="addItem()" class="mt-3 px-4 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700">
                    + Add Item
                </button>
            </div>
            
            <div class="mb-6">
                <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                <textarea name="notes" id="notes" rows="3"
                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"></textarea>
            </div>
            
            <div class="flex justify-end space-x-3">
                <a href="{{ route('superadmin.transfer.requests') }}" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                    Cancel
                </a>
                <button type="submit" id="submitBtn" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-md disabled:opacity-50 disabled:cursor-not-allowed">
                    Create Transfer
                </button>
            </div>
        </form>
    </div>
</div>

<script>
let itemIndex = 1;
let isSubmitting = false;

document.addEventListener('DOMContentLoaded', function () {
    const fromStoreSelect = document.getElementById('from_store_id');
    if (fromStoreSelect) {
        fromStoreSelect.addEventListener('change', function () {
            filterProductsByStore(this.value);
        });
    }
});

function preventDoubleSubmit(form) {
    if (isSubmitting) {
        return false;
    }
    
    const submitBtn = document.getElementById('submitBtn');
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.textContent = 'Creating...';
    }
    
    isSubmitting = true;
    return true;
}

function addItem() {
    const container = document.getElementById('items-container');
    const firstSelect = container.querySelector('select[name^="items[0]"]');
    const productOptions = firstSelect ? firstSelect.innerHTML : '<option value="">Select Product</option>';
    
    const newItem = document.createElement('div');
    newItem.className = 'item-row flex gap-3';
    newItem.innerHTML = `
        <select name="items[${itemIndex}][product_id]" required
            class="flex-1 rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
            ${productOptions}
        </select>
        <input type="number" name="items[${itemIndex}][quantity]" placeholder="Qty" min="1" required
            class="w-24 rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
        <button type="button" onclick="removeItem(this)" class="px-3 py-2 bg-red-600 text-white rounded-md hover:bg-red-700">Remove</button>
    `;
    container.appendChild(newItem);
    const fromStoreSelect = document.getElementById('from_store_id');
    if (fromStoreSelect && fromStoreSelect.value) {
        filterProductsByStore(fromStoreSelect.value);
    }
    itemIndex++;
}

function removeItem(button) {
    const container = document.getElementById('items-container');
    if (container.children.length > 1) {
        button.closest('.item-row').remove();
    }
}

function filterProductsByStore(storeId) {
    const selects = document.querySelectorAll('select[name^="items["][name$="[product_id]"]');
    selects.forEach(select => {
        Array.from(select.options).forEach(option => {
            if (!option.value) {
                option.hidden = false;
                return;
            }
            const optionStoreId = option.getAttribute('data-store-id');
            if (!storeId) {
                option.hidden = false;
            } else {
                option.hidden = optionStoreId !== storeId;
            }
        });
        select.value = '';
    });
}
</script>
@endsection
