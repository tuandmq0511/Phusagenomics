<table class="table table-striped table-bordered">
    <thead>
    <tr>
        <th>
            <input type="checkbox" value="" id="checkAll" class="input-checkbox">
        </th>
        <th>{{ __('messages.customerCatalogue.index.col_group_name') }}</th>
        <th class="text-center">{{ __('messages.customerCatalogue.index.col_customer_count') }}</th>
        <th>{{ __('messages.customerCatalogue.index.col_description') }}</th>
        <th class="text-center">{{ __('messages.customerCatalogue.index.col_debt_days') }}</th>
        @include('backend.dashboard.component.languageTh')
        <th class="text-center">{{ __('messages.customerCatalogue.index.col_status') }}</th>
        <th class="text-center">{{ __('messages.customerCatalogue.index.col_action') }}</th>
    </tr>
    </thead>
    <tbody>
        @if(isset($customerCatalogues) && is_object($customerCatalogues))
            @foreach($customerCatalogues as $customerCatalogue)
            <tr >
                <td>
                    <input type="checkbox" value="{{ $customerCatalogue->id }}" class="input-checkbox checkBoxItem">
                </td>
                <td>
                    {{ $customerCatalogue->translated_name ?? $customerCatalogue->name }}
                </td>
                <td class="text-center">
                    {{ $customerCatalogue->customers_count }} {{ __('messages.customerCatalogue.index.unit_people') }}
                </td>
                <td>
                    {{ $customerCatalogue->translated_description ?? $customerCatalogue->description }}
                </td>
                <td class="text-center">
                    @if($customerCatalogue->debt_payment_days > 0)
                        <span class="badge badge-success">{{ $customerCatalogue->debt_payment_days }} {{ __('messages.customerCatalogue.index.unit_day') }}</span>
                    @else
                        <span class="badge badge-secondary">{{ __('messages.customerCatalogue.index.not_allowed') }}</span>
                    @endif
                </td>
                @include('backend.dashboard.component.languageTd', ['model' => $customerCatalogue, 'modeling' => 'CustomerCatalogue'])
                <td class="text-center js-switch-{{ $customerCatalogue->id }}"> 
                    <input type="checkbox" value="{{ $customerCatalogue->publish }}" class="js-switch status " data-field="publish" data-model="{{ $config['model'] }}" {{ ($customerCatalogue->publish == 2) ? 'checked' : '' }} data-modelId="{{ $customerCatalogue->id }}" />
                </td>
                <td class="text-center"> 
                    <a href="{{ route('customer.catalogue.edit', $customerCatalogue->id) }}" class="btn btn-success"><i class="fa fa-edit"></i></a>
                    <a href="{{ route('customer.catalogue.delete', $customerCatalogue->id) }}" class="btn btn-danger"><i class="fa fa-trash"></i></a>
                </td>
            </tr>
            @endforeach
        @endif
    </tbody>
</table>
{{  $customerCatalogues->links('pagination::bootstrap-4') }}
