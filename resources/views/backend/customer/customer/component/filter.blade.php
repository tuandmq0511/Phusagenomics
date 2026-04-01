<form action="{{ route('customer.index') }}">
    <div class="filter-wrapper">
        <div class="uk-flex uk-flex-middle uk-flex-space-between">
            <div class="perpage">
                @php
                    $perpage = request('perpage') ?: old('perpage');
                @endphp
                <div class="uk-flex uk-flex-middle uk-flex-space-between">
                    <select name="perpage" class="form-control input-sm perpage filter mr10">
                        @for($i = 20; $i<= 200; $i+=20)
                        <option {{ ($perpage == $i)  ? 'selected' : '' }}  value="{{ $i }}">{{ $i }} {{ __('account.records') }}</option>
                        @endfor
                    </select>
                </div>
            </div>
            <div class="action">
                <div class="uk-flex uk-flex-middle">
                   @include('backend.dashboard.component.filterPublish')
                    <select name="customer_catalogue_id" class="form-control mr10 setupSelect2">
                        @php
                            $selectedCatalogueId = request('customer_catalogue_id') ?: old('customer_catalogue_id');
                        @endphp
                        <option value="0" {{ ($selectedCatalogueId == 0 || !$selectedCatalogueId) ? 'selected' : '' }}>{{ __('account.select_member_group') }}</option>
                        @foreach($customerCatalogues as $key => $val)
                        <option value="{{ $val->id }}" {{ ($selectedCatalogueId == $val->id) ? 'selected' : '' }}>{{ $val->name }}</option>
                        @endforeach
                    </select>
                    <select name="customer_type" class="form-control mr10 setupSelect2">
                        @php
                            $selectedType = request('customer_type') ?: old('customer_type');
                        @endphp
                        <option value="" {{ !$selectedType ? 'selected' : '' }}>{{ __('account.all_customer_types') }}</option>
                        <option value="personal" {{ $selectedType == 'personal' ? 'selected' : '' }}>{{ __('account.personal') }}</option>
                        <option value="company" {{ $selectedType == 'company' ? 'selected' : '' }}>{{ __('account.company') }}</option>
                        <option value="university" {{ $selectedType == 'university' ? 'selected' : '' }}>{{ __('account.university') }}</option>
                        <option value="research_institute" {{ $selectedType == 'research_institute' ? 'selected' : '' }}>{{ __('account.research_institute') }}</option>
                    </select>
                    @include('backend.dashboard.component.keyword')
                    <a href="{{ route('customer.create') }}" class="btn btn-danger"><i class="fa fa-plus mr5"></i>{{ __('account.add_member') }}</a>
                </div>
            </div>
        </div>
    </div>
</form>