<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('messages.checkin.show_title') }} - Lab Booking</title>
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
            background: white;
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
            box-shadow: 0 20px 40px rgba(0, 49, 154, 0.3);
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
            background: linear-gradient(135deg, #00319a 0%, #0056d3 100%);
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

        .user-greeting {
            text-align: center;
            margin-bottom: 40px;
        }

        .user-greeting h2 {
            color: #00319a;
            font-size: 1.8rem;
            margin-bottom: 10px;
        }

        .user-greeting .welcome-text {
            color: #666;
            font-size: 1.1rem;
        }

        .qr-section {
            background: linear-gradient(135deg, #f8faff 0%, #e8f2ff 100%);
            border: 3px solid #00319a;
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            margin-bottom: 40px;
            position: relative;
            overflow: hidden;
        }

        .qr-section::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(0, 49, 154, 0.05) 0%, transparent 70%);
            animation: pulse 3s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 0.3; }
            50% { transform: scale(1.1); opacity: 0.1; }
        }

        .qr-content {
            position: relative;
            z-index: 1;
        }

        .qr-title {
            color: #00319a;
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .qr-description {
            color: #666;
            margin-bottom: 25px;
            font-size: 1rem;
            line-height: 1.6;
        }

        .qr-code {
            width: 220px;
            height: 220px;
            border-radius: 15px;
            border: 3px solid #00319a;
            box-shadow: 0 10px 25px rgba(0, 49, 154, 0.2);
            margin: 0 auto 20px;
            transition: transform 0.3s ease;
        }

        .qr-code:hover {
            transform: scale(1.05);
        }

        .booking-id {
            background: #00319a;
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            display: inline-block;
            font-size: 0.9rem;
        }

        .instructions {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            border-left: 5px solid #00319a;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 40px;
        }

        .instructions h3 {
            color: #00319a;
            font-size: 1.3rem;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .instructions ul {
            list-style: none;
            padding: 0;
        }

        .instructions li {
            margin-bottom: 12px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            color: #444;
            line-height: 1.5;
        }

        .instructions li::before {
            content: '✓';
            background: #00319a;
            color: white;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
            flex-shrink: 0;
            margin-top: 2px;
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
            background: linear-gradient(135deg, #00319a 0%, #0056d3 100%);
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
            background-color: #f8faff;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #00319a 0%, #0056d3 100%);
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

        .status-confirmed {
            background: linear-gradient(135deg, #4caf50 0%, #66bb6a 100%);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
        }

        .contact-info {
            background: linear-gradient(135deg, #f5f5f5 0%, #eeeeee 100%);
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
        }

        .contact-info h3 {
            color: #00319a;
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
            background: #00319a;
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

            .qr-section {
                padding: 30px 20px;
            }

            .qr-code {
                width: 180px;
                height: 180px;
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
                <h1><i class="fas fa-qrcode"></i> {{ __('messages.checkin.show_header') }}</h1>
                <p>{{ __('messages.checkin.show_subtitle') }}</p>
                <div class="status-badge">
                    <i class="fas fa-check-circle"></i>
                    {{ __('messages.checkin.ready_to_checkin') }}
                </div>
            </div>
        </div>

        <div class="main-content">
            <div class="user-greeting">
                <h2>{{ __('messages.checkin.welcome') }}</h2>
                <p class="welcome-text">{{ __('messages.checkin.welcome_text') }}</p>
            </div>

            <div class="qr-section">
                <div class="qr-content">
                    <h3 class="qr-title">
                        <i class="fas fa-key"></i>
                        {{ __('messages.checkin.qr_code_title') }}
                    </h3>
                    <p class="qr-description">
                        {{ __('messages.checkin.qr_code_description') }}
                    </p>
                    <div style="display: flex; justify-content: center; margin-bottom: 20px;">
                        <img class="payment-qr" src="{{ asset('qrcodes/bookings/' . 'booking_' . $booking->id . '.svg') }}" alt="QR Code Check-in" style="max-width: 100%; height: auto;">
                    </div>
                    <div class="booking-id">{{ __('messages.checkin.booking_code_label') }} #{{ $booking->id }}</div>
                </div>
            </div>

            <div class="instructions">
                <h3>
                    <i class="fas fa-clipboard-list"></i>
                    {{ __('messages.checkin.checkin_instructions') }}
                </h3>
                <ul>
                    <li>{{ __('messages.checkin.instruction_1') }}</li>
                    <li>{{ __('messages.checkin.instruction_2') }}</li>
                    <li>{{ __('messages.checkin.instruction_3') }}</li>
                    <li>{{ __('messages.checkin.instruction_4') }}</li>
                </ul>
            </div>

            <div class="booking-info">
                <div class="booking-header">
                    <i class="fas fa-info-circle"></i>
                    {{ __('messages.checkin.booking_info_title') }}
                </div>
                <div class="booking-details">
                    <div class="detail-row">
                        <div class="detail-icon">
                            <i class="fas fa-hashtag"></i>
                        </div>
                        <div class="detail-content">
                            <div class="detail-label">{{ $booking->id }}</div>
                            <div class="detail-value">#LAB2025001</div>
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
                            <div class="detail-value">{{ $booking->booking_date->format('d/m/Y') }}</div>
                        </div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="detail-content">
                            <div class="detail-label">{{ __('messages.checkin.time_slot') }}</div>
                            <div class="detail-value">
                                {{ \Carbon\Carbon::parse($booking->timeSlot->start_time)->format('H:i') . ' - ' . 
   \Carbon\Carbon::parse($booking->timeSlot->end_time)->format('H:i') }}
                            </div>
                        </div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="detail-content">
                            <div class="detail-label">{{ __('messages.checkin.status') }}</div>
                            <div class="detail-value">
                                <span class="status-confirmed">
                                    <i class="fas fa-check"></i>
                                    {{ __('messages.checkin.confirmed_ready') }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="contact-info">
                <h3>
                    <i class="fas fa-headset"></i>
                    {{ __('messages.checkin.contact_support_info') }}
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
            
            <p>&copy; 2025 {{ env('APP_NAME') }}</p>
        </div>
    </div>

    <script>
        // Add some interactive effects
        document.addEventListener('DOMContentLoaded', function() {
            // QR code hover effect
            const qrCode = document.querySelector('.qr-code');
            if (qrCode) {
                qrCode.addEventListener('mouseenter', function() {
                    this.style.transform = 'scale(1.05) rotate(2deg)';
                });
                
                qrCode.addEventListener('mouseleave', function() {
                    this.style.transform = 'scale(1) rotate(0deg)';
                });
            }

            // Add animation to detail rows
            const detailRows = document.querySelectorAll('.detail-row');
            detailRows.forEach((row, index) => {
                row.style.animationDelay = `${index * 0.1}s`;
                row.style.animation = 'slideInLeft 0.6s ease-out forwards';
            });
        });

        // CSS animation for detail rows
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideInLeft {
                from {
                    opacity: 0;
                    transform: translateX(-30px);
                }
                to {
                    opacity: 1;
                    transform: translateX(0);
                }
            }
        `;
        document.head.appendChild(style);
    </script>
    
    <!-- Header JS -->
    <script src="{{ asset('frontend/js/phusa-header.js') }}"></script>
    
    <!-- Footer -->
    @include('frontend.component.phusa.footer', [
        'system' => $system ?? config('apps.general'),
        'menu' => $menu ?? []
    ])
</body>
</html>