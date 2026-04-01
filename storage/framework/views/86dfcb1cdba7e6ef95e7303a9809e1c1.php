<!DOCTYPE html>
<html lang="<?php echo e(app()->getLocale()); ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('custom/lab.css')); ?>">
    <!-- Header CSS -->
    <link rel="stylesheet" href="<?php echo e(asset('frontend/css/phusa-header.css')); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=SVN-Shape&display=swap" rel="stylesheet">
    <!-- Flatpickr CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <!-- Flatpickr JS -->
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <!-- Flatpickr Vietnamese Locale (optional) -->
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/vn.js"></script>

    <title><?php echo e(__('messages.lab_booking.title')); ?></title>
    <!-- Google Maps API -->
    <script src="https://maps.googleapis.com/maps/api/js?key=YOUR_GOOGLE_MAPS_API_KEY&libraries=places"></script>
    <script>
        window.chemicalSupplies = <?php echo json_encode($chemicalSupplies->map(function($i) {
            return ['id' => $i->id, 'price' => $i->price, 'name' => $i->display_name ?? $i->name];
        })->values()->toArray()); ?>;
    </script>

    <style>
        /* Google Maps Styles */
        .lab-map-container {
            margin-top: 20px;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        .lab-map {
            width: 100%;
            height: 300px;
            border-radius: 12px;
        }
        .lab-address-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-top: 10px;
            border-left: 4px solid #0D0C55;
        }
        .lab-address-title {
            font-weight: 600;
            color: #0D0C55;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .lab-address-text {
            color: #666;
            line-height: 1.5;
            margin-bottom: 10px;
        }
        .lab-map-link {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: #0D0C55;
            text-decoration: none;
            font-weight: 500;
            padding: 5px 10px;
            border-radius: 6px;
            background: rgba(0, 49, 154, 0.1);
            transition: all 0.2s;
        }
        .lab-map-link:hover {
            background: rgba(0, 49, 154, 0.2);
            text-decoration: none;
            color: #0D0C55;
        }
        .lab-card-with-map {
            position: relative;
        }
        .lab-map-toggle {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(0, 49, 154, 0.9);
            color: white;
            border: none;
            border-radius: 50%;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
            z-index: 10;
        }
        .lab-map-toggle:hover {
            background: rgba(0, 49, 154, 1);
            transform: scale(1.1);
        }

        /* Tối ưu cho màn hình máy tính - giảm khoảng cách và tối ưu layout */
        body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .lab-container {
            max-width: 1400px;
            width: 95%;
            margin: 10px auto;
            padding: 15px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0, 49, 154, 0.25);
            overflow: hidden;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .lab-header {
            margin-bottom: 15px;
        }

        .lab-title {
            color: #ffffff;
            font-size: 1.8em;
            margin: 0 0 5px 0;
        }

        .lab-subtitle {
            font-size: 1.1em;
            margin: 0;
            opacity: 0.9;
        }

        .lab-content {
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .lab-form {
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .wizard-nav {
            margin-bottom: 10px !important;
            padding-bottom: 10px !important;
        }

        .wizard-navigation-buttons {
            margin-bottom: 8px !important;
        }

        .lab-section {
            margin-bottom: 15px;
        }

        .lab-section-title {
            font-size: 1.3em;
            margin-bottom: 10px;
        }

        .lab-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 12px;
        }

        .lab-card {
            padding: 15px;
            min-height: 80px;
        }

        .lab-card-title {
            font-size: 1.2em !important;
            margin-bottom: 5px;
        }

        .lab-card-info {
            font-size: 0.9em;
            margin-top: 5px;
        }

        .lab-card-info p {
            margin: 0.35em 0;
        }

        .lab-card-info p:first-child {
            margin-top: 0;
        }

        .lab-card-info p:last-child {
            margin-bottom: 0;
        }

        .lab-time-slots {
            gap: 10px !important;
        }

        .lab-time-slot {
            min-height: 60px;
            margin: 0;
        }

        .lab-chemicals-grid {
            gap: 12px;
        }

        .lab-payment-methods {
            gap: 15px;
            margin-top: 15px;
        }

        .lab-payment-card {
            padding: 20px;
        }

        .lab-summary {
            margin-top: 15px;
            padding: 15px;
        }

        .lab-note {
            font-size: 1em !important;
            margin-top: 10px;
        }

        /* Tối ưu cho màn hình có chiều cao thấp */
        @media (max-height: 800px) {
            .lab-container {
                margin: 5px auto;
                padding: 10px;
            }
            
            .lab-header {
                margin-bottom: 10px;
            }
            
            .lab-title {
                font-size: 1.5em;
            }
            
            .lab-subtitle {
                font-size: 1em;
            }
            
            .wizard-nav {
                padding-bottom: 6px !important;
                margin-bottom: 6px !important;
            }
            
            .lab-section {
                margin-bottom: 10px;
            }
            
            .lab-section-title {
                font-size: 1.2em;
                margin-bottom: 8px;
            }
            
            .lab-card {
                padding: 12px;
                min-height: 70px;
            }
            
            .lab-time-slot {
                min-height: 50px;
            }
        }

        /* Tối ưu cho màn hình có chiều cao rất thấp */
        @media (max-height: 600px) {
            .lab-container {
                margin: 2px auto;
                padding: 8px;
            }
            
            .lab-header {
                margin-bottom: 8px;
            }
            
            .lab-title {
                font-size: 1.3em;
            }
            
            .lab-subtitle {
                font-size: 0.9em;
            }
            
            .wizard-nav {
                padding-bottom: 4px !important;
                margin-bottom: 4px !important;
            }
            
            .lab-section {
                margin-bottom: 8px;
            }
            
            .lab-section-title {
                font-size: 1.1em;
                margin-bottom: 6px;
            }
            
            .lab-card {
                padding: 10px;
                min-height: 60px;
            }
            
            .lab-time-slot {
                min-height: 45px;
            }
        }

        /* Responsive cho các màn hình khác nhau */
        @media (min-width: 1920px) {
            .lab-container {
                max-width: 1600px;
                margin: 15px auto;
            }
            
            .lab-grid {
                grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
                gap: 15px;
            }
        }

        @media (min-width: 2560px) {
            .lab-container {
                max-width: 1800px;
                margin: 20px auto;
            }
            
            .lab-grid {
                grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
                gap: 18px;
            }
        }

        @media (min-width: 3840px) {
            .lab-container {
                max-width: 2000px;
                margin: 25px auto;
            }
            
            .lab-grid {
                grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
                gap: 20px;
            }
        }

        @media (max-width: 1600px) {
            .lab-container {
                max-width: 1300px;
                margin: 8px auto;
            }
        }

        @media (max-width: 1366px) {
            .lab-container {
                max-width: 1200px;
                margin: 5px auto;
                padding: 12px;
            }
            
            .lab-grid {
                grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
                gap: 10px;
            }
        }

        @media (max-width: 1200px) {
            .lab-container {
                max-width: 1000px;
                padding: 10px;
            }
        }

        @media (max-width: 992px) {
            .lab-container {
                max-width: 800px;
                padding: 8px;
            }

            .lab-grid {
                grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
                gap: 8px;
            }
        }

        @media (max-width: 768px) {
            .lab-container {
                max-width: 100vw;
                padding: 5px;
                margin: 2px auto;
            }

            .lab-grid {
                grid-template-columns: 1fr;
                gap: 8px;
            }
        }

        /* Tối ưu cho màn hình điện thoại - Mobile Phone Optimization */
        @media (max-width: 480px) {
            .lab-container {
                max-width: 100vw;
                padding: 8px;
                margin: 5px auto;
                border-radius: 10px;
            }

            .lab-header {
                margin-bottom: 12px;
            }

            .lab-title {
                font-size: 1.4em;
                margin: 0 0 3px 0;
                line-height: 1.2;
            }

            .lab-subtitle {
                font-size: 0.9em;
                line-height: 1.3;
            }

            .wizard-nav {
                gap: 3px !important;
                padding-bottom: 6px !important;
                margin-bottom: 6px !important;
                flex-wrap: wrap;
            }

            .wizard-step-nav {
                min-width: 70px !important;
                min-height: 35px !important;
                font-size: 0.75em !important;
                padding: 4px 6px !important;
                border-radius: 6px !important;
                margin: 1px !important;
            }

            .wizard-step-icon {
                font-size: 0.8em !important;
                margin-right: 2px !important;
            }

            .wizard-step-label {
                font-size: 0.7em !important;
                line-height: 1.1;
            }

            .wizard-navigation-buttons {
                margin-bottom: 4px !important;
                text-align: center !important;
            }

            .wizard-navigation-buttons button {
                padding: 8px 12px !important;
                font-size: 0.85em !important;
                margin: 2px !important;
            }

            .lab-section {
                margin-bottom: 12px;
            }

            .lab-section-title {
                font-size: 1.1em;
                margin-bottom: 8px;
            }

            .lab-card {
                padding: 12px;
                min-height: 60px;
                border-radius: 8px;
            }

            .lab-card-title {
                font-size: 1em !important;
                margin-bottom: 4px;
            }

            .lab-card-info {
                font-size: 0.8em;
                margin-top: 4px;
            }

            .lab-time-slots {
                grid-template-columns: 1fr !important;
                gap: 8px !important;
            }

            .lab-time-slot {
                min-height: 50px;
                margin: 0;
                width: 100% !important;
            }

            .lab-chemicals-grid {
                gap: 8px;
            }

            .lab-payment-methods {
                gap: 10px;
                margin-top: 12px;
            }

            .lab-payment-card {
                padding: 15px;
                border-radius: 10px;
            }

            .lab-payment-icon {
                font-size: 2rem;
                margin-bottom: 10px;
            }

            .lab-payment-title {
                font-size: 1.5em !important;
            }

            .lab-payment-desc {
                font-size: 1em !important;
            }

            .lab-summary {
                margin-top: 12px;
                padding: 12px;
            }

            .lab-note {
                font-size: 0.9em !important;
                margin-top: 8px;
            }

            /* Tối ưu input fields cho mobile */
            input[type="date"] {
                width: 100%;
                height: 40px;
                font-size: 1rem;
                padding: 6px 10px;
            }

            select, input[type="text"], input[type="email"], textarea {
                font-size: 1rem;
                padding: 8px 10px;
                height: 40px;
            }

            .lab-btn {
                padding: 8px 16px !important;
                font-size: 0.9em !important;
                border-radius: 6px !important;
            }
        }

        /* Tối ưu cho màn hình điện thoại nhỏ */
        @media (max-width: 360px) {
            .lab-container {
                padding: 6px;
                margin: 3px auto;
            }

            .lab-title {
                font-size: 1.2em;
            }

            .lab-subtitle {
                font-size: 0.8em;
            }

            .wizard-step-nav {
                min-width: 60px !important;
                min-height: 32px !important;
                font-size: 0.7em !important;
                padding: 3px 5px !important;
            }

            .wizard-step-icon {
                font-size: 0.75em !important;
                margin-right: 1px !important;
            }

            .wizard-step-label {
                font-size: 0.65em !important;
            }

            .lab-section-title {
                font-size: 1em;
                margin-bottom: 6px;
            }

            .lab-card {
                padding: 10px;
                min-height: 55px;
            }

            .lab-card-title {
                font-size: 0.9em !important;
            }

            .lab-card-info {
                font-size: 0.75em;
            }

            .lab-time-slot {
                min-height: 45px;
            }

            .lab-payment-card {
                padding: 12px;
            }

            .lab-payment-icon {
                font-size: 1.8rem;
            }

            .lab-payment-title {
                font-size: 1.3em !important;
            }

            .lab-payment-desc {
                font-size: 0.9em !important;
            }
        }

        /* Tối ưu cho màn hình điện thoại có chiều cao thấp */
        @media (max-width: 480px) and (max-height: 700px) {
            .lab-container {
                margin: 2px auto;
                padding: 6px;
            }

            .lab-header {
                margin-bottom: 8px;
            }

            .lab-title {
                font-size: 1.2em;
            }

            .lab-subtitle {
                font-size: 0.8em;
            }

            .wizard-nav {
                padding-bottom: 4px !important;
                margin-bottom: 4px !important;
            }

            .lab-section {
                margin-bottom: 8px;
            }

            .lab-section-title {
                font-size: 1em;
                margin-bottom: 6px;
            }

            .lab-card {
                padding: 10px;
                min-height: 50px;
            }

            .lab-time-slot {
                min-height: 40px;
            }
        }

        /* Tối ưu cho màn hình điện thoại có chiều cao rất thấp */
        @media (max-width: 480px) and (max-height: 600px) {
            .lab-container {
                margin: 1px auto;
                padding: 4px;
            }

            .lab-header {
                margin-bottom: 6px;
            }

            .lab-title {
                font-size: 1.1em;
            }

            .lab-subtitle {
                font-size: 0.75em;
            }

            .wizard-nav {
                padding-bottom: 3px !important;
                margin-bottom: 3px !important;
            }

            .wizard-step-nav {
                min-height: 30px !important;
                font-size: 0.7em !important;
                padding: 2px 4px !important;
            }

            .lab-section {
                margin-bottom: 6px;
            }

            .lab-section-title {
                font-size: 0.9em;
                margin-bottom: 4px;
            }

            .lab-card {
                padding: 8px;
                min-height: 45px;
            }

            .lab-time-slot {
                min-height: 35px;
            }
        }

        .lab-title {
            color: #ffffff;
            /* Màu chữ bạn muốn */
        }

        .lab-summary-title {
            color: #ffffff;
            /* Màu chữ bạn muốn */
        }

        /* Tăng kích thước ô chọn ngày */
        input[type="date"] {
            width: 220px;
            height: 44px;
            font-size: 1.1rem;
            padding: 8px 12px;
        }

        .lab-time-slot.available-green {
            background-color: #d4f8e8;
            /* xanh lá đậm hơn */
            border: 2px solid #28a745;
            box-shadow: 0 2px 8px rgba(40, 167, 69, 0.08);
        }

        .lab-time-slot.booked-red {
            background-color: #ffe0e0;
            /* đỏ nhạt đậm hơn */
            border: 2px solid #dc3545;
            box-shadow: 0 2px 8px rgba(220, 53, 69, 0.08);
            pointer-events: none;
            opacity: 0.7;
        }

        .lab-time-slot.pending-yellow {
            background-color: #fff3cd;
            /* vàng đậm hơn */
            border: 2px solid #ffc107;
            box-shadow: 0 2px 8px rgba(255, 193, 7, 0.08);
            pointer-events: none;
            opacity: 0.7;
        }

        .lab-time-slot {
            border-radius: 12px;
            margin: 12px 18px 12px 0;
            min-width: 160px;
            min-height: 70px;
            display: inline-block;
            vertical-align: top;
            box-sizing: border-box;
        }

        .lab-time-slots {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px 18px;
            justify-items: center;
        }

        .lab-time-slot {
            width: 95%;
            margin: 0;
        }

        .nip-header__nav .region-primary-menu .nav .menu-item .sub-arrow:after {
            font-family: "FontAwesome";
            content: "" !important;
            display: none;
        }

        .layout-wrap {
            overflow: visible !important;
        }

        .footer-contact p {
            color: #111 !important;
            font-size: 16px !important;
            font-weight: 600 !important;
            margin-bottom: 0 !important;
        }

        .footer-menu a {
            font-weight: 600 !important;
        }

        .lab-time-slot input[type="checkbox"]:checked+.lab-time-content {
            background-color: #0D0C55;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
        }

        .lab-time-slot.available-green {
            background-color: #e8f5e9;
            /* light green */
            border: 1px solid #4caf50;
        }

        .lab-time-slot.booked-yellow {
            background-color: #fffde7;
            /* light yellow */
            border: 1px solid #ffeb3b;
        }

        .lab-time-slot.booked-red {
            background-color: #ffebee;
            /* light red */
            border: 1px solid #f44336;
        }

        .lab-time-slots .lab-placeholder {
            grid-column: 1 / -1;
            width: 100%;
            max-width: 100%;
            text-align: left;
        }

        .lab-placeholder p {
            white-space: normal;
            word-break: break-word;
            font-size: 1.1rem;
            margin: 12px 0;
        }

        .lab-note {
            font-size: 1.18rem !important;
            font-weight: 500;
        }

        /* Payment Methods Styles */
        .lab-payment-methods {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .lab-payment-option {
            cursor: pointer;
            display: block;
        }

        .lab-payment-option input[type="radio"] {
            display: none;
        }

        .lab-payment-card {
            background: #f8f9fa;
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            transition: all 0.3s ease;
            position: relative;
        }

        .lab-payment-option input[type="radio"]:checked + .lab-payment-card {
            background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%) !important;
            color: #fff !important;
            border-color: #0D0C55 !important;
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(13, 12, 85, 0.3);
        }

        .lab-payment-icon {
            font-size: 3rem;
            margin-bottom: 15px;
        }

        .lab-payment-title {
            font-size: 2em !important;
            font-weight: 800 !important;
        }

        .lab-payment-desc {
            font-size: 1.2em !important;
        }

        .lab-token-balance {
            font-size: 1.2em !important;
            font-weight: 700 !important;
        }

        .lab-payment-option input[type="radio"]:checked + .lab-payment-card .lab-token-balance {
            background: rgba(255, 255, 255, 0.2);
        }

        /* Tăng độ đậm và rõ cho màu viền các khung giờ */
        .lab-time-slot.available-green {
            background-color: #d4f8e8;
            border: 3px solid #28a745;
            box-shadow: 0 2px 12px rgba(40, 167, 69, 0.18);
        }

        .lab-time-slot.booked-red {
            background-color: #ffe0e0;
            border: 3px solid #dc3545;
            box-shadow: 0 2px 12px rgba(220, 53, 69, 0.18);
            pointer-events: none;
            opacity: 0.7;
        }

        .lab-time-slot.pending-yellow {
            background-color: #fff3cd;
            border: 3px solid #ffc107;
            box-shadow: 0 2px 12px rgba(255, 193, 7, 0.18);
            pointer-events: none;
            opacity: 0.7;
        }

        .lab-time-slot input[type="checkbox"]:checked+.lab-time-content {
            background-color: #0D0C55;
            color: white;
            border: 3px solid #0D0C55 !important;
            box-shadow: 0 0 0 4px rgba(13,12,85,0.2);
            transform: translateY(-2px);
        }
        .lab-chemicals-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
        }
        @media (max-width: 992px) {
            .lab-chemicals-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        @media (max-width: 600px) {
            .lab-chemicals-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Google Maps Styles */
        .lab-map-container {
            margin-top: 20px;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .lab-map {
            width: 100%;
            height: 300px;
            border-radius: 12px;
        }

        .lab-address-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-top: 10px;
            border-left: 4px solid #0D0C55;
        }

        .lab-address-title {
            font-weight: 600;
            color: #0D0C55;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .lab-address-text {
            color: #666;
            line-height: 1.5;
            margin-bottom: 10px;
        }

        .lab-map-link {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: #0D0C55;
            text-decoration: none;
            font-weight: 500;
            padding: 5px 10px;
            border-radius: 6px;
            background: rgba(0, 49, 154, 0.1);
            transition: all 0.2s;
        }

        .lab-map-link:hover {🧪 PCR Lab Center
        
            background: rgba(0, 49, 154, 0.2);
            text-decoration: none;
            color: #0D0C55;
        }

        .lab-card-with-map {
            position: relative;
        }

        .lab-map-toggle {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(0, 49, 154, 0.9);
            color: white;
            border: none;
            border-radius: 50%;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
            z-index: 10;
        }

        .lab-map-toggle:hover {
            background: rgba(0, 49, 154, 1);
            transform: scale(1.1);
        }

        .lab-card-title {
            font-size: 1.6em !important;
            font-weight: 700 !important;
        }
    </style>
    <style>
        /* --- Tối ưu wizard cho màn hình máy tính --- */
        .wizard-nav {
            gap: 4px !important;
            padding-bottom: 8px !important;
            margin-bottom: 8px !important;
        }

        .wizard-step-nav {
            padding: 6px 10px !important;
            font-size: 0.9em !important;
            border-radius: 8px !important;
            min-width: 100px !important;
            min-height: 45px !important;
            box-shadow: 0 1px 3px rgba(21, 101, 192, 0.08) !important;
            transition: background 0.2s;
        }

        .wizard-step-nav .wizard-step-icon {
            font-size: 1em !important;
            margin-right: 3px;
        }

        .wizard-step-label {
            font-size: 0.9em !important;
            font-weight: 600 !important;
        }

        @media (min-width: 1920px) {
            .wizard-step-nav {
                min-width: 120px !important;
                min-height: 50px !important;
                font-size: 1em !important;
                padding: 8px 12px !important;
            }
        }

        @media (max-width: 1366px) {
            .wizard-step-nav {
                min-width: 90px !important;
                min-height: 40px !important;
                font-size: 0.85em !important;
                padding: 5px 8px !important;
            }
        }

        @media (max-width: 768px) {
            .wizard-step-nav {
                min-width: 80px !important;
                min-height: 38px !important;
                font-size: 0.8em !important;
                padding: 4px 6px !important;
            }
        }
    </style>
    <style>
.wizard-step-nav {
    transition: background 0.2s, box-shadow 0.2s, color 0.2s, transform 0.15s;
    position: relative;
    overflow: hidden;
}
.wizard-step-nav:hover {
    background: linear-gradient(90deg, #ff9800 60%, #ffd54f 100%) !important;
    color: #222 !important;
    box-shadow: 0 8px 24px rgba(255,152,0,0.25) !important;
    cursor: pointer !important;
    transform: translateY(-2px) scale(1.04);
    z-index: 2;
}
.wizard-step-nav::after {
    content: '';
    position: absolute;
    left: 20%;
    right: 20%;
    bottom: 6px;
    height: 3px;
    background: #ff9800;
    border-radius: 2px;
    opacity: 0;
    transition: opacity 0.2s, left 0.2s, right 0.2s;
}
.wizard-step-nav:hover::after {
    left: 10%;
    right: 10%;
    opacity: 1;
}

        /* Khóa các nút wizard */
        .wizard-step-nav {
            pointer-events: none !important;
            cursor: default !important;
        }

.wizard-step-nav:hover {
            background: linear-gradient(90deg,#0D0C55 60%,#72ACD6 100%) !important;
    color: #fff !important;
    box-shadow: 0 2px 12px rgba(21,101,192,0.13) !important;
    cursor: default !important;
    transform: none !important;
    z-index: 1 !important;
}

.wizard-step-nav:hover::after {
    opacity: 0 !important;
}
</style>

    <?php echo $__env->make('frontend.component.tuan.lab.head', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

    <script>
        window.translations = {
            select_location_first: "<?php echo e(__('messages.booking.select_location_first')); ?>",
            select_lab_first: "<?php echo e(__('messages.booking.select_lab_first')); ?>",
            select_device_date_first: "<?php echo e(__('messages.booking.select_device_date_first')); ?>",
            loading_data: "<?php echo e(__('messages.booking.loading_data')); ?>",
            no_labs_at_location: "<?php echo e(__('messages.booking.no_labs_at_location')); ?>",
            error_loading_labs: "<?php echo e(__('messages.booking.error_loading_labs')); ?>",
            error_loading_data: "<?php echo e(__('messages.booking.error_loading_data')); ?>",
            no_devices_in_lab: "<?php echo e(__('messages.booking.no_devices_in_lab')); ?>",
            error_loading_devices: "<?php echo e(__('messages.booking.error_loading_devices')); ?>",
            price_per_operation: "<?php echo e(__('messages.booking.price_per_operation')); ?>",
            per_action: "<?php echo e(__('messages.booking.per_action')); ?>",
            available_slot: "<?php echo e(__('messages.booking.available_slot')); ?>",
            booked: "<?php echo e(__('messages.booking.booked')); ?>",
            pending_confirmation: "<?php echo e(__('messages.booking.pending_confirmation')); ?>",
            no_time_slots: "<?php echo e(__('messages.booking.no_time_slots')); ?>",
            no_consecutive_available_slots: "<?php echo e(__('messages.booking.no_consecutive_available_slots')); ?>",
            error_loading_time_slots: "<?php echo e(__('messages.booking.error_loading_time_slots')); ?>",
            error_loading_booking_summary: "<?php echo e(__('messages.booking.error_loading_booking_summary')); ?>",
            will_show_when_selected: "<?php echo e(__('messages.booking.will_show_when_selected')); ?>",
            will_calculate_when_select_device: "<?php echo e(__('messages.booking.will_calculate_when_select_device')); ?>",
            please_fill_all_information_and_select_time_slot: "<?php echo e(__('messages.booking.please_fill_all_information_and_select_time_slot')); ?>",
            error_occurred_please_try_again: "<?php echo e(__('messages.booking.error_occurred_please_try_again')); ?>",
            map_view: "<?php echo e(__('messages.lab_booking.map_view')); ?>",
            map_detail_address: "<?php echo e(__('messages.lab_booking.map_detail_address')); ?>",
            map_open_google_maps: "<?php echo e(__('messages.lab_booking.map_open_google_maps')); ?>",
            map_not_available: "<?php echo e(__('messages.lab_booking.map_not_available')); ?>",
            contact_lab_info: "<?php echo e(__('messages.lab_booking.contact_lab_info')); ?>",
            contact_lab_name: "<?php echo e(__('messages.lab_booking.contact_lab_name')); ?>",
            contact_address: "<?php echo e(__('messages.lab_booking.contact_address')); ?>",
            contact_phone: "<?php echo e(__('messages.lab_booking.contact_phone')); ?>",
            contact_website: "<?php echo e(__('messages.lab_booking.contact_website')); ?>",
            contact_manager_title: "<?php echo e(__('messages.lab_booking.contact_manager_title')); ?>",
            contact_full_name: "<?php echo e(__('messages.lab_booking.contact_full_name')); ?>",
            contact_none: "<?php echo e(__('messages.lab_booking.contact_none')); ?>",
            popup_token_confirm_title: "<?php echo e(__('messages.lab_booking.popup_token_confirm_title')); ?>",
            popup_token_current_balance: "<?php echo e(__('messages.lab_booking.popup_token_current_balance')); ?>",
            popup_token_amount_due: "<?php echo e(__('messages.lab_booking.popup_token_amount_due')); ?>",
            popup_token_remaining_balance: "<?php echo e(__('messages.lab_booking.popup_token_remaining_balance')); ?>",
            popup_confirm: "<?php echo e(__('messages.lab_booking.popup_confirm')); ?>",
            popup_cancel: "<?php echo e(__('messages.lab_booking.popup_cancel')); ?>",
            popup_topup: "<?php echo e(__('messages.lab_booking.popup_topup')); ?>",
            popup_insufficient_balance: "<?php echo e(__('messages.lab_booking.popup_insufficient_balance')); ?>",
            popup_cannot_fetch_balance: "<?php echo e(__('messages.lab_booking.popup_cannot_fetch_balance')); ?>",
            popup_processing: "<?php echo e(__('messages.lab_booking.popup_processing')); ?>",
            popup_success_redirecting: "<?php echo e(__('messages.lab_booking.popup_success_redirecting')); ?>"
        };
    </script>

</head>

<body>
    
    <?php echo $__env->make('frontend.component.phusa.header', ['menu' => $menu ?? [], 'system' => $system ?? config('apps.general'), 'categories' => $categories ?? []], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <?php if(!Auth::guard('customer')->check()): ?>
    <script>
        window.location.href = "<?php echo e(route('fe.auth.login')); ?>";
    </script>
    <?php endif; ?>

         <div class="lab-container" style="margin-top: 20px; margin-bottom: 20px;">
        <div class="lab-header">
            <h1 class="lab-title">🧪 <?php echo e(__('messages.lab_booking.heading')); ?></h1>
            <p class="lab-subtitle"><?php echo e(__('messages.lab_booking.subtitle')); ?></p>
        </div>

        <div class="lab-content">
            <?php if($errors->any()): ?>
            <div class="alert alert-danger">
                <ul>
                    <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li><?php echo e($error); ?></li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            </div>
            <?php endif; ?>

            <form class="lab-form" method="POST" action="<?php echo e(route('lab-booking.store')); ?>" id="bookingForm">
                <?php echo csrf_field(); ?>
                                                   <!-- Wizard Navigation -->
                  <ul class="wizard-nav" id="wizardNav" style="display:flex;list-style:none;padding:0 0 12px 0;gap:6px;justify-content:center;">
                      <li class="wizard-step-nav active" data-step="1" style="background:linear-gradient(90deg,#0D0C55 60%,#72ACD6 100%);color:#fff;font-weight:600;border-radius:12px 0 0 12px;padding:8px 16px;box-shadow:0 2px 8px rgba(13,12,85,0.13);display:flex;align-items:center;gap:5px;font-size:0.95em;transition:background 0.2s;font-family:'Montserrat',sans-serif;">
                          <span class="wizard-step-icon" style="font-size:1.1em;">📍</span> <span class="wizard-step-label">1. <?php echo e(__('messages.booking.select_location')); ?></span>
                      </li>
                      <li class="wizard-step-nav" data-step="2" style="background:linear-gradient(90deg,#0D0C55 60%,#72ACD6 100%);color:#fff;font-weight:600;padding:8px 16px;display:flex;align-items:center;gap:5px;font-size:0.95em;transition:background 0.2s;font-family:'Montserrat',sans-serif;">
                          <span class="wizard-step-icon" style="font-size:1.1em;">🏢</span> <span class="wizard-step-label">2. <?php echo e(__('messages.booking.select_lab')); ?></span>
                      </li>
                      <li class="wizard-step-nav" data-step="3" style="background:linear-gradient(90deg,#0D0C55 60%,#72ACD6 100%);color:#fff;font-weight:600;padding:8px 16px;display:flex;align-items:center;gap:5px;font-size:0.95em;transition:background 0.2s;font-family:'Montserrat',sans-serif;">
                          <span class="wizard-step-icon" style="font-size:1.1em;">🖥️</span> <span class="wizard-step-label">3. <?php echo e(__('messages.booking.select_device')); ?></span>
                      </li>
                      <li class="wizard-step-nav" data-step="4" style="background:linear-gradient(90deg,#0D0C55 60%,#72ACD6 100%);color:#fff;font-weight:600;padding:8px 16px;display:flex;align-items:center;gap:5px;font-size:0.95em;transition:background 0.2s;font-family:'Montserrat',sans-serif;">
                          <span class="wizard-step-icon" style="font-size:1.1em;">📅</span> <span class="wizard-step-label">4. <?php echo e(__('messages.booking.select_date_time')); ?></span>
                      </li>
                      <li class="wizard-step-nav" data-step="5" style="background:linear-gradient(90deg,#0D0C55 60%,#72ACD6 100%);color:#fff;font-weight:600;padding:8px 16px;display:flex;align-items:center;gap:5px;font-size:0.95em;transition:background 0.2s;font-family:'Montserrat',sans-serif;">
                          <span class="wizard-step-icon" style="font-size:1.1em;">🧪</span> <span class="wizard-step-label">5. <?php echo e(__('messages.booking.select_chemical_supplies')); ?></span>
                      </li>
                      <li class="wizard-step-nav" data-step="6" style="background:linear-gradient(90deg,#0D0C55 60%,#72ACD6 100%);color:#fff;font-weight:600;border-radius:0 12px 12px 0;padding:8px 16px;box-shadow:0 2px 8px rgba(13,12,85,0.13);display:flex;align-items:center;gap:5px;font-size:0.95em;transition:background 0.2s;font-family:'Montserrat',sans-serif;">
                          <span class="wizard-step-icon" style="font-size:1.1em;">💳</span> <span class="wizard-step-label">6. <?php echo e(__('messages.booking.payment_method')); ?></span>
                      </li>
                  </ul>
                 
                                                  <!-- Wizard Navigation Buttons -->
                 <div class="wizard-navigation-buttons" style="text-align:right;margin-bottom:5px;">
                      <button type="button" class="lab-btn lab-btn-secondary wizard-prev" style="margin-right:8px;display:none;padding:6px 12px;font-size:0.9em;">⬅️ <?php echo e(__('messages.lab_booking.back')); ?></button>
                      <button type="button" class="lab-btn lab-btn-primary wizard-next" style="padding:6px 12px;font-size:0.9em;"><?php echo e(__('messages.lab_booking.next')); ?> ➡️</button>
                      <button type="submit" class="lab-btn lab-btn-primary" id="submit-btn" style="display:none;padding:6px 12px;font-size:0.9em;">✅ <?php echo e(__('messages.booking.confirm_booking')); ?></button>
                  </div>
                 
                 <!-- Khu vực hiển thị lỗi nổi bật -->
                 <div id="wizard-error-message" class="alert alert-danger" style="display:none;font-size:1.08em;font-weight:500;"></div>
                 <!-- Div báo lỗi -->
                 <div id="lab-error-message" class="alert alert-danger" style="display:none;"></div>

                <!-- Step 1: Chọn địa điểm -->
                <div class="wizard-step" data-step="1">
                    <div class="lab-section">
                        <h2 class="lab-section-title">
                            <span class="lab-section-number">1</span>
                            <span><?php echo e(__('messages.booking.select_location')); ?></span> <span class="lab-required">*</span>
                        </h2>
                        <div class="lab-grid" id="locations-grid">
                            <?php
                            // Icon map cho các địa điểm phổ biến, có thể dễ dàng mở rộng
                            $locationIcons = [
                                'Đà Nẵng' => '🌉',
                                'Huế' => '🏯',
                                'Hà Nội' => '🏛️',
                                'TP.HCM' => '🏙️',
                                'Hồ Chí Minh' => '🏙️',
                                'Cần Thơ' => '🌾',
                                'Hải Phòng' => '⚓',
                                'Nha Trang' => '🏖️',
                                'Vũng Tàu' => '🌊',
                                'Đà Lạt' => '🌲',
                            ];
                            ?>
                            <?php $__currentLoopData = $locations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $location): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <label for="location_<?php echo e($location->id); ?>" class="lab-card-label">
                                <input type="radio" id="location_<?php echo e($location->id); ?>" name="location_id"
                                    value="<?php echo e($location->id); ?>" class="lab-radio-group location-radio" required
                                    <?php echo e(old('location_id') == $location->id ? 'checked' : ''); ?>>
                                <div class="lab-card">
                                    <div class="lab-card-icon">
                                        <?php echo e($locationIcons[$location->name] ?? '📍'); ?>

                                    </div>
                                    <div class="lab-card-title"><?php echo e($location->display_name); ?></div>
                                    <div class="lab-card-info"><?php echo e($location->labs_count); ?> <?php echo e(__('messages.booking.available_rooms')); ?></div>
                                </div>
                            </label>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                    </div>
                                         <div class="wizard-guide" style="background:linear-gradient(90deg,#EEFFFF 60%,#fffde7 100%);border-radius:8px;padding:12px 16px;margin-top:10px;border:2px solid #72ACD6;box-shadow:0 3px 12px rgba(114,172,214,0.08);">
                         <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;">
                             <span style="font-size:1.5em;line-height:1;">🧭</span>
                             <span style="font-size:1.1em;font-weight:700;color:#0D0C55;letter-spacing:0.3px;font-family:'Montserrat',sans-serif;"><?php echo e(__('messages.lab_booking.guide_title')); ?></span>
                         </div>
                         <ol style="margin:6px 0 0 15px;padding:0;font-size:0.95em;">
                             <?php $__currentLoopData = __('messages.lab_booking.guide_steps'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $step): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                             <li style="margin-bottom:1px;"><?php echo $step; ?></li>
                             <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                         </ol>
                         <div style="color:#0D0C55;font-size:0.9em;margin-top:6px;font-family:'SVN-Shape',sans-serif;"><?php echo __('messages.lab_booking.guide_note'); ?></div>
                     </div>
                </div>

                <!-- Step 2: Chọn Lab -->
                <div class="wizard-step" data-step="2" style="display:none;">
                    <div class="lab-section">
                        <h2 class="lab-section-title">
                            <span class="lab-section-number">2</span>
                            <span><?php echo e(__('messages.booking.select_lab')); ?></span> <span class="lab-required">*</span>
                        </h2>
                        <div class="lab-grid" id="labs-grid">
                            <div class="lab-placeholder">
                                <p><?php echo e(__('messages.booking.select_location_first')); ?></p>
                            </div>
                        </div>
                        
                        <!-- Map and Contact Info for Selected Lab -->
                        <div style="margin-top: 20px; display: flex; gap: 20px; flex-wrap: wrap;">
                            <div id="lab-map-selected-container" style="flex: 1; min-width: 300px; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1); display: none;">
                                <!-- Google Maps iframe will be loaded here -->
                            </div>
                            <div id="lab-contact-info" style="flex: 1; min-width: 300px; background: #EEFFFF; padding: 15px; border-radius: 8px; border-left: 4px solid #0D0C55; display: none;">
                                <div style="font-weight: 600; color: #0D0C55; margin-bottom: 8px; display: flex; align-items: center; gap: 8px; font-family:'Montserrat',sans-serif;">
                                    <span>📞</span>
                                    <span><?php echo e(__('messages.lab_booking.contact_lab_info')); ?></span>
                                </div>
                                <div id="lab-contact-content" style="color: #666; line-height: 1.5;">
                                    <!-- Contact details will be loaded here -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Step 3: Chọn thiết bị -->
                <div class="wizard-step" data-step="3" style="display:none;">
                    <div class="lab-section">
                        <h2 class="lab-section-title">
                            <span class="lab-section-number">3</span>
                            <span><?php echo e(__('messages.booking.select_device')); ?></span> <span class="lab-required">*</span>
                        </h2>
                        <div class="lab-grid device-grid" id="devices-grid">
                            <div class="lab-placeholder">
                                <p><?php echo e(__('messages.booking.select_lab_first')); ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Step 4: Chọn ngày và giờ -->
                <div class="wizard-step" data-step="4" style="display:none;">
                    <div class="lab-section">
                        <h2 class="lab-section-title">
                            <span class="lab-section-number">4</span>
                            <span><?php echo e(__('messages.booking.select_date_time')); ?></span> <span class="lab-required">*</span>
                        </h2>
                        <div class="lab-date-time-section">
                            <div class="lab-date-group">
                                <h4><?php echo e(__('messages.booking.select_date')); ?>:</h4>
                                <input type="text" name="booking_date" class="lab-form-input" required
                                    id="booking-date" value="<?php echo e(old('booking_date')); ?>" placeholder="<?php echo e(__('messages.lab_booking.select_date_placeholder')); ?>">
                            </div>
                            <div class="lab-time-group">
                                <h4><?php echo e(__('messages.booking.select_time_slot')); ?>:</h4>
                                <div class="lab-time-slots" id="time-slots-grid">
                                    <div class="lab-placeholder">
                                        <p><?php echo e(__('messages.booking.select_device_date_first')); ?></p>
                                    </div>
                                </div>
                                <div class="lab-time-slots-note" style="margin-top: 12px; font-size: 15px;">
                                    <span style="display:inline-block; margin-right:18px;"><span style="display:inline-block;width:18px;height:18px;background:#d4f8e8;border-radius:4px;border:2px solid #28a745;vertical-align:middle;margin-right:4px;"></span> <?php echo e(__('messages.booking.available_slot')); ?></span>
                                    <span style="display:inline-block; margin-right:18px;"><span style="display:inline-block;width:18px;height:18px;background:#ffe0e0;border-radius:4px;border:2px solid #dc3545;vertical-align:middle;margin-right:4px;"></span> <?php echo e(__('messages.booking.booked')); ?></span>
                                    <span style="display:inline-block;"><span style="display:inline-block;width:18px;height:18px;background:#fff3cd;border-radius:4px;border:2px solid #ffc107;vertical-align:middle;margin-right:4px;"></span> <?php echo e(__('messages.booking.pending_confirmation')); ?></span>
                                </div>
                                <input type="hidden" name="time_slot_ids[]" id="hidden-time-slot-ids">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Step 5: Hóa chất & vật tư -->
                <div class="wizard-step" data-step="5" style="display:none;">
                    <div class="lab-section">
                        <h2 class="lab-section-title">
                            <span class="lab-section-number">5</span>
                            <?php echo e(__('messages.lab_booking.chemical_supplies_step_title')); ?> <span class="lab-required">*</span>
                        </h2>
                        <div class="lab-chemicals-grid">
                            <?php $__currentLoopData = $chemicalSupplies; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <label class="lab-card-label">
                                <input type="checkbox" name="package_ids[]" value="<?php echo e($item->id); ?>" class="package-checkbox" data-package-id="<?php echo e($item->id); ?>">
                                <div class="lab-card">
                                    <div class="lab-card-title"><?php echo e($item->display_name ?? $item->name); ?></div>
                                    <?php if($item->description): ?>
                                    <div class="lab-card-info"><?php echo $item->display_description ?? $item->description; ?></div>
                                    <?php endif; ?>
                                    <div class="lab-card-price" style="color:#72ACD6;font-weight:600;font-family:'Montserrat',sans-serif;"><?php echo e(number_format($item->price)); ?> <?php echo e(__('messages.customer.form.currency_vnd')); ?></div>
                                    <div class="lab-card-qty" style="margin-top:8px; text-align:center;">
                                        <label style="font-size:0.97em; color:#333; display:inline-flex; align-items:center; gap:6px; justify-content:center;"><?php echo e(__('messages.lab_booking.quantity')); ?>:
                                            <input type="number" name="package_quantities[<?php echo e($item->id); ?>]" class="package-quantity-input" min="0" max="99" value="0" style="width:60px; border:1px solid #72ACD6; border-radius:5px; padding:2px 6px; font-size:1em; text-align:center;" disabled>
                                        </label>
                                    </div>
                                </div>
                            </label>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                        <div class="lab-note">
                            <span class="lab-note-icon">💡</span>
                            <strong><?php echo e(__('messages.booking.note')); ?>:</strong> <?php echo e(__('messages.lab_booking.chemical_supplies_note')); ?>

                        </div>
                    </div>
                </div>

                <!-- Step 6: Chọn phương thức thanh toán -->
                <div class="wizard-step" data-step="6" style="display:none;">
                    <div class="lab-section">
                        <h2 class="lab-section-title">
                            <span class="lab-section-number">6</span>
                            <span><?php echo e(__('messages.booking.payment_method')); ?></span> <span class="lab-required">*</span>
                        </h2>
                        <div class="lab-payment-methods">
                            
                            
                            <label for="payment_accumulated_fund" class="lab-payment-option">
                                <input type="radio" id="payment_accumulated_fund" name="payment_method"
                                    value="accumulated_fund" class="lab-radio-group payment-radio" required>
                                <div class="lab-payment-card" style="position:relative;">
                                                    <a href="/accumulated-fund" class="nap-token-btn" style="position:absolute; right:16px; top:16px;">
                    <span style="font-size:1.15em;">💎</span> <?php echo e(__('messages.lab_booking.deposit_token')); ?>

                </a>
                                    <div class="lab-payment-icon">💎</div>
                                    <div class="lab-payment-title"><?php echo e(__('messages.booking.token_wallet')); ?></div>
                                    <div class="lab-payment-desc"><?php echo e(__('messages.booking.payment_description_token_wallet')); ?></div>
                                    <div class="lab-token-balance" id="token-balance-display" style="display:none;">
                                        <?php echo e(__('messages.booking.token_balance')); ?>: <span id="token-balance-amount">0</span> VNĐ
                                    </div>
                                </div>
                            </label>
                        </div>
                        <div id="payment-error" class="alert alert-danger" style="display:none; margin-top: 10px;">
                            <?php echo e(__('messages.booking.please_select_payment_method')); ?>

                        </div>
                    </div>
                    <div class="lab-summary" id="booking-summary">
                        <h3 class="lab-summary-title"><?php echo e(__('messages.booking.booking_summary')); ?></h3>
                        <div class="lab-summary-item">
                            <span><?php echo e(__('messages.booking.location')); ?>:</span>
                            <span id="summary-location"><?php echo e(__('messages.booking.will_show_when_selected')); ?></span>
                        </div>
                        <div class="lab-summary-item">
                            <span><?php echo e(__('messages.booking.lab')); ?>:</span>
                            <span id="summary-lab"><?php echo e(__('messages.booking.will_show_when_selected')); ?></span>
                        </div>
                        <div class="lab-summary-item">
                            <span><?php echo e(__('messages.booking.device')); ?>:</span>
                            <span id="summary-device"><?php echo e(__('messages.booking.will_show_when_selected')); ?></span>
                        </div>
                        <div class="lab-summary-item">
                            <span><?php echo e(__('messages.booking.date')); ?>:</span>
                            <span id="summary-date"><?php echo e(__('messages.booking.will_show_when_selected')); ?></span>
                        </div>
                        <div class="lab-summary-item">
                            <span><?php echo e(__('messages.booking.time')); ?>:</span>
                            <span id="summary-time"><?php echo e(__('messages.booking.will_show_when_selected')); ?></span>
                        </div>
                        <div class="lab-summary-item">
                            <span><?php echo e(__('messages.lab_booking.summary_chemical_supplies')); ?>:</span>
                            <span id="summary-chemicals"><?php echo e(__('messages.lab_booking.summary_not_selected')); ?></span>
                        </div>
                        <div class="lab-summary-item">
                            <span><?php echo e(__('messages.booking.total_cost')); ?>:</span>
                            <span id="summary-price"><?php echo e(__('messages.booking.will_calculate_when_select_device')); ?></span>
                        </div>
                    </div>
                    <div class="lab-note">
                        <span class="lab-note-icon">💡</span>
                        <strong><?php echo e(__('messages.booking.note')); ?>:</strong>
                        <?php echo e(__('messages.booking.booking_confirmation_email')); ?>

                        <?php echo e(__('messages.booking.bring_personal_documents')); ?>

                    </div>
                </div>
            </form>
        </div>
    </div>

    
    
    <?php echo $__env->make('frontend.component.phusa.footer', [
        'system' => $system ?? config('apps.general'),
        'menu' => $menu ?? []
    ], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

    <script>
        // Global variables
        let allTimeSlots = [];
        let selectedData = {
            location_id: null,
            lab_id: null,
            device_id: null,
            booking_date: null,
            time_slot_ids: [], // đổi từ time_slot_id
            payment_method: null
        };
        let requiredSlots = 1; // Mặc định 1 giờ
        // Thêm biến toàn cục lưu label nhóm slot đã chọn
        let selectedTimeGroupLabels = [];
        // Debounce timer cho updateSummary để tránh gọi API quá nhiều
        let updateSummaryTimer = null;

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            setupEventListeners();

            // Restore old values if validation failed
            const oldLocationId = '<?php echo e(old("location_id")); ?>';
            if (oldLocationId) {
                selectedData.location_id = oldLocationId;
                loadLabs(oldLocationId);
            } else {
                // Trường hợp browser giữ trạng thái radio đã chọn từ lần trước
                const checkedLocation = document.querySelector('.location-radio:checked');
                if (checkedLocation) {
                    selectedData.location_id = checkedLocation.value;
                    loadLabs(checkedLocation.value);
                }
            }

            // Gọi updateSummary khi tick chọn gói hóa chất & VTTH (sử dụng debounce)
            document.querySelectorAll('input[name="package_ids[]"]').forEach(cb => {
                cb.addEventListener('change', function() {
                    updateSummaryDebounced();
                });
            });

            // Khởi tạo Flatpickr cho input ngày
            flatpickr("#booking-date", {
                minDate: "today",
                dateFormat: "Y-m-d",
                allowInput: false, // Không cho nhập tay, chỉ chọn trên lịch
                locale: "vn"
            });

            // --- Số lượng gói hóa chất ---
            document.querySelectorAll('.package-checkbox').forEach(cb => {
                const qtyInput = cb.closest('label').querySelector('.package-quantity-input');
                cb.addEventListener('change', function() {
                    if (cb.checked) {
                        qtyInput.disabled = false;
                        if (parseInt(qtyInput.value) < 1) qtyInput.value = 1;
                    } else {
                        qtyInput.disabled = true;
                        qtyInput.value = 0;
                    }
                    updateSummaryDebounced();
                });
                qtyInput.addEventListener('input', function() {
                    if (cb.checked && (parseInt(qtyInput.value) < 1 || isNaN(qtyInput.value))) {
                        qtyInput.value = 1;
                    }
                    updateSummaryDebounced();
                });
            });
        });

        function setupEventListeners() {
            // Location change
            document.querySelectorAll('.location-radio').forEach(radio => {
                // Khi click lại chính location đang checked, change có thể không bắn
                radio.addEventListener('click', function() {
                    if (this.checked && selectedData.location_id == this.value) {
                        loadLabs(this.value);
                    }
                });

                radio.addEventListener('change', function() {
                    if (this.checked) {
                        selectedData.location_id = this.value;
                        resetSubsequentSelections(['lab', 'device', 'time']);
                        loadLabs(this.value);
                        updateSummaryDebounced();
                    }
                });
            });

            // Date change
            document.getElementById('booking-date').addEventListener('change', function() {
                selectedData.booking_date = this.value;
                if (selectedData.device_id) {
                    loadTimeSlots(selectedData.device_id, this.value);
                }
                updateSummaryDebounced();
            });

            // Form validation
            document.getElementById('bookingForm').addEventListener('change', function() {
                validateForm();
            });

            // Payment method change
            document.querySelectorAll('.payment-radio').forEach(radio => {
                radio.addEventListener('change', function() {
                    selectedData.payment_method = this.value;
                    if (this.value === 'accumulated_fund') {
                        loadTokenBalance(); // Load accumulated fund balance
                    } else {
                        document.getElementById('token-balance-display').style.display = 'none';
                    }
                    updateSummaryDebounced();
                    validateForm();
                });
            });

            // Load token balance on page load
            loadTokenBalance();
        }

        async function loadTokenBalance() {
            try {
                const response = await fetch('/accumulated-fund/balance');
                const data = await response.json();

                if (data.success) {
                    document.getElementById('token-balance-amount').textContent = parseFloat(data.balance).toLocaleString();
                    document.getElementById('token-balance-display').style.display = 'block';
                }
            } catch (error) {
                console.error('Error loading accumulated fund balance:', error);
            }
        }

        async function loadLabs(locationId) {
            const grid = document.getElementById('labs-grid');
            grid.innerHTML = '<div class="lab-loading">🔄 ' + window.translations.loading_data + '</div>';

            try {
                const response = await fetch(`/lab-booking/api/labs/${locationId}`);
                const labs = await response.json();

                if (labs.length === 0) {
                    grid.innerHTML = '<div class="lab-placeholder"><p>' + window.translations.no_labs_at_location + '</p></div>';
                    clearSelectedLabInfo();
                    return;
                }

                let html = '';
                labs.forEach(lab => {
                    const icon = getLabIcon(lab.name);
                    const hasMap = lab.latitude && lab.longitude;
                    const mapButton = hasMap ? '<button type="button" class="lab-map-toggle" onclick="showLabMap(' + lab.id + ', ' + lab.latitude + ', ' + lab.longitude + ', \'' + lab.name + '\')" title="' + window.translations.map_view + '">🗺️</button>' : '';
                    
                    html += `
                        <label for="lab_${lab.id}" class="lab-card-label">
                            <input type="radio" id="lab_${lab.id}" name="lab_id" 
                                   value="${lab.id}" class="lab-radio-group lab-radio" required>
                            <div class="lab-card lab-card-with-map">
                                ${mapButton}
                                <div class="lab-card-icon">${icon}</div>
                                <div class="lab-card-title">${lab.name}</div>
                                ${lab.address ? '<div class="lab-card-address">📍 ' + lab.address + '</div>' : ''}
                            </div>
                        </label>
                    `;
                });

                grid.innerHTML = html;

                // Add event listeners for lab selection
                document.querySelectorAll('input[name="lab_id"]').forEach(radio => {
                    radio.addEventListener('change', function() {
                        if (this.checked) {
                            selectedData.lab_id = this.value;
                            loadDevices(this.value);
                            resetSubsequentSelections(['device', 'time']);
                            updateSummaryDebounced();
                            // Lấy thông tin lab từ labs array
                            const lab = labs.find(l => l.id == this.value);
                            showSelectedLabMap(lab);
                        }
                    });
                });

            } catch (error) {
                showError(window.translations.error_loading_labs);
                console.error('Error loading labs:', error);
                grid.innerHTML = '<div class="lab-error">❌ ' + window.translations.error_loading_data + '</div>';
                clearSelectedLabInfo();
            }
        }

        async function loadDevices(labId) {
            const grid = document.getElementById('devices-grid');
            grid.innerHTML = '<div class="lab-loading">🔄 ' + window.translations.loading_data + '</div>';

            try {
                const response = await fetch(`/lab-booking/api/devices/${labId}`);
                const devices = await response.json();

                if (devices.length === 0) {
                    grid.innerHTML = '<div class="lab-placeholder"><p>' + window.translations.no_devices_in_lab + '</p></div>';
                    return;
                }

                let html = '';
                devices.forEach((device, index) => {
                    html += `
                        <label for="device_${device.id}" class="lab-card-label">
                            <input type="radio" id="device_${device.id}" name="device_id" 
                                   value="${device.id}" class="lab-radio-group device-radio" required data-required-slots="${device.required_slots}">
                            <div class="lab-card">
                                <div class="lab-card-icon">🖥️</div>
                                <div class="lab-card-title">${device.name}</div>
                                <div class="lab-card-price">${window.translations.price_per_operation}: ${formatPrice(device.price)} VNĐ/${window.translations.per_action}</div>
                                <div class="lab-card-info">${device.description}</div>
                            </div>
                        </label>
                    `;
                });

                grid.innerHTML = html;

                // Add event listeners for device selection
                document.querySelectorAll('input[name="device_id"]').forEach(radio => {
                    radio.addEventListener('change', function() {
                        if (this.checked) {
                            selectedData.device_id = this.value;
                            requiredSlots = parseInt(this.getAttribute('data-required-slots')) || 1;
                            const date = document.getElementById('booking-date').value;
                            if (date) {
                                loadTimeSlots(this.value, date);
                            }
                            resetSubsequentSelections(['time']);
                            updateSummaryDebounced();
                        }
                    });
                });

            } catch (error) {
                showError(window.translations.error_loading_devices);
                console.error('Error loading devices:', error);
                grid.innerHTML = '<div class="lab-error">❌ ' + window.translations.error_loading_data + '</div>';
            }
        }

        async function loadTimeSlots(deviceId, date) {
            const grid = document.getElementById('time-slots-grid');
            grid.innerHTML = '<div class="lab-loading">🔄 ' + window.translations.loading_data + '</div>';

            // Lấy lab_id đã chọn từ radio button
            const labRadio = document.querySelector('input[name="lab_id"]:checked');
            const labId = labRadio?.value;
            
            if (!labId) {
                grid.innerHTML = '<div class="lab-placeholder"><p>' + window.translations.select_lab_first + '</p></div>';
                return;
            }

            try {
                const response = await fetch(`/lab-booking/api/available-slots/${deviceId}/${date}?labId=${labId}`);
                const slots = await response.json();

                allTimeSlots = slots;

                if (slots.length === 0) {
                    grid.innerHTML = '<div class="lab-placeholder"><p>' + window.translations.no_time_slots + '</p></div>';
                    return;
                }

                let groups = [];
                let i = 0;
                while (i <= slots.length - requiredSlots) {
                    let group = slots.slice(i, i + requiredSlots);

                    // Kiểm tra liên tiếp
                    let isConsecutive = true;
                    for (let j = 1; j < group.length; j++) {
                        if (group[j - 1].end_time !== group[j].start_time) {
                            isConsecutive = false;
                            break;
                        }
                    }

                    if (isConsecutive) {
                        groups.push({
                            ids: group.map(s => s.id),
                            slots: group,
                            start: group[0].start_time,
                            end: group[group.length - 1].end_time,
                            label: `${group[0].start_time.substring(0, 5)} - ${group[group.length - 1].end_time.substring(0, 5)}`
                        });
                        i += requiredSlots; // chuyển sang nhóm mới
                    } else {
                        i++; // tiếp tục tìm
                    }
                }

                let html = '';
                groups.forEach(group => {
                    let statusLabel = '<small>' + window.translations.available_slot + '</small>';
                    let slotClass = 'available-green';
                    let disabled = '';

                    const allPaid = group.slots.every(slot => slot.status === 'paid');
                    const allPending = group.slots.every(slot => slot.status === 'pending');

                    if (allPaid) {
                        statusLabel = '<small style="color:red;">🔒 ' + window.translations.booked + '</small>';
                        slotClass = 'booked-red';
                        disabled = 'disabled';
                    } else if (allPending) {
                        statusLabel = '<small style="color:orange;">⏳ ' + window.translations.pending_confirmation + '</small>';
                        slotClass = 'pending-yellow';
                        disabled = 'disabled';
                    }

                    html += `
                <label class="lab-time-slot ${slotClass}">
                    <input type="checkbox" name="time_slot_group[]" value="${group.ids.join(',')}" class="time-slot-group-checkbox" ${disabled}>
                    <div class="lab-time-content">
                        <div>${group.label}</div>
                        ${statusLabel}
                    </div>
                </label>
            `;
                });

                if (groups.length === 0) {
                    html = '<div class="lab-placeholder"><p>' + window.translations.no_consecutive_available_slots + '</p></div>';
                }

                html += '<div id="slot-warning" style="color:red;margin-top:10px;display:none;"></div>';
                grid.innerHTML = html;

                // Xử lý chọn nhóm slot hợp lệ
                document.querySelectorAll('.time-slot-group-checkbox:not(:disabled)').forEach(checkbox => {
                    checkbox.addEventListener('change', function() {
                        // Lấy tất cả các checkbox đã chọn
                        const checked = Array.from(document.querySelectorAll('.time-slot-group-checkbox:checked'));
                        // Gộp tất cả id của các nhóm đã chọn
                        selectedData.time_slot_ids = checked.flatMap(cb => cb.value.split(','));
                        // Lưu lại label nhóm đã chọn
                        selectedTimeGroupLabels = checked.map(cb => cb.parentElement.querySelector('.lab-time-content > div').textContent.trim());
                        // Xóa input cũ
                        document.querySelectorAll('input[name="time_slot_ids[]"]').forEach(e => e.remove());
                        const form = document.getElementById('bookingForm');
                        selectedData.time_slot_ids.forEach(id => {
                            const input = document.createElement('input');
                            input.type = 'hidden';
                            input.name = 'time_slot_ids[]';
                            input.value = id;
                            form.appendChild(input);
                        });
                        updateSummaryDebounced();
                        validateForm();
                    });
                });

            } catch (error) {
                showError(window.translations.error_loading_time_slots);
                console.error('Error loading time slots:', error);
                grid.innerHTML = '<div class="lab-error">❌ ' + window.translations.error_loading_data + '</div>';
            }
        }


        // Debounced version của updateSummary để tối ưu performance
        function updateSummaryDebounced() {
            // Clear timer cũ nếu có
            if (updateSummaryTimer) {
                clearTimeout(updateSummaryTimer);
            }
            // Đặt timer mới - chỉ gọi API sau 300ms không có thay đổi
            updateSummaryTimer = setTimeout(() => {
                updateSummary();
            }, 300);
        }

        // Wrapper function để có thể gọi trực tiếp khi cần (không debounce)
        // Ví dụ: sau khi load data xong, cần update summary ngay
        function updateSummaryImmediate() {
            if (updateSummaryTimer) {
                clearTimeout(updateSummaryTimer);
            }
            updateSummary();
        }

        async function updateSummary() {
            try {
                const params = new URLSearchParams();
                if (selectedData.location_id) params.append('location_id', selectedData.location_id);
                if (selectedData.lab_id) params.append('lab_id', selectedData.lab_id);
                if (selectedData.device_id) params.append('device_id', selectedData.device_id);
                if (selectedData.time_slot_ids) params.append('time_slot_ids', selectedData.time_slot_ids);

                // --- Lấy số lượng gói hóa chất đã chọn ---
                const selectedPackageQuantities = Array.from(document.querySelectorAll('.package-checkbox:checked')).map(cb => {
                    const id = cb.getAttribute('data-package-id');
                    const qty = parseInt(cb.closest('label').querySelector('.package-quantity-input').value) || 1;
                    return {id: Number(id), qty: qty};
                });

                // ---
                const response = await fetch(`/lab-booking/api/summary?${params}`);
                const summary = await response.json();
                const selectedLabels = selectedData.time_slot_ids.map(id => {
                    const slot = allTimeSlots.find(s => s.id == id);
                    return slot ? `${slot.start_time.substring(0,5)} - ${slot.end_time.substring(0,5)}` : null;
                }).filter(Boolean);

                // Update summary display
                document.getElementById('summary-location').textContent = summary.location || window.translations.will_show_when_selected;
                document.getElementById('summary-lab').textContent = summary.lab || window.translations.will_show_when_selected;
                document.getElementById('summary-device').textContent = summary.device || window.translations.will_show_when_selected;

                const dateInput = document.getElementById('booking-date');
                document.getElementById('summary-date').textContent = dateInput.value ? formatDate(dateInput.value) :
                    window.translations.will_show_when_selected;

                document.getElementById('summary-time').textContent =
                    (selectedTimeGroupLabels.length > 0) ?
                    selectedTimeGroupLabels.join(', ') :
                    window.translations.will_show_when_selected;

                // Hiển thị hóa chất & vật tư đã chọn
                const chemicalNames = window.chemicalSupplies
                    .map(pkg => {
                        const sel = selectedPackageQuantities.find(s => s.id === pkg.id);
                        return sel && sel.qty > 0 ? `${pkg.name} (x${sel.qty})` : null;
                    })
                    .filter(Boolean);
                document.getElementById('summary-chemicals').textContent =
                    chemicalNames.length > 0 ? chemicalNames.join(', ') : "<?php echo e(__('messages.lab_booking.summary_not_selected')); ?>";

                // --- TÍNH TỔNG CHI PHÍ GIỐNG TRANG THÀNH CÔNG ---
                let devicePrice = Number(summary.device_price) || 0;
                let requiredSlots = Number(summary.required_slots) || 1;
                let selectedSlotCount = selectedData.time_slot_ids ? selectedData.time_slot_ids.length : 0;
                if (!summary.required_slots && document.querySelector('input[name="device_id"]:checked')) {
                    requiredSlots = Number(document.querySelector('input[name="device_id"]:checked').getAttribute('data-required-slots')) || 1;
                }
                const totalGroups = requiredSlots > 0 ? Math.ceil(selectedSlotCount / requiredSlots) : 0;
                const deviceCost = totalGroups * devicePrice;
                // --- Tổng tiền hóa chất theo số lượng ---
                const totalChemical = window.chemicalSupplies
                    .filter(pkg => selectedPackageQuantities.some(sel => sel.id === pkg.id))
                    .reduce((sum, pkg) => {
                        const sel = selectedPackageQuantities.find(s => s.id === pkg.id);
                        return sum + (Number(pkg.price) * (sel ? sel.qty : 0));
                    }, 0);
                const totalCost = deviceCost + totalChemical;
                document.getElementById('summary-price').textContent =
                    totalCost > 0 ? `${formatPrice(totalCost)} VNĐ` : window.translations.will_calculate_when_select_device;
            } catch (error) {
                showError(window.translations.error_loading_booking_summary);
                console.error('Error updating summary:', error);
            }
        }

        function resetSubsequentSelections(types) {
            types.forEach(type => {
                switch (type) {
                    case 'lab':
                        document.getElementById('labs-grid').innerHTML =
                            '<div class="lab-placeholder"><p>' + window.translations.select_location_first + '</p></div>';
                        clearSelectedLabInfo();
                        selectedData.lab_id = null;
                        break;
                    case 'device':
                        document.getElementById('devices-grid').innerHTML =
                            '<div class="lab-placeholder"><p>' + window.translations.select_lab_first + '</p></div>';
                        selectedData.device_id = null;
                        break;
                    case 'time':
                        document.getElementById('time-slots-grid').innerHTML =
                            '<div class="lab-placeholder"><p>' + window.translations.select_device_date_first + '</p></div>';
                        selectedData.time_slot_ids = [];
                        break;
                }
            });
        }

        function clearSelectedLabInfo() {
            const mapContainer = document.getElementById('lab-map-selected-container');
            const contactBox = document.getElementById('lab-contact-info');
            const contactContent = document.getElementById('lab-contact-content');

            if (mapContainer) {
                mapContainer.innerHTML = '';
                mapContainer.style.display = 'none';
            }

            if (contactContent) {
                contactContent.innerHTML = '';
            }

            if (contactBox) {
                contactBox.style.display = 'none';
            }
        }

        // Hàm để hiển thị bản đồ inline trong card
        function showInlineMap(labId, latitude, longitude, labName, address) {
            const card = document.querySelector(`#lab_${labId}`).closest('.lab-card-label');
            const existingMap = card.querySelector('.lab-map-container');
            
            if (existingMap) {
                existingMap.remove();
                return;
            }
            
            const mapContainer = document.createElement('div');
            mapContainer.className = 'lab-map-container';
            mapContainer.innerHTML = `
                <div id="map_${labId}" class="lab-map"></div>
                <div class="lab-address-info">
                    <div class="lab-address-title">
                        <span>📍</span>
                        <span>${window.translations.map_detail_address}</span>
                    </div>
                    <div class="lab-address-text">${address}</div>
                    <a href="https://maps.google.com/?q=${latitude},${longitude}" target="_blank" class="lab-map-link">
                        <span>🗺️</span>
                        <span>${window.translations.map_open_google_maps}</span>
                    </a>
                </div>
            `;
            
            card.appendChild(mapContainer);
            
            // Khởi tạo Google Maps
            setTimeout(() => {
                const map = new google.maps.Map(document.getElementById(`map_${labId}`), {
                    center: { lat: parseFloat(latitude), lng: parseFloat(longitude) },
                    zoom: 15,
                    styles: [
                        {
                            featureType: "poi",
                            elementType: "labels",
                            stylers: [{ visibility: "off" }]
                        }
                    ]
                });
                
                // Thêm marker
                new google.maps.Marker({
                    position: { lat: parseFloat(latitude), lng: parseFloat(longitude) },
                    map: map,
                    title: labName,
                    icon: {
                        url: 'https://maps.google.com/mapfiles/ms/icons/red-dot.png',
                        scaledSize: new google.maps.Size(32, 32)
                    }
                });
            }, 100);
        }

        // Thay thế hàm showSelectedLabMap(lab) bằng logic hiển thị iframe
        function showSelectedLabMap(lab) {
            const mapContainer = document.getElementById('lab-map-selected-container');
            const contactBox = document.getElementById('lab-contact-info');
            const contactContent = document.getElementById('lab-contact-content');
            if (lab) {
                if (lab.google_maps_url) {
                    mapContainer.innerHTML = lab.google_maps_url;
                    mapContainer.style.display = '';
                } else {
                    mapContainer.innerHTML = '<div style="padding:16px;color:#888;text-align:center;">' + window.translations.map_not_available + '</div>';
                    mapContainer.style.display = '';
                }
                // Hiển thị thông tin liên hệ
                let html = '';
                html += `<div><strong>🏢 ${window.translations.contact_lab_name}:</strong> ${lab.name || '-'}</div>`;
                html += lab.address ? `<div><strong>📍 ${window.translations.contact_address}:</strong> ${lab.address}</div>` : '';
                html += lab.phone ? `<div><strong>📞 ${window.translations.contact_phone}:</strong> ${lab.phone}</div>` : '';
                html += lab.email ? `<div><strong>✉️ Email:</strong> ${lab.email}</div>` : '';
                html += lab.website ? `<div><strong>🌐 ${window.translations.contact_website}:</strong> <a href="${lab.website}" target="_blank">${lab.website}</a></div>` : '';
                // Thông tin người phụ trách
                if (lab.staff_name || lab.staff_phone || lab.staff_email) {
                    html += '<hr style="margin:10px 0;">';
                    html += '<div style="font-weight:600;color:#72ACD6;font-family:\'Montserrat\',sans-serif;">👤 ' + window.translations.contact_manager_title + '</div>';
                    html += lab.staff_name ? `<div><strong>${window.translations.contact_full_name}:</strong> ${lab.staff_name}</div>` : '';
                    html += lab.staff_phone ? `<div><strong>${window.translations.contact_phone}:</strong> ${lab.staff_phone}</div>` : '';
                    html += lab.staff_email ? `<div><strong>Email:</strong> ${lab.staff_email}</div>` : '';
                }
                contactContent.innerHTML = html;
                contactBox.style.display = '';
            } else {
                mapContainer.innerHTML = '<div style="padding:16px;color:#888;text-align:center;">' + window.translations.map_not_available + '</div>';
                mapContainer.style.display = '';
                contactContent.innerHTML = '<div style="color:#888;">' + window.translations.contact_none + '</div>';
                contactBox.style.display = '';
            }
        }

        function validateForm() {
            const form = document.getElementById('bookingForm');
            const submitBtn = document.getElementById('submit-btn');
            const requiredFields = form.querySelectorAll('[required]');
            let allValid = true;

            requiredFields.forEach(field => {
                if (!field.value || (field.type === 'radio' && !form.querySelector(`input[name="${field.name}"]:checked`))) {
                    allValid = false;
                }
            });

            if (!selectedData.time_slot_ids || selectedData.time_slot_ids.length === 0) allValid = false;
            if (!selectedData.payment_method) allValid = false;

            // Kiểm tra phương thức thanh toán
            const paymentError = document.getElementById('payment-error');
            if (!selectedData.payment_method) {
                paymentError.style.display = 'block';
                allValid = false;
            } else {
                paymentError.style.display = 'none';
            }

            submitBtn.disabled = !allValid;
            if (!allValid) {} else {
                hideError();
            }
            return allValid;
        }

        // Utility functions
        function getLabIcon(labName) {
            const name = labName.toLowerCase();
            if (name.includes('hóa')) return '🧪';
            if (name.includes('vật lý')) return '⚡';
            if (name.includes('sinh')) return '🔬';
            if (name.includes('máy tính') || name.includes('computer')) return '💻';
            if (name.includes('ai') || name.includes('ml')) return '🤖';
            return '🏢';
        }

        function formatPrice(price) {
            return new Intl.NumberFormat('vi-VN').format(price);
        }

        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('vi-VN', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
        }

        // Reset form
        document.querySelector('button[type="reset"]').addEventListener('click', function() {
            selectedData = {
                location_id: null,
                lab_id: null,
                device_id: null,
                booking_date: null,
                time_slot_ids: [] // đổi từ time_slot_id
            };

            resetSubsequentSelections(['lab', 'device', 'time']);
            updateSummaryDebounced();
            validateForm();
        });

        // Google Maps Functions
        function showLabMap(labId, latitude, longitude, labName) {
            // Tạo modal để hiển thị bản đồ
            const modal = document.createElement('div');
            modal.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                width: 100vw;
                height: 100vh;
                background: rgba(0,0,0,0.8);
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 10000;
            `;
            
            modal.innerHTML = `
                <div style="background: white; border-radius: 12px; padding: 20px; max-width: 90vw; max-height: 90vh; position: relative;">
                    <button onclick="this.closest('.modal-overlay').remove()" style="position: absolute; top: 10px; right: 15px; background: none; border: none; font-size: 24px; cursor: pointer; color: #666;">×</button>
                    <h3 style="margin-bottom: 15px; color: #0D0C55; font-family:'Montserrat',sans-serif;">${labName}</h3>
                    <div id="map" style="width: 600px; height: 400px; border-radius: 8px;"></div>
                </div>
            `;
            
            modal.className = 'modal-overlay';
            document.body.appendChild(modal);
            
            // Khởi tạo Google Maps
            setTimeout(() => {
                const map = new google.maps.Map(document.getElementById('map'), {
                    center: { lat: parseFloat(latitude), lng: parseFloat(longitude) },
                    zoom: 15,
                    styles: [
                        {
                            featureType: "poi",
                            elementType: "labels",
                            stylers: [{ visibility: "off" }]
                        }
                    ]
                });
                
                // Thêm marker
                new google.maps.Marker({
                    position: { lat: parseFloat(latitude), lng: parseFloat(longitude) },
                    map: map,
                    title: labName,
                    icon: {
                        url: 'https://maps.google.com/mapfiles/ms/icons/red-dot.png',
                        scaledSize: new google.maps.Size(32, 32)
                    }
                });
            }, 100);
        }

        // Hàm để hiển thị bản đồ inline trong card
        function showInlineMap(labId, latitude, longitude, labName, address) {
            const card = document.querySelector(`#lab_${labId}`).closest('.lab-card-label');
            const existingMap = card.querySelector('.lab-map-container');
            
            if (existingMap) {
                existingMap.remove();
                return;
            }
            
            const mapContainer = document.createElement('div');
            mapContainer.className = 'lab-map-container';
            mapContainer.innerHTML = `
                <div id="map_${labId}" class="lab-map"></div>
                <div class="lab-address-info">
                    <div class="lab-address-title">
                        <span>📍</span>
                        <span>${window.translations.map_detail_address}</span>
                    </div>
                    <div class="lab-address-text">${address}</div>
                    <a href="https://maps.google.com/?q=${latitude},${longitude}" target="_blank" class="lab-map-link">
                        <span>🗺️</span>
                        <span>${window.translations.map_open_google_maps}</span>
                    </a>
                </div>
            `;
            
            card.appendChild(mapContainer);
            
            // Khởi tạo Google Maps
            setTimeout(() => {
                const map = new google.maps.Map(document.getElementById(`map_${labId}`), {
                    center: { lat: parseFloat(latitude), lng: parseFloat(longitude) },
                    zoom: 15,
                    styles: [
                        {
                            featureType: "poi",
                            elementType: "labels",
                            stylers: [{ visibility: "off" }]
                        }
                    ]
                });
                
                // Thêm marker
                new google.maps.Marker({
                    position: { lat: parseFloat(latitude), lng: parseFloat(longitude) },
                    map: map,
                    title: labName,
                    icon: {
                        url: 'https://maps.google.com/mapfiles/ms/icons/red-dot.png',
                        scaledSize: new google.maps.Size(32, 32)
                    }
                });
            }, 100);
        }

        function showError(message) {
            let errorDiv = document.getElementById('lab-error-message');
            if (errorDiv) {
                errorDiv.textContent = message;
                errorDiv.style.display = 'block';
            }
        }

        function hideError() {
            let errorDiv = document.getElementById('lab-error-message');
            if (errorDiv) {
                errorDiv.textContent = '';
                errorDiv.style.display = 'none';
            }
        }

        // Bắt sự kiện submit để báo lỗi nếu form chưa hợp lệ
        document.getElementById('bookingForm').addEventListener('submit', function(e) {
            if (!validateForm()) {
                e.preventDefault();
                showError(window.translations.please_fill_all_information_and_select_time_slot);
            }
        });

        // Thay thế hàm showSelectedLabMap(lab) bằng logic hiển thị iframe
        function showSelectedLabMap(lab) {
            const mapContainer = document.getElementById('lab-map-selected-container');
            const contactBox = document.getElementById('lab-contact-info');
            const contactContent = document.getElementById('lab-contact-content');
            if (lab) {
                if (lab.google_maps_url) {
                    mapContainer.innerHTML = lab.google_maps_url;
                    mapContainer.style.display = '';
                } else {
                    mapContainer.innerHTML = '<div style="padding:16px;color:#888;text-align:center;">' + window.translations.map_not_available + '</div>';
                    mapContainer.style.display = '';
                }
                // Hiển thị thông tin liên hệ
                let html = '';
                html += `<div><strong>🏢 ${window.translations.contact_lab_name}:</strong> ${lab.name || '-'}</div>`;
                html += lab.address ? `<div><strong>📍 ${window.translations.contact_address}:</strong> ${lab.address}</div>` : '';
                html += lab.phone ? `<div><strong>📞 ${window.translations.contact_phone}:</strong> ${lab.phone}</div>` : '';
                html += lab.email ? `<div><strong>✉️ Email:</strong> ${lab.email}</div>` : '';
                html += lab.website ? `<div><strong>🌐 Website:</strong> <a href="${lab.website}" target="_blank">${lab.website}</a></div>` : '';
                // Thông tin người phụ trách
                if (lab.staff_name || lab.staff_phone || lab.staff_email) {
                    html += '<hr style="margin:10px 0;">';
                    html += '<div style="font-weight:600;color:#72ACD6;font-family:\'Montserrat\',sans-serif;">👤 ' + window.translations.contact_manager_title + '</div>';
                    html += lab.staff_name ? `<div><strong>${window.translations.contact_full_name}:</strong> ${lab.staff_name}</div>` : '';
                    html += lab.staff_phone ? `<div><strong>${window.translations.contact_phone}:</strong> ${lab.staff_phone}</div>` : '';
                    html += lab.staff_email ? `<div><strong>Email:</strong> ${lab.staff_email}</div>` : '';
                }
                contactContent.innerHTML = html;
                contactBox.style.display = '';
            } else {
                mapContainer.innerHTML = '<div style="padding:16px;color:#888;text-align:center;">' + window.translations.map_not_available + '</div>';
                mapContainer.style.display = '';
                contactContent.innerHTML = '<div style="color:#888;">' + window.translations.contact_none + '</div>';
                contactBox.style.display = '';
            }
        }
    </script>


    <?php echo $__env->make('frontend.component.tuan.lab.script', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

    <!-- Popup xác nhận thanh toán bằng token -->
    <div id="token-confirm-popup" style="display:none; position:fixed; z-index:9999; left:0; top:0; width:100vw; height:100vh; background:rgba(0,0,0,0.4); align-items:center; justify-content:center;">
        <div style="background:#fff; border-radius:18px; padding:36px 28px; max-width:440px; margin:auto; box-shadow:0 12px 36px rgba(0,0,0,0.22); text-align:center; font-size:1.13em;">
                            <h3 style="font-size:1.35em; font-weight:700; margin-bottom:18px;">💎 <?php echo e(__('messages.lab_booking.popup_token_confirm_title')); ?></h3>
            <table style="width:100%; margin-bottom:18px; border-collapse:separate; border-spacing:0 8px;">
                <tr>
                    <td style="text-align:left;">1 VNĐ =</td>
                    <td style="text-align:right;"><b>1 VNĐ</b></td>
                </tr>
                <tr>
                    <td style="text-align:left;"><?php echo e(__('messages.lab_booking.popup_token_current_balance')); ?>:</td>
                    <td style="text-align:right;"><b id="popup-token-balance" style="color:#28a745">...</b> VNĐ</td>
                </tr>
                <tr>
                    <td style="text-align:left;"><?php echo e(__('messages.lab_booking.popup_token_amount_due')); ?>:</td>
                    <td style="text-align:right;"><b id="popup-token-amount">0</b> VNĐ</td>
                </tr>
                <tr id="popup-token-remaining-row">
                    <td style="text-align:left;"><?php echo e(__('messages.lab_booking.popup_token_remaining_balance')); ?>:</td>
                    <td style="text-align:right; font-weight:700;">
                        <span id="popup-token-remaining-icon"></span>
                        <b id="popup-token-remaining">...</b> VNĐ
                    </td>
                </tr>
            </table>
            <div id="popup-token-warning" style="color:red; margin-bottom:10px; display:none; font-weight:500;"></div>
            <div id="popup-token-error" style="color:red; margin-bottom:10px; display:none;"></div>
            <div id="popup-token-actions">
                <button id="popup-token-confirm" class="lab-btn lab-btn-primary" style="margin-right:10px; min-width:110px; font-size:1.08em;"><?php echo e(__('messages.lab_booking.popup_confirm')); ?></button>
                <button id="popup-token-cancel" class="lab-btn lab-btn-secondary" style="min-width:90px; font-size:1.08em;"><?php echo e(__('messages.lab_booking.popup_cancel')); ?></button>
            </div>
            <div id="popup-token-topup" style="display:none; margin-top:10px;">
                <a href="/accumulated-fund" class="lab-btn lab-btn-warning" style="font-size:1.08em;"><?php echo e(__('messages.lab_booking.popup_topup')); ?></a>
            </div>
        </div>
    </div>

    <script>
        // --- Popup xác nhận thanh toán bằng token ---
        const popup = document.getElementById('token-confirm-popup');
        const popupTokenAmount = document.getElementById('popup-token-amount');
        const popupTokenBalance = document.getElementById('popup-token-balance');
        const popupTokenRemaining = document.getElementById('popup-token-remaining');
        const popupTokenWarning = document.getElementById('popup-token-warning');
        const popupTokenError = document.getElementById('popup-token-error');
        const popupTokenConfirm = document.getElementById('popup-token-confirm');
        const popupTokenCancel = document.getElementById('popup-token-cancel');
        const popupTokenActions = document.getElementById('popup-token-actions');
        const popupTokenTopup = document.getElementById('popup-token-topup');
        const popupTokenRemainingRow = document.getElementById('popup-token-remaining-row');
        const popupTokenRemainingIcon = document.getElementById('popup-token-remaining-icon');
        let pendingFormSubmit = null;
        const TOKEN_TO_VND = 1;

        // Khi submit form
        const bookingForm = document.getElementById('bookingForm');
        bookingForm.addEventListener('submit', async function(e) {
            if (selectedData.payment_method === 'accumulated_fund') {
                e.preventDefault();
                // Lấy tổng chi phí từ tóm tắt (tổng tiền cho tất cả khung giờ)
                let price = 0;
                const priceText = document.getElementById('summary-price').textContent;
                if (priceText && priceText.match(/\d/)) {
                    price = parseInt(priceText.replace(/[^\d]/g, '')) || 0;
                } else if (selectedData.device_id && selectedData.time_slot_ids && selectedData.time_slot_ids.length > 0) {
                    // Nếu không lấy được từ summary, tính lại từ số slot * giá thiết bị
                    const deviceRadio = document.querySelector('input[name="device_id"]:checked');
                    if (deviceRadio) {
                        const devicePrice = parseInt(deviceRadio.closest('.lab-card-label').querySelector('.lab-card-price').textContent.replace(/[^\d]/g, '')) || 0;
                        price = devicePrice * selectedData.time_slot_ids.length;
                    }
                }
                const vndAmount = price; // Sử dụng VNĐ trực tiếp
                popupTokenAmount.textContent = vndAmount.toLocaleString();
                // Lấy số dư VNĐ động
                let balance = 0;
                try {
                    const res = await fetch('/accumulated-fund/balance', {
                        method: 'GET',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        credentials: 'same-origin'
                    });
                    
                    if (!res.ok) {
                        throw new Error(`HTTP error! status: ${res.status}`);
                    }
                    
                    const data = await res.json();
                    if (data.success) {
                        balance = parseFloat(data.balance) || 0;
                        popupTokenBalance.textContent = balance.toLocaleString();
                        const remaining = Math.round((balance - vndAmount) * 100) / 100;
                        popupTokenRemaining.textContent = remaining.toLocaleString();
                        // Tối ưu giao diện dòng số dư còn lại
                        if (remaining < 0) {
                            popupTokenRemainingRow.style.color = '#d32f2f';
                            popupTokenRemainingIcon.textContent = '❌';
                            popupTokenWarning.style.display = 'block';
                            popupTokenWarning.textContent = window.translations.popup_insufficient_balance;
                            popupTokenConfirm.style.display = 'none';
                            popupTokenTopup.style.display = 'block';
                        } else {
                            popupTokenRemainingRow.style.color = '#28a745';
                            popupTokenRemainingIcon.textContent = '✅';
                            popupTokenWarning.style.display = 'none';
                            popupTokenConfirm.style.display = 'inline-block';
                            popupTokenTopup.style.display = 'none';
                        }
                    } else {
                        popupTokenBalance.textContent = '...';
                        popupTokenRemaining.textContent = '...';
                        popupTokenWarning.style.display = 'block';
                        popupTokenWarning.textContent = data.message || window.translations.popup_cannot_fetch_balance;
                        popupTokenConfirm.style.display = 'none';
                        popupTokenTopup.style.display = 'none';
                    }
                } catch (err) {
                    console.error('Error fetching wallet balance:', err);
                    popupTokenBalance.textContent = '...';
                    popupTokenRemaining.textContent = '...';
                    popupTokenWarning.style.display = 'block';
                    popupTokenWarning.textContent = window.translations.popup_cannot_fetch_balance;
                    popupTokenConfirm.style.display = 'none';
                    popupTokenTopup.style.display = 'none';
                }
                popupTokenError.style.display = 'none';
                popup.style.display = 'flex';
                pendingFormSubmit = this;
            }
        });

        // Xác nhận thanh toán
        popupTokenConfirm.onclick = async function() {
            popupTokenError.style.display = 'none';
            
            // Hiển thị loading state
            const confirmBtn = popupTokenConfirm;
            const originalText = confirmBtn.textContent;
            confirmBtn.textContent = window.translations.popup_processing;
            confirmBtn.disabled = true;
            confirmBtn.style.opacity = '0.7';
            
            // Lấy dữ liệu form
            const form = pendingFormSubmit;
            const formData = new FormData(form);
            
            try {
                const response = await fetch('/lab-booking/token-wallet-booking', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: formData
                });
                const data = await response.json();
                if (data.success) {
                    // Hiển thị thông báo thành công trước khi redirect
                    confirmBtn.textContent = window.translations.popup_success_redirecting;
                    confirmBtn.style.background = '#28a745';
                    setTimeout(() => {
                        window.location.href = data.redirect || '/lab-booking/success';
                    }, 1000);
                } else {
                    popupTokenError.textContent = data.message || window.translations.error_occurred_please_try_again;
                    popupTokenError.style.display = 'block';
                    // Khôi phục nút
                    confirmBtn.textContent = originalText;
                    confirmBtn.disabled = false;
                    confirmBtn.style.opacity = '1';
                }
            } catch (err) {
                popupTokenError.textContent = window.translations.error_occurred_please_try_again;
                popupTokenError.style.display = 'block';
                // Khôi phục nút
                confirmBtn.textContent = originalText;
                confirmBtn.disabled = false;
                confirmBtn.style.opacity = '1';
            }
        };

        // Hủy popup
        popupTokenCancel.onclick = function() {
            popup.style.display = 'none';
            pendingFormSubmit = null;
        };
    </script>

    <!-- Wizard logic -->
    <script>
        (function() {
            const steps = Array.from(document.querySelectorAll('.wizard-step'));
            const navs = Array.from(document.querySelectorAll('.wizard-step-nav'));
            let currentStep = 1;

            function showStep(step) {
                steps.forEach((el, idx) => {
                    el.style.display = (idx + 1 === step) ? '' : 'none';
                });
                navs.forEach((el, idx) => {
                    // Highlight current step, done steps, and next steps
                    const icon = el.querySelector('.wizard-step-icon');
                    const label = el.querySelector('.wizard-step-label');
                    if (idx + 1 < step) {
                        // Đã hoàn thành
                        el.style.background = 'linear-gradient(90deg,#43a047 60%,#66bb6a 100%)';
                        el.style.color = '#fff';
                        el.style.boxShadow = '0 4px 18px rgba(67,160,71,0.18)';
                        if (icon) icon.textContent = '✅';
                        if (label) label.style.fontWeight = '700';
                    } else if (idx + 1 === step) {
                        // Đang chọn
                        el.style.background = 'linear-gradient(90deg,#F4763E 60%,#ffa366 100%)';
                        el.style.color = '#fff';
                        el.style.boxShadow = '0 4px 18px rgba(244,118,62,0.18)';
                        if (icon) {
                            // Đặt lại icon đúng bước
                            const icons = ['📍', '🏢', '🖥️', '📅', '🧪', '💳'];
                            icon.textContent = icons[idx] || '';
                        }
                        if (label) label.style.fontWeight = '700';
                    } else {
                        // Chưa đến
                        el.style.background = 'linear-gradient(90deg,#0D0C55 60%,#72ACD6 100%)';
                        el.style.color = '#fff';
                        el.style.boxShadow = '0 2px 12px rgba(13,12,85,0.13)';
                        if (icon) {
                            const icons = ['📍', '🏢', '🖥️', '📅', '🧪', '💳'];
                            icon.textContent = icons[idx] || '';
                        }
                        if (label) label.style.fontWeight = '600';
                    }
                    el.classList.toggle('active', idx + 1 === step);
                });
                
                // Cập nhật hiển thị nút điều hướng
                const prevBtn = document.querySelector('.wizard-prev');
                const nextBtn = document.querySelector('.wizard-next');
                const submitBtn = document.querySelector('#submit-btn');
                
                if (prevBtn) {
                    prevBtn.style.display = (step > 1) ? 'inline-block' : 'none';
                }
                if (nextBtn) {
                    nextBtn.style.display = (step < 6) ? 'inline-block' : 'none';
                }
                if (submitBtn) {
                    submitBtn.style.display = (step === 6) ? 'inline-block' : 'none';
                }
                
                currentStep = step;
                hideWizardError();
            }

            function validateStep(step) {
                // Validate từng bước, có thể mở rộng nếu cần
                const form = document.getElementById('bookingForm');
                if (step === 1) {
                    if (!form.querySelector('input[name="location_id"]:checked')) {
                        showWizardError("<?php echo e(__('messages.lab_booking.wizard_validate.select_location')); ?>");
                        return false;
                    }
                    return true;
                }
                if (step === 2) {
                    if (!form.querySelector('input[name="lab_id"]:checked')) {
                        showWizardError("<?php echo e(__('messages.lab_booking.wizard_validate.select_lab')); ?>");
                        return false;
                    }
                    return true;
                }
                if (step === 3) {
                    if (!form.querySelector('input[name="device_id"]:checked')) {
                        showWizardError("<?php echo e(__('messages.lab_booking.wizard_validate.select_device')); ?>");
                        return false;
                    }
                    return true;
                }
                if (step === 4) {
                    if (!form.querySelector('input[name="booking_date"]').value) {
                        showWizardError("<?php echo e(__('messages.lab_booking.wizard_validate.select_date')); ?>");
                        return false;
                    }
                    if (!selectedData.time_slot_ids || selectedData.time_slot_ids.length === 0) {
                        showWizardError("<?php echo e(__('messages.lab_booking.wizard_validate.select_time')); ?>");
                        return false;
                    }
                    return true;
                }
                if (step === 5) {
                    // Không bắt buộc chọn hóa chất, luôn cho qua
                    return true;
                }
                if (step === 6) {
                    if (!form.querySelector('input[name="payment_method"]:checked')) {
                        showWizardError("<?php echo e(__('messages.lab_booking.wizard_validate.select_payment')); ?>");
                        return false;
                    }
                    return true;
                }
                return true;
            }
            document.querySelectorAll('.wizard-next').forEach(btn => {
                btn.addEventListener('click', function() {
                    if (!validateStep(currentStep)) {
                        return;
                    } else {
                        hideWizardError();
                    }
                    if (currentStep < steps.length) {
                        showStep(currentStep + 1);
                    }
                });
            });
            document.querySelectorAll('.wizard-prev').forEach(btn => {
                btn.addEventListener('click', function() {
                    if (currentStep > 1) {
                        showStep(currentStep - 1);
                    }
                });
            });
                    // Khóa các nút wizard - không cho phép click vào
        navs.forEach((nav, idx) => {
            nav.style.pointerEvents = 'none';
            nav.style.cursor = 'default';
        });
            // Ẩn nút submit ở các bước khác ngoài bước cuối
            function updateSubmitBtn() {
                steps.forEach((el, idx) => {
                    const submitBtn = el.querySelector('#submit-btn');
                    if (submitBtn) submitBtn.style.display = (idx + 1 === steps.length) ? '' : 'none';
                });
            }
            updateSubmitBtn();
            showStep(1);

            // Hiển thị lỗi nổi bật
            function showWizardError(msg) {
                const err = document.getElementById('wizard-error-message');
                if (err) {
                    err.textContent = msg;
                    err.style.display = 'block';
                }
            }

            function hideWizardError() {
                const err = document.getElementById('wizard-error-message');
                if (err) {
                    err.textContent = '';
                    err.style.display = 'none';
                }
            }
        })();
    </script>

    <style>
.lab-time-slot {
    transition: box-shadow 0.18s, transform 0.15s, border-color 0.18s, background 0.18s, color 0.18s;
}
.lab-time-slot:hover {
    background: #fff !important;
            border: 2px solid #72ACD6 !important;
    box-shadow: 0 2px 8px rgba(25,118,210,0.08) !important;
    color: inherit !important;
    transform: scale(1.01);
    cursor: pointer;
    z-index: 2;
}
.lab-time-slot:hover .lab-time-content {
    color: inherit !important;
}
.lab-date-group input[type="text"]:hover,
.lab-date-group input[type="date"]:hover,
.lab-form-input:hover {
    background: #fff !important;
            border: 2px solid #72ACD6 !important;
    box-shadow: 0 2px 8px rgba(25,118,210,0.08) !important;
    color: inherit !important;
    transform: scale(1.01);
    cursor: pointer;
    z-index: 2;
    transition: box-shadow 0.18s, transform 0.15s, border-color 0.18s, background 0.18s, color 0.18s;
}
.lab-payment-option {
    transition: box-shadow 0.18s, transform 0.15s, border-color 0.18s, background 0.18s, color 0.18s;
}
.lab-payment-option:hover .lab-payment-card {
    background: #fff !important;
            border: 2px solid #72ACD6 !important;
    box-shadow: 0 2px 8px rgba(25,118,210,0.08) !important;
    color: inherit !important;
    transform: scale(1.01);
    cursor: pointer;
    z-index: 2;
}
.nap-token-btn {
    display: inline-block;
    padding: 5px 12px 5px 10px;
    font-size: 0.98em;
    font-weight: 600;
    color: #fff !important;
    background: linear-gradient(90deg, #ff9800 60%, #ffd54f 100%) !important;
    border: none;
    border-radius: 6px;
    box-shadow: 0 4px 16px rgba(255,152,0,0.13);
    transition: background 0.18s, box-shadow 0.18s, transform 0.13s;
    text-decoration: none !important;
    position: relative;
    z-index: 3;
}
.nap-token-btn:hover, .nap-token-btn:focus {
    background: linear-gradient(90deg, #ffb300 60%, #ffe082 100%) !important;
    color: #222 !important;
    box-shadow: 0 8px 24px rgba(255,152,0,0.22);
    transform: translateY(-2px) scale(1.04);
    text-decoration: none !important;
}
</style>

    <style>
        .lab-time-content {
            font-size: 1.5em;
            font-weight: 700;
        }
        
        /* Header Override for Lab Booking Page */
        .phusa-header {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            right: 0 !important;
            z-index: 1000 !important;
            background: rgba(255, 255, 255, 0.95) !important;
            backdrop-filter: blur(10px) !important;
            border-bottom: 1px solid rgba(114, 172, 214, 0.2) !important;
        }
        
        .phusa-search-box input {
            background: #72ACD6 !important;
            color: white !important;
            border: 1px solid #72ACD6 !important;
        }
        
        .phusa-search-box input::placeholder {
            color: rgba(255, 255, 255, 0.8) !important;
        }
        
        .phusa-language-toggle {
            background: #72ACD6 !important;
            color: white !important;
            border: 1px solid #72ACD6 !important;
        }
        
        .phusa-btn-profile,
        .phusa-btn-cart {
            background: #72ACD6 !important;
            color: white !important;
            border: 1px solid #72ACD6 !important;
        }
        
        .phusa-btn-profile:hover,
        .phusa-btn-cart:hover {
            background: #5a8bb8 !important;
            border-color: #5a8bb8 !important;
        }
        
        /* Ensure header is visible */
        body {
            padding-top: 80px !important;
        }
    </style>

    <!-- Header JavaScript -->
    <script src="<?php echo e(asset('frontend/js/phusa-header.js')); ?>"></script>

</body>

</html><?php /**PATH C:\xampp\htdocs\phusa\resources\views/lab-booking.blade.php ENDPATH**/ ?>