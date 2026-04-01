@extends('backend.dashboard.layout')

@section('content')
<style>
.modification-status-badge {
    font-size: 12px;
    padding: 6px 12px;
    border-radius: 4px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.modification-status-badge.enabled {
    background-color: #d4edda !important;
    color: #155724 !important;
    border: 1px solid #c3e6cb !important;
}

.modification-status-badge.disabled {
    background-color: #f8d7da !important;
    color: #721c24 !important;
    border: 1px solid #f5c6cb !important;
}

.modification-status-badge i {
    font-size: 10px;
}

.modification-status-description {
    color: #6c757d;
    font-size: 11px;
    font-style: italic;
    margin-top: 2px;
}
</style>

<div class="wrapper wrapper-content animated fadeInRight">
    <div class="row">
        <div class="col-lg-12">
            <div class="ibox">
                				<div class="ibox-title d-flex justify-content-between align-items-center" style="display:flex;justify-content:space-between;align-items:center;">
					<h5>{{ __('oligo.backend.settings.index_title') }}</h5>
					<div>
						<a href="{{ route('admin.oligo-settings.modifications') }}" class="btn btn-success mr-2">
							<i class="fa fa-cog"></i> {{ __('oligo.backend.settings.manage_modifications') }}
						</a>
						<button id="edit-current" class="btn btn-primary">✏️ {{ __('oligo.backend.settings.edit') }}</button>
					</div>
				</div>
                <div class="ibox-content">
                    <ul class="nav nav-tabs">
                        @foreach($tabs as $key => $tab)
                            <li class="{{ $loop->first ? 'active' : '' }}"><a data-toggle="tab" href="#tab-{{ $key }}">{{ $tab['title'] }}</a></li>
                        @endforeach
                    </ul>

                    <div class="tab-content" style="margin-top:20px;">
                        @foreach($tabs as $key => $tab)
                        <div id="tab-{{ $key }}" class="tab-pane {{ $loop->first ? 'active' : '' }}">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Code:</label>
                                        <input type="text" readonly class="form-control" value="{{ $tab['code'] }}" />
                                    </div>
                                    <div class="form-group">
                                        <label>Name Length:</label>
                                        <input type="text" readonly class="form-control" value="{{ $tab['name_length'] }}" />
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    {{-- Chỉ hiển thị trạng thái Modifications cho oligo đặc biệt --}}
                                    @if(in_array($key, ['endo_exo', 'single_fluor', 'probe']))
                                    <div class="form-group">
                                        <label>{{ __('oligo.backend.settings.mod_status') }}:</label>
                                        <div>
                                            @if(isset($tab['enable_modifications']) && $tab['enable_modifications'])
                                                <span class="modification-status-badge enabled">
                                                    <i class="fa fa-check"></i> {{ __('oligo.backend.settings.enabled') }}
                                                </span>
                                            @else
                                                <span class="modification-status-badge disabled">
                                                    <i class="fa fa-times"></i> {{ __('oligo.backend.settings.disabled') }}
                                                </span>
                                            @endif
                                            <div class="modification-status-description">
                                                {{ isset($tab['enable_modifications']) && $tab['enable_modifications'] ? __('oligo.backend.settings.enabled_desc') : __('oligo.backend.settings.disabled_desc') }}
                                            </div>
                                        </div>
                                    </div>
                                    @endif
                                </div>
                            </div>

                            @if(isset($tab['fee_list']))
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Code</th>
                                                    <th>Fee (VND)</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($tab['fee_list'] as $fee)
                                                    <tr>
                                                        <td>{{ $fee[0] }}</td>
                                                        <td>{{ number_format($fee[1]) }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            @endif

                            @if(isset($tab['surcharges']) && count($tab['surcharges']) > 0)
                            <div class="row">
                                <div class="col-md-12">
                                    <h4>{{ __('oligo.backend.settings.surcharge') }}</h4>
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>{{ __('oligo.backend.settings.surcharge_type') }}</th>
                                                    <th>{{ __('oligo.backend.settings.value') }}</th>
                                                    <th>{{ __('oligo.backend.settings.description') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($tab['surcharges'] as $surcharge)
                                                    <tr>
                                                        <td>{{ $surcharge['label'] }}</td>
                                                        <td>{{ $surcharge['value'] }}</td>
                                                        <td>{{ $surcharge['description'] }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            @endif

                            @if(isset($tab['mod5']) || isset($tab['mod3']))
                            <div class="row">
                                <div class="col-md-6">
                                    <h4>Modified Base (5')</h4>
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Modified Base (5')</th>
                                                    <th>Name</th>
                                                    <th>Fee (VND)</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($tab['mod5'] as $m)
                                                    <tr>
                                                        <td>{{ $m[0] }}</td>
                                                        <td>{{ $m[1] }}</td>
                                                        <td>{{ number_format($m[2]) }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <h4>Modified Base (3')</h4>
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Modified Base (3')</th>
                                                    <th>Name</th>
                                                    <th>Fee (VND)</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($tab['mod3'] as $m)
                                                    <tr>
                                                        <td>{{ $m[0] }}</td>
                                                        <td>{{ $m[1] }}</td>
                                                        <td>{{ number_format($m[2]) }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            @endif


                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            @foreach($tab['columns'] as $col)
                                                <th>{{ $col }}</th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($tab['rows'] as $row)
                                            <tr>
                                                @foreach($row as $cell)
                                                    <td>{{ is_numeric($cell) ? (in_array($loop->parent->index, [5,6]) && $loop->index==count($row)-1 ? number_format($cell) : $cell) : $cell }}</td>
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@push('scripts')
<script>
    (function(){
        function currentKey(){
            var $active = $('.nav-tabs li.active a');
            if(!$active.length){ $active = $('.nav-tabs li:first a'); }
            return ($active.attr('href')||'').replace('#tab-','');
        }
        $('#edit-current').on('click', function(){
            var key = currentKey();
            window.location.href = '{{ url("admin/oligo-settings") }}/' + key;
        });
                // Keep button working when switching tabs
        $('.nav-tabs a').on('shown.bs.tab', function(){ /* noop, button uses currentKey() on click */ });
        

    })();
</script>
@endpush

@endsection


