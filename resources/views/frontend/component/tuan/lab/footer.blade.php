<footer class="main-footer">
    <div class="footer-container">
        <div class="footer-content">
            <div class="footer-section">
                <h3>🔬 Lab Booking System</h3>
                <p>Hệ thống đặt phòng lab trực tuyến hiện đại, giúp bạn dễ dàng tìm kiếm và đặt chỗ sử dụng các thiết bị lab chuyên nghiệp.</p>
                <div class="social-links">
                    <a href="#" class="social-link">📘</a>
                    <a href="#" class="social-link">🐦</a>
                    <a href="#" class="social-link">📸</a>
                    <a href="#" class="social-link">💼</a>
                </div>
            </div>

            <div class="footer-section">
                <h3>🏢 Địa điểm</h3>
                <ul>
                    <li><a href="#">🏢 {{ __('messages.location.hanoi') }} - 15 phòng lab</a></li>
                    <li><a href="#">🌊 {{ __('messages.location.danang') }} - 8 phòng lab</a></li>
                    <li><a href="#">🏙️ {{ __('messages.location.hochiminh') }} - 20 phòng lab</a></li>
                    <li><a href="#">🌸 Cần Thơ - 5 phòng lab</a></li>
                </ul>
            </div>

            <div class="footer-section">
                <h3>🛠️ Dịch vụ</h3>
                <ul>
                    <li><a href="#">⚗️ Thiết bị hóa học</a></li>
                    <li><a href="#">🔬 Kính hiển vi</a></li>
                    <li><a href="#">⚡ Thiết bị điện tử</a></li>
                    <li><a href="#">🧪 Phân tích mẫu</a></li>
                    <li><a href="#">📊 Tư vấn kỹ thuật</a></li>
                </ul>
            </div>

            <div class="footer-section">
                <h3>📞 Liên hệ</h3>
                <div class="footer-contact">
                    <div class="contact-item">
                        <div class="contact-icon">📧</div>
                        <span>{{ env('EMAIL') }}</span>
                    </div>
                    <div class="contact-item">
                        <div class="contact-icon">📱</div>
                        <span>{{ env('PHONE') }}</span>
                    </div>
                    <div class="contact-item">
                        <div class="contact-icon">🕐</div>
                        <span>T2-T6: 8:00 - 17:30</span>
                    </div>
                    <div class="contact-item">
                        <div class="contact-icon">📍</div>
                        <span>{{ __('messages.location.hanoi') }}, {{ __('messages.location.danang') }}, Việt Nam</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <p>&copy; 2025 {{ env('APP_NAME') }} Tất cả quyền được bảo lưu. | 
               <a href="#" style="color: rgba(255, 255, 255, 0.8);">Chính sách bảo mật</a> | 
               <a href="#" style="color: rgba(255, 255, 255, 0.8);">Điều khoản sử dụng</a>
            </p>
        </div>
    </div>
</footer>