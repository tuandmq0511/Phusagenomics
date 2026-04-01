@extends('backend.dashboard.layout')

@section('title', $config['seo']['meta_title'])

@section('content')
@include('backend.dashboard.component.breadcrumb', ['title' => $config['seo']['meta_title']])

<!-- Statistics -->
<div class="row mt20">
    <div class="col-lg-4">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <span class="label label-primary pull-right">{{ __('newsletter.stats_total') }}</span>
                <h5>{{ __('newsletter.stats_total_subscriptions') }}</h5>
            </div>
            <div class="ibox-content">
                <h1 class="no-margins">{{ number_format($stats['total']) }}</h1>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <span class="label label-success pull-right">{{ __('newsletter.stats_active') }}</span>
                <h5>{{ __('newsletter.stats_active') }}</h5>
            </div>
            <div class="ibox-content">
                <h1 class="no-margins">{{ number_format($stats['active']) }}</h1>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <span class="label label-warning pull-right">{{ __('newsletter.stats_inactive') }}</span>
                <h5>{{ __('newsletter.stats_inactive') }}</h5>
            </div>
            <div class="ibox-content">
                <h1 class="no-margins">{{ number_format($stats['inactive']) }}</h1>
            </div>
        </div>
    </div>
</div>

<div class="row mt20">
    <div class="col-lg-12">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <h5>{{ __('newsletter.list_title') }}</h5>
                <div class="ibox-tools">
                    <button class="btn btn-primary btn-sm" onclick="showSendEmailModal()">
                        <i class="fa fa-envelope"></i> {{ __('newsletter.send_promotion_email') }}
                    </button>
                    <button class="btn btn-success btn-sm" onclick="exportEmails('csv')">
                        <i class="fa fa-download"></i> {{ __('newsletter.export_csv') }}
                    </button>
                    <button class="btn btn-info btn-sm" onclick="exportEmails('json')">
                        <i class="fa fa-download"></i> {{ __('newsletter.export_json') }}
                    </button>
                </div>
            </div>
            <div class="ibox-content">
                <!-- Filter -->
                <div class="row mb20">
                    <div class="col-md-6">
                        <form method="GET" action="{{ route('admin.newsletter.index') }}" class="form-inline">
                            <div class="form-group">
                                <select name="status" class="form-control" onchange="this.form.submit()">
                                    <option value="">{{ __('newsletter.all_statuses') }}</option>
                                    <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>{{ __('newsletter.active') }}</option>
                                    <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>{{ __('newsletter.inactive') }}</option>
                                </select>
                            </div>
                            <div class="form-group" style="margin-left: 10px;">
                                <input type="text" name="search" class="form-control" placeholder="{{ __('newsletter.search_email') }}" value="{{ request('search') }}">
                            </div>
                            <button type="submit" class="btn btn-primary" style="margin-left: 10px;">
                                <i class="fa fa-search"></i> {{ __('newsletter.search') }}
                            </button>
                        </form>
                    </div>
                </div>

                @if($subscriptions->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Email</th>
                                    <th>IP</th>
                                    <th>{{ __('newsletter.col_subscribed_at') }}</th>
                                    <th>{{ __('newsletter.col_status') }}</th>
                                    <th>{{ __('newsletter.col_actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($subscriptions as $subscription)
                                    <tr>
                                        <td>{{ $subscription->id }}</td>
                                        <td>
                                            <strong>{{ $subscription->email }}</strong>
                                        </td>
                                        <td>
                                            <small class="text-muted">{{ $subscription->ip ?? 'N/A' }}</small>
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                {{ $subscription->subscribed_at->format('d/m/Y H:i') }}<br>
                                                {{ $subscription->subscribed_at->diffForHumans() }}
                                            </small>
                                        </td>
                                        <td>
                                            @if($subscription->is_active)
                                                <span class="label label-success">{{ __('newsletter.active') }}</span>
                                            @else
                                                <span class="label label-warning">{{ __('newsletter.inactive') }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($subscription->is_active)
                                                <button class="btn btn-sm btn-warning" onclick="unsubscribe({{ $subscription->id }})">
                                                    <i class="fa fa-ban"></i> {{ __('newsletter.unsubscribe') }}
                                                </button>
                                            @else
                                                <button class="btn btn-sm btn-success" onclick="resubscribe({{ $subscription->id }})">
                                                    <i class="fa fa-check"></i> {{ __('newsletter.resubscribe') }}
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="text-center">
                        {{ $subscriptions->links() }}
                    </div>
                @else
                    <div class="text-center text-muted">
                        <i class="fa fa-envelope fa-3x"></i>
                        <p>{{ __('newsletter.empty') }}</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Bulk promotion email modal -->
<div class="modal fade" id="sendEmailModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">{{ __('newsletter.bulk_email_title') }}</h4>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form id="sendEmailForm">
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fa fa-info-circle"></i> {{ __('newsletter.bulk_email_info', ['count' => number_format($stats['active'])]) }}
                    </div>
                    <div class="form-group">
                        <label>{{ __('newsletter.email_subject') }} <span class="text-danger">*</span></label>
                        <input type="text" name="subject" class="form-control" required placeholder="{{ __('newsletter.email_subject_placeholder') }}">
                    </div>
                    <div class="form-group">
                        <label>{{ __('newsletter.email_content') }} <span class="text-danger">*</span></label>
                        <textarea name="content" class="form-control" rows="10" required placeholder="{{ __('newsletter.email_content_placeholder') }}"></textarea>
                        <small class="text-muted">{{ __('newsletter.email_content_help') }}</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">{{ __('newsletter.cancel') }}</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-send"></i> {{ __('newsletter.send_email') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function showSendEmailModal() {
    $('#sendEmailModal').modal('show');
}

function exportEmails(format) {
    window.location.href = '{{ route("admin.newsletter.export") }}?format=' + format;
}

function unsubscribe(id) {
    if (confirm(@json(__('newsletter.confirm_unsubscribe')))) {
        $.ajax({
            url: '/admin/newsletter/' + id + '/unsubscribe',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    toastr.success(response.message);
                    location.reload();
                } else {
                    toastr.error(response.message);
                }
            },
            error: function() {
                toastr.error(@json(__('newsletter.error_generic')));
            }
        });
    }
}

function resubscribe(id) {
    if (confirm(@json(__('newsletter.confirm_resubscribe')))) {
        $.ajax({
            url: '/admin/newsletter/' + id + '/resubscribe',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    toastr.success(response.message);
                    location.reload();
                } else {
                    toastr.error(response.message);
                }
            },
            error: function() {
                toastr.error(@json(__('newsletter.error_generic')));
            }
        });
    }
}

$('#sendEmailForm').on('submit', function(e) {
    e.preventDefault();
    
    if (!confirm(@json(__('newsletter.confirm_send_all')))) {
        return;
    }
    
    const formData = $(this).serialize();
    const submitBtn = $(this).find('button[type="submit"]');
    const originalText = submitBtn.html();
    
    submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> ' + @json(__('newsletter.sending')));
    
    $.ajax({
        url: '{{ route("admin.newsletter.send-promotion") }}',
        method: 'POST',
        data: formData + '&_token={{ csrf_token() }}',
        success: function(response) {
            if (response.success) {
                toastr.success(response.message);
                $('#sendEmailModal').modal('hide');
                $('#sendEmailForm')[0].reset();
            } else {
                toastr.error(response.message);
            }
            submitBtn.prop('disabled', false).html(originalText);
        },
        error: function(xhr) {
            const error = xhr.responseJSON?.message || @json(__('newsletter.error_send_email'));
            toastr.error(error);
            submitBtn.prop('disabled', false).html(originalText);
        }
    });
});
</script>
@endpush

