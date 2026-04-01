@extends('frontend.homepage.layout')
@section('content')
    <div class="profile-container pt20 pb20" main-content>
        <div class="uk-container uk-container-center">
            <div class="uk-grid uk-grid-medium">
                <div class="uk-width-large-1-5">
                    @include('frontend.auth.agency.components.sidebar')
                </div>
                <div class="uk-width-large-4-5">
                    <div class="panel-profile">
                        <div class="panel-head">
                            <h2 class="heading-2"><span>{{ __('messages.auth_agency.construction_list_title') }}</span></h2>
                            <div class="uk-flex uk-flex-middle uk-flex-space-between">
                                <div class="description">
                                    {{ __('messages.auth_agency.construction_list_description') }} {{ $system['homepage_brand'] }}
                                </div>
                                <form action="{{ route('agency.construction') }}" class="uk-form form search-form">
                                    <div class="uk-flex uk-flex-middle">
                                        @php
                                            $confirm = request('confirm') ?: old('confirm');
                                        @endphp
                                        <select name="confirm" class="form-control">
                                            <option value="">{{ __('messages.auth_agency.all') }}</option>
                                            <option value="confirmed" {{ ($confirm == 'confirmed') ? 'selected' : '' }}>{{ __('messages.auth_agency.confirmed') }}</option>
                                            <option value="pending" {{ ($confirm == 'pending') ? 'selected' : '' }}>{{ __('messages.auth_agency.pending_confirmation') }}</option>
                                        </select>
                                        <div class="input-group" style="margin-right: 10px;">
                                            <input 
                                                type="text" 
                                                name="keyword" 
                                                value="{{ request('keyword') ?: old('keyword') }}" 
                                                placeholder="{{ __('messages.auth_agency.search_placeholder') }}" class="form-control"
                                            >
                                            <span class="input-group-btn">
                                                <button type="submit" name="search" value="search" class="btn-search mb0 btn-sm">{{ __('messages.common.search') }}
                                                </button>
                                            </span>
                                        </div>
                                        <a href="{{ route('agency.construction.create')}}" class="btn-create"><i class="fa fa-plus mr5"></i>{{ __('messages.auth_agency.add_new_construction') }}</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="panel-body">
                            <table class="uk-table uk-table-hover uk-table-striped uk-table-condensed construction-table table100 ver1 m-b-110">
                                <thead>
                                    <tr>
                                        <th>{{ __('messages.auth_agency.table_construction_code') }}</th>
                                        <th>{{ __('messages.auth_agency.table_construction_name') }}</th>
                                        <th>{{ __('messages.auth_agency.table_customer_name') }}</th>
                                        <th>{{ __('messages.auth_agency.table_address') }}</th>
                                        <th>{{ __('messages.auth_agency.table_workshop') }}</th>
                                        <th>{{ __('messages.auth_agency.table_investor') }}</th>
                                        <th>{{ __('messages.auth_agency.table_point') }}</th>
                                        <th>{{ __('messages.auth_agency.table_status') }}</th>
                                        <th>{{ __('messages.auth_agency.table_action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if(!is_null($constructs))
                                        @foreach($constructs as $key => $val)
                                        @php
                                            $confirm = ($val->confirm == 'confirmed') ? '<span class="text-success" >'.__('messages.auth_agency.confirmed').'</span>' : '<span class="text-danger">'.__('messages.auth_agency.pending_confirmation').'</span>';
                                        @endphp
                                        <tr>
                                            <td><a href="{{ route('agency.construction.product', ['id' => $val->id]) }}">{{ $val->code }}</a></td>
                                            <td>{{ $val->name }}</td>
                                            <td><a href="#agency-popup" class="showAgency"  data-agency="{{ json_encode($val->customers) }}">{{ $val->customers->name }}</a></td>
                                            <td>{{ $val->address }}</td>
                                            <td>{{ $val->workshop }}</td>
                                            <td>{{ $val->invester }}</td>
                                            <td>{{ $val->point }}</td>
                                            <td>{!! $confirm !!}</td>
                                            <td class="text-center"> 
                                                <a href="{{ route('agency.construction.edit', $val->id) }}" class="btn btn-success"><i class="fa fa-edit"></i></a>
                                                <a href="{{ route('agency.construction.delete', $val->id) }}" class="btn btn-danger"><i class="fa fa-trash"></i></a>
                                            </td>
                                        </tr>
                                        @endforeach
                                    @else
                                    <tr>
                                        <td colspan="8" class="text-danger">{{ __('messages.auth_agency.no_construction') }}</td>
                                    </tr>
                                    @endif
                                </tbody>
                            </table>

                            {{  $constructs->links('pagination::bootstrap-4') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <div id="agency-popup" class="uk-modal">
        <div class="uk-modal-dialog">
            <a class="uk-modal-close uk-close"></a>
            <div class="agency-popup-container">
                <h2 class="heading-1 mb30">{{ __('messages.auth_agency.agency_info') }}</h2>
                <div class="agency-popup-content">
                    <p><strong>{{ __('messages.auth_agency.agency_name') }}: </strong> <span class="popup-agency-name"></span> </p>
                    <p><strong>{{ __('messages.auth_agency.agency_code') }}: </strong> <span class="popup-agency-code"></span> </p>
                    <p><strong>{{ __('messages.auth.email') }}: </strong> <span class="popup-agency-email"></span> </p>
                    <p><strong>{{ __('messages.auth.phone') }}: </strong> <span class="popup-agency-phone"></span> </p>
                    <p><strong>{{ __('messages.auth.address') }}: </strong> <span class="popup-agency-address"></span> </p>
                </div>
            </div>
        </div>
    </div>

@endsection



