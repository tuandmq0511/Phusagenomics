@extends('frontend.homepage.layout')
@section('content')
    <div class="profile-container pt20 pb20" main-content>
        <div class="uk-container uk-container-center">
            <div class="uk-grid uk-grid-medium">
                <div class="uk-width-large-1-5">
                    @include('frontend.auth.customer.components.sidebar')
                </div>
                <div class="uk-width-large-4-5">
                    <div class="panel-profile">
                        <div class="panel-head">
                            <h2 class="heading-2"><span>{{ __('messages.auth_customer.warranty_list_title') }}</span></h2>
                            <div class="uk-flex uk-flex-middle uk-flex-space-between">
                                <div class="description">
                                    {{ __('messages.auth_customer.warranty_list_description') }} {{ $system['homepage_brand'] }}
                                </div>
                                <form action="{{ route('customer.check.warranty') }}" class="uk-form form search-form">
                                    <div class="uk-flex uk-flex-middle">
                                            @php
                                                $status = request('status') ?: old('status');
                                            @endphp
                                            <select name="status" class="form-control">
                                                <option value="">{{ __('messages.auth_customer.all') }}</option>
                                                <option value="active" {{ ($status == 'active') ? 'selected' : '' }}>{{ __('messages.auth_customer.activated') }}</option>
                                                <option value="pending" {{ ($status == 'pending') ? 'selected' : '' }}>{{ __('messages.auth_customer.activate_warranty') }}</option>
                                            </select>
                                            <div class="input-group">
                                                <input 
                                                    type="text" 
                                                    name="keyword" 
                                                    value="{{ request('keyword') ?: old('keyword') }}" 
                                                    placeholder="{{ __('messages.auth_customer.search_placeholder') }}" class="form-control"
                                                >
                                            <span class="input-group-btn">
                                                <button type="submit" name="search" value="search" class="btn btn-primary mb0 btn-sm">{{ __('messages.common.search') }}
                                                </button>
                                            </span>
                                            </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="panel-body">
                            <table class="uk-table uk-table-hover uk-table-striped uk-table-condensed construction-table table100 ver1 m-b-110">
                                <thead>
                                    <tr>
                                        <th>{{ __('messages.auth_customer.table_construction_code') }}</th>
                                        <th>{{ __('messages.auth_customer.table_product_name') }}</th>
                                        <th>{{ __('messages.auth_customer.table_color_system') }}</th>
                                        <th>{{ __('messages.auth_customer.table_quantity') }}</th>
                                        <th>{{ __('messages.auth_customer.table_warranty') }}</th>
                                        <th>{{ __('messages.auth_customer.table_start_date') }}</th>
                                        <th>{{ __('messages.auth_customer.table_end_date') }}</th>
                                        <th>{{ __('messages.auth_customer.table_status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if(!is_null($warranty))
                                        @foreach($warranty as $key => $val)
                                        @php
                                            $status = ($val->status === 'active') ? __('messages.auth_customer.activated') : '<span class="text-danger">'.__('messages.auth_customer.activate_warranty').'</span>';
                                        @endphp
                                        <tr>
                                            <td>{{ $val->code }}</td>
                                            <td>{{ $val->name }}</td>
                                            <td>{{ $val->color }}</td>
                                            <td>{{ $val->quantity }}</td>
                                            <td>{{ $val->warranty }} {{ __('messages.auth_customer.month') }}</td>
                                            <td class="uk-text-center startDate">
                                                {{ $val->status === 'active' ? \Carbon\Carbon::parse($val->startDate)->format('d/m/Y') : '-' }}
                                            </td>
                                            <td class="uk-text-center endDate">
                                                {{ $val->status === 'active' ? \Carbon\Carbon::parse($val->endDate)->format('d/m/Y') : '-' }}
                                            </td>
                                            <td ><a href="" class="{{ ($val->status == 'pending') ? 'active-warranty' : '' }}" data-warranty="{{ $val->warranty }}" data-product-id="{{ $val->product_id  }}" data-construction-id="{{ $val->id }}" >{!! $status !!}</a></td>
                                        </tr>
                                        @endforeach
                                    @else
                                    <tr>
                                        <td colspan="8" class="text-danger">{{ __('messages.auth_customer.no_construction') }}</td>
                                    </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection



