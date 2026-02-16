@extends('layouts.app')

@section('title', 'Stock Transfers')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">Stock Transfers</h3>
                    <a href="{{ route('admin.stores.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Stores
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

                    @if($transfers->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Transfer #</th>
                                    <th>From Store</th>
                                    <th>To Store</th>
                                    <th>Status</th>
                                    <th>Requested By</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($transfers as $transfer)
                                <tr>
                                    <td>#{{ $transfer->transfer_no ?? $transfer->id }}</td>
                                    <td>{{ $transfer->fromStore->name ?? 'N/A' }}</td>
                                    <td>{{ $transfer->toStore->name ?? 'N/A' }}</td>
                                    <td>
                                        @php
                                            $statusColors = [
                                                'pending' => 'warning',
                                                'approved' => 'info',
                                                'rejected' => 'danger',
                                                'received' => 'success',
                                                'completed' => 'secondary',
                                            ];
                                            $color = $statusColors[$transfer->status] ?? 'secondary';
                                        @endphp
                                        <span class="badge badge-{{ $color }}">{{ ucfirst($transfer->status) }}</span>
                                    </td>
                                    <td>{{ $transfer->requester->name ?? 'N/A' }}</td>
                                    <td>{{ $transfer->created_at->format('M d, Y h:i A') }}</td>
                                    <td>
                                        <a href="{{ route('superadmin.transfer.show', $transfer) }}" class="btn btn-sm btn-info">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">
                        {{ $transfers->links() }}
                    </div>
                    @else
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No stock transfers found.
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

