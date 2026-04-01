<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Multi-item Image Slider</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
        }

        .sp-slider-container {
            max-width: 1200px;
            position: relative;
            margin: 20px auto;
            overflow: hidden;
        }

        .sp-slides {
            display: flex;
            gap: 20px;
            padding: 0 40px;
            transition: transform 0.5s ease;
        }

        .sp-slide {
            flex: 0 0 calc(100% / 3 - 13.33px); /* hoặc dùng flex-basis: calc(100% / 3) nếu không cần gap */
            min-width: 0;
            position: relative;
            border-radius: 10px;
            overflow: hidden;
        }

        .sp-slide img {
            border-radius: 10px;
            display: block;
            width: 100%;
            height: auto;
            object-fit: cover;
        }

        .sp-prev, .sp-next {
            cursor: pointer;
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 40px;
            height: 40px;
            background-color: rgba(255, 255, 255, 0.7);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            font-weight: bold;
            z-index: 10;
            border: none;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
        }

        .sp-prev {
            left: 10px;
        }

        .sp-next {
            right: 10px;
        }

        .sp-indicators {
            display: flex;
            justify-content: center;
            margin-top: 20px;
        }

        .sp-indicator {
            width: 20px;
            height: 4px;
            background-color: #ddd;
            margin: 0 5px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .sp-indicator.sp-active {
            background-color: #00319a;
        }

        .footer-block-button {
            text-align: center;
            margin-top: 20px;
        }

        .btn-default {
            display: inline-block;
            padding: 10px 20px;
            background-color: #00319a;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }
    </style>
</head>
<body>

<div class="sp-slider-container">
    <h2 class="heading-2 section-title">
        <span style="color: #00319a">DANH MỤC SẢN PHẨM</span>
    </h2>

    <div class="sp-slides mt-5">
        @php
            // dd($slide_category);
        @endphp

        @foreach($slide_category as $key => $val)
            @php
                $canonical_category_slide = write_url($val->languages->first()->pivot->canonical);
                $name_category_slide = $val->languages->first()->pivot->name;
                $image_slide = $val->image;
            @endphp

            <a href="{{ $canonical_category_slide }}" class="sp-slide">
                <img src="{{ $image_slide }}" alt="{{ $name_category_slide }}">
            </a>
        @endforeach
    </div>

    <button class="sp-prev">&#10094;</button>
    <button class="sp-next">&#10095;</button>

    <div class="sp-indicators">
        @foreach($slide_category as $key => $val)
            <div class="sp-indicator {{ $key == 0 ? 'sp-active' : '' }}"></div>
        @endforeach
    </div>

    <div class="footer-block-button">
        <a href="/san-pham.html" class="btn-default">Xem tất cả</a>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const slides = document.querySelector('.sp-slides');
    let slideItems = document.querySelectorAll('.sp-slide');
    const indicators = document.querySelectorAll('.sp-indicator');
    const prevBtn = document.querySelector('.sp-prev');
    const nextBtn = document.querySelector('.sp-next');
    
    const originalSlideCount = slideItems.length;
    const visibleSlides = 3; // Hiển thị 3 item 1 lần

    // Clone thêm slide để tạo vòng lặp mượt
    for (let i = 0; i < visibleSlides; i++) {
        if (slideItems[i]) {
            const clone = slideItems[i].cloneNode(true);
            slides.appendChild(clone);
        }
    }

    slideItems = document.querySelectorAll('.sp-slide');
    const totalItems = slideItems.length;
    const maxIndex = totalItems - visibleSlides;
    let currentIndex = 0;

    function updateIndicators() {
        const activeIndex = currentIndex % originalSlideCount;
        indicators.forEach((indicator, i) => {
            indicator.classList.toggle('sp-active', i === activeIndex);
        });
    }

    function goToSlide(index) {
    currentIndex = index;

    const slideWidth = slideItems[0].offsetWidth + 20; // 20 là gap
    const maxOffset = (originalSlideCount + visibleSlides) * slideWidth;

    if (currentIndex < 0) {
        currentIndex = originalSlideCount - 1;
        slides.style.transition = 'none';
        slides.style.transform = `translateX(-${currentIndex * slideWidth}px)`;
        setTimeout(() => {
            slides.style.transition = 'transform 0.5s ease';
            currentIndex--;
            slides.style.transform = `translateX(-${currentIndex * slideWidth}px)`;
        }, 20);
    } else if (currentIndex >= maxIndex + 1) {
        currentIndex = 0;
        slides.style.transition = 'none';
        slides.style.transform = `translateX(0)`;
        setTimeout(() => {
            slides.style.transition = 'transform 0.5s ease';
            slides.style.transform = `translateX(-${currentIndex * slideWidth}px)`;
        }, 20);
    } else {
        slides.style.transform = `translateX(-${currentIndex * slideWidth}px)`;
    }

    updateIndicators();
}


    prevBtn.addEventListener('click', () => {
        goToSlide(currentIndex - 1);
    });

    nextBtn.addEventListener('click', () => {
        goToSlide(currentIndex + 1);
    });

    indicators.forEach((indicator, index) => {
        indicator.addEventListener('click', () => {
            goToSlide(index);
        });
    });

    // Auto slide
    let intervalId = setInterval(() => {
        goToSlide(currentIndex + 1);
    }, 5000);

    const sliderContainer = document.querySelector('.sp-slider-container');
    sliderContainer.addEventListener('mouseenter', () => {
        clearInterval(intervalId);
    });
    sliderContainer.addEventListener('mouseleave', () => {
        intervalId = setInterval(() => {
            goToSlide(currentIndex + 1);
        }, 5000);
    });
});
</script>

</body>
</html>
