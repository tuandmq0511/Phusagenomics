<?php if($model->hasPages()): ?>
    <ul class="pagination">
        
        <?php
            $firstPageUrl = ($model->currentPage() > 1) ? str_replace('?page=', '/trang-', $model->url(1)).config('apps.general.suffix') : null;
            $firstPageUrl = ($firstPageUrl && strpos($firstPageUrl, '/trang-1') !== false) ? str_replace('/trang-1', '', $firstPageUrl) : $firstPageUrl;
        ?>
        <?php if($firstPageUrl): ?>
            <li class="page-item"><a class="page-link" href="<?php echo e($firstPageUrl); ?>">&laquo;</a></li>
        <?php else: ?>
            <li class="page-item disabled"><span class="page-link">&laquo;</span></li>
        <?php endif; ?>

        
        <?php
            $prevPageUrl = ($model->currentPage() > 1) ? str_replace('?page=', '/trang-', $model->previousPageUrl()).config('apps.general.suffix') : null;
        ?>
        <?php if($prevPageUrl): ?>
            <li class="page-item"><a class="page-link" href="<?php echo e($prevPageUrl); ?>">&lt;</a></li>
        <?php else: ?>
            <li class="page-item disabled"><span class="page-link">&lt;</span></li>
        <?php endif; ?>

        
        <?php $__currentLoopData = $model->getUrlRange(max(1, $model->currentPage() - 2), min($model->lastPage(), $model->currentPage() + 2)); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $page => $url): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php
                $paginationUrl = str_replace('?page=', '/trang-', $url).config('apps.general.suffix');
                $paginationUrl = ($page == 1) ? str_replace('/trang-'.$page, '', $paginationUrl) : $paginationUrl;
            ?>
            <li class="page-item <?php echo e(($page == $model->currentPage()) ? 'active' : ''); ?>"><a class="page-link" href="<?php echo e($paginationUrl); ?>"><?php echo e($page); ?></a></li>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

        
        <?php
            $nextPageUrl = ($model->hasMorePages()) ? str_replace('?page=', '/trang-', $model->nextPageUrl()).config('apps.general.suffix') : null;
        ?>
        <?php if($nextPageUrl): ?>
            <li class="page-item"><a class="page-link" href="<?php echo e($nextPageUrl); ?>">&gt;</a></li>
        <?php else: ?>
            <li class="page-item disabled"><span class="page-link">&gt;</span></li>
        <?php endif; ?>

        
        <?php
            $lastPageUrl = ($model->currentPage() < $model->lastPage()) ? str_replace('?page=', '/trang-', $model->url($model->lastPage())).config('apps.general.suffix') : null;
        ?>
        <?php if($lastPageUrl): ?>
            <li class="page-item"><a class="page-link" href="<?php echo e($lastPageUrl); ?>">&raquo;</a></li>
        <?php else: ?>
            <li class="page-item disabled"><span class="page-link">&raquo;</span></li>
        <?php endif; ?>
    </ul>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\phusa\resources\views/frontend/component/pagination.blade.php ENDPATH**/ ?>