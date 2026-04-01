<style>
     .slide-ws-container {
            max-width: 1200px;
            margin: 50px auto;
            position: relative;
        }
        
        .slide-ws-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .slide-ws-title {
            font-size: 32px;
            color: #2c3e50;
            margin-bottom: 10px;
        }
        
        .slide-ws-subtitle {
            font-size: 18px;
            color: #7f8c8d;
        }
        
        .slide-ws-wrapper {
            position: relative;
            overflow: hidden;
            border-radius: 10px;
            /* box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1); */
        }
        
        .slide-ws-track {
            display: flex;
            transition: transform 0.5s ease-in-out;
        }
        
        .slide-ws-item {
            flex: 0 0 calc(33.333% - 20px);
            min-width: calc(33.333% - 20px);
            margin: 0 10px;
            background-color: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .slide-ws-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.15);
        }
        
        .slide-ws-image {
            height: 180px;
            background-color: #ddd;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #777;
            font-size: 14px;
            position: relative;
            overflow: hidden;
        }
        
        .slide-ws-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .slide-ws-content {
            padding: 20px;
        }
        
        .slide-ws-category {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            color: white;
            margin-bottom: 10px;
        }
        
        .slide-ws-category.slide-ws-tech {
            background-color: #2ecc71;
        }
        
        .slide-ws-category.slide-ws-business {
            background-color: #e74c3c;
        }
        
        .slide-ws-category.slide-ws-health {
            background-color: #9b59b6;
        }
        
        .slide-ws-category.slide-ws-sports {
            background-color: #f39c12;
        }
        
        .slide-ws-category.slide-ws-entertainment {
            background-color: #3498db;
        }
        
        .slide-ws-item-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 10px;
            color: #2c3e50;
            line-height: 1.4;
        }
        
        .slide-ws-description {
            font-size: 14px;
            color: #7f8c8d;
            margin-bottom: 15px;
            line-height: 1.5;
        }
        
        .slide-ws-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
            color: #95a5a6;
        }
        
        .slide-ws-date {
            display: flex;
            align-items: center;
        }
        
        .slide-ws-date span {
            margin-left: 5px;
        }
        
        .slide-ws-views {
            display: flex;
            align-items: center;
        }
        
        .slide-ws-views span {
            margin-left: 5px;
        }
        
        .slide-ws-button {
            display: inline-block;
            padding: 8px 15px;
            background-color: #3498db;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 14px;
            cursor: pointer;
            margin-top: 15px;
            transition: background-color 0.3s ease;
        }
        
        .slide-ws-button:hover {
            background-color: #2980b9;
        }
        
        .slide-ws-nav-button {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 40px;
            height: 40px;
            background-color: white;
            border-radius: 50%;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 10;
            transition: all 0.3s ease;
        }
        
        .slide-ws-nav-button:hover {
            background-color: #3498db;
            color: white;
        }
        
        .slide-ws-prev {
            left: -20px;
        }
        
        .slide-ws-next {
            right: -20px;
        }
        
        .slide-ws-arrow {
            width: 10px;
            height: 10px;
            border-top: 2px solid #333;
            border-right: 2px solid #333;
            transition: border-color 0.3s ease;
        }
        
        .slide-ws-prev .slide-ws-arrow {
            transform: rotate(-135deg);
        }
        
        .slide-ws-next .slide-ws-arrow {
            transform: rotate(45deg);
        }
        
        .slide-ws-nav-button:hover .slide-ws-arrow {
            border-color: white;
        }
        
        .slide-ws-dots {
            display: flex;
            justify-content: center;
            margin-top: 20px;
        }
        
        .slide-ws-dot {
            width: 10px;
            height: 10px;
            background-color: #bdc3c7;
            border-radius: 50%;
            margin: 0 5px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        
        .slide-ws-dot.slide-ws-active {
            background-color: #3498db;
        }
        
        @media (max-width: 992px) {
            .slide-ws-item {
                flex: 0 0 calc(50% - 20px);
                min-width: calc(50% - 20px);
            }
        }
        
        @media (max-width: 768px) {
            .slide-ws-item {
                flex: 0 0 calc(100% - 20px);
                min-width: calc(100% - 20px);
            }
        }
</style>



<div class="slide-ws-container">
        <div class="slide-ws-header">
            <h1 class="slide-ws-title">Workshhop</h1>
            <p class="slide-ws-subtitle">Cập nhật những tin tức sự kiện mới nhất của chúng tôi</p>
        </div>
        
        <div class="slide-ws-wrapper">
            <div class="slide-ws-track" id="slide-ws-track">
                <!-- Tin 1 -->
                <div class="slide-ws-item">
                    <div class="slide-ws-image">
                        <img src="/api/placeholder/400/180" alt="Công nghệ AI">
                    </div>
                    <div class="slide-ws-content">
                       
                        <h3 class="slide-ws-item-title">AI đang thay đổi cách chúng ta làm việc</h3>
                        <p class="slide-ws-description">Trí tuệ nhân tạo đang tạo ra những đột phá mới trong nhiều ngành công nghiệp.</p>
                        <div class="slide-ws-meta">
                            <div class="slide-ws-date">
                                <span>14/04/2025</span>
                            </div>
                            
                        </div>
                        <button class="slide-ws-button">Xem thêm</button>
                    </div>
                </div>
                
                <!-- Tin 2 -->
                <div class="slide-ws-item">
                    <div class="slide-ws-image">
                        <img src="/api/placeholder/400/180" alt="Thị trường chứng khoán">
                    </div>
                    <div class="slide-ws-content">
                        
                        <h3 class="slide-ws-item-title">Thị trường chứng khoán đạt đỉnh </h3>
                        <p class="slide-ws-description">Các nhà đầu tư lạc quan khi nền kinh tế toàn cầu cho thấy dấu hiệu phục hồi.</p>
                        <div class="slide-ws-meta">
                            <div class="slide-ws-date">
                                <span>10/04/2025</span>
                            </div>
                           
                        </div>
                        <button class="slide-ws-button">Xem thêm</button>
                    </div>
                </div>
                
                <!-- Tin 3 -->
                <div class="slide-ws-item">
                    <div class="slide-ws-image">
                        <img src="/api/placeholder/400/180" alt="Chế độ ăn Địa Trung Hải">
                    </div>
                    <div class="slide-ws-content">
                        
                        <h3 class="slide-ws-item-title">Nghiên cứu mới về chế độ ăn</h3>
                        <p class="slide-ws-description">Các nhà khoa học xác nhận lợi ích lâu dài của chế độ ăn này đối với sức khỏe tim mạch.</p>
                        <div class="slide-ws-meta">
                            <div class="slide-ws-date">
                                <span>08/04/2025</span>
                            </div>
                            
                        </div>
                        <button class="slide-ws-button">Xem thêm</button>
                    </div>
                </div>
                
                <!-- Tin 4 -->
                <div class="slide-ws-item">
                    <div class="slide-ws-image">
                        <img src="/api/placeholder/400/180" alt="Công nghệ 6G">
                    </div>
                    <div class="slide-ws-content">
                        
                        <h3 class="slide-ws-item-title">Công nghệ 6G hứa hẹn tốc độ nhanh gấp 100 lần 5G</h3>
                        <p class="slide-ws-description">Các nhà nghiên cứu đang phát triển công nghệ 6G, dự kiến ra mắt cuối thập kỷ.</p>
                        <div class="slide-ws-meta">
                            <div class="slide-ws-date">
                                <span>05/04/2025</span>
                            </div>
                           
                        </div>
                        <button class="slide-ws-button">Xem thêm</button>
                    </div>
                </div>
                
                <!-- Tin 5 -->
                <div class="slide-ws-item">
                    <div class="slide-ws-image">
                        <img src="/api/placeholder/400/180" alt="Làm việc kết hợp">
                    </div>
                    <div class="slide-ws-content">
                        <span class="slide-ws-category slide-ws-business">Kinh doanh</span>
                        <h3 class="slide-ws-item-title">Xu hướng làm việc kết hợp đang phổ biến</h3>
                        <p class="slide-ws-description">Mô hình làm việc kết hợp trở thành tiêu chuẩn mới cho nhiều doanh nghiệp.</p>
                        <div class="slide-ws-meta">
                            <div class="slide-ws-date">
                                <span>03/04/2025</span>
                            </div>
                            
                        </div>
                        <button class="slide-ws-button">Xem thêm</button>
                    </div>
                </div>
                
                <!-- Tin 6 -->
                <div class="slide-ws-item">
                    <div class="slide-ws-image">
                        <img src="/api/placeholder/400/180" alt="Liệu pháp miễn dịch">
                    </div>
                    <div class="slide-ws-content">
                        <span class="slide-ws-category slide-ws-health">Sức khỏe</span>
                        <h3 class="slide-ws-item-title">Tiến bộ mới trong điều trị ung thư</h3>
                        <p class="slide-ws-description">Các nhà khoa học phát triển phương pháp điều trị ung thư hiệu quả với liệu pháp miễn dịch.</p>
                        <div class="slide-ws-meta">
                            <div class="slide-ws-date">
                                <span>01/04/2025</span>
                            </div>
                           
                        </div>
                        <button class="slide-ws-button">Xem thêm</button>
                    </div>
                </div>
                
                <!-- Tin 7 -->
                <div class="slide-ws-item">
                    <div class="slide-ws-image">
                        <img src="/api/placeholder/400/180" alt="Olympic 2024">
                    </div>
                    <div class="slide-ws-content">
                        <span class="slide-ws-category slide-ws-sports">Thể thao</span>
                        <h3 class="slide-ws-item-title">Huyền thoại bơi lội giành 5 huy chương vàng</h3>
                        <p class="slide-ws-description">Kỷ lục gia đã có một mùa Olympic không thể quên với 5 huy chương vàng.</p>
                        <div class="slide-ws-meta">
                            <div class="slide-ws-date">
                                <span>30/03/2025</span>
                            </div>
                            <div class="slide-ws-views">
                                <span>1.8K lượt xem</span>
                            </div>
                        </div>
                        <button class="slide-ws-button">Xem thêm</button>
                    </div>
                </div>
                
                <!-- Tin 8 -->
                <div class="slide-ws-item">
                    <div class="slide-ws-image">
                        <img src="/api/placeholder/400/180" alt="Phim mới">
                    </div>
                    <div class="slide-ws-content">
                        <span class="slide-ws-category slide-ws-entertainment">Giải trí</span>
                        <h3 class="slide-ws-item-title">Bom tấn điện ảnh phá kỷ lục phòng vé</h3>
                        <p class="slide-ws-description">Phim khoa học viễn tưởng mới thu về 1 tỷ USD chỉ sau 10 ngày công chiếu.</p>
                        <div class="slide-ws-meta">
                            <div class="slide-ws-date">
                                <span>28/03/2025</span>
                            </div>
                            <div class="slide-ws-views">
                                <span>2.5K lượt xem</span>
                            </div>
                        </div>
                        <button class="slide-ws-button">Xem thêm</button>
                    </div>
                </div>
                
                <!-- Tin 9 -->
                <div class="slide-ws-item">
                    <div class="slide-ws-image">
                        <img src="/api/placeholder/400/180" alt="Năng lượng mặt trời">
                    </div>
                    <div class="slide-ws-content">
                       
                        <h3 class="slide-ws-item-title">Đột phá mới về pin năng lượng mặt trời</h3>
                        <p class="slide-ws-description">Công nghệ pin mới có thể tăng hiệu suất thu năng lượng mặt trời lên 40%.</p>
                        <div class="slide-ws-meta">
                            <div class="slide-ws-date">
                                <span>25/03/2025</span>
                            </div>
                            <div class="slide-ws-views">
                                <span>1.3K lượt xem</span>
                            </div>
                        </div>
                        <button class="slide-ws-button">Xem thêm</button>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="slide-ws-nav-button slide-ws-prev" id="slide-ws-prev">
            <div class="slide-ws-arrow"></div>
        </div>
        <div class="slide-ws-nav-button slide-ws-next" id="slide-ws-next">
            <div class="slide-ws-arrow"></div>
        </div>
        
        <div class="slide-ws-dots" id="slide-ws-dots">
            <!-- Dots will be added dynamically -->
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const track = document.getElementById('slide-ws-track');
            const items = track.querySelectorAll('.slide-ws-item');
            const prevButton = document.getElementById('slide-ws-prev');
            const nextButton = document.getElementById('slide-ws-next');
            const dotsContainer = document.getElementById('slide-ws-dots');
            
            let currentIndex = 0;
            const itemWidth = items[0].getBoundingClientRect().width;
            const itemsPerSlide = 3;
            const itemsCount = items.length;
            const slideWidth = itemWidth * itemsPerSlide;
            const maxIndex = Math.ceil(itemsCount / itemsPerSlide) - 1;
            
            // Add dots dynamically
            for (let i = 0; i <= maxIndex; i++) {
                const dot = document.createElement('div');
                dot.classList.add('slide-ws-dot');
                if (i === 0) dot.classList.add('slide-ws-active');
                dot.dataset.index = i;
                dot.addEventListener('click', function() {
                    goToSlide(parseInt(this.dataset.index));
                });
                dotsContainer.appendChild(dot);
            }
            
            // Function to update dots
            function updateDots() {
                const dots = dotsContainer.querySelectorAll('.slide-ws-dot');
                dots.forEach((dot, index) => {
                    dot.classList.toggle('slide-ws-active', index === currentIndex);
                });
            }
            
            // Function to move slide
            function moveSlide() {
                const translateX = -currentIndex * slideWidth;
                track.style.transform = `translateX(${translateX}px)`;
                updateDots();
            }
            
            // Go to specific slide
            function goToSlide(index) {
                currentIndex = index;
                moveSlide();
            }
            
            // Previous button click event
            prevButton.addEventListener('click', function() {
                if (currentIndex > 0) {
                    currentIndex--;
                    moveSlide();
                }
            });
            
            // Next button click event
            nextButton.addEventListener('click', function() {
                if (currentIndex < maxIndex) {
                    currentIndex++;
                    moveSlide();
                }
            });
            
            // Handle resize
            window.addEventListener('resize', function() {
                // Reset position
                currentIndex = 0;
                moveSlide();
                
                // Update width calculations
                const newItemWidth = items[0].getBoundingClientRect().width;
                const newSlideWidth = newItemWidth * itemsPerSlide;
                
                // Update maxIndex
                const newMaxIndex = Math.ceil(itemsCount / itemsPerSlide) - 1;
                
                // Update dots if necessary
                if (newMaxIndex !== maxIndex) {
                    // Clear existing dots
                    dotsContainer.innerHTML = '';
                    
                    // Add new dots
                    for (let i = 0; i <= newMaxIndex; i++) {
                        const dot = document.createElement('div');
                        dot.classList.add('slide-ws-dot');
                        if (i === 0) dot.classList.add('slide-ws-active');
                        dot.dataset.index = i;
                        dot.addEventListener('click', function() {
                            goToSlide(parseInt(this.dataset.index));
                        });
                        dotsContainer.appendChild(dot);
                    }
                }
            });
            
            // Add touch swipe support
            let touchStartX = 0;
            let touchEndX = 0;
            
            track.addEventListener('touchstart', function(e) {
                touchStartX = e.changedTouches[0].screenX;
            }, false);
            
            track.addEventListener('touchend', function(e) {
                touchEndX = e.changedTouches[0].screenX;
                handleSwipe();
            }, false);
            
            function handleSwipe() {
                if (touchEndX < touchStartX) {
                    // Swipe left
                    if (currentIndex < maxIndex) {
                        currentIndex++;
                        moveSlide();
                    }
                } else if (touchEndX > touchStartX) {
                    // Swipe right
                    if (currentIndex > 0) {
                        currentIndex--;
                        moveSlide();
                    }
                }
            }
            
            // Auto play (optional - uncomment to enable)
            /*
            const autoPlayInterval = 5000; // 5 seconds
            
            function autoPlay() {
                if (currentIndex < maxIndex) {
                    currentIndex++;
                } else {
                    currentIndex = 0;
                }
                moveSlide();
            }
            
            let autoPlayTimer = setInterval(autoPlay, autoPlayInterval);
            
            // Pause auto play on hover
            track.addEventListener('mouseenter', function() {
                clearInterval(autoPlayTimer);
            });
            
            track.addEventListener('mouseleave', function() {
                autoPlayTimer = setInterval(autoPlay, autoPlayInterval);
            });
            */
        });
    </script>