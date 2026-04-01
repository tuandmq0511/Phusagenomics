@include('backend.dashboard.component.breadcrumb', ['title' => $config['seo']])

@if(session('success'))
    <div class="alert alert-success" style="margin: 15px 15px 0;">
        {{ session('success') }}
    </div>
@endif
@if(session('error'))
    <div class="alert alert-danger" style="margin: 15px 15px 0;">
        {{ session('error') }}
    </div>
@endif

<div class="wrapper wrapper-content animated fadeInRight">
    <div class="row">
        <div class="col-lg-12">
            <div class="ibox">
                <div class="ibox-title">
                    <h5>{{ __('price_quote.backend.index.heading') }}</h5>
                </div>
                <div class="ibox-content">
                    <form method="get" action="{{ route('price-quote.index') }}" class="mb15" id="price-quote-filter-form">
                        @if((int) request('perpage', 20) !== 20)
                            <input type="hidden" name="perpage" value="{{ (int) request('perpage', 20) }}">
                        @endif
                        <div class="row">
                            <div class="col-md-3 col-sm-6 mb10">
                                <label class="control-label small text-muted mb0">{{ __('price_quote.backend.index.search_code') }}</label>
                                <input type="text" name="q_code" value="{{ $searchCode ?? '' }}" class="form-control input-sm" placeholder="{{ __('price_quote.backend.index.ph_code') }}" autocomplete="off">
                            </div>
                            <div class="col-md-3 col-sm-6 mb10">
                                <label class="control-label small text-muted mb0">{{ __('price_quote.backend.index.search_customer') }}</label>
                                <input type="text" name="q_customer" value="{{ $searchCustomer ?? '' }}" class="form-control input-sm" placeholder="{{ __('price_quote.backend.index.ph_customer') }}" autocomplete="off">
                            </div>
                            <div class="col-md-3 col-sm-6 mb10">
                                <label class="control-label small text-muted mb0">{{ __('price_quote.backend.index.search_phone') }}</label>
                                <input type="text" name="q_phone" value="{{ $searchPhone ?? '' }}" class="form-control input-sm" placeholder="{{ __('price_quote.backend.index.ph_phone') }}" autocomplete="off">
                            </div>
                            <div class="col-md-3 col-sm-6 mb10">
                                <label class="control-label small text-muted mb0">{{ __('price_quote.backend.index.search_creator') }}</label>
                                <input type="text" name="q_creator" value="{{ $searchCreator ?? '' }}" class="form-control input-sm" placeholder="{{ __('price_quote.backend.index.ph_creator') }}" autocomplete="off">
                            </div>
                            <div class="col-md-3 col-sm-6 mb10">
                                <label class="control-label small text-muted mb0">{{ __('price_quote.backend.index.search_status') }}</label>
                                <select name="q_status" class="form-control input-sm">
                                    <option value="">{{ __('price_quote.backend.index.status_all') }}</option>
                                    <option value="open" {{ ($searchStatus ?? '') === 'open' ? 'selected' : '' }}>{{ __('price_quote.backend.index.status_open') }}</option>
                                    <option value="converted" {{ ($searchStatus ?? '') === 'converted' ? 'selected' : '' }}>{{ __('price_quote.backend.index.status_converted') }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="mt5">
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="fa fa-search"></i> {{ __('price_quote.backend.index.btn_search') }}
                            </button>
                            @if(!empty($hasActiveFilters))
                                <a href="{{ route('price-quote.index', array_filter(['perpage' => request('perpage')])) }}" class="btn btn-default btn-sm" style="margin-left: 6px;">
                                    {{ __('price_quote.backend.index.btn_clear_search') }}
                                </a>
                            @endif
                        </div>
                    </form>
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th style="width:140px;">{{ __('price_quote.backend.index.th_code') }}</th>
                                    <th>{{ __('price_quote.backend.index.th_customer') }}</th>
                                    <th style="width:130px;">{{ __('price_quote.backend.index.th_phone') }}</th>
                                    <th style="width:160px;">{{ __('price_quote.backend.index.th_creator') }}</th>
                                    <th style="width:170px;">{{ __('price_quote.backend.index.th_created') }}</th>
                                    <th style="width:160px;">{{ __('price_quote.backend.index.th_status') }}</th>
                                    <th style="width:300px;">{{ __('price_quote.backend.index.th_actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($quotes as $quote)
                                    <tr>
                                        <td><strong>{{ $quote->code }}</strong></td>
                                        <td>{{ $quote->customer_label ?? '—' }}</td>
                                        <td>{{ $quote->phone ?? '—' }}</td>
                                        <td>{{ $quote->creator_name ?? '—' }}</td>
                                        <td>{{ $quote->created_at?->format('d/m/Y H:i') }}</td>
                                        <td>
                                            @if($quote->order_id)
                                                <span class="label label-success">{{ __('price_quote.backend.index.status_converted') }}</span>
                                                @if($quote->converted_at)
                                                    <div class="text-muted small mt5">{{ $quote->converted_at->format('d/m/Y H:i') }}</div>
                                                @endif
                                            @else
                                                <span class="label label-warning">{{ __('price_quote.backend.index.status_open') }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($quote->order_id)
                                                <a href="{{ route('order.detail', $quote->order_id) }}" class="btn btn-primary btn-xs">
                                                    <i class="fa fa-shopping-cart"></i> {{ __('price_quote.backend.index.btn_view_order') }}
                                                </a>
                                            @else
                                                <a href="{{ route('price-quote.open-order', $quote->id) }}" class="btn btn-primary btn-xs">
                                                    <i class="fa fa-plus"></i> {{ __('price_quote.backend.index.btn_create_order') }}
                                                </a>
                                            @endif
                                            @if($quote->excel_file_path)
                                                <a href="{{ route('price-quote.download-excel', $quote->id) }}" class="btn btn-default btn-xs">
                                                    <i class="fa fa-file-excel-o"></i> Excel
                                                </a>
                                            @endif
                                            <form action="{{ route('price-quote.destroy', $quote->id) }}" method="post" style="display:inline-block;margin-left:4px;" onsubmit="return confirm({{ json_encode(__('price_quote.backend.index.delete_confirm')) }});">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-xs" title="{{ __('price_quote.backend.index.btn_delete') }}">
                                                    <i class="fa fa-trash"></i> {{ __('price_quote.backend.index.btn_delete') }}
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">
                                            {{ !empty($hasActiveFilters) ? __('price_quote.backend.index.empty_search') : __('price_quote.backend.index.empty') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="text-center">
                        {{ $quotes->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
