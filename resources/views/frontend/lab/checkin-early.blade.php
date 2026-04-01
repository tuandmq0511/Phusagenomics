<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('messages.checkin.early_title') }} - Lab Booking</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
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
            background: linear-gradient(135deg, #fff3e0 0%, #ffe0b2 100%);
            min-height: 100vh;
            padding: 20px;
            padding-top: 120px; /* Space for fixed header */
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(255, 152, 0, 0.3);
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .header {
            background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
            position: relative;
        }

        .header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="20" cy="20" r="2" fill="rgba(255,255,255,0.1)"/><circle cx="80" cy="40" r="1.5" fill="rgba(255,255,255,0.08)"/><circle cx="40" cy="70" r="1" fill="rgba(255,255,255,0.06)"/><circle cx="90" cy="80" r="2.5" fill="rgba(255,255,255,0.04)"/></svg>');
        }

        .header-content {
            position: relative;
            z-index: 1;
        }

        .header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            font-weight: 700;
        }

        .header p {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.2);
            padding: 10px 20px;
            border-radius: 25px;
            margin-top: 20px;
            font-weight: 600;
            backdrop-filter: blur(10px);
        }

        .main-content {
            padding: 40px 30px;
        }

        .early-section {
            background: linear-gradient(135deg, #fff3e0 0%, #ffe0b2 100%);
            border: 3px solid #ff9800;
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            margin-bottom: 40px;
            position: relative;
            overflow: hidden;
        }

        .early-section::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255, 152, 0, 0.05) 0%, transparent 70%);
            animation: pulse 3s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 0.3; }
            50% { transform: scale(1.1); opacity: 0.1; }
        }

        .early-content {
            position: relative;
            z-index: 1;
        }

        .early-icon {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            margin: 0 auto 25px;
            box-shadow: 0 10px 25px rgba(255, 152, 0, 0.3);
            animation: bounce 2s ease-in-out infinite;
        }

        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
            40% { transform: translateY(-10px); }
            60% { transform: translateY(-5px); }
        }

        .early-title {
            color: #ff9800;
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 15px;
        }

        .early-description {
            color: #666;
            margin-bottom: 25px;
            font-size: 1.1rem;
            line-height: 1.6;
        }

        .time-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin: 25px 0;
        }

        .time-card {
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            border-left: 4px solid #ff9800;
        }

        .time-label {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .time-value {
            font-size: 1.3rem;
            color: #ff9800;
            font-weight: 700;
        }

        .countdown-container {
            background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);
            color: white;
            padding: 25px;
            border-radius: 20px;
            margin: 30px 0;
            text-align: center;
        }

        .countdown-title {
            font-size: 1.1rem;
            margin-bottom: 15px;
            opacity: 0.9;
        }

        .countdown {
            font-size: 2.5rem;
            font-weight: 700;
            display: flex;
            justify-content: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .countdown-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            min-width: 60px;
        }

        .countdown-number {
            background: rgba(255, 255, 255, 0.2);
            padding: 10px 15px;
            border-radius: 10px;
            backdrop-filter: blur(10px);
        }

        .countdown-label {
            font-size: 0.8rem;
            margin-top: 5px;
            opacity: 0.8;
        }

        .booking-info {
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 15px;
            overflow: hidden;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }

        .booking-header {
            background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);
            color: white;
            padding: 20px 25px;
            font-size: 1.3rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .booking-details {
            padding: 0;
        }

        .detail-row {
            display: flex;
            align-items: center;
            padding: 20px 25px;
            border-bottom: 1px solid #f0f0f0;
            transition: background-color 0.2s ease;
        }

        .detail-row:hover {
            background-color: #fff8e1;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-size: 1rem;
        }

        .detail-content {
            flex: 1;
        }

        .detail-label {
            font-weight: 600;
            color: #333;
            font-size: 0.95rem;
            margin-bottom: 4px;
        }

        .detail-value {
            color: #666;
            font-size: 1.1rem;
        }

        .status-early {
            background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
        }

        .wait-suggestions {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            border-left: 5px solid #2196f3;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 40px;
        }

        .wait-suggestions h3 {
            color: #2196f3;
            font-size: 1.3rem;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .suggestion-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .suggestion-card {
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }

        .suggestion-card:hover {
            transform: translateY(-5px);
        }

        .suggestion-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #2196f3 0%, #1976d2 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
            font-size: 1.2rem;
        }

        .suggestion-title {
            font-weight: 700;
            color: #333;
            margin-bottom: 10px;
            font-size: 1.1rem;
        }

        .suggestion-text {
            color: #666;
            line-height: 1.5;
            font-size: 0.95rem;
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 25px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 1rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, #2196f3 0%, #1976d2 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(33, 150, 243, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(33, 150, 243, 0.4);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #4caf50 0%, #388e3c 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(76, 175, 80, 0.3);
        }

        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(76, 175, 80, 0.4);
        }

        .btn-warning {
            background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(255, 152, 0, 0.3);
        }

        .btn-warning:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 152, 0, 0.4);
        }

        .contact-info {
            background: linear-gradient(135deg, #f5f5f5 0%, #eeeeee 100%);
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
        }

        .contact-info h3 {
            color: #ff9800;
            margin-bottom: 15px;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .contact-list {
            list-style: none;
            padding: 0;
        }

        .contact-list li {
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 12px;
            color: #555;
            font-size: 1rem;
        }

        .contact-icon {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #ff9800;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
        }

        .footer {
            background: #f8f9fa;
            padding: 20px;
            text-align: center;
            color: #666;
            font-size: 0.9rem;
            border-top: 1px solid #e0e0e0;
        }

        .footer p {
            margin-bottom: 5px;
        }

        @media (max-width: 768px) {
            body {
                padding-top: 100px; /* Less space on mobile */
            }
            
            .container {
                margin: 10px;
                border-radius: 15px;
            }

            .header {
                padding: 30px 20px;
            }

            .header h1 {
                font-size: 2rem;
            }

            .main-content {
                padding: 30px 20px;
            }

            .early-section {
                padding: 30px 20px;
            }

            .early-icon {
                width: 100px;
                height: 100px;
                font-size: 2.5rem;
            }

            .early-title {
                font-size: 1.5rem;
            }

            .time-info {
                grid-template-columns: 1fr;
            }

            .countdown {
                font-size: 2rem;
                gap: 15px;
            }

            .suggestion-grid {
                grid-template-columns: 1fr;
            }

            .detail-row {
                flex-direction: column;
                align-items: flex-start;
                text-align: left;
            }

            .detail-icon {
                margin-bottom: 10px;
                margin-right: 0;
            }

            .action-buttons {
                flex-direction: column;
                align-items: center;
            }

            .btn {
                width: 100%;
                justify-content: center;
                max-width: 300px;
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
    
    <div class="container">
        <div class="header">
            <div class="header-content">
                <h1><i class="fas fa-clock"></i> {{ __('messages.checkin.early_header') }}</h1>
                <p>{{ __('messages.checkin.early_subtitle') }}</p>
                <div class="status-badge">
                    <i class="fas fa-hourglass-half"></i>
                    {{ __('messages.checkin.please_wait') }}
                </div>
            </div>
        </div>

        <div class="main-content">
            <div class="early-section">
                <div class="early-content">
                    <div class="early-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h3 class="early-title">
                        {{ __('messages.checkin.too_early') }}
                    </h3>
                    <p class="early-description">
                        {{ __('messages.checkin.early_description') }}
                    </p>

                    <div class="time-info">
                        <div class="time-card">
                            <div class="time-label">{{ __('messages.checkin.current_time') }}</div>
                            @php
                                $current_time = now();
                            @endphp
                            <div class="time-value" id="current-time">{{ $current_time->format('H:i d/m/Y') }}</div>
                        </div>
                        <div class="time-card">
                            <div class="time-label">{{ __('messages.checkin.checkin_time') }}</div>
                            <div class="time-value">
                                {{ \Carbon\Carbon::parse($booking->timeSlot->start_time)->format('H:i') . ' - ' . 
   \Carbon\Carbon::parse($booking->timeSlot->end_time)->format('H:i') }}

                                {{$booking->booking_date->format('d/m/Y') }}

                            </div>
                        </div>
                    </div>

                </div>
            </div>


            <div class="wait-suggestions">
                <h3>
                    <i class="fas fa-lightbulb"></i>
                    {{ __('messages.checkin.wait_suggestions') }}
                </h3>
                <div class="suggestion-grid">
                    <div class="suggestion-card">
                        <div class="suggestion-icon">
                            <i class="fas fa-coffee"></i>
                        </div>
                        <div class="suggestion-title">{{ __('messages.checkin.suggestion_rest') }}</div>
                        <div class="suggestion-text">
                            {{ __('messages.checkin.suggestion_rest_text') }}
                        </div>
                    </div>
                    <div class="suggestion-card">
                        <div class="suggestion-icon">
                            <i class="fas fa-book"></i>
                        </div>
                        <div class="suggestion-title">{{ __('messages.checkin.suggestion_review') }}</div>
                        <div class="suggestion-text">
                            {{ __('messages.checkin.suggestion_review_text') }}
                        </div>
                    </div>
                    <div class="suggestion-card">
                        <div class="suggestion-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div class="suggestion-title">{{ __('messages.checkin.suggestion_explore') }}</div>
                        <div class="suggestion-text">
                            {{ __('messages.checkin.suggestion_explore_text') }}
                        </div>
                    </div>
                    <div class="suggestion-card">
                        <div class="suggestion-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="suggestion-title">{{ __('messages.checkin.suggestion_connect') }}</div>
                        <div class="suggestion-text">
                            {{ __('messages.checkin.suggestion_connect_text') }}
                        </div>
                    </div>
                </div>
            </div>

            {{-- <div class="action-buttons">
                <a href="#" class="btn btn-warning" onclick="location.reload()">
                    <i class="fas fa-sync-alt"></i>
                    Làm mới trang
                </a>
                <a href="{{ route('lab-booking.index.html') }}" class="btn btn-primary">
                    <i class="fas fa-list"></i>
                    Xem danh sách booking
                </a>
                <a href="{{ route('support.contact') }}" class="btn btn-secondary">
                    <i class="fas fa-phone"></i>
                    Liên hệ hỗ trợ
                </a>
            </div> --}}

            <div class="booking-info">
                <div class="booking-header">
                    <i class="fas fa-info-circle"></i>
                    {{ __('messages.checkin.booking_info') }}
                </div>
                <div class="booking-details">
                    <div class="detail-row">
                        <div class="detail-icon">
                            <i class="fas fa-hashtag"></i>
                        </div>
                        <div class="detail-content">
                            <div class="detail-label">{{ __('messages.checkin.booking_code') }}</div>
                            <div class="detail-value">#{{ $booking->id }}</div>
                        </div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-icon">
                            <i class="fas fa-desktop"></i>
                        </div>
                        <div class="detail-content">
                            <div class="detail-label">{{ __('messages.checkin.device') }}</div>
                            <div class="detail-value">{{ $booking->device->name }}</div>
                        </div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-icon">
                            <i class="fas fa-flask"></i>
                        </div>
                        <div class="detail-content">
                            <div class="detail-label">{{ __('messages.checkin.lab_room') }}</div>
                            <div class="detail-value">{{ $booking->lab->name }}</div>
                        </div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div class="detail-content">
                            <div class="detail-label">{{ __('messages.checkin.location') }}</div>
                            <div class="detail-value">{{ $booking->device->lab->location->name }}</div>
                        </div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-icon">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                        <div class="detail-content">
                            <div class="detail-label">{{ __('messages.checkin.usage_date') }}</div>
                            <div class="detail-value"> {{ \Carbon\Carbon::parse($booking->booking_date)->format('d/m/Y') }}</div>
                        </div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="detail-content">
                            <div class="detail-label">{{ __('messages.checkin.booked_time_slot') }}</div>
                            <div class="detail-value">{{ \Carbon\Carbon::parse($booking->timeSlot->start_time)->format('H:i') . ' - ' . 
   \Carbon\Carbon::parse($booking->timeSlot->end_time)->format('H:i') }}</div>
                        </div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-icon">
                            <i class="fas fa-hourglass-half"></i>
                        </div>
                        <div class="detail-content">
                            <div class="detail-label">{{ __('messages.checkin.status') }}</div>
                            <div class="detail-value">
                                <span class="status-early">
                                    <i class="fas fa-clock"></i>
                                    {{ __('messages.checkin.waiting_for_checkin') }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="contact-info">
                <h3>
                    <i class="fas fa-headset"></i>
                    {{ __('messages.checkin.need_support') }}
                </h3>
                <ul class="contact-list">
                    <li>
                        <div class="contact-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <span>Email: {{ env('EMAIL') }}</span>
                    </li>
                    <li>
                        <div class="contact-icon">
                            <i class="fas fa-phone"></i>
                        </div>
                        <span>Hotline: {{ env('PHONE') }}</span>
                    </li>
                    
                    
                </ul>
            </div>
        </div>

        <div class="footer">
            <p>&copy; {{ date('Y') }} {{ env('APP_NAME') }}</p>
            <p>{{ __('messages.checkin.qr_scanned_at') }} <span id="scan-time">{{ $current_time->format('H:i d/m/Y') }}</span></p>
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

