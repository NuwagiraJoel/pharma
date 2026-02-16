@extends('layouts.app')

@section('title', 'Stores Management')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">Stores Management</h3>
                    <a href="{{ route('admin.stores.create') }}" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add New Store
                    </a>
                </div>
                <div class="card-body">
                    @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    @endif

                    @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        {{ session('error') }}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    @endif

                    @if($stores->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Code</th>
                                    <th>Address</th>
                                    <th>Phone</th>
                                    <th>Email</th>
                                    <th>Status</th>
                                    <th>Default</th>
                                    <th>Managers</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($stores as $store)
                                <tr>
                                    <td>{{ $store->name }}</td>
                                    <td><span class="badge badge-info">{{ $store->code }}</span></td>
                                    <td>{{ $store->address ?? 'N/A' }}</td>
                                    <td>{{ $store->phone ?? 'N/A' }}</td>
                                    <td>{{ $store->email ?? 'N/A' }}</td>
                                    <td>
                                        @if($store->is_active)
                                        <span class="badge badge-success">Active</span>
                                        @else
                                        <span class="badge badge-danger">Inactive</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($store->is_default)
                                        <span class="badge badge-warning">Default</span>
                                        @else
                                        <form action="{{ route('admin.stores.set-default', $store) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-warning">Set Default</button>
                                        </form>
                                        @endif
                                    </td>
                                    <td>{{ $store->users->count() }} manager(s)</td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="{{ route('admin.stores.show', $store) }}" class="btn btn-sm btn-info" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="{{ route('admin.stores.edit', $store) }}" class="btn btn-sm btn-primary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form action="{{ route('admin.stores.toggle-status', $store) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-warning" title="{{ $store->is_active ? 'Deactivate' : 'Activate' }}">
                                                    <i class="fas fa-{{ $store->is_active ? 'toggle-on' : 'toggle-off' }}"></i>
                                                </button>
                                            </form>
                                            @if(!$store->is_default)
                                            <form action="{{ route('admin.stores.destroy', $store) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this store?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">
                        {{ $stores->links() }}
                    </div>
                    @else
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No stores found. <a href="{{ route('admin.stores.create') }}">Create your first store</a>.
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

