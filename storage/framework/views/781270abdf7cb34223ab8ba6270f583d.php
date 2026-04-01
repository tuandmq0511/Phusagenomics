<!DOCTYPE html>
<html lang="<?php echo e(app()->getLocale()); ?>">
<head>
    <base href="<?php echo e(config('app.url')); ?>" />
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="<?php echo e($system['homepage_favicon']); ?>" type="image/png" sizes="30x30">
    <title><?php echo e(__('messages.lab_booking_success_token.title')); ?></title>
    <?php echo $__env->make('frontend.component.tuan.lab.head', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo e(asset('custom/lab.css')); ?>">
    <!-- Header CSS -->
    <link rel="stylesheet" href="<?php echo e(asset('frontend/css/phusa-header.css')); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .lab-title {
            color: white !important;
        }

        .nip-header__nav .region-primary-menu .nav .menu-item .sub-arrow:after {
            font-family: "FontAwesome";
            font-style: normal;
            font-variant: normal;
            text-transform: none;
            line-height: 1;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            content: "" !important;
            font-size: 12px;
            font-weight: 300;
            display: none;
        }

        .layout-wrap {
            overflow: visible !important;
        }

        .footer-contact p {
            color: #111111 !important;
            font-size: 16px !important;
            margin-bottom: 0rem !important;
            font-weight: 600 !important;
        }

        .footer-menu a {
            font-weight: 600 !important;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif !important;
            background: white;
            min-height: 100vh;
            /* padding: 20px; */
            line-height: 1.6;
            padding-top: 0 !important;
        }

        .lab-container {
            max-width: 1100px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 49, 154, 0.3);
            overflow: hidden;
        }

        .lab-header {
            background: linear-gradient(135deg, #00319a 0%, #005be5 100%);
            color: white;
            padding: 24px 16px;
            text-align: center;
        }

        .lab-title {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 6px;
        }

        .lab-subtitle {
            font-size: 1rem;
            opacity: 0.9;
        }

        .lab-content {
            padding: 24px 16px;
            box-shadow: 0 10px 30px rgba(0, 49, 154, 0.3);
        }

        /* Success Card Styles */
        .success-card {
            background: linear-gradient(135deg, #00319a 0%, #005be5 100%);
            color: white;
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0, 49, 154, 0.3);
        }

        .success-card-payment {
            background: linear-gradient(135deg, #00319a 0%, #005be5 100%);
            color: white;
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0, 49, 154, 0.3);
        }

        .success-icon {
            font-size: 4rem;
            margin-bottom: 20px;
            animation: bounce 2s infinite;
        }

        @keyframes bounce {

            0%,
            20%,
            50%,
            80%,
            100% {
                transform: translateY(0);
            }

            40% {
                transform: translateY(-10px);
            }

            60% {
                transform: translateY(-5px);
            }
        }

        .success-card h2 {
            font-size: 2rem;
            font-weight: 600;
            margin-bottom: 15px;
        }

        .success-card p {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        /* Booking Details Styles */
        .booking-details {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 20px;
            padding: 40px;
            margin-bottom: 30px;
            border: none;
            box-shadow: 0 15px 35px rgba(0, 49, 154, 0.1);
        }

        .booking-details-title {
            font-size: 2rem;
            font-weight: 700;
            color: #00319a;
            margin-bottom: 35px;
            display: flex;
            align-items: center;
            gap: 15px;
            text-align: center;
            justify-content: center;
        }

        .booking-details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-top: 30px;
        }

        .info-column {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
            border: 1px solid #e9ecef;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .info-column:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 49, 154, 0.15);
        }

        .column-title {
            font-size: 1.4rem;
            font-weight: 600;
            color: #00319a;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 3px solid #e3f2fd;
            text-align: center;
            position: relative;
        }

        .column-title::after {
            content: '';
            position: absolute;
            bottom: -3px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: linear-gradient(135deg, #00319a 0%, #005be5 100%);
            border-radius: 2px;
        }

        .booking-info-item {
            background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
            padding: 20px 25px;
            border-radius: 12px;
            border: 1px solid #e9ecef;
            margin-bottom: 15px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .booking-info-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(135deg, #00319a 0%, #005be5 100%);
            border-radius: 0 2px 2px 0;
        }

        .booking-info-item:hover {
            transform: translateX(5px);
            box-shadow: 0 8px 20px rgba(0, 49, 154, 0.12);
            border-color: #00319a;
        }

        .info-label {
            font-weight: 600;
            color: #495057;
            font-size: 0.9rem;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-value {
            font-size: 1.1rem;
            color: #212529;
            font-weight: 500;
            line-height: 1.4;
        }

        .price-total {
            font-size: 1.3rem !important;
            font-weight: 700 !important;
            color: #28a745 !important;
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            padding: 10px 15px;
            border-radius: 8px;
            text-align: center;
            border: 2px solid #28a745;
        }

        .slot-time {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 12px;
            background: #e3f2fd;
            border-radius: 8px;
            margin-bottom: 8px;
            border-left: 4px solid #2196f3;
            transition: all 0.3s ease;
        }

        .slot-time:hover {
            background: #bbdefb;
            transform: translateX(3px);
        }

        .slot-time i {
            color: #2196f3;
            font-size: 1rem;
        }

        .slot-time span {
            font-weight: 500;
            color: #1976d2;
        }

        .status-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 25px;
            font-size: 0.9rem;
            font-weight: 600;
            text-align: center;
            min-width: 150px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .status-badge:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.15);
        }

        .status-pending {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            color: #856404;
            border: 2px solid #ffc107;
        }

        .status-confirmed {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            color: #155724;
            border: 2px solid #28a745;
        }

        .status-paid {
            background: linear-gradient(135deg, #d1ecf1 0%, #bee5eb 100%);
            color: #0c5460;
            border: 2px solid #17a2b8;
        }

        .status-cancelled {
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
            color: #721c24;
            border: 2px solid #dc3545;
        }

        /* Next Steps Styles */
        .next-steps {
            background: #e3f2fd;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            border: 2px solid #bbdefb;
        }

        .next-steps-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #00319a;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .steps-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .step-item {
            display: flex;
            align-items: flex-start;
            gap: 20px;
            background: white;
            padding: 20px;
            border-radius: 10px;
            border: 1px solid #bbdefb;
        }

        .step-number {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #00319a 0%, #005be5 100%);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .step-content strong {
            display: block;
            font-size: 1.1rem;
            color: #333;
            margin-bottom: 5px;
        }

        .step-content p {
            color: #666;
            font-size: 0.95rem;
        }

        /* Important Notes Styles */
        .important-notes {
            background: #fff3cd;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            border: 2px solid #ffeaa7;
        }

        .notes-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #856404;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .notes-list {
            list-style: none;
            padding: 0;
        }

        .notes-list li {
            background: white;
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 8px;
            border-left: 4px solid #00319a;
            color: #333;
            font-size: 0.95rem;
            position: relative;
            padding-left: 45px;
        }

        .notes-list li:before {
            content: "•";
            position: absolute;
            left: 20px;
            color: #00319a;
            font-weight: bold;
            font-size: 1.2rem;
        }

        .notes-list li:last-child {
            margin-bottom: 0;
        }

        /* Action Buttons Styles */
        .action-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            margin-top: 40px;
        }

        .btn-primary,
        .btn-secondary {
            padding: 15px 30px;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            min-width: 200px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #00319a 0%, #005be5 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 49, 154, 0.3);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(108, 117, 125, 0.3);
        }

        /* Payment Specific Styles */
        .success-title {
            font-size: 22px;
            margin-bottom: 20px;
            font-weight: bold;
            color: #ffffff;
        }

        .payment-details {
            margin-bottom: 20px;
            font-size: 16px;
            line-height: 1.6;
        }

        .payment-details p {
            color: white;
            margin: 5px 0;
        }

        .payment-qr img {
            width: 200px;
            height: 200px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(255, 255, 255, 0.2);
            margin-bottom: 20px;
        }

        .payment-note {
            font-size: 14px;
            color: #ffeb3b;
            text-align: left;
            background-color: rgba(255, 255, 255, 0.05);
            padding: 15px;
            border-radius: 10px;
        }

        .payment-note ul {
            padding-left: 20px;
            margin: 0;
        }

        .payment-note li {
            margin-bottom: 5px;
        }

        .payment-note p {
            color: #ffeb3b;
        }

        .payment-description ul {
            text-align: left;
            padding-left: 20px;
            margin: 10px 0;
        }

        .payment-description li {
            margin-bottom: 5px;
            color: #666;
        }

        .support-info {
            margin-top: 15px;
            padding: 15px;
            background-color: #f0f8ff;
            border-radius: 8px;
            border-left: 4px solid #00319a;
        }

        .support-info p {
            color: #333 !important;
            margin: 5px 0;
        }

        .support-info a {
            color: #00319a;
            text-decoration: none;
            font-weight: bold;
        }

        .support-info a:hover {
            text-decoration: underline;
        }

        .payment-status {
            margin-top: 15px;
            padding: 10px;
            background-color: rgba(255, 152, 0, 0.1);
            border-radius: 5px;
            border-left: 4px solid #ff9800;
        }

        .payment-status p {
            color: #333 !important;
            margin: 2px 0;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .lab-content {
                padding: 12px 6px;
            }
            .lab-header {
                padding: 16px 8px;
            }
            .booking-details-grid {
                grid-template-columns: 1fr;
                gap: 25px;
            }

            .booking-details {
                padding: 25px;
            }

            .info-column {
                padding: 20px;
            }

            .booking-details-title {
                font-size: 1.6rem;
            }

            .column-title {
                font-size: 1.2rem;
            }

            .action-buttons {
                flex-direction: column;
                align-items: center;
            }

            .lab-title {
                font-size: 2rem;
            }

            .success-card {
                padding: 30px 20px;
            }

            .success-icon {
                font-size: 3rem;
            }

            .success-card h2 {
                font-size: 1.5rem;
            }

            .steps-list {
                gap: 15px;
            }

            .step-item {
                flex-direction: column;
                text-align: center;
                gap: 15px;
            }
        }

        @media (max-width: 480px) {
            .lab-header {
                padding: 10px 4px;
            }
            .lab-content {
                padding: 6px 2px;
            }

            .booking-details,
            .next-steps,
            .important-notes {
                padding: 20px;
            }

            .btn-primary,
            .btn-secondary {
                min-width: 100%;
            }
        }

        /* Animation for page load */
        .lab-container {
            animation: fadeInUp 0.8s ease-out;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Animation for success icon */
        .success-icon {
            font-size: 4rem;
            margin-bottom: 20px;
            animation: successPulse 2s infinite;
            color: #28a745;
        }

        @keyframes successPulse {
            0% {
                transform: scale(1);
                opacity: 1;
            }
            50% {
                transform: scale(1.1);
                opacity: 0.8;
            }
            100% {
                transform: scale(1);
                opacity: 1;
            }
        }

        /* Enhanced card styles */
        .success-card, .success-card-payment {
            background: linear-gradient(135deg, #00319a 0%, #005be5 50%, #007bff 100%);
            color: white;
            border-radius: 25px;
            padding: 50px;
            text-align: center;
            margin-bottom: 40px;
            box-shadow: 0 20px 40px rgba(0, 49, 154, 0.3);
            position: relative;
            overflow: hidden;
        }

        .success-card::before, .success-card-payment::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: rotate 20s linear infinite;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .success-card h2, .success-card-payment h2 {
            font-size: 2.2rem;
            font-weight: 700;
            margin-bottom: 20px;
            position: relative;
            z-index: 1;
        }

        .success-card p, .success-card-payment p {
            font-size: 1.2rem;
            opacity: 0.95;
            position: relative;
            z-index: 1;
        }

        /* Card section border highlight */
        .card-section {
            border: 2px solid #e3e6f0;
            border-radius: 1.5rem;
            box-shadow: 0 2px 12px rgba(0,49,154,0.06);
            margin-bottom: 24px;
            background: #fff;
            transition: box-shadow 0.2s;
        }
        .card-section:hover {
            box-shadow: 0 6px 24px rgba(0,49,154,0.13);
        }
        .card-section.card-section-personal { border-color: #1976d2; }
        .card-section.card-section-order { border-color: #ff9800; }
        .card-section.card-section-chemical { border-color: #43a047; }
        .chem-desc-html p { margin: 0.35em 0; }
        .chem-desc-html p:first-child { margin-top: 0; }
        .chem-desc-html p:last-child { margin-bottom: 0; }
        .card-section.card-section-payment { border-color: #009688; }
        .card-section.card-section-next { border-color: #1976d2; }
        .card-section.card-section-note { border-color: #ffc107; }
        .card-section .card-header {
            background: none !important;
            border-bottom: 1.5px solid #f1f1f1;
            border-radius: 1.5rem 1.5rem 0 0;
            font-weight: 700;
            font-size: 1.18rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Custom button styles for action buttons */
        .action-buttons-custom {
            display: flex;
            justify-content: center;
            gap: 24px;
            margin-top: 32px;
        }
        .action-buttons-custom .btn-custom-home {
            background: linear-gradient(90deg, #6c757d 0%, #495057 100%);
            color: #fff;
            border: none;
            border-radius: 2rem;
            font-size: 1.15rem;
            font-weight: 600;
            padding: 0.85rem 2.5rem;
            box-shadow: 0 4px 16px rgba(108,117,125,0.15);
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .action-buttons-custom .btn-custom-home:hover {
            background: linear-gradient(90deg, #495057 0%, #343a40 100%);
            color: #fff;
            transform: translateY(-2px) scale(1.04);
            box-shadow: 0 8px 24px rgba(108,117,125,0.25);
        }
        .action-buttons-custom .btn-custom-book {
            background: linear-gradient(90deg, #005be5 0%, #00319a 100%);
            color: #fff;
            border: none;
            border-radius: 2rem;
            font-size: 1.15rem;
            font-weight: 600;
            padding: 0.85rem 2.5rem;
            box-shadow: 0 4px 16px rgba(0,49,154,0.15);
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .action-buttons-custom .btn-custom-book:hover {
            background: linear-gradient(90deg, #00319a 0%, #005be5 100%);
            color: #fff;
            transform: translateY(-2px) scale(1.04);
            box-shadow: 0 8px 24px rgba(0,49,154,0.25);
        }
    </style>
    <style>
@media (max-width: 768px) {
    body > div[style*="padding-top"] {
        padding-top: 120px !important;
    }
    .container {
        margin-top: 0 !important;
        margin-bottom: 15px !important;
        padding: 0 2px !important;
        padding-top: 15px !important;
    }
    .card, .card-body, .card-header {
        border-radius: 12px !important;
        padding: 10px 6px !important;
    }
    .row.g-4 > [class^='col-'] {
        margin-bottom: 18px !important;
    }
    .booking-details-grid, .row.g-4 {
        display: block !important;
    }
    .action-buttons-custom {
        flex-direction: column !important;
        gap: 12px !important;
        align-items: stretch !important;
    }
    .btn-custom-home, .btn-custom-book {
        width: 100% !important;
        justify-content: center !important;
        font-size: 1.05rem !important;
        padding: 0.7rem 0 !important;
    }
    .badge, .fs-5, .fs-6 {
        font-size: 1em !important;
        padding: 0.5em 0.8em !important;
    }
    .img-fluid {
        max-width: 90vw !important;
        height: auto !important;
    }
    .alert {
        font-size: 0.98em !important;
        padding: 10px 8px !important;
    }
    .list-group-item {
        font-size: 0.98em !important;
        padding: 10px 8px !important;
    }
    .success-card, .success-card-payment {
        padding: 18px 6px !important;
        font-size: 1em !important;
    }
    .lab-title, .booking-details-title, .column-title, .fs-4, .fs-5 {
        font-size: 1.1em !important;
    }
}
@media (max-width: 480px) {
    body > div[style*="padding-top"] {
        padding-top: 120px !important;
    }
    .container {
        margin-top: 0 !important;
        padding: 0 1px !important;
        padding-top: 15px !important;
    }
    .card, .card-body, .card-header {
        padding: 6px 2px !important;
    }
    .img-fluid {
        max-width: 98vw !important;
    }
    .btn-custom-home, .btn-custom-book {
        font-size: 1em !important;
        padding: 0.6rem 0 !important;
    }
}
    </style>
</head>
<body>
    <?php echo $__env->make('frontend.component.phusa.header', ['menu' => $menu ?? [], 'system' => $system ?? config('apps.general'), 'categories' => $categories ?? []], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <div style="padding-top: 130px; min-height: 100vh;">
    <div class="container" style="margin-top: 0; margin-bottom: 50px; padding-top: 20px;">
<?php
  $totalChemical = 0;
  if (isset($chemicalSuppliesBooked) && count($chemicalSuppliesBooked) > 0) {
      foreach($chemicalSuppliesBooked as $chem) {
          $totalChemical += $chem->price_at_booking * $chem->quantity;
      }
  }
  $totalGroups = ceil(count($bookings) / ($booking->device->required_slots ?? 1));
  $deviceCost = $totalGroups * $booking->device->price;
  $totalCost = $deviceCost + ($totalChemical ?? 0);
?>
        <div class="card shadow-lg rounded-4 border-0 mb-4">
            <div class="card-header bg-gradient-primary text-white text-center rounded-top-4" style="background: linear-gradient(135deg, #00319a 0%, #005be5 100%);">
                <h1 class="display-6 mb-0">🎉 <?php echo e(__('messages.lab_booking_success_token.heading')); ?></h1>
                <p class="fs-5 mb-0"><?php echo e(__('messages.lab_booking_success_token.subtitle')); ?></p>
            </div>
            <div class="card-body p-4">
                <!-- Row 1: Thông tin thanh toán token & Thông tin đơn hàng -->
                <div class="row g-4 mb-3">
                    <div class="col-md-6">
                        <div class="card shadow-sm rounded-4 border-0 h-100 text-center">
                            <div class="card-header bg-success text-white rounded-top-4">
                                <h3 class="fs-4 mb-0">💎 <?php echo e(__('messages.lab_booking_success_token.token_payment')); ?></h3>
                            </div>
                            <div class="card-body">
                                <div class="fs-5 fw-bold text-success mb-2"><?php echo e(number_format($totalCost)); ?> VNĐ</div>
                                <div class="mb-2"><span class="fw-bold"><?php echo e(__('messages.lab_booking_success_token.order_code')); ?>:</span> #<?php echo e($booking->booking_group); ?></div>
                                <!-- Hiển thị số VNĐ còn lại -->
                                <div class="mb-2">
                                    <span class="fw-bold text-success"><?php echo e(__('messages.lab_booking_success_token.token_balance')); ?>:</span>
                                    <span class="badge bg-info fs-6 p-2"><?php echo e(number_format((float)$tokenBalance)); ?> VNĐ</span>
                                </div>
                                <!-- QR Code Check-in Section -->
                                <hr>
                                <div class="mb-2 mt-3">
                                    <span class="fw-bold text-primary">🔑 <?php echo e(__('messages.lab_booking_success_token.qr_checkin_title')); ?></span>
                                </div>
                                <div class="mb-3">
                                    <img src="<?php echo e(asset('qrcodes/bookings/checkin/group_' . $booking->booking_group . '.svg')); ?>" alt="QR Code Check-in" class="img-fluid rounded-3 border border-3 border-primary shadow" style="max-width: 180px; background: #fff; padding: 8px;">
                                </div>
                                <div class="mb-2">
                                    <span class="badge bg-primary fs-6 p-2"><?php echo e(__('messages.lab_booking_success_token.booking_code')); ?>: #<?php echo e($booking->booking_group); ?></span>
                                </div>
                                <div class="alert alert-info mt-3 rounded-3" style="max-width: 400px; margin: 0 auto;">
                                    <?php echo e(__('messages.lab_booking_success_token.qr_checkin_guide')); ?>

                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card shadow-sm rounded-4 border-0 h-100">
                            <div class="card-header bg-light rounded-top-4">
                                <h4 class="fs-4 mb-0 text-primary">📦 <?php echo e(__('messages.lab_booking_success_token.order_info')); ?></h4>
                            </div>
                            <div class="card-body">
                                <div class="mb-3"><span class="fw-bold">#️⃣ <?php echo e(__('messages.lab_booking_success_token.booking_code')); ?>:</span> #<?php echo e($booking->booking_group); ?></div>
                                <?php
                                    $loc = optional($booking->lab)->location;
                                    $locPivot = $loc && $loc->relationLoaded('languages') ? $loc->languages->first()?->pivot : null;
                                    $locationDisplay = ($locPivot && !empty($locPivot->name)) ? $locPivot->name : optional($loc)->name;
                                    $labPivot = optional($booking->lab)->relationLoaded('languages') ? $booking->lab->languages->first()?->pivot : null;
                                    $labDisplay = ($labPivot && !empty($labPivot->name)) ? $labPivot->name : optional($booking->lab)->name;
                                    $devPivot = optional($booking->device)->relationLoaded('languages') ? $booking->device->languages->first()?->pivot : null;
                                    $deviceDisplay = ($devPivot && !empty($devPivot->name)) ? $devPivot->name : optional($booking->device)->name;
                                ?>
                                <div class="mb-3"><span class="fw-bold">📍 <?php echo e(__('messages.lab_booking_success_token.location')); ?>:</span> <?php echo e($locationDisplay); ?></div>
                                <div class="mb-3"><span class="fw-bold">🏬 <?php echo e(__('messages.lab_booking_success_token.lab')); ?>:</span> <?php echo e($labDisplay); ?></div>
                                <div class="mb-3"><span class="fw-bold">🧪 <?php echo e(__('messages.lab_booking_success_token.device')); ?>:</span> <?php echo e($deviceDisplay); ?></div>
                                <div class="mb-3"><span class="fw-bold">📅 <?php echo e(__('messages.lab_booking_success_token.date')); ?>:</span> <?php echo e(\Carbon\Carbon::parse($booking->booking_date)->format('d/m/Y')); ?></div>
                                <div class="mb-3">
                                    <span class="fw-bold">⏰ <?php echo e(__('messages.lab_booking_success_token.time_slots')); ?>:</span>
                                    <div>
                                        <?php
                                          $slotsPerGroup = $booking->device->required_slots ?? 1;
                                          $sortedSlots = $bookings->sortBy(function($b) {
                                              return $b->timeSlot->start_time;
                                          })->values();
                                          $groups = [];
                                          for ($i = 0; $i < $sortedSlots->count(); $i += $slotsPerGroup) {
                                              $group = $sortedSlots->slice($i, $slotsPerGroup);
                                              $groups[] = [
                                                  'start' => $group->first()->timeSlot->start_time,
                                                  'end' => $group->last()->timeSlot->end_time,
                                              ];
                                          }
                                        ?>
                                        <?php $__currentLoopData = $groups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                          <span class="badge bg-primary me-1 mb-1 fs-6 p-2">
                                            ⏰ <?php echo e(\Carbon\Carbon::parse($group['start'])->format('H:i')); ?> - <?php echo e(\Carbon\Carbon::parse($group['end'])->format('H:i')); ?>

                                          </span>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Row 2: Hóa chất & Tổng chi phí & trạng thái | Thông tin cá nhân -->
                <div class="row g-4 mb-3">
                    <div class="col-md-6">
                        <div class="card shadow-sm rounded-4 border-0 h-100">
                            <div class="card-header bg-light rounded-top-4">
                                <h4 class="fs-4 mb-0 text-primary">🧪 <?php echo e(__('messages.lab_booking_success_token.chemical_supplies')); ?></h4>
                            </div>
                            <div class="card-body">
                                <?php if(isset($chemicalSuppliesBooked) && count($chemicalSuppliesBooked) > 0): ?>
                                <ul class="list-group list-group-flush rounded-3 mb-3">
                                    <?php $totalChemical = 0; ?>
                                    <?php $__currentLoopData = $chemicalSuppliesBooked; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $chem): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <li class="list-group-item">
                                        <strong><?php echo e($chem->name); ?></strong>
                                        <?php if($chem->description): ?>
                                            <div class="small text-muted chem-desc-html"><?php echo $chem->description; ?></div>
                                        <?php endif; ?>
                                        <span class="text-primary fw-semibold"><?php echo e(number_format($chem->price_at_booking)); ?> VNĐ</span>
                                    </li>
                                    <?php $totalChemical += $chem->price_at_booking * $chem->quantity; ?>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </ul>
                                <?php else: ?>
                                <div class="text-muted mb-3"><?php echo e(__('messages.lab_booking_success_token.no_chemical_supplies')); ?></div>
                                <?php endif; ?>
                                <?php
                                  $totalGroups = ceil(count($bookings) / ($booking->device->required_slots ?? 1));
                                  $deviceCost = $totalGroups * $booking->device->price;
                                  $totalCost = $deviceCost + ($totalChemical ?? 0);
                                  // Định nghĩa lại $statusClass và $statusText trước khi sử dụng
                                  $statusClass = '';
                                  $statusText = '';
                                  switch ($booking->status) {
                                      case 'pending':
                                          $statusClass = 'bg-warning text-dark';
                                          $statusText = __('messages.lab_booking_success_token.status_labels.pending');
                                          break;
                                      case 'confirmed':
                                          $statusClass = 'bg-info text-white';
                                          $statusText = __('messages.lab_booking_success_token.status_labels.confirmed');
                                          break;
                                      case 'paid':
                                          $statusClass = 'bg-success text-white';
                                          $statusText = __('messages.lab_booking_success_token.status_labels.paid');
                                          break;
                                      case 'cancelled':
                                          $statusClass = 'bg-danger text-white';
                                          $statusText = __('messages.lab_booking_success_token.status_labels.cancelled');
                                          break;
                                  }
                                ?>
                                <div class="mb-3"><span class="fw-bold">💰 <?php echo e(__('messages.lab_booking_success_token.total_cost')); ?>:</span> <span class="badge bg-success fs-5 p-2"><?php echo e(number_format($totalCost)); ?> VNĐ</span></div>
                                <div class="mb-3"><span class="fw-bold">💎 <?php echo e(__('messages.lab_booking_success_token.token_deducted')); ?>:</span> <span class="badge bg-primary fs-5 p-2"><?php echo e(number_format($totalCost)); ?> VNĐ</span></div>
                                <div class="mb-3"><span class="fw-bold">ℹ️ <?php echo e(__('messages.lab_booking_success_token.status')); ?>:</span> <span class="badge <?php echo e($statusClass); ?> fs-5 p-2"><?php echo e($statusText); ?></span></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card shadow-sm rounded-4 border-0 h-100">
                            <div class="card-header bg-light rounded-top-4">
                                <h4 class="fs-4 mb-0 text-primary">👤 <?php echo e(__('messages.lab_booking_success_token.personal_info')); ?></h4>
                            </div>
                            <div class="card-body">
                                <div class="mb-3"><span class="fw-bold">👤 <?php echo e(__('messages.lab_booking_success_token.full_name')); ?>:</span> <?php echo e($booking->name); ?></div>
                                <div class="mb-3"><span class="fw-bold">✉️ Email:</span> <?php echo e($booking->email); ?></div>
                                <div class="mb-3"><span class="fw-bold">📞 <?php echo e(__('messages.lab_booking_success_token.phone')); ?>:</span> <?php echo e($booking->phone); ?></div>
                                <?php if($booking->note): ?>
                                <div class="mb-3"><span class="fw-bold">📝 <?php echo e(__('messages.lab_booking_success_token.note')); ?>:</span> <?php echo e($booking->note); ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Row 3: Các bước tiếp theo & Lưu ý quan trọng -->
                <div class="row g-4 mb-3">
                    <div class="col-md-6">
                        <div class="card shadow-sm rounded-4 border-0 h-100">
                            <div class="card-header bg-primary text-white rounded-top-4">
                                <h3 class="fs-4 mb-0">📝 <?php echo e(__('messages.lab_booking_success_token.next_steps')); ?></h3>
                            </div>
                            <div class="card-body">
                                <ol class="list-group list-group-numbered">
                                    <li class="list-group-item">
                                        <strong><?php echo e(__('messages.lab_booking_success_token.check_email')); ?></strong><br>
                                        <span><?php echo e(__('messages.lab_booking_success_token.email_confirmation')); ?></span>
                                    </li>
                                    <li class="list-group-item">
                                        <strong><?php echo e(__('messages.lab_booking_success_token.be_on_time')); ?></strong><br>
                                        <span><?php echo e(__('messages.lab_booking_success_token.be_on_time_content')); ?></span>
                                    </li>
                                </ol>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card shadow-sm rounded-4 border-0 h-100">
                            <div class="card-header bg-warning rounded-top-4">
                                <h3 class="fs-4 mb-0">⚠️ <?php echo e(__('messages.lab_booking_success_token.important_note')); ?></h3>
                            </div>
                            <div class="card-body">
                                <ul class="list-group list-group-flush">
                                    <li class="list-group-item"><?php echo e(__('messages.lab_booking_success_token.check_info')); ?></li>
                                    <li class="list-group-item"><?php echo e(__('messages.lab_booking_success_token.contact_support')); ?></li>
                                    <li class="list-group-item"><?php echo e(__('messages.lab_booking_success_token.no_extension')); ?></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="action-buttons-custom">
                    <a href="/" class="btn btn-custom-home"><span>🏠</span> <?php echo e(__('messages.lab_booking_success_token.back_home')); ?></a>
                    <a href="/lab-booking" class="btn btn-custom-book"><span>➕</span> <?php echo e(__('messages.lab_booking_success_token.book_more')); ?></a>
                </div>
            </div>
        </div>
    </div>
    </div>
    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Header JavaScript -->
    <script src="<?php echo e(asset('frontend/js/phusa-header.js')); ?>"></script>
    <?php echo $__env->make('frontend.component.phusa.footer', [
        'system' => $system ?? config('apps.general'),
        'menu' => $menu ?? []
    ], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <?php echo $__env->make('frontend.component.tuan.lab.script', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
</body>
</html> <?php /**PATH C:\xampp\htdocs\phusa\resources\views/lab-booking-success-token.blade.php ENDPATH**/ ?>