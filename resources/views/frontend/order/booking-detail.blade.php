@extends('frontend.homepage.layout')
@section('content')
<div class="container my-order-container">
    <div class="row">
        <div class="col-12 col-md-4 col-lg-3">
            @include('frontend.auth.customer.components.sidebar')
        </div>
        <div class="col-12 col-md-8 col-lg-9">
            <h2 class="text-center mb-4 page-title">
                <i class="fas fa-calendar-check"></i>
                {{ __('messages.booking.booking_details') }} #{{ $booking->id }}
            </h2>
            
            <div class="booking-detail-card">
                <div class="booking-info-section">
                    <div class="info-row">
                        <span class="info-label">{{ __('messages.booking.booking_code') }}:</span>
                        <span class="info-value">{{ $booking->booking_group }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">{{ __('messages.booking.device') }}:</span>
                        <span class="info-value">{{ $booking->device->name ?? '-' }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">{{ __('messages.booking.lab') }}:</span>
                        <span class="info-value">{{ $booking->device->lab->name ?? '-' }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">{{ __('messages.booking.location') }}:</span>
                        <span class="info-value">{{ $booking->device->lab->location->name ?? '-' }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">{{ __('messages.booking.booking_date') }}:</span>
                        <span class="info-value">{{ \Carbon\Carbon::parse($booking->booking_date)->format('d/m/Y') }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">{{ __('messages.booking.time_slots') }}:</span>
                        <span class="info-value">
                            {{ optional($booking->timeSlot)->start_time ? \Carbon\Carbon::parse($booking->timeSlot->start_time)->format('H:i') : '' }}
                            -
                            {{ optional($booking->timeSlot)->end_time ? \Carbon\Carbon::parse($booking->timeSlot->end_time)->format('H:i') : '' }}
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">{{ __('messages.booking.status') }}:</span>
                        <span class="info-value">
                            @if($booking->status == 'paid')
                                <span class="status-badge status-paid">{{ __('messages.booking.paid') }}</span>
                            @elseif($booking->status == 'pending')
                                <span class="status-badge status-pending">{{ __('messages.booking.pending_confirmation') }}</span>
                            @elseif($booking->status == 'cancelled')
                                <span class="status-badge status-cancelled">{{ __('messages.booking.cancelled') }}</span>
                            @else
                                <span class="status-badge status-unknown">{{ $booking->status }}</span>
                            @endif
                        </span>
                    </div>
                    @if($booking->note)
                    <div class="info-row">
                        <span class="info-label">{{ __('messages.booking.note') }}:</span>
                        <span class="info-value">{{ $booking->note }}</span>
                    </div>
                    @endif
                </div>
                
                <div class="booking-actions">
                    <a href="{{ route('customer.bookings') }}" class="btn-back">
                        <i class="fas fa-arrow-left"></i> {{ __('messages.booking.back_to_history') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
    /* Fonts */
    * {
        font-family: 'SVN-Shape', sans-serif;
    }
    
    .my-order-container {
        padding-bottom: 80px !important;
        margin-bottom: 50px;
    }
    
    /* Page title styling */
    .page-title {
        font-family: 'Montserrat', sans-serif;
        color: #0D0C55;
        font-weight: 700;
        font-size: 32px;
        margin-bottom: 30px !important;
        letter-spacing: 0.5px;
    }
    
    .page-title i {
        color: #72ACD6;
        margin-right: 10px;
    }
    
    /* Sidebar styling */
    .list-group {
        box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        border-radius: 16px;
        overflow: hidden;
        background: white;
    }
    
    .list-group-item {
        border: none;
        border-bottom: 1px solid #f0f0f0;
        padding: 15px 20px;
        transition: all 0.3s ease;
        font-weight: 500;
        color: #4b5563;
    }
    
    .list-group-item:last-child {
        border-bottom: none;
    }
    
    .list-group-item:hover {
        background: linear-gradient(to right, #EEFFFF 0%, #fff 100%);
        padding-left: 28px;
        color: #0D0C55;
    }
    
    .list-group-item.active {
        background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
        color: white;
        font-weight: 600;
        box-shadow: 0 4px 12px rgba(13, 12, 85, 0.4);
    }
    
    .list-group-item.active:hover {
        background: linear-gradient(135deg, #72ACD6 0%, #0D0C55 100%);
        padding-left: 28px;
    }
    
    .list-group-item i {
        margin-right: 8px;
        width: 20px;
        text-align: center;
    }
    
    /* Booking Detail Card */
    .booking-detail-card {
        background: white;
        border-radius: 16px;
        padding: 30px;
        box-shadow: 0 4px 24px #e0e7ef;
    }
    
    .booking-info-section {
        margin-bottom: 30px;
    }
    
    .info-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        padding: 16px 0;
        border-bottom: 1px solid #f3f4f6;
    }
    
    .info-row:last-child {
        border-bottom: none;
    }
    
    .info-label {
        font-weight: 600;
        color: #0D0C55;
        font-size: 15px;
        min-width: 150px;
    }
    
    .info-value {
        color: #374151;
        font-size: 15px;
        text-align: right;
        flex: 1;
    }
    
    .status-badge {
        display: inline-block;
        padding: 6px 16px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 600;
    }
    
    .status-paid {
        background: #d1fae5;
        color: #065f46;
    }
    
    .status-pending {
        background: #fef3c7;
        color: #92400e;
    }
    
    .status-cancelled {
        background: #fee2e2;
        color: #991b1b;
    }
    
    .status-unknown {
        background: #f3f4f6;
        color: #374151;
    }
    
    .booking-actions {
        text-align: center;
        padding-top: 20px;
        border-top: 1px solid #f3f4f6;
    }
    
    .btn-back {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 12px 24px;
        background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
        color: white;
        border-radius: 25px;
        text-decoration: none;
        font-weight: 600;
        transition: all 0.3s ease;
        box-shadow: 0 4px 12px rgba(13, 12, 85, 0.3);
    }
    
    .btn-back:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(13, 12, 85, 0.4);
        color: white;
    }
    
    @media (max-width: 768px) {
        .my-order-container {
            padding-bottom: 100px !important;
            margin-bottom: 70px;
        }
        
        .col-12.col-md-4.col-lg-3 {
            margin-bottom: 20px;
        }
        
        .info-row {
            flex-direction: column;
            gap: 8px;
        }
        
        .info-label {
            min-width: auto;
        }
        
        .info-value {
            text-align: left;
        }
    }
</style>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=SVN-Shape&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
@endpush
@endsection 