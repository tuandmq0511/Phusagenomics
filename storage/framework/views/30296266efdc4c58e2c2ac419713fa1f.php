<base href="<?php echo e(config('app.url')); ?>">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
<meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
<?php
    // Store translation keys here; resolve once at the end with __() so nested seo (e.g. index.title) works.
    $headPageTitle = 'dashboard.page_title';
    $seoString = static function ($value): ?string {
        if (is_string($value) && $value !== '') {
            return $value;
        }
        return null;
    };
    if (isset($config) && array_key_exists('seo', $config)) {
        $seo = $config['seo'];
        if (is_string($seo)) {
            $headPageTitle = $seo;
        } elseif (is_array($seo)) {
            // $seo['title'] is sometimes an array (nested SEO); only use string leaves.
            $headPageTitle = $seoString($seo['title'] ?? null)
                ?? $seoString($seo['meta_title'] ?? null)
                ?? $seoString(data_get($seo, 'index.title'))
                ?? $seoString(data_get($seo, 'detail.title'))
                ?? $seoString(data_get($seo, 'create.title'))
                ?? $seoString(data_get($seo, 'edit.title'))
                ?? $seoString(data_get($seo, 'delete.title'))
                ?? $seoString(data_get($seo, 'translate.title'))
                ?? $headPageTitle;
        }
    }
    if (! is_string($headPageTitle)) {
        $headPageTitle = 'dashboard.page_title';
    }
    // __() returns an array when the key points to a nested lang array (e.g. messages.production).
    $translated = __($headPageTitle);
    if (is_string($translated)) {
        $headPageTitle = $translated;
    } elseif (is_array($translated)) {
        $headPageTitle = $seoString(data_get($translated, 'index.title'))
            ?? $seoString(data_get($translated, 'detail.title'))
            ?? $seoString(data_get($translated, 'create.title'))
            ?? $seoString(data_get($translated, 'edit.title'))
            ?? $seoString(data_get($translated, 'delete.title'))
            ?? $seoString(data_get($translated, 'translate.title'))
            ?? $seoString(data_get($translated, 'title'))
            ?? __('dashboard.page_title');
    } else {
        $headPageTitle = (string) __('dashboard.page_title');
    }
    if (! is_string($headPageTitle)) {
        $headPageTitle = (string) __('dashboard.page_title');
    }
?>
<title><?php echo e($headPageTitle); ?></title>
<link href="backend/css/bootstrap.min.css" rel="stylesheet">
<link href="backend/font-awesome/css/font-awesome.css" rel="stylesheet">
<link href="backend/css/animate.css" rel="stylesheet">
<link href="backend/plugins/jquery-ui.css" rel="stylesheet">
<?php if(isset($config['css']) && is_array($config['css'])): ?>
    <?php $__currentLoopData = $config['css']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $val): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php echo '<link rel="stylesheet" href="'.$val.'"></script>'; ?>

    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php endif; ?>

<link href="backend/css/plugins/toastr/toastr.min.css" rel="stylesheet">
<link href="backend/css/style.css" rel="stylesheet">
<link href="backend/css/customize.css" rel="stylesheet">
<link href="backend/css/responsive.css" rel="stylesheet">
<!-- SweetAlert2 -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="backend/js/jquery-3.1.1.min.js"></script>
<script>
    var BASE_URL = '<?php echo e(config('app.url')); ?>'
    var SUFFIX = '<?php echo e(config('apps.general.suffix')); ?>'
</script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

<style>
/* Admin Search Dropdown Styles */
.search-results-dropdown {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: white;
    border: 1px solid #e1e5e9;
    border-radius: 4px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    z-index: 1000;
    max-height: 400px;
    overflow-y: auto;
}

.search-model-group {
    border-bottom: 1px solid #f0f0f0;
}

.search-model-group:last-child {
    border-bottom: none;
}

.search-model-title {
    background: #f8f9fa;
    padding: 8px 15px;
    font-weight: 600;
    color: #495057;
    font-size: 13px;
    border-bottom: 1px solid #e9ecef;
}

.search-model-title i {
    margin-right: 8px;
    color: #6c757d;
}

.search-model-results {
    padding: 5px 0;
}

.search-result-item {
    display: block;
    padding: 8px 15px;
    color: #495057;
    text-decoration: none;
    border-bottom: 1px solid #f8f9fa;
    transition: background-color 0.2s;
}

.search-result-item:hover {
    background-color: #f8f9fa;
    color: #007bff;
    text-decoration: none;
}

.search-result-item i {
    margin-right: 10px;
    color: #6c757d;
    width: 16px;
}

.search-result-text {
    font-size: 14px;
}

.search-result-more {
    display: block;
    padding: 8px 15px;
    color: #007bff;
    text-decoration: none;
    font-size: 13px;
    font-style: italic;
    background: #f8f9fa;
}

.search-result-more:hover {
    background-color: #e9ecef;
    color: #0056b3;
    text-decoration: none;
}

.search-no-results {
    padding: 20px;
    text-align: center;
    color: #6c757d;
}

.search-no-results i {
    font-size: 24px;
    margin-bottom: 10px;
    color: #dee2e6;
}

.search-loading {
    padding: 20px;
    text-align: center;
    color: #6c757d;
}

.search-loading i {
    margin-right: 8px;
}

/* Highlight search keywords */
.search-result-text strong {
    background-color: #fff3cd;
    color: #856404;
    padding: 1px 2px;
    border-radius: 2px;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .search-results-dropdown {
        left: 10px;
        right: 10px;
    }
}

/* Notification Dropdown Styles */
.dropdown-messages-box img {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    object-fit: cover;
}

.dropdown-messages-box .pull-left {
    margin-right: 10px;
}

.dropdown-messages-box {
    padding: 10px 15px;
    border-bottom: 1px solid #f0f0f0;
}

.dropdown-messages-box:last-child {
    border-bottom: none;
}

.dropdown-messages-box:hover {
    background-color: #f8f9fa;
}

/* Ensure images load properly */
.img-circle {
    display: block;
    max-width: 100%;
    height: auto;
}
</style><?php /**PATH C:\xampp\htdocs\phusa\resources\views/backend/dashboard/component/head.blade.php ENDPATH**/ ?>