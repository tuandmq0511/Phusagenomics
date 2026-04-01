@extends('backend.dashboard.layout')

@section('title', __('accumulated_fund.promotions_title'))

@section('content')
@include('backend.dashboard.component.breadcrumb', ['title' => __('accumulated_fund.promotions_title')])

<style>
    .table {
        table-layout: fixed;
        width: 100%;
    }
    
    .table th:nth-child(1) { width: 10%; }
    .table th:nth-child(2) { width: 25%; }
    .table th:nth-child(3) { width: 8%; }
    .table th:nth-child(4) { width: 12%; }
    .table th:nth-child(5) { width: 15%; }
    .table th:nth-child(6) { width: 8%; }
    .table th:nth-child(7) { width: 8%; }
    .table th:nth-child(8) { width: 12%; }
    .table th:nth-child(9) { width: 7%; }
    .table th:nth-child(10) { width: 10%; }
    
    .table td {
        word-wrap: break-word;
        overflow: hidden;
    }
    
    .table td:nth-child(2) {
        white-space: normal;
    }
</style>

<div class="wrapper wrapper-content animated fadeInRight">
    <div class="row">
        <div class="col-lg-12">
            <div class="ibox float-e-margins">
                <div class="ibox-title">
                    <h5>{{ __('accumulated_fund.promotions_title') }}</h5>
                    <div class="ibox-tools">
                        <a href="{{ route('admin.accumulated-fund.create-promotion') }}" class="btn btn-success">
                            <i class="fas fa-plus"></i> {{ __('accumulated_fund.create_promotion') }}
                        </a>
                        <a href="{{ route('admin.accumulated-fund.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> {{ __('accumulated_fund.back') }}
                        </a>
                        <a class="collapse-link">
                            <i class="fa fa-chevron-up"></i>
                        </a>
                    </div>
                </div>
                <div class="ibox-content">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    <!-- Promotions Table -->
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>{{ __('accumulated_fund.code') }}</th>
                                    <th>{{ __('accumulated_fund.name') }}</th>
                                    <th>{{ __('accumulated_fund.type') }}</th>
                                    <th>{{ __('accumulated_fund.value') }}</th>
                                    <th>{{ __('accumulated_fund.condition') }}</th>
                                    <th>{{ __('accumulated_fund.status') }}</th>
                                    <th>{{ __('accumulated_fund.usage') }}</th>
                                    <th>{{ __('accumulated_fund.time') }}</th>
                                    @include('backend.dashboard.component.languageTh')
                                    <th>{{ __('accumulated_fund.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($promotions as $promotion)
                                <tr>
                                    <td>
                                        <span class="badge badge-info" style="font-size: 12px;">
                                            {{ $promotion->code }}
                                        </span>
                                    </td>
                                    <td>
                                        <div><strong>{{ $promotion->translated_name ?? $promotion->name }}</strong></div>
                                        <small class="text-muted">{{ $promotion->translated_description ?? $promotion->description }}</small>
                                    </td>
                                    <td>
                                        <span class="badge badge-{{ $promotion->type == 'percentage' ? 'warning' : 'success' }}">
                                            {{ $promotion->type_name }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($promotion->type == 'percentage')
                                            {{ number_format($promotion->value, 2) }}%
                                            @if($promotion->max_discount)
                                                <br><small>{{ __('accumulated_fund.max_label') }}: {{ number_format($promotion->max_discount, 0, ',', '.') }} VNĐ</small>
                                            @endif
                                        @else
                                            {{ number_format($promotion->value, 0, ',', '.') }} VNĐ
                                        @endif
                                    </td>
                                    <td>
                                        @if($promotion->min_amount > 0)
                                            {{ __('accumulated_fund.minimum_deposit') }}: {{ number_format($promotion->min_amount, 0, ',', '.') }} VNĐ
                                        @else
                                            {{ __('accumulated_fund.no_condition') }}
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge badge-{{ $promotion->is_active ? 'success' : 'danger' }}">
                                            {{ $promotion->is_active ? __('accumulated_fund.visible') : __('accumulated_fund.hidden') }}
                                        </span>
                                    </td>
                                    <td>
                                        {{ $promotion->used_count }}
                                        @if($promotion->max_usage)
                                            / {{ $promotion->max_usage }}
                                        @endif
                                    </td>
                                    <td>
                                        <div>
                                            @if($promotion->start_date)
                                                <small>{{ __('accumulated_fund.from') }}: {{ $promotion->start_date->format('d/m/Y') }}</small>
                                            @endif
                                        </div>
                                        <div>
                                            @if($promotion->end_date)
                                                <small>{{ __('accumulated_fund.to') }}: {{ $promotion->end_date->format('d/m/Y') }}</small>
                                            @endif
                                        </div>
                                    </td>
                                    @include('backend.dashboard.component.languageTd', ['model' => $promotion, 'modeling' => 'AccumulatedFundPromotion'])
                                    <td>
                                        <a href="{{ route('admin.accumulated-fund.edit-promotion', $promotion->id) }}" 
                                           class="btn btn-sm btn-warning">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-danger" 
                                                onclick="deletePromotion({{ $promotion->id }})">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="10" class="text-center">{{ __('accumulated_fund.empty') }}</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="d-flex justify-content-center mt-3">
                        {{ $promotions->links('pagination::bootstrap-4') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('accumulated_fund.confirm_delete_title') }}</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>{{ __('accumulated_fund.confirm_delete_message') }}</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('accumulated_fund.cancel') }}</button>
                <form id="deleteForm" method="POST" style="display: inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">{{ __('accumulated_fund.delete') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function deletePromotion(id) {
    $('#deleteForm').attr('action', '{{ url("admin/accumulated-fund/promotions") }}/' + id);
    $('#deleteModal').modal('show');
}

@if(session('success'))
    toastr.success('{{ session('success') }}');
@endif
</script>
@endsection


