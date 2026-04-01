@extends('backend.dashboard.layout')

@section('title', $config['seo']['meta_title'])

@section('content')
@include('backend.dashboard.component.breadcrumb', ['title' => $config['seo']['meta_title']])

<div class="row mt20">
    <div class="col-lg-12">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <h5>{{ __('content.contact.title') }}</h5>
                <div class="ibox-tools">
                    <span class="label label-primary">{{ __('content.contact.total_messages', ['count' => $contacts->total()]) }}</span>
                </div>
            </div>
            <div class="ibox-content">
                @if($contacts->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>{{ __('content.contact.col_information') }}</th>
                                    <th>{{ __('content.contact.col_message') }}</th>
                                    <th>{{ __('content.contact.col_time') }}</th>
                                    <th>{{ __('content.contact.col_status') }}</th>
                                    <th>{{ __('content.contact.col_actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($contacts as $contact)
                                    <tr class="{{ !$contact->is_read ? 'warning' : '' }}">
                                        <td>{{ $contact->id }}</td>
                                        <td>
                                            <div class="contact-info">
                                                <strong>{{ $contact->name }}</strong><br>
                                                <small class="text-muted">{{ $contact->email }}</small>
                                                @if($contact->phone)
                                                    <br><small class="text-muted">{{ $contact->phone }}</small>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            <div class="message-content">
                                                @if($contact->subject)
                                                    <strong>{{ $contact->subject }}</strong><br>
                                                @endif
                                                <small>{{ Str::limit($contact->message, 100) }}</small>
                                            </div>
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                {{ $contact->created_at->format('d/m/Y H:i') }}<br>
                                                {{ $contact->created_at->diffForHumans() }}
                                            </small>
                                        </td>
                                        <td>
                                            @if($contact->is_read)
                                                <span class="label label-success">{{ __('content.contact.read') }}</span>
                                            @else
                                                <span class="label label-warning">{{ __('content.contact.unread') }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-primary" onclick="viewContact({{ $contact->id }})">
                                                <i class="fa fa-eye"></i> {{ __('content.contact.view') }}
                                            </button>
                                            @if(!$contact->is_read)
                                                <button class="btn btn-sm btn-success" onclick="markAsRead({{ $contact->id }})">
                                                    <i class="fa fa-check"></i> {{ __('content.contact.mark_read') }}
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="text-center">
                        {{ $contacts->links() }}
                    </div>
                @else
                    <div class="text-center text-muted">
                        <i class="fa fa-envelope fa-3x"></i>
                        <p>{{ __('content.contact.empty') }}</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Modal xem chi tiết -->
<div class="modal fade" id="contactModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">{{ __('content.contact.modal_title') }}</h4>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body" id="contactModalBody">
                <!-- Nội dung sẽ được load bằng AJAX -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">{{ __('content.contact.close') }}</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function viewContact(contactId) {
    // Load chi tiết contact bằng AJAX
    $.ajax({
        url: '/admin/contact/' + contactId,
        method: 'GET',
        success: function(response) {
            $('#contactModalBody').html(response);
            $('#contactModal').modal('show');
        },
        error: function() {
            toastr.error('{{ __('content.contact.cannot_load_detail') }}');
        }
    });
}

function markAsRead(contactId) {
    if (confirm('{{ __('content.contact.confirm_mark_read') }}')) {
        $.ajax({
            url: '/admin/contact/' + contactId + '/mark-read',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    toastr.success('{{ __('content.contact.marked_read') }}');
                    location.reload();
                }
            },
            error: function() {
                toastr.error('{{ __('content.contact.error_generic') }}');
            }
        });
    }
}
</script>
@endpush

@push('styles')
<style>
.contact-info {
    line-height: 1.4;
}

.message-content {
    line-height: 1.4;
}

.table tr.warning {
    background-color: #fff3cd;
}

.table tr.warning:hover {
    background-color: #ffeaa7;
}
</style>
@endpush
