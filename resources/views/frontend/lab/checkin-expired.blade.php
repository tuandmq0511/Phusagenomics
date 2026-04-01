<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('messages.checkin.expired_title') }} - Lab Booking</title>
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
            background: linear-gradient(135deg, #ffebee 0%, #fce4ec 100%);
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
            box-shadow: 0 20px 40px rgba(244, 67, 54, 0.3);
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
            background: linear-gradient(135deg, #f44336 0%, #d32f2f 100%);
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

        .expired-section {
            background: linear-gradient(135deg, #ffebee 0%, #fce4ec 100%);
            border: 3px solid #f44336;
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            margin-bottom: 40px;
            position: relative;
            overflow: hidden;
        }

        .expired-section::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(244, 67, 54, 0.05) 0%, transparent 70%);
            animation: pulse 3s ease-in-out infinite;
        }

        @keyframes pulse {

            0%,
            100% {
                transform: scale(1);
                opacity: 0.3;
            }

            50% {
                transform: scale(1.1);
                opacity: 0.1;
            }
        }

        .expired-content {
            position: relative;
            z-index: 1;
        }

        .expired-icon {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, #f44336 0%, #d32f2f 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            margin: 0 auto 25px;
            box-shadow: 0 10px 25px rgba(244, 67, 54, 0.3);
            animation: shake 1s ease-in-out;
        }

        @keyframes shake {

            0%,
            100% {
                transform: translateX(0);
            }

            25% {
                transform: translateX(-5px);
            }

            75% {
                transform: translateX(5px);
            }
        }

        .expired-title {
            color: #f44336;
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 15px;
        }

        .expired-description {
            color: #666;
            margin-bottom: 25px;
            font-size: 1.1rem;
            line-height: 1.6;
        }

        .expired-time {
            background: #f44336;
            color: white;
            padding: 12px 24px;
            border-radius: 25px;
            font-weight: 600;
            display: inline-block;
            font-size: 1rem;
            margin-bottom: 20px;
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
            background: linear-gradient(135deg, #f44336 0%, #d32f2f 100%);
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
            background-color: #fff5f5;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #f44336 0%, #d32f2f 100%);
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

        .status-expired {
            background: linear-gradient(135deg, #f44336 0%, #d32f2f 100%);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
        }

        .next-steps {
            background: linear-gradient(135deg, #fff3e0 0%, #ffe0b2 100%);
            border-left: 5px solid #ff9800;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 40px;
        }

        .next-steps h3 {
            color: #ff9800;
            font-size: 1.3rem;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .next-steps ul {
            list-style: none;
            padding: 0;
        }

        .next-steps li {
            margin-bottom: 12px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            color: #444;
            line-height: 1.5;
        }

        .next-steps li::before {
            content: '!';
            background: #ff9800;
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

        .contact-info {
            background: linear-gradient(135deg, #f5f5f5 0%, #eeeeee 100%);
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
        }

        .contact-info h3 {
            color: #f44336;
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
            background: #f44336;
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

            .expired-section {
                padding: 30px 20px;
            }

            .expired-icon {
                width: 100px;
                height: 100px;
                font-size: 2.5rem;
            }

            .expired-title {
                font-size: 1.5rem;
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
                <h1><i class="fas fa-clock"></i> {{ __('messages.checkin.expired_header') }}</h1>
                <p>{{ __('messages.checkin.expired_subtitle') }}</p>
                <div class="status-badge">
                    <i class="fas fa-times-circle"></i>
                    {{ __('messages.checkin.cannot_checkin') }}
                </div>
            </div>
        </div>

        <div class="main-content">
            <div class="expired-section">
                <div class="expired-content">
                    <div class="expired-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <h3 class="expired-title">
                        {{ __('messages.checkin.expired_title_text') }}
                    </h3>
                    <p class="expired-description">
                        {{ __('messages.checkin.expired_description') }}
                    </p>
                    <div class="expired-time">
                        {{ __('messages.checkin.expired_time_label') }}
                        {{ \Carbon\Carbon::parse($booking->timeSlot->start_time)->format('H:i') .
                            ' - ' .
                            \Carbon\Carbon::parse($booking->timeSlot->end_time)->format('H:i') }},
                        {{ \Carbon\Carbon::parse($booking->booking_date)->format('d/m/Y') }}
                    </div>
                    @php
                        $current_time = now();
                    @endphp

                    <p style="color: #f44336; font-weight: 600; margin-top: 15px;">
                        <i class="fas fa-clock"></i> {{ __('messages.checkin.current_time_label') }} {{ $current_time->format('H:i d/m/Y') }}
                    </p>
                </div>
            </div>

            <div class="next-steps">
                <h3>
                    <i class="fas fa-lightbulb"></i>
                    {{ __('messages.checkin.next_steps') }}
                </h3>
                <ul>
                    <li>{{ __('messages.checkin.next_step_1') }}</li>
                    <li>{{ __('messages.checkin.next_step_2') }}</li>
                    <li>{{ __('messages.checkin.next_step_3') }}</li>
                    <li>{{ __('messages.checkin.next_step_4') }}</li>
                </ul>
            </div>

            <div class="booking-info">
                <div class="booking-header">
                    <i class="fas fa-info-circle"></i>
                    {{ __('messages.checkin.expired_booking_info') }}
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
                            <div class="detail-value">
                                {{ \Carbon\Carbon::parse($booking->booking_date)->format('d/m/Y') }}</div>
                        </div>
                    </div>

                    <div class="detail-row">
                        <div class="detail-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="detail-content">
                            <div class="detail-label">{{ __('messages.checkin.booked_time_slot') }}</div>
                            <div class="detail-value">
                                {{ \Carbon\Carbon::parse($booking->timeSlot->start_time)->format('H:i') .
                                    ' - ' .
                                    \Carbon\Carbon::parse($booking->timeSlot->end_time)->format('H:i') }}
                            </div>
                        </div>
                    </div>

                    <div class="detail-row">
                        <div class="detail-icon">
                            <i class="fas fa-times-circle"></i>
                        </div>
                        <div class="detail-content">
                            <div class="detail-label">{{ __('messages.checkin.status') }}</div>
                            <div class="detail-value">
                                <span class="status-expired">
                                    <i class="fas fa-clock"></i>
                                    {{ __('messages.checkin.expired_status') }}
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
            <p>&copy; 2025 Lab Booking System</p>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Add animation to detail rows
            const detailRows = document.querySelectorAll('.detail-row');
            detailRows.forEach((row, index) => {
                row.style.animationDelay = `${index * 0.1}s`;
                row.style.animation = 'slideInLeft 0.6s ease-out forwards';
            });

            // Add click effects to buttons
            const buttons = document.querySelectorAll('.btn');
            buttons.forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();

                    // Create ripple effect
                    const ripple = document.createElement('span');
                    const rect = this.getBoundingClientRect();
                    const size = Math.max(rect.width, rect.height);
                    const x = e.clientX - rect.left - size / 2;
                    const y = e.clientY - rect.top - size / 2;

                    ripple.style.width = ripple.style.height = size + 'px';
                    ripple.style.left = x + 'px';
                    ripple.style.top = y + 'px';
                    ripple.classList.add('ripple');

                    this.appendChild(ripple);

                    setTimeout(() => {
                        ripple.remove();
                    }, 600);
                });
            });
        });

        // CSS animations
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
            
            .ripple {
                position: absolute;
                border-radius: 50%;
                background: rgba(255, 255, 255, 0.3);
                transform: scale(0);
                animation: ripple 0.6s ease-out;
                pointer-events: none;
            }
            
            @keyframes ripple {
                to {
                    transform: scale(2);
                    opacity: 0;
                }
            }
            
            .btn {
                position: relative;
                overflow: hidden;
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
