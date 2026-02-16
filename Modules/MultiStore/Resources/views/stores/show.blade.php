@extends('layouts.app')

@section('title', 'Store Details')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">Store Details: {{ $store->name }}</h3>
                    <a href="{{ route('admin.stores.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Stores
                    </a>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h5>Store Information</h5>
                            <table class="table table-bordered">
                                <tr>
                                    <th width="30%">Name:</th>
                                    <td>{{ $store->name }}</td>
                                </tr>
                                <tr>
                                    <th>Code:</th>
                                    <td><span class="badge badge-info">{{ $store->code }}</span></td>
                                </tr>
                                <tr>
                                    <th>Address:</th>
                                    <td>{{ $store->address ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Phone:</th>
                                    <td>{{ $store->phone ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Email:</th>
                                    <td>{{ $store->email ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Manager:</th>
                                    <td>{{ $store->manager_name ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Status:</th>
                                    <td>
                                        @if($store->is_active)
                                        <span class="badge badge-success">Active</span>
                                        @else
                                        <span class="badge badge-danger">Inactive</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>Default Store:</th>
                                    <td>
                                        @if($store->is_default)
                                        <span class="badge badge-warning">Yes</span>
                                        @else
                                        <span class="badge badge-secondary">No</span>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h5>Assigned Managers</h5>
                            @if($store->users->count() > 0)
                            <div class="list-group">
                                @foreach($store->users as $user)
                                <div class="list-group-item">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong>{{ $user->name }}</strong>
                                            <br>
                                            <small class="text-muted">{{ $user->email }}</small>
                                        </div>
                                        @if($user->pivot->is_primary)
                                        <span class="badge badge-primary">Primary</span>
                                        @endif
                                    </div>
                                </div>
                                @endforeach
                            </div>
                            @else
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i> No managers assigned to this store.
                            </div>
                            @endif
                        </div>
                    </div>
                    <div class="mt-3">
                        <a href="{{ route('admin.stores.edit', $store) }}" class="btn btn-primary">
                            <i class="fas fa-edit"></i> Edit Store
                        </a>
                        @if(!$store->is_default)
                        <form action="{{ route('admin.stores.destroy', $store) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this store?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger">
                                <i class="fas fa-trash"></i> Delete Store
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

