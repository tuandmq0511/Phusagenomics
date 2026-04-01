@php
    $query= base64_encode(http_build_query(request()->query()));
    $queryUrl = rtrim($query,'=');
@endphp
<table class="table table-striped table-bordered">
    <thead>
    <tr>
        <th style="width:50px;">
            <input type="checkbox" value="" id="checkAll" class="input-checkbox">
        </th>
        <th>{{ __('messages.tableName') }}</th>
        <th class="text-center" style="width:80px;">Nhóm SP</th>
        @include('backend.dashboard.component.languageTh')
        <th style="width:80px;" class="text-center">
            <a href="{{ request()->fullUrlWithQuery(['sortBy' => 'order', 'sortOrder' => request('sortBy') == 'order' && request('sortOrder') == 'desc' ? 'asc' : 'desc']) }}" class="sort-link" style="text-decoration: none; color: inherit;">
                {{ __('messages.tableOrder') }}
                @if(request('sortBy') == 'order')
                    @if(request('sortOrder') == 'desc')
                        <span class="sort-icon active" style="margin-left: 5px;">↓</span>
                    @else
                        <span class="sort-icon active" style="margin-left: 5px;">↑</span>
                    @endif
                @else
                    <span class="sort-icon" style="margin-left: 5px;">↕</span>
                @endif
            </a>
        </th>
        <th class="text-center" style="width:100px;">{{ __('messages.tableStatus') }} </th>
        <th class="text-center" style="width:100px;">{{ __('messages.tableAction') }} </th>
    </tr>
    </thead>
    <tbody>
        @if(isset($productCatalogues) && is_object($productCatalogues))
            @foreach($productCatalogues as $productCatalogue)
            <tr >
                <td>
                    <input type="checkbox" value="{{ $productCatalogue->id }}" class="input-checkbox checkBoxItem">
                </td>
               
                <td>
                    {{ str_repeat('|----', (($productCatalogue->level > 0)?($productCatalogue->level - 1):0)).$productCatalogue->name }}
                </td>
                <td class="text-center">
                    @php
                        $typeColors = [
                            'OLI' => 'primary',
                            'BIO' => 'success',
                            'IST' => 'warning',
                            'SER' => 'info'
                        ];
                        $productType = $productCatalogue->product_type;
                        
                        // Catalogue "Tất Cả Sản Phẩm" (product_type = null)
                        if ($productType === null) {
                            $color = 'default';
                            $displayText = 'ALL';
                        } else {
                            $color = $typeColors[$productType] ?? 'default';
                            $displayText = $productType;
                        }
                    @endphp
                    <span class="label label-{{ $color }}" style="font-weight: bold;">
                        {{ $displayText }}
                    </span>
                </td>
                @include('backend.dashboard.component.languageTd', ['model' => $productCatalogue, 'modeling' => 'ProductCatalogue'])
                <td>
                    <input type="text" name="order" value="{{ $productCatalogue->order ?? 0 }}" class="form-control sort-order text-right" data-id="{{ $productCatalogue->id }}" data-model="{{ $config['model'] }}">
                </td>
                <td class="text-center js-switch-{{ $productCatalogue->id }}"> 
                    <input type="checkbox" value="{{ $productCatalogue->publish }}" class="js-switch status " data-field="publish" data-model="{{ $config['model'] }}" {{ ($productCatalogue->publish == 2) ? 'checked' : '' }} data-modelId="{{ $productCatalogue->id }}" />
                </td>
                <td class="text-center"> 
                    <a href="{{ route('product.catalogue.edit', [$productCatalogue->id, $queryUrl]) }}" class="btn btn-success"><i class="fa fa-edit"></i></a>
                    <a href="{{ route('product.catalogue.delete', $productCatalogue->id) }}" class="btn btn-danger"><i class="fa fa-trash"></i></a>
                </td>
            </tr>
            @endforeach
        @endif
    </tbody>
</table>
{{  $productCatalogues->links('pagination::bootstrap-4') }}
