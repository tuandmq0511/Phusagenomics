<div class="ibox">
    <div class="ibox-title">
        <h5><?php echo e(__('dashboard.new_bookings_list')); ?></h5>
    </div>
    <div class="ibox-content">
        <table class="table table-striped table-bordered booking-table">
            <thead>
            <tr>
                <th class="text-right"><?php echo e(__('dashboard.th_booking_group')); ?></th>
                <th class="text-right"><?php echo e(__('dashboard.th_booking_date')); ?></th>
                <th class="text-right"><?php echo e(__('dashboard.th_customer')); ?></th>
                <th class="text-right"><?php echo e(__('dashboard.th_device')); ?></th>
                <th class="text-right"><?php echo e(__('dashboard.th_lab')); ?></th>
                <th class="text-right"><?php echo e(__('dashboard.th_status')); ?></th>
            </tr>
            </thead>
            <tbody>
                <?php if(isset($newBookings) && $newBookings->count() > 0): ?>
                    <?php $__currentLoopData = $newBookings; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $booking): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td class="text-right">
                            <a href="<?php echo e(route('admin.booking-slot.show', $booking->booking_group)); ?>"><?php echo e($booking->booking_group ?? 'N/A'); ?></a>
                        </td>
                        <td class="text-right">
                            <?php echo e(convertDateTime($booking->booking_date, 'd-m-Y')); ?>

                        </td>
                        <td class="text-right">
                            <?php echo e($booking->name); ?><br>
                            <small><?php echo e($booking->email); ?></small><br>
                            <small><?php echo e($booking->phone); ?></small>
                        </td>
                        <td class="text-right">
                            <?php echo e($booking->device->name ?? 'N/A'); ?>

                        </td>
                        <td class="text-right">
                            <?php echo e($booking->lab->name ?? ($booking->device->lab->name ?? 'N/A')); ?>

                        </td>
                        <td class="text-right">
                            <?php if($booking->status == 'pending'): ?>
                                <span class="label label-warning"><?php echo e(__('dashboard.status_pending')); ?></span>
                            <?php elseif($booking->status == 'confirmed'): ?>
                                <span class="label label-info"><?php echo e(__('dashboard.status_confirmed')); ?></span>
                            <?php elseif($booking->status == 'paid'): ?>
                                <span class="label label-success"><?php echo e(__('dashboard.status_paid')); ?></span>
                            <?php elseif($booking->status == 'cancelled'): ?>
                                <span class="label label-danger"><?php echo e(__('dashboard.status_cancelled')); ?></span>
                            <?php else: ?>
                                <span class="label label-default"><?php echo e($booking->status); ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center"><?php echo e(__('dashboard.no_new_bookings_today')); ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php /**PATH C:\xampp\htdocs\phusa\resources\views/backend/dashboard/booking/component/booking.blade.php ENDPATH**/ ?>