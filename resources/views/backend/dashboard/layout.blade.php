@php
    use App\Services\NotificationService;
    $notificationService = new NotificationService();
    $unreadNotifications = $notificationService->getUnreadCount();
    // ✅ TẤT CẢ chưa đọc + 5 đã đọc (mặc định)
    $systemNotifications = $notificationService->getSystemRecentNotifications();
    $messageNotifications = $notificationService->getMessageRecentNotifications();
@endphp

<!DOCTYPE html>
<html>

<head>
    @include('backend.dashboard.component.head')

</head>

    <body>
        <div id="wrapper" style="min-height: 100vh !important; display: flex !important; flex-direction: column !important;">
            @include('backend.dashboard.component.sidebar')

            <div id="page-wrapper" class="gray-bg" style="flex: 1 !important; display: flex !important; flex-direction: column !important; min-height: 100vh !important;">
                @include('backend.dashboard.component.nav')
                <div class="wrapper-content-container" style="flex: 1 !important;">
                    @if(isset($template) && $template)
                        @include($template)
                    @else
                        @yield('content')
                    @endif
                </div>
                @include('backend.dashboard.component.footer')
            </div>
        </div>
        @include('backend.dashboard.component.script')
        @stack('scripts')
    </body>
</html>
