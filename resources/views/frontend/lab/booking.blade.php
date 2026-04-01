<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('messages.booking.booking_title') }}</title>
    <link rel="stylesheet" href="{{ asset('frontend/css/phusa-header.css') }}">
    <script src="{{ asset('frontend/resources/library/js/jquery.js') }}"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
            padding-top: 120px; /* Space for fixed header */
            line-height: 1.6;
        }

        .lab-container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .lab-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .lab-title {
            font-size: 2.2rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .lab-subtitle {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .lab-content {
            padding: 30px;
        }

        .lab-form {
            display: flex;
            flex-direction: column;
            gap: 30px;
        }

        .lab-section {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 30px;
            border: 1px solid #e9ecef;
        }

        .lab-section-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .lab-section-number {
            width: 35px;
            height: 35px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 0.9rem;
        }

        .lab-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
        }

        .lab-radio-group {
            display: none;
        }

        .lab-card {
            background: white;
            border: 2px solid #e1e5e9;
            border-radius: 15px;
            padding: 25px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
            position: relative;
        }

        .lab-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            border-color: #667eea;
        }

        .lab-radio-group:checked + .lab-card {
            border-color: #667eea;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
        }

        .lab-card-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }

        .lab-card-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .lab-card-info {
            font-size: 0.9rem;
            opacity: 0.8;
        }

        .lab-card-price {
            font-size: 1.1rem;
            font-weight: 600;
            color: #667eea;
            margin-top: 10px;
        }

        .lab-radio-group:checked + .lab-card .lab-card-price {
            color: white;
        }

        .lab-form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .lab-form-group {
            display: flex;
            flex-direction: column;
        }

        .lab-form-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }

        .lab-form-input,
        .lab-form-select {
            padding: 12px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 10px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
            background: white;
        }

        .lab-form-input:focus,
        .lab-form-select:focus {
            outline: none;
            border-color: #667eea;
        }

        .lab-date-time-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        .lab-date-group,
        .lab-time-group {
            background: white;
            padding: 20px;
            border-radius: 10px;
            border: 2px solid #e1e5e9;
        }

        .lab-date-group h4,
        .lab-time-group h4 {
            margin-bottom: 15px;
            color: #333;
            font-weight: 600;
        }

        .lab-time-slots {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 10px;
        }

        .lab-time-slot {
            background: white;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            padding: 12px 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }

        .lab-time-slot:hover {
            border-color: #667eea;
            background: #f0f3ff;
        }

        .lab-time-slot input[type="radio"] {
            display: none;
        }

        .lab-time-slot input[type="radio"]:checked + .lab-time-content {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 6px;
            padding: 8px;
        }

        .lab-time-slot.booked {
            background: #f8d7da;
            border-color: #dc3545;
            color: #721c24;
            cursor: not-allowed;
        }

        .lab-time-slot.booked:hover {
            background: #f8d7da;
            border-color: #dc3545;
        }

        .lab-personal-info {
            background: white;
            padding: 20px;
            border-radius: 10px;
            border: 2px solid #e1e5e9;
        }

        .lab-summary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 30px;
            margin-top: 20px;
        }

        .lab-summary-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 20px;
            text-align: center;
        }

        .lab-summary-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }

        .lab-summary-item:last-child {
            border-bottom: none;
            font-weight: 600;
            font-size: 1.2rem;
            padding-top: 20px;
        }

        .lab-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 40px;
        }

        .lab-btn {
            padding: 15px 40px;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .lab-btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .lab-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
        }

        .lab-btn-secondary {
            background: #6c757d;
            color: white;
        }

        .lab-btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        .lab-required {
            color: #dc3545;
        }

        .lab-note {
            background: #e3f2fd;
            border: 1px solid #bbdefb;
            border-radius: 8px;
            padding: 15px;
            margin-top: 20px;
            font-size: 0.9rem;
            color: #1976d2;
        }

        .lab-note-icon {
            display: inline-block;
            margin-right: 8px;
        }

        @media (max-width: 768px) {
            .lab-content {
                padding: 20px;
            }
            
            .lab-grid {
                grid-template-columns: 1fr;
            }
            
            .lab-date-time-section {
                grid-template-columns: 1fr;
            }
            
            .lab-time-slots {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .lab-buttons {
                flex-direction: column;
            }
            
            .lab-title {
                font-size: 2rem;
            }
        }

        @media (max-width: 768px) {
            body {
                padding-top: 100px; /* Less space on mobile */
            }
        }
        
        @media (max-width: 480px) {
            body {
                padding: 10px;
                padding-top: 100px; /* Less space on mobile */
            }
            
            .lab-header {
                padding: 30px 20px;
            }
            
            .lab-content {
                padding: 15px;
            }
            
            .lab-section {
                padding: 20px;
            }
            
            .lab-time-slots {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    @include('frontend.component.phusa.header', [
        'menu' => $menu ?? [],
        'system' => $system ?? config('apps.general')
    ])
    
    <div class="lab-container">
        <div class="lab-header">
            <h1 class="lab-title">🔬 {{ __('messages.booking.booking_title') }}</h1>
            <p class="lab-subtitle">{{ __('messages.booking.booking_subtitle') }}</p>
        </div>

        <div class="lab-content">
            <form class="lab-form" method="POST" action="/lab-booking">
                <!-- Bước 1: Chọn địa điểm -->
                <div class="lab-section">
                    <h2 class="lab-section-title">
                        <span class="lab-section-number">1</span>
                        {{ __('messages.booking.select_location') }} <span class="lab-required">*</span>
                    </h2>
                    <div class="lab-grid">
                        <label for="location_1" class="lab-card-label">
                            <input type="radio" id="location_1" name="location_id" value="1" class="lab-radio-group" required>
                            <div class="lab-card">
                                <div class="lab-card-icon">🏢</div>
                                <div class="lab-card-title">{{ __('messages.location.hanoi') }}</div>
                                <div class="lab-card-info">5 {{ __('messages.booking.lab_rooms_available') }}</div>
                            </div>
                        </label>
                        
                        <label for="location_2" class="lab-card-label">
                            <input type="radio" id="location_2" name="location_id" value="2" class="lab-radio-group" required>
                            <div class="lab-card">
                                <div class="lab-card-icon">🌊</div>
                                <div class="lab-card-title">{{ __('messages.location.danang') }}</div>
                                <div class="lab-card-info">3 {{ __('messages.booking.lab_rooms_available') }}</div>
                            </div>
                        </label>
                        
                        <label for="location_3" class="lab-card-label">
                            <input type="radio" id="location_3" name="location_id" value="3" class="lab-radio-group" required>
                            <div class="lab-card">
                                <div class="lab-card-icon">🏙️</div>
                                <div class="lab-card-title">{{ __('messages.location.hochiminh') }}</div>
                                <div class="lab-card-info">7 {{ __('messages.booking.lab_rooms_available') }}</div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Bước 2: Chọn Lab -->
                <div class="lab-section">
                    <h2 class="lab-section-title">
                        <span class="lab-section-number">2</span>
                        {{ __('messages.booking.select_lab') }} <span class="lab-required">*</span>
                    </h2>
                    <div class="lab-grid">
                        <label for="lab_1" class="lab-card-label">
                            <input type="radio" id="lab_1" name="lab_id" value="1" class="lab-radio-group" required>
                            <div class="lab-card">
                                <div class="lab-card-icon">🏢</div>
                                <div class="lab-card-title">Lab Hóa Học A</div>
                                <div class="lab-card-info">Thiết bị hiện đại, phù hợp thí nghiệm</div>
                                <div class="lab-card-price">150,000 VNĐ/slot</div>
                            </div>
                        </label>
                        
                        <label for="lab_2" class="lab-card-label">
                            <input type="radio" id="lab_2" name="lab_id" value="2" class="lab-radio-group" required>
                            <div class="lab-card">
                                <div class="lab-card-icon">⚡</div>
                                <div class="lab-card-title">Lab Vật Lý B</div>
                                <div class="lab-card-info">Trang bị đầy đủ dụng cụ vật lý</div>
                                <div class="lab-card-price">200,000 VNĐ/slot</div>
                            </div>
                        </label>
                        
                        <label for="lab_3" class="lab-card-label">
                            <input type="radio" id="lab_3" name="lab_id" value="3" class="lab-radio-group" required>
                            <div class="lab-card">
                                <div class="lab-card-icon">🔬</div>
                                <div class="lab-card-title">Lab Sinh Học C</div>
                                <div class="lab-card-info">Kính hiển vi và thiết bị sinh học</div>
                                <div class="lab-card-price">180,000 VNĐ/slot</div>
                            </div>
                        </label>
                        
                        <label for="lab_4" class="lab-card-label">
                            <input type="radio" id="lab_4" name="lab_id" value="4" class="lab-radio-group" required>
                            <div class="lab-card">
                                <div class="lab-card-icon">💻</div>
                                <div class="lab-card-title">Lab Máy Tính D</div>
                                <div class="lab-card-info">Máy tính cấu hình cao, phần mềm chuyên dụng</div>
                                <div class="lab-card-price">160,000 VNĐ/slot</div>
                            </div>
                        </label>
                        
                        <label for="lab_5" class="lab-card-label">
                            <input type="radio" id="lab_5" name="lab_id" value="5" class="lab-radio-group" required>
                            <div class="lab-card">
                                <div class="lab-card-icon">🤖</div>
                                <div class="lab-card-title">Lab AI & ML E</div>
                                <div class="lab-card-info">GPU mạnh mẽ, phù hợp AI/Machine Learning</div>
                                <div class="lab-card-price">300,000 VNĐ/slot</div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Bước 3: Chọn thiết bị -->
                <div class="lab-section">
                    <h2 class="lab-section-title">
                        <span class="lab-section-number">3</span>
                        {{ __('messages.booking.select_device') }} <span class="lab-required">*</span>
                    </h2>
                    <div class="lab-grid">
                        <label for="device_1" class="lab-card-label">
                            <input type="radio" id="device_1" name="device_id" value="1" class="lab-radio-group" required>
                            <div class="lab-card">
                                <div class="lab-card-icon">🖥️</div>
                                <div class="lab-card-title">Máy 1</div>
                                <div class="lab-card-info">Thiết bị chính - Sẵn sàng sử dụng</div>
                            </div>
                        </label>
                        
                        <label for="device_2" class="lab-card-label">
                            <input type="radio" id="device_2" name="device_id" value="2" class="lab-radio-group" required>
                            <div class="lab-card">
                                <div class="lab-card-icon">🖥️</div>
                                <div class="lab-card-title">Máy 2</div>
                                <div class="lab-card-info">Thiết bị phụ - Sẵn sàng sử dụng</div>
                            </div>
                        </label>
                        
                        <label for="device_3" class="lab-card-label">
                            <input type="radio" id="device_3" name="device_id" value="3" class="lab-radio-group" required>
                            <div class="lab-card">
                                <div class="lab-card-icon">🖥️</div>
                                <div class="lab-card-title">Máy 3</div>
                                <div class="lab-card-info">Thiết bị dự phòng - Sẵn sàng sử dụng</div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Bước 4: Chọn ngày và giờ -->
                <div class="lab-section">
                    <h2 class="lab-section-title">
                        <span class="lab-section-number">4</span>
                        {{ __('messages.booking.select_date_time') }} <span class="lab-required">*</span>
                    </h2>
                    <div class="lab-date-time-section">
                        <div class="lab-date-group">
                            <h4>{{ __('messages.booking.select_date') }}</h4>
                            <input type="date" name="booking_date" class="lab-form-input" required min="2025-06-01">
                        </div>
                        
                        <div class="lab-time-group">
                            <h4>{{ __('messages.booking.select_time_slot') }}</h4>
                            <div class="lab-time-slots">
                                <label class="lab-time-slot">
                                    <input type="checkbox" name="time_slot_ids[]" value="1">
                                    <div class="lab-time-content">
                                        <div>08:00 - 09:30</div>
                                        <small>✅ {{ __('messages.booking.available') }}</small>
                                    </div>
                                </label>
                                
                                <label class="lab-time-slot">
                                    <input type="checkbox" name="time_slot_ids[]" value="2">
                                    <div class="lab-time-content">
                                        <div>09:45 - 11:15</div>
                                        <small>✅ {{ __('messages.booking.available') }}</small>
                                    </div>
                                </label>
                                
                                <div class="lab-time-slot booked">
                                    <div class="lab-time-content">
                                        <div>11:30 - 13:00</div>
                                        <small>❌ {{ __('messages.booking.booked') }}</small>
                                    </div>
                                </div>
                                
                                <label class="lab-time-slot">
                                    <input type="checkbox" name="time_slot_ids[]" value="3">
                                    <div class="lab-time-content">
                                        <div>13:00 - 14:30</div>
                                        <small>✅ {{ __('messages.booking.available') }}</small>
                                    </div>
                                </label>
                                
                                <label class="lab-time-slot">
                                    <input type="checkbox" name="time_slot_ids[]" value="4">
                                    <div class="lab-time-content">
                                        <div>14:45 - 16:15</div>
                                        <small>✅ {{ __('messages.booking.available') }}</small>
                                    </div>
                                </label>
                                
                                <label class="lab-time-slot">
                                    <input type="checkbox" name="time_slot_ids[]" value="5">
                                    <div class="lab-time-content">
                                        <div>16:30 - 18:00</div>
                                        <small>✅ {{ __('messages.booking.available') }}</small>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bước 5: Thông tin cá nhân -->
                <div class="lab-section">
                    <h2 class="lab-section-title">
                        <span class="lab-section-number">5</span>
                        {{ __('messages.booking.personal_info') }} <span class="lab-required">*</span>
                    </h2>
                    <div class="lab-personal-info">
                        <div class="lab-form-row">
                            <div class="lab-form-group">
                                <label class="lab-form-label">{{ __('messages.booking.full_name_label') }} <span class="lab-required">*</span></label>
                                <input type="text" name="name" class="lab-form-input" placeholder="{{ __('messages.booking.full_name_placeholder') }}" required>
                            </div>
                            <div class="lab-form-group">
                                <label class="lab-form-label">{{ __('messages.booking.email_label') }} <span class="lab-required">*</span></label>
                                <input type="email" name="email" class="lab-form-input" placeholder="{{ __('messages.booking.email_placeholder') }}" required>
                            </div>
                        </div>
                        <div class="lab-form-row">
                            <div class="lab-form-group">
                                <label class="lab-form-label">{{ __('messages.booking.phone_label') }} <span class="lab-required">*</span></label>
                                <input type="tel" name="phone" class="lab-form-input" placeholder="{{ __('messages.booking.phone_placeholder') }}" required>
                            </div>
                            <div class="lab-form-group">
                                <label class="lab-form-label">{{ __('messages.booking.note_label') }}</label>
                                <input type="text" name="note" class="lab-form-input" placeholder="{{ __('messages.booking.note_placeholder') }}">
                            </div>
                        </div>
                    </div>

                    <!-- Tóm tắt đặt chỗ -->
                    <div class="lab-summary">
                        <h3 class="lab-summary-title">📋 {{ __('messages.booking.booking_summary_title') }}</h3>
                        <div class="lab-summary-item">
                            <span>{{ __('messages.booking.location_label') }}</span>
                            <span>{{ __('messages.booking.will_show_when_selected') }}</span>
                        </div>
                        <div class="lab-summary-item">
                            <span>{{ __('messages.booking.lab_room_label') }}</span>
                            <span>{{ __('messages.booking.will_show_when_selected') }}</span>
                        </div>
                        <div class="lab-summary-item">
                            <span>{{ __('messages.booking.device_label') }}</span>
                            <span>{{ __('messages.booking.will_show_when_selected') }}</span>
                        </div>
                        <div class="lab-summary-item">
                            <span>{{ __('messages.booking.date_label') }}</span>
                            <span>{{ __('messages.booking.will_show_when_selected') }}</span>
                        </div>
                        <div class="lab-summary-item">
                            <span>{{ __('messages.booking.time_label') }}</span>
                            <span>{{ __('messages.booking.will_show_when_selected') }}</span>
                        </div>
                        <div class="lab-summary-item">
                            <span>{{ __('messages.booking.total_cost_label') }}</span>
                            <span>{{ __('messages.booking.will_calculate_when_select_lab') }}</span>
                        </div>
                    </div>

                    <div class="lab-note">
                        <span class="lab-note-icon">💡</span>
                        <strong>{{ __('messages.booking.note_title') }}</strong> 
                        {{ __('messages.booking.note_text') }}
                    </div>
                </div>

                <!-- Nút submit -->
                <div class="lab-buttons">
                    <a href="/" type="reset" class="lab-btn lab-btn-secondary">🔄 {{ __('messages.booking.back_to_home') }}</a>
                    <button type="submit" class="lab-btn lab-btn-primary">🎯 {{ __('messages.booking.confirm_booking') }}</button>
                </div>

                <!-- CSRF Token cho Laravel -->
                <!-- {{ csrf_field() }} -->
            </form>
        </div>
    </div>
    
    <!-- Header JS -->
    <script src="{{ asset('frontend/js/phusa-header.js') }}"></script>
    
    <!-- Footer -->
    @include('frontend.component.phusa.footer', [
        'system' => $system ?? config('apps.general'),
        'menu' => $menu ?? []
    ])
</body>
</html>