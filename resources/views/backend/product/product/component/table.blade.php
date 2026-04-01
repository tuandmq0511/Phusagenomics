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
        <th style="width:700px;">{{ __('messages.tableName') }}</th>
        @include('backend.dashboard.component.languageTh')
        <th class="text-center" style="width:150px;">{{ __('product.backend.table.processing_deadline_days') }}</th>
        <th class="text-center" style="width:100px;">VAT (%)</th>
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
        <th class="text-center" style="width:100px;">{{ __('messages.tableStatus') }}</th>
        <th class="text-center" style="width:120px;">{{ __('product.backend.table.require_express') }}</th>
        <th class="text-center" style="width:100px;">{{ __('messages.tableAction') }}</th>
    </tr>
    </thead>
    <tbody>
        @if(isset($products) && is_object($products))
            @foreach($products as $product)
            <tr id="{{ $product->id }}">
                <td>
                    <input type="checkbox" value="{{ $product->id }}" class="input-checkbox checkBoxItem">
                </td>
                <td>
                    <div class="uk-flex uk-flex-middle">
                        <div class="image mr5">
                            <div class="img-scaledown image-product"><img src="{{ image($product->image) }}" alt=""></div>
                        </div>
                        <div class="main-info">
                            <div class="name"><span class="maintitle">{{ $product->name }}</span></div>
                            <div class="catalogue">
                                <span class="text-danger">{{ __('messages.tableGroup') }} </span>
                                @foreach($product->product_catalogues as $val)
                                @foreach($val->product_catalogue_language as $cat)
                                <a href="{{ route('product.index', ['product_catalogue_id' => $val->id]) }}" title="">{{ $cat->name }}</a>
                                @endforeach
                                @endforeach
                            </div>
                            
                        </div>
                    </div>
                </td>
                @include('backend.dashboard.component.languageTd', ['model' => $product, 'modeling' => 'Product'])
                <td class="text-center">
                    @if($product->processing_deadline_days)
                        <span class="badge badge-info">{{ $product->processing_deadline_days }} {{ __('product.backend.table.day') }}</span>
                    @else
                        <span class="text-muted">-</span>
                    @endif
                </td>
                <td class="text-center">
                    @if($product->vat_rate !== null)
                        <span class="badge badge-secondary">{{ rtrim(rtrim(number_format($product->vat_rate, 2, '.', ''), '0'), '.') }}%</span>
                    @else
                        <span class="text-muted">-</span>
                    @endif
                </td>
                <td>
                    <div class="sort-order-wrapper" style="display: flex; align-items: center; gap: 5px;">
                        <input type="text" name="order" value="{{ $product->order }}" class="form-control sort-order text-right" data-id="{{ $product->id }}" data-model="{{ $config['model'] }}" style="width: 60px; flex: 1;">
                        <div class="sort-order-buttons" style="display: flex; flex-direction: column; gap: 2px;">
                            <button type="button" class="btn btn-sm btn-default sort-order-up" data-id="{{ $product->id }}" data-model="{{ $config['model'] }}" title="{{ __('product.backend.table.sort_up') }}" style="padding: 2px 6px; line-height: 1;">
                                <i class="fa fa-chevron-up" style="font-size: 10px;"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-default sort-order-down" data-id="{{ $product->id }}" data-model="{{ $config['model'] }}" title="{{ __('product.backend.table.sort_down') }}" style="padding: 2px 6px; line-height: 1;">
                                <i class="fa fa-chevron-down" style="font-size: 10px;"></i>
                            </button>
                        </div>
                    </div>
                </td>
                <td class="text-center js-switch-{{ $product->id }}"> 
                    <input type="checkbox" value="{{ $product->publish }}" class="js-switch status " data-field="publish" data-model="{{ $config['model'] }}" {{ ($product->publish == 2) ? 'checked' : '' }} data-modelId="{{ $product->id }}" />
                </td>
                <td class="text-center js-switch-express-{{ $product->id }}">
                    <input 
                        type="checkbox" 
                        value="{{ $product->require_express_delivery ?? 0 }}" 
                        class="js-switch status" 
                        data-field="require_express_delivery" 
                        data-model="{{ $config['model'] }}" 
                        {{ ($product->require_express_delivery ?? false) ? 'checked' : '' }} 
                        data-modelId="{{ $product->id }}" 
                    />
                </td>
                <td class="text-center"> 
                    <a href="{{ route('product.edit', [$product->id, $queryUrl ?? 'p']) }}" class="btn btn-success"><i class="fa fa-edit"></i></a>
                    <a href="{{ route('product.delete', $product->id) }}" class="btn btn-danger"><i class="fa fa-trash"></i></a>
                </td>
            </tr>
            @endforeach
        @endif
    </tbody>
</table>
{{  $products->links('pagination::bootstrap-4') }}
