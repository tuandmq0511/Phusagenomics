<div class="filter-wrapper">
        <div class="uk-flex uk-flex-middle uk-flex-space-between">
            <div class="uk-flex uk-flex-middle">
                <?php echo $__env->make('backend.dashboard.component.perpage', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                <div class="date-item-box">
                    <input 
                        type="text" 
                        name="created_at" 
                        readonly 
                        value="<?php echo e(request('created_at') ?: old('created_at')); ?>" 
                        class="rangepicker form-control"
                        placeholder="<?php echo e(__('order.backend.index.date_placeholder')); ?>"
                        autocomplete="off"
                    >
                </div>
            </div>
            <div class="action">
                <div class="uk-flex uk-flex-middle">
                    <div class="mr10">
                        <?php $__currentLoopData = __('cart'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $val): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php
                            ${$key} = request($key) ?: old($key);
                        ?>
                        <select name="<?php echo e($key); ?>" class="form-control setupSelect2 ml10">
                            <?php $__currentLoopData = $val; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option <?php echo e((${$key} == $index)  ? 'selected' : ''); ?> value="<?php echo e($index); ?>"><?php echo e($item); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                        <select name="branch" class="form-control setupSelect2 ml10">
                            <option value=""><?php echo e(__('order.backend.index.all_regions')); ?></option>
                            <?php if(isset($distributions)): ?>
                                <?php $__currentLoopData = $distributions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $distribution): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($distribution['id']); ?>" <?php echo e((request('branch') == $distribution['id']) ? 'selected' : ''); ?>>
                                        <?php echo e($distribution['name']); ?>

                                    </option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <?php echo $__env->make('backend.dashboard.component.keyword', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                </div>
            </div>
        </div>
    </div>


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
        $('#order-filter-form').submit();
    });
    
    // Xử lý Enter trong input tìm kiếm
    $(document).on('keypress', '.column-search-input', function(e) {
        if (e.which === 13) { // Enter key
            e.preventDefault();
            $('#order-filter-form').submit();
        }
    });
});
</script><?php /**PATH C:\xampp\htdocs\phusa\resources\views/backend/order/component/filter.blade.php ENDPATH**/ ?>