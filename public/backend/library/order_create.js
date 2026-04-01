(function($) {
    "use strict";
    
    var HT = {};

    function ocT(key, fallback) {
        var o = (typeof window !== 'undefined' && window.orderCreateI18n) ? window.orderCreateI18n : {};
        var v = o[key];
        return (v !== undefined && v !== '') ? v : (fallback !== undefined ? fallback : key);
    }

    /** X-Price-Quote-Code is Base64(UTF-8) from server (HTTP headers are ASCII-only). */
    function decodePriceQuoteCodeHeader(b64) {
        if (!b64 || typeof b64 !== 'string') {
            return null;
        }
        b64 = b64.replace(/\s/g, '');
        try {
            var bin = atob(b64);
            var len = bin.length;
            var bytes = new Uint8Array(len);
            for (var i = 0; i < len; i++) {
                bytes[i] = bin.charCodeAt(i);
            }
            if (typeof TextDecoder !== 'undefined') {
                return new TextDecoder('utf-8').decode(bytes);
            }
            return decodeURIComponent(Array.prototype.map.call(bin, function (c) {
                return '%' + ('00' + c.charCodeAt(0).toString(16)).slice(-2);
            }).join(''));
        } catch (e) {
            return null;
        }
    }
    
    HT.setupSelect2 = function() {
        // Customer search
        $('#customer_search').select2({
            placeholder: ocT('select2_customer_short', '-- Chọn khách hàng --'),
            ajax: {
                url: '/admin/ajax/customer/search',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        q: params.term,
                        page: params.page || 1
                    };
                },
                processResults: function (data) {
                    return {
                        results: $.map(data.data, function (item) {
                            return {
                                id: item.id,
                                text: item.name + ' (' + item.phone + ')',
                                customer: item
                            };
                        }),
                        pagination: {
                            more: data.current_page < data.last_page
                        }
                    };
                },
                cache: true
            },
            minimumInputLength: 2
        }).on('select2:select', function (e) {
            HT.fillCustomerInfo(e.params.data.customer);
        });
    };
    
    HT.setLocation = function($provinceSelect, $wardSelect, provinceCode, wardCode) {
        if(!provinceCode) return;

        $provinceSelect.val(provinceCode).trigger('change');

        var attempts = 0;
        var maxAttempts = 20;
        var checkWard = setInterval(function() {
            attempts++;
            if(wardCode && $wardSelect.find('option[value="' + wardCode + '"]').length > 0) {
                $wardSelect.val(wardCode).trigger('change');
                clearInterval(checkWard);
            } else if(attempts >= maxAttempts) {
                clearInterval(checkWard);
            }
        }, 100);
    };
    
    HT.fillCustomerInfo = function(customer) {
        $('input[name="fullname"]').val(customer.name || '');
        $('input[name="phone"]').val(customer.phone || '');
        $('input[name="email"]').val(customer.email || '');
        // Use vat_company for company field since Customer model doesn't have 'company'
        $('input[name="company"]').val(customer.vat_company || '');
        $('input[name="address"]').val(customer.address || '');

        // Fill customer_type
        $('#customer_type').val(customer.customer_type || 'personal');

        HT.setLocation($('select[name="province_id"]'), $('select[name="ward_id"]'), customer.province_id, customer.ward_id);
        HT.prefillShippingInfo(customer);

        // Fill VAT data if available
        // Always preload VAT fields but do not auto-check the toggle.
        $('input[name="tax_company_name"]').val(customer.vat_company || '');
        $('input[name="tax_code"]').val(customer.tax_id || '');
        $('textarea[name="tax_address"]').val(customer.tax_address || customer.address || '');
    };

    HT.prefillShippingInfo = function(customer) {
        $('input[name="shipping_fullname"]').val(customer.name || '');
        $('input[name="shipping_phone"]').val(customer.phone || '');
        $('input[name="shipping_email"]').val(customer.email || '');
        $('input[name="shipping_company"]').val(customer.vat_company || '');
        $('input[name="shipping_address"]').val(customer.address || '');

        HT.setLocation(
            $('select[name="shipping_province_id"]'),
            $('select[name="shipping_ward_id"]'),
            customer.shipping_province_id || customer.province_id,
            customer.shipping_ward_id || customer.ward_id
        );
    };

    HT.setRowProductType = function($row, productType) {
        var normalized = (productType || '').toLowerCase();
        $row.attr('data-product-type', normalized);
        $row.find('.product-type-field').val(normalized);
    };

    // ✅ REMOVED: toggleOligoUpload - không còn yêu cầu file trình tự cho oligo
    
    HT.addProductRow = function(defaults) {
        var template = $('#product-row-template').html();
        var $newRow = $(template);
        $('#product-table-body').append($newRow);

        // Đảm bảo input ảnh cho phép chọn nhiều file
        $newRow.find('.product-image-file').prop('multiple', true);

        HT.initProductSelect($newRow.find('.select2-product'));
        $newRow.find('.product-catalogue-select').select2({
            placeholder: ocT('select2_catalogue', '-- Chọn nhóm sản phẩm (tùy chọn) --'),
            allowClear: true
        }).on('change', function() {
            var $opt = $(this).find('option:selected');
            var catName = ($opt.text() || '').toLowerCase();
            var pt = ($newRow.find('.product-type-field').val() || '').toLowerCase();
            if (catName.indexOf('oligo') >= 0 || catName.indexOf('primer') >= 0) {
                HT.setRowProductType($newRow, 'oli');
                $newRow.find('.add-detail-list-link').remove();
                if ((pt !== 'oli' && pt !== 'oligo') || !$newRow.next('tr.oligo-sequences-row').length) {
                    $newRow.next('tr.oligo-sequences-row').remove();
                    if (typeof HT.buildEditableOligoTable === 'function') {
                        var fmt = (typeof HT.detailTableFormatNumber === 'function') ? HT.detailTableFormatNumber : function(n) { return n != null && !isNaN(n) ? Number(n).toLocaleString('vi-VN') : ''; };
                        $newRow.after(HT.buildEditableOligoTable([], fmt));
                    }
                }
                $newRow.find('.product-qty').val(1).prop('disabled', true).addClass('input-disabled');
            } else {
                $newRow.next('tr.oligo-sequences-row').remove();
                $newRow.find('.add-detail-list-link').remove();
                $newRow.find('.product-qty').prop('disabled', false).removeClass('input-disabled');
                if (typeof HT.buildEditableGblockTable === 'function') {
                    var $linkWrap = $('<div class="add-detail-list-link mt5"><label class="mb0"><input type="checkbox" class="toggle-detail-list"> ' + ocT('add_detail_list_checkbox', 'Thêm danh sách đã nhập (chi tiết từng dòng)') + '</label></div>');
                    $newRow.find('.product-image-group').after($linkWrap);
                    $linkWrap.on('change', '.toggle-detail-list', function() {
                        var checked = $(this).prop('checked');
                        if (checked) {
                            if (!$newRow.next('tr.oligo-sequences-row').length) {
                                var fmt = (typeof HT.detailTableFormatNumber === 'function') ? HT.detailTableFormatNumber : function(n) { return n != null && !isNaN(n) ? Number(n).toLocaleString('vi-VN') : ''; };
                                $newRow.after(HT.buildEditableGblockTable([], fmt));
                            }
                        } else {
                            $newRow.next('tr.oligo-sequences-row').remove();
                        }
                    });
                }
            }
        });
        HT.bindProductEvents($newRow);

        HT.setRowProductType($newRow, null);
        
        // ✅ Không cần lưu VAT rate nữa vì giá đã bao gồm VAT

        if(defaults){
            if(defaults.name) {
                $newRow.find('.product-name').val(defaults.name);
            }
            if(defaults.qty) {
                $newRow.find('.product-qty').val(defaults.qty);
            }
            if(defaults.price) {
                $newRow.find('.product-price-input').val(defaults.price);
            }
            if(defaults.vat_rate !== undefined && defaults.vat_rate !== null && defaults.vat_rate !== '') {
                $newRow.find('.product-vat-rate').val(defaults.vat_rate);
            }
            if(defaults.po_code){
                $newRow.find('.product-po-code').val(defaults.po_code);
            }
            if(defaults.product_catalogue_id) {
                $newRow.find('.product-catalogue-select').val(defaults.product_catalogue_id).trigger('change');
            }
            if(defaults.product_type) {
                HT.setRowProductType($newRow, defaults.product_type);
            }
            if (defaults.mo_ta !== undefined && defaults.mo_ta !== null && defaults.mo_ta !== '') {
                $newRow.find('.product-mo-ta').val(defaults.mo_ta);
            }
            if (defaults.dvt !== undefined && defaults.dvt !== null && defaults.dvt !== '') {
                $newRow.find('.product-dvt').val(defaults.dvt);
            }
            if (defaults.brand !== undefined && defaults.brand !== null && defaults.brand !== '') {
                $newRow.find('.product-brand').val(defaults.brand);
            }
        }

        HT.updateRowSubtotal($newRow);
        HT.updateRowNumbers();
        HT.calculateOrderSummary();
    };
    
    HT.updateRowNumbers = function() {
        $('.product-row').each(function(index) {
            $(this).find('.product-stt').text(index + 1);
        });
    };
    
    // ✅ Load và hiển thị variants cho sản phẩm
    HT.loadProductVariants = function($row, productId, vatRate) {
        var $container = $row.find('.product-variants-container');
        var $checkboxesContainer = $row.find('.variant-checkboxes-container');
        var $info = $row.find('.selected-variants-info');
        
        // Show loading
        $checkboxesContainer.html('<div style="padding: 10px; color: #666;">Đang tải thuộc tính...</div>');
        $container.show();
        
        // Load variants từ API
        $.ajax({
            url: '/admin/ajax/product/' + productId + '/variants',
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                var variants = response.data || response.variants || [];
                
                if (variants.length === 0) {
                    // Không có variants, ẩn container
                    $container.hide();
                    $row.find('.product-variants-data').val('');
                    return;
                }
                
                // Render variants
                var html = '';
                variants.forEach(function(variant, index) {
                    var basePrice = parseFloat(variant.price || 0);
                    var priceWithVat = basePrice > 0 ? Math.round(basePrice * (1 + (vatRate || 10) / 100)) : 0;
                    var isChecked = index === 0; // Check variant đầu tiên mặc định
                    
                    html += '<label class="variant-checkbox-label" style="display: inline-flex; align-items: center; gap: 8px; border-radius: 16px; padding: 6px 12px; font-size: 12px; border: 2px solid #d1d5db; background: #f5f5f5; color: #333; cursor: pointer; transition: all 0.3s ease;">';
                    html += '<input type="checkbox" class="variant-checkbox" ' + (isChecked ? 'checked' : '') + ' ';
                    html += 'data-uuid="' + (variant.uuid || '') + '" ';
                    html += 'data-code="' + (variant.code || '') + '" ';
                    html += 'data-spec="' + (variant.specification || '') + '" ';
                    html += 'data-delivery="' + (variant.delivery_time || '') + '" ';
                    html += 'data-price="' + priceWithVat + '" ';
                    html += 'style="margin: 0; cursor: pointer; width: 16px; height: 16px;">';
                    html += '<span class="variant-checkbox-text" style="font-weight: 500;">' + (variant.code || '') + '</span>';
                    if (priceWithVat > 0) {
                        html += '<span class="variant-checkbox-price" style="font-size: 11px; color: #666;">' + priceWithVat.toLocaleString('vi-VN') + ' đ</span>';
                    }
                    html += '</label>';
                });
                
                $checkboxesContainer.html(html);
                
                // Bind events cho variant checkboxes
                $row.find('.variant-checkbox').on('change', function() {
                    HT.updateSelectedVariants($row);
                    HT.updateRowSubtotal($row);
                    HT.calculateOrderSummary();
                });
                
                // Initialize selected variants
                HT.updateSelectedVariants($row);
            },
            error: function(xhr, status, error) {
                console.error('Error loading variants:', error);
                $container.hide();
                $row.find('.product-variants-data').val('');
            }
        });
    };
    
    // ✅ Cập nhật danh sách variants được chọn
    HT.updateSelectedVariants = function($row) {
        var selectedVariants = [];
        var $container = $row.find('.product-variants-container');
        var $info = $row.find('.selected-variants-info');
        var $count = $row.find('.selected-variants-count');
        
        $row.find('.variant-checkbox:checked').each(function() {
            var $checkbox = $(this);
            selectedVariants.push({
                uuid: $checkbox.data('uuid'),
                code: $checkbox.data('code'),
                specification: $checkbox.data('spec'),
                delivery_time: $checkbox.data('delivery'),
                price: parseFloat($checkbox.data('price') || 0)
            });
        });
        
        // Update UI
        var count = selectedVariants.length;
        if (count > 0) {
            $count.text(count);
            $info.show();
        } else {
            $info.hide();
        }
        
        // Update active state
        $row.find('.variant-checkbox-label').each(function() {
            var $label = $(this);
            var $checkbox = $label.find('.variant-checkbox');
            if ($checkbox.is(':checked')) {
                $label.css({
                    'background': '#1e5ba8',
                    'color': '#fff',
                    'border-color': '#1e5ba8'
                });
                $label.find('.variant-checkbox-text, .variant-checkbox-price').css('color', '#fff');
            } else {
                $label.css({
                    'background': '#f5f5f5',
                    'color': '#333',
                    'border-color': '#d1d5db'
                });
                $label.find('.variant-checkbox-text').css('color', '#333');
                $label.find('.variant-checkbox-price').css('color', '#666');
            }
        });
        
        // Lưu vào hidden field
        $row.find('.product-variants-data').val(JSON.stringify(selectedVariants));
    };
    
    HT.initProductSelect = function($select) {
        $select.select2({
            placeholder: ocT('select2_product', '-- Chọn sản phẩm (tùy chọn) --'),
            ajax: {
                url: '/admin/ajax/product/search',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        q: params.term || '',
                        page: params.page || 1
                    };
                },
                processResults: function (data) {
                    var results = $.map(data.data || [], function (item) {
                        return {
                            id: item.id,
                            text: item.name,
                            product: item
                        };
                    });
                    
                    return {
                        results: results,
                        pagination: {
                            more: (data.current_page || 1) < (data.last_page || 1)
                        }
                    };
                },
                cache: true
            },
            minimumInputLength: 2,
            allowClear: true
        });
    };
    
    HT.bindProductEvents = function($row) {
        $row.find('.product-select').on('select2:select', function (e) {
            // Xử lý sản phẩm từ dropdown (tự động điền tên, giá và VAT rate)
            var product = e.params.data.product || {};
            var productId = product.id;
            $row.find('.product-name').val(product.name || '');
            $row.find('.product-price-input').val(product.price || 0); // Giá chưa VAT
            // ✅ Điền VAT rate từ sản phẩm
            if(product.vat_rate !== undefined && product.vat_rate !== null) {
                $row.find('.product-vat-rate').val(product.vat_rate);
            }
            // Tự động điền nhóm sản phẩm nếu sản phẩm có product_catalogue_id
            if(product.product_catalogue_id) {
                $row.find('.product-catalogue-select').val(product.product_catalogue_id).trigger('change');
            }
            var productType = (product.product_type || '').toLowerCase();
            var isOligo = productType === 'oli' || productType === 'oligo';
            var $qty = $row.find('.product-qty');
            $qty.prop('disabled', false).removeClass('input-disabled');
            HT.setRowProductType($row, productType);
            if(isOligo){
                $qty.val(1).prop('disabled', true).addClass('input-disabled');
            }
            
            // Xóa bảng chi tiết cũ nếu có (khi đổi sản phẩm)
            $row.next('tr.oligo-sequences-row').remove();
            $row.find('.add-detail-list-link').remove();
            
            // Chỉ Oligo/Primer: Bắt buộc bảng "Danh sách trình tự đã nhập"
            if (isOligo && typeof HT.buildEditableOligoTable === 'function') {
                var fmt = (typeof HT.detailTableFormatNumber === 'function') ? HT.detailTableFormatNumber : function(n) { return n != null && !isNaN(n) ? Number(n).toLocaleString('vi-VN') : ''; };
                var $seqRow = HT.buildEditableOligoTable([], fmt);
                $row.after($seqRow);
            }
            // Các nhóm khác (Thiết bị, Sinh phẩm, Dịch vụ...): Tùy chọn bảng "Danh sách đã nhập" khi kích hoạt
            else if (typeof HT.buildEditableGblockTable === 'function') {
                var $linkWrap = $('<div class="add-detail-list-link mt5"><label class="mb0"><input type="checkbox" class="toggle-detail-list"> ' + ocT('add_detail_list_checkbox', 'Thêm danh sách đã nhập (chi tiết từng dòng)') + '</label></div>');
                $row.find('.product-image-group').after($linkWrap);
                $linkWrap.on('change', '.toggle-detail-list', function() {
                    var checked = $(this).prop('checked');
                    if (checked) {
                        if (!$row.next('tr.oligo-sequences-row').length) {
                            var fmt = (typeof HT.detailTableFormatNumber === 'function') ? HT.detailTableFormatNumber : function(n) { return n != null && !isNaN(n) ? Number(n).toLocaleString('vi-VN') : ''; };
                            $row.after(HT.buildEditableGblockTable([], fmt));
                        }
                    } else {
                        $row.next('tr.oligo-sequences-row').remove();
                    }
                });
            }
            
            // ✅ Load variants nếu sản phẩm có variants
            if (productId) {
                HT.loadProductVariants($row, productId, product.vat_rate || 10);
            } else {
                // Ẩn variant container nếu không có productId
                $row.find('.product-variants-container').hide();
            }
            
            HT.updateRowSubtotal($row);
            HT.calculateOrderSummary();
        });
        
        // Cho phép xóa selection trong dropdown
        $row.find('.product-select').on('select2:clear', function() {
            $row.next('tr.oligo-sequences-row').remove();
            $row.find('.add-detail-list-link').remove();
            $row.find('.product-vat-rate').val('');
            $row.find('.product-variants-container').hide();
            $row.find('.product-variants-data').val('');
            HT.updateRowSubtotal($row);
            HT.calculateOrderSummary();
        });

        $row.find('.product-qty, .product-price-input, .product-vat-rate').on('input change', function() {
            HT.updateRowSubtotal($row);
            HT.calculateOrderSummary();
        });

        // Ảnh sản phẩm: nút mở file (luôn multiple), mỗi lần chọn = thêm vào danh sách, xóa từng ảnh
        (function() {
            var $fileInput = $row.find('.product-image-file');
            var $triggerBtn = $row.find('.product-image-trigger-btn');
            var $group = $row.find('.product-image-group');
            var $preview = $group.find('.product-image-preview');
            var maxSize = 5 * 1024 * 1024;
            var allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

            function setInputFilesFromArray(files) {
                var input = $fileInput[0];
                if (!input) return;
                var dt = new DataTransfer();
                for (var i = 0; i < files.length; i++) dt.items.add(files[i]);
                input.files = dt.files;
            }

            function renderPreview(files) {
                $preview.find('img').each(function() {
                    var src = $(this).attr('src');
                    if (src && src.indexOf('blob:') === 0) { try { URL.revokeObjectURL(src); } catch(e){} }
                });
                $preview.empty();
                var importedImages = $row.data('importedImages') || [];
                importedImages.forEach(function(img, imgIdx) {
                    var $wrap = $('<div class="product-image-preview-item product-imported-image" style="display:inline-block; position:relative; margin-right:6px; margin-bottom:6px; vertical-align:top;">');
                    $wrap.append($('<img>').attr('src', img.data_url).attr('alt', img.name || '').attr('data-imported', '1').css({ maxWidth: '120px', maxHeight: '80px', objectFit: 'contain', border: '1px solid #ddd', borderRadius: '4px', display: 'block' }));
                    var $delBtn = $('<button type="button" class="btn btn-xs btn-danger product-image-remove-one" title="' + ocT('remove_image_title', 'Xóa ảnh') + '" style="position:absolute; top:2px; right:2px; padding:2px 6px; line-height:1; border-radius:3px;">&times;</button>');
                    $delBtn.on('click', function(e) {
                        e.preventDefault();
                        var list = ($row.data('importedImages') || []).slice();
                        list.splice(imgIdx, 1);
                        $row.data('importedImages', list);
                        renderPreview($row.data('imageFiles') || []);
                    });
                    $wrap.append($delBtn);
                    $preview.append($wrap);
                });
                if (files && files.length > 0) {
                for (var i = 0; i < files.length; i++) {
                    (function(idx, file) {
                        var url = URL.createObjectURL(file);
                        var $wrap = $('<div class="product-image-preview-item" style="display:inline-block; position:relative; margin-right:6px; margin-bottom:6px; vertical-align:top;">');
                        var $img = $('<img>').attr('src', url).css({ maxWidth: '120px', maxHeight: '80px', objectFit: 'contain', border: '1px solid #ddd', borderRadius: '4px', display: 'block' });
                        var $btn = $('<button type="button" class="btn btn-xs btn-danger product-image-remove-one" title="' + ocT('remove_image_title', 'Xóa ảnh') + '" style="position:absolute; top:2px; right:2px; padding:2px 6px; line-height:1; border-radius:3px;">&times;</button>');
                        $btn.on('click', function(e) {
                            e.preventDefault();
                            URL.revokeObjectURL(url);
                            var list = ($row.data('imageFiles') || []).slice();
                            list.splice(idx, 1);
                            $row.data('imageFiles', list);
                            setInputFilesFromArray(list);
                            renderPreview(list);
                        });
                        $wrap.append($img).append($btn);
                        $preview.append($wrap);
                    })(i, files[i]);
                }
                }
            }

            $row.on('product-image-refresh-preview', function() {
                renderPreview($row.data('imageFiles') || []);
            });

            // Bấm nút → bật multiple rồi mở hộp thoại (tránh trình duyệt mặc định chọn 1)
            $triggerBtn.on('click', function() {
                $fileInput.prop('multiple', true);
                $fileInput[0].click();
            });

            // Mỗi lần chọn file = thêm vào danh sách hiện có (không thay thế)
            $fileInput.on('change', function() {
                var newFiles = this.files;
                $group.find('.image-error-message').remove();
                if (!newFiles || newFiles.length === 0) return;
                var currentList = ($row.data('imageFiles') || []).slice();
                var toAdd = [];
                for (var i = 0; i < newFiles.length; i++) {
                    var file = newFiles[i];
                    if (!file.type || !allowedTypes.includes(file.type)) {
                        $group.append($('<div class="image-error-message text-danger" style="font-size: 12px; margin-top: 5px;"><i class="fa fa-exclamation-circle"></i> File "' + (file.name || '') + '" phải là ảnh (JPEG, PNG, GIF, WebP).</div>'));
                        setInputFilesFromArray(currentList);
                        $fileInput.val('');
                        return;
                    }
                    if (file.size > maxSize) {
                        $group.append($('<div class="image-error-message text-danger" style="font-size: 12px; margin-top: 5px;"><i class="fa fa-exclamation-circle"></i> Ảnh "' + (file.name || '') + '" vượt quá 5MB.</div>'));
                        setInputFilesFromArray(currentList);
                        $fileInput.val('');
                        return;
                    }
                    toAdd.push(file);
                }
                var combined = currentList.concat(toAdd);
                $row.data('imageFiles', combined);
                setInputFilesFromArray(combined);
                renderPreview(combined);
            });
        })();

        $row.find('.remove-product-btn').on('click', function() {
            var $next = $row.next('tr.oligo-sequences-row');
            if ($next.length) $next.remove();
            $row.find('.add-detail-list-link').remove();
            $row.remove();
            HT.updateRowNumbers();
            HT.calculateOrderSummary();
        });
    };

    HT.updateRowSubtotal = function($row) {
        var qty = parseInt($row.find('.product-qty').val(), 10) || 0;
        var price = parseFloat($row.find('.product-price-input').val()) || 0; // Giá chưa VAT
        var vatRate = parseFloat($row.find('.product-vat-rate').val()) || 0; // VAT rate (%)
        
        // Tính giá có VAT
        var priceWithVat = price * (1 + vatRate / 100);
        // Thành tiền = giá có VAT * số lượng
        var subtotal = qty * priceWithVat;
        
        // Tính VAT amount cho dòng này
        var vatAmount = qty * price * (vatRate / 100);
        
        $row.find('.product-subtotal').text(HT.formatCurrency(subtotal));
        $row.find('.product-vat-amount').text('VAT: ' + HT.formatCurrency(vatAmount));
    };

    HT.calculateOrderSummary = function() {
        var subtotalBeforeVat = 0; // Tổng giá trị sản phẩm trước VAT
        var subtotal = 0; // Tổng thành tiền (đã bao VAT) - để hiển thị
        var products = []; // Lưu thông tin từng sản phẩm để tính lại VAT sau giảm giá
        
        $('.product-row').each(function() {
            var $row = $(this);
            var qty = parseInt($row.find('.product-qty').val(), 10) || 0;
            var price = parseFloat($row.find('.product-price-input').val()) || 0; // Giá chưa VAT
            var vatRate = parseFloat($row.find('.product-vat-rate').val()) || 0; // VAT rate (%)
            
            // Tính tổng giá trị sản phẩm trước VAT
            var productSubtotalBeforeVat = qty * price;
            subtotalBeforeVat += productSubtotalBeforeVat;
            
            // Tính giá có VAT (để hiển thị)
            var priceWithVat = price * (1 + vatRate / 100);
            // Thành tiền = giá có VAT * số lượng
            var productSubtotal = qty * priceWithVat;
            subtotal += productSubtotal;
            
            // Lưu thông tin sản phẩm để tính lại sau giảm giá
            products.push({
                qty: qty,
                price: price,
                vatRate: vatRate,
                subtotalBeforeVat: productSubtotalBeforeVat
            });
        });

        // ✅ Tính giảm giá theo phần trăm từ Tổng giá trị sản phẩm (trước VAT)
        var discountPercentInput = $('#manual-discount-percent');
        var discountPercent = parseFloat(discountPercentInput.val()) || 0;
        if(discountPercent < 0) discountPercent = 0;
        if(discountPercent > 100) discountPercent = 100;
        
        // ✅ Tính số tiền giảm từ Tổng giá trị sản phẩm (trước VAT)
        var discount = subtotalBeforeVat * (discountPercent / 100);
        discount = Math.round(discount);
        
        // Lưu số tiền giảm vào hidden field để gửi về backend
        $('#manual-discount').val(discount);
        
        // Hiển thị số tiền giảm
        $('#discount-amount-display').text(ocT('discount_prefix', 'Số tiền giảm:') + ' ' + HT.formatCurrency(discount));

        var deliveryType = $('select[name="delivery_type"]').val() || 'standard';
        
        // ✅ Áp dụng giảm giá vào Tổng giá trị sản phẩm (trước VAT)
        var subtotalAfterDiscount = Math.max(subtotalBeforeVat - discount, 0);
        
        // ✅ Tính lại VAT từ giá trị sau giảm giá cho từng sản phẩm
        // Phân bổ giảm giá cho từng sản phẩm theo tỷ lệ
        var totalVatAfterDiscount = 0;
        if (subtotalBeforeVat > 0) {
            products.forEach(function(product) {
                // Tỷ lệ của sản phẩm này trong tổng giá trị
                var productRatio = product.subtotalBeforeVat / subtotalBeforeVat;
                // Giá trị sau giảm giá của sản phẩm này
                var productValueAfterDiscount = product.subtotalBeforeVat - (discount * productRatio);
                // Tính VAT từ giá trị sau giảm giá
                var productVatAfterDiscount = productValueAfterDiscount * (product.vatRate / 100);
                totalVatAfterDiscount += productVatAfterDiscount;
            });
        }
        
        // Tổng sau giảm giá và VAT
        var cartTotalAfterDiscount = subtotalAfterDiscount + totalVatAfterDiscount;
        
        var shipping = HT.calculateShippingFee(deliveryType, cartTotalAfterDiscount, 0);
        
        // ✅ Tổng thanh toán = cartTotal (sau giảm giá, đã bao gồm VAT) + Phí giao hàng
        var total = Math.max(cartTotalAfterDiscount + shipping, 0);

        // ✅ "Tổng giá trị sản phẩm" = tổng tiền hàng / tổng cộng trước VAT
        $('#summary-subtotal').text(HT.formatCurrency(subtotalBeforeVat));
        $('#cart-subtotal-field').val(subtotalBeforeVat);
        
        // ✅ Giá sản phẩm đã bao gồm VAT, ẩn dòng VAT
        var $vatRow = $('#summary-vat-row');
        $vatRow.hide();
        
        // Không tự động điền vào input, để người dùng tự nhập hoặc để trống
        // Giá trị shipping được tính để hiển thị trong summary, nhưng không điền vào input
        $('#summary-total').text(HT.formatCurrency(total));
        $('#cart-total-field').val(cartTotalAfterDiscount); // Lưu cartTotal sau giảm giá
        $('#shipping-field').val(shipping);
    };

    /** Đồng bộ đơn giá dòng sản phẩm từ tổng bảng G-Block / Oligo (đơn giá chưa VAT) — khớp tổng thành tiền với chi tiết */
    HT.syncDetailSumToMainRow = function($detailRow, skipOrderSummary) {
        if (!$detailRow || !$detailRow.length) return;
        var $productRow = $detailRow.prev('tr.product-row');
        if (!$productRow.length) return;
        var $container = $detailRow.find('.detail-editable-container');
        if (!$container.length) return;
        var sumPreVat = 0;
        $container.find('tbody tr.detail-data-row').each(function() {
            var $r = $(this);
            var dg = parseFloat($r.find('.inp-don_gia').val()) || 0;
            var sl = parseInt($r.find('.inp-sl').val(), 10) || 1;
            sumPreVat += dg * sl;
        });
        if (sumPreVat <= 0) return;
        var qty = Math.max(1, parseInt($productRow.find('.product-qty').val(), 10) || 1);
        var unitPreVat = sumPreVat / qty;
        $productRow.find('.product-price-input').val(Math.round(unitPreVat * 100) / 100);
        HT.updateRowSubtotal($productRow);
        if (!skipOrderSummary) HT.calculateOrderSummary();
    };

    HT.calculateShippingFee = function(deliveryType, subtotalAfterDiscount, discount) {
        // ✅ Kiểm tra nếu có nhập phí vận chuyển thủ công
        var customShippingInput = $('#custom-shipping');
        var customShippingValue = customShippingInput.val();
        
        // Nếu input có giá trị (kể cả 0 hoặc empty string), sử dụng giá trị đó
        if(customShippingValue !== null && customShippingValue !== undefined && customShippingValue !== '') {
            var customShipping = parseFloat(customShippingValue);
            // Nếu là số hợp lệ (kể cả 0), sử dụng giá trị đó
            if(!isNaN(customShipping)) {
                return Math.max(customShipping, 0);
            }
        }
        
        // ✅ Mặc định trả về 0 nếu không có giá trị thủ công
        return 0;
    };
    
    HT.formatCurrency = function(amount) {
        return new Intl.NumberFormat('vi-VN', {
            style: 'currency',
            currency: 'VND'
        }).format(amount);
    };
    
    HT.setupFormSubmit = function() {
        $('#orderCreateForm').on('submit', function(e) {
            var $detailRows = $('tr.oligo-sequences-row');
            $detailRows.each(function(idx) {
                HT.syncDetailSumToMainRow($(this), idx < $detailRows.length - 1);
            });
            // Đồng bộ số tiền giảm giá từ % trước khi gửi (tránh promotion[discount] = 0 khi user chỉ nhập %)
            if (typeof HT.calculateOrderSummary === 'function') {
                HT.calculateOrderSummary();
            }
            
            // Validation: Phone format regex (Vietnamese phone: 0 + 9-10 digits, only numbers)
            var phoneRegex = /^0[0-9]{9,10}$/;
            var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            // Validation: Phải có ít nhất một sản phẩm
            if($('.product-row').length === 0) {
                e.preventDefault();
                alert(ocT('alert_need_product'));
                return false;
            }
            
            // Validation: Kiểm tra các trường bắt buộc của form
            var fullname = $('input[name="fullname"]').val();
            var phone = $('input[name="phone"]').val();
            var email = $('input[name="email"]').val();
            var address = $('input[name="address"]').val();
            var provinceId = $('select[name="province_id"]').val();
            
            if(!fullname || fullname.trim() === '') {
                e.preventDefault();
                alert(ocT('alert_fullname'));
                return false;
            }
            
            if(!phone || phone.trim() === '') {
                e.preventDefault();
                alert(ocT('alert_phone'));
                return false;
            }
            
            // Validation: Phone format
            if(!phoneRegex.test(phone.replace(/\s/g, ''))) {
                e.preventDefault();
                alert(ocT('alert_phone_format'));
                return false;
            }
            
            if(!email || email.trim() === '') {
                e.preventDefault();
                alert(ocT('alert_email'));
                return false;
            }
            
            // Validation: Email format
            if(!emailRegex.test(email)) {
                e.preventDefault();
                alert(ocT('alert_email_invalid'));
                return false;
            }
            
            if(!address || address.trim() === '') {
                e.preventDefault();
                alert(ocT('alert_address'));
                return false;
            }
            
            if(!provinceId) {
                e.preventDefault();
                alert(ocT('alert_province'));
                return false;
            }
            
            // Validation: Kiểm tra địa chỉ giao hàng khác (nếu có)
            if($('#different_shipping_address').is(':checked')) {
                var shippingFullname = $('input[name="shipping_fullname"]').val();
                var shippingPhone = $('input[name="shipping_phone"]').val();
                var shippingEmail = $('input[name="shipping_email"]').val();
                var shippingAddress = $('input[name="shipping_address"]').val();
                var shippingProvinceId = $('select[name="shipping_province_id"]').val();
                
                if(!shippingFullname || shippingFullname.trim() === '') {
                    e.preventDefault();
                    alert(ocT('alert_shipping_fullname'));
                    return false;
                }
                
                if(!shippingPhone || shippingPhone.trim() === '') {
                    e.preventDefault();
                    alert(ocT('alert_shipping_phone'));
                    return false;
                }
                
                if(!phoneRegex.test(shippingPhone.replace(/\s/g, ''))) {
                    e.preventDefault();
                    alert(ocT('alert_shipping_phone_format'));
                    return false;
                }
                
                if(!shippingEmail || shippingEmail.trim() === '') {
                    e.preventDefault();
                    alert(ocT('alert_shipping_email'));
                    return false;
                }
                
                if(!emailRegex.test(shippingEmail)) {
                    e.preventDefault();
                    alert(ocT('alert_shipping_email_invalid'));
                    return false;
                }
                
                if(!shippingAddress || shippingAddress.trim() === '') {
                    e.preventDefault();
                    alert(ocT('alert_shipping_address'));
                    return false;
                }
                
                if(!shippingProvinceId) {
                    e.preventDefault();
                    alert(ocT('alert_shipping_province'));
                    return false;
                }
            }
            
            // Validation: Kiểm tra custom shipping (nếu có)
            var customShipping = parseFloat($('#custom-shipping').val());
            if(!isNaN(customShipping) && customShipping < 0) {
                e.preventDefault();
                alert(ocT('alert_shipping_negative'));
                return false;
            }
            
            if(!isNaN(customShipping) && customShipping > 10000000) {
                e.preventDefault();
                alert(ocT('alert_shipping_max'));
                return false;
            }
            
            // Validation: Kiểm tra discount percent (nếu có)
            var discountPercent = parseFloat($('#manual-discount-percent').val());
            if(!isNaN(discountPercent) && (discountPercent < 0 || discountPercent > 100)) {
                e.preventDefault();
                alert(ocT('alert_discount_range'));
                return false;
            }

            var isValid = true;
            var missingMessage = '';
            var $hiddenWrapper = $('#product-hidden-inputs').empty();

            // Đồng bộ dữ liệu từ bảng chi tiết (oligo/gblock) trước khi submit
            $('tr.oligo-sequences-row').each(function() {
                var $detailRow = $(this);
                var $container = $detailRow.find('.detail-editable-container');
                if ($container.length) {
                    var type = $container.data('type');
                    var arr = [];
                    var hasModifier = $container.attr('data-has-modifier') === '1';
                    $container.find('tbody tr.detail-data-row').each(function() {
                        var $r = $(this);
                        if (type === 'oligo') {
                            var dg = parseFloat($r.find('.inp-don_gia').val()) || 0;
                            var sl = parseInt($r.find('.inp-sl').val(), 10) || 1;
                            var row = { stt: $r.find('.inp-stt').val(), ten: $r.find('.inp-ten').val(), sequence: $r.find('.inp-sequence').val(), od: $r.find('.inp-od').val(), wet_dry: $r.find('.inp-wet_dry').val(), dvt: $r.find('.inp-dvt').val(), don_gia: dg, sl: sl, thanh_tien: dg * sl };
                            if (hasModifier) { row.modifier = $r.find('.inp-modifier').val(); } else { row.normalization = $r.find('.inp-normalization').val(); }
                            arr.push(row);
                        } else {
                            var dg = parseFloat($r.find('.inp-don_gia').val()) || 0;
                            var sl = parseInt($r.find('.inp-sl').val(), 10) || 1;
                            arr.push({ stt: $r.find('.inp-stt').val(), ten: $r.find('.inp-ten').val(), mo_ta: $r.find('.inp-mo_ta').val(), chieu_dai: $r.find('.inp-chieu_dai').val(), khoi_luong: $r.find('.inp-khoi_luong').val(), dvt: $r.find('.inp-dvt').val(), don_gia: dg, sl: sl, thanh_tien: dg * sl });
                        }
                    });
                    // Chỉ ghi đè detail-option-json khi đang ở chế độ sửa (có detail-data-row). Khi ở chế độ xem, dữ liệu đã có trong hidden.
                    if (arr.length > 0) {
                        var opt = type === 'oligo' ? { product_type: 'oli', oligo_sequences: arr } : { product_type: 'ser', gblock_items: arr };
                        $container.find('.detail-option-json').val(JSON.stringify(opt));
                    }
                }
            });

            $('.product-row').each(function(index) {
                var $row = $(this);
                var productId = $row.find('.product-select').val() || '';
                var productName = $.trim($row.find('.product-name').val());
                var qty = parseInt($row.find('.product-qty').val(), 10);
                var price = parseFloat($row.find('.product-price-input').val());
                var productType = ($row.find('.product-type-field').val() || '').toLowerCase();
                var isOligo = productType === 'oli' || productType === 'oligo';
                var poCode = $.trim($row.find('.product-po-code').val()) || '';
                
                // Nếu không chọn sản phẩm từ dropdown nhưng có nhập tên, coi là sản phẩm tự do
                var isFreeProduct = (productId === 'free' || productId === '') && productName;

                // Validation: tên sản phẩm
                if(!productName || productName.trim() === '') {
                    isValid = false;
                    missingMessage = ocT('product_name_line').replace(':line', String(index + 1));
                    return false;
                }
                
                // Validation: giá sản phẩm
                if(!price || price < 0 || isNaN(price)) {
                    isValid = false;
                    missingMessage = ocT('product_price_invalid').replace(':name', productName);
                    return false;
                }
                
                // Validation: số lượng
                if(!qty || qty < 1 || qty > 999 || !Number.isInteger(qty)) {
                    isValid = false;
                    missingMessage = ocT('product_qty_invalid').replace(':name', productName);
                    return false;
                }
                
                // Validation: tên sản phẩm không quá 255 ký tự
                if(productName.length > 255) {
                    isValid = false;
                    missingMessage = ocT('product_name_too_long').replace(':name', productName);
                    return false;
                }
                
                // Validation: mã PO không quá 100 ký tự
                if(poCode && poCode.length > 100) {
                    isValid = false;
                    missingMessage = ocT('product_po_too_long').replace(':name', productName);
                    return false;
                }
                
                // ✅ Validation: bắt buộc chọn nhóm sản phẩm
                var productCatalogueId = $row.find('.product-catalogue-select').val();
                if(!productCatalogueId || productCatalogueId === '') {
                    isValid = false;
                    missingMessage = ocT('product_catalogue_required').replace(':name', productName);
                    return false;
                }
                
                // ✅ Validation: Oligo/Primer bắt buộc có ít nhất 1 trình tự trong Danh sách trình tự đã nhập
                var rowProductType = ($row.find('.product-type-field').val() || '').toLowerCase();
                var isOligoProduct = rowProductType === 'oli' || rowProductType === 'oligo';
                var $detailRow = $row.next('tr.oligo-sequences-row');
                var hasOligoTable = $detailRow.length && $detailRow.find('.detail-editable-container').data('type') === 'oligo';
                if (isOligoProduct) {
                    if (!hasOligoTable) {
                        isValid = false;
                        missingMessage = ocT('product_oligo_need_table').replace(':name', productName);
                        return false;
                    }
                    var optJson = $detailRow.find('.detail-option-json').val();
                    var oligoSeqs = [];
                    try {
                        if (optJson) { var o = JSON.parse(optJson); oligoSeqs = o.oligo_sequences || []; }
                    } catch (ex) {}
                    if (!oligoSeqs.length) {
                        isValid = false;
                        missingMessage = ocT('product_oligo_need_sequence').replace(':name', productName);
                        return false;
                    }
                }
                
                // Nếu là sản phẩm tự do (không chọn từ dropdown), gửi id = 0
                if(isFreeProduct || !productId) {
                    productId = 0;
                }

                var productCatalogueId = $row.find('.product-catalogue-select').val() || '';
                
                var vatRate = parseFloat($row.find('.product-vat-rate').val()) || 0;
                
                $('<input>', { type: 'hidden', name: 'products[' + index + '][id]', value: productId }).appendTo($hiddenWrapper);
                $('<input>', { type: 'hidden', name: 'products[' + index + '][name]', value: productName }).appendTo($hiddenWrapper);
                $('<input>', { type: 'hidden', name: 'products[' + index + '][qty]', value: qty }).appendTo($hiddenWrapper);
                $('<input>', { type: 'hidden', name: 'products[' + index + '][price]', value: price }).appendTo($hiddenWrapper); // Giá chưa VAT
                $('<input>', { type: 'hidden', name: 'products[' + index + '][vat_rate]', value: vatRate }).appendTo($hiddenWrapper);
                $('<input>', { type: 'hidden', name: 'products[' + index + '][po_code]', value: poCode }).appendTo($hiddenWrapper);
                if(productCatalogueId) {
                    $('<input>', { type: 'hidden', name: 'products[' + index + '][product_catalogue_id]', value: productCatalogueId }).appendTo($hiddenWrapper);
                }
                var productDvt = ($row.find('.product-dvt').val() || '').trim();
                if (productDvt) {
                    $('<input>', { type: 'hidden', name: 'products[' + index + '][dvt]', value: productDvt }).appendTo($hiddenWrapper);
                }
                var productBrand = ($row.find('.product-brand').val() || '').trim();
                if (productBrand) {
                    $('<input>', { type: 'hidden', name: 'products[' + index + '][brand]', value: productBrand }).appendTo($hiddenWrapper);
                }
                var productMoTa = ($row.find('.product-mo-ta').val() || '').trim();
                if (productMoTa) {
                    $('<input>', { type: 'hidden', name: 'products[' + index + '][mo_ta]', value: productMoTa }).appendTo($hiddenWrapper);
                }
                if(isFreeProduct || productId === 0) {
                    $('<input>', { type: 'hidden', name: 'products[' + index + '][is_free]', value: '1' }).appendTo($hiddenWrapper);
                }

                // Option: oligo_sequences hoặc gblock_items từ bảng chi tiết đã nhập (import + sửa)
                var $detailRow = $row.next('tr.oligo-sequences-row');
                if ($detailRow.length) {
                    var optJson = $detailRow.find('.detail-option-json').val();
                    if (optJson) {
                        $('<input>', { type: 'hidden', name: 'products[' + index + '][option]', value: optJson }).appendTo($hiddenWrapper);
                    }
                }

                // Đặt name cho input ảnh (nhiều ảnh: [image][])
                var $imageFileInput = $row.find('.product-image-file');
                if ($imageFileInput.length && $imageFileInput[0].files && $imageFileInput[0].files.length > 0) {
                    $imageFileInput.attr('name', 'products[' + index + '][image][]');
                } else {
                    $imageFileInput.removeAttr('name');
                }
            });

            if(!isValid) {
                e.preventDefault();
                alert(missingMessage || ocT('alert_product_fill'));
                return false;
            }
            
            // Log thông tin để debug
            console.log('Form is valid, submitting...', {
                productsCount: $('.product-row').length,
                fullname: fullname,
                phone: phone,
                email: email
            });
            
            // Kiểm tra lại các file ảnh trước khi submit
            var filesToSubmit = [];
            $('.product-image-file').each(function(index) {
                var $fileInput = $(this);
                if ($fileInput[0].files && $fileInput[0].files.length > 0) {
                    var file = $fileInput[0].files[0];
                    var fileName = $fileInput.attr('name') || 'NO NAME ATTRIBUTE';
                    filesToSubmit.push({
                        index: index,
                        fileName: file.name,
                        fileSize: file.size,
                        fileType: file.type,
                        inputName: fileName
                    });
                    console.log('Image will be submitted:', {
                        inputName: fileName,
                        fileName: file.name,
                        fileSize: file.size,
                        fileType: file.type
                    });
                } else {
                    console.log('No file for product index:', index);
                }
            });
            
            console.log('Total files to submit:', filesToSubmit.length, filesToSubmit);
            
            // ✅ Lưu form data vào sessionStorage trước khi submit để restore nếu có lỗi
            HT.saveFormDataToStorage();
        });
        
        // Xử lý lỗi từ server response
        $(document).ajaxError(function(event, xhr, settings) {
            if (settings.url && settings.url.includes('order.store')) {
                console.error('AJAX Error:', xhr);
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    alert(ocT('error_prefix') + ' ' + xhr.responseJSON.message);
                } else if (xhr.responseText) {
                    try {
                        var response = JSON.parse(xhr.responseText);
                        if (response.message) {
                            alert(ocT('error_prefix') + ' ' + response.message);
                        }
                    } catch(e) {
                        console.error('Error parsing response:', e);
                    }
                }
            }
        });
    };
    
    HT.setupVATToggle = function() {
        var $checkbox = $('#vat_invoice');
        var $section = $('#vat-section');

        var toggleVat = function(isChecked){
            if(isChecked){
                $section.removeClass('is-hidden');
            } else {
                $section.addClass('is-hidden');
            }
        };

        toggleVat($checkbox.is(':checked'));

        $checkbox.on('change', function() {
            toggleVat($(this).is(':checked'));
        });
    };
    
    // ✅ Lưu form data vào sessionStorage
    HT.saveFormDataToStorage = function() {
        try {
            var formData = {
                timestamp: Date.now(),
                customer: {
                    fullname: $('input[name="fullname"]').val(),
                    phone: $('input[name="phone"]').val(),
                    email: $('input[name="email"]').val(),
                    company: $('input[name="company"]').val(),
                    address: $('input[name="address"]').val(),
                    province_id: $('select[name="province_id"]').val(),
                    ward_id: $('select[name="ward_id"]').val()
                },
                shipping: {
                    different_shipping_address: $('#different_shipping_address').is(':checked'),
                    shipping_fullname: $('input[name="shipping_fullname"]').val(),
                    shipping_phone: $('input[name="shipping_phone"]').val(),
                    shipping_email: $('input[name="shipping_email"]').val(),
                    shipping_company: $('input[name="shipping_company"]').val(),
                    shipping_address: $('input[name="shipping_address"]').val(),
                    shipping_province_id: $('select[name="shipping_province_id"]').val(),
                    shipping_ward_id: $('select[name="shipping_ward_id"]').val()
                },
                order: {
                    method: $('select[name="method"]').val(),
                    delivery_type: $('select[name="delivery_type"]').val(),
                    custom_shipping: $('input[name="custom_shipping"]').val(),
                    manual_discount_percent: $('#manual-discount-percent').val(),
                    vat_invoice: $('#vat_invoice').is(':checked'),
                    tax_company_name: $('input[name="tax_company_name"]').val(),
                    tax_code: $('input[name="tax_code"]').val(),
                    tax_address: $('textarea[name="tax_address"]').val(),
                    description: $('textarea[name="description"]').val()
                },
                products: []
            };
            
            // Lưu thông tin sản phẩm (không lưu file vì không thể serialize)
            $('.product-row').each(function(index) {
                var $row = $(this);
                
                // ✅ Lấy selected_variants từ hidden field
                var variantsData = $row.find('.product-variants-data').val();
                var selectedVariants = [];
                if (variantsData) {
                    try {
                        selectedVariants = JSON.parse(variantsData);
                    } catch(e) {
                        console.error('Error parsing variants data:', e);
                    }
                }
                
                var productData = {
                    id: $row.find('.product-select').val() || '',
                    name: $row.find('.product-name').val(),
                    mo_ta: $row.find('.product-mo-ta').val() || '',
                    qty: $row.find('.product-qty').val(),
                    price: $row.find('.product-price-input').val(),
                    vat_rate: $row.find('.product-vat-rate').val(),
                    po_code: $row.find('.product-po-code').val(),
                    product_catalogue_id: $row.find('.product-catalogue-select').val(),
                    has_image: $row.find('.product-image-file')[0].files && $row.find('.product-image-file')[0].files.length > 0,
                    image_file_name: (function() {
                        var fl = $row.find('.product-image-file')[0].files;
                        if (!fl || fl.length === 0) return null;
                        return fl.length === 1 ? fl[0].name : (fl.length + ' ảnh');
                    })(),
                    // ✅ Thêm selected_variants nếu có
                    selected_variants: selectedVariants.length > 0 ? selectedVariants : null
                };
                formData.products.push(productData);
            });
            
            sessionStorage.setItem('orderCreateFormData', JSON.stringify(formData));
        } catch(e) {
            console.error('Error saving form data:', e);
        }
    };
    
    // ✅ Khôi phục form data từ sessionStorage
    HT.restoreFormDataFromStorage = function() {
        try {
            var savedData = sessionStorage.getItem('orderCreateFormData');
            if (!savedData) return false;
            
            var formData = JSON.parse(savedData);
            
            // Chỉ restore nếu data không quá cũ (24 giờ)
            var maxAge = 24 * 60 * 60 * 1000; // 24 hours
            if (Date.now() - formData.timestamp > maxAge) {
                sessionStorage.removeItem('orderCreateFormData');
                return false;
            }
            
            // Restore customer info
            if (formData.customer) {
                $('input[name="fullname"]').val(formData.customer.fullname || '');
                $('input[name="phone"]').val(formData.customer.phone || '');
                $('input[name="email"]').val(formData.customer.email || '');
                $('input[name="company"]').val(formData.customer.company || '');
                $('input[name="address"]').val(formData.customer.address || '');
                if (formData.customer.province_id) {
                    $('select[name="province_id"]').val(formData.customer.province_id).trigger('change');
                }
                if (formData.customer.ward_id) {
                    setTimeout(function() {
                        $('select[name="ward_id"]').val(formData.customer.ward_id).trigger('change');
                    }, 500);
                }
            }
            
            // Restore shipping info
            if (formData.shipping) {
                if (formData.shipping.different_shipping_address) {
                    $('#different_shipping_address').prop('checked', true).trigger('change');
                }
                $('input[name="shipping_fullname"]').val(formData.shipping.shipping_fullname || '');
                $('input[name="shipping_phone"]').val(formData.shipping.shipping_phone || '');
                $('input[name="shipping_email"]').val(formData.shipping.shipping_email || '');
                $('input[name="shipping_company"]').val(formData.shipping.shipping_company || '');
                $('input[name="shipping_address"]').val(formData.shipping.shipping_address || '');
                if (formData.shipping.shipping_province_id) {
                    $('select[name="shipping_province_id"]').val(formData.shipping.shipping_province_id).trigger('change');
                }
                if (formData.shipping.shipping_ward_id) {
                    setTimeout(function() {
                        $('select[name="shipping_ward_id"]').val(formData.shipping.shipping_ward_id).trigger('change');
                    }, 500);
                }
            }
            
            // Restore order info
            if (formData.order) {
                if (formData.order.method) $('select[name="method"]').val(formData.order.method).trigger('change');
                if (formData.order.delivery_type) $('select[name="delivery_type"]').val(formData.order.delivery_type).trigger('change');
                if (formData.order.custom_shipping) $('input[name="custom_shipping"]').val(formData.order.custom_shipping);
                if (formData.order.manual_discount_percent) $('#manual-discount-percent').val(formData.order.manual_discount_percent);
                if (formData.order.vat_invoice) $('#vat_invoice').prop('checked', true).trigger('change');
                if (formData.order.tax_company_name) $('input[name="tax_company_name"]').val(formData.order.tax_company_name);
                if (formData.order.tax_code) $('input[name="tax_code"]').val(formData.order.tax_code);
                if (formData.order.tax_address) $('textarea[name="tax_address"]').val(formData.order.tax_address);
                if (formData.order.description) $('textarea[name="description"]').val(formData.order.description);
            }
            
            // Restore products
            if (formData.products && formData.products.length > 0) {
                // Xóa các product row hiện tại (trừ template)
                $('.product-row').remove();
                
                formData.products.forEach(function(productData) {
                    // Sử dụng HT.addProductRow để tạo row đúng cách
                    var defaults = {
                        name: productData.name || '',
                        mo_ta: productData.mo_ta || '',
                        qty: productData.qty || 1,
                        price: productData.price || 0,
                        vat_rate: productData.vat_rate || '',
                        po_code: productData.po_code || '',
                        product_catalogue_id: productData.product_catalogue_id || '',
                        product_id: productData.product_id || ''
                    };
                    
                    HT.addProductRow(defaults);
                    
                    // Lấy row vừa tạo (row cuối cùng)
                    var $row = $('#product-table-body .product-row').last();
                    
                    if (productData.product_id && productData.product_id !== '0' && productData.product_id !== '') {
                        // Nếu có product_id hợp lệ, select sản phẩm
                        $row.find('.product-select').val(productData.product_id).trigger('change');
                    }
                    
                    // VAT rate đã được set trong defaults, chỉ cần trigger update
                    $row.find('.product-vat-rate').trigger('input');
                    
                    // Hiển thị thông báo nếu có ảnh (user cần chọn lại)
                    if (productData.has_image && productData.image_file_name) {
                        var noticeMsg = $('<div class="image-restore-notice text-warning" style="font-size: 12px; margin-top: 5px;"><i class="fa fa-info-circle"></i> ' + ocT('restore_pick_images', 'Vui lòng chọn lại ảnh:') + ' ' + productData.image_file_name + '</div>');
                        $row.find('.product-image-group').append(noticeMsg);
                    }
                });
            }
            
            // Xóa saved data sau khi restore
            sessionStorage.removeItem('orderCreateFormData');
            
            return true;
        } catch(e) {
            console.error('Error restoring form data:', e);
            sessionStorage.removeItem('orderCreateFormData');
            return false;
        }
    };

    /**
     * Nạp form tạo đơn từ payload báo giá đã lưu (session).
     */
    HT.applyQuotePrefill = function(payload, done) {
        if (!payload || typeof payload !== 'object') {
            if (done) {
                done();
            }
            return;
        }
        try {
            if (payload.customer_id) {
                var cid = String(payload.customer_id);
                var $cs = $('#customer_search');
                if ($cs.length) {
                    var optC = new Option('ID ' + cid, cid, true, true);
                    $cs.append(optC).trigger('change');
                }
            }
            $('input[name="fullname"]').val(payload.fullname || '');
            $('input[name="phone"]').val(payload.phone || '');
            $('input[name="email"]').val(payload.email || '');
            $('input[name="company"]').val(payload.company || '');
            $('input[name="address"]').val(payload.address || '');
            if (payload.customer_type) {
                $('#customer_type').val(payload.customer_type);
            }
            var ds = payload.different_shipping_address;
            if (ds === 1 || ds === '1' || ds === true || ds === 'true' || ds === 'on') {
                $('#different_shipping_address').prop('checked', true).trigger('change');
            } else {
                $('#different_shipping_address').prop('checked', false).trigger('change');
            }
            $('input[name="shipping_fullname"]').val(payload.shipping_fullname || '');
            $('input[name="shipping_phone"]').val(payload.shipping_phone || '');
            $('input[name="shipping_email"]').val(payload.shipping_email || '');
            $('input[name="shipping_company"]').val(payload.shipping_company || '');
            $('input[name="shipping_address"]').val(payload.shipping_address || '');
            if (payload.method) {
                $('select[name="method"]').val(payload.method).trigger('change');
            }
            if (payload.delivery_type) {
                $('select[name="delivery_type"]').val(payload.delivery_type).trigger('change');
            }
            if (payload.custom_shipping !== undefined && payload.custom_shipping !== null && payload.custom_shipping !== '') {
                $('input[name="custom_shipping"]').val(payload.custom_shipping);
            }
            if (payload.promotion) {
                if (payload.promotion.discount_percent !== undefined && payload.promotion.discount_percent !== null) {
                    $('#manual-discount-percent').val(payload.promotion.discount_percent);
                }
                if (payload.promotion.discount !== undefined && payload.promotion.discount !== null) {
                    $('#manual-discount').val(payload.promotion.discount);
                }
            }
            var vi = payload.vat_invoice;
            if (vi === 1 || vi === '1' || vi === true) {
                $('#vat_invoice').prop('checked', true).trigger('change');
            }
            $('input[name="tax_company_name"]').val(payload.tax_company_name || '');
            $('input[name="tax_code"]').val(payload.tax_code || '');
            $('textarea[name="tax_address"]').val(payload.tax_address || '');
            $('textarea[name="description"]').val(payload.description || '');
            if (payload.accumulated_fund_amount !== undefined && payload.accumulated_fund_amount !== null && payload.accumulated_fund_amount !== '') {
                $('input[name="accumulated_fund_amount"]').val(payload.accumulated_fund_amount);
            }
            HT.setLocation($('select[name="province_id"]'), $('select[name="ward_id"]'), payload.province_id || '', payload.ward_id || '');
            if (ds === 1 || ds === '1' || ds === true) {
                HT.setLocation($('select[name="shipping_province_id"]'), $('select[name="shipping_ward_id"]'), payload.shipping_province_id || '', payload.shipping_ward_id || '');
            }
            $('.product-row').remove();
            $('tr.oligo-sequences-row').remove();
            var products = payload.products || [];
            var fmt = HT.detailTableFormatNumber || function(n) {
                return n != null && !isNaN(n) ? Number(n).toLocaleString('vi-VN') : '';
            };
            function processProductAt(index) {
                if (index >= products.length) {
                    HT.calculateOrderSummary();
                    if (done) {
                        done();
                    }
                    return;
                }
                var p = products[index];
                var defaults = {
                    name: p.name || '',
                    qty: p.qty || 1,
                    price: p.price,
                    vat_rate: p.vat_rate,
                    po_code: p.po_code,
                    product_catalogue_id: p.product_catalogue_id,
                    product_type: p.product_type,
                    mo_ta: p.mo_ta,
                    dvt: p.dvt,
                    brand: p.brand
                };
                HT.addProductRow(defaults);
                var $row = $('#product-table-body .product-row').last();
                var pid = p.id;
                if (pid !== undefined && pid !== null && String(pid) !== '' && String(pid) !== '0') {
                    var $sel = $row.find('.product-select');
                    var txt = p.name || ('#' + pid);
                    var newOpt = new Option(txt, pid, true, true);
                    $sel.append(newOpt).trigger('change');
                }
                setTimeout(function() {
                    var optRaw = p.option;
                    if (typeof optRaw === 'string' && optRaw) {
                        try {
                            optRaw = JSON.parse(optRaw);
                        } catch (e) {
                            optRaw = null;
                        }
                    }
                    var $detail = $row.next('tr.oligo-sequences-row');
                    if (optRaw && optRaw.oligo_sequences && Array.isArray(optRaw.oligo_sequences) && typeof HT.buildEditableOligoTable === 'function') {
                        $detail.remove();
                        var $newDet = HT.buildEditableOligoTable(optRaw.oligo_sequences, fmt, p.name || '');
                        $row.after($newDet);
                    } else if (optRaw && optRaw.gblock_items && Array.isArray(optRaw.gblock_items) && typeof HT.buildEditableGblockTable === 'function') {
                        $detail.remove();
                        var $gb = HT.buildEditableGblockTable(optRaw.gblock_items, fmt);
                        $row.after($gb);
                    } else if (optRaw && typeof optRaw === 'object') {
                        var $d2 = $row.next('tr.oligo-sequences-row');
                        if ($d2.length) {
                            $d2.find('.detail-option-json').val(JSON.stringify(optRaw));
                        }
                    }
                    if (p.selected_variants_json) {
                        try {
                            var sv = typeof p.selected_variants_json === 'string' ? p.selected_variants_json : JSON.stringify(p.selected_variants_json);
                            $row.find('.product-variants-data').val(sv);
                        } catch (e) {}
                    }
                    if (p.imported_image_urls && p.imported_image_urls.length) {
                        var imgs = [];
                        for (var ii = 0; ii < p.imported_image_urls.length; ii++) {
                            imgs.push({ data_url: p.imported_image_urls[ii] });
                        }
                        $row.data('importedImages', imgs);
                    }
                    HT.updateRowSubtotal($row);
                    HT.calculateOrderSummary();
                    setTimeout(function() {
                        processProductAt(index + 1);
                    }, 200);
                }, 500);
            }
            if (products.length === 0) {
                HT.addProductRow();
                HT.calculateOrderSummary();
                if (done) {
                    done();
                }
            } else {
                processProductAt(0);
            }
        } catch (err) {
            console.error('applyQuotePrefill', err);
            HT.addProductRow();
            if (done) {
                done();
            }
        }
    };
    
    HT.setupShippingToggle = function() {
        var $checkbox = $('#different_shipping_address');
        var $section = $('#shipping-info-section');

        var toggleFields = function(isChecked){
            if(isChecked){
                $section.removeClass('is-hidden');
            } else {
                $section.addClass('is-hidden');
            }

            $section.find('[data-shipping-required="true"]').each(function(){
                if(isChecked){
                    $(this).attr('required', 'required');
                }else{
                    $(this).removeAttr('required');
                }
            });
        };

        toggleFields($checkbox.is(':checked'));

        $checkbox.on('change', function(){
            toggleFields($(this).is(':checked'));
        });
    };

    $(document).ready(function() {
        HT.setupSelect2();
        HT.setupVATToggle();
        HT.setupFormSubmit();
        HT.setupShippingToggle();

        $('#add-product-btn').on('click', function() {
            HT.addProductRow();
        });

        $('#manual-discount-percent').on('input', HT.calculateOrderSummary);
        $(document).on('input change', 'tr.oligo-sequences-row .inp-don_gia, tr.oligo-sequences-row .inp-sl', function() {
            var $dr = $(this).closest('tr.oligo-sequences-row');
            HT.syncDetailSumToMainRow($dr);
        });
        $('select[name="delivery_type"]').on('change', function() {
            // Khi thay đổi hình thức giao hàng, chỉ tự động điền nếu input đang trống
            var customShippingInput = $('#custom-shipping');
            var currentValue = parseFloat(customShippingInput.val());
            if (currentValue === null || isNaN(currentValue) || currentValue === 0) {
                customShippingInput.val('');
            }
            HT.calculateOrderSummary();
        });
        
        // Event listener cho ô nhập phí vận chuyển thủ công
        $(document).on('input change', '#custom-shipping', function() {
            HT.calculateOrderSummary();
        });

        var hasPrefill = typeof window.orderCreatePrefill !== 'undefined' && window.orderCreatePrefill && typeof window.orderCreatePrefill === 'object';
        if (hasPrefill) {
            setTimeout(function() {
                HT.applyQuotePrefill(window.orderCreatePrefill, function() {
                    try {
                        delete window.orderCreatePrefill;
                    } catch (e) {}
                });
            }, 150);
        } else if ($('.alert-danger').length > 0 || $('.alert.alert-danger').length > 0) {
            // Có lỗi, thử restore form data sau khi form đã được setup xong
            setTimeout(function() {
                var restored = HT.restoreFormDataFromStorage();
                if (restored) {
                    console.log('Form data restored successfully');
                }
            }, 800); // Delay để đảm bảo tất cả setup đã hoàn tất
        } else {
            // Không có lỗi, xóa saved data cũ
            sessionStorage.removeItem('orderCreateFormData');
            // Tạo một product row mặc định nếu không có lỗi
            HT.addProductRow();
        }
        
        // Xử lý nút xuất báo giá
        $('#export-quote-btn').on('click', function(e) {
            e.preventDefault();
            if (typeof HT.calculateOrderSummary === 'function') {
                HT.calculateOrderSummary();
            }
            var $form = $('#orderCreateForm');
            // VALIDATION: Kiểm tra thông tin khách hàng trước khi gửi
            var fullname = $.trim($form.find('input[name="fullname"]').val());
            var phone = $.trim($form.find('input[name="phone"]').val());
            var email = $.trim($form.find('input[name="email"]').val());
            var address = $.trim($form.find('input[name="address"]').val());
            var provinceId = $form.find('select[name="province_id"]').val();
            
            var errors = [];
            
            if (!fullname) {
                errors.push(ocT('validate_fullname'));
            }
            if (!phone) {
                errors.push(ocT('validate_phone'));
            }
            if (!email) {
                errors.push(ocT('validate_email'));
            } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                errors.push(ocT('validate_email_invalid'));
            }
            if (!address) {
                errors.push(ocT('validate_address'));
            }
            if (!provinceId) {
                errors.push(ocT('validate_province'));
            }
            
            // ✅ VALIDATION: Kiểm tra sản phẩm
            var validProducts = [];
            var productErrors = [];
            
            $('.product-row').each(function(index) {
                var $row = $(this);
                var productName = $.trim($row.find('.product-name').val());
                var qty = parseInt($row.find('.product-qty').val(), 10) || 0;
                var price = parseFloat($row.find('.product-price-input').val());
                var productCatalogueId = $row.find('.product-catalogue-select').val() || '';
                
                // Skip empty rows
                if (!productName || productName === '') {
                    return true;
                }
                
                // Validate product fields
                if (qty < 1) {
                    productErrors.push(ocT('export_line_qty').replace(':line', String(index + 1)).replace(':name', productName));
                }
                if (price === null || price === undefined || isNaN(price) || price < 0) {
                    productErrors.push(ocT('export_line_price').replace(':line', String(index + 1)).replace(':name', productName));
                }
                if (!productCatalogueId) {
                    productErrors.push(ocT('export_line_catalogue').replace(':line', String(index + 1)).replace(':name', productName));
                }
                
                if (productName && qty >= 1 && price !== null && !isNaN(price) && price >= 0 && productCatalogueId) {
                    validProducts.push({
                        name: productName,
                        qty: qty,
                        price: price
                    });
                }
            });
            
            if (validProducts.length === 0) {
                errors.push(ocT('validate_need_product'));
            }
            
            // Hiển thị lỗi nếu có
            if (errors.length > 0 || productErrors.length > 0) {
                var allErrors = errors.concat(productErrors);
                alert(ocT('validate_intro') + '\n\n' + allErrors.join('\n'));
                return false;
            }
            
            var formData = new FormData($form[0]); // Get all form data including files
            
            // Manually append product data from dynamic rows, including files
            // Use separate index to ensure all valid products are included (skip empty rows)
            var productIndex = 0;
            $('.product-row').each(function(index) {
                var $row = $(this);
                var productId = $row.find('.product-select').val() || '0';
                var productName = $.trim($row.find('.product-name').val());
                var qty = parseInt($row.find('.product-qty').val(), 10) || 0;
                var price = parseFloat($row.find('.product-price-input').val()) || 0; // Giá chưa VAT
                var vatRate = parseFloat($row.find('.product-vat-rate').val()) || 0; // VAT rate
                var productCatalogueId = $row.find('.product-catalogue-select').val() || '';
                var productType = ($row.find('.product-type-field').val() || '').toLowerCase();
                
                // Skip rows without product name (empty rows)
                if (!productName || productName === '') {
                    return true; // continue to next iteration
                }
                
                // Remove existing entries if any
                formData.delete('products[' + productIndex + '][id]');
                formData.delete('products[' + productIndex + '][name]');
                formData.delete('products[' + productIndex + '][qty]');
                formData.delete('products[' + productIndex + '][price]');
                formData.delete('products[' + productIndex + '][vat_rate]');
                formData.delete('products[' + productIndex + '][product_catalogue_id]');
                formData.delete('products[' + productIndex + '][product_type]');
                formData.delete('products[' + productIndex + '][mo_ta]');
                formData.delete('products[' + productIndex + '][dvt]');
                formData.delete('products[' + productIndex + '][brand]');
                // Xóa mọi key ảnh (nhiều ảnh dùng [image][])
                for (var d = 0; d < 20; d++) {
                    formData.delete('products[' + productIndex + '][image][' + d + ']');
                }
                formData.delete('products[' + productIndex + '][image]');
                
                // Append product data - ALL products with name should be included
                formData.append('products[' + productIndex + '][id]', productId);
                formData.append('products[' + productIndex + '][name]', productName);
                formData.append('products[' + productIndex + '][qty]', qty);
                formData.append('products[' + productIndex + '][price]', price); // Giá chưa VAT
                formData.append('products[' + productIndex + '][vat_rate]', vatRate); // VAT rate
                // Always append product_catalogue_id if it exists (even for oligo/primer)
                if (productCatalogueId) {
                    formData.append('products[' + productIndex + '][product_catalogue_id]', productCatalogueId);
                }
                if (productType) {
                    formData.append('products[' + productIndex + '][product_type]', productType);
                }
                var productMoTa = ($row.find('.product-mo-ta').val() || '').trim();
                if (productMoTa) {
                    formData.append('products[' + productIndex + '][mo_ta]', productMoTa);
                }
                var productDvt = ($row.find('.product-dvt').val() || '').trim();
                if (productDvt) {
                    formData.append('products[' + productIndex + '][dvt]', productDvt);
                }
                var productBrand = ($row.find('.product-brand').val() || '').trim();
                if (productBrand) {
                    formData.append('products[' + productIndex + '][brand]', productBrand);
                }
                
                // Append tất cả ảnh user chọn (File objects)
                var $imageFileInput = $row.find('.product-image-file');
                if ($imageFileInput.length && $imageFileInput[0].files && $imageFileInput[0].files.length > 0) {
                    for (var f = 0; f < $imageFileInput[0].files.length; f++) {
                        formData.append('products[' + productIndex + '][image][]', $imageFileInput[0].files[f]);
                    }
                }
                // Append ảnh được import từ Excel (data URLs)
                var importedImgs = $row.data('importedImages') || [];
                importedImgs.forEach(function(img) {
                    if (img && img.data_url) {
                        formData.append('products[' + productIndex + '][imported_image_urls][]', img.data_url);
                    }
                });

                // Option: oligo_sequences / gblock_items từ bảng chi tiết
                var $detailRow = $row.next('tr.oligo-sequences-row');
                if ($detailRow.length) {
                    var optJson = $detailRow.find('.detail-option-json').val();
                    if (optJson) formData.append('products[' + productIndex + '][option]', optJson);
                }
                var variantsData = $row.find('.product-variants-data').val();
                if (variantsData) {
                    formData.append('products[' + productIndex + '][selected_variants_json]', variantsData);
                }
                
                productIndex++; // Increment only for valid products
            });
            
            // Append values from Select2 and other dynamic inputs that might not be caught by FormData($form[0])
            $form.find('select').each(function() {
                var $select = $(this);
                var name = $select.attr('name');
                if (name) {
                    var value = $select.val();
                    if (value !== null && value !== undefined) {
                        formData.delete(name);
                        formData.append(name, Array.isArray(value) ? value.join(',') : String(value));
                    }
                }
            });
            
            // Explicitly handle checkbox for 'different_shipping_address'
            var $differentShippingCheckbox = $('#different_shipping_address');
            if ($differentShippingCheckbox.length) {
                formData.delete('different_shipping_address');
                formData.append('different_shipping_address', $differentShippingCheckbox.is(':checked') ? '1' : '0');
            }
            
            // Send via AJAX
            $.ajax({
                url: '/admin/order/export-quote',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                xhr: function() {
                    var xhr = new window.XMLHttpRequest();
                    xhr.responseType = 'blob';
                    return xhr;
                },
                success: function(data, status, xhr) {
                    // Server sends Base64(UTF-8) because HTTP headers are not safe for raw Vietnamese.
                    var quoteCodeRaw = xhr.getResponseHeader('X-Price-Quote-Code');
                    var quoteCode = decodePriceQuoteCodeHeader(quoteCodeRaw);
                    // Trùng mã báo giá với tên file tải về
                    var filename = quoteCode
                        ? (quoteCode + '.xlsx')
                        : ('BaoGia_' + new Date().toISOString().slice(0, 19).replace(/:/g, '-') + '.xlsx');
                    if (!quoteCode) {
                        var disposition = xhr.getResponseHeader('Content-Disposition');
                        if (disposition && disposition.indexOf('attachment') !== -1) {
                            var filenameRegex = /filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/;
                            var matches = filenameRegex.exec(disposition);
                            if (matches != null && matches[1]) {
                                filename = matches[1].replace(/['"]/g, '');
                            }
                        }
                    }
                    if (quoteCode && typeof toastr !== 'undefined' && toastr.success) {
                        toastr.success(ocT('toast_quote_saved', 'Đã lưu báo giá: ') + quoteCode);
                    }
                    
                    // Create download link
                    var blob = new Blob([data], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                    var url = window.URL.createObjectURL(blob);
                    var a = document.createElement('a');
                    a.href = url;
                    a.download = filename;
                    document.body.appendChild(a);
                    a.click();
                    window.URL.revokeObjectURL(url);
                    document.body.removeChild(a);
                },
                error: function(xhr, status, error) {
                    // Xử lý lỗi validation từ server
                    var errorMessage = 'Có lỗi xảy ra khi xuất báo giá.';
                    var allErrors = [];
                    
                    // Kiểm tra nếu response là blob (thường xảy ra khi responseType = 'blob')
                    if (xhr.responseType === 'blob' && xhr.response) {
                        var reader = new FileReader();
                        reader.onload = function() {
                            try {
                                var errorData = JSON.parse(reader.result);
                                if (errorData.errors) {
                                    // Lấy tất cả lỗi từ validation
                                    for (var field in errorData.errors) {
                                        if (errorData.errors.hasOwnProperty(field)) {
                                            allErrors = allErrors.concat(errorData.errors[field]);
                                        }
                                    }
                                    if (allErrors.length > 0) {
                                        errorMessage = ocT('validate_intro') + '\n\n' + allErrors.join('\n');
                                    } else if (errorData.message) {
                                        errorMessage = errorData.message;
                                    }
                                } else if (errorData.message) {
                                    errorMessage = errorData.message;
                                }
                            } catch (e) {
                                // Nếu không parse được JSON, dùng message mặc định
                            }
                            alert(errorMessage);
                        };
                        reader.onerror = function() {
                            alert(errorMessage);
                        };
                        reader.readAsText(xhr.response);
                    } else if (xhr.responseJSON) {
                        // Xử lý JSON response thông thường
                        if (xhr.responseJSON.errors) {
                            for (var field in xhr.responseJSON.errors) {
                                if (xhr.responseJSON.errors.hasOwnProperty(field)) {
                                    allErrors = allErrors.concat(xhr.responseJSON.errors[field]);
                                }
                            }
                            if (allErrors.length > 0) {
                                errorMessage = ocT('validate_intro') + '\n\n' + allErrors.join('\n');
                            } else if (xhr.responseJSON.message) {
                                errorMessage = xhr.responseJSON.message;
                            }
                        } else if (xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        }
                        alert(errorMessage);
                    } else if (xhr.responseText) {
                        // Thử parse responseText
                        try {
                            var errorData = JSON.parse(xhr.responseText);
                            if (errorData.errors) {
                                for (var field in errorData.errors) {
                                    if (errorData.errors.hasOwnProperty(field)) {
                                        allErrors = allErrors.concat(errorData.errors[field]);
                                    }
                                }
                                if (allErrors.length > 0) {
                                    errorMessage = ocT('validate_intro') + '\n\n' + allErrors.join('\n');
                                } else if (errorData.message) {
                                    errorMessage = errorData.message;
                                }
                            } else if (errorData.message) {
                                errorMessage = errorData.message;
                            }
                        } catch (e) {
                            // Nếu không parse được, dùng message mặc định
                            errorMessage = xhr.responseText || errorMessage;
                        }
                        alert(errorMessage);
                    } else {
                        alert(errorMessage);
                    }
                }
            });
            
            return false;
        });
        
        // Old code using hidden form (removed - was skipping file inputs)
        /*
        $('#export-quote-btn').on('click', function() {
            // Tạo form ẩn để submit đến route export-quote
            var $form = $('#orderCreateForm');
            var $hiddenForm = $('<form>', {
                'method': 'POST',
                'action': '/admin/order/export-quote',
                'target': '_blank'
            });
            
            // Copy tất cả input từ form chính sang form ẩn
            $form.find('input, select, textarea').each(function() {
                var $input = $(this);
                var name = $input.attr('name');
                
                // Bỏ qua các input không có name hoặc là file input
                if (!name || $input.attr('type') === 'file') {
                    return;
                }
                
                // Xử lý checkbox và radio
                if ($input.is(':checkbox') || $input.is(':radio')) {
                    // ✅ FIX: Đảm bảo checkbox được gửi đúng (kể cả khi không checked)
                    // Nếu checked, gửi value hoặc "1", nếu không checked, gửi "0" hoặc không gửi
                    if ($input.is(':checked')) {
                        var checkboxValue = $input.val() || '1';
                        $hiddenForm.append($('<input>', {
                            type: 'hidden',
                            name: name,
                            value: checkboxValue
                        }));
                    } else {
                        // ✅ FIX: Với checkbox, nếu không checked, vẫn gửi "0" để backend biết
                        // Đặc biệt quan trọng với different_shipping_address
                        if (name === 'different_shipping_address') {
                            $hiddenForm.append($('<input>', {
                                type: 'hidden',
                                name: name,
                                value: '0'
                            }));
                        }
                    }
                } else if ($input.is('select')) {
                    // ✅ FIX: Select2 cần lấy giá trị bằng .val() và tạo input hidden mới
                    var value = $input.val();
                    // Luôn thêm input, kể cả khi value rỗng (để validation có thể bắt lỗi)
                    var valueStr = '';
                    if (value !== null && value !== undefined) {
                        valueStr = Array.isArray(value) ? value.join(',') : String(value);
                    }
                    $hiddenForm.append($('<input>', {
                        type: 'hidden',
                        name: name,
                        value: valueStr
                    }));
                } else {
                    // Input và textarea thông thường
                    $hiddenForm.append($('<input>', {
                        type: 'hidden',
                        name: name,
                        value: $input.val() || ''
                    }));
                }
            });
            
            // Thêm CSRF token
            var csrfToken = $('input[name="_token"]').val();
            $hiddenForm.append($('<input>', {
                'type': 'hidden',
                'name': '_token',
                'value': csrfToken
            }));
            
            // Thêm các product inputs từ hidden inputs
            $('#product-hidden-inputs').find('input').each(function() {
                var $input = $(this);
                var name = $input.attr('name');
                if (name) {
                    $hiddenForm.append($input.clone());
                }
            });
            
            // Nếu chưa có product hidden inputs, tạo từ form
            if ($('#product-hidden-inputs').find('input').length === 0) {
                var $hiddenWrapper = $('#product-hidden-inputs').empty();
                $('.product-row').each(function(index) {
                    var $row = $(this);
                    var productId = $row.find('.product-select').val() || '';
                    var productName = $.trim($row.find('.product-name').val());
                    var qty = parseInt($row.find('.product-qty').val(), 10);
                    var price = parseFloat($row.find('.product-price-input').val());
                    var productCatalogueId = $row.find('.product-catalogue-select').val() || '';
                    
                    if (productName && qty > 0 && price >= 0) {
                        if (!productId || productId === '') {
                            productId = 0;
                        }
                        
                        $('<input>', { type: 'hidden', name: 'products[' + index + '][id]', value: productId }).appendTo($hiddenWrapper);
                        $('<input>', { type: 'hidden', name: 'products[' + index + '][name]', value: productName }).appendTo($hiddenWrapper);
                        $('<input>', { type: 'hidden', name: 'products[' + index + '][qty]', value: qty }).appendTo($hiddenWrapper);
                        $('<input>', { type: 'hidden', name: 'products[' + index + '][price]', value: price }).appendTo($hiddenWrapper);
                        if (productCatalogueId) {
                            $('<input>', { type: 'hidden', name: 'products[' + index + '][product_catalogue_id]', value: productCatalogueId }).appendTo($hiddenWrapper);
                        }
                        
                        // Copy vào hidden form
                        $hiddenForm.append($('<input>', { type: 'hidden', name: 'products[' + index + '][id]', value: productId }));
                        $hiddenForm.append($('<input>', { type: 'hidden', name: 'products[' + index + '][name]', value: productName }));
                        $hiddenForm.append($('<input>', { type: 'hidden', name: 'products[' + index + '][qty]', value: qty }));
                        $hiddenForm.append($('<input>', { type: 'hidden', name: 'products[' + index + '][price]', value: price }));
                        if (productCatalogueId) {
                            $hiddenForm.append($('<input>', { type: 'hidden', name: 'products[' + index + '][product_catalogue_id]', value: productCatalogueId }));
                        }
                    }
                });
            }
            
            // Append form vào body và submit
            $('body').append($hiddenForm);
            $hiddenForm.submit();
            $hiddenForm.remove();
        });
        */
    });
    
    // Expose HT globally for Import Excel callback (template-baogia) to use addProductRow
    window.HT = HT;
})(jQuery);

