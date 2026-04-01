@extends('frontend.homepage.layout')
@section('content')
<div class="container my-order-container">
    <div class="row">
        <div class="col-12">
            <div class="order-section">
                {{-- Breadcrumb --}}
                <div style="margin-bottom: 20px;">
                    <a href="{{ route('my-order.index.html') }}" style="color: #72ACD6; text-decoration: none;">
                        <i class="fa fa-arrow-left"></i> {{ __('messages.order_detail.back_to_orders') }}
                    </a>
                    <span style="margin: 0 10px; color: #999;">/</span>
                    <a href="{{ route('my-order.detail', $order->code) }}" style="color: #72ACD6; text-decoration: none;">
                        {{ __('messages.order_detail.order_with_code', ['code' => $order->code ?? $order->id]) }}
                    </a>
                    <span style="margin: 0 10px; color: #999;">/</span>
                    <span style="color: #666;">{{ __('messages.order_detail.oligo_detail_short') }}</span>
                </div>

                {{-- Header --}}
                <div class="ibox">
                    <div class="ibox-title" style="background: #EEFFFF; border-bottom: 2px solid #72ACD6;">
                        <h2 style="margin: 0; color: #0D0C55; font-family: 'Montserrat', sans-serif; font-weight: 700;">
                            <i class="fa fa-dna" style="color: #72ACD6; margin-right: 10px;"></i>
                            {{ __('messages.order_detail.oligo_sequences_detail') }}
                        </h2>
                        <div style="margin-top: 10px; color: #666; font-size: 14px;">
                            <div><strong>{{ __('messages.order_detail.order_label') }}:</strong> #{{ $order->code ?? $order->id }}</div>
                            <div><strong>{{ __('messages.order_detail.product_label') }}:</strong> {{ $productName }}</div>
                            <div><strong>{{ __('messages.order_detail.product_type_label') }}:</strong> <span class="badge badge-primary">{{ $productType }}</span></div>
                        </div>
                    </div>
                </div>

                {{-- Summary Statistics --}}
                @if(!empty($oligoDetails) && count($oligoDetails) > 0)
                <div class="oligo-summary" style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #72ACD6; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <div class="row">
                        <div class="col-md-4">
                            <p style="margin-bottom: 8px;"><strong>{{ __('messages.order_detail.total_oligos') }}:</strong> 
                                <span style="color: #72ACD6; font-size: 1.2em; font-weight: 600;">{{ $stats['total_sequences'] }}</span>
                            </p>
                            @if($stats['avg_length'] > 0)
                            <p style="margin-bottom: 8px;"><strong>{{ __('messages.order_detail.avg_length') }}:</strong> 
                                <span style="color: #0D0C55;">{{ $stats['avg_length'] }} {{ __('messages.order_detail.bases') }}</span>
                            </p>
                            @endif
                            <p style="margin-bottom: 0;"><strong>{{ __('messages.order_detail.product_type') }}:</strong> 
                                <span class="badge badge-primary">{{ $tableProductType }}</span>
                            </p>
                        </div>
                        
                        <div class="col-md-4">
                            <p style="margin-bottom: 8px;"><strong>{{ __('messages.order_detail.sequence_price') }}:</strong> 
                                <span style="color: #0D0C55;">{{ number_format($stats['total_base_price']) }}₫</span>
                            </p>
                            @if($stats['total_surcharge'] > 0)
                            <p style="margin-bottom: 8px;"><strong>Phụ phí:</strong> 
                                <span style="color: #F4763E;">{{ number_format($stats['total_surcharge']) }}₫</span>
                            </p>
                            @endif
                        </div>
                        
                        <div class="col-md-4" style="text-align: right;">
                            <p style="margin-bottom: 10px; color: #666; font-size: 14px;">{{ __('messages.order_detail.total_amount_label') }}</p>
                            <p style="font-size: 2em; color: #0D0C55; font-weight: bold; margin: 0; line-height: 1.2;">
                                {{ number_format($stats['total_amount']) }}<span style="font-size: 0.6em;">₫</span>
                            </p>
                            <p style="margin-top: 5px; color: #999; font-size: 0.9em;">
                                ({{ __('messages.order_detail.includes_surcharge') }})
                            </p>
                        </div>
                    </div>
                </div>
                @endif

                {{-- Oligo Table --}}
                <div class="ibox">
                    <div class="ibox-title" style="background: #EEFFFF; border-bottom: 2px solid #72ACD6;">
                        <h5 style="margin: 0; color: #0D0C55; font-weight: 600;">
                            <i class="fa fa-table" style="color: #72ACD6; margin-right: 8px;"></i>
                            {{ __('messages.order_detail.oligo_sequences_list') }}
                        </h5>
                    </div>
                    <div class="ibox-content">
                        <div class="oligo-table-wrapper" style="overflow-x: auto; width: 100%;">
                            <table class="oligo-table" id="oligo-sequence-table">
                                <thead id="oligo-table-header">
                                    <!-- Header sẽ được tạo bởi JavaScript -->
                                </thead>
                                <tbody id="oligo-table-body">
                                    <!-- Body sẽ được tạo bởi JavaScript -->
                                    @if(empty($oligoDetails) || count($oligoDetails) === 0)
                                        <tr>
                                            <td colspan="12" class="text-center text-muted" style="padding: 40px;">
                                                <i class="fa fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                                                <h5>{{ __('messages.order_detail.no_oligo_data') }}</h5>
                                                <p class="text-muted">
                                                    {{ __('messages.order_detail.no_oligo_for_product') }}
                                                </p>
                                            </td>
                                        </tr>
                                    @else
                                        <!-- Placeholder để JavaScript render vào -->
                                        <tr>
                                            <td colspan="12" class="text-center text-muted" style="padding: 20px;">
                                                <i class="fa fa-spinner fa-spin"></i> {{ __('messages.order_detail.loading_data') }}
                                            </td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>

                        {{-- Info về số lượng sequences --}}
                        @if(!empty($oligoDetails) && count($oligoDetails) > 0)
                        <div style="margin-top: 20px; padding: 15px; background: #ffffff; border: 1px solid #dee2e6; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                            <div style="font-size: 15px; color: #495057; font-weight: 500; text-align: center;">
                                📊 {{ __('messages.order_detail.showing_sequences', ['count' => count($oligoDetails)]) }}
                            </div>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Plate Grid cho Genomic Plate --}}
                @php
                    $productTypeLower = strtolower($productType ?? '');
                    $isGenomicPlate = in_array($productTypeLower, ['genomic-plate', 'gspga', 'genomic']);
                @endphp
                @if($isGenomicPlate)
                <div class="ibox">
                    <div class="ibox-title" style="background: #EEFFFF; border-bottom: 2px solid #72ACD6;">
                        <h5 style="margin: 0; color: #0D0C55; font-weight: 600;">
                            <i class="fa fa-th" style="color: #72ACD6; margin-right: 8px;"></i>
                            {{ __('messages.order_detail.plate_grid') }}
                        </h5>
                    </div>
                    <div class="ibox-content">
                        <div id="plates-container-frontend" style="margin: 20px 0;"></div>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Script section - Load trong content để đảm bảo script chạy --}}
<script src="{{ asset('js/oligo-table-manager.js') }}"></script>
<script>
    console.log('🚀 Script loaded - Starting oligo detail page initialization...');
    
    document.addEventListener('DOMContentLoaded', function() {
        console.log('📄 DOM Content Loaded - Initializing table...');
        
        // Khởi tạo OligoTableManager với error handling (giống cart-details)
        try {
            if (typeof OligoTableManager !== 'undefined') {
                window.oligoTableManager = new OligoTableManager();
                console.log('✅ OligoTableManager initialized successfully');
            } else {
                console.error('❌ OligoTableManager class not found');
                // Fallback: hiển thị bảng đơn giản
                showFallbackTable();
                return;
            }
        } catch (error) {
            console.error('❌ Error initializing OligoTableManager:', error);
            showFallbackTable();
            return;
        }

        // Đồng bộ header bảng theo locale hiện tại (tránh lẫn VI/EN).
        const isEnLocale = @json(app()->getLocale() === 'en');
        if (window.oligoTableManager && window.oligoTableManager.tableConfigs) {
            const viHeaders = {
                standard: ['№', 'TÊN', 'CHUỖI TRÌNH TỰ', 'ĐỘ DÀI', 'OD', 'DẠNG OLIGO', 'TÙY CHỈNH', 'ĐƠN GIÁ', 'PHỤ PHÍ', 'THÀNH TIỀN', 'LOẠI OLIGO'],
                genomic: ['№', 'TÊN', 'CHUỖI TRÌNH TỰ', 'ĐỘ DÀI', 'OD', 'DẠNG OLIGO', 'TÙY CHỈNH', 'ĐƠN GIÁ', 'PHỤ PHÍ', 'THÀNH TIỀN', 'VỊ TRÍ', 'LOẠI OLIGO'],
                endo_exo: ['№', 'TÊN', '5\' MODIFICATION', 'CHUỖI TRÌNH TỰ', '3\' MODIFICATION', 'ĐỘ DÀI', 'OD', 'GIÁ TRÌNH TỰ', 'GIÁ MODIFICATION', 'PHỤ PHÍ', 'THÀNH TIỀN', 'LOẠI OLIGO'],
                single_fluor: ['№', 'TÊN', 'CHUỖI TRÌNH TỰ', 'FLUORESCENCE', 'ĐỘ DÀI', 'OD', 'DẠNG OLIGO', 'GIÁ TRÌNH TỰ', 'GIÁ FLUOR', 'PHỤ PHÍ', 'THÀNH TIỀN', 'LOẠI OLIGO'],
                probe: ['№', 'TÊN', 'CHUỖI TRÌNH TỰ', 'PROBE', 'ĐỘ DÀI', 'OD', 'GIÁ TRÌNH TỰ', 'GIÁ PROBE', 'PHỤ PHÍ', 'THÀNH TIỀN', 'LOẠI OLIGO'],
            };
            const enHeaders = {
                standard: ['No', 'NAME', 'SEQUENCE', 'LENGTH', 'OD', 'OLIGO FORM', 'CUSTOMIZATION', 'UNIT PRICE', 'SURCHARGE', 'TOTAL', 'OLIGO TYPE'],
                genomic: ['No', 'NAME', 'SEQUENCE', 'LENGTH', 'OD', 'OLIGO FORM', 'CUSTOMIZATION', 'UNIT PRICE', 'SURCHARGE', 'TOTAL', 'POSITION', 'OLIGO TYPE'],
                endo_exo: ['No', 'NAME', '5\' MODIFICATION', 'SEQUENCE', '3\' MODIFICATION', 'LENGTH', 'OD', 'SEQUENCE PRICE', 'MODIFICATION PRICE', 'SURCHARGE', 'TOTAL', 'OLIGO TYPE'],
                single_fluor: ['No', 'NAME', 'SEQUENCE', 'FLUORESCENCE', 'LENGTH', 'OD', 'OLIGO FORM', 'SEQUENCE PRICE', 'FLUOR PRICE', 'SURCHARGE', 'TOTAL', 'OLIGO TYPE'],
                probe: ['No', 'NAME', 'SEQUENCE', 'PROBE', 'LENGTH', 'OD', 'SEQUENCE PRICE', 'PROBE PRICE', 'SURCHARGE', 'TOTAL', 'OLIGO TYPE'],
            };

            const localized = isEnLocale ? enHeaders : viHeaders;
            Object.keys(window.oligoTableManager.tableConfigs).forEach((type) => {
                if (localized[type]) {
                    window.oligoTableManager.tableConfigs[type].headers = localized[type];
                } else {
                    window.oligoTableManager.tableConfigs[type].headers = localized.standard;
                }
            });
        }
        
        // Dữ liệu oligo từ PHP (giống cart-details)
        const oligoData = @json($oligoDetails ?? []);
        const cartProductType = '{{ $productType }}';
        const cartOligoType = '{{ $oligoType ?? "Premium" }}';
        
        console.log('🔍 Order Oligo Detail Debug:', {
            oligoData: oligoData,
            productType: cartProductType,
            oligoType: cartOligoType,
            dataLength: oligoData ? oligoData.length : 0,
            isArray: Array.isArray(oligoData)
        });

        if (oligoData && oligoData.length > 0) {
            // ✅ SỬ DỤNG PRODUCT TYPE TỪ PHP (đã được xác định chính xác từ backend)
            // Sử dụng logic giống cart-details.blade.php
            let tableProductType = cartProductType.toLowerCase().replace('-', '_');
            
            // Kiểm tra các giá trị đặc biệt
            const productTypeLower = cartProductType.toLowerCase();
            
            // Map product type về đúng format của OligoTableManager (giống cart-details)
            const productTypeMapping = {
                'premium': 'premium',
                'hiod': 'hiod',
                'long': 'long',
                'genomic': 'genomic',
                'gspga': 'genomic',  // GSPGA uses genomic config (with position column)
                'genomic-plate': 'genomic',  // Genomic Plate also uses genomic config
                'osp': 'osp',
                'endo-exo': 'endo_exo',
                'endo_exo': 'endo_exo',
                'single-fluorescence': 'single_fluor',
                'single_fluor': 'single_fluor',
                'taqman': 'probe',
                'taqman-probe': 'probe',
                'probe': 'probe'
            };
            
            // Sử dụng mapping nếu có, nếu không thì kiểm tra keywords (giống cart-details)
            if (productTypeMapping[productTypeLower]) {
                tableProductType = productTypeMapping[productTypeLower];
            } else if (productTypeLower.includes('endo') || productTypeLower.includes('exo')) {
                tableProductType = 'endo_exo';
            } else if (productTypeLower.includes('single') || productTypeLower.includes('fluor')) {
                tableProductType = 'single_fluor';
            } else if (productTypeLower.includes('probe') || productTypeLower.includes('taqman')) {
                tableProductType = 'probe';
            } else {
                // Final fallback
                tableProductType = 'standard';
            }
            
            console.log('🔍 Order Oligo Detail Product Type Detection:', {
                phpProductType: cartProductType,
                phpOligoType: cartOligoType,
                detectedTableType: tableProductType,
                firstSequence: oligoData[0] ? {
                    name: oligoData[0].name,
                    oligoType: oligoData[0].oligoType,
                    oligoForm: oligoData[0].oligoForm,
                    modified5prime: oligoData[0].modified5prime,
                    modified3prime: oligoData[0].modified3prime,
                    probe: oligoData[0].probe,
                    od: oligoData[0].od,
                    purity: oligoData[0].purity,
                    customization: oligoData[0].customization
                } : null
            });
            
            // Kiểm tra xem tableConfig có tồn tại không
            if (!window.oligoTableManager.tableConfigs[tableProductType]) {
                console.warn('⚠️ Table config not found for type:', tableProductType, '- Using standard');
                tableProductType = 'standard';
            }
            
            // Xóa placeholder "Đang tải dữ liệu" trước khi render
            const tableBody = document.getElementById('oligo-table-body');
            if (tableBody) {
                const placeholder = tableBody.querySelector('tr td[colspan]');
                if (placeholder) {
                    tableBody.innerHTML = ''; // Xóa placeholder trước khi JS render
                    console.log('✅ Placeholder removed');
                }
            }
            
            // Tạo header bảng với product type đúng (không hiển thị cột thao tác)
            window.oligoTableManager.createTableHeader(tableProductType, 'oligo-table-header', false);
            console.log('✅ Table header created');
            
            // Cập nhật bảng với product type đúng (không hiển thị cột thao tác)
            window.oligoTableManager.updateOligoTable(oligoData, 'oligo-table-body', tableProductType, false);
            console.log('✅ Table body updated');
            
            console.log('✅ Order oligo detail table created:', {
                productType: tableProductType,
                sequencesCount: oligoData.length,
                tableConfig: window.oligoTableManager.tableConfigs[tableProductType],
                headerElement: document.getElementById('oligo-table-header'),
                bodyElement: document.getElementById('oligo-table-body')
            });
            
            // ✅ Render plate grid SAU KHI bảng đã render xong (nếu là Genomic Plate)
            @if($isGenomicPlate)
            setTimeout(() => {
                if (productTypeLower === 'genomic-plate' || productTypeLower === 'gspga' || productTypeLower === 'genomic') {
                    renderFrontendPlates(oligoData);
                }
            }, 100); // Delay 100ms để đảm bảo bảng đã render xong
            @endif
        } else {
            console.log('⚠️ No oligo data found');
            // Xóa placeholder nếu không có dữ liệu
            const tableBody = document.getElementById('oligo-table-body');
            if (tableBody) {
                tableBody.innerHTML = `
                    <tr>
                        <td colspan="12" class="text-center text-muted" style="padding: 40px;">
                            <i class="fa fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                            <h5>{{ __('messages.order_detail.no_oligo_data') }}</h5>
                            <p class="text-muted">
                                {{ __('messages.order_detail.no_oligo_for_product') }}
                            </p>
                        </td>
                    </tr>
                `;
            }
        }
        
        // Fallback function nếu OligoTableManager không hoạt động
        function showFallbackTable() {
            const oligoData = @json($oligoDetails ?? []);
            
            if (!oligoData || oligoData.length === 0) {
                console.log('No oligo data for fallback table');
                return;
            }
            
            const tableHeader = document.getElementById('oligo-table-header');
            const tableBody = document.getElementById('oligo-table-body');
            
            if (!tableHeader || !tableBody) {
                console.error('Table elements not found');
                return;
            }
            
            // Simple fallback header
            tableHeader.innerHTML = `
                <tr>
                    <th class="oligo-th">№</th>
                    <th class="oligo-th">{{ __('messages.order_detail.name') }}</th>
                    <th class="oligo-th">{{ __('messages.order_detail.sequence') }}</th>
                    <th class="oligo-th">{{ __('messages.order_detail.length') }}</th>
                    <th class="oligo-th">{{ __('messages.order_detail.oligo_type') }}</th>
                    <th class="oligo-th">{{ __('messages.order_detail.oligo_form') }}</th>
                    <th class="oligo-th">{{ __('messages.order_detail.amount') }}</th>
                </tr>
            `;
            
            // Simple fallback body
            tableBody.innerHTML = '';
            oligoData.forEach((seq, index) => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${index + 1}</td>
                    <td>${seq.name || 'N/A'}</td>
                    <td style="font-family: monospace; word-break: break-all;">${seq.sequenceWithS || seq.sequence || 'N/A'}</td>
                    <td>${seq.length || 'N/A'}</td>
                    <td>${seq.oligoType || 'N/A'}</td>
                    <td>${seq.oligoForm || 'N/A'}</td>
                    <td style="font-weight: bold; color: #dc3545;">${seq.totalPrice ? seq.totalPrice.toLocaleString() : '0'}₫</td>
                `;
                tableBody.appendChild(row);
            });
            
            console.log('✅ Fallback table created with', oligoData.length, 'sequences');
        }

        // ✅ Function để render plate grid từ order data (giống cart-details)
        @if($isGenomicPlate)
        function renderFrontendPlates(oligoData) {
            const container = document.getElementById('plates-container-frontend');
            if (!container) {
                console.log('⚠️ Plate container not found');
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
            
            // Nếu không có position, tính dựa trên số lượng sequences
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
                    
                    for (let colIdx = 0; colIdx < cols.length && seqIdx < oligoData.length; colIdx++) {
                        for (let rowIdx = 0; rowIdx < rows.length && seqIdx < oligoData.length; rowIdx++) {
                            const wellId = `${rows[rowIdx]}${cols[colIdx]}`;
                            plates[plateIdx][wellId] = oligoData[seqIdx];
                            seqIdx++;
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
                        <span style="font-weight: bold; font-size: 16px;">{{ __('order.backend.create.plate_add_label') }}</span>
                        <span style="font-weight: bold; font-size: 20px; color: #007bff;">${plateNum}</span>
                    </div>
                    ${generate96WellPlateForFrontend(parseInt(plateNum), plateData)}
                `;
                
                container.appendChild(plateDiv);
            });
        }
        
        // ✅ Function để generate 96-well plate grid
        function generate96WellPlateForFrontend(plateNumber, plateData) {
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
        @endif
    });
</script>

@endsection

@section('css')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=SVN-Shape&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<style>
    /* Fonts */
    * {
        font-family: 'SVN-Shape', sans-serif;
    }
    
    /* Container styling */
    .my-order-container {
        max-width: 1400px;
        margin: 0 auto 50px auto;
        padding: 0 30px 80px 30px !important;
    }
    
    .order-section {
        background-color: #fff;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    
    .ibox {
        background-color: #fff;
        border: 1px solid #ddd;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        margin-bottom: 20px;
    }
    
    .ibox-title {
        padding: 15px 20px;
        border-top-left-radius: 8px;
        border-top-right-radius: 8px;
    }
    
    .ibox-content {
        padding: 20px;
    }
    
    .oligo-table-wrapper {
        width: 100%;
        margin: 20px 0;
        overflow: visible; /* Bỏ scroll ngang */
    }
    
    .oligo-table {
        width: 100%;
        max-width: 100%;
        border-collapse: collapse;
        background: #fff;
        font-size: 14px;
        table-layout: fixed;
        word-wrap: break-word;
    }
    
    /* ⭐ CỐ ĐỊNH WIDTH CHO TỪNG CỘT - Chuẩn Desktop */
    .oligo-table th:nth-child(1),
    .oligo-table td:nth-child(1) {
        width: 50px; /* № */
    }
    
    .oligo-table th:nth-child(2),
    .oligo-table td:nth-child(2) {
        width: 120px; /* TÊN */
    }
    
    .oligo-table th:nth-child(3),
    .oligo-table td:nth-child(3) {
        width: 180px; /* CHUỖI TRÌNH TỰ */
    }
    
    .oligo-table th:nth-child(4),
    .oligo-table td:nth-child(4) {
        width: 70px; /* ĐỘ DÀI */
    }
    
    .oligo-table th:nth-child(5),
    .oligo-table td:nth-child(5) {
        width: 70px; /* OD hoặc modification */
    }
    
    .oligo-table th:nth-child(6),
    .oligo-table td:nth-child(6) {
        width: 100px; /* DẠNG OLIGO */
    }
    
    .oligo-table th:nth-child(7),
    .oligo-table td:nth-child(7) {
        width: 110px; /* TÙY CHỈNH */
    }
    
    .oligo-table th:nth-child(8),
    .oligo-table td:nth-child(8) {
        width: 90px; /* ĐƠN GIÁ */
    }
    
    .oligo-table th:nth-child(9),
    .oligo-table td:nth-child(9) {
        width: 90px; /* PHỤ PHÍ */
    }
    
    .oligo-table th:nth-child(10),
    .oligo-table td:nth-child(10) {
        width: 110px; /* THÀNH TIỀN */
    }
    
    .oligo-table th:nth-child(11),
    .oligo-table td:nth-child(11) {
        width: 130px; /* LOẠI OLIGO */
    }
    
    .oligo-table th {
        background: #f8f9fa;
        color: #333;
        font-weight: 600;
        padding: 12px 6px;
        text-align: center;
        border: 1px solid #ddd;
        font-size: 12px;
        white-space: normal;
        word-wrap: break-word;
        line-height: 1.3;
    }
    
    .oligo-table td {
        padding: 10px 6px;
        text-align: center;
        vertical-align: middle;
        border: 1px solid #ddd;
        font-size: 12px;
        word-wrap: break-word;
        overflow-wrap: break-word;
    }
    
    .oligo-table tbody tr {
        border-bottom: 1px solid #ddd;
    }
    
    .oligo-table tbody tr:hover {
        background: #f5f5f5;
    }
    
    .oligo-table tbody tr:nth-child(even) {
        background: #fafafa;
    }
    
    /* Sequence column styling */
    .oligo-table td:nth-child(3) {
        text-align: left;
        font-family: 'Courier New', monospace;
        font-size: 11px;
        background: #f8f9fa;
        color: #333;
        word-break: break-all;
        padding: 8px 4px;
        line-height: 1.3;
    }
    
    .badge {
        display: inline-block;
        padding: 4px 8px;
        font-size: 12px;
        font-weight: 500;
        border-radius: 4px;
    }
    
    .badge-primary {
        background-color: #72ACD6;
        color: white;
    }
    
    /* Responsive Breakpoints - Chuẩn Design System */
    
    /* Laptop - 1025px to 1200px */
    @media (max-width: 1200px) and (min-width: 1025px) {
        .my-order-container {
            padding: 0 25px 80px 25px !important;
        }
        
        .oligo-table {
            font-size: 12px;
        }
        
        /* Giảm width các cột cho Laptop */
        .oligo-table th:nth-child(1), .oligo-table td:nth-child(1) { width: 45px; }
        .oligo-table th:nth-child(2), .oligo-table td:nth-child(2) { width: 110px; }
        .oligo-table th:nth-child(3), .oligo-table td:nth-child(3) { width: 160px; }
        .oligo-table th:nth-child(4), .oligo-table td:nth-child(4) { width: 65px; }
        .oligo-table th:nth-child(5), .oligo-table td:nth-child(5) { width: 65px; }
        .oligo-table th:nth-child(6), .oligo-table td:nth-child(6) { width: 90px; }
        .oligo-table th:nth-child(7), .oligo-table td:nth-child(7) { width: 100px; }
        .oligo-table th:nth-child(8), .oligo-table td:nth-child(8) { width: 85px; }
        .oligo-table th:nth-child(9), .oligo-table td:nth-child(9) { width: 85px; }
        .oligo-table th:nth-child(10), .oligo-table td:nth-child(10) { width: 100px; }
        .oligo-table th:nth-child(11), .oligo-table td:nth-child(11) { width: 120px; }
        
        .oligo-table th,
        .oligo-table td {
            padding: 10px 5px;
            font-size: 11px;
        }
        
        .oligo-table td:nth-child(3) {
            font-size: 10px;
        }
        
        .oligo-summary .row > div {
            font-size: 14px;
        }
    }
    
    /* Tablet - 768px to 1024px */
    @media (max-width: 1024px) and (min-width: 768px) {
        .my-order-container {
            padding: 0 20px 60px 20px !important;
        }
        
        .order-section {
            padding: 15px;
        }
        
        .oligo-table {
            font-size: 11px;
        }
        
        /* Width cố định cho Tablet */
        .oligo-table th:nth-child(1), .oligo-table td:nth-child(1) { width: 40px; }
        .oligo-table th:nth-child(2), .oligo-table td:nth-child(2) { width: 100px; }
        .oligo-table th:nth-child(3), .oligo-table td:nth-child(3) { width: 140px; }
        .oligo-table th:nth-child(4), .oligo-table td:nth-child(4) { width: 60px; }
        .oligo-table th:nth-child(5), .oligo-table td:nth-child(5) { width: 60px; }
        .oligo-table th:nth-child(6), .oligo-table td:nth-child(6) { width: 85px; }
        .oligo-table th:nth-child(7), .oligo-table td:nth-child(7) { width: 90px; }
        .oligo-table th:nth-child(8), .oligo-table td:nth-child(8) { width: 80px; }
        .oligo-table th:nth-child(9), .oligo-table td:nth-child(9) { width: 80px; }
        .oligo-table th:nth-child(10), .oligo-table td:nth-child(10) { width: 95px; }
        .oligo-table th:nth-child(11), .oligo-table td:nth-child(11) { width: 110px; }
        
        .oligo-table th,
        .oligo-table td {
            padding: 8px 4px;
            font-size: 10px;
        }
        
        .oligo-table td:nth-child(3) {
            font-size: 9px;
        }
        
        /* Summary statistics - giữ 3 cột nhưng responsive */
        .oligo-summary .row {
            gap: 10px;
        }
        
        .oligo-summary .row > div {
            font-size: 13px;
        }
        
        .oligo-summary .row > div:last-child {
            text-align: center !important;
        }
        
        .ibox-title h2 {
            font-size: 22px !important;
        }
        
        .ibox-title h5 {
            font-size: 16px !important;
        }
    }
    
    /* Mobile Large - 480px to 768px */
    @media (max-width: 768px) {
        .my-order-container {
            padding: 0 15px 50px 15px !important;
            margin-bottom: 30px;
        }
        
        .order-section {
            padding: 12px;
        }
        
        /* Breadcrumb responsive */
        .order-section > div:first-child {
            font-size: 13px;
            line-height: 1.6;
        }
        
        .order-section > div:first-child a,
        .order-section > div:first-child span {
            display: inline-block;
            margin: 2px 0;
        }
        
        /* Header responsive */
        .ibox-title h2 {
            font-size: 18px !important;
        }
        
        .ibox-title h5 {
            font-size: 14px !important;
        }
        
        .ibox-title .fa {
            font-size: 16px;
        }
        
        .ibox-title > div {
            font-size: 13px !important;
        }
        
        /* Summary statistics - chuyển thành 1 cột */
        .oligo-summary {
            padding: 15px;
        }
        
        .oligo-summary .row {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .oligo-summary .row > div {
            width: 100% !important;
            text-align: center !important;
        }
        
        .oligo-summary .row > div:last-child p:nth-child(2) {
            font-size: 1.5em !important;
        }
        
        /* Table responsive */
        .oligo-table {
            font-size: 10px;
        }
        
        /* Width cố định cho Mobile Large */
        .oligo-table th:nth-child(1), .oligo-table td:nth-child(1) { width: 35px; }
        .oligo-table th:nth-child(2), .oligo-table td:nth-child(2) { width: 85px; }
        .oligo-table th:nth-child(3), .oligo-table td:nth-child(3) { width: 120px; }
        .oligo-table th:nth-child(4), .oligo-table td:nth-child(4) { width: 50px; }
        .oligo-table th:nth-child(5), .oligo-table td:nth-child(5) { width: 50px; }
        .oligo-table th:nth-child(6), .oligo-table td:nth-child(6) { width: 75px; }
        .oligo-table th:nth-child(7), .oligo-table td:nth-child(7) { width: 80px; }
        .oligo-table th:nth-child(8), .oligo-table td:nth-child(8) { width: 70px; }
        .oligo-table th:nth-child(9), .oligo-table td:nth-child(9) { width: 70px; }
        .oligo-table th:nth-child(10), .oligo-table td:nth-child(10) { width: 85px; }
        .oligo-table th:nth-child(11), .oligo-table td:nth-child(11) { width: 100px; }
        
        .oligo-table th,
        .oligo-table td {
            padding: 8px 3px;
            font-size: 9px;
        }
        
        .oligo-table td:nth-child(3) {
            font-size: 8px;
            padding: 6px 3px;
        }
        
        /* Ibox content */
        .ibox-content {
            padding: 12px;
        }
        
        .ibox {
            margin-bottom: 15px;
        }
        
        /* Info box */
        .ibox-content > div[style*="margin-top: 20px"] {
            margin-top: 15px !important;
            padding: 12px !important;
            font-size: 13px !important;
        }
        
        /* Plate container */
        .plate-container {
            padding: 10px !important;
        }
        
        .plate-grid {
            font-size: 10px !important;
        }
        
        .plate-well {
            min-width: 32px !important;
            min-height: 32px !important;
            font-size: 9px !important;
        }
    }
    
    /* Mobile Small - Below 480px */
    @media (max-width: 480px) {
        .my-order-container {
            padding: 0 12px 50px 12px !important;
            margin-bottom: 20px;
        }
        
        .order-section {
            padding: 10px;
            border-radius: 6px;
        }
        
        /* Breadcrumb - stack vertically */
        .order-section > div:first-child {
            font-size: 12px;
            line-height: 1.8;
        }
        
        .order-section > div:first-child a,
        .order-section > div:first-child span {
            display: block;
            margin: 4px 0;
        }
        
        /* Header responsive */
        .ibox-title {
            padding: 12px 15px;
        }
        
        .ibox-title h2 {
            font-size: 16px !important;
            line-height: 1.3;
        }
        
        .ibox-title h5 {
            font-size: 13px !important;
        }
        
        .ibox-title .fa {
            font-size: 14px;
            margin-right: 6px !important;
        }
        
        .ibox-title > div {
            font-size: 12px !important;
            margin-top: 8px !important;
        }
        
        .ibox-title > div > div {
            margin-bottom: 4px;
        }
        
        /* Summary statistics - single column với spacing nhỏ */
        .oligo-summary {
            padding: 12px;
            margin-bottom: 15px;
        }
        
        .oligo-summary .row {
            gap: 12px;
        }
        
        .oligo-summary .row > div p {
            margin-bottom: 6px !important;
            font-size: 13px !important;
        }
        
        .oligo-summary .row > div:last-child p:nth-child(2) {
            font-size: 1.3em !important;
        }
        
        /* Table - siêu compact */
        .oligo-table-wrapper {
            margin: 15px 0;
        }
        
        .oligo-table {
            font-size: 9px;
        }
        
        /* Width cố định cho Mobile Small */
        .oligo-table th:nth-child(1), .oligo-table td:nth-child(1) { width: 30px; }
        .oligo-table th:nth-child(2), .oligo-table td:nth-child(2) { width: 75px; }
        .oligo-table th:nth-child(3), .oligo-table td:nth-child(3) { width: 100px; }
        .oligo-table th:nth-child(4), .oligo-table td:nth-child(4) { width: 45px; }
        .oligo-table th:nth-child(5), .oligo-table td:nth-child(5) { width: 45px; }
        .oligo-table th:nth-child(6), .oligo-table td:nth-child(6) { width: 65px; }
        .oligo-table th:nth-child(7), .oligo-table td:nth-child(7) { width: 70px; }
        .oligo-table th:nth-child(8), .oligo-table td:nth-child(8) { width: 65px; }
        .oligo-table th:nth-child(9), .oligo-table td:nth-child(9) { width: 65px; }
        .oligo-table th:nth-child(10), .oligo-table td:nth-child(10) { width: 75px; }
        .oligo-table th:nth-child(11), .oligo-table td:nth-child(11) { width: 90px; }
        
        .oligo-table th,
        .oligo-table td {
            padding: 6px 2px;
            font-size: 8px;
        }
        
        .oligo-table th {
            font-size: 8px;
        }
        
        .oligo-table td:nth-child(3) {
            font-size: 7px;
            padding: 5px 2px;
        }
        
        /* Ibox content */
        .ibox-content {
            padding: 10px;
        }
        
        .ibox {
            margin-bottom: 12px;
            border-radius: 6px;
        }
        
        /* Info box */
        .ibox-content > div[style*="margin-top: 20px"] {
            margin-top: 12px !important;
            padding: 10px !important;
            font-size: 12px !important;
        }
        
        /* Badge */
        .badge {
            padding: 3px 6px;
            font-size: 10px;
        }
        
        /* Plate container - siêu compact */
        .plate-container {
            padding: 8px !important;
            margin: 15px 0 !important;
        }
        
        .plate-title {
            font-size: 14px !important;
            margin-bottom: 8px !important;
        }
        
        .plate-title span:last-child {
            font-size: 16px !important;
        }
        
        .plate-grid {
            font-size: 8px !important;
            gap: 0.5px !important;
        }
        
        .plate-well {
            min-width: 28px !important;
            min-height: 28px !important;
            font-size: 8px !important;
            padding: 1px !important;
        }
        
        .plate-label {
            padding: 2px !important;
            font-size: 9px !important;
        }
    }
    
    /* Extra Small Mobile - Below 360px */
    @media (max-width: 360px) {
        .oligo-table {
            font-size: 8px;
        }
        
        /* Width cố định cho Extra Small */
        .oligo-table th:nth-child(1), .oligo-table td:nth-child(1) { width: 28px; }
        .oligo-table th:nth-child(2), .oligo-table td:nth-child(2) { width: 65px; }
        .oligo-table th:nth-child(3), .oligo-table td:nth-child(3) { width: 85px; }
        .oligo-table th:nth-child(4), .oligo-table td:nth-child(4) { width: 40px; }
        .oligo-table th:nth-child(5), .oligo-table td:nth-child(5) { width: 40px; }
        .oligo-table th:nth-child(6), .oligo-table td:nth-child(6) { width: 60px; }
        .oligo-table th:nth-child(7), .oligo-table td:nth-child(7) { width: 65px; }
        .oligo-table th:nth-child(8), .oligo-table td:nth-child(8) { width: 60px; }
        .oligo-table th:nth-child(9), .oligo-table td:nth-child(9) { width: 60px; }
        .oligo-table th:nth-child(10), .oligo-table td:nth-child(10) { width: 70px; }
        .oligo-table th:nth-child(11), .oligo-table td:nth-child(11) { width: 80px; }
        
        .oligo-table th,
        .oligo-table td {
            padding: 5px 1px;
            font-size: 7px;
        }
        
        .oligo-table td:nth-child(3) {
            font-size: 7px;
        }
        
        .plate-well {
            min-width: 24px !important;
            min-height: 24px !important;
            font-size: 7px !important;
        }
        
        .oligo-summary .row > div:last-child p:nth-child(2) {
            font-size: 1.2em !important;
        }
    }
</style>
@endsection

