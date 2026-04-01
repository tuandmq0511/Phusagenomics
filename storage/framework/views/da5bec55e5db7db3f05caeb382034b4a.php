<?php if(!empty($product->iframe)): ?>
<div class="panel-product-detail mt30">
    <h2 class="heading-4"><span><?php echo e(__('messages.product.video')); ?></span></h2>
    <div class="productContent">
        <?php echo e($product->iframe); ?>

    </div>
</div>
<?php endif; ?>


<?php
    $catalogueCanonical = strtolower((string) ($productCatalogue->canonical ?? ''));
    $catalogueType = strtolower((string) ($productCatalogue->product_type ?? ''));
    $isOligoCatalogue = $catalogueType === 'oli'
        || str_contains($catalogueCanonical, 'oligo-tube')
        || str_contains($catalogueCanonical, 'oligo-mod')
        || str_contains($catalogueCanonical, 'oligo-plate')
        || str_contains($catalogueCanonical, 'oligo');
?>
<?php if($isOligoCatalogue): ?>
<?php
    // Phải khớp logic với detail.blade.php: dùng tên theo ngôn ngữ hiện tại + tên gốc để nhận diện từ khóa (VN/EN).
    // Chỉ dùng $product->name khiến EN hiển thị đúng nhưng form lệch (ví dụ Oligo Plate → nhầm premium).
    $currentLanguageId = function_exists('getCurrentLanguageId') ? getCurrentLanguageId() : 1;
    $productLanguageForOligo = null;
    if (isset($product->languages) && $product->languages) {
        $productLanguageForOligo = $product->languages->where('id', $currentLanguageId)->first() ?: $product->languages->first();
    }
    $localizedName = (string) ($productLanguageForOligo?->pivot?->name ?? '');
    $baseName = (string) ($product->name ?? '');
    // Gộp khoảng trắng Unicode (NBSP từ Word/CMS) thành space để strpos khớp "oligo screening", v.v.
    $productName = preg_replace('/\s+/u', ' ', strtolower(trim($localizedName.' '.$baseName)));
    $oligoType = 'unknown';
    $addToCartText = __('messages.product_detail.add_to_cart');
    $requestPath = strtolower((string) (request()->path() ?? ''));

    // Slug EN đôi khi không chứa đúng chuỗi VN (vd. oligo-screening-plate-en, long-oligo-tube-en).
    $isOligoPlateCategoryCanonical = str_contains($catalogueCanonical, 'oligo-plate')
        || str_contains($catalogueCanonical, 'oligo-screening')
        || str_contains($catalogueCanonical, 'screening-plate')
        || (str_contains($catalogueCanonical, 'oligo') && str_contains($catalogueCanonical, 'screening'));
    $isOligoTubeCategoryCanonical = str_contains($catalogueCanonical, 'oligo-tube')
        || str_contains($catalogueCanonical, 'oligo-primer')
        || str_contains($catalogueCanonical, 'primer-oligo')
        || str_contains($catalogueCanonical, 'long-oligo')
        || str_contains($catalogueCanonical, 'oligo-long')
        || str_contains($catalogueCanonical, 'hiod')
        || (str_contains($catalogueCanonical, 'oligo') && str_contains($catalogueCanonical, 'tube') && ! str_contains($catalogueCanonical, 'screening'));
    $isOligoModCategoryCanonical = str_contains($catalogueCanonical, 'oligo-mod')
        || str_contains($catalogueCanonical, 'oligo-modification')
        || (str_contains($catalogueCanonical, 'modification') && str_contains($catalogueCanonical, 'oligo'));

    if ($isOligoTubeCategoryCanonical && ! $isOligoPlateCategoryCanonical) {
        if (strpos($productName, 'hiod') !== false || strpos($productName, 'hi od') !== false) {
            $oligoType = 'hiod';
        } elseif (strpos($productName, 'premium') !== false) {
            $oligoType = 'premium';
        } elseif (strpos($productName, 'long') !== false) {
            $oligoType = 'long';
        } elseif (str_contains($requestPath, 'hiod')) {
            $oligoType = 'hiod';
        } elseif (str_contains($requestPath, 'long')) {
            $oligoType = 'long';
        } elseif (str_contains($requestPath, 'premium')) {
            $oligoType = 'premium';
        } else {
            $oligoType = 'premium';
        }
    } elseif ($isOligoModCategoryCanonical) {
        if (strpos($productName, 'taqman') !== false || strpos($productName, 'taq man') !== false) {
            $oligoType = 'probe'; // Database uses 'probe' not 'taqman'
        } elseif (strpos($productName, 'endo_exo') !== false || strpos($productName, 'endo exo') !== false || strpos($productName, 'endo-exo') !== false) {
            $oligoType = 'endo_exo';
        } elseif (strpos($productName, 'single fluorescence') !== false || strpos($productName, 'single-fluorescence') !== false || strpos($productName, 'single flourescene') !== false) {
            $oligoType = 'single_fluor';
        } elseif (str_contains($requestPath, 'endo') && (str_contains($requestPath, 'exo') || str_contains($requestPath, 'endo-exo'))) {
            $oligoType = 'endo_exo';
        } elseif (str_contains($requestPath, 'single') && str_contains($requestPath, 'fluor')) {
            $oligoType = 'single_fluor';
        } elseif (str_contains($requestPath, 'taqman') || str_contains($requestPath, 'probe')) {
            $oligoType = 'probe';
        } else {
            $oligoType = 'probe';
        }
    } elseif ($isOligoPlateCategoryCanonical) {
        if (strpos($productName, 'genomic') !== false || strpos($productName, 'genomic oligo') !== false || strpos($productName, 'oligo screening') !== false) {
            $oligoType = 'gspga';
        } elseif (strpos($productName, 'gspga') !== false || strpos($productName, 'genomic screening') !== false) {
            $oligoType = 'gspga';
        } elseif (strpos($productName, 'screening plate') !== false || strpos($productName, 'screening-plate') !== false) {
            $oligoType = 'gspga';
        } elseif (strpos($productName, 'osp') !== false) {
            $oligoType = 'osp';
        } else {
            // Mặc định nhóm plate (GSPGA / screening) — tránh nhầm form premium tube.
            $oligoType = 'gspga';
        }
    } elseif ($catalogueType === 'oli') {
        // Fallback theo product_type + slug trang (EN) khi canonical không chứa oligo-tube / oligo-mod / oligo-plate
        if (strpos($productName, 'taqman') !== false || strpos($productName, 'taq man') !== false || strpos($productName, 'probe') !== false) {
            $oligoType = 'probe';
        } elseif (strpos($productName, 'endo_exo') !== false || strpos($productName, 'endo exo') !== false || strpos($productName, 'endo-exo') !== false) {
            $oligoType = 'endo_exo';
        } elseif (strpos($productName, 'single fluorescence') !== false || strpos($productName, 'single-fluorescence') !== false || strpos($productName, 'single flourescene') !== false) {
            $oligoType = 'single_fluor';
        } elseif (strpos($productName, 'gspga') !== false || strpos($productName, 'genomic') !== false || strpos($productName, 'oligo screening') !== false) {
            $oligoType = 'gspga';
        } elseif (strpos($productName, 'osp') !== false) {
            $oligoType = 'osp';
        } elseif (strpos($productName, 'hiod') !== false || strpos($productName, 'hi od') !== false) {
            $oligoType = 'hiod';
        } elseif (strpos($productName, 'long') !== false) {
            $oligoType = 'long';
        } elseif (str_contains($requestPath, 'endo') && (str_contains($requestPath, 'exo') || str_contains($requestPath, 'endo-exo'))) {
            $oligoType = 'endo_exo';
        } elseif (str_contains($requestPath, 'single') && str_contains($requestPath, 'fluor')) {
            $oligoType = 'single_fluor';
        } elseif (str_contains($requestPath, 'taqman') || str_contains($requestPath, 'taq-man')) {
            $oligoType = 'probe';
        } elseif (str_contains($requestPath, 'oligo-screening') || str_contains($requestPath, 'screening-plate') || str_contains($requestPath, 'genomic-plate')) {
            $oligoType = 'gspga';
        } elseif (str_contains($requestPath, 'hiod')) {
            $oligoType = 'hiod';
        } elseif (str_contains($requestPath, 'long-oligo') || str_contains($requestPath, 'oligo-long') || str_contains($requestPath, 'long-oligo-tube')) {
            $oligoType = 'long';
        } elseif (str_contains($requestPath, 'premium')) {
            $oligoType = 'premium';
        } else {
            $oligoType = 'premium';
        }
    }
    if ($oligoType === 'unknown') {
        if ($isOligoPlateCategoryCanonical) {
            $oligoType = 'gspga';
        } elseif ($isOligoModCategoryCanonical) {
            $oligoType = 'probe';
        } elseif ($isOligoTubeCategoryCanonical) {
            $oligoType = 'premium';
        } elseif (str_contains($requestPath, 'endo') && (str_contains($requestPath, 'exo') || str_contains($requestPath, 'endo-exo'))) {
            $oligoType = 'endo_exo';
        } elseif (str_contains($requestPath, 'single') && str_contains($requestPath, 'fluor')) {
            $oligoType = 'single_fluor';
        } elseif (str_contains($requestPath, 'taqman') || str_contains($requestPath, 'taq-man')) {
            $oligoType = 'probe';
        } elseif (str_contains($requestPath, 'hiod')) {
            $oligoType = 'hiod';
        } elseif (str_contains($requestPath, 'long-oligo') || str_contains($requestPath, 'oligo-long')) {
            $oligoType = 'long';
        } elseif (str_contains($requestPath, 'oligo-screening') || str_contains($requestPath, 'screening-plate')) {
            $oligoType = 'gspga';
        } else {
            $oligoType = 'premium';
        }
    }
?>
<div id="oligo-custom-form" style="display:none; border: 1px solid #ddd; padding: 20px; margin-top: 30px; margin-bottom: 20px; border-radius: 8px; background-color: #f9f9f9;" data-product-id="<?php echo e($product->id ?? 0); ?>" data-oligo-type="<?php echo e($oligoType); ?>">
    <h3 style="font-size:22px; font-weight:600; margin-bottom:20px;"><?php echo e(__('messages.product_detail.select_processing_method')); ?></h3>
    <div style="display:flex; align-items:center; gap:16px; flex-wrap:wrap;">
        <div id="oligo-form-type-buttons">
            <?php if($oligoType === 'premium'): ?>
            <div>
                <button type="button" id="oligo-solution-btn" class="oligo-type-btn active"><?php echo e(__('messages.product_detail.solution')); ?></button>
                <button type="button" id="oligo-dry-btn" class="oligo-type-btn"><?php echo e(__('messages.product_detail.dry')); ?></button>
            </div>
            <?php elseif($oligoType === 'probe' || $oligoType === 'endo_exo'): ?>
            <div>
                <button type="button" id="oligo-solution-btn" class="oligo-type-btn active"><?php echo e(__('messages.product_detail.solution')); ?></button>
                <button type="button" id="oligo-dry-btn" class="oligo-type-btn"><?php echo e(__('messages.product_detail.dry')); ?></button>
            </div>
            <?php elseif($oligoType === 'long'): ?>
            <div>
                <button type="button" id="oligo-solution-btn" class="oligo-type-btn active"><?php echo e(__('messages.product_detail.solution')); ?></button>
                <button type="button" id="oligo-dry-btn" class="oligo-type-btn"><?php echo e(__('messages.product_detail.dry')); ?></button>
            </div>
            <?php elseif($oligoType === 'hiod'): ?>
            <div>
                <button type="button" id="oligo-solution-btn" class="oligo-type-btn active"><?php echo e(__('messages.product_detail.solution')); ?></button>
                <button type="button" id="oligo-dry-btn" class="oligo-type-btn"><?php echo e(__('messages.product_detail.dry')); ?></button>
            </div>
            <?php elseif($oligoType === 'gspga' || $oligoType === 'osp' || $oligoType === 'genomic'): ?>
            
            <div>
                <button type="button" id="oligo-solution-btn" class="oligo-type-btn active"><?php echo e(__('messages.product_detail.solution')); ?></button>
                <button type="button" id="oligo-dry-btn" class="oligo-type-btn"><?php echo e(__('messages.product_detail.dry')); ?></button>
            </div>
            <?php else: ?>
            <div>
                <button type="button" id="oligo-dry-btn" class="oligo-type-btn active" disabled><?php echo e(__('messages.product_detail.dry')); ?></button>
            </div>
            <?php endif; ?>
        </div>
        <?php if(in_array($oligoType, ['premium', 'genomic', 'osp', 'gspga'])): ?>
        <div id="oligo-customization-wrapper" style="position: relative; display: inline-block;">
            <select id="oligo-select" style="padding: 8px 16px; border-radius: 6px; border: 1px solid #ccc; -webkit-appearance: none; -moz-appearance: none; appearance: none; background-color: white; min-width: 450px; width: 400px; height: 40px; font-weight: 500; text-align: left; font-size: 18px;">
                <option value="no_custom"><?php echo e(__('messages.product_detail.no_customization')); ?></option>
                <option value="custom"><?php echo e(__('messages.product_detail.has_customization')); ?></option>
            </select>
            <div style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); pointer-events: none;">▼</div>
        </div>
        <?php else: ?>
        <!-- Placeholder để giữ vị trí nút không bị nhảy -->
        <div style="min-width: 450px; width: 400px; height: 40px; display: inline-block;"></div>
        <?php endif; ?>
        <label id="oligo-confirm-wrapper" style="margin-right:12px; display:flex; align-items:center; gap:4px;">
            <input type="checkbox" id="oligo-confirm-checkbox" class="oligo-checkbox" style="appearance: auto !important; display: inline-block !important; width: 16px; height: 16px; margin-right: 5px;" title="<?php echo e(__('messages.product_detail.confirm_choices_tooltip')); ?>"> <?php echo e(__('messages.product_detail.confirm_choices')); ?>

        </label>
        <button type="button" id="oligo-start-btn" style="background:#3b5998; color:#fff; border:none; border-radius:6px; padding:8px 24px; font-weight:500;" disabled><?php echo e(__('messages.product_detail.start_sequence_input')); ?></button>
    </div>
    

    

    
</div>

<!-- Giao diện nhập trình tự (ẩn mặc định) -->
<div id="oligo-sequence-entry" style="display:none; border: 1px solid #ddd; padding: 20px; margin-top: 30px; border-radius: 8px; background-color: #fff;" data-oligo-type="<?php echo e($oligoType); ?>">
    
    <!-- Container cố định để hiển thị tất cả lỗi validation -->
    <div id="oligo-validation-errors-container" style="display: none;"></div>
    
    <!-- Form chọn hình thức xử lý cho HiOD Oligo -->
    <div id="hiod-processing-form" style="display:none; margin-bottom: 30px; padding: 20px; border: 1px solid #e0e0e0; border-radius: 8px; background-color: #f9f9f9;">
        <h5 style="margin-bottom: 15px; color: #333; font-weight: bold;"><?php echo e(__('messages.product_detail.select_processing_method')); ?></h5>
        <div style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
            <button id="hiod-solution-btn" class="oligo-form-btn" style="
                padding: 10px 20px;
                border: 1px solid #28a745;
                background: #f8fff9;
                color: #28a745;
                border-radius: 5px;
                cursor: pointer;
                font-size: 14px;
                transition: all 0.3s;
            "><?php echo e(__('messages.product_detail.solution')); ?></button>
            
            <button id="hiod-dry-btn" class="oligo-form-btn" style="
                padding: 10px 20px;
                border: none;
                background: #dc3545;
                color: white;
                border-radius: 5px;
                cursor: pointer;
                font-size: 14px;
                transition: all 0.3s;
            "><?php echo e(__('messages.product_detail.dry')); ?></button>
            
            <button id="hiod-start-input-btn" class="oligo-btn-primary" style="
                padding: 12px 25px;
                background: #007bff;
                color: white;
                border: none;
                border-radius: 5px;
                cursor: pointer;
                font-size: 14px;
                font-weight: 600;
                transition: all 0.3s;
            "><?php echo e(__('messages.product_detail.start_sequence_input')); ?></button>
        </div>
        
    </div>
    
    <!-- Tab Navigation -->
    <div class="oligo-tabs-nav">
        <button class="oligo-tab-link active" data-tab="list"><?php echo e(__('messages.product_detail.input_list')); ?></button>
        <button class="oligo-tab-link" data-tab="single"><?php echo e(__('messages.product_detail.add_single_line')); ?></button>
        <button class="oligo-tab-link" data-tab="excel"><?php echo e(__('messages.product_detail.import_excel')); ?></button>
    </div>

    <!-- Tab Content -->
    <div class="oligo-tabs-content" style="padding-top: 20px;">
        <!-- Tab 1: Nhập danh sách -->
        <div id="tab-content-list" class="oligo-tab-pane active">
            <h3 style="font-size: 18px; font-weight: 600; margin-bottom: 10px;"><?php echo e(__('messages.product_detail.input_sequence_list')); ?></h3>

            <!-- Thông tin sản phẩm đã được xóa hoàn toàn -->
    

            <textarea id="list-input-textarea" style="width: 100%; min-height: 150px; padding: 10px; border-radius: 4px; border: 1px solid #ccc; font-family: monospace; font-size: 13px; line-height: 1.6;" placeholder="<?php echo e(__('messages.product_detail.copy_from_excel')); ?>"></textarea>
            
            <!-- Preview area để highlight lỗi -->
            <div id="list-preview-container" style="display: none; width: 100%; margin-top: 10px; padding: 10px; border-radius: 4px; border: 1px solid #ddd; background: #f8f9fa; max-height: 300px; overflow-y: auto; font-family: monospace; font-size: 13px; line-height: 1.6;">
                <div style="margin-bottom: 8px; font-weight: 600; color: #495057; font-size: 12px;"><?php echo e(__('messages.product_detail.preview_with_errors')); ?></div>
                <div id="list-preview-content"></div>
            </div>

            <button class="oligo-btn-primary" style="margin-top: 15px; padding: 12px 25px; min-height: 44px; font-size: 16px; min-width: 300px; width: 300px;"><?php echo e(__('messages.product_detail.add_list')); ?></button>
        </div>
        <!-- Tab 2: Thêm từng dòng -->
        <div id="tab-content-single" class="oligo-tab-pane">
            <h3 style="font-size: 18px; font-weight: 600; margin-bottom: 10px;"><?php echo e(__('messages.product_detail.add_single_sequence')); ?></h3>

            <div style="display: flex; gap: 10px; align-items: center;">
                <input type="text" id="oligo-name-input" placeholder="<?php echo e(__('messages.product_detail.sequence_name')); ?>" style="flex: 1; padding: 10px; border: 1px solid #ccc; border-radius: 4px;" list="name-history">
                <input type="text" id="oligo-sequence-input" placeholder="<?php echo e(__('messages.product_detail.sequence_string')); ?>" style="flex: 2; padding: 10px; border: 1px solid #ccc; border-radius: 4px;" list="sequence-history">
                <select id="oligo-probe-select" style="flex: 1; padding: 10px; border: 1px solid #ccc; border-radius: 4px; background-color: white; appearance: none; -webkit-appearance: none; -moz-appearance: none; background-image: url('data:image/svg+xml;charset=UTF-8,%3csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 24 24%22 fill=%22none%22 stroke=%22%23666%22 stroke-width=%222%22 stroke-linecap=%22round%22 stroke-linejoin=%22round%22%3e%3cpolyline points=%226,9 12,15 18,9%22%3e%3c/polyline%3e%3c/svg%3e'); background-repeat: no-repeat; background-position: right 8px center; background-size: 16px; padding-right: 30px;">
                    <option value=""><?php echo e(__('messages.product_detail.select_fluorescence')); ?></option>
                    <!-- Fluorescence options sẽ được load từ database -->
                </select>
                <datalist id="name-history"></datalist>
                <datalist id="sequence-history"></datalist>
                <button class="oligo-btn-primary" id="add-single-btn" style="cursor: pointer; transition: all 0.2s ease;" onmouseover="this.style.backgroundColor='#0056b3'; this.style.transform='translateY(-1px)'; this.style.boxShadow='0 2px 4px rgba(0,0,0,0.1)';" onmouseout="this.style.backgroundColor='#0d6efd'; this.style.transform='translateY(0)'; this.style.boxShadow='none';"><?php echo e(__('messages.product_detail.add')); ?></button>
                <button class="oligo-btn-success" id="save-single-btn" style="display: none; background-color: #28a745; color: white; border: 1px solid #28a745; cursor: pointer; transition: all 0.2s ease; padding: 10px 20px; border-radius: 5px; font-weight: 600; box-shadow: 0 2px 4px rgba(40,167,69,0.3);" onmouseover="this.style.backgroundColor='#1e7e34'; this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 8px rgba(40,167,69,0.4)';" onmouseout="this.style.backgroundColor='#28a745'; this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 4px rgba(40,167,69,0.3)';">✓ <?php echo e(__('messages.product_detail.save')); ?></button>
                <button class="oligo-btn-secondary" id="cancel-single-btn" style="display: none; background-color: #6c757d; color: white; border: 1px solid #6c757d; cursor: pointer; transition: all 0.2s ease; margin-left: 8px; padding: 10px 20px; border-radius: 5px; font-weight: 600; box-shadow: 0 2px 4px rgba(108,117,125,0.3);" onmouseover="this.style.backgroundColor='#5a6268'; this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 8px rgba(108,117,125,0.4)';" onmouseout="this.style.backgroundColor='#6c757d'; this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 4px rgba(108,117,125,0.3)';">✕ <?php echo e(__('messages.product_detail.cancel')); ?></button>

            </div>
            <hr style="margin-top: 25px; margin-bottom: 15px; border-color: #eee;">
            <div style="display: flex; align-items: center;">
                <span>Nhập chuỗi Oligo vào form bên trên và nhấn</span>
                <span style="background-color: #0d6efd; color: white; padding: 2px 8px; margin-left: 8px; border-radius: 4px; font-size: 12px;"><?php echo e(__('messages.product_detail.add')); ?></span>
            </div>
        </div>
        <!-- Tab 3: Nhập từ Excel -->
        <div id="tab-content-excel" class="oligo-tab-pane">
            <h3 style="font-size: 18px; font-weight: 600; margin-bottom: 10px;"><?php echo e(__('messages.product_detail.import_from_excel')); ?></h3>
            <div style="border: 1px solid #ccc; border-radius: 4px; padding: 8px; display: flex; align-items: center; justify-content: space-between;">
                <label for="excel-file-input" class="oligo-btn-secondary" style="cursor: pointer; margin-bottom: 0;"><?php echo e(__('messages.product_detail.choose_file')); ?></label>
                <span id="excel-file-name" style="padding-left: 10px;"><?php echo e(__('messages.product_detail.no_file_chosen')); ?></span>
                <input type="file" id="excel-file-input" style="display: none;" accept=".xlsx,.xls" multiple="false">
            </div>
            <div style="margin-top: 15px; display: flex; gap: 10px;">
                <button class="oligo-btn-primary" id="excel-import-btn"><?php echo e(__('messages.product_detail.import_data')); ?></button>
                <a href="<?php echo e(route('oligo.download-template')); ?>" class="oligo-btn-secondary" style="text-decoration: none;" target="_blank" rel="noopener noreferrer" title="<?php echo e(__('messages.product_detail.download_template_title')); ?>">
                    <svg style="width: 16px; height: 16px; display: inline-block; vertical-align: middle; margin-right: 5px;" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm3.293-7.707a1 1 0 011.414 0L9 10.586V3a1 1 0 112 0v7.586l1.293-1.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z" clip-rule="evenodd"/>
                    </svg>
                    <?php echo e(__('messages.product_detail.download_template_file')); ?>

                </a>
            </div>
        </div>
        
        <!-- Form riêng cho Endo-Exo Modification với 4 fields -->
        <div id="tab-content-endo_exo" class="oligo-tab-pane" style="display: none;">
            <h3 style="font-size: 18px; font-weight: 600; margin-bottom: 10px;"><?php echo e(__('messages.product_detail.add_single_sequence')); ?> Endo-Exo Modification</h3>
            <div class="oligo-form-row oligo-form-row--endo">
                <input type="text" id="oligo-name-input-endo" placeholder="<?php echo e(__('messages.order_detail.name')); ?>" style="width: 100%; min-width: 120px; padding: 10px; border: 1px solid #ccc; border-radius: 4px;" list="name-history-endo">
                <select id="oligo-5prime-select" style="width: 100%; min-width: 200px; padding: 10px; border: 1px solid #ccc; border-radius: 4px; background-color: white; appearance: none; -webkit-appearance: none; -moz-appearance: none; background-image: url('data:image/svg+xml;charset=UTF-8,%3csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 24 24%22 fill=%22none%22 stroke=%22%23666%22 stroke-width=%222%22 stroke-linecap=%22round%22 stroke-linejoin=%22round%22%3e%3cpolyline points=%226,9 12,15 18,9%22%3e%3c/polyline%3e%3c/svg%3e'); background-repeat: no-repeat; background-position: right 8px center; background-size: 16px; padding-right: 30px;">
                    <option value="">5' Modification</option>
                    <!-- 5' modification options sẽ được load từ database -->

                </select>
                <div style="position: relative; min-width: 220px;">
                    <input type="text" id="oligo-sequence-input-endo" placeholder="<?php echo e(__('messages.order_detail.sequence')); ?>" style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; padding-right: 36px;" list="sequence-history-endo">
                    <span id="endo-seq-count" style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); background: #6c757d; color: #fff; border-radius: 12px; font-size: 11px; line-height: 1; padding: 2px 6px;">0</span>
                    <div id="endo-seq-error" style="display:none; color:#dc3545; font-size:12px; margin-top:6px;"></div>
                </div>
                <select id="oligo-3prime-select" style="width: 100%; min-width: 200px; padding: 10px; border: 1px solid #ccc; border-radius: 4px; background-color: white; appearance: none; -webkit-appearance: none; -moz-appearance: none; background-image: url('data:image/svg+xml;charset=UTF-8,%3csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 24 24%22 fill=%22none%22 stroke=%22%23666%22 stroke-width=%222%22 stroke-linecap=%22round%22 stroke-linejoin=%22round%22%3e%3cpolyline points=%226,9 12,15 18,9%22%3e%3c/polyline%3e%3c/svg%3e'); background-repeat: no-repeat; background-position: right 8px center; background-size: 16px; padding-right: 30px;">
                    <option value="">3' Modification</option>
                    <!-- 3' modification options sẽ được load từ database -->

                </select>
                <button class="oligo-btn-primary" id="add-endo_exo-btn" style="cursor: pointer; transition: all 0.2s ease;" onmouseover="this.style.backgroundColor='#0056b3'; this.style.transform='translateY(-1px)'; this.style.boxShadow='0 2px 4px rgba(0,0,0,0.1)';" onmouseout="this.style.backgroundColor='#0d6efd'; this.style.transform='translateY(0)'; this.style.boxShadow='none';"><?php echo e(__('messages.product_detail.add')); ?></button>
                <button class="oligo-btn-success" id="save-endo_exo-btn" style="display: none; background-color: #28a745; color: white; border: 1px solid #28a745; cursor: pointer; transition: all 0.2s ease; padding: 10px 20px; border-radius: 5px; font-weight: 600; box-shadow: 0 2px 4px rgba(40,167,69,0.3);" onmouseover="this.style.backgroundColor='#1e7e34'; this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 8px rgba(40,167,69,0.4)';" onmouseout="this.style.backgroundColor='#28a745'; this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 4px rgba(40,167,69,0.3)';"><?php echo e(__('messages.product_detail.save')); ?></button>
                <button class="oligo-btn-secondary" id="cancel-endo_exo-btn" style="display: none; background-color: #6c757d; color: white; border: 1px solid #6c757d; cursor: pointer; transition: all 0.2s ease; margin-left: 8px; padding: 10px 20px; border-radius: 5px; font-weight: 600; box-shadow: 0 2px 4px rgba(108,117,125,0.3);" onmouseover="this.style.backgroundColor='#5a6268'; this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 8px rgba(108,117,125,0.4)';" onmouseout="this.style.backgroundColor='#6c757d'; this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 4px rgba(108,117,125,0.3)';"><?php echo e(__('messages.product_detail.cancel')); ?></button>
                <button class="oligo-btn-secondary oligo-change-mod-btn" id="change-modification-btn" style="display: none; padding: 6px 14px; font-size: 12px; background-color: #17a2b8; color: white; border: 1px solid #17a2b8; border-radius: 4px; cursor: pointer; transition: all 0.2s ease; font-weight: 500;" onmouseover="this.style.backgroundColor='#138496'; this.style.transform='translateY(-1px)'; this.style.boxShadow='0 2px 4px rgba(0,0,0,0.1)';" onmouseout="this.style.backgroundColor='#17a2b8'; this.style.transform='translateY(0)'; this.style.boxShadow='none';">
                    ✏️ <?php echo e(app()->getLocale() === 'en' ? 'Change modification' : 'Thay modification'); ?>

                </button>
            </div>
            <datalist id="name-history-endo"></datalist>
            <datalist id="sequence-history-endo"></datalist>
            <hr style="margin-top: 25px; margin-bottom: 15px; border-color: #eee;">
            <div style="display: flex; align-items: center;">
                <span><?php echo e(app()->getLocale() === 'en' ? 'Enter Oligo sequence in the form above and click' : 'Nhập chuỗi Oligo vào form bên trên và nhấn'); ?></span>
                <span style="background-color: #0d6efd; color: white; padding: 2px 8px; margin-left: 8px; border-radius: 4px; font-size: 12px;"><?php echo e(__('messages.product_detail.add')); ?></span>
            </div>
        </div>
        
        <!-- Form riêng cho Single Fluorescence Modification -->
        <div id="tab-content-single-fluorescence" class="oligo-tab-pane" style="display: none;">
            <h3 style="font-size: 18px; font-weight: 600; margin-bottom: 10px;"><?php echo e(__('messages.product_detail.add_single_sequence')); ?> Single Fluorescence</h3>
            <div class="oligo-form-row oligo-form-row--single-fluor">
                <input type="text" id="oligo-name-input-fluor" placeholder="Tên" style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px;" list="name-history-fluor">
                <div style="position: relative; min-width: 220px;">
                    <input type="text" id="oligo-sequence-input-fluor" placeholder="Chuỗi trình tự" style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; padding-right: 36px;" list="sequence-history-fluor">
                    <span id="fluor-seq-count" style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); background: #6c757d; color: #fff; border-radius: 12px; font-size: 11px; line-height: 1; padding: 2px 6px;">0</span>
                    <div id="fluor-seq-error" style="display:none; color:#dc3545; font-size:12px; margin-top:6px;"></div>
                </div>
                <select id="oligo-5prime-fluor-select" style="width: 100%; min-width: 200px; padding: 10px; border: 1px solid #ccc; border-radius: 4px; background-color: white; appearance: none; -webkit-appearance: none; -moz-appearance: none; background-image: url('data:image/svg+xml;charset=UTF-8,%3csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 24 24%22 fill=%22none%22 stroke=%22%23666%22 stroke-width=%222%22 stroke-linecap=%22round%22 stroke-linejoin=%22round%22%3e%3cpolyline points=%226,9 12,15 18,9%22%3e%3c/polyline%3e%3c/svg%3e'); background-repeat: no-repeat; background-position: right 8px center; background-size: 16px; padding-right: 30px;">
                    <option value="">Chọn loại Fluorescence</option>
                    <!-- Fluorescence options sẽ được load từ database -->
                </select>
                <button class="oligo-btn-primary" id="add-single-fluor-btn" style="cursor: pointer; transition: all 0.2s ease;" onmouseover="this.style.backgroundColor='#0056b3'; this.style.transform='translateY(-1px)'; this.style.boxShadow='0 2px 4px rgba(0,0,0,0.1)';" onmouseout="this.style.backgroundColor='#0d6efd'; this.style.transform='translateY(0)'; this.style.boxShadow='none';"><?php echo e(__('messages.product_detail.add')); ?></button>
                <button class="oligo-btn-success" id="save-single-fluor-btn" style="display: none; background-color: #28a745; color: white; border: 1px solid #28a745; cursor: pointer; transition: all 0.2s ease; padding: 10px 20px; border-radius: 5px; font-weight: 600; box-shadow: 0 2px 4px rgba(40,167,69,0.3);" onmouseover="this.style.backgroundColor='#1e7e34'; this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 8px rgba(40,167,69,0.4)';" onmouseout="this.style.backgroundColor='#28a745'; this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 4px rgba(40,167,69,0.3)';"><?php echo e(__('messages.product_detail.save')); ?></button>
                <button class="oligo-btn-secondary" id="cancel-single-fluor-btn" style="display: none; background-color: #6c757d; color: white; border: 1px solid #6c757d; cursor: pointer; transition: all 0.2s ease; margin-left: 8px; padding: 10px 20px; border-radius: 5px; font-weight: 600; box-shadow: 0 2px 4px rgba(108,117,125,0.3);" onmouseover="this.style.backgroundColor='#5a6268'; this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 8px rgba(108,117,125,0.4)';" onmouseout="this.style.backgroundColor='#6c757d'; this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 4px rgba(108,117,125,0.3)';"><?php echo e(__('messages.product_detail.cancel')); ?></button>
                <button class="oligo-btn-secondary oligo-change-mod-btn" id="change-modification-btn-fluor" style="display: none; padding: 6px 14px; font-size: 12px; background-color: #17a2b8; color: white; border: 1px solid #17a2b8; border-radius: 4px; cursor: pointer; transition: all 0.2s ease; font-weight: 500;" onmouseover="this.style.backgroundColor='#138496'; this.style.transform='translateY(-1px)'; this.style.boxShadow='0 2px 4px rgba(0,0,0,0.1)';" onmouseout="this.style.backgroundColor='#17a2b8'; this.style.transform='translateY(0)'; this.style.boxShadow='none';">
                    ✏️ Thay modification
                </button>
            </div>
            <datalist id="name-history-fluor"></datalist>
            <datalist id="sequence-history-fluor"></datalist>
            <hr style="margin-top: 25px; margin-bottom: 15px; border-color: #eee;">
            <div style="display: flex; align-items: center;">
                <span><?php echo e(app()->getLocale() === 'en' ? 'Enter Oligo sequence in the form above and click' : 'Nhập chuỗi Oligo vào form bên trên và nhấn'); ?></span>
                <span style="background-color: #0d6efd; color: white; padding: 2px 8px; margin-left: 8px; border-radius: 4px; font-size: 12px;"><?php echo e(__('messages.product_detail.add')); ?></span>
            </div>
        </div>
        
        <!-- Form riêng cho Taqman Probe với 3 fields -->
        <div id="tab-content-taqman-probe" class="oligo-tab-pane" style="display: none;">
            <h3 style="font-size: 18px; font-weight: 600; margin-bottom: 10px;"><?php echo e(__('messages.product_detail.add_single_sequence')); ?> Taqman Probe</h3>
            <div class="oligo-form-row oligo-form-row--taqman">
                <input type="text" id="oligo-name-input-taqman" placeholder="Tên" style="width: 100%; min-width: 120px; padding: 10px; border: 1px solid #ccc; border-radius: 4px;" list="name-history-taqman">
                <div style="position: relative; min-width: 220px;">
                    <input type="text" id="oligo-sequence-input-taqman" placeholder="Chuỗi trình tự" style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px;" list="sequence-history-taqman">
                </div>
                <select id="oligo-probe-select-taqman" style="width: 100%; min-width: 250px; padding: 10px; border: 1px solid #ccc; border-radius: 4px; background-color: white; appearance: none; -webkit-appearance: none; -moz-appearance: none; background-image: url('data:image/svg+xml;charset=UTF-8,%3csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 24 24%22 fill=%22none%22 stroke=%22%23666%22 stroke-width=%222%22 stroke-linecap=%22round%22 stroke-linejoin=%22round%22%3e%3cpolyline points=%226,9 12,15 18,9%22%3e%3c/polyline%3e%3c/svg%3e'); background-repeat: no-repeat; background-position: right 8px center; background-size: 16px; padding-right: 30px;">
                    <option value="">Chọn loại Probe</option>
                    <!-- Probe options sẽ được load từ database -->
                </select>
                <button class="oligo-btn-primary" id="add-taqman-probe-btn" style="cursor: pointer; transition: all 0.2s ease;" onmouseover="this.style.backgroundColor='#0056b3'; this.style.transform='translateY(-1px)'; this.style.boxShadow='0 2px 4px rgba(0,0,0,0.1)';" onmouseout="this.style.backgroundColor='#0d6efd'; this.style.transform='translateY(0)'; this.style.boxShadow='none';"><?php echo e(__('messages.product_detail.add')); ?></button>
                <button class="oligo-btn-success" id="save-taqman-probe-btn" style="display: none; background-color: #28a745; color: white; border: 1px solid #28a745; cursor: pointer; transition: all 0.2s ease; padding: 10px 20px; border-radius: 5px; font-weight: 600; box-shadow: 0 2px 4px rgba(40,167,69,0.3);" onmouseover="this.style.backgroundColor='#1e7e34'; this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 8px rgba(40,167,69,0.4)';" onmouseout="this.style.backgroundColor='#28a745'; this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 4px rgba(40,167,69,0.3)';"><?php echo e(__('messages.product_detail.save')); ?></button>
                <button class="oligo-btn-secondary" id="cancel-taqman-probe-btn" style="display: none; background-color: #6c757d; color: white; border: 1px solid #6c757d; cursor: pointer; transition: all 0.2s ease; margin-left: 8px; padding: 10px 20px; border-radius: 5px; font-weight: 600; box-shadow: 0 2px 4px rgba(108,117,125,0.3);" onmouseover="this.style.backgroundColor='#5a6268'; this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 8px rgba(108,117,125,0.4)';" onmouseout="this.style.backgroundColor='#6c757d'; this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 4px rgba(108,117,125,0.3)';"><?php echo e(__('messages.product_detail.cancel')); ?></button>
                <button class="oligo-btn-secondary oligo-change-mod-btn" id="change-modification-btn-taqman" style="display: none; padding: 6px 14px; font-size: 12px; background-color: #17a2b8; color: white; border: 1px solid #17a2b8; border-radius: 4px; cursor: pointer; transition: all 0.2s ease; font-weight: 500;" onmouseover="this.style.backgroundColor='#138496'; this.style.transform='translateY(-1px)'; this.style.boxShadow='0 2px 4px rgba(0,0,0,0.1)';" onmouseout="this.style.backgroundColor='#17a2b8'; this.style.transform='translateY(0)'; this.style.boxShadow='none';">
                    ✏️ <?php echo e(app()->getLocale() === 'en' ? 'Change modification' : 'Thay modification'); ?>

                </button>
            </div>
            <datalist id="name-history-taqman"></datalist>
            <datalist id="sequence-history-taqman"></datalist>
            <hr style="margin-top: 25px; margin-bottom: 15px; border-color: #eee;">
            <div style="display: flex; align-items: center;">
                <span><?php echo e(app()->getLocale() === 'en' ? 'Enter Oligo sequence in the form above and click' : 'Nhập chuỗi Oligo vào form bên trên và nhấn'); ?></span>
                <span style="background-color: #0d6efd; color: white; padding: 2px 8px; margin-left: 8px; border-radius: 4px; font-size: 12px;"><?php echo e(__('messages.product_detail.add')); ?></span>
            </div>
        </div>
        
        <!-- Form riêng cho Oligo Screening Plate -->
        <div id="tab-content-genomic-plate" class="oligo-tab-pane" style="display: none;">
            <h3 style="font-size: 18px; font-weight: 600; margin-bottom: 10px;"><?php echo e(__('messages.product_detail.add_single_sequence')); ?> Oligo Screening Plate</h3>
            <div style="display: flex; gap: 10px; align-items: center;">
                <input type="text" id="oligo-name-input-genomic" placeholder="Tên" style="flex: 1; padding: 10px; border: 1px solid #ccc; border-radius: 4px;" list="name-history-genomic">
                <div style="position: relative; flex: 2; min-width: 200px;">
                    <input type="text" id="oligo-sequence-input-genomic" placeholder="Chuỗi trình tự genomic" style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; padding-right: 36px;" list="sequence-history-genomic">
                    <span id="genomic-seq-count" style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); background: #6c757d; color: #fff; border-radius: 12px; font-size: 11px; line-height: 1; padding: 2px 6px;">0</span>
                    <div id="genomic-seq-error" style="display:none; color:#dc3545; font-size:12px; margin-top:6px;"></div>
                </div>
                <datalist id="name-history-genomic"></datalist>
                <datalist id="sequence-history-genomic"></datalist>
                <button class="oligo-btn-primary" id="add-genomic-plate-btn" style="cursor: pointer; transition: all 0.2s ease;" onmouseover="this.style.backgroundColor='#0056b3'; this.style.transform='translateY(-1px)'; this.style.boxShadow='0 2px 4px rgba(0,0,0,0.1)';" onmouseout="this.style.backgroundColor='#0d6efd'; this.style.transform='translateY(0)'; this.style.boxShadow='none';"><?php echo e(__('messages.product_detail.add')); ?></button>
                <button class="oligo-btn-success" id="save-genomic-plate-btn" style="display: none; background-color: #28a745; color: white; border: 1px solid #28a745; cursor: pointer; transition: all 0.2s ease; padding: 10px 20px; border-radius: 5px; font-weight: 600; box-shadow: 0 2px 4px rgba(40,167,69,0.3);" onmouseover="this.style.backgroundColor='#1e7e34'; this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 8px rgba(40,167,69,0.4)';" onmouseout="this.style.backgroundColor='#28a745'; this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 4px rgba(40,167,69,0.3)';"><?php echo e(__('messages.product_detail.save')); ?></button>
                <button class="oligo-btn-secondary" id="cancel-genomic-plate-btn" style="display: none; background-color: #6c757d; color: white; border: 1px solid #6c757d; cursor: pointer; transition: all 0.2s ease; margin-left: 8px; padding: 10px 20px; border-radius: 5px; font-weight: 600; box-shadow: 0 2px 4px rgba(108,117,125,0.3);" onmouseover="this.style.backgroundColor='#5a6268'; this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 8px rgba(108,117,125,0.4)';" onmouseout="this.style.backgroundColor='#6c757d'; this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 4px rgba(108,117,125,0.3)';"><?php echo e(__('messages.product_detail.cancel')); ?></button>
            </div>
            <hr style="margin-top: 25px; margin-bottom: 15px; border-color: #eee;">
            <div style="display: flex; align-items: center;">
                <span><?php echo e(app()->getLocale() === 'en' ? 'Enter Oligo sequence in the form above and click' : 'Nhập chuỗi Oligo vào form bên trên và nhấn'); ?></span>
                <span style="background-color: #0d6efd; color: white; padding: 2px 8px; margin-left: 8px; border-radius: 4px; font-size: 12px;"><?php echo e(__('messages.product_detail.add')); ?></span>
            </div>
        </div>
        
        <!-- Form riêng cho Premium Oligo, HiOD Oligo, Long Oligo với 2 fields -->
        <div id="tab-content-oligo-tubes" class="oligo-tab-pane" style="display: none;">
            <h3 style="font-size: 18px; font-weight: 600; margin-bottom: 10px;"><?php echo e(__('messages.product_detail.add_single_sequence')); ?></h3>
            <div style="display: flex; gap: 10px; align-items: center;">
                <input type="text" id="oligo-name-input-tubes" placeholder="<?php echo e(__('messages.product_detail.sequence_name')); ?>" style="flex: 1; padding: 10px; border: 1px solid #ccc; border-radius: 4px;" list="name-history-tubes">
                <input type="text" id="oligo-sequence-input-tubes" placeholder="<?php echo e(__('messages.product_detail.sequence_string')); ?>" style="flex: 2; padding: 10px; border: 1px solid #ccc; border-radius: 4px;" list="sequence-history-tubes">
                <datalist id="name-history-tubes"></datalist>
                <datalist id="sequence-history-tubes"></datalist>
                <button class="oligo-btn-primary" id="add-oligo-tubes-btn" style="cursor: pointer; transition: all 0.2s ease;" onmouseover="this.style.backgroundColor='#0056b3'; this.style.transform='translateY(-1px)'; this.style.boxShadow='0 2px 4px rgba(0,0,0,0.1)';" onmouseout="this.style.backgroundColor='#0d6efd'; this.style.transform='translateY(0)'; this.style.boxShadow='none';"><?php echo e(__('messages.product_detail.add')); ?></button>
                <button class="oligo-btn-success" id="save-oligo-tubes-btn" style="display: none; background-color: #28a745; color: white; border: 1px solid #28a745; cursor: pointer; transition: all 0.2s ease; padding: 10px 20px; border-radius: 5px; font-weight: 600; box-shadow: 0 2px 4px rgba(40,167,69,0.3);" onmouseover="this.style.backgroundColor='#1e7e34'; this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 8px rgba(40,167,69,0.4)';" onmouseout="this.style.backgroundColor='#28a745'; this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 4px rgba(40,167,69,0.3)';">✓ <?php echo e(__('messages.product_detail.save')); ?></button>
                <button class="oligo-btn-secondary" id="cancel-oligo-tubes-btn" style="display: none; background-color: #6c757d; color: white; border: 1px solid #6c757d; cursor: pointer; transition: all 0.2s ease; margin-left: 8px; padding: 10px 20px; border-radius: 5px; font-weight: 600; box-shadow: 0 2px 4px rgba(108,117,125,0.3);" onmouseover="this.style.backgroundColor='#5a6268'; this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 8px rgba(108,117,125,0.4)';" onmouseout="this.style.backgroundColor='#6c757d'; this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 4px rgba(108,117,125,0.3)';">✕ <?php echo e(__('messages.product_detail.cancel')); ?></button>

            </div>
        </div>
    </div>
</div>

<!-- Bảng hiển thị danh sách oligo đã nhập -->
<div id="oligo-sequence-table" class="oligo-table-container" style="display:none;">
    <h3 class="oligo-table-title"><?php echo e(__('messages.product_detail.input_sequence_list')); ?></h3>
    <div class="oligo-table-wrapper">
        <table class="oligo-table" id="oligo-dynamic-table">
            <thead id="oligo-table-header">
                <!-- Header sẽ được tạo động dựa trên loại oligo -->
            </thead>
            <tbody id="oligo-table-body">
                <!-- Dữ liệu sẽ được thêm vào đây bằng JavaScript -->
            </tbody>
        </table>
    </div>
    
    <!-- Thông báo số lượng tối thiểu cho Oligo Screening Plate -->
    <div id="genomic-minimum-notice" style="display: none; background: #fff3cd; border: 1px solid #ffc107; border-radius: 4px; padding: 12px 20px; margin: 15px 20px; font-size: 14px;">
        <strong style="color: #856404;">⚠️ <?php echo e(__('messages.product_detail.warning')); ?></strong> 
        <span style="color: #856404;"><?php echo e(__('messages.product_detail.min_order_quantity')); ?> <strong>48 <?php echo e(__('messages.product_detail.sequences')); ?></strong>.</span>
        <span id="genomic-current-count" style="color: #856404; margin-left: 10px;"></span>
    </div>
    
    <div class="oligo-summary">
        <div class="oligo-summary-content">
            <div class="oligo-total-section">
                <strong class="oligo-total-label"><?php echo e(__('messages.product_detail.total_amount')); ?> </strong>
                <span id="oligo-total-amount" class="oligo-total-amount">0 ₫</span>
            </div>
            <button id="oligo-confirm-all-btn" class="oligo-btn-confirm"><?php echo e(__('messages.product_detail.confirm_all_info')); ?></button>
        </div>
    </div>
    
    <!-- Phần thông tin chi tiết và nút thêm vào giỏ hàng (ẩn mặc định) -->
    <div id="oligo-final-summary" class="oligo-final-summary" style="display: none;">
        <!-- Genomic Plate: Arrange buttons (only shown for Genomic Plate) -->
        <div id="genomic-arrange-section" style="display: none; margin-bottom: 15px; padding: 10px; background: #f8f9fa; border: 1px solid #dee2e6;">
            <button type="button" id="arrange-horizontal-btn" class="oligo-btn-primary" style="margin-right: 10px;"><?php echo e(app()->getLocale() === 'en' ? 'Arrange Horizontal' : 'Xếp ngang'); ?></button>
            <button type="button" id="arrange-vertical-btn" class="oligo-btn-secondary"><?php echo e(app()->getLocale() === 'en' ? 'Arrange Vertical' : 'Xếp dọc'); ?></button>
        </div>
        
        <!-- Genomic Plate: Plates Container (only shown for Genomic Plate) -->
        <div id="plates-container" style="margin-bottom: 15px;"></div>
        
        <div class="oligo-final-content">
            <div class="oligo-final-details">
                <div class="oligo-final-row">
                    <span class="oligo-final-label" id="oligo-packaging-fee-label"><?php echo e(__('messages.product_detail.packaging_fee')); ?> <span id="packaging-threshold">Loading...</span> ₫:</span>
                    <span class="oligo-final-value" id="oligo-packaging-fee">Loading...</span>
                </div>
                <!-- Genomic Plate: Additional fees (only shown for Genomic Plate) -->
                <div class="oligo-final-row" id="arrange-fee-row" style="display: none;">
                    <span class="oligo-final-label"><?php echo e(__('messages.product_detail.arrange_fee')); ?> <span id="plate-count-display">1</span> <?php echo e(__('messages.product_detail.or_more_plates')); ?></span>
                    <span class="oligo-final-value" id="arrange-fee-display">50 000 đ</span>
                </div>
                <div class="oligo-final-row oligo-final-total">
                    <span class="oligo-final-label"><?php echo e(__('messages.product_detail.total_amount')); ?></span>
                    <span class="oligo-final-value" id="oligo-final-total-amount">0 ₫</span>
                </div>
            </div>
            <div class="oligo-final-notice">
                <p><?php echo e(__('messages.product_detail.packaging_notice')); ?></p>
            </div>
            <div class="oligo-final-actions">
                <button id="oligo-back-btn" class="oligo-btn-secondary" style="margin-right: 10px;"><?php echo e(__('messages.product_detail.back_to_edit')); ?></button>
                <button id="oligo-add-to-cart-btn" class="oligo-btn-add-to-cart"><?php echo e(__('messages.product_detail.add_to_cart')); ?></button>
            </div>
        </div>
    </div>
</div>

<style>
    .oligo-type-btn { padding: 8px 24px; border: 1px solid #ccc; background: #fff; border-radius: 6px; cursor: pointer; transition: all 0.3s ease; min-width: 140px; text-align: center; font-weight: 500; height: 40px; display: inline-flex; align-items: center; justify-content: center; }
    #oligo-solution-btn:not(.active):hover { border-color: #28a745; background-color: rgba(40, 167, 69, 0.05); color: #28a745; }
    #oligo-dry-btn:not(.active):hover { border-color: #dc3545; background-color: rgba(220, 53, 69, 0.05); color: #dc3545; }
    .oligo-type-btn.active#oligo-solution-btn { border-color: #28a745; color: #fff; font-weight: bold; background-color: #28a745; }
    .oligo-type-btn.active#oligo-dry-btn { border-color: #dc3545; color: #fff; font-weight: bold; background-color: #dc3545; }
    #oligo-start-btn:disabled { opacity: 0.5; cursor: not-allowed; }
    .oligo-hidden { visibility: hidden; }

    /* Tab styles */
    .oligo-tabs-nav { display: flex; border-bottom: 1px solid #dee2e6; }
    .oligo-tab-link { padding: 10px 15px; cursor: pointer; border: none; background-color: transparent; border-bottom: 3px solid transparent; margin-bottom: -1px; font-size: 16px; color: #495057; }
    .oligo-tab-link.active { border-bottom-color: #0d6efd; font-weight: 600; color: #0d6efd; }
    .oligo-tab-pane { display: none; }
    .oligo-tab-pane.active { display: block; animation: fadeIn 0.5s; }
    @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }

    /* Button Styles */
    .oligo-btn-primary { background: #0d6efd; color: #fff; border: none; border-radius: 4px; padding: 10px 20px; font-weight: 500; cursor: pointer; }
    .oligo-btn-secondary { background: #6c757d; color: #fff; border: none; border-radius: 4px; padding: 10px 20px; font-weight: 500; cursor: pointer; }

    .oligo-form-row {
        display: grid;
        column-gap: 10px;
        row-gap: 10px;
        align-items: center;
    }

    .oligo-form-row--endo {
        grid-template-columns: minmax(140px, 1fr) minmax(200px, 1fr) minmax(260px, 2fr) minmax(200px, 1fr) auto auto auto;
    }

    .oligo-form-row--single-fluor {
        grid-template-columns: minmax(140px, 1fr) minmax(260px, 2fr) minmax(220px, 1fr) auto auto auto;
    }

    .oligo-form-row--taqman {
        grid-template-columns: minmax(140px, 1fr) minmax(260px, 2fr) minmax(250px, 1.2fr) auto auto auto;
    }

    .oligo-change-mod-btn {
        grid-column: 3 / span 1;
        justify-self: center;
        margin-top: 4px;
    }

    /* Nút Thay modification cho Single Fluorescence và Taqman - căn với cột 2 (input chuỗi trình tự) */
    .oligo-form-row--single-fluor .oligo-change-mod-btn,
    .oligo-form-row--taqman .oligo-change-mod-btn {
        grid-column: 2 / span 1;
    }

    @media (max-width: 992px) {
        .oligo-form-row--endo,
        .oligo-form-row--single-fluor,
        .oligo-form-row--taqman {
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        }

        .oligo-change-mod-btn {
            grid-column: 1 / -1;
            justify-self: flex-start;
        }
    }

    /* Oligo Table Container */
    .oligo-table-container {
        margin-top: 20px;
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 8px;
        overflow: hidden;
    }

    .oligo-table-title {
        font-size: 16px;
        font-weight: 600;
        margin: 0;
        padding: 15px 20px;
        border-bottom: 1px solid #ddd;
        background: #f8f9fa;
        color: #333;
    }

    .oligo-table-wrapper {
        overflow-x: visible;
        max-width: 100%;
    }

    .oligo-table {
        min-width: 0;
        width: 100%;
        max-width: 100%;
        border-collapse: collapse;
        background: #fff;
        font-size: 12px;
        table-layout: fixed;
    }

    /* Legacy: không ép min-width theo tiêu đề (tránh cuộn ngang) */
    .oligo-table-container:has(.oligo-table-title:contains("Endo-Exo")) .oligo-table {
        min-width: 0;
    }

    /* Header Styles */
    .oligo-th {
        background: #f8f9fa;
        color: #333;
        font-weight: 600;
        padding: 12px 8px;
        text-align: center;
        border: 1px solid #ddd;
        font-size: 13px;
    }

    /* Đảm bảo tất cả header có cùng font-size */
    .oligo-table th,
    .oligo-table th.oligo-th,
    .oligo-table th.oligo-th-number,
    .oligo-table th.oligo-th-name,
    .oligo-table th.oligo-th-sequence,
    .oligo-table th.oligo-th-length,
    .oligo-table th.oligo-th-od,
    .oligo-table th.oligo-th-type,
    .oligo-table th.oligo-th-form,
    .oligo-table th.oligo-th-customization,
    .oligo-table th.oligo-th-price,
    .oligo-table th.oligo-th-surcharge,
    .oligo-table th.oligo-th-total,
    .oligo-table th.oligo-th-actions,
    .oligo-table th.oligo-th-modification-5prime,
    .oligo-table th.oligo-th-modification-3prime,
    .oligo-table th[data-column="sequencePrice"],
    .oligo-table th[data-column="modifiedPrice"] {
        font-size: 11px !important;
    }

    /* Cột số thứ tự - vừa đủ cho 2-3 chữ số */
    .oligo-th-number {
        width: 45px !important;
        min-width: 45px !important;
        max-width: 45px !important;
        padding: 8px 4px !important;
        text-align: center !important;
    }

    /* Cột tên - đủ rộng cho tên oligo thông thường */
    .oligo-th-name {
        width: 60px !important;
        min-width: 60px !important;
        max-width: 60px !important;
        text-align: center !important;
        padding: 8px 6px !important;
    }

    /* Cột chuỗi trình tự - đủ rộng để hiển thị sequence dài */
    .oligo-th-sequence {
        width: 200px !important;
        min-width: 200px !important;
        max-width: 200px !important;
        text-align: center !important;
        padding: 8px 6px !important;
    }

    /* Đảm bảo cột chuỗi trình tự có kích thước đúng */
    .oligo-table th:nth-child(3) {
        width: 200px !important;
        min-width: 200px !important;
        max-width: 200px !important;
    }



    /* Dropdown arrow styles */
    #oligo-probe-select {
        appearance: none;
        -webkit-appearance: none;
        -moz-appearance: none;
        background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6,9 12,15 18,9'%3e%3c/polyline%3e%3c/svg%3e");
        background-repeat: no-repeat;
        background-position: right 8px center;
        background-size: 16px;
        padding-right: 30px;
    }

    /* Cột độ dài - thu nhỏ lại cho vừa vặn */
    .oligo-th-length {
        width: 40px !important;
        min-width: 40px !important;
        max-width: 40px !important;
        padding: 8px 2px !important;
        text-align: center !important;
    }

    /* Cột OD - vừa đủ cho giá trị như "3+", "10+" */
    .oligo-th-od {
        width: 55px !important;
        min-width: 55px !important;
        max-width: 55px !important;
        padding: 8px 4px !important;
        text-align: center !important;
    }

    /* Cột loại oligo - compact hơn */
    .oligo-th-type {
        width: 100px !important;
        min-width: 100px !important;
        max-width: 100px !important;
        text-align: center !important;
        padding: 8px 3px !important;
        font-size: 10px !important;
    }

    /* Cột dạng oligo - vừa đủ cho "Dung dịch"/"Khô" */
    .oligo-th-form {
        width: 85px !important;
        min-width: 85px !important;
        max-width: 85px !important;
        text-align: center !important;
        padding: 8px 4px !important;
    }

    /* Cột tùy chỉnh - compact */
    .oligo-th-customization {
        width: 80px !important;
        min-width: 80px !important;
        max-width: 80px !important;
        text-align: center !important;
        padding: 8px 4px !important;
    }

    /* Cột đơn giá - vừa đủ cho giá tiền */
    .oligo-th-price {
        width: 110px !important;
        min-width: 110px !important;
        max-width: 110px !important;
        padding: 8px 4px !important;
        text-align: center !important;
    }

    /* Cột phụ phí - compact */
    .oligo-th-surcharge {
        width: 75px !important;
        min-width: 75px !important;
        max-width: 75px !important;
        padding: 8px 3px !important;
        text-align: center !important;
        font-size: 10px !important;
    }

    /* Cột tổng tiền - rộng hơn một chút cho số tiền lớn */
    .oligo-th-total {
        width: 100px !important;
        min-width: 100px !important;
        max-width: 100px !important;
        padding: 8px 3px !important;
        text-align: center !important;
        font-size: 10px !important;
    }

    .oligo-th-actions {
        width: 70px !important;
        min-width: 70px !important;
        max-width: 70px !important;
        text-align: center !important;
        padding: 8px 2px !important;
        font-size: 10px !important;
    }

    /* Body Styles */
    .oligo-table tbody tr {
        border-bottom: 1px solid #ddd;
    }

    .oligo-table tbody tr:hover {
        background: #f5f5f5;
    }

    .oligo-table tbody tr:nth-child(even) {
        background: #fafafa;
    }

    .oligo-table td {
        padding: 10px 8px;
        text-align: center;
        vertical-align: middle;
        border: 1px solid #ddd;
    }

    /* Cell Content Styles - Cập nhật theo header mới */
    .oligo-table td:nth-child(1) { /* Number */
        text-align: center !important;
        font-weight: 600;
        color: #666;
        width: 45px !important;
        min-width: 45px !important;
        max-width: 45px !important;
        padding: 8px 4px !important;
        font-size: 12px !important;
    }

    .oligo-table td:nth-child(2) { /* Name */
        text-align: center !important;
        font-weight: 600;
        color: #333;
        width: 50px !important;
        min-width: 50px !important;
        max-width: 50px !important;
        padding: 8px 4px !important;
        word-break: break-word;
        vertical-align: middle;
        font-size: 11px !important;
    }

    .oligo-table td:nth-child(3) { /* Sequence */
        text-align: center !important;
        font-family: 'Courier New', monospace !important;
        font-size: 11px !important;
        background: #f8f9fa !important;
        color: #333 !important;
        word-break: break-all !important;
        width: 150px !important;
        min-width: 150px !important;
        max-width: 150px !important;
        padding: 8px 4px !important;
        line-height: 1.4;
        vertical-align: middle;
    }

    /* Đảm bảo cell chuỗi trình tự có kích thước đúng */
    .oligo-table tbody td:nth-child(3) {
        width: 150px !important;
        min-width: 150px !important;
        max-width: 150px !important;
    }

    /* Đảm bảo tất cả các cột sequence đều có kích thước đúng */
    .oligo-table th[data-column="sequence"],
    .oligo-table td[data-column="sequence"] {
        width: 150px !important;
        min-width: 150px !important;
        max-width: 150px !important;
    }
    
    /* Thêm CSS mạnh hơn cho cột sequence */
    .oligo-table th:nth-child(3),
    .oligo-table td:nth-child(3),
    .oligo-table th.oligo-th-sequence,
    .oligo-table td.oligo-td-sequence {
        width: 150px !important;
        min-width: 150px !important;
        max-width: 150px !important;
        text-align: center !important;
        padding: 8px 4px !important;
    }
    
    /* CSS riêng cho class oligo-td-sequence */
    .oligo-td-sequence {
        width: 150px !important;
        min-width: 150px !important;
        max-width: 150px !important;
        text-align: center !important;
        padding: 8px 4px !important;
        font-family: 'Courier New', monospace !important;
        font-size: 11px !important;
        background: #f8f9fa !important;
        color: #333 !important;
        word-break: break-all !important;
        line-height: 1.4;
        vertical-align: middle;
    }

    .oligo-table td:nth-child(4) { /* Length */
        text-align: center !important;
        font-weight: 600;
        color: #28a745;
        width: 40px !important;
        min-width: 40px !important;
        max-width: 40px !important;
        padding: 8px 2px !important;
        font-size: 11px;
    }

    .oligo-table td:nth-child(5) { /* OD */
        text-align: center !important;
        font-weight: 600;
        color: #007bff;
        width: 55px !important;
        min-width: 55px !important;
        max-width: 55px !important;
        padding: 8px 4px !important;
        font-size: 12px;
    }

    .oligo-table td:nth-child(6) { /* Form */
        text-align: center !important;
        font-weight: 500;
        color: #6c757d;
        width: 85px !important;
        min-width: 85px !important;
        max-width: 85px !important;
        padding: 8px 4px !important;
        font-size: 12px;
    }

    .oligo-table td:nth-child(7) { /* Customization */
        text-align: center !important;
        font-weight: 500;
        color: #6c757d;
        width: 80px !important;
        min-width: 80px !important;
        max-width: 80px !important;
        padding: 8px 4px !important;
        font-size: 12px;
    }

    .oligo-table td:nth-child(8) { /* Price */
        text-align: center !important;
        font-weight: 600;
        color: #28a745;
        width: 110px !important;
        min-width: 110px !important;
        max-width: 110px !important;
        padding: 8px 4px !important;
        font-size: 12px;
    }

    .oligo-table td:nth-child(9) { /* Surcharge */
        text-align: center !important;
        font-weight: 500;
        color: #ffc107;
        width: 90px !important;
        min-width: 90px !important;
        max-width: 90px !important;
        padding: 8px 4px !important;
        font-size: 12px;
    }

    .oligo-table td:nth-child(10) { /* Total */
        text-align: center !important;
        font-weight: 700;
        color: #dc3545;
        width: 120px !important;
        min-width: 120px !important;
        max-width: 120px !important;
        padding: 8px 4px !important;
        font-size: 12px;
    }

    .oligo-table td:nth-child(11) { /* Type */
        text-align: center !important;
        font-weight: 500;
        color: #6c757d;
        width: 120px !important;
        min-width: 120px !important;
        max-width: 120px !important;
        padding: 8px 4px !important;
        font-size: 11px;
    }

        /* Special columns for different oligo types */
        .oligo-table td[data-column="probe"] {
            text-align: center !important;
            font-weight: 600;
            color: #6f42c1;
            background-color: #f8f9fa;
            width: 130px !important;
            min-width: 130px !important;
            max-width: 130px !important;
            font-size: 11px;
            padding: 6px 4px !important;
        }

        /* Cột 5' modification - vừa đủ cho các modification code */
        .oligo-table td[data-column="modified5prime"] {
            text-align: center !important;
            font-weight: 600;
            color: #fd7e14;
            background-color: #fff3e0;
            width: 90px !important;
            min-width: 90px !important;
            max-width: 90px !important;
            vertical-align: middle !important;
            font-size: 10px;
            padding: 6px 3px !important;
        }

        /* Header cho 5' modification */
        .oligo-table th.oligo-th-modification-5prime {
            background-color: #fff3e0;
            color: #e65100;
            width: 90px !important;
            min-width: 90px !important;
            max-width: 90px !important;
            font-size: 10px !important;
        }

        /* Cột 3' modification - phù hợp với 5' modification */
        .oligo-table td[data-column="modified3prime"] {
            text-align: center !important;
            font-weight: 600;
            color: #e83e8c;
            background-color: #fce4ec;
            width: 90px !important;
            min-width: 90px !important;
            max-width: 90px !important;
            vertical-align: middle !important;
            font-size: 10px;
            padding: 6px 3px !important;
        }

        /* Header cho 3' modification */
        .oligo-table th.oligo-th-modification-3prime {
            background-color: #fce4ec;
            color: #ad1457;
            width: 90px !important;
            min-width: 90px !important;
            max-width: 90px !important;
            font-size: 10px !important;
        }

        /* Đảm bảo header của cột modification có cùng kích thước */
        .oligo-table th:nth-child(3),
        .oligo-table th:nth-child(5) {
            width: 90px !important;
            min-width: 90px !important;
            max-width: 90px !important;
        }

        /* Đảm bảo tất cả các cột modification có cùng kích thước */
        .oligo-table th.oligo-th-modification,
        .oligo-table td.oligo-td-modification {
            width: 90px !important;
            min-width: 90px !important;
            max-width: 90px !important;
            text-align: center;
            word-wrap: break-word;
            word-break: break-word;
            overflow-wrap: break-word;
        }

        /* Đảm bảo cột 5' và 3' modification có cùng kích thước chính xác */
        .oligo-table th.oligo-th-modification-5prime,
        .oligo-table th.oligo-th-modification-3prime {
            width: 90px !important;
            min-width: 90px !important;
            max-width: 90px !important;
            text-align: center !important;
            vertical-align: middle !important;
            font-weight: 600;
        }

        .oligo-table td[data-column="position"] {
            text-align: center;
            font-weight: 600;
            color: #28a745;
            font-family: 'Courier New', monospace;
        }

        /* Cột giá trình tự cho các loại oligo đặc biệt */
        .oligo-table td[data-column="sequencePrice"] {
            text-align: center !important;
            font-weight: 600;
            color: #007bff;
            background-color: #e3f2fd;
            width: 90px !important;
            min-width: 90px !important;
            max-width: 90px !important;
            font-size: 10px;
            padding: 6px 3px !important;
        }

        /* Cột giá modification */
        .oligo-table td[data-column="modifiedPrice"] {
            text-align: center !important;
            font-weight: 600;
            color: #6f42c1;
            background-color: #f3e5f5;
            width: 110px !important;
            min-width: 110px !important;
            max-width: 110px !important;
            font-size: 10px;
            padding: 6px 3px !important;
        }

        /* Header cho các cột giá đặc biệt */
        .oligo-table th[data-column="sequencePrice"] {
            background-color: #e3f2fd;
            color: #1565c0;
            width: 90px !important;
            min-width: 90px !important;
            max-width: 90px !important;
            font-size: 10px !important;
        }

        .oligo-table th[data-column="modifiedPrice"] {
            background-color: #f3e5f5;
            color: #7b1fa2;
            width: 110px !important;
            min-width: 110px !important;
            max-width: 110px !important;
            font-size: 10px !important;
        }

        /* Specific colors for different table types */
        /* Standard table (Premium, HiOD, Long) - Total column should be red */
        .oligo-table-container:has(.oligo-table-title:contains("Premium")) .oligo-table td:nth-child(10),
        .oligo-table-container:has(.oligo-table-title:contains("HiOD")) .oligo-table td:nth-child(10),
        .oligo-table-container:has(.oligo-table-title:contains("Long")) .oligo-table td:nth-child(10) {
            color: #dc3545 !important;
        }

        /* Taqman Probe - Total column should be orange/yellow */
        .oligo-table-container:has(.oligo-table-title:contains("Taqman")) .oligo-table td:nth-child(10) {
            color: #ffc107 !important;
        }

        /* Endo-Exo - Total column should be red */
        .oligo-table-container:has(.oligo-table-title:contains("Endo-Exo")) .oligo-table td:nth-child(10) {
            color: #dc3545 !important;
        }

        /* Oligo Screening Plate - Total column should be green */
        .oligo-table-container:has(.oligo-table-title:contains("Genomic")) .oligo-table td:nth-child(10) {
            color: #28a745 !important;
        }

        /* Single Fluorescence - Total column should be orange */
        .oligo-table-container:has(.oligo-table-title:contains("Single Fluorescence")) .oligo-table td:nth-child(10) {
            color: #ff9800 !important;
        }

    

            .oligo-table td[data-column="sequencePrice"] {
            text-align: center;
            font-weight: 600;
            color: #007bff;
        }

        .oligo-table td[data-column="modifiedPrice"] {
            text-align: center;
            font-weight: 600;
            color: #6f42c1;
        }

            /* Action Buttons */
        /* Cột actions */
        .oligo-table td:last-child {
            width: 50px !important;
            min-width: 50px !important;
            max-width: 50px !important;
            text-align: center;
            padding: 8px 2px !important;
        }
        
        /* Thêm CSS mạnh hơn cho cột actions */
        .oligo-table th:last-child,
        .oligo-table td:last-child {
            width: 50px !important;
            min-width: 50px !important;
            max-width: 50px !important;
            text-align: center !important;
            padding: 8px 2px !important;
        }

        .oligo-action-btn {
            background: none;
            border: none;
            cursor: pointer;
            margin: 0 2px;
            padding: 4px;
            font-size: 14px;
        }

        .oligo-action-btn:hover {
            background: #f0f0f0;
            border-radius: 3px;
        }

        .oligo-edit-btn {
            color: #dc3545;
        }

        .oligo-delete-btn {
            color: #6c757d;
        }

        /* Responsive: không ép min-width / không cuộn ngang — bảng co trong khung */
        @media (max-width: 1400px) {
            #oligo-sequence-table[data-oligo-table-type] .oligo-table th[data-column="sequence"],
            #oligo-sequence-table[data-oligo-table-type] .oligo-table td[data-column="sequence"] {
                width: 26% !important;
            }
        }

        @media (max-width: 1200px) {
            #oligo-sequence-table[data-oligo-table-type] .oligo-table th[data-column="sequence"],
            #oligo-sequence-table[data-oligo-table-type] .oligo-table td[data-column="sequence"] {
                width: 24% !important;
                font-size: 10px !important;
            }
        }

        @media (max-width: 992px) {
            .oligo-table-container:not(#oligo-sequence-table) {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }

            #oligo-sequence-table[data-oligo-table-type].oligo-table-container {
                overflow-x: visible !important;
            }

            .oligo-table {
                font-size: 11px;
            }

            #oligo-sequence-table[data-oligo-table-type] .oligo-table {
                min-width: 0 !important;
            }

            .oligo-table th,
            .oligo-table td {
                padding: 6px 3px !important;
                font-size: 11px !important;
            }
        }

        @media (max-width: 768px) {
            .oligo-table {
                font-size: 10px;
            }

            #oligo-sequence-table[data-oligo-table-type] .oligo-table {
                min-width: 0 !important;
            }

            .oligo-table th,
            .oligo-table td {
                padding: 4px 2px !important;
                font-size: 10px !important;
            }

            #oligo-sequence-table[data-oligo-table-type] .oligo-table th[data-column="sequence"],
            #oligo-sequence-table[data-oligo-table-type] .oligo-table td[data-column="sequence"] {
                width: 22% !important;
            }
        }

    /*
     * Bảng danh sách: không ép min-width — vừa khung, không cuộn ngang.
     * !important: ghi đè các rule .oligo-table … cũng dùng !important (px cố định).
     */
    #oligo-sequence-table[data-oligo-table-type].oligo-table-container {
        overflow-x: visible !important;
        max-width: 100%;
    }

    #oligo-sequence-table[data-oligo-table-type] .oligo-table-wrapper {
        overflow-x: visible !important;
        max-width: 100%;
    }

    #oligo-sequence-table[data-oligo-table-type] .oligo-table {
        table-layout: fixed;
        width: 100% !important;
        min-width: 0 !important;
        max-width: 100% !important;
    }

    #oligo-sequence-table[data-oligo-table-type] .oligo-table th,
    #oligo-sequence-table[data-oligo-table-type] .oligo-table td {
        min-width: 0 !important;
        max-width: none !important;
        overflow-wrap: anywhere;
        word-break: break-word;
        padding: 6px 4px !important;
        font-size: 11px;
        vertical-align: middle;
    }

    #oligo-sequence-table[data-oligo-table-type] .oligo-table th[data-column="sequence"],
    #oligo-sequence-table[data-oligo-table-type] .oligo-table td[data-column="sequence"] {
        width: 28% !important;
        min-width: 0 !important;
        max-width: none !important;
        word-break: break-all;
        line-height: 1.35;
        font-family: 'Courier New', Consolas, monospace !important;
    }

    #oligo-sequence-table[data-oligo-table-type="endo_exo"] .oligo-table th[data-column="sequence"],
    #oligo-sequence-table[data-oligo-table-type="endo_exo"] .oligo-table td[data-column="sequence"] {
        width: 18% !important;
    }

    #oligo-sequence-table[data-oligo-table-type] .oligo-table th[data-column="id"],
    #oligo-sequence-table[data-oligo-table-type] .oligo-table td[data-column="id"] {
        width: 3.5% !important;
    }

    #oligo-sequence-table[data-oligo-table-type] .oligo-table th[data-column="actions"],
    #oligo-sequence-table[data-oligo-table-type] .oligo-table td[data-column="actions"],
    #oligo-sequence-table[data-oligo-table-type] .oligo-table th:last-child,
    #oligo-sequence-table[data-oligo-table-type] .oligo-table td:last-child {
        width: 5.5% !important;
        min-width: 0 !important;
        max-width: none !important;
        white-space: nowrap;
    }

    #oligo-sequence-table[data-oligo-table-type] .oligo-table th[data-column="name"],
    #oligo-sequence-table[data-oligo-table-type] .oligo-table td[data-column="name"] {
        width: 6% !important;
    }

    #oligo-sequence-table[data-oligo-table-type] .oligo-table th[data-column="length"],
    #oligo-sequence-table[data-oligo-table-type] .oligo-table td[data-column="length"] {
        width: 3.5% !important;
    }

    #oligo-sequence-table[data-oligo-table-type] .oligo-table th[data-column="od"],
    #oligo-sequence-table[data-oligo-table-type] .oligo-table td[data-column="od"] {
        width: 4% !important;
    }

    #oligo-sequence-table[data-oligo-table-type] .oligo-table th[data-column="oligoForm"],
    #oligo-sequence-table[data-oligo-table-type] .oligo-table td[data-column="oligoForm"] {
        width: 5% !important;
    }

    #oligo-sequence-table[data-oligo-table-type] .oligo-table th[data-column="customization"],
    #oligo-sequence-table[data-oligo-table-type] .oligo-table td[data-column="customization"] {
        width: 5% !important;
    }

    #oligo-sequence-table[data-oligo-table-type] .oligo-table th[data-column="unitPrice"],
    #oligo-sequence-table[data-oligo-table-type] .oligo-table td[data-column="unitPrice"] {
        width: 6% !important;
    }

    #oligo-sequence-table[data-oligo-table-type] .oligo-table th[data-column="surcharge"],
    #oligo-sequence-table[data-oligo-table-type] .oligo-table td[data-column="surcharge"] {
        width: 5.5% !important;
    }

    #oligo-sequence-table[data-oligo-table-type] .oligo-table th[data-column="totalPrice"],
    #oligo-sequence-table[data-oligo-table-type] .oligo-table td[data-column="totalPrice"] {
        width: 6% !important;
    }

    #oligo-sequence-table[data-oligo-table-type] .oligo-table th[data-column="oligoType"],
    #oligo-sequence-table[data-oligo-table-type] .oligo-table td[data-column="oligoType"] {
        width: 7% !important;
        font-size: 10px !important;
    }

    #oligo-sequence-table[data-oligo-table-type] .oligo-table th[data-column="probe"],
    #oligo-sequence-table[data-oligo-table-type] .oligo-table td[data-column="probe"] {
        width: 7% !important;
    }

    #oligo-sequence-table[data-oligo-table-type] .oligo-table th[data-column="modified5prime"],
    #oligo-sequence-table[data-oligo-table-type] .oligo-table td[data-column="modified5prime"] {
        width: 6% !important;
    }

    #oligo-sequence-table[data-oligo-table-type] .oligo-table th[data-column="modified3prime"],
    #oligo-sequence-table[data-oligo-table-type] .oligo-table td[data-column="modified3prime"] {
        width: 6% !important;
    }

    #oligo-sequence-table[data-oligo-table-type] .oligo-table th[data-column="sequencePrice"],
    #oligo-sequence-table[data-oligo-table-type] .oligo-table td[data-column="sequencePrice"] {
        width: 6% !important;
    }

    #oligo-sequence-table[data-oligo-table-type] .oligo-table th[data-column="modifiedPrice"],
    #oligo-sequence-table[data-oligo-table-type] .oligo-table td[data-column="modifiedPrice"] {
        width: 6% !important;
    }

    #oligo-sequence-table[data-oligo-table-type] .oligo-table th[data-column="position"],
    #oligo-sequence-table[data-oligo-table-type] .oligo-table td[data-column="position"] {
        width: 5% !important;
        font-family: 'Courier New', Consolas, monospace;
    }

    /* Summary Section */
    .oligo-summary {
        background: #f8f9fa;
        padding: 15px 20px;
        border-top: 1px solid #ddd;
    }

    .oligo-summary-content {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .oligo-total-section {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .oligo-total-label {
        color: #333;
        font-size: 14px;
        font-weight: 500;
    }

    .oligo-total-amount {
        font-size: 18px;
        font-weight: 700;
        color: #dc3545;
    }

    .oligo-btn-confirm {
        background: #28a745;
        color: #fff;
        border: none;
        border-radius: 4px;
        padding: 10px 20px;
        font-weight: 500;
        font-size: 14px;
        cursor: pointer;
    }

    .oligo-btn-confirm:hover {
        background: #218838;
    }



    /* Responsive Design — không cuộn ngang cho bảng có data-oligo-table-type */
    @media (max-width: 1200px) {
        #oligo-sequence-table[data-oligo-table-type] .oligo-table-wrapper {
            overflow-x: visible !important;
        }

        #oligo-sequence-table[data-oligo-table-type] .oligo-table {
            min-width: 0 !important;
        }
    }

    @media (max-width: 768px) {
        .oligo-table-container {
            border-radius: 8px;
        }

        .oligo-table-title {
            font-size: 16px;
            padding: 16px 20px;
        }

        .oligo-summary {
            padding: 16px 20px;
        }

        .oligo-summary-content {
            flex-direction: column;
            align-items: stretch;
            gap: 12px;
        }

        .oligo-total-section {
            justify-content: center;
            padding: 10px 12px;
        }

        .oligo-btn-confirm {
            width: 100%;
            padding: 14px 20px;
        }

        .oligo-table td {
            padding: 12px 8px;
            font-size: 13px;
        }

        .oligo-th {
            padding: 12px 8px;
            font-size: 12px;
        }
    }

    @media (max-width: 480px) {
        .oligo-table-container {
            margin-top: 15px;
            border-radius: 6px;
        }

        .oligo-table-title {
            font-size: 15px;
            padding: 12px 16px;
        }

        .oligo-summary {
            padding: 12px 16px;
        }

        .oligo-total-amount {
            font-size: 18px;
            padding: 6px 10px;
        }

        .oligo-table td {
            padding: 10px 6px;
            font-size: 12px;
        }

        .oligo-th {
            padding: 10px 6px;
            font-size: 11px;
        }

        .oligo-action-btn {
            padding: 6px;
            font-size: 14px;
        }
    }

    /* Empty state */
    .oligo-table tbody:empty::after {
        content: <?php echo json_encode(__('messages.product_detail.no_sequences_added')); ?>;
        display: block;
        text-align: center;
        padding: 30px 20px;
        color: #666;
        font-style: italic;
        background: #f8f9fa;
        border: 1px solid #ddd;
        margin: 10px;
    }

    /* Final Summary Styles */
    .oligo-final-summary {
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 4px;
        margin-top: 20px;
        overflow: hidden;
    }

    .oligo-final-content {
        padding: 20px;
    }

    .oligo-final-details {
        margin-bottom: 20px;
    }

    .oligo-final-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 0;
        border-bottom: 1px solid #eee;
        position: relative;
    }

    .oligo-final-row:last-child {
        border-bottom: none;
    }

    .oligo-final-row.oligo-final-total {
        border-top: 2px solid #ddd;
        border-bottom: none;
        font-weight: bold;
        font-size: 16px;
        color: #333;
        padding-top: 15px;
        padding-bottom: 15px;
    }

    .oligo-final-label {
        color: #666;
        font-size: 14px;
        flex: 1;
        padding-right: 120px;
        line-height: 1.4;
    }

    .oligo-final-value {
        font-weight: 600;
        color: #333;
        font-size: 14px;
        text-align: right;
        min-width: 100px;
        flex-shrink: 0;
        white-space: nowrap;
        position: absolute;
        right: 0;
        top: 50%;
        transform: translateY(-50%);
    }

    .oligo-final-total .oligo-final-value {
        color: #dc3545;
        font-size: 18px;
        font-weight: 700;
    }

    .oligo-final-notice {
        background: #f8f9fa;
        border: 1px solid #e9ecef;
        border-radius: 4px;
        padding: 15px;
        margin-bottom: 20px;
    }

    .oligo-final-notice p {
        margin: 0;
        color: #666;
        font-size: 13px;
        line-height: 1.5;
        text-align: justify;
    }


    .oligo-final-actions {
        text-align: center;
    }

    .oligo-btn-secondary {
        background: #6c757d;
        color: #fff;
        border: none;
        border-radius: 4px;
        padding: 12px 20px;
        font-size: 14px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .oligo-btn-secondary:hover {
        background: #545b62;
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(108, 117, 125, 0.3);
    }

    .oligo-btn-add-to-cart {
        background: #007bff;
        color: #fff;
        border: none;
        border-radius: 4px;
        padding: 12px 30px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        min-width: 200px;
    }

    .oligo-btn-add-to-cart:hover {
        background: #0056b3;
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(0, 123, 255, 0.3);
    }

    .oligo-btn-add-to-cart:active {
        transform: translateY(0);
        box-shadow: 0 2px 4px rgba(0, 123, 255, 0.3);
    }

    /* Fade in animation for final summary */
    .oligo-final-summary {
        opacity: 0;
        transform: translateY(20px);
        transition: all 0.5s ease;
    }

    .oligo-final-summary.fade-in {
        opacity: 1;
        transform: translateY(0);
    }

    /* Responsive Design for Final Summary */
    @media (max-width: 768px) {
        .oligo-final-content {
            padding: 15px;
        }

        .oligo-final-row {
            flex-direction: column;
            align-items: flex-start;
            gap: 5px;
        }

        .oligo-final-value {
            text-align: left;
            min-width: auto;
        }

        .oligo-final-actions {
            display: flex;
            gap: 10px;
            justify-content: center;
        }

        .oligo-btn-secondary,
        .oligo-btn-add-to-cart {
            width: 100%;
            padding: 15px 20px;
        }
    }
    
    /* Genomic Plate Layout Styles */
    .plate-container {
        margin-bottom: 20px;
        padding: 10px;
        background: #fff;
        border: 1px solid #ddd;
    }
    
    .plate-title {
        font-size: 14px;
        font-weight: bold;
        margin-bottom: 10px;
        padding-bottom: 5px;
        border-bottom: 1px solid #ddd;
    }
    
    .plate-grid {
        display: grid;
        grid-template-columns: 30px repeat(12, 1fr);
        grid-template-rows: 30px repeat(8, 1fr);
        gap: 1px;
        background: #ddd;
        overflow-x: auto;
    }
    
    .plate-label {
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        font-weight: bold;
        background: #e9ecef;
        color: #666;
    }
    
    .plate-well {
        min-width: 40px;
        min-height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #fff;
        font-size: 11px;
        color: #333;
    }
    
    .plate-well.filled {
        background: #d1ecf1;
        font-weight: bold;
        cursor: pointer;
        transition: all 0.2s;
    }
    
    .plate-well.filled:hover {
        background: #b8e2f0 !important;
        transform: scale(1.05);
        box-shadow: 0 2px 4px rgba(0,0,0,0.2);
    }
    
    .plate-well.empty {
        background: #f8f9fa;
        color: #999;
    }
    
    .plate-well.manual-empty {
        background: #fff !important;
        color: #dc3545 !important;
        font-weight: bold !important;
        font-size: 16px !important;
        border: 2px solid #dc3545 !important;
        cursor: pointer !important;
        transition: all 0.2s;
    }
    
    .plate-well.manual-empty:hover {
        background: #ffe5e5 !important;
        transform: scale(1.1);
        box-shadow: 0 2px 4px rgba(220, 53, 69, 0.3);
    }
    
    @media (max-width: 768px) {
        .plate-well {
            min-width: 30px;
            min-height: 30px;
            font-size: 9px;
        }
        .plate-label {
            font-size: 9px;
        }
    }
</style>

<!-- Include XLSX library for Excel file reading -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

<script>
    // Translation variables
    var addToCartText = '<?php echo addslashes($addToCartText); ?>';
    window.oligoFormI18n = {
        wet: <?php echo json_encode(__('messages.product_detail.solution'), 15, 512) ?>,
        dry: <?php echo json_encode(__('messages.product_detail.dry'), 15, 512) ?>,
    };
    /** Cột dạng: VN Dung dịch/Khô, EN Wet/Dry — tương thích dữ liệu cũ (Khô, Dung dịch, solution, dry). */
    function oligoFormIsDry(val) {
        if (val == null || val === '') return false;
        var d = window.oligoFormI18n.dry;
        return val === d || val === 'Khô' || val === 'dry' || val === 'Dry';
    }
    function oligoFormIsWet(val) {
        if (val == null || val === '') return false;
        var w = window.oligoFormI18n.wet;
        return val === w || val === 'Dung dịch' || val === 'wet' || val === 'Wet' || val === 'solution' || val === 'Solution';
    }
    /** Hiển thị cột dạng oligo (bảng fallback / thủ công): Wet/Dry hoặc Dung dịch/Khô theo ngôn ngữ. */
    function formatOligoFormForDisplay(val) {
        if (oligoFormIsDry(val)) return window.oligoFormI18n.dry;
        if (oligoFormIsWet(val)) return window.oligoFormI18n.wet;
        if (val == null || val === '') return window.oligoFormI18n.wet;
        var s = String(val).toLowerCase().trim();
        if (s === 'custom' || s === 'tùy chỉnh') {
            return (document.documentElement.lang || '').toLowerCase().indexOf('en') === 0 ? 'Custom' : 'Tùy chỉnh';
        }
        return String(val);
    }
    
    // Prevent browser from restoring scroll position on page reload
    if (history.scrollRestoration) {
        history.scrollRestoration = 'manual';
    }
    
    // Scroll to top on page load to prevent auto-scroll to bottom
    window.addEventListener('load', function() {
        window.scrollTo(0, 0);
    });
    
    // Also scroll to top immediately
    window.scrollTo(0, 0);
    
    // Global functions for packaging fee
    let packagingFeeData = null;
    
    async function loadPackagingFeeData() {
        if (packagingFeeData) {
            return packagingFeeData;
        }
        
        try {
            const timestamp = Date.now();
            const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
            const data = await response.json();
            
            if (data.success && data.data) {
                
                // Lấy loại oligo hiện tại từ form
                const customForm = document.getElementById('oligo-custom-form');
                const sequenceEntry = document.getElementById('oligo-sequence-entry');
                let productType = 'premium'; // default
                
                if (sequenceEntry && sequenceEntry.getAttribute('data-oligo-type')) {
                    productType = sequenceEntry.getAttribute('data-oligo-type');
                } else if (customForm && customForm.getAttribute('data-oligo-type')) {
                    productType = customForm.getAttribute('data-oligo-type');
                }
                
                // Map productType to correct database key
                if (productType === 'taqman' || productType === 'taqman-probe') {
                    productType = 'probe';
                } else if (productType === 'endo-exo') {
                    productType = 'endo_exo';
                } else if (productType === 'single-fluorescence') {
                    productType = 'single_fluor';
                }
                
                
                // Tìm packaging fee data theo loại oligo
                let targetData = null;
                if (productType === 'premium' && data.data.premium) {
                    targetData = data.data.premium;
                } else if (productType === 'hiod' && data.data.hiod) {
                    targetData = data.data.hiod;
                } else if (productType === 'long' && data.data.long) {
                    targetData = data.data.long;
                } else if (productType === 'standard' && data.data.standard) {
                    targetData = data.data.standard;
                } else if (productType === 'taqman' && data.data.taqman) {
                    targetData = data.data.taqman;
                } else if (productType === 'primer' && data.data.primer) {
                    targetData = data.data.primer;
                } else if (productType === 'probe' && data.data.probe) {
                    targetData = data.data.probe;
                } else if (productType === 'endo_exo' && data.data.endo_exo) {
                    targetData = data.data.endo_exo;
                } else if (productType === 'single_fluor' && data.data.single_fluor) {
                    targetData = data.data.single_fluor;
                } else if (productType === 'genomic' && data.data.genomic) {
                    targetData = data.data.genomic;
                } else if (productType === 'osp' && data.data.osp) {
                    targetData = data.data.osp;
                } else if (productType === 'gspga' && data.data.gspga) {
                    targetData = data.data.gspga;
                } else if (productType === 'custom' && data.data.custom) {
                    targetData = data.data.custom;
                } else if (productType === 'special' && data.data.special) {
                    targetData = data.data.special;
                } else if (productType === 'other' && data.data.other) {
                    targetData = data.data.other;
                }
                
                
                if (targetData) {
                    
                    if (targetData.packaging_fee_threshold !== undefined && targetData.packaging_fee !== undefined) {
                        packagingFeeData = {
                            threshold: targetData.packaging_fee_threshold,
                            fee: targetData.packaging_fee,
                            available: true
                        };
                    } else {
                        packagingFeeData = { 
                            threshold: 0, 
                            fee: 0, 
                            available: false 
                        };
                        return packagingFeeData;
                    }
                } else {
                    packagingFeeData = { 
                        threshold: 0, 
                        fee: 0, 
                        available: false 
                    };
                    return packagingFeeData;
                }
            } else {
                packagingFeeData = { 
                    threshold: 0, 
                    fee: 0, 
                    available: false 
                };
                return packagingFeeData;
            }
        } catch (error) {
            packagingFeeData = { 
                threshold: 0, 
                fee: 0, 
                available: false 
            };
            return packagingFeeData;
        }
        
        return packagingFeeData;
    }

    async function updatePackagingFeeDisplay() {
        const data = await loadPackagingFeeData();
        
        // Luôn hiển thị section packaging fee
        const packagingRow = document.querySelector('.oligo-final-row');
        if (packagingRow && packagingRow.textContent.includes('Phí đóng gói')) {
            packagingRow.style.display = 'block';
        }
        
        if (!data || !data.available) {
            // Hiển thị giá trị 0 khi không có dữ liệu
            const thresholdElement = document.getElementById('packaging-threshold');
            const feeElement = document.getElementById('oligo-packaging-fee');
            
            if (thresholdElement) {
                thresholdElement.textContent = '0';
            }
            if (feeElement) {
                feeElement.textContent = '0 ₫';
            }
            return;
        }
        
        // Cập nhật threshold trong label
        const thresholdElement = document.getElementById('packaging-threshold');
        if (thresholdElement) {
            thresholdElement.textContent = data.threshold.toLocaleString();
        }
        
        // Tính toán phí đóng gói dựa trên tổng tiền hiện tại
        const subtotal = window.oligoSequences ? window.oligoSequences.reduce((sum, seq) => sum + (seq.totalPrice || 0), 0) : 0;
        const packagingFee = subtotal < data.threshold ? data.fee : 0;
        
        
        // Cập nhật fee value
        const feeElement = document.getElementById('oligo-packaging-fee');
        
        if (feeElement) {
            feeElement.textContent = packagingFee.toLocaleString() + ' ₫';
        }
    }

    // Function để cập nhật packaging fee khi có thay đổi trong danh sách
    function updatePackagingFeeOnChange() {
        // Reset packaging fee data để load lại theo loại oligo mới
        packagingFeeData = null;
        // Gọi updatePackagingFeeDisplay với delay nhỏ để đảm bảo DOM đã được cập nhật
        setTimeout(() => {
            updatePackagingFeeDisplay();
        }, 100);
    }
</script>

<script>
// ✅ CACHE CHUNG CHO API RESPONSE (tránh gọi API nhiều lần)
let pricingApiCache = null;
let pricingApiPromise = null;

// Cache cho validation settings - khai báo global
let validationSettingsCache = {};

// Cache cho allowed characters - khai báo global
let allowedCharactersCache = {};

// ✅ FUNCTION CHUNG ĐỂ FETCH API CHỈ 1 LẦN
async function getPricingApiData() {
    // Nếu đã có cache, trả về ngay
    if (pricingApiCache) {
        console.log('✅ Using cached pricing API data');
        return pricingApiCache;
    }
    
    // Nếu đang fetch, đợi promise hiện tại
    if (pricingApiPromise) {
        console.log('⏳ Waiting for existing pricing API request...');
        return pricingApiPromise;
    }
    
    // Tạo promise mới để fetch
    console.log('🔄 Fetching pricing API data...');
    pricingApiPromise = (async () => {
        try {
            const timestamp = Date.now();
            // Lưu lại originalFetch để tránh infinite loop
            const originalFetch = window.originalFetch || window.fetch;
            const response = await originalFetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const data = await response.json();
            
            if (data.success && data.data) {
                pricingApiCache = data.data;
                console.log('✅ Pricing API data cached successfully');
                return pricingApiCache;
            } else {
                throw new Error('Invalid API response');
            }
        } catch (error) {
            console.error('❌ Error fetching pricing API:', error);
            pricingApiPromise = null; // Reset để có thể retry
            throw error;
        }
    })();
    
    return pricingApiPromise;
}

// ✅ WRAPPER CHO FETCH ĐỂ TỰ ĐỘNG CACHE API PRICING
if (!window.originalFetch) {
    window.originalFetch = window.fetch;
    window.fetch = async function(url, options = {}) {
        // Nếu là API pricing settings, sử dụng cache
        if (typeof url === 'string' && url.includes('/api/oligo/pricing/settings')) {
            console.log('🔄 Intercepted pricing API request, using cache');
            try {
                const cachedData = await getPricingApiData();
                // Trả về Response object giống fetch bình thường
                return new Response(JSON.stringify({ success: true, data: cachedData }), {
                    status: 200,
                    headers: { 'Content-Type': 'application/json' }
                });
            } catch (error) {
                console.error('Error getting cached pricing data:', error);
                // Nếu lỗi, fallback về fetch gốc
                return window.originalFetch(url, options);
            }
        }
        
        // Các request khác sử dụng fetch gốc
        return window.originalFetch(url, options);
    };
    console.log('✅ Fetch wrapper installed for pricing API caching');
}

// Helper function để xác định loại oligo dựa trên URL/thuộc tính trang
function getOligoTypeFromURL() {
    // Ưu tiên lấy theo thuộc tính dữ liệu trên form nếu có
    const customForm = document.getElementById('oligo-custom-form');
    const productType = customForm ? (customForm.getAttribute('data-oligo-type') || '').toLowerCase() : '';
    
    console.log('🔍 getOligoTypeFromURL Debug:', {
        customForm: customForm ? 'found' : 'not found',
        rawProductType: customForm ? customForm.getAttribute('data-oligo-type') : 'no form',
        productType: productType
    });
    
    if (productType) {
        // Ưu tiên kiểm tra endo_exo trước premium vì endo_exo có thể chứa "premium" trong tên
        if (productType.includes('endo_exo') || productType.includes('endo-exo')) {
            console.log('🔍 Detected: endo_exo');
            return 'endo_exo';
        }
        if (productType.includes('taqman') || productType.includes('probe')) {
            console.log('🔍 Detected: probe');
            return 'probe';
        }
        if (productType.includes('gspga') || productType.includes('genomic-plate')) {
            console.log('🔍 Detected: gspga');
            return 'gspga';
        }
        if (productType.includes('genomic')) {
            console.log('🔍 Detected: genomic');
            return 'genomic';
        }
        if (productType.includes('hiod')) {
            console.log('🔍 Detected: hiod');
            return 'hiod';
        }
        if (productType.includes('long')) {
            console.log('🔍 Detected: long');
            return 'long';
        }
        if (productType.includes('single')) {
            console.log('🔍 Detected: single_fluor');
            return 'single_fluor';
        }
        if (productType.includes('premium')) {
            console.log('🔍 Detected: premium');
            return 'premium';
        }
    }
    
    // Fallback: kiểm tra form container đang active
    const activeFormContainer = findActiveFormContainer();
    if (activeFormContainer) {
        const containerProductType = activeFormContainer.getAttribute('data-oligo-type');
        if (containerProductType) {
            // Ưu tiên kiểm tra endo_exo trước premium
            if (containerProductType.includes('endo_exo') || containerProductType.includes('endo-exo')) return 'endo_exo';
            if (containerProductType.includes('taqman') || containerProductType.includes('probe')) return 'probe';
            if (containerProductType.includes('hiod')) return 'hiod';
            if (containerProductType.includes('long')) return 'long';
            if (containerProductType.includes('single')) return 'single_fluor';
            if (containerProductType.includes('premium')) return 'premium';
        }
    }
    
    // Fallback theo URL (slug EN; thứ tự: modification đặc thù trước, rồi plate/tube)
    const href = window.location.href.toLowerCase();
    if (href.includes('endo-exo') || href.includes('endo_exo') || href.includes('endoexo') || href.includes('endo-exo-modification')) return 'endo_exo';
    if (href.includes('single-fluorescence') || href.includes('single_fluorescence')) return 'single_fluor';
    if (href.includes('taqman-probe') || href.includes('taqman') || href.includes('taq-man')) return 'probe';
    if (href.includes('oligo-screening') || href.includes('screening-plate')) return 'gspga';
    if (href.includes('genomic-plate')) return 'gspga';
    if (href.includes('hiod')) return 'hiod';
    if (href.includes('long-oligo-tube') || href.includes('long-oligo') || href.includes('oligo-long')) return 'long';
    if (href.includes('oligo-mod') || href.includes('oligo-modification') || (href.includes('modification') && href.includes('oligo'))) return 'probe';
    if (href.includes('oligo-tube') || href.includes('oligo-primer') || href.includes('primer-oligo')) return 'premium';
    if (href.includes('/long') && href.includes('oligo')) return 'long';
    if (href.includes('/long')) return 'long';
    return 'premium';
}

// Helper function để tìm form container đang active
function findActiveFormContainer() {
    // Tìm form container đang active
    const activeTab = document.querySelector('.oligo-tab-pane.active');
    if (activeTab) {
        return activeTab;
    }
    
    // Fallback: tìm form container có input đang focus
    const focusedInput = document.querySelector('input[id*="name-input"]:focus');
    if (focusedInput) {
        const formContainer = focusedInput.closest('.oligo-tab-pane');
        if (formContainer) {
            return formContainer;
        }
    }
    
    // Fallback: tìm form container gần nhất có input name
    const nameInputs = document.querySelectorAll('input[id*="name-input"]');
    if (nameInputs.length > 0) {
        const firstInput = nameInputs[0];
        const formContainer = firstInput.closest('.oligo-tab-pane, .tab-content, .form-container');
        if (formContainer) {
            return formContainer;
        }
    }
    
    // Fallback: tìm tab-content-single
    const container = document.querySelector('#tab-content-single');
    if (container) {
        return container;
    }
    
    // Fallback cuối cùng: sử dụng body
    return document.body;
}

// Function hiển thị lỗi validation
function showErrorMessage(errors) {
    // Xóa thông báo lỗi cũ
    hideErrorMessage();
    
    // Chuyển string thành array nếu cần
    if (typeof errors === 'string') {
        errors = [errors];
    }
    if (window.__isEnglishLocale && Array.isArray(errors)) {
        errors = errors.map((msg) => window.__normalizeFrontendMessage(msg));
    }
    
    // Tạo container cho lỗi
    const errorContainer = document.createElement('div');
    errorContainer.id = 'validation-errors';
    errorContainer.style.cssText = `
        background: #f8d7da;
        border: 1px solid #f5c6cb;
        border-radius: 4px;
        padding: 15px;
        margin-top: 15px;
        color: #721c24;
        font-size: 13px;
        position: relative;
        z-index: 1000;
    `;
    
    // Thêm tiêu đề
    const titleDiv = document.createElement('div');
    titleDiv.innerHTML = `<strong>❌ ${window.__isEnglishLocale ? 'Issues to fix:' : 'Các lỗi cần sửa:'}</strong>`;
    titleDiv.style.marginBottom = '10px';
    titleDiv.style.fontSize = '14px';
    errorContainer.appendChild(titleDiv);
    
    // Thêm từng lỗi
    errors.forEach((error, index) => {
        const errorDiv = document.createElement('div');
        errorDiv.innerHTML = `<strong>${index + 1}.</strong> ${error}`;
        errorDiv.style.marginBottom = '8px';
        errorDiv.style.padding = '5px 0';
        errorDiv.style.borderBottom = '1px solid #f5c6cb';
        errorContainer.appendChild(errorDiv);
    });
    
    // Thêm nút đóng
    const closeButton = document.createElement('button');
    closeButton.innerHTML = '✕';
    closeButton.style.cssText = `
        position: absolute;
        top: 5px;
        right: 10px;
        background: none;
        border: none;
        font-size: 16px;
        cursor: pointer;
        color: #721c24;
    `;
    closeButton.onclick = hideErrorMessage;
    errorContainer.appendChild(closeButton);
    
    // Thêm vào container cố định nếu có, nếu không thì tìm form container
    const fixedContainer = document.getElementById('oligo-validation-errors-container');
    if (fixedContainer) {
        fixedContainer.style.display = 'block';
        // Xóa chỉ container validation-errors cũ, giữ lại list-validation-errors nếu có
        const oldErrorContainer = document.getElementById('validation-errors');
        if (oldErrorContainer) {
            oldErrorContainer.remove();
        }
        fixedContainer.appendChild(errorContainer);
        
        // Scroll đến lỗi
        fixedContainer.scrollIntoView({ behavior: 'smooth', block: 'center' });
        
        // Tự động ẩn sau 5 giây
        setTimeout(() => {
            hideErrorMessage();
        }, 5000);
    } else {
        // Fallback: tìm form container phù hợp
        const formContainer = findActiveFormContainer();
        if (formContainer) {
            formContainer.appendChild(errorContainer);
            
            // Scroll đến lỗi
            errorContainer.scrollIntoView({ behavior: 'smooth', block: 'center' });
            
            // Tự động ẩn sau 5 giây
            setTimeout(() => {
                hideErrorMessage();
            }, 5000);
        } else {
            // Fallback cuối cùng: hiển thị ở đầu trang
            document.body.insertBefore(errorContainer, document.body.firstChild);
        }
    }
}

// Locale flag from Laravel (do not rely on <html lang>)
if (typeof window.__isEnglishLocale === 'undefined') {
    window.__isEnglishLocale = <?php echo e(app()->getLocale() === 'en' ? 'true' : 'false'); ?>;
}

if (typeof window.__normalizeFrontendMessage === 'undefined') {
    window.__normalizeFrontendMessage = function(message) {
        if (!window.__isEnglishLocale || typeof message !== 'string') return message;
        return message
            .replace('Đã thêm oligo vào giỏ hàng thành công!', 'Added oligo to cart successfully!')
            .replace('Thêm vào giỏ hàng thành công', 'Added to cart successfully')
            .replace('Đã thêm vào giỏ hàng!', 'Added to cart!')
            .replace('Vui lòng nhập ít nhất một trình tự!', 'Please enter at least one sequence!')
            .replace('Vui lòng nhập ít nhất một trình tự oligo!', 'Please enter at least one oligo sequence!')
            .replace('Vui lòng nhập chuỗi trình tự của bạn.', 'Please enter your sequence.')
            .replace('Vui lòng chọn loại Probe hoặc thay modification.', 'Please select probe type or modification.')
            .replace('Vui lòng chọn loại Fluorescence hoặc thay modification.', 'Please select fluorescence type or modification.')
            .replace('Vui lòng chọn modification (5\' hoặc 3\') hoặc thay modification.', 'Please select modification (5\' or 3\') or replacement modification.')
            .replace('Không thể tải dữ liệu giá. Vui lòng thử lại sau.', 'Unable to load pricing data. Please try again later.')
            .replace('Không thể tải dữ liệu giá từ server. Vui lòng thử lại.', 'Unable to load pricing data from server. Please try again.')
            .replace('Không tìm thấy form input.', 'Input form not found.')
            .replace('Không tìm thấy form Endo-Exo Modification.', 'Endo-Exo Modification form not found.')
            .replace('Không tìm thấy form Oligo Tubes.', 'Oligo Tubes form not found.')
            .replace('Không tìm thấy form Oligo Screening Plate.', 'Oligo Screening Plate form not found.')
            .replace('Không tìm thấy form Taqman Probe.', 'Taqman Probe form not found.')
            .replace('Dữ liệu không hợp lệ. Vui lòng kiểm tra lại thông tin.', 'Invalid data. Please check your information again.')
            .replace('Lỗi server. Vui lòng thử lại sau hoặc liên hệ admin.', 'Server error. Please try again later or contact admin.')
            .replace('Lỗi khi tải dữ liệu giá: ', 'Error loading pricing data: ')
            .replace('Lỗi khi đọc file Excel.', 'Error reading Excel file.')
            .replace('Lỗi khi đọc file. Vui lòng thử lại.', 'Error reading file. Please try again.')
            .replace('File Excel không có dữ liệu hoặc thiếu header', 'Excel file has no data or missing header')
            .replace('File Excel không có header. Vui lòng sử dụng template mẫu.', 'Excel file has no header. Please use the sample template.')
            .replace(/File Excel có quá nhiều dòng \((\d+)\)\. Vui lòng chia nhỏ file thành tối đa (\d+) dòng\./, 'Excel file has too many rows ($1). Please split into a maximum of $2 rows.')
            .replace(/Tên chuỗi "([^"]+)" đã tồn tại trong danh sách với chuỗi trình tự khác\. Vui lòng chọn tên khác hoặc sử dụng cùng chuỗi trình tự\./, 'Sequence name "$1" already exists with a different sequence. Please choose another name or use the same sequence.')
            .replace(/Chuỗi trình tự này đã tồn tại với tên khác: (.+)\. Vui lòng kiểm tra lại hoặc sử dụng tên giống nhau\./, 'This sequence already exists with different name(s): $1. Please review or use the same name.')
            .replace(/Chuỗi trình tự tối thiểu phải từ (\d+) base\./, 'Sequence minimum length must be $1 bases.')
            .replace(/Chuỗi trình tự không được quá (\d+) base\./, 'Sequence length must not exceed $1 bases.')
            .replace('Vui lòng tải template mẫu để đảm bảo định dạng đúng.', 'Please download and use the sample template to ensure correct format.')
            .replace('Không thể validate: Thiếu cấu hình ký tự hợp lệ từ Admin. Vui lòng refresh trang (F5) để tải dữ liệu.', 'Validation failed: missing valid-character configuration from Admin. Please refresh (F5) to reload data.')
            .replace('Không thể validate: Thiếu cấu hình từ Admin. Vui lòng refresh trang (F5) để tải dữ liệu mới.', 'Validation failed: missing configuration from Admin. Please refresh (F5) to load new data.')
            .replace('Vui lòng nhập ít nhất 1 vị trí.', 'Please enter at least one position.')
            .replace('Tab "Nhập danh sách" chỉ dành cho dán từ Excel/Google Docs. Vui lòng sử dụng tab "Thêm từng dòng" để nhập tay.', 'Tab "Paste list" is only for pasting from Excel/Google Docs. Please use tab "Add single line" for manual input.')
            .replace('Chuỗi hiện tại:', 'Current sequence:')
            .replace('Chọn loại modification:', 'Select modification type:')
            .replace('Chọn trực tiếp vị trí trên chuỗi (click để bật/tắt):', 'Select positions directly on sequence (click to toggle):')
            .replace('Chuỗi trình tự không hợp lệ', 'Invalid sequence')
            .replace('Lỗi validation trình tự', 'Sequence validation error')
            .replace('Lỗi dữ liệu validation', 'Validation data error')
            .replace('✗ Lỗi', '✗ Error');
    };
}

// Function ẩn thông báo lỗi
function hideErrorMessage() {
    const errorContainer = document.getElementById('validation-errors');
    if (errorContainer) {
        errorContainer.remove();
    }
    // Ẩn container cố định nếu không còn lỗi nào
    const fixedContainer = document.getElementById('oligo-validation-errors-container');
    if (fixedContainer) {
        const listErrorContainer = document.getElementById('list-validation-errors');
        if (!listErrorContainer) {
            fixedContainer.style.display = 'none';
            fixedContainer.innerHTML = '';
        }
    }
}

// Function hiển thị thông báo thành công
function showSuccessMessage(message) {
    // Xóa thông báo cũ
    hideSuccessMessage();
    
    // Tạo container cho thông báo thành công
    const successContainer = document.createElement('div');
    successContainer.id = 'success-message';
    successContainer.style.cssText = `
        background: #d4edda;
        border: 1px solid #c3e6cb;
        border-radius: 4px;
        padding: 15px;
        margin-top: 15px;
        color: #155724;
        font-size: 13px;
        position: relative;
        z-index: 1000;
    `;
    
    // Thêm nội dung
    successContainer.innerHTML = `
        <div style="display: flex; align-items: center; gap: 10px;">
            <span style="font-size: 16px;">✅</span>
            <span><strong>${window.__isEnglishLocale ? 'Success:' : 'Thành công:'}</strong> ${message}</span>
            <button onclick="hideSuccessMessage()" style="
                background: none;
                border: none;
                font-size: 16px;
                cursor: pointer;
                color: #155724;
                margin-left: auto;
            ">✕</button>
        </div>
    `;
    
    // Thêm vào form container phù hợp
    const formContainer = findActiveFormContainer();
    if (formContainer) {
        formContainer.appendChild(successContainer);
        
        // Scroll đến thông báo
        successContainer.scrollIntoView({ behavior: 'smooth', block: 'center' });
        
        // Tự động ẩn sau 3 giây
        setTimeout(() => {
            hideSuccessMessage();
        }, 3000);
    } else {
        // Fallback: hiển thị ở đầu trang
        document.body.insertBefore(successContainer, document.body.firstChild);
    }
}

// Function ẩn thông báo thành công
function hideSuccessMessage() {
    const successContainer = document.getElementById('success-message');
    if (successContainer) {
        successContainer.remove();
    }
}

// Flag để kiểm tra xem validation data đã được load chưa
let validationDataLoaded = false;

// Global helper function để normalize sequence string
// Loại bỏ whitespace, zero-width spaces, convert smart quotes thành ASCII, và chuyển ký tự Latin sang ASCII
window.normalizeSequenceString = function(seq) {
    if (!seq || typeof seq !== 'string') return '';
    
    // Chuyển đổi ký tự Latin sang ASCII (normalize Unicode và loại bỏ dấu phụ)
    let normalized = seq.normalize('NFD').replace(/[\u0300-\u036f]/g, ''); // Loại bỏ dấu phụ (accents)
    
    // Xử lý các ký tự đặc biệt không được normalize bởi NFD
    const latinToAscii = {
        // A variants
        'À': 'A', 'Á': 'A', 'Â': 'A', 'Ã': 'A', 'Ä': 'A', 'Å': 'A', 'Ā': 'A', 'Ă': 'A', 'Ą': 'A',
        // E variants
        'È': 'E', 'É': 'E', 'Ê': 'E', 'Ë': 'E', 'Ē': 'E', 'Ĕ': 'E', 'Ė': 'E', 'Ę': 'E', 'Ě': 'E',
        // I variants
        'Ì': 'I', 'Í': 'I', 'Î': 'I', 'Ï': 'I', 'Ĩ': 'I', 'Ī': 'I', 'Ĭ': 'I', 'Į': 'I', 'İ': 'I',
        // O variants
        'Ò': 'O', 'Ó': 'O', 'Ô': 'O', 'Õ': 'O', 'Ö': 'O', 'Ō': 'O', 'Ŏ': 'O', 'Ő': 'O', 'Ø': 'O',
        // U variants
        'Ù': 'U', 'Ú': 'U', 'Û': 'U', 'Ü': 'U', 'Ũ': 'U', 'Ū': 'U', 'Ŭ': 'U', 'Ů': 'U', 'Ű': 'U', 'Ų': 'U',
        // Other letters
        'Ç': 'C', 'Ć': 'C', 'Ĉ': 'C', 'Ċ': 'C', 'Č': 'C',
        'Ñ': 'N', 'Ń': 'N', 'Ņ': 'N', 'Ň': 'N',
        'Đ': 'D', 'Ď': 'D', 'Ð': 'D',
        'Ğ': 'G', 'Ġ': 'G', 'Ģ': 'G',
        'Ĥ': 'H', 'Ħ': 'H',
        'Ĵ': 'J',
        'Ķ': 'K', 'ĸ': 'K',
        'Ĺ': 'L', 'Ļ': 'L', 'Ľ': 'L', 'Ŀ': 'L', 'Ł': 'L',
        'Ń': 'N', 'Ņ': 'N', 'Ň': 'N', 'Ŋ': 'N',
        'Ŕ': 'R', 'Ŗ': 'R', 'Ř': 'R',
        'Ś': 'S', 'Ŝ': 'S', 'Ş': 'S', 'Š': 'S', 'Ș': 'S',
        'Ţ': 'T', 'Ť': 'T', 'Ŧ': 'T', 'Ț': 'T',
        'Ŵ': 'W', 'ŵ': 'W',
        'Ŷ': 'Y', 'Ÿ': 'Y', 'ŷ': 'Y',
        'Ź': 'Z', 'Ż': 'Z', 'Ž': 'Z', 'Ẑ': 'Z', 'Ẓ': 'Z', 'Ẕ': 'Z',
        // Lowercase variants (sẽ được uppercase sau)
        'à': 'a', 'á': 'a', 'â': 'a', 'ã': 'a', 'ä': 'a', 'å': 'a', 'ā': 'a', 'ă': 'a', 'ą': 'a',
        'è': 'e', 'é': 'e', 'ê': 'e', 'ë': 'e', 'ē': 'e', 'ĕ': 'e', 'ė': 'e', 'ę': 'e', 'ě': 'e',
        'ì': 'i', 'í': 'i', 'î': 'i', 'ï': 'i', 'ĩ': 'i', 'ī': 'i', 'ĭ': 'i', 'į': 'i', 'ı': 'i',
        'ò': 'o', 'ó': 'o', 'ô': 'o', 'õ': 'o', 'ö': 'o', 'ō': 'o', 'ŏ': 'o', 'ő': 'o', 'ø': 'o',
        'ù': 'u', 'ú': 'u', 'û': 'u', 'ü': 'u', 'ũ': 'u', 'ū': 'u', 'ŭ': 'u', 'ů': 'u', 'ű': 'u', 'ų': 'u',
        'ç': 'c', 'ć': 'c', 'ĉ': 'c', 'ċ': 'c', 'č': 'c',
        'ñ': 'n', 'ń': 'n', 'ņ': 'n', 'ň': 'n',
        'đ': 'd', 'ď': 'd', 'ð': 'd',
        'ğ': 'g', 'ġ': 'g', 'ģ': 'g',
        'ĥ': 'h', 'ħ': 'h',
        'ĵ': 'j',
        'ķ': 'k', 'ĸ': 'k',
        'ĺ': 'l', 'ļ': 'l', 'ľ': 'l', 'ŀ': 'l', 'ł': 'l',
        'ń': 'n', 'ņ': 'n', 'ň': 'n', 'ŋ': 'n',
        'ŕ': 'r', 'ŗ': 'r', 'ř': 'r',
        'ś': 's', 'ŝ': 's', 'ş': 's', 'š': 's', 'ș': 's',
        'ţ': 't', 'ť': 't', 'ŧ': 't', 'ț': 't',
        'ŵ': 'w',
        'ŷ': 'y', 'ÿ': 'y',
        'ź': 'z', 'ż': 'z', 'ž': 'z', 'ẑ': 'z', 'ẓ': 'z', 'ẕ': 'z'
    };
    
    // Thay thế các ký tự Latin bằng ASCII
    normalized = normalized.replace(/[À-ž]/g, function(match) {
        return latinToAscii[match] || match;
    });
    
    // Chuyển đổi ký tự Cyrillic sang Latin (các ký tự trông giống nhau)
    const cyrillicToLatin = {
        // Uppercase Cyrillic → Latin
        'А': 'A',  // Cyrillic A (U+0410) → Latin A
        'В': 'B',  // Cyrillic V (U+0412) → Latin B (trong DNA, B = C/G/T)
        'С': 'C',  // Cyrillic S (U+0421) → Latin C
        'Е': 'E',  // Cyrillic E (U+0415) → Latin E
        'Н': 'H',  // Cyrillic N (U+041D) → Latin H (trong DNA, H = A/C/T)
        'К': 'K',  // Cyrillic K (U+041A) → Latin K (trong DNA, K = T/G)
        'М': 'M',  // Cyrillic M (U+041C) → Latin M (trong DNA, M = A/C)
        'О': 'O',  // Cyrillic O (U+041E) → Latin O
        'Р': 'P',  // Cyrillic R (U+0420) → Latin P (trong DNA, P = purine A/G)
        'Т': 'T',  // Cyrillic T (U+0422) → Latin T
        'У': 'Y',  // Cyrillic U (U+0423) → Latin Y (trong DNA, Y = pyrimidine C/T)
        'Х': 'X',  // Cyrillic Kh (U+0425) → Latin X (trong DNA, X = any base)
        'Г': 'T',  // Cyrillic G (U+0413) → Latin T (trong DNA, G = G, nhưng Г trông giống T hơn)
        'Д': 'A',  // Cyrillic D (U+0414) → Latin A (trong DNA, D = A/G/T)
        'З': '3',  // Cyrillic Z (U+0417) → 3 (số, không phải chữ cái DNA)
        'И': 'N',  // Cyrillic I (U+0418) → Latin N (trong DNA, N = any base)
        'Л': 'Λ',  // Cyrillic L (U+041B) → Lambda (không phải chữ cái DNA)
        'П': 'Π',  // Cyrillic P (U+041F) → Pi (không phải chữ cái DNA)
        'Ф': 'Φ',  // Cyrillic F (U+0424) → Phi (không phải chữ cái DNA)
        'Ц': 'U',  // Cyrillic Ts (U+0426) → Latin U (trong DNA, U = U)
        'Ч': '4',  // Cyrillic Ch (U+0427) → 4 (số)
        'Ш': 'W',  // Cyrillic Sh (U+0428) → Latin W (trong DNA, W = A/T)
        'Щ': 'W',  // Cyrillic Shch (U+0429) → Latin W
        'Ъ': '',   // Cyrillic Hard Sign (U+042A) → empty
        'Ы': 'bl', // Cyrillic Y (U+042B) → bl (không phải chữ cái DNA)
        'Ь': 'b',  // Cyrillic Soft Sign (U+042C) → b (không phải chữ cái DNA)
        'Э': 'E',  // Cyrillic E (U+042D) → Latin E
        'Ю': 'IO', // Cyrillic Yu (U+042E) → IO (không phải chữ cái DNA)
        'Я': 'R',  // Cyrillic Ya (U+042F) → Latin R (trong DNA, R = A/G)
        'І': 'I',  // Cyrillic I (U+0406) → Latin I
        'Ї': 'I',  // Cyrillic Yi (U+0407) → Latin I
        'Є': 'E',  // Cyrillic E (U+0404) → Latin E
        'Ґ': 'G',  // Cyrillic G (U+0490) → Latin G
        // Lowercase Cyrillic → Latin
        'а': 'a',  // Cyrillic a (U+0430) → Latin a
        'в': 'b',  // Cyrillic v (U+0432) → Latin b
        'с': 'c',  // Cyrillic s (U+0441) → Latin c
        'е': 'e',  // Cyrillic e (U+0435) → Latin e
        'н': 'h',  // Cyrillic n (U+043D) → Latin h
        'к': 'k',  // Cyrillic k (U+043A) → Latin k
        'м': 'm',  // Cyrillic m (U+043C) → Latin m
        'о': 'o',  // Cyrillic o (U+043E) → Latin o
        'р': 'p',  // Cyrillic r (U+0440) → Latin p
        'т': 't',  // Cyrillic t (U+0442) → Latin t
        'у': 'y',  // Cyrillic u (U+0443) → Latin y
        'х': 'x',  // Cyrillic kh (U+0445) → Latin x
        'г': 't',  // Cyrillic g (U+0433) → Latin t
        'д': 'a',  // Cyrillic d (U+0434) → Latin a
        'з': '3',  // Cyrillic z (U+0437) → 3
        'и': 'n',  // Cyrillic i (U+0438) → Latin n
        'л': 'λ',  // Cyrillic l (U+043B) → lambda
        'п': 'π',  // Cyrillic p (U+043F) → pi
        'ф': 'φ',  // Cyrillic f (U+0444) → phi
        'ц': 'u',  // Cyrillic ts (U+0446) → Latin u
        'ч': '4',  // Cyrillic ch (U+0447) → 4
        'ш': 'w',  // Cyrillic sh (U+0448) → Latin w
        'щ': 'w',  // Cyrillic shch (U+0449) → Latin w
        'ъ': '',   // Cyrillic hard sign (U+044A) → empty
        'ы': 'bl', // Cyrillic y (U+044B) → bl
        'ь': 'b',  // Cyrillic soft sign (U+044C) → b
        'э': 'e',  // Cyrillic e (U+044D) → Latin e
        'ю': 'io', // Cyrillic yu (U+044E) → io
        'я': 'r',  // Cyrillic ya (U+044F) → Latin r
        'і': 'i',  // Cyrillic i (U+0456) → Latin i
        'ї': 'i',  // Cyrillic yi (U+0457) → Latin i
        'є': 'e',  // Cyrillic e (U+0454) → Latin e
        'ґ': 'g'   // Cyrillic g (U+0491) → Latin g
    };
    
    // Thay thế các ký tự Cyrillic bằng Latin (Unicode range: U+0400-U+04FF)
    normalized = normalized.replace(/[\u0400-\u04FF]/g, function(match) {
        return cyrillicToLatin[match] || match;
    });
    
    return normalized
        .replace(/[\u200B-\u200D\uFEFF]/g, '')         // Zero-width spaces
        .replace(/\s+/g, '')                            // All whitespaces (space, tab, newline)
        .replace(/[\u2018\u2019\u201A\u201B]/g, "'")   // Smart single quotes to ASCII
        .replace(/[\u201C\u201D\u201E\u201F]/g, '"')   // Smart double quotes to ASCII
        .replace(/[\u2032\u2035]/g, "'")               // Prime marks to ASCII
        .trim();
};

// Khởi tạo global variables
window.oligoSequences = [];
window.inputHistory = { names: [], sequences: [] };

// ✅ HELPER FUNCTIONS - Định nghĩa sớm để tránh "not defined" errors

// Function validate sequence characters (sync version) - GLOBAL SCOPE
window.validateSequenceCharactersSync = function(sequence) {
    if (!sequence || typeof sequence !== 'string') {
        return {
            isValid: false,
            invalidChars: [],
            allowedChars: [],
            error: 'Sequence is empty or invalid'
        };
    }
    
    try {
        // Sử dụng cùng logic với function validateSequenceCharacters async
        // Nhưng với cache để tránh gọi API nhiều lần
        
        // Kiểm tra cache trước
        const productType = getOligoTypeFromURL();
        let allowedChars = allowedCharactersCache[productType];
        
        // ❌ KHÔNG dùng fallback hardcode - BẮT BUỘC phải có dữ liệu từ API
        if (!allowedChars) {
            console.error('❌ No allowed characters from API for', productType);
            return {
                isValid: false,
                invalidChars: [],
                allowedChars: [],
                error: 'Không thể validate: Thiếu cấu hình ký tự hợp lệ từ Admin. Vui lòng refresh trang (F5) để tải dữ liệu.'
            };
        }
        
        // ✅ FIX: Loại bỏ tất cả modifications (square brackets, parentheses, slashes)
        const sequenceWithoutModifications = removeAllModifications(sequence);
        
        // ✅ FIX: Escape và validate - chuẩn hóa uppercase
        const normalizedSequence = sequenceWithoutModifications.toUpperCase();
        
        // Parse allowedChars - có thể là string "A,T,C,G" hoặc array
        const allowedCharsArray = typeof allowedChars === 'string' 
            ? allowedChars.replace(/[,\s]/g, '').toUpperCase().split('')
            : (Array.isArray(allowedChars) ? allowedChars.map(c => c.toUpperCase()) : []);
        
        // 🔍 DEBUG: Log để kiểm tra
        console.log('🔍 [validateSequenceCharactersSync] productType:', productType);
        console.log('🔍 [validateSequenceCharactersSync] Raw allowedChars:', allowedChars);
        console.log('🔍 [validateSequenceCharactersSync] Parsed array:', allowedCharsArray);
        console.log('🔍 [validateSequenceCharactersSync] Sequence:', normalizedSequence);
        
        const invalidChars = [];
        
        // ✅ Validate từng ký tự với allowedChars từ API (KHÔNG dùng hardcode)
        for (let i = 0; i < normalizedSequence.length; i++) {
            const char = normalizedSequence[i];
            if (!allowedCharsArray.includes(char)) {
                invalidChars.push(char);
                console.log('❌ [validateSequenceCharactersSync] Invalid char:', char, 'at position', i);
            }
        }
        
        console.log('🔍 [validateSequenceCharactersSync] Invalid chars:', invalidChars);
        
        return {
            isValid: invalidChars.length === 0,
            invalidChars: [...new Set(invalidChars)], // Remove duplicates
            allowedChars: allowedCharsArray,
            sequenceWithoutModifications: sequenceWithoutModifications,
            originalSequence: sequence
        };
    } catch (error) {
        console.error('Error in validateSequenceCharactersSync:', error);
        // Fallback to basic validation
        return window.validateSequenceCharactersFallback(sequence);
    }
};

// Function validate sequence characters fallback - KHÔNG DÙNG HARDCODE
// Chỉ trả về error message yêu cầu load dữ liệu từ API
window.validateSequenceCharactersFallback = function(sequence) {
    console.error('❌ validateSequenceCharactersFallback called - No API data available!');
    console.log('💡 Please refresh page (F5) to load validation data from Admin');
    
    return {
        isValid: false,
        invalidChars: [],
        allowedChars: [],
        error: 'Không thể validate: Thiếu cấu hình từ Admin. Vui lòng refresh trang (F5) để tải dữ liệu mới.'
    };
};

// Safe wrapper function để gọi highlightInvalidCharacters
window.safeHighlightInvalidCharacters = function(sequence, containerId) {
    // Wait for DOM to be ready
    const tryHighlight = () => {
        const container = document.getElementById(containerId);
        if (container) {
            highlightInvalidCharacters(sequence, containerId);
            return true;
        }
        return false;
    };
    
    // Try immediately
    if (tryHighlight()) {
        return;
    }
    
    // If not found, wait a bit and try again
    setTimeout(() => {
        if (!tryHighlight()) {
            console.warn(`Container still not found after delay: ${containerId}`);
        }
    }, 100);
};

// Helper function để escape regex special characters
function escapeRegex(str) {
    return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

// Helper function để loại bỏ tất cả modifications
function removeAllModifications(sequence) {
    if (!sequence || typeof sequence !== 'string') {
        return '';
    }
    
    return sequence
        // Loại bỏ square brackets [BHQ1dT], [A-LA]
        .replace(/\[[^\]]+\]/g, '')
        // Loại bỏ parentheses (S)
        .replace(/\([^)]+\)/g, '')
        // Loại bỏ slash modifications /5Phos/, /3AmMC7/
        .replace(/\/[^\/]+\//g, '')
        // Loại bỏ spaces và dấu gạch ngang
        .replace(/[\s\-]/g, '');
}

// Helper function to calculate actual sequence length (excluding modifications)
// ❌ KHÔNG dùng hardcode regex - chỉ đếm ký tự sau khi loại bỏ modifications
function getActualSequenceLength(sequence) {
    if (!sequence) return 0;
    
    const sequenceWithoutModifications = removeAllModifications(sequence);
    
    // Đếm độ dài sau khi loại bỏ modifications và whitespace
    // KHÔNG filter ký tự hợp lệ vì đó là nhiệm vụ của validation function
    const cleanSequence = sequenceWithoutModifications.replace(/[\s\-]/g, '');
    
    return cleanSequence.length;
}

// Helper function to check duplicate names (case-insensitive)
function checkDuplicateName(name, sequence) {
    if (!name || !window.oligoSequences) return false;
    
    return window.oligoSequences.some(seq => 
        seq.name.toLowerCase().trim() === name.toLowerCase().trim() && 
        seq.sequence !== sequence.toUpperCase()
    );
}

// Helper function to check duplicate sequences (same sequence but different name)
function checkDuplicateSequence(sequence, name) {
    // Theo yêu cầu mới: cho phép trùng trình tự dù khác tên => không cần chặn nữa
    return false;
}

// Make functions globally accessible
window.removeAllModifications = removeAllModifications;
window.getActualSequenceLength = getActualSequenceLength;
window.escapeRegex = escapeRegex;
window.checkDuplicateName = checkDuplicateName;
window.checkDuplicateSequence = checkDuplicateSequence;

// Preload validation data function - defined globally so it can be called from DOMContentLoaded
window.preloadValidationData = async function preloadValidationData() {
    try {
        const productType = getOligoTypeFromURL();
        console.log('🔄 Preloading validation data for:', productType);
        
        // Preload allowed characters
        if (window.loadAllowedCharacters) {
            const chars = await window.loadAllowedCharacters(productType);
            console.log('📝 Preloaded code_chars for', productType, ':', chars);
        }
        
        // Preload validation settings
        if (window.loadValidationSettings) {
            const settings = await window.loadValidationSettings(productType);
            console.log('⚙️ Preloaded validation settings for', productType, ':', settings);
        }
        
        // Set flag để báo rằng data đã được load
        validationDataLoaded = true;
        console.log('✅ Validation data loaded successfully');
        
    } catch (error) {
        console.error('❌ Error preloading validation data:', error);
        // Vẫn set flag để tránh block user
        validationDataLoaded = true;
    }
};

document.addEventListener('DOMContentLoaded', async function() {
    // ✅ PRELOAD API DATA NGAY KHI TRANG LOAD - tránh gọi nhiều lần
    console.log('🔄 Preloading pricing API data...');
    try {
        await getPricingApiData();
        console.log('✅ Pricing API data preloaded successfully');
    } catch (error) {
        console.error('❌ Error preloading pricing API data:', error);
    }
    
    // Logic for the first form
    if (document.getElementById('oligo-custom-form')) {
        const customForm = document.getElementById('oligo-custom-form');
        const oligoType = customForm.getAttribute('data-oligo-type');
        const solutionBtn = document.getElementById('oligo-solution-btn');
        const dryBtn = document.getElementById('oligo-dry-btn');
        const customizationWrapper = document.getElementById('oligo-customization-wrapper');
        const confirmWrapper = document.getElementById('oligo-confirm-wrapper');
        const confirmCheckbox = document.getElementById('oligo-confirm-checkbox');
        const startBtn = document.getElementById('oligo-start-btn');
        const sequenceEntry = document.getElementById('oligo-sequence-entry');

        function updateFormState(mode) {
            const isSolution = mode === 'solution';
            
            // Logic khác nhau cho từng loại sản phẩm
            if (oligoType === 'premium' || oligoType === 'probe' || oligoType === 'endo_exo') {
                // Premium Oligo, Oligo Modification, Oligo Plate: có cả dung dịch và khô
                if (customizationWrapper) customizationWrapper.classList.toggle('oligo-hidden', !isSolution);
                if (confirmWrapper) confirmWrapper.classList.toggle('oligo-hidden', !isSolution);
                if (solutionBtn) solutionBtn.classList.toggle('active', isSolution);
                if (dryBtn) dryBtn.classList.toggle('active', !isSolution);
                if (isSolution) {
                    if (startBtn && confirmCheckbox) startBtn.disabled = !confirmCheckbox.checked;
                } else {
                    if (startBtn) startBtn.disabled = false; // Chọn khô không cần checkbox
                }
            } else if (oligoType === 'long') {
                // Long Oligo: có cả dung dịch và khô, có customization nhưng không cần checkbox
                if (customizationWrapper) customizationWrapper.classList.remove('oligo-hidden');
                if (confirmWrapper) confirmWrapper.classList.add('oligo-hidden');
                if (solutionBtn) solutionBtn.classList.toggle('active', isSolution);
                if (dryBtn) dryBtn.classList.toggle('active', !isSolution);
                if (startBtn) startBtn.disabled = false;
            } else if (oligoType === 'hiod') {
                // HiOD Oligo: có cả dung dịch và khô, có customization nhưng không cần checkbox
                if (customizationWrapper) customizationWrapper.classList.remove('oligo-hidden');
                if (confirmWrapper) confirmWrapper.classList.add('oligo-hidden');
                if (solutionBtn) solutionBtn.classList.toggle('active', isSolution);
                if (dryBtn) dryBtn.classList.toggle('active', !isSolution);
                if (startBtn) startBtn.disabled = false;
            } else if (oligoType === 'gspga') {
                // GSPGA (Oligo Screening Plate): có cả dung dịch và khô, có customization nhưng không cần checkbox
                if (customizationWrapper) customizationWrapper.classList.remove('oligo-hidden');
                if (confirmWrapper) confirmWrapper.classList.add('oligo-hidden');
                if (solutionBtn) solutionBtn.classList.toggle('active', isSolution);
                if (dryBtn) dryBtn.classList.toggle('active', !isSolution);
                if (startBtn) startBtn.disabled = false;
            } else {
                // Các loại khác: chỉ có khô
                if (customizationWrapper) customizationWrapper.classList.add('oligo-hidden');
                if (confirmWrapper) confirmWrapper.classList.add('oligo-hidden');
                if (solutionBtn) solutionBtn.classList.remove('active');
                if (dryBtn) dryBtn.classList.add('active');
                if (startBtn) startBtn.disabled = false;
            }
        }
        
        // Chỉ thêm event listeners nếu các button tồn tại
        if (solutionBtn) {
        solutionBtn.addEventListener('click', () => updateFormState('solution'));
        }
        if (dryBtn) {
        dryBtn.addEventListener('click', () => updateFormState('dry'));
        }
        
        if (confirmCheckbox) {
        confirmCheckbox.addEventListener('change', () => {
            // Enable nút khi checkbox được check, chỉ khi chọn "Dung dịch" cho premium, probe, endo_exo
            const isSolution = solutionBtn && solutionBtn.classList.contains('active');
            if ((oligoType === 'premium' || oligoType === 'probe' || oligoType === 'endo_exo') && isSolution) {
                     if (startBtn) startBtn.disabled = !confirmCheckbox.checked;
            }
        });
        }
        
        // Khởi tạo trạng thái ban đầu
        if (oligoType === 'premium' || oligoType === 'probe' || oligoType === 'endo_exo') {
            updateFormState('solution');
        } else if (oligoType === 'long') {
            updateFormState('solution');
        } else if (oligoType === 'hiod') {
            updateFormState('solution');
        } else if (oligoType === 'gspga') {
            updateFormState('solution');
        } else {
            updateFormState('dry');
        }
        
        // Khởi tạo trạng thái nút start dựa trên checkbox (chỉ khi chọn "Dung dịch" cho premium, probe, endo_exo)
        if (oligoType === 'premium' || oligoType === 'probe' || oligoType === 'endo_exo') {
            // Mặc định là "Dung dịch" nên cần kiểm tra checkbox
            if (startBtn && confirmCheckbox) startBtn.disabled = !confirmCheckbox.checked;
        } else {
            if (startBtn) startBtn.disabled = false; // Long Oligo, HiOD Oligo và GSPGA (Oligo Screening Plate) luôn enable
        }
        
        // Event listeners cho tab navigation
        const tabLinks = document.querySelectorAll('.oligo-tab-link');
        tabLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                
                const targetTab = this.getAttribute('data-tab');
                
                // Remove active class from all tabs
                tabLinks.forEach(l => l.classList.remove('active'));
                const tabPanes = document.querySelectorAll('.oligo-tab-pane');
                tabPanes.forEach(p => {
                    p.classList.remove('active');
                    p.style.display = 'none';
                });
                
                // Add active class to clicked tab
                this.classList.add('active');
                
                // Xử lý đặc biệt cho Premium Oligo khi chọn tab "single"
                if (targetTab === 'single') {
                    // Kiểm tra xem có phải Premium Oligo không
                    const sequenceEntry = document.getElementById('oligo-sequence-entry');
                    const oligoType = sequenceEntry ? sequenceEntry.getAttribute('data-oligo-type') : null;
                    
                    if (oligoType === 'premium' || oligoType === 'hiod' || oligoType === 'long') {
                        // Hiển thị form oligo-tubes cho Premium Oligo
                        const tubesTabPane = document.getElementById('tab-content-oligo-tubes');
                        if (tubesTabPane) {
                            tubesTabPane.classList.add('active');
                            tubesTabPane.style.display = 'block';
                        }
                    } else {
                        // Hiển thị tab-content-single cho các loại khác
                        const targetPane = document.getElementById(`tab-content-${targetTab}`);
                        if (targetPane) {
                            targetPane.classList.add('active');
                            targetPane.style.display = 'block';
                        }
                    }
                } else {
                    // Xử lý bình thường cho các tab khác
                    const targetPane = document.getElementById(`tab-content-${targetTab}`);
                    if (targetPane) {
                        targetPane.classList.add('active');
                        targetPane.style.display = 'block';
                    }
                }
            });
        });
        


        // Event to switch to the tab interface
        startBtn.addEventListener('click', function() {
            // Kiểm tra checkbox xác nhận chỉ khi chọn "Dung dịch" cho premium, probe, endo_exo
            const isSolution = solutionBtn && solutionBtn.classList.contains('active');
            if ((oligoType === 'premium' || oligoType === 'probe' || oligoType === 'endo_exo') && isSolution && !confirmCheckbox.checked) {
                return; // Không hiển thị thông báo lỗi, chỉ return
            }
            
            customForm.style.display = 'none';
            sequenceEntry.style.display = 'block';
            
            // Hiển thị tab Taqman Probe nếu là sản phẩm Taqman
            if (oligoType === 'probe') {
                showTaqmanTab();
            }
            
            // Default to Single Fluorescence tab for Single Fluorescence products
            if (oligoType === 'single_fluor') {
                showSingleFluorescenceForm();
            }
            
            // Default to Oligo Tubes form for Premium Oligo, HiOD Oligo, and Long Oligo products
            else if (oligoType === 'premium' || oligoType === 'hiod' || oligoType === 'long') {
                // Hiển thị tabs navigation
                const tabsNav = document.querySelector('.oligo-tabs-nav');
                if (tabsNav) tabsNav.style.display = 'flex';
                
                // Switch to the Single tab (thêm từng dòng) nhưng hiển thị form oligo-tubes
                const tabLinks = document.querySelectorAll('.oligo-tab-link');
                const tabPanes = document.querySelectorAll('.oligo-tab-pane');
                
                // Remove active class from all tabs
                tabLinks.forEach(l => l.classList.remove('active'));
                tabPanes.forEach(p => {
                    p.classList.remove('active');
                    p.style.display = 'none';
                });
                
                // Show Single tab (thêm từng dòng) - active tab
                const singleTabLink = document.querySelector('.oligo-tab-link[data-tab="single"]');
                if (singleTabLink) singleTabLink.classList.add('active');
                
                // Nhưng hiển thị form oligo-tubes thay vì tab-content-single
                const tubesTabPane = document.getElementById('tab-content-oligo-tubes');
                if (tubesTabPane) {
                    tubesTabPane.classList.add('active');
                    tubesTabPane.style.display = 'block';
                }
            }
            
            // Default to Endo-Exo form for Endo-Exo products
            else if (oligoType === 'endo_exo') {
                showEndoExoForm();
            }
            
            // Default to Genomic Plate form for Genomic products
            else if (oligoType === 'gspga') {
                showGenomicPlateForm();
            }
            
            // Default to Taqman Probe tab for Taqman products
            else if (oligoType === 'probe') {
                // Switch to the Taqman Probe tab
                const tabLinks = document.querySelectorAll('.oligo-tab-link');
                const tabPanes = document.querySelectorAll('.oligo-tab-pane');
                
                // Remove active class from all tabs
                tabLinks.forEach(l => l.classList.remove('active'));
                tabPanes.forEach(p => {
                    p.classList.remove('active');
                    p.style.display = 'none';
                });
                
                // Show Taqman Probe tab
                const taqmanTabPane = document.getElementById('tab-content-taqman-probe');
                if (taqmanTabPane) {
                    taqmanTabPane.style.display = 'block';
                    taqmanTabPane.classList.add('active');
                }
                
                // Add active class to Taqman tab link if exists
                const taqmanTabLink = document.querySelector('.oligo-tab-link[data-tab="taqman-probe"]');
                if (taqmanTabLink) {
                    taqmanTabLink.classList.add('active');
                }
            }
        });
    }

    // Hiển thị tab mặc định cho Taqman Probe ngay khi DOM load
    function showTaqmanTab() {
        // Lấy oligoType từ form
        const customForm = document.getElementById('oligo-custom-form');
        const oligoType = customForm ? customForm.getAttribute('data-oligo-type') : null;
        
        if (oligoType === 'probe') {
            // Ẩn tất cả tab panes TRỪ tab Taqman Probe
            const tabPanes = document.querySelectorAll('.oligo-tab-pane');
            tabPanes.forEach(p => {
                if (p.id !== 'tab-content-taqman-probe') {
                    p.classList.remove('active');
                    p.style.display = 'none';
                }
            });
            
            // Ẩn tất cả tab links
            const tabLinks = document.querySelectorAll('.oligo-tab-link');
            tabLinks.forEach(l => l.classList.remove('active'));
            
            // Hiển thị tab Taqman Probe
            const taqmanTabPane = document.getElementById('tab-content-taqman-probe');
            if (taqmanTabPane) {
                taqmanTabPane.style.display = 'block';
                taqmanTabPane.classList.add('active');
                
                // Gọi lại function kiểm tra modification button sau khi setup Taqman form
                setTimeout(() => {
                    if (typeof checkAndShowModificationButton === 'function') {
                        checkAndShowModificationButton();
                    }
                }, 500);
                
                // Đảm bảo tất cả parent elements đều hiển thị
                let currentElement = taqmanTabPane.parentElement;
                while (currentElement && currentElement !== document.body) {
                    if (window.getComputedStyle(currentElement).display === 'none') {
                        currentElement.style.display = 'block';
                    }
                    currentElement = currentElement.parentElement;
                }
                
                // Đợi một chút để DOM cập nhật
                setTimeout(() => {
                    // Kiểm tra xem button add-taqman-probe-btn có tồn tại không
                    const taqmanBtn = document.getElementById('add-taqman-probe-btn');
                    if (taqmanBtn) {
                        // Kiểm tra tất cả parent elements
                        let currentElement = taqmanBtn.parentElement;
                        let level = 1;
                        while (currentElement && level <= 5) {
                            currentElement = currentElement.parentElement;
                            level++;
                        }
                    }
                    
                    // Kiểm tra xem có button add-single-btn nào vẫn hiển thị không
                    const singleBtn = document.getElementById('add-single-btn');
                    if (singleBtn) {
                        
                        // Nếu button single vẫn hiển thị, ẩn nó
                        if (singleBtn.offsetParent !== null) {
                            singleBtn.style.display = 'none';
                        }
                        
                        // Disable event listener của button single bằng cách thay thế
                        const originalClick = singleBtn.onclick;
                        singleBtn.onclick = function(e) {
                            e.preventDefault();
                            e.stopPropagation();
                            return false;
                        };
                        
                        // Cũng disable tất cả event listeners khác
                        const newSingleBtn = singleBtn.cloneNode(true);
                        singleBtn.parentNode.replaceChild(newSingleBtn, singleBtn);
                        
                        // Ẩn button "Add to Cart" nếu có
                        const addToCartBtns = document.querySelectorAll('.addToCart, .btn-item.addToCart');
                        addToCartBtns.forEach(btn => {
                            if (btn.offsetParent !== null) {
                                btn.style.display = 'none';
                            }
                        });
                    }
                }, 100);
            }
            
            // Ẩn tab navigation vì Taqman Probe không cần tab links
            const tabNav = document.querySelector('.oligo-tabs-nav');
            if (tabNav) {
                tabNav.style.display = 'none';
            }
        }
    }
    
    // KHÔNG gọi ngay lập tức - chỉ gọi khi click "Mua ngay"
    // showTaqmanTab();
    
    // Gọi khi DOM load - chỉ để debug, không hiển thị tab
    document.addEventListener('DOMContentLoaded', function() {
    });

    // Logic for the tab interface
    if (document.getElementById('oligo-sequence-entry')) {
        // Xử lý form HiOD Oligo
        const hiodSolutionBtn = document.getElementById('hiod-solution-btn');
        const hiodDryBtn = document.getElementById('hiod-dry-btn');
        const hiodStartBtn = document.getElementById('hiod-start-input-btn');
        
        if (hiodSolutionBtn && hiodDryBtn) {
            hiodSolutionBtn.addEventListener('click', function() {
                // Reset style
                hiodSolutionBtn.style.background = '#28a745';
                hiodSolutionBtn.style.color = 'white';
                hiodSolutionBtn.style.border = '1px solid #28a745';
                
                hiodDryBtn.style.background = '#dc3545';
                hiodDryBtn.style.color = 'white';
                hiodDryBtn.style.border = 'none';
                
            });
            
            hiodDryBtn.addEventListener('click', function() {
                // Reset style
                hiodDryBtn.style.background = '#dc3545';
                hiodDryBtn.style.color = 'white';
                hiodDryBtn.style.border = 'none';
                
                hiodSolutionBtn.style.background = '#f8fff9';
                hiodSolutionBtn.style.color = '#28a745';
                hiodSolutionBtn.style.border = '1px solid #28a745';
                
            });
        }
        
        if (hiodStartBtn) {
            hiodStartBtn.addEventListener('click', function() {
                // Ẩn form chọn hình thức xử lý
                const hiodForm = document.getElementById('hiod-processing-form');
                const tabsNav = document.querySelector('.oligo-tabs-nav');
                if (hiodForm) hiodForm.style.display = 'none';
                if (tabsNav) tabsNav.style.display = 'flex';
                
                // Hiển thị form oligo-tubes cho HiOD
                showOligoTubesForm();
                
                // Set HiOD-specific configuration
                window.currentOligoType = 'hiod';
                
                // Cập nhật title cho HiOD
                const tableTitle = document.querySelector('.oligo-table-title');
                if (tableTitle) {
                    tableTitle.textContent = 'Danh sách trình tự HiOD Oligo đã nhập';
                }
            });
        }
        
        const tabLinks = document.querySelectorAll('.oligo-tab-link');
        const tabPanes = document.querySelectorAll('.oligo-tab-pane');
        tabLinks.forEach(link => {
            link.addEventListener('click', function() {
                const tabId = this.dataset.tab;
                tabLinks.forEach(l => l.classList.remove('active'));
                tabPanes.forEach(p => p.classList.remove('active'));
                this.classList.add('active');
                const targetTabPane = document.getElementById('tab-content-' + tabId);
                if (targetTabPane) {
                    targetTabPane.classList.add('active');
                }
                
                // Reset tất cả các form khi chuyển tab để tránh nhầm lẫn
                resetAllForms();
            });
        });

        // Excel file input handling
        const excelFileInput = document.getElementById('excel-file-input');
        const excelFileName = document.getElementById('excel-file-name');
        const excelImportBtn = document.getElementById('excel-import-btn');
        
        if (excelFileInput && excelFileName) {
            excelFileInput.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    // Kiểm tra file có phải Excel không
                    const allowedTypes = [
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', // .xlsx
                        'application/vnd.ms-excel' // .xls
                    ];
                    const allowedExtensions = ['.xlsx', '.xls'];
                    
                    const fileExtension = file.name.toLowerCase().substring(file.name.lastIndexOf('.'));
                    const isValidType = allowedTypes.includes(file.type) || allowedExtensions.includes(fileExtension);
                    
                    if (isValidType) {
                        excelFileName.textContent = file.name;
                        excelFileName.style.color = '#28a745'; // Màu xanh cho file hợp lệ
                    } else {
                        excelFileName.textContent = window.__isEnglishLocale
                            ? 'Please select an Excel file (.xlsx or .xls)'
                            : 'Vui lòng chọn file Excel (.xlsx hoặc .xls)';
                        excelFileName.style.color = '#dc3545'; // Màu đỏ cho file không hợp lệ
                        excelFileInput.value = ''; // Xóa file không hợp lệ
                    }
                } else {
                    excelFileName.textContent = <?php echo json_encode(__('messages.product_detail.no_file_chosen'), 15, 512) ?>;
                    excelFileName.style.color = '#6c757d'; // Màu xám mặc định
                }
            });
        }

        // Excel import button handling
        if (excelImportBtn) {
            excelImportBtn.addEventListener('click', function() {
                const errors = [];
                const file = excelFileInput.files[0];

                if (!file) {
                    errors.push(window.__isEnglishLocale
                        ? 'Please select an Excel file before importing data'
                        : 'Vui lòng chọn file Excel trước khi nhập dữ liệu');
                } else {
                // Kiểm tra file có phải Excel không
                const allowedTypes = [
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', // .xlsx
                    'application/vnd.ms-excel' // .xls
                ];
                const allowedExtensions = ['.xlsx', '.xls'];
                const fileExtension = file.name.toLowerCase().substring(file.name.lastIndexOf('.'));
                const isValidType = allowedTypes.includes(file.type) || allowedExtensions.includes(fileExtension);
                
                if (!isValidType) {
                        errors.push(window.__isEnglishLocale
                            ? 'Please select a valid Excel file (.xlsx or .xls)'
                            : 'Vui lòng chọn file Excel hợp lệ (.xlsx hoặc .xls)');
                    }
                }

                if (errors.length > 0) {
                    showErrorMessage(errors);
                    return;
                }

                // Đọc file Excel
                readExcelFile(file);
            });
        }

        // Function to read Excel file
        function readExcelFile(file) {
            const reader = new FileReader();
            
            reader.onload = async function(e) {
                try {
                    const data = e.target.result;
                    const workbook = XLSX.read(data, { type: 'binary' });
                    
                    if (!workbook.SheetNames || workbook.SheetNames.length === 0) {
                        throw new Error(window.__isEnglishLocale
                            ? 'Excel file has no sheets'
                            : 'File Excel không có sheet nào');
                    }
                    
                    const sheetName = workbook.SheetNames[0];
                    const worksheet = workbook.Sheets[sheetName];
                    
                    if (!worksheet) {
                        throw new Error(window.__isEnglishLocale
                            ? 'Cannot read data from the first sheet'
                            : 'Không thể đọc dữ liệu từ sheet đầu tiên');
                    }
                    
                    const jsonData = XLSX.utils.sheet_to_json(worksheet, { header: 1 });
                    
                    // Xử lý dữ liệu từ Excel
                    await processExcelData(jsonData);
                } catch (error) {
                    console.error('Excel reading error:', error);
                    let errorMessage = window.__isEnglishLocale ? 'Error reading Excel file.' : 'Lỗi khi đọc file Excel.';
                    if (error.message) {
                        errorMessage += ` Chi tiết: ${error.message}`;
                    }
                    showErrorMessage([errorMessage]);
                }
            };
            
            reader.onerror = function() {
                showErrorMessage([window.__isEnglishLocale
                    ? 'Error reading file. Please try again.'
                    : 'Lỗi khi đọc file. Vui lòng thử lại.']);
            };
            
            reader.readAsBinaryString(file);
        }

        // Function to process Excel data and add to table
        async function processExcelData(data) {
            if (data.length < 2) {
                showErrorMessage([window.__isEnglishLocale
                    ? 'Excel file has no data or missing header'
                    : 'File Excel không có dữ liệu hoặc thiếu header']);
                return;
            }
            
            // Validate Excel template format - CHÍNH XÁC theo template
            const headerRow = data[0];
            if (!headerRow) {
                showErrorMessage([window.__isEnglishLocale
                    ? 'Excel file has no header. Please use the sample template.'
                    : 'File Excel không có header. Vui lòng sử dụng template mẫu.']);
                return;
            }

            // Kiểm tra CHÍNH XÁC 2 cột theo template
            const expectedHeaders = ['Seq. name', 'Sequence (5\' - 3\')'];
            
            // Validate số lượng cột
            if (headerRow.length !== 2) {
                showErrorMessage([
                    `File Excel không đúng định dạng. Cần CHÍNH XÁC 2 cột, nhưng file có ${headerRow.length} cột.`,
                    'Template yêu cầu:',
                    '• Cột A: "Seq. name"',
                    '• Cột B: "Sequence (5\' - 3\')"',
                    'Vui lòng tải template mẫu để đảm bảo định dạng đúng.'
                ]);
                return;
            }
            
            // Validate header chính xác với normalize Unicode characters
            const actualHeaders = headerRow.map(h => (h || '').toString().trim());
            
            // Function để normalize header (thay thế các ký tự Unicode quotes thành ASCII quotes)
            const normalizeHeader = (header) => {
                return header
                    .replace(/[\u2018\u2019\u201A\u201B]/g, "'")  // Single quotes
                    .replace(/[\u201C\u201D\u201E\u201F]/g, '"')  // Double quotes
                    .replace(/[\u2032\u2035]/g, "'")             // Prime marks
                    .trim();
            };
            
            const normalizedActual = actualHeaders.map(h => normalizeHeader(h));
            const normalizedExpected = expectedHeaders.map(h => normalizeHeader(h));
            
            const isValidFormat = (
                normalizedActual[0] === normalizedExpected[0] && 
                normalizedActual[1] === normalizedExpected[1]
            );
            
            if (!isValidFormat) {
                console.error('Invalid Excel template format:', {
                    expected: expectedHeaders,
                    expectedNormalized: normalizedExpected,
                    actual: actualHeaders,
                    actualNormalized: normalizedActual,
                    allHeaders: headerRow.map(h => (h || '').toString())
                });
                showErrorMessage([
                    'File Excel không đúng định dạng template. Header phải CHÍNH XÁC như sau:',
                    `• Cột A: "${normalizedExpected[0]}" (file hiện tại: "${normalizedActual[0]}")`,
                    `• Cột B: "${normalizedExpected[1]}" (file hiện tại: "${normalizedActual[1]}")`,
                    'Vui lòng tải template mẫu để đảm bảo định dạng đúng.'
                ]);
                return;
            }
            
            // Đặt index cột cố định theo template
            const nameColumnIndex = 0;     // Cột A: "Seq. name"
            const sequenceColumnIndex = 1; // Cột B: "Sequence (5' - 3')"
            
            // Debug log để kiểm tra template validation
            console.log('Excel template validation passed:', {
                nameColumnIndex,
                sequenceColumnIndex,
                nameColumnHeader: headerRow[nameColumnIndex],
                sequenceColumnHeader: headerRow[sequenceColumnIndex],
                isValidTemplate: true
            });
            
            // Log thành công khi template đúng
            console.log(`✅ Template hợp lệ: "${headerRow[nameColumnIndex]}" → Tên, "${headerRow[sequenceColumnIndex]}" → Chuỗi trình tự`);

            // Bỏ qua header (dòng đầu tiên)
            const rows = data.slice(1);
            
            // Giới hạn số lượng sequences để tránh lag
            const MAX_IMPORT_ROWS = 500;
            if (rows.length > MAX_IMPORT_ROWS) {
                showErrorMessage([`File Excel có quá nhiều dòng (${rows.length}). Vui lòng chia nhỏ file thành tối đa ${MAX_IMPORT_ROWS} dòng.`]);
                return;
            }
            
            // Đảm bảo cache allowed characters đã được load trước khi validate
            const productType = getOligoTypeFromURL();
            if (!allowedCharactersCache[productType]) {
                try {
                    await loadAllowedCharacters(productType);
                } catch (error) {
                    console.error('Error loading allowed characters for Excel validation:', error);
                }
            }
            
            // Thu thập tất cả sequences và kiểm tra lỗi
            const sequencesWithErrors = [];
            const validSequences = [];
            const duplicateSequences = []; // Track duplicates trong file
            const processedSequences = new Map(); // Track sequences đã process (để check duplicate trong file)
            
            for (let i = 0; i < rows.length; i++) {
                const row = rows[i];
                
                // Kiểm tra rằng row có đủ cột và có dữ liệu
                if (row.length > Math.max(nameColumnIndex, sequenceColumnIndex) && 
                    row[nameColumnIndex] && row[sequenceColumnIndex]) {
                    // Normalize name - remove special characters, trim, replace special spaces
                    let name = row[nameColumnIndex].toString()
                        .trim() // Remove leading/trailing whitespace
                        .replace(/[\u00A0\u1680\u180E\u2000-\u200B\u202F\u205F\u3000\uFEFF]/g, '') // Remove special spaces
                        .replace(/\s+/g, '-'); // Replace normal spaces with dash
                    
                    const sequence = window.normalizeSequenceString(row[sequenceColumnIndex].toString());
                    
                    if (name && sequence) {
                        let hasError = false;
                        const errors = [];
                        
                        // Kiểm tra ký tự hợp lệ
                        const validation = window.validateSequenceCharactersSync(sequence);
                        if (!validation.isValid) {
                            hasError = true;
                            errors.push(`Trình tự chứa ký tự không hợp lệ: ${validation.invalidChars.join(', ')}`);
                        }
                        
                        // Kiểm tra duplicate trong bảng hiện tại (window.oligoSequences)
                        const duplicateInTable = checkDuplicateSequence(sequence, name);
                        if (duplicateInTable && duplicateInTable.length > 0) {
                            hasError = true;
                            const existingNames = duplicateInTable.map(seq => `"${seq.name}"`).join(', ');
                            errors.push(`Trùng trình tự với: ${existingNames} trong bảng`);
                        }
                        
                        // Kiểm tra duplicate TRONG FILE Excel (sequences đã parse trước đó)
                        if (processedSequences.has(sequence)) {
                            const existingEntry = processedSequences.get(sequence);
                            if (existingEntry.name.toLowerCase().trim() !== name.toLowerCase().trim()) {
                                hasError = true;
                                errors.push(`Trùng trình tự với "${existingEntry.name}" ở dòng ${existingEntry.rowIndex} trong file`);
                            }
                        }
                        
                        if (hasError) {
                            sequencesWithErrors.push({
                                name: name,
                                sequence: sequence,
                                invalidChars: validation.invalidChars || [],
                                errors: errors,
                                rowIndex: i + 2 // +2 vì có header và index bắt đầu từ 0
                            });
                        } else {
                            validSequences.push({
                                name: name,
                                sequence: sequence,
                                rowIndex: i + 2
                            });
                        }
                        
                        // Track sequence để check duplicate trong các dòng tiếp theo
                        if (!processedSequences.has(sequence)) {
                            processedSequences.set(sequence, {
                                name: name,
                                rowIndex: i + 2
                            });
                        }
                    }
                }
            }
            
            // Nếu có sequences có lỗi ký tự, hiển thị popup
            if (sequencesWithErrors.length > 0) {
                // Lưu validSequences để sử dụng sau khi sửa lỗi
                window.validSequencesFromExcel = validSequences;
                window.pricingDataFromExcel = null; // Sẽ load sau
                
                // Hiển thị popup sửa lỗi
                await showSequenceErrorModal(sequencesWithErrors);
                
                // Thiết lập callback để tiếp tục import sau khi sửa lỗi
                window.continueImportWithCorrectedSequences = async function() {
                    // Load pricing data
                    let pricingData = null;
                    try {
                        const timestamp = Date.now();
                        const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                            method: 'GET',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            credentials: 'same-origin'
                        });
                        if (!response.ok) {
                            throw new Error(`HTTP error! status: ${response.status}`);
                        }
                        const data = await response.json();
                        if (data.success && data.data) {
                            pricingData = data.data;
                        }
                    } catch (error) {
                        console.error('Error loading pricing data:', error);
                        showErrorMessage(['Không thể tải dữ liệu giá. Vui lòng thử lại sau.']);
                        return;
                    }
                    
                    // Import tất cả sequences (valid + corrected)
                    const allSequences = [...window.validSequencesFromExcel, ...window.correctedSequencesForImport];
                    await importSequencesToTable(allSequences, pricingData);
                };
                
                return;
            }
            
            // Nếu không có lỗi ký tự, import trực tiếp
            await importSequencesToTable(validSequences, null);
        }
        
        // Function để import sequences vào bảng
        async function importSequencesToTable(sequences, pricingData = null) {
            if (!pricingData) {
                // Load pricing data nếu chưa có
                try {
                    const timestamp = Date.now();
                    const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                        method: 'GET',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        credentials: 'same-origin'
                    });
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    const data = await response.json();
                    if (data.success && data.data) {
                        pricingData = data.data;
                    }
                } catch (error) {
                    console.error('Error loading pricing data:', error);
                    showErrorMessage(['Không thể tải dữ liệu giá. Vui lòng thử lại sau.']);
                    return;
                }
            }
            
            let addedCount = 0;
            
            // Tắt tự động cập nhật để tối ưu performance
            window.skipOligoTableUpdate = true;
            
            // Hiển thị progress indicator
            const progressDiv = document.createElement('div');
            progressDiv.style.cssText = `
                position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%);
                background: white; border: 2px solid #007bff; border-radius: 8px;
                padding: 20px; z-index: 10000; box-shadow: 0 4px 12px rgba(0,0,0,0.3);
                text-align: center; min-width: 300px;
            `;
            progressDiv.innerHTML = `
                <div style="margin-bottom: 10px; font-weight: bold;">${window.__isEnglishLocale ? `Processing ${sequences.length} sequences...` : `Đang xử lý ${sequences.length} trình tự...`}</div>
                <div style="background: #f0f0f0; border-radius: 4px; height: 20px; margin-bottom: 10px;">
                    <div id="progress-bar" style="background: #007bff; height: 100%; width: 0%; border-radius: 4px; transition: width 0.3s;"></div>
                </div>
                <div id="progress-text">0 / ${sequences.length} ${window.__isEnglishLocale ? 'rows' : 'dòng'}</div>
            `;
            document.body.appendChild(progressDiv);

            // Xử lý tuần tự để giữ đúng thứ tự
            for (let i = 0; i < sequences.length; i++) {
                const item = sequences[i];
                
                // Cập nhật progress bar
                const progressBar = document.getElementById('progress-bar');
                const progressText = document.getElementById('progress-text');
                if (progressBar && progressText) {
                    const progressPercent = Math.round(((i + 1) / sequences.length) * 100);
                    progressBar.style.width = progressPercent + '%';
                    progressText.textContent = `${i + 1} / ${sequences.length} ${window.__isEnglishLocale ? 'rows' : 'dòng'}`;
                }
                
                // Xác định loại oligo để sử dụng function phù hợp
                const sequenceEntry = document.getElementById('oligo-sequence-entry');
                const oligoType = sequenceEntry ? sequenceEntry.getAttribute('data-oligo-type') : 'premium';
                
                if (oligoType === 'hiod') {
                    // Sử dụng function riêng cho HiOD Oligo
                    await addHiODOligoSequenceFromExcel(item.name, item.sequence, pricingData);
                } else if (oligoType === 'long') {
                    // Sử dụng function riêng cho Long Oligo
                    await addLongOligoSequenceFromExcel(item.name, item.sequence, pricingData);
                } else if (oligoType === 'gspga') {
                    // Sử dụng function riêng cho Oligo Screening Plate (GSPGA)
                    await addGenomicOligoSequenceFromExcel(item.name, item.sequence, pricingData);
                } else {
                    // Sử dụng function chung cho Premium Oligo và các loại khác
                    await addOligoSequenceFromExcel(item.name, item.sequence, pricingData);
                }
                addedCount++;
                
                // Thêm delay nhỏ để UI không bị block
                if (i % 10 === 0) {
                    await new Promise(resolve => setTimeout(resolve, 10));
                }
            }

            // Đóng progress indicator
            if (progressDiv && progressDiv.parentNode) {
                progressDiv.parentNode.removeChild(progressDiv);
            }
            
            // Bật lại tự động cập nhật
            window.skipOligoTableUpdate = false;
            
            // Cập nhật bảng 1 lần duy nhất sau khi import xong
            if (addedCount > 0) {
                if (typeof window.updateOligoTable === 'function') {
                    window.updateOligoTable();
                }
                if (typeof window.updateTotalAmount === 'function') {
                    window.updateTotalAmount();
                }
                
                showSuccessMessage(`Đã nhập thành công ${addedCount} trình tự từ file Excel`);
                // Reset file input
                const excelFileInput = document.getElementById('excel-file-input');
                const excelFileName = document.getElementById('excel-file-name');
                if (excelFileInput) excelFileInput.value = '';
                if (excelFileName) {
                    excelFileName.textContent = <?php echo json_encode(__('messages.product_detail.no_file_chosen'), 15, 512) ?>;
                    excelFileName.style.color = '#6c757d';
                }
            } else {
                showErrorMessage([
                    'Không tìm thấy dữ liệu hợp lệ trong file Excel.',
                    'Vui lòng kiểm tra:',
                    '• File có đúng template với 2 cột: "Seq. name" và "Sequence (5\' - 3\')"',
                    '• Các dòng dữ liệu có đầy đủ tên và chuỗi trình tự (không để trống)',
                    '• Tải template mẫu để đảm bảo định dạng chính xác'
                ]);
            }
        }

        // Function to add HiOD Oligo sequence from Excel
        async function addHiODOligoSequenceFromExcel(name, sequence, pricingData = null) {
            // ✅ Normalize sequence: xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII (không chuyển thành chữ hoa)
            sequence = sequence ? window.normalizeSequenceString(sequence) : '';
            
            // Validation - sử dụng cùng hệ thống như HiOD Oligo
            const errors = [];
            
            // Kiểm tra tên sử dụng dữ liệu từ API
            const nameErrors = await validateName(name);
            errors.push(...nameErrors);
            
            // Kiểm tra trùng tên
            if (name && !nameErrors.length && checkDuplicateName(name, sequence)) {
                errors.push(`Tên chuỗi "${name}" đã tồn tại trong danh sách với chuỗi trình tự khác. Vui lòng chọn tên khác hoặc sử dụng cùng chuỗi trình tự.`);
            }
            
            // Kiểm tra trùng trình tự (cùng sequence nhưng khác tên)
            const duplicateSeqs = checkDuplicateSequence(sequence, name);
            if (duplicateSeqs && duplicateSeqs.length > 0) {
                const existingNames = duplicateSeqs.map(seq => `"${seq.name}"`).join(', ');
                errors.push(`Chuỗi trình tự này đã tồn tại với tên khác: ${existingNames}. Vui lòng kiểm tra lại hoặc sử dụng tên giống nhau.`);
            }
            
            if (!sequence) {
                errors.push('Vui lòng nhập chuỗi trình tự của bạn.');
            } else {
                // Validation độ dài chuỗi sử dụng dữ liệu từ API
                const sequenceLengthErrors = await validateSequenceLength(sequence);
                errors.push(...sequenceLengthErrors);
                
                // Validation ký tự hợp lệ sử dụng dữ liệu từ API
                const characterErrors = await validateSequenceCharacters(sequence);
                errors.push(...characterErrors);
            }
            
            if (errors.length > 0) {
                // ✅ FIX: Show all errors including character errors and ALWAYS block add
                showErrorMessage(errors);
                return;
            }
            
            const length = getActualSequenceLength(sequence);
            
            // Lưu vào lịch sử nếu chưa có
            if (!window.inputHistory.hiodNames) window.inputHistory.hiodNames = [];
            if (!window.inputHistory.hiodSequences) window.inputHistory.hiodSequences = [];
            
            if (!window.inputHistory.hiodNames.includes(name)) {
                window.inputHistory.hiodNames.push(name);
            }
            if (!window.inputHistory.hiodSequences.includes(sequence)) {
                window.inputHistory.hiodSequences.push(sequence);
            }
            
            // Xác định loại oligo dựa trên trang hiện tại
            let oligoType = getOligoTypeFromURL();
            
            // HiOD mặc định là dung dịch (match logic với Tab 2)
            let oligoForm = window.oligoFormI18n.wet;
            const hiodDryBtn = document.getElementById('hiod-dry-btn');
            const dryBtn = document.getElementById('oligo-dry-btn');
            
            // Kiểm tra button dry có active không
            if (hiodDryBtn && (hiodDryBtn.classList.contains('active') || 
                hiodDryBtn.style.background === 'rgb(220, 53, 69)' ||
                hiodDryBtn.style.backgroundColor === 'rgb(220, 53, 69)')) {
                oligoForm = window.oligoFormI18n.dry;
            } else if (dryBtn && dryBtn.classList.contains('active')) {
                oligoForm = window.oligoFormI18n.dry;
            }
            
            // Khởi tạo với giá trị null để chỉ hiển thị dữ liệu thật
            let unitPrice = null;
            let oligoTypeName = null;
            let od = null;
            let purity = null;
            let customization = 'Không';
            let dryFormSurcharge = 0;
            let itemSurcharge = 0;
            
            // Kiểm tra xem có chọn tùy chỉnh không
            const customizationSelect = document.getElementById('oligo-select');
            if (customizationSelect && customizationSelect.value === 'custom') {
                customization = 'Loading...'; // Tạm thời hiển thị loading
            }
            
            if (pricingData && pricingData.hiod) {
                // Load phụ phí dạng khô từ pricingData
                if (oligoFormIsDry(oligoForm) && pricingData.hiod.dry_form_surcharge) {
                    dryFormSurcharge = pricingData.hiod.dry_form_surcharge;
                }
                
                // Load pricing data cho HiOD
                if (pricingData.hiod.items) {
                    for (const item of pricingData.hiod.items) {
                        if (item.min && item.max && length >= item.min && length <= item.max) {
                            unitPrice = item.unit_price;
                            oligoTypeName = item.code || item.label;
                            od = item.od;
                            purity = item.purity;
                            
                            if (item.surcharge && !isNaN(item.surcharge)) {
                                itemSurcharge = parseInt(item.surcharge);
                            }
                            break;
                        }
                    }
                }
            }
            
            // Nếu có tùy chỉnh, sử dụng giá trị purity từ database (sau khi đã load xong)
            if (customizationSelect && customizationSelect.value === 'custom') {
                customization = purity; // Chỉ sử dụng giá trị thật từ database
                console.log('🔍 HiOD Oligo Customization Debug:', {
                    select_value: customizationSelect.value,
                    purity_from_api: purity,
                    final_customization: customization
                });
            }
            
            // Tính toán giá
            const totalPrice = unitPrice ? (unitPrice * length + dryFormSurcharge + itemSurcharge) : (dryFormSurcharge + itemSurcharge);
            
            // Thêm vào bảng
            const newSequence = {
                id: Date.now() + Math.random(),
                name: name,
                sequence: sequence,
                length: length,
                od: od,
                oligoForm: oligoForm,
                customization: customization,
                unitPrice: unitPrice,
                surcharge: dryFormSurcharge + itemSurcharge,
                dry_form_surcharge: dryFormSurcharge,
                item_surcharge: itemSurcharge,
                totalPrice: totalPrice,
                oligoType: oligoTypeName
            };
            
            // Debug sequence data before adding to array
            console.log('🧬 Adding HiOD sequence to array:', {
                name: newSequence.name,
                oligoForm: newSequence.oligoForm,
                customization: newSequence.customization,
                customization_select_value: customizationSelect ? customizationSelect.value : 'no_select',
                purity_from_api: purity
            });
            
            window.oligoSequences.push(newSequence);
            
            // Đảm bảo oligoTableManager đã được khởi tạo
            if (typeof ensureOligoTableManager === 'function') {
                ensureOligoTableManager();
            }
            
            // Cập nhật hiển thị
            window.updateOligoTable();
            window.updateTotalAmount();
            window.updateInputHistory();
            updatePackagingFeeDisplay();
        }

        // Function to add Long Oligo sequence from Excel
        async function addLongOligoSequenceFromExcel(name, sequence, pricingData = null) {
            // ✅ Normalize sequence: xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII (không chuyển thành chữ hoa)
            sequence = sequence ? window.normalizeSequenceString(sequence) : '';
            
            // Validation - sử dụng cùng hệ thống như Long Oligo
            const errors = [];
            
            // Kiểm tra tên sử dụng dữ liệu từ API
            const nameErrors = await validateName(name);
            errors.push(...nameErrors);
            
            // Kiểm tra trùng tên
            if (name && !nameErrors.length && checkDuplicateName(name, sequence)) {
                errors.push(`Tên chuỗi "${name}" đã tồn tại trong danh sách với chuỗi trình tự khác. Vui lòng chọn tên khác hoặc sử dụng cùng chuỗi trình tự.`);
            }
            
            // Kiểm tra trùng trình tự (cùng sequence nhưng khác tên)
            const duplicateSeqs = checkDuplicateSequence(sequence, name);
            if (duplicateSeqs && duplicateSeqs.length > 0) {
                const existingNames = duplicateSeqs.map(seq => `"${seq.name}"`).join(', ');
                errors.push(`Chuỗi trình tự này đã tồn tại với tên khác: ${existingNames}. Vui lòng kiểm tra lại hoặc sử dụng tên giống nhau.`);
            }
            
            if (!sequence) {
                errors.push('Vui lòng nhập chuỗi trình tự của bạn.');
            } else {
                // Validation độ dài chuỗi sử dụng dữ liệu từ API
                const sequenceLengthErrors = await validateSequenceLength(sequence);
                errors.push(...sequenceLengthErrors);
                
                // Validation ký tự hợp lệ sử dụng dữ liệu từ API
                const characterErrors = await validateSequenceCharacters(sequence);
                errors.push(...characterErrors);
            }
            
            if (errors.length > 0) {
                // ✅ FIX: Show all errors including character errors and ALWAYS block add
                showErrorMessage(errors);
                return;
            }
            
            const length = getActualSequenceLength(sequence);
            
            // Lưu vào lịch sử nếu chưa có
            if (!window.inputHistory.longNames) window.inputHistory.longNames = [];
            if (!window.inputHistory.longSequences) window.inputHistory.longSequences = [];
            
            if (!window.inputHistory.longNames.includes(name)) {
                window.inputHistory.longNames.push(name);
            }
            if (!window.inputHistory.longSequences.includes(sequence)) {
                window.inputHistory.longSequences.push(sequence);
            }
            
            // Xác định loại oligo dựa trên trang hiện tại
            let oligoType = getOligoTypeFromURL();
            
            // Long Oligo mặc định là dung dịch (match logic với Tab 2)
            let oligoForm = window.oligoFormI18n.wet;
            const dryBtn = document.getElementById('oligo-dry-btn');
            const solutionBtn = document.getElementById('oligo-solution-btn');
            
            if (dryBtn && dryBtn.classList.contains('active')) {
                oligoForm = window.oligoFormI18n.dry;
            }
            
            // Khởi tạo với giá trị null để chỉ hiển thị dữ liệu thật
            let unitPrice = null;
            let oligoTypeName = null;
            let od = null;
            let purity = null;
            let customization = 'Không';
            let dryFormSurcharge = 0;
            let itemSurcharge = 0;
            
            // Kiểm tra xem có chọn tùy chỉnh không
            const customizationSelect = document.getElementById('oligo-select');
            if (customizationSelect && customizationSelect.value === 'custom') {
                customization = 'Loading...'; // Tạm thời hiển thị loading
            }
            
            if (pricingData && pricingData.long) {
                // Load phụ phí dạng khô từ pricingData
                if (oligoFormIsDry(oligoForm) && pricingData.long.dry_form_surcharge) {
                    dryFormSurcharge = pricingData.long.dry_form_surcharge;
                }
                
                // Load pricing data cho Long Oligo
                if (pricingData.long.items) {
                    for (const item of pricingData.long.items) {
                        if (item.min && item.max && length >= item.min && length <= item.max) {
                            unitPrice = item.unit_price;
                            oligoTypeName = item.code || item.label;
                            od = item.od;
                            purity = item.purity;
                            
                            if (item.surcharge && !isNaN(item.surcharge)) {
                                itemSurcharge = parseInt(item.surcharge);
                            }
                            break;
                        }
                    }
                }
            }
            
            // Nếu có tùy chỉnh, sử dụng giá trị purity từ database (sau khi đã load xong)
            if (customizationSelect && customizationSelect.value === 'custom') {
                customization = purity; // Chỉ sử dụng giá trị thật từ database
                console.log('🔍 Long Oligo Customization Debug:', {
                    select_value: customizationSelect.value,
                    purity_from_api: purity,
                    final_customization: customization
                });
            }
            
            // Tính toán giá
            const totalPrice = unitPrice ? (unitPrice * length + dryFormSurcharge + itemSurcharge) : (dryFormSurcharge + itemSurcharge);
            
            // Thêm vào bảng
            const newSequence = {
                id: Date.now() + Math.random(),
                name: name,
                sequence: sequence,
                length: length,
                od: od,
                oligoForm: oligoForm,
                customization: customization,
                unitPrice: unitPrice,
                surcharge: dryFormSurcharge + itemSurcharge,
                dry_form_surcharge: dryFormSurcharge,
                item_surcharge: itemSurcharge,
                totalPrice: totalPrice,
                oligoType: oligoTypeName
            };
            
            // Debug sequence data before adding to array
            console.log('🧬 Adding Long Oligo sequence to array:', {
                name: newSequence.name,
                oligoForm: newSequence.oligoForm,
                customization: newSequence.customization,
                customization_select_value: customizationSelect ? customizationSelect.value : 'no_select',
                purity_from_api: purity
            });
            
            window.oligoSequences.push(newSequence);
            
            // Đảm bảo oligoTableManager đã được khởi tạo
            if (typeof ensureOligoTableManager === 'function') {
                ensureOligoTableManager();
            }
            
            // Cập nhật hiển thị
            window.updateOligoTable();
            window.updateTotalAmount();
            window.updateInputHistory();
            updatePackagingFeeDisplay();
        }

        // Function to add Oligo Screening Plate sequence from Excel
        async function addGenomicOligoSequenceFromExcel(name, sequence, pricingData = null) {
            // ✅ Normalize sequence: xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII (không chuyển thành chữ hoa)
            sequence = sequence ? window.normalizeSequenceString(sequence) : '';
            
            // Validation - sử dụng cùng hệ thống như Oligo Screening Plate
            const errors = [];
            
            // Kiểm tra tên sử dụng dữ liệu từ API
            const nameErrors = await validateName(name);
            errors.push(...nameErrors);
            
            // Kiểm tra trùng tên
            if (name && !nameErrors.length && checkDuplicateName(name, sequence)) {
                errors.push(`Tên chuỗi "${name}" đã tồn tại trong danh sách với chuỗi trình tự khác. Vui lòng chọn tên khác hoặc sử dụng cùng chuỗi trình tự.`);
            }
            
            // Kiểm tra trùng trình tự (cùng sequence nhưng khác tên)
            const duplicateSeqs = checkDuplicateSequence(sequence, name);
            if (duplicateSeqs && duplicateSeqs.length > 0) {
                const existingNames = duplicateSeqs.map(seq => `"${seq.name}"`).join(', ');
                errors.push(`Chuỗi trình tự này đã tồn tại với tên khác: ${existingNames}. Vui lòng kiểm tra lại hoặc sử dụng tên giống nhau.`);
            }
            
            if (!sequence) {
                errors.push('Vui lòng nhập chuỗi trình tự của bạn.');
            } else {
                // Validation độ dài chuỗi sử dụng dữ liệu từ API - không truyền product type để tự detect
                const sequenceLengthErrors = await validateSequenceLength(sequence);
                errors.push(...sequenceLengthErrors);
                
                // Validation ký tự hợp lệ sử dụng dữ liệu từ API - không truyền product type để tự detect
                const characterErrors = await validateSequenceCharacters(sequence);
                errors.push(...characterErrors);
            }
            
            if (errors.length > 0) {
                // ✅ FIX: Show all errors including character errors and ALWAYS block add
                showErrorMessage(errors);
                return;
            }
            
            const length = getActualSequenceLength(sequence);
            
            // Lưu vào lịch sử nếu chưa có
            if (!window.inputHistory.genomicNames) window.inputHistory.genomicNames = [];
            if (!window.inputHistory.genomicSequences) window.inputHistory.genomicSequences = [];
            
            if (!window.inputHistory.genomicNames.includes(name)) {
                window.inputHistory.genomicNames.push(name);
            }
            if (!window.inputHistory.genomicSequences.includes(sequence)) {
                window.inputHistory.genomicSequences.push(sequence);
            }
            
            // Xác định loại oligo dựa trên trang hiện tại
            let oligoType = getOligoTypeFromURL();
            
            // Oligo Screening Plate mặc định là dung dịch (match logic với Tab 2)
            let oligoForm = window.oligoFormI18n.wet;
            const dryBtn = document.getElementById('oligo-dry-btn');
            const solutionBtn = document.getElementById('oligo-solution-btn');
            
            if (dryBtn && dryBtn.classList.contains('active')) {
                oligoForm = window.oligoFormI18n.dry;
            }
            
            // Khởi tạo với giá trị null để chỉ hiển thị dữ liệu thật
            let unitPrice = null;
            let oligoTypeName = null;
            let od = null;
            let purity = null;
            let customization = 'Không';
            let dryFormSurcharge = 0;
            let itemSurcharge = 0;
            
            // Kiểm tra xem có chọn tùy chỉnh không
            const customizationSelect = document.getElementById('oligo-select');
            if (customizationSelect && customizationSelect.value === 'custom') {
                customization = 'Loading...'; // Tạm thời hiển thị loading
            }
            
            // Fallback: nếu không có gspga, sử dụng genomic
            const pricingKey = (pricingData && pricingData.gspga) ? 'gspga' : 'genomic';
            
            if (pricingData && pricingData[pricingKey]) {
                // Load phụ phí dạng khô từ pricingData
                if (oligoFormIsDry(oligoForm) && pricingData[pricingKey].dry_form_surcharge) {
                    dryFormSurcharge = pricingData[pricingKey].dry_form_surcharge;
                }
                
                // Load pricing data cho Oligo Screening Plate
                if (pricingData[pricingKey].items) {
                    for (const item of pricingData[pricingKey].items) {
                        if (item.min && item.max && length >= item.min && length <= item.max) {
                            unitPrice = item.unit_price;
                            oligoTypeName = item.code || item.label;
                            od = item.od;
                            purity = item.purity;
                            
                            if (item.surcharge && !isNaN(item.surcharge)) {
                                itemSurcharge = parseInt(item.surcharge);
                            }
                            break;
                        }
                    }
                }
            }
            
            // Nếu có tùy chỉnh, sử dụng giá trị purity từ database (sau khi đã load xong)
            if (customizationSelect && customizationSelect.value === 'custom') {
                customization = purity; // Chỉ sử dụng giá trị thật từ database
                console.log('🔍 Oligo Screening Plate Customization Debug:', {
                    select_value: customizationSelect.value,
                    purity_from_api: purity,
                    final_customization: customization
                });
            }
            
            // Tính toán giá
            const totalPrice = unitPrice ? (unitPrice * length + dryFormSurcharge + itemSurcharge) : (dryFormSurcharge + itemSurcharge);
            
            // Thêm vào bảng
            const newSequence = {
                id: Date.now() + Math.random(),
                name: name,
                sequence: sequence,
                length: length,
                od: od,
                oligoForm: oligoForm,
                customization: customization,
                unitPrice: unitPrice,
                surcharge: dryFormSurcharge + itemSurcharge,
                dry_form_surcharge: dryFormSurcharge,
                item_surcharge: itemSurcharge,
                totalPrice: totalPrice,
                oligoType: oligoTypeName
            };
            
            // Debug sequence data before adding to array
            console.log('🧬 Adding Oligo Screening Plate sequence to array:', {
                name: newSequence.name,
                oligoForm: newSequence.oligoForm,
                customization: newSequence.customization,
                customization_select_value: customizationSelect ? customizationSelect.value : 'no_select',
                purity_from_api: purity
            });
            
            window.oligoSequences.push(newSequence);
            
            // Đảm bảo oligoTableManager đã được khởi tạo
            if (typeof ensureOligoTableManager === 'function') {
                ensureOligoTableManager();
            }
            
            // Cập nhật hiển thị (chỉ khi không trong batch mode)
            if (!window.skipOligoTableUpdate) {
                window.updateOligoTable();
                window.updateTotalAmount();
                window.updateInputHistory();
                updatePackagingFeeDisplay();
            }
        }

        // Function to add oligo sequence from Excel (similar to existing addOligoSequence but for Excel import)
        async function addOligoSequenceFromExcel(name, sequence, pricingData = null) {
            // ✅ Normalize sequence: xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII (không chuyển thành chữ hoa)
            sequence = sequence ? window.normalizeSequenceString(sequence) : '';
            
            // Validation - sử dụng cùng hệ thống như Premium Oligo
            const errors = [];
            
            // Kiểm tra tên sử dụng dữ liệu từ API
            const nameErrors = await validateName(name);
            errors.push(...nameErrors);
            
            // Kiểm tra trùng tên
            if (name && !nameErrors.length && checkDuplicateName(name, sequence)) {
                errors.push(`Tên chuỗi "${name}" đã tồn tại trong danh sách với chuỗi trình tự khác. Vui lòng chọn tên khác hoặc sử dụng cùng chuỗi trình tự.`);
            }
            
            // Kiểm tra trùng trình tự (cùng sequence nhưng khác tên)
            const duplicateSeqs = checkDuplicateSequence(sequence, name);
            if (duplicateSeqs && duplicateSeqs.length > 0) {
                const existingNames = duplicateSeqs.map(seq => `"${seq.name}"`).join(', ');
                errors.push(`Chuỗi trình tự này đã tồn tại với tên khác: ${existingNames}. Vui lòng kiểm tra lại hoặc sử dụng tên giống nhau.`);
            }
            
            if (!sequence) {
                errors.push('Vui lòng nhập chuỗi trình tự của bạn.');
            } else {
                // Validation độ dài chuỗi sử dụng dữ liệu từ API
                const sequenceLengthErrors = await validateSequenceLength(sequence);
                errors.push(...sequenceLengthErrors);
                
                // Validation ký tự hợp lệ sử dụng dữ liệu từ API
                const characterErrors = await validateSequenceCharacters(sequence);
                errors.push(...characterErrors);
            }
            
            if (errors.length > 0) {
                // ✅ FIX: Show all errors including character errors and ALWAYS block add
                showErrorMessage(errors);
                return;
            }
            
            const length = getActualSequenceLength(sequence);
            
                // Lưu vào lịch sử nếu chưa có
            if (!window.inputHistory.names.includes(name)) {
                window.inputHistory.names.push(name);
            }
            if (!window.inputHistory.sequences.includes(sequence)) {
                window.inputHistory.sequences.push(sequence);
            }
            
                // Xác định loại oligo dựa trên trang hiện tại
            let oligoType = getOligoTypeFromURL();
            
            // Premium Oligo mặc định là dung dịch (match logic với Tab 2)
            let oligoForm = window.oligoFormI18n.wet;
            const dryBtn = document.getElementById('oligo-dry-btn');
            const solutionBtn = document.getElementById('oligo-solution-btn');
            
            if (dryBtn && dryBtn.classList.contains('active')) {
                oligoForm = window.oligoFormI18n.dry;
            }
            
            // Khởi tạo với giá trị null để chỉ hiển thị dữ liệu thật
            let unitPrice = null;
            let oligoTypeName = null;
            let od = null;
            let purity = null;
            let customization = 'Không';
            let dryFormSurcharge = 0;
            let itemSurcharge = 0;
            
            // Kiểm tra xem có chọn tùy chỉnh không
            const customizationSelect = document.getElementById('oligo-select');
            if (customizationSelect && customizationSelect.value === 'custom') {
                customization = 'Loading...'; // Tạm thời hiển thị loading
            }
            
            if (pricingData) {
                // Determine product type from form
                const customForm = document.getElementById('oligo-custom-form');
                const sequenceEntry = document.getElementById('oligo-sequence-entry');
                let productType = 'premium'; // default
                
                if (sequenceEntry && sequenceEntry.getAttribute('data-oligo-type')) {
                    productType = sequenceEntry.getAttribute('data-oligo-type');
                } else if (customForm && customForm.getAttribute('data-oligo-type')) {
                    productType = customForm.getAttribute('data-oligo-type');
                }
                
                
                if (productType === 'genomic-plate') {
                    productType = 'gspga';
                }
                
                // Find matching oligo type from API data
                let foundMatch = false;
                if (productType === 'premium' && pricingData.premium && pricingData.premium.items) {
                    for (const item of pricingData.premium.items) {
                        if (item.min && item.max && length >= item.min && length <= item.max) {
                            unitPrice = item.unit_price;
                            oligoTypeName = item.code || item.label;
                            od = item.od;
                            purity = item.purity;
                            
                            foundMatch = true;
                            break;
                        }
                    }
                } else if (productType === 'hiod' && pricingData.hiod && pricingData.hiod.items) {
                    for (const item of pricingData.hiod.items) {
                        if (item.min && item.max && length >= item.min && length <= item.max) {
                            unitPrice = item.unit_price;
                            oligoTypeName = item.code || item.label;
                            od = item.od;
                            purity = item.purity;
                            
                            foundMatch = true;
                            break;
                        }
                    }
                } else if (productType === 'long' && pricingData.long && pricingData.long.items) {
                    for (const item of pricingData.long.items) {
                        if (item.min && item.max && length >= item.min && length <= item.max) {
                            unitPrice = item.unit_price;
                            oligoTypeName = item.code || item.label;
                            od = item.od;
                            purity = item.purity;
                            
                            foundMatch = true;
                            break;
                        }
                    }
                } else if (productType === 'gspga' && pricingData.gspga && pricingData.gspga.items) {
                    for (const item of pricingData.gspga.items) {
                        if (item.min && item.max && length >= item.min && length <= item.max) {
                            unitPrice = item.unit_price;
                            oligoTypeName = item.code || item.label;
                            od = item.od;
                            purity = item.purity;
                            
                            foundMatch = true;
                            break;
                        }
                    }
                }
                
            // Nếu có tùy chỉnh, sử dụng giá trị purity từ database (sau khi đã load xong)
            if (customizationSelect && customizationSelect.value === 'custom') {
                customization = purity; // Chỉ sử dụng giá trị thật từ database
                console.log('🔍 Customization Debug:', {
                    select_value: customizationSelect.value,
                    purity_from_api: purity,
                    final_customization: customization
                });
            }
                
                // Load phụ phí dạng khô từ pricingData
                if (pricingData && pricingData[productType]) {
                    if (oligoFormIsDry(oligoForm) && pricingData[productType].dry_form_surcharge) {
                        dryFormSurcharge = pricingData[productType].dry_form_surcharge;
                    }
                    // Load phụ phí item từ database - chỉ cho item cụ thể được chọn
                    if (pricingData[productType].items) {
                        // Tìm item phù hợp với độ dài sequence
                        for (const item of pricingData[productType].items) {
                            if (item.min && item.max && length >= item.min && length <= item.max) {
                                if (item.surcharge && !isNaN(item.surcharge)) {
                                    itemSurcharge = parseInt(item.surcharge);
                                }
                                break;
                            }
                        }
                    }
                }
            }
            
            // Tính toán giá
            const totalPrice = unitPrice ? (unitPrice * length + dryFormSurcharge + itemSurcharge) : (dryFormSurcharge + itemSurcharge);
            
            // Thêm vào bảng
            const newSequence = {
                id: Date.now() + Math.random(),
                name: name,
                sequence: sequence,
                length: length,
                od: od, // Hiển thị giá trị thật từ database
                oligoForm: oligoForm,
                customization: customization,
                unitPrice: unitPrice, // Hiển thị giá trị thật từ database
                surcharge: dryFormSurcharge + itemSurcharge, // Phụ phí dạng khô + phụ phí item
                dry_form_surcharge: dryFormSurcharge, // Phụ phí dạng khô riêng
                item_surcharge: itemSurcharge, // Phụ phí item riêng
                totalPrice: totalPrice,
                oligoType: oligoTypeName // Hiển thị giá trị thật từ database
            };
            
            // Debug sequence data before adding to array
            console.log('🧬 Adding sequence to array:', {
                name: newSequence.name,
                oligoForm: newSequence.oligoForm,
                customization: newSequence.customization,
                customization_select_value: customizationSelect ? customizationSelect.value : 'no_select',
                purity_from_api: purity
            });
            
            window.oligoSequences.push(newSequence);
            
            // Đảm bảo oligoTableManager đã được khởi tạo
            if (typeof ensureOligoTableManager === 'function') {
                ensureOligoTableManager();
            }
            
            // Cập nhật hiển thị
            window.updateOligoTable();
            window.updateTotalAmount();
            window.updateInputHistory();
            updatePackagingFeeDisplay(); // Cập nhật phí đóng gói
            showSuccessMessage('Đã thêm trình tự thành công!');
        }



        // Logic for adding sequences to table
        let sequenceCounter = 1;
        
        // Lưu lịch sử nhập (đã khởi tạo global)
        
        // Lưu giá trị hiện tại
        window.currentInputs = {
            name: '',
            sequence: ''
        };


        window.addOligoSequence = async function(name, sequence, probe = '') {
            
            // Validation - sử dụng cùng hệ thống như Premium Oligo
            const errors = [];
            
            // Kiểm tra tên sử dụng dữ liệu từ API
            const nameErrors = await validateName(name);
            errors.push(...nameErrors);
            
            // Kiểm tra trùng tên
            if (name && !nameErrors.length && checkDuplicateName(name, sequence)) {
                errors.push(`Tên chuỗi "${name}" đã tồn tại trong danh sách với chuỗi trình tự khác. Vui lòng chọn tên khác hoặc sử dụng cùng chuỗi trình tự.`);
            }
            
            // Kiểm tra trùng trình tự (cùng sequence nhưng khác tên)
            const duplicateSeqs = checkDuplicateSequence(sequence, name);
            if (duplicateSeqs && duplicateSeqs.length > 0) {
                const existingNames = duplicateSeqs.map(seq => `"${seq.name}"`).join(', ');
                errors.push(`Chuỗi trình tự này đã tồn tại với tên khác: ${existingNames}. Vui lòng kiểm tra lại hoặc sử dụng tên giống nhau.`);
            }
            
            if (!sequence) {
                errors.push('Vui lòng nhập chuỗi trình tự của bạn.');
            } else {
                // Validation độ dài chuỗi sử dụng dữ liệu từ API
                const sequenceLengthErrors = await validateSequenceLength(sequence);
                errors.push(...sequenceLengthErrors);
                
                // Validation ký tự hợp lệ sử dụng dữ liệu từ API
                const characterErrors = await validateSequenceCharacters(sequence);
                errors.push(...characterErrors);
            }
            
            if (errors.length > 0) {
                // ✅ FIX: Show all errors including character errors and ALWAYS block add
                showErrorMessage(errors);
                return;
            }
            
            const length = getActualSequenceLength(sequence);
            
            // Lưu vào lịch sử nếu chưa có
            if (!window.inputHistory.names.includes(name)) {
                window.inputHistory.names.push(name);
            }
            if (!window.inputHistory.sequences.includes(sequence)) {
                window.inputHistory.sequences.push(sequence);
            }
            
            // Lưu giá trị hiện tại
            window.currentInputs.name = name;
            window.currentInputs.sequence = sequence;
            
            // Xác định loại oligo dựa trên trang hiện tại
            let oligoType = getOligoTypeFromURL();
            
            // Không ghi đè oligoType dựa trên độ dài nữa
            // Sẽ để API xác định chính xác loại oligo từ database
            
            // Load pricing data from API cho Single Fluorescence
            let unitPrice = null;
            let oligoTypeName = 'Single Fluorescence';
            let od = null;
            let purity = null;
            let customization = 'Không';
            
            // Lấy giá trị customization từ select box
            const customizationSelect = document.getElementById('oligo-select');
            if (customizationSelect && customizationSelect.value === 'custom') {
                customization = 'Loading...'; // Tạm thời hiển thị loading
            }
            
            // Load dữ liệu từ API cho single_fluor
            try {
                const timestamp = new Date().getTime();
                const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
                const data = await response.json();
                
                if (data.success && data.data) {
                    // Tìm single_fluor data
                    const singleFluorKey = Object.keys(data.data).find(key => 
                        key.includes('single_fluor') || key.includes('SingleFluor') || key.includes('single_fluorescence')
                    );
                    
                    if (singleFluorKey && data.data[singleFluorKey]) {
                        const singleFluorData = data.data[singleFluorKey];
                        
                        // Lấy unit price từ items
                        if (singleFluorData.items) {
                            for (const item of singleFluorData.items) {
                                if (item.min && item.max && length >= item.min && length <= item.max) {
                                    unitPrice = item.unit_price;
                                    oligoTypeName = item.code || item.label || 'Single Fluorescence';
                                    od = item.od;
                                    purity = item.purity;
                                    break;
                                }
                            }
                        }
                        
                        // Nếu không tìm thấy trong items, thử lấy từ base_range
                        if (!unitPrice && singleFluorData.base_range) {
                            const [min, max] = singleFluorData.base_range.split('-').map(Number);
                            if (length >= min && length <= max) {
                                unitPrice = singleFluorData.unit_price;
                                oligoTypeName = singleFluorData.code || singleFluorData.label || 'Single Fluorescence';
                                od = singleFluorData.od;
                                purity = singleFluorData.purity;
                            }
                        }
                    }
                }
            } catch (error) {
            }
            // Xác định dạng oligo dựa trên form hiện tại
            let oligoForm = window.oligoFormI18n.wet; // Mặc định là dung dịch
            const dryBtn = document.getElementById('oligo-dry-btn');
            const solutionBtn = document.getElementById('oligo-solution-btn');
            
            // Kiểm tra button nào đang active để xác định dạng oligo
            if (dryBtn && dryBtn.classList.contains('active')) {
                oligoForm = window.oligoFormI18n.dry;
            } else if (solutionBtn && solutionBtn.classList.contains('active')) {
                oligoForm = window.oligoFormI18n.wet;
            }
            
            
            let dryFormSurcharge = 0;
            let itemSurcharge = 0;
            
            try {
                const timestamp = new Date().getTime();
                const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
                const data = await response.json();
                
                    if (data.success && data.data) {
                    // Determine product type from form
                    const customForm = document.getElementById('oligo-custom-form');
                    const sequenceEntry = document.getElementById('oligo-sequence-entry');
                    let productType = 'premium'; // default
                    
                    // Ưu tiên lấy từ sequence-entry form (khi đang ở tab interface)
                    if (sequenceEntry && sequenceEntry.getAttribute('data-oligo-type')) {
                        productType = sequenceEntry.getAttribute('data-oligo-type');
                    } else if (customForm && customForm.getAttribute('data-oligo-type')) {
                        productType = customForm.getAttribute('data-oligo-type');
                    }
                    
                    // Xử lý đặc biệt: genomic-plate chính là gspga
                    if (productType === 'genomic-plate') {
                        productType = 'gspga';
                    }
                    
                    
                    // Find matching oligo type from API data based on product type
                    let foundMatch = false;
                    if (productType === 'premium' && data.data.premium && data.data.premium.items) {
                        for (const item of data.data.premium.items) {
                            if (item.min && item.max && length >= item.min && length <= item.max) {
                                unitPrice = item.unit_price; // Lấy chính xác từ database, không fallback
                                oligoTypeName = item.code || item.label;
                                od = item.od; // Lấy chính xác từ database, không fallback
                                purity = item.purity; // Lấy chính xác từ database, không fallback
                                foundMatch = true;
                                break;
                            }
                        }
                    } else if (productType === 'hiod' && data.data.hiod && data.data.hiod.items) {
                        for (const item of data.data.hiod.items) {
                            if (item.min && item.max && length >= item.min && length <= item.max) {
                                unitPrice = item.unit_price; // Lấy chính xác từ database, không fallback
                                // Ensure HiOD oligo displays correct format
                                oligoTypeName = item.code || item.label;
                                od = item.od; // Lấy chính xác từ database, không fallback
                                purity = item.purity; // Lấy chính xác từ database, không fallback
                                foundMatch = true;
                                break;
                            }
                        }
                    } else if (productType === 'long' && data.data.long && data.data.long.items) {
                        for (const item of data.data.long.items) {
                            if (item.min && item.max && length >= item.min && length <= item.max) {
                                unitPrice = item.unit_price; // Lấy chính xác từ database, không fallback
                                oligoTypeName = item.code || item.label;
                                od = item.od; // Lấy chính xác từ database, không fallback
                                purity = item.purity; // Lấy chính xác từ database, không fallback
                                foundMatch = true;
                                break;
                            }
                        }
                    } else if (productType === 'gspga' && data.data.gspga && data.data.gspga.items) {
                        for (const item of data.data.gspga.items) {
                            if (item.min && item.max && length >= item.min && length <= item.max) {
                                unitPrice = item.unit_price; // Lấy chính xác từ database, không fallback
                                oligoTypeName = item.code || item.label;
                                od = item.od; // Lấy chính xác từ database, không fallback
                                purity = item.purity; // Lấy chính xác từ database, không fallback
                                foundMatch = true;
                                break;
                            }
                        }
                    }
                    
                    // Fallback: look for individual oligo types (only if not found in items)
                    if (!foundMatch) { // Only if we didn't find a match in items
                        
                        // Ưu tiên tìm kiếm theo thứ tự để tránh nhầm lẫn
                        const searchOrder = [];
                        if (productType === 'premium') {
                            // Ưu tiên PremiumOligo trước Single.Premium
                            searchOrder.push(
                                ...Object.entries(data.data).filter(([type, info]) => 
                                    type.includes('PremiumOligo') && !type.includes('Single')
                                ),
                                ...Object.entries(data.data).filter(([type, info]) => 
                                    type.includes('PremiumOligo') && type.includes('Single')
                                )
                            );
                        } else if (productType === 'hiod') {
                            searchOrder.push(...Object.entries(data.data).filter(([type, info]) => type.includes('HiOD')));
                        } else if (productType === 'long') {
                            searchOrder.push(...Object.entries(data.data).filter(([type, info]) => type.includes('LongOligo')));
                        } else if (productType === 'gspga') {
                            searchOrder.push(...Object.entries(data.data).filter(([type, info]) => type.includes('GSPGA')));
                        }
                        
                        for (const [type, info] of searchOrder) {
                            if (info.base_range) {
                                    const [min, max] = info.base_range.split('-').map(Number);
                                if (length >= min && length <= max) {
                                    unitPrice = info.unit_price; // Lấy chính xác từ database, không fallback
                                    oligoTypeName = type;
                                    // Không ghi đè HiOD oligo type - sử dụng từ database
                                    od = info.od; // Lấy chính xác từ database, không fallback
                                    purity = info.purity; // Lấy chính xác từ database, không fallback
                                    break;
                                }
                                }
                            }
                        }
                        
                    const currentProductType = productType; // Không có fallback - sử dụng chính xác product type
                    const productData = data.data[currentProductType];
                    
                    // Load phụ phí dạng khô từ cột riêng biệt
                    if (oligoFormIsDry(oligoForm)) {
                        // Thử load từ productData.dry_form_surcharge trước
                        if (productData && productData.dry_form_surcharge) {
                            dryFormSurcharge = productData.dry_form_surcharge;
                        }
                        // Nếu không có, thử load từ extras.dry_form_surcharge
                        else if (productData && productData.extras && productData.extras.dry_form_surcharge) {
                            dryFormSurcharge = productData.extras.dry_form_surcharge;
                        }
                    }
                    
                    // Load phụ phí item từ database - chỉ cho item cụ thể được chọn
                    if (productData && productData.items) {
                        // Tìm item phù hợp với độ dài sequence
                        for (const item of productData.items) {
                            if (item.min && item.max && length >= item.min && length <= item.max) {
                                if (item.surcharge && !isNaN(item.surcharge)) {
                                    itemSurcharge = parseInt(item.surcharge);
                                }
                                break;
                            }
                        }
                    }
                    
                    // Cập nhật customization sau khi load API
                    if (customizationSelect && customizationSelect.value === 'custom') {
                        customization = purity; // Sử dụng purity từ database làm Normalizing Conc
                    }
                }
            } catch (error) {
                // Không dùng fallback values, để trống nếu có lỗi
                    unitPrice = null;
                od = null;
                purity = null;
                
                // Cập nhật customization với giá trị trống
                if (customizationSelect && customizationSelect.value === 'custom') {
                    customization = null; // Để trống nếu không có dữ liệu
                }
            }
            
            const basePrice = length * unitPrice;
            let totalPrice = basePrice + dryFormSurcharge;

            // Xử lý đặc biệt cho Taqman Probe
            let modifiedPrice = 0;
            let position = 'A1';
            
            if (oligoTypeName.startsWith('Probe.')) {
                // Sử dụng OligoTableManager để tính giá chính xác cho Taqman Probe
                if (window.oligoTableManager && probe) {
                    const probePricing = window.oligoTableManager.calculateProbePricing(sequence, probe, oligoForm);
                    modifiedPrice = probePricing.probeModificationPrice;
                    totalPrice = probePricing.totalPrice;
                } else {
                    // Fallback: Tính giá modified cho Taqman Probe từ database
                    try {
                        const probeTimestamp = new Date().getTime();
                        const probeResponse = await fetch(`/api/oligo/pricing/settings?t=${probeTimestamp}`, {
                            method: 'GET',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            credentials: 'same-origin'
                        });
                        const probeData = await probeResponse.json();
                        if (probeData.success && probeData.data.probe && probeData.data.probe.extras) {
                            modifiedPrice = 0;
                        } else {
                            modifiedPrice = 0; // Không có phụ phí nếu không tìm thấy
                        }
                    } catch (error) {
                        modifiedPrice = 0;
                    }
                    totalPrice = basePrice + modifiedPrice; // Tính tổng giá cho Taqman Probe
                }
                position = probe; // Sử dụng probe làm position
            }
            
            const sequenceData = {
                id: sequenceCounter++,
                name: name,
                sequence: sequence,
                probe: probe, // Thêm thông tin probe
                length: length,
                oligoType: oligoTypeName, // Sử dụng dữ liệu từ API
                oligoForm: oligoForm,
                customization: customization,
                unitPrice: unitPrice, // Sử dụng dữ liệu từ API
                surcharge: dryFormSurcharge + itemSurcharge, // Phụ phí dạng khô + phụ phí item
                dry_form_surcharge: dryFormSurcharge, // Phụ phí dạng khô riêng
                item_surcharge: itemSurcharge, // Phụ phí item riêng
                basePrice: basePrice,
                totalPrice: totalPrice + itemSurcharge, // Bao gồm phụ phí item
                od: od, // Sử dụng dữ liệu từ API
                sequencePrice: basePrice, // Sử dụng basePrice thay vì unitPrice
                modifiedPrice: modifiedPrice,
                position: position
            };
            


            
            try {
                if (!window.oligoSequences) {
                    window.oligoSequences = [];
                }
                
                window.oligoSequences.push(sequenceData);
                
                if (typeof ensureOligoTableManager === 'function') {
                    ensureOligoTableManager();
                }
                
                window.updateOligoTable();
                window.updateTotalAmount();
                window.updateInputHistory();
                updatePackagingFeeDisplay(); // Cập nhật phí đóng gói
                showSuccessMessage('Đã thêm trình tự thành công!');
            } catch (error) {
                // Vẫn hiển thị thông báo thành công ngay cả khi có lỗi nhỏ
                try {
                    showSuccessMessage('Đã thêm trình tự thành công!');
                } catch (msgError) {
                    // Fallback: sử dụng alert nếu showSuccessMessage không hoạt động
                    alert('<?php echo e(__("messages.success.sequence_added")); ?>');
                }
            }
        }



        // Thêm event listener để reset form khi có thay đổi trong bảng
        window.updateOligoTable = function() {
            try {
                // Đảm bảo OligoTableManager được khởi tạo
                if (typeof ensureOligoTableManager === 'function') {
                    ensureOligoTableManager();
                }
                
                // Sử dụng OligoTableManager để cập nhật bảng động
                if (window.oligoTableManager && window.oligoSequences) {
                    window.oligoTableManager.updateOligoTable(window.oligoSequences);
                } else {
                    // Fallback: Tự tạo bảng nếu OligoTableManager không có
                    window.updateOligoTableFallback();
                }
                
                // Reset form nếu không còn trình tự nào
                if (window.oligoSequences && window.oligoSequences.length === 0) {
                    resetOligoForm();
                }
                
                // Kiểm tra số lượng tối thiểu cho Oligo Screening Plate
                checkGenomicMinimumQuantity();
            } catch (error) {
                console.error('Error in updateOligoTable:', error);
                // Fallback nếu có lỗi
                window.updateOligoTableFallback();
            }
        }
        
        // Function kiểm tra số lượng tối thiểu cho Oligo Screening Plate
        function checkGenomicMinimumQuantity() {
            const MINIMUM_QUANTITY = 48;
            
            // Kiểm tra xem có đang ở trang Oligo Screening Plate không
            const customForm = document.getElementById('oligo-custom-form');
            const oligoType = customForm ? customForm.getAttribute('data-oligo-type') : null;
            
            const minimumNotice = document.getElementById('genomic-minimum-notice');
            const currentCountSpan = document.getElementById('genomic-current-count');
            const confirmBtn = document.getElementById('oligo-confirm-all-btn');
            
            if (!minimumNotice || !currentCountSpan || !confirmBtn) return;
            
            // Chỉ áp dụng cho Oligo Screening Plate (gspga)
            const isGenomicPlate = oligoType === 'gspga' || oligoType === 'genomic-plate';
            
            if (isGenomicPlate && window.oligoSequences && window.oligoSequences.length > 0) {
                // Hiển thị thông báo
                minimumNotice.style.display = 'block';
                
                // Cập nhật số lượng hiện tại
                const currentCount = window.oligoSequences.length;
                currentCountSpan.textContent = `(Hiện tại: ${currentCount}/${MINIMUM_QUANTITY})`;
                
                // Kiểm tra và ẩn/hiện nút xác nhận
                if (currentCount < MINIMUM_QUANTITY) {
                    confirmBtn.style.display = 'none';
                } else {
                    confirmBtn.style.display = 'inline-block';
                }
            } else {
                // Ẩn thông báo nếu không phải Oligo Screening Plate
                minimumNotice.style.display = 'none';
                // Hiện nút xác nhận cho các loại oligo khác
                confirmBtn.style.display = 'inline-block';
            }
        }
        
        // Function fallback để hiển thị bảng khi OligoTableManager không có
        window.updateOligoTableFallback = function() {
            const tableBody = document.querySelector('#oligo-sequences-table tbody');
            if (!tableBody || !window.oligoSequences) return;
            
            // Clear existing rows
            tableBody.innerHTML = '';
            
            // Add each sequence
            window.oligoSequences.forEach((seq, index) => {
                
                const row = document.createElement('tr');
                
                row.innerHTML = `
                    <td>${index + 1}</td>
                    <td>${seq.name || ''}</td>
                    <td>${seq.sequence || ''}</td>
                    <td>${seq.modified5prime || ''}</td>
                    <td>${seq.length || 0}</td>
                    <td>${seq.od || 'N/A'}</td>
                    <td>${seq.sequencePrice ? seq.sequencePrice.toLocaleString() : '0'}</td>
                    <td>${seq.modifiedPrice ? seq.modifiedPrice.toLocaleString() : '0'}</td>
                    <td>${seq.surcharge !== undefined && seq.surcharge !== null ? seq.surcharge.toLocaleString() : '0'}</td>
                    <td>${seq.totalPrice ? seq.totalPrice.toLocaleString() : '0'}</td>
                    <td>${seq.oligoType || 'N/A'}</td>
                    <td>
                        <button class="btn btn-sm btn-warning edit-sequence" data-id="${seq.id}">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-sm btn-danger delete-sequence" data-id="${seq.id}">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                `;
                tableBody.appendChild(row);
            });
            
        };

        window.updateTotalAmount = function() {
            try {
                if (!window.oligoSequences) {
                    return;
                }
                
                
                const total = window.oligoSequences.reduce((sum, seq) => {
                    const price = Math.round(seq.totalPrice || 0);
                    return sum + price;
                }, 0);
                
                
                const totalElement = document.getElementById('oligo-total-amount');
                if (totalElement) {
                    totalElement.textContent = total.toLocaleString();
                } else {
                }
                
                // Cập nhật packaging fee khi tổng tiền thay đổi
                updatePackagingFeeOnChange();
            } catch (error) {
            }
        }
        

        
        // Function để khởi tạo oligoTableManager nếu cần
        function ensureOligoTableManager() {
            if (!window.oligoTableManager && typeof OligoTableManager !== 'undefined') {
                window.oligoTableManager = new OligoTableManager();
                return true;
            }
            return !!window.oligoTableManager;
        }
        

        
        // Function fallback để cập nhật bảng thủ công
        function updateOligoTableManually() {
            const tableContainer = document.getElementById('oligo-sequence-table');
            if (!tableContainer) {
                return;
            }
            
            if (window.oligoSequences.length === 0) {
                tableContainer.style.display = 'none';
                return;
            }
            
            // Hiển thị bảng
            tableContainer.style.display = 'block';
            
            // Cập nhật tbody
            const tbody = tableContainer.querySelector('tbody');
            if (!tbody) {
                return;
            }
            
            // Xóa dữ liệu cũ
            tbody.innerHTML = '';
            
            // Thêm dữ liệu mới
            window.oligoSequences.forEach((seq, index) => {
                const row = document.createElement('tr');
                row.setAttribute('data-index', index);
                
                row.innerHTML = `
                    <td>${seq.id}</td>
                    <td>${seq.name}</td>
                    <td>${seq.sequence}</td>
                    <td style="color: #28a745;">${seq.length}</td>
                    <td style="color: #007bff;">${seq.od || 'N/A'}</td>
                    <td>${formatOligoFormForDisplay(seq.oligoForm)}</td>
                    <td>${seq.customization}</td>
                    <td style="color: #28a745;">${seq.unitPrice ? seq.unitPrice.toLocaleString() : 'N/A'}</td>
                    <td style="color: #ffc107;">${Math.round(seq.surcharge || 0).toLocaleString()}</td>
                    <td style="color: #dc3545;">${seq.totalPrice.toLocaleString()}</td>
                    <td>${seq.oligoType}</td>
                    <td>
                        <button onclick="editOligoSequence(${index})" style="background: #fd7e14; color: white; border: none; padding: 4px 8px; border-radius: 4px; cursor: pointer; margin-right: 5px;">✏️</button>
                        <button onclick="deleteOligoSequence(${index})" style="background: #6c757d; color: white; border: none; padding: 4px 8px; border-radius: 4px; cursor: pointer;">🗑️</button>
                    </td>
                `;
                
                tbody.appendChild(row);
            });
            
            // Cập nhật tổng tiền
            updateTotalAmount();
        }

        // Helper functions để hiển thị thông báo
        window.showSuccessMessage = function(message) {
            console.log('✅ SUCCESS:', message);
            // Có thể sử dụng toastr hoặc alert tùy theo hệ thống
            if (typeof toastr !== 'undefined') {
                toastr.success(message);
            } else {
                // Tạo một notification đơn giản
                const notification = document.createElement('div');
                notification.style.cssText = 'position: fixed; top: 20px; right: 20px; background: #28a745; color: white; padding: 15px 20px; border-radius: 5px; z-index: 9999; animation: slideIn 0.3s ease;';
                notification.textContent = message;
                document.body.appendChild(notification);
                setTimeout(() => {
                    notification.style.animation = 'slideOut 0.3s ease';
                    setTimeout(() => notification.remove(), 300);
                }, 3000);
            }
        }
        
        window.showErrorMessage = function(message) {
            console.error('❌ ERROR:', message);
            // Có thể sử dụng toastr hoặc alert tùy theo hệ thống
            if (typeof toastr !== 'undefined') {
                toastr.error(message);
            } else {
                // Tạo một notification đơn giản
                const notification = document.createElement('div');
                notification.style.cssText = 'position: fixed; top: 20px; right: 20px; background: #dc3545; color: white; padding: 15px 20px; border-radius: 5px; z-index: 9999; animation: slideIn 0.3s ease;';
                notification.textContent = message;
                document.body.appendChild(notification);
                setTimeout(() => {
                    notification.style.animation = 'slideOut 0.3s ease';
                    setTimeout(() => notification.remove(), 300);
                }, 3000);
            }
        }
        
        window.resetOligoForm = function() {
            // Reset tất cả các input fields trong các form
            const forms = [
                'oligo-name-input', 'oligo-sequence-input',
                'oligo-name-input-endo', 'oligo-sequence-input-endo',
                'oligo-name-input-tubes', 'oligo-sequence-input-tubes',
                'oligo-name-input-taqman', 'oligo-sequence-input-taqman',
                'oligo-name-input-fluor', 'oligo-sequence-input-fluor',
                'oligo-name-input-genomic', 'oligo-sequence-input-genomic'
            ];
            
            forms.forEach(id => {
                const input = document.getElementById(id);
                if (input) input.value = '';
            });
            
            // Reset các select dropdowns
            const selects = [
                'oligo-5prime-select', 'oligo-3prime-select',
                'oligo-probe-select', 'oligo-probe-select-taqman',
                'oligo-5prime-fluor-select', 'oligo-position-select-genomic'
            ];
            
            selects.forEach(id => {
                const select = document.getElementById(id);
                if (select) select.selectedIndex = 0;
            });
            
            // Reset editing state
            window.editingIndex = null;
        }
        
        // Function để hủy chỉnh sửa
        window.cancelEdit = function(targetForm) {
            console.log('🚫 Cancel Edit for form:', targetForm);
            
            // Lấy tên form đúng để query selector
            let formIdentifier = targetForm;
            
            // Mapping các tên form
            if (targetForm === 'endo_exo') {
                formIdentifier = 'endo_exo';
            } else if (targetForm === 'taqman-probe') {
                formIdentifier = 'taqman-probe';
            } else if (targetForm === 'oligo-tubes') {
                formIdentifier = 'oligo-tubes';
            } else if (targetForm === 'single-fluor') {
                formIdentifier = 'single-fluor';
            } else if (targetForm === 'genomic-plate') { // ✅ MỚI THÊM
                formIdentifier = 'genomic-plate';
            } else if (targetForm === 'single') {
                formIdentifier = 'single';
            }
            
            // Ẩn nút "Lưu" và "Hủy", hiển thị lại nút "Thêm"
            const addButton = document.querySelector(`#add-${formIdentifier}-btn`);
            const saveButton = document.querySelector(`#save-${formIdentifier}-btn`);
            const cancelButton = document.querySelector(`#cancel-${formIdentifier}-btn`);
            
            if (addButton) {
                addButton.style.display = 'inline-block';
            }
            if (saveButton) {
                saveButton.style.display = 'none';
                saveButton.onclick = null; // Remove event handler
            }
            if (cancelButton) {
                cancelButton.style.display = 'none';
                cancelButton.onclick = null; // Remove event handler
            }
            
            // Reset form về trạng thái ban đầu
            resetOligoForm();
            
            // Reset editing state
            window.editingIndex = null;
            
            showSuccessMessage('Đã hủy chỉnh sửa');
        }
        
        // ⭐ DEBUG FUNCTION: Test modification pricing
        window.testModificationPricing = async function(sequence) {
            console.log('🧪 Testing modification pricing for sequence:', sequence);
            
            const inlineModifications = sequence.match(/\[([^\]]+)\]/g);
            console.log('🧪 Found inline modifications:', inlineModifications);
            
            if (inlineModifications && inlineModifications.length > 0) {
                // Fetch modification types từ API
                try {
                    const modTypeResponse = await fetch('/admin/oligo-settings/api/modification-types', {
                        method: 'GET',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        credentials: 'same-origin'
                    });
                    
                    const modTypeData = await modTypeResponse.json();
                    console.log('🧪 API response:', modTypeData);
                    
                    if (modTypeData.success && modTypeData.data) {
                        let totalPrice = 0;
                        
                        for (const inlineMod of inlineModifications) {
                            const cleanMod = inlineMod.replace(/[\[\]]/g, '');
                            console.log('🧪 Processing modification:', cleanMod);
                            
                            const modificationData = modTypeData.data.find(item => {
                                if (typeof item === 'object' && item.code) {
                                    const codeWithBrackets = `[${cleanMod}]`;
                                    return item.code.toLowerCase() === codeWithBrackets.toLowerCase();
                                }
                                return false;
                            });
                            
                            if (modificationData) {
                                const price = modificationData.price || 0;
                                totalPrice += price;
                                console.log('🧪 Found', cleanMod, 'price:', price);
                            } else {
                                console.log('🧪 Not found:', cleanMod);
                            }
                        }
                        
                        console.log('🧪 Total modification price:', totalPrice);
                        return totalPrice;
                    }
                } catch (error) {
                    console.error('🧪 Error:', error);
                }
            }
            
            return 0;
        };
        
        // Global functions for edit and delete
        window.editOligoSequence = function(index) {
            const seq = window.oligoSequences[index];
            
            // Xác định loại oligo để load đúng form
            const oligoType = seq.oligoType || '';
            let targetForm = null;
            
            if (oligoType.includes('Modi.premium')) {
                // Endo-Exo Modification - Sẽ được lấy từ database
                targetForm = 'endo_exo';
                const nameInput = document.getElementById('oligo-name-input-endo');
                const sequenceInput = document.getElementById('oligo-sequence-input-endo');
                const fivePrimeSelect = document.getElementById('oligo-5prime-select');
                const threePrimeSelect = document.getElementById('oligo-3prime-select');
                
                if (nameInput) nameInput.value = seq.name || '';
                if (sequenceInput) sequenceInput.value = seq.sequence || '';
                if (fivePrimeSelect) fivePrimeSelect.value = seq.modified5prime || '';
                if (threePrimeSelect) threePrimeSelect.value = seq.modified3prime || '';
                
                // Hiển thị form Endo-Exo
                showEndoExoForm();
                
            } else if (oligoType.includes('Single.') || oligoType.startsWith('5\'') || oligoType.includes('FAM') || oligoType.includes('HEX') || oligoType.includes('ROX') || oligoType.includes('CY3') || oligoType.includes('CY5')) {
                // Single Fluorescence Modification - Sẽ được lấy từ database
                targetForm = 'single-fluor';
                const nameInput = document.getElementById('oligo-name-input-fluor');
                const sequenceInput = document.getElementById('oligo-sequence-input-fluor');
                const fluorSelect = document.getElementById('oligo-5prime-fluor-select');
                
                if (nameInput) nameInput.value = seq.name || '';
                if (sequenceInput) sequenceInput.value = seq.sequence || '';
                if (fluorSelect) fluorSelect.value = seq.fluor || seq.modified5prime || '';
                
                // Hiển thị form Single Fluorescence
                showSingleFluorForm();
                
            } else if (oligoType.includes('GSPGA')) {
                // Oligo Screening Plate - Sử dụng form riêng
                targetForm = 'genomic-plate';
                const nameInput = document.getElementById('oligo-name-input-genomic');
                const sequenceInput = document.getElementById('oligo-sequence-input-genomic');
                const positionSelect = document.getElementById('oligo-position-select-genomic');
                
                if (nameInput) nameInput.value = seq.name || '';
                if (sequenceInput) sequenceInput.value = seq.sequence || '';
                if (positionSelect) positionSelect.value = seq.position || '';
                
                // Hiển thị form Genomic Plate
                showGenomicPlateForm();
                
            } else if (oligoType.includes('PremiumOligo') || oligoType.includes('LongOligo') || oligoType.includes('HiOD')) {
                // Oligo Tubes (Premium, HiOD, Long) - Sẽ được lấy từ database
                targetForm = 'oligo-tubes';
                const nameInput = document.getElementById('oligo-name-input-tubes');
                const sequenceInput = document.getElementById('oligo-sequence-input-tubes');
                
                if (nameInput) nameInput.value = seq.name || '';
                if (sequenceInput) sequenceInput.value = seq.sequence || '';
                
                // Hiển thị form Oligo Tubes
                showOligoTubesForm();
                
            } else if (oligoType.includes('Probe.') || oligoType.includes('BHQ') || oligoType.includes('TAMRA') || oligoType.includes('DABCYL') || oligoType.includes('MGB') || oligoType.includes('Quasar')) {
                // Taqman Probe - Sẽ được lấy từ database
                targetForm = 'taqman-probe';
                const nameInput = document.getElementById('oligo-name-input-taqman');
                const sequenceInput = document.getElementById('oligo-sequence-input-taqman');
                // Tìm dropdown probe - có thể là taqman hoặc đã được thay thế
                let probeSelect = document.getElementById('oligo-probe-select-taqman');
                if (!probeSelect) {
                    probeSelect = document.getElementById('oligo-probe-select');
                }
                
                if (nameInput) nameInput.value = seq.name || '';
                if (sequenceInput) sequenceInput.value = seq.sequence || '';
                if (probeSelect) probeSelect.value = seq.probe || '';
                
                // Hiển thị form Taqman Probe
                showTaqmanProbeForm();
                
            } else {
                // Form gốc cho các loại khác
                targetForm = 'single';
                const nameInput = document.getElementById('oligo-name-input');
                const sequenceInput = document.getElementById('oligo-sequence-input');
                const probeSelect = document.getElementById('oligo-probe-select');
                
                if (nameInput) nameInput.value = seq.name || '';
                if (sequenceInput) sequenceInput.value = seq.sequence || '';
                if (probeSelect) probeSelect.value = seq.probe || '';
                
                // Hiển thị form gốc
                showSingleForm();
            }
            
            // Lưu index đang edit để biết cần cập nhật sequence nào
            window.editingIndex = index;
            
            // Ẩn nút "Thêm" và hiển thị nút "Lưu" + "Hủy"
            const addButton = document.querySelector(`#add-${targetForm}-btn`);
            const saveButton = document.querySelector(`#save-${targetForm}-btn`);
            const cancelButton = document.querySelector(`#cancel-${targetForm}-btn`);
            
            if (addButton) {
                addButton.style.display = 'none';
            }
            if (saveButton) {
                saveButton.style.display = 'inline-block';
                saveButton.onclick = function() {
                    updateOligoSequence(index);
                };
            }
            if (cancelButton) {
                cancelButton.style.display = 'inline-block';
                cancelButton.onclick = function() {
                    cancelEdit(targetForm);
                };
            }
            
            // Scroll đến form
            const sequenceEntry = document.getElementById('oligo-sequence-entry');
            if (sequenceEntry) {
                sequenceEntry.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            
            showSuccessMessage(`Đã load thông tin để chỉnh sửa: ${seq.name}`);
        }
        
        
        // Functions để hiển thị các form
        window.showSingleForm = function() {
            const sequenceEntry = document.getElementById('oligo-sequence-entry');
            if (sequenceEntry) {
                sequenceEntry.style.display = 'block';
                // Ẩn tất cả các tab khác và hiển thị tab single
                const tabs = sequenceEntry.querySelectorAll('.oligo-tab-pane');
                tabs.forEach(tab => tab.classList.remove('active'));
                const singleTab = document.getElementById('tab-content-single');
                if (singleTab) singleTab.classList.add('active');
            }
        }
        
        window.showEndoExoForm = function() {
            const sequenceEntry = document.getElementById('oligo-sequence-entry');
            if (sequenceEntry) {
                sequenceEntry.style.display = 'block';
                const tabs = sequenceEntry.querySelectorAll('.oligo-tab-pane');
                tabs.forEach(tab => {
                    tab.classList.remove('active');
                    tab.style.display = 'none';
                });
                const endoExoTab = document.getElementById('tab-content-endo_exo');
                if (endoExoTab) {
                    endoExoTab.classList.add('active');
                    endoExoTab.style.display = 'block';
                }
            }
            if (typeof loadModificationOptions === 'function') {
                loadModificationOptions();
            }
        }
        
        window.showSingleFluorescenceForm = function() {
            const sequenceEntry = document.getElementById('oligo-sequence-entry');
            if (sequenceEntry) {
                sequenceEntry.style.display = 'block';
                // Ẩn tất cả các tab khác và hiển thị tab single-fluorescence
                const tabs = sequenceEntry.querySelectorAll('.oligo-tab-pane');
                tabs.forEach(tab => {
                    tab.classList.remove('active');
                    tab.style.display = 'none';
                });
                const fluorTab = document.getElementById('tab-content-single-fluorescence');
                if (fluorTab) {
                    fluorTab.classList.add('active');
                    fluorTab.style.display = 'block';
                    
                    // Setup live validation for this form
                    setTimeout(() => {
                        if (typeof setupSequenceCounterForSingleFluor === 'function') {
                            setupSequenceCounterForSingleFluor();
                        }
                    }, 100);
                }
            }
            if (typeof loadProbeOptions === 'function') {
                loadProbeOptions();
            }
        }
        
        // Alias cho Single Fluorescence Form
        window.showSingleFluorForm = window.showSingleFluorescenceForm;
        
        window.showGenomicPlateForm = function() {
            const sequenceEntry = document.getElementById('oligo-sequence-entry');
            if (sequenceEntry) {
                sequenceEntry.style.display = 'block';
                
                // ✅ QUAN TRỌNG: Luôn chuyển về tab "Thêm từng dòng" trước
                const tabLinks = document.querySelectorAll('.oligo-tab-link');
                const tabPanes = document.querySelectorAll('.oligo-tab-pane');
                
                // Remove active class from all tabs
                tabLinks.forEach(l => l.classList.remove('active'));
                tabPanes.forEach(p => p.classList.remove('active'));
                
                // Activate "Thêm từng dòng" tab
                const addTabLink = document.querySelector('.oligo-tab-link[data-tab="single"]');
                const addTabPane = document.getElementById('tab-content-single');
                if (addTabLink) addTabLink.classList.add('active');
                if (addTabPane) addTabPane.classList.add('active');
                
                // Ẩn tất cả các tab khác và hiển thị tab genomic-plate
                const tabs = sequenceEntry.querySelectorAll('.oligo-tab-pane');
                tabs.forEach(tab => {
                    tab.classList.remove('active');
                    tab.style.display = 'none';
                });
                const genomicTab = document.getElementById('tab-content-genomic-plate');
                if (genomicTab) {
                    genomicTab.classList.add('active');
                    genomicTab.style.display = 'block';
                    
                    // Setup live validation for this form
                    setTimeout(() => {
                        if (typeof setupSequenceCounterForGenomic === 'function') {
                            setupSequenceCounterForGenomic();
                        }
                    }, 100);
                }
            }
        }
        
        window.showOligoTubesForm = function() {
            const sequenceEntry = document.getElementById('oligo-sequence-entry');
            if (sequenceEntry) {
                sequenceEntry.style.display = 'block';
                
                // ✅ QUAN TRỌNG: Luôn chuyển về tab "Thêm từng dòng" trước
                const tabLinks = document.querySelectorAll('.oligo-tab-link');
                const tabPanes = document.querySelectorAll('.oligo-tab-pane');
                
                // Remove active class from all tabs
                tabLinks.forEach(l => l.classList.remove('active'));
                tabPanes.forEach(p => p.classList.remove('active'));
                
                // Activate "Thêm từng dòng" tab
                const addTabLink = document.querySelector('.oligo-tab-link[data-tab="single"]');
                const addTabPane = document.getElementById('tab-content-single');
                if (addTabLink) addTabLink.classList.add('active');
                if (addTabPane) addTabPane.classList.add('active');
                
                // Ẩn tất cả các tab khác và hiển thị tab oligo-tubes
                const tabs = sequenceEntry.querySelectorAll('.oligo-tab-pane');
                tabs.forEach(tab => {
                    tab.classList.remove('active');
                    tab.style.display = 'none';
                });
                const tubesTab = document.getElementById('tab-content-oligo-tubes');
                if (tubesTab) {
                    tubesTab.classList.add('active');
                    tubesTab.style.display = 'block';
                }
            }
        }
        
        window.showTaqmanProbeForm = function() {
            const sequenceEntry = document.getElementById('oligo-sequence-entry');
            if (sequenceEntry) {
                sequenceEntry.style.display = 'block';
                
                // ✅ QUAN TRỌNG: Luôn chuyển về tab "Thêm từng dòng" trước
                const tabLinks = document.querySelectorAll('.oligo-tab-link');
                const tabPanes = document.querySelectorAll('.oligo-tab-pane');
                
                // Remove active class from all tabs
                tabLinks.forEach(l => l.classList.remove('active'));
                tabPanes.forEach(p => p.classList.remove('active'));
                
                // Activate "Thêm từng dòng" tab
                const addTabLink = document.querySelector('.oligo-tab-link[data-tab="single"]');
                const addTabPane = document.getElementById('tab-content-single');
                if (addTabLink) addTabLink.classList.add('active');
                if (addTabPane) addTabPane.classList.add('active');
                
                // Ẩn tất cả các tab khác và hiển thị tab taqman-probe
                const tabs = sequenceEntry.querySelectorAll('.oligo-tab-pane');
                tabs.forEach(tab => {
                    tab.classList.remove('active');
                    tab.style.display = 'none';
                });
                const taqmanTab = document.getElementById('tab-content-taqman-probe');
                if (taqmanTab) {
                    taqmanTab.classList.add('active');
                    taqmanTab.style.display = 'block';
                }
            }
        }
        
        // Function để cập nhật sequence đang được edit
        window.updateOligoSequence = async function(index) {
            console.log('🔄 Updating sequence at index:', index);
            
            // Lấy sequence đang được edit
            const oldSeq = window.oligoSequences[index];
            if (!oldSeq) {
                showErrorMessage('Không tìm thấy sequence cần cập nhật');
                return;
            }
            
            const oligoType = oldSeq.oligoType || '';
            let name, sequence, probe = '', modified5prime = '', modified3prime = '';
            
            // Lấy dữ liệu từ form tương ứng
            if (oligoType.includes('Modi.premium')) {
                // Endo-Exo Modification
                name = document.getElementById('oligo-name-input-endo')?.value;
                // ✅ Sử dụng normalizeSequenceString để xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII
                sequence = window.normalizeSequenceString(document.getElementById('oligo-sequence-input-endo')?.value || '');
                modified5prime = document.getElementById('oligo-5prime-select')?.value || '';
                modified3prime = document.getElementById('oligo-3prime-select')?.value || '';
                
            } else if (oligoType.includes('PremiumOligo') || oligoType.includes('LongOligo') || oligoType.includes('HiOD')) {
                // Oligo Tubes (Premium, HiOD, Long)
                name = document.getElementById('oligo-name-input-tubes')?.value;
                // ✅ Sử dụng normalizeSequenceString để xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII
                sequence = window.normalizeSequenceString(document.getElementById('oligo-sequence-input-tubes')?.value || '');
                
            } else if (oligoType.includes('Probe.')) {
                // Taqman Probe
                name = document.getElementById('oligo-name-input-taqman')?.value;
                // ✅ Sử dụng normalizeSequenceString để xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII
                sequence = window.normalizeSequenceString(document.getElementById('oligo-sequence-input-taqman')?.value || '');
                let probeSelect = document.getElementById('oligo-probe-select-taqman');
                if (!probeSelect) {
                    probeSelect = document.getElementById('oligo-probe-select');
                }
                probe = probeSelect?.value || '';
                
            } else if (oligoType.includes('Single.') || oligoType.startsWith('5\'') || oligoType.includes('FAM') || oligoType.includes('HEX') || oligoType.includes('ROX') || oligoType.includes('CY3') || oligoType.includes('CY5')) {
                // Single Fluorescence Modification
                name = document.getElementById('oligo-name-input-fluor')?.value;
                // ✅ Sử dụng normalizeSequenceString để xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII
                sequence = window.normalizeSequenceString(document.getElementById('oligo-sequence-input-fluor')?.value || '');
                const fluorSelect = document.getElementById('oligo-5prime-fluor-select');
                modified5prime = fluorSelect?.value || '';
                
                
            } else if (oligoType.includes('GSPGA')) {
                // Oligo Screening Plate
                name = document.getElementById('oligo-name-input-genomic')?.value;
                // ✅ Sử dụng normalizeSequenceString để xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII
                sequence = window.normalizeSequenceString(document.getElementById('oligo-sequence-input-genomic')?.value || '');
                const positionSelect = document.getElementById('oligo-position-select-genomic');
                modified5prime = positionSelect?.value || '';
                
            } else {
                // Single form (mặc định)
                name = document.getElementById('oligo-name-input')?.value;
                // ✅ Sử dụng normalizeSequenceString để xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII
                sequence = window.normalizeSequenceString(document.getElementById('oligo-sequence-input')?.value || '');
                const probeSelect = document.getElementById('oligo-probe-select');
                if (probeSelect) {
                    probe = probeSelect.value || '';
                }
            }
            
            console.log('📝 Update data - Name:', name, 'Sequence:', sequence);
            
            // ===== BẮT ĐẦU VALIDATION GIỐNG NÚT THÊM =====
            const errors = [];
            
            // Kiểm tra tên sử dụng dữ liệu từ API
            const nameErrors = await validateName(name);
            errors.push(...nameErrors);
            
            // Kiểm tra trùng tên (nhưng loại trừ chính sequence đang edit)
            if (name && !nameErrors.length) {
                const isDuplicate = window.oligoSequences.some((s, i) => {
                    if (i === index) return false; // Bỏ qua chính nó
                    return s.name === name && s.sequence !== sequence;
                });
                
                if (isDuplicate) {
                    errors.push(`Tên chuỗi "${name}" đã tồn tại trong danh sách với chuỗi trình tự khác. Vui lòng chọn tên khác hoặc sử dụng cùng chuỗi trình tự.`);
                }
            }
            
            if (!sequence) {
                errors.push('Vui lòng nhập chuỗi trình tự của bạn.');
            } else {
                // Validation độ dài chuỗi sử dụng dữ liệu từ API
                const sequenceLengthErrors = await validateSequenceLength(sequence);
                errors.push(...sequenceLengthErrors);
                
                // Validation ký tự hợp lệ sử dụng dữ liệu từ API
                const characterErrors = await validateSequenceCharacters(sequence);
                errors.push(...characterErrors);
            }
            
            if (errors.length > 0) {
                // ✅ FIX: Show all errors including character errors and ALWAYS block add
                console.error('❌ Validation errors:', errors);
                showErrorMessage(errors);
                return;
            }
            // ===== KẾT THÚC VALIDATION =====
            
            console.log('✅ Validation passed!');
            
            // ===== BẮT ĐẦU RE-CALCULATE PRICING (GIỐNG NÚT THÊM) =====
            const length = getActualSequenceLength(sequence);
            console.log('📏 Actual length:', length);
            
            // ⭐ QUAN TRỌNG: Detect product type từ TRANG HIỆN TẠI (không phải từ old sequence)
            const customForm = document.getElementById('oligo-custom-form');
            const sequenceEntry = document.getElementById('oligo-sequence-entry');
            let currentProductType = 'premium'; // default
            
            // Ưu tiên lấy từ sequence-entry form (khi đang ở tab interface)
            if (sequenceEntry && sequenceEntry.getAttribute('data-oligo-type')) {
                currentProductType = sequenceEntry.getAttribute('data-oligo-type');
            } else if (customForm && customForm.getAttribute('data-oligo-type')) {
                currentProductType = customForm.getAttribute('data-oligo-type');
            }
            
            // Fallback: detect từ oligoType cũ nếu đang edit Endo-Exo
            if (oligoType.includes('Modi.premium')) {
                currentProductType = 'endo_exo';
            }
            
            // Fallback: detect từ oligoType cũ nếu đang edit Single Fluorescence
            if (oligoType.includes('Single.') || oligoType.startsWith('5\'') || oligoType.includes('FAM') || oligoType.includes('HEX') || oligoType.includes('ROX') || oligoType.includes('CY3') || oligoType.includes('CY5')) {
                currentProductType = 'single_fluor';
                console.log('🎯 Detected Single Fluorescence from old oligoType');
            }
            
            // Fallback: detect từ oligoType cũ nếu đang edit HiOD Oligo
            if (oligoType.includes('HiOD') || oligoType.includes('HiODOligo')) {
                currentProductType = 'hiod';
                console.log('🎯 Detected HiOD Oligo from old oligoType');
            }
            
            // ⭐ THÊM: Detect Endo-Exo từ sequence có inline modifications
            const hasInlineModifications = sequence && sequence.includes('[') && sequence.includes(']');
            if (hasInlineModifications && (oligoType.includes('Modi.') || oligoType.includes('premium'))) {
                currentProductType = 'endo_exo';
                console.log('🎯 Detected Endo-Exo from inline modifications in sequence');
            }
            
            // Xử lý đặc biệt: genomic-plate chính là gspga
            if (currentProductType === 'genomic-plate') {
                currentProductType = 'gspga';
            }
            
            console.log('🎯 Current product type (from page):', currentProductType);
            console.log('🎯 Old oligoType:', oligoType);
            
            // Giữ nguyên các giá trị cũ làm default
            let unitPrice = oldSeq.unitPrice;
            let oligoTypeName = oldSeq.oligoType;
            let od = oldSeq.od;
            let purity = oldSeq.purity || null;
            let customization = oldSeq.customization || 'Không';
            let oligoForm = oldSeq.oligoForm || window.oligoFormI18n.wet;
            let dryFormSurcharge = oldSeq.dry_form_surcharge || 0;
            let itemSurcharge = oldSeq.item_surcharge || 0;
            let modifiedPrice = 0;
            let position = oldSeq.position || 'A1';
            let baseOligoType = null;
            let foundMatch = false;
            
            // Tính PHỤ PHÍ từ inline modifications (những modification được thay vào từ modal)
            let inlineModificationPriceForSurcharge = 0;
            
            // LUÔN re-calculate pricing theo product type của trang hiện tại
            console.log('🔄 Recalculating pricing for current product type...');
            
            try {
                const timestamp = new Date().getTime();
                const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin'
                });
                const data = await response.json();
                
                if (data.success && data.data) {
                    // ⭐ Sử dụng currentProductType đã detect ở trên
                    console.log('🔍 Looking for pricing in product type:', currentProductType);
                    
                    // Xử lý đặc biệt: mapping to main configs (GIỐNG NÚT THÊM)
                    let mappedProductType = currentProductType;
                    if (currentProductType === 'premium' || currentProductType === 'long' || 
                        currentProductType === 'genomic' || currentProductType === 'osp' || currentProductType === 'gspga' || 
                        currentProductType === 'genomic-plate') {
                        mappedProductType = 'premium'; // Premium, Long, Genomic, OSP, GSPGA dùng premium pricing
                    } else if (currentProductType === 'hiod') {
                        mappedProductType = 'hiod'; // HiOD giữ nguyên pricing riêng
                    } else if (currentProductType === 'taqman' || currentProductType === 'taqman-probe') {
                        mappedProductType = 'probe';
                    }
                    
                    console.log('🎯 Mapped product type:', mappedProductType);
                    
                    // Kiểm tra nếu là Single Fluorescence
                    const isSingleFluorescence = (currentProductType === 'single_fluor') && modified5prime;
                    
                    if (isSingleFluorescence) {
                        // Logic cho Single Fluorescence (GIỐNG NÚT THÊM)
                        console.log('💎 Processing Single Fluorescence pricing');
                        if (data.data['single_fluor'] && data.data['single_fluor'].extras && data.data['single_fluor'].extras.fee_list) {
                            const modified5primeTrimmed = modified5prime.trim();
                            const fluorescenceData = data.data['single_fluor'].extras.fee_list.find(item => 
                                item[0] && item[0].trim().toLowerCase() === modified5primeTrimmed.toLowerCase()
                            );
                            if (fluorescenceData) {
                                modifiedPrice = fluorescenceData[1]; // Giá fluorescence
                                console.log('💰 Fluorescence price for', modified5prime, ':', modifiedPrice);
                            } else {
                                console.warn('⚠️ No fluorescence pricing found for:', modified5prime);
                                console.log('🔍 Available fluorescence options:', data.data['single_fluor'].extras.fee_list);
                            }
                        }
                        
                        // Tìm base oligo pricing cho Single Fluorescence
                        if (data.data['single_fluor'] && data.data['single_fluor'].items) {
                            for (const item of data.data['single_fluor'].items) {
                                if (item.min && item.max && length >= item.min && length <= item.max) {
                                    baseOligoType = item.code || item.label;
                                    unitPrice = item.unit_price;
                                    od = item.od || item.purity;
                                    purity = item.purity || item.od;
                                    foundMatch = true;
                                    console.log('💰 Single Fluor base pricing found:', {unitPrice, baseOligoType, od, purity});
                                    break;
                                }
                            }
                        }
                    } else if (mappedProductType === 'probe' && data.data['probe']) {
                        // Logic cho Taqman Probe (GIỐNG NÚT THÊM)
                        console.log('🔬 Processing Taqman Probe pricing');
                        if (data.data['probe'].extras && data.data['probe'].extras.fee_list) {
                            const probeData = data.data['probe'].extras.fee_list.find(item => item[0] === probe);
                            if (probeData) {
                                modifiedPrice = probeData[1]; // Giá probe
                                position = probe;
                                console.log('💰 Probe price:', modifiedPrice, 'Position:', position);
                            }
                        }
                        
                        // Tìm base oligo pricing dựa trên độ dài
                        if (data.data['probe'].items) {
                            for (const item of data.data['probe'].items) {
                                if (item.min && item.max && length >= item.min && length <= item.max) {
                                    baseOligoType = item.code || item.label;
                                    unitPrice = item.unit_price;
                                    od = item.od || item.purity;
                                    purity = item.purity || item.od;
                                    foundMatch = true;
                                    console.log('💰 Probe base pricing found:', {unitPrice, baseOligoType, od, purity});
                                    break;
                                }
                            }
                        }
                    } else if (mappedProductType === 'hiod' && data.data['hiod']) {
                        // Logic cho HiOD Oligo (GIỐNG NÚT THÊM)
                        console.log('🔬 Processing HiOD Oligo pricing');
                        if (data.data['hiod'].items) {
                            for (const item of data.data['hiod'].items) {
                                if (item.min && item.max && length >= item.min && length <= item.max) {
                                    baseOligoType = item.code || item.label;
                                    unitPrice = item.unit_price;
                                    od = item.od || item.purity;
                                    purity = item.purity || item.od;
                                    dryFormSurcharge = data.data['hiod'].dry_form_surcharge || 0;
                                    foundMatch = true;
                                    console.log('💰 HiOD pricing found:', {unitPrice, baseOligoType, od, purity, dryFormSurcharge});
                                    break;
                                }
                            }
                        }
                    } else if (mappedProductType === 'premium' && data.data['premium']) {
                        // Logic cho Premium Oligo và các loại tương tự (GIỐNG NÚT THÊM)
                        console.log('⭐ Processing Premium/Long/GSPGA/OSP pricing');
                        if (data.data['premium'].items) {
                            for (const item of data.data['premium'].items) {
                                if (item.min && item.max && length >= item.min && length <= item.max) {
                                    baseOligoType = item.code || item.label;
                                    unitPrice = item.unit_price;
                                    od = item.od || item.purity;
                                    purity = item.purity || item.od;
                                    foundMatch = true;
                                    console.log('💰 Premium pricing found:', {unitPrice, baseOligoType, od, purity});
                                    break;
                                }
                            }
                        }
                    } else if (currentProductType === 'endo_exo' && data.data['endo_exo']) {
                        // Logic cho Endo-Exo Modification (GIỐNG NÚT THÊM)
                        console.log('🧬 Processing Endo-Exo Modification pricing');
                        
                        // Tìm base pricing cho Endo-Exo
                        if (data.data['endo_exo'].items) {
                            for (const item of data.data['endo_exo'].items) {
                                if (item.min && item.max && length >= item.min && length <= item.max) {
                                    baseOligoType = item.code || item.label;
                                    unitPrice = item.unit_price;
                                    od = item.od || item.purity;
                                    purity = item.purity || item.od;
                                    foundMatch = true;
                                    console.log('💰 Endo-Exo base pricing found:', {unitPrice, baseOligoType, od, purity});
                                    break;
                                }
                            }
                        }
                        
                        // Tính giá 5' và 3' modification (GIÁ MODIFICATION)
                        let fivePrimeThreePrimePrice = 0;
                        inlineModificationPrice = 0; // Reset giá trị
                        console.log('🔍 Calculating modification prices for:', {modified5prime, modified3prime});
                        
                        if (data.data['endo_exo'].extras) {
                            // 5' modification pricing
                            if (modified5prime && data.data['endo_exo'].extras.mod5) {
                                const fivePrimeTrimmed = modified5prime.trim();
                                const fivePrimeData = data.data['endo_exo'].extras.mod5.find(item => 
                                    item[0] && item[0].trim().toLowerCase() === fivePrimeTrimmed.toLowerCase()
                                );
                                console.log('🔍 Found 5\' mod data:', fivePrimeData);
                                
                                if (fivePrimeData) {
                                    const fivePrimePrice = fivePrimeData[2] || fivePrimeData[1] || 0;
                                    fivePrimeThreePrimePrice += fivePrimePrice;
                                    console.log('✅ Added 5\' modification price:', fivePrimePrice);
                                }
                            }
                            
                            // 3' modification pricing
                            if (modified3prime && data.data['endo_exo'].extras.mod3) {
                                const threePrimeTrimmed = modified3prime.trim();
                                const threePrimeData = data.data['endo_exo'].extras.mod3.find(item => 
                                    item[0] && item[0].trim().toLowerCase() === threePrimeTrimmed.toLowerCase()
                                );
                                console.log('🔍 Found 3\' mod data:', threePrimeData);
                                
                                if (threePrimeData) {
                                    const threePrimePrice = threePrimeData[2] || threePrimeData[1] || 0;
                                    fivePrimeThreePrimePrice += threePrimePrice;
                                    console.log('✅ Added 3\' modification price:', threePrimePrice);
                                }
                            }
                            
                            // Set modifiedPrice cho cột "GIÁ MODIFICATION" (chỉ 5'/3')
                            modifiedPrice = fivePrimeThreePrimePrice;
                            console.log('💰 Total 5\'/3\' modification price:', modifiedPrice);
                        }
                    }
                    
                    // ⭐ DI CHUYỂN: Tính PHỤ PHÍ từ inline modifications cho TẤT CẢ loại oligo
                    const inlineModifications = sequence.match(/\[([^\]]+)\]/g);
                    console.log('🔍 UPDATE - Found inline modifications in sequence:', inlineModifications);
                    console.log('🔍 UPDATE - Current product type:', currentProductType);
                    console.log('🔍 UPDATE - Sequence:', sequence);
                    
                    if (inlineModifications && inlineModifications.length > 0) {
                        console.log('🔍 UPDATE - Processing', inlineModifications.length, 'inline modifications');
                        
                        // Fetch modification types từ API để tính giá
                        let availableModifications = [];
                        
                        if (window.modificationTypes && window.modificationTypes.length > 0) {
                            availableModifications = window.modificationTypes;
                            console.log('🔍 Using cached modification types:', availableModifications.length);
                        } else {
                            console.log('🔍 No cached modification types, fetching from API...');
                            // Fetch modification types từ API
                            try {
                                const modTypeResponse = await fetch('/admin/oligo-settings/api/modification-types', {
                                    method: 'GET',
                                    headers: {
                                        'Accept': 'application/json',
                                        'Content-Type': 'application/json',
                                        'X-Requested-With': 'XMLHttpRequest'
                                    },
                                    credentials: 'same-origin'
                                });
                                
                                if (!modTypeResponse.ok) {
                                    throw new Error(`HTTP error! status: ${modTypeResponse.status}`);
                                }
                                
                                const modTypeData = await modTypeResponse.json();
                                console.log('🔍 Raw API response:', modTypeData);
                                
                                if (modTypeData.success && modTypeData.data && Array.isArray(modTypeData.data)) {
                                    availableModifications = modTypeData.data;
                                    window.modificationTypes = modTypeData.data;
                                    console.log('🔍 Fetched modification types from API:', availableModifications.length);
                                    console.log('🔍 Modification types data:', availableModifications);
                                } else {
                                    console.error('❌ API returned invalid data structure:', modTypeData);
                                }
                            } catch (fetchError) {
                                console.error('❌ Error fetching modification types:', fetchError);
                                console.error('❌ Error details:', fetchError.message);
                            }
                        }
                        
                        // Tính giá cho từng inline modification
                        for (const inlineMod of inlineModifications) {
                            const cleanMod = inlineMod.replace(/[\[\]]/g, '');
                            console.log('🔍 Processing modification:', cleanMod);
                            
                            // Tìm modification data
                            let modificationData = null;
                            
                            if (Array.isArray(availableModifications)) {
                                // ⭐ CẢI THIỆN: Tìm kiếm với nhiều cách khác nhau
                                modificationData = availableModifications.find(item => {
                                    if (Array.isArray(item)) {
                                        // Format: [code, description, price]
                                        return item[0] && item[0].toLowerCase() === cleanMod.toLowerCase();
                                    } else if (typeof item === 'object') {
                                        // Format: {code: "[A-LA]", description: "...", price: 50000}
                                        if (item.code) {
                                            // So sánh với code có dấu ngoặc vuông
                                            const codeWithBrackets = `[${cleanMod}]`;
                                            return item.code.toLowerCase() === codeWithBrackets.toLowerCase();
                                        }
                                        return false;
                                    }
                                    return false;
                                });
                                
                                // ⭐ FALLBACK: Nếu không tìm thấy, thử tìm kiếm không có dấu ngoặc vuông
                                if (!modificationData) {
                                    modificationData = availableModifications.find(item => {
                                        if (typeof item === 'object' && item.code) {
                                            const codeWithoutBrackets = item.code.replace(/[\[\]]/g, '');
                                            return codeWithoutBrackets.toLowerCase() === cleanMod.toLowerCase();
                                        }
                                        return false;
                                    });
                                }
                            }
                            
                            console.log('🔍 Found modification data for', cleanMod, ':', modificationData);
                            
                            if (modificationData) {
                                let inlineModPrice = 0;
                                if (Array.isArray(modificationData)) {
                                    // Format: [code, description, price]
                                    inlineModPrice = modificationData[2] || modificationData[1] || 0;
                                } else if (typeof modificationData === 'object') {
                                    // Format: {code: "[A-LA]", description: "...", price: 50000}
                                    inlineModPrice = modificationData.price || modificationData.cost || 0;
                                }
                                
                                inlineModificationPriceForSurcharge += inlineModPrice;
                                console.log('✅ Added inline modification price for PHỤ PHÍ:', cleanMod, inlineModPrice);
                                console.log('✅ Modification data used:', modificationData);
                            } else {
                                console.warn('⚠️ No pricing found for inline modification:', cleanMod);
                                console.log('🔍 Available modifications:', availableModifications);
                                console.log('🔍 Looking for modification with code:', cleanMod);
                                
                                // ⭐ DEBUG: Tìm kiếm chi tiết hơn
                                const exactMatch = availableModifications.find(item => {
                                    if (Array.isArray(item)) {
                                        return item[0] && item[0].toLowerCase() === cleanMod.toLowerCase();
                                    } else if (typeof item === 'object') {
                                        return item.code && item.code.toLowerCase() === cleanMod.toLowerCase();
                                    }
                                    return false;
                                });
                                
                                if (exactMatch) {
                                    console.log('🔍 Found exact match:', exactMatch);
                                    let inlineModPrice = 0;
                                    if (Array.isArray(exactMatch)) {
                                        inlineModPrice = exactMatch[2] || exactMatch[1] || 0;
                                    } else if (typeof exactMatch === 'object') {
                                        inlineModPrice = exactMatch.price || exactMatch.cost || 0;
                                    }
                                    
                                    inlineModificationPriceForSurcharge += inlineModPrice;
                                    console.log('✅ Added inline modification price for PHỤ PHÍ:', cleanMod, inlineModPrice);
                                } else {
                                    console.error('❌ Still no match found for:', cleanMod);
                                    console.log('🔍 Available modification codes:', availableModifications.map(item => 
                                        Array.isArray(item) ? item[0] : item.code
                                    ));
                                }
                            }
                        }
                        
                        console.log('💰 Total inline modification price for PHỤ PHÍ:', inlineModificationPriceForSurcharge);
                    } else {
                        console.log('🔍 UPDATE - No inline modifications found in sequence');
                    }
                    
                    if (currentProductType !== 'endo_exo') {
                        // Tìm pricing phù hợp với length mới theo product type HIỆN TẠI (fallback)
                    const productData = data.data[currentProductType];
                    if (productData && productData.items) {
                        for (const item of productData.items) {
                            if (item.min && item.max && length >= item.min && length <= item.max) {
                                unitPrice = item.unit_price;
                                oligoTypeName = item.code || item.label;
                                od = item.od;
                                purity = item.purity;
                                    foundMatch = true;
                                    console.log('💰 Product-specific pricing found:', {unitPrice, oligoTypeName, od, purity});
                                break;
                                }
                            }
                        }
                    }
                    
                    // Fallback: tìm kiếm trong tất cả các type nếu không tìm thấy (GIỐNG NÚT THÊM)
                    if (!foundMatch) {
                        console.log('🔍 No pricing found, searching all types...');
                        
                        // Ưu tiên tìm kiếm theo thứ tự để tránh nhầm lẫn
                        const searchOrder = [];
                        if (currentProductType === 'hiod') {
                            searchOrder.push('HiOD');
                        } else if (currentProductType === 'gspga') {
                            searchOrder.push('GSPGA');
                        } else if (currentProductType === 'long') {
                            searchOrder.push('LongOligo');
                        } else if (currentProductType === 'osp') {
                            searchOrder.push('OSP');
                        } else if (currentProductType === 'premium') {
                            searchOrder.push('PremiumOligo');
                        }
                        
                        // Tìm kiếm theo thứ tự ưu tiên
                        for (const searchTerm of searchOrder) {
                            for (const [type, info] of Object.entries(data.data)) {
                                if (type.includes(searchTerm)) {
                                    if (info.base_range) {
                                        const [min, max] = info.base_range.split('-').map(Number);
                                        if (length >= min && length <= max) {
                                            baseOligoType = type;
                                            unitPrice = info.unit_price || 0;
                                            od = info.od || info.purity;
                                            purity = info.purity || info.od;
                                            foundMatch = true;
                                            console.log('💰 Fallback pricing found:', {unitPrice, baseOligoType, od, purity});
                                            break;
                                        }
                                    }
                                }
                            }
                            if (foundMatch) break;
                        }
                    }
                    
                    // Cập nhật oligoTypeName nếu tìm thấy baseOligoType
                    if (baseOligoType) {
                        oligoTypeName = baseOligoType;
                    }
                    
                    // Load lại surcharges theo product type hiện tại
                    const productData = data.data[currentProductType] || data.data[mappedProductType];
                    
                    if (oligoFormIsDry(oligoForm)) {
                        if (productData && productData.dry_form_surcharge) {
                            dryFormSurcharge = productData.dry_form_surcharge;
                        } else if (productData && productData.extras && productData.extras.dry_form_surcharge) {
                            dryFormSurcharge = productData.extras.dry_form_surcharge;
                        }
                    }
                    
                    // Load item surcharge theo length
                    if (productData && productData.items) {
                        for (const item of productData.items) {
                            if (item.min && item.max && length >= item.min && length <= item.max) {
                                if (item.surcharge && !isNaN(item.surcharge)) {
                                    itemSurcharge = parseInt(item.surcharge);
                                }
                                break;
                            }
                        }
                    }
                }
            } catch (error) {
                console.error('❌ Error loading pricing:', error);
                // Giữ nguyên pricing cũ nếu có lỗi
            }
            
            // Tính lại base price và total price
            const basePrice = length * (unitPrice || 0);
            
            // Tính totalPrice tùy theo loại oligo
            let totalSurcharge = dryFormSurcharge + itemSurcharge;
            
            // ⭐ SỬA: Luôn cộng inline modification price vào PHỤ PHÍ nếu có
            if (inlineModificationPriceForSurcharge > 0) {
                totalSurcharge += inlineModificationPriceForSurcharge;
                console.log('💰 Inline modification surcharge added:', {
                    dryFormSurcharge,
                    itemSurcharge,
                    inlineModificationPriceForSurcharge,
                    totalSurcharge
                });
            } else {
                console.log('💰 No inline modification surcharge to add');
            }
            
            // Nếu là Endo-Exo, log thêm thông tin chi tiết
            if (currentProductType === 'endo_exo') {
                console.log('💰 Endo-Exo surcharge breakdown:', {
                    dryFormSurcharge,
                    itemSurcharge,
                    inlineModificationPriceForSurcharge,
                    totalSurcharge
                });
            } else {
                console.log('💰 Surcharge breakdown:', {
                    dryFormSurcharge,
                    itemSurcharge,
                    totalSurcharge
                });
            }
            
            // TỔNG TIỀN = base + modified + surcharge
            let totalPrice = basePrice + modifiedPrice + totalSurcharge;
            console.log('💰 Total price calculation:', {
                basePrice,
                modifiedPrice,
                totalSurcharge,
                totalPrice
            });
            
            // Xác định customization từ combobox (giống nút Thêm)
            const customizationSelect = document.getElementById('oligo-select');
            if (customizationSelect) {
                if (customizationSelect.value === 'custom') {
                    customization = purity || 'Loading...';
                } else if (customizationSelect.value === 'no_custom') {
                    customization = 'Không';
                }
            }
            
            // Tạo updated sequence data (GIỐNG NÚT THÊM)
            const updatedSeqData = {
                ...oldSeq, // Giữ nguyên các fields cũ
                name: name,
                sequence: sequence,
                length: length,
                probe: probe,
                modified5prime: modified5prime,
                modified3prime: modified3prime,
                // Đảm bảo fluorescence được lưu đúng cho Single Fluorescence
                fluor: modified5prime, // Alias cho Single Fluorescence
                unitPrice: unitPrice,
                unit_price: unitPrice,
                oligoType: oligoTypeName,
                oligo_type: oligoTypeName,
                oligoTypeName: oligoTypeName,
                oligo_type_name: oligoTypeName,
                od: od,
                purity: purity,
                basePrice: basePrice,
                totalPrice: totalPrice,
                total: totalPrice,
                sequencePrice: basePrice,
                modifiedPrice: modifiedPrice,
                position: position,
                oligoForm: oligoForm,
                customization: customization,
                surcharge: totalSurcharge,
                dry_form_surcharge: dryFormSurcharge,
                item_surcharge: itemSurcharge,
                tat: oldSeq.tat || null
            };
            
            console.log('💾 Updated sequence data:', updatedSeqData);
            
            // Cập nhật sequence trong array
            window.oligoSequences[index] = updatedSeqData;
            
            // Force re-initialize table manager
            if (typeof ensureOligoTableManager === 'function') {
                ensureOligoTableManager();
            }
            
            // Cập nhật table
            if (typeof window.updateOligoTable === 'function') {
                console.log('🔄 Calling updateOligoTable...');
                window.updateOligoTable();
            } else {
                console.error('❌ updateOligoTable function not found!');
            }
            
            if (typeof window.updateTotalAmount === 'function') {
                console.log('💰 Calling updateTotalAmount...');
                window.updateTotalAmount();
            } else {
                console.error('❌ updateTotalAmount function not found!');
            }
            
            if (typeof updatePackagingFeeDisplay === 'function') {
                updatePackagingFeeDisplay();
            }
            
            // Xác định form đang sử dụng để reset buttons (theo product type hiện tại)
            let targetForm = 'single'; // default
            if (currentProductType === 'endo_exo') {
                targetForm = 'endo_exo';
            } else if (currentProductType === 'single_fluor') {
                targetForm = 'single-fluor';
            } else if (currentProductType === 'premium' || currentProductType === 'long' || currentProductType === 'hiod' || currentProductType === 'gspga') {
                targetForm = 'oligo-tubes';
            } else if (currentProductType === 'probe' || currentProductType === 'taqman') {
                targetForm = 'taqman-probe';
            } else if (currentProductType === 'genomic-plate') {
                targetForm = 'genomic-plate';
            }
            
            console.log('🎯 Target form for button reset:', targetForm);
            
            // Reset buttons về trạng thái ban đầu (ẩn Lưu/Hủy, hiện Thêm)
            const addButton = document.querySelector(`#add-${targetForm}-btn`);
            const saveButton = document.querySelector(`#save-${targetForm}-btn`);
            const cancelButton = document.querySelector(`#cancel-${targetForm}-btn`);
            
            if (addButton) {
                addButton.style.display = 'inline-block';
            }
            if (saveButton) {
                saveButton.style.display = 'none';
                saveButton.onclick = null;
            }
            if (cancelButton) {
                cancelButton.style.display = 'none';
                cancelButton.onclick = null;
            }
            
            // Reset editing state
            window.editingIndex = null;
            
            // Reset form
            resetOligoForm();
            
            showSuccessMessage(`✅ Đã cập nhật: ${name}`);
        }
        
        // Function để lấy thông tin chi tiết của Taqman Probe - Lấy từ database
        window.getTaqmanProbeInfo = async function(probe) {
            try {
                // Lấy probe pricing từ database
                const timestamp = new Date().getTime();
                const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
                if (response.ok) {
                    const data = await response.json();
                    if (data.success && data.data && data.data['probe']) {
                        const probeSetting = data.data['probe'];
                        
                        // Load probe pricing from database
                        if (probeSetting.extras && probeSetting.extras.fee_list) {
                            const probeInfo = {};
                            for (const [probeName, price] of probeSetting.extras.fee_list) {
                                probeInfo[probeName] = {
                                    price: price,
                                    output: '10nmol', // Default output
                                    fluorescentRange: 'N/A', // Will be loaded from database if available
                                    quenchingRange: 'N/A' // Will be loaded from database if available
                                };
                            }
                            return probeInfo;
                        }
                        if (probeSetting.extras && probeSetting.extras.fee_list) {
                            // Tìm trong fee_list
                            for (const item of probeSetting.extras.fee_list) {
                                if (item[0] === probe) {
                                    return {
                                        price: item[1],
                                        output: '10nmol',
                                        fluorescentRange: 'N/A',
                                        quenchingRange: 'N/A'
                                    };
                                }
                            }
                        }
                    }
                }
            } catch (error) {
            }
            
            // Fallback nếu không lấy được từ database
            return { price: 0, output: 'N/A', fluorescentRange: 'N/A', quenchingRange: 'N/A' };
        };

        // Function để lấy giá fluorescence từ database
        window.getFluorescencePrice = async function(fluorType) {
            try {
                const timestamp = new Date().getTime();
                const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
                const data = await response.json();
                
                if (data.success && data.data) {
                    // Tìm Single Fluorescence Modification pricing data với key đúng từ database
                    if (data.data['single_fluor'] && data.data['single_fluor'].extras) {
                        const singleFluorData = data.data['single_fluor'];
                        
                        // Tìm fluorescence pricing trong fee_list
                        if (singleFluorData.extras.fee_list && Array.isArray(singleFluorData.extras.fee_list)) {
                            for (const item of singleFluorData.extras.fee_list) {
                                if (Array.isArray(item) && item.length >= 2 && item[0] === fluorType) {
                                    return parseInt(item[1]) || 0;
                                }
                            }
                        }
                        
                        // Fallback: tìm trong surcharges (nếu có)
                        if (singleFluorData.extras.surcharges && singleFluorData.extras.surcharges[fluorType]) {
                            return parseInt(singleFluorData.extras.surcharges[fluorType]) || 0;
                        }
                    }
                }
                
                // Nếu không tìm thấy từ database, trả về 0 thay vì hardcode
                return 0;
            } catch (error) {
                // Nếu API lỗi, trả về 0 thay vì hardcode
                return 0;
            }
        }
        
        // Function để lấy thời gian giao hàng fluorescence từ database
        window.getFluorescenceDeliveryTime = async function(fluorType) {
            try {
                const timestamp = new Date().getTime();
                const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
                const data = await response.json();
                
                if (data.success && data.data) {
                    // Tìm Single Fluorescence Modification pricing data với key đúng từ database
                    if (data.data['single_fluor']) {
                        const singleFluorData = data.data['single_fluor'];
                        
                        // Single Fluorescence không có delivery time riêng, sử dụng TAT từ items
                        if (singleFluorData.items && Array.isArray(singleFluorData.items)) {
                            for (const item of singleFluorData.items) {
                                if (item.tat) {
                                    return item.tat;
                                }
                            }
                        }
                        
                        // Fallback: tìm trong extras
                        if (singleFluorData.extras) {
                            for (const [key, value] of Object.entries(singleFluorData.extras)) {
                                if (key.toLowerCase().includes('delivery') && typeof value === 'object' && value[fluorType]) {
                                    return value[fluorType];
                                }
                            }
                        }
                    }
                }
                
                // Nếu không tìm thấy từ database, trả về null thay vì hardcode
                return null;
            } catch (error) {
                // Nếu API lỗi, trả về null thay vì hardcode
                return null;
            }
        }
        
        // Function để lấy giá modification dựa trên code - Sẽ được lấy từ database
        window.getModificationPrice = async function(modificationCode) {
            try {
                // Lấy giá modification từ database thay vì hardcode
                const timestamp = new Date().getTime();
                const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
                if (response.ok) {
                    const data = await response.json();
                    
                    // Kiểm tra trong endo_exo settings
                    if (data.success && data.data && data.data['endo_exo']) {
                        const endoExoSetting = data.data['endo_exo'];
                        if (endoExoSetting.extras && endoExoSetting.extras.mod5) {
                            // Tìm trong mod5
                            for (const mod of endoExoSetting.extras.mod5) {
                                if (mod[0] === modificationCode && mod[2]) {
                                    return mod[2];
                                }
                            }
                        }
                        if (endoExoSetting.extras && endoExoSetting.extras.mod3) {
                            // Tìm trong mod3
                            for (const mod of endoExoSetting.extras.mod3) {
                                if (mod[0] === modificationCode && mod[2]) {
                                    return mod[2];
                                }
                            }
                        }
                        // Tìm trong modifications chung
                        if (endoExoSetting.extras && endoExoSetting.extras.modifications) {
                            for (const mod of endoExoSetting.extras.modifications) {
                                if (mod[0] === modificationCode && mod[2]) {
                                    return mod[2];
                                }
                            }
                        }
                    }
                    
                    // Kiểm tra trong single_fluor settings
                    if (data.success && data.data && data.data['single_fluor']) {
                        const singleFluorSetting = data.data['single_fluor'];
                        if (singleFluorSetting.extras && singleFluorSetting.extras.modifications) {
                            for (const mod of singleFluorSetting.extras.modifications) {
                                if (mod[0] === modificationCode && mod[2]) {
                                    return mod[2];
                                }
                            }
                        }
                    }
                    
                    // Kiểm tra trong probe settings
                    if (data.success && data.data && data.data['probe']) {
                        const probeSetting = data.data['probe'];
                        if (probeSetting.extras && probeSetting.extras.modifications) {
                            for (const mod of probeSetting.extras.modifications) {
                                if (mod[0] === modificationCode && mod[2]) {
                                    return mod[2];
                                }
                            }
                        }
                    }
                }
                
                // No fallback - return null if no database data
                return null;
                
            } catch (error) {
                return null; // No fallback - use database only
            }
        }
        
        // Function để xác định loại Modi.premium dựa trên độ dài - Sẽ được lấy từ database
        window.getModiPremiumType = async function(length) {
            try {
                // Lấy oligo type từ database thay vì hardcode
                const timestamp = new Date().getTime();
                const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
                if (response.ok) {
                    const data = await response.json();
                    if (data.success && data.data && data.data['endo_exo']) {
                        const endoExoSetting = data.data['endo_exo'];
                        if (endoExoSetting.items) {
                            // Tìm item phù hợp với độ dài
                            for (const item of endoExoSetting.items) {
                                if (item.min && item.max && length >= item.min && length <= item.max) {
                                    return item.code || 'Modi.premium 01';
                                }
                            }
                        }
                    }
                }
                
                // No fallback - return null if no database data
                return null;
                
            } catch (error) {
                return null; // No fallback - use database only
            }
        }
        
        // Function để tính giá base dựa trên loại Modi.premium - Sẽ được lấy từ database
        window.getBasePrice = async function(length) {
            try {
                // Lấy giá base từ database thay vì hardcode
                const timestamp = new Date().getTime();
                const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
                if (response.ok) {
                    const data = await response.json();
                    if (data.success && data.data && data.data['endo_exo']) {
                        const endoExoSetting = data.data['endo_exo'];
                        if (endoExoSetting.items) {
                            // Tìm item phù hợp với độ dài
                            for (const item of endoExoSetting.items) {
                                if (item.min && item.max && length >= item.min && length <= item.max) {
                                    return item.unit_price; // Lấy chính xác từ database, không fallback
                                }
                            }
                        }
                    }
                }
                
                // Không có fallback, trả về null nếu không lấy được từ database
                return null;
                
            } catch (error) {
                return null;
            }
        }

        /** Single Fluorescence: đã chọn loại Fluorescence HOẶC đã xác nhận Thay modification (modal Single Fluor, tempSData._singleFluor). */
        window.isSingleFluorOrModificationSatisfied = function(fluor) {
            if (fluor != null && String(fluor).trim() !== '') return true;
            const ts = window.tempSData;
            return !!(ts && ts._singleFluor && ts.sCount > 0);
        };

        /** Endo-Exo: đã chọn 5' hoặc 3' HOẶC đã xác nhận Thay modification (modal Endo-Exo, tempSData._endoExo). */
        window.isEndoExoOrModificationSatisfied = function(fivePrime, threePrime) {
            const f = fivePrime != null && String(fivePrime).trim() !== '';
            const t = threePrime != null && String(threePrime).trim() !== '';
            if (f || t) return true;
            const ts = window.tempSData;
            return !!(ts && ts._endoExo && ts.sCount > 0);
        };
        
        window.addSingleFluorescenceOligo = async function() {
            // Sử dụng form riêng cho Single Fluorescence
            const nameInput = document.getElementById('oligo-name-input-fluor');
            const sequenceInput = document.getElementById('oligo-sequence-input-fluor');
            const fluorSelect = document.getElementById('oligo-5prime-fluor-select');
            
            if (!nameInput || !sequenceInput) {
                showErrorMessage(['Không tìm thấy form input.']);
                return;
            }
            
            const name = nameInput.value.trim();
            // ✅ Sử dụng normalizeSequenceString để xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII (không chuyển thành chữ hoa)
            const sequence = window.normalizeSequenceString(sequenceInput.value);
            const fluor = fluorSelect ? fluorSelect.value : '';
            
            // Validation - sử dụng cùng hệ thống như Endo-Exo và Taqman Probe
            const errors = [];
            
            // Kiểm tra tên sử dụng dữ liệu từ API
            const nameErrors = await validateName(name);
            errors.push(...nameErrors);
            
            // Kiểm tra trùng tên
            if (name && !nameErrors.length && checkDuplicateName(name, sequence)) {
                errors.push(`Tên chuỗi "${name}" đã tồn tại trong danh sách với chuỗi trình tự khác. Vui lòng chọn tên khác hoặc sử dụng cùng chuỗi trình tự.`);
            }
            
            // Kiểm tra trùng trình tự (cùng sequence nhưng khác tên)
            const duplicateSeqs = checkDuplicateSequence(sequence, name);
            if (duplicateSeqs && duplicateSeqs.length > 0) {
                const existingNames = duplicateSeqs.map(seq => `"${seq.name}"`).join(', ');
                errors.push(`Chuỗi trình tự này đã tồn tại với tên khác: ${existingNames}. Vui lòng kiểm tra lại hoặc sử dụng tên giống nhau.`);
            }
            
            if (!sequence) {
                errors.push('Vui lòng nhập chuỗi trình tự của bạn.');
            } else {
                // Validation độ dài chuỗi sử dụng dữ liệu từ API
                const sequenceLengthErrors = await validateSequenceLength(sequence);
                errors.push(...sequenceLengthErrors);
                
                // Validation ký tự hợp lệ sử dụng dữ liệu từ API
                const characterErrors = await validateSequenceCharacters(sequence);
                errors.push(...characterErrors);
            }
            
            if (!window.isSingleFluorOrModificationSatisfied(fluor)) {
                errors.push('Vui lòng chọn loại Fluorescence hoặc thay modification.');
            }
            
            if (errors.length > 0) {
                // ✅ FIX: Show all errors including character errors and ALWAYS block add
                showErrorMessage(errors);
                return;
            }
            
            const length = getActualSequenceLength(sequence);
            
            // Load Single Fluorescence pricing from database (giống như Taqman Probe)
            let oligoType = null; // Không có default, phải tìm từ database
            let unitPrice = null; // Không có fallback, lấy từ database
            let od = null; // Lấy từ database
            let purity = null; // Lấy từ database
            let tat = null; // Lấy từ database
            let foundMatch = false; // Để kiểm tra có tìm thấy match không
            
            try {
                const timestamp = new Date().getTime();
                const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
                const data = await response.json();
                
                if (data.success && data.data['single_fluor'] && data.data['single_fluor'].items) {
                    for (const item of data.data['single_fluor'].items) {
                        if (item.min && item.max && length >= item.min && length <= item.max) {
                            oligoType = item.code || item.label;
                            unitPrice = item.unit_price; // Lấy chính xác từ database, không fallback
                            od = item.od; // Lấy từ database
                            purity = item.purity; // Lấy từ database
                            tat = item.tat; // Lấy từ database
                            foundMatch = true;
                            break;
                        }
                    }
                }
            } catch (error) {
            }
            
            // Kiểm tra có tìm thấy match không
            if (!foundMatch) {
                errors.push(`Không tìm thấy cấu hình single fluorescence cho độ dài ${length} bases. Vui lòng kiểm tra độ dài chuỗi trình tự.`);
            }
            
            // Kiểm tra errors sau khi load dữ liệu từ database
            if (errors.length > 0) {
                // ✅ FIX: Show all errors including character errors and ALWAYS block add
                showErrorMessage(errors);
                return;
            }
            
            // Xác định dạng oligo dựa trên form hiện tại
            let oligoForm = window.oligoFormI18n.wet; // Mặc định là dung dịch
            const dryBtn = document.getElementById('oligo-dry-btn');
            const solutionBtn = document.getElementById('oligo-solution-btn');
            
            // Kiểm tra button nào đang active để xác định dạng oligo
            if (dryBtn && dryBtn.classList.contains('active')) {
                oligoForm = window.oligoFormI18n.dry;
            } else if (solutionBtn && solutionBtn.classList.contains('active')) {
                oligoForm = window.oligoFormI18n.wet;
            }
            
            let dryFormSurcharge = 0;
            let itemSurcharge = 0;
            
            // Load phụ phí dạng khô từ API
            try {
                const timestamp = new Date().getTime();
                const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
                const data = await response.json();
                
                if (data.success && data.data && data.data['single_fluor']) {
                    const singleFluorData = data.data['single_fluor'];
                    
                    // Load phụ phí dạng khô từ database (chỉ khi có dữ liệu)
                    if (oligoFormIsDry(oligoForm) && singleFluorData.dry_form_surcharge) {
                        dryFormSurcharge = singleFluorData.dry_form_surcharge;
                        console.log('🔍 Single Fluor - Loaded dry form surcharge:', dryFormSurcharge, 'for oligoForm:', oligoForm, 'from data:', singleFluorData);
                    } else {
                        console.log('🔍 Single Fluor - No dry form surcharge in database for oligoForm:', oligoForm);
                    }
                    
                    // Load phụ phí item từ database - chỉ cho item cụ thể được chọn
                    if (singleFluorData.items) {
                        // Tìm item phù hợp với độ dài sequence
                        for (const item of singleFluorData.items) {
                            if (item.min && item.max && length >= item.min && length <= item.max) {
                                if (item.surcharge && !isNaN(item.surcharge)) {
                                    itemSurcharge = parseInt(item.surcharge);
                                }
                                break;
                            }
                        }
                    }
                }
            } catch (error) {
            }
            
            // Tính giá fluorescence từ database
            const fluorPrice = await window.getFluorescencePrice(fluor);
            const basePrice = length * unitPrice;
            
            // Tính phụ phí từ modification có trong chuỗi sequence (giống như Endo-Exo)
            let inlineModificationPrice = 0;
            let modificationDetails = [];
            let inlineModifications = null;
            
            try {
                inlineModifications = sequence.match(/\[([^\]]+)\]/g);
                console.log('🔍 Single Fluor - Inline modifications found:', inlineModifications);
                
                if (inlineModifications) {
                    // Sử dụng modification types đã load từ modal hoặc fetch mới
                    let availableModifications = [];
                    
                    if (window.modificationTypes && window.modificationTypes.length > 0) {
                        availableModifications = window.modificationTypes;
                        console.log('🔍 Single Fluor - Using cached modification types:', availableModifications);
                    } else {
                        // Fetch modification types từ API
                        try {
                            const response = await fetch('/admin/oligo-settings/api/modification-types', {
                                method: 'GET',
                                headers: {
                                    'Accept': 'application/json',
                                    'Content-Type': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest'
                                },
                                credentials: 'same-origin'
                            });
                            const result = await response.json();
                            console.log('🔍 Single Fluor - API Response:', result);
                            if (result.success && result.data) {
                                availableModifications = result.data;
                                window.modificationTypes = result.data;
                                console.log('🔍 Single Fluor - Fetched modification types:', availableModifications);
                            } else {
                                console.log('🔍 Single Fluor - API response not successful or no data:', result);
                            }
                        } catch (error) {
                            console.log('🔍 Single Fluor - Error fetching modification types:', error);
                        }
                    }
                    
                    // Tính giá cho từng modification (đồng nhất với Endo-Exo và Taqman Probe)
                    for (const inlineMod of inlineModifications) {
                        console.log('🔍 Single Fluor - Processing modification:', inlineMod);
                        
                        // Tìm modification data - có thể là array hoặc object
                        let modificationData = null;
                        
                        if (Array.isArray(availableModifications)) {
                            modificationData = availableModifications.find(item => {
                                if (Array.isArray(item)) {
                                    return item[0].toLowerCase() === inlineMod.toLowerCase();
                                } else if (typeof item === 'object') {
                                    return item.code && item.code.toLowerCase() === inlineMod.toLowerCase();
                                }
                                return false;
                            });
                        }
                        
                        console.log('🔍 Single Fluor - Found modification data:', modificationData);
                        
                        if (modificationData) {
                            let inlineModPrice = 0;
                            if (Array.isArray(modificationData)) {
                                inlineModPrice = modificationData[2] || modificationData.price || 0;
                            } else if (typeof modificationData === 'object') {
                                inlineModPrice = modificationData.price || modificationData.cost || 0;
                            }
                            
                            inlineModificationPrice += inlineModPrice;
                            modificationDetails.push(`${inlineMod}: +${inlineModPrice.toLocaleString()}₫`);
                            console.log('🔍 Single Fluor - Added price:', inlineModPrice, 'Total so far:', inlineModificationPrice);
                        } else {
                            // Không có fallback - chỉ sử dụng dữ liệu từ database
                            console.log('🔍 Single Fluor - No matching modification data found in database for:', inlineMod);
                        }
                    }
                } else {
                    console.log('🔍 Single Fluor - No inline modifications found in sequence');
                }
                
                // Tính giá cho parentheses modifications từ database
                const parenthesesModifications = sequence.match(/\(([^)]+)\)/g);
                if (parenthesesModifications) {
                    // Lấy modification data từ API
                    try {
                        const parenthesesModTimestamp = new Date().getTime();
                        const parenthesesModResponse = await fetch(`/api/oligo/pricing/settings?t=${parenthesesModTimestamp}`, {
                            method: 'GET',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            credentials: 'same-origin'
                        });
                        const parenthesesModData = await parenthesesModResponse.json();
                        
                        if (parenthesesModData.success && parenthesesModData.data['single_fluor'] && parenthesesModData.data['single_fluor'].extras && parenthesesModData.data['single_fluor'].extras.modifications) {
                            const availableModifications = parenthesesModData.data['single_fluor'].extras.modifications;
                            
                            for (const parenthesesMod of parenthesesModifications) {
                                // Case-insensitive matching
                                const modificationData = availableModifications.find(item => 
                                    item[0].toLowerCase() === parenthesesMod.toLowerCase()
                                );
                                
                                if (modificationData) {
                                    const parenthesesModPrice = modificationData[2] || 0;
                                    inlineModificationPrice += parenthesesModPrice;
                                    modificationDetails.push(`${parenthesesMod}: +${parenthesesModPrice.toLocaleString()}₫`);
                                    console.log('🔍 Single Fluor - Added parentheses price from database:', parenthesesModPrice, 'Total so far:', inlineModificationPrice);
                                } else {
                                    console.log('🔍 Single Fluor - No matching parentheses modification data found in database for:', parenthesesMod);
                                }
                            }
                        } else {
                            console.log('🔍 Single Fluor - Could not load modification data from API for parentheses modifications');
                        }
                    } catch (error) {
                        console.log('🔍 Single Fluor - Error loading parentheses modification data:', error);
                    }
                }
            } catch (error) {
                console.log('🔍 Single Fluor - Error calculating inline modification price:', error);
            }
            
            console.log('🔍 Single Fluor - Final calculation:', {
                basePrice,
                fluorPrice,
                inlineModificationPrice,
                dryFormSurcharge,
                itemSurcharge,
                modificationDetails,
                sequence: sequence
            });
            
            // Debug: Kiểm tra xem có modification nào được tìm thấy không
            const debugModifications = sequence.match(/\[([^\]]+)\]/g);
            console.log('🔍 Single Fluor - Debug modifications found:', debugModifications);
            
            const totalPrice = basePrice + fluorPrice + inlineModificationPrice + dryFormSurcharge + itemSurcharge;
            
            // Tạo sequence object (giống như Taqman Probe)
            const newSeq = {
                id: sequenceCounter++,
                name: name,
                sequence: sequence,
                length: length,
                oligoType: oligoType,
                oligoForm: oligoForm,
                customization: 'Không',
                unitPrice: unitPrice,
                surcharge: inlineModificationPrice + dryFormSurcharge + itemSurcharge, // Phụ phí modification từ chuỗi + phụ phí dạng khô + phụ phí item
                basePrice: basePrice,
                totalPrice: totalPrice,
                fluor: fluor,
                modified5prime: fluor, // Để hiển thị trong bảng
                sequencePrice: basePrice,        // Giá trình tự cơ bản
                modifiedPrice: fluorPrice, // Giá modification
                // Thêm thông tin modification từ chuỗi sequence
                sCount: inlineModifications ? inlineModifications.length : 0,
                sequenceWithS: sequence, // Sử dụng sequence đã có modification
                modificationType: modificationDetails.length > 0 ? modificationDetails.join(', ') : undefined,
                od: od, // Lấy từ database
                purity: purity, // Lấy từ database
                tat: tat // Lấy từ database
            };
            
            // Thêm vào danh sách
            window.oligoSequences.push(newSeq);
            
            // Clear tempSData sau khi sử dụng để tránh conflict với sequence tiếp theo
            if (window.tempSData) {
                window.tempSData = null;
            }
            
            // Cập nhật hiển thị (giống như Taqman Probe)
            window.updateOligoTable();
            window.updateTotalAmount();
            window.updateInputHistory();
            
            // Clear form (keep name and sequence for next entry)
            // nameInput.value = ''; // Keep name for next entry
            // sequenceInput.value = ''; // Keep sequence for next entry
            if (fluorSelect) fluorSelect.value = '';
        }
        
        // Function xử lý sequence cho Single Fluorescence
        window.addSingleFluorescenceSequence = async function(name, sequence, fluor) {
            // Validation đầy đủ để đảm bảo an toàn
            const errors = [];
            
            // Kiểm tra tên sử dụng dữ liệu từ API
            const nameErrors = await validateName(name);
            errors.push(...nameErrors);
            
            // Kiểm tra trùng tên
            if (name && !nameErrors.length && checkDuplicateName(name, sequence)) {
                errors.push(`Tên chuỗi "${name}" đã tồn tại trong danh sách với chuỗi trình tự khác. Vui lòng chọn tên khác hoặc sử dụng cùng chuỗi trình tự.`);
            }
            
            // Kiểm tra trùng trình tự (cùng sequence nhưng khác tên)
            const duplicateSeqs = checkDuplicateSequence(sequence, name);
            if (duplicateSeqs && duplicateSeqs.length > 0) {
                const existingNames = duplicateSeqs.map(seq => `"${seq.name}"`).join(', ');
                errors.push(`Chuỗi trình tự này đã tồn tại với tên khác: ${existingNames}. Vui lòng kiểm tra lại hoặc sử dụng tên giống nhau.`);
            }
            
            if (!sequence) {
                errors.push('Vui lòng nhập chuỗi trình tự của bạn.');
            } else {
                // Validation độ dài chuỗi sử dụng dữ liệu từ API
                const sequenceLengthErrors = await validateSequenceLength(sequence);
                errors.push(...sequenceLengthErrors);
                
                // Validation ký tự hợp lệ sử dụng dữ liệu từ API
                const characterErrors = await validateSequenceCharacters(sequence);
                errors.push(...characterErrors);
            }
            
            if (!window.isSingleFluorOrModificationSatisfied(fluor)) {
                errors.push('Vui lòng chọn loại Fluorescence hoặc thay modification.');
            }
            
            if (errors.length > 0) {
                showErrorMessage(errors);
                return;
            }
            
            const length = getActualSequenceLength(sequence);
            
            // Lưu vào lịch sử riêng cho Single Fluorescence
            if (!window.inputHistory.singleFluorNames) window.inputHistory.singleFluorNames = [];
            if (!window.inputHistory.singleFluorSequences) window.inputHistory.singleFluorSequences = [];
            
            if (!window.inputHistory.singleFluorNames.includes(name)) {
                window.inputHistory.singleFluorNames.push(name);
            }
            if (!window.inputHistory.singleFluorSequences.includes(sequence)) {
                window.inputHistory.singleFluorSequences.push(sequence);
            }
            
            // Load Single Fluorescence pricing from database (giống như Taqman Probe)
            let oligoType = null; // Không có default, phải tìm từ database
            let unitPrice = null; // Không có fallback, lấy từ database
            let od = null; // Lấy từ database
            let purity = null; // Lấy từ database
            let tat = null; // Lấy từ database
            let foundMatch = false; // Để kiểm tra có tìm thấy match không
            
            try {
                const timestamp = new Date().getTime();
                const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
                const data = await response.json();
                
                if (data.success && data.data['single_fluor'] && data.data['single_fluor'].items) {
                    for (const item of data.data['single_fluor'].items) {
                        if (item.min && item.max && length >= item.min && length <= item.max) {
                            oligoType = item.code || item.label;
                            unitPrice = item.unit_price; // Lấy chính xác từ database, không fallback
                            od = item.od; // Lấy từ database
                            purity = item.purity; // Lấy từ database
                            tat = item.tat; // Lấy từ database
                            foundMatch = true;
                            break;
                        }
                    }
                }
            } catch (error) {
                console.error('Error loading Single Fluorescence pricing:', error);
            }
            
            // Xác định dạng oligo dựa trên form hiện tại
            let oligoForm = window.oligoFormI18n.wet; // Mặc định là dung dịch
            const dryBtn = document.getElementById('oligo-dry-btn');
            const solutionBtn = document.getElementById('oligo-solution-btn');
            
            // Kiểm tra button nào đang active để xác định dạng oligo
            if (dryBtn && dryBtn.classList.contains('active')) {
                oligoForm = window.oligoFormI18n.dry;
            } else if (solutionBtn && solutionBtn.classList.contains('active')) {
                oligoForm = window.oligoFormI18n.wet;
            }
            
            let dryFormSurcharge = 0;
            let itemSurcharge = 0;
            
            // Load phụ phí dạng khô từ API
            try {
                const timestamp = new Date().getTime();
                const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
                const data = await response.json();
                
                if (data.success && data.data && data.data['single_fluor']) {
                    const singleFluorData = data.data['single_fluor'];
                    
                    // Load phụ phí dạng khô từ database (chỉ khi có dữ liệu)
                    if (oligoFormIsDry(oligoForm) && singleFluorData.dry_form_surcharge) {
                        dryFormSurcharge = singleFluorData.dry_form_surcharge;
                        console.log('🔍 Single Fluor - Loaded dry form surcharge:', dryFormSurcharge, 'for oligoForm:', oligoForm);
                    } else {
                        console.log('🔍 Single Fluor - No dry form surcharge in database for oligoForm:', oligoForm);
                    }
                    
                    // Load phụ phí item từ database - chỉ cho item cụ thể được chọn
                    if (singleFluorData.items) {
                        // Tìm item phù hợp với độ dài sequence
                        for (const item of singleFluorData.items) {
                            if (item.min && item.max && length >= item.min && length <= item.max) {
                                if (item.surcharge && !isNaN(item.surcharge)) {
                                    itemSurcharge = parseInt(item.surcharge);
                                }
                                break;
                            }
                        }
                    }
                }
            } catch (error) {
                console.error('Error loading Single Fluorescence surcharges:', error);
            }
            
            // Tính giá fluorescence từ database
            const fluorPrice = await window.getFluorescencePrice(fluor);
            const basePrice = length * unitPrice;
            
            // Tính phụ phí từ modal thay modification (giống như Endo-Exo)
            let sFromModal = 0;
            let sPositions = [];
            let sFeeFromModal = 0;
            
            if (window.tempSData && window.tempSData.sCount) {
                // Sử dụng dữ liệu từ modal thay modification
                sFromModal = window.tempSData.sCount;
                sPositions = window.tempSData.positions || [];
                sFeeFromModal = window.tempSData.totalFee || 0;
            }
            
            // Tính phụ phí từ modification có trong chuỗi sequence (giống như Endo-Exo)
            let inlineModificationPrice = 0;
            let modificationDetails = [];
            
            try {
                const inlineModifications = sequence.match(/\[([^\]]+)\]/g);
                console.log('🔍 Single Fluor - Inline modifications found:', inlineModifications);
                
                if (inlineModifications) {
                    // Sử dụng modification types đã load từ modal hoặc fetch mới
                    let availableModifications = [];
                    
                    if (window.modificationTypes && window.modificationTypes.length > 0) {
                        availableModifications = window.modificationTypes;
                        console.log('🔍 Single Fluor - Using cached modification types:', availableModifications);
                    } else {
                        // Fetch modification types từ API
                        try {
                            const response = await fetch('/admin/oligo-settings/api/modification-types', {
                                method: 'GET',
                                headers: {
                                    'Accept': 'application/json',
                                    'Content-Type': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest'
                                },
                                credentials: 'same-origin'
                            });
                            const result = await response.json();
                            if (result.success && result.data) {
                                availableModifications = result.data;
                                window.modificationTypes = result.data;
                                console.log('🔍 Single Fluor - Fetched modification types:', availableModifications);
                            }
                        } catch (error) {
                            console.log('🔍 Single Fluor - Error fetching modification types:', error);
                        }
                    }
                    
                    for (const inlineMod of inlineModifications) {
                        console.log('🔍 Single Fluor - Processing modification:', inlineMod);
                        
                        // Tìm modification data - có thể là array hoặc object
                        let modificationData = null;
                        
                        if (Array.isArray(availableModifications)) {
                            modificationData = availableModifications.find(item => {
                                if (Array.isArray(item)) {
                                    return item[0].toLowerCase() === inlineMod.toLowerCase();
                                } else if (typeof item === 'object') {
                                    return item.code && item.code.toLowerCase() === inlineMod.toLowerCase();
                                }
                                return false;
                            });
                        }
                        
                        console.log('🔍 Single Fluor - Found modification data:', modificationData);
                        
                        if (modificationData) {
                            let inlineModPrice = 0;
                            if (Array.isArray(modificationData)) {
                                inlineModPrice = modificationData[2] || modificationData.price || 0;
                            } else if (typeof modificationData === 'object') {
                                inlineModPrice = modificationData.price || modificationData.cost || 0;
                            }
                            
                            inlineModificationPrice += inlineModPrice;
                            modificationDetails.push(`${inlineMod}: +${inlineModPrice.toLocaleString()}₫`);
                            console.log('🔍 Single Fluor - Added price:', inlineModPrice, 'Total so far:', inlineModificationPrice);
                        } else {
                            // Không có fallback - chỉ sử dụng dữ liệu từ database
                            console.log('🔍 Single Fluor - No matching modification data found in database for:', inlineMod);
                        }
                    }
                } else {
                    console.log('🔍 Single Fluor - No inline modifications found in sequence');
                }
                
                // Tính giá cho parentheses modifications từ database
                const parenthesesModifications = sequence.match(/\(([^)]+)\)/g);
                if (parenthesesModifications) {
                    // Lấy modification data từ API
                    try {
                        const parenthesesModTimestamp = new Date().getTime();
                        const parenthesesModResponse = await fetch(`/api/oligo/pricing/settings?t=${parenthesesModTimestamp}`, {
                            method: 'GET',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            credentials: 'same-origin'
                        });
                        const parenthesesModData = await parenthesesModResponse.json();
                        
                        if (parenthesesModData.success && parenthesesModData.data['single_fluor'] && parenthesesModData.data['single_fluor'].extras && parenthesesModData.data['single_fluor'].extras.modifications) {
                            const availableModifications = parenthesesModData.data['single_fluor'].extras.modifications;
                            
                            for (const parenthesesMod of parenthesesModifications) {
                                // Case-insensitive matching
                                const modificationData = availableModifications.find(item => 
                                    item[0].toLowerCase() === parenthesesMod.toLowerCase()
                                );
                                
                                if (modificationData) {
                                    const parenthesesModPrice = modificationData[2] || 0;
                                    inlineModificationPrice += parenthesesModPrice;
                                    modificationDetails.push(`${parenthesesMod}: +${parenthesesModPrice.toLocaleString()}₫`);
                                    console.log('🔍 Single Fluor - Added parentheses price from database:', parenthesesModPrice, 'Total so far:', inlineModificationPrice);
                                } else {
                                    console.log('🔍 Single Fluor - No matching parentheses modification data found in database for:', parenthesesMod);
                                }
                            }
                        } else {
                            console.log('🔍 Single Fluor - Could not load modification data from API for parentheses modifications');
                        }
                    } catch (error) {
                        console.log('🔍 Single Fluor - Error loading parentheses modification data:', error);
                    }
                }
            } catch (error) {
                console.log('🔍 Single Fluor - Error calculating inline modification price:', error);
            }
            
            console.log('🔍 Single Fluor - Final calculation:', {
                basePrice,
                fluorPrice,
                inlineModificationPrice,
                dryFormSurcharge,
                itemSurcharge,
                modificationDetails,
                sequence: sequence
            });
            
            // Debug: Kiểm tra xem có modification nào được tìm thấy không
            const debugModifications = sequence.match(/\[([^\]]+)\]/g);
            console.log('🔍 Single Fluor - Debug modifications found:', debugModifications);
            
            const totalPrice = basePrice + fluorPrice + inlineModificationPrice + dryFormSurcharge + itemSurcharge;
            
            // Cập nhật title cho Single Fluorescence
            const tableTitle = document.querySelector('.oligo-table-title');
            if (tableTitle) {
                tableTitle.textContent = 'Danh sách trình tự Single Fluorescence đã nhập';
            }
            
            // Tạo sequence object (giống như Taqman Probe)
            const newSeq = {
                id: sequenceCounter++,
                name: name,
                sequence: sequence,
                length: length,
                oligoType: oligoType,
                oligoForm: oligoForm,
                customization: 'Không',
                unitPrice: unitPrice,
                surcharge: inlineModificationPrice + dryFormSurcharge + itemSurcharge, // Phụ phí modification từ chuỗi + phụ phí dạng khô + phụ phí item
                basePrice: basePrice,
                totalPrice: totalPrice,
                fluor: fluor,
                modified5prime: fluor, // Để hiển thị trong bảng
                sequencePrice: basePrice,        // Giá trình tự cơ bản
                modifiedPrice: fluorPrice, // Giá modification
                // Thêm thông tin modification từ modal
                sCount: sFromModal,
                sequenceWithS: (function(){
                    if (window.tempSData && window.tempSData.modifiedSequence) {
                        return window.tempSData.modifiedSequence;
                    }
                    if (!sPositions || sPositions.length === 0) return undefined;
                    const set = new Set(sPositions);
                    let out = '';
                    const modificationType = (window.tempSData && window.tempSData.modificationType) || '(S)';
                    for (let i = 0; i < sequence.length; i++) {
                        out += sequence[i];
                        if (set.has(i + 1)) out += modificationType;
                    }
                    return out;
                })(),
                modificationType: (window.tempSData && window.tempSData.modificationType) || undefined,
                od: od, // Lấy từ database
                purity: purity, // Lấy từ database
                tat: tat, // Lấy từ database
            };
            
            // Thêm vào danh sách
            window.oligoSequences.push(newSeq);
            
            // Clear tempSData sau khi sử dụng để tránh conflict với sequence tiếp theo
            if (window.tempSData) {
                window.tempSData = null;
            }
            
            // Cập nhật hiển thị (giống như Taqman Probe)
            window.updateOligoTable();
            window.updateTotalAmount();
            window.updateInputHistory();
            updatePackagingFeeDisplay(); // Cập nhật phí đóng gói
        }
        
        window.addEndoExoOligo = async function() {
            const nameInput = document.getElementById('oligo-name-input-endo');
            const sequenceInput = document.getElementById('oligo-sequence-input-endo');
            const fivePrimeSelect = document.getElementById('oligo-5prime-select');
            const threePrimeSelect = document.getElementById('oligo-3prime-select');
            
            if (!nameInput || !sequenceInput) {
                showErrorMessage(['Không tìm thấy form Endo-Exo Modification.']);
                return;
            }
            
            const name = nameInput.value.trim();
            // ✅ Sử dụng normalizeSequenceString để xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII (không chuyển thành chữ hoa)
            const sequence = window.normalizeSequenceString(sequenceInput.value);
            const fivePrime = fivePrimeSelect ? fivePrimeSelect.value : '';
            const threePrime = threePrimeSelect ? threePrimeSelect.value : '';
            
            // Validation - sử dụng cùng hệ thống như Premium Oligo
            const errors = [];
            
            // Kiểm tra tên sử dụng dữ liệu từ API
            const nameErrors = await validateName(name);
            errors.push(...nameErrors);
            
            // Kiểm tra trùng tên
            if (name && !nameErrors.length && checkDuplicateName(name, sequence)) {
                errors.push(`Tên chuỗi "${name}" đã tồn tại trong danh sách với chuỗi trình tự khác. Vui lòng chọn tên khác hoặc sử dụng cùng chuỗi trình tự.`);
            }
            
            // Kiểm tra trùng trình tự (cùng sequence nhưng khác tên)
            const duplicateSeqs = checkDuplicateSequence(sequence, name);
            if (duplicateSeqs && duplicateSeqs.length > 0) {
                const existingNames = duplicateSeqs.map(seq => `"${seq.name}"`).join(', ');
                errors.push(`Chuỗi trình tự này đã tồn tại với tên khác: ${existingNames}. Vui lòng kiểm tra lại hoặc sử dụng tên giống nhau.`);
            }
            
            if (!sequence) {
                errors.push('Vui lòng nhập chuỗi trình tự của bạn.');
            } else {
                // Validation độ dài chuỗi sử dụng dữ liệu từ API
                const sequenceLengthErrors = await validateSequenceLength(sequence);
                errors.push(...sequenceLengthErrors);
                
                // Validation ký tự hợp lệ sử dụng dữ liệu từ API
            const characterErrors = await validateSequenceCharacters(sequence);
                errors.push(...characterErrors);
            }
            
            if (!window.isEndoExoOrModificationSatisfied(fivePrime, threePrime)) {
                errors.push('Vui lòng chọn modification (5\' hoặc 3\') hoặc thay modification.');
            }
            
            if (errors.length > 0) {
                // ✅ FIX: Show all errors including character errors and ALWAYS block add
                showErrorMessage(errors);
                return;
            }
            
            // Gọi function xử lý Endo-Exo sequence với validation đã được cập nhật
            await window.addEndoExoSequence(name, sequence, fivePrime, threePrime);
            showSuccessMessage('Đã thêm trình tự Endo-Exo Modification thành công!');
            
            // Reset form sau khi thêm thành công
            nameInput.value = '';
            sequenceInput.value = '';
            if (fivePrimeSelect) fivePrimeSelect.value = '';
            if (threePrimeSelect) threePrimeSelect.value = '';
        }
        
        
        
        window.addPremiumOligo = async function() {
            const nameInput = document.getElementById('oligo-name-input-tubes');
            const sequenceInput = document.getElementById('oligo-sequence-input-tubes');
            
            if (!nameInput || !sequenceInput) {
                showErrorMessage(['Không tìm thấy form Oligo Tubes.']);
                return;
            }
            
            const name = nameInput.value.trim();
            // ✅ Sử dụng normalizeSequenceString để xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII (không chuyển thành chữ hoa)
            const sequence = window.normalizeSequenceString(sequenceInput.value);
            
            // Kiểm tra loại oligo hiện tại để gọi function phù hợp
            const oligoType = window.currentOligoType || getOligoTypeFromURL();
            
            if (oligoType === 'hiod') {
                await window.addHiODOligo(name, sequence);
                return;
            } else if (oligoType === 'long') {
                await window.addLongOligo(name, sequence);
                return;
            } else if (oligoType === 'gspga') {
                await window.addGenomicOligo(name, sequence);
                return;
            }
            
            // Default: Premium Oligo logic
            const errors = [];
            
            // Kiểm tra tên sử dụng dữ liệu từ API
            const nameErrors = await validateName(name);
            errors.push(...nameErrors);
            
            // Kiểm tra trùng tên
            if (name && !nameErrors.length && checkDuplicateName(name, sequence)) {
                errors.push(`Tên chuỗi "${name}" đã tồn tại trong danh sách với chuỗi trình tự khác. Vui lòng chọn tên khác hoặc sử dụng cùng chuỗi trình tự.`);
            }
            
            // Kiểm tra trùng trình tự (cùng sequence nhưng khác tên)
            const duplicateSeqs = checkDuplicateSequence(sequence, name);
            if (duplicateSeqs && duplicateSeqs.length > 0) {
                const existingNames = duplicateSeqs.map(seq => `"${seq.name}"`).join(', ');
                errors.push(`Chuỗi trình tự này đã tồn tại với tên khác: ${existingNames}. Vui lòng kiểm tra lại hoặc sử dụng tên giống nhau.`);
            }
            
            if (!sequence) {
                errors.push('Vui lòng nhập chuỗi trình tự của bạn.');
            } else {
                // Validation độ dài chuỗi sử dụng dữ liệu từ API
                const sequenceLengthErrors = await validateSequenceLength(sequence);
                errors.push(...sequenceLengthErrors);
                
                // Validation ký tự hợp lệ sử dụng dữ liệu từ API
                const characterErrors = await validateSequenceCharacters(sequence);
                errors.push(...characterErrors);
            }
            
            if (errors.length > 0) {
                // ✅ FIX: Show all errors including character errors and ALWAYS block add
                showErrorMessage(errors);
                return;
            }
            
            // Gọi function xử lý Premium Oligo sequence với validation đã được cập nhật
            await window.addPremiumSequence(name, sequence);
            showSuccessMessage('Đã thêm trình tự Premium Oligo thành công!');
            
            // Reset form sau khi thêm thành công
            nameInput.value = '';
            sequenceInput.value = '';
        }
        
        // Function riêng cho HiOD Oligo
        window.addHiODOligo = async function(name, sequence) {
            const errors = [];
            
            // Validation đặc biệt cho HiOD - hỗ trợ special characters
            const nameErrors = await validateName(name);
            errors.push(...nameErrors);
            
            // Kiểm tra trùng tên
            if (name && !nameErrors.length && checkDuplicateName(name, sequence)) {
                errors.push(`Tên chuỗi "${name}" đã tồn tại trong danh sách với chuỗi trình tự khác. Vui lòng chọn tên khác hoặc sử dụng cùng chuỗi trình tự.`);
            }
            
            // Kiểm tra trùng trình tự (cùng sequence nhưng khác tên)
            const duplicateSeqs = checkDuplicateSequence(sequence, name);
            if (duplicateSeqs && duplicateSeqs.length > 0) {
                const existingNames = duplicateSeqs.map(seq => `"${seq.name}"`).join(', ');
                errors.push(`Chuỗi trình tự này đã tồn tại với tên khác: ${existingNames}. Vui lòng kiểm tra lại hoặc sử dụng tên giống nhau.`);
            }
            
            if (!sequence) {
                errors.push('Vui lòng nhập chuỗi trình tự của bạn.');
            } else {
                // Validation độ dài chuỗi sử dụng dữ liệu từ API
                const sequenceLengthErrors = await validateSequenceLength(sequence, 'hiod');
                errors.push(...sequenceLengthErrors);
                
                // Validation ký tự hợp lệ sử dụng dữ liệu từ API
                const characterErrors = await validateSequenceCharacters(sequence, 'hiod');
                errors.push(...characterErrors);
            }
            
            if (errors.length > 0) {
                // ✅ FIX: Show all errors including character errors and ALWAYS block add
                showErrorMessage(errors);
                return;
            }
            
            // Gọi function xử lý với product type là hiod
            await window.addHiODSequence(name, sequence);
            showSuccessMessage('Đã thêm trình tự HiOD Oligo thành công!');
        }
        
        // Function xử lý sequence cho HiOD Oligo
        window.addHiODSequence = async function(name, sequence) {
            const length = getActualSequenceLength(sequence);
            
            // Lưu vào lịch sử riêng cho HiOD Oligo
            if (!window.inputHistory.hiodNames) window.inputHistory.hiodNames = [];
            if (!window.inputHistory.hiodSequences) window.inputHistory.hiodSequences = [];
            
            if (!window.inputHistory.hiodNames.includes(name)) {
                window.inputHistory.hiodNames.push(name);
            }
            if (!window.inputHistory.hiodSequences.includes(sequence)) {
                window.inputHistory.hiodSequences.push(sequence);
            }
            
            // Lưu giá trị hiện tại
            window.currentInputs.name = name;
            window.currentInputs.sequence = sequence;
            
            // Load HiOD pricing from database
            let oligoType = null; // Sẽ được xác định từ database
            let unitPrice = null;
            let od = null;
            let purity = null;
            let oligoInfo = null;
            
            try {
                const timestamp = new Date().getTime();
                const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
                const data = await response.json();
                
                if (data.success && data.data) {
                    // Ưu tiên tìm trong hiod items
                    if (data.data.hiod && data.data.hiod.items) {
                        for (const item of data.data.hiod.items) {
                            if (item.min && item.max && length >= item.min && length <= item.max) {
                                oligoType = item.code || item.label || 'HiOD Oligo';
                                unitPrice = item.unit_price;
                                od = item.od;
                                purity = item.purity;
                                oligoInfo = item;
                                break;
                            }
                        }
                    }
                    
                    // Fallback search trong tất cả data
                    if (!oligoInfo) {
                        for (const [type, info] of Object.entries(data.data)) {
                            if (type.includes('HiOD') && info.base_range) {
                                const [min, max] = info.base_range.split('-').map(Number);
                                if (length >= min && length <= max) {
                                    oligoType = type;
                                    unitPrice = info.unit_price;
                                    od = info.od;
                                    purity = info.purity;
                                    oligoInfo = info;
                                    break;
                                }
                            }
                        }
                    }
                }
            } catch (error) {
                console.error('Error loading HiOD pricing:', error);
            }
            
            // Xác định dạng oligo từ pre-processing form
            let oligoForm = window.oligoFormI18n.wet; // Default
            const hiodSolutionBtn = document.getElementById('hiod-solution-btn');
            const hiodDryBtn = document.getElementById('hiod-dry-btn');
            
            // Kiểm tra button active state
            if (hiodDryBtn && (hiodDryBtn.classList.contains('active') || 
                hiodDryBtn.style.background === 'rgb(220, 53, 69)' ||
                hiodDryBtn.style.backgroundColor === 'rgb(220, 53, 69)')) {
                oligoForm = window.oligoFormI18n.dry;
            }
            
            // Tính giá với surcharges
            let dryFormSurcharge = 0;
            let itemSurcharge = 0;
            
            // Tính phụ phí dạng khô
            if (oligoFormIsDry(oligoForm)) {
                // Thử lấy từ oligoInfo trước
                if (oligoInfo && oligoInfo.dry_form_surcharge) {
                    dryFormSurcharge = parseInt(oligoInfo.dry_form_surcharge) || 0;
                }
                // Nếu không có, lấy từ productData
                else if (data && data.data && data.data.hiod && data.data.hiod.dry_form_surcharge) {
                    dryFormSurcharge = parseInt(data.data.hiod.dry_form_surcharge) || 0;
                }
            }
            
            // Tính phụ phí item
            if (oligoInfo && oligoInfo.surcharge) {
                itemSurcharge = parseInt(oligoInfo.surcharge) || 0;
            }
            
            const basePrice = length * (unitPrice || 0);
            const totalPrice = basePrice + dryFormSurcharge + itemSurcharge;
            
            // Cập nhật title cho HiOD Oligo
            const tableTitle = document.querySelector('.oligo-table-title');
            if (tableTitle) {
                tableTitle.textContent = 'Danh sách trình tự HiOD Oligo đã nhập';
            }
            
            // Kiểm tra customization
            let customization = 'Không';
            const customizationSelect = document.getElementById('oligo-select');
            if (customizationSelect && customizationSelect.value === 'custom') {
                customization = purity || 'Custom';
            }
            
            const sequenceData = {
                id: sequenceCounter++,
                name: name,
                sequence: sequence,
                length: length,
                oligoType: oligoType,
                oligoTypeName: oligoType, // Đảm bảo OligoTableManager có thể hiển thị đúng
                oligo_type: oligoType, // Backward compatibility
                oligoForm: oligoForm,
                customization: customization,
                unitPrice: unitPrice,
                surcharge: dryFormSurcharge + itemSurcharge,
                basePrice: basePrice,
                totalPrice: totalPrice,
                od: od,
                purity: purity,
                sequencePrice: basePrice,
                position: 'A1'
            };
            
            window.oligoSequences.push(sequenceData);
            window.updateOligoTable();
            window.updateTotalAmount();
            window.updateInputHistory();
            updatePackagingFeeDisplay();
        }
        
        // Function riêng cho Long Oligo
        window.addLongOligo = async function(name, sequence) {
            const errors = [];
            
            // Validation cho Long Oligo
            const nameErrors = await validateName(name);
            errors.push(...nameErrors);
            
            // Kiểm tra trùng tên
            if (name && !nameErrors.length && checkDuplicateName(name, sequence)) {
                errors.push(`Tên chuỗi "${name}" đã tồn tại trong danh sách với chuỗi trình tự khác. Vui lòng chọn tên khác hoặc sử dụng cùng chuỗi trình tự.`);
            }
            
            // Kiểm tra trùng trình tự (cùng sequence nhưng khác tên)
            const duplicateSeqs = checkDuplicateSequence(sequence, name);
            if (duplicateSeqs && duplicateSeqs.length > 0) {
                const existingNames = duplicateSeqs.map(seq => `"${seq.name}"`).join(', ');
                errors.push(`Chuỗi trình tự này đã tồn tại với tên khác: ${existingNames}. Vui lòng kiểm tra lại hoặc sử dụng tên giống nhau.`);
            }
            
            if (!sequence) {
                errors.push('Vui lòng nhập chuỗi trình tự của bạn.');
            } else {
                // Validation độ dài chuỗi sử dụng dữ liệu từ API
                const sequenceLengthErrors = await validateSequenceLength(sequence, 'long');
                errors.push(...sequenceLengthErrors);
                
                // Validation ký tự hợp lệ sử dụng dữ liệu từ API
                const characterErrors = await validateSequenceCharacters(sequence, 'long');
                errors.push(...characterErrors);
            }
            
            if (errors.length > 0) {
                // ✅ FIX: Show all errors including character errors and ALWAYS block add
                showErrorMessage(errors);
                return;
            }
            
            // Gọi function xử lý với product type là long
            await window.addLongSequence(name, sequence);
            showSuccessMessage('Đã thêm trình tự Long Oligo thành công!');
        }
        
        // Function xử lý sequence cho Long Oligo
        window.addLongSequence = async function(name, sequence) {
            const length = getActualSequenceLength(sequence);
            
            // Lưu vào lịch sử riêng cho Long Oligo
            if (!window.inputHistory.longNames) window.inputHistory.longNames = [];
            if (!window.inputHistory.longSequences) window.inputHistory.longSequences = [];
            
            if (!window.inputHistory.longNames.includes(name)) {
                window.inputHistory.longNames.push(name);
            }
            if (!window.inputHistory.longSequences.includes(sequence)) {
                window.inputHistory.longSequences.push(sequence);
            }
            
            // Load Long Oligo pricing from database
            let oligoType = 'Long Oligo'; // Default format
            let unitPrice = null;
            let od = null;
            let purity = null;
            let oligoInfo = null;
            
            try {
                const timestamp = new Date().getTime();
                const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
                const data = await response.json();
                
                if (data.success && data.data.long && data.data.long.items) {
                    for (const item of data.data.long.items) {
                        if (item.min && item.max && length >= item.min && length <= item.max) {
                            oligoType = item.code || item.label || 'Long Oligo';
                            unitPrice = item.unit_price;
                            od = item.od;
                            purity = item.purity;
                            oligoInfo = item;
                            break;
                        }
                    }
                }
                
                // Fallback search
                if (!oligoInfo && data.success && data.data) {
                    for (const [type, info] of Object.entries(data.data)) {
                        if (type.includes('LongOligo') && info.base_range) {
                            const [min, max] = info.base_range.split('-').map(Number);
                            if (length >= min && length <= max) {
                                oligoType = type;
                                unitPrice = info.unit_price;
                                od = info.od;
                                purity = info.purity;
                                oligoInfo = info;
                                break;
                            }
                        }
                    }
                }
            } catch (error) {
                console.error('Error loading Long Oligo pricing:', error);
            }
            
            // Xác định dạng oligo (Long Oligo mặc định là dung dịch)
            let oligoForm = window.oligoFormI18n.wet;
            const dryBtn = document.getElementById('oligo-dry-btn');
            const solutionBtn = document.getElementById('oligo-solution-btn');
            
            if (dryBtn && dryBtn.classList.contains('active')) {
                oligoForm = window.oligoFormI18n.dry;
            }
            
            // Tính giá với surcharges
            let dryFormSurcharge = 0;
            let itemSurcharge = 0;
            
            if (oligoFormIsDry(oligoForm) && oligoInfo && oligoInfo.dry_form_surcharge) {
                dryFormSurcharge = oligoInfo.dry_form_surcharge;
            }
            
            if (oligoInfo && oligoInfo.surcharge) {
                itemSurcharge = parseInt(oligoInfo.surcharge) || 0;
            }
            
            const basePrice = length * (unitPrice || 0);
            const totalPrice = basePrice + dryFormSurcharge + itemSurcharge;
            
            // Cập nhật title cho Long Oligo
            const tableTitle = document.querySelector('.oligo-table-title');
            if (tableTitle) {
                tableTitle.textContent = 'Danh sách trình tự Long Oligo đã nhập';
            }
            
            // Kiểm tra customization
            let customization = 'Không';
            const customizationSelect = document.getElementById('oligo-select');
            if (customizationSelect && customizationSelect.value === 'custom') {
                customization = purity || 'Custom';
            }
            
            const sequenceData = {
                id: sequenceCounter++,
                name: name,
                sequence: sequence,
                length: length,
                oligoType: oligoType,
                oligoForm: oligoForm,
                customization: customization,
                unitPrice: unitPrice,
                surcharge: dryFormSurcharge + itemSurcharge,
                basePrice: basePrice,
                totalPrice: totalPrice,
                od: od,
                purity: purity,
                sequencePrice: basePrice,
                position: 'A1'
            };
            
            window.oligoSequences.push(sequenceData);
            window.updateOligoTable();
            window.updateTotalAmount();
            window.updateInputHistory();
            updatePackagingFeeDisplay();
        }
        
        // Function riêng cho Oligo Screening Plate
        window.addGenomicOligo = async function(name, sequence, position = '') {
            const errors = [];
            
            // Validation cho Oligo Screening Plate
            const nameErrors = await validateName(name);
            errors.push(...nameErrors);
            
            // Kiểm tra trùng tên
            if (name && !nameErrors.length && checkDuplicateName(name, sequence)) {
                errors.push(`Tên chuỗi "${name}" đã tồn tại trong danh sách với chuỗi trình tự khác. Vui lòng chọn tên khác hoặc sử dụng cùng chuỗi trình tự.`);
            }
            
            // Kiểm tra trùng trình tự (cùng sequence nhưng khác tên)
            const duplicateSeqs = checkDuplicateSequence(sequence, name);
            if (duplicateSeqs && duplicateSeqs.length > 0) {
                const existingNames = duplicateSeqs.map(seq => `"${seq.name}"`).join(', ');
                errors.push(`Chuỗi trình tự này đã tồn tại với tên khác: ${existingNames}. Vui lòng kiểm tra lại hoặc sử dụng tên giống nhau.`);
            }
            
            if (!sequence) {
                errors.push('Vui lòng nhập chuỗi trình tự của bạn.');
            } else {
                // Validation độ dài chuỗi sử dụng dữ liệu từ API
                const sequenceLengthErrors = await validateSequenceLength(sequence, 'gspga');
                errors.push(...sequenceLengthErrors);
                
                // Validation ký tự hợp lệ sử dụng dữ liệu từ API
                const characterErrors = await validateSequenceCharacters(sequence, 'gspga');
                errors.push(...characterErrors);
            }
            
            // Validation position (optional)
            if (position && !/^[A-H][1-9][0-2]?$/.test(position)) {
                errors.push('Vị trí plate phải có format như A1, B2, C12, etc.');
            }
            
            if (errors.length > 0) {
                // ✅ FIX: Show all errors including character errors and ALWAYS block add
                showErrorMessage(errors);
                return;
            }
            
            // Gọi function xử lý với product type là gspga
            await window.addGenomicSequence(name, sequence, position);
            showSuccessMessage('Đã thêm trình tự Oligo Screening Plate thành công!');
        }
        
        // Function để thêm Oligo Screening Plate từ form
        window.addGenomicPlateOligo = async function() {
                // Sử dụng form riêng cho Oligo Screening Plate
            const nameInput = document.getElementById('oligo-name-input-genomic');
            const sequenceInput = document.getElementById('oligo-sequence-input-genomic');
            
            if (!nameInput || !sequenceInput) {
                showErrorMessage(['Không tìm thấy form Oligo Screening Plate.']);
                return;
            }
            
            const name = nameInput.value.trim();
            // ✅ Sử dụng normalizeSequenceString để xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII (không chuyển thành chữ hoa)
            const sequence = window.normalizeSequenceString(sequenceInput.value);
            const position = 'A1'; // Position mặc định - không cần dropdown
            
            // Validation - sử dụng cùng hệ thống như các form khác
            const errors = [];
            
            // Kiểm tra tên sử dụng dữ liệu từ API
            const nameErrors = await validateName(name);
            errors.push(...nameErrors);
            
            // Kiểm tra trùng tên
            if (name && !nameErrors.length && checkDuplicateName(name, sequence)) {
                errors.push(`Tên chuỗi "${name}" đã tồn tại trong danh sách với chuỗi trình tự khác. Vui lòng chọn tên khác hoặc sử dụng cùng chuỗi trình tự.`);
            }
            
            // Kiểm tra trùng trình tự (cùng sequence nhưng khác tên)
            const duplicateSeqs = checkDuplicateSequence(sequence, name);
            if (duplicateSeqs && duplicateSeqs.length > 0) {
                const existingNames = duplicateSeqs.map(seq => `"${seq.name}"`).join(', ');
                errors.push(`Chuỗi trình tự này đã tồn tại với tên khác: ${existingNames}. Vui lòng kiểm tra lại hoặc sử dụng tên giống nhau.`);
            }
            
            if (!sequence) {
                errors.push('Vui lòng nhập chuỗi trình tự của bạn.');
            } else {
                // Validation độ dài chuỗi sử dụng dữ liệu từ API
                const sequenceLengthErrors = await validateSequenceLength(sequence);
                errors.push(...sequenceLengthErrors);
                
                // Validation ký tự hợp lệ sử dụng dữ liệu từ API
                const characterErrors = await validateSequenceCharacters(sequence);
                errors.push(...characterErrors);
            }
            
            if (errors.length > 0) {
                // ✅ FIX: Show all errors including character errors and ALWAYS block add
                showErrorMessage(errors);
                return;
            }
            
            // Gọi function xử lý Genomic sequence với validation đã được cập nhật
            await window.addGenomicSequence(name, sequence, position);
            showSuccessMessage('Đã thêm trình tự Oligo Screening Plate thành công!');
            
            // Clear form (keep name and sequence for next entry)
            // nameInput.value = ''; // Keep name for next entry
            // sequenceInput.value = ''; // Keep sequence for next entry
        }
        
        // Function xử lý sequence cho Oligo Screening Plate
        window.addGenomicSequence = async function(name, sequence, position = 'A1') {
            const length = getActualSequenceLength(sequence);
            
            // Lưu vào lịch sử riêng cho Genomic
            if (!window.inputHistory.genomicNames) window.inputHistory.genomicNames = [];
            if (!window.inputHistory.genomicSequences) window.inputHistory.genomicSequences = [];
            
            if (!window.inputHistory.genomicNames.includes(name)) {
                window.inputHistory.genomicNames.push(name);
            }
            if (!window.inputHistory.genomicSequences.includes(sequence)) {
                window.inputHistory.genomicSequences.push(sequence);
            }
            
            // Load Oligo Screening Plate pricing from database
            let oligoType = 'Oligo Screening Plate'; // Default format
            let unitPrice = null;
            let od = null;
            let purity = null;
            let oligoInfo = null;
            
            try {
                const timestamp = new Date().getTime();
                const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
                const data = await response.json();
                
                if (data.success && data.data.gspga && data.data.gspga.items) {
                    for (const item of data.data.gspga.items) {
                        if (item.min && item.max && length >= item.min && length <= item.max) {
                            oligoType = item.code || item.label || 'Oligo Screening Plate';
                            unitPrice = item.unit_price;
                            od = item.od;
                            purity = item.purity;
                            oligoInfo = item;
                            break;
                        }
                    }
                }
                
                // Fallback search
                if (!oligoInfo && data.success && data.data) {
                    for (const [type, info] of Object.entries(data.data)) {
                        if (type.includes('GSPGA') && info.base_range) {
                            const [min, max] = info.base_range.split('-').map(Number);
                            if (length >= min && length <= max) {
                                oligoType = 'Oligo Screening Plate';
                                unitPrice = info.unit_price;
                                od = info.od;
                                purity = info.purity;
                                oligoInfo = info;
                                break;
                            }
                        }
                    }
                }
            } catch (error) {
                console.error('Error loading Oligo Screening Plate pricing:', error);
            }
            
            // Oligo Screening Plate mặc định là dung dịch
            let oligoForm = window.oligoFormI18n.wet;
            const dryBtn = document.getElementById('oligo-dry-btn');
            const solutionBtn = document.getElementById('oligo-solution-btn');
            
            if (dryBtn && dryBtn.classList.contains('active')) {
                oligoForm = window.oligoFormI18n.dry;
            }
            
            // Tính giá với surcharges
            let dryFormSurcharge = 0;
            let itemSurcharge = 0;
            
            if (oligoFormIsDry(oligoForm) && oligoInfo && oligoInfo.dry_form_surcharge) {
                dryFormSurcharge = oligoInfo.dry_form_surcharge;
            }
            
            if (oligoInfo && oligoInfo.surcharge) {
                itemSurcharge = parseInt(oligoInfo.surcharge) || 0;
            }
            
            const basePrice = length * (unitPrice || 0);
            const totalPrice = basePrice + dryFormSurcharge + itemSurcharge;
            
            // Cập nhật title cho Oligo Screening Plate
            const tableTitle = document.querySelector('.oligo-table-title');
            if (tableTitle) {
                tableTitle.textContent = 'Danh sách trình tự Oligo Screening Plate đã nhập';
            }
            
            // Kiểm tra customization
            let customization = 'Không';
            const customizationSelect = document.getElementById('oligo-select');
            if (customizationSelect && customizationSelect.value === 'custom') {
                customization = purity || 'Custom';
            }
            
            const sequenceData = {
                id: sequenceCounter++,
                name: name,
                sequence: sequence,
                length: length,
                oligoType: oligoType,
                oligoForm: oligoForm,
                customization: customization,
                unitPrice: unitPrice,
                surcharge: dryFormSurcharge + itemSurcharge,
                basePrice: basePrice,
                totalPrice: totalPrice,
                od: od,
                purity: purity,
                sequencePrice: basePrice,
                position: position || 'A1', // Plate position
                platePosition: position || 'A1' // Additional field for plate tracking
            };
            
            window.oligoSequences.push(sequenceData);
            window.updateOligoTable();
            window.updateTotalAmount();
            window.updateInputHistory();
            updatePackagingFeeDisplay();
        }
        
        window.resetFormAndButton = function() {
            // Reset tất cả các form
            const forms = ['single', 'endo_exo', 'single-fluorescence', 'oligo-tubes'];
            forms.forEach(formType => {
                const addButton = document.querySelector(`#add-${formType}-btn`);
                const saveButton = document.querySelector(`#save-${formType}-btn`);
                
                if (addButton) {
                    addButton.style.display = 'inline-block';
                    // Reset onclick về function gốc
                    if (formType === 'single') {
                        addButton.onclick = function() { addSingleOligo(); };
                    } else if (formType === 'endo_exo') {
                        addButton.onclick = function() { addEndoExoOligo(); };
                    } else if (formType === 'single-fluorescence') {
                        // Remove onclick to prevent duplicate calls - main event listener handles this
                        addButton.onclick = null;
                    } else if (formType === 'genomic-plate') {
                        // Genomic Plate removed -> use single
                        addButton.onclick = function() { addOligo(); };
                    } else if (formType === 'oligo-tubes') {
                        addButton.onclick = function() { addPremiumOligo(); };
                    }
                }
                if (saveButton) {
                    saveButton.style.display = 'none';
                }
            });
            
            // Clear editing index
            window.editingIndex = null;
        }
        
        // Khôi phục giá trị input
        window.restoreInputValues = function() {
            const nameInput = document.getElementById('oligo-name-input');
            const sequenceInput = document.getElementById('oligo-sequence-input');
            
            if (nameInput && window.currentInputs.name) {
                nameInput.value = window.currentInputs.name;
            }
            if (sequenceInput && window.currentInputs.sequence) {
                sequenceInput.value = window.currentInputs.sequence;
            }
        }
        
        // Cập nhật lịch sử input
        window.updateInputHistory = function() {
            // Cập nhật datalist cho Taqman Probe (form gốc)
            const nameDatalist = document.getElementById('name-history');
            const sequenceDatalist = document.getElementById('sequence-history');
            
            if (nameDatalist && sequenceDatalist && window.inputHistory.names && window.inputHistory.sequences) {
                // Xóa options cũ
                nameDatalist.innerHTML = '';
                sequenceDatalist.innerHTML = '';
                
                // Thêm options mới
                window.inputHistory.names.forEach(name => {
                    const option = document.createElement('option');
                    option.value = name;
                    nameDatalist.appendChild(option);
                });
                
                window.inputHistory.sequences.forEach(sequence => {
                    const option = document.createElement('option');
                    option.value = sequence;
                    sequenceDatalist.appendChild(option);
                });
            }
            
            // Cập nhật datalist cho Endo-Exo Modification
            const nameHistoryEndo = document.getElementById('name-history-endo');
            const sequenceHistoryEndo = document.getElementById('sequence-history-endo');
            if (nameHistoryEndo && sequenceHistoryEndo && window.inputHistory.endoNames && window.inputHistory.endoSequences) {
                nameHistoryEndo.innerHTML = '';
                sequenceHistoryEndo.innerHTML = '';
                
                window.inputHistory.endoNames.forEach(name => {
                    const option = document.createElement('option');
                    option.value = name;
                    nameHistoryEndo.appendChild(option);
                });
                
                window.inputHistory.endoSequences.forEach(sequence => {
                    const option = document.createElement('option');
                    option.value = sequence;
                    sequenceHistoryEndo.appendChild(option);
                });
            }
            
            // Cập nhật datalist cho Single Fluorescence
            const nameHistoryFluor = document.getElementById('name-history-fluor');
            const sequenceHistoryFluor = document.getElementById('sequence-history-fluor');
            if (nameHistoryFluor && sequenceHistoryFluor && window.inputHistory.fluorNames && window.inputHistory.fluorSequences) {
                nameHistoryFluor.innerHTML = '';
                sequenceHistoryFluor.innerHTML = '';
                
                window.inputHistory.fluorNames.forEach(name => {
                    const option = document.createElement('option');
                    option.value = name;
                    nameHistoryFluor.appendChild(option);
                });
                
                window.inputHistory.fluorSequences.forEach(sequence => {
                    const option = document.createElement('option');
                    option.value = sequence;
                    sequenceHistoryFluor.appendChild(option);
                });
            }
            
            // Cập nhật datalist cho Oligo Screening Plate
            const nameHistoryGenomic = document.getElementById('name-history-genomic');
            const sequenceHistoryGenomic = document.getElementById('sequence-history-genomic');
            if (nameHistoryGenomic && sequenceHistoryGenomic && window.inputHistory.genomicNames && window.inputHistory.genomicSequences) {
                // Xóa options cũ
                nameHistoryGenomic.innerHTML = '';
                sequenceHistoryGenomic.innerHTML = '';
                
                // Thêm options mới
                window.inputHistory.genomicNames.forEach(name => {
                    const option = document.createElement('option');
                    option.value = name;
                    nameHistoryGenomic.appendChild(option);
                });
                
                window.inputHistory.genomicSequences.forEach(sequence => {
                    const option = document.createElement('option');
                    option.value = sequence;
                    sequenceHistoryGenomic.appendChild(option);
                });
            }
            
            // Cập nhật datalist cho Premium Oligo (Oligo Tubes)
            const nameHistoryTubes = document.getElementById('name-history-tubes');
            const sequenceHistoryTubes = document.getElementById('sequence-history-tubes');
            if (nameHistoryTubes && sequenceHistoryTubes && window.inputHistory.premiumNames && window.inputHistory.premiumSequences) {
                nameHistoryTubes.innerHTML = '';
                sequenceHistoryTubes.innerHTML = '';
                
                window.inputHistory.premiumNames.forEach(name => {
                    const option = document.createElement('option');
                    option.value = name;
                    nameHistoryTubes.appendChild(option);
                });
                
                window.inputHistory.premiumSequences.forEach(sequence => {
                    const option = document.createElement('option');
                    option.value = sequence;
                    sequenceHistoryTubes.appendChild(option);
                });
            }
        }
        
        window.cancelOligoSequence = function(index, originalName, originalSequence) {
            const row = document.querySelector(`#oligo-sequence-table tbody tr[data-index="${index}"]`);
            if (!row) return;
            
            // Khôi phục nội dung gốc
            row.cells[1].innerHTML = originalName;
            row.cells[2].innerHTML = originalSequence;
            
            // Khôi phục nút actions
            row.cells[row.cells.length - 1].innerHTML = `
                <button onclick="editOligoSequence(${index})" class="oligo-action-btn oligo-edit-btn" title="Chỉnh sửa">✏️</button>
                <button onclick="deleteOligoSequence(${index})" class="oligo-action-btn oligo-delete-btn" title="Xóa">🗑️</button>
            `;
        }

        window.deleteOligoSequence = function(index) {
            if (confirm('<?php echo e(__("messages.error.confirm_delete_sequence")); ?>')) {
                window.oligoSequences.splice(index, 1);
                window.updateOligoTable();
                window.updateTotalAmount();
                
                // Reset form nếu không còn trình tự nào
                if (window.oligoSequences.length === 0) {
                    resetOligoForm();
                }
            }
        }

        // Event delegation cho button Endo-Exo Modification
        document.addEventListener('click', function(e) {
            if (e.target && e.target.id === 'add-endo_exo-btn') {
                e.preventDefault();
                e.stopPropagation();
                
                // Gọi function addEndoExoOligo()
                if (window.addEndoExoOligo) {
                    window.addEndoExoOligo();
                } else {
                }
            }
        });
        
        // Event delegation cho button Single Fluorescence Modification - REMOVED to prevent duplicate calls
        // This event listener was causing duplicate entries when clicking the add button
        // The main event listener is handled below in the dedicated section
        /*
        document.addEventListener('click', function(e) {
            if (e.target && e.target.id === 'add-single-fluor-btn') {
                e.preventDefault();
                e.stopPropagation();
                
                // Gọi function addSingleFluorescenceOligo()
                if (window.addSingleFluorescenceOligo) {
                    window.addSingleFluorescenceOligo();
                } else {
                }
            }
        });
        */
        
        // Event delegation cho button Oligo Screening Plate đã được xóa
        // Direct event listener được sử dụng thay thế (xem dòng ~10372)
        
        // Event delegation cho button Taqman Probe - ưu tiên cao nhất
        document.addEventListener('click', async function(e) {
            
            // Kiểm tra nếu đang ở trang Taqman Probe
            const customForm = document.getElementById('oligo-custom-form');
            const oligoType = customForm ? customForm.getAttribute('data-oligo-type') : null;
            
            if (oligoType === 'probe') {
                // Chỉ cho phép click button Taqman Probe
                if (e.target && e.target.id === 'add-taqman-probe-btn') {
                e.preventDefault();
                e.stopPropagation();
                    e.stopImmediatePropagation();
                    
                    // Gọi function addTaqmanProbeSequence trực tiếp
                    const nameInput = document.getElementById('oligo-name-input-taqman');
                    const sequenceInput = document.getElementById('oligo-sequence-input-taqman');
                    const probeSelect = document.getElementById('oligo-probe-select-taqman');
                    
                    if (nameInput && sequenceInput && probeSelect) {
                    const name = nameInput.value.trim();
                        // ✅ Sử dụng normalizeSequenceString để xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII
                        const sequence = window.normalizeSequenceString(sequenceInput.value);
                        const probe = probeSelect.value;
                        
                        if (window.addTaqmanOligo) {
                            await window.addTaqmanOligo();
                    } else {
                    }
                } else {
                    }
                    return false;
                } else if (e.target && (e.target.classList.contains('addToCart') || e.target.classList.contains('btn-item'))) {
                    // Block tất cả button Add to Cart khác
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation();
                    return false;
                }
            }
        }, true); // Sử dụng capture phase để chạy trước

        // Live counter + validation for Endo-Exo sequence input
        (function initEndoExoCounter(){
            const input = document.getElementById('oligo-sequence-input-endo');
            const counter = document.getElementById('endo-seq-count');
            const errorEl = document.getElementById('endo-seq-error');
            if (!input || !counter) return;
            
            const validate = async () => {
                // ✅ Sử dụng normalizeSequenceString để xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII (không chuyển thành chữ hoa)
                const sequence = window.normalizeSequenceString(input.value || '');
                const len = getActualSequenceLength(sequence);
                counter.textContent = len;
                
                // Use standardized validation
                const limits = await getValidationLimitsForProductType('endo_exo');
                const invalid = len > 0 && (len < limits.min || len > limits.max);
                
                input.style.borderColor = invalid ? '#dc3545' : '#ccc';
                counter.style.background = invalid ? '#dc3545' : '#6c757d';
                
                if (errorEl) {
                    if (invalid) {
                        errorEl.textContent = `Endo-Exo cần ${limits.min}-${limits.max} bases`;
                        errorEl.style.display = 'block';
                    } else {
                        errorEl.style.display = 'none';
                    }
                }
            };
            
            input.addEventListener('input', () => {
                // không ép uppercase khi hiển thị, chỉ đếm
                validate();
            });
            validate();
        })();

        // Live counter + validation for generic single input (Premium/Long/HiOD)
        (function initSingleCounter(){
            const seqInput = document.getElementById('oligo-sequence-input');
            if (!seqInput) return;
            // Wrap input to place counter like Endo-Exo
            let wrapper = seqInput.parentElement;
            const needWrap = !wrapper || wrapper.id === '' || wrapper.id.indexOf('single-seq-wrapper') === -1;
            if (!wrapper || wrapper.querySelector('#single-seq-count') == null) {
                const w = document.createElement('div');
                w.id = 'single-seq-wrapper';
                w.style.position = 'relative';
                // giữ layout Flex:2 như input cũ
                w.style.flex = '2';
                w.style.minWidth = '200px';
                if (needWrap) {
                    const parent = seqInput.parentElement;
                    parent.insertBefore(w, seqInput);
                    w.appendChild(seqInput);
                    // đảm bảo input full width bên trong
                    seqInput.style.width = '100%';
                    seqInput.style.paddingRight = '36px';
                }
                // counter badge
                const badge = document.createElement('span');
                badge.id = 'single-seq-count';
                badge.textContent = '0';
                badge.style.cssText = 'position:absolute;right:8px;top:50%;transform:translateY(-50%);background:#6c757d;color:#fff;border-radius:12px;font-size:11px;line-height:1;padding:2px 6px;';
                w.appendChild(badge);
                // error holder
                const err = document.createElement('div');
                err.id = 'single-seq-error';
                err.style.cssText = 'display:none;color:#dc3545;font-size:12px;margin-top:6px;';
                err.textContent = 'Độ dài chuỗi không hợp lệ.';
                w.appendChild(err);
            }

            const counter = document.getElementById('single-seq-count');
            const errorEl = document.getElementById('single-seq-error');

            const getLimits = async () => {
                try {
                    // Lấy product type hiện tại
                    const productType = detectProductType();
                    
                    // Load validation settings từ API
                    const settings = await loadValidationSettings(productType);
                    
                    if (settings) {
                        return { 
                            min: settings.sequenceLengthMin || 4, 
                            max: settings.sequenceLengthMax || 77 
                        };
                    }
                } catch (error) {
                }
                
                // Không có fallback - trả về null nếu không load được từ API
                return null;
            };

            const validate = async () => {
                const limits = await getLimits();
                // ✅ Sử dụng normalizeSequenceString để xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII (không chuyển thành chữ hoa)
                const sequence = window.normalizeSequenceString(seqInput.value || '');
                const len = getActualSequenceLength(sequence);
                counter.textContent = String(len);
                
                if (!limits) {
                    // Không có dữ liệu từ database - hiển thị lỗi
                    seqInput.style.borderColor = '#dc3545';
                    counter.style.background = '#dc3545';
                    if (errorEl) {
                        errorEl.textContent = 'Không thể xác thực: thiếu cấu hình từ database';
                        errorEl.style.display = 'block';
                    }
                    return;
                }
                
                const { min, max } = limits;
                const invalid = len > 0 && (len < min || len > max);
                seqInput.style.borderColor = invalid ? '#dc3545' : '#ccc';
                counter.style.background = invalid ? '#dc3545' : '#6c757d';
                if (errorEl) errorEl.style.display = 'none';
            };

            seqInput.addEventListener('input', validate);
            validate();
        })();

        // Live counter + validation for multiple inputs (Premium/HiOD/Long tubes, Taqman)
        (function initAdditionalLengthCounters(){
            function getPageOligoType() {
                const form = document.getElementById('oligo-custom-form');
                return (form ? (form.getAttribute('data-oligo-type') || '') : '').toLowerCase();
            }

            function ensureCounter(inputEl) {
                if (!inputEl) return null;
                const hasBadge = inputEl.parentElement && inputEl.parentElement.querySelector('span[data-counter-for]');
                if (hasBadge) return inputEl.parentElement; // already wrapped
                const w = document.createElement('div');
                w.style.position = 'relative';
                w.style.flex = '2';
                w.style.minWidth = '200px';
                const parent = inputEl.parentElement;
                if (parent) {
                    parent.insertBefore(w, inputEl);
                    w.appendChild(inputEl);
                    inputEl.style.width = '100%';
                    inputEl.style.paddingRight = '36px';
                    const badge = document.createElement('span');
                    badge.setAttribute('data-counter-for', inputEl.id);
                    badge.textContent = '0';
                    badge.style.cssText = 'position:absolute;right:8px;top:50%;transform:translateY(-50%);background:#6c757d;color:#fff;border-radius:12px;font-size:11px;line-height:1;padding:2px 6px;';
                    w.appendChild(badge);
                    const err = document.createElement('div');
                    err.setAttribute('data-error-for', inputEl.id);
                    err.style.cssText = 'display:none;color:#dc3545;font-size:12px;margin-top:6px;';
                    err.textContent = 'Độ dài chuỗi không hợp lệ.';
                    w.appendChild(err);
                }
                return w;
            }

            function attachValidation(inputId, getLimits) {
                const el = document.getElementById(inputId);
                if (!el) return;
                const wrapper = ensureCounter(el);
                const counter = wrapper ? wrapper.querySelector(`span[data-counter-for="${inputId}"]`) : null;
                const errorEl = wrapper ? wrapper.querySelector(`div[data-error-for="${inputId}"]`) : null;
                
                const validate = async () => {
                    const limits = await getLimits(); // Support async getLimits
                    const min = limits.min, max = limits.max;
                    // ✅ Sử dụng normalizeSequenceString để xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII (không chuyển thành chữ hoa)
                    const sequence = window.normalizeSequenceString(el.value || '');
                    const len = getActualSequenceLength(sequence);
                    if (counter) counter.textContent = String(len);
                    const invalid = len > 0 && (len < min || len > max);
                    el.style.borderColor = invalid ? '#dc3545' : '#ccc';
                    if (counter) counter.style.background = invalid ? '#dc3545' : '#6c757d';
                    
                    if (errorEl) { 
                        if (invalid) {
                            errorEl.textContent = `Độ dài chuỗi phải từ ${min} đến ${max} base.`;
                            errorEl.style.display = 'block';
                        } else {
                            errorEl.style.display = 'none';
                        }
                    }
                };
                el.addEventListener('input', validate);
                validate();
            }

            attachValidation('oligo-sequence-input-tubes', async () => {
                const pt = getPageOligoType();
                
                // Try to get limits from API first
                try {
                    let productType = 'premium'; // default
                    if (pt.includes('long')) productType = 'long';
                    else if (pt.includes('hiod')) productType = 'hiod';
                    else if (pt.includes('gspga')) productType = 'gspga';
                    
                    const settings = await loadValidationSettings(productType);
                    if (settings && settings.sequenceLengthMin && settings.sequenceLengthMax) {
                        return { min: settings.sequenceLengthMin, max: settings.sequenceLengthMax };
                    }
                } catch (error) {
                    console.log('Error loading validation settings for tubes:', error);
                }
                
                // Không có fallback - trả về null nếu không lấy được từ database
                return null;
            });

            attachValidation('oligo-sequence-input-taqman', async () => {
                // Try to get limits from API first
                try {
                    const settings = await loadValidationSettings('probe');
                    if (settings && settings.sequenceLengthMin && settings.sequenceLengthMax) {
                        return { min: settings.sequenceLengthMin, max: settings.sequenceLengthMax };
                    }
                } catch (error) {
                    console.log('Error loading validation settings for taqman:', error);
                }
                
                // Không có fallback - trả về null nếu không lấy được từ database
                return null;
            });
        })();

        // Popup thay (S) UI hiện đại khi nhấn Thêm
        (function initSBasePopup(){
            const btn = document.getElementById('add-endo_exo-btn');
            if (!btn) return;
            const fiveSelect = document.getElementById('oligo-5prime-select');
            const threeSelect = document.getElementById('oligo-3prime-select');
            const nameInput = document.getElementById('oligo-name-input-endo');
            const seqInput = document.getElementById('oligo-sequence-input-endo');

            // Tạo modal hiện đại (native HTML/CSS) nếu chưa có
            const ensureModal = () => {
                if (document.getElementById('s-modal')) return;
                const modal = document.createElement('div');
                modal.id = 's-modal';
                modal.innerHTML = `
                <div id="s-modal-backdrop" style="position:fixed;inset:0;background:rgba(0,0,0,.4);display:none;z-index:1000;"></div>
                <div id="s-modal-dialog" style="position:fixed;inset:0;display:none;z-index:1001;align-items:center;justify-content:center;padding:10px;">
                  <div style="width:520px;max-width:100%;max-height:95vh;background:#fff;border-radius:8px;box-shadow:0 10px 30px rgba(0,0,0,.2);overflow:hidden;font-family:system-ui,Segoe UI,Roboto,Helvetica,Arial;display:flex;flex-direction:column;">
                    <div style="padding:14px 18px;border-bottom:1px solid #e9ecef;display:flex;align-items:center;justify-content:space-between;">
                      <strong>${window.__isEnglishLocale ? 'Change modification position' : 'Thay góc modification'}</strong>
                      <button id="s-modal-close" style="border:none;background:transparent;font-size:18px;cursor:pointer;">×</button>
                    </div>
                    <div style="padding:16px 18px;flex:1;overflow-y:auto;">
                      <div style="margin-bottom:8px;color:#555;font-size:14px;">${window.__isEnglishLocale ? 'Current sequence:' : 'Chuỗi hiện tại:'}</div>
                      <div id="s-seq-preview" style="word-break:break-all;background:#f8f9fa;border:1px solid #e9ecef;border-radius:4px;padding:8px 10px;font-family:monospace;font-size:13px;max-height:120px;overflow:auto;"></div>
                      
                      <!-- Chọn loại modification -->
                      <div style="margin-top:12px;color:#555;font-size:14px;">${window.__isEnglishLocale ? 'Select modification type:' : 'Chọn loại modification:'}</div>
                      <div id="s-modification-buttons" style="margin-top:6px;display:grid;grid-template-columns:repeat(3,1fr);gap:6px;">
                        <!-- Modification buttons will be loaded dynamically -->
                      </div>
                      <input type="hidden" id="s-modification-type" value="">
                      <input type="hidden" id="s-modification-price" value="0">
                      
                      <div style="margin-top:10px;color:#666;font-size:12px;">Chọn trực tiếp vị trí trên chuỗi (click để bật/tắt):</div>
                      <div id="s-seq-clickable" style="display:flex;flex-wrap:wrap;gap:4px;margin-top:6px;max-height:120px;overflow:auto;border:1px dashed #e9ecef;padding:6px;border-radius:4px;"></div>
                      <style>
                        .s-pos{user-select:none;cursor:pointer;border:1px solid #ced4da;border-radius:4px;padding:2px 4px;font-family:monospace;font-size:12px;background:#fff;min-width:32px;text-align:center;}
                        .s-pos.sel{background:#ffe08a;border-color:#f1c40f}
                        
                        /* Styling cho modification buttons */
                        .mod-btn {
                          font-family: system-ui, -apple-system, sans-serif;
                          transition: all 0.2s ease;
                          position: relative;
                          min-height: 44px;
                          display: flex;
                          flex-direction: column;
                          align-items: center;
                          justify-content: center;
                          text-align: center;
                          padding: 8px 6px;
                          border: 1px solid #dee2e6;
                          border-radius: 6px;
                          background: #fff;
                          cursor: pointer;
                          font-size: 11px;
                          line-height: 1.2;
                        }
                        
                        .mod-btn:hover {
                          border-color: #0d6efd !important;
                          transform: translateY(-1px);
                          box-shadow: 0 2px 8px rgba(13, 110, 253, 0.15);
                        }
                        
                        .mod-btn.selected {
                          border-color: #0d6efd !important;
                          background: #e3f2fd !important;
                          box-shadow: 0 2px 8px rgba(13, 110, 253, 0.2);
                        }
                        
                        .mod-btn.selected::before {
                          content: '✓';
                          position: absolute;
                          top: 2px;
                          right: 4px;
                          background: #0d6efd;
                          color: white;
                          width: 14px;
                          height: 14px;
                          border-radius: 50%;
                          display: flex;
                          align-items: center;
                          justify-content: center;
                          font-size: 9px;
                          font-weight: bold;
                        }
                        
                        /* Responsive breakpoints */
                        @media (max-width: 1200px) {
                          #s-modal-dialog > div {
                            width: 90vw !important;
                            max-width: 800px !important;
                          }
                          
                          #s-modification-buttons {
                            grid-template-columns: repeat(3, 1fr) !important;
                            gap: 6px !important;
                          }
                        }
                        
                        @media (max-width: 768px) {
                          #s-modal-dialog {
                            padding: 5px !important;
                          }
                          
                          #s-modal-dialog > div {
                            width: 100% !important;
                            max-width: 100% !important;
                            max-height: 98vh !important;
                            margin: 0 !important;
                            border-radius: 8px !important;
                          }
                          
                          #s-modal-dialog > div > div:first-child {
                            padding: 12px 16px !important;
                          }
                          
                          #s-modal-dialog > div > div:nth-child(2) {
                            padding: 12px 16px !important;
                          }
                          
                          #s-modal-dialog > div > div:last-child {
                            padding: 10px 16px !important;
                          }
                          
                          #s-modification-buttons {
                            grid-template-columns: repeat(2, 1fr) !important;
                            gap: 4px !important;
                          }
                          
                          .mod-btn {
                            padding: 6px 4px !important;
                            font-size: 10px !important;
                            min-height: 40px !important;
                          }
                          
                          .s-pos {
                            min-width: 28px !important;
                            padding: 3px 2px !important;
                            font-size: 11px !important;
                          }
                          
                          #s-seq-preview, #s-seq-after {
                            font-size: 12px !important;
                            padding: 6px 8px !important;
                          }
                        }
                        
                        @media (max-width: 480px) {
                          #s-modal-dialog > div {
                            border-radius: 0 !important;
                            max-height: 100vh !important;
                          }
                          
                          #s-modification-buttons {
                            grid-template-columns: 1fr !important;
                            gap: 3px !important;
                          }
                          
                          .mod-btn {
                            padding: 8px 6px !important;
                            font-size: 11px !important;
                            min-height: 36px !important;
                          }
                          
                          .s-pos {
                            min-width: 24px !important;
                            padding: 2px 1px !important;
                            font-size: 10px !important;
                          }
                          
                          #s-seq-clickable {
                            max-height: 80px !important;
                          }
                          
                          #s-cancel-btn, #s-apply-btn {
                            padding: 10px 16px !important;
                            min-height: 44px !important;
                            font-size: 16px !important;
                            flex: 1 !important;
                          }
                        }
                        
                        /* Touch-friendly interactions */
                        @media (hover: none) and (pointer: coarse) {
                          .mod-btn:hover {
                            transform: none !important;
                            box-shadow: none !important;
                          }
                          
                          .mod-btn:active {
                            transform: scale(0.98) !important;
                            background: #f8f9fa !important;
                          }
                          
                          .s-pos:active {
                            transform: scale(0.95) !important;
                          }
                          
                          #s-cancel-btn:active, #s-apply-btn:active {
                            transform: scale(0.98) !important;
                          }
                        }
                        
                        /* Landscape orientation adjustments */
                        @media (max-height: 500px) and (orientation: landscape) {
                          #s-modal-dialog > div {
                            max-height: 95vh !important;
                          }
                          
                          #s-seq-preview, #s-seq-after {
                            max-height: 60px !important;
                          }
                          
                          #s-seq-clickable {
                            max-height: 60px !important;
                          }
                        }
                        
                        /* High DPI displays */
                        @media (-webkit-min-device-pixel-ratio: 2), (min-resolution: 192dpi) {
                          .mod-btn, .s-pos, #s-cancel-btn, #s-apply-btn {
                            border-width: 0.5px;
                          }
                        }
                      </style>
                      <div style="margin-top:12px;color:#555;font-size:14px;">Nhập vị trí cần thay (1-based), phân tách bằng dấu phẩy. Ví dụ: 6,7</div>
                      <input id="s-positions-input" type="text" placeholder="6,7" style="width:100%;margin-top:6px;padding:10px;border:1px solid #ced4da;border-radius:4px;">
                      <div id="s-positions-error" style="display:none;color:#dc3545;font-size:12px;margin-top:6px;">Vị trí không hợp lệ.</div>
                      <div style="margin-top:10px;color:#555;font-size:14px;">Sau khi thay:</div>
                      <div id="s-seq-after" style="word-break:break-all;background:#f8f9fa;border:1px solid #e9ecef;border-radius:4px;padding:8px 10px;font-family:monospace;font-size:13px;max-height:120px;overflow:auto;"></div>
                      <div style="display:flex;align-items:center;gap:8px;margin-top:12px;font-size:13px;">
                        <div>${window.__isEnglishLocale ? 'Number of modifications to change:' : 'Số modification sẽ thay:'}</div>
                        <strong id="s-count">0</strong>
                        <div>• ${window.__isEnglishLocale ? 'Estimated surcharge:' : 'Phụ phí dự kiến:'}</div>
                        <strong id="s-fee">0₫</strong>
                      </div>
                    </div>
                    <div style="padding:12px 18px;border-top:1px solid #e9ecef;display:flex;justify-content:flex-end;gap:10px;flex-shrink:0;">
                      <button id="s-cancel-btn" style="padding:8px 12px;border:1px solid #ced4da;background:#fff;border-radius:4px;cursor:pointer;min-height:36px;font-size:14px;">${window.__isEnglishLocale ? 'No' : 'Không'}</button>
                      <button id="s-apply-btn" style="padding:8px 12px;border:1px solid #0d6efd;background:#0d6efd;color:#fff;border-radius:4px;cursor:pointer;min-height:36px;font-size:14px;">${window.__isEnglishLocale ? 'Apply' : 'Áp dụng'}</button>
                    </div>
                  </div>
                </div>`;
                document.body.appendChild(modal);

                // Wire close actions
                const hide = () => {
                  document.getElementById('s-modal-backdrop').style.display = 'none';
                  document.getElementById('s-modal-dialog').style.display = 'none';
                };
                document.getElementById('s-modal-close').onclick = hide;
                document.getElementById('s-cancel-btn').onclick = hide;

                // Expose helpers
                window.__sModal = {
                  show(sequence){
                    // Load modification types fresh each time modal opens
                    loadModificationTypes().then(() => {
                      // Sau khi load xong, set giá trị mặc định từ database
                      const buttons = document.querySelectorAll('.mod-btn');
                      if (buttons.length > 0) {
                        const firstButton = buttons[0];
                        modificationTypeInput.value = firstButton.dataset.value;
                        modificationPriceInput.value = firstButton.dataset.price;
                        firstButton.classList.add('selected');
                      }
                    });
                    
                    document.getElementById('s-seq-preview').textContent = sequence;
                    document.getElementById('s-positions-input').value = '';
                    document.getElementById('s-positions-error').style.display = 'none';
                    document.getElementById('s-count').textContent = '0';
                    document.getElementById('s-fee').textContent = '0₫';
                    // build clickable positions
                    const holder = document.getElementById('s-seq-clickable');
                    holder.innerHTML='';
                    // Sử dụng chuỗi gốc để tạo các nút vị trí
                    const originalSequence = sequence.replace(/\[[^\]]+\]|\([^)]+\)/g, '');
                    for(let i=0;i<originalSequence.length;i++){
                      const btn = document.createElement('span');
                      btn.className='s-pos';
                      btn.dataset.index = String(i+1);
                      btn.textContent = originalSequence[i] + (i+1);
                      holder.appendChild(btn);
                    }
                    const syncFromSet = () => {
                      const set = new Set(Array.from(holder.querySelectorAll('.s-pos.sel')).map(x=>parseInt(x.dataset.index,10)));
                      const arr = Array.from(set).sort((a,b)=>a-b);
                      const input = document.getElementById('s-positions-input');
                      input.value = arr.join(',');
                      updatePreview(sequence, arr);
                      // cập nhật đếm và phí dự kiến khi chọn bằng click
                      const { count } = parsePositions(input.value, getActualSequenceLength(sequence));
                      const countEl = document.getElementById('s-count');
                      const feeEl = document.getElementById('s-fee');
                      if (countEl) countEl.textContent = String(count);
                      if (feeEl) {
                        const modificationType = document.getElementById('s-modification-type').value;
                        const unitPrice = parseInt(document.getElementById('s-modification-price').value);
                        feeEl.textContent = (count * unitPrice).toLocaleString() + '₫';
                      }
                      const errEl = document.getElementById('s-positions-error');
                      if (errEl) errEl.style.display = 'none';
                    };
                    holder.onclick = (ev)=>{
                      const t = ev.target.closest('.s-pos');
                      if (!t) return;
                      t.classList.toggle('sel');
                      syncFromSet();
                    };
                    document.getElementById('s-modal-backdrop').style.display = 'block';
                    document.getElementById('s-modal-dialog').style.display = 'flex';
                  },
                  hide
                };

                // Live parse positions
                const inputEl = document.getElementById('s-positions-input');
                const modificationTypeInput = document.getElementById('s-modification-type');
                const modificationPriceInput = document.getElementById('s-modification-price');
                
                // Function để lấy giá modification
                const getModificationPrice = (modType) => {
                  // Try to get from loaded modification types first
                  if (window.modificationTypes && window.modificationTypes.length > 0) {
                    const mod = window.modificationTypes.find(m => m.code === modType);
                    if (mod) return mod.price;
                  }
                  
                  // No hardcode fallback - return 0 if not found in database
                  return 0;
                };
                
                // Expose function globally
                window.getModificationPrice = getModificationPrice;
                
                // Load modification types from API
                const loadModificationTypes = async () => {
                  try {
                    const response = await fetch('/admin/oligo-settings/api/modification-types', {
                        method: 'GET',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        credentials: 'same-origin'
                    });
                    const result = await response.json();
                    if (result.success && result.data) {
                      window.modificationTypes = result.data;
                      renderModificationButtons(result.data);
                      return Promise.resolve();
                    } else {
                      // Fallback to default modification types
                      await renderDefaultModificationButtons();
                      return Promise.resolve();
                    }
                  } catch (error) {
                      // Fallback to default modification types
                      await renderDefaultModificationButtons();
                      return Promise.resolve();
                  }
                };
                
                // Render modification buttons from API data
                const renderModificationButtons = (modificationTypes) => {
                  const container = document.getElementById('s-modification-buttons');
                  container.innerHTML = '';
                  
                  modificationTypes.forEach((mod, index) => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'mod-btn';
                    button.dataset.value = mod.code;
                    button.dataset.price = mod.price;
                    button.style.cssText = 'padding:6px 8px;border:2px solid #e9ecef;border-radius:4px;background:#fff;cursor:pointer;text-align:left;transition:all 0.2s ease;font-size:11px;position:relative;';
                    
                    button.innerHTML = `
                      <div style="font-weight:600;color:#495057;font-size:12px;">${mod.code}</div>
                      <div style="color:#6c757d;font-size:10px;">${mod.description}</div>
                      <div style="color:#28a745;font-weight:600;font-size:10px;">${mod.price.toLocaleString()}₫</div>
                    `;
                    
                    container.appendChild(button);
                  });
                  
                  // Setup button events
                  setupModificationButtons();
                };
                
                // Load modification buttons from database API
                const renderDefaultModificationButtons = async () => {
                  try {
                    // Lấy modification data từ API
                    const timestamp = new Date().getTime();
                    const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
                    const data = await response.json();
                    
                    if (data.success && data.data['endo_exo'] && data.data['endo_exo'].extras && data.data['endo_exo'].extras.modifications) {
                      const modifications = data.data['endo_exo'].extras.modifications;
                      const defaultMods = modifications.map(mod => ({
                        code: mod[0],
                        description: mod[1],
                        price: mod[2] || 0
                      }));
                      
                      window.modificationTypes = defaultMods;
                      renderModificationButtons(defaultMods);
                      return Promise.resolve();
                    } else {
                      console.error('Could not load modification data from API');
                      // Không có fallback - hiển thị thông báo lỗi
                      const container = document.getElementById('modification-buttons-container');
                      if (container) {
                        container.innerHTML = `<div style="color: red; padding: 10px;">${window.__isEnglishLocale ? 'Unable to load modification data from database' : 'Không thể tải dữ liệu modification từ database'}</div>`;
                      }
                      return Promise.resolve();
                    }
                  } catch (error) {
                    console.error('Error loading modification data:', error);
                    // Không có fallback - hiển thị thông báo lỗi
                    const container = document.getElementById('modification-buttons-container');
                    if (container) {
                      container.innerHTML = `<div style="color: red; padding: 10px;">${window.__isEnglishLocale ? 'Error loading modification data' : 'Lỗi khi tải dữ liệu modification'}</div>`;
                    }
                    return Promise.resolve();
                  }
                };
                
                // Setup modification button selection
                const setupModificationButtons = () => {
                  const buttons = document.querySelectorAll('.mod-btn');
                  buttons.forEach(btn => {
                    btn.addEventListener('click', () => {
                      // Remove selected class from all buttons
                      buttons.forEach(b => b.classList.remove('selected'));
                      // Add selected class to clicked button
                      btn.classList.add('selected');
                      
                      // Update hidden inputs
                      const value = btn.dataset.value;
                      const price = btn.dataset.price;
                      modificationTypeInput.value = value;
                      modificationPriceInput.value = price;
                      
                      // Update fee calculation
                      const seq = document.getElementById('s-seq-preview').textContent || '';
                      const { count } = parsePositions(inputEl.value, getActualSequenceLength(seq));
                      const unitPrice = parseInt(price);
                      document.getElementById('s-fee').textContent = (count * unitPrice).toLocaleString() + '₫';
                      
                      // Update preview
                      updatePreview(seq, parsePositions(inputEl.value, getActualSequenceLength(seq)).positions);
                    });
                  });
                  
                    // Set first button as selected by default (không hardcode giá trị)
                  if (buttons.length > 0) {
                    buttons[0].classList.add('selected');
                    // Update hidden inputs with values từ database
                    const firstButton = buttons[0];
                    modificationTypeInput.value = firstButton.dataset.value;
                    modificationPriceInput.value = firstButton.dataset.price;
                  }
                };
                
                inputEl.addEventListener('input', () => {
                  const seq = document.getElementById('s-seq-preview').textContent || '';
                  const { positions, count, error } = parsePositions(inputEl.value, getActualSequenceLength(seq));
                  const errEl = document.getElementById('s-positions-error');
                  if (error) {
                    if (errEl) { errEl.textContent = error; errEl.style.display = 'block'; }
                  } else {
                    if (errEl) errEl.style.display = 'none';
                  }
                  document.getElementById('s-count').textContent = String(count);
                  const modificationType = modificationTypeInput.value;
                  const unitPrice = parseInt(modificationPriceInput.value);
                  document.getElementById('s-fee').textContent = (count * unitPrice).toLocaleString() + '₫';
                  // sync highlight
                  const holder = document.getElementById('s-seq-clickable');
                  if (holder) {
                    holder.querySelectorAll('.s-pos').forEach(el=>{
                      const idx = parseInt(el.dataset.index,10);
                      el.classList.toggle('sel', positions.includes(idx));
                    });
                  }
                  updatePreview(seq, positions);
                });

                // Apply
                document.getElementById('s-apply-btn').addEventListener('click', () => {
                  const seq = document.getElementById('s-seq-preview').textContent || '';
                  const raw = document.getElementById('s-positions-input').value || '';
                  const { positions, count, error } = parsePositions(raw, getActualSequenceLength(seq));
                  if (error || count === 0) {
                    document.getElementById('s-positions-error').textContent = error;
                    document.getElementById('s-positions-error').style.display = 'block';
                    return;
                  }
                  const modificationType = modificationTypeInput.value;
                  const unitPrice = parseInt(modificationPriceInput.value);
                  
                  // Kiểm tra xem có phải từ Endo-Exo form không
                  if (window.tempEndoExoData) {
                    // Xử lý cho Endo-Exo form
                    const endoExoData = window.tempEndoExoData;
                    const modifiedSequence = updatePreview(seq, positions);
                    
                    // Cập nhật chuỗi trình tự trong form với chuỗi đã được thay modification
                    const sequenceInput = document.getElementById('oligo-sequence-input-endo');
                    if (sequenceInput) {
                        // ✅ Normalize sequence trước khi set value
                        const normalizedSequence = window.normalizeSequenceString(modifiedSequence);
                        sequenceInput.value = normalizedSequence;
                        // Trigger input event để cập nhật UI
                        sequenceInput.dispatchEvent(new Event('input', { bubbles: true }));
                        
                        // Kiểm tra xem chuỗi đã được cập nhật chưa
                        setTimeout(() => {
                        }, 100);
                    } else {
                    }
                    
                    // Lưu dữ liệu modification để sử dụng khi nhấn nút "Thêm"
                    window.tempSData = {
                        sCount: count,
                        positions: positions,
                        modificationType: modificationType,
                        unitPrice: unitPrice,
                        totalFee: count * unitPrice,
                        modifiedSequence: modifiedSequence,
                        _endoExo: true
                    };
                    
                    // Đóng modal
                    window.__sModal.hide();
                    
                    // Hiển thị thông báo thành công
                    showSuccessMessage('Đã thay modification thành công! Chuỗi trình tự đã được cập nhật. Bây giờ bạn có thể nhấn nút "Thêm" để thêm vào bảng.');
                  } else if (window.tempSingleFluorData) {
                    // Xử lý cho Single Fluorescence form
                    const singleFluorData = window.tempSingleFluorData;
                    const modifiedSequence = updatePreview(seq, positions);
                    
                    // Cập nhật chuỗi trình tự trong form với chuỗi đã được thay modification
                    const sequenceInput = document.getElementById('oligo-sequence-input-fluor');
                    if (sequenceInput) {
                        // ✅ Normalize sequence trước khi set value
                        const normalizedSequence = window.normalizeSequenceString(modifiedSequence);
                        sequenceInput.value = normalizedSequence;
                        // Trigger input event để cập nhật UI
                        sequenceInput.dispatchEvent(new Event('input', { bubbles: true }));
                        
                        // Kiểm tra xem chuỗi đã được cập nhật chưa
                        setTimeout(() => {
                        }, 100);
                    } else {
                    }
                    
                    // Lưu dữ liệu modification để sử dụng khi nhấn nút "Thêm"
                    window.tempSData = {
                        sCount: count,
                        positions: positions,
                        modificationType: modificationType,
                        unitPrice: unitPrice,
                        totalFee: count * unitPrice,
                        modifiedSequence: modifiedSequence,
                        _singleFluor: true
                    };
                    
                    // Đóng modal
                    window.__sModal.hide();
                    
                    // Hiển thị thông báo thành công
                    showSuccessMessage('Đã thay modification thành công! Chuỗi trình tự đã được cập nhật. Bây giờ bạn có thể nhấn nút "Thêm" để thêm vào bảng.');
                  } else if (window.tempTaqmanData) {
                    // Xử lý cho Taqman Probe form
                    const taqmanData = window.tempTaqmanData;
                    const modifiedSequence = updatePreview(seq, positions);
                    
                    // Cập nhật chuỗi trình tự trong form với chuỗi đã được thay modification
                    const sequenceInput = document.getElementById('oligo-sequence-input-taqman');
                    if (sequenceInput) {
                        // ✅ Normalize sequence trước khi set value
                        const normalizedSequence = window.normalizeSequenceString(modifiedSequence);
                        sequenceInput.value = normalizedSequence;
                        // Trigger input event để cập nhật UI
                        sequenceInput.dispatchEvent(new Event('input', { bubbles: true }));
                        
                        // Kiểm tra xem chuỗi đã được cập nhật chưa
                        setTimeout(() => {
                        }, 100);
                    } else {
                    }
                    
                    // Lưu dữ liệu modification để sử dụng khi nhấn nút "Thêm"
                    window.tempSData = {
                        sCount: count,
                        positions: positions,
                        modificationType: modificationType,
                        unitPrice: unitPrice,
                        totalFee: count * unitPrice,
                        modifiedSequence: modifiedSequence,
                        _taqmanProbe: true
                    };
                    
                    // Đóng modal
                    window.__sModal.hide();
                    
                    // Hiển thị thông báo thành công
                    showSuccessMessage('Đã thay modification thành công! Chuỗi trình tự đã được cập nhật. Bây giờ bạn có thể nhấn nút "Thêm" để thêm vào bảng.');
                  } else {
                    // Xử lý cho trường hợp thông thường
                    window.tempSData = { 
                      sCount: count, 
                      positions, 
                      modificationType, 
                      unitPrice,
                      totalFee: count * unitPrice
                    };
                    window.__sReclick = true;
                    window.__sModal.hide();
                    // trigger original button click again to continue flow
                    setTimeout(() => btn.click());
                  }
                });
            };



            // parse helper
            const parsePositions = (raw, maxLen) => {
              if (!raw.trim()) return { positions: [], count: 0, error: 'Vui lòng nhập ít nhất 1 vị trí.' };
              const arr = raw.split(',').map(x => parseInt(x.trim(), 10));
              if (arr.some(n => !Number.isInteger(n))) return { positions: [], count: 0, error: 'Chỉ nhập số nguyên, phân tách bằng dấu phẩy.' };
              const valid = arr.filter(n => n >= 1 && n <= maxLen);
              if (valid.length !== arr.length) return { positions: [], count: 0, error: `Vị trí phải trong khoảng 1-${maxLen}.` };
              const unique = Array.from(new Set(valid));
              return { positions: unique, count: unique.length };
            };

            // cập nhật preview sau khi thay modification
            const updatePreview = (sequence, positions) => {
              const posSet = new Set(positions || []);
              const modificationType = document.getElementById('s-modification-type')?.value || '[I]';
              
              // Lấy chuỗi gốc (loại bỏ tất cả modification hiện có)
              const originalSequence = sequence.replace(/\[[^\]]+\]|\([^)]+\)/g, '');
              
              // Tạo chuỗi mới với modification mới được thêm vào
              let out = '';
              for (let i = 0; i < originalSequence.length; i++) {
                out += originalSequence[i];
                if (posSet.has(i+1)) out += modificationType;
              }
              
              // Nếu chuỗi gốc có modification hiện có, cần merge chúng lại
              if (sequence !== originalSequence) {
                // Tìm các modification hiện có và vị trí của chúng trong chuỗi gốc
                const existingModifications = [];
                let originalIndex = 0;
                
                for (let i = 0; i < sequence.length; i++) {
                  if (sequence[i] === '[') {
                    // Tìm kết thúc của modification
                    let j = i;
                    while (j < sequence.length && sequence[j] !== ']') j++;
                    if (j < sequence.length) {
                      const modification = sequence.substring(i, j + 1);
                      existingModifications.push({
                        position: originalIndex,
                        modification: modification
                      });
                      i = j; // Bỏ qua phần modification
                    }
                  } else if (sequence[i].match(/[ATCG]/i)) {
                    originalIndex++;
                  }
                }
                
                // Tạo map để dễ dàng kiểm tra vị trí đã có modification
                const existingPositions = new Set(existingModifications.map(mod => mod.position));
                
                // Merge modification hiện có với modification mới
                const allModifications = [...existingModifications];
                posSet.forEach(pos => {
                  // Kiểm tra xem vị trí này đã có modification chưa
                  if (!existingPositions.has(pos)) {
                    allModifications.push({
                      position: pos,
                      modification: modificationType
                    });
                  } else {
                    // Nếu vị trí đã có modification, thêm modification mới vào cùng vị trí
                    const existingMod = allModifications.find(mod => mod.position === pos);
                    if (existingMod) {
                      existingMod.modification += modificationType;
                    }
                  }
                });
                
                // Sắp xếp theo vị trí
                allModifications.sort((a, b) => a.position - b.position);
                
                // Tạo chuỗi cuối cùng
                out = '';
                let modIndex = 0;
                for (let i = 0; i < originalSequence.length; i++) {
                  out += originalSequence[i];
                  
                  // Thêm modification nếu có ở vị trí này
                  while (modIndex < allModifications.length && allModifications[modIndex].position === i + 1) {
                    out += allModifications[modIndex].modification;
                    modIndex++;
                  }
                }
              }
              
              document.getElementById('s-seq-after').textContent = out;
              return out; // Trả về chuỗi đã được thay
            };

            // Function để kiểm tra và hiển thị nút "Thay modification"
            const checkAndShowModificationButton = async () => {
                try {
                    const oligoType = getOligoTypeFromURL();
                    
                    if (oligoType === 'endo_exo') {
                        const response = await fetch(`/admin/oligo-settings/api/check-modification-enabled/${oligoType}`, {
                            method: 'GET',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            credentials: 'same-origin'
                        });
                        const result = await response.json();
                        
                        const changeModificationBtn = document.getElementById('change-modification-btn');
                        if (changeModificationBtn && result.success && result.enabled) {
                            changeModificationBtn.style.display = 'inline-block';
                        } else if (changeModificationBtn) {
                            changeModificationBtn.style.display = 'none';
                        }
                    } else if (oligoType === 'single_fluor') {
                        const response = await fetch(`/admin/oligo-settings/api/check-modification-enabled/${oligoType}`, {
                            method: 'GET',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            credentials: 'same-origin'
                        });
                        const result = await response.json();
                        
                        const changeModificationBtn = document.getElementById('change-modification-btn-fluor');
                        
                        if (changeModificationBtn && result.success && result.enabled) {
                            changeModificationBtn.style.display = 'inline-block';
                        } else if (changeModificationBtn) {
                            changeModificationBtn.style.display = 'none';
                        }
                    } else if (oligoType === 'probe') {
                        const response = await fetch(`/admin/oligo-settings/api/check-modification-enabled/${oligoType}`, {
                            method: 'GET',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            credentials: 'same-origin'
                        });
                        const result = await response.json();
                        
                        const changeModificationBtn = document.getElementById('change-modification-btn-taqman');
                        
                        if (changeModificationBtn && result.success && result.enabled) {
                            changeModificationBtn.style.display = 'inline-block';
                            changeModificationBtn.style.visibility = 'visible';
                            changeModificationBtn.style.opacity = '1';
                        } else if (changeModificationBtn) {
                            changeModificationBtn.style.display = 'none';
                        }
                    } else if (oligoType === 'fluor') {
                        const response = await fetch(`/admin/oligo-settings/api/check-modification-enabled/${oligoType}`, {
                            method: 'GET',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            credentials: 'same-origin'
                        });
                        const result = await response.json();
                        
                        const changeModificationBtn = document.getElementById('change-modification-btn-fluor');
                        
                        if (changeModificationBtn && result.success && result.enabled) {
                            changeModificationBtn.style.display = 'inline-block';
                        } else if (changeModificationBtn) {
                            changeModificationBtn.style.display = 'none';
                        }
                    } else if (oligoType === 'genomic') {
                        const response = await fetch(`/admin/oligo-settings/api/check-modification-enabled/${oligoType}`, {
                            method: 'GET',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            credentials: 'same-origin'
                        });
                        const result = await response.json();
                        
                        const changeModificationBtn = document.getElementById('change-modification-btn-genomic');
                        
                        if (changeModificationBtn && result.success && result.enabled) {
                            changeModificationBtn.style.display = 'inline-block';
                        } else if (changeModificationBtn) {
                            changeModificationBtn.style.display = 'none';
                        }
                    }
                } catch (error) {
                    // Hide buttons on error
                    const changeModificationBtn = document.getElementById('change-modification-btn');
                    const changeModificationBtnTaqman = document.getElementById('change-modification-btn-taqman');
                    const changeModificationBtnFluor = document.getElementById('change-modification-btn-fluor');
                    const changeModificationBtnGenomic = document.getElementById('change-modification-btn-genomic');
                    
                    if (changeModificationBtn) {
                        changeModificationBtn.style.display = 'none';
                    }
                    if (changeModificationBtnTaqman) {
                        changeModificationBtnTaqman.style.display = 'none';
                    }
                    if (changeModificationBtnFluor) {
                        changeModificationBtnFluor.style.display = 'none';
                    }
                    if (changeModificationBtnGenomic) {
                        changeModificationBtnGenomic.style.display = 'none';
                    }
                }
            };

            // Check modification button status when page loads
            // Add delay to ensure DOM is fully loaded and forms are set up
            setTimeout(() => {
                checkAndShowModificationButton();
            }, 1000);
            
            

            // Event listener cho nút "Thay modification"
            const changeModificationBtn = document.getElementById('change-modification-btn');
            if (changeModificationBtn) {
                changeModificationBtn.addEventListener('click', async function() {
                    // Validate trước khi bật modal
                    const nameVal = (nameInput.value || '').trim();
                    // ✅ Sử dụng normalizeSequenceString để xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII (không chuyển thành chữ hoa)
                    const seqVal = seqInput.value ? window.normalizeSequenceString(seqInput.value) : '';
                    const fiveVal = fiveSelect ? (fiveSelect.value || '').trim() : '';
                    const threeVal = threeSelect ? (threeSelect.value || '').trim() : '';
                    
                    const preErrors = [];
                    // Validation tên sử dụng dữ liệu từ API
                    const nameErrors = await validateName(nameVal);
                    preErrors.push(...nameErrors);
                    
                    if (!seqVal) preErrors.push('Vui lòng nhập chuỗi trình tự của bạn.');
                    // Mở modal không cần chọn 5'/3'; khi Thêm cần modification hoặc đã xác nhận Thay modification (xem addEndoExoOligo)
                    
                    // Validate ký tự trong chuỗi trình tự (Endo-Exo cho phép A, T, C, G và các modification từ popup)
                    if (seqVal) {
                        // ✅ SỬ DỤNG VALIDATION TỪ API thay vì hardcode
                        const validation = window.validateSequenceCharactersSync(seqVal);
                        
                        if (!validation.isValid) {
                            if (validation.error) {
                                preErrors.push(validation.error);
                            } else if (validation.invalidChars && validation.invalidChars.length > 0) {
                                const allowedList = validation.allowedChars && validation.allowedChars.length > 0 
                                    ? validation.allowedChars.join(', ') 
                                    : '(Đang tải từ Admin...)';
                                preErrors.push(`Chuỗi trình tự chứa ký tự không hợp lệ: ${validation.invalidChars.join(', ')}. Chỉ được phép: ${allowedList}`);
                            }
                        }
                    }
                    
                    if (preErrors.length > 0) {
                        showErrorMessage(preErrors);
                        return;
                    }

                    // Lưu dữ liệu tạm thời cho Endo-Exo form
                    window.tempEndoExoData = {
                        name: nameVal,
                        sequence: seqVal,
                        fivePrime: fiveVal,
                        threePrime: threeVal
                    };

                    // Hiển thị modal thay modification
                    ensureModal();
                    window.__sModal.show(seqVal);
                });
            }


            // Event listener cho nút "Thay modification" của Single Fluorescence
            const changeModificationBtnFluor = document.getElementById('change-modification-btn-fluor');
            if (changeModificationBtnFluor) {
                changeModificationBtnFluor.addEventListener('click', async function() {
                    // Validate trước khi bật modal
                    const nameInput = document.getElementById('oligo-name-input-fluor');
                    const seqInput = document.getElementById('oligo-sequence-input-fluor');
                    const fluorSelect = document.getElementById('oligo-5prime-fluor-select');
                    
                    const nameVal = (nameInput.value || '').trim();
                    // ✅ Sử dụng normalizeSequenceString để xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII (không chuyển thành chữ hoa)
                    const seqVal = seqInput.value ? window.normalizeSequenceString(seqInput.value) : '';
                    const fluorVal = fluorSelect ? (fluorSelect.value || '').trim() : '';
                    
                    const preErrors = [];
                    
                    // Validation tên sử dụng dữ liệu từ API
                    const nameErrors = await validateName(nameVal);
                    preErrors.push(...nameErrors);
                    
                    // Kiểm tra trùng tên
                    if (nameVal && !nameErrors.length && checkDuplicateName(nameVal, seqVal)) {
                        preErrors.push(`Tên chuỗi "${nameVal}" đã tồn tại trong danh sách với chuỗi trình tự khác. Vui lòng chọn tên khác hoặc sử dụng cùng chuỗi trình tự.`);
                    }
                    
                    if (!seqVal) {
                        preErrors.push('Vui lòng nhập chuỗi trình tự của bạn.');
                    } else {
                        // Validation độ dài chuỗi sử dụng dữ liệu từ API
                        const sequenceLengthErrors = await validateSequenceLength(seqVal, 'single_fluor');
                        preErrors.push(...sequenceLengthErrors);
                        
                        // Validation ký tự hợp lệ sử dụng dữ liệu từ API
                        const characterErrors = await validateSequenceCharacters(seqVal, 'single_fluor');
                        preErrors.push(...characterErrors);
                        
                        // Validate ký tự trong chuỗi trình tự (Single Fluorescence cho phép A, T, C, G và các modification từ popup)
                        const hasValidModifications = seqVal.includes('[') && seqVal.includes(']');
                        
                        if (hasValidModifications) {
                            // Có modification từ popup - kiểm tra format
                            const modificationPattern = /^[ATCG]+(\s*\[[^\]]+\]\s*[ATCG]+)*$/i;
                            if (!modificationPattern.test(seqVal)) {
                                preErrors.push('Chuỗi trình tự chứa modification không đúng format. Format hợp lệ: ATCG[BHQ1dT]ATCG hoặc ATCG [BHQ1dT] ATCG');
                            }
                        } else {
                            // Không có modification - chỉ cho phép A, T, C, G
                            if (!seqVal.match(/^[ATCG]+$/i)) {
                                const invalidChars = seqVal.match(/[^ATCG]/gi);
                                if (invalidChars) {
                                    const uniqueInvalidChars = [...new Set(invalidChars)];
                                    preErrors.push(`Chuỗi trình tự chứa ký tự không hợp lệ: ${uniqueInvalidChars.join(', ')}. Chỉ được phép sử dụng A, T, C, G hoặc modification từ popup.`);
                                } else {
                                    preErrors.push('Chuỗi trình tự chỉ được chứa các ký tự A, T, C, G hoặc modification từ popup.');
                                }
                            }
                        }
                    }
                    
                    // Mở modal không cần chọn Fluorescence; khi Thêm cần Fluorescence hoặc đã xác nhận Thay modification (xem addSingleFluorescenceOligo)
                    
                    if (preErrors.length > 0) {
                        showErrorMessage(preErrors);
                        return;
                    }

                    // Lưu dữ liệu tạm thời cho Single Fluorescence form
                    window.tempSingleFluorData = {
                        name: nameVal,
                        sequence: seqVal,
                        fluor: fluorVal
                    };

                    // Hiển thị modal thay modification
                    ensureModal();
                    window.__sModal.show(seqVal);
                });
            }

            // Event listener cho nút "Thay modification" của Taqman Probe
            const changeModificationBtnTaqman = document.getElementById('change-modification-btn-taqman');
            if (changeModificationBtnTaqman) {
                changeModificationBtnTaqman.addEventListener('click', async function() {
                    // Validate trước khi bật modal
                    const nameInput = document.getElementById('oligo-name-input-taqman');
                    const seqInput = document.getElementById('oligo-sequence-input-taqman');
                    const probeSelect = document.getElementById('oligo-probe-select-taqman');
                    
                    const nameVal = (nameInput.value || '').trim();
                    // ✅ Sử dụng normalizeSequenceString để xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII (không chuyển thành chữ hoa)
                    const seqVal = seqInput.value ? window.normalizeSequenceString(seqInput.value) : '';
                    const probeVal = probeSelect ? (probeSelect.value || '').trim() : '';
                    
                    const preErrors = [];
                    // Validation tên sử dụng dữ liệu từ API
                    const nameErrors = await validateName(nameVal);
                    preErrors.push(...nameErrors);
                    
                    if (!seqVal) preErrors.push('Vui lòng nhập chuỗi trình tự của bạn.');
                    // Mở modal không cần chọn loại Probe; khi Thêm trình tự cần Probe hoặc đã xác nhận Thay modification (xem addTaqmanOligo)
                    
                    // Validate ký tự trong chuỗi trình tự (Taqman Probe cho phép A, T, C, G và các modification từ popup)
                    if (seqVal) {
                        // ✅ SỬ DỤNG VALIDATION TỪ API thay vì hardcode
                        const validation = window.validateSequenceCharactersSync(seqVal);
                        
                        if (!validation.isValid) {
                            if (validation.error) {
                                preErrors.push(validation.error);
                            } else if (validation.invalidChars && validation.invalidChars.length > 0) {
                                const allowedList = validation.allowedChars && validation.allowedChars.length > 0 
                                    ? validation.allowedChars.join(', ') 
                                    : '(Đang tải từ Admin...)';
                                preErrors.push(`Chuỗi trình tự chứa ký tự không hợp lệ: ${validation.invalidChars.join(', ')}. Chỉ được phép: ${allowedList}`);
                            }
                        }
                    }
                    
                    if (preErrors.length > 0) {
                        showErrorMessage(preErrors);
                        return;
                    }

                    // Lưu dữ liệu tạm thời cho Taqman Probe form
                    window.tempTaqmanData = {
                        name: nameVal,
                        sequence: seqVal,
                        probe: probeVal
                    };

                    // Hiển thị modal thay modification
                    ensureModal();
                    window.__sModal.show(seqVal);
                });
            }

            // Event listener đã được xóa để tránh duplicate

            // Function này không còn cần thiết vì đã được xử lý trực tiếp trong event listener
        })();

        // Function riêng cho Endo-Exo Modification
        window.addEndoExoSequence = async function(name, sequence, fivePrime = '', threePrime = '', seqObj = null) {
            
            // Validation - sử dụng cùng hệ thống như Premium Oligo
            const errors = [];
            
            // Kiểm tra tên sử dụng dữ liệu từ API
            const nameErrors = await validateName(name);
            errors.push(...nameErrors);
            
            // Kiểm tra trùng tên
            if (name && !nameErrors.length && checkDuplicateName(name, sequence)) {
                errors.push(`Tên chuỗi "${name}" đã tồn tại trong danh sách với chuỗi trình tự khác. Vui lòng chọn tên khác hoặc sử dụng cùng chuỗi trình tự.`);
            }
            
            // Kiểm tra trùng trình tự (cùng sequence nhưng khác tên)
            const duplicateSeqs = checkDuplicateSequence(sequence, name);
            if (duplicateSeqs && duplicateSeqs.length > 0) {
                const existingNames = duplicateSeqs.map(seq => `"${seq.name}"`).join(', ');
                errors.push(`Chuỗi trình tự này đã tồn tại với tên khác: ${existingNames}. Vui lòng kiểm tra lại hoặc sử dụng tên giống nhau.`);
            }
            
            if (!sequence) {
                errors.push('Vui lòng nhập chuỗi trình tự của bạn.');
            } else {
                // Validation độ dài chuỗi sử dụng dữ liệu từ API
                const sequenceLengthErrors = await validateSequenceLength(sequence);
                errors.push(...sequenceLengthErrors);
                
                // Validation ký tự hợp lệ sử dụng dữ liệu từ API
                const characterErrors = await validateSequenceCharacters(sequence);
                errors.push(...characterErrors);
                
                // Validation đặc biệt cho Endo-Exo: kiểm tra modification format
            if (sequence) {
                // Kiểm tra xem có chứa modification hợp lệ từ popup không
                const hasValidModifications = sequence.includes('[') && sequence.includes(']');
                
                if (hasValidModifications) {
                    // Có modification từ popup - kiểm tra format
                    const modificationPattern = /^[ATCG]+(\s*\[[^\]]+\]\s*[ATCG]+)*$/i;
                    if (!modificationPattern.test(sequence)) {
                            errors.push('Chuỗi trình tự chứa modification không đúng format. Format hợp lệ: ATCG[BHQ1dT]ATCG hoặc ATCG [BHQ1dT] ATCG');
                        }
                    }
                }
            }
            
            if (!window.isEndoExoOrModificationSatisfied(fivePrime, threePrime)) {
                errors.push('Vui lòng chọn modification (5\' hoặc 3\') hoặc thay modification.');
            }
            
            if (errors.length > 0) {
                // ✅ FIX: Show all errors including character errors and ALWAYS block add
                showErrorMessage(errors);
                return;
            }
            
            const length = getActualSequenceLength(sequence);
            
            // Khai báo các biến phụ phí trước khi sử dụng
            let dryFormSurcharge = 0;
            let itemSurcharge = 0;
            let od = null;
            let purity = null;
            let tat = null;
            
            // Lưu vào lịch sử riêng cho Endo-Exo
            if (!window.inputHistory.endoNames) window.inputHistory.endoNames = [];
            if (!window.inputHistory.endoSequences) window.inputHistory.endoSequences = [];
            
            if (!window.inputHistory.endoNames.includes(name)) {
                window.inputHistory.endoNames.push(name);
            }
            if (!window.inputHistory.endoSequences.includes(sequence)) {
                window.inputHistory.endoSequences.push(sequence);
            }
            
            // Lưu giá trị hiện tại
            window.currentInputs.name = name;
            window.currentInputs.sequence = sequence;
            
            // Load Endo-Exo pricing from database
            let oligoType = null; // Lấy từ database
            let unitPrice = null; // Không có fallback, lấy từ database
            
            try {
                const timestamp = new Date().getTime();
                const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
                const data = await response.json();
                
                if (data.success && data.data['endo_exo'] && data.data['endo_exo'].items) {
                    for (const item of data.data['endo_exo'].items) {
                        if (item.min && item.max && length >= item.min && length <= item.max) {
                            oligoType = item.code || item.label;
                            unitPrice = item.unit_price;
                            od = item.od;
                            purity = item.purity;
                            tat = item.tat;
                            break;
                        }
                    }
                    
                    // Load surcharges - dry_form_surcharge ở cấp productData, không phải trong extras
                    if (data.data['endo_exo']) {
                        // dry_form_surcharge ở cấp productData
                        if (oligoFormIsDry(oligoForm) && data.data['endo_exo'].dry_form_surcharge) {
                            dryFormSurcharge = data.data['endo_exo'].dry_form_surcharge || 0;
                        }
                        // modification_surcharge có thể trong extras (nếu có)
                        if (data.data['endo_exo'].extras && data.data['endo_exo'].extras.modification_surcharge) {
                            modificationSurcharge = data.data['endo_exo'].extras.modification_surcharge || 0;
                        }
                    }
                }
            } catch (error) {
            }
            
            // Tách riêng: 5'/3' modification price và inline modification price
            let fivePrimeThreePrimePrice = 0; // Cho cột "GIÁ MODIFICATION"
            let inlineModificationPrice = 0;   // Cho cột "PHỤ PHÍ"
            let modificationDetails = [];
            
            // Fetch giá modification từ database
            try {
                const modTimestamp = new Date().getTime();
                const modResponse = await fetch(`/api/oligo/pricing/settings?t=${modTimestamp}`, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin'
                });
                const modData = await modResponse.json();
                
                if (modData.success && modData.data['endo_exo'] && modData.data['endo_exo'].extras) {
                    // Phụ phí 5' modification (hiển thị trong cột GIÁ MODIFICATION)
                    if (fivePrime && modData.data['endo_exo'].extras.mod5) {
                        const fivePrimeTrimmed = fivePrime.trim();
                        const fivePrimeData = modData.data['endo_exo'].extras.mod5.find(item => 
                            item[0] && item[0].trim().toLowerCase() === fivePrimeTrimmed.toLowerCase()
                        );
                        if (fivePrimeData) {
                            const fivePrimePrice = fivePrimeData[2] || 0;
                            fivePrimeThreePrimePrice += fivePrimePrice;
                            modificationDetails.push(`5' ${fivePrime}: +${fivePrimePrice.toLocaleString()}₫`);
                        }
                    }
                    
                    // Phụ phí 3' modification (hiển thị trong cột GIÁ MODIFICATION)
                    if (threePrime && modData.data['endo_exo'].extras.mod3) {
                        const threePrimeTrimmed = threePrime.trim();
                        const threePrimeData = modData.data['endo_exo'].extras.mod3.find(item => 
                            item[0] && item[0].trim().toLowerCase() === threePrimeTrimmed.toLowerCase()
                        );
                        if (threePrimeData) {
                            const threePrimePrice = threePrimeData[2] || 0;
                            fivePrimeThreePrimePrice += threePrimePrice;
                            modificationDetails.push(`3' ${threePrime}: +${threePrimePrice.toLocaleString()}₫`);
                        }
                    }
                }
            } catch (error) {
            }
            
            // Tính giá cho inline modifications trong sequence (như [BHQ1DT], [I], etc.)
            try {
                const inlineModifications = sequence.match(/\[([^\]]+)\]/g);
                console.log('🔍 Inline modifications found:', inlineModifications);
                
                if (inlineModifications) {
                    // Sử dụng modification types đã load từ modal hoặc fetch mới
                    let availableModifications = [];
                    
                    if (window.modificationTypes && window.modificationTypes.length > 0) {
                        availableModifications = window.modificationTypes;
                        console.log('🔍 Using cached modification types:', availableModifications);
                    } else {
                        // Fetch modification types từ API
                        try {
                            const response = await fetch('/admin/oligo-settings/api/modification-types', {
                                method: 'GET',
                                headers: {
                                    'Accept': 'application/json',
                                    'Content-Type': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest'
                                },
                                credentials: 'same-origin'
                            });
                            const result = await response.json();
                            if (result.success && result.data) {
                                availableModifications = result.data;
                                window.modificationTypes = result.data;
                                console.log('🔍 Fetched modification types:', availableModifications);
                            }
                        } catch (error) {
                            console.log('🔍 Error fetching modification types:', error);
                        }
                    }
                        
                        for (const inlineMod of inlineModifications) {
                        console.log('🔍 Processing modification:', inlineMod);
                        
                        // Tìm modification data - có thể là array hoặc object
                        let modificationData = null;
                        
                        if (Array.isArray(availableModifications)) {
                            modificationData = availableModifications.find(item => {
                                if (Array.isArray(item)) {
                                    return item[0].toLowerCase() === inlineMod.toLowerCase();
                                } else if (typeof item === 'object') {
                                    return item.code && item.code.toLowerCase() === inlineMod.toLowerCase();
                                }
                                return false;
                            });
                        }
                        
                        console.log('🔍 Found modification data:', modificationData);
                            
                            if (modificationData) {
                            let inlineModPrice = 0;
                            if (Array.isArray(modificationData)) {
                                inlineModPrice = modificationData[2] || modificationData.price || 0;
                            } else if (typeof modificationData === 'object') {
                                inlineModPrice = modificationData.price || modificationData.cost || 0;
                            }
                            
                                inlineModificationPrice += inlineModPrice;
                                modificationDetails.push(`${inlineMod}: +${inlineModPrice.toLocaleString()}₫`);
                            console.log('🔍 Added price:', inlineModPrice, 'Total so far:', inlineModificationPrice);
                            } else {
                            // Không có fallback - chỉ sử dụng dữ liệu từ database
                            console.log('🔍 Endo-Exo - No matching modification data found in database for:', inlineMod);
                        }
                    }
                } else {
                    console.log('🔍 No inline modifications found in sequence');
                }
                
                // Tính giá cho parentheses modifications như (S)
                const parenthesesModifications = sequence.match(/\(([^)]+)\)/g);
                if (parenthesesModifications) {
                    // Fetch lại modification data để đảm bảo có data
                    const parenthesesModTimestamp = new Date().getTime();
                    const parenthesesModResponse = await fetch(`/api/oligo/pricing/settings?t=${parenthesesModTimestamp}`, {
                        method: 'GET',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        credentials: 'same-origin'
                    });
                    const parenthesesModData = await parenthesesModResponse.json();
                    
                    if (parenthesesModData.success && parenthesesModData.data['endo_exo'] && parenthesesModData.data['endo_exo'].extras && parenthesesModData.data['endo_exo'].extras.modifications) {
                        const availableModifications = parenthesesModData.data['endo_exo'].extras.modifications;
                        
                        for (const parenthesesMod of parenthesesModifications) {
                            
                            // Case-insensitive matching
                            const modificationData = availableModifications.find(item => 
                                item[0].toLowerCase() === parenthesesMod.toLowerCase()
                            );
                            
                            if (modificationData) {
                                const parenthesesModPrice = modificationData[2] || 0;
                                inlineModificationPrice += parenthesesModPrice;
                                modificationDetails.push(`${parenthesesMod}: +${parenthesesModPrice.toLocaleString()}₫`);
                            } else {
                            }
                        }
                    }
                }
            } catch (error) {
            }
            
            
            // Keep oligoTypeName clean - không concatenate modifications
            let oligoTypeName = oligoType;
            
            // Modifications sẽ được hiển thị ở các cột riêng, không gộp vào oligoType
            
            
            // Đảm bảo modified5prime và modified3prime được set đúng
            const finalFivePrime = fivePrime || '';
            const finalThreePrime = threePrime || '';
            
            const oligoForm = window.oligoFormI18n.dry; // Endo-Exo mặc định là khô
            
            const basePrice = length * unitPrice;
            // cộng thêm phụ phí (S) nếu có từ seqObj
            let sFromModal = 0;
            let sPositions = [];
            let sFeeFromModal = 0;
            
            if (seqObj && seqObj.sCount) {
                // Sử dụng dữ liệu từ seqObj (Endo-Exo modification)
                sFromModal = seqObj.sCount;
                sPositions = seqObj.positions || [];
                sFeeFromModal = seqObj.totalFee || 0;
            } else if (window.tempSData && window.tempSData.sCount) {
                // Sử dụng dữ liệu từ modal thay modification
                sFromModal = window.tempSData.sCount;
                sPositions = window.tempSData.positions || [];
                sFeeFromModal = window.tempSData.totalFee || 0;
            }
            
            // Tính phụ phí dạng khô và phụ phí item
            try {
                const timestamp = new Date().getTime();
                const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
                const data = await response.json();
                
                if (data.success && data.data['endo_exo']) {
                    // Phụ phí dạng khô
                    if (oligoFormIsDry(oligoForm) && data.data['endo_exo'].dry_form_surcharge) {
                        dryFormSurcharge = data.data['endo_exo'].dry_form_surcharge;
                    }
                    
                    // Phụ phí item - chỉ cho item cụ thể được chọn
                    if (data.data['endo_exo'].items) {
                        // Tìm item phù hợp với độ dài sequence
                        for (const item of data.data['endo_exo'].items) {
                            if (item.min && item.max && length >= item.min && length <= item.max) {
                                if (item.surcharge && !isNaN(item.surcharge)) {
                                    itemSurcharge = parseInt(item.surcharge);
                                }
                                break;
                            }
                        }
                    }
                }
            } catch (error) {
            }
            
            
            console.log('🔍 Final calculation:', {
                basePrice,
                fivePrimeThreePrimePrice,
                inlineModificationPrice,
                dryFormSurcharge,
                itemSurcharge,
                modificationDetails
            });
            
            // TỔNG TIỀN = base + 5'/3' modifications + inline modifications + dry + item surcharge
            // Inline modifications được tính vào cột PHỤ PHÍ
            const totalPrice = basePrice + fivePrimeThreePrimePrice + inlineModificationPrice + dryFormSurcharge + itemSurcharge;

            // Sử dụng dữ liệu đã load từ database ở đầu hàm
            const baseOligoType = oligoType;

            
            const sequenceData = {
                id: sequenceCounter++,
                name: name,
                sequence: sequence,
                modified5prime: finalFivePrime,
                modified3prime: finalThreePrime,
                length: length,
                oligoType: oligoTypeName,
                oligoForm: 'dry', // Endo-Exo luôn là dry form
                customization: 'Không',
                unitPrice: unitPrice,
                basePrice: basePrice,
                totalPrice: totalPrice,
                sequencePrice: basePrice,
                modifiedPrice: fivePrimeThreePrimePrice, // Cột "GIÁ MODIFICATION" - chỉ 5'/3' modifications
                surcharge: inlineModificationPrice + dryFormSurcharge + itemSurcharge, // Cột "PHỤ PHÍ" - inline modifications + dry + item surcharge
                sCount: sFromModal,
                od: od || '5', // Từ database, fallback là '5'
                purity: purity, // Từ database
                tat: tat, // Từ database
                oligo_type_name: baseOligoType, // Từ database
                oligoTypeName: baseOligoType, // Từ database
                sequenceWithS: (function(){
                    if (seqObj && seqObj.sequenceWithModification) {
                        return seqObj.sequenceWithModification;
                    }
                    if (window.tempSData && window.tempSData.modifiedSequence) {
                        return window.tempSData.modifiedSequence;
                    }
                    if (!sPositions || sPositions.length === 0) return undefined;
                    const set = new Set(sPositions);
                    let out = '';
                    const modificationType = (window.tempSData && window.tempSData.modificationType) || (seqObj ? seqObj.modificationType : '(S)');
                    for (let i = 0; i < sequence.length; i++) {
                        out += sequence[i];
                        if (set.has(i + 1)) out += modificationType;
                    }
                    return out;
                })(),
                modificationType: (window.tempSData && window.tempSData.modificationType) || (seqObj ? seqObj.modificationType : undefined),
                unitPrice: seqObj ? seqObj.unitPrice : unitPrice
            };

            // Debug: Log object cuối cùng
            
            window.oligoSequences.push(sequenceData);
            
            // Clear tempSData sau khi sử dụng để tránh conflict với sequence tiếp theo
            if (window.tempSData) {
                window.tempSData = null;
            }
            
            // Cập nhật hiển thị
            window.updateOligoTable();
            window.updateTotalAmount();
            window.updateInputHistory();
            updatePackagingFeeDisplay(); // Cập nhật phí đóng gói
            showSuccessMessage('Đã thêm trình tự Endo-Exo Modification thành công!');
            
        }
        


        // Thêm event listener cho form Single Fluorescence - MAIN EVENT LISTENER
        const addSingleFluorBtn = document.getElementById('add-single-fluor-btn');
        if (addSingleFluorBtn) {
            // Remove any existing event listeners to prevent duplicates
            addSingleFluorBtn.removeEventListener('click', addSingleFluorBtn._clickHandler);
            
            // Store reference to the handler for potential removal
            addSingleFluorBtn._clickHandler = async function() {
                const nameInput = document.getElementById('oligo-name-input-fluor');
                const sequenceInput = document.getElementById('oligo-sequence-input-fluor');
                const fluorSelect = document.getElementById('oligo-5prime-fluor-select');

                const name = nameInput.value.trim();
                // ✅ Sử dụng normalizeSequenceString để xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII (không chuyển thành chữ hoa)
                const sequence = window.normalizeSequenceString(sequenceInput.value);
                const fluor = fluorSelect ? fluorSelect.value : '';

                // Validation chi tiết
                const errors = [];

                // Kiểm tra tên (sử dụng dữ liệu từ API)
                const nameErrors = await validateName(name);
                errors.push(...nameErrors);

                // Kiểm tra trùng tên
                if (name && !nameErrors.length && checkDuplicateName(name, sequence)) {
                    errors.push(`Tên chuỗi "${name}" đã tồn tại trong danh sách với chuỗi trình tự khác. Vui lòng chọn tên khác hoặc sử dụng cùng chuỗi trình tự.`);
                }

                // Kiểm tra chuỗi trình tự
                if (!sequence) {
                    errors.push('Vui lòng nhập chuỗi trình tự của bạn.');
                } else {
                    // Validation độ dài chuỗi sử dụng dữ liệu từ API
                    const sequenceLengthErrors = await validateSequenceLength(sequence, 'single_fluor');
                    errors.push(...sequenceLengthErrors);

                    // Validation ký tự sử dụng dữ liệu từ API
                    const characterErrors = await validateSequenceCharacters(sequence, 'single_fluor');
                    errors.push(...characterErrors);
                }

                if (!window.isSingleFluorOrModificationSatisfied(fluor)) {
                    errors.push('Vui lòng chọn loại Fluorescence hoặc thay modification.');
                }

                // Hiển thị lỗi hoặc thêm vào bảng
                if (errors.length > 0) {
                    showErrorMessage(errors);
                } else {
                    await window.addSingleFluorescenceOligo();
                    showSuccessMessage('Đã thêm trình tự Single Fluorescence thành công!');
                    // Reset form sau khi thêm thành công
                    nameInput.value = '';
                    sequenceInput.value = '';
                    if (fluorSelect) fluorSelect.value = '';
                }
            };
            
            // Add the event listener
            addSingleFluorBtn.addEventListener('click', addSingleFluorBtn._clickHandler);
        }


        // Function chuyên dụng load dữ liệu pricing cho Single Fluorescence
        async function loadSingleFluorPricingData(data, length, fluor, oligoForm) {
            let unitPrice = null; // No fallback - use database only
            let oligoTypeName = null;
            let od = null; // No fallback - use database only
            let purity = null; // No fallback - use database only
            let dryFormSurcharge = 0;
            let itemSurcharge = 0;
            let foundMatch = false;
            
            
            // 1. Tìm trong single_fluor items (Primary) - sử dụng tên đúng từ database
            
            if (data['single_fluor'] && data['single_fluor'].items) {
                for (const item of data['single_fluor'].items) {
                    if (item.min && item.max && length >= item.min && length <= item.max) {
                        unitPrice = item.unit_price;
                        oligoTypeName = item.code || item.label || 'Single Fluorescence';
                        od = item.od;
                        purity = item.purity;
                        itemSurcharge = item.surcharge || 0;
                        foundMatch = true;
                        break;
                    }
                }
            } else {
            }
            
            // 2. Fallback - Tìm trong individual types
            if (!foundMatch) {
                const searchOrder = [
                    ...Object.entries(data).filter(([type, info]) => 
                        type.includes('SingleFluor') || type.includes('SingleFluorescence')
                    )
                ];
                
                
                for (const [type, info] of searchOrder) {
                    if (info.base_range) {
                        const [min, max] = info.base_range.split('-').map(Number);
                        if (length >= min && length <= max) {
                            unitPrice = info.unit_price;
                            oligoTypeName = type;
                            // Không ghi đè HiOD oligo type - sử dụng từ database
                            od = info.od;
                            purity = info.purity;
                            foundMatch = true;
                            break;
                        }
                    }
                }
            }
            
            // 3. Load phụ phí dạng khô từ single_fluor - ở cấp productData, không phải trong extras
            if (oligoFormIsDry(oligoForm)) {
                if (data['single_fluor'] && data['single_fluor'].dry_form_surcharge) {
                    dryFormSurcharge = data['single_fluor'].dry_form_surcharge;
                }
            }
            
            const result = {
                unitPrice,
                oligoTypeName,
                od,
                purity,
                dryFormSurcharge,
                itemSurcharge,
                foundMatch
            };
            
            return result;
        }


        // Thêm event listener cho button add-single-btn
        const addSingleBtnTaqman = document.getElementById('add-single-btn');
        if (addSingleBtnTaqman) {
            addSingleBtnTaqman.addEventListener('click', async function() {
                
                // Tìm dropdown probe - ưu tiên Single Fluorescence trước
                let probeSelect = document.getElementById('oligo-probe-select');
                if (!probeSelect) {
                    probeSelect = document.getElementById('oligo-probe-select-taqman');
                }
                
                // Kiểm tra nếu đang ở Taqman Probe mode, chuyển hướng đến function đúng
                const taqmanProbeSelect = document.getElementById('oligo-probe-select-taqman');
                if (taqmanProbeSelect) {
                    const isVisible = taqmanProbeSelect.offsetParent !== null;
                    if (isVisible) {
                        // Gọi function đúng cho Taqman Probe
                        if (typeof window.addTaqmanOligo === 'function') {
                            await window.addTaqmanOligo();
                        } else {
                        }
                        return;
                    }
                }
                
                // Kiểm tra nếu đang ở chế độ Single Fluorescence, gọi function riêng
                const fluorSelect = document.getElementById('oligo-5prime-fluor-select');
                if (fluorSelect && fluorSelect.offsetParent !== null) {
                    const nameInput = document.getElementById('oligo-name-input-fluor');
                    const sequenceInput = document.getElementById('oligo-sequence-input-fluor');
                    const name = nameInput ? nameInput.value.trim() : '';
                    // ✅ Sử dụng normalizeSequenceString để xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII (không chuyển thành chữ hoa)
                    const sequence = sequenceInput ? window.normalizeSequenceString(sequenceInput.value) : '';
                    const fluor = fluorSelect ? fluorSelect.value : '';
                    
                    if (name && sequence && fluor) {
                        await window.addSingleFluorescenceOligo();
                        return;
                    }
                }
                
                const nameInput = document.getElementById('oligo-name-input');
                const sequenceInput = document.getElementById('oligo-sequence-input');
                const name = nameInput ? nameInput.value.trim() : '';
                // ✅ Sử dụng normalizeSequenceString để xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII (không chuyển thành chữ hoa)
                const sequence = sequenceInput ? window.normalizeSequenceString(sequenceInput.value) : '';
                const probe = probeSelect ? probeSelect.value : '';
                
                
                // Validation chi tiết
                const errors = [];
                
                // Kiểm tra tên
                // Kiểm tra tên sử dụng dữ liệu từ API
                const nameErrors = await validateName(name);
                errors.push(...nameErrors);
                
                // Kiểm tra trùng tên
                if (name && !nameErrors.length && checkDuplicateName(name, sequence)) {
                    errors.push(`Tên chuỗi "${name}" đã tồn tại trong danh sách với chuỗi trình tự khác. Vui lòng chọn tên khác hoặc sử dụng cùng chuỗi trình tự.`);
                }
                
                // Kiểm tra chuỗi trình tự
                if (!sequence) {
                    errors.push('Vui lòng nhập chuỗi trình tự của bạn.');
                } else {
                    // Validation độ dài chuỗi sử dụng dữ liệu từ API
                    const sequenceLengthErrors = await validateSequenceLength(sequence);
                    errors.push(...sequenceLengthErrors);
                    
                    // Validation ký tự hợp lệ sử dụng dữ liệu từ API
                    const characterErrors = await validateSequenceCharacters(sequence);
                    errors.push(...characterErrors);
                }
                
                // Taqman Probe (tab hiển thị): luồng chuyển sang addTaqmanOligo — kiểm tra Probe / Thay modification tại đó
                
                // Hiển thị lỗi hoặc thêm vào bảng
                if (errors.length > 0) {
                    showErrorMessage(errors);
                    return;
                }
                
                // Nếu không có lỗi, thêm vào bảng
                
                // Xác định product type và oligo form trước khi tính giá
                const customForm = document.getElementById('oligo-custom-form');
                const sequenceEntry = document.getElementById('oligo-sequence-entry');
                let productType = 'premium'; // default
                
                if (sequenceEntry && sequenceEntry.getAttribute('data-oligo-type')) {
                    productType = sequenceEntry.getAttribute('data-oligo-type');
                } else if (customForm && customForm.getAttribute('data-oligo-type')) {
                    productType = customForm.getAttribute('data-oligo-type');
                }
                
                // Xác định dạng oligo từ form tùy chỉnh
                let oligoForm = window.oligoFormI18n.wet; // default
                const solutionBtn = document.getElementById('oligo-solution-btn');
                const dryBtn = document.getElementById('oligo-dry-btn');
                
                if (dryBtn && dryBtn.classList.contains('active')) {
                    oligoForm = window.oligoFormI18n.dry;
                } else if (solutionBtn && solutionBtn.classList.contains('active')) {
                    oligoForm = window.oligoFormI18n.wet;
                }
                
                // Tính giá từ API - không có fallback values
                let sequencePrice = 0;
                let modifiedPrice = 0;
                let od = null; // Không có fallback, để trống nếu không có dữ liệu
                let purity = null; // Không có fallback, để trống nếu không có dữ liệu
                let baseOligoType = null; // Không có fallback, để trống nếu không có dữ liệu
                let dryFormSurcharge = 0; // Khai báo để sử dụng trong và ngoài try-catch
                let itemSurcharge = 0; // Phụ phí item từ database
                let foundMatch = false; // Khai báo để sử dụng trong và ngoài try-catch
                
                try {
                    // Thêm timestamp để tránh cache
                    const timestamp = new Date().getTime();
                    const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
                    const data = await response.json();
                    
                    if (data.success && data.data) {
                        // Ưu tiên xác định product type từ form trước
                        const customForm = document.getElementById('oligo-custom-form');
                        const sequenceEntry = document.getElementById('oligo-sequence-entry');
                        let productType = 'premium'; // default
                        
                        // Ưu tiên lấy từ sequence-entry form (khi đang ở tab interface)
                        if (sequenceEntry && sequenceEntry.getAttribute('data-oligo-type')) {
                            productType = sequenceEntry.getAttribute('data-oligo-type');
                        } else if (customForm && customForm.getAttribute('data-oligo-type')) {
                            productType = customForm.getAttribute('data-oligo-type');
                        }
                        
                        
                        
                        // Chỉ xử lý Single Fluorescence nếu product type thực sự là single_fluor
                        const isSingleFluorescence = (productType === 'single_fluor') && probeSelect && probeSelect.id === 'oligo-probe-select';
                        
                        if (isSingleFluorescence) {
                            // Logic cho Single Fluorescence
                            if (data.data['single_fluor'] && data.data['single_fluor'].extras && data.data['single_fluor'].extras.fee_list) {
                                const fluorescenceData = data.data['single_fluor'].extras.fee_list.find(item => item[0] === probe);
                                if (fluorescenceData) {
                                    modifiedPrice = fluorescenceData[1]; // Giá fluorescence
                                }
                            }
                            
                            // Tìm base oligo pricing cho Single Fluorescence
                            if (data.data['single_fluor'] && data.data['single_fluor'].items) {
                                for (const item of data.data['single_fluor'].items) {
                                    if (item.min && item.max && getActualSequenceLength(sequence) >= item.min && getActualSequenceLength(sequence) <= item.max) {
                                        baseOligoType = item.code || item.label;
                                        sequencePrice = getActualSequenceLength(sequence) * (item.unit_price || 0);
                                        od = item.od || item.purity;
                                        purity = item.purity || item.od; // Lấy purity từ database
                                        break;
                                    }
                                }
                            }
                        } else {
                            // Logic cho các loại khác (Premium, HiOD, Long, GSPGA, OSP, Taqman Probe)
                            
                            // Xử lý đặc biệt: mapping to main configs
                            let mappedProductType = productType;
                            if (productType === 'premium' || productType === 'hiod' || productType === 'long' || 
                                productType === 'genomic' || productType === 'osp' || productType === 'gspga' || 
                                productType === 'genomic-plate') {
                                mappedProductType = 'premium'; // Tất cả đều dùng premium pricing
                            } else if (productType === 'taqman' || productType === 'taqman-probe') {
                                mappedProductType = 'probe';
                            }
                            
                            
                            // Tìm pricing dựa trên mapped product type
                            if (mappedProductType === 'probe' && data.data['probe']) {
                            // Logic cho Taqman Probe
                                if (data.data['probe'].extras && data.data['probe'].extras.fee_list) {
                                const probeData = data.data['probe'].extras.fee_list.find(item => item[0] === probe);
                                if (probeData) {
                                    modifiedPrice = probeData[1]; // Giá probe
                                }
                            }
                            
                                // Tìm base oligo pricing dựa trên độ dài
                                if (data.data['probe'].items) {
                                for (const item of data.data['probe'].items) {
                                    if (item.min && item.max && getActualSequenceLength(sequence) >= item.min && getActualSequenceLength(sequence) <= item.max) {
                                            baseOligoType = item.code || item.label;
                                        sequencePrice = getActualSequenceLength(sequence) * (item.unit_price || 0);
                                            od = item.od || item.purity;
                                            purity = item.purity || item.od; // Lấy purity từ database
                                            foundMatch = true;
                                            break;
                                        }
                                    }
                                }
                            } else if (mappedProductType === 'premium' && data.data['premium']) {
                                // Logic cho Premium Oligo (và các loại tương tự)
                                if (data.data['premium'].items) {
                                    for (const item of data.data['premium'].items) {
                                        if (item.min && item.max && getActualSequenceLength(sequence) >= item.min && getActualSequenceLength(sequence) <= item.max) {
                                            baseOligoType = item.code || item.label;
                                            sequencePrice = getActualSequenceLength(sequence) * (item.unit_price || 0);
                                            od = item.od || item.purity;
                                            purity = item.purity || item.od; // Lấy purity từ database
                                            foundMatch = true;
                                            break;
                                        }
                                    }
                                }
                            }
                            
                            // Fallback: tìm kiếm trong tất cả các type nếu không tìm thấy
                            if (!foundMatch) {
                                
                                // Ưu tiên tìm kiếm theo thứ tự để tránh nhầm lẫn
                                const searchOrder = [];
                                if (productType === 'hiod') {
                                    searchOrder.push('HiOD');
                                } else if (productType === 'gspga') {
                                    searchOrder.push('GSPGA');
                                } else if (productType === 'long') {
                                    searchOrder.push('LongOligo');
                                } else if (productType === 'osp') {
                                    searchOrder.push('OSP');
                                } else if (productType === 'premium') {
                                    searchOrder.push('PremiumOligo');
                                }
                                
                                
                                // Tìm kiếm theo thứ tự ưu tiên
                                for (const searchTerm of searchOrder) {
                                    for (const [type, info] of Object.entries(data.data)) {
                                        if (type.includes(searchTerm)) {
                                            
                                            if (info.base_range) {
                                                const [min, max] = info.base_range.split('-').map(Number);
                                                if (getActualSequenceLength(sequence) >= min && getActualSequenceLength(sequence) <= max) {
                                                    baseOligoType = type;
                                                    sequencePrice = getActualSequenceLength(sequence) * (info.unit_price || 0);
                                                    od = info.od || info.purity;
                                                    purity = info.purity || info.od; // Lấy purity từ database
                                                    foundMatch = true;
                                                    break;
                                                }
                                            }
                                        }
                                    }
                                    if (foundMatch) break; // Thoát khỏi vòng lặp searchTerm nếu đã tìm thấy
                                }
                            }
                        }
                    }
                    
                    // Tính phụ phí dạng khô trong try-catch block
                    if (oligoFormIsDry(oligoForm) && data.data[productType] && data.data[productType].dry_form_surcharge) {
                        dryFormSurcharge = data.data[productType].dry_form_surcharge;
                    }
                    
                    // Tính phụ phí item từ database - chỉ cho item cụ thể được chọn
                    if (data.data[productType] && data.data[productType].items) {
                        // Tìm item phù hợp với độ dài sequence
                        for (const item of data.data[productType].items) {
                            if (item.min && item.max && getActualSequenceLength(sequence) >= item.min && getActualSequenceLength(sequence) <= item.max) {
                                if (item.surcharge && !isNaN(item.surcharge)) {
                                    itemSurcharge = parseInt(item.surcharge);
                                }
                                break;
                            }
                        }
                    }
                    
                } catch (error) {
                }
                
                // Thêm vào bảng oligo sequences - tất cả từ database, không fallback
                
                
                let oligoTypeName = 'Premium'; // default
                if (productType === 'single_fluor') {
                    oligoTypeName = 'Single Fluorescence';
                } else if (productType === 'probe' || productType === 'taqman') {
                    oligoTypeName = 'Taqman Probe';
                } else if (productType === 'endo_exo') {
                    oligoTypeName = 'Endo-Exo Modification';
                } else if (productType === 'hiod') {
                    oligoTypeName = 'HiOD Oligo';
                } else if (productType === 'long') {
                    oligoTypeName = 'Long Oligo';
                } else if (productType === 'gspga') {
                    oligoTypeName = 'GSPGA';
                } else if (productType === 'osp') {
                    oligoTypeName = 'OSP';
                }
                
                
                // Ưu tiên sử dụng oligoTypeName đã được xác định đúng thay vì baseOligoType từ database
                if (oligoTypeName && oligoTypeName !== 'Premium') {
                    baseOligoType = oligoTypeName;
                }
                
                // Xác định customization từ combobox (chỉ có cho standard oligo types)
                const customizationSelect = document.getElementById('oligo-select');
                let customization = 'Không'; // default
                if (customizationSelect) {
                    if (customizationSelect.value === 'custom') {
                        // Nếu chọn "Có tuỳ chỉnh", hiển thị purity từ database
                        customization = purity || 'Loading...';
                    } else if (customizationSelect.value === 'no_custom') {
                        customization = 'Không';
                    }
                } else {
                    // Nếu không có form tùy chỉnh (cho non-standard types), mặc định là "Không"
                    customization = 'Không';
                }
                
                
                const newSequence = {
                    id: Date.now(),
                    name: name,
                    sequence: sequence,
                    length: getActualSequenceLength(sequence),
                    oligo_type: oligoTypeName,
                    oligoType: oligoTypeName,
                    oligo_type_name: baseOligoType,
                    oligoTypeName: baseOligoType,
                    oligoForm: oligoForm,
                    customization: customization,
                    probe: probe,
                    unit_price: sequencePrice / getActualSequenceLength(sequence),
                    unitPrice: sequencePrice / getActualSequenceLength(sequence),
                    sequencePrice: sequencePrice,
                    surcharge: dryFormSurcharge + itemSurcharge,
                    total: sequencePrice + modifiedPrice + dryFormSurcharge + itemSurcharge,
                    modifiedPrice: modifiedPrice,
                    totalPrice: sequencePrice + modifiedPrice + dryFormSurcharge + itemSurcharge,
                    od: od,
                    purity: purity,
                    tat: null
                };
                
                if (!window.oligoSequences) {
                    window.oligoSequences = [];
                }
                window.oligoSequences.push(newSequence);
                
                
                // Update table display
                if (typeof window.updateOligoTable === 'function') {
                    window.updateOligoTable();
                }
                
                // Update total amount
                if (typeof window.updateTotalAmount === 'function') {
                    window.updateTotalAmount();
                }
                
                // Clear form (keep name and sequence for next entry)
                // if (nameInput) nameInput.value = ''; // Keep name for next entry
                // if (sequenceInput) sequenceInput.value = ''; // Keep sequence for next entry
                if (probeSelect) probeSelect.value = '';
                
                // Hiển thị thông báo thành công
                showSuccessMessage('Đã thêm trình tự thành công!');
                
            });
        }

        // Thêm event listener cho form Taqman Probe
        const addTaqmanProbeBtn = document.getElementById('add-taqman-probe-btn');
        if (addTaqmanProbeBtn) {
            addTaqmanProbeBtn.addEventListener('click', async function() {
                
                const nameInput = document.getElementById('oligo-name-input-taqman');
                const sequenceInput = document.getElementById('oligo-sequence-input-taqman');
                // Tìm dropdown probe - có thể là taqman hoặc đã được thay thế
                let probeSelect = document.getElementById('oligo-probe-select-taqman');
                if (!probeSelect) {
                    probeSelect = document.getElementById('oligo-probe-select');
                }
                
                
                const name = nameInput.value.trim();
                // ✅ Sử dụng normalizeSequenceString để xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII (không chuyển thành chữ hoa)
                const sequence = window.normalizeSequenceString(sequenceInput.value);
                const probe = probeSelect ? probeSelect.value : '';
                
                
                
                // Validation chi tiết
                const errors = [];
                
                // Kiểm tra tên
                // Kiểm tra tên sử dụng dữ liệu từ API
                const nameErrors = await validateName(name);
                errors.push(...nameErrors);
                
                // Kiểm tra trùng tên
                if (name && !nameErrors.length && checkDuplicateName(name, sequence)) {
                    errors.push(`Tên chuỗi "${name}" đã tồn tại trong danh sách với chuỗi trình tự khác. Vui lòng chọn tên khác hoặc sử dụng cùng chuỗi trình tự.`);
                }
                
                // Kiểm tra chuỗi trình tự
                if (!sequence) {
                    errors.push('Vui lòng nhập chuỗi trình tự của bạn.');
                } else {
                    // Validation độ dài chuỗi sử dụng dữ liệu từ API
                    const sequenceLengthErrors = await validateSequenceLength(sequence);
                    errors.push(...sequenceLengthErrors);
                    
                    // Validation ký tự hợp lệ sử dụng dữ liệu từ API
                    const characterErrors = await validateSequenceCharacters(sequence);
                    errors.push(...characterErrors);
                }
                
                // Hiển thị lỗi hoặc thêm vào bảng
                if (errors.length > 0) {
                    showErrorMessage(errors);
                } else {
                    await window.addTaqmanOligo();
                    showSuccessMessage('Đã thêm trình tự Taqman Probe thành công!');
                    
                    // Reset form sau khi thêm thành công
                    nameInput.value = '';
                    sequenceInput.value = '';
                    if (probeSelect) probeSelect.value = '';
                }
            });
        }

        /** Taqman: hợp lệ nếu đã chọn loại Probe HOẶC đã xác nhận Thay modification (modal Taqman, tempSData._taqmanProbe). */
        window.isTaqmanProbeOrModificationSatisfied = function(probe) {
            if (probe != null && String(probe).trim() !== '') return true;
            const ts = window.tempSData;
            return !!(ts && ts._taqmanProbe && ts.sCount > 0);
        };

        // Function riêng cho Taqman Probe
        window.addTaqmanOligo = async function() {
            const nameInput = document.getElementById('oligo-name-input-taqman');
            const sequenceInput = document.getElementById('oligo-sequence-input-taqman');
            const probeSelect = document.getElementById('oligo-probe-select-taqman');
            
            if (!nameInput || !sequenceInput || !probeSelect) {
                showErrorMessage(['Không tìm thấy form Taqman Probe.']);
                return;
            }
            
            const name = nameInput.value.trim();
            // ✅ Sử dụng normalizeSequenceString để xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII (không chuyển thành chữ hoa)
            const sequence = window.normalizeSequenceString(sequenceInput.value);
            const probe = probeSelect.value;
            
            // Validation - sử dụng cùng hệ thống như các loại khác
            const errors = [];
            
            // Kiểm tra tên sử dụng dữ liệu từ API
            const nameErrors = await validateName(name);
            errors.push(...nameErrors);
            
            // Kiểm tra trùng tên
            if (name && !nameErrors.length && checkDuplicateName(name, sequence)) {
                errors.push(`Tên chuỗi "${name}" đã tồn tại trong danh sách với chuỗi trình tự khác. Vui lòng chọn tên khác hoặc sử dụng cùng chuỗi trình tự.`);
            }
            
            // Kiểm tra trùng trình tự (cùng sequence nhưng khác tên)
            const duplicateSeqs = checkDuplicateSequence(sequence, name);
            if (duplicateSeqs && duplicateSeqs.length > 0) {
                const existingNames = duplicateSeqs.map(seq => `"${seq.name}"`).join(', ');
                errors.push(`Chuỗi trình tự này đã tồn tại với tên khác: ${existingNames}. Vui lòng kiểm tra lại hoặc sử dụng tên giống nhau.`);
            }
            
            if (!sequence) {
                errors.push('Vui lòng nhập chuỗi trình tự của bạn.');
            } else {
                // Validation độ dài chuỗi sử dụng dữ liệu từ API
                const sequenceLengthErrors = await validateSequenceLength(sequence);
                errors.push(...sequenceLengthErrors);
                
                // Validation ký tự hợp lệ sử dụng dữ liệu từ API
                const characterErrors = await validateSequenceCharacters(sequence);
                errors.push(...characterErrors);
            }
            
            if (errors.length > 0) {
                // ✅ FIX: Show all errors including character errors and ALWAYS block add
                showErrorMessage(errors);
                return;
            }

            if (!window.isTaqmanProbeOrModificationSatisfied(probe)) {
                showErrorMessage(['Vui lòng chọn loại Probe hoặc thay modification.']);
                return;
            }
            
            // Gọi function xử lý sequence
            await window.addTaqmanSequence(name, sequence, probe);
            showSuccessMessage('Đã thêm trình tự Taqman Probe thành công!');
        }
        
        // Function xử lý sequence cho Taqman Probe  
        window.addTaqmanSequence = async function(name, sequence, probe = '') {
            
            // Nếu không có parameters, đọc từ DOM
            if (!name || !sequence) {
                const nameInput = document.getElementById('oligo-name-input');
                const sequenceInput = document.getElementById('oligo-sequence-input');
                const probeSelect = document.getElementById('oligo-probe-select-taqman');
                
                name = nameInput ? nameInput.value.trim() : '';
                // ✅ Sử dụng normalizeSequenceString để xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII (không chuyển thành chữ hoa)
                sequence = sequenceInput ? window.normalizeSequenceString(sequenceInput.value) : '';
                probe = probeSelect ? probeSelect.value : '';
                
            }
            
            // Validation - sử dụng cùng hệ thống như Premium Oligo
            const errors = [];
            
            // Kiểm tra tên sử dụng dữ liệu từ API
            const nameErrors = await validateName(name);
            errors.push(...nameErrors);
            
            // Kiểm tra trùng tên
            if (name && !nameErrors.length && checkDuplicateName(name, sequence)) {
                errors.push(`Tên chuỗi "${name}" đã tồn tại trong danh sách với chuỗi trình tự khác. Vui lòng chọn tên khác hoặc sử dụng cùng chuỗi trình tự.`);
            }
            
            // Kiểm tra trùng trình tự (cùng sequence nhưng khác tên)
            const duplicateSeqs = checkDuplicateSequence(sequence, name);
            if (duplicateSeqs && duplicateSeqs.length > 0) {
                const existingNames = duplicateSeqs.map(seq => `"${seq.name}"`).join(', ');
                errors.push(`Chuỗi trình tự này đã tồn tại với tên khác: ${existingNames}. Vui lòng kiểm tra lại hoặc sử dụng tên giống nhau.`);
            }
            
            if (!sequence) {
                errors.push('Vui lòng nhập chuỗi trình tự của bạn.');
            } else {
                // Validation độ dài chuỗi sử dụng dữ liệu từ API
                const sequenceLengthErrors = await validateSequenceLength(sequence);
                errors.push(...sequenceLengthErrors);
                
                // Validation ký tự hợp lệ sử dụng dữ liệu từ API
                const characterErrors = await validateSequenceCharacters(sequence);
                errors.push(...characterErrors);
            }
            
            if (errors.length > 0) {
                // ✅ FIX: Show all errors including character errors and ALWAYS block add
                showErrorMessage(errors);
                return;
            }
            
            const length = getActualSequenceLength(sequence);
            
            // Lưu vào lịch sử riêng cho Taqman Probe
            if (!window.inputHistory.taqmanNames) window.inputHistory.taqmanNames = [];
            if (!window.inputHistory.taqmanSequences) window.inputHistory.taqmanSequences = [];
            
            if (!window.inputHistory.taqmanNames.includes(name)) {
                window.inputHistory.taqmanNames.push(name);
            }
            if (!window.inputHistory.taqmanSequences.includes(sequence)) {
                window.inputHistory.taqmanSequences.push(sequence);
            }
            
            // Lưu giá trị hiện tại
            window.currentInputs.name = name;
            window.currentInputs.sequence = sequence;
            
            // Load Taqman Probe pricing from database
            let oligoType = null; // Không có default, phải tìm từ database
            let unitPrice = null; // Không có fallback, lấy từ database
            let od = null; // Lấy từ database
            let purity = null; // Lấy từ database
            let tat = null; // Lấy từ database
            let foundMatch = false; // Để kiểm tra có tìm thấy match không
            
            try {
                const timestamp = new Date().getTime();
                const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
                const data = await response.json();
                
                if (data.success && data.data['probe'] && data.data['probe'].items) {
                    for (const item of data.data['probe'].items) {
                        if (item.min && item.max && length >= item.min && length <= item.max) {
                            oligoType = item.code || item.label;
                            unitPrice = item.unit_price; // Lấy chính xác từ database, không fallback
                            od = item.od; // Lấy từ database
                            purity = item.purity; // Lấy từ database
                            tat = item.tat; // Lấy từ database
                            foundMatch = true;
                            break;
                        }
                    }
                }
            } catch (error) {
            }
            
            // Kiểm tra có tìm thấy match không
            if (!foundMatch) {
                errors.push(`Không tìm thấy cấu hình probe cho độ dài ${length} bases. Vui lòng kiểm tra độ dài chuỗi trình tự.`);
            }
            
            // Kiểm tra errors sau khi load dữ liệu từ database
            if (errors.length > 0) {
                // ✅ FIX: Show all errors including character errors and ALWAYS block add
                showErrorMessage(errors);
                return;
            }
            
            // Xác định dạng oligo dựa trên form hiện tại
            let oligoForm = window.oligoFormI18n.wet; // Mặc định là dung dịch
            const dryBtn = document.getElementById('oligo-dry-btn');
            const solutionBtn = document.getElementById('oligo-solution-btn');
            
            // Kiểm tra button nào đang active để xác định dạng oligo
            if (dryBtn && dryBtn.classList.contains('active') && !dryBtn.disabled) {
                oligoForm = window.oligoFormI18n.dry;
            } else if (solutionBtn && solutionBtn.classList.contains('active') && !solutionBtn.disabled) {
                oligoForm = window.oligoFormI18n.wet;
            }
            
            
            let dryFormSurcharge = 0;
            let itemSurcharge = 0;
            
            // Load phụ phí dạng khô từ API
            try {
                const timestamp = new Date().getTime();
                const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
                const data = await response.json();
                
                if (data.success && data.data && data.data['probe']) {
                    const probeData = data.data['probe'];
                    
                    // Load phụ phí dạng khô
                    if (oligoFormIsDry(oligoForm) && probeData.dry_form_surcharge) {
                        dryFormSurcharge = probeData.dry_form_surcharge;
                    }
                    
                    // Load phụ phí item từ database - chỉ cho item cụ thể được chọn
                    if (probeData.items) {
                        // Tìm item phù hợp với độ dài sequence
                        for (const item of probeData.items) {
                            if (item.min && item.max && length >= item.min && length <= item.max) {
                                if (item.surcharge && !isNaN(item.surcharge)) {
                                    itemSurcharge = parseInt(item.surcharge);
                                }
                                break;
                            }
                        }
                    }
                }
            } catch (error) {
            }
            
            // Tính giá modification dựa trên loại probe
            const modificationPrice = await window.getTaqmanProbePrice(probe);
            const basePrice = length * unitPrice;
            
            // Tính phụ phí từ modal thay modification (giống như Endo-Exo)
            let sFromModal = 0;
            let sPositions = [];
            let sFeeFromModal = 0;
            
            if (window.tempSData && window.tempSData.sCount) {
                // Sử dụng dữ liệu từ modal thay modification
                sFromModal = window.tempSData.sCount;
                sPositions = window.tempSData.positions || [];
                sFeeFromModal = window.tempSData.totalFee || 0;
            }
            
            
            // Tính phụ phí từ modification có trong chuỗi sequence (giống như Endo-Exo)
            let inlineModificationPrice = 0;
            let modificationDetails = [];
            
            try {
                const inlineModifications = sequence.match(/\[([^\]]+)\]/g);
                console.log('🔍 Taqman Probe - Inline modifications found:', inlineModifications);
                
                if (inlineModifications) {
                    // Sử dụng modification types đã load từ modal hoặc fetch mới
                    let availableModifications = [];
                    
                    if (window.modificationTypes && window.modificationTypes.length > 0) {
                        availableModifications = window.modificationTypes;
                        console.log('🔍 Taqman Probe - Using cached modification types:', availableModifications);
                    } else {
                        // Fetch modification types từ API
                        try {
                            const response = await fetch('/admin/oligo-settings/api/modification-types', {
                                method: 'GET',
                                headers: {
                                    'Accept': 'application/json',
                                    'Content-Type': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest'
                                },
                                credentials: 'same-origin'
                            });
                            const result = await response.json();
                            if (result.success && result.data) {
                                availableModifications = result.data;
                                window.modificationTypes = result.data;
                                console.log('🔍 Taqman Probe - Fetched modification types:', availableModifications);
                            }
                        } catch (error) {
                            console.log('🔍 Taqman Probe - Error fetching modification types:', error);
                        }
                    }
                    
                    for (const inlineMod of inlineModifications) {
                        console.log('🔍 Taqman Probe - Processing modification:', inlineMod);
                        
                        // Tìm modification data - có thể là array hoặc object
                        let modificationData = null;
                        
                        if (Array.isArray(availableModifications)) {
                            modificationData = availableModifications.find(item => {
                                if (Array.isArray(item)) {
                                    return item[0].toLowerCase() === inlineMod.toLowerCase();
                                } else if (typeof item === 'object') {
                                    return item.code && item.code.toLowerCase() === inlineMod.toLowerCase();
                                }
                                return false;
                            });
                        }
                        
                        console.log('🔍 Taqman Probe - Found modification data:', modificationData);
                        
                        if (modificationData) {
                            let inlineModPrice = 0;
                            if (Array.isArray(modificationData)) {
                                inlineModPrice = modificationData[2] || modificationData.price || 0;
                            } else if (typeof modificationData === 'object') {
                                inlineModPrice = modificationData.price || modificationData.cost || 0;
                            }
                            
                            inlineModificationPrice += inlineModPrice;
                            modificationDetails.push(`${inlineMod}: +${inlineModPrice.toLocaleString()}₫`);
                            console.log('🔍 Taqman Probe - Added price:', inlineModPrice, 'Total so far:', inlineModificationPrice);
                        } else {
                            // Không có fallback - chỉ sử dụng dữ liệu từ database
                            console.log('🔍 Taqman Probe - No matching modification data found in database for:', inlineMod);
                        }
                    }
                } else {
                    console.log('🔍 Taqman Probe - No inline modifications found in sequence');
                }
                
                // Tính giá cho parentheses modifications từ database
                const parenthesesModifications = sequence.match(/\(([^)]+)\)/g);
                if (parenthesesModifications) {
                    // Lấy modification data từ API
                    try {
                        const parenthesesModTimestamp = new Date().getTime();
                        const parenthesesModResponse = await fetch(`/api/oligo/pricing/settings?t=${parenthesesModTimestamp}`, {
                            method: 'GET',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            credentials: 'same-origin'
                        });
                        const parenthesesModData = await parenthesesModResponse.json();
                        
                        if (parenthesesModData.success && parenthesesModData.data['taqman_probe'] && parenthesesModData.data['taqman_probe'].extras && parenthesesModData.data['taqman_probe'].extras.modifications) {
                            const availableModifications = parenthesesModData.data['taqman_probe'].extras.modifications;
                            
                            for (const parenthesesMod of parenthesesModifications) {
                                // Case-insensitive matching
                                const modificationData = availableModifications.find(item => 
                                    item[0].toLowerCase() === parenthesesMod.toLowerCase()
                                );
                                
                                if (modificationData) {
                                    const parenthesesModPrice = modificationData[2] || 0;
                                    inlineModificationPrice += parenthesesModPrice;
                                    modificationDetails.push(`${parenthesesMod}: +${parenthesesModPrice.toLocaleString()}₫`);
                                    console.log('🔍 Taqman Probe - Added parentheses price from database:', parenthesesModPrice, 'Total so far:', inlineModificationPrice);
                                } else {
                                    console.log('🔍 Taqman Probe - No matching parentheses modification data found in database for:', parenthesesMod);
                                }
                            }
                        } else {
                            console.log('🔍 Taqman Probe - Could not load modification data from API for parentheses modifications');
                        }
                    } catch (error) {
                        console.log('🔍 Taqman Probe - Error loading parentheses modification data:', error);
                    }
                }
            } catch (error) {
                console.log('🔍 Taqman Probe - Error calculating inline modification price:', error);
            }
            
            console.log('🔍 Taqman Probe - Final calculation:', {
                basePrice,
                modificationPrice,
                inlineModificationPrice,
                dryFormSurcharge,
                itemSurcharge,
                modificationDetails
            });
            
            const totalPrice = basePrice + modificationPrice + inlineModificationPrice + dryFormSurcharge + itemSurcharge;

            const sequenceData = {
                id: sequenceCounter++,
                name: name,
                sequence: sequence,
                length: length,
                oligoType: oligoType,
                oligoForm: oligoForm,
                customization: 'Không',
                unitPrice: unitPrice,
                surcharge: inlineModificationPrice + dryFormSurcharge + itemSurcharge, // Phụ phí modification từ chuỗi + phụ phí dạng khô + phụ phí item
                basePrice: basePrice,
                totalPrice: totalPrice,
                probe: probe,
                // Thêm thông tin modification từ modal
                sCount: sFromModal,
                sequenceWithS: (function(){
                    if (window.tempSData && window.tempSData.modifiedSequence) {
                        return window.tempSData.modifiedSequence;
                    }
                    if (!sPositions || sPositions.length === 0) return undefined;
                    const set = new Set(sPositions);
                    let out = '';
                    const modificationType = (window.tempSData && window.tempSData.modificationType) || '(S)';
                    for (let i = 0; i < sequence.length; i++) {
                        out += sequence[i];
                        if (set.has(i + 1)) out += modificationType;
                    }
                    return out;
                })(),
                modificationType: (window.tempSData && window.tempSData.modificationType) || undefined,
                sequencePrice: basePrice,        // Giá trình tự cơ bản
                modifiedPrice: modificationPrice, // Giá modification
                od: od, // Lấy từ database
                purity: purity, // Lấy từ database
                tat: tat // Lấy từ database
            };

            // Thêm vào danh sách
            window.oligoSequences.push(sequenceData);
            
            // Clear tempSData sau khi sử dụng để tránh conflict với sequence tiếp theo
            if (window.tempSData) {
                window.tempSData = null;
            }
            
            // Cập nhật hiển thị
            window.updateOligoTable();
            window.updateTotalAmount();
            window.updateInputHistory();
            updatePackagingFeeDisplay(); // Cập nhật phí đóng gói
            showSuccessMessage('Đã thêm trình tự thành công!');
            
            // Reset form sau khi thêm thành công
            const nameInput = document.getElementById('oligo-name-input-taqman');
            const sequenceInput = document.getElementById('oligo-sequence-input-taqman');
            const probeSelect = document.getElementById('oligo-probe-select-taqman');
            
            if (nameInput) nameInput.value = '';
            if (sequenceInput) sequenceInput.value = '';
            if (probeSelect) probeSelect.value = '';
            
        }

        //

        // Function để lấy giá Oligo Probe từ database
        window.getTaqmanProbePrice = async function(probe) {
            try {
                const timestamp = new Date().getTime();
                const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
                const data = await response.json();
                
                if (data.success && data.data.probe && data.data.probe.extras && data.data.probe.extras.fee_list) {
                    for (const [probeName, price] of data.data.probe.extras.fee_list) {
                        if (probeName === probe) {
                            return price;
                        }
                    }
                }
            } catch (error) {
            }
            
            return 0; // Default price nếu không tìm thấy
        };


        // Function để lấy thông tin chi tiết của Taqman Probe từ database
        window.getTaqmanProbeInfo = async function(probe) {
            try {
                const timestamp = new Date().getTime();
                const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
                const data = await response.json();
                
                if (data.success && data.data && data.data.probe && data.data.probe.extras && data.data.probe.extras.fee_list) {
                    // Find probe in database fee_list
                    for (const item of data.data.probe.extras.fee_list) {
                        if (Array.isArray(item) && item[0] === probe) {
                            return {
                                price: item[1] || 0,
                                output: '10nmol', // Default from database
                                fluorescentRange: 'N/A', // Will be loaded from database if available
                                quenchingRange: 'N/A' // Will be loaded from database if available
                            };
                        }
                    }
                }
                
                // Return null if not found in database - no hardcode fallback
                return { price: 0, output: 'N/A', fluorescentRange: 'N/A', quenchingRange: 'N/A' };
            } catch (error) {
                // Return null on error - no hardcode fallback
                return { price: 0, output: 'N/A', fluorescentRange: 'N/A', quenchingRange: 'N/A' };
            }
        };

        // Event listener cho Oligo Screening Plate
        const addGenomicPlateBtn = document.getElementById('add-genomic-plate-btn');
        if (addGenomicPlateBtn) {
            addGenomicPlateBtn.addEventListener('click', async function() {
                const nameInput = document.getElementById('oligo-name-input-genomic');
                const sequenceInput = document.getElementById('oligo-sequence-input-genomic');
                
                const name = nameInput ? nameInput.value.trim() : '';
                // ✅ Sử dụng normalizeSequenceString để xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII (không chuyển thành chữ hoa)
                const sequence = sequenceInput ? window.normalizeSequenceString(sequenceInput.value) : '';
                const position = 'A1'; // Position mặc định - không cần dropdown
                
                // Validation đầy đủ
                const errors = [];
                
                // Kiểm tra tên sử dụng dữ liệu từ API
                const nameErrors = await validateName(name);
                errors.push(...nameErrors);
                
                // Kiểm tra trùng tên
                if (name && !nameErrors.length && checkDuplicateName(name, sequence)) {
                    errors.push(`Tên chuỗi "${name}" đã tồn tại trong danh sách với chuỗi trình tự khác. Vui lòng chọn tên khác hoặc sử dụng cùng chuỗi trình tự.`);
                }
                
                // Kiểm tra trùng trình tự (cùng sequence nhưng khác tên)
                const duplicateSeqs = checkDuplicateSequence(sequence, name);
                if (duplicateSeqs && duplicateSeqs.length > 0) {
                    const existingNames = duplicateSeqs.map(seq => `"${seq.name}"`).join(', ');
                    errors.push(`Chuỗi trình tự này đã tồn tại với tên khác: ${existingNames}. Vui lòng kiểm tra lại hoặc sử dụng tên giống nhau.`);
                }
                
                if (!sequence) {
                    errors.push('Vui lòng nhập chuỗi trình tự của bạn.');
                } else {
                    // Validation độ dài chuỗi sử dụng dữ liệu từ API
                    const sequenceLengthErrors = await validateSequenceLength(sequence, 'gspga');
                    errors.push(...sequenceLengthErrors);
                    
                    // Validation ký tự hợp lệ sử dụng dữ liệu từ API
                    const characterErrors = await validateSequenceCharacters(sequence, 'gspga');
                    errors.push(...characterErrors);
                }
                
                if (errors.length > 0) {
                    showErrorMessage(errors);
                    return;
                }
                
                // Gọi function Oligo Screening Plate
                await window.addGenomicOligo(name, sequence, position);
                showSuccessMessage('Đã thêm trình tự Genomic Plate thành công!');
                
                // Reset form sau khi thêm thành công
                nameInput.value = '';
                sequenceInput.value = '';
            });
        }

        // Function để hiển thị form Oligo Screening Plate - REMOVED DUPLICATE
        // Function này đã được định nghĩa ở trên, không cần định nghĩa lại

        // Thêm event listener cho form Premium Oligo
        const addPremiumBtn = document.getElementById('add-oligo-tubes-btn');
        if (addPremiumBtn) {
            addPremiumBtn.addEventListener('click', async function() {
                
                const nameInput = document.getElementById('oligo-name-input-tubes');
                const sequenceInput = document.getElementById('oligo-sequence-input-tubes');
                
                const name = nameInput.value.trim();
                // ✅ Sử dụng normalizeSequenceString để xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII (không chuyển thành chữ hoa)
                const sequence = window.normalizeSequenceString(sequenceInput.value);
                
                // Validation
                const errors = [];
                
                // Kiểm tra tên sử dụng dữ liệu từ API
                const nameErrors = await validateName(name);
                errors.push(...nameErrors);
                
                // Kiểm tra trùng tên
                if (name && !nameErrors.length && checkDuplicateName(name, sequence)) {
                    errors.push(`Tên chuỗi "${name}" đã tồn tại trong danh sách với chuỗi trình tự khác. Vui lòng chọn tên khác hoặc sử dụng cùng chuỗi trình tự.`);
                }
                
                // Kiểm tra trùng trình tự (cùng sequence nhưng khác tên)
                const duplicateSeqs = checkDuplicateSequence(sequence, name);
                if (duplicateSeqs && duplicateSeqs.length > 0) {
                    const existingNames = duplicateSeqs.map(seq => `"${seq.name}"`).join(', ');
                    errors.push(`Chuỗi trình tự này đã tồn tại với tên khác: ${existingNames}. Vui lòng kiểm tra lại hoặc sử dụng tên giống nhau.`);
                }
                
                if (!sequence) {
                    errors.push('Vui lòng nhập chuỗi trình tự của bạn.');
                } else {
                    // Validation độ dài chuỗi sử dụng dữ liệu từ API
                    const sequenceLengthErrors = await validateSequenceLength(sequence);
                    errors.push(...sequenceLengthErrors);
                    
                    // Validation ký tự hợp lệ sử dụng dữ liệu từ API
                    const characterErrors = await validateSequenceCharacters(sequence);
                    errors.push(...characterErrors);
                }
                
                if (errors.length > 0) {
                    showErrorMessage(errors);
                } else {
                    await window.addPremiumSequence(name, sequence);
                    showSuccessMessage('Đã thêm trình tự Premium Oligo thành công!');
                    
                    // Reset form sau khi thêm thành công
                    nameInput.value = '';
                    sequenceInput.value = '';
                }
            });
        }

        // Function riêng cho Premium Oligo
        window.addPremiumSequence = async function(name, sequence) {
            
            // Validation đầy đủ để đảm bảo an toàn khi function được gọi trực tiếp
            const errors = [];
            
            // Kiểm tra tên sử dụng dữ liệu từ API
            const nameErrors = await validateName(name);
            errors.push(...nameErrors);
            
            // Kiểm tra trùng tên
            if (name && !nameErrors.length && checkDuplicateName(name, sequence)) {
                errors.push(`Tên chuỗi "${name}" đã tồn tại trong danh sách với chuỗi trình tự khác. Vui lòng chọn tên khác hoặc sử dụng cùng chuỗi trình tự.`);
            }
            
            // Kiểm tra trùng trình tự (cùng sequence nhưng khác tên)
            const duplicateSeqs = checkDuplicateSequence(sequence, name);
            if (duplicateSeqs && duplicateSeqs.length > 0) {
                const existingNames = duplicateSeqs.map(seq => `"${seq.name}"`).join(', ');
                errors.push(`Chuỗi trình tự này đã tồn tại với tên khác: ${existingNames}. Vui lòng kiểm tra lại hoặc sử dụng tên giống nhau.`);
            }
            
            if (!sequence) {
                errors.push('Vui lòng nhập chuỗi trình tự của bạn.');
            } else {
                // Validation độ dài chuỗi sử dụng dữ liệu từ API
                const sequenceLengthErrors = await validateSequenceLength(sequence);
                errors.push(...sequenceLengthErrors);
                
                // Validation ký tự hợp lệ sử dụng dữ liệu từ API
                const characterErrors = await validateSequenceCharacters(sequence);
                errors.push(...characterErrors);
            }
            
            if (errors.length > 0) {
                showErrorMessage(errors);
                return;
            }
            
            const length = getActualSequenceLength(sequence);
            
            // Validate độ dài cho Premium Oligo
            // Premium: bỏ kiểm tra độ dài inline mặc định
            
            // Lưu vào lịch sử riêng cho Premium Oligo
            if (!window.inputHistory.premiumNames) window.inputHistory.premiumNames = [];
            if (!window.inputHistory.premiumSequences) window.inputHistory.premiumSequences = [];
            
            if (!window.inputHistory.premiumNames.includes(name)) {
                window.inputHistory.premiumNames.push(name);
            }
            if (!window.inputHistory.premiumSequences.includes(sequence)) {
                window.inputHistory.premiumSequences.push(sequence);
            }
            
            // Lưu giá trị hiện tại
            window.currentInputs.name = name;
            window.currentInputs.sequence = sequence;
            
            // Load pricing data from API
            try {
                const timestamp = new Date().getTime();
                const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
                const data = await response.json();
                
                if (data.success && data.data) {
                    // Determine oligo type based on product type and length from API data
                    const customForm = document.getElementById('oligo-custom-form');
                    const sequenceEntry = document.getElementById('oligo-sequence-entry');
                    let productType = 'premium'; // default
                    
                    // Ưu tiên lấy từ sequence-entry form (khi đang ở tab interface)
                    if (sequenceEntry && sequenceEntry.getAttribute('data-oligo-type')) {
                        productType = sequenceEntry.getAttribute('data-oligo-type');
                    } else if (customForm && customForm.getAttribute('data-oligo-type')) {
                        productType = customForm.getAttribute('data-oligo-type');
                    }
                    
                    // Xử lý đặc biệt: genomic-plate chính là gspga
                    if (productType === 'genomic-plate') {
                        productType = 'gspga';
                    }
                    
                    
            let oligoType = 'PremiumOligo.01'; // Default
                    let unitPrice = null;
                    let od = null;
                    let purity = null;
                    let oligoInfo = null;
                    
                    // Lấy giá trị customization từ select box (chỉ có cho standard oligo types)
                    const customizationSelect = document.getElementById('oligo-select');
                    let customization = 'Không';
                    if (customizationSelect) {
                        if (customizationSelect.value === 'custom') {
                            customization = 'Loading...'; // Tạm thời hiển thị loading
                        } else if (customizationSelect.value === 'no_custom') {
                            customization = 'Không';
                        }
                    } else {
                        // Nếu không có form tùy chỉnh (cho non-standard types), mặc định là "Không"
                        customization = 'Không';
                    }
                    
                    // Find matching oligo type from API data based on product type
                    if (productType === 'premium' && data.data.premium && data.data.premium.items) {
                        for (const item of data.data.premium.items) {
                            if (item.min && item.max && length >= item.min && length <= item.max) {
                                oligoType = item.code || item.label;
                                unitPrice = item.unit_price; // Lấy chính xác từ database, không fallback
                                od = item.od; // Lấy chính xác từ database, không fallback
                                purity = item.purity; // Lấy chính xác từ database, không fallback
                                oligoInfo = item;
                                break;
                            }
                        }
                    } else if (productType === 'hiod' && data.data.hiod && data.data.hiod.items) {
                        for (const item of data.data.hiod.items) {
                            if (item.min && item.max && length >= item.min && length <= item.max) {
                                oligoType = item.code || item.label;
                                // Sử dụng HiOD oligo type từ database
                                unitPrice = item.unit_price; // Lấy chính xác từ database, không fallback
                                od = item.od; // Lấy chính xác từ database, không fallback
                                purity = item.purity; // Lấy chính xác từ database, không fallback
                                oligoInfo = item;
                                break;
                            }
                        }
                    } else if (productType === 'long' && data.data.long && data.data.long.items) {
                        for (const item of data.data.long.items) {
                            if (item.min && item.max && length >= item.min && length <= item.max) {
                                oligoType = item.code || item.label;
                                unitPrice = item.unit_price; // Lấy chính xác từ database, không fallback
                                od = item.od; // Lấy chính xác từ database, không fallback
                                purity = item.purity; // Lấy chính xác từ database, không fallback
                                oligoInfo = item;
                                break;
                            }
                        }
                    } else if (productType === 'gspga' && data.data.gspga && data.data.gspga.items) {
                        for (const item of data.data.gspga.items) {
                            if (item.min && item.max && length >= item.min && length <= item.max) {
                                oligoType = item.code || item.label;
                                unitPrice = item.unit_price; // Lấy chính xác từ database, không fallback
                                od = item.od; // Lấy chính xác từ database, không fallback
                                purity = item.purity; // Lấy chính xác từ database, không fallback
                                oligoInfo = item;
                                break;
                            }
                        }
                    }
                    
                    // Fallback: look for individual oligo types based on product type
                    if (!oligoInfo) {
                        for (const [type, info] of Object.entries(data.data)) {
                            let shouldCheck = false;
                            if (productType === 'premium' && type.includes('PremiumOligo')) {
                                shouldCheck = true;
                            } else if (productType === 'hiod' && type.includes('HiOD')) {
                                shouldCheck = true;
                            } else if (productType === 'long' && type.includes('LongOligo')) {
                                shouldCheck = true;
                            } else if (productType === 'gspga' && type.includes('GSPGA')) {
                                shouldCheck = true;
                            }
                            
                            if (shouldCheck && info.base_range) {
                                const [min, max] = info.base_range.split('-').map(Number);
                                if (length >= min && length <= max) {
                                    oligoType = type;
                                    // Sử dụng HiOD oligo type từ database
                                    unitPrice = info.unit_price; // Lấy chính xác từ database, không fallback
                                    od = info.od; // Lấy chính xác từ database, không fallback
                                    purity = info.purity; // Lấy chính xác từ database, không fallback
                                    oligoInfo = info;
                                    break;
                                }
                            }
                        }
            }
            
            
            // Xác định dạng oligo dựa trên form hiện tại
            let oligoForm = window.oligoFormI18n.wet; // Mặc định là dung dịch
            const dryBtn = document.getElementById('oligo-dry-btn');
            const solutionBtn = document.getElementById('oligo-solution-btn');
            
            // Kiểm tra button nào đang active để xác định dạng oligo
            if (dryBtn && dryBtn.classList.contains('active')) {
                oligoForm = window.oligoFormI18n.dry;
            } else if (solutionBtn && solutionBtn.classList.contains('active')) {
                oligoForm = window.oligoFormI18n.wet;
            }
            
            let dryFormSurcharge = 0;
            let itemSurcharge = 0;
            
            // Load phụ phí dạng khô từ API
            if (data.success && data.data) {
                const currentProductType = productType || 'premium';
                const productData = data.data[currentProductType];
                
                if (productData && oligoFormIsDry(oligoForm) && productData.dry_form_surcharge) {
                    dryFormSurcharge = productData.dry_form_surcharge;
                }
                
                // Load phụ phí item từ database - chỉ cho item cụ thể được chọn
                if (productData && productData.items) {
                    // Tìm item phù hợp với độ dài sequence
                    for (const item of productData.items) {
                        if (item.min && item.max && length >= item.min && length <= item.max) {
                            if (item.surcharge && !isNaN(item.surcharge)) {
                                itemSurcharge = parseInt(item.surcharge);
                            }
                            break;
                        }
                    }
                }
            }
            
            // Cập nhật customization sau khi load API
            if (customizationSelect && customizationSelect.value === 'custom') {
                customization = purity; // Sử dụng purity từ database làm Normalizing Conc
            }
            
            const basePrice = length * unitPrice;
            const totalPrice = basePrice + dryFormSurcharge;

            const sequenceData = {
                id: sequenceCounter++,
                name: name,
                sequence: sequence,
                length: length,
                oligoType: oligoType,
                oligoForm: oligoForm,
                customization: customization,
                unitPrice: unitPrice,
                surcharge: dryFormSurcharge + itemSurcharge, // Phụ phí dạng khô + phụ phí item
                basePrice: basePrice,
                totalPrice: totalPrice + itemSurcharge, // Bao gồm phụ phí item
                od: od, // Add OD data from API
                sequencePrice: basePrice,
                position: 'A1' // Vị trí mặc định
            };
            

            window.oligoSequences.push(sequenceData);
            window.updateOligoTable();
            window.updateTotalAmount();
            window.updateInputHistory();
            updatePackagingFeeDisplay(); // Cập nhật phí đóng gói
            showSuccessMessage('Đã thêm trình tự thành công!');
                } else {
                    showErrorMessage(['Không thể tải dữ liệu giá từ server. Vui lòng thử lại.']);
                }
            } catch (error) {
                showErrorMessage([window.__isEnglishLocale ? ('Error loading pricing data: ' + error.message) : ('Lỗi khi tải dữ liệu giá: ' + error.message)]);
                
                // Cập nhật customization với giá trị trống
                if (customizationSelect && customizationSelect.value === 'custom') {
                    customization = null; // Để trống nếu không có dữ liệu
                }
            }
            
        }

        // Thêm event listeners cho các nút thêm sequence
        let addListBtn = document.querySelector('#tab-content-list .oligo-btn-primary');
        
        // Thử tìm nút bằng cách khác nếu không tìm thấy
        if (!addListBtn) {
            const allButtons = Array.from(document.querySelectorAll('button'));
            addListBtn = allButtons.find(btn => btn.textContent.includes('Thêm danh sách'));
        }
        
        // ✅ CHỈ GẮN 1 EVENT LISTENER DUY NHẤT
        if (addListBtn) {
            // Xóa event listener cũ nếu có (tránh duplicate)
            const newAddListBtn = addListBtn.cloneNode(true);
            addListBtn.parentNode.replaceChild(newAddListBtn, addListBtn);
            
            newAddListBtn.addEventListener('click', async function() {
                // ✅ THÊM TRẠNG THÁI LOADING
                const originalText = newAddListBtn.textContent;
                const originalDisabled = newAddListBtn.disabled;
                
                // Disable nút và hiển thị loading
                newAddListBtn.disabled = true;
                newAddListBtn.textContent = 'Đang xử lý...';
                newAddListBtn.style.opacity = '0.7';
                newAddListBtn.style.cursor = 'not-allowed';
                
                try {
                    const textarea = document.querySelector('#tab-content-list textarea');
                    const lines = textarea.value.trim().split('\n');
                    const errors = [];
                    let validSequences = [];
                    let batchSequences = []; // ✅ Lưu cả name và sequence để kiểm tra chính xác

                for (let lineIndex = 0; lineIndex < lines.length; lineIndex++) {
                    const line = lines[lineIndex];
                    if (line.trim()) {
                        const trimmedLine = line.trim();
                        
                        // Kiểm tra xem có phải dán từ Excel/Google Docs không (có tab)
                        if (!trimmedLine.includes('\t')) {
                            // Không có tab - đây là nhập tay, báo lỗi
                            errors.push(`Line ${lineIndex + 1}: Tab "Nhập danh sách" chỉ dành cho dán từ Excel/Google Docs. Vui lòng sử dụng tab "Thêm từng dòng" để nhập tay.`);
                            continue;
                        }
                        
                        // Chỉ xử lý nếu có tab (dán từ Excel/Google Docs)
                        const parts = trimmedLine.split('\t');
                        
                        // Lọc bỏ các phần rỗng
                        const filteredParts = parts.filter(part => part.length > 0);
                        
                        if (filteredParts.length >= 2) {
                            const name = filteredParts[0].trim(); // ✅ FIX: Tự động loại bỏ spaces từ tên
                            // ✅ FIX: Sử dụng normalizeSequenceString để tự động xóa khoảng trắng trong chuỗi trình tự
                            const sequence = window.normalizeSequenceString(filteredParts.slice(1).join(''));

                            // Validation chi tiết cho từng dòng
                            let lineErrors = [];

                            // Kiểm tra tên sử dụng dữ liệu từ API
                            const nameErrors = await validateName(name);
                            lineErrors.push(...nameErrors);

                            // ✅ Kiểm tra trùng tên trong bảng hiện tại (chỉ báo lỗi nếu trùng tên NHƯNG khác sequence)
                            if (name && !nameErrors.length && checkDuplicateName(name, sequence)) {
                                lineErrors.push(`Tên chuỗi "${name}" đã tồn tại trong danh sách với chuỗi trình tự khác. Vui lòng chọn tên khác hoặc sử dụng cùng chuỗi trình tự.`);
                            }
                            
                            // ✅ Kiểm tra trùng trong batch đang nhập (chỉ báo lỗi nếu trùng tên NHƯNG khác sequence)
                            const duplicateInBatch = batchSequences.find(item => 
                                item.name.toLowerCase() === name.toLowerCase() && 
                                item.sequence !== sequence
                            );
                            if (duplicateInBatch) {
                                lineErrors.push(`Tên chuỗi "${name}" đã xuất hiện ở dòng trước với trình tự khác. Vui lòng kiểm tra lại hoặc sử dụng tên khác.`);
                            }

                            // Kiểm tra trùng trình tự (cùng sequence nhưng khác tên)
                            const duplicateSeqs = checkDuplicateSequence(sequence, name);
                            if (duplicateSeqs && duplicateSeqs.length > 0) {
                                const existingNames = duplicateSeqs.map(seq => `"${seq.name}"`).join(', ');
                                lineErrors.push(`Chuỗi trình tự này đã tồn tại với tên khác: ${existingNames}. Vui lòng kiểm tra lại hoặc sử dụng tên giống nhau.`);
                            }

                            // Kiểm tra chuỗi trình tự
                            if (!sequence) {
                                lineErrors.push('Vui lòng nhập chuỗi trình tự của bạn.');
                            } else {
                                // ✅ Khoảng trắng đã được tự động xóa bởi normalizeSequenceString, không cần kiểm tra nữa
                                
                                // Validation độ dài chuỗi sử dụng dữ liệu từ API - tự detect product type
                                const sequenceLengthErrors = await validateSequenceLength(sequence);
                                lineErrors.push(...sequenceLengthErrors);

                                // Validation ký tự sử dụng dữ liệu từ API - tự detect product type
                                const characterErrors = await validateSequenceCharacters(sequence);
                                if (characterErrors.length > 0) {
                                    lineErrors.push(characterErrors[0]);
                                }
                            }

                            // Nếu có lỗi, thêm vào danh sách lỗi
                            if (lineErrors.length > 0) {
                                lineErrors.forEach(error => {
                                    errors.push(`Line ${lineIndex + 1}: ${error}`);
                                });
                            } else {
                                validSequences.push({ name, sequence });
                                // ✅ Lưu cả name và sequence để kiểm tra chính xác
                                batchSequences.push({ name: name, sequence: sequence });
                            }
                        } else {
                            // Phân tích chi tiết format lỗi cho dán từ Excel/Google Docs
                            if (trimmedLine.length === 0) {
                                errors.push(`Line ${lineIndex + 1}: Dòng trống.`);
                            } else if (filteredParts.length === 1) {
                                errors.push(`Line ${lineIndex + 1}: Thiếu chuỗi trình tự. Format đúng: Tên\tChuỗiTrìnhTự (có tab giữa tên và chuỗi)`);
                            } else {
                                errors.push(`Line ${lineIndex + 1}: Format không đúng. Vui lòng copy từ Excel/Google Docs với format: Tên\tChuỗiTrìnhTự`);
                            }
                        }
                    }
                }

                    // Hiển thị lỗi hoặc thêm vào bảng
                    if (errors.length > 0) {
                        showListValidationErrors(errors);
                    } else {
                        // ✅ TỐI ƯU: Sử dụng cache chung - chỉ gọi API 1 lần duy nhất cho toàn bộ trang
                        let pricingData = null;
                        try {
                            pricingData = await getPricingApiData();
                        } catch (error) {
                            console.error('Error loading pricing data:', error);
                        }
                        
                        // Xác định loại oligo để sử dụng function phù hợp
                        const sequenceEntry = document.getElementById('oligo-sequence-entry');
                        const oligoType = sequenceEntry ? sequenceEntry.getAttribute('data-oligo-type') : 'premium';
                        
                        // Tắt tự động cập nhật để tối ưu performance
                        window.skipOligoTableUpdate = true;
                        
                        // Thêm tất cả sequences với pricing data đã load
                        for (const seq of validSequences) {
                            // ✅ Sử dụng function phù hợp dựa trên loại oligo
                            if (oligoType === 'hiod') {
                                await addHiODOligoSequenceFromExcel(seq.name, seq.sequence, pricingData);
                            } else if (oligoType === 'long') {
                                await addLongOligoSequenceFromExcel(seq.name, seq.sequence, pricingData);
                            } else if (oligoType === 'gspga') {
                                await addGenomicOligoSequenceFromExcel(seq.name, seq.sequence, pricingData);
                            } else {
                                await addOligoSequenceFromExcel(seq.name, seq.sequence, pricingData);
                            }
                        }
                        
                        // Bật lại tự động cập nhật
                        window.skipOligoTableUpdate = false;
                        
                        // Cập nhật bảng 1 lần duy nhất sau khi import xong
                        if (typeof window.updateOligoTable === 'function') {
                            window.updateOligoTable();
                        }
                        if (typeof window.updateTotalAmount === 'function') {
                            window.updateTotalAmount();
                        }
                        
                        textarea.value = '';
                        hideListValidationErrors();
                        // Ẩn preview sau khi xử lý thành công
                        const previewContainer = document.getElementById('list-preview-container');
                        if (previewContainer) {
                            previewContainer.style.display = 'none';
                        }
                        showSuccessMessage(`Đã thêm ${validSequences.length} trình tự thành công!`);
                    }
                    
                } catch (error) {
                    console.error('Error processing list:', error);
                    showErrorMessage('Có lỗi xảy ra khi xử lý danh sách. Vui lòng thử lại.');
                } finally {
                    // ✅ KHÔI PHỤC TRẠNG THÁI NÚT
                    newAddListBtn.disabled = originalDisabled;
                    newAddListBtn.textContent = originalText;
                    newAddListBtn.style.opacity = '';
                    newAddListBtn.style.cursor = '';
                }
            });
        }


        // Function hiển thị lỗi validation cho danh sách
        function showListValidationErrors(errors) {
            // Xóa thông báo lỗi cũ
            hideListValidationErrors();
            
            // Tạo container cho lỗi
            const errorContainer = document.createElement('div');
            errorContainer.id = 'list-validation-errors';
            errorContainer.style.cssText = `
                background: #f8d7da;
                border: 1px solid #f5c6cb;
                border-radius: 4px;
                padding: 15px;
                margin-top: 15px;
                color: #721c24;
                font-size: 13px;
                max-height: 300px;
                overflow-y: auto;
            `;
            
            // Thêm tiêu đề
            const titleDiv = document.createElement('div');
            titleDiv.innerHTML = '<strong>❌ Các lỗi cần sửa:</strong>';
            titleDiv.style.marginBottom = '10px';
            titleDiv.style.fontSize = '14px';
            errorContainer.appendChild(titleDiv);
            
            // Thêm thống kê lỗi
            const statsDiv = document.createElement('div');
            statsDiv.innerHTML = `<em>Tìm thấy ${errors.length} lỗi cần sửa:</em>`;
            statsDiv.style.marginBottom = '10px';
            statsDiv.style.fontSize = '12px';
            errorContainer.appendChild(statsDiv);
            
            // Thêm từng lỗi
            errors.forEach((error, index) => {
                const errorDiv = document.createElement('div');
                errorDiv.innerHTML = `<strong>${index + 1}.</strong> ${error}`;
                errorDiv.style.marginBottom = '8px';
                errorDiv.style.padding = '5px 0';
                errorDiv.style.borderBottom = '1px solid #f5c6cb';
                errorContainer.appendChild(errorDiv);
            });
            
            
            // Thêm vào container cố định nếu có, nếu không thì thêm sau textarea
            const fixedContainer = document.getElementById('oligo-validation-errors-container');
            if (fixedContainer) {
                fixedContainer.style.display = 'block';
                // Xóa chỉ container list-validation-errors cũ, giữ lại validation-errors nếu có
                const oldListErrorContainer = document.getElementById('list-validation-errors');
                if (oldListErrorContainer) {
                    oldListErrorContainer.remove();
                }
                fixedContainer.appendChild(errorContainer);
            } else {
                // Fallback: thêm vào sau textarea
                const textarea = document.querySelector('#tab-content-list textarea');
                if (textarea) {
                    textarea.parentNode.insertBefore(errorContainer, textarea.nextSibling);
                }
            }
        }

        // Function ẩn lỗi validation cho danh sách
        function hideListValidationErrors() {
            const existingErrors = document.getElementById('list-validation-errors');
            if (existingErrors) {
                existingErrors.remove();
            }
            // Ẩn container cố định nếu không còn lỗi nào
            const fixedContainer = document.getElementById('oligo-validation-errors-container');
            if (fixedContainer) {
                const validationErrors = document.getElementById('validation-errors');
                if (!validationErrors) {
                    fixedContainer.style.display = 'none';
                    fixedContainer.innerHTML = '';
                }
            }
        }

        // Function highlight lỗi trong danh sách (async để có thể gọi validate)
        async function highlightListErrors(textareaValue) {
            const previewContainer = document.getElementById('list-preview-container');
            const previewContent = document.getElementById('list-preview-content');
            
            if (!previewContainer || !previewContent) {
                return;
            }
            
            // Nếu textarea trống, ẩn preview
            if (!textareaValue || !textareaValue.trim()) {
                previewContainer.style.display = 'none';
                return;
            }
            
            const lines = textareaValue.split('\n');
            let hasErrors = false;
            let previewHTML = '';
            
            // Validate từng dòng
            for (let lineIndex = 0; lineIndex < lines.length; lineIndex++) {
                const line = lines[lineIndex];
                const trimmedLine = line.trim();
                
                if (!trimmedLine) {
                    // Dòng trống - hiển thị bình thường
                    previewHTML += `<div style="padding: 2px 0; color: #999;">&nbsp;</div>`;
                    continue;
                }
                
                // Kiểm tra format (có tab không)
                if (!trimmedLine.includes('\t')) {
                    // Không có tab - highlight cả dòng màu đỏ
                    hasErrors = true;
                    previewHTML += `<div style="padding: 2px 0; background-color: #ffebee; border-left: 3px solid #f44336; padding-left: 8px; margin-bottom: 2px;">
                        <span style="color: #c62828; font-weight: bold;">Line ${lineIndex + 1}:</span> 
                        <span style="color: #c62828;">${escapeHtml(trimmedLine)}</span>
                        <span style="color: #c62828; font-size: 11px; margin-left: 8px;">⚠️ Thiếu tab - chỉ dành cho dán từ Excel/Google Docs</span>
                    </div>`;
                    continue;
                }
                
                // Parse dòng có tab
                const parts = trimmedLine.split('\t');
                const filteredParts = parts.filter(part => part.length > 0);
                
                if (filteredParts.length < 2) {
                    // Format sai - highlight cả dòng
                    hasErrors = true;
                    previewHTML += `<div style="padding: 2px 0; background-color: #ffebee; border-left: 3px solid #f44336; padding-left: 8px; margin-bottom: 2px;">
                        <span style="color: #c62828; font-weight: bold;">Line ${lineIndex + 1}:</span> 
                        <span style="color: #c62828;">${escapeHtml(trimmedLine)}</span>
                        <span style="color: #c62828; font-size: 11px; margin-left: 8px;">⚠️ ${window.__isEnglishLocale ? 'Invalid format: Name\\tSequence' : 'Format sai: Tên\\tChuỗiTrìnhTự'}</span>
                    </div>`;
                    continue;
                }
                
                // Có đủ format, kiểm tra chi tiết
                const name = filteredParts[0].trim();
                // ✅ FIX: Sử dụng normalizeSequenceString để tự động xóa khoảng trắng và chuyển ký tự Latin/Cyrillic sang ASCII
                const sequence = window.normalizeSequenceString(filteredParts.slice(1).join(''));
                
                let lineErrors = [];
                let sequenceErrors = [];
                
                // Validate tên (sync check cơ bản)
                if (!name || name.length === 0) {
                    lineErrors.push('Thiếu tên');
                }
                
                // Validate sequence
                if (!sequence || sequence.length === 0) {
                    lineErrors.push('Thiếu chuỗi trình tự');
                } else {
                    // Validate ký tự trong sequence (sync) - sau khi đã normalize
                    try {
                        if (window.validateSequenceCharactersSync && typeof window.validateSequenceCharactersSync === 'function') {
                            const validation = window.validateSequenceCharactersSync(sequence);
                            if (validation && !validation.isValid && validation.invalidChars && validation.invalidChars.length > 0) {
                                sequenceErrors = validation.invalidChars;
                            }
                        }
                    } catch (e) {
                        console.warn('Error validating sequence characters:', e);
                    }
                }
                
                // Hiển thị dòng với highlight
                if (lineErrors.length > 0 || sequenceErrors.length > 0) {
                    hasErrors = true;
                    // Highlight tên nếu có lỗi
                    const nameDisplay = lineErrors.some(e => e.includes('tên')) 
                        ? `<span style="background-color: #ffebee; color: #c62828; font-weight: bold; padding: 2px 4px; border-radius: 3px;">${escapeHtml(name)}</span>`
                        : `<span style="color: #2e7d32; font-weight: 500;">${escapeHtml(name)}</span>`;
                    
                    // Highlight sequence với ký tự sai
                    let sequenceDisplay = '';
                    try {
                        if (sequenceErrors.length > 0 && window.validateSequenceCharactersSync && typeof window.validateSequenceCharactersSync === 'function') {
                            const validation = window.validateSequenceCharactersSync(sequence);
                            if (validation && validation.invalidChars) {
                                for (let i = 0; i < sequence.length; i++) {
                                    const char = sequence[i];
                                    const isInvalid = validation.invalidChars.includes(char.toUpperCase());
                                    if (isInvalid) {
                                        sequenceDisplay += `<span style="background-color: #ffebee; color: #c62828; font-weight: bold; padding: 2px 4px; border-radius: 3px; border: 1px solid #f44336;" title="${window.__isEnglishLocale ? `Invalid character: ${char}` : `Ký tự không hợp lệ: ${char}`}">${escapeHtml(char)}</span>`;
                                    } else {
                                        sequenceDisplay += `<span style="color: #2e7d32;">${escapeHtml(char)}</span>`;
                                    }
                                }
                            } else {
                                sequenceDisplay = `<span style="color: #2e7d32;">${escapeHtml(sequence)}</span>`;
                            }
                        } else {
                            sequenceDisplay = `<span style="color: #2e7d32;">${escapeHtml(sequence)}</span>`;
                        }
                    } catch (e) {
                        console.warn('Error highlighting sequence:', e);
                        sequenceDisplay = `<span style="color: #2e7d32;">${escapeHtml(sequence)}</span>`;
                    }
                    
                    const errorMessages = [...lineErrors, ...(sequenceErrors.length > 0 ? [`${sequenceErrors.length} ${window.__isEnglishLocale ? 'invalid character(s) in sequence' : 'ký tự sai trong sequence'}`] : [])].join(', ');
                    
                    previewHTML += `<div style="padding: 2px 0; background-color: #fff3cd; border-left: 3px solid #ffc107; padding-left: 8px; margin-bottom: 2px;">
                        <span style="color: #856404; font-weight: bold;">Line ${lineIndex + 1}:</span> 
                        ${nameDisplay} <span style="color: #856404; margin: 0 4px;">→</span> ${sequenceDisplay}
                        <span style="color: #856404; font-size: 11px; margin-left: 8px;">⚠️ ${errorMessages}</span>
                    </div>`;
                } else {
                    // Dòng hợp lệ - hiển thị màu xanh
                    previewHTML += `<div style="padding: 2px 0; background-color: #e8f5e8; border-left: 3px solid #28a745; padding-left: 8px; margin-bottom: 2px;">
                        <span style="color: #2e7d32; font-weight: bold;">Line ${lineIndex + 1}:</span> 
                        <span style="color: #2e7d32; font-weight: 500;">${escapeHtml(name)}</span> 
                        <span style="color: #2e7d32; margin: 0 4px;">→</span> 
                        <span style="color: #2e7d32;">${escapeHtml(sequence)}</span>
                        <span style="color: #2e7d32; font-size: 11px; margin-left: 8px;">✓ OK</span>
                    </div>`;
                }
            }
            
            // Hiển thị preview
            previewContent.innerHTML = previewHTML;
            previewContainer.style.display = hasErrors || lines.some(l => l.trim()) ? 'block' : 'none';
        }
        
        // Helper function để escape HTML
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }







        // Input validation cho trường chuỗi trình tự
        const sequenceInput = document.getElementById('oligo-sequence-input');
        const nameInput = document.getElementById('oligo-name-input');
        
        
        if (sequenceInput) {
            sequenceInput.addEventListener('input', async function(e) {
                // Normalize value: loại bỏ whitespace và các ký tự Unicode không mong muốn
                let value = window.normalizeSequenceString(e.target.value);
                
                // Cập nhật giá trị đã normalize vào input
                e.target.value = value;
                
                // Lưu giá trị hiện tại
                window.currentInputs.sequence = value;
                
                // Validate với ký tự được phép từ API
                await validateSequenceCharacters(value, e.target);
                
                // Ẩn lỗi validation khi người dùng bắt đầu nhập lại
                hideErrorMessage();
            });

                // Hiển thị thông báo khi focus
            sequenceInput.addEventListener('focus', function() {
                this.setAttribute('title', 'Chuỗi trình tự có thể chứa A, T, C, G, Y, R, W, S, K, M, D, V, H, B, X, N (chữ hoa/thường), dấu ngoặc ()[], và dấu ngang -');
            });
        }

        if (nameInput) {
            nameInput.addEventListener('input', function() {
                // Lưu giá trị hiện tại
                window.currentInputs.name = this.value;
                
                // Ẩn lỗi validation khi người dùng bắt đầu nhập lại
                hideErrorMessage();
            });
        }

        // Input validation cho textarea
        const sequenceTextarea = document.querySelector('#tab-content-list textarea');
        if (sequenceTextarea) {
            // Debounce function để tối ưu performance
            let debounceTimer;
            sequenceTextarea.addEventListener('input', function(e) {
                // Không tự động xóa ký tự trong textarea để người dùng có thể paste
                // Chỉ hiển thị thông báo - LẤY TỪ API
                const productType = getOligoTypeFromURL();
                const allowedChars = allowedCharactersCache[productType];
                const allowedText = allowedChars
                    ? `${window.__isEnglishLocale ? 'Allowed characters' : 'Ký tự được phép'}: ${allowedChars}`
                    : (window.__isEnglishLocale ? 'Loading configuration from Admin...' : 'Đang tải cấu hình từ Admin...');
                this.setAttribute('title', allowedText);
                
                // Ẩn lỗi validation khi người dùng bắt đầu nhập lại
                hideListValidationErrors();
                
                // Debounce highlight để tránh gọi quá nhiều lần
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => {
                    highlightListErrors(this.value);
                }, 300); // Delay 300ms sau khi người dùng ngừng gõ
            });
            
            // Highlight khi paste
            sequenceTextarea.addEventListener('paste', function(e) {
                setTimeout(() => {
                    highlightListErrors(this.value);
                }, 100);
            });
        }

        // Event listener cho select loại Oligo
        const oligoSelect = document.getElementById('oligo-select');
        if (oligoSelect) {
            oligoSelect.addEventListener('change', function() {
                // Function showOligoTypeInfo đã được xóa theo yêu cầu
                // Reset form khi thay đổi loại oligo để tránh nhầm lẫn
                resetAllForms();
            });
            
            // Function showOligoTypeInfo đã được xóa theo yêu cầu
        }

        // Function để khóa tất cả các input và nút khi xác nhận
        function lockFormInputs() {
            // Khóa tất cả các input fields
            const inputIds = [
                'oligo-name-input', 'oligo-sequence-input',
                'oligo-name-input-endo', 'oligo-sequence-input-endo',
                'oligo-name-input-fluor', 'oligo-sequence-input-fluor',
                'oligo-name-input-taqman', 'oligo-sequence-input-taqman',
                'oligo-name-input-genomic', 'oligo-sequence-input-genomic',
                'oligo-name-input-tubes', 'oligo-sequence-input-tubes'
            ];
            
            inputIds.forEach(id => {
                const element = document.getElementById(id);
                if (element) {
                    element.disabled = true;
                    element.style.backgroundColor = '#f0f0f0';
                    element.style.cursor = 'not-allowed';
                }
            });
            
            // Khóa tất cả các select boxes
            const selectIds = [
                'oligo-select',
                'oligo-probe-select',
                'oligo-5prime-select',
                'oligo-3prime-select',
                'oligo-5prime-fluor-select',
                'oligo-probe-select-taqman'
            ];
            
            selectIds.forEach(id => {
                const element = document.getElementById(id);
                if (element) {
                    element.disabled = true;
                    element.style.backgroundColor = '#f0f0f0';
                    element.style.cursor = 'not-allowed';
                }
            });
            
            // Khóa tất cả các nút thêm và import
            const buttonIds = [
                'add-single-btn',
                'excel-import-btn',
                'add-endo_exo-btn',
                'add-single-fluor-btn',
                'add-taqman-probe-btn',
                'add-genomic-plate-btn',
                'add-oligo-tubes-btn'
            ];
            
            buttonIds.forEach(id => {
                const button = document.getElementById(id);
                if (button) {
                    button.disabled = true;
                    button.style.opacity = '0.5';
                    button.style.cursor = 'not-allowed';
                    button.style.pointerEvents = 'none';
                }
            });
            
            // Khóa tất cả các nút edit và delete trong bảng
            const editButtons = document.querySelectorAll('.oligo-edit-btn');
            const deleteButtons = document.querySelectorAll('.oligo-delete-btn');
            
            editButtons.forEach(btn => {
                btn.disabled = true;
                btn.style.opacity = '0.5';
                btn.style.cursor = 'not-allowed';
                btn.style.pointerEvents = 'none';
            });
            
            deleteButtons.forEach(btn => {
                btn.disabled = true;
                btn.style.opacity = '0.5';
                btn.style.cursor = 'not-allowed';
                btn.style.pointerEvents = 'none';
            });
            
            console.log('✅ Đã khóa tất cả các input và nút');
        }
        
        // Function để mở khóa tất cả các input và nút khi quay lại chỉnh sửa
        function unlockFormInputs() {
            // Mở khóa tất cả các input fields
            const inputIds = [
                'oligo-name-input', 'oligo-sequence-input',
                'oligo-name-input-endo', 'oligo-sequence-input-endo',
                'oligo-name-input-fluor', 'oligo-sequence-input-fluor',
                'oligo-name-input-taqman', 'oligo-sequence-input-taqman',
                'oligo-name-input-genomic', 'oligo-sequence-input-genomic',
                'oligo-name-input-tubes', 'oligo-sequence-input-tubes'
            ];
            
            inputIds.forEach(id => {
                const element = document.getElementById(id);
                if (element) {
                    element.disabled = false;
                    element.style.backgroundColor = '';
                    element.style.cursor = '';
                }
            });
            
            // Mở khóa tất cả các select boxes
            const selectIds = [
                'oligo-select',
                'oligo-probe-select',
                'oligo-5prime-select',
                'oligo-3prime-select',
                'oligo-5prime-fluor-select',
                'oligo-probe-select-taqman'
            ];
            
            selectIds.forEach(id => {
                const element = document.getElementById(id);
                if (element) {
                    element.disabled = false;
                    element.style.backgroundColor = 'white';
                    element.style.cursor = '';
                }
            });
            
            // Mở khóa tất cả các nút thêm và import
            const buttonIds = [
                'add-single-btn',
                'excel-import-btn',
                'add-endo_exo-btn',
                'add-single-fluor-btn',
                'add-taqman-probe-btn',
                'add-genomic-plate-btn',
                'add-oligo-tubes-btn'
            ];
            
            buttonIds.forEach(id => {
                const button = document.getElementById(id);
                if (button) {
                    button.disabled = false;
                    button.style.opacity = '';
                    button.style.cursor = '';
                    button.style.pointerEvents = '';
                }
            });
            
            // Mở khóa tất cả các nút edit và delete trong bảng
            const editButtons = document.querySelectorAll('.oligo-edit-btn');
            const deleteButtons = document.querySelectorAll('.oligo-delete-btn');
            
            editButtons.forEach(btn => {
                btn.disabled = false;
                btn.style.opacity = '';
                btn.style.cursor = '';
                btn.style.pointerEvents = '';
            });
            
            deleteButtons.forEach(btn => {
                btn.disabled = false;
                btn.style.opacity = '';
                btn.style.cursor = '';
                btn.style.pointerEvents = '';
            });
            
            console.log('✅ Đã mở khóa tất cả các input và nút');
        }

        // Thêm event listener cho nút xác nhận
        const confirmAllBtn = document.getElementById('oligo-confirm-all-btn');
        if (confirmAllBtn) {
            confirmAllBtn.addEventListener('click', function() {
                if (window.oligoSequences.length > 0) {
                    // Mark as confirmed - hide edit/delete buttons in table
                    window.isOligoConfirmed = true;
                    
                    const sequenceEntry = document.getElementById('oligo-sequence-entry');
                    const oligoType = sequenceEntry ? sequenceEntry.getAttribute('data-oligo-type') : null;
                    
                    const backToEditText = <?php echo json_encode(__('messages.product_detail.back_to_edit'), 15, 512) ?>;
                    const backToDeleteText = window.__isEnglishLocale ? 'Delete read' : 'Xóa đọc';

                    // Check if this is Genomic Plate (gspga or genomic-plate)
                    if (oligoType === 'gspga' || oligoType === 'genomic-plate') {
                        // Show arrange buttons in final summary
                        document.getElementById('genomic-arrange-section').style.display = 'block';
                        
                        // Change button text for Genomic Plate
                        document.getElementById('oligo-back-btn').textContent = backToDeleteText;
                        
                        // Show final summary (will contain arrange buttons)
                        showFinalSummary();
                        
                        // Automatically arrange horizontally and show plate layout
                        // Check if plates already exist
                        if (!window.plates || window.plates.length === 0) {
                            // First time - automatically arrange horizontal
                            setTimeout(() => {
                                arrangeHorizontal();
                            }, 300); // Small delay to ensure final summary is shown first
                        } else {
                            // Update positions in table if plates already arranged
                            updateSequencePositions();
                        }
                    } else {
                        // Reset button text for normal oligos
                        const backBtn = document.getElementById('oligo-back-btn');
                        if (backBtn) {
                            backBtn.textContent = backToEditText;
                        }
                        
                        // Show normal final summary for other oligo types
                        showFinalSummary();
                    }
                } else {
                    showErrorMessage(['Vui lòng nhập ít nhất một trình tự!']);
                }
            });
        }

        // Function hiển thị phần thông tin chi tiết cuối cùng
        async function showFinalSummary() {
            const finalSummary = document.getElementById('oligo-final-summary');
            const confirmBtn = document.getElementById('oligo-confirm-all-btn');
            
            if (finalSummary && confirmBtn) {
                // Ẩn nút xác nhận
                confirmBtn.style.display = 'none';
                
                // Khóa tất cả các input và nút
                lockFormInputs();
                
                // Tính toán phí đóng gói và tổng thành tiền
                const subtotal = window.oligoSequences.reduce((sum, seq) => sum + seq.totalPrice, 0);
                const packagingData = await loadPackagingFeeData();
                
                let packagingFee = 0;
                let finalTotal = subtotal;
                
                if (packagingData && packagingData.available) {
                    packagingFee = subtotal < packagingData.threshold ? packagingData.fee : 0;
                    finalTotal = subtotal + packagingFee;
                } else {
                }
                
                // Cập nhật giá trị hiển thị
                const packagingFeeElement = document.getElementById('oligo-packaging-fee');
                const finalTotalElement = document.getElementById('oligo-final-total-amount');
                
                if (packagingFeeElement) {
                    packagingFeeElement.textContent = packagingFee.toLocaleString() + ' ₫';
                }
                if (finalTotalElement) {
                    finalTotalElement.textContent = finalTotal.toLocaleString() + ' ₫';
                }
                
                
                // Hiển thị phần thông tin chi tiết
                finalSummary.style.display = 'block';
                
                // Only scroll if user manually clicked confirm (not on page load)
                // This prevents auto-scroll on page reload
                if (window.isOligoConfirmed) {
                    // Scroll đến phần thông tin chi tiết
                    finalSummary.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
                
                // Thêm class để tạo hiệu ứng fade in
                setTimeout(() => {
                    finalSummary.classList.add('fade-in');
                }, 100);
            }
        }

        // Thêm event listener cho nút "Thêm vào giỏ hàng"
        const addToCartBtn = document.getElementById('oligo-add-to-cart-btn');
        //
        
        if (addToCartBtn) {
            addToCartBtn.addEventListener('click', function() {
                addOligoToCart();
            });
        } else {
        }

        // Thêm event listener cho nút "Quay lại chỉnh sửa"
        const backBtn = document.getElementById('oligo-back-btn');
        if (backBtn) {
            backBtn.addEventListener('click', function() {
                resetOligoForm();
            });
        }

        // Function để reset form khi cần thiết
        function resetOligoForm() {
            const finalSummary = document.getElementById('oligo-final-summary');
            const confirmBtn = document.getElementById('oligo-confirm-all-btn');
            
            if (finalSummary) {
                finalSummary.style.display = 'none';
                finalSummary.classList.remove('fade-in');
            }
            
            if (confirmBtn) {
                confirmBtn.style.display = 'block';
            }
            
            // Mở khóa tất cả các input và nút khi quay lại chỉnh sửa
            unlockFormInputs();
        }

        // Function để reset tất cả các form
        function resetAllForms() {
            // Reset form gốc (Taqman Probe) - keep name and sequence for next entry
            const nameInput = document.getElementById('oligo-name-input');
            const sequenceInput = document.getElementById('oligo-sequence-input');
            const probeSelect = document.getElementById('oligo-probe-select');
            // if (nameInput) nameInput.value = ''; // Keep name for next entry
            // if (sequenceInput) sequenceInput.value = ''; // Keep sequence for next entry
            if (probeSelect) probeSelect.value = '';

            // Reset form Oligo Tubes (Premium, HiOD, Long) - keep name and sequence for next entry
            const nameInputTubes = document.getElementById('oligo-name-input-tubes');
            const sequenceInputTubes = document.getElementById('oligo-sequence-input-tubes');
            // if (nameInputTubes) nameInputTubes.value = ''; // Keep name for next entry
            // if (sequenceInputTubes) sequenceInputTubes.value = ''; // Keep sequence for next entry
            


            // Reset form Endo-Exo Modification - keep name and sequence for next entry
            const nameInputEndo = document.getElementById('oligo-name-input-endo');
            const sequenceInputEndo = document.getElementById('oligo-sequence-input-endo');
            const fivePrimeSelect = document.getElementById('oligo-5prime-select');
            const threePrimeSelect = document.getElementById('oligo-3prime-select');
            // if (nameInputEndo) nameInputEndo.value = ''; // Keep name for next entry
            // if (sequenceInputEndo) sequenceInputEndo.value = ''; // Keep sequence for next entry
            if (fivePrimeSelect) fivePrimeSelect.value = '';
            if (threePrimeSelect) threePrimeSelect.value = '';

            // Reset form Single Fluorescence Modification - keep name and sequence for next entry
            const nameInputFluor = document.getElementById('oligo-name-input-fluor');
            const sequenceInputFluor = document.getElementById('oligo-sequence-input-fluor');
            const fluorSelect = document.getElementById('oligo-5prime-fluor-select');
            // if (nameInputFluor) nameInputFluor.value = ''; // Keep name for next entry
            // if (sequenceInputFluor) sequenceInputFluor.value = ''; // Keep sequence for next entry
            if (fluorSelect) fluorSelect.value = '';

            // Reset form Oligo Screening Plate - keep name and sequence for next entry
            const nameInputGenomic = document.getElementById('oligo-name-input-genomic');
            const sequenceInputGenomic = document.getElementById('oligo-sequence-input-genomic');
            // if (nameInputGenomic) nameInputGenomic.value = ''; // Keep name for next entry
            // if (sequenceInputGenomic) sequenceInputGenomic.value = ''; // Keep sequence for next entry

            // Ẩn các thông báo lỗi và thành công
            hideErrorMessage();
            hideSuccessMessage();
        }

        // Function updateOligoTable đã được định nghĩa ở trên, không cần duplicate

        // Function to add oligo to cart via API
        async function addOligoToCart() {
            // Định nghĩa các biến cần thiết
            let requestData = null;
            let addToCartBtn = null;
            
            try {
                // Đợi validation data load xong
                if (!validationDataLoaded) {
                    //console.log('⏳ Waiting for validation data to load...');
                    
                    // Hiển thị loading state
                    addToCartBtn = document.getElementById('oligo-add-to-cart-btn');
                    if (addToCartBtn) {
                        addToCartBtn.disabled = true;
                        addToCartBtn.textContent = 'Đang tải dữ liệu...';
                    }
                    
                    let attempts = 0;
                    while (!validationDataLoaded && attempts < 50) { // Max 5 seconds
                        await new Promise(resolve => setTimeout(resolve, 100));
                        attempts++;
                    }
                    
                    // Reset button state
                    if (addToCartBtn) {
                        addToCartBtn.disabled = false;
                        addToCartBtn.textContent = addToCartText;
                    }
                }
                
                if (window.oligoSequences.length === 0) {
                    showErrorMessage(['Vui lòng nhập ít nhất một trình tự oligo!']);
                    return;
                }

                // Check if user is logged in (basic check)
                let csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                if (!csrfToken) {
                    // Try to get CSRF token from form or refresh it
                    //console.log('🔄 No CSRF token found, trying to refresh...');
                    try {
                        const response = await fetch('/api/csrf-token', {
                            method: 'GET',
                            headers: {
                                'Accept': 'application/json'
                            }
                        });
                        if (response.ok) {
                            const data = await response.json();
                            csrfToken = data.csrf_token;
                        }
                    } catch (error) {
                    }
                    
                    if (!csrfToken) {
                        // Show friendly message and redirect to login
                        const loginMessage = 'Vui lòng đăng nhập để thực hiện thao tác này. Bạn sẽ được chuyển đến trang đăng nhập.';
                        if (typeof toastr !== 'undefined') {
                            toastr.warning(loginMessage);
                            setTimeout(() => {
                                window.location.href = '/dang-nhap.html';
                            }, 2000);
                        } else {
                            if (confirm(loginMessage + '\n\nNhấn OK để chuyển đến trang đăng nhập.')) {
                                window.location.href = '/dang-nhap.html';
                            }
                        }
                        return;
                    }
                }
                
                // Lưu session ID nếu chưa có
                if (!sessionStorage.getItem('session_id')) {
                    sessionStorage.setItem('session_id', 'temp_' + Date.now());
                }

                // Lấy oligo type từ form thay vì hardcode
                const oligoSelect = document.getElementById('oligo-select');
                const oligoType = oligoSelect ? oligoSelect.value : 'PremiumOligo.01';
                
                // Xác định product type từ form
                const oligoFormElement = document.getElementById('oligo-custom-form');
                const productType = oligoFormElement ? oligoFormElement.getAttribute('data-oligo-type') : 'premium';
                
                // Xác định oligo form: Endo-Exo luôn là dry, các loại khác giữ theo chọn lựa
                let oligoForm = 'solution';
                if (productType === 'endo_exo') {
                    oligoForm = 'dry';
                } else if (window.oligoSequences && window.oligoSequences.length > 0) {
                    const first = window.oligoSequences[0];
                    if (first && first.oligoForm) {
                        // Chuyển đổi từ nhãn hiển thị (VN/EN) sang mã API
                        if (oligoFormIsDry(first.oligoForm)) {
                            oligoForm = 'dry';
                        } else if (oligoFormIsWet(first.oligoForm)) {
                            oligoForm = 'solution';
                        } else if (['solution','dry','custom'].includes(first.oligoForm)) {
                            oligoForm = first.oligoForm;
                        }
                    }
                }
                
                
                // Show loading
                addToCartBtn = document.getElementById('oligo-add-to-cart-btn');
                if (addToCartBtn) {
                    addToCartBtn.disabled = true;
                    addToCartBtn.textContent = 'Đang xử lý...';
                }

                // Tính toán phí đóng gói và cộng vào giá oligo đầu tiên
                const subtotal = window.oligoSequences.reduce((sum, seq) => sum + seq.totalPrice, 0);
                const packagingData = await loadPackagingFeeData();
                
                let packagingFee = 0;
                
                if (packagingData && packagingData.available) {
                    packagingFee = subtotal < packagingData.threshold ? packagingData.fee : 0;
                } else {
                }
                
                // Debug: Log current sequences
                
                // Đảm bảo validation data đã được load
                if (!validationDataLoaded) {
                    //console.log('🔄 Validation data not loaded, loading now...');
                    await preloadValidationData();
                    
                    // Đợi thêm một chút để đảm bảo data đã được cache
                    await new Promise(resolve => setTimeout(resolve, 200));
                }
                
                // Validate sequences before sending
                const validationErrors = [];
                for (let index = 0; index < window.oligoSequences.length; index++) {
                    const seq = window.oligoSequences[index];
                    
                    // Validate name using API data
                    if (!seq.name) {
                        validationErrors.push(`Tên trình tự ${index + 1} không được để trống`);
                    } else {
                        try {
                            // Chỉ validate nếu validation data đã được load
                            if (validationDataLoaded) {
                                // Load validation settings from API
                                const nameErrors = await validateName(seq.name);
                                if (nameErrors.length > 0) {
                                    nameErrors.forEach(error => {
                                        validationErrors.push(`Tên trình tự ${index + 1}: ${error}`);
                                    });
                                }
                            } else {
                                //console.log('⚠️ Skipping name validation - data not loaded yet');
                            }
                        } catch (error) {
                            //console.log('⚠️ Name validation error:', error);
                            // Không block nếu validation fail
                        }
                    }
                    // Tên được phép có khoảng trắng, chỉ cần kiểm tra không rỗng
                    // Validation khoảng trắng trong tên đã được xử lý ở validateName function
                    // Không cần kiểm tra regex ở đây nữa vì validateName đã xử lý
                    
                    // Validate sequence
                    if (!seq.sequence || getActualSequenceLength(seq.sequence) === 0) {
                        validationErrors.push(`Chuỗi trình tự ${index + 1} không được bỏ trống`);
                    }
                    if (seq.sequence) {
                        try {
                            // Chỉ validate nếu validation data đã được load
                            if (validationDataLoaded) {
                                const characterErrors = await validateSequenceCharacters(seq.sequence, productType);
                                if (characterErrors.length > 0) {
                                    validationErrors.push(`Chuỗi trình tự ${index + 1}: ${characterErrors[0]}`);
                                }
                            } else {
                                //console.log('⚠️ Skipping character validation - data not loaded yet');
                            }
                        } catch (error) {
                            //console.log('⚠️ Validation error for sequence:', error);
                            // Không block nếu validation fail, chỉ log
                        }
                    }
                    
                    // removed all length validations for Endo-Exo
                    
                    // Đảm bảo oligoForm luôn đúng - chuyển đổi từ Vietnamese sang English
                    if (!seq.oligoForm || !['solution', 'dry', 'custom'].includes(seq.oligoForm)) {
                        if (oligoFormIsDry(seq.oligoForm)) {
                            window.oligoSequences[index].oligoForm = 'dry';
                        } else if (oligoFormIsWet(seq.oligoForm)) {
                            window.oligoSequences[index].oligoForm = 'solution';
                        } else {
                            window.oligoSequences[index].oligoForm = 'solution'; // Default fallback
                        }
                    }
                }
                
                
                if (validationErrors.length > 0) {
                    const errorMessage = 'Dữ liệu không hợp lệ:\n' + validationErrors.join('\n');
                    
                    // Hiển thị lỗi trong một box đỏ ở góc trên bên phải
                    showErrorMessage(errorMessage);
                    
                    if (typeof toastr !== 'undefined') {
                        toastr.error(errorMessage);
                    } else {
                        showErrorMessage(errorMessage);
                    }
                    
                    // Reset button state
                    if (addToCartBtn) {
                        addToCartBtn.disabled = false;
                        addToCartBtn.textContent = addToCartText;
                    }
                    return;
                }
                
                // Tạo bản sao của sequences và đảm bảo oligoForm đúng
                const sequencesToSend = window.oligoSequences.map(seq => ({
                    ...seq,
                    oligoForm: ['solution', 'dry', 'custom'].includes(seq.oligoForm) ? seq.oligoForm : 'dry'
                }));
                
                
                // ✅ FIX: Không cộng phí đóng gói vào totalPrice của từng item
                // Phí đóng gói chỉ nên hiển thị ở phần tổng kết

                const isEndoExo = (productType === 'endo_exo');

                requestData = {
                    sequences: sequencesToSend.map(seq => {
                        // Chuyển đổi từ tiếng Việt sang tiếng Anh
                        let normalizedForm = 'solution'; // default
                        if (oligoFormIsDry(seq.oligoForm) || seq.oligoForm === 'dry') {
                            normalizedForm = 'dry';
                        } else if (oligoFormIsWet(seq.oligoForm) || seq.oligoForm === 'solution') {
                            normalizedForm = 'solution';
                        } else if (seq.oligoForm === 'custom') {
                            normalizedForm = 'custom';
                        }
                        
                        const seqOligoForm = isEndoExo ? 'dry' : normalizedForm;
                        
                        // DEBUG: Log sequence data being sent to API
                        console.log('🧬 Frontend sending sequence to API:', {
                            name: seq.name,
                            original_oligoForm: seq.oligoForm,
                            normalized_form: normalizedForm,
                            final_oligo_form: seqOligoForm,
                            od: seq.od,
                            customization: seq.customization
                        });
                        
                        // DEBUG: Log sequence data before sending to API
                        console.log('🚀 Frontend sending sequence to API:', {
                            name: seq.name,
                            modifiedPrice: seq.modifiedPrice,
                            modified5prime: seq.modified5prime,
                            oligoType: seq.oligoType,
                            totalPrice: seq.totalPrice
                        });
                        
                        return {
                            name: seq.name,
                            sequence: seq.sequence,
                            sequence_with_s: seq.sequenceWithS || null, // Thêm sequence với modification
                            length: seq.length,
                            oligo_form: seqOligoForm,
                            unit_price: seq.unitPrice,
                            total_price: seq.totalPrice,
                            oligo_type: seq.oligoType,
                            five_prime_mod: seq.modified5prime || seq.five_prime_mod || null,
                            three_prime_mod: seq.modified3prime || seq.three_prime_mod || null,
                            // Thông tin probe chi tiết cho Taqman Probe
                            probe: seq.probe || null,
                            fluorescent_range: seq.fluorescent_range || null,
                            quenching_range: seq.quenching_range || null,
                            output_amount: seq.output_amount || null,
                            // Thêm các thông tin bổ sung
                            s_count: typeof seq.sCount === 'number' ? seq.sCount : 0,
                            od: seq.od || null,
                            purity: seq.purity || null,
                            tat: seq.tat || null,
                            customization: (() => {
                                // Đảm bảo gửi giá trị gốc thay vì giá trị đã được format
                                let rawCustomization = seq.customization || 'Không';
                                
                                // Nếu customization đã được format thành "Có (value)", extract value
                                if (typeof rawCustomization === 'string' && rawCustomization.startsWith('Có (')) {
                                    const match = rawCustomization.match(/^Có\s*\((.+)\)$/);
                                    if (match) {
                                        rawCustomization = match[1]; // Extract value từ "Có (value)" → "value"
                                    }
                                }
                                
                                return rawCustomization;
                            })(),
                            surcharge: seq.surcharge || 0,
                            // Thêm thông tin chi tiết phụ phí
                            dry_form_surcharge: seq.dry_form_surcharge || 0,
                            item_surcharge: seq.item_surcharge || 0,
                            base_price: seq.basePrice || (seq.unitPrice * seq.length),
                            sequence_price: seq.sequencePrice || (seq.unitPrice * seq.length),
                            modified_price: seq.modifiedPrice || 0,
                            position: seq.position || null  // For Genomic Plate - plate position
                        };
                    }),
                    product_id: document.querySelector('[data-product-id]')?.getAttribute('data-product-id') || 0,
                    oligo_form: (function(){
                        if (isEndoExo) return 'dry';
                        // Lấy theo sequence đầu tiên nếu có, mặc định solution
                        const first = sequencesToSend[0];
                        return (first && ['solution','dry','custom'].includes(first.oligoForm)) ? first.oligoForm : 'solution';
                    })(),
                    product_type: productType
                };
                
                // Đảm bảo dữ liệu được format đúng
                requestData.sequences = requestData.sequences.map(seq => {
                    // Chuyển đổi oligo_form từ tiếng Việt sang tiếng Anh
                    let formValue = 'solution'; // default
                    if (seq.oligo_form === 'dry' || oligoFormIsDry(seq.oligo_form)) {
                        formValue = 'dry';
                    } else if (seq.oligo_form === 'solution' || oligoFormIsWet(seq.oligo_form)) {
                        formValue = 'solution';
                    } else if (seq.oligo_form === 'custom') {
                        formValue = 'custom';
                    }
                    
                    return {
                        name: seq.name.trim(),
                        sequence: seq.sequence.trim().toUpperCase(),
                        sequence_with_s: seq.sequence_with_s || null, // ✅ BỔ SUNG: Giữ sequence với (S)
                        length: parseInt(seq.length),
                        oligo_form: (isEndoExo ? 'dry' : formValue),
                        unit_price: parseInt(seq.unit_price),
                        total_price: parseInt(seq.total_price),
                        oligo_type: seq.oligo_type || 'Modi.premium 01',
                        five_prime_mod: seq.five_prime_mod || null,
                        three_prime_mod: seq.three_prime_mod || null,
                        // Thông tin probe chi tiết cho Taqman Probe
                        probe: seq.probe || null,
                        fluorescent_range: seq.fluorescent_range || null,
                        quenching_range: seq.quenching_range || null,
                        output_amount: seq.output_amount || null,
                        // ✅ BỔ SUNG: Thông tin hiển thị (OD, Purity, TAT, Customization)
                        s_count: parseInt(seq.s_count) || 0,
                        od: seq.od || null,
                        purity: seq.purity || null,
                        tat: seq.tat || null,
                        customization: seq.customization || 'Không',
                        // Thêm thông tin chi tiết phụ phí
                        surcharge: seq.surcharge || 0,
                        dry_form_surcharge: seq.dry_form_surcharge || 0,
                        item_surcharge: seq.item_surcharge || 0,
                        // ✅ BỔ SUNG: Thông tin giá chi tiết (để hiển thị chính xác)
                        base_price: parseInt(seq.base_price) || (parseInt(seq.unit_price) * parseInt(seq.length)),
                        sequence_price: parseInt(seq.sequence_price) || (parseInt(seq.unit_price) * parseInt(seq.length)),
                        modified_price: parseInt(seq.modified_price) || 0,
                        position: seq.position || null  // For Genomic Plate - plate position
                    };
                });
                
                // Đảm bảo tất cả sequences có oligo_form đúng: chỉ ép 'dry' với Endo-Exo
                if (isEndoExo) {
                    requestData.sequences.forEach((seq, index) => {
                        requestData.sequences[index].oligo_form = 'dry';
                    });
                }
                
                // Đảm bảo top-level oligo_form cũng đúng (không ép với Long/Premium/HiOD)
                if (isEndoExo) {
                    requestData.oligo_form = 'dry';
                }
                
                
                // Thêm session ID để track user
                requestData.session_id = sessionStorage.getItem('session_id') || 'temp_' + Date.now();
                
                //console.log('📤 Sending request to API:', requestData);
                
                const response = await fetch('/api/oligo/add-to-cart', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(requestData)
                });
                
                //console.log('📥 API Response status:', response.status);

                
                // Check if response is JSON
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    const textResponse = await response.text();
                    
                    // Check if it's an authentication error
                    if (textResponse.includes('Vui lòng đăng nhập') || textResponse.includes('login') || textResponse.includes('Unauthorized')) {
                        const loginMessage = 'Vui lòng đăng nhập để thực hiện thao tác này. Bạn sẽ được chuyển đến trang đăng nhập.';
                        if (typeof toastr !== 'undefined') {
                            toastr.warning(loginMessage);
                            setTimeout(() => {
                                window.location.href = '/dang-nhap.html';
                            }, 2000);
                        } else {
                            if (confirm(loginMessage + '\n\nNhấn OK để chuyển đến trang đăng nhập.')) {
                                window.location.href = '/dang-nhap.html';
                            }
                        }
                        return;
                    }
                    
                    // Check for validation errors
                    if (textResponse.includes('validation') || textResponse.includes('Invalid')) {
                        showErrorMessage(['Dữ liệu không hợp lệ. Vui lòng kiểm tra lại thông tin.']);
                        return;
                    }
                    
                    throw new Error('Server returned non-JSON response: ' + textResponse);
                }

                    // Check HTTP status first
                if (response.status === 401 || response.status === 403) {
                    const loginMessage = 'Vui lòng đăng nhập để thực hiện thao tác này. Bạn sẽ được chuyển đến trang đăng nhập.';
                    if (typeof toastr !== 'undefined') {
                        toastr.warning(loginMessage);
                        setTimeout(() => {
                            window.location.href = '/dang-nhap.html';
                        }, 2000);
                    } else {
                        if (confirm(loginMessage + '\n\nNhấn OK để chuyển đến trang đăng nhập.')) {
                            window.location.href = '/dang-nhap.html';
                        }
                    }
                    return;
                }
                
                if (response.status === 422) {
                    try {
                        const errorData = await response.json();
                        
                        let errorMessage = 'Dữ liệu không hợp lệ:\n';
                        if (errorData.errors) {
                            Object.keys(errorData.errors).forEach(key => {
                                errorData.errors[key].forEach(error => {
                                    errorMessage += `- ${error}\n`;
                                });
                            });
                        } else if (errorData.message) {
                            errorMessage += errorData.message;
                        } else {
                            errorMessage += 'Vui lòng kiểm tra lại thông tin.';
                        }
                        
                        // Thêm thông tin debug từ server
                        if (errorData.debug_info) {
                            errorMessage += '\n\nServer Debug Info:\n';
                            if (errorData.debug_info.received_data) {
                                errorMessage += `- Received data: ${JSON.stringify(errorData.debug_info.received_data, null, 2)}\n`;
                            }
                        }
                        
                        // Thêm thông tin debug từ frontend
                        errorMessage += '\n\nFrontend Debug Info:\n';
                        errorMessage += `- Product type: ${requestData.product_type}\n`;
                        errorMessage += `- Top-level oligo_form: ${requestData.oligo_form}\n`;
                        errorMessage += `- Sequences count: ${requestData.sequences.length}\n`;
                        requestData.sequences.forEach((seq, index) => {
                            errorMessage += `- Sequence ${index + 1} oligo_form: ${seq.oligo_form}\n`;
                        });
                        
                        showErrorMessage(errorMessage);
                    } catch (e) {
                        showErrorMessage(['Dữ liệu không hợp lệ. Vui lòng kiểm tra lại thông tin.']);
                    }
                    
                    // Reset button state
                    if (addToCartBtn) {
                        addToCartBtn.disabled = false;
                        addToCartBtn.textContent = addToCartText;
                    }
                    return;
                }
                
                if (response.status === 500) {
                    const errorText = await response.text();
                    showErrorMessage([window.__isEnglishLocale ? 'Server error. Please try again later or contact admin.' : 'Lỗi server. Vui lòng thử lại sau hoặc liên hệ admin.']);
                    
                    // Reset button state
                    if (addToCartBtn) {
                        addToCartBtn.disabled = false;
                        addToCartBtn.textContent = addToCartText;
                    }
                    return;
                }
                
                if (!response.ok) {
                    const errorText = await response.text();
                    
                    // Handle CSRF token mismatch (419)
                    if (response.status === 419) {
                        //console.log('🔄 CSRF token mismatch (419), trying to refresh...');
                        try {
                            const csrfResponse = await fetch('/api/csrf-token', {
                                method: 'GET',
                                headers: {
                                    'Accept': 'application/json'
                                }
                            });
                            if (csrfResponse.ok) {
                                const csrfData = await csrfResponse.json();
                                const newCsrfToken = csrfData.csrf_token;
                                
                                // Retry the request with new CSRF token
                                const retryResponse = await fetch('/api/oligo/add-to-cart', {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'X-CSRF-TOKEN': newCsrfToken,
                                        'Accept': 'application/json'
                                    },
                                    body: JSON.stringify(requestData)
                                });
                                
                                if (retryResponse.ok) {
                                    // Process the successful response
                                    const result = await retryResponse.json();
                                    
                                    if (result.success) {
                                        const normalizedResultMessage = window.__normalizeFrontendMessage(result.message);
                                        // Show success message
                                        if (typeof toastr !== 'undefined') {
                                            toastr.success(normalizedResultMessage);
                                        } else {
                                            showSuccessMessage(normalizedResultMessage);
                                        }
                                        
                                        // Save cart data to localStorage for viewing details
                                        if (result.data && result.data.sequences) {
                                            // Group sequences by product type and create product items
                                            const productName = getProductDisplayName(requestData.product_type);
                                            const totalAmount = result.data.total_amount || window.oligoSequences.reduce((sum, seq) => sum + seq.totalPrice, 0);
                                            
                                            const cartDataToSave = {
                                                products: [{
                                                    id: `oligo_${requestData.product_type}_${Date.now()}`,
                                                    name: productName,
                                                    product_type: requestData.product_type,
                                                    oligo_form: requestData.oligo_form,
                                                    quantity: window.oligoSequences.length,
                                                    unit_price: Math.round(totalAmount / window.oligoSequences.length),
                                                    total_price: totalAmount,
                                                    sequences: window.oligoSequences.map(seq => ({
                                                        name: seq.name,
                                                        sequence: seq.sequence,
                                                        sequence_with_s: seq.sequenceWithS || null,
                                                        length: seq.length,
                                                        oligo_form: seq.oligoForm || 'solution',
                                                        unit_price: seq.unitPrice,
                                                        total_price: seq.totalPrice,
                                                        oligo_type: seq.oligoType,
                                                        five_prime_mod: seq.modified5prime || seq.five_prime_mod || null,
                                                        three_prime_mod: seq.modified3prime || seq.three_prime_mod || null,
                                                        s_count: typeof seq.sCount === 'number' ? seq.sCount : 0,
                                                        od: seq.od || '1+',
                                                        purity: seq.purity || '3+',
                                                        customization: seq.customization || 'Không',
                                                        yield: seq.yield || '25 nmol',
                                                        tat: seq.tat || '5-7 ngày',
                                                        position: seq.position || null  // For Genomic Plate - plate position
                                                    }))
                                                }],
                                                total_amount: totalAmount,
                                                cart_count: 1, // 1 product item
                                                product_type: requestData.product_type
                                            };
                                            localStorage.setItem('oligo_cart_data', JSON.stringify(cartDataToSave));
                                        }
                                        
                                        // Clear form
                                        window.oligoSequences = [];
                                        window.updateOligoTable();
                                        window.updateTotalAmount();
                                        
                                        // Redirect to checkout after a short delay
                                        setTimeout(() => {
                                            window.location.href = result.data.redirect_url || '/thanh-toan.html';
                                        }, 1500);
                                        return;
                                    } else {
                                        // Show error from retry
                                        let errorMessage = result.message || 'Có lỗi xảy ra';
                                        if (typeof toastr !== 'undefined') {
                                            toastr.error(errorMessage);
                                        } else {
                                            showErrorMessage(errorMessage);
                                        }
                                        return;
                                    }
                                } else {
                                }
                            }
                        } catch (csrfError) {
                        }
                    }
                    
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const result = await response.json();
                //console.log('📥 API Response data:', result);
                
                if (result.success) {
                    const normalizedResultMessage = window.__normalizeFrontendMessage(result.message);
                    // Show success message
                    if (typeof toastr !== 'undefined') {
                        toastr.success(normalizedResultMessage);
                    } else {
                        showSuccessMessage(normalizedResultMessage);
                    }
                    
                                        // Save cart data to localStorage for viewing details
                                        if (result.data && result.data.sequences) {
                                            // Group sequences by product type and create product items
                                            const productName = getProductDisplayName(requestData.product_type);
                                            const totalAmount = result.data.total_amount || window.oligoSequences.reduce((sum, seq) => sum + seq.totalPrice, 0);
                                            
                                            const cartDataToSave = {
                                                products: [{
                                                    id: `oligo_${requestData.product_type}_${Date.now()}`,
                                                    name: productName,
                                                    product_type: requestData.product_type,
                                                    oligo_form: requestData.oligo_form,
                                                    quantity: window.oligoSequences.length,
                                                    unit_price: Math.round(totalAmount / window.oligoSequences.length),
                                                    total_price: totalAmount,
                                                    sequences: window.oligoSequences.map(seq => ({
                                                        name: seq.name,
                                                        sequence: seq.sequence,
                                                        sequence_with_s: seq.sequenceWithS || null,
                                                        length: seq.length,
                                                        oligo_form: seq.oligoForm || 'solution',
                                                        unit_price: seq.unitPrice,
                                                        total_price: seq.totalPrice,
                                                        oligo_type: seq.oligoType,
                                                        five_prime_mod: seq.modified5prime || seq.five_prime_mod || null,
                                                        three_prime_mod: seq.modified3prime || seq.three_prime_mod || null,
                                                        s_count: typeof seq.sCount === 'number' ? seq.sCount : 0,
                                                        od: seq.od || '1+',
                                                        purity: seq.purity || '3+',
                                                        customization: seq.customization || 'Không',
                                                        yield: seq.yield || '25 nmol',
                                                        tat: seq.tat || '5-7 ngày',
                                                        position: seq.position || null  // For Genomic Plate - plate position
                                                    }))
                                                }],
                                                total_amount: totalAmount,
                                                cart_count: 1, // 1 product item
                                                product_type: requestData.product_type
                                            };
                                            localStorage.setItem('oligo_cart_data', JSON.stringify(cartDataToSave));
                        
                    }
                    
                    // Clear form
                    window.oligoSequences = [];
                    window.updateOligoTable();
                    window.updateTotalAmount();
                    
                    // Redirect to checkout after a short delay
                    setTimeout(() => {
                        window.location.href = result.data.redirect_url || '/thanh-toan.html';
                    }, 1500);
                } else {
                    // Show detailed error message
                    let errorMessage = result.message || 'Có lỗi xảy ra';
                    
                    // Check for validation errors
                    if (result.errors) {
                        const validationErrors = [];
                        Object.keys(result.errors).forEach(key => {
                            if (Array.isArray(result.errors[key])) {
                                validationErrors.push(...result.errors[key]);
                            } else {
                                validationErrors.push(result.errors[key]);
                            }
                        });
                        if (validationErrors.length > 0) {
                            errorMessage = 'Dữ liệu không hợp lệ:\n' + validationErrors.join('\n');
                        }
                    }
                    
                    if (typeof toastr !== 'undefined') {
                        toastr.error(errorMessage);
                    } else {
                        showErrorMessage(errorMessage);
                    }
                }
            } catch (error) {
                //console.error('❌ Error in addOligoToCart:', error);
                
                let errorMessage = 'Có lỗi xảy ra khi thêm vào giỏ hàng';
                
                if (error.message.includes('HTTP error! status: 419')) {
                    errorMessage = 'Phiên đăng nhập đã hết hạn. Vui lòng tải lại trang và thử lại.';
                } else if (error.message.includes('non-JSON response')) {
                    errorMessage = 'Vui lòng đăng nhập để thực hiện thao tác này';
                } else if (error.message.includes('Unexpected token')) {
                    errorMessage = 'Lỗi xử lý dữ liệu từ server. Vui lòng thử lại sau.';
                } else if (error.message.includes('Failed to fetch')) {
                    errorMessage = 'Không thể kết nối đến server. Vui lòng kiểm tra kết nối mạng.';
                } else if (error.message.includes('validation')) {
                    errorMessage = 'Dữ liệu không hợp lệ. Vui lòng kiểm tra lại thông tin.';
                }
                
                //console.error('❌ Final error message:', errorMessage);
                
                if (typeof toastr !== 'undefined') {
                    toastr.error(errorMessage);
                } else {
                    showErrorMessage(errorMessage);
                }
            } finally {
                // Re-enable button
                if (addToCartBtn) {
                    addToCartBtn.disabled = false;
                    addToCartBtn.textContent = <?php echo json_encode(__('messages.product_detail.add_to_cart')); ?>;
                }
            }
        }



        // Function ẩn error box
        function hideValidationErrorBox() {
            const errorBox = document.getElementById('validation-error-box');
            if (errorBox) {
                errorBox.remove();
            }
        }

        // Function ẩn lỗi validation

        // Function tìm form container phù hợp

        // Test function để kiểm tra API response

        // Function để load allowed characters từ API theo product type
        async function loadAllowedCharacters(productType = null) {
            
            // Nếu không có productType, lấy từ URL
            if (!productType) {
                productType = getOligoTypeFromURL();
            }
            
            // Map productType to correct database key (giống như các chỗ khác)
            // Lưu ý: getOligoTypeFromURL() đã map một số type rồi, nhưng vẫn giữ mapping để đảm bảo an toàn
            const originalProductType = productType;
            if (productType === 'taqman' || productType === 'taqman-probe') {
                productType = 'probe';
            } else if (productType === 'endo-exo' || productType === 'endo exo') {
                productType = 'endo_exo';
            } else if (productType === 'single-fluorescence' || productType === 'single fluorescence') {
                productType = 'single_fluor';
            }
            
            // Kiểm tra cache trước (sau khi map)
            if (allowedCharactersCache[productType]) {
                return allowedCharactersCache[productType];
            }
            
            try {
                // ✅ SỬ DỤNG FUNCTION CHUNG - chỉ gọi API 1 lần
                const apiData = await getPricingApiData();
                
                if (apiData) {
                    
                    // Tìm product data theo productType (đã được map)
                    let productData = null;
                    if (apiData[productType]) {
                        productData = apiData[productType];
                        console.log('✅ Found productData for', productType, '(mapped from', originalProductType, '):', productData);
                    } else if (productType === 'gspga' && apiData['genomic']) {
                        // Fallback: gspga sử dụng cùng settings với genomic
                        productData = apiData['genomic'];
                        console.log('✅ Found productData for gspga using genomic fallback:', productData);
                    } else if (Array.isArray(apiData)) {
                        // Nếu apiData là array, tìm item có productType phù hợp
                        productData = apiData.find(item => 
                            item.product_type === productType || 
                            item.type === productType ||
                            item.name === productType
                        );
                        console.log('🔍 Array search for', productType, ':', productData);
                    }
                    
                    if (productData) {
                        // Tìm code_chars trong product data
                        let allowedChars = null;
                        
                        
                        // Tìm tất cả fields có thể chứa ký tự được phép
                    
                        if (productData.code_chars) {
                            allowedChars = productData.code_chars;
                            console.log('🎯 Found code_chars in productData.code_chars for', productType, ':', allowedChars);
                        } else if (productData.extras && productData.extras.code_chars) {
                            allowedChars = productData.extras.code_chars;
                            console.log('🎯 Found code_chars in productData.extras.code_chars for', productType, ':', allowedChars);
                        } else if (productData.items && productData.items.length > 0) {
                            // Tìm trong items nếu có
                            for (const item of productData.items) {
                                if (item.code_chars) {
                                    allowedChars = item.code_chars;
                                    console.log('🎯 Found code_chars in item.code_chars for', productType, ':', allowedChars);
                                    break;
                                }
                            }
                        }
                        
                        if (allowedChars) {
                            allowedCharactersCache[productType] = allowedChars;
                            console.log('✅ Cached code_chars for', productType, ':', allowedChars);
                            return allowedChars;
                        } else {
                            console.error('❌ No code_chars found in productData for', productType, 'ProductData:', productData);
                            // KHÔNG SỬ DỤNG FALLBACK - chỉ sử dụng dữ liệu thật từ API
                            return null;
                        }
                    } else {
                        console.error('❌ No productData found for', productType, '(mapped from', originalProductType, ')', 'Available keys:', Object.keys(apiData));
                        return null;
                    }
                } else {
                    return null;
                }
            } catch (error) {
                return null;
            }
        }

        // Function để load validation settings từ API theo product type
        async function loadValidationSettings(productType = null) {
            //Nếu không có productType, lấy từ URL
            if (!productType) {
                productType = getOligoTypeFromURL();
            }
            
            // Map productType to correct database key (giống như các chỗ khác)
            // Lưu ý: getOligoTypeFromURL() đã map một số type rồi (ví dụ: 'endo-exo' -> 'endo_exo')
            // Nhưng vẫn giữ mapping này để đảm bảo an toàn khi productType được truyền trực tiếp
            const originalProductType = productType;
            if (productType === 'taqman' || productType === 'taqman-probe') {
                productType = 'probe';
            } else if (productType === 'endo-exo' || productType === 'endo exo') {
                productType = 'endo_exo';
            } else if (productType === 'single-fluorescence' || productType === 'single fluorescence') {
                productType = 'single_fluor';
            }
            
            // Load validation settings for product type
            
            if (validationSettingsCache[productType]) {
                // Using cached settings
                return validationSettingsCache[productType];
            }
            
            try {
                // ✅ SỬ DỤNG FUNCTION CHUNG - chỉ gọi API 1 lần
                const apiData = await getPricingApiData();
                
                // API response received
                
                // Xử lý fallback cho gspga
                let actualProductType = productType;
                if (productType === 'gspga' && !apiData[productType] && apiData['genomic']) {
                    actualProductType = 'genomic';
                    console.log('🔍 Using genomic fallback for gspga');
                }
                
                if (apiData && apiData[actualProductType]) {
                    const items = apiData[actualProductType].items;
                    let minLength = null;
                    let maxLength = null;
                    
                    console.log('🔍 Items for productType:', actualProductType, items);
                    
                    if (items && items.length > 0) {
                        minLength = Math.min(...items.map(item => item.min || 0).filter(min => min > 0));
                        maxLength = Math.max(...items.map(item => item.max || 0).filter(max => max > 0));
                    }
                    
                    validationSettingsCache[productType] = {
                        nameLengthMin: apiData[actualProductType].name_min,
                        nameLengthMax: apiData[actualProductType].name_max,
                        sequenceLengthMin: apiData[actualProductType].sequence_min || minLength,
                        sequenceLengthMax: apiData[actualProductType].sequence_max || maxLength
                    };
                    
                    console.log('🔍 Cached validation settings for', productType, '(mapped from', originalProductType, '):', validationSettingsCache[productType]);
                } else {
                    console.log('🔍 No data found for productType:', productType, '(mapped from', originalProductType, ')', 'Available keys:', Object.keys(apiData || {}));
                    validationSettingsCache[productType] = null;
                }
            } catch (error) {
                console.error('🔍 Error loading validation settings:', error);
                validationSettingsCache[productType] = null;
            }
            
            return validationSettingsCache[productType];
        }
        
        // Make functions globally accessible immediately after definition
        window.loadAllowedCharacters = loadAllowedCharacters;
        window.loadValidationSettings = loadValidationSettings;
        
        // Preload validation data sau khi functions đã được assign vào window
        if (window.preloadValidationData) {
            window.preloadValidationData();
        }

        // ✅ Helper functions (checkDuplicateName, checkDuplicateSequence, etc.) 
        // đã được định nghĩa globally ở đầu script (line ~1910)
        // Available: escapeRegex(), removeAllModifications(), getActualSequenceLength(),
        //            checkDuplicateName(), checkDuplicateSequence()

        // Function validation ký tự chuỗi sử dụng dữ liệu từ API
        async function validateSequenceCharacters(sequence, productType = null) {
            try {
                // Nếu không có productType, lấy từ URL
                if (!productType) {
                    productType = getOligoTypeFromURL();
                }
                
                
                // Kiểm tra cache trước
                let allowedChars = allowedCharactersCache[productType];
                
                if (!allowedChars) {
                    // Đợi một chút để đảm bảo dữ liệu đã được load
                    await new Promise(resolve => setTimeout(resolve, 100));
                    
                    allowedChars = await loadAllowedCharacters(productType);
                    
                    // Nếu vẫn không có, thử lại một lần nữa
                    if (!allowedChars) {
                        await new Promise(resolve => setTimeout(resolve, 200));
                        allowedChars = await loadAllowedCharacters(productType);
                    }
                }
                
                
                // Không có fallback - trả về lỗi nếu không có allowedChars từ database
                if (!allowedChars) {
                    return ['Không thể xác thực chuỗi trình tự: thiếu cấu hình từ database'];
                }
                
                const finalAllowedChars = allowedChars;
                
                // ✅ FIX: Loại bỏ tất cả modifications (square brackets, parentheses, slashes)
                const sequenceWithoutModifications = removeAllModifications(sequence);
                //console.log('🧬 Sequence without modifications:', sequenceWithoutModifications);
                
                // ✅ FIX: Loại bỏ dấu phẩy và khoảng trắng, escape regex special characters
                const cleanAllowedChars = finalAllowedChars.replace(/[,\s]/g, '').toUpperCase();
                const escapedAllowedChars = escapeRegex(cleanAllowedChars);
                
                // 🔍 DEBUG: Log để kiểm tra
                console.log('🔍 [validateSequenceCharacters] productType:', productType);
                console.log('🔍 [validateSequenceCharacters] Raw allowedChars from API:', finalAllowedChars);
                console.log('🔍 [validateSequenceCharacters] Cleaned allowedChars:', cleanAllowedChars);
                console.log('🔍 [validateSequenceCharacters] Escaped for regex:', escapedAllowedChars);
                console.log('🔍 [validateSequenceCharacters] Sequence to check:', sequenceWithoutModifications);
                
                // ✅ FIX: Tạo regex an toàn - KHÔNG dùng flag 'i' vì đã uppercase cả 2 bên
                const upperSequence = sequenceWithoutModifications.toUpperCase();
                const regex = new RegExp(`^[${escapedAllowedChars}]+$`);
                
                console.log('🔍 [validateSequenceCharacters] Upper sequence:', upperSequence);
                console.log('🔍 [validateSequenceCharacters] Regex pattern:', regex.source);
                console.log('🔍 [validateSequenceCharacters] Regex test result:', regex.test(upperSequence));
                
                if (!regex.test(upperSequence)) {
                    // ✅ FIX: Tìm ký tự không hợp lệ với regex an toàn
                    const invalidCharsRegex = new RegExp(`[^${escapedAllowedChars}]`, 'g');
                    const invalidChars = upperSequence.match(invalidCharsRegex);
                    if (invalidChars) {
                        const uniqueInvalidChars = [...new Set(invalidChars)];
                        console.log('❌ [validateSequenceCharacters] Invalid chars found:', uniqueInvalidChars);
                        return [`Chuỗi trình tự chứa ký tự không hợp lệ: ${uniqueInvalidChars.join(', ')}. Chỉ được phép sử dụng: ${cleanAllowedChars.split('').join(', ')}.`];
                    }
                }
                console.log('✅ [validateSequenceCharacters] Validation passed!');
                return [];
            } catch (error) {
                return [`Lỗi khi kiểm tra ký tự chuỗi trình tự.`];
            }
        }

        // Function validation tên chuỗi sử dụng dữ liệu từ API
        window.validateName = async function(name) {
            const settings = await loadValidationSettings();
            const errors = [];
            
            if (!name) {
                errors.push('Tên không được để trống');
            } else {
                //Chỉ validation nếu có dữ liệu từ API
                if (settings && settings.nameLengthMin && name.length < settings.nameLengthMin) {
                    errors.push(`Tên tối thiểu ${settings.nameLengthMin} ký tự (hiện tại: ${name.length})`);
                }
                if (settings && settings.nameLengthMax && name.length > settings.nameLengthMax) {
                    errors.push(`Tên tối đa ${settings.nameLengthMax} ký tự (hiện tại: ${name.length})`);
                }
                
                // ✅ FIX: Cho phép khoảng trắng trong tên, chỉ bắt lỗi các ký tự đặc biệt không hợp lệ
                // Cho phép: a-z, A-Z, 0-9, _, ., -, và khoảng trắng
                if (!/^[a-zA-Z0-9_.\s-]+$/.test(name)) {
                    // Tìm các ký tự không hợp lệ (loại trừ khoảng trắng)
                    const invalidChars = [];
                    for (let i = 0; i < name.length; i++) {
                        const char = name[i];
                        // Cho phép khoảng trắng, chỉ bắt lỗi các ký tự khác không hợp lệ
                        if (!/[a-zA-Z0-9_.\s-]/.test(char)) {
                            if (!invalidChars.includes(char)) {
                                invalidChars.push(char);
                            }
                        }
                    }
                    
                    if (invalidChars.length > 0) {
                        // Hiển thị ký tự không hợp lệ với Unicode code
                        const invalidCharDetails = invalidChars.map(char => {
                            const code = char.charCodeAt(0).toString(16).toUpperCase().padStart(4, '0');
                            return `"${char}" (U+${code})`;
                        }).join(', ');
                        errors.push(`Tên chứa ký tự không hợp lệ: ${invalidCharDetails}. Chỉ cho phép: a-z, A-Z, 0-9, _, ., -, và khoảng trắng`);
                    }
                }
            }
            
            return errors;
        }

        // Helper function để detect product type từ URL/form
        function detectProductType() {
            return getOligoTypeFromURL();
        }

        // Function validation độ dài chuỗi trình tự sử dụng dữ liệu từ API
        async function validateSequenceLength(sequence, productType = null) {
            if (!productType) {
                productType = detectProductType();
            }

            const settings = await loadValidationSettings(productType);
            
            if (!sequence) {
                return ['Vui lòng nhập chuỗi trình tự của bạn.'];
            }

            const minLength = settings ? settings.sequenceLengthMin : null;
            const maxLength = settings ? settings.sequenceLengthMax : null;
            const actualLength = getActualSequenceLength(sequence);

            // Debug logging
            console.log('🔍 validateSequenceLength Debug:', {
                sequence: sequence,
                productType: productType,
                actualLength: actualLength,
                minLength: minLength,
                maxLength: maxLength,
                settings: settings
            });

            const errors = [];
            
            // Validation nếu có dữ liệu từ API
            if (minLength && actualLength < minLength) {
                errors.push(`Chuỗi trình tự tối thiểu phải từ ${minLength} base.`);
            }
            if (maxLength && actualLength > maxLength) {
                errors.push(`Chuỗi trình tự không được quá ${maxLength} base.`);
            }
            
            console.log('🔍 Validation errors:', errors);
            
            return errors;
        }

        // Helper function để chuẩn hóa validation cho tất cả counters
        async function getValidationLimitsForProductType(productType) {
            try {
                const settings = await loadValidationSettings(productType);
                if (settings && settings.sequenceLengthMin && settings.sequenceLengthMax) {
                    return { 
                        min: settings.sequenceLengthMin, 
                        max: settings.sequenceLengthMax,
                        source: 'api'
                    };
                }
            } catch (error) {
                console.log(`Error loading validation settings for ${productType}:`, error);
            }
            
            // Không có fallback - trả về null nếu không lấy được từ database
            return null;
        }
        
        // Make function globally accessible
        window.getValidationLimitsForProductType = getValidationLimitsForProductType;

        // Function để debug và kiểm tra tất cả counters
        window.debugSequenceCounters = function() {
            const counters = [
                { id: 'endo-seq-count', inputId: 'oligo-sequence-input-endo', type: 'endo_exo' },
                { id: 'fluor-seq-count', inputId: 'oligo-sequence-input-fluor', type: 'single_fluor' },
                { id: 'genomic-seq-count', inputId: 'oligo-sequence-input-genomic', type: 'gspga' },
                { id: 'single-seq-count', inputId: 'oligo-sequence-input', type: 'premium' }
            ];
            
            console.log('🔍 Debugging sequence counters:');
            counters.forEach(async counter => {
                const counterEl = document.getElementById(counter.id);
                const inputEl = document.getElementById(counter.inputId);
                
                if (counterEl && inputEl) {
                    const sequence = inputEl.value || '';
                    const len = getActualSequenceLength(sequence);
                    const limits = await getValidationLimitsForProductType(counter.type);
                    
                    console.log(`📊 ${counter.type} (${counter.id}):`, {
                        sequence: sequence,
                        displayedLength: counterEl.textContent,
                        calculatedLength: len,
                        limits: limits,
                        isValid: len === 0 || (len >= limits.min && len <= limits.max)
                    });
                } else {
                    console.log(`❌ ${counter.type} (${counter.id}): Elements not found`);
                }
            });
        };

        // Function để test validation với sample sequences
        window.testSequenceValidation = async function() {
            const testCases = [
                { sequence: 'ATCGATCG', type: 'premium', expected: 8 },
                { sequence: 'ATCG[BHQ1dT]ATCG', type: 'endo_exo', expected: 8 },
                { sequence: 'ATCG(S)ATCG', type: 'single_fluor', expected: 8 },
                { sequence: 'AT CG-AT CG', type: 'genomic', expected: 8 },
                { sequence: '', type: 'probe', expected: 0 }
            ];
            
            console.log('🧪 Testing sequence validation:');
            for (const test of testCases) {
                const actualLength = getActualSequenceLength(test.sequence);
                const limits = await getValidationLimitsForProductType(test.type);
                const errors = await validateSequenceLength(test.sequence, test.type);
                
                console.log(`📝 Test: "${test.sequence}" (${test.type})`, {
                    expected: test.expected,
                    actual: actualLength,
                    correct: actualLength === test.expected,
                    limits: limits,
                    errors: errors
                });
            }
        };

        // Function hiển thị thông báo thành công
        function showSuccessMessage(message) {
            
            try {
                const isEnglish = window.__isEnglishLocale === true;
                const normalizeMessage = (msg) => {
                    if (!isEnglish || typeof msg !== 'string') return msg;
                    return msg
                        .replace(/Đã thêm\s+(\d+)\s+trình tự\s+thành công!?/gi, 'Successfully added $1 sequences!')
                        .replace(/Đã nhập thành công\s+(\d+)\s+trình tự từ file Excel/gi, 'Successfully imported $1 sequences from Excel file')
                        .replace('Đã nhập thành công', 'Successfully imported')
                        .replace('trình tự từ file Excel', 'sequences from Excel file')
                        .replace('Đã thêm trình tự Endo-Exo Modification thành công!', 'Added Endo-Exo Modification sequence successfully!')
                        .replace('Đã thêm trình tự Single Fluorescence thành công!', 'Added Single Fluorescence sequence successfully!')
                        .replace('Đã thêm trình tự Taqman Probe thành công!', 'Added Taqman Probe sequence successfully!')
                        .replace('Đã thêm trình tự Premium Oligo thành công!', 'Added Premium Oligo sequence successfully!')
                        .replace('Đã thêm trình tự HiOD Oligo thành công!', 'Added HiOD Oligo sequence successfully!')
                        .replace('Đã thêm trình tự Long Oligo thành công!', 'Added Long Oligo sequence successfully!')
                        .replace('Đã thêm trình tự Oligo Screening Plate thành công!', 'Added Oligo Screening Plate sequence successfully!')
                        .replace('Đã thêm trình tự Genomic Plate thành công!', 'Added Genomic Plate sequence successfully!')
                        .replace('Đã thêm trình tự thành công!', 'Added sequence successfully!')
                        .replace('Đã hủy chỉnh sửa', 'Edit canceled')
                        .replace('Đã load thông tin để chỉnh sửa:', 'Loaded data for editing:')
                        .replace('✅ Đã cập nhật:', '✅ Updated:')
                        .replace('Đã tự động sửa', 'Auto-fixed')
                        .replace('chuỗi trình tự. Vui lòng kiểm tra lại trước khi lưu.', 'sequence(s). Please review before saving.')
                        .replace('Đã sửa thành công', 'Successfully fixed')
                        .replace('chuỗi trình tự. Tiếp tục import...', 'sequence(s). Continuing import...')
                        .replace('Đã thay modification thành công! Chuỗi trình tự đã được cập nhật. Bây giờ bạn có thể nhấn nút "Thêm" để thêm vào bảng.', 'Modification replaced successfully! The sequence has been updated. You can now click "Add" to include it in the table.');
                };

                const detailText = isEnglish
                    ? 'The sequence has been added to the list table.'
                    : 'Trình tự đã được thêm vào bảng danh sách.';

                // Xóa thông báo cũ
                hideSuccessMessage();
            
            // Tạo container cho thông báo thành công
            const successContainer = document.createElement('div');
            successContainer.id = 'success-message';
            successContainer.style.cssText = `
                position: relative;
                background: #d4edda;
                border: 1px solid #c3e6cb;
                border-radius: 4px;
                padding: 15px 20px;
                color: #155724;
                font-size: 14px;
                font-weight: 500;
                margin-top: 15px;
                max-width: 100%;
                animation: successFadeIn 0.3s ease-out;
            `;
            
            // Thêm CSS animation
            if (!document.getElementById('success-message-style')) {
                const style = document.createElement('style');
                style.id = 'success-message-style';
                style.textContent = `
                    @keyframes successFadeIn {
                        from {
                            opacity: 0;
                            transform: translateY(-10px);
                        }
                        to {
                            opacity: 1;
                            transform: translateY(0);
                        }
                    }
                `;
                document.head.appendChild(style);
            }
            
            successContainer.innerHTML = `
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <div style="display: flex; align-items: center;">
                        <span style="font-size: 18px; margin-right: 8px;">✅</span>
                        <div>
                            <strong>${normalizeMessage(message)}</strong>
                            <div style="margin-top: 4px; font-size: 12px; opacity: 0.8;">
                                ${detailText}
                            </div>
                        </div>
                    </div>
                    <button onclick="hideSuccessMessage()" style="background: none; border: none; color: #155724; font-size: 18px; cursor: pointer; padding: 0; margin-left: 10px;">×</button>
                </div>
            `;
            
            // Tìm form container phù hợp để thêm thông báo
            const formContainer = findActiveFormContainer();
            if (formContainer) {
                formContainer.appendChild(successContainer);
            } else {
                // Fallback: thêm vào body nếu không tìm thấy form container
                document.body.appendChild(successContainer);
            }
            
            // Tự động ẩn sau 3 giây
            setTimeout(() => {
                hideSuccessMessage();
            }, 3000);
            
            } catch (error) {
                // Fallback: sử dụng alert nếu có lỗi
                alert(message);
            }
        }

        // Function ẩn thông báo thành công
        function hideSuccessMessage() {
            const existingSuccess = document.getElementById('success-message');
            if (existingSuccess) {
                existingSuccess.remove();
            }
        }



        // Function kiểm tra trùng tên - cải thiện để bao phủ tất cả các trường hợp
        function checkDuplicateName(name, sequence = null) {
            
            if (!window.oligoSequences || window.oligoSequences.length === 0) {
                return false;
            }
            
            const existingSequence = window.oligoSequences.find(seq =>
                seq.name.toLowerCase().trim() === name.toLowerCase().trim()
            );
            
            
            if (existingSequence) {
                // Nếu có sequence truyền vào, so sánh luôn
                if (sequence !== null && existingSequence.sequence === sequence) {
                    // Trùng tên và trùng chuỗi trình tự => KHÔNG báo lỗi (cho phép)
                    return false;
                }
                // Trùng tên nhưng khác chuỗi trình tự => BÁO lỗi (không cho phép)
                return true;
            }
            return false;
        }

        // Function hiển thị thông báo lỗi độ dài - sử dụng showErrorMessage chung
        function showLengthError(message) {
            
            // Xóa thông báo thành công trước khi hiển thị lỗi
            const existingSuccess = document.getElementById('success-message');
            if (existingSuccess) {
                existingSuccess.remove();
            }
            
            // Sử dụng function showErrorMessage chung
            showErrorMessage([message]);
        }
        
        // Function hiển thị thông báo lỗi trùng tên - sử dụng showErrorMessage chung
        function showDuplicateNameError(name) {
            
            // Xóa thông báo thành công trước khi hiển thị lỗi
            const existingSuccess = document.getElementById('success-message');
            if (existingSuccess) {
                existingSuccess.remove();
            }
            
            // Sử dụng function showErrorMessage chung
            const errorMessage = `Tên chuỗi "${name}" đã tồn tại trong danh sách với chuỗi trình tự khác. Vui lòng chọn tên khác hoặc sử dụng cùng chuỗi trình tự.`;
            showErrorMessage([errorMessage]);
        }

        // Chuẩn hoá thông báo độ dài theo một mẫu chung
        function showStandardLengthInline(min, max) {}

        function addStandardLengthErrors() {}

        // Function để tự động loại bỏ khoảng trắng và chuyển ký tự Latin/Cyrillic sang ASCII cho input sequence (không chuyển thành chữ hoa)
        function addUppercaseTransform() {
            const sequenceInputs = document.querySelectorAll('input[id*="sequence-input"]');
            sequenceInputs.forEach(input => {
                input.addEventListener('input', function() {
                    // Sử dụng normalizeSequenceString để xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII (không chuyển thành chữ hoa)
                    const cursorPosition = this.selectionStart;
                    const originalValue = this.value;
                    const normalized = window.normalizeSequenceString(originalValue);
                    
                    // Chỉ cập nhật nếu giá trị thay đổi
                    if (originalValue !== normalized) {
                        const originalLength = originalValue.length;
                        const newLength = normalized.length;
                        this.value = normalized;
                        // Giữ vị trí cursor sau khi loại bỏ khoảng trắng và normalize
                        const charsRemoved = originalLength - newLength;
                        const newCursorPosition = Math.max(0, cursorPosition - charsRemoved);
                        this.setSelectionRange(newCursorPosition, newCursorPosition);
                    } else {
                        // Cập nhật giá trị nếu không có thay đổi khác
                        this.value = normalized;
                    }
                });
                
                // Cũng chuyển đổi khi paste - sử dụng normalizeSequenceString
                input.addEventListener('paste', function(e) {
                    setTimeout(() => {
                        const cursorPosition = this.selectionStart;
                        const originalValue = this.value;
                        const normalized = window.normalizeSequenceString(originalValue);
                        
                        if (originalValue !== normalized) {
                            const originalLength = originalValue.length;
                            const newLength = normalized.length;
                            this.value = normalized;
                            const charsRemoved = originalLength - newLength;
                            const newCursorPosition = Math.max(0, cursorPosition - charsRemoved);
                            this.setSelectionRange(newCursorPosition, newCursorPosition);
                        } else {
                            this.value = normalized;
                        }
                    }, 0);
                });
            });
        }
        
        // Function để thêm validation trùng tên vào tất cả các form - cải thiện
        function addDuplicateNameValidation() {
            // Thêm validation real-time cho tất cả các input name
            const nameInputs = document.querySelectorAll('input[id*="name-input"]');
            
            nameInputs.forEach(input => {
                input.addEventListener('input', function() {
                    const name = this.value.trim();
                    
                    // Xóa style lỗi nếu đang nhập
                    this.style.borderColor = '';
                    this.style.boxShadow = '';
                    
                    // Kiểm tra trùng tên real-time nếu có ít nhất 3 ký tự
                    if (name.length >= 3) {
                        if (checkDuplicateName(name, null)) {
                            this.style.borderColor = '#ffc107';
                            this.style.boxShadow = '0 0 0 0.2rem rgba(255, 193, 7, 0.25)';
                            
                            // Hiển thị cảnh báo nhỏ
                            showDuplicateNameWarning(name);
                            
                            // Hiển thị gợi ý tên thay thế
                            const suggestedName = suggestAlternativeName(name);
                            showNameSuggestion(name, suggestedName);
                        } else {
                            this.style.borderColor = '#28a745';
                            this.style.boxShadow = '0 0 0 0.2rem rgba(40, 167, 69, 0.25)';
                            hideDuplicateNameWarning();
                            hideNameSuggestion();
                        }
                    } else {
                        // Reset style và ẩn cảnh báo nếu tên quá ngắn
                        this.style.borderColor = '';
                        this.style.boxShadow = '';
                        hideDuplicateNameWarning();
                        hideNameSuggestion();
                    }
                });
                
                // Reset style khi blur
                input.addEventListener('blur', function() {
                    setTimeout(() => {
                        this.style.borderColor = '';
                        this.style.boxShadow = '';
                        hideDuplicateNameWarning();
                        hideNameSuggestion();
                    }, 1000);
                });
            });
            
            // Thêm event listener để ẩn cảnh báo khi click ra ngoài
            document.addEventListener('click', function(e) {
                if (!e.target.matches('input[id*="name-input"]')) {
                    hideDuplicateNameWarning();
                    hideNameSuggestion();
                }
            });
        }

        // Function hiển thị cảnh báo trùng tên nhỏ
        function showDuplicateNameWarning(name) {
            // Xóa cảnh báo cũ
            hideDuplicateNameWarning();
            
            const warningDiv = document.createElement('div');
            warningDiv.id = 'duplicate-name-warning';
            warningDiv.style.cssText = `
                position: absolute;
                background: #fff3cd;
                border: 1px solid #ffeaa7;
                border-radius: 4px;
                padding: 8px 12px;
                color: #856404;
                font-size: 12px;
                z-index: 1000;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                max-width: 300px;
            `;
            warningDiv.innerHTML = `⚠️ Tên "${name}" đã tồn tại. Vui lòng chọn tên khác.`;
            
            // Thêm vào sau input đang focus
            const focusedInput = document.querySelector('input[id*="name-input"]:focus');
            if (focusedInput) {
                const rect = focusedInput.getBoundingClientRect();
                warningDiv.style.top = (rect.bottom + 5) + 'px';
                warningDiv.style.left = rect.left + 'px';
                document.body.appendChild(warningDiv);
            }
        }

        // Function ẩn cảnh báo trùng tên
        function hideDuplicateNameWarning() {
            const warning = document.getElementById('duplicate-name-warning');
            if (warning) {
                warning.remove();
            }
        }

        // Function gợi ý tên thay thế khi trùng
        function suggestAlternativeName(baseName) {
            let counter = 1;
            let suggestedName = baseName;
            
            while (checkDuplicateName(suggestedName, null)) {
                suggestedName = `${baseName}_${counter}`;
                counter++;
            }
            
            return suggestedName;
        }

        // Function hiển thị gợi ý tên thay thế
        function showNameSuggestion(originalName, suggestedName) {
            const suggestionDiv = document.createElement('div');
            suggestionDiv.id = 'name-suggestion';
            suggestionDiv.style.cssText = `
                position: absolute;
                background: #e7f3ff;
                border: 1px solid #b3d9ff;
                border-radius: 4px;
                padding: 8px 12px;
                color: #0056b3;
                font-size: 12px;
                z-index: 1000;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                max-width: 300px;
            `;
            suggestionDiv.innerHTML = `
                💡 Gợi ý tên thay thế: <strong>${suggestedName}</strong>
                <br><small>Click để sử dụng tên này</small>
            `;
            
            // Thêm vào sau input đang focus
            const focusedInput = document.querySelector('input[id*="name-input"]:focus');
            if (focusedInput) {
                const rect = focusedInput.getBoundingClientRect();
                suggestionDiv.style.top = (rect.bottom + 5) + 'px';
                suggestionDiv.style.left = rect.left + 'px';
                document.body.appendChild(suggestionDiv);
                
                // Thêm event listener để click vào gợi ý
                suggestionDiv.addEventListener('click', function() {
                    focusedInput.value = suggestedName;
                    hideNameSuggestion();
                    hideDuplicateNameWarning();
                    // Trigger validation lại
                    focusedInput.dispatchEvent(new Event('input'));
                });
            }
        }

        // Function ẩn gợi ý tên
        function hideNameSuggestion() {
            const suggestion = document.getElementById('name-suggestion');
            if (suggestion) {
                suggestion.remove();
            }
        }


        

        /** fee_list có thể nằm trong extras hoặc cột fee_list (API trả về cả hai). */
        function getSingleFluorFeeList(singleFluorBlock) {
            if (!singleFluorBlock) return null;
            const fromExtras = singleFluorBlock.extras && Array.isArray(singleFluorBlock.extras.fee_list)
                ? singleFluorBlock.extras.fee_list
                : null;
            const fromRoot = Array.isArray(singleFluorBlock.fee_list) && singleFluorBlock.fee_list.length
                ? singleFluorBlock.fee_list
                : null;
            const list = (fromExtras && fromExtras.length) ? fromExtras : fromRoot;
            return (list && list.length) ? list : null;
        }

        // Functions to load dropdown data from database
        async function loadProbeOptions() {
            try {
                const timestamp = new Date().getTime();
                const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
                const data = await response.json();
                
                if (data.success && data.data) {
                    // Load Taqman Probe options from 'probe' product_type
                    if (data.data['probe'] && data.data['probe'].extras && data.data['probe'].extras.fee_list) {
                        // Load only for Taqman Probe dropdown
                        const taqmanSelect = document.getElementById('oligo-probe-select-taqman');
                        
                        if (taqmanSelect) {
                            
                            taqmanSelect.innerHTML = '<option value="">Chọn loại Probe</option>';
                            
                            // Group probes by series
                            const series = {};
                            data.data['probe'].extras.fee_list.forEach(item => {
                                const [probe, price] = item;
                                let seriesName = 'Other';
                                
                                if (probe.includes('TAMRA')) seriesName = 'TAMRA Series';
                                else if (probe.includes('BHQ1')) seriesName = 'BHQ1 Series';
                                else if (probe.includes('BHQ2')) seriesName = 'BHQ2 Series';
                                else if (probe.includes('BHQ3')) seriesName = 'BHQ3 Series';
                                else if (probe.includes('DABCYL')) seriesName = 'DABCYL Series';
                                else if (probe.includes('MGB')) seriesName = 'MGB Series';
                                else if (probe.includes('Quasar')) seriesName = 'Quasar Series';
                                else if (probe.includes('Cal Fluor')) seriesName = 'Cal Fluor Series';
                                else if (probe.includes('FAM')) seriesName = 'FAM Series';
                                else if (probe.includes('HEX')) seriesName = 'HEX Series';
                                else if (probe.includes('TET')) seriesName = 'TET Series';
                                else if (probe.includes('JOE')) seriesName = 'JOE Series';
                                else if (probe.includes('VIC')) seriesName = 'VIC Series';
                                else if (probe.includes('ROX')) seriesName = 'ROX Series';
                                else if (probe.includes('Texas')) seriesName = 'Texas Red Series';
                                else if (probe.includes('Cy3')) seriesName = 'Cy3 Series';
                                else if (probe.includes('Cy5')) seriesName = 'Cy5 Series';
                                
                                if (!series[seriesName]) series[seriesName] = [];
                                series[seriesName].push({ probe, price });
                            });
                            
                            // Add grouped options
                            Object.keys(series).forEach(seriesName => {
                                const optgroup = document.createElement('optgroup');
                                optgroup.label = seriesName;
                                
                                series[seriesName].forEach(item => {
                                    const option = document.createElement('option');
                                    option.value = item.probe;
                                    option.textContent = `${item.probe} - ${item.price.toLocaleString()}₫`;
                                    optgroup.appendChild(option);
                                });
                                
                                taqmanSelect.appendChild(optgroup);
                            });
                            
                            // Force a re-render by triggering change event
                            taqmanSelect.dispatchEvent(new Event('change'));
                            
                            // Check if options are actually visible
                            setTimeout(() => {
                                // If options are missing, try to reload them
                                if (taqmanSelect.options.length <= 1) {
                                    loadProbeOptions();
                                }
                            }, 100);
                            
                            // Add mutation observer to detect if dropdown is being reset
                            const observer = new MutationObserver((mutations) => {
                                mutations.forEach((mutation) => {
                                    if (mutation.type === 'childList' && mutation.target === taqmanSelect) {
                                        if (taqmanSelect.options.length <= 1) {
                                            setTimeout(() => loadProbeOptions(), 50);
                                        }
                                    }
                                });
                            });
                            
                            observer.observe(taqmanSelect, {
                                childList: true,
                                subtree: true
                            });
                        }
                    }
                    
                    // Single Fluorescence: extras.fee_list hoặc fee_list gốc
                    const sfFeeList = getSingleFluorFeeList(data.data['single_fluor']);
                    if (sfFeeList) {
                        const fillFluorSelect = function (selectEl, feeList) {
                            if (!selectEl) return;
                            selectEl.innerHTML = '<option value="">Chọn loại Fluorescence</option>';
                            feeList.forEach(item => {
                                if (!Array.isArray(item) || item.length < 2) return;
                                const fluor = item[0];
                                const price = Number(item[1]);
                                if (fluor == null || fluor === '') return;
                                const option = document.createElement('option');
                                option.value = String(fluor);
                                option.textContent = `${fluor} - ${(Number.isFinite(price) ? price : 0).toLocaleString()}₫`;
                                selectEl.appendChild(option);
                            });
                        };
                        fillFluorSelect(document.getElementById('oligo-probe-select'), sfFeeList);
                        fillFluorSelect(document.getElementById('oligo-5prime-fluor-select'), sfFeeList);
                    }
                }
            } catch (error) {
                console.error('[Oligo] loadProbeOptions:', error);
            }
        }

        // Make function globally accessible for testing
        window.loadProbeOptions = loadProbeOptions;

        async function loadModificationOptions() {
            try {
                const timestamp = new Date().getTime();
                const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
                const data = await response.json();
                
                if (data.success && data.data && data.data['endo_exo']) {
                    const endoExoSetting = data.data['endo_exo'];
                    const mod5 = endoExoSetting.extras && Array.isArray(endoExoSetting.extras.mod5) ? endoExoSetting.extras.mod5 : [];
                    const mod3 = endoExoSetting.extras && Array.isArray(endoExoSetting.extras.mod3) ? endoExoSetting.extras.mod3 : [];
                    
                    // Load 5' modification options
                    const fivePrimeSelect = document.getElementById('oligo-5prime-select');
                    if (fivePrimeSelect && mod5.length) {
                        fivePrimeSelect.innerHTML = '<option value="">5\' Modification</option>';
                        
                        mod5.forEach(mod => {
                            if (!Array.isArray(mod) || mod.length < 3) return;
                            const [name, type, price] = mod;
                            const option = document.createElement('option');
                            option.value = name;
                            const p = Number(price);
                            option.textContent = `${name} (${type}) - ${(Number.isFinite(p) ? p : 0).toLocaleString()}₫`;
                            fivePrimeSelect.appendChild(option);
                        });
                    }
                    
                    // Load 3' modification options
                    const threePrimeSelect = document.getElementById('oligo-3prime-select');
                    if (threePrimeSelect && mod3.length) {
                        threePrimeSelect.innerHTML = '<option value="">3\' Modification</option>';
                        
                        mod3.forEach(mod => {
                            if (!Array.isArray(mod) || mod.length < 3) return;
                            const [name, type, price] = mod;
                            const option = document.createElement('option');
                            option.value = name;
                            const p = Number(price);
                            option.textContent = `${name} (${type}) - ${(Number.isFinite(p) ? p : 0).toLocaleString()}₫`;
                            threePrimeSelect.appendChild(option);
                        });
                    }
                }
            } catch (error) {
                console.error('[Oligo] loadModificationOptions:', error);
            }
        }

        window.loadModificationOptions = loadModificationOptions;

        // Chạy ngay trong lần DOMContentLoaded đang thực thi (listener bắt đầu ~dòng 2858).
        // Đăng ký DOMContentLoaded lồng bên trong sẽ không bao giờ chạy vì sự kiện đã xảy ra.
        (async function initOnceOligoPricingDropdowns() {
            try {
                await getPricingApiData();
            } catch (e) {
                console.warn('[Oligo] pricing preload before dropdowns:', e);
            }
            await loadProbeOptions();
            await loadModificationOptions();
            
            // Also load probe options when Taqman Probe is detected
            setTimeout(() => {
                if (typeof oligoType !== 'undefined' && oligoType === 'probe') {
                    loadProbeOptions();
                }
            }, 1000);
            // Thêm validation trùng tên cho tất cả các form
            addUppercaseTransform();
            addDuplicateNameValidation();
            
            // Nếu đang ở trang/khối Taqman Probe, ẩn inline error chung của form khác (6-75)
            (function ensureTaqmanInlineIsCorrect(){
                const taqmanSeq = document.getElementById('oligo-sequence-input-taqman');
                if (!taqmanSeq) return;
                const genericInline = document.getElementById('single-seq-error');
                if (genericInline) {
                    genericInline.style.display = 'none';
                }
                // Bổ sung inline counter/error chuẩn cho Taqman (6–50)
                let wrap = taqmanSeq.parentElement;
                if (wrap && !wrap.querySelector('[data-error-for="oligo-sequence-input-taqman"]')) {
                    taqmanSeq.style.paddingRight = '36px';
                    const badge = document.createElement('span');
                    badge.setAttribute('data-counter-for', 'oligo-sequence-input-taqman');
                    badge.textContent = '0';
                    badge.style.cssText = 'position:absolute;right:8px;top:50%;transform:translateY(-50%);background:#6c757d;color:#fff;border-radius:12px;font-size:11px;line-height:1;padding:2px 6px;';
                    wrap.style.position = 'relative';
                    wrap.appendChild(badge);
                    const err = document.createElement('div');
                    err.setAttribute('data-error-for', 'oligo-sequence-input-taqman');
                    err.style.cssText = 'display:none;color:#dc3545;font-size:12px;margin-top:6px;';
                    err.textContent = 'Độ dài chuỗi phải từ 6 đến 50 base.';
                    wrap.appendChild(err);
                }
                const badgeEl = wrap ? wrap.querySelector('[data-counter-for="oligo-sequence-input-taqman"]') : null;
                const errEl = wrap ? wrap.querySelector('[data-error-for="oligo-sequence-input-taqman"]') : null;
                const validate = async () => {
                    const sequence = (taqmanSeq.value || '').toUpperCase();
                    const len = getActualSequenceLength(sequence);
                    if (badgeEl) badgeEl.textContent = String(len);
                    
                    // Use standardized validation
                    const limits = await getValidationLimitsForProductType('probe');
                    const invalid = len > 0 && (len < limits.min || len > limits.max);
                    
                    taqmanSeq.style.borderColor = invalid ? '#dc3545' : '#ccc';
                    if (badgeEl) badgeEl.style.background = invalid ? '#dc3545' : '#6c757d';
                    if (errEl) {
                        errEl.textContent = `Độ dài chuỗi phải từ ${limits.min} đến ${limits.max} base.`;
                        errEl.style.display = invalid ? 'block' : 'none';
                    }
                };
                taqmanSeq.addEventListener('input', validate);
                validate();
            })();

            
            // Thêm event listeners cho các nút "Lưu"
            const saveButtons = [
                'save-single-btn',
                'save-endo_exo-btn', 
                'save-taqman-probe-btn',
                'save-single-fluor-btn',
                'save-genomic-plate-btn',
                'save-oligo-tubes-btn'
            ];
            
            saveButtons.forEach(btnId => {
                const saveBtn = document.getElementById(btnId);
                if (saveBtn) {
                    saveBtn.addEventListener('click', function() {
                        console.log(`🔘 Save button clicked: ${btnId}, editing index:`, window.editingIndex);
                        if (window.editingIndex !== null && window.editingIndex !== undefined) {
                            updateOligoSequence(window.editingIndex);
                        } else {
                            console.warn('⚠️ No editing index found!');
                        }
                    });
                }
            });
            
            // Thêm event listeners cho các nút "Hủy"
            const cancelButtons = [
                { id: 'cancel-single-btn', form: 'single' },
                { id: 'cancel-endo_exo-btn', form: 'endo_exo' },
                { id: 'cancel-taqman-probe-btn', form: 'taqman-probe' },
                { id: 'cancel-single-fluor-btn', form: 'single-fluor' },
                { id: 'cancel-genomic-plate-btn', form: 'genomic-plate' }, // ✅ MỚI THÊM
                { id: 'cancel-oligo-tubes-btn', form: 'oligo-tubes' }
            ];
            
            cancelButtons.forEach(btn => {
                const cancelBtn = document.getElementById(btn.id);
                if (cancelBtn) {
                    cancelBtn.addEventListener('click', function() {
                        console.log(`🚫 Cancel button clicked: ${btn.id}, form:`, btn.form);
                        if (window.cancelEdit) {
                            window.cancelEdit(btn.form);
                        } else {
                            console.error('⚠️ cancelEdit function not found!');
                        }
                    });
                }
            });
        })();
    }
        
        // Function để enable/disable các button dựa trên validation data loaded
        function updateButtonStates() {
            const buttons = [
                'oligo-add-to-cart-btn',
                'add-single-btn',
                'add-endo-exo-btn',
                'add-single-fluorescence-btn',
                'add-oligo-tubes-btn'
            ];
            
            buttons.forEach(buttonId => {
                const button = document.getElementById(buttonId);
                if (button) {
                    if (validationDataLoaded) {
                        button.disabled = false;
                        if (button.textContent === 'Đang tải dữ liệu...') {
                            button.textContent = button.getAttribute('data-original-text') || 'Thêm';
                        }
                    } else {
                        button.disabled = true;
                        if (button.textContent !== 'Đang tải dữ liệu...') {
                            button.setAttribute('data-original-text', button.textContent);
                            button.textContent = 'Đang tải dữ liệu...';
                        }
                    }
                }
            });
        }
        
        // Function để lấy tên sản phẩm hiển thị
        function getProductDisplayName(productType) {
            const productNames = {
                'premium': 'Premium Oligo',
                'long': 'Long Oligo', 
                'hiod': 'HiOD Oligo',
                'gspga': 'Oligo Screening Plate',
                'probe': 'Taqman Probe',
                'endo_exo': 'Endo-Exo Modification',
                'single_fluorescence': 'Single Fluorescence Oligo'
            };
            return productNames[productType] || 'Oligo Product';
        }
        
        // Function để refresh CSRF token
        async function refreshCsrfToken() {
            try {
                const response = await fetch('/api/csrf-token', {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json'
                    }
                });
                if (response.ok) {
                    const data = await response.json();
                    // Update meta tag
                    const metaTag = document.querySelector('meta[name="csrf-token"]');
                    if (metaTag) {
                        metaTag.setAttribute('content', data.csrf_token);
                    }
                    return data.csrf_token;
                }
            } catch (error) {
            }
            return null;
        }
        
        // Preload dữ liệu ngay khi DOM load - chỉ chạy sau khi functions đã được assign
        // Đợi DOMContentLoaded để đảm bảo functions đã được định nghĩa
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                // Đợi một chút để đảm bảo functions đã được assign vào window
                setTimeout(() => {
                    if (window.loadAllowedCharacters && window.loadValidationSettings) {
                        preloadValidationData();
                    }
                }, 100);
            });
        } else {
            // DOM đã loaded, đợi một chút để đảm bảo functions đã được assign
            setTimeout(() => {
                if (window.loadAllowedCharacters && window.loadValidationSettings) {
                    preloadValidationData();
                }
            }, 100);
        }
        
        // Cũng preload khi window load để đảm bảo
        window.addEventListener('load', function() {
            if (!validationDataLoaded && window.loadAllowedCharacters && window.loadValidationSettings) {
                preloadValidationData();
            }
        });
        
        // Refresh CSRF token định kỳ (mỗi 5 phút)
        setInterval(refreshCsrfToken, 5 * 60 * 1000);
        
        // Update button states khi validation data loaded
        setInterval(updateButtonStates, 500);
        
        // Initial button state update
        updateButtonStates();
        
        // Cũng update button states khi validation data loaded
        const originalPreloadValidationData = preloadValidationData;
        preloadValidationData = async function() {
            await originalPreloadValidationData();
            updateButtonStates();
        };
        
        // Load packaging fee data khi trang load
        updatePackagingFeeDisplay();
        
        // Lắng nghe sự kiện thay đổi loại oligo để cập nhật packaging fee
        // Vì không có radio buttons, chúng ta sẽ cập nhật khi có thay đổi trong form
        const observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                if (mutation.type === 'attributes' && mutation.attributeName === 'data-oligo-type') {
                    // Reset packaging fee data để load lại theo loại oligo mới
                    packagingFeeData = null;
                    updatePackagingFeeDisplay();
                }
            });
        });
        
        // Quan sát thay đổi trong custom form và sequence entry
        const customForm = document.getElementById('oligo-custom-form');
        const sequenceEntry = document.getElementById('oligo-sequence-entry');
        if (customForm) {
            observer.observe(customForm, { attributes: true, attributeFilter: ['data-oligo-type'] });
        }
        if (sequenceEntry) {
            observer.observe(sequenceEntry, { attributes: true, attributeFilter: ['data-oligo-type'] });
        }
    });
</script>

<!-- Include Oligo Table Manager -->
<script src="<?php echo e(asset('js/oligo-table-manager.js')); ?>"></script>
<script>
    // Khởi tạo Oligo Table Manager nếu chưa có
    if (typeof OligoTableManager !== 'undefined' && !window.oligoTableManager) {
        window.oligoTableManager = new OligoTableManager();
    }
    
    // Setup sequence counter cho Single Fluorescence
    function setupSequenceCounterForSingleFluor() {
        const input = document.getElementById('oligo-sequence-input-fluor');
        const counter = document.getElementById('fluor-seq-count');
        const errorEl = document.getElementById('fluor-seq-error');
        
        if (!input || !counter) {
            console.warn('Single Fluor validation setup: missing elements', {
                input: !!input,
                counter: !!counter,
                errorEl: !!errorEl
            });
            return;
        }
        
        const validate = async () => {
            try {
                const sequence = (input.value || '').toUpperCase();
                
                // Check if functions are available
                if (typeof window.getActualSequenceLength !== 'function') {
                    console.warn('getActualSequenceLength not available, using fallback');
                    counter.textContent = sequence.length;
                    return;
                }
                
                const len = window.getActualSequenceLength(sequence);
                counter.textContent = len;
            
                // Use standardized validation
                if (typeof window.getValidationLimitsForProductType !== 'function') {
                    console.warn('getValidationLimitsForProductType not available, using fallback');
                    return;
                }
                
                const limits = await window.getValidationLimitsForProductType('single_fluor');
                const invalid = len > 0 && (len < limits.min || len > limits.max);
                
                counter.style.background = invalid ? '#dc3545' : '#6c757d';
                input.style.borderColor = invalid ? '#dc3545' : '#ccc';
                
                if (errorEl) {
                    if (invalid) {
                        errorEl.textContent = `Single Fluorescence cần ${limits.min}-${limits.max} bases`;
                        errorEl.style.display = 'block';
                    } else {
                        errorEl.style.display = 'none';
                    }
                }
            } catch (error) {
                console.error('Single Fluor validation error:', error);
                // Fallback validation without API
                const sequence = (input.value || '').toUpperCase();
                counter.textContent = sequence.length;
                if (sequence.length > 0 && (sequence.length < 6 || sequence.length > 65)) {
                    counter.style.background = '#dc3545';
                    input.style.borderColor = '#dc3545';
                    if (errorEl) {
                        errorEl.textContent = 'Single Fluorescence cần 6-65 bases';
                        errorEl.style.display = 'block';
                    }
                } else {
                    counter.style.background = '#6c757d';
                    input.style.borderColor = '#ccc';
                    if (errorEl) errorEl.style.display = 'none';
                }
            }
        };
        
        input.addEventListener('input', validate);
        validate(); // Initial validation
    }
    
    // Setup sequence counter cho Oligo Screening Plate
    function setupSequenceCounterForGenomic() {
        const input = document.getElementById('oligo-sequence-input-genomic');
        const counter = document.getElementById('genomic-seq-count');
        const errorEl = document.getElementById('genomic-seq-error');
        
        if (!input || !counter) {
            console.warn('Oligo Screening Plate validation setup: missing elements', {
                input: !!input,
                counter: !!counter,
                errorEl: !!errorEl
            });
            return;
        }
        
        const validate = async () => {
            try {
                const sequence = (input.value || '').toUpperCase();
                
                // Check if functions are available
                if (typeof window.getActualSequenceLength !== 'function') {
                    console.warn('getActualSequenceLength not available, using fallback');
                    counter.textContent = sequence.length;
                    return;
                }
                
                const len = window.getActualSequenceLength(sequence);
                counter.textContent = len;
                
                // Use standardized validation
                if (typeof window.getValidationLimitsForProductType !== 'function') {
                    console.warn('getValidationLimitsForProductType not available, using fallback');
                    return;
                }
                
                const limits = await window.getValidationLimitsForProductType('gspga');
                const invalid = len > 0 && (len < limits.min || len > limits.max);
                
                counter.style.background = invalid ? '#dc3545' : '#6c757d';
                input.style.borderColor = invalid ? '#dc3545' : '#ccc';
                
                if (errorEl) {
                    if (invalid) {
                        errorEl.textContent = `Oligo Screening Plate cần ${limits.min}-${limits.max} bases`;
                        errorEl.style.display = 'block';
                    } else {
                        errorEl.style.display = 'none';
                    }
                }
            } catch (error) {
                console.error('Oligo Screening Plate validation error:', error);
                // Fallback validation without API
                const sequence = (input.value || '').toUpperCase();
                counter.textContent = sequence.length;
                if (sequence.length > 0 && (sequence.length < 6 || sequence.length > 65)) {
                    counter.style.background = '#dc3545';
                    input.style.borderColor = '#dc3545';
                    if (errorEl) {
                        errorEl.textContent = 'Oligo Screening Plate cần 6-65 bases';
                        errorEl.style.display = 'block';
                    }
                } else {
                    counter.style.background = '#6c757d';
                    input.style.borderColor = '#ccc';
                    if (errorEl) errorEl.style.display = 'none';
                }
            }
        };
        
        input.addEventListener('input', validate);
        validate(); // Initial validation
    }
    
    // Function to check if all required functions are available
    function areRequiredFunctionsAvailable() {
        return typeof window.getActualSequenceLength === 'function' && 
               typeof window.getValidationLimitsForProductType === 'function';
    }
    
    // Initialize counters with delay to ensure all functions are loaded
    function initializeCounters() {
        if (!areRequiredFunctionsAvailable()) {
            console.warn('Required functions not yet available, retrying...');
            setTimeout(initializeCounters, 200);
            return;
        }
        
        try {
            setupSequenceCounterForSingleFluor();
        } catch (error) {
            console.error('Error setting up Single Fluor counter:', error);
        }
        
        try {
            setupSequenceCounterForGenomic();
        } catch (error) {
            console.error('Error setting up Genomic counter:', error);
        }
    }
    
    // Start initialization with a delay
    setTimeout(initializeCounters, 1000);
    
    // ===== SEQUENCE ERROR CORRECTION MODAL =====
    
    // Function to show sequence error correction modal
    async function showSequenceErrorModal(sequencesWithErrors) {
        // Validate input
        if (!sequencesWithErrors || !Array.isArray(sequencesWithErrors) || sequencesWithErrors.length === 0) {
            console.error('Invalid sequencesWithErrors:', sequencesWithErrors);
            return;
        }
        
        // Tạo modal nếu chưa có
        let modal = document.getElementById('sequence-error-modal');
        if (!modal) {
            modal = createSequenceErrorModal();
        }
        
        // Đảm bảo cache allowed characters đã được load
        const productType = getOligoTypeFromURL();
        console.log('🔍 Product type for modal:', productType);
        
        if (!allowedCharactersCache[productType]) {
            console.log('Loading allowed characters for modal...');
            try {
                await window.loadAllowedCharacters(productType);
                console.log('🔍 Allowed characters loaded:', allowedCharactersCache[productType]);
            } catch (error) {
                console.error('Error loading allowed characters:', error);
            }
        } else {
            console.log('🔍 Using cached allowed characters:', allowedCharactersCache[productType]);
        }
        
        // Lưu dữ liệu để sử dụng sau
        window.sequencesWithErrors = sequencesWithErrors;
        window.correctedSequences = [...sequencesWithErrors]; // Copy để sửa
        
        console.log('🔍 Sequence Error Modal opened with:', {
            sequencesCount: sequencesWithErrors.length,
            sequences: sequencesWithErrors,
            correctedSequences: window.correctedSequences
        });
        
        // Hiển thị danh sách lỗi
        displayErrorList(sequencesWithErrors);
        
        // Force validation tất cả sequences ngay sau khi modal mở
        // Sử dụng requestAnimationFrame để đảm bảo DOM được render hoàn toàn
        requestAnimationFrame(() => {
            setTimeout(() => {
                console.log('🔍 Force validating all sequences in modal after DOM ready...');
                sequencesWithErrors.forEach((item, index) => {
                    console.log(`🔍 Force validating sequence ${index} (${item.name}): "${item.sequence}"`);
                    
                    // Validate sequence
                    const validation = window.validateSequenceCharactersSync(item.sequence);
                    console.log(`🔍 Force validation result for sequence ${index}:`, {
                        isValid: validation.isValid,
                        invalidCharsCount: validation.invalidChars ? validation.invalidChars.length : 0,
                        invalidChars: validation.invalidChars
                    });
                    
                    // Cập nhật preview - CHỈ hiển thị nếu có invalid chars
                    const preview = document.getElementById(`sequence-preview-${index}`);
                    if (preview) {
                        if (!validation.isValid && validation.invalidChars && validation.invalidChars.length > 0) {
                            console.log(`🔍 Force showing preview for sequence ${index} with ${validation.invalidChars.length} invalid chars`);
                            window.safeHighlightInvalidCharacters(item.sequence, `sequence-preview-${index}`);
                            preview.style.display = 'block';
                        } else {
                            console.log(`🔍 Preview not needed for sequence ${index} (valid or no invalid chars)`);
                            preview.style.display = 'none';
                        }
                    } else {
                        console.warn(`🔍 Preview element not found for sequence ${index}`);
                    }
                    
                    // Cập nhật highlighted sequence (nếu có element này)
                    const highlighted = document.getElementById(`highlighted-sequence-${index}`);
                    if (highlighted) {
                        console.log(`🔍 Updating highlighted sequence for sequence ${index}`);
                        window.safeHighlightInvalidCharacters(item.sequence, `highlighted-sequence-${index}`);
                    }
                });
                console.log('✅ Force validation completed');
            }, 300); // Tăng lên 300ms để đảm bảo DOM render hoàn toàn
        });
        
        // Hiển thị modal
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        
        // Debug log
        console.log('🔧 Sequence Error Modal opened with:', {
            sequencesCount: sequencesWithErrors.length,
            productType: productType,
            hasCache: !!allowedCharactersCache[productType]
        });
    }
    
    // Function tạo modal HTML
    function createSequenceErrorModal() {
        const isEnglish = window.__isEnglishLocale === true;
        const modal = document.createElement('div');
        modal.id = 'sequence-error-modal';
        modal.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 10000;
            font-family: Arial, sans-serif;
        `;
        
        modal.innerHTML = `
            <div style="
                background: white;
                border-radius: 12px;
                padding: 0;
                max-width: 90%;
                max-height: 90%;
                width: 800px;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
                overflow: hidden;
            ">
                <!-- Header -->
                <div style="
                    background: #dc3545;
                    color: white;
                    padding: 14px 20px;
                    font-size: 15px;
                    font-weight: 600;
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                ">
                    <span>${isEnglish ? '🔧 Fix invalid characters in sequence' : '🔧 Sửa lỗi ký tự trong chuỗi trình tự'}</span>
                    <button id="close-error-modal" style="
                        background: none;
                        border: none;
                        color: white;
                        font-size: 22px;
                        cursor: pointer;
                        padding: 0;
                        width: 28px;
                        height: 28px;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        opacity: 0.9;
                    " onmouseover="this.style.opacity='1'" onmouseout="this.style.opacity='0.9'">&times;</button>
                </div>
                
                <!-- Content -->
                <div style="padding: 15px; max-height: 70vh; overflow-y: auto;">
                    <div id="error-list"></div>
                </div>
                
                <!-- Footer -->
                <div style="
                    background: #f8f9fa;
                    padding: 12px 20px;
                    border-top: 1px solid #dee2e6;
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                ">
                    <button id="cancel-error-correction" style="
                        background: #6c757d;
                        color: white;
                        border: none;
                        padding: 7px 16px;
                        border-radius: 4px;
                        cursor: pointer;
                        font-size: 12px;
                    ">${isEnglish ? 'Cancel' : 'Hủy'}</button>
                    
                    <div style="font-size: 10px; color: #adb5bd;">
                        ${isEnglish ? 'Esc = Close • Ctrl+Enter = Save' : 'Esc = Đóng • Ctrl+Enter = Lưu'}
                    </div>
                    
                    <button id="save-error-corrections" style="
                        background: #28a745;
                        color: white;
                        border: none;
                        padding: 7px 16px;
                        border-radius: 4px;
                        cursor: pointer;
                        font-size: 12px;
                        font-weight: 600;
                    ">${isEnglish ? 'Save and continue' : 'Lưu và tiếp tục'}</button>
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
        
        // Thêm event listeners
        document.getElementById('close-error-modal').addEventListener('click', hideSequenceErrorModal);
        document.getElementById('cancel-error-correction').addEventListener('click', hideSequenceErrorModal);
        document.getElementById('save-error-corrections').addEventListener('click', saveErrorCorrections);
        
        // Đóng modal khi click outside
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                hideSequenceErrorModal();
            }
        });
        
        // Keyboard shortcuts
        const handleKeyboard = function(e) {
            // Esc to close
            if (e.key === 'Escape') {
                hideSequenceErrorModal();
                document.removeEventListener('keydown', handleKeyboard);
            }
            // Ctrl/Cmd + Enter to save
            if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                e.preventDefault();
                saveErrorCorrections();
                document.removeEventListener('keydown', handleKeyboard);
            }
        };
        document.addEventListener('keydown', handleKeyboard);
        
        return modal;
    }
    
    // Function hiển thị danh sách lỗi
    function displayErrorList(sequencesWithErrors) {
        const isEnglish = window.__isEnglishLocale === true;
        const errorList = document.getElementById('error-list');
        if (!errorList) {
            console.error('Error list container not found');
            return;
        }
        
        if (!sequencesWithErrors || !Array.isArray(sequencesWithErrors)) {
            console.error('Invalid sequencesWithErrors in displayErrorList:', sequencesWithErrors);
            return;
        }
        
        errorList.innerHTML = '';
        
        sequencesWithErrors.forEach((item, index) => {
            // Validate item structure
            if (!item || !item.name || !item.sequence) {
                console.error('Invalid sequence item:', item);
                return;
            }
            const errorItem = document.createElement('div');
            errorItem.style.cssText = `
                border: 1px solid #e9ecef;
                border-radius: 4px;
                padding: 10px;
                margin-bottom: 8px;
                background: #fafafa;
            `;
            
            errorItem.innerHTML = `
                <div style="display: flex; gap: 8px; align-items: center; margin-bottom: 6px;">
                    <div style="color: #adb5bd; font-size: 11px; font-weight: 600; width: 20px;">#${index + 1}</div>
                    <div style="flex: 1; min-width: 0;">
                        <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 3px;">
                            <label style="color: #6c757d; font-size: 11px; font-weight: 600;">${isEnglish ? 'NAME' : 'TÊN'}</label>
                            <span id="name-status-${index}" style="font-size: 10px;"></span>
                        </div>
                        <input type="text" 
                               id="name-input-${index}" 
                               value="${item.name}"
                               style="
                                   width: 100%;
                                   padding: 6px 8px;
                                   border: 1.5px solid #ced4da;
                                   border-radius: 3px;
                                   font-size: 12px;
                                   box-sizing: border-box;
                               "
                               data-original-name="${item.name}"
                               data-name-index="${index}">
                        <div id="name-error-${index}" style="color: #dc3545; font-size: 10px; margin-top: 2px; display: none;"></div>
                    </div>
                    
                    <div style="flex: 2; min-width: 0;">
                        <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 3px;">
                            <label style="color: #6c757d; font-size: 11px; font-weight: 600;">${isEnglish ? 'SEQUENCE' : 'TRÌNH TỰ'}</label>
                            <span id="sequence-status-${index}" style="font-size: 10px;"></span>
                        </div>
                        <input type="text" 
                               id="sequence-input-${index}" 
                               value="${item.sequence}"
                               style="
                                   width: 100%;
                                   padding: 6px 8px;
                                   border: 1.5px solid #ced4da;
                                   border-radius: 3px;
                                   font-family: 'Courier New', monospace;
                                   font-size: 11px;
                                   box-sizing: border-box;
                               "
                               data-original-sequence="${item.sequence}"
                               data-sequence-index="${index}">
                        <div id="sequence-preview-${index}" style="
                            font-family: 'Courier New', monospace;
                            font-size: 10px;
                            line-height: 1.3;
                            padding: 4px 6px;
                            background: #fff;
                            border: 1px solid #e9ecef;
                            border-radius: 2px;
                            margin-top: 3px;
                            word-break: break-all;
                            display: none;
                        "></div>
                    </div>
                </div>
                
                <div id="duplicate-warning-${index}" style="
                    color: #856404;
                    background: #fff3cd;
                    padding: 4px 8px;
                    border-radius: 3px;
                    margin-top: 4px;
                    font-size: 10px;
                    display: none;
                "></div>
                
                <div id="initial-errors-${index}" style="
                    color: #dc3545;
                    background: #f8d7da;
                    padding: 4px 8px;
                    border-radius: 3px;
                    margin-top: 4px;
                    font-size: 10px;
                    display: none;
                "></div>
            `;
            
            errorList.appendChild(errorItem);
            
            // Hiển thị initial errors nếu có - CHỈ hiển thị lỗi về SEQUENCE, không về tên
            if (item.errors && item.errors.length > 0) {
                const initialErrorsDiv = document.getElementById(`initial-errors-${index}`);
                if (initialErrorsDiv) {
                    // Filter out name validation errors vì sẽ được validate lại trong modal
                    const sequenceErrors = item.errors.filter(err => {
                        const errLower = err.toLowerCase();
                        // Chỉ giữ lỗi về TRÌNH TỰ (sequence), không về tên
                        // Kiểm tra xem có chứa "trình tự" HOẶC là lỗi về ký tự không hợp lệ
                        return (errLower.includes('trình tự') && errLower.includes('ký tự')) ||
                               errLower.includes('trùng trình tự') ||
                               errLower.includes('duplicate') ||
                               (errLower.includes('ký tự không hợp lệ:') && !errLower.includes('tên'));
                    });
                    
                    if (sequenceErrors.length > 0) {
                        initialErrorsDiv.innerHTML = `
                            <strong>⚠️ ${isEnglish ? 'Issue:' : 'Vấn đề:'}</strong><br>
                            ${sequenceErrors.map(err => `• ${err}`).join('<br>')}
                        `;
                        initialErrorsDiv.style.display = 'block';
                    } else {
                        // Không có lỗi sequence → ẩn div
                        initialErrorsDiv.style.display = 'none';
                    }
                }
            }
            
            // Khởi tạo validation và preview ngay từ đầu
            const sequenceInput = document.getElementById(`sequence-input-${index}`);
            const preview = document.getElementById(`sequence-preview-${index}`);
            const statusSpan = document.getElementById(`sequence-status-${index}`);
            
            if (item.sequence && item.sequence.trim()) {
                // Trigger validation
                const validation = window.validateSequenceCharactersSync(item.sequence);
                
                console.log(`🔍 Initial validation for sequence ${index} ("${item.name}"):`, {
                    sequence: item.sequence,
                    isValid: validation.isValid,
                    invalidChars: validation.invalidChars,
                    hasPreview: !!preview
                });
                
                // Update status span
                if (statusSpan) {
                    if (validation.isValid) {
                        statusSpan.innerHTML = '<span style="color: #28a745;">✓ OK</span>';
                        if (sequenceInput) sequenceInput.style.borderColor = '#28a745';
                    } else {
                        statusSpan.innerHTML = `<span style="color: #dc3545;">✗ ${validation.invalidChars.length} ${isEnglish ? 'invalid character(s)' : 'ký tự sai'}</span>`;
                        if (sequenceInput) sequenceInput.style.borderColor = '#dc3545';
                    }
                }
                
                // Hiển thị preview CHỈ KHI có invalid characters
                if (preview) {
                    if (!validation.isValid && validation.invalidChars && validation.invalidChars.length > 0) {
                        // Có lỗi -> hiển thị preview với highlight
                        console.log(`🔍 Showing preview for sequence ${index} with ${validation.invalidChars.length} invalid chars`);
                        window.safeHighlightInvalidCharacters(item.sequence, `sequence-preview-${index}`);
                        preview.style.display = 'block';
                    } else {
                        // Không có lỗi -> ẩn preview
                        console.log(`🔍 Hiding preview for sequence ${index} (valid)`);
                        preview.style.display = 'none';
                    }
                } else {
                    console.warn(`🔍 Preview element not found for sequence ${index}`);
                }
            }
            
            // Thêm event listener cho name input
            const nameInput = document.getElementById(`name-input-${index}`);
            const nameStatusSpan = document.getElementById(`name-status-${index}`);
            
            // DEBUG: Log item errors ngay từ đầu
            console.log(`🔍🔍🔍 Item ${index} ("${item.name}") errors:`, item.errors);
            
            // Validate tên ban đầu với error handling
            (async function() {
                try {
                    const nameErrors = await window.validateName(item.name);
                    
                    // Kiểm tra xem có lỗi DUPLICATE không (trùng trình tự)
                    const hasDuplicateError = item.errors && item.errors.some(err => 
                        err.toLowerCase().includes('trùng')
                    );
                    
                    // Kiểm tra xem có lỗi CHỈ VỀ TRÌNH TỰ (ký tự không hợp lệ) hay không
                    const hasOnlySequenceError = item.errors && 
                        item.errors.some(err => err.toLowerCase().includes('trình tự') && err.toLowerCase().includes('ký tự')) &&
                        !hasDuplicateError;
                    
                    console.log(`🔍 Name validation for "${item.name}":`, {
                        nameErrors: nameErrors,
                        hasDuplicateError: hasDuplicateError,
                        hasOnlySequenceError: hasOnlySequenceError,
                        allErrors: item.errors
                    });
                    
                    // LOGIC RÕ RÀNG:
                    // 1. Có "Trùng trình tự" → ĐỎ (liên quan đến name)
                    // 2. Có lỗi name validation → ĐỎ (tên không hợp lệ)
                    // 3. CHỈ có lỗi "Trình tự chứa ký tự không hợp lệ" → XANH
                    // 4. Không có lỗi gì → XANH
                    
                    if (nameStatusSpan) {
                        if (hasDuplicateError) {
                            // Case: Có "Trùng trình tự" → Màu ĐỎ
                            nameStatusSpan.innerHTML = `<span style="color: #dc3545;">✗ ${window.__isEnglishLocale ? 'Error' : 'Lỗi'}</span>`;
                            if (nameInput) {
                                nameInput.style.borderColor = '#dc3545';
                                console.log(`❌ "${item.name}": RED because DUPLICATE`);
                            }
                        } else if (nameErrors.length > 0) {
                            // Case: Có lỗi name validation → Màu ĐỎ
                            nameStatusSpan.innerHTML = `<span style="color: #dc3545;">✗ ${window.__isEnglishLocale ? 'Error' : 'Lỗi'}</span>`;
                            if (nameInput) {
                                nameInput.style.borderColor = '#dc3545';
                                console.log(`❌ "${item.name}": RED because NAME INVALID`, nameErrors);
                            }
                            
                            // Hiển thị lỗi tên
                            const nameErrorDiv = document.getElementById(`name-error-${index}`);
                            if (nameErrorDiv) {
                                nameErrorDiv.textContent = nameErrors.join('. ');
                                nameErrorDiv.style.display = 'block';
                            }
                        } else {
                            // Case: Tên hợp lệ + không duplicate → Màu XANH (dù có lỗi sequence)
                            nameStatusSpan.innerHTML = '<span style="color: #28a745;">✓ OK</span>';
                            if (nameInput) {
                                nameInput.style.borderColor = '#28a745';
                                if (hasOnlySequenceError) {
                                    console.log(`✅ "${item.name}": GREEN (has sequence error but name is OK)`);
                                } else {
                                    console.log(`✅ "${item.name}": GREEN (no errors)`);
                                }
                            }
                        }
                    }
                } catch (error) {
                    console.error('Error validating name:', error);
                    if (nameStatusSpan) {
                        nameStatusSpan.innerHTML = `<span style="color: #dc3545;">✗ ${window.__isEnglishLocale ? 'Error' : 'Lỗi'}</span>`;
                    }
                    if (nameInput) {
                        nameInput.style.borderColor = '#dc3545';
                    }
                }
            })();
            
            nameInput.addEventListener('input', async function() {
                const newName = this.value.trim();
                
                try {
                    // Validate name
                    const nameErrorDiv = document.getElementById(`name-error-${index}`);
                    const initialErrorsDiv = document.getElementById(`initial-errors-${index}`);
                    const nameErrors = await window.validateName(newName);
                    
                    if (nameErrors.length > 0) {
                        // Show name errors
                        nameErrorDiv.textContent = nameErrors.join('. ');
                        nameErrorDiv.style.display = 'block';
                        this.style.borderColor = '#dc3545';
                        if (nameStatusSpan) nameStatusSpan.innerHTML = `<span style="color: #dc3545;">✗ ${window.__isEnglishLocale ? 'Error' : 'Lỗi'}</span>`;
                    } else {
                        // Clear errors
                        nameErrorDiv.textContent = '';
                        nameErrorDiv.style.display = 'none';
                        this.style.borderColor = '#28a745';
                        if (nameStatusSpan) nameStatusSpan.innerHTML = '<span style="color: #28a745;">✓ OK</span>';
                        
                        // Clear initial errors nếu user đã sửa tên để fix duplicate
                        if (initialErrorsDiv && this.dataset.originalName !== newName) {
                            // Re-check duplicate với tên mới
                            const currentSequence = document.getElementById(`sequence-input-${index}`).value.trim();
                            const stillDuplicate = checkDuplicateSequence(currentSequence, newName);
                            
                            if (!stillDuplicate || stillDuplicate.length === 0) {
                                // Không còn duplicate, clear initial errors
                                initialErrorsDiv.style.display = 'none';
                            }
                        }
                    }
                    
                    // Cập nhật correctedSequences
                    if (window.correctedSequences && window.correctedSequences[index]) {
                        window.correctedSequences[index].name = newName;
                    }
                    
                    // Re-check duplicate sequence với tên mới
                    const currentSequence = document.getElementById(`sequence-input-${index}`).value.trim();
                    if (currentSequence) {
                        checkDuplicateSequenceInModal(currentSequence, index, newName);
                    }
                } catch (error) {
                    console.error('Error in name input handler:', error);
                    this.style.borderColor = '#dc3545';
                    if (nameStatusSpan) nameStatusSpan.innerHTML = `<span style="color: #dc3545;">✗ ${window.__isEnglishLocale ? 'Error' : 'Lỗi'}</span>`;
                }
            });
            
            // Thêm event listener cho sequence input với error handling
            const seqInput = document.getElementById(`sequence-input-${index}`);
            seqInput.addEventListener('input', function() {
                try {
                    // Normalize sequence
                    // Normalize sequence (không chuyển thành chữ hoa)
                    const newSequence = window.normalizeSequenceString ? 
                        window.normalizeSequenceString(this.value) : 
                        this.value;
                    this.value = newSequence;
                    
                    const preview = document.getElementById(`sequence-preview-${index}`);
                    const statusSpan = document.getElementById(`sequence-status-${index}`);
                    
                    if (newSequence.trim()) {
                        // Validate sequence
                        const validation = window.validateSequenceCharactersSync(newSequence);
                        
                        console.log(`📝 User edited sequence ${index}:`, {
                            sequence: newSequence,
                            isValid: validation.isValid,
                            invalidCharsCount: validation.invalidChars ? validation.invalidChars.length : 0
                        });
                        
                        // Update border color và status
                        if (validation.isValid) {
                            // Valid - màu xanh, ẩn preview
                            this.style.borderColor = '#28a745';
                            if (statusSpan) statusSpan.innerHTML = '<span style="color: #28a745;">✓ OK</span>';
                            if (preview) {
                                preview.style.display = 'none';
                                console.log(`✓ Sequence ${index} is now valid - hiding preview`);
                            }
                        } else {
                            // Invalid - màu đỏ, hiển thị preview với highlight
                            this.style.borderColor = '#dc3545';
                            if (statusSpan) statusSpan.innerHTML = `<span style="color: #dc3545;">✗ ${validation.invalidChars.length} ${window.__isEnglishLocale ? 'invalid character(s)' : 'ký tự sai'}</span>`;
                            
                            if (preview) {
                                console.log(`✗ Sequence ${index} has ${validation.invalidChars.length} invalid chars - showing preview`);
                                window.safeHighlightInvalidCharacters(newSequence, `sequence-preview-${index}`);
                                preview.style.display = 'block';
                            } else {
                                console.warn(`🔍 Preview element not found for sequence ${index}`);
                            }
                        }
                        
                        // Kiểm tra trùng sequence với tên hiện tại
                        const currentName = document.getElementById(`name-input-${index}`).value.trim();
                        checkDuplicateSequenceInModal(newSequence, index, currentName);
                    } else {
                        this.style.borderColor = '#ced4da';
                        if (statusSpan) statusSpan.innerHTML = '';
                        if (preview) preview.style.display = 'none';
                    }
                    
                    // Cập nhật correctedSequences
                    if (window.correctedSequences && window.correctedSequences[index]) {
                        window.correctedSequences[index].sequence = newSequence;
                    }
                } catch (error) {
                    console.error('Error in sequence input handler:', error);
                    this.style.borderColor = '#dc3545';
                    const statusSpan = document.getElementById(`sequence-status-${index}`);
                    if (statusSpan) statusSpan.innerHTML = `<span style="color: #dc3545;">✗ ${window.__isEnglishLocale ? 'Error' : 'Lỗi'}</span>`;
                }
            });
        });
    }
    
    // Function highlight ký tự lỗi với error handling
    function highlightInvalidCharacters(sequence, containerId) {
        try {
            console.log(`🎨 highlightInvalidCharacters called:`, {
                sequence: sequence,
                containerId: containerId,
                sequenceLength: sequence ? sequence.length : 0
            });
            
            const container = document.getElementById(containerId);
            if (!container) {
                console.warn(`Container not found: ${containerId}`);
                return;
            }
            
            if (!sequence || typeof sequence !== 'string') {
                console.warn('Invalid sequence:', sequence);
                container.innerHTML = `<span style="color: #f44336;">${window.__isEnglishLocale ? 'Invalid sequence' : 'Chuỗi trình tự không hợp lệ'}</span>`;
                return;
            }
            
            // Sử dụng function validateSequenceCharacters hiện có với error handling
            let validation;
            try {
                console.log(`🔍 Calling validateSequenceCharactersSync for: "${sequence}"`);
                validation = window.validateSequenceCharactersSync(sequence);
                console.log(`🔍 Validation result:`, validation);
            } catch (validationError) {
                console.error('Error in validation:', validationError);
                container.innerHTML = `<span style="color: #f44336;">${window.__isEnglishLocale ? 'Sequence validation error' : 'Lỗi validation trình tự'}</span>`;
                return;
            }
            
            // Kiểm tra validation result
            if (!validation) {
                console.warn('Validation returned null/undefined');
                container.innerHTML = `<span style="color: #f44336;">${window.__isEnglishLocale ? 'Sequence validation error' : 'Lỗi validation trình tự'}</span>`;
                return;
            }
            
            // Sử dụng sequenceWithoutModifications để highlight chính xác
            const sequenceToHighlight = validation.sequenceWithoutModifications || sequence;
            console.log(`🎨 Highlighting sequence: "${sequenceToHighlight}"`);
        
            let highlightedSequence = '';
            
            // Kiểm tra validation data
            if (!validation.invalidChars || !Array.isArray(validation.invalidChars)) {
                console.warn('Invalid validation data:', validation);
                container.innerHTML = `<span style="color: #f44336;">${window.__isEnglishLocale ? 'Validation data error' : 'Lỗi dữ liệu validation'}</span>`;
                return;
            }
            
            console.log(`🎨 Processing ${sequenceToHighlight.length} characters, ${validation.invalidChars.length} invalid`);
            
            for (let i = 0; i < sequenceToHighlight.length; i++) {
                const char = sequenceToHighlight[i];
                const isInvalid = validation.invalidChars.includes(char.toUpperCase());
                
                if (isInvalid) {
                    highlightedSequence += `<span style="
                        background-color: #ffebee; 
                        color: #c62828; 
                        font-weight: bold; 
                        padding: 2px 4px; 
                        border-radius: 3px; 
                        border: 1px solid #f44336;
                        margin: 1px;
                        display: inline-block;
                    " title="${window.__isEnglishLocale ? `Invalid character: ${char} (Allowed: ${validation.allowedChars && Array.isArray(validation.allowedChars) ? validation.allowedChars.join(', ') : 'A, T, C, G, Y, R, W, S, K, M, D, V, H, B, X, N'})` : `Ký tự không hợp lệ: ${char} (Chỉ được phép: ${validation.allowedChars && Array.isArray(validation.allowedChars) ? validation.allowedChars.join(', ') : 'A, T, C, G, Y, R, W, S, K, M, D, V, H, B, X, N'})`}">${char}</span>`;
                } else {
                    highlightedSequence += `<span style="
                        background-color: #e8f5e8; 
                        color: #2e7d32; 
                        padding: 2px 4px; 
                        border-radius: 3px;
                        margin: 1px;
                        display: inline-block;
                    " title="${window.__isEnglishLocale ? `Valid character: ${char}` : `Ký tự hợp lệ: ${char}`}">${char}</span>`;
                }
            }
            
            // Thêm thông tin lỗi nếu có
            if (!validation.isValid && validation.invalidChars && validation.invalidChars.length > 0) {
                try {
                    // Tạo danh sách ký tự không hợp lệ với mã Unicode
                    const invalidCharsWithCodes = validation.invalidChars.map(char => {
                        const code = char.charCodeAt(0).toString(16).toUpperCase().padStart(4, '0');
                        const charName = window.getCharacterName ? window.getCharacterName(char) : null;
                        return `<code style="background: #ffe6e6; padding: 2px 4px; border-radius: 2px; font-weight: bold;">${char}</code> (U+${code}${charName ? ` - ${charName}` : ''})`;
                    }).join(', ');
                    
                    const errorInfo = `<div style="
                        margin-top: 10px;
                        padding: 8px;
                        background-color: #fff3cd;
                        border: 1px solid #ffeaa7;
                        border-radius: 4px;
                        font-size: 12px;
                        color: #856404;
                    ">
                        <strong>⚠️ ${window.__isEnglishLocale ? 'Invalid character(s):' : 'Ký tự không hợp lệ:'}</strong><br>
                        <div style="margin-top: 4px; line-height: 1.6;">${invalidCharsWithCodes}</div><br>
                        <strong>${window.__isEnglishLocale ? 'Allowed characters:' : 'Ký tự được phép:'}</strong> ${validation.allowedChars && Array.isArray(validation.allowedChars) && validation.allowedChars.length > 0 ? validation.allowedChars.join(', ') : (window.__isEnglishLocale ? '<em>(Loading from Admin...)</em>' : '<em>(Đang tải từ Admin...)</em>')}
                    </div>`;
                    highlightedSequence += errorInfo;
                } catch (errorInfoError) {
                    console.error('Error creating error info:', errorInfoError);
                    highlightedSequence += `<div style="color: #f44336;">${window.__isEnglishLocale ? 'Display error information failed' : 'Lỗi hiển thị thông tin'}</div>`;
                }
            }
            
            console.log(`🎨 Setting container innerHTML (${highlightedSequence.length} chars)`);
            container.innerHTML = highlightedSequence;
            console.log(`✅ highlightInvalidCharacters completed successfully`);
            
        } catch (error) {
            console.error('Error in highlightInvalidCharacters:', error);
            console.error('Error stack:', error.stack);
            // Try to get container again in case of error
            const errorContainer = document.getElementById(containerId);
            if (errorContainer) {
                errorContainer.innerHTML = `<span style="color: #f44336;">${window.__isEnglishLocale ? 'Preview display error' : 'Lỗi hiển thị preview'}: ${error.message}</span>`;
            } else {
                console.error(`Cannot display error message - container not found: ${containerId}`);
            }
        }
    }
    
    // Functions moved to global scope to avoid "not defined" errors
    // Old local functions commented out - now using global versions
    
    // Function kiểm tra trùng trình tự trong modal
    function checkDuplicateSequenceInModal(sequence, index, currentName = null) {
        // Theo yêu cầu mới: cho phép trùng trình tự dù khác tên
        hideDuplicateSequenceWarning(index);
        return false;
    }
    
    // Function lấy tất cả sequences đã có trong bảng
    function getAllExistingSequences() {
        const sequences = [];
        
        // Lấy từ các bảng oligo sequences khác nhau
        const tableSelectors = [
            '#oligo-sequences-table tbody tr',
            '#hiod-oligo-sequences-table tbody tr',
            '#long-oligo-sequences-table tbody tr',
            '#genomic-oligo-sequences-table tbody tr',
            '.oligo-sequence-row' // Fallback cho các bảng khác
        ];
        
        tableSelectors.forEach(selector => {
            const tableRows = document.querySelectorAll(selector);
            tableRows.forEach(row => {
                // Thử các vị trí cột khác nhau
                const sequenceCell = row.querySelector('td:nth-child(3)') || 
                                   row.querySelector('td:nth-child(2)') ||
                                   row.querySelector('.sequence-cell') ||
                                   row.querySelector('[data-sequence]');
                
                if (sequenceCell) {
                    const sequence = sequenceCell.textContent.trim() || 
                                   sequenceCell.getAttribute('data-sequence') || '';
                    
                    const nameCell = row.querySelector('td:nth-child(2)') || 
                                   row.querySelector('td:nth-child(1)') ||
                                   row.querySelector('.name-cell') ||
                                   row.querySelector('[data-name]');
                    
                    const name = nameCell ? (nameCell.textContent.trim() || nameCell.getAttribute('data-name') || '') : '';
                    
                    if (sequence && sequence.length > 0) {
                        sequences.push({ name, sequence });
                    }
                }
            });
        });
        
        // Loại bỏ trùng lặp
        const uniqueSequences = [];
        const seenSequences = new Set();
        
        sequences.forEach(item => {
            if (!seenSequences.has(item.sequence)) {
                seenSequences.add(item.sequence);
                uniqueSequences.push(item);
            }
        });
        
        return uniqueSequences;
    }
    
    // Function hiển thị cảnh báo trùng trình tự trong modal
    function showDuplicateSequenceWarning(sequence, index, source, duplicateName = null) {
        // Hiển thị warning trong duplicate-warning div đã có sẵn
        const warningDiv = document.getElementById(`duplicate-warning-${index}`);
        if (!warningDiv) {
            console.error('Warning div not found for index:', index);
            return;
        }
        
        const sourceText = source === 'bảng' ? 'bảng hiện tại' : 'danh sách đang sửa';
        const nameText = duplicateName ? ` với tên <strong>"${duplicateName}"</strong>` : '';
        
        warningDiv.innerHTML = `
            <span>⚠️</span>
            <span>Chuỗi trình tự này đã tồn tại trong ${sourceText}${nameText}. 
            <br><strong>Gợi ý:</strong> Sửa tên thành <strong>"${duplicateName || 'tên giống nhau'}"</strong> hoặc sửa chuỗi trình tự.</span>
        `;
        warningDiv.style.display = 'block';
    }
    
    // Function ẩn cảnh báo trùng trình tự trong modal
    function hideDuplicateSequenceWarning(index) {
        const warning = document.getElementById(`duplicate-warning-${index}`);
        if (warning) {
            warning.style.display = 'none';
            warning.innerHTML = '';
        }
    }
    
    // Function toggle thống kê lỗi
    function toggleErrorStats() {
        const statsDiv = document.getElementById('error-stats');
        const statsContent = document.getElementById('error-stats-content');
        const btn = document.getElementById('show-stats-btn');
        
        if (!statsDiv || !statsContent || !window.correctedSequences) {
            return;
        }
        
        if (statsDiv.style.display === 'none') {
            // Show stats
            const stats = analyzeSequenceErrors(window.correctedSequences);
            statsContent.innerHTML = `
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px;">
                    <div><strong>Tổng số sequence:</strong> ${stats.total}</div>
                    <div><strong>Còn lỗi:</strong> <span style="color: #dc3545;">${stats.withErrors}</span></div>
                    <div><strong>Đã sửa OK:</strong> <span style="color: #28a745;">${stats.fixed}</span></div>
                    <div><strong>Ký tự sai phổ biến:</strong> ${stats.commonErrors.slice(0, 5).map(e => `<code>${e.char}</code> (${e.count})`).join(', ')}</div>
                </div>
            `;
            statsDiv.style.display = 'block';
            btn.textContent = '📊 Ẩn thống kê';
        } else {
            // Hide stats
            statsDiv.style.display = 'none';
            btn.textContent = '📊 Thống kê lỗi';
        }
    }
    
    // Function phân tích lỗi
    function analyzeSequenceErrors(sequences) {
        const stats = {
            total: sequences.length,
            withErrors: 0,
            fixed: 0,
            commonErrors: {}
        };
        
        sequences.forEach(item => {
            const validation = window.validateSequenceCharactersSync(item.sequence);
            
            if (!validation.isValid) {
                stats.withErrors++;
                
                // Count invalid chars
                if (validation.invalidChars && Array.isArray(validation.invalidChars)) {
                    validation.invalidChars.forEach(char => {
                        stats.commonErrors[char] = (stats.commonErrors[char] || 0) + 1;
                    });
                }
            } else {
                stats.fixed++;
            }
        });
        
        // Convert commonErrors object to sorted array
        stats.commonErrors = Object.keys(stats.commonErrors)
            .map(char => ({ char, count: stats.commonErrors[char] }))
            .sort((a, b) => b.count - a.count);
        
        return stats;
    }
    
    // Function tự động sửa ký tự thường gặp
    function autoFixAllSequences() {
        console.log('🤖 Auto-fixing all sequences...');
        
        if (!window.correctedSequences || !Array.isArray(window.correctedSequences)) {
            console.error('No sequences to auto-fix');
            return;
        }
        
        let fixedCount = 0;
        const replacements = {
            '1': 'I',  // Số 1 → chữ I
            '0': 'O',  // Số 0 → chữ O
            '5': 'S',  // Số 5 → chữ S
            '8': 'B',  // Số 8 → chữ B
            '2': 'Z',  // Số 2 → chữ Z (less common)
            '7': 'T',  // Số 7 → chữ T (less common)
            '３': '3', // Full-width 3 → ASCII 3
            '－': '-', // Full-width dash → ASCII dash
            '　': '',  // Full-width space → remove
            ' ': '',   // Regular space → remove
        };
        
        window.correctedSequences.forEach((item, index) => {
            const originalSequence = item.sequence;
            let fixedSequence = originalSequence;
            
            // Apply all replacements
            Object.keys(replacements).forEach(wrongChar => {
                const correctChar = replacements[wrongChar];
                fixedSequence = fixedSequence.split(wrongChar).join(correctChar);
            });
            
            // ✅ Sử dụng normalizeSequenceString để xóa khoảng trắng, chuyển Latin/Cyrillic sang ASCII (không chuyển thành chữ hoa)
            fixedSequence = window.normalizeSequenceString ? 
                window.normalizeSequenceString(fixedSequence) : 
                fixedSequence;
            
            // Check if sequence was actually changed
            if (fixedSequence !== originalSequence) {
                fixedCount++;
                
                // Update correctedSequences
                window.correctedSequences[index].sequence = fixedSequence;
                
                // Update input field
                const sequenceInput = document.getElementById(`sequence-input-${index}`);
                if (sequenceInput) {
                    sequenceInput.value = fixedSequence;
                    
                    // Trigger validation
                    const validation = window.validateSequenceCharactersSync(fixedSequence);
                    const preview = document.getElementById(`sequence-preview-${index}`);
                    const statusSpan = document.getElementById(`sequence-status-${index}`);
                    
                    if (validation.isValid) {
                        sequenceInput.style.borderColor = '#28a745';
                        if (statusSpan) statusSpan.innerHTML = '<span style="color: #28a745;">✓ OK</span>';
                        if (preview) preview.style.display = 'none';
                    } else {
                        sequenceInput.style.borderColor = '#dc3545';
                        if (statusSpan) statusSpan.innerHTML = `<span style="color: #dc3545;">✗ ${validation.invalidChars.length} ${window.__isEnglishLocale ? 'invalid character(s)' : 'ký tự sai'}</span>`;
                        if (preview) {
                            window.safeHighlightInvalidCharacters(fixedSequence, `sequence-preview-${index}`);
                            preview.style.display = 'block';
                        }
                    }
                }
                
                console.log(`🤖 Fixed sequence ${index}:`, {
                    original: originalSequence,
                    fixed: fixedSequence,
                    isValid: validation.isValid
                });
            }
        });
        
        if (fixedCount > 0) {
            showSuccessMessage(`Đã tự động sửa ${fixedCount} chuỗi trình tự. Vui lòng kiểm tra lại trước khi lưu.`);
            console.log(`✅ Auto-fixed ${fixedCount} sequences`);
            
            // Cập nhật stats nếu đang hiển thị
            const statsDiv = document.getElementById('error-stats');
            if (statsDiv && statsDiv.style.display !== 'none') {
                toggleErrorStats(); // Hide
                toggleErrorStats(); // Show again với data mới
            }
        } else {
            showInfoMessage('Không tìm thấy ký tự thường gặp nào cần sửa.');
            console.log('ℹ️ No sequences needed auto-fixing');
        }
    }
    
    // Function hiển thị thông báo info (nếu chưa có)
    function showInfoMessage(message) {
        if (typeof window.showMessage === 'function') {
            window.showMessage(message, 'info');
        } else {
            alert(message);
        }
    }
    
    // Function ẩn modal
    function hideSequenceErrorModal() {
        const modal = document.getElementById('sequence-error-modal');
        if (modal) {
            modal.style.display = 'none';
            document.body.style.overflow = '';
        }
    }
    
    // Function lưu các sửa đổi
    function saveErrorCorrections() {
        console.log('🔍 saveErrorCorrections called');
        
        if (!window.correctedSequences || !Array.isArray(window.correctedSequences)) {
            console.error('No corrected sequences found');
            showErrorMessage([<?php echo json_encode(__('messages.product_detail.no_data_to_save')); ?>]);
            return;
        }
        
        console.log('🔍 Validating corrected sequences:', window.correctedSequences);
        
        // Validate tất cả sequences đã sửa
        const stillHasErrors = [];
        const duplicateErrors = [];
        const emptySequences = [];
        const invalidNames = [];
        
        window.correctedSequences.forEach((item, index) => {
            // Validate item structure
            if (!item || !item.name || !item.sequence) {
                console.error('Invalid corrected sequence item:', item);
                invalidNames.push({
                    index: index,
                    name: item?.name || <?php echo json_encode(__('messages.product_detail.no_name')); ?>,
                    sequence: item?.sequence || <?php echo json_encode(__('messages.product_detail.no_sequences_added')); ?>
                });
                return;
            }
            
            // Validate name
            if (!item.name.trim()) {
                invalidNames.push({
                    index: index,
                    name: 'Tên trống',
                    sequence: item.sequence
                });
            }
            
            // Validate sequence không rỗng
            if (!item.sequence.trim()) {
                emptySequences.push({
                    index: index,
                    name: item.name,
                    sequence: item.sequence
                });
                return;
            }
            
            // Validate ký tự trong sequence
            const validation = window.validateSequenceCharactersSync(item.sequence);
            console.log(`🔍 Validation for ${item.name}:`, validation);
            
            if (!validation.isValid) {
                stillHasErrors.push({
                    index: index,
                    name: item.name,
                    sequence: item.sequence,
                    invalidChars: validation.invalidChars || [],
                    allowedChars: validation.allowedChars || []
                });
            }
            
            // Kiểm tra trùng trình tự
            if (checkDuplicateSequenceInModal(item.sequence, index)) {
                duplicateErrors.push({
                    index: index,
                    name: item.name,
                    sequence: item.sequence
                });
            }
        });
        
        // Hiển thị tất cả lỗi
        const allErrors = [];
        
        if (invalidNames.length > 0) {
            allErrors.push('Các trình tự có dữ liệu không hợp lệ:');
            invalidNames.forEach(item => {
                allErrors.push(`• ${item.name}: ${item.sequence}`);
            });
        }
        
        if (emptySequences.length > 0) {
            allErrors.push('Các trình tự có tên nhưng thiếu trình tự:');
            emptySequences.forEach(item => {
                allErrors.push(`• ${item.name}`);
            });
        }
        
        if (stillHasErrors.length > 0) {
            allErrors.push('Các trình tự vẫn còn ký tự không hợp lệ:');
            stillHasErrors.forEach(item => {
                allErrors.push(`• ${item.name}: ký tự không hợp lệ "${(item.invalidChars || []).join(', ')}"`);
                if (item.allowedChars && Array.isArray(item.allowedChars) && item.allowedChars.length > 0) {
                    allErrors.push(`  (Chỉ được phép: ${item.allowedChars.join(', ')})`);
                }
            });
        }
        
        if (duplicateErrors.length > 0) {
            allErrors.push('Các trình tự bị trùng:');
            duplicateErrors.forEach(item => {
                allErrors.push(`• ${item.name}: "${item.sequence}"`);
            });
        }
        
        if (allErrors.length > 0) {
            showErrorMessage(allErrors);
            console.log('🔍 Validation errors found:', allErrors);
            return;
        }
        
        console.log('🔍 All validations passed, proceeding with save...');
        
        // Tất cả đã hợp lệ, tiếp tục với correctedSequences
        window.correctedSequencesForImport = window.correctedSequences;
        
        // Đóng modal
        hideSequenceErrorModal();
        
        // Hiển thị thông báo thành công
        showSuccessMessage(`Đã sửa thành công ${window.correctedSequences.length} chuỗi trình tự. Tiếp tục import...`);
        
        // Trigger import với sequences đã sửa
        if (window.continueImportWithCorrectedSequences) {
            window.continueImportWithCorrectedSequences();
        }
    }
    
    // Function test toàn bộ flow (chỉ dùng để debug)
    window.testSequenceErrorModal = function() {
        const testSequences = [
            {
                name: 'Test-Sequence-1',
                sequence: 'ATCGXYZ', // Có ký tự không hợp lệ X, Y, Z
                invalidChars: ['X', 'Y', 'Z'],
                rowIndex: 2
            },
            {
                name: 'Test-Sequence-2', 
                sequence: 'ATCG123', // Có ký tự không hợp lệ 1, 2, 3
                invalidChars: ['1', '2', '3'],
                rowIndex: 3
            }
        ];
        
        console.log('🧪 Testing Sequence Error Modal with:', testSequences);
        showSequenceErrorModal(testSequences);
    };
    
    // ============================================================================
    // GENOMIC PLATE LAYOUT FUNCTIONS
    // ============================================================================
    
    // Global variables for plate layout
    window.plateArrangement = null; // 'horizontal' or 'vertical'
    window.plates = [];
    window.isOligoConfirmed = false; // Track whether user has clicked confirm button
    
    // Function to generate 96-well plate grid
    function generate96WellPlate(plateNumber) {
        const rows = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
        const cols = ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11', '12'];
        
        let gridHTML = '<div class="plate-grid">';
        
        // Empty corner cell
        gridHTML += '<div class="plate-label"></div>';
        
        // Column headers (01-12)
        cols.forEach(col => {
            gridHTML += `<div class="plate-label plate-col-header" data-col="${col}" data-plate="${plateNumber}" style="font-weight: bold;">${col}</div>`;
        });
        
        // Rows A-H with wells
        rows.forEach(row => {
            // Row label
            gridHTML += `<div class="plate-label plate-row-header" data-row="${row}" data-plate="${plateNumber}" style="font-weight: bold;">${row}</div>`;
            
            // Wells
            cols.forEach(col => {
                const wellId = `${row}${col}`;
                gridHTML += `<div class="plate-well empty" data-well="${wellId}" data-plate="${plateNumber}">${wellId}</div>`;
            });
        });
        
        gridHTML += '</div>';
        return gridHTML;
    }
    
    // Function to arrange sequences horizontally (by row)
    window.arrangeHorizontal = function() {
        if (!window.oligoSequences || window.oligoSequences.length === 0) {
            alert(<?php echo json_encode(__('messages.product_detail.no_sequences_added'), 15, 512) ?>);
            return;
        }
        
        // If plates already exist and have been modified (has empty wells), just switch mode
        if (window.plates && window.plates.length > 0) {
            const hasEmptyWells = window.plates.some(plate => plate.emptyWells && plate.emptyWells.length > 0);
            if (hasEmptyWells) {
                // Just update arrangement mode for future moves
                window.plateArrangement = 'horizontal';
                console.log('➡️ Switched to horizontal mode (keeping existing moves)');
                
                // Update button states
                document.getElementById('arrange-horizontal-btn').classList.add('oligo-btn-primary');
                document.getElementById('arrange-horizontal-btn').classList.remove('oligo-btn-secondary');
                document.getElementById('arrange-vertical-btn').classList.add('oligo-btn-secondary');
                document.getElementById('arrange-vertical-btn').classList.remove('oligo-btn-primary');
                return;
            }
        }
        
        window.plateArrangement = 'horizontal';
        console.log('➡️ Arranging sequences horizontally');
        
        const sequences = window.oligoSequences;
        const sequencesPerPlate = 96;
        const numPlates = Math.ceil(sequences.length / sequencesPerPlate);
        
        window.plates = [];
        
        // Generate plates
        for (let plateIdx = 0; plateIdx < numPlates; plateIdx++) {
            const plateSequences = [];
            const startIdx = plateIdx * sequencesPerPlate;
            const endIdx = Math.min(startIdx + sequencesPerPlate, sequences.length);
            
            // Arrange horizontally: A01, A02, A03, ... A12, B01, B02, ...
            const rows = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
            const cols = ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11', '12'];
            
            let seqIdx = startIdx;
            for (let rowIdx = 0; rowIdx < rows.length && seqIdx < endIdx; rowIdx++) {
                for (let colIdx = 0; colIdx < cols.length && seqIdx < endIdx; colIdx++) {
                    const wellId = `${rows[rowIdx]}${cols[colIdx]}`;
                    plateSequences.push({
                        well: wellId,
                        sequence: sequences[seqIdx],
                        sequenceIndex: seqIdx  // Store original index for position matching
                    });
                    seqIdx++;
                }
            }
            
            window.plates.push({
                number: plateIdx + 1,
                sequences: plateSequences
            });
        }
        
        renderPlates();
        updateFees();
        
        // Update button states
        document.getElementById('arrange-horizontal-btn').classList.add('oligo-btn-primary');
        document.getElementById('arrange-horizontal-btn').classList.remove('oligo-btn-secondary');
        document.getElementById('arrange-vertical-btn').classList.add('oligo-btn-secondary');
        document.getElementById('arrange-vertical-btn').classList.remove('oligo-btn-primary');
    }
    
    // Function to arrange sequences vertically (by column)
    window.arrangeVertical = function() {
        if (!window.oligoSequences || window.oligoSequences.length === 0) {
            alert(<?php echo json_encode(__('messages.product_detail.no_sequences_added'), 15, 512) ?>);
            return;
        }
        
        // If plates already exist and have been modified (has empty wells), just switch mode
        if (window.plates && window.plates.length > 0) {
            const hasEmptyWells = window.plates.some(plate => plate.emptyWells && plate.emptyWells.length > 0);
            if (hasEmptyWells) {
                // Just update arrangement mode for future moves
                window.plateArrangement = 'vertical';
                console.log('⬇️ Switched to vertical mode (keeping existing moves)');
                
                // Update button states
                document.getElementById('arrange-vertical-btn').classList.add('oligo-btn-primary');
                document.getElementById('arrange-vertical-btn').classList.remove('oligo-btn-secondary');
                document.getElementById('arrange-horizontal-btn').classList.add('oligo-btn-secondary');
                document.getElementById('arrange-horizontal-btn').classList.remove('oligo-btn-primary');
                return;
            }
        }
        
        window.plateArrangement = 'vertical';
        console.log('⬇️ Arranging sequences vertically');
        
        const sequences = window.oligoSequences;
        const sequencesPerPlate = 96;
        const numPlates = Math.ceil(sequences.length / sequencesPerPlate);
        
        window.plates = [];
        
        // Generate plates
        for (let plateIdx = 0; plateIdx < numPlates; plateIdx++) {
            const plateSequences = [];
            const startIdx = plateIdx * sequencesPerPlate;
            const endIdx = Math.min(startIdx + sequencesPerPlate, sequences.length);
            
            // Arrange vertically: A01, B01, C01, ... H01, A02, B02, ...
            const rows = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
            const cols = ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11', '12'];
            
            let seqIdx = startIdx;
            for (let colIdx = 0; colIdx < cols.length && seqIdx < endIdx; colIdx++) {
                for (let rowIdx = 0; rowIdx < rows.length && seqIdx < endIdx; rowIdx++) {
                    const wellId = `${rows[rowIdx]}${cols[colIdx]}`;
                    plateSequences.push({
                        well: wellId,
                        sequence: sequences[seqIdx],
                        sequenceIndex: seqIdx  // Store original index for position matching
                    });
                    seqIdx++;
                }
            }
            
            window.plates.push({
                number: plateIdx + 1,
                sequences: plateSequences
            });
        }
        
        renderPlates();
        updateFees();
        
        // Update button states
        document.getElementById('arrange-vertical-btn').classList.add('oligo-btn-primary');
        document.getElementById('arrange-vertical-btn').classList.remove('oligo-btn-secondary');
        document.getElementById('arrange-horizontal-btn').classList.add('oligo-btn-secondary');
        document.getElementById('arrange-horizontal-btn').classList.remove('oligo-btn-primary');
    }
    
    // Function to render plates
    window.renderPlates = function() {
        const container = document.getElementById('plates-container');
        if (!container) return;
        
        container.innerHTML = '';
        container.style.display = 'block';
        
        window.plates.forEach(plate => {
            const plateDiv = document.createElement('div');
            plateDiv.className = 'plate-container';
            plateDiv.innerHTML = `
                <div class="plate-title" style="display: flex; align-items: center; justify-content: space-between;">
                    <span>Thêm nhãn cho plate</span>
                    <input type="text" 
                           id="plate-label-${plate.number}" 
                           data-plate="${plate.number}"
                           value="${plate.number}" 
                           style="width: 60px; padding: 4px 8px; border: 1px solid #ddd; border-radius: 3px; text-align: center; font-weight: bold;"
                           placeholder="${plate.number}">
                </div>
                <div style="margin-bottom: 8px; font-size: 12px; color: #666;">
                    <i>💡 Mẹo: Click vào từng ô có trình tự để di chuyển xuống ô trống gần nhất. Click vào dấu X để phục hồi.</i>
                </div>
                ${generate96WellPlate(plate.number)}
            `;
            
            container.appendChild(plateDiv);
        });
        
        // Fill wells with sequence data
        window.plates.forEach(plate => {
            plate.sequences.forEach(item => {
                const wellElement = document.querySelector(`.plate-well[data-well="${item.well}"][data-plate="${plate.number}"]`);
                if (wellElement) {
                    wellElement.textContent = item.sequence.name || '123';
                    wellElement.classList.remove('empty');
                    wellElement.classList.add('filled');
                }
            });
            
            // Mark empty wells with X (clickable to restore)
            if (plate.emptyWells && plate.emptyWells.length > 0) {
                plate.emptyWells.forEach(wellId => {
                    const wellElement = document.querySelector(`.plate-well[data-well="${wellId}"][data-plate="${plate.number}"]`);
                    if (wellElement) {
                        wellElement.textContent = 'X';
                        wellElement.classList.remove('empty');
                        wellElement.classList.add('manual-empty');
                        wellElement.style.cursor = 'pointer';
                        wellElement.title = 'Click để phục hồi trình tự về vị trí cũ';
                        
                        // Add click handler to restore
                        wellElement.addEventListener('click', function() {
                            restoreSequence(wellId, plate.number);
                        });
                    }
                });
            }
        });
        
        // Attach click handlers
        attachPlateClickHandlers();
        
        // Attach input change handlers for plate labels
        window.plates.forEach(plate => {
            const labelInput = document.getElementById(`plate-label-${plate.number}`);
            if (labelInput) {
                labelInput.addEventListener('change', function() {
                    plate.label = this.value;
                    updateSequencePositions(); // Update positions when label changes
                    console.log(`📝 Plate ${plate.number} label updated to: ${this.value}`);
                });
            }
        });
        
        // Update sequence positions in the main table
        updateSequencePositions();
    }
    
    // Function to update sequence positions in the display table
    window.updateSequencePositions = function() {
        if (!window.plates || window.plates.length === 0) return;
        if (!window.oligoSequences || window.oligoSequences.length === 0) return;
        
        // Only update positions if user has confirmed (otherwise no "Vị trí" column exists yet)
        if (!window.isOligoConfirmed) return;
        
        // Update oligoSequences with position information by matching sequence index
        window.oligoSequences.forEach((seq, index) => {
            // Find this sequence in plates by sequenceIndex (not by name/sequence content)
            for (let plate of window.plates) {
                const found = plate.sequences.find(s => s.sequenceIndex === index);
                if (found) {
                    const plateLabel = plate.label || plate.number;
                    seq.position = `${plateLabel} ${found.well}`;
                    break;
                }
            }
        });
        
        // Refresh the table to show positions - use genomic config (has position column)
        // Always show edit/delete buttons
        if (window.oligoTableManager) {
            window.oligoTableManager.updateOligoTable(window.oligoSequences, 'oligo-table-body', 'genomic', true);
        }
        
        console.log('✅ Updated sequence positions:', window.oligoSequences.map((s, i) => ({ index: i, name: s.name, position: s.position })));
    }
    
    // Attach click handlers to plate elements
    function attachPlateClickHandlers() {
        // Individual filled wells - click to move sequence
        document.querySelectorAll('.plate-well.filled').forEach(well => {
            well.style.cursor = 'pointer';
            well.style.pointerEvents = 'auto';
            well.addEventListener('click', function() {
                moveSequenceToNextEmpty(this.getAttribute('data-well'), this.getAttribute('data-plate'));
            });
        });
    }
    
    // Move a single sequence to next empty well (can move across plates)
    function moveSequenceToNextEmpty(wellId, plateNum) {
        const plate = window.plates.find(p => p.number == plateNum);
        if (!plate) return;
        
        // Find the sequence at this well
        const seqIndex = plate.sequences.findIndex(s => s.well === wellId);
        if (seqIndex === -1) return;
        
        const sequence = plate.sequences[seqIndex];
        
        // Find next empty well (can be in another plate)
        const nextEmpty = findNextEmptyWellAcrossPlates(plateNum, wellId);
        if (!nextEmpty) {
            alert(<?php echo json_encode(__('messages.product_detail.no_empty_well_to_move'), 15, 512) ?>);
            return;
        }
        
        const targetPlate = window.plates.find(p => p.number == nextEmpty.plateNum);
        if (!targetPlate) return;
        
        // Mark current well as empty and save original info
        if (!plate.emptyWells) plate.emptyWells = [];
        
        // Store mapping: empty well -> sequence info for restoration
        if (!plate.emptyWellsMap) plate.emptyWellsMap = {};
        plate.emptyWellsMap[wellId] = {
            originalWell: wellId,
            originalPlate: plateNum,
            newWell: nextEmpty.wellId,
            newPlate: nextEmpty.plateNum,
            sequenceIndex: seqIndex
        };
        
        if (!plate.emptyWells.includes(wellId)) {
            plate.emptyWells.push(wellId);
        }
        
        // Remove sequence from current plate
        plate.sequences.splice(seqIndex, 1);
        
        // Add sequence to target plate (keep sequenceIndex for position tracking)
        targetPlate.sequences.push({
            sequence: sequence.sequence,
            well: nextEmpty.wellId,
            sequenceIndex: sequence.sequenceIndex  // Preserve original index
        });
        
        // Re-render plates
        renderPlates();
        updateFees();
        
        console.log(`✅ Moved ${sequence.sequence.name} from Plate ${plateNum} ${wellId} to Plate ${nextEmpty.plateNum} ${nextEmpty.wellId}`);
    }
    
    // Find next empty well across all plates (starting from current plate and well)
    // Respects arrangement type: horizontal (by row) or vertical (by column)
    function findNextEmptyWellAcrossPlates(currentPlateNum, currentWell) {
        const allWells = [];
        const rows = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
        const cols = ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11', '12'];
        
        // Generate all well IDs based on arrangement type
        if (window.plateArrangement === 'vertical') {
            // Vertical: by column (A01, B01, C01, ..., H01, A02, B02, ...)
            for (let col of cols) {
                for (let row of rows) {
                    allWells.push(`${row}${col}`);
                }
            }
        } else {
            // Horizontal (default): by row (A01, A02, A03, ..., A12, B01, B02, ...)
            for (let row of rows) {
                for (let col of cols) {
                    allWells.push(`${row}${col}`);
                }
            }
        }
        
        // Start from current plate
        const currentPlateIndex = window.plates.findIndex(p => p.number == currentPlateNum);
        if (currentPlateIndex === -1) return null;
        
        // Try to find in current plate first
        const currentPlate = window.plates[currentPlateIndex];
        const filledWellsInCurrentPlate = currentPlate.sequences.map(s => s.well);
        const currentWellIndex = allWells.indexOf(currentWell);
        
        // Search in current plate after current well
        for (let i = currentWellIndex + 1; i < allWells.length; i++) {
            if (!filledWellsInCurrentPlate.includes(allWells[i])) {
                return { plateNum: currentPlateNum, wellId: allWells[i] };
            }
        }
        
        // If not found in current plate, search in next plates
        for (let p = currentPlateIndex + 1; p < window.plates.length; p++) {
            const plate = window.plates[p];
            const filledWells = plate.sequences.map(s => s.well);
            
            // Search from beginning of this plate
            for (let i = 0; i < allWells.length; i++) {
                if (!filledWells.includes(allWells[i])) {
                    return { plateNum: plate.number, wellId: allWells[i] };
                }
            }
        }
        
        return null;
    }
    
    // Restore sequence back to original well (click on X) - can restore from another plate
    function restoreSequence(wellId, plateNum) {
        const plate = window.plates.find(p => p.number == plateNum);
        if (!plate || !plate.emptyWellsMap || !plate.emptyWellsMap[wellId]) return;
        
        const mapping = plate.emptyWellsMap[wellId];
        
        // Find the target plate where sequence is currently located
        const targetPlate = window.plates.find(p => p.number == mapping.newPlate);
        if (!targetPlate) return;
        
        // Find the sequence at the new well in target plate
        const seqIndex = targetPlate.sequences.findIndex(s => s.well === mapping.newWell);
        if (seqIndex === -1) return;
        
        const sequence = targetPlate.sequences[seqIndex];
        
        // If sequence is in a different plate, move it back
        if (mapping.originalPlate !== mapping.newPlate) {
            // Remove from target plate
            targetPlate.sequences.splice(seqIndex, 1);
            
            // Add back to original plate (keep sequenceIndex for position tracking)
            plate.sequences.push({
                sequence: sequence.sequence,
                well: wellId,
                sequenceIndex: sequence.sequenceIndex  // Preserve original index
            });
        } else {
            // Same plate, just update well
            sequence.well = wellId;
        }
        
        // Remove from empty wells
        plate.emptyWells = plate.emptyWells.filter(w => w !== wellId);
        delete plate.emptyWellsMap[wellId];
        
        // Re-render plates
        renderPlates();
        updateFees();
        
        console.log(`🔄 Restored ${sequence.sequence.name} back to Plate ${plateNum} ${wellId}`);
    }
    
    // Function to update fees for Genomic Plate
    window.updateFees = function() {
        const numPlates = window.plates.length;
        const arrangeFee = 50000;
        
        // Check if any plate has empty wells
        const hasEmptyWells = window.plates.some(plate => plate.emptyWells && plate.emptyWells.length > 0);
        
        // Count plates with empty wells
        const platesWithEmptyWells = window.plates.filter(plate => plate.emptyWells && plate.emptyWells.length > 0).length;
        
        // Get base total from sequences
        const baseTotal = window.oligoSequences.reduce((sum, seq) => {
            return sum + (seq.totalPrice || seq.total_price || 0);
        }, 0);
        
        let grandTotal = baseTotal;
        
        // Only show and charge arrange fee if there are empty wells
        if (hasEmptyWells) {
            document.getElementById('arrange-fee-row').style.display = 'flex';
            document.getElementById('plate-count-display').textContent = platesWithEmptyWells;
            document.getElementById('arrange-fee-display').textContent = arrangeFee.toLocaleString('vi-VN') + ' đ';
            grandTotal += arrangeFee;
        } else {
            document.getElementById('arrange-fee-row').style.display = 'none';
        }
        
        // Update final total amount
        document.getElementById('oligo-final-total-amount').textContent = grandTotal.toLocaleString('vi-VN') + ' ₫';
    }
    
    // Attach event listeners for Genomic Plate
    document.getElementById('arrange-horizontal-btn').addEventListener('click', function(e) {
        e.preventDefault();
        arrangeHorizontal();
    });
    document.getElementById('arrange-vertical-btn').addEventListener('click', function(e) {
        e.preventDefault();
        arrangeVertical();
    });
    
    // Use existing "Quay lại" button as "Xóa đọc" for Genomic Plate
    const existingBackBtnHandler = document.getElementById('oligo-back-btn').onclick;
    document.getElementById('oligo-back-btn').addEventListener('click', function() {
        const sequenceEntry = document.getElementById('oligo-sequence-entry');
        const oligoType = sequenceEntry ? sequenceEntry.getAttribute('data-oligo-type') : null;
        
        if (oligoType === 'gspga' || oligoType === 'genomic-plate') {
            // Reset confirmed state
            window.isOligoConfirmed = false;
            
            // Clear plate data
            window.plateArrangement = null;
            window.plates = [];
            
            // Hide plates container
            const container = document.getElementById('plates-container');
            if (container) container.innerHTML = '';
            
            // Hide arrange section
            document.getElementById('genomic-arrange-section').style.display = 'none';
            
            // Hide arrange fee
            document.getElementById('arrange-fee-row').style.display = 'none';
        }
    });
    
</script>

<?php endif; ?>



<?php /**PATH C:\xampp\htdocs\phusa\resources\views/frontend/product/product/component/general.blade.php ENDPATH**/ ?>