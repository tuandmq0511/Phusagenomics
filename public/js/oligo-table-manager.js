/**
 * Oligo Table Manager
 * Quản lý các bảng hiển thị oligo với các cột khác nhau cho từng loại oligo
 */

class OligoTableManager {
    constructor() {
        this.isEn = ((document.documentElement.lang || '').toLowerCase().indexOf('en') === 0);
        const H = (vi, en) => (this.isEn ? en : vi);
        const ACT = H('THAO TÁC', 'ACTIONS');
        this.tableConfigs = {
            // Standard oligo types (Premium, HiOD, Long, Genomic, OSP, GSPGA) - all use same table structure
            'standard': {
                headers: ['№', H('TÊN', 'NAME'), H('CHUỖI TRÌNH TỰ', 'SEQUENCE'), H('ĐỘ DÀI', 'LENGTH'), 'OD', H('DẠNG OLIGO', 'OLIGO FORM'), H('TÙY CHỈNH', 'CUSTOMIZATION'), H('ĐƠN GIÁ', 'UNIT PRICE'), H('PHỤ PHÍ', 'SURCHARGE'), H('THÀNH TIỀN', 'TOTAL'), H('LOẠI OLIGO', 'OLIGO TYPE')],
                hasActions: true,
                columns: ['id', 'name', 'sequence', 'length', 'od', 'oligoForm', 'customization', 'unitPrice', 'surcharge', 'totalPrice', 'oligoType']
            },
            
            // Premium oligo (alias for standard)
            'premium': {
                headers: ['№', H('TÊN', 'NAME'), H('CHUỖI TRÌNH TỰ', 'SEQUENCE'), H('ĐỘ DÀI', 'LENGTH'), 'OD', H('DẠNG OLIGO', 'OLIGO FORM'), H('TÙY CHỈNH', 'CUSTOMIZATION'), H('ĐƠN GIÁ', 'UNIT PRICE'), H('PHỤ PHÍ', 'SURCHARGE'), H('THÀNH TIỀN', 'TOTAL'), H('LOẠI OLIGO', 'OLIGO TYPE')],
                hasActions: true,
                columns: ['id', 'name', 'sequence', 'length', 'od', 'oligoForm', 'customization', 'unitPrice', 'surcharge', 'totalPrice', 'oligoType']
            },
            
            // HiOD oligo
            'hiod': {
                headers: ['№', H('TÊN', 'NAME'), H('CHUỖI TRÌNH TỰ', 'SEQUENCE'), H('ĐỘ DÀI', 'LENGTH'), 'OD', H('DẠNG OLIGO', 'OLIGO FORM'), H('TÙY CHỈNH', 'CUSTOMIZATION'), H('ĐƠN GIÁ', 'UNIT PRICE'), H('PHỤ PHÍ', 'SURCHARGE'), H('THÀNH TIỀN', 'TOTAL'), H('LOẠI OLIGO', 'OLIGO TYPE')],
                hasActions: true,
                columns: ['id', 'name', 'sequence', 'length', 'od', 'oligoForm', 'customization', 'unitPrice', 'surcharge', 'totalPrice', 'oligoType']
            },
            
            // Long oligo
            'long': {
                headers: ['№', H('TÊN', 'NAME'), H('CHUỖI TRÌNH TỰ', 'SEQUENCE'), H('ĐỘ DÀI', 'LENGTH'), 'OD', H('DẠNG OLIGO', 'OLIGO FORM'), H('TÙY CHỈNH', 'CUSTOMIZATION'), H('ĐƠN GIÁ', 'UNIT PRICE'), H('PHỤ PHÍ', 'SURCHARGE'), H('THÀNH TIỀN', 'TOTAL'), H('LOẠI OLIGO', 'OLIGO TYPE')],
                hasActions: true,
                columns: ['id', 'name', 'sequence', 'length', 'od', 'oligoForm', 'customization', 'unitPrice', 'surcharge', 'totalPrice', 'oligoType']
            },
            
            // Genomic oligo
            'genomic': {
                headers: ['№', H('TÊN', 'NAME'), H('CHUỖI TRÌNH TỰ', 'SEQUENCE'), H('ĐỘ DÀI', 'LENGTH'), 'OD', H('DẠNG OLIGO', 'OLIGO FORM'), H('TÙY CHỈNH', 'CUSTOMIZATION'), H('ĐƠN GIÁ', 'UNIT PRICE'), H('PHỤ PHÍ', 'SURCHARGE'), H('THÀNH TIỀN', 'TOTAL'), H('VỊ TRÍ', 'POSITION'), H('LOẠI OLIGO', 'OLIGO TYPE')],
                hasActions: true,
                columns: ['id', 'name', 'sequence', 'length', 'od', 'oligoForm', 'customization', 'unitPrice', 'surcharge', 'totalPrice', 'position', 'oligoType']
            },
            
            // GSPGA oligo (Genomic Oligoᴳᴬ Plate) - có cột Position giống Genomic
            'gspga': {
                headers: ['№', H('TÊN', 'NAME'), H('CHUỖI TRÌNH TỰ', 'SEQUENCE'), H('ĐỘ DÀI', 'LENGTH'), 'OD', H('DẠNG OLIGO', 'OLIGO FORM'), H('TÙY CHỈNH', 'CUSTOMIZATION'), H('ĐƠN GIÁ', 'UNIT PRICE'), H('PHỤ PHÍ', 'SURCHARGE'), H('THÀNH TIỀN', 'TOTAL'), H('VỊ TRÍ', 'POSITION'), H('LOẠI OLIGO', 'OLIGO TYPE')],
                hasActions: true,
                columns: ['id', 'name', 'sequence', 'length', 'od', 'oligoForm', 'customization', 'unitPrice', 'surcharge', 'totalPrice', 'position', 'oligoType']
            },
            
            // OSP oligo
            'osp': {
                headers: ['№', H('TÊN', 'NAME'), H('CHUỖI TRÌNH TỰ', 'SEQUENCE'), H('ĐỘ DÀI', 'LENGTH'), 'OD', H('DẠNG OLIGO', 'OLIGO FORM'), H('TÙY CHỈNH', 'CUSTOMIZATION'), H('ĐƠN GIÁ', 'UNIT PRICE'), H('PHỤ PHÍ', 'SURCHARGE'), H('THÀNH TIỀN', 'TOTAL'), H('LOẠI OLIGO', 'OLIGO TYPE')],
                hasActions: true,
                columns: ['id', 'name', 'sequence', 'length', 'od', 'oligoForm', 'customization', 'unitPrice', 'surcharge', 'totalPrice', 'oligoType']
            },
            
            // Special modification types
            'endo_exo': {
                headers: ['№', H('TÊN', 'NAME'), '5\' MODIFICATION', H('CHUỖI TRÌNH TỰ', 'SEQUENCE'), '3\' MODIFICATION', H('ĐỘ DÀI', 'LENGTH'), 'OD', H('GIÁ TRÌNH TỰ', 'SEQUENCE PRICE'), H('GIÁ MODIFICATION', 'MODIFICATION PRICE'), H('PHỤ PHÍ', 'SURCHARGE'), H('THÀNH TIỀN', 'TOTAL'), H('LOẠI OLIGO', 'OLIGO TYPE')],
                hasActions: true,
                columns: ['id', 'name', 'modified5prime', 'sequence', 'modified3prime', 'length', 'od', 'sequencePrice', 'modifiedPrice', 'surcharge', 'totalPrice', 'oligoType']
            },
            
            // Single Fluorescence
            'single_fluor': {
                headers: ['№', H('TÊN', 'NAME'), H('CHUỖI TRÌNH TỰ', 'SEQUENCE'), 'FLUORESCENCE', H('ĐỘ DÀI', 'LENGTH'), 'OD', H('DẠNG OLIGO', 'OLIGO FORM'), H('GIÁ TRÌNH TỰ', 'SEQUENCE PRICE'), H('GIÁ FLUOR', 'FLUOR PRICE'), H('PHỤ PHÍ', 'SURCHARGE'), H('THÀNH TIỀN', 'TOTAL'), H('LOẠI OLIGO', 'OLIGO TYPE')],
                hasActions: true,
                columns: ['id', 'name', 'sequence', 'modified5prime', 'length', 'od', 'oligoForm', 'sequencePrice', 'modifiedPrice', 'surcharge', 'totalPrice', 'oligoType']
            },
            
            // Taqman Probe
            'probe': {
                headers: ['№', H('TÊN', 'NAME'), H('CHUỖI TRÌNH TỰ', 'SEQUENCE'), 'PROBE', H('ĐỘ DÀI', 'LENGTH'), 'OD', H('GIÁ TRÌNH TỰ', 'SEQUENCE PRICE'), H('GIÁ PROBE', 'PROBE PRICE'), H('PHỤ PHÍ', 'SURCHARGE'), H('THÀNH TIỀN', 'TOTAL'), H('LOẠI OLIGO', 'OLIGO TYPE')],
                hasActions: true,
                columns: ['id', 'name', 'sequence', 'probe', 'length', 'od', 'sequencePrice', 'modifiedPrice', 'surcharge', 'totalPrice', 'oligoType']
            }
        };
        this.actionHeader = ACT;

        // Probe pricing sẽ được lấy từ database thay vì hardcode
        this.probePricing = {};
    }

    /**
     * Get probe pricing information - Lấy từ database
     */
    async getProbePricing(probeType) {
        try {
            // Lấy probe pricing từ database thay vì hardcode
            const timestamp = new Date().getTime();
            const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`);
            if (response.ok) {
                const data = await response.json();
                if (data.success && data.data && data.data['taqman-probe']) {
                    const probeSetting = data.data['taqman-probe'];
                    if (probeSetting.surcharges && probeSetting.surcharges[probeType]) {
                        return {
                            price: probeSetting.surcharges[probeType],
                            output: '10nmol',
                            fluorescentRange: 'N/A',
                            quenchingRange: 'N/A'
                        };
                    }
                }
            }
            
            // Không có fallback - throw error nếu không lấy được từ database
            throw new Error('Không thể lấy probe pricing từ database');
            
        } catch (error) {
            console.error('Error fetching probe pricing:', error);
            throw new Error('Không thể lấy probe pricing từ database: ' + error.message);
        }
    }

    /**
     * Calculate probe pricing based on sequence length and probe type
     */
    calculateProbePricing(sequence, probeType, oligoForm = 'solution') {
        const length = sequence.length;
        
        // Determine base oligo type and unit price based on length
        let baseOligoType, unitPrice;

        // Try to get pricing from database first
        return fetch('/api/oligo/pricing/settings')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Find appropriate oligo type based on length - Sẽ được lấy từ database
                    for (const [oligoType, info] of Object.entries(data.data)) {
                        if (oligoType.startsWith('Probe.') && info.base_range) {
                            const [min, max] = info.base_range.split('-').map(Number);
                            if (length >= min && length <= max) {
                                baseOligoType = oligoType;
                                unitPrice = info.unit_price || 0; // Sẽ được lấy từ database
                                break;
                            }
                        }
                    }
                }
                
                // Không có fallback - throw error nếu không tìm thấy oligo type
                if (!baseOligoType) {
                    throw new Error('Không tìm thấy oligo type phù hợp cho độ dài ' + length + ' từ database');
                }
                
                // Calculate base sequence price
                const sequencePrice = length * unitPrice;
                
                
                // Get fluorescence dye + quencher modification price
                const probeInfo = this.getProbePricing(probeType);
                const probeModificationPrice = probeInfo.price || 0; // Sẽ được lấy từ database
                
                // Calculate total price theo công thức mới: Giá trình tự + Giá modified
                const totalPrice = sequencePrice + probeModificationPrice; // Không cộng surcharge
                
                return {
                    sequencePrice: sequencePrice,
                    probeModificationPrice: probeModificationPrice,
                    totalPrice: totalPrice,
                    probeType: probeType,
                    baseOligoType: baseOligoType,
                    unitPrice: unitPrice,
                    length: length
                };
            });
    }

    /**
     * Xác định loại oligo từ oligoType - Lấy từ database
     */
    async getProductType(oligoType) {
        
        try {
            // Lấy product type mapping từ database thay vì hardcode
            const timestamp = new Date().getTime();
            const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`);
            if (response.ok) {
                const data = await response.json();
                if (data.success && data.data) {
                    // Tìm oligo type trong database và lấy product_type
                    for (const [type, info] of Object.entries(data.data)) {
                        if (oligoType === type || oligoType.startsWith(type) || oligoType.includes(type)) {
                            if (info.product_type) {
                                return info.product_type;
                            }
                        }
                    }
                }
            }
            
            // Fallback mapping based on oligo type name
            const oligoTypeLower = (oligoType || '').toLowerCase();
            
            // Ưu tiên premium trước single để tránh nhầm lẫn "Single Premium 01"
            if (oligoTypeLower.includes('premium') || oligoTypeLower.includes('hiod') || 
                oligoTypeLower.includes('long') || oligoTypeLower.includes('genomic') || 
                oligoTypeLower.includes('osp') || oligoTypeLower.includes('gspga')) {
                return 'standard';
            } else if (oligoTypeLower.includes('endo') || oligoTypeLower.includes('exo')) {
                return 'endo_exo';
            } else if (oligoTypeLower.includes('single') && !oligoTypeLower.includes('premium')) {
                // Chỉ chọn single_fluor nếu không chứa "premium"
                return 'single_fluor';
            } else if (oligoTypeLower.includes('fluor') && !oligoTypeLower.includes('premium')) {
                return 'single_fluor';
            } else if (oligoTypeLower.includes('probe') || oligoTypeLower.includes('taqman')) {
                return 'probe';
            }
            
            // Legacy mapping
            if (oligoTypeLower.includes('taqman-probe')) {
                return 'probe';
            } else if (oligoTypeLower.includes('endo-exo')) {
                return 'endo_exo';
            } else if (oligoTypeLower.includes('single-fluorescence')) {
                return 'single_fluor';
            }
            
            // Không có fallback - throw error nếu không xác định được product type
            throw new Error('Không thể xác định product type cho oligo type: ' + oligoType + ' từ database');
            
        } catch (error) {
            console.error('Error fetching product type:', error);
            throw new Error('Không thể xác định product type từ database: ' + error.message);
        }
    }

    /**
     * Tạo header bảng theo loại oligo hoặc productType
     */
    createTableHeader(oligoTypeOrProductType, tableId = 'oligo-table-header', showActions = null) {
        const tableHeader = document.getElementById(tableId);
        if (!tableHeader) return;

        // Kiểm tra xem tham số có phải là productType hay oligoType
        let productType;
        if (this.tableConfigs[oligoTypeOrProductType]) {
            // Nếu là productType trực tiếp
            productType = oligoTypeOrProductType;
        } else {
            // Nếu là oligoType, cần chuyển đổi (async call sẽ được xử lý ở nơi gọi)
            productType = 'standard'; // Sẽ được cập nhật từ database
        }
        
        const config = this.tableConfigs[productType];
        
        if (!config) {
            console.error('No config found for productType:', productType);
            return;
        }

        let headerHTML = '<tr>';
        
        // Thêm các cột header
        config.headers.forEach((header, index) => {
            let headerClass = "oligo-th";
            
            // Thêm class đặc biệt cho cột modification
            if (header.includes("5' MODIFICATION") || header.includes("3' MODIFICATION") || 
                header.includes("5' MODIFIED") || header.includes("PROBE")) {
                headerClass += " oligo-th-modification";
            }
            
            // Đảm bảo cả hai cột modification có cùng kích thước
            if (header.includes("5' MODIFICATION") || header.includes("5' MODIFIED")) {
                headerClass += " oligo-th-modification-5prime";
            }
            if (header.includes("3' MODIFICATION")) {
                headerClass += " oligo-th-modification-3prime";
            }
            if (header.includes("PROBE")) {
                headerClass += " oligo-th-probe";
            }
            
            // Thêm class đặc biệt cho cột số thứ tự
            if (header === "№" || header === "No" || index === 0) {
                headerClass += " oligo-th-number";
            }
            
            // Thêm class đặc biệt cho cột tên
            if (header === "TÊN" || header === "Name" || index === 1) {
                headerClass += " oligo-th-name";
            }
            
            // Thêm class đặc biệt cho cột chuỗi trình tự
            if (header === "CHUỖI TRÌNH TỰ" || header === "Sequence" || index === 2) {
                headerClass += " oligo-th-sequence";
            }
            
            // Thêm class đặc biệt cho cột độ dài
            if (header === "ĐỘ DÀI" || header === "Length" || index === 3) {
                headerClass += " oligo-th-length";
            }
            
            // Thêm class đặc biệt cho cột OD
            if (header === "OD" || index === 4) {
                headerClass += " oligo-th-od";
            }
            
            // Thêm class đặc biệt cho cột giá trình tự
            if (header === "GIÁ TRÌNH TỰ" || header === "Sequence Price" || index === 7) {
                headerClass += " oligo-th-price";
            }
            
            // Thêm class đặc biệt cho cột giá modification
            if (header === "GIÁ MODIFICATION" || header === "Modification Price" || index === 8) {
                headerClass += " oligo-th-surcharge";
            }
            
            // Thêm class đặc biệt cho cột thành tiền
            if (header === "THÀNH TIỀN" || header === "Total" || index === 9) {
                headerClass += " oligo-th-total";
            }
            
            // Thêm class đặc biệt cho cột loại oligo
            if (header === "LOẠI OLIGO" || header === "Oligo Type" || index === 10) {
                headerClass += " oligo-th-type";
            }
            
            const colKey = (config.columns && config.columns[index] !== undefined) ? config.columns[index] : '';
            headerHTML += `<th class="${headerClass}" data-column="${colKey}">${header}</th>`;
        });
        
        // Thêm cột thao tác nếu cần
        const shouldShowActions = showActions !== null ? showActions : config.hasActions;
        if (shouldShowActions) {
            headerHTML += `<th class="oligo-th oligo-th-actions" data-column="actions">${this.actionHeader}</th>`;
        }
        
        headerHTML += '</tr>';
        tableHeader.innerHTML = headerHTML;
    }

    /**
     * Tạo row dữ liệu theo loại oligo
     */
    createTableRow(sequence, index, productType, showActions = null) {
        const config = this.tableConfigs[productType];
        if (!config) {
            console.warn('🚨 No table config found for productType:', productType);
            return '';
        }

        // Debug logging for each row (commented out to reduce console spam)
        // console.log(`🔍 Creating row ${index + 1} for productType: ${productType}`, {
        //     sequence: sequence,
        //     config: config,
        //     availableFields: Object.keys(sequence)
        // });

        let rowHTML = '';
        
        
        // Thêm các cột dữ liệu
        config.columns.forEach(column => {
            let value = this.getColumnValue(sequence, column, index);
            
            // Xử lý đặc biệt cho modification columns với fallback
            if (column === 'modified5prime') {
                value = sequence.modified5prime || sequence.five_prime_mod || ''; // Fallback to five_prime_mod
            } else if (column === 'modified3prime') {
                value = sequence.modified3prime || sequence.three_prime_mod || ''; // Fallback to three_prime_mod
            }
            
            const dataAttr = ` data-column="${column}"`;
            
            // Thêm class đặc biệt cho cột modification, sequence và probe
            const isModificationColumn = column === 'modified5prime' || column === 'modified3prime';
            const isSequenceColumn = column === 'sequence';
            const isProbeColumn = column === 'probe';
            let cellClass = '';
            if (isModificationColumn) {
                cellClass = 'oligo-td-modification';
            } else if (isSequenceColumn) {
                cellClass = 'oligo-td-sequence';
            } else if (isProbeColumn) {
                cellClass = 'oligo-td-probe';
            }
            const classAttr = cellClass ? ` class="${cellClass}"` : '';
            
            // Escape HTML cho dữ liệu text để giữ nguyên giá trị thật (vd: <SSC6>)
            // Riêng surcharge giữ raw HTML vì có tooltip span.
            const displayValue = column === 'surcharge' ? value : this.escapeHtml(value);
            rowHTML += `<td${dataAttr}${classAttr}>${displayValue}</td>`;
        });
        
        // Thêm cột thao tác nếu cần
        const shouldShowActions = showActions !== null ? showActions : config.hasActions;
        if (shouldShowActions) {
            rowHTML += `
                <td data-column="actions" class="oligo-td-actions">
                    <button onclick="editOligoSequence(${index})" class="oligo-action-btn oligo-edit-btn" title="${this.isEn ? 'Edit' : 'Chỉnh sửa'}">✏️</button>
                    <button onclick="deleteOligoSequence(${index})" class="oligo-action-btn oligo-delete-btn" title="${this.isEn ? 'Delete' : 'Xóa'}">🗑️</button>
                </td>
            `;
        }
        
        return rowHTML;
    }

    /**
     * Escape HTML để render text an toàn và đúng ký tự gốc
     */
    escapeHtml(value) {
        if (value === null || value === undefined) {
            return '';
        }

        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    /**
     * Lấy giá trị cho cột cụ thể
     */
    getColumnValue(sequence, column, index = 0) {
        switch (column) {
            case 'id':
                return index + 1; // Hiển thị số thứ tự thay vì ID
            case 'name':
                return sequence.name || '';
            case 'sequence':
                // Hiển thị sequence đã được cập nhật (có thể chứa modifications như [BHQ1dT])
                return sequence.sequence || '';
            case 'sCount':
                // Hiển thị phụ phí (s) - sẽ được lấy từ database
                if (typeof sequence.sCount === 'number' && sequence.sCount > 0) {
                    // const fee = (sequence.sCount * 25000); // Đã được lấy từ database
                    return sequence.sCount.toLocaleString(); // Hiển thị số lượng (s) thay vì tính toán
                }
                return '0';
            case 'length':
                return sequence.length || '';
            case 'od':
                // Hiển thị OD từ sequence data
                return sequence.od || 'N/A';
            case 'oligoForm':
                // EN: Wet / Dry; VN: Dung dịch / Khô (canonical values: solution, dry, wet, …)
                const oligoForm = sequence.oligoForm || sequence.oligo_form || 'solution';
                const form = String(oligoForm).toLowerCase().trim();
                
                switch (form) {
                    case 'solution':
                    case 'dung dịch':
                    case 'wet':
                        return this.isEn ? 'Wet' : 'Dung dịch';
                    case 'dry':
                    case 'khô':
                        return this.isEn ? 'Dry' : 'Khô';
                    case 'custom':
                    case 'tùy chỉnh':
                        return this.isEn ? 'Custom' : 'Tùy chỉnh';
                    default:
                        return this.isEn ? 'Wet' : 'Dung dịch';
                }
            case 'customization':
                // Standardized customization display logic - match backend logic
                const defaultCustomization = this.isEn ? 'No' : 'Không';
                const customization = sequence.customization || sequence.purity || sequence.output_amount || sequence.outputAmount || defaultCustomization;
                
                // Handle empty or default values
                if (!customization || customization === 'Không' || customization === 'No' || customization === '0' || customization === '') {
                    return defaultCustomization;
                }
                
                // Convert to string and trim
                const value = String(customization).trim();
                
                // If value is already formatted as "Có (value)", extract only the value
                const match = value.match(/^Có\s*\((.+)\)$/);
                if (match) {
                    return match[1];
                }
                
                // Handle special cases that should show as "Không"
                if (['có', 'yes', 'true', '1'].includes(value.toLowerCase())) {
                    return defaultCustomization;
                }
                
                // Return the actual value
                return value;
            case 'unitPrice':
                return (sequence.unitPrice || sequence.unit_price) ? (sequence.unitPrice || sequence.unit_price).toLocaleString() : '0';
            case 'surcharge':
                return this.getSurchargeDisplay(sequence);
            case 'totalPrice':
                return (sequence.totalPrice || sequence.total_price) ? (sequence.totalPrice || sequence.total_price).toLocaleString() : '0';
            case 'oligoType':
                // Hiển thị oligo type - Ưu tiên oligoType gốc, không dùng oligoTypeName đã concatenate
                let result = '';
                if (sequence.oligoType && !sequence.oligoType.includes(',')) {
                    result = sequence.oligoType;
                } else if (sequence.oligo_type && !sequence.oligo_type.includes(',')) {
                    result = sequence.oligo_type;
                } else if (sequence.oligoTypeName && !sequence.oligoTypeName.includes(',')) {
                    result = sequence.oligoTypeName;
                } else {
                    // Nếu tất cả đều có dấu phẩy (concatenated), extract phần đầu
                    const concatenated = sequence.oligoType || sequence.oligo_type || sequence.oligoTypeName || '';
                    result = concatenated.split(',')[0].trim();
                }
                
                // Debug logging (commented out)
                // console.log(`🔍 oligoType for sequence ${index + 1}:`, {
                //     oligoType: sequence.oligoType,
                //     oligo_type: sequence.oligo_type,
                //     oligoTypeName: sequence.oligoTypeName,
                //     result: result
                // });
                
                return result;
            case 'position':
                return sequence.position || '-';
            case 'probe':
                return sequence.probe || '';
            case 'fluorescence':
                return sequence.fluorescence || sequence.modified5prime || sequence.five_prime_mod || '';
            case 'output_amount':
                return sequence.output_amount || sequence.outputAmount || '';
            case 'sequencePrice':
                // Taqman Probe: hiển thị giá cơ bản (độ dài × đơn giá)
                if (sequence.sequencePrice || sequence.sequence_price) {
                    return (sequence.sequencePrice || sequence.sequence_price).toLocaleString();
                } else if (sequence.basePrice || sequence.base_price) {
                    return (sequence.basePrice || sequence.base_price).toLocaleString();
                } else if ((sequence.unitPrice || sequence.unit_price) && sequence.length) {
                    return ((sequence.unitPrice || sequence.unit_price) * sequence.length).toLocaleString();
                } else if (sequence.unitPrice || sequence.unit_price) {
                    return (sequence.unitPrice || sequence.unit_price).toLocaleString();
                }
                return '0';
            case 'modifiedPrice':
                // Taqman Probe: hiển thị giá modification (surcharge)
                if (typeof (sequence.modifiedPrice || sequence.modified_price) === 'number') {
                    return (sequence.modifiedPrice || sequence.modified_price).toLocaleString();
                } else if (sequence.surcharge) {
                    return sequence.surcharge.toLocaleString();
                } else if (sequence.probe && window.oligoTableManager) {
                    // Fallback: lấy giá từ bảng giá probe
                    const probeInfo = window.oligoTableManager.getProbePricing(sequence.probe);
                    return (probeInfo.price || 0).toLocaleString();
                }
                return '0';
            case 'modified5prime':
                const mod5 = sequence.modified5prime || sequence.five_prime_mod || '';
                // Debug logging (commented out)
                // console.log(`🔍 modified5prime for sequence ${index + 1}:`, {
                //     modified5prime: sequence.modified5prime,
                //     five_prime_mod: sequence.five_prime_mod,
                //     result: mod5
                // });
                return mod5;
            case 'modified3prime':
                const mod3 = sequence.modified3prime || sequence.three_prime_mod || '';
                // Debug logging (commented out)
                // console.log(`🔍 modified3prime for sequence ${index + 1}:`, {
                //     modified3prime: sequence.modified3prime,
                //     three_prime_mod: sequence.three_prime_mod,
                //     result: mod3
                // });
                return mod3;
            default:
                return '';
        }
    }

    /**
     * Lấy hiển thị OD theo loại oligo - Lấy từ database
     */
    async getODDisplay(oligoType) {
        try {
            // Lấy OD display từ database thay vì hardcode
            const timestamp = new Date().getTime();
            const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`);
            if (response.ok) {
                const data = await response.json();
                if (data.success && data.data) {
                    // Tìm oligo type trong database
                    for (const [type, info] of Object.entries(data.data)) {
                        if (oligoType === type || oligoType.startsWith(type)) {
                            if (info.od_display) {
                                return info.od_display;
                            }
                        }
                    }
                }
            }
            
            // Không có fallback - throw error nếu không lấy được từ database
            throw new Error('Không thể lấy OD value từ database');
            
        } catch (error) {
            console.error('Error fetching OD display:', error);
            throw new Error('Không thể lấy OD value từ database: ' + error.message);
        }
    }

    /**
     * Lấy giá fluorescence theo loại - Lấy từ database
     */
    async getFluorescencePrice(fluorType) {
        try {
            // Lấy giá fluorescence từ database thay vì hardcode
            const timestamp = new Date().getTime();
            const response = await fetch(`/api/oligo/pricing/settings?t=${timestamp}`);
            if (response.ok) {
                const data = await response.json();
                if (data.success && data.data && data.data['single-fluor']) {
                    const fluorSetting = data.data['single-fluor'];
                    if (fluorSetting.surcharges && fluorSetting.surcharges[fluorType]) {
                        return fluorSetting.surcharges[fluorType];
                    }
                }
            }
            
            // Không có fallback - throw error nếu không lấy được từ database
            throw new Error('Không thể lấy fluorescence pricing từ database');
            
        } catch (error) {
            console.error('Error fetching fluorescence price:', error);
            throw new Error('Không thể lấy fluorescence pricing từ database: ' + error.message);
        }
    }


    /**
     * Lấy hiển thị phụ phí
     */
    getSurchargeDisplay(sequence) {
        const surcharge = sequence.surcharge || 0;
        
        if (surcharge <= 0) {
            return '0';
        }
        
        // Tạo tooltip chi tiết về phụ phí
        let tooltipText = this.isEn ? 'Surcharge' : 'Phụ phí';
        let displayText = Math.round(surcharge).toLocaleString();
        
        // Kiểm tra nếu có thông tin chi tiết về phụ phí
        if (sequence.dry_form_surcharge && sequence.item_surcharge !== undefined) {
            const dryFormSurcharge = sequence.dry_form_surcharge || 0;
            const itemSurcharge = sequence.item_surcharge || 0;
            
            if (dryFormSurcharge > 0 && itemSurcharge > 0) {
                tooltipText = this.isEn
                    ? `Surcharge: ${itemSurcharge.toLocaleString()}đ + Dry-form surcharge: ${dryFormSurcharge.toLocaleString()}đ`
                    : `Phụ phí: ${itemSurcharge.toLocaleString()}đ + Phụ phí dạng khô: ${dryFormSurcharge.toLocaleString()}đ`;
            } else if (dryFormSurcharge > 0) {
                tooltipText = this.isEn
                    ? `Dry-form surcharge: ${dryFormSurcharge.toLocaleString()}đ`
                    : `Phụ phí dạng khô: ${dryFormSurcharge.toLocaleString()}đ`;
            } else if (itemSurcharge > 0) {
                tooltipText = this.isEn
                    ? `Surcharge: ${itemSurcharge.toLocaleString()}đ`
                    : `Phụ phí: ${itemSurcharge.toLocaleString()}đ`;
            }
        } else if (sequence.oligoForm === 'Khô' || sequence.oligoForm === 'dry') {
            tooltipText = this.isEn ? 'Dry-form surcharge' : 'Phụ phí dạng khô';
        }
        
        return `<span title="${tooltipText}" style="cursor: help;">${displayText}</span>`;
    }

    /**
     * Map data-oligo-type trên #oligo-sequence-entry / #oligo-custom-form sang key tableConfigs.
     * Dùng khi không suy ra được từ dòng dữ liệu (vd. Taqman chỉ có Thay modification, probe rỗng).
     */
    getFormMappedProductTypeFromDom() {
        const customForm = document.getElementById('oligo-custom-form');
        const sequenceEntry = document.getElementById('oligo-sequence-entry');
        let formProductType = 'premium';
        if (sequenceEntry && sequenceEntry.getAttribute('data-oligo-type')) {
            formProductType = sequenceEntry.getAttribute('data-oligo-type');
        } else if (customForm && customForm.getAttribute('data-oligo-type')) {
            formProductType = customForm.getAttribute('data-oligo-type');
        }
        if (formProductType === 'premium' || formProductType === 'hiod' || formProductType === 'long' ||
            formProductType === 'osp') {
            return 'standard';
        }
        if (formProductType === 'genomic' || formProductType === 'genomic-plate') {
            return 'genomic';
        }
        if (formProductType === 'gspga') {
            return 'gspga';
        }
        if (formProductType === 'taqman' || formProductType === 'taqman-probe' || formProductType === 'probe') {
            return 'probe';
        }
        if (formProductType === 'endo-exo' || formProductType === 'endo_exo') {
            return 'endo_exo';
        }
        if (formProductType === 'single-fluorescence' || formProductType === 'single_fluor') {
            return 'single_fluor';
        }
        return formProductType;
    }

    /**
     * Cập nhật bảng oligo
     */
    updateOligoTable(sequences, tableId = 'oligo-table-body', productType = null, showActions = null) {
        const tableBody = document.getElementById(tableId);
        const sequenceTable = document.getElementById('oligo-sequence-table');
        
        if (!tableBody || !sequenceTable) return;
        
        // Debug logging (commented out for production)
        // console.log('🔍 OligoTableManager.updateOligoTable:', {
        //     sequencesCount: sequences ? sequences.length : 0,
        //     productType: productType,
        //     tableId: tableId,
        //     firstSequence: sequences && sequences.length > 0 ? sequences[0] : null
        // });
        
        if (sequences && sequences.length > 0) {
            sequenceTable.style.display = 'block';
            tableBody.innerHTML = '';
            
            // Xác định product type
            let commonProductType = 'standard';
            
            if (productType) {
                // Sử dụng product type được truyền vào (ưu tiên cao nhất)
                commonProductType = productType;
            } else if (sequences && sequences.length > 0) {
                // Tự động detect từ sequences (ưu tiên thứ 2)
                const firstSeq = sequences[0];
                
                // Nếu có probe => là Taqman Probe
                if (firstSeq.probe) {
                    commonProductType = 'probe';
                }
                // Taqman có thể để trống dropdown probe khi chỉ dùng Thay modification — nhận từ form
                else if (this.getFormMappedProductTypeFromDom() === 'probe') {
                    commonProductType = 'probe';
                }
                // Single Fluorescence: có thể để trống Fluorescence khi chỉ dùng Thay modification — nhận từ form
                else if (this.getFormMappedProductTypeFromDom() === 'single_fluor') {
                    commonProductType = 'single_fluor';
                }
                // Endo-Exo: có thể để trống 5'/3' khi chỉ dùng Thay modification — hoặc chỉ chọn một đầu (nhận từ form)
                else if (this.getFormMappedProductTypeFromDom() === 'endo_exo') {
                    commonProductType = 'endo_exo';
                }
                // Nếu có modified5prime + modified3prime => là endo_exo
                else if ((firstSeq.modified5prime || firstSeq.five_prime_mod) && (firstSeq.modified3prime || firstSeq.three_prime_mod)) {
                    commonProductType = 'endo_exo';
                }
                // Nếu chỉ có modified5prime => là single_fluor
                else if (firstSeq.modified5prime || firstSeq.five_prime_mod) {
                    commonProductType = 'single_fluor';
                }
                // Còn lại là standard (premium, hiod, long, osp)
                else {
                    commonProductType = 'standard';
                }
            } else {
                commonProductType = this.getFormMappedProductTypeFromDom();
            }
            
            // Tạo header bảng
            this.createTableHeader(commonProductType, 'oligo-table-header', showActions);
            
            sequenceTable.setAttribute('data-oligo-table-type', commonProductType);
            
            // Tạo các row dữ liệu với cùng cấu trúc
            sequences.forEach((seq, index) => {
                const row = document.createElement('tr');
                row.setAttribute('data-index', index);
                row.innerHTML = this.createTableRow(seq, index, commonProductType, showActions);
                tableBody.appendChild(row);
            });
        } else {
            sequenceTable.style.display = 'none';
            sequenceTable.removeAttribute('data-oligo-table-type');
        }
    }

    /**
     * Force refresh bảng với debug logging
     */
    forceRefreshTable(sequences, tableId = 'oligo-table-body') {
        
        if (sequences && sequences.length > 0) {
            sequences.forEach((seq, index) => {
            });
        }
        
        this.updateOligoTable(sequences, tableId);
    }

    /**
     * Cập nhật bảng giỏ hàng oligo
     */
    updateCartTable(sequences, tableId = 'oligo-cart-table') {
        const tableBody = document.getElementById(tableId);
        if (!tableBody) return;
        
        if (sequences && sequences.length > 0) {
            // Tạo header bảng dựa trên loại oligo đầu tiên
            this.createTableHeader(sequences[0].oligoType, 'oligo-cart-header');
            
            tableBody.innerHTML = '';
            
            // Tạo các row dữ liệu (sẽ được cập nhật từ database)
            sequences.forEach((seq, index) => {
                const row = document.createElement('tr');
                const productType = 'standard'; // Sẽ được cập nhật từ database
                row.innerHTML = this.createTableRow(seq, index, productType);
                tableBody.appendChild(row);
            });
        }
    }

    /**
     * Debug method để so sánh dữ liệu
     */
    debugDataComparison(originalData, cartData) {
        console.log('🔍 Data Comparison Debug:');
        console.log('📥 Original Data (before add to cart):', originalData);
        console.log('📤 Cart Data (after add to cart):', cartData);
        
        if (originalData && cartData) {
            const fields = ['name', 'sequence', 'oligoType', 'oligoForm', 'modified5prime', 'modified3prime', 
                          'five_prime_mod', 'three_prime_mod', 'unitPrice', 'totalPrice', 'surcharge', 'od', 'purity'];
            
            fields.forEach(field => {
                const original = originalData[field];
                const cart = cartData[field];
                
                if (original !== cart) {
                    console.warn(`⚠️ Field '${field}' mismatch:`, {
                        original: original,
                        cart: cart
                    });
                }
            });
        }
    }

    /**
     * Validate data structure
     */
    validateDataStructure(sequences, productType) {
        const config = this.tableConfigs[productType];
        if (!config) {
            console.error('❌ Invalid productType:', productType);
            return false;
        }

        const requiredFields = config.columns;
        const missingFields = [];

        sequences.forEach((seq, index) => {
            requiredFields.forEach(field => {
                // Check for field existence with fallbacks
                const hasField = this.hasFieldWithFallback(seq, field);
                if (!hasField) {
                    missingFields.push(`Sequence ${index + 1}: missing field '${field}'`);
                }
            });
        });

        if (missingFields.length > 0) {
            console.warn('⚠️ Missing fields detected:', missingFields);
            return false;
        }

        return true;
    }

    /**
     * Check if sequence has field with fallback options
     */
    hasFieldWithFallback(sequence, field) {
        const fallbacks = {
            'modified5prime': ['modified5prime', 'five_prime_mod', 'fluorescence'],
            'modified3prime': ['modified3prime', 'three_prime_mod'],
            'oligoForm': ['oligoForm', 'oligo_form'],
            'oligoType': ['oligoType', 'oligo_type', 'oligoTypeName'],
            'unitPrice': ['unitPrice', 'unit_price'],
            'totalPrice': ['totalPrice', 'total_price'],
            'sequencePrice': ['sequencePrice', 'sequence_price', 'basePrice', 'base_price'],
            'modifiedPrice': ['modifiedPrice', 'modified_price'],
            'probe': ['probe', 'probe_type'],
            'position': ['position'],
            'fluorescence': ['fluorescence', 'modified5prime', 'five_prime_mod'],
            'output_amount': ['output_amount', 'outputAmount'],
            'customization': ['customization'],
            'od': ['od'],
            'purity': ['purity'],
            'tat': ['tat'],
            'yield': ['yield']
        };

        const fieldsToCheck = fallbacks[field] || [field];
        return fieldsToCheck.some(f => sequence.hasOwnProperty(f) && sequence[f] !== undefined && sequence[f] !== null);
    }
}

