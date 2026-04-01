<?php $__env->startSection('content'); ?>

<div class="ibox">
  <div class="ibox-title">
    <h5><?php echo e(__('order.backend.product_detail.title', ['code' => $orderCode])); ?></h5>
    <?php if(!empty($orderProductName)): ?>
      <div class="mt-1 text-muted"><?php echo e(__('order.backend.product_detail.product_label')); ?> <?php echo e($orderProductName); ?></div>
    <?php endif; ?>
  </div>
  <div class="ibox-content">
    
    <?php if(!empty($sequences) && $sequences->total() > 0): ?>
        <div class="oligo-summary" style="background-color: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 20px; border-left: 4px solid #007bff;">
            <div class="row">
                
                <div class="col-md-4">
                    <p><strong><?php echo e(__('order.backend.product_detail.total_oligo')); ?></strong> <span class="text-primary" style="font-size: 1.1em;"><?php echo e($stats['total_sequences'] ?? $sequences->total()); ?></span></p>
                    <?php
                        // ✅ Tính số lượng plate từ position của sequences
                        $plateCount = 0;
                        if (!empty($formattedSequences)) {
                            $plateNumbers = [];
                            foreach ($formattedSequences as $seq) {
                                $position = $seq['position'] ?? null;
                                if ($position && preg_match('/^(\d+)\s+/', $position, $matches)) {
                                    $plateNum = (int)$matches[1];
                                    if (!in_array($plateNum, $plateNumbers)) {
                                        $plateNumbers[] = $plateNum;
                                    }
                                }
                            }
                            $plateCount = !empty($plateNumbers) ? count($plateNumbers) : (int)ceil(($stats['total_sequences'] ?? $sequences->total()) / 96);
                        }
                    ?>
                    <?php if($plateCount > 0 && ($productType === 'genomic-plate' || $productType === 'gspga' || $productType === 'genomic' || $productType === 'osp')): ?>
                        <p><strong><?php echo e(__('order.backend.product_detail.total_plates')); ?></strong> <span class="text-primary" style="font-size: 1.1em;"><?php echo e($plateCount); ?> <?php echo e(__('order.backend.product_detail.plate_unit')); ?></span></p>
                    <?php endif; ?>
                    <p><strong><?php echo e(__('order.backend.product_detail.product_type_label')); ?></strong> <?php echo e($orderProductName); ?></p>
                    <p><strong>Product Type:</strong> <span class="badge badge-primary"><?php echo e($productType); ?></span></p>
                    <?php if(isset($stats['avg_length']) && $stats['avg_length'] > 0): ?>
                        <p><strong><?php echo e(__('order.backend.product_detail.avg_length')); ?></strong> <?php echo e($stats['avg_length']); ?> bases</p>
                    <?php endif; ?>
                </div>
                
                
                <div class="col-md-4">
                    <p><strong><?php echo e(__('order.backend.product_detail.base_price')); ?></strong> <?php echo e(number_format($stats['total_base_price'] ?? 0)); ?><?php echo e(__('order.backend.index.currency_suffix')); ?></p>
                    <?php if(($stats['total_surcharge'] ?? 0) > 0): ?>
                        <p><strong><?php echo e(__('order.backend.detail.th_surcharge')); ?> (modification/dry):</strong> <?php echo e(number_format($stats['total_surcharge'])); ?><?php echo e(__('order.backend.index.currency_suffix')); ?></p>
                    <?php endif; ?>
                    <?php if(($stats['packaging_fee'] ?? 0) > 0): ?>
                        <p><strong><?php echo e(__('order.backend.product_detail.packaging_fee')); ?></strong> <span style="color: #ff6b6b; font-weight: 600;"><?php echo e(number_format($stats['packaging_fee'])); ?><?php echo e(__('order.backend.index.currency_suffix')); ?></span></p>
                    <?php endif; ?>
                </div>
                
                
                <div class="col-md-4" style="text-align: right;">
                    <p style="margin-bottom: 10px; color: #666;"><?php echo e(__('order.backend.product_detail.total_amount_label')); ?></p>
                    <p style="font-size: 2em; color: #28a745; font-weight: bold; margin: 0; line-height: 1.2;">
                        <?php echo e(number_format($stats['total_amount'] ?? 0)); ?><span style="font-size: 0.6em;"><?php echo e(__('order.backend.index.currency_suffix')); ?></span>
                    </p>
                    <p style="margin-top: 5px; color: #999; font-size: 0.9em;">
                        <?php echo e(__('order.backend.product_detail.includes_surcharge')); ?>

                    </p>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    
    <div class="oligo-table-wrapper" style="overflow-x: auto;">
        <table class="oligo-table" id="oligo-sequence-table">
            <thead id="oligo-table-header">
                <!-- Header sẽ được tạo bởi OligoTableManager -->
            </thead>
            <tbody id="oligo-table-body">
                <!-- Body sẽ được tạo bởi OligoTableManager -->
                <?php if(empty($formattedSequences) || count($formattedSequences) === 0): ?>
                    <tr>
                        <td colspan="12" class="text-center text-muted">
                            <div style="padding: 40px;">
                                <i class="fa fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                                <h5><?php echo e(__('order.backend.product_detail.no_sequence_data')); ?></h5>
                                <p class="text-muted">
                                    <?php echo e(__('order.backend.product_detail.no_sequence_data_help')); ?>

                                </p>
                                <div class="mt-3">
                                    <small class="text-info">
                                        Debug info: Order ID: <?php echo e($orderId); ?>, Product ID: <?php echo e($productId ?? 'N/A'); ?>, 
                                        PO Code: <?php echo e($poCode ?? 'N/A'); ?>, Product Type: <?php echo e($productType ?? 'N/A'); ?>

                                    </small>
                                </div>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    
    <?php if($sequences->total() > 0): ?>
        <div class="mt-4 mb-4" style="padding: 15px; background: #ffffff; border: 1px solid #dee2e6; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
            <div style="font-size: 15px; color: #495057; font-weight: 500; text-align: center;">
                📊 <?php echo e(__('order.backend.product_detail.showing_sequences', ['count' => $sequences->total()])); ?>

            </div>
        </div>
    <?php endif; ?>

    
    <?php if(!empty($orderProductId) || !empty($productId)): ?>
        <div class="mt-3 mb-2">
            <?php
                $exportUrl = route('admin.oligo.export')
                    . '?order_id=' . ($orderId ?? '')
                    . '&order_product_id=' . ($orderProductId ?? '')
                    . '&product_id=' . ($productId ?? '')
                    . '&po_code=' . urlencode($orderCode ?? $poCode ?? '')
                    . '&product_name=' . urlencode($orderProductName ?? '')
                    . '&product_type=' . urlencode($productType ?? '');
            ?>
            <a href="<?php echo e($exportUrl); ?>" class="btn btn-success" target="_blank">
                <i class="fa fa-download"></i> <?php echo e(__('order.backend.product_detail.export_excel')); ?>

            </a>
        </div>
    <?php endif; ?>
    
    
    <?php
        $productTypeLower = strtolower($productType ?? '');
        // Genomic Plate + Oligo Screening Plate (osp)
        $isGenomicPlate = in_array($productTypeLower, ['genomic-plate', 'gspga', 'genomic', 'osp']);
        $showPlateLayoutOption = $showPlateLayoutOption ?? false;
        $plateFillOrder = $plateFillOrder ?? 'column';
        $orderProductId = $orderProductId ?? null;
    ?>
    <?php if($isGenomicPlate): ?>
        <?php if($showPlateLayoutOption && $orderProductId): ?>
            <div class="plate-layout-toolbar" style="margin-bottom: 16px; padding: 12px 16px; background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 8px;">
                <label class="mb-0" style="font-weight: 600; margin-right: 12px;"><?php echo e(__('order.backend.product_detail.plate_layout_label')); ?></label>
                <label class="mb-0 mr-3" style="cursor: pointer; margin-right: 16px;">
                    <input type="radio" name="plate_fill_order" value="column" <?php echo e($plateFillOrder === 'column' ? 'checked' : ''); ?>> <?php echo e(__('order.backend.product_detail.plate_layout_column')); ?>

                </label>
                <label class="mb-0 mr-3" style="cursor: pointer; margin-right: 16px;">
                    <input type="radio" name="plate_fill_order" value="row" <?php echo e($plateFillOrder === 'row' ? 'checked' : ''); ?>> <?php echo e(__('order.backend.product_detail.plate_layout_row')); ?>

                </label>
                <button type="button" id="btn-save-plate-layout" class="btn btn-primary btn-sm">
                    <i class="fa fa-save"></i> <?php echo e(__('order.backend.product_detail.save_again')); ?>

                </button>
                <span id="plate-layout-message" class="ml-2 text-success" style="display: none;"></span>
            </div>
        <?php endif; ?>
        <div id="plates-container-admin" style="margin: 20px 0;"></div>
    <?php endif; ?>
    
  </div>
</div>
<?php $__env->stopSection(); ?>


<script src="<?php echo e(asset('js/oligo-table-manager.js')); ?>"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('🔄 Admin Order Detail - Initializing OligoTableManager...');
    
    // Get data from backend
    const sequences = <?php echo json_encode($formattedSequences, 15, 512) ?>; // Sequences của trang hiện tại
    const allSequences = <?php echo json_encode($allFormattedSequences ?? [], 15, 512) ?>; // ✅ TẤT CẢ sequences để render plate grid
    const productType = '<?php echo e($productType); ?>';
    const orderProductName = '<?php echo e($orderProductName); ?>';
    const pagination = <?php echo json_encode($sequences->toArray(), 15, 512) ?>;
    const plateFillOrder = '<?php echo e($plateFillOrder ?? "column"); ?>'; // column = xếp dọc, row = xếp ngang
    const orderProductId = <?php echo e($orderProductId ?? 'null'); ?>;
    const showPlateLayoutOption = <?php echo e(isset($showPlateLayoutOption) && $showPlateLayoutOption ? 'true' : 'false'); ?>;
    
    console.log('📊 Admin Raw Data:', {
        sequences: sequences,
        productType: productType,
        orderProductName: orderProductName,
        sequencesCount: sequences ? sequences.length : 0,
        pagination: pagination
    });
    
    // Convert sequences to array if it's an object
    let sequencesArray = sequences;
    if (sequences && typeof sequences === 'object' && !Array.isArray(sequences)) {
        sequencesArray = Object.values(sequences);
    }
    
    // Check if sequences is valid and has data
    if (!sequencesArray || !Array.isArray(sequencesArray) || sequencesArray.length === 0) {
        console.log('⚠️ No sequences found');
        console.log('🔍 Debug info:', {
            sequences: sequences,
            sequencesArray: sequencesArray,
            sequencesType: typeof sequences,
            sequencesArrayType: typeof sequencesArray,
            sequencesLength: sequences ? sequences.length : 'undefined',
            sequencesArrayLength: sequencesArray ? sequencesArray.length : 'undefined',
            isArray: Array.isArray(sequences),
            isArrayArray: Array.isArray(sequencesArray),
            pagination: pagination,
            paginationData: pagination.data,
            paginationTotal: pagination.total
        });
        
        // Show error message in the table
        const tableBody = document.getElementById('oligo-table-body');
        if (tableBody) {
            tableBody.innerHTML = '<tr><td colspan="12" class="text-center text-muted"><?php echo e(__('order.backend.product_detail.no_sequence_data')); ?></td></tr>';
        }
        return;
    }
    
    // ✅ Sequences are already formatted by OligoDisplayHelper on backend
    // No need to convert - use directly (same format as cart-details)
    let oligoDetails = sequencesArray;

    // ✅ Helper: tính vị trí well từ index và cách xếp (column = xếp dọc, row = xếp ngang)
    function indexToWellPosition(index, fillOrder) {
        const plateNum = Math.floor(index / 96) + 1;
        const wellIndex = index % 96;
        const rows = ['A','B','C','D','E','F','G','H'];
        const cols = ['01','02','03','04','05','06','07','08','09','10','11','12'];
        let rowIdx, colIdx;
        if (fillOrder === 'row') {
            rowIdx = Math.floor(wellIndex / 12);
            colIdx = wellIndex % 12;
        } else {
            colIdx = Math.floor(wellIndex / 8);
            rowIdx = wellIndex % 8;
        }
        return plateNum + ' ' + rows[rowIdx] + cols[colIdx];
    }
    // Gán position cho từng sequence khi là Oligo Plate (genomic, gspga, osp) theo plateFillOrder
    function applyPlatePositions(seqList, fillOrder) {
        fillOrder = fillOrder || 'column';
        return seqList.map((seq, i) => {
            const hasPosition = seq.position || seq.Position;
            return { ...seq, position: hasPosition ? (seq.position || seq.Position) : indexToWellPosition(i, fillOrder) };
        });
    }
    
    console.log('📋 Admin Pre-formatted Data (from OligoDisplayHelper):', oligoDetails);
    
    // Debug modifications detection
    console.log('🔍 Modifications Check:');
    oligoDetails.forEach((seq, index) => {
        console.log(`  Sequence ${index + 1} (${seq.name}):`);
        console.log(`    five_prime_mod: "${seq.five_prime_mod}"`);
        console.log(`    three_prime_mod: "${seq.three_prime_mod}"`);
        console.log(`    modified5prime: "${seq.modified5prime}"`);
        console.log(`    modified3prime: "${seq.modified3prime}"`);
        console.log(`    oligo_type: "${seq.oligoType}"`);
        console.log(`    customization: "${seq.customization}"`);
        console.log(`    oligoForm: "${seq.oligoForm}"`);
    });
    
    // Determine table product type (ENHANCED logic for accuracy)
    let tableProductType = 'standard';
    
    // Priority 1: Check product type from backend (most reliable)
    const productTypeLower = productType.toLowerCase();
    
    if (productTypeLower === 'endo_exo') {
        tableProductType = 'endo_exo';
        console.log('🎯 Using endo_exo from backend productType');
    } else if (productTypeLower === 'single_fluor') {
        tableProductType = 'single_fluor';
        console.log('🎯 Using single_fluor from backend productType');
    } else if (productTypeLower === 'probe') {
        tableProductType = 'probe';
        console.log('🎯 Using probe from backend productType');
    } else if (productTypeLower === 'genomic') {
        tableProductType = 'genomic';
        console.log('🎯 Using genomic from backend productType');
    } else if (productTypeLower === 'gspga') {
        tableProductType = 'gspga';
        console.log('🎯 Using gspga from backend productType');
    } else if (productTypeLower === 'premium') {
        tableProductType = 'premium';
        console.log('🎯 Using premium from backend productType');
    } else if (productTypeLower === 'hiod') {
        tableProductType = 'hiod';
        console.log('🎯 Using hiod from backend productType');
    } else if (productTypeLower === 'long') {
        tableProductType = 'long';
        console.log('🎯 Using long from backend productType');
    } else if (productTypeLower === 'osp') {
        tableProductType = 'osp';
        console.log('🎯 Using osp from backend productType');
    } else {
        // Priority 2: Check product name
        const productNameLower = orderProductName.toLowerCase();
        
        if (productNameLower.includes('endo') || productNameLower.includes('exo') || 
            productNameLower.includes('modification')) {
            tableProductType = 'endo_exo';
            console.log('🎯 Detected endo_exo from product name');
        } else if (productNameLower.includes('single') || productNameLower.includes('fluor')) {
            tableProductType = 'single_fluor';
            console.log('🎯 Detected single_fluor from product name');
        } else if (productNameLower.includes('probe') || productNameLower.includes('taqman')) {
            tableProductType = 'probe';
            console.log('🎯 Detected probe from product name');
        } else {
            // Priority 3: Check first oligo type patterns
            if (oligoDetails.length > 0) {
                const firstOligoType = (oligoDetails[0].oligoType || '').toLowerCase();
                if (firstOligoType.includes('modi') || firstOligoType.includes('thiol') || 
                    firstOligoType.includes('nh2') || firstOligoType.includes('biotin')) {
                    tableProductType = 'endo_exo';
                    console.log('🎯 Detected endo_exo from oligo type');
                } else if (firstOligoType.includes('single') && !firstOligoType.includes('premium')) {
                    tableProductType = 'single_fluor';
                    console.log('🎯 Detected single_fluor from oligo type');
                } else if (firstOligoType.includes('probe') || firstOligoType.includes('taqman')) {
                    tableProductType = 'probe';
                    console.log('🎯 Detected probe from oligo type');
                } else if (firstOligoType.includes('premium')) {
                    tableProductType = 'premium';
                    console.log('🎯 Detected premium from oligo type');
                } else if (firstOligoType.includes('hiod')) {
                    tableProductType = 'hiod';
                    console.log('🎯 Detected hiod from oligo type');
                } else if (firstOligoType.includes('long')) {
                    tableProductType = 'long';
                    console.log('🎯 Detected long from oligo type');
                }
            }
        }
    }
    
    console.log('🎯 Admin Final Table Product Type:', tableProductType);

    // ✅ Oligo Plate (genomic, gspga, osp): gán position theo thứ tự và plateFillOrder để hiển thị cột Vị trí
    const isPlateType = ['genomic', 'gspga', 'osp'].indexOf(tableProductType) >= 0;
    if (isPlateType) {
        oligoDetails = applyPlatePositions(oligoDetails, plateFillOrder);
    }
    
    // Initialize OligoTableManager (EXACT same as frontend cart-details)
    if (typeof OligoTableManager !== 'undefined') {
        try {
            window.oligoTableManager = new OligoTableManager();
            
            // Create table header (không hiển thị cột thao tác, giống frontend)
            window.oligoTableManager.createTableHeader(tableProductType, 'oligo-table-header', false);
            
            // Update table body (không hiển thị cột thao tác, giống frontend)
            window.oligoTableManager.updateOligoTable(oligoDetails, 'oligo-table-body', tableProductType, false);
            
            // Store data globally (same as frontend)
            window.adminOligoDetails = oligoDetails;
            window.adminTableProductType = tableProductType;
            
            console.log('✅ Admin OligoTableManager initialized successfully');
            console.log('📊 Table created with', oligoDetails.length, 'sequences');
            console.log('🎯 Using table config:', tableProductType);
            
            // ✅ Render plate grid SAU KHI bảng đã render xong (sử dụng TẤT CẢ sequences, không chỉ trang hiện tại)
            setTimeout(() => {
                const productTypeLower = productType.toLowerCase();
                if (productTypeLower === 'genomic-plate' || productTypeLower === 'gspga' || productTypeLower === 'genomic' || productTypeLower === 'osp') {
                    // Sử dụng allSequences thay vì oligoDetails (chỉ có sequences của trang hiện tại)
                    const allSequencesArray = Array.isArray(allSequences) ? allSequences : Object.values(allSequences);
                    if (allSequencesArray && allSequencesArray.length > 0) {
                        renderAdminPlates(allSequencesArray, plateFillOrder);
                    }
                }
            }, 100); // Delay 100ms để đảm bảo bảng đã render xong

            // Lưu cách xếp plate (chỉ khi đơn tay + Oligo Plate)
            if (showPlateLayoutOption && orderProductId) {
                document.getElementById('btn-save-plate-layout')?.addEventListener('click', function() {
                    const selected = document.querySelector('input[name="plate_fill_order"]:checked');
                    const newFillOrder = selected ? selected.value : 'column';
                    const msgEl = document.getElementById('plate-layout-message');
                    const btn = this;
                    btn.disabled = true;
                    if (msgEl) msgEl.style.display = 'none';
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '<?php echo e(csrf_token()); ?>';
                    fetch('<?php echo e(route("admin.oligo.save-plate-layout")); ?>', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({
                            order_product_id: orderProductId,
                            plate_fill_order: newFillOrder,
                            _token: csrfToken
                        })
                    })
                    .then(r => r.json())
                    .then(data => {
                        btn.disabled = false;
                        if (data.success) {
                            if (msgEl) {
                                msgEl.textContent = <?php echo json_encode(__('order.backend.product_detail.save_success_short'), 15, 512) ?>;
                                msgEl.style.display = 'inline';
                                msgEl.className = 'ml-2 text-success';
                            }
                            const allArr = Array.isArray(allSequences) ? allSequences : Object.values(allSequences);
                            if (allArr && allArr.length > 0) {
                                const withPositions = applyPlatePositions(allArr, newFillOrder);
                                renderAdminPlates(withPositions, newFillOrder);
                                if (window.oligoTableManager && window.adminTableProductType) {
                                    window.oligoTableManager.updateOligoTable(withPositions, 'oligo-table-body', window.adminTableProductType, false);
                                }
                            }
                        } else {
                            if (msgEl) {
                                msgEl.textContent = data.message || <?php echo json_encode(__('order.backend.product_detail.save_failed_short'), 15, 512) ?>;
                                msgEl.style.display = 'inline';
                                msgEl.className = 'ml-2 text-danger';
                            }
                        }
                    })
                    .catch(() => {
                        btn.disabled = false;
                        if (msgEl) {
                            msgEl.textContent = <?php echo json_encode(__('order.backend.product_detail.connection_error_short'), 15, 512) ?>;
                            msgEl.style.display = 'inline';
                            msgEl.className = 'ml-2 text-danger';
                        }
                    });
                });
            }
            
        } catch (error) {
            console.error('❌ Error initializing OligoTableManager:', error);
            
            
            // Show detailed error info
            console.error('Error details:', error);
            console.log('Data that caused error:', oligoDetails);
            console.log('Table product type:', tableProductType);
        }
    } else {
        console.error('❌ OligoTableManager not found!');
        
        
        // Check what scripts are loaded
        const scripts = Array.from(document.querySelectorAll('script[src]')).map(s => s.src);
        console.log('Loaded scripts:', scripts);
        console.log('OligoTableManager script found:', scripts.some(s => s.includes('oligo-table-manager')));
    }
});

// Debug function để kiểm tra data
window.debugAdminOligoDisplay = function() {
    const sequences = <?php echo json_encode($formattedSequences, 15, 512) ?>;
    const pagination = <?php echo json_encode($sequences->toArray(), 15, 512) ?>;
    const productType = '<?php echo e($productType); ?>';
    
    console.group('🐛 Admin Oligo Display Debug');
    console.log('📊 Raw sequences from database:', sequences);
    console.log('📄 Pagination info:', pagination);
    console.log('🎯 Product type detected:', productType);
    console.log('🏷️ Order product name:', '<?php echo e($orderProductName); ?>');
    console.log('🔧 OligoTableManager available:', !!window.oligoTableManager);
    console.log('📋 Converted admin data:', window.adminOligoDetails);
    console.log('🎨 Table product type:', window.adminTableProductType);
    
    // Check table elements
    const table = document.getElementById('oligo-sequence-table');
    const header = document.getElementById('oligo-table-header');
    const body = document.getElementById('oligo-table-body');
    
    console.log('🏗️ Table elements:');
    console.log('  Table:', !!table);
    console.log('  Header:', !!header, header ? `(${header.children.length} rows)` : '');
    console.log('  Body:', !!body, body ? `(${body.children.length} rows)` : '');
    
    if (window.oligoTableManager) {
        console.log('⚙️ OligoTableManager configs available:', Object.keys(window.oligoTableManager.tableConfigs));
        
        const config = window.oligoTableManager.tableConfigs[window.adminTableProductType];
        if (config) {
            console.log('✅ Config found for', window.adminTableProductType, ':', config);
        } else {
            console.log('❌ No config found for', window.adminTableProductType);
        }
    }
    
    console.groupEnd();
};

// ✅ Function để render plate grid từ admin order data. fillOrder: 'column' = xếp dọc, 'row' = xếp ngang
function renderAdminPlates(oligoData, fillOrder) {
    fillOrder = fillOrder || 'column';
    const container = document.getElementById('plates-container-admin');
    if (!container) {
        console.log('⚠️ Admin plate container not found');
        return;
    }
    
    // Parse position để tạo plate structure
    const plates = {};
    
    oligoData.forEach((seq, index) => {
        const position = seq.position || seq.Position || null;
        
        if (position) {
            // Parse position: "1 A01" -> plateNumber = 1, well = "A01"
            // Hoặc "A01" (chỉ có well, không có plate number)
            let plateNumber = 1;
            let well = null;
            
            const match = position.match(/^(\d+)\s+(.+)$/);
            if (match) {
                plateNumber = parseInt(match[1]);
                well = match[2].trim();
            } else {
                // Nếu không có plate number, thử parse well trực tiếp
                const wellMatch = position.match(/^([A-H])(\d{1,2})$/i);
                if (wellMatch) {
                    well = wellMatch[0].toUpperCase();
                    // Nếu well có format A01, A1, etc., normalize thành A01
                    if (well.length === 2) {
                        well = well.charAt(0) + '0' + well.charAt(1);
                    }
                }
            }
            
            if (well) {
                if (!plates[plateNumber]) {
                    plates[plateNumber] = {};
                }
                plates[plateNumber][well] = seq;
            }
        }
    });
    
    // Nếu không có position, tính dựa trên số lượng sequences (theo xếp dọc hoặc xếp ngang)
    if (Object.keys(plates).length === 0) {
        const sequencesPerPlate = 96;
        const numPlates = Math.ceil(oligoData.length / sequencesPerPlate);
        const rows = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
        const cols = ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11', '12'];
        
        let seqIdx = 0;
        for (let plateIdx = 1; plateIdx <= numPlates; plateIdx++) {
            if (!plates[plateIdx]) {
                plates[plateIdx] = {};
            }
            
            if (fillOrder === 'row') {
                // Xếp ngang: A01→A12, B01→B12, ...
                for (let rowIdx = 0; rowIdx < rows.length && seqIdx < oligoData.length; rowIdx++) {
                    for (let colIdx = 0; colIdx < cols.length && seqIdx < oligoData.length; colIdx++) {
                        const wellId = `${rows[rowIdx]}${cols[colIdx]}`;
                        plates[plateIdx][wellId] = oligoData[seqIdx];
                        seqIdx++;
                    }
                }
            } else {
                // Xếp dọc (mặc định): A01→H01, A02→H02, ...
                for (let colIdx = 0; colIdx < cols.length && seqIdx < oligoData.length; colIdx++) {
                    for (let rowIdx = 0; rowIdx < rows.length && seqIdx < oligoData.length; rowIdx++) {
                        const wellId = `${rows[rowIdx]}${cols[colIdx]}`;
                        plates[plateIdx][wellId] = oligoData[seqIdx];
                        seqIdx++;
                    }
                }
            }
        }
    }
    
    // Render plates
    container.innerHTML = '';
    const plateNumbers = Object.keys(plates).sort((a, b) => parseInt(a) - parseInt(b));
    
    plateNumbers.forEach(plateNum => {
        const plateData = plates[plateNum];
        const plateDiv = document.createElement('div');
        plateDiv.className = 'plate-container';
        plateDiv.style.cssText = 'border: 1px solid #ddd; margin: 20px 0; padding: 15px; border-radius: 5px; background: #fff;';
        
        plateDiv.innerHTML = `
            <div class="plate-title" style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px;">
                <span style="font-weight: bold; font-size: 16px;"><?php echo e(__('order.backend.product_detail.plate_add_label')); ?></span>
                <span style="font-weight: bold; font-size: 20px; color: #007bff;">${plateNum}</span>
            </div>
            ${generate96WellPlateForAdmin(parseInt(plateNum), plateData)}
        `;
        
        container.appendChild(plateDiv);
    });
}

// ✅ Function để generate 96-well plate grid cho admin
function generate96WellPlateForAdmin(plateNumber, plateData) {
    const rows = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
    const cols = ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11', '12'];
    
    let gridHTML = '<div class="plate-grid" style="display: grid; grid-template-columns: 30px repeat(12, 1fr); grid-template-rows: 30px repeat(8, 1fr); gap: 1px; background: #ddd; overflow-x: auto;">';
    
    // Empty corner cell
    gridHTML += '<div class="plate-label" style="display: flex; align-items: center; justify-content: center; background: #f8f9fa; font-weight: bold;"></div>';
    
    // Column headers (01-12)
    cols.forEach(col => {
        gridHTML += `<div class="plate-label plate-col-header" style="display: flex; align-items: center; justify-content: center; background: #f8f9fa; font-weight: bold; padding: 4px;">${col}</div>`;
    });
    
    // Rows A-H with wells
    rows.forEach(row => {
        // Row label
        gridHTML += `<div class="plate-label plate-row-header" style="display: flex; align-items: center; justify-content: center; background: #f8f9fa; font-weight: bold; padding: 4px;">${row}</div>`;
        
        // Wells
        cols.forEach(col => {
            const wellId = `${row}${col}`;
            const sequence = plateData[wellId];
            const isFilled = !!sequence;
            const wellClass = isFilled ? 'filled' : 'empty';
            const wellText = isFilled ? (sequence.name || wellId) : wellId;
            const wellStyle = isFilled 
                ? 'background: #d1ecf1; font-weight: bold; color: #333; font-size: 10px; padding: 2px;'
                : 'background: #f8f9fa; color: #999; font-size: 10px; padding: 2px;';
            
            gridHTML += `<div class="plate-well ${wellClass}" data-well="${wellId}" data-plate="${plateNumber}" style="min-width: 40px; min-height: 40px; display: flex; align-items: center; justify-content: center; ${wellStyle} word-break: break-word; overflow: hidden; text-overflow: ellipsis;" title="${isFilled ? (sequence.name || '') : ''}">${wellText}</div>`;
        });
    });
    
    gridHTML += '</div>';
    return gridHTML;
}
</script>


<style>
.oligo-summary {
    background-color: #f8f9fa;
    padding: 15px;
    border-radius: 5px;
    margin-bottom: 20px;
    border-left: 4px solid #007bff;
}

.oligo-table-wrapper {
    overflow-x: auto;
    width: 100%;
    max-width: 100%;
    margin: 20px 0;
    padding: 0;
    box-sizing: border-box;
}

.oligo-table {
    width: 100%;
    max-width: 100%;
    background: #fff;
    border-collapse: collapse;
    margin-bottom: 20px;
    font-size: 13px;
    table-layout: auto;
    min-width: 1350px;
}

.oligo-table th {
    background-color: #f8f9fa;
    font-weight: 600;
    padding: 10px 8px;
    text-align: center;
    border: 1px solid #dee2e6;
    font-size: 12px;
    white-space: nowrap;
}

.oligo-table td {
    padding: 10px 8px;
    border: 1px solid #dee2e6;
    vertical-align: middle;
    font-size: 13px;
    word-break: break-word;
}

.oligo-table tbody tr:hover {
    background: #f5f5f5;
}

.oligo-table tbody tr:nth-child(even) {
    background: #fafafa;
}

/* Class-based widths (giống frontend) - được gán bởi OligoTableManager */
.oligo-th-number   { width: 60px;  min-width: 60px;  padding: 8px 4px; text-align: center; }
.oligo-th-name     { width: 150px; min-width: 130px; text-align: left; padding: 8px 6px; }
.oligo-th-sequence { width: 360px; min-width: 300px; text-align: left; padding: 8px 6px; }
.oligo-th-length   { width: 70px;  min-width: 60px;  padding: 8px 4px; text-align: center; }
.oligo-th-od       { width: 60px;  min-width: 55px;  padding: 8px 4px; text-align: center; }
.oligo-th-type     { width: 140px; min-width: 120px; text-align: center; padding: 8px 4px; }
.oligo-th-form     { width: 95px;  min-width: 85px;  text-align: center; padding: 8px 4px; }
.oligo-th-customization { width: 95px; min-width: 85px; text-align: center; padding: 8px 4px; }
.oligo-th-price    { width: 100px; min-width: 90px;  padding: 8px 4px; text-align: center; }
.oligo-th-surcharge{ width: 90px;  min-width: 80px;  padding: 8px 4px; text-align: center; }
.oligo-th-total    { width: 120px; min-width: 100px; padding: 8px 4px; text-align: center; }

/* Fallback width cho các bảng có cột Vị trí + Loại Oligo */
.oligo-table th:nth-child(11),
.oligo-table td:nth-child(11) {
    min-width: 95px;
}

.oligo-table th:nth-child(12),
.oligo-table td:nth-child(12) {
    min-width: 130px;
}

.oligo-table td:nth-child(1) { text-align: center; font-weight: 600; color: #666; font-size: 12px; }
.oligo-table td:nth-child(2) { text-align: left; font-weight: 600; color: #333; }
.oligo-table td:nth-child(3) { text-align: left; font-family: 'Courier New', monospace; word-break: break-all; line-height: 1.4; }

.badge {
    display: inline-block;
    padding: 4px 8px;
    font-size: 11px;
    font-weight: 500;
    border-radius: 4px;
}

.badge-primary {
    background-color: #007bff;
    color: white;
}

.text-success {
    color: #28a745 !important;
}

.text-danger {
    color: #dc3545 !important;
}

.text-info {
    color: #17a2b8 !important;
}

.text-warning {
    color: #ffc107 !important;
}

/* Responsive cho mobile */
@media (max-width: 768px) {
    .oligo-table-wrapper {
        font-size: 12px;
    }
    .oligo-table {
        min-width: 1000px;
    }
    .oligo-th-sequence {
        width: 200px;
        min-width: 150px;
    }
    .oligo-table td:nth-child(3) {
        width: 200px;
        min-width: 150px;
    }
}

/* Pagination styling */
.pagination {
    margin: 0 !important;
    display: flex !important;
    justify-content: center !important;
    gap: 5px !important;
}

.pagination .page-item {
    list-style: none !important;
}

.pagination .page-link {
    color: #007bff !important;
    background-color: #fff !important;
    border: 1px solid #dee2e6 !important;
    padding: 8px 12px !important;
    border-radius: 4px !important;
    text-decoration: none !important;
    font-weight: 500 !important;
    transition: all 0.2s !important;
}

.pagination .page-link:hover {
    background-color: #007bff !important;
    color: white !important;
    border-color: #007bff !important;
}

.pagination .page-item.active .page-link {
    background-color: #007bff !important;
    color: white !important;
    border-color: #007bff !important;
}

.pagination .page-item.disabled .page-link {
    color: #6c757d !important;
    background-color: #f8f9fa !important;
    cursor: not-allowed !important;
    opacity: 0.5 !important;
}
</style>

<?php echo $__env->make('backend.dashboard.layout', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\xampp\htdocs\phusa\resources\views/backend/oligo/order-detail.blade.php ENDPATH**/ ?>