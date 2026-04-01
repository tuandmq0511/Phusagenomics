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
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .slide-ws-track {
            display: flex;
            transition: transform 0.5s ease-in-out;
        }
        
        .slide-ws-item {
            flex: 0 0 100%;
            min-width: 100%;
            position: relative;
            height: 450px;
        }
        
        .slide-ws-image {
            width: 100%;
            height: 100%;
            position: relative;
            overflow: hidden;
        }
        
        .slide-ws-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .slide-ws-content {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            padding: 30px;
            background: linear-gradient(to top, rgba(0,0,0,0.8), rgba(0,0,0,0.1), transparent);
            color: white;
        }
        
        .slide-ws-category {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            color: white;
            margin-bottom: 15px;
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
            background-color: #00319a;
        }
        
        .slide-ws-item-title {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 15px;
            color: white;
            line-height: 1.3;
            text-shadow: 1px 1px 3px rgba(0,0,0,0.5);
        }
        
        .slide-ws-description {
            font-size: 16px;
            color: rgba(255,255,255,0.9);
            margin-bottom: 20px;
            line-height: 1.5;
            max-width: 80%;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
        }
        
        .slide-ws-meta {
            display: flex;
            align-items: center;
            font-size: 14px;
            color: rgba(255,255,255,0.8);
            margin-bottom: 15px;
        }
        
        .slide-ws-date {
            display: flex;
            align-items: center;
            margin-right: 20px;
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
            padding: 10px 25px;
            background-color: #00319a;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }
        
        /* .slide-ws-button:hover {
            background-color: #003e67;
        } */
        
        .slide-ws-nav-button {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 50px;
            height: 50px;
            background-color: rgba(255, 255, 255, 0.3);
            backdrop-filter: blur(5px);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 10;
            transition: all 0.3s ease;
        }
        
        .slide-ws-nav-button:hover {
            background-color: rgba(52, 152, 219, 0.8);
        }
        
        .slide-ws-prev {
            left: 20px;
        }
        
        .slide-ws-next {
            right: 20px;
        }
        
        .slide-ws-arrow {
            width: 12px;
            height: 12px;
            border-top: 3px solid #00319a;
            border-right: 3px solid #00319a;
        }
        
        .slide-ws-prev .slide-ws-arrow {
            transform: rotate(-135deg);
        }
        
        .slide-ws-next .slide-ws-arrow {
            transform: rotate(45deg);
        }
        
        .slide-ws-dots {
            display: flex;
            justify-content: center;
            margin-top: 20px;
        }
        
        .slide-ws-dot {
            width: 12px;
            height: 12px;
            background-color: #bdc3c7;
            border-radius: 50%;
            margin: 0 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .slide-ws-dot:hover {
            background-color: #95a5a6;
        }
        
        .slide-ws-dot.slide-ws-active {
            background-color: #00319a;
            transform: scale(1.2);
        }
        
        @media (max-width: 768px) {
            .slide-ws-item {
                height: 350px;
            }
            
            .slide-ws-item-title {
                font-size: 24px;
            }
            
            .slide-ws-description {
                font-size: 14px;
                max-width: 100%;
            }
            
            .slide-ws-nav-button {
                width: 40px;
                height: 40px;
            }
        }
        
        @media (max-width: 480px) {
            .slide-ws-item {
                height: 300px;
            }
            
            .slide-ws-content {
                padding: 20px;
            }
            
            .slide-ws-item-title {
                font-size: 20px;
            }
            
            .slide-ws-button {
                padding: 8px 20px;
                font-size: 14px;
            }
        }
</style>



<div class="slide-ws-container">
    <div class="slide-ws-header">

        <h2 class="heading-2 mb-2 section-title">
            <span style="color: #00319a">Chương Trình Workshop</span>
        </h2>
        <p class="slide-ws-subtitle">Khám phá những thông tin mới nhất và quan trọng nhất</p>
    </div>
    
    <div class="slide-ws-wrapper">
        <div class="slide-ws-track" id="slide-ws-track">
            @if (isset($widgets['workshop-new']->object))
                @foreach ($widgets['workshop-new']->object as $key => $val)
                    @if (count($val->posts))
                        @foreach ($val->posts->sortByDesc('created_at') as $post)
                            @php
                                $name = $post->languages->first()->pivot->name;
                                $canonical = write_url($post->languages->first()->pivot->canonical);
                                $createdAt = convertDateTime($post->created_at, 'd/m/Y');
                                $description = cutnchar(
                                    strip_tags($post->languages->first()->pivot->description),
                                    100,
                                );
                                $image = $post->image;
                            @endphp
                            <div class="slide-ws-item">
                                <div class="slide-ws-image">
                                    <img src="{{ $image }}" alt="{{ $name }}">
                                </div>
                                <div class="slide-ws-content">
                                    <h3 class="slide-ws-item-title">{{ $name }}</h3>
                                    <p class="slide-ws-description">{!! $description !!}</p>
                                    <div class="slide-ws-meta">
                                        <div class="slide-ws-date">
                                            <span>{{ $createdAt }}</span>
                                        </div>
                                    </div>
                                    <a href="{{ $canonical }}" class="slide-ws-button">Xem thêm</a>
                                </div>
                            </div>
                        @endforeach
                    @endif
                @endforeach
            @endif
        </div>
    </div>
    
    <div class="slide-ws-nav-button slide-ws-prev" id="slide-ws-prev">
        {{-- <div class="slide-ws-arrow"></div> --}}
        ❮
    </div>
    <div class="slide-ws-nav-button slide-ws-next" id="slide-ws-next">
        {{-- <div class="slide-ws-arrow"></div> --}}
        ❯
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
            const itemsCount = items.length;
            
            // Add dots dynamically
            for (let i = 0; i < itemsCount; i++) {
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
                const translateX = -currentIndex * 100 + '%';
                track.style.transform = `translateX(${translateX})`;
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
                } else {
                    currentIndex = itemsCount - 1; // Loop to the last slide if at first
                }
                moveSlide();
            });
            
            // Next button click event
            nextButton.addEventListener('click', function() {
                if (currentIndex < itemsCount - 1) {
                    currentIndex++;
                } else {
                    currentIndex = 0; // Loop to the first slide if at last
                }
                moveSlide();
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
                    // Swipe left - next slide
                    if (currentIndex < itemsCount - 1) {
                        currentIndex++;
                    } else {
                        currentIndex = 0;
                    }
                    moveSlide();
                } else if (touchEndX > touchStartX) {
                    // Swipe right - previous slide
                    if (currentIndex > 0) {
                        currentIndex--;
                    } else {
                        currentIndex = itemsCount - 1;
                    }
                    moveSlide();
                }
            }
            
            // Auto play
            const autoPlayInterval = 5000; // 5 seconds
            
            function autoPlay() {
                // if (currentIndex < itemsCount - 1) {
                //     currentIndex++;
                // } else {
                //     currentIndex = 0;
                // }
                // moveSlide();
            }
            
            let autoPlayTimer = setInterval(autoPlay, autoPlayInterval);
            
            // Pause auto play on hover
            track.addEventListener('mouseenter', function() {
                clearInterval(autoPlayTimer);
            });
            
            track.addEventListener('mouseleave', function() {
                autoPlayTimer = setInterval(autoPlay, autoPlayInterval);
            });
            
            // Keyboard navigation
            document.addEventListener('keydown', function(e) {
                if (e.key === 'ArrowLeft') {
                    // Previous slide
                    if (currentIndex > 0) {
                        currentIndex--;
                    } else {
                        currentIndex = itemsCount - 1;
                    }
                    moveSlide();
                } else if (e.key === 'ArrowRight') {
                    // Next slide
                    if (currentIndex < itemsCount - 1) {
                        currentIndex++;
                    } else {
                        currentIndex = 0;
                    }
                    moveSlide();
                }
            });
        });
    </script>