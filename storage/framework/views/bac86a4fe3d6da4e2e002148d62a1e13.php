<div class="ibox">
    <div class="ibox-title">
        <h5><?php echo e(__('dashboard.new_orders_list')); ?></h5>
    </div>
    <div class="ibox-content">
        <div class="mb10"><div class="text-danger" style="font-size:12px;"><i><?php echo e(__('dashboard.footnote_discount')); ?></i></div></div>
        <table class="table table-striped table-bordered order-table">
            <thead>
            <tr>
                <th class="text-right"><?php echo e(__('dashboard.th_code')); ?></th>
                <th class="text-right"><?php echo e(__('dashboard.th_created_at')); ?></th>
                <th class="text-right"><?php echo e(__('dashboard.th_customer')); ?></th>
                <th class="text-right"><?php echo e(__('dashboard.th_discount')); ?></th>
                <th class="text-right"><?php echo e(__('dashboard.th_total')); ?></th>
            </tr>
            </thead>
            <tbody>
                <?php if(isset($newOrders) && is_object($newOrders)): ?>
                    <?php $__currentLoopData = $newOrders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td class="text-right">
                            <a href="<?php echo e(route('order.detail', $order->id)); ?>"><?php echo e($order->code); ?></a>
                        </td>
                        <td class="text-right">
                            <?php echo e(convertDateTime($order->created_at, 'd-m-Y')); ?>

                        </td>
                        <td class="text-right">
                            <?php echo e($order->customer->name ?? $order->fullname); ?>

                        </td>
                        <td class="text-right order-discount">
                            <?php echo e(convert_price($order->promotion['discount'] ?? 0, true)); ?>

                        </td>
                        <td class="text-right order-total">
                            <?php echo e(convert_price($order->cart['cartTotal'] ?? 0, true)); ?>

                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php /**PATH C:\xampp\htdocs\phusa\resources\views/backend/dashboard/component/order.blade.php ENDPATH**/ ?>