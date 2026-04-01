$(document).ready(function() {
    const productionI18n = window.productionBackendI18n || {};
    const pT = function (key, fallback) {
        const value = productionI18n[key];
        return (value === undefined || value === null || value === '') ? fallback : value;
    };

    // Initialize Select2 for dropdowns
    $('.setupSelect2').select2({
        placeholder: function() {
            return $(this).data('placeholder') || pT('choose_placeholder', 'Select...');
        },
        allowClear: true,
        width: '100%'
    });

    // Handle filter form submission
    $('.filter-wrapper form').on('submit', function(e) {
        e.preventDefault();
        
        // Get form data
        var formData = $(this).serialize();
        
        // Add current page to maintain pagination
        var currentPage = getUrlParameter('page') || 1;
        if (currentPage > 1) {
            formData += '&page=' + currentPage;
        }
        
        // Redirect with new parameters
        var url = $(this).attr('action') + '?' + formData;
        window.location.href = url;
    });

    // Handle dropdown changes
    $('.setupSelect2').on('change', function() {
        $('.filter-wrapper form').submit();
    });

    // Handle per page change
    $('.per-page-input').on('change', function() {
        var perPage = $(this).val();
        var url = new URL(window.location);
        url.searchParams.set('perpage', perPage);
        url.searchParams.delete('page'); // Reset to first page
        window.location.href = url.toString();
    });

    // Handle search input
    $('.keyword-input').on('keypress', function(e) {
        if (e.which === 13) { // Enter key
            $('.filter-wrapper form').submit();
        }
    });

    // Handle search button click
    $('.search-btn').on('click', function() {
        $('.filter-wrapper form').submit();
    });

    // Initialize date range picker
    if ($('.rangepicker').length > 0) {
        $('.rangepicker').daterangepicker({
            locale: {
                format: 'DD/MM/YYYY',
                separator: ' - ',
                applyLabel: pT('date_apply', 'Apply'),
                cancelLabel: pT('date_cancel', 'Cancel'),
                fromLabel: pT('date_from', 'From'),
                toLabel: pT('date_to', 'To'),
                customRangeLabel: pT('date_custom', 'Custom'),
                weekLabel: pT('date_week_short', 'W'),
                daysOfWeek: ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'],
                monthNames: ['Tháng 1', 'Tháng 2', 'Tháng 3', 'Tháng 4', 'Tháng 5', 'Tháng 6',
                           'Tháng 7', 'Tháng 8', 'Tháng 9', 'Tháng 10', 'Tháng 11', 'Tháng 12'],
                firstDay: 1
            },
            autoUpdateInput: false,
            showDropdowns: true,
            linkedCalendars: false,
            autoApply: true
        });

        $('.rangepicker').on('apply.daterangepicker', function(ev, picker) {
            $(this).val(picker.startDate.format('DD/MM/YYYY') + ' - ' + picker.endDate.format('DD/MM/YYYY'));
            $('.filter-wrapper form').submit();
        });

        $('.rangepicker').on('cancel.daterangepicker', function(ev, picker) {
            $(this).val('');
            $('.filter-wrapper form').submit();
        });
    }

    // Handle sort links
    $('.sort-link').on('click', function(e) {
        e.preventDefault();
        var url = $(this).attr('href');
        window.location.href = url;
    });

    // Handle PO Code button clicks
    $(document).on('click', '.po-code-btn', function(e) {
        e.preventDefault();
        var productionId = $(this).data('production-id');
        var poCode = $(this).data('po-code'); // Tạm thời, sẽ được cập nhật từ API response
        
        // Đảm bảo window.currentProductionId được set đúng
        window.currentProductionId = productionId;
        
        // ✅ Tạm thời hiển thị PO code từ button, nhưng sẽ được cập nhật từ API response
        $('#modal-po-code').text(poCode || pT('loading', 'Loading...'));
        $('#orderDetailsModal').modal('show');
        
        // Load order details - PO code sẽ được cập nhật từ response
        loadOrderDetails(productionId);
    });

    // Handle start processing button - đảm bảo chỉ cập nhật production_id được chọn
    $(document).on('click', '#startProcessingBtnHeader', function() {
        if (!window.currentProductionId) {
            alert(pT('err_no_production_info', 'Production info not found. Please select a PO code first.'));
            return;
        }
        startProcessing(window.currentProductionId);
    });
    
    // Handle product detail button click
    $(document).on('click', '.product-detail-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        try {
            const productionId = $(this).data('production-id');
            if (!productionId) {
                console.error('❌ Product Detail Error: productionId is missing');
                alert(pT('err_no_production_info', 'Production info not found. Please try again.'));
                return;
            }
            showProductDetailModal(productionId);
        } catch (error) {
            console.error('❌ Product Detail Error:', error);
            alert(pT('err_open_product_detail', 'An error occurred while opening product details.'));
        }
    });
    
    // Handle chat with distribution button click
    $(document).on('click', '.chat-distribution-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        try {
            const productionId = $(this).data('production-id');
            const distributionId = $(this).data('distribution-id');
            
            if (!productionId) {
                console.error('❌ Chat Distribution Error: productionId is missing');
                alert(pT('err_no_production_info', 'Production info not found. Please try again.'));
                return;
            }
            
            if (!distributionId) {
                console.error('❌ Chat Distribution Error: distributionId is missing');
                alert(pT('err_load_production_info', 'Could not load production information.'));
                return;
            }
            
            // Mở trang chat với nhóm Vùng KV
            const chatUrl = `/admin/admin-chat/distribution/${productionId}`;
            console.log('✅ Opening chat with distribution:', chatUrl);
            window.open(chatUrl, '_blank');
        } catch (error) {
            console.error('❌ Chat Distribution Error:', error);
            alert(pT('err_open_chat_distribution', 'An error occurred while opening distribution chat.'));
        }
    });
    
    // Handle export excel button click
    $(document).on('click', '.export-excel-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        try {
            const productionId = $(this).data('production-id');
            if (!productionId) {
                console.error('❌ Export Excel Error: productionId is missing');
                alert(pT('err_no_production_info', 'Production info not found. Please try again.'));
                return;
            }
            
            // Get production data first to get all necessary parameters
            $.ajax({
                url: `/admin/production/${productionId}/order-details`,
                type: 'GET',
                success: function(response) {
                    try {
                        const data = response.success ? response.data : response;
                        
                        if (!data || !data.order) {
                            console.error('❌ Export Excel Error: Invalid response data', response);
                            alert(pT('err_load_production_info', 'Could not load production information.'));
                            return;
                        }
                        
                        const orderId = data.order.id;
                        const poCode = data.po_code;
                        const orderProductId = data.order_product_id;
                        const productId = data.product_id;
                        const productType = data.product_type || '';
                        const productIdentifier = data.product_identifier || '';
                        const poIndex = data.po_index !== null && data.po_index !== undefined ? data.po_index : 0;
                        
                        // ✅ Validation: Kiểm tra các tham số bắt buộc
                        if (!orderId) {
                            console.error('❌ Export Excel Error: orderId is missing', data);
                            alert(pT('err_no_order_info', 'Order info not found. Please try again.'));
                            return;
                        }
                        
                        // ✅ Sử dụng PO code từ API response (đảm bảo đúng)
                        const poCodeForExport = data.po_code || poCode || '';
                        
                        if (!poCodeForExport) {
                            console.error('❌ Export Excel Error: poCode is missing', data);
                            alert(pT('err_no_po_code', 'PO code not found. Please try again.'));
                            return;
                        }
                        
                        // Build URL với đầy đủ tham số để xuất Excel
                        let url = `/admin/oligo/export?order_id=${orderId}&po_code=${encodeURIComponent(poCodeForExport)}`;
                        
                        // Add order_product_id if available
                        if (orderProductId) {
                            url += `&order_product_id=${orderProductId}`;
                        }
                        
                        // Add product_id if available
                        if (productId) {
                            url += `&product_id=${productId}`;
                        }
                        
                        // Add product_identifier if available
                        if (productIdentifier) {
                            url += `&product_identifier=${encodeURIComponent(productIdentifier)}`;
                        }
                        
                        // Add product_type if available
                        if (productType) {
                            url += `&product_type=${encodeURIComponent(productType)}`;
                        }
                        
                        // Add po_index
                        if (poIndex >= 0) {
                            url += `&po_index=${poIndex}`;
                        }
                        
                        console.log('✅ Exporting Excel with URL:', url);
                        console.log('✅ Using PO Code from API:', poCodeForExport);
                        
                        // Load in current tab
                        window.location.href = url;
                    } catch (error) {
                        console.error('❌ Export Excel Error in success handler:', error);
                        alert(pT('err_process_data', 'An error occurred while processing data.'));
                    }
                },
                error: function(xhr, status, error) {
                    console.error('❌ Export Excel AJAX Error:', {
                        status: status,
                        error: error,
                        response: xhr.responseText
                    });
                    
                    let errorMessage = pT('err_load_production_info', 'An error occurred while loading production info.');
                    if (xhr.status === 403) {
                        errorMessage = pT('err_no_permission', 'You do not have permission. Please log in again.');
                    } else if (xhr.status === 404) {
                        errorMessage = pT('err_not_found_production', 'Production information not found.');
                    } else if (xhr.status === 500) {
                        errorMessage = pT('err_server', 'Server error. Please try again later.');
                    }
                    
                    alert(errorMessage);
                }
            });
        } catch (error) {
            console.error('❌ Export Excel Error:', error);
            alert(pT('err_export_excel', 'An error occurred while exporting Excel.'));
        }
    });
    
    // Handle finish processing button - đảm bảo chỉ cập nhật production_id được chọn
    $(document).on('click', '#finishProcessingBtnHeader', function() {
        if (!window.currentProductionId) {
            alert(pT('err_no_production_info', 'Production info not found. Please select a PO code first.'));
            return;
        }
        finishProcessing(window.currentProductionId);
    });

    // Function to load order details
    function loadOrderDetails(productionId) {
        window.currentProductionId = productionId;
        
        $('#orderDetailsContent').html(`
            <div class="text-center">
                <div class="spinner-border" role="status">
                    <span class="sr-only">${pT('loading', 'Loading...')}</span>
                </div>
            </div>
        `);
        
        $.ajax({
            url: '/admin/production/' + productionId + '/order-details',
            type: 'GET',
            success: function(response) {
                displayOrderDetails(response);
            },
            error: function(xhr) {
                $('#orderDetailsContent').html(`
                    <div class="alert alert-danger">
                        <i class="fa fa-exclamation-triangle"></i>
                        ${pT('err_load_order_detail', 'Could not load order details. Please try again.')}
                    </div>
                `);
            }
        });
    }

    // Function to display order details
    function displayOrderDetails(data) {
        // Handle both response formats: direct object or wrapped in {success: true, data: {...}}
        const responseData = data.success ? data.data : data;
        
        // ✅ CRITICAL: Cập nhật PO code trong modal header từ API response (đảm bảo đúng)
        const poCodeFromResponse = responseData.po_code || '';
        if (poCodeFromResponse) {
            $('#modal-po-code').text(poCodeFromResponse);
        }
        
        // Initialize variables for Excel file and product detection
        var hasExcelFile = false;
        var excelFileName = 'file.xlsx';
        // ✅ Danh sách OLIGO product types (NOT IST, BIO, GEN, SER - those are NOT oligo)
        // Only 'oli', 'oligo' and oligo subtypes are considered oligo products
        const oligoProductTypes = ['oli', 'oligo', 'premium', 'long', 'hiod', 'genomic', 'osp', 'gspga', 'endo_exo', 'single_fluor', 'probe'];
        var isOligoProduct = false;
        var hasDetailList = responseData.has_detail_list || false; // ✅ Đọc từ backend (đáng tin cậy nhất)
        // ✅ Kiểm tra xem đơn hàng có phải là manual order (tạo từ backend) không
        var isManualOrder = responseData.is_manual_order || false;
        var productName = responseData.product ? responseData.product.name : pT('no_name', 'No name');
        var poIndex = responseData.po_index !== null && responseData.po_index !== undefined ? responseData.po_index : 0;
        var orderId = responseData.order ? responseData.order.id : '';
        var productType = responseData.product_type || '';
        var orderProductId = responseData.order_product_id || '';
        var productIdentifier = responseData.product_identifier || '';
        var productId = responseData.product_id || '';
        var distributionId = responseData.distribution_id || null;
        var productionId = responseData.id || null;
        
        // ✅ ƯU TIÊN: Kiểm tra file Excel từ API response (database)
        if (responseData.excel_file) {
            hasExcelFile = true;
            excelFileName = responseData.excel_file.file_name || 'file.xlsx';
            console.log('✅ Production Modal - Found Excel file from API response (database):', excelFileName);
        }
        
        // ✅ Check if product là OLIGO từ product_type (NOT IST, BIO, GEN, SER)
        if (productType && oligoProductTypes.includes(productType.toLowerCase())) {
            isOligoProduct = true;
            console.log('✅ Production Modal - Detected as oligo product type:', productType);
        }
        
        // Check from order_product_option
        if (responseData.order_product_option && responseData.order_product_option !== '[]') {
            try {
                const option = typeof responseData.order_product_option === 'string' 
                    ? JSON.parse(responseData.order_product_option) 
                    : responseData.order_product_option;
                
                // ✅ Check product type - chỉ coi oligo products là oligo
                if (option['product_type'] && oligoProductTypes.includes(option['product_type'].toLowerCase())) {
                    isOligoProduct = true;
                }
                
                // ✅ Kiểm tra có danh sách chi tiết (oligo_sequences hoặc gblock_items)
                if (!hasDetailList && (
                    (Array.isArray(option.oligo_sequences) && option.oligo_sequences.length > 0) ||
                    (Array.isArray(option.gblock_items) && option.gblock_items.length > 0)
                )) {
                    hasDetailList = true;
                }
                
                // Fallback: Check for Excel file in option (format cũ) nếu chưa có từ database
                if (!hasExcelFile) {
                    const excelPath = option['excel_file_path'] || option['excel_file'] || option['file_path'];
                    if (excelPath && String(excelPath).trim() !== '') {
                        hasExcelFile = true;
                        excelFileName = option['excel_file_name'] || option['file_name'] || 'file.xlsx';
                        console.log('✅ Production Modal - Found Excel file in option (fallback):', excelFileName);
                    }
                }
            } catch(e) {
                console.error('❌ Production Modal - Error parsing option:', e);
            }
        }
        
        // Debug logging
        console.log('🔍 Production Modal - Full data object:', responseData);
        console.log('🔍 Production Modal - PO Code from API:', poCodeFromResponse);
        console.log('🔍 Production Modal - Is Excel Product:', isOligoProduct);
        console.log('🔍 Production Modal - Product Type:', productType);
        
        // Debug: Log final values
        console.log('📊 Production Modal - Final values:', {
            hasExcelFile: hasExcelFile,
            excelFileName: excelFileName,
            isOligoProduct: isOligoProduct,
            isManualOrder: isManualOrder, // ✅ Log manual order flag
            productName: productName,
            productType: productType,
            poIndex: poIndex,
            orderId: orderId,
            poCode: poCodeFromResponse, // ✅ Log PO code từ API response
            BUTTON_LOGIC: {
                'Nút tải Excel': hasExcelFile ? 'SẼ HIỂN THỊ' : 'KHÔNG HIỂN THỊ',
                'Nút xuất Excel': (!hasExcelFile && (isOligoProduct || hasDetailList)) ? 'SẼ HIỂN THỊ' : 'KHÔNG HIỂN THỊ',
                'Nút chi tiết': (!hasExcelFile && (isOligoProduct || hasDetailList)) ? 'SẼ HIỂN THỊ' : 'KHÔNG HIỂN THỊ',
                hasDetailList: hasDetailList
            }
        });
        
        // Debug: Log button visibility before rendering
        console.log('🎨 RENDERING HTML - Button Visibility Check:', {
            hasExcelFile: hasExcelFile,
            excelFileName: excelFileName,
            isOligoProduct: isOligoProduct,
            isManualOrder: isManualOrder, // ✅ Log manual order flag
            willRenderDownloadButton: hasExcelFile,
            willRenderExportButton: !hasExcelFile && (isOligoProduct || hasDetailList),
            willRenderDetailButton: !hasExcelFile && (isOligoProduct || hasDetailList),
            hasDetailList: hasDetailList,
            productName: productName,
            poCode: poCodeFromResponse, // ✅ Sử dụng PO code từ API response
            poIndex: poIndex,
            orderId: orderId
        });

        const ocProd = responseData.order_checkout || {};
        const _fmtProdVnd = function (n) {
            return Math.round(parseFloat(n) || 0).toLocaleString('vi-VN');
        };
        var prodOcDiscountHtml = '';
        if (ocProd.discount_amount > 0) {
            var dPctP = ocProd.discount_percent;
            var strongDiscP = (dPctP != null && !isNaN(dPctP))
                ? ('<strong>' + pT('label_discount_promotion', 'Discount / promotion:') + ' ' + (Math.abs(dPctP - Math.round(dPctP)) < 0.01 ? Math.round(dPctP) : dPctP) + '%</strong>')
                : ('<strong>' + pT('label_discount_promotion_no_colon', 'Discount / promotion') + '</strong>');
            prodOcDiscountHtml = '<div class="detail-row"><span class="detail-label">' + strongDiscP + ' <small class="text-muted">(' + pT('discount_note', 'based on pre-VAT order total') + ')</small></span><span class="detail-value text-danger">-' + _fmtProdVnd(ocProd.discount_amount) + pT('currency_suffix', 'đ') + '</span></div>';
        }
        var prodOcShipHtml = '<div class="detail-row"><span class="detail-label">' + pT('label_shipping_fee', 'Shipping fee') + '</span><span class="detail-value">' + _fmtProdVnd(ocProd.shipping_fee) + pT('currency_suffix', 'đ') + '</span></div>';
        var lineTotalProdModal = responseData.order && responseData.order.total != null ? parseInt(responseData.order.total, 10) : 0;
        var prodGrandTotalVal = (ocProd.total_payable != null && !isNaN(ocProd.total_payable)) ? parseInt(ocProd.total_payable, 10) : lineTotalProdModal;
        var prodOcGrandHtml = '<div class="detail-row" style="border-top: 1px dashed #ccc; margin-top: 8px; padding-top: 8px;"><span class="detail-label"><strong>' + pT('label_total_payable', 'Total payable') + '</strong><br><small class="text-muted" style="font-weight: normal; line-height: 1.4;">' + pT('label_total_payable_note', 'The total amount to pay (includes VAT per line, minus discounts/promotions, plus shipping fee if any).') + '</small></span><span class="detail-value font-weight-bold" style="color: #c0392b;">' + _fmtProdVnd(prodGrandTotalVal) + pT('currency_suffix', 'đ') + '</span></div>';
        
        const orderDetailsHtml = `
            <div class="order-details-section">
                <h6 class="section-title">${pT('modal_order_details', 'Order details')}</h6>
                <div class="detail-row">
                    <span class="detail-label">${pT('label_order_code', 'Order code:')}</span>
                    <span class="detail-value">${poCodeFromResponse || pT('no_code', 'No code')}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">${pT('label_product_name', 'Product name:')}</span>
                    <span class="detail-value">
                        <div style="display: inline-block; width: 100%;">
                            <div style="margin-bottom: 8px;">
                                <span style="font-weight: 600;">${productName}</span>
                                ${(function() {
                                    // Parse order_product_option to get variant details
                                    let variantHtml = '';
                                    
                                    if (responseData.order_product_option && responseData.order_product_option !== '[]') {
                                        try {
                                            const option = typeof responseData.order_product_option === 'string' 
                                                ? JSON.parse(responseData.order_product_option) 
                                                : responseData.order_product_option;
                                            
                                            // ✅ Check for multiple variants
                                            if (option.multiple_variants && option.selected_variants && Array.isArray(option.selected_variants)) {
                                                const variants = option.selected_variants;
                                                variantHtml += `
                                                    <div style="margin-top: 10px; padding: 12px; background: #f8f9fa; border-left: 3px solid #007bff; border-radius: 4px; font-size: 12px;">
                                                        <div style="font-weight: 600; color: #495057; margin-bottom: 8px;">
                                                            <i class="fa fa-list" style="color: #007bff; margin-right: 6px;"></i>
                                                            ${pT('variant_list_label', 'Variant list')} (${variants.length}):
                                                        </div>
                                                        <ul style="margin: 0; padding-left: 0; list-style: none;">
                                                `;
                                                
                                                variants.forEach((v, index) => {
                                                    // Tương thích cả spec và specification
                                                    const spec = v.spec || v.specification || '';
                                                    const delivery = v.delivery || v.delivery_time || '';
                                                    const variantQuantity = (v.quantity && v.quantity > 0) ? parseInt(v.quantity) : 1;
                                                    const variantPrice = parseFloat(v.price || 0);
                                                    const variantTotalPrice = variantPrice * variantQuantity;
                                                    
                                                    variantHtml += `
                                                        <li style="padding: 8px 0; border-bottom: 1px solid #e9ecef; font-size: 12px; color: #6c757d;">
                                                            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 8px;">
                                                                <div style="flex: 1; min-width: 200px;">
                                                                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px; flex-wrap: wrap;">
                                                                        <span style="font-weight: 600; color: #495057;">${index + 1}. ${v.code || pT('na', 'N/A')}</span>
                                                                        <span style="color: #1e5ba8; font-weight: 600; font-size: 11px; background: #e3f2fd; padding: 2px 8px; border-radius: 4px; white-space: nowrap;">
                                                                            <i class="fa fa-shopping-cart" style="margin-right: 4px;"></i>${pT('label_quantity', 'Quantity:')} ${variantQuantity}
                                                                        </span>
                                                                    </div>
                                                                    ${spec ? `
                                                                        <div style="color: #6c757d; font-size: 11px; margin-top: 2px; margin-left: 15px;">
                                                                            <i class="fa fa-info-circle" style="margin-right: 4px;"></i>Spec: ${spec}
                                                                        </div>
                                                                    ` : ''}
                                                                    ${delivery ? `
                                                                        <div style="color: #6c757d; font-size: 11px; margin-top: 2px; margin-left: 15px;">
                                                                            <i class="fa fa-clock-o" style="margin-right: 4px;"></i>Delivery: ${delivery}
                                                                        </div>
                                                                    ` : ''}
                                                                </div>
                                                                <div style="text-align: right; min-width: 120px;">
                                                                    <div style="font-size: 11px; color: #6c757d; margin-bottom: 2px;">
                                                                        ${pT('label_unit_price', 'Unit price:')} ${variantPrice.toLocaleString('vi-VN')}${pT('currency_suffix', 'đ')}
                                                                    </div>
                                                                    ${variantQuantity > 1 ? `
                                                                        <div style="font-size: 11px; color: #6c757d;">
                                                                            × ${variantQuantity} = 
                                                                        </div>
                                                                    ` : ''}
                                                                    <div style="color: #28a745; font-weight: 600; font-size: 13px; margin-top: 2px;">
                                                                        ${variantTotalPrice.toLocaleString('vi-VN')}${pT('currency_suffix', 'đ')}
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </li>
                                                    `;
                                                });
                                                
                                                variantHtml += `
                                                        </ul>
                                                    </div>
                                                `;
                                            }
                                            // ✅ Check for single variant
                                            else if (option.variant_code) {
                                                // Tương thích cả variant_spec và variant_specification
                                                const singleSpec = option.variant_spec || option.variant_specification || '';
                                                const singleDelivery = option.variant_delivery || option.variant_delivery_time || '';
                                                
                                                variantHtml += `
                                                    <div style="margin-top: 6px; padding: 6px 8px; background: #e7f3ff; border-left: 3px solid #007bff; font-size: 13px;">
                                                        <strong style="color: #007bff;">${pT('variant_label', 'Variant:')}</strong> ${option.variant_code} • 
                                                        ${singleSpec} • 
                                                        ${singleDelivery ? '⏰ ' + singleDelivery : ''}
                                                    </div>
                                                `;
                                            }
                                        } catch(e) {
                                            console.error('❌ Error parsing variant option:', e);
                                        }
                                    }
                                    
                                    return variantHtml;
                                })()}
                            </div>
                            <span class="product-badges">
                                ${(() => {
                                    let buttonsHtml = '';
                                    
                                    // ✅ Hiển thị nút tải Excel cho TẤT CẢ sản phẩm có file Excel (không chỉ Oligo)
                                    if (hasExcelFile) {
                                        buttonsHtml += `
                                            <a href="/admin/order/${orderId}/download-excel/${poIndex}" 
                                               class="btn btn-sm excel-download-btn" 
                                               title="${pT('title_download_excel', 'Download Excel file')}: ${excelFileName}" 
                                               style="background-color: #ff8c00 !important; color: white !important; border-color: #ff8c00 !important; font-size: 14px;">
                                                <i class="fa fa-file-excel-o"></i>
                                            </a>
                                        `;
                                    } 
                                    // ✅ Nếu không có Excel file và là oligo hoặc có danh sách chi tiết: hiển thị nút xuất Excel và nút chi tiết
                                    else if (isOligoProduct || hasDetailList) {
                                        // Button: Xuất Excel
                                        buttonsHtml += `
                                            <button type="button" class="btn btn-sm export-excel-btn excel-export-btn" data-production-id="${responseData.id}" title="${pT('title_export_excel', 'Export Excel file')}" style="background-color: #ff8c00 !important; color: white !important; border-color: #ff8c00 !important; font-size: 14px;">
                                                <i class="fa fa-file-excel-o"></i>
                                            </button>
                                        `;
                                        
                                        // Button: Chi tiết sản phẩm
                                        buttonsHtml += `
                                            <button type="button" class="btn btn-sm btn-info product-detail-btn" data-production-id="${responseData.id}" title="${pT('title_product_detail', 'View product details')}">
                                                <i class="fa fa-list"></i>
                                            </button>
                                        `;
                                    }
                                    // Nếu không có Excel file và không phải oligo/detail-list: KHÔNG hiển thị nút nào
                                    
                                    return buttonsHtml;
                                })()}
                            </span>
                        </div>
                    </span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">${pT('label_product_code', 'Product code:')}</span>
                    <span class="detail-value">${responseData.product ? responseData.product.code : pT('no_code', 'No code')}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">${pT('label_quantity', 'Quantity:')}</span>
                    <span class="detail-value">${responseData.product && responseData.product.quantity != null ? responseData.product.quantity : (responseData.quantity || 0)}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">${pT('label_unit_price_ex_vat', 'Unit price (ex. VAT):')}</span>
                    <span class="detail-value">${(() => {
                        const p = responseData.product || {};
                        const ex = parseFloat(p.price_excl_vat);
                        return (!isNaN(ex) && ex > 0) ? ex.toLocaleString('vi-VN') + pT('currency_suffix', 'đ') : '—';
                    })()}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">${pT('label_unit_price_inc_vat', 'Unit price (incl. VAT):')}</span>
                    <span class="detail-value">${responseData.product && responseData.product.price ? parseFloat(responseData.product.price).toLocaleString('vi-VN') + pT('currency_suffix', 'đ') : '0' + pT('currency_suffix', 'đ')}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">VAT:</span>
                    <span class="detail-value">${(() => {
                        const p = responseData.product || {};
                        const r = parseFloat(p.vat_rate);
                        const v = parseInt(p.vat_amount, 10);
                        if (!isNaN(r) && !isNaN(v) && v >= 0) return r + '% · ' + v.toLocaleString('vi-VN') + pT('currency_suffix', 'đ');
                        return '—';
                    })()}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">${pT('label_line_total_inc_vat', 'Line total (incl. VAT):')} <small class="text-muted">${pT('line_note', '(this line)')}</small></span>
                    <span class="detail-value font-weight-bold">${responseData.order && responseData.order.total != null ? parseInt(responseData.order.total, 10).toLocaleString('vi-VN') : '0'}${pT('currency_suffix', 'đ')}</span>
                </div>
                ${prodOcDiscountHtml}
                ${prodOcShipHtml}
                ${prodOcGrandHtml}
            </div>
            
            <div class="order-details-section">
                <h6 class="section-title">${pT('label_general_info', 'General information')}</h6>
                ${responseData.order && responseData.order.vat_invoice ? `
                <div class="detail-row">
                    <span class="detail-label">${pT('label_tax_name', 'Tax registration name:')}</span>
                    <span class="detail-value">${responseData.customer ? responseData.customer.tax_name : pT('no_info', 'No information')}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">${pT('label_address', 'Address:')}</span>
                    <span class="detail-value">${responseData.customer ? (responseData.customer.tax_address_full || responseData.customer.tax_address || responseData.customer.address_full || responseData.customer.address) : pT('no_address', 'No address')}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">${pT('label_tax_code', 'Tax code:')}</span>
                    <span class="detail-value">${responseData.customer ? responseData.customer.tax_code : pT('no_tax_code', 'No tax code')}</span>
                </div>
                ` : ''}
                <div class="detail-row">
                    <span class="detail-label">${pT('label_method', 'Method:')}</span>
                    <span class="detail-value">${(() => {
                        if (!responseData.order) return pT('unknown', 'Unknown');
                        const method = responseData.order.method || responseData.order.payment_method || '';
                        switch(method) {
                            case 'online':
                                return pT('method_online', 'Online payment');
                            case 'debt':
                                return pT('method_debt', 'Debt');
                            case 'accumulated_fund':
                                return pT('method_accumulated_fund', 'Accumulated fund');
                            case 'promotional_account':
                                return pT('method_promotional_account', 'Promotional account');
                            case 'internal':
                                return pT('method_internal', 'Internal account');
                            default:
                                return pT('unknown', 'Unknown');
                        }
                    })()}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">${pT('label_status', 'Status:')}</span>
                    <span class="detail-value">
                        <span class="badge badge-${getStatusClass(responseData.status)}">${getStatusText(responseData.status)}</span>
                    </span>
                </div>
            </div>
            
            <div class="order-details-section">
                <h6 class="section-title">${pT('label_orderer', 'Orderer')}</h6>
                <div class="detail-row">
                    <span class="detail-label">${pT('label_name', 'Name:')}</span>
                    <span class="detail-value">${responseData.customer ? responseData.customer.name : pT('no_name', 'No name')}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">${pT('label_org', 'Organization:')}</span>
                    <span class="detail-value">${responseData.customer ? responseData.customer.organization : pT('no_info', 'No information')}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">${pT('label_phone', 'Phone:')}</span>
                    <span class="detail-value">${responseData.customer ? responseData.customer.phone : pT('no_phone', 'No phone')}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">${pT('label_address', 'Address:')}</span>
                    <span class="detail-value">${responseData.customer ? (responseData.customer.address_full || responseData.customer.address) : pT('no_address', 'No address')}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">${pT('label_email', 'Email:')}</span>
                    <span class="detail-value">${responseData.customer ? responseData.customer.email : pT('no_email', 'No email')}</span>
                </div>
                ${responseData.order && responseData.order.description ? `
                <div class="detail-row" style="margin-top: 10px; padding-top: 10px; border-top: 1px dashed #ddd;">
                    <span class="detail-label">${pT('label_additional_note', 'Additional notes:')}</span>
                    <span class="detail-value"><em>${responseData.order.description}</em></span>
                </div>
                ` : ''}
            </div>
            
            ${distributionId && productionId ? `
            <div class="order-details-section">
                <h6 class="section-title">${pT('chat_distribution_title', 'Chat with distribution team')}</h6>
                <div class="detail-row">
                    <span class="detail-label">${pT('label_branch', 'Region:')}</span>
                    <span class="detail-value">
                        <button type="button" 
                                class="btn btn-sm btn-primary chat-distribution-btn" 
                                data-production-id="${productionId}"
                                data-distribution-id="${distributionId}"
                                title="${pT('title_chat_distribution', 'Chat with distribution team about this order')}"
                                style="margin-left: 10px;">
                            <i class="fa fa-comments"></i> ${pT('chat_distribution_btn', 'Chat with distribution team')}
                        </button>
                    </span>
                </div>
            </div>
            ` : ''}
        `;
        
        $('#orderDetailsContent').html(orderDetailsHtml);
        
        // Show/hide buttons based on status
        updateButtonVisibility(responseData.status);
        
        // CRITICAL: Ensure Excel button styles are preserved after render
        // This fixes the issue where buttons show correct color initially but change after page load
        const applyExcelButtonStyles = function() {
            $('#orderDetailsContent').find('.excel-download-btn, .excel-export-btn').each(function() {
                // Use attr to set style with !important
                const $btn = $(this);
                $btn.attr('style', 'background-color: #ff8c00 !important; color: white !important; border-color: #ff8c00 !important; font-size: 14px;');
                
                // Also set directly on element to ensure it's applied
                this.style.setProperty('background-color', '#ff8c00', 'important');
                this.style.setProperty('color', 'white', 'important');
                this.style.setProperty('border-color', '#ff8c00', 'important');
                this.style.setProperty('font-size', '14px', 'important');
            });
        };
        
        // Apply immediately
        applyExcelButtonStyles();
        
        // Re-apply after short delays to catch any late CSS loads or DOM modifications
        setTimeout(applyExcelButtonStyles, 50);
        setTimeout(applyExcelButtonStyles, 100);
        setTimeout(applyExcelButtonStyles, 300);
        setTimeout(applyExcelButtonStyles, 500);
        
        // Use MutationObserver to watch for any DOM changes that might affect button styles
        if (typeof MutationObserver !== 'undefined') {
            let isApplyingStyles = false; // Flag to prevent infinite loop
            
            const observer = new MutationObserver(function(mutations) {
                if (isApplyingStyles) return; // Skip if we're already applying styles
                
                mutations.forEach(function(mutation) {
                    if (mutation.type === 'attributes' && mutation.attributeName === 'style') {
                        const target = mutation.target;
                        if ($(target).hasClass('excel-download-btn') || $(target).hasClass('excel-export-btn')) {
                            // Check if style was changed to something other than orange
                            const currentBg = $(target).css('background-color');
                            const orangeRgb = 'rgb(255, 140, 0)'; // #ff8c00 in RGB
                            if (currentBg !== orangeRgb && currentBg !== 'rgb(255, 140, 0)') {
                                isApplyingStyles = true;
                                setTimeout(function() {
                                    applyExcelButtonStyles();
                                    isApplyingStyles = false;
                                }, 10);
                            }
                        }
                    } else if (mutation.type === 'childList') {
                        // Check if any Excel buttons were added/modified
                        const hasExcelButtons = $(mutation.target).find('.excel-download-btn, .excel-export-btn').length > 0;
                        if (hasExcelButtons) {
                            isApplyingStyles = true;
                            setTimeout(function() {
                                applyExcelButtonStyles();
                                isApplyingStyles = false;
                            }, 10);
                        }
                    }
                });
            });
            
            // Observe the orderDetailsContent for changes
            const contentElement = document.getElementById('orderDetailsContent');
            if (contentElement) {
                observer.observe(contentElement, {
                    attributes: true,
                    childList: true,
                    subtree: true,
                    attributeFilter: ['style', 'class']
                });
                
                // Stop observing when modal is hidden
                $('#orderDetailsModal').off('hidden.bs.modal.excel-styles').on('hidden.bs.modal.excel-styles', function() {
                    observer.disconnect();
                });
            }
        }
    }

    // Function to start processing - đảm bảo chỉ cập nhật production_id được chọn
    function startProcessing(productionId) {
        if (!productionId) {
            alert(pT('err_no_production_info', 'Production info not found. Please try again.'));
            return;
        }
        
        // ✅ Lấy PO code từ modal (đã được cập nhật từ API response)
        const poCodeForConfirm = $('#modal-po-code').text() || productionId;
        if (!confirm(pT('confirm_start_processing', 'Are you sure you want to start processing this order?') + ' (PO Code: ' + poCodeForConfirm + ')')) {
            return;
        }
        
        $('#startProcessingBtnHeader').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> ' + pT('processing', 'Processing...'));
        
        $.ajax({
            url: '/admin/production/' + productionId + '/start-processing',
            type: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success) {
                    $('#orderDetailsModal').modal('hide');
                    location.reload(); // Reload to update status
                } else {
                    alert((response.message || pT('err_update_status', 'Could not update status.')));
                }
            },
            error: function(xhr) {
                alert(pT('err_update_status', 'An error occurred while updating status.'));
            },
            complete: function() {
                $('#startProcessingBtnHeader').prop('disabled', false).html('<i class="fa fa-play"></i> ' + pT('btn_start_processing', 'Start processing'));
            }
        });
    }

    // Function to finish processing - đảm bảo chỉ cập nhật production_id được chọn
    function finishProcessing(productionId) {
        if (!productionId) {
            alert(pT('err_no_production_info', 'Production info not found. Please try again.'));
            return;
        }
        
        // ✅ Lấy PO code từ modal (đã được cập nhật từ API response)
        const poCodeForConfirm = $('#modal-po-code').text() || productionId;
        if (!confirm(pT('confirm_finish_processing', 'Are you sure you want to finish processing this order?') + ' (PO Code: ' + poCodeForConfirm + ')')) {
            return;
        }
        
        $('#finishProcessingBtnHeader').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> ' + pT('processing', 'Processing...'));
        
        $.ajax({
            url: '/admin/production/' + productionId + '/finish-processing',
            type: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success) {
                    $('#orderDetailsModal').modal('hide');
                    location.reload(); // Reload to update status
                } else {
                    alert((response.message || pT('err_update_status', 'Could not update status.')));
                }
            },
            error: function(xhr) {
                alert(pT('err_update_status', 'An error occurred while updating status.'));
            },
            complete: function() {
                $('#finishProcessingBtnHeader').prop('disabled', false).html('<i class="fa fa-check"></i> ' + pT('btn_finish_processing', 'Finish processing'));
            }
        });
    }

    // Function to get status class
    function getStatusClass(status) {
        switch(status) {
            case 'pending': 
            case 'not_processed': 
                return 'warning';
            case 'processing': 
                return 'info';
            case 'completed': 
                return 'success';
            case 'shipping': 
                return 'primary';
            case 'waiting_delivery': 
                return 'primary';
            case 'delivered': 
                return 'success';
            case 'cancelled': 
                return 'danger';
            default: 
                return 'secondary';
        }
    }

    // Function to get status text
    function getStatusText(status) {
        switch(status) {
            case 'pending': 
            case 'not_processed': 
                return pT('status_unprocessed', 'Unprocessed');
            case 'processing': 
                return pT('status_processing', 'Processing');
            case 'completed': 
                return pT('status_completed', 'Completed');
            case 'shipping': 
                return pT('status_shipping', 'Shipping');
            case 'waiting_delivery': 
                return pT('status_waiting_delivery', 'Waiting delivery');
            case 'delivered': 
                return pT('status_delivered', 'Delivered');
            case 'cancelled': 
                return pT('status_cancelled', 'Cancelled');
            default: 
                return pT('unknown', 'Unknown');
        }
    }
    
    function showProductDetailModal(productionId) {
        if (!productionId) {
            console.error('❌ Show Product Detail Error: productionId is missing');
            alert(pT('err_no_production_info', 'Production info not found. Please try again.'));
            return;
        }
        
        // Get production data first
        $.ajax({
            url: `/admin/production/${productionId}/order-details`,
            type: 'GET',
            success: function(response) {
                try {
                    const data = response.success ? response.data : response;
                    
                    if (!data || !data.order) {
                        console.error('❌ Show Product Detail Error: Invalid response data', response);
                        alert(pT('err_load_production_info', 'Could not load production information.'));
                        return;
                    }
                    
                    const orderId = data.order.id;
                    // ✅ Sử dụng PO code từ API response (đảm bảo đúng)
                    const poCode = data.po_code || '';
                    const orderProductId = data.order_product_id;
                    const productId = data.product_id;
                    const productType = data.product_type || '';
                    const productIdentifier = data.product_identifier || '';
                    const poIndex = data.po_index !== null && data.po_index !== undefined ? data.po_index : 0;
                    const productName = data.product ? data.product.name : pT('na', 'N/A');
                    
                    // ✅ Validation: Kiểm tra các tham số bắt buộc
                    if (!orderId) {
                        console.error('❌ Show Product Detail Error: orderId is missing', data);
                        alert(pT('err_no_order_info', 'Order info not found. Please try again.'));
                        return;
                    }
                    
                    console.log('✅ Opening oligo detail - Using PO Code from API:', poCode);
                    
                    // Build URL với đầy đủ tham số để mở trang oligo detail
                    let url = `/admin/oligo/order-detail?order_id=${orderId}`;
                    
                    // Add po_code if available
                    if (poCode) {
                        url += `&po_code=${encodeURIComponent(poCode)}`;
                    }
                    
                    // Add order_product_id if available (CRITICAL for proper filtering)
                    if (orderProductId) {
                        url += `&order_product_id=${orderProductId}`;
                    }
                    
                    // Add product_id if available (for backward compatibility)
                    if (productId) {
                        url += `&product_id=${productId}`;
                    }
                    
                    // Add product_identifier if available
                    if (productIdentifier) {
                        url += `&product_identifier=${encodeURIComponent(productIdentifier)}`;
                    }
                    
                    // Add product information if available
                    if (productName && productName !== pT('na', 'N/A')) {
                        url += `&product_name=${encodeURIComponent(productName)}`;
                    }
                    if (productType) {
                        url += `&product_type=${encodeURIComponent(productType)}`;
                    }
                    if (poIndex >= 0) {
                        url += `&po_index=${poIndex}`;
                    }
                    
                    console.log('✅ Opening oligo detail page:', url);
                    
                    // Open in new tab
                    window.open(url, '_blank');
                } catch (error) {
                    console.error('❌ Show Product Detail Error in success handler:', error);
                    alert(pT('err_process_data', 'An error occurred while processing data.'));
                }
            },
            error: function(xhr, status, error) {
                console.error('❌ Show Product Detail AJAX Error:', {
                    status: status,
                    error: error,
                    response: xhr.responseText
                });
                
                let errorMessage = pT('err_load_production_info', 'An error occurred while loading product information.');
                if (xhr.status === 403) {
                    errorMessage = pT('err_no_permission', 'You do not have permission. Please log in again.');
                } else if (xhr.status === 404) {
                    errorMessage = pT('err_not_found_product', 'Product information not found.');
                } else if (xhr.status === 500) {
                    errorMessage = pT('err_server', 'Server error. Please try again later.');
                }
                
                alert(errorMessage);
            }
        });
    }

    // Function to update button visibility
    function updateButtonVisibility(status) {
        // Hide both buttons first
        $('#startProcessingBtnHeader').hide();
        $('#finishProcessingBtnHeader').hide();
        
        // Show appropriate button based on status
        switch(status) {
            case 'pending':
            case 'not_processed':
                $('#startProcessingBtnHeader').show();
                break;
            case 'processing':
                $('#finishProcessingBtnHeader').show();
                break;
            case 'completed':
            case 'waiting_delivery':
                // No buttons shown for completed or waiting delivery
                break;
        }
    }

    // Utility function to get URL parameter
    function getUrlParameter(name) {
        name = name.replace(/[\[]/, '\\[').replace(/[\]]/, '\\]');
        var regex = new RegExp('[\\?&]' + name + '=([^&#]*)');
        var results = regex.exec(location.search);
        return results === null ? '' : decodeURIComponent(results[1].replace(/\+/g, ' '));
    }
});
