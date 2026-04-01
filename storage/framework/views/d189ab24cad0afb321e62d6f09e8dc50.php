<?php $__env->startSection('content'); ?>
<style>
.modification-status-badge {
    font-size: 12px;
    padding: 6px 12px;
    border-radius: 4px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.modification-status-badge.enabled {
    background-color: #d4edda !important;
    color: #155724 !important;
    border: 1px solid #c3e6cb !important;
}

.modification-status-badge.disabled {
    background-color: #f8d7da !important;
    color: #721c24 !important;
    border: 1px solid #f5c6cb !important;
}

.modification-status-badge i {
    font-size: 10px;
}

.modification-status-description {
    color: #6c757d;
    font-size: 11px;
    font-style: italic;
    margin-top: 2px;
}
</style>

<div class="wrapper wrapper-content animated fadeInRight">
    <div class="row">
        <div class="col-lg-12">
            <div class="ibox">
                				<div class="ibox-title d-flex justify-content-between align-items-center" style="display:flex;justify-content:space-between;align-items:center;">
					<h5><?php echo e(__('oligo.backend.settings.index_title')); ?></h5>
					<div>
						<a href="<?php echo e(route('admin.oligo-settings.modifications')); ?>" class="btn btn-success mr-2">
							<i class="fa fa-cog"></i> <?php echo e(__('oligo.backend.settings.manage_modifications')); ?>

						</a>
						<button id="edit-current" class="btn btn-primary">✏️ <?php echo e(__('oligo.backend.settings.edit')); ?></button>
					</div>
				</div>
                <div class="ibox-content">
                    <ul class="nav nav-tabs">
                        <?php $__currentLoopData = $tabs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $tab): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li class="<?php echo e($loop->first ? 'active' : ''); ?>"><a data-toggle="tab" href="#tab-<?php echo e($key); ?>"><?php echo e($tab['title']); ?></a></li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>

                    <div class="tab-content" style="margin-top:20px;">
                        <?php $__currentLoopData = $tabs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $tab): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div id="tab-<?php echo e($key); ?>" class="tab-pane <?php echo e($loop->first ? 'active' : ''); ?>">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Code:</label>
                                        <input type="text" readonly class="form-control" value="<?php echo e($tab['code']); ?>" />
                                    </div>
                                    <div class="form-group">
                                        <label>Name Length:</label>
                                        <input type="text" readonly class="form-control" value="<?php echo e($tab['name_length']); ?>" />
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    
                                    <?php if(in_array($key, ['endo_exo', 'single_fluor', 'probe'])): ?>
                                    <div class="form-group">
                                        <label><?php echo e(__('oligo.backend.settings.mod_status')); ?>:</label>
                                        <div>
                                            <?php if(isset($tab['enable_modifications']) && $tab['enable_modifications']): ?>
                                                <span class="modification-status-badge enabled">
                                                    <i class="fa fa-check"></i> <?php echo e(__('oligo.backend.settings.enabled')); ?>

                                                </span>
                                            <?php else: ?>
                                                <span class="modification-status-badge disabled">
                                                    <i class="fa fa-times"></i> <?php echo e(__('oligo.backend.settings.disabled')); ?>

                                                </span>
                                            <?php endif; ?>
                                            <div class="modification-status-description">
                                                <?php echo e(isset($tab['enable_modifications']) && $tab['enable_modifications'] ? __('oligo.backend.settings.enabled_desc') : __('oligo.backend.settings.disabled_desc')); ?>

                                            </div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <?php if(isset($tab['fee_list'])): ?>
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Code</th>
                                                    <th>Fee (VND)</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php $__currentLoopData = $tab['fee_list']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $fee): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                    <tr>
                                                        <td><?php echo e($fee[0]); ?></td>
                                                        <td><?php echo e(number_format($fee[1])); ?></td>
                                                    </tr>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if(isset($tab['surcharges']) && count($tab['surcharges']) > 0): ?>
                            <div class="row">
                                <div class="col-md-12">
                                    <h4><?php echo e(__('oligo.backend.settings.surcharge')); ?></h4>
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th><?php echo e(__('oligo.backend.settings.surcharge_type')); ?></th>
                                                    <th><?php echo e(__('oligo.backend.settings.value')); ?></th>
                                                    <th><?php echo e(__('oligo.backend.settings.description')); ?></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php $__currentLoopData = $tab['surcharges']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $surcharge): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                    <tr>
                                                        <td><?php echo e($surcharge['label']); ?></td>
                                                        <td><?php echo e($surcharge['value']); ?></td>
                                                        <td><?php echo e($surcharge['description']); ?></td>
                                                    </tr>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if(isset($tab['mod5']) || isset($tab['mod3'])): ?>
                            <div class="row">
                                <div class="col-md-6">
                                    <h4>Modified Base (5')</h4>
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Modified Base (5')</th>
                                                    <th>Name</th>
                                                    <th>Fee (VND)</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php $__currentLoopData = $tab['mod5']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                    <tr>
                                                        <td><?php echo e($m[0]); ?></td>
                                                        <td><?php echo e($m[1]); ?></td>
                                                        <td><?php echo e(number_format($m[2])); ?></td>
                                                    </tr>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <h4>Modified Base (3')</h4>
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Modified Base (3')</th>
                                                    <th>Name</th>
                                                    <th>Fee (VND)</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php $__currentLoopData = $tab['mod3']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                    <tr>
                                                        <td><?php echo e($m[0]); ?></td>
                                                        <td><?php echo e($m[1]); ?></td>
                                                        <td><?php echo e(number_format($m[2])); ?></td>
                                                    </tr>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>


                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <?php $__currentLoopData = $tab['columns']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $col): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <th><?php echo e($col); ?></th>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $__currentLoopData = $tab['rows']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <tr>
                                                <?php $__currentLoopData = $row; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cell): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                    <td><?php echo e(is_numeric($cell) ? (in_array($loop->parent->index, [5,6]) && $loop->index==count($row)-1 ? number_format($cell) : $cell) : $cell); ?></td>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                            </tr>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php $__env->startPush('scripts'); ?>
<script>
    (function(){
        function currentKey(){
            var $active = $('.nav-tabs li.active a');
            if(!$active.length){ $active = $('.nav-tabs li:first a'); }
            return ($active.attr('href')||'').replace('#tab-','');
        }
        $('#edit-current').on('click', function(){
            var key = currentKey();
            window.location.href = '<?php echo e(url("admin/oligo-settings")); ?>/' + key;
        });
                // Keep button working when switching tabs
        $('.nav-tabs a').on('shown.bs.tab', function(){ /* noop, button uses currentKey() on click */ });
        

    })();
</script>
<?php $__env->stopPush(); ?>

<?php $__env->stopSection(); ?>



<?php echo $__env->make('backend.dashboard.layout', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\xampp\htdocs\phusa\resources\views/backend/oligo/settings/index.blade.php ENDPATH**/ ?>