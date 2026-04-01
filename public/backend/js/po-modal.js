function poModalT(key) {
    var o = window.orderBackendI18n || {};
    return o[key] || '';
}
function poModalTf(key, fallback) {
    var t = poModalT(key);
    return t || fallback || '';
}
$(document).ready(function() {
    // Handle PO badge clicks
    $(document).on('click', '.po-clickable', function() {
        var poCode = $(this).data('po-code');
        var orderId = $(this).data('order-id');
        var productType = $(this).data('product-type');
        var productCount = $(this).data('product-count');
        var poIndex = $(this).data('po-index');
        var productName = $(this).data('product-name');
        
        // Set modal title with product name if available
        var modalTitle = poCode;
        if (productName && productName !== 'N/A') {
            modalTitle = poCode + ' - ' + productName;
        }
        $('#poCode').text(modalTitle);
        
        // Show modal
        $('#poModal').modal('show');
        
        // Load PO details with index to identify the specific PO
        loadPODetails(orderId, poCode, poIndex);
    });
    
    // Handle shipping modal button clicks
    $(document).on('click', '.open-shipping-modal', function(e) {
        e.preventDefault();
        var poCode = $(this).data('po-code');
        var orderId = parseInt($(this).data('order-id'));
        var poIndex = $(this).data('po-index');
        openShippingModal(poCode, orderId, poIndex);
    });
    
    // Handle tracking code clicks in order table
    $(document).on('click', '.tracking-code-clickable', function(e) {
        e.preventDefault();
        var poCode = $(this).data('po-code');
        var orderId = parseInt($(this).data('order-id'));
        var poIndex = $(this).data('po-index');
        openShippingModal(poCode, orderId, poIndex);
    });
    
    // Handle export to Excel button clicks (from PO badges)
    $(document).on('click', '.export-to-excel', function(e) {
        e.preventDefault();
        var poCode = $(this).data('po-code');
        var orderId = parseInt($(this).data('order-id'));
        
        // Get additional data from the clicked PO badge (fallback for external buttons)
        var poBadge = $('.po-clickable[data-po-code="' + poCode + '"][data-order-id="' + orderId + '"]');
        var productType = poBadge.data('product-type') || '';
        var poIndex = poBadge.data('po-index') || 0;
        var productName = poBadge.data('product-name') || '';
        var productIdentifier = poBadge.data('product-identifier') || '';
        var productId = poBadge.data('product-id') || '';
        var orderProductId = poBadge.data('order-product-id') || '';
        
        exportToExcel(poCode, orderId, productName, productType, poIndex, orderProductId, productIdentifier, productId);
    });
    
    // Handle export to Excel button clicks (from PO modal)
    $(document).on('click', '.export-to-excel-modal', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        try {
            var poCode = $(this).data('po-code');
            var orderId = parseInt($(this).data('order-id'));
            var productName = $(this).data('product-name') || '';
            var productType = $(this).data('product-type') || '';
            var poIndex = $(this).data('po-index') || 0;
            var orderProductId = $(this).data('order-product-id') || '';
            var productIdentifier = $(this).data('product-identifier') || '';
            var productId = $(this).data('product-id') || '';
            
            // ✅ Validation: Kiểm tra các tham số bắt buộc
            if (!orderId || isNaN(orderId)) {
                console.error('❌ Export Excel Error: orderId is missing or invalid', orderId);
                alert(poModalTf('po_err_no_order_info', 'Error: Order information not found. Please try again.'));
                return;
            }
            
            if (!poCode || poCode === '') {
                console.error('❌ Export Excel Error: poCode is missing', poCode);
                alert(poModalTf('po_err_no_code', 'Error: PO code not found. Please try again.'));
                return;
            }
            
            exportToExcel(poCode, orderId, productName, productType, poIndex, orderProductId, productIdentifier, productId);
        } catch (error) {
            console.error('❌ Export Excel Error:', error);
            alert(poModalTf('po_err_export_excel', 'An error occurred while exporting Excel. Please try again or contact admin.'));
        }
    });
    
    // Handle show product detail button clicks (from PO modal)
    $(document).on('click', '.show-product-detail-modal', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        try {
            var poCode = $(this).data('po-code');
            var orderId = parseInt($(this).data('order-id'));
            var productName = $(this).data('product-name') || '';
            var productType = $(this).data('product-type') || '';
            var poIndex = $(this).data('po-index') || 0;
            var orderProductId = $(this).data('order-product-id') || '';
            var productIdentifier = $(this).data('product-identifier') || '';
            
            // ✅ Validation: Kiểm tra các tham số bắt buộc
            if (!orderId || isNaN(orderId)) {
                console.error('❌ Show Detail Error: orderId is missing or invalid', orderId);
                alert(poModalTf('po_err_no_order_info', 'Error: Order information not found. Please try again.'));
                return;
            }
            
            if (!poCode || poCode === '') {
                console.error('❌ Show Detail Error: poCode is missing', poCode);
                alert(poModalTf('po_err_no_code', 'Error: PO code not found. Please try again.'));
                return;
            }
            
            showProductDetailFromModal(poCode, orderId, productName, productType, poIndex, orderProductId, productIdentifier);
        } catch (error) {
            console.error('❌ Show Detail Error:', error);
            alert(poModalTf('po_err_open_detail', 'An error occurred while opening product details. Please try again or contact admin.'));
        }
    });
    
    function loadPODetails(orderId, poCode, poIndex) {
        // Debug logging
        console.log('loadPODetails called with:', {
            orderId: orderId,
            poCode: poCode,
            poIndex: poIndex,
            poIndexType: typeof poIndex,
            poIndexValue: poIndex || 0
        });
        
        // Show loading
        $('#poModalContent').html(`
            <div class="text-center">
                <i class="fa fa-spinner fa-spin fa-2x"></i>
                <p>${poModalTf('po_loading_data', 'Loading data...')}</p>
            </div>
        `);
        
        // Make AJAX request to get PO details
        $.ajax({
            url: '/admin/order/po-details',
            method: 'GET',
            data: {
                order_id: orderId,
                po_code: poCode,
                po_index: poIndex || 0
            },
            success: function(response) {
                if (response.success) {
                    renderPOModal(response.data);
                } else {
                    $('#poModalContent').html(`
                        <div class="alert alert-danger">
                            <i class="fa fa-exclamation-triangle"></i>
                            ${poModalTf('po_cannot_load_data', 'Cannot load PO data')}: ${response.message || poModalTf('js_error_generic', 'Error')}
                        </div>
                    `);
                }
            },
            error: function(xhr, status, error) {
                $('#poModalContent').html(`
                    <div class="alert alert-danger">
                        <i class="fa fa-exclamation-triangle"></i>
                        ${poModalTf('po_connection_error', 'Connection error')}: ${error}
                    </div>
                `);
            }
        });
    }
    
    function renderPOModal(data) {
        var order = data.order;
        var poData = data.po_data;
        var poIndex = data.po_index || 0; // Get po_index from response
        var products = data.products || []; // Get products from response
        var poCode = poData ? poData.po_code : (order.po_code || 'N/A');
        
        // Debug logging
        console.log('PO Modal Data:', {
            poCode: poCode,
            poData: poData,
            poIndex: poIndex,
            products: products,
            orderId: order.id,
            poDataProductType: poData ? poData.product_type : 'poData is null',
            poDataDocumentLink: poData ? poData.document_link : 'no document_link in poData',
            orderDocumentLink: order.document_link
        });
        
        // Xác định trạng thái PO dựa trên PRODUCTION của PO cụ thể (ưu tiên cao nhất)
        var statusClass = 'po-status-new';
        var statusText = poModalTf('po_status_new', 'New order');
        
        // Lấy production records của PO cụ thể từ response
        var productions = (data && data.productions) ? data.productions : (poData && poData.productions ? poData.productions : []);
        
        console.log('PO Status Check - Productions:', {
            poCode: poCode,
            productionsSource: (data && data.productions) ? 'from data.productions' : 'from poData.productions',
            productionsCount: productions.length,
            productions: productions
        });
        
        // ✅ ƯU TIÊN 1: Kiểm tra trạng thái hủy đơn (ưu tiên cao nhất)
        if (order.confirm === 'cancle') {
            statusClass = 'po-status-cancelled';
            statusText = poModalTf('po_status_cancelled', 'Cancelled');
        }
        // ✅ ƯU TIÊN 2: Kiểm tra trạng thái PRODUCTION của PO cụ thể
        else if (productions && productions.length > 0) {
            // Kiểm tra trạng thái của production(s) thuộc PO này
            var allCompleted = true;
            var hasPending = false;
            var hasProcessing = false;
            var hasWaitingDelivery = false;
            var hasShipping = false;
            var hasDelivered = false;
            
            for (var i = 0; i < productions.length; i++) {
                var production = productions[i];
                
                if (production.status === 'pending') {
                    hasPending = true;
                    allCompleted = false;
                } else if (production.status === 'processing') {
                    hasProcessing = true;
                    allCompleted = false;
                } else if (production.status === 'waiting_delivery') {
                    hasWaitingDelivery = true;
                    allCompleted = false;
                } else if (production.status === 'shipping') {
                    hasShipping = true;
                } else if (production.status === 'delivered') {
                    hasDelivered = true;
                } else if (production.status !== 'completed') {
                    allCompleted = false;
                }
            }
            
            console.log('PO Status Check - Production Analysis:', {
                poCode: poCode,
                hasPending: hasPending,
                hasProcessing: hasProcessing,
                hasWaitingDelivery: hasWaitingDelivery,
                hasShipping: hasShipping,
                hasDelivered: hasDelivered,
                allCompleted: allCompleted
            });
            
            // Xác định trạng thái dựa trên production
            if (hasDelivered) {
                statusClass = 'po-status-completed';
                statusText = poModalTf('po_status_delivered', 'Delivered');
            } else if (hasShipping) {
                statusClass = 'po-status-shipping';
                statusText = poModalTf('po_status_shipping', 'Shipping');
            } else if (hasWaitingDelivery) {
                statusClass = 'po-status-shipping';
                statusText = poModalTf('po_status_waiting_delivery', 'Waiting delivery');
            } else if (allCompleted && !hasProcessing && !hasPending) {
                statusClass = 'po-status-completed';
                statusText = poModalTf('po_status_completed', 'Completed');
            } else if (hasProcessing) {
                statusClass = 'po-status-processing';
                statusText = poModalTf('po_status_processing', 'Processing');
            } else if (hasPending) {
                statusClass = 'po-status-new';
                statusText = poModalTf('po_status_unprocessed', 'Unprocessed');
            } else {
                statusClass = 'po-status-new';
                statusText = poModalTf('po_status_new', 'New order');
            }
        }
        // ✅ ƯU TIÊN 3: Fallback - Kiểm tra trạng thái giao hàng từ order
        else if (order.delivery === 'shipping') {
            statusClass = 'po-status-shipping';
            statusText = poModalTf('po_status_shipping', 'Shipping');
        }
        else if (order.delivery === 'delivered') {
            statusClass = 'po-status-completed';
            statusText = poModalTf('po_status_delivered', 'Delivered');
        }
        // ✅ ƯU TIÊN 4: Fallback - Kiểm tra order.confirm
        else if (order.confirm === 'confirm') {
            statusClass = 'po-status-processing';
            statusText = poModalTf('po_status_processing', 'Processing');
        }
        // ✅ ƯU TIÊN 5: Trạng thái pending
        else if (order.confirm === 'pending') {
            // Phân biệt đơn hàng online chưa thanh toán
            if (order.method === 'online' && order.payment === 'unpaid') {
                statusClass = 'po-status-awaiting-payment';
                statusText = poModalTf('po_status_awaiting_payment', 'Awaiting payment');
            } else {
                statusClass = 'po-status-new';
                statusText = poModalTf('po_status_new', 'New order');
            }
        }
        
        var paymentMethod = '';
        switch(order.method) {
            case 'online':
                paymentMethod = poModalTf('po_payment_online', 'Online payment');
                break;
            case 'debt':
                paymentMethod = poModalTf('po_payment_debt', 'Debt');
                break;
            case 'accumulated_fund':
                paymentMethod = poModalTf('po_payment_wallet', 'Accumulated fund');
                break;
            case 'promotional_account':
                paymentMethod = poModalTf('po_payment_promo', 'Promotional account');
                break;
            case 'internal':
                paymentMethod = poModalTf('po_payment_internal', 'Internal account');
                break;
            default:
                paymentMethod = poModalTf('po_payment_unknown', 'Unknown');
        }
        
        var productName = 'N/A';
        var productQuantity = 1;
        var productPrice = 0;
        var totalAmount = 0;
        var isOligoProduct = false;
        var hasDetailList = data.has_detail_list || false; // ✅ Đọc từ backend (đáng tin cậy nhất)
        var hasExcelFile = false;
        var excelFileName = null;
        var currentProduct = null;
        // ✅ Kiểm tra xem đơn hàng có phải là manual order (tạo từ backend) không
        var isManualOrder = data.is_manual_order || false;
        
        // ✅ ƯU TIÊN: Kiểm tra file Excel từ API response (database)
        if (data.excel_file) {
            hasExcelFile = true;
            excelFileName = data.excel_file.file_name || 'file.xlsx';
            console.log('✅ Found Excel file from API response (database):', excelFileName);
        }
        
        // Use products from poData first (these are already filtered by PO code from backend)
        if (poData && poData.products && poData.products.length > 0) {
            currentProduct = poData.products[0];
            productName = currentProduct.name || 'N/A';
            productQuantity = parseInt(currentProduct.qty) || 1;
            productPrice = parseFloat(currentProduct.price) || 0;
            totalAmount = productQuantity * productPrice;
            
            // Keep original products array untouched; avoid losing option data for variant rendering
            
            // ✅ Check if this is an OLIGO product (NOT IST, BIO, GEN, SER - those are NOT oligo)
            // Only 'oli', 'oligo' and oligo subtypes are considered oligo products
            var oligoProductTypes = ['oli', 'oligo', 'premium', 'long', 'hiod', 'genomic', 'osp', 'gspga', 'endo_exo', 'single_fluor', 'probe'];
            if (oligoProductTypes.includes(poData.product_type)) {
                isOligoProduct = true;
            }
            
            // Check for uploaded Excel file and detail list
            if (currentProduct.option && currentProduct.option !== '[]') {
                try {
                    var options = typeof currentProduct.option === 'string' ? JSON.parse(currentProduct.option) : currentProduct.option;
                    console.log('🔍 Checking Excel file in poData.products[0].option:', {
                        optionRaw: currentProduct.option,
                        optionType: typeof currentProduct.option,
                        optionsParsed: options,
                        hasExcelFilePath: options && options['excel_file_path'],
                        excelFilePathValue: options ? options['excel_file_path'] : null
                    });
                    
                    // Check multiple possible keys for Excel file
                    var excelPath = options && (options['excel_file_path'] || options['excel_file'] || options['file_path']);
                    if (excelPath && String(excelPath).trim() !== '') {
                        hasExcelFile = true;
                        excelFileName = options['excel_file_name'] || options['file_name'] || 'file.xlsx';
                        console.log('✅ Found Excel file in poData.products[0]:', excelFileName, 'Path:', excelPath);
                    }
                    
                    // Kiểm tra có danh sách chi tiết (oligo_sequences hoặc gblock_items)
                    if (options && (
                        (Array.isArray(options.oligo_sequences) && options.oligo_sequences.length > 0) ||
                        (Array.isArray(options.gblock_items) && options.gblock_items.length > 0)
                    )) {
                        hasDetailList = true;
                    }
                } catch (e) {
                    console.error('❌ Error parsing option in poData.products[0]:', e);
                }
            }
        }
        // If no product found in poData, try products array as fallback (this should now be filtered by PO code)
        else if (products && products.length > 0) {
            currentProduct = products[0];
            
            if (currentProduct) {
                productName = currentProduct.name || 'N/A';
                productQuantity = parseInt(currentProduct.qty) || 1;
                productPrice = parseFloat(currentProduct.price) || 0;
                totalAmount = productQuantity * productPrice;
                
                // Keep original products array untouched; avoid losing option data for variant rendering
                
                // ✅ Check if this is an OLIGO product (NOT IST, BIO, GEN, SER - those are NOT oligo)
                if (currentProduct.option && currentProduct.option !== '[]') {
                    try {
                        var options = typeof currentProduct.option === 'string' ? JSON.parse(currentProduct.option) : currentProduct.option;
                        // Only 'oli', 'oligo' and oligo subtypes are considered oligo products
                        var oligoProductTypes = ['oli', 'oligo', 'premium', 'long', 'hiod', 'genomic', 'osp', 'gspga', 'endo_exo', 'single_fluor', 'probe'];
                        if (options && (oligoProductTypes.includes(options.type) || oligoProductTypes.includes(options.product_type))) {
                            isOligoProduct = true;
                        }
                        
                        // Check for uploaded Excel file (same logic as detail.blade.php)
                        console.log('🔍 Checking Excel file in products[0].option:', {
                            optionRaw: currentProduct.option,
                            optionType: typeof currentProduct.option,
                            optionsParsed: options,
                            hasExcelFilePath: options && options['excel_file_path'],
                            excelFilePathValue: options ? options['excel_file_path'] : null
                        });
                        
                        // Check multiple possible keys for Excel file
                        var excelPath = options && (options['excel_file_path'] || options['excel_file'] || options['file_path']);
                        if (excelPath && String(excelPath).trim() !== '') {
                            hasExcelFile = true;
                            excelFileName = options['excel_file_name'] || options['file_name'] || 'file.xlsx';
                            console.log('✅ Found Excel file in products[0]:', excelFileName, 'Path:', excelPath);
                        }
                        
                        // Kiểm tra có danh sách chi tiết (oligo_sequences hoặc gblock_items)
                        if (options && (
                            (Array.isArray(options.oligo_sequences) && options.oligo_sequences.length > 0) ||
                            (Array.isArray(options.gblock_items) && options.gblock_items.length > 0)
                        )) {
                            hasDetailList = true;
                        }
                    } catch (e) {
                        // Ignore parsing errors
                    }
                }
                
                // ✅ Additional check: if product name contains oligo-related keywords (ONLY for oligo products)
                // Note: This is a fallback check - should only match actual oligo products
                // Exclude IST, BIO, GEN, SER from oligo detection
                if (!isOligoProduct && productName && productName !== 'N/A') {
                    var nameLower = productName.toLowerCase();
                    
                    // First, check if it's clearly NOT an oligo product (IST, BIO, GEN, SER)
                    var nonOligoKeywords = ['ist', 'bio', 'gen', 'ser', 'biological', 'enzyme', 'reagent', 'kit', 'service', 'dịch vụ'];
                    var isNonOligo = false;
                    for (var j = 0; j < nonOligoKeywords.length; j++) {
                        if (nameLower.includes(nonOligoKeywords[j].toLowerCase()) && 
                            !nameLower.includes('oligo') && 
                            !nameLower.includes('primer') && 
                            !nameLower.includes('probe')) {
                            isNonOligo = true;
                            break;
                        }
                    }
                    
                    // Only check for oligo keywords if it's NOT a non-oligo product
                    if (!isNonOligo) {
                        var oligoKeywords = ['oligo', 'premium oligo', 'long oligo', 'hiod oligo', 'genomic', 'osp', 'gspga', 'endo-exo', 'endo exo', 'single fluor', 'fluorescence', 'taqman probe', 'probe'];
                        for (var i = 0; i < oligoKeywords.length; i++) {
                            if (nameLower.includes(oligoKeywords[i].toLowerCase())) {
                                isOligoProduct = true;
                                break;
                            }
                        }
                    }
                }
            }
        }
        
        // ✅ Fallback: nếu hasDetailList vẫn false, kiểm tra data.products (query trực tiếp từ DB, luôn có option đầy đủ)
        if (!hasDetailList && data.products && data.products.length > 0) {
            for (var _di = 0; _di < data.products.length; _di++) {
                var _dp = data.products[_di];
                if (_dp && _dp.option && _dp.option !== '[]') {
                    try {
                        var _dpo = typeof _dp.option === 'string' ? JSON.parse(_dp.option) : _dp.option;
                        if (_dpo && (
                            (Array.isArray(_dpo.oligo_sequences) && _dpo.oligo_sequences.length > 0) ||
                            (Array.isArray(_dpo.gblock_items) && _dpo.gblock_items.length > 0)
                        )) {
                            hasDetailList = true;
                            console.log('✅ hasDetailList detected from data.products[' + _di + ']');
                            break;
                        }
                    } catch(e) {}
                }
            }
        }

        // CRITICAL: Use ONLY poData.order_product_id (calculated by backend)
        // DO NOT fallback to products[0].id - that's a group ID, not order_product.id!
        var finalOrderProductId = null;
        var finalProductId = null;
        var finalProductIdentifier = 'item_' + poIndex;
        
        if (poData && poData.order_product_id) {
            finalOrderProductId = poData.order_product_id;  // This is the REAL order_product.id (e.g. 153)
            finalProductId = poData.product_id;  // This is the product.id (e.g. 183)
            
            console.log('✅ Using order_product_id from backend:', finalOrderProductId);
        } else {
            console.warn('❌ Backend did not return order_product_id! Cannot filter sequences properly.');
        }
        
        // Get UUID from products if available
        if (products && products.length > 0 && products[0].uuid) {
            finalProductIdentifier = products[0].uuid;
        }
        
        // FINAL CHECK: Re-check for Excel file from response data directly
        // This ensures we catch the file even if previous checks missed it
        if (!hasExcelFile) {
            console.log('🔍 FINAL CHECK: Searching for Excel file...');
            
            // Check in data.products directly from response
            if (data.products && data.products.length > 0) {
                var responseProduct = data.products[0];
                console.log('🔍 FINAL CHECK - data.products[0]:', {
                    hasOption: !!responseProduct.option,
                    optionValue: responseProduct.option,
                    optionType: typeof responseProduct.option
                });
                
                if (responseProduct && responseProduct.option) {
                    try {
                        var responseOptions = typeof responseProduct.option === 'string' ? JSON.parse(responseProduct.option) : responseProduct.option;
                        console.log('🔍 FINAL CHECK - Parsed options from data.products:', responseOptions);
                        
                        // Check multiple possible keys
                        var excelPath = responseOptions && (responseOptions['excel_file_path'] || responseOptions['excel_file'] || responseOptions['file_path']);
                        if (excelPath && String(excelPath).trim() !== '') {
                            hasExcelFile = true;
                            excelFileName = responseOptions['excel_file_name'] || responseOptions['file_name'] || 'file.xlsx';
                            console.log('✅ Found Excel file in FINAL CHECK (data.products):', excelFileName, 'Path:', excelPath);
                        } else {
                            console.log('❌ No Excel file found in data.products - excelPath:', excelPath);
                        }
                    } catch (e) {
                        console.error('❌ Error parsing option in FINAL CHECK (data.products):', e);
                    }
                }
            }
            
            // Also check in poData.products if available
            if (!hasExcelFile && poData && poData.products && poData.products.length > 0) {
                var poProduct = poData.products[0];
                console.log('🔍 FINAL CHECK - poData.products[0]:', {
                    hasOption: !!poProduct.option,
                    optionValue: poProduct.option,
                    optionType: typeof poProduct.option
                });
                
                if (poProduct && poProduct.option) {
                    try {
                        var poOptions = typeof poProduct.option === 'string' ? JSON.parse(poProduct.option) : poProduct.option;
                        console.log('🔍 FINAL CHECK - Parsed options from poData.products:', poOptions);
                        
                        // Check multiple possible keys
                        var excelPath = poOptions && (poOptions['excel_file_path'] || poOptions['excel_file'] || poOptions['file_path']);
                        if (excelPath && String(excelPath).trim() !== '') {
                            hasExcelFile = true;
                            excelFileName = poOptions['excel_file_name'] || poOptions['file_name'] || 'file.xlsx';
                            console.log('✅ Found Excel file in FINAL CHECK (poData.products):', excelFileName, 'Path:', excelPath);
                        } else {
                            console.log('❌ No Excel file found in poData.products - excelPath:', excelPath);
                        }
                    } catch (e) {
                        console.error('❌ Error parsing option in FINAL CHECK (poData.products):', e);
                    }
                }
            }
            
            // Final summary
            console.log('📊 FINAL CHECK Summary:', {
                hasExcelFile: hasExcelFile,
                excelFileName: excelFileName,
                isOligoProduct: isOligoProduct,
                willShowDownloadButton: hasExcelFile,
                hasDetailList: hasDetailList,
                willShowExportButton: !hasExcelFile && (isOligoProduct || hasDetailList)
            });
        }
        
        // Debug logging for product information
        console.log('📊 Product Information Summary:', {
            productName: productName,
            productQuantity: productQuantity,
            productPrice: productPrice,
            totalAmount: totalAmount,
            isOligoProduct: isOligoProduct,
            hasExcelFile: hasExcelFile,
            excelFileName: excelFileName,
            poDataProductType: poData ? poData.product_type : null,
            poDataProducts: poData ? poData.products : null,
            poDataOrderProductId: poData ? poData.order_product_id : null,
            poDataProductId: poData ? poData.product_id : null,
            productsArray: products,
            firstProductDetails: products && products.length > 0 ? {
                id: products[0].id,
                option: products[0].option,
                optionType: typeof products[0].option,
                optionParsed: (function() {
                    try {
                        if (products[0].option && products[0].option !== '[]') {
                            return typeof products[0].option === 'string' ? JSON.parse(products[0].option) : products[0].option;
                        }
                        return null;
                    } catch(e) {
                        return 'PARSE_ERROR';
                    }
                })()
            } : null,
            dataProducts: data.products ? data.products.map(function(p) {
                var parsedOption = null;
                try {
                    if (p.option && p.option !== '[]') {
                        parsedOption = typeof p.option === 'string' ? JSON.parse(p.option) : p.option;
                    }
                } catch(e) {
                    parsedOption = 'PARSE_ERROR';
                }
                return {
                    id: p.id,
                    name: p.name,
                    option: p.option,
                    optionType: typeof p.option,
                    optionParsed: parsedOption,
                    hasExcelFile: parsedOption && (parsedOption['excel_file_path'] || parsedOption['excel_file'] || parsedOption['file_path'])
                };
            }) : [],
            oligoDetectionMethod: isOligoProduct ? 'detected' : 'not_detected',
            FINAL_VALUES: {
                finalOrderProductId: finalOrderProductId,
                finalProductId: finalProductId,
                finalProductIdentifier: finalProductIdentifier,
                hasExcelFile: hasExcelFile,
                excelFileName: excelFileName
            },
            BUTTON_VISIBILITY: {
                isManualOrder: isManualOrder,
                        downloadExcelButton: hasExcelFile ? 'WILL SHOW' : 'WILL NOT SHOW',
                        exportExcelButton: (!hasExcelFile && (isOligoProduct || hasDetailList)) ? 'WILL SHOW' : 'WILL NOT SHOW',
                        detailButton: (!hasExcelFile && (isOligoProduct || hasDetailList)) ? 'WILL SHOW' : 'WILL NOT SHOW',
                        hasDetailList: hasDetailList,
                        reason: hasExcelFile ? 'Excel file exists, showing download button' :
                                (!isOligoProduct && !hasDetailList) ? 'Not an oligo/detail-list product' :
                                'Product has oligo/detail-list data, showing export and detail buttons'
            }
        });
        
        
        var notes = order.notes;
        if (typeof notes === 'string') {
            try {
                notes = JSON.parse(notes);
            } catch (error) {
                console.error('Failed to parse order notes JSON:', error);
                notes = {};
            }
        }
        notes = notes || {};

        var differentShippingAddress = !!notes.different_shipping_address;
        var shippingInfo = differentShippingAddress ? (notes.shipping_info || {}) : {};

        function buildFullAddress(address, ward, province) {
            var parts = [];
            if (address) parts.push(address);
            if (ward) parts.push(ward);
            if (province) parts.push(province);
            return parts.join(', ') || 'N/A';
        }

        var recipientName = differentShippingAddress ? (shippingInfo.fullname || order.fullname) : (order.fullname || 'N/A');
        var recipientCompany = differentShippingAddress ? (shippingInfo.company || order.company) : (order.company || 'N/A');
        var recipientPhone = differentShippingAddress ? (shippingInfo.phone || order.phone) : (order.phone || 'N/A');
        var recipientEmail = differentShippingAddress ? (shippingInfo.email || order.email) : (order.email || 'N/A');
        var recipientAddress = buildFullAddress(
            differentShippingAddress ? (shippingInfo.address || order.address) : (order.address || ''),
            differentShippingAddress ? (shippingInfo.ward_name || notes.ward_name || order.ward_name) : (notes.ward_name || order.ward_name),
            differentShippingAddress ? (shippingInfo.province_name || notes.province_name || order.province_name) : (notes.province_name || order.province_name)
        );

        // FINAL CHECK: One more time check all possible sources for Excel file
        // This is a last resort check before rendering
        if (!hasExcelFile) {
            console.log('🔍 LAST RESORT CHECK: Re-checking all data sources for Excel file...');
            
            // Check poData.products again
            if (poData && poData.products && poData.products.length > 0) {
                for (var i = 0; i < poData.products.length; i++) {
                    var prod = poData.products[i];
                    if (prod && prod.option && prod.option !== '[]') {
                        try {
                            var opts = typeof prod.option === 'string' ? JSON.parse(prod.option) : prod.option;
                            var path = opts && (opts['excel_file_path'] || opts['excel_file'] || opts['file_path']);
                            if (path && String(path).trim() !== '') {
                                hasExcelFile = true;
                                excelFileName = opts['excel_file_name'] || opts['file_name'] || 'file.xlsx';
                                console.log('✅ LAST RESORT: Found Excel file in poData.products[' + i + ']:', excelFileName);
                                break;
                            }
                        } catch(e) {
                            console.error('Error in LAST RESORT check:', e);
                        }
                    }
                }
            }
            
            // Check data.products again
            if (!hasExcelFile && data.products && data.products.length > 0) {
                for (var j = 0; j < data.products.length; j++) {
                    var prod2 = data.products[j];
                    if (prod2 && prod2.option && prod2.option !== '[]') {
                        try {
                            var opts2 = typeof prod2.option === 'string' ? JSON.parse(prod2.option) : prod2.option;
                            var path2 = opts2 && (opts2['excel_file_path'] || opts2['excel_file'] || opts2['file_path']);
                            if (path2 && String(path2).trim() !== '') {
                                hasExcelFile = true;
                                excelFileName = opts2['excel_file_name'] || opts2['file_name'] || 'file.xlsx';
                                console.log('✅ LAST RESORT: Found Excel file in data.products[' + j + ']:', excelFileName);
                                break;
                            }
                        } catch(e) {
                            console.error('Error in LAST RESORT check (data.products):', e);
                        }
                    }
                }
            }
        }
        
        // Debug: Log button visibility before rendering
        console.log('🎨 RENDERING HTML - Button Visibility Check:', {
            hasExcelFile: hasExcelFile,
            excelFileName: excelFileName,
            isOligoProduct: isOligoProduct,
            isManualOrder: isManualOrder,
            willRenderDownloadButton: hasExcelFile,
            willRenderExportButton: !hasExcelFile && (isOligoProduct || hasDetailList),
            willRenderDetailButton: !hasExcelFile && (isOligoProduct || hasDetailList),
            hasDetailList: hasDetailList,
            productName: productName,
            poCode: poCode,
            poIndex: poIndex,
            currentProductOption: currentProduct ? currentProduct.option : 'N/A',
            poDataProductsCount: poData && poData.products ? poData.products.length : 0,
            dataProductsCount: data.products ? data.products.length : 0
        });
        
        // ✅ Lưu reference đến data để sử dụng trong template string
        var responseDataForVariants = data;

        var plp = data.po_line_pricing;
        var oc = data.order_checkout || {};
        var poPriceExclStr = '—';
        var poVatStr = '—';
        var qtyLine = productQuantity;
        var unitInclLine = productPrice;
        var lineTotalIncl = totalAmount;
        if (plp && typeof plp.unit_excl_vat === 'number' && plp.unit_excl_vat >= 0) {
            poPriceExclStr = Math.round(plp.unit_excl_vat).toLocaleString('vi-VN') + 'đ';
            unitInclLine = parseFloat(plp.unit_incl_vat) || unitInclLine;
            qtyLine = plp.qty != null ? parseInt(plp.qty, 10) : qtyLine;
            lineTotalIncl = plp.line_total_incl_vat != null ? parseInt(plp.line_total_incl_vat, 10) : Math.round(unitInclLine * qtyLine);
            var vrShow = plp.vat_rate != null ? plp.vat_rate : '—';
            poVatStr = vrShow + '% · ' + (plp.vat_amount != null ? parseInt(plp.vat_amount, 10) : 0).toLocaleString('vi-VN') + 'đ';
        } else if (currentProduct) {
            var _puPo = parseFloat(currentProduct.price) || 0;
            var _qtyPo = productQuantity;
            var _optPo = {};
            try {
                if (currentProduct.option) {
                    _optPo = typeof currentProduct.option === 'string' ? JSON.parse(currentProduct.option) : currentProduct.option;
                }
            } catch (ePo) {}
            var _vrPo = parseFloat(_optPo.vat_rate);
            if (isNaN(_vrPo)) _vrPo = 10;
            var _pexPo = parseFloat(currentProduct.price_original);
            if (isNaN(_pexPo) || _pexPo <= 0) {
                _pexPo = _puPo > 0 ? _puPo / (1 + _vrPo / 100) : 0;
            }
            if (_pexPo > 0) {
                poPriceExclStr = Math.round(_pexPo).toLocaleString('vi-VN') + 'đ';
            }
            var _netPo = Math.round(_pexPo * _qtyPo);
            var _vatAmtPo = Math.max(0, Math.round(totalAmount - _netPo));
            if (_puPo > 0) {
                poVatStr = _vrPo + '% · ' + _vatAmtPo.toLocaleString('vi-VN') + 'đ';
            }
        }

        var _fmtVnd = function(n) {
            return Math.round(parseFloat(n) || 0).toLocaleString('vi-VN');
        };
        var poDiscountHtml = '';
        if (oc.discount_amount > 0) {
            var dPct = oc.discount_percent;
            var strongDisc = (dPct != null && !isNaN(dPct))
                ? ('<strong>' + poModalTf('po_discount_label', 'Discount / promotion') + ': ' + (Math.abs(dPct - Math.round(dPct)) < 0.01 ? Math.round(dPct) : dPct) + '%</strong>')
                : ('<strong>' + poModalTf('po_discount_label', 'Discount / promotion') + '</strong>');
            poDiscountHtml = '<div class="po-info-row"><span class="po-info-label">' + strongDisc + ' <small class="text-muted">' + poModalTf('po_discount_note', '(on pre-VAT order total)') + '</small></span><span class="po-info-value text-danger">-' + _fmtVnd(oc.discount_amount) + 'đ</span></div>';
        }
        var poShipHtml = '<div class="po-info-row"><span class="po-info-label">' + poModalTf('po_shipping_fee', 'Shipping fee') + '</span><span class="po-info-value">' + _fmtVnd(oc.shipping_fee) + 'đ</span></div>';
        var poGrandTotal = (oc.total_payable != null && !isNaN(oc.total_payable)) ? parseInt(oc.total_payable, 10) : lineTotalIncl;
        var poTotalHtml = '<div class="po-info-row" style="border-top: 1px solid #dee2e6; margin-top: 10px; padding-top: 10px;"><span class="po-info-label"><strong>' + poModalTf('po_grand_total', 'Grand total') + '</strong><br><small class="text-muted" style="font-weight: normal; line-height: 1.4;">' + poModalTf('po_grand_total_hint', 'Total payable amount (line VAT included, minus discount/promotion, plus shipping if any).') + '</small></span><span class="po-info-value" style="font-weight: bold; font-size: 1.1em; color: #c0392b;">' + _fmtVnd(poGrandTotal) + 'đ</span></div>';
        
        var html = `
            <div class="po-modal-content">
                <!-- Thông tin chung -->
                <div class="po-section">
                    <h6>${poModalTf('po_section_general', 'General information')}</h6>
                    <div class="po-buttons">
                        <a href="#" class="po-btn open-shipping-modal" data-po-code="${poCode}" data-order-id="${order.id}" data-po-index="${poIndex}">
                            <i class="fa fa-truck"></i> ${poModalTf('po_btn_update_tracking', 'Update tracking code')}
                        </a>
                        <a href="#" class="po-btn open-document-modal" data-po-code="${poCode}" data-order-id="${order.id}" data-po-index="${poIndex}">
                            <i class="fa fa-link"></i> ${poModalTf('po_btn_update_doc', 'Update document link')}
                        </a>
                    </div>
                    
                    <!-- Thông tin công ty - chỉ hiển thị khi có xuất hóa đơn VAT -->
                    ${order.vat_invoice ? `
                    <div class="po-company-info">
                        <div class="po-company-name">${order.tax_company_name || order.company || poModalTf('po_company_no_info', 'No company information')}</div>
                        <div class="po-company-details">
                            <div><strong>${poModalTf('po_address_label', 'Address:')}</strong> ${order.tax_address || order.address || poModalTf('po_no_address', 'No address')}</div>
                            <div><strong>${poModalTf('po_tax_code_label', 'Tax ID:')}</strong> ${order.tax_code || poModalTf('po_no_tax_code', 'No tax ID')}</div>
                        </div>
                    </div>
                    ` : ''}
                    
                    <div class="po-info-row">
                        <span class="po-info-label">${poModalTf('po_method_label', 'Method:')}</span>
                        <span class="po-info-value">${paymentMethod}</span>
                    </div>
                    <div class="po-info-row">
                        <span class="po-info-label">${poModalTf('po_status_label', 'Status:')}</span>
                        <span class="po-info-value">
                            <span class="po-status ${statusClass}">${statusText}</span>
                        </span>
                    </div>
                </div>
                
                <div class="po-layout">
                    <!-- Người nhận hàng -->
                    <div class="po-section">
                        <h6>${poModalTf('po_section_recipient', 'Recipient')}</h6>
                        <div class="po-info-row">
                            <span class="po-info-label">${poModalTf('po_name_label', 'Name:')}</span>
                            <span class="po-info-value">${recipientName}</span>
                        </div>
                        <div class="po-info-row">
                            <span class="po-info-label">${poModalTf('po_org_label', 'Organization:')}</span>
                            <span class="po-info-value">${recipientCompany}</span>
                        </div>
                        <div class="po-info-row">
                            <span class="po-info-label">${poModalTf('po_phone_label', 'Phone:')}</span>
                            <span class="po-info-value">${recipientPhone}</span>
                        </div>
                        <div class="po-info-row">
                            <span class="po-info-label">${poModalTf('po_address_label', 'Address:')}</span>
                            <span class="po-info-value">${recipientAddress}</span>
                        </div>
                        <div class="po-info-row">
                            <span class="po-info-label">Email:</span>
                            <span class="po-info-value">${recipientEmail}</span>
                        </div>
                        ${order.description ? `
                        <div class="po-info-row" style="margin-top: 10px; padding-top: 10px; border-top: 1px dashed #ddd;">
                            <span class="po-info-label">${poModalTf('po_note_label', 'Additional notes:')}</span>
                            <span class="po-info-value"><em>${order.description}</em></span>
                        </div>
                        ` : ''}
                    </div>
                    
                    <!-- Chi tiết phiếu đặt hàng -->
                    <div class="po-section">
                        <h6>${poModalTf('po_section_order_detail', 'Purchase order details')}</h6>
                        <div class="po-info-row">
                            <span class="po-info-label">${poModalTf('po_order_code_label', 'PO code:')}</span>
                            <span class="po-info-value">${poCode}</span>
                        </div>
                        <div class="po-info-row">
                            <span class="po-info-label">${poModalTf('po_product_name_label', 'Product name:')}</span>
                            <span class="po-info-value">
                                <div class="po-product-info">
                                    <span class="po-product-name">${productName}</span>
                                    <div class="po-product-icons">
                                        ${hasExcelFile ? `
                                            <!-- Nút tải file Excel đã upload - Hiển thị cho TẤT CẢ sản phẩm có file Excel (không chỉ Oligo) -->
                                            <a href="/admin/order/${order.id}/download-excel/${poIndex}" 
                                               class="po-icon po-icon-excel-upload" 
                                               title="${poModalTf('title_download_excel', 'Download Excel: :name').replace(':name', excelFileName)}" 
                                               style="color: #ff8c00; font-size: 18px;">
                                                <i class="fa fa-file-excel-o"></i>
                                            </a>
                                        ` : ''}
                                        ${!hasExcelFile && (isOligoProduct || hasDetailList) ? `
                                            <!-- Nút xuất Excel (cho sản phẩm oligo hoặc có danh sách chi tiết) -->
                                            <div class="po-icon po-icon-excel export-to-excel-modal" 
                                                 data-po-code="${poCode}"
                                                 data-order-id="${order.id}"
                                                 data-product-name="${productName || ''}"
                                                 data-product-type="${poData ? (poData.product_type || '') : ''}"
                                                 data-po-index="${poIndex}"
                                                 data-order-product-id="${finalOrderProductId || ''}"
                                                 data-product-identifier="${finalProductIdentifier || ''}"
                                                 data-product-id="${finalProductId || ''}"
                                                 title="${poModalTf('po_title_export_excel', 'Export Excel')}"
                                                 style="color: #ff8c00; font-size: 18px; cursor: pointer;">
                                                <i class="fa fa-file-excel-o"></i>
                                            </div>
                                            
                                            <!-- Nút chi tiết sản phẩm oligo (chỉ hiển thị khi KHÔNG có file Excel và là oligo) -->
                                            <div class="po-icon po-icon-list show-product-detail-modal" 
                                                 data-po-code="${poCode}"
                                                 data-order-id="${order.id}"
                                                 data-product-name="${productName || ''}"
                                                 data-product-type="${poData ? (poData.product_type || '') : ''}"
                                                 data-po-index="${poIndex}"
                                                 data-order-product-id="${finalOrderProductId || ''}"
                                                 data-product-identifier="${finalProductIdentifier || ''}"
                                                 title="${poModalTf('po_title_product_detail', 'Oligo product details')}">
                                                <i class="fa fa-list"></i>
                                            </div>
                                        ` : ''}
                                    </div>
                                </div>
                                ${(function() {
                                    // Kiểm tra xem có multiple_variants không
                                    var hasMultipleVariants = false;
                                    var selectedVariants = [];
                                    
                                    console.log('🔍 PO Modal - Checking for variants:', {
                                        hasCurrentProduct: !!currentProduct,
                                        currentProductOption: currentProduct ? currentProduct.option : null,
                                        hasPoData: !!poData,
                                        poDataProducts: poData ? poData.products : null,
                                        hasProducts: !!products,
                                        productsLength: products ? products.length : 0,
                                        hasResponseData: typeof responseDataForVariants !== 'undefined' && !!responseDataForVariants,
                                        responseDataProducts: typeof responseDataForVariants !== 'undefined' && responseDataForVariants ? responseDataForVariants.products : null
                                    });
                                    
                                    // ✅ ƯU TIÊN 1: Kiểm tra trong currentProduct (đã được set từ poData hoặc products)
                                    if (currentProduct && currentProduct.option && currentProduct.option !== '[]') {
                                        try {
                                            var options = typeof currentProduct.option === 'string' ? JSON.parse(currentProduct.option) : currentProduct.option;
                                            console.log('🔍 PO Modal - Parsed currentProduct.option:', options);
                                            if (options && options.multiple_variants && options.selected_variants && Array.isArray(options.selected_variants)) {
                                                hasMultipleVariants = true;
                                                selectedVariants = options.selected_variants;
                                                console.log('✅ PO Modal - Found variants in currentProduct.option:', selectedVariants.length);
                                            }
                                        } catch(e) {
                                            console.error('❌ PO Modal - Error parsing currentProduct options:', e);
                                        }
                                    }
                                    
                                    // ✅ ƯU TIÊN 2: Nếu không tìm thấy trong currentProduct, thử tìm trong poData.products
                                    if (!hasMultipleVariants && poData && poData.products && poData.products.length > 0) {
                                        for (var i = 0; i < poData.products.length; i++) {
                                            var poProduct = poData.products[i];
                                            if (poProduct && poProduct.option && poProduct.option !== '[]') {
                                                try {
                                                    var poOptions = typeof poProduct.option === 'string' ? JSON.parse(poProduct.option) : poProduct.option;
                                                    console.log('🔍 PO Modal - Parsed poData.products[' + i + '].option:', poOptions);
                                                    if (poOptions && poOptions.multiple_variants && poOptions.selected_variants && Array.isArray(poOptions.selected_variants)) {
                                                        hasMultipleVariants = true;
                                                        selectedVariants = poOptions.selected_variants;
                                                        console.log('✅ PO Modal - Found variants in poData.products[' + i + ']:', selectedVariants.length);
                                                        break;
                                                    }
                                                } catch(e) {
                                                    console.error('❌ PO Modal - Error parsing poData.products[' + i + '] options:', e);
                                                }
                                            }
                                        }
                                    }
                                    
                                    // ✅ ƯU TIÊN 3: Nếu vẫn không tìm thấy, thử tìm trong data.products (từ API response)
                                    // Sử dụng responseDataForVariants đã được lưu ở scope ngoài
                                    if (!hasMultipleVariants && typeof responseDataForVariants !== 'undefined' && responseDataForVariants && responseDataForVariants.products && responseDataForVariants.products.length > 0) {
                                        for (var j = 0; j < responseDataForVariants.products.length; j++) {
                                            var dataProduct = responseDataForVariants.products[j];
                                            if (dataProduct && dataProduct.option && dataProduct.option !== '[]') {
                                                try {
                                                    var dataOptions = typeof dataProduct.option === 'string' ? JSON.parse(dataProduct.option) : dataProduct.option;
                                                    console.log('🔍 PO Modal - Parsed data.products[' + j + '].option:', dataOptions);
                                                    if (dataOptions && dataOptions.multiple_variants && dataOptions.selected_variants && Array.isArray(dataOptions.selected_variants)) {
                                                        hasMultipleVariants = true;
                                                        selectedVariants = dataOptions.selected_variants;
                                                        console.log('✅ PO Modal - Found variants in data.products[' + j + ']:', selectedVariants.length);
                                                        break;
                                                    }
                                                } catch(e) {
                                                    console.error('❌ PO Modal - Error parsing data.products[' + j + '] options:', e);
                                                }
                                            }
                                        }
                                    }
                                    
                                    // ✅ ƯU TIÊN 4: Nếu vẫn không tìm thấy, thử tìm trong products array (fallback)
                                    if (!hasMultipleVariants && products && products.length > 0) {
                                        for (var k = 0; k < products.length; k++) {
                                            var productItem = products[k];
                                            if (productItem && productItem.option && productItem.option !== '[]') {
                                                try {
                                                    var productOptions = typeof productItem.option === 'string' ? JSON.parse(productItem.option) : productItem.option;
                                                    console.log('🔍 PO Modal - Parsed products[' + k + '].option:', productOptions);
                                                    if (productOptions && productOptions.multiple_variants && productOptions.selected_variants && Array.isArray(productOptions.selected_variants)) {
                                                        hasMultipleVariants = true;
                                                        selectedVariants = productOptions.selected_variants;
                                                        console.log('✅ PO Modal - Found variants in products[' + k + ']:', selectedVariants.length);
                                                        break;
                                                    }
                                                } catch(e) {
                                                    console.error('❌ PO Modal - Error parsing products[' + k + '] options:', e);
                                                }
                                            }
                                        }
                                    }
                                    
                                    console.log('📊 PO Modal - Final variant check result:', {
                                        hasMultipleVariants: hasMultipleVariants,
                                        selectedVariantsCount: selectedVariants.length,
                                        selectedVariants: selectedVariants
                                    });
                                    
                                    if (hasMultipleVariants && selectedVariants.length > 0) {
                                        var variantsHtml = '<div style="margin-top: 10px; padding: 12px; background-color: #f8f9fa; border-left: 3px solid #007bff; border-radius: 4px; font-size: 12px;">';
                                        variantsHtml += '<div style="font-weight: 600; color: #495057; margin-bottom: 8px;">';
                                        variantsHtml += '<i class="fa fa-list" style="color: #007bff; margin-right: 6px;"></i>';
                                        variantsHtml += poModalTf('po_variants_list', 'Variant list (:count):').replace(':count', selectedVariants.length);
                                        variantsHtml += '</div>';
                                        variantsHtml += '<ul style="margin: 0; padding-left: 0; list-style: none;">';
                                        
                                        selectedVariants.forEach(function(variant, vIndex) {
                                            var variantQuantity = (variant.quantity && variant.quantity > 0) ? parseInt(variant.quantity) : 1;
                                            var variantPrice = parseFloat(variant.price || 0);
                                            var variantTotalPrice = variantPrice * variantQuantity;
                                            
                                            variantsHtml += '<li style="padding: 8px 0; border-bottom: 1px solid #e9ecef; font-size: 12px; color: #6c757d;">';
                                            variantsHtml += '<div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 8px;">';
                                            variantsHtml += '<div style="flex: 1; min-width: 200px;">';
                                            variantsHtml += '<div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px; flex-wrap: wrap;">';
                                            variantsHtml += '<span style="font-weight: 600; color: #495057;">' + (vIndex + 1) + '. ' + (variant.code || 'N/A') + '</span>';
                                            variantsHtml += '<span style="color: #1e5ba8; font-weight: 600; font-size: 11px; background: #e3f2fd; padding: 2px 8px; border-radius: 4px; white-space: nowrap;">';
                                            variantsHtml += '<i class="fa fa-shopping-cart" style="margin-right: 4px;"></i>' + poModalTf('po_variant_qty', 'Qty: :qty').replace(':qty', variantQuantity);
                                            variantsHtml += '</span>';
                                            variantsHtml += '</div>';
                                            
                                            if (variant.spec) {
                                                variantsHtml += '<div style="color: #6c757d; font-size: 11px; margin-top: 2px; margin-left: 15px;">';
                                                variantsHtml += '<i class="fa fa-info-circle" style="margin-right: 4px;"></i>Spec: ' + variant.spec;
                                                variantsHtml += '</div>';
                                            }
                                            
                                            if (variant.delivery) {
                                                variantsHtml += '<div style="color: #6c757d; font-size: 11px; margin-top: 2px; margin-left: 15px;">';
                                                variantsHtml += '<i class="fa fa-clock-o" style="margin-right: 4px;"></i>Delivery: ' + variant.delivery;
                                                variantsHtml += '</div>';
                                            }
                                            
                                            variantsHtml += '</div>';
                                            variantsHtml += '<div style="text-align: right; min-width: 120px;">';
                                            variantsHtml += '<div style="font-size: 11px; color: #6c757d; margin-bottom: 2px;">';
                                            variantsHtml += poModalTf('po_variant_unit_price', 'Unit price: :price').replace(':price', variantPrice.toLocaleString() + 'đ');
                                            variantsHtml += '</div>';
                                            
                                            if (variantQuantity > 1) {
                                                variantsHtml += '<div style="font-size: 11px; color: #6c757d;">';
                                                variantsHtml += '× ' + variantQuantity + ' = ';
                                                variantsHtml += '</div>';
                                            }
                                            
                                            variantsHtml += '<div style="color: #28a745; font-weight: 600; font-size: 13px; margin-top: 2px;">';
                                            variantsHtml += variantTotalPrice.toLocaleString() + 'đ';
                                            variantsHtml += '</div>';
                                            variantsHtml += '</div>';
                                            variantsHtml += '</div>';
                                            variantsHtml += '</li>';
                                        });
                                        
                                        variantsHtml += '</ul>';
                                        variantsHtml += '</div>';
                                        return variantsHtml;
                                    }
                                    return '';
                                })()}
                            </span>
                        </div>
                        <div class="po-info-row">
                            <span class="po-info-label">${poModalTf('po_qty_label', 'Quantity:')}</span>
                            <span class="po-info-value">${qtyLine}</span>
                        </div>
                        <div class="po-info-row">
                            <span class="po-info-label">${poModalTf('po_unit_price_ex_vat_label', 'Unit price (ex. VAT):')}</span>
                            <span class="po-info-value">${poPriceExclStr}</span>
                        </div>
                        <div class="po-info-row">
                            <span class="po-info-label">${poModalTf('po_unit_price_inc_vat_label', 'Unit price (incl. VAT):')}</span>
                            <span class="po-info-value po-price-info">${parseFloat(unitInclLine).toLocaleString('vi-VN')}đ</span>
                        </div>
                        <div class="po-info-row">
                            <span class="po-info-label">VAT:</span>
                            <span class="po-info-value">${poVatStr}</span>
                        </div>
                        <div class="po-info-row">
                            <span class="po-info-label">${poModalTf('po_line_total_inc_vat_label', 'Line total (incl. VAT):')}</span>
                            <span class="po-info-value po-total-amount">${lineTotalIncl.toLocaleString('vi-VN')}đ</span>
                        </div>
                        ${poDiscountHtml}
                        ${poShipHtml}
                        ${poTotalHtml}
                    </div>
                    
                    <!-- Thông tin vận chuyển -->
                    <div class="po-section">
                        <h6>${poModalTf('po_section_shipping', 'Shipping information')}</h6>
                        <div class="po-info-row">
                            <span class="po-info-label">${poModalTf('po_shipping_company_label', 'Shipping company:')}</span>
                            <span class="po-info-value">
                                ${poData && poData.shipping_company ? poData.shipping_company : (order.shipping_company || poModalTf('po_none', 'None'))}
                            </span>
                        </div>
                        <div class="po-info-row">
                            <span class="po-info-label">${poModalTf('po_tracking_code_label', 'Tracking code:')}</span>
                            <span class="po-info-value">
                                ${poData && poData.tracking_code ? `
                                    <div class="po-tracking-info">
                                        <span class="po-tracking-code">${poData.tracking_code}</span>
                                        <div class="po-tracking-actions">
                                            <button type="button" class="btn btn-sm btn-outline-primary open-shipping-modal" 
                                                    data-po-code="${poCode}" data-order-id="${order.id}" data-po-index="${poIndex}">
                                                <i class="fa fa-edit"></i> ${poModalT('po_btn_update')}
                                            </button>
                                        </div>
                                    </div>
                                ` : (order.tracking_code ? `
                                    <div class="po-tracking-info">
                                        <span class="po-tracking-code">${order.tracking_code}</span>
                                        <div class="po-tracking-actions">
                                            <button type="button" class="btn btn-sm btn-outline-primary open-shipping-modal" 
                                                    data-po-code="${poCode}" data-order-id="${order.id}" data-po-index="${poIndex}">
                                                <i class="fa fa-edit"></i> ${poModalT('po_btn_update')}
                                            </button>
                                        </div>
                                    </div>
                                ` : `
                                    <div class="po-tracking-info">
                                        <span class="text-muted">${poModalT('no_tracking_yet')}</span>
                                        <div class="po-tracking-actions">
                                            <button type="button" class="btn btn-sm btn-primary open-shipping-modal" 
                                                    data-po-code="${poCode}" data-order-id="${order.id}" data-po-index="${poIndex}">
                                                <i class="fa fa-plus"></i> ${poModalT('po_btn_add_tracking')}
                                            </button>
                                        </div>
                                    </div>
                                `)}
                            </span>
                        </div>
                        ${poData && poData.shipping_note ? `
                        <div class="po-info-row">
                            <span class="po-info-label">${poModalT('po_shipping_note_label')}</span>
                            <span class="po-info-value">${poData.shipping_note}</span>
                        </div>
                        ` : ''}
                        ${poData && poData.shipping_updated_at ? `
                        <div class="po-info-row">
                            <span class="po-info-label">${poModalT('po_last_updated_label')}</span>
                            <span class="po-info-value">${poData.shipping_updated_at}</span>
                        </div>
                        ` : ''}
                    </div>
                    
                    <!-- Tài liệu đính kèm -->
                    <div class="po-section">
                        <h6>${poModalTf('po_section_documents', 'Attached documents')}</h6>
                        <div class="po-info-row">
                            <span class="po-info-label">${poModalTf('po_document_link_label', 'Document link:')}</span>
                            <span class="po-info-value">
                                ${(poData && poData.document_links && poData.document_links.length > 0) ? `
                                    <div class="po-document-info">
                                        <div class="document-links-list">
                                            ${poData.document_links.map((doc, index) => `
                                                <div class="document-link-item" style="margin-bottom: 8px; padding: 8px; border: 1px solid #e5e7eb; border-radius: 4px;">
                                                    <a href="${doc.url}" target="_blank" class="po-document-link">
                                                        <i class="fa fa-external-link"></i> ${doc.url}
                                                    </a>
                                                    <div class="document-link-meta" style="font-size: 11px; color: #6b7280; margin-top: 4px;">
                                                        ${poModalTf('po_added_by', 'Added by: :name - :time').replace(':name', (doc.added_by || 'Admin')).replace(':time', (doc.added_at || 'N/A'))}
                                                    </div>
                                                </div>
                                            `).join('')}
                                        </div>
                                        <div class="po-document-actions" style="margin-top: 10px;">
                                            <button type="button" class="btn btn-sm btn-outline-primary open-document-modal" 
                                                    data-po-code="${poCode}" data-order-id="${order.id}" data-po-index="${poIndex}">
                                                <i class="fa fa-plus"></i> ${poModalTf('po_add_doc_link', 'Add document link')}
                                            </button>
                                        </div>
                                    </div>
                                ` : (poData && poData.document_link && poData.document_link.trim() !== '') ? `
                                    <div class="po-document-info">
                                        <div class="document-links-list">
                                            <div class="document-link-item" style="margin-bottom: 8px; padding: 8px; border: 1px solid #e5e7eb; border-radius: 4px;">
                                                <a href="${poData.document_link}" target="_blank" class="po-document-link">
                                                    <i class="fa fa-external-link"></i> ${poData.document_link}
                                                </a>
                                                <div class="document-link-meta" style="font-size: 11px; color: #6b7280; margin-top: 4px;">
                                                    ${poModalTf('po_updated_at', 'Updated: :time').replace(':time', (poData.document_updated_at || 'N/A'))}
                                                </div>
                                            </div>
                                        </div>
                                        <div class="po-document-actions" style="margin-top: 10px;">
                                            <button type="button" class="btn btn-sm btn-outline-primary open-document-modal" 
                                                    data-po-code="${poCode}" data-order-id="${order.id}" data-po-index="${poIndex}">
                                                <i class="fa fa-plus"></i> ${poModalTf('po_add_doc_link', 'Add document link')}
                                            </button>
                                        </div>
                                    </div>
                                ` : `
                                    <div class="po-document-info">
                                        <span class="text-muted">${poModalTf('po_no_doc_for_po', 'No attached documents for this PO')}</span>
                                        <div class="po-document-actions" style="margin-top: 10px;">
                                            <button type="button" class="btn btn-sm btn-primary open-document-modal" 
                                                    data-po-code="${poCode}" data-order-id="${order.id}" data-po-index="${poIndex}">
                                                <i class="fa fa-plus"></i> ${poModalTf('po_add_doc_link', 'Add document link')}
                                            </button>
                                        </div>
                                    </div>
                                `}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        $('#poModalContent').html(html);
    }
});

// Global functions for product detail and export
function showProductDetailFromModal(poCode, orderId, productName, productType, poIndex, orderProductId, productIdentifier) {
    try {
        // This function is called from PO modal with direct parameters
        console.log('=== showProductDetailFromModal called ===');
        console.log('Parameters:', {
            poCode: poCode,
            orderId: orderId,
            productName: productName,
            productType: productType,
            poIndex: poIndex,
            orderProductId: orderProductId,
            orderProductIdType: typeof orderProductId,
            productIdentifier: productIdentifier,
            productTypeType: typeof productType,
            productTypeLength: productType ? productType.length : 0
        });
        
        // ✅ Validation: Kiểm tra các tham số bắt buộc
        if (!orderId || isNaN(orderId)) {
            console.error('❌ Show Product Detail Error: orderId is missing or invalid', orderId);
            alert(poModalTf('po_err_no_order_info', 'Error: Order information not found. Please try again.'));
            return;
        }
        
        if (!poCode || poCode === '') {
            console.error('❌ Show Product Detail Error: poCode is missing', poCode);
            alert(poModalTf('po_err_no_code', 'Error: PO code not found. Please try again.'));
            return;
        }
        
        console.log('CRITICAL: orderProductId =', orderProductId, '(Type:', typeof orderProductId, ')');
        
        // Debug: Check if productType matches productName
        console.log('Product Type vs Product Name Check:', {
            productName: productName,
            productType: productType,
            expectedType: productName.toLowerCase().includes('hiod') ? 'hiod' : (productName.toLowerCase().includes('premium') ? 'premium' : 'unknown'),
            matches: productName.toLowerCase().includes('hiod') ? (productType === 'hiod') : (productName.toLowerCase().includes('premium') ? (productType === 'premium') : false)
        });
        
        // Fix productType if it doesn't match productName
        var correctedProductType = productType;
        if (productName && productName.toLowerCase().includes('hiod') && productType !== 'hiod') {
            correctedProductType = 'hiod';
            console.log('Fixed productType from', productType, 'to', correctedProductType);
        } else if (productName && productName.toLowerCase().includes('premium') && productType !== 'premium') {
            correctedProductType = 'premium';
            console.log('Fixed productType from', productType, 'to', correctedProductType);
        }
        
        // Build URL with the provided parameters
        var url = `/admin/oligo/order-detail?order_id=${orderId}&po_code=${encodeURIComponent(poCode)}`;
        
        // Add order_product_id if available (CRITICAL for proper filtering)
        if (orderProductId && orderProductId !== '') {
            url += `&order_product_id=${orderProductId}`;
        }
        
        // Add product_identifier if available (CRITICAL for proper filtering)
        if (productIdentifier && productIdentifier !== '') {
            url += `&product_identifier=${encodeURIComponent(productIdentifier)}`;
        }
        
        // Add product information if available
        if (productName && productName !== 'N/A') {
            url += `&product_name=${encodeURIComponent(productName)}`;
        }
        if (correctedProductType && correctedProductType !== '') {
            url += `&product_type=${encodeURIComponent(correctedProductType)}`;
        }
        if (poIndex >= 0) {
            url += `&po_index=${poIndex}`;
        }
        
        console.log('✅ Final URL:', url);
        console.log('URL Parameters Summary:', {
            orderId: orderId,
            poCode: poCode,
            productName: productName,
            productType: productType,
            poIndex: poIndex,
            orderProductId: orderProductId,
            productIdentifier: productIdentifier,
            finalUrl: url
        });
        
        // Open in new tab
        window.open(url, '_blank');
    } catch (error) {
        console.error('❌ Show Product Detail Error:', error);
        alert(poModalTf('po_err_open_detail', 'An error occurred while opening product details. Please try again or contact admin.'));
    }
}

function showProductDetail(poCode, orderId) {
    // Get additional data from the clicked PO badge (same as order detail logic)
    var poBadge = $('.po-clickable[data-po-code="' + poCode + '"][data-order-id="' + orderId + '"]');
    var productType = poBadge.data('product-type') || '';
    var productCount = poBadge.data('product-count') || 0;
    var poIndex = poBadge.data('po-index') || 0;
    var productName = poBadge.data('product-name') || '';
    var productId = poBadge.data('product-id') || '';
    var productIdentifier = poBadge.data('product-identifier') || '';
    
    // Build URL with all available parameters for better filtering (same as order detail logic)
    var url = `/admin/oligo/order-detail?order_id=${orderId}&po_code=${encodeURIComponent(poCode)}`;
    
    // Add product_id if available (CRITICAL for proper filtering)
    if (productId) {
        url += `&product_id=${productId}`;
    }
    
    // Add product_identifier if available (CRITICAL for proper filtering)
    if (productIdentifier) {
        url += `&product_identifier=${encodeURIComponent(productIdentifier)}`;
    }
    
    // Add additional parameters if available (same as order detail view)
    if (productType) {
        url += `&product_type=${encodeURIComponent(productType)}`;
    }
    if (productCount > 0) {
        url += `&product_count=${productCount}`;
    }
    if (poIndex >= 0) {
        url += `&po_index=${poIndex}`;
    }
    if (productName) {
        url += `&product_name=${encodeURIComponent(productName)}`;
    }
    
    // Open in new tab to avoid losing the current PO modal context
    window.open(url, '_blank');
}




// Global functions for shipping modal
function openShippingModal(poCode, orderId, poIndex = null) {
    // Close PO modal
    $('#poModal').modal('hide');
    
    // Store order ID, PO code, and PO index for later use
    $('#shippingForm').data('order-id', orderId);
    $('#shippingForm').data('po-code', poCode);
    $('#shippingForm').data('po-index', poIndex);
    
    // Show loading in modal
    $('#shippingModal').modal('show');
    $('#orderCode').val(poModalTf('po_loading_short', 'Loading...'));
    
    // Load existing shipping info and order code
    loadShippingInfo(orderId);
}

// Load existing shipping information for specific PO
function loadShippingInfo(orderId) {
    var poCode = $('#shippingForm').data('po-code');
    
    $.ajax({
        url: '/admin/order/po-details',
        method: 'GET',
        data: {
            order_id: orderId,
            po_code: poCode
        },
        success: function(response) {
            if (response.success && response.data.order) {
                var order = response.data.order;
                var poData = response.data.po_data;
                
                // Set PO code (mã PO)
                $('#orderCode').val(poCode || 'N/A');
                
                // Fill form with existing shipping info from PO-specific data first
                if (poData && poData.shipping_company) {
                    $('#shippingCompany').val(poData.shipping_company);
                } else if (order.shipping_company) {
                    $('#shippingCompany').val(order.shipping_company);
                }
                
                if (poData && poData.tracking_code) {
                    $('#trackingCode').val(poData.tracking_code);
                } else if (order.tracking_code) {
                    $('#trackingCode').val(order.tracking_code);
                }
                
                if (poData && poData.shipping_note) {
                    $('#shippingNote').val(poData.shipping_note);
                } else if (order.shipping_note) {
                    $('#shippingNote').val(order.shipping_note);
                }
            }
        },
        error: function() {
            // If error, just show empty form
            $('#orderCode').val(poModalTf('po_load_error', 'Load error'));
        }
    });
}

// Handle shipping company change
$(document).on('change', '#shippingCompany', function() {
    generateTrackingCode();
});

// Handle generate tracking button
$(document).on('click', '#generateTrackingBtn', function() {
    generateTrackingCode();
});

// Generate tracking code based on shipping company
function generateTrackingCode() {
    var company = $('#shippingCompany').val();
    var trackingCode = $('#trackingCode').val();
    
    if (!company) {
        return;
    }
    
    // If tracking code is empty, generate one
    if (!trackingCode) {
        var prefix = '';
        switch(company) {
            case '247 Express':
                prefix = '247';
                break;
            case 'VN Post':
                prefix = 'VN';
                break;
            case 'Giao Hàng Nhanh':
                prefix = 'GHN';
                break;
            case 'J&T Express':
                prefix = 'JNT';
                break;
            case 'Viettel Post':
                prefix = 'VTP';
                break;
            case 'EMS':
                prefix = 'EMS';
                break;
            case 'DHL':
                prefix = 'DHL';
                break;
            case 'FedEx':
                prefix = 'FED';
                break;
            default:
                prefix = 'SHIP';
        }
        
        var timestamp = Date.now().toString().slice(-6);
        var randomCode = Math.random().toString(36).substr(2, 4).toUpperCase();
        var generatedCode = prefix + timestamp + randomCode;
        
        $('#trackingCode').val(generatedCode);
    }
}

// Handle form submission
$(document).on('click', '#updateShippingBtn', function() {
    var form = $('#shippingForm');
    var orderId = form.data('order-id');
    var poCode = form.data('po-code');
    
    var formData = {
        order_id: orderId,
        po_code: poCode,
        po_index: $('#shippingForm').data('po-index') || null,
        shipping_company: $('#shippingCompany').val(),
        tracking_code: $('#trackingCode').val(),
        shipping_note: $('#shippingNote').val()
    };
    
    // Validate form
    if (!formData.shipping_company) {
        alert(poModalTf('po_select_shipping_company', 'Please select shipping company'));
        return;
    }
    
    if (!formData.tracking_code) {
        alert(poModalTf('po_enter_tracking_code', 'Please enter tracking code'));
        return;
    }
    
    // Show loading
    $(this).prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> ' + poModalTf('po_updating', 'Updating...'));
    
    // Make AJAX request
    $.ajax({
        url: '/admin/order/update-shipping',
        method: 'POST',
        data: formData,
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        success: function(response) {
            if (response.success) {
                // Show success message
                alert(poModalTf('po_update_tracking_success', 'Tracking code updated successfully!'));
                
                // Close modal
                $('#shippingModal').modal('hide');
                
                // Refresh page to show updated data
                location.reload();
            } else {
                alert((poModalTf('js_error_generic', 'Error') + ': ') + (response.message || poModalTf('po_update_tracking_error', 'Cannot update tracking code')));
            }
        },
        error: function(xhr, status, error) {
            var errorMessage = poModalTf('po_update_tracking_error', 'Cannot update tracking code');
            if (xhr.responseJSON && xhr.responseJSON.message) {
                errorMessage = xhr.responseJSON.message;
            }
            alert(errorMessage);
        },
        complete: function() {
            // Reset button
            $('#updateShippingBtn').prop('disabled', false).html('<i class="fa fa-truck"></i> ' + poModalTf('po_update_tracking_btn', 'Update tracking code'));
        }
    });
});

// Document Modal Event Handlers
$(document).on('click', '.open-document-modal', function(e) {
    e.preventDefault();
    
    var poCode = $(this).data('po-code');
    var orderId = $(this).data('order-id');
    var poIndex = $(this).data('po-index');
    
    // Debug logging
    console.log('Opening document modal:', {
        poCode: poCode,
        orderId: orderId,
        poIndex: poIndex,
        element: $(this)[0]
    });
    
    // Set data attributes for the modal
    $('#documentModal').data('po-code', poCode);
    $('#documentModal').data('order-id', orderId);
    $('#documentModal').data('po-index', poIndex);
    
    // Load existing document data
    loadDocumentData(orderId, poCode, poIndex);
    
    // Show the modal
    $('#documentModal').modal('show');
});

// Load document data for the modal
function loadDocumentData(orderId, poCode, poIndex) {
    $.ajax({
        url: '/admin/order/po-details',
        method: 'GET',
        data: {
            order_id: orderId,
            po_code: poCode,
            po_index: poIndex
        },
        success: function(response) {
            if (response.success && response.data && response.data.order) {
                var order = response.data.order;
                var poData = response.data.po_data;
                
                // Debug logging
                console.log('Load document data:', {
                    orderId: orderId,
                    poCode: poCode,
                    poIndex: poIndex,
                    poData: poData,
                    orderDocumentLink: order.document_link
                });
                
                // Clear the input field for new document link
                $('#documentLink').val('');
            }
        },
        error: function() {
            // Silently fail - just don't load existing data
            console.log('Could not load document data');
        }
    });
}

// Save document link
$('#saveDocumentBtn').on('click', function() {
    var poCode = $('#documentModal').data('po-code');
    var orderId = $('#documentModal').data('order-id');
    var documentLink = $('#documentLink').val().trim();
    
    // Validate required fields
    if (!documentLink) {
        alert(poModalTf('po_enter_doc_link', 'Please enter document download link'));
        $('#documentLink').focus();
        return;
    }
    
    // Validate URL format - more comprehensive validation
    var urlPattern = /^(https?:\/\/)?([\w\-\.]+)+(\/[\w\-\.\/\?\=\&\%\#\:\@\!\$\'\*\+\,\;\~]*)?$/;
    
    // Debug logging for URL validation
    console.log('URL Validation Debug:', {
        documentLink: documentLink,
        urlPattern: urlPattern.toString(),
        patternTest: urlPattern.test(documentLink),
        trimmedLength: documentLink.trim().length
    });
    
    if (!urlPattern.test(documentLink)) {
        alert(poModalTf('po_invalid_url', 'Invalid URL format. Please enter a full URL starting with http:// or https://'));
        $('#documentLink').focus();
        return;
    }
    
    // Additional validation for common document URLs
    var commonPatterns = [
        /^https?:\/\/.*\.(pdf|doc|docx|xls|xlsx|ppt|pptx)$/i, // File extensions
        /^https?:\/\/drive\.google\.com\/file\/d\/[a-zA-Z0-9_-]+\/view/i, // Google Drive
        /^https?:\/\/drive\.google\.com\/open\?id=[a-zA-Z0-9_-]+/i, // Google Drive open
        /^https?:\/\/.*dropbox\.com.*$/i, // Dropbox
        /^https?:\/\/.*onedrive\.com.*$/i, // OneDrive
        /^https?:\/\/.*box\.com.*$/i, // Box
        /^https?:\/\/.*amazonaws\.com.*$/i, // AWS S3
        /^https?:\/\/.*cloudfront\.net.*$/i, // CloudFront
        /^https?:\/\/.*github\.com.*$/i, // GitHub
        /^https?:\/\/.*gitlab\.com.*$/i // GitLab
    ];
    
    var isValidCommonUrl = commonPatterns.some(pattern => pattern.test(documentLink));
    if (!isValidCommonUrl) {
        // Reject invalid URLs completely
        alert(poModalTf('po_invalid_doc_url', 'This is not a valid document URL.'));
        $('#documentLink').focus();
        return;
    }
    
    // Disable button and show loading
    $(this).prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> ' + poModalTf('po_adding', 'Adding...'));
    
    // Debug logging
    console.log('Saving document link:', {
        orderId: orderId,
        poCode: poCode,
        poIndex: $('#documentModal').data('po-index'),
        documentLink: documentLink,
        csrfToken: $('meta[name="csrf-token"]').attr('content')
    });
    
    // Send AJAX request to save document link
    $.ajax({
        url: '/admin/order/' + orderId + '/update-document-link',
        method: 'POST',
        data: {
            _token: $('meta[name="csrf-token"]').attr('content'),
            order_id: orderId,
            po_code: poCode,
            po_index: $('#documentModal').data('po-index') || null,
            document_link: documentLink
        },
        success: function(response) {
            if (response.success) {
                // Show success message with better styling
                showNotification(poModalTf('po_add_doc_success', 'Document link added successfully!'), 'success');
                $('#documentModal').modal('hide');
                // Reset form
                $('#documentLinkForm')[0].reset();
                // Reload page to show updated data
                setTimeout(function() {
                    location.reload();
                }, 1000);
            } else {
                showNotification((poModalTf('js_error_generic', 'Error') + ': ') + (response.message || poModalTf('po_add_doc_error', 'Cannot add document link')), 'error');
            }
        },
        error: function(xhr, status, error) {
            console.error('Error saving document link:', {
                status: xhr.status,
                statusText: xhr.statusText,
                responseText: xhr.responseText,
                responseJSON: xhr.responseJSON
            });
            
            var errorMessage = poModalTf('po_add_doc_error', 'Cannot add document link');
            if (xhr.responseJSON && xhr.responseJSON.message) {
                errorMessage = xhr.responseJSON.message;
            } else if (xhr.status === 404) {
                errorMessage = poModalTf('js_error_generic', 'Error') + ' 404';
            } else if (xhr.status === 403) {
                errorMessage = poModalTf('js_error_generic', 'Error') + ' 403';
            } else if (xhr.status === 500) {
                errorMessage = poModalTf('js_error_generic', 'Error') + ' 500';
            }
            showNotification(errorMessage, 'error');
        },
        complete: function() {
            // Reset button
            $('#saveDocumentBtn').prop('disabled', false).html(poModalTf('po_add_link_btn', 'Add link'));
        }
    });
});

// Helper function to show notifications
function showNotification(message, type) {
    // Remove existing notifications
    $('.notification-toast').remove();
    
    var alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
    var icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle';
    
    var notification = $(`
        <div class="notification-toast alert ${alertClass}" style="
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 300px;
            padding: 15px 20px;
            border-radius: 4px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            animation: slideInRight 0.3s ease-out;
        ">
            <i class="fa ${icon}"></i> ${message}
        </div>
    `);
    
    $('body').append(notification);
    
    // Auto remove after 3 seconds
    setTimeout(function() {
        notification.fadeOut(300, function() {
            $(this).remove();
        });
    }, 3000);
}

// Export to Excel function - Updated to use modal data instead of PO badge data
function exportToExcel(poCode, orderId, productName, productType, poIndex, orderProductId, productIdentifier, productId) {
    try {
        // This function is called from PO modal with direct parameters (same as showProductDetailFromModal)
        console.log('=== exportToExcel called ===');
        console.log('Parameters:', {
            poCode: poCode,
            orderId: orderId,
            productName: productName,
            productType: productType,
            poIndex: poIndex,
            orderProductId: orderProductId,
            orderProductIdType: typeof orderProductId,
            productIdentifier: productIdentifier,
            productId: productId,
            productIdType: typeof productId
        });
        
        // ✅ Validation: Kiểm tra các tham số bắt buộc
        if (!orderId || isNaN(orderId)) {
            console.error('❌ Export Excel Error: orderId is missing or invalid', orderId);
            alert(poModalTf('po_err_no_order_info', 'Error: Order information not found. Please try again.'));
            return;
        }
        
        if (!poCode || poCode === '') {
            console.error('❌ Export Excel Error: poCode is missing', poCode);
            alert(poModalTf('po_err_no_code', 'Error: PO code not found. Please try again.'));
            return;
        }
        
        console.log('CRITICAL: orderProductId =', orderProductId, '(Type:', typeof orderProductId, ')');
        console.log('CRITICAL: productId =', productId, '(Type:', typeof productId, ')');
        
        // Build URL with the provided parameters
        var url = `/admin/oligo/export?order_id=${orderId}&po_code=${encodeURIComponent(poCode)}`;
        
        // Add order_product_id if available (CRITICAL for proper filtering)
        if (orderProductId && orderProductId !== '') {
            url += `&order_product_id=${orderProductId}`;
        }
        
        // Add product_id if available (for backward compatibility)
        if (productId && productId !== '') {
            url += `&product_id=${productId}`;
        }
        
        // Add product_identifier if available (CRITICAL for proper filtering)
        if (productIdentifier && productIdentifier !== '') {
            url += `&product_identifier=${encodeURIComponent(productIdentifier)}`;
        }
        
        // Add product information if available
        if (productName && productName !== 'N/A') {
            url += `&product_name=${encodeURIComponent(productName)}`;
        }
        if (productType && productType !== '') {
            url += `&product_type=${encodeURIComponent(productType)}`;
        }
        if (poIndex >= 0) {
            url += `&po_index=${poIndex}`;
        }
        
        console.log('✅ Export URL:', url);
        console.log('Export Parameters Summary:', {
            orderId: orderId,
            poCode: poCode,
            productName: productName,
            productType: productType,
            poIndex: poIndex,
            orderProductId: orderProductId,
            productIdentifier: productIdentifier,
            productId: productId,
            finalUrl: url
        });
        
        // Open in new tab to download
        window.open(url, '_blank');
    } catch (error) {
        console.error('❌ Export Excel Error:', error);
        alert(poModalTf('po_err_export_excel', 'An error occurred while exporting Excel. Please try again or contact admin.'));
    }
}
