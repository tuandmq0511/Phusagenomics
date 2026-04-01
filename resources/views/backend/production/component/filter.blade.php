<div class="filter-wrapper">
        <div class="uk-flex uk-flex-middle uk-flex-space-between">
            <div class="uk-flex uk-flex-middle">
                @include('backend.dashboard.component.perpage')
                <div class="date-item-box">
                    <input 
                        type="text" 
                        name="created_at" 
                        readonly 
                        value="{{ request('created_at') ?: old('created_at') }}" 
                        class="rangepicker form-control"
                        placeholder="{{ __('production.backend.filter.select_date') }}"
                        autocomplete="off"
                    >
                </div>
            </div>
            <div class="action">
                <div class="uk-flex uk-flex-middle">
                    <div class="mr10">
                        <select name="status" class="form-control setupSelect2 ml10">
                            <option value="">{{ __('production.backend.filter.all_statuses') }}</option>
                            <option value="pending" {{ (request('status') == 'pending') ? 'selected' : '' }}>{{ __('production.backend.table.status_unprocessed') }}</option>
                            <option value="processing" {{ (request('status') == 'processing') ? 'selected' : '' }}>{{ __('production.backend.table.status_processing') }}</option>
                            <option value="completed" {{ (request('status') == 'completed') ? 'selected' : '' }}>{{ __('production.backend.table.status_completed') }}</option>
                            <option value="shipping" {{ (request('status') == 'shipping') ? 'selected' : '' }}>{{ __('production.backend.table.status_shipping') }}</option>
                        </select>
                        
                        <select name="branch" class="form-control setupSelect2 ml10">
                            <option value="">{{ __('production.backend.filter.all_regions') }}</option>
                            @if(isset($distributions))
                                @foreach($distributions as $distribution)
                                    <option value="{{ $distribution['id'] }}" {{ (request('branch') == $distribution['id']) ? 'selected' : '' }}>
                                        {{ $distribution['name'] }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                        
                        <select name="group" class="form-control setupSelect2 ml10">
                            <option value="">{{ __('production.backend.filter.all_product_groups') }}</option>
                            @if(isset($productCatalogues))
                                @foreach($productCatalogues as $catalogue)
                                    <option value="{{ $catalogue['id'] }}" {{ (request('group') == $catalogue['id']) ? 'selected' : '' }}>
                                        {{ $catalogue['name'] }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    @include('backend.dashboard.component.keyword')
                </div>
            </div>
        </div>
    </div>

{{-- JavaScript để xử lý tìm kiếm theo cột --}}
<script>
$(document).ready(function() {
    // Kiểm tra nếu có giá trị trong các input tìm kiếm thì hiển thị dòng tìm kiếm
    var hasSearchValue = false;
    $('.column-search-input').each(function() {
        if ($(this).val()) {
            hasSearchValue = true;
            return false;
        }
    });
    
    if (hasSearchValue) {
        $('.column-search-row').show();
    }
    
    // Xử lý click vào icon search
    $(document).on('click', '.column-search-icon', function(e) {
        e.preventDefault();
        var $searchRow = $('.column-search-row');
        
        if ($searchRow.is(':visible')) {
            // Nếu đã hiển thị, ẩn đi
            $searchRow.slideUp();
        } else {
            // Nếu chưa hiển thị, hiển thị
            $searchRow.slideDown();
            
            // Focus vào input tương ứng với cột được click
            var column = $(this).data('column');
            if (column) {
                var $input = $('input[name="search_' + column + '"]');
                if ($input.length) {
                    setTimeout(function() {
                        $input.focus();
                    }, 300);
                }
            }
        }
    });
    
    // Xử lý nút Xóa
    $(document).on('click', '.clear-column-search', function(e) {
        e.preventDefault();
        $('.column-search-input').val('');
        // Tự động submit form để xóa filter
        $('#production-filter-form').submit();
    });
    
    // Xử lý Enter trong input tìm kiếm
    $(document).on('keypress', '.column-search-input', function(e) {
        if (e.which === 13) { // Enter key
            e.preventDefault();
            $('#production-filter-form').submit();
        }
    });
});
</script>


