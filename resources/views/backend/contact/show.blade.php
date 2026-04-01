<div class="contact-detail">
    <div class="row">
        <div class="col-md-6">
            <h5><i class="fa fa-user"></i> {{ __('content.contact.sender_info') }}</h5>
            <table class="table table-bordered">
                <tr>
                    <td><strong>{{ __('content.contact.full_name') }}:</strong></td>
                    <td>{{ $contact->name }}</td>
                </tr>
                <tr>
                    <td><strong>Email:</strong></td>
                    <td>{{ $contact->email }}</td>
                </tr>
                @if($contact->phone)
                <tr>
                    <td><strong>{{ __('content.contact.phone') }}:</strong></td>
                    <td>{{ $contact->phone }}</td>
                </tr>
                @endif
                <tr>
                    <td><strong>{{ __('content.contact.sent_time') }}:</strong></td>
                    <td>
                        {{ $contact->created_at->format('d/m/Y H:i:s') }}<br>
                        <small class="text-muted">{{ $contact->created_at->diffForHumans() }}</small>
                    </td>
                </tr>
                <tr>
                    <td><strong>{{ __('content.contact.col_status') }}:</strong></td>
                    <td>
                        @if($contact->is_read)
                            <span class="label label-success">{{ __('content.contact.read') }}</span>
                            @if($contact->read_at)
                                <br><small class="text-muted">{{ __('content.contact.read_at') }}: {{ $contact->read_at->format('d/m/Y H:i:s') }}</small>
                            @endif
                        @else
                            <span class="label label-warning">{{ __('content.contact.unread') }}</span>
                        @endif
                    </td>
                </tr>
            </table>
        </div>
        <div class="col-md-6">
            <h5><i class="fa fa-envelope"></i> {{ __('content.contact.message_content') }}</h5>
            @if($contact->subject)
                <div class="alert alert-info">
                    <strong>{{ __('content.contact.subject') }}:</strong> {{ $contact->subject }}
                </div>
            @endif
            <div class="message-content">
                <strong>{{ __('content.contact.message') }}:</strong>
                <div class="well" style="margin-top: 10px; white-space: pre-wrap;">{{ $contact->message }}</div>
            </div>
        </div>
    </div>
</div>

<style>
.contact-detail {
    padding: 20px;
}

.contact-detail .table td {
    vertical-align: middle;
}

.contact-detail .well {
    background-color: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 4px;
    padding: 15px;
    max-height: 300px;
    overflow-y: auto;
}

.message-content {
    margin-top: 15px;
}
</style>
