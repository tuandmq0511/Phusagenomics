    <style>
        .phusa-tin-tuc-container-bg {
            position: relative;
            padding: 50px 0 100px 0;
            margin-top: -50px;
            border-radius: 0;
            width: 100%;
            min-height: 900px;
            background-color: transparent;
            z-index: 13;
            overflow: visible;
        }

        .phusa-tin-tuc-container {
            max-width: 1400px;
            margin: 0 auto;
            position: relative;
            min-height: 900px;
            z-index: 1;
            padding: 0 30px;
            perspective: 1500px;
            perspective-origin: center center;
        }

        .phusa-tin-tuc-title {
            position: absolute;
            top: 30px;
            left: 50%;
            transform: translateX(-50%);
            width: auto;
            height: auto;
            text-align: center;
            font-size: 32px;
            font-weight: 700;
            font-family: 'Montserrat', sans-serif;
            color: #fffefe;
            text-transform: uppercase;
            letter-spacing: 0;
            text-shadow: 5px 5px 10px rgba(0, 0, 0, 0.25);
            white-space: nowrap;
            z-index: 2;
            /* Improve font rendering */
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

    /* Card riêng biệt - mỗi card chứa 1 nội dung và di chuyển giữa các vị trí */
    .phusa-tin-tuc-card {
        position: absolute;
        /* Chỉ transition các thuộc tính cần thiết để tối ưu performance */
        transition: 
            transform 0.5s cubic-bezier(0.4, 0, 0.2, 1),
            top 0.5s cubic-bezier(0.4, 0, 0.2, 1),
            left 0.5s cubic-bezier(0.4, 0, 0.2, 1),
            right 0.5s cubic-bezier(0.4, 0, 0.2, 1),
            width 0.5s cubic-bezier(0.4, 0, 0.2, 1),
            height 0.5s cubic-bezier(0.4, 0, 0.2, 1),
            opacity 0.4s cubic-bezier(0.4, 0, 0.2, 1),
            z-index 0.2s ease;
        will-change: transform, left, right, top, width, height, opacity;
        pointer-events: none;
        /* Tối ưu rendering */
        backface-visibility: hidden;
        -webkit-backface-visibility: hidden;
        transform-style: preserve-3d;
    }

        /* Điều chỉnh độ xéo cho từng card riêng biệt */
        /* Thay đổi các giá trị này để điều chỉnh độ xéo cho từng card:
        - Tăng giá trị = xéo hơn
        - Giảm giá trị = ít xéo hơn
        - Đặt = 0 để bỏ xéo hoàn toàn
        */
        .phusa-tin-tuc-container {
            /* Side Left Card */
            --side-left-rotate-y: 20deg;
            --side-left-rotate-x: 0deg;
            
            /* Grid Left Card */
            --grid-left-rotate-y: 20deg;
            --grid-left-rotate-x: 0deg;
            
            /* Main Card */
            --main-rotate-y: 0deg;
            --main-rotate-x: 2deg;
            
            /* Grid Right Card */
            --grid-right-rotate-y: -20deg;
            --grid-right-rotate-x: 0deg;
            
            /* Side Right Card */
            --side-right-rotate-y: -20deg;
            --side-right-rotate-x: 0deg;
        }

        .phusa-tin-tuc-card.active {
            pointer-events: auto;
        }

        /* Vị trí side-left */
        .phusa-tin-tuc-card.position-side-left {
            top: 60px;
            left: calc(50% - 700px - 60px);
            width: 250px;
            height: 480px;
            z-index: 1;
            transform: perspective(1000px) rotateY(var(--side-left-rotate-y, 15deg)) rotateX(var(--side-left-rotate-x, 5deg));
            transform-style: preserve-3d;
            transform-origin: center center;
        }

        /* Vị trí grid-left */
        .phusa-tin-tuc-card.position-grid-left {
            top: 100px;
            left: calc(50% - 460px);
            width: 280px;
            height: 420px;
            z-index: 2;
            transform: perspective(1000px) rotateY(var(--grid-left-rotate-y, 8deg)) rotateX(var(--grid-left-rotate-x, 3deg));
            transform-style: preserve-3d;
            transform-origin: center center;
        }

        /* Vị trí main */
        .phusa-tin-tuc-card.position-main {
            top: 140px;
            left: calc(50% - 150px);
            width: 300px;
            height: 360px;
            z-index: 3;
            transform: perspective(1000px) rotateY(var(--main-rotate-y, 0deg)) rotateX(var(--main-rotate-x, 2deg));
            transform-style: preserve-3d;
            transform-origin: center center;
        }

        /* Vị trí grid-right */
        .phusa-tin-tuc-card.position-grid-right {
            top: 100px;
            left: calc(50% + 180px);
            width: 280px;
            height: 420px;
            z-index: 2;
            transform: perspective(1000px) rotateY(var(--grid-right-rotate-y, -8deg)) rotateX(var(--grid-right-rotate-x, 3deg));
            transform-style: preserve-3d;
            transform-origin: center center;
        }

        /* Vị trí side-right */
        .phusa-tin-tuc-card.position-side-right {
            top: 60px;
            left: calc(50% + 510px);
            width: 250px;
            height: 480px;
            z-index: 1;
            transform: perspective(1000px) rotateY(var(--side-right-rotate-y, -15deg)) rotateX(var(--side-right-rotate-x, 5deg));
            transform-style: preserve-3d;
            transform-origin: center center;
        }

        /* Card ẩn (ngoài màn hình) - di chuyển ra bên phải mượt mà */
        .phusa-tin-tuc-card.position-hidden {
            opacity: 0;
            pointer-events: none;
            top: 60px;
            left: calc(50% + 800px);
            width: 250px;
            height: 480px;
            z-index: 0;
            transform: perspective(1000px) rotateY(var(--side-right-rotate-y, -15deg)) rotateX(var(--side-right-rotate-x, 5deg));
            transform-style: preserve-3d;
        }

        /* Card ẩn bên trái - để fade-in khi chuyển về trái */
        .phusa-tin-tuc-card.position-hidden-left {
            opacity: 0;
            pointer-events: none;
            top: 60px;
            left: calc(50% - 800px);
            width: 250px;
            height: 480px;
            z-index: 0;
            transform: perspective(1000px) rotateY(var(--side-left-rotate-y, 15deg)) rotateX(var(--side-left-rotate-x, 5deg));
            transform-style: preserve-3d;
        }

    /* Main Description Card */
    .phusa-tin-tuc-card.position-main-description {
        position: absolute;
        top: 520px;
        left: 50%;
        width: 300px;
        min-height: 80px;
        z-index: 3;
        transform: perspective(1000px) rotateX(2deg) translateX(-50%);
        transform-style: preserve-3d;
        /* Transition mượt cho description card */
        transition: 
            opacity 0.4s cubic-bezier(0.4, 0, 0.2, 1),
            transform 0.5s cubic-bezier(0.4, 0, 0.2, 1);
        /* Tối ưu rendering */
        backface-visibility: hidden;
        -webkit-backface-visibility: hidden;
    }

    /* Ẩn các description cards không active - đảm bảo chỉ hiển thị 1 description */
    .phusa-tin-tuc-card.position-main-description:not(.active) {
        visibility: hidden;
        opacity: 0;
        pointer-events: none;
    }

    .phusa-tin-tuc-card.position-main-description.active {
        visibility: visible;
    }


        /* Main Card - Khung chính lớn hơn, nổi bật */
        .phusa-tin-tuc-main-card-bg {
            position: absolute;
            top: 130px;
            left: 50%;
            width: 320px;
            height: 480px;
            background-color: #72a9d3;
            border-radius: 20px;
            opacity: 0.3;
            transform: perspective(1000px) rotateX(2deg) translateX(-50%);
            transform-style: preserve-3d;
            z-index: 1;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.3);
        }

        .phusa-tin-tuc-main-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 20px;
            display: block;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.4);
            transition: transform 0.3s ease;
        }

        .phusa-tin-tuc-main-image:hover {
            transform: scale(1.02);
        }

        .phusa-tin-tuc-main-description {
            width: 100%;
            min-height: 80px;
            height: auto;
            text-align: justify;
            font-size: 11px;
            line-height: 1.5;
            font-family: 'SVN-Shape', sans-serif;
            text-shadow: 5px 5px 10px rgba(0, 0, 0, 0.25);
            /* Improve font rendering */
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        .phusa-tin-tuc-main-description .phusa-tin-tuc-text {
            color: #fffefe;
        }

        .phusa-tin-tuc-main-description .phusa-tin-tuc-read-more {
            color: #f1763e;
            text-decoration: none;
            margin-left: 5px;
        }

        .phusa-tin-tuc-main-description .phusa-tin-tuc-read-more:hover {
            text-decoration: underline;
        }

        /* Tab Background Container */
        .phusa-tin-tuc-tab-bg-container {
            position: absolute;
            z-index: 1;
            text-decoration: none;
            display: block;
            color: inherit;
            cursor: pointer;
            overflow: hidden;
        }

        .phusa-tin-tuc-tab-bg-container-left {
            top: 560px;
            left: calc(50% - 450px);
            width: 250px;
            height: 100px;
        }

        .phusa-tin-tuc-tab-bg-container-right {
            top: 560px;
            left: calc(50% + 200px);
            width: 250px;
            height: 100px;
        }

        /* Tab Background Images */
        .phusa-tin-tuc-tab-bg-left,
        .phusa-tin-tuc-tab-bg-right {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: 1;
            box-sizing: border-box;
            pointer-events: none;
        }

        .phusa-tin-tuc-tab-bg-left {
            transform: scaleX(-1);
        }

        /* Tabs */
        .phusa-tin-tuc-tab-left,
        .phusa-tin-tuc-tab-right {
            position: absolute;
            width: 220px;
            height: 10px;
            font-size: 18px;
            font-weight: 600;
            background-color: transparent;
            font-family: 'Montserrat', sans-serif;
            text-align: center;
            white-space: nowrap;
            transition: color 0.3s ease;
            z-index: 4;
            display: flex;
            align-items: center;
            justify-content: center;
            /* Improve font rendering */
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        .phusa-tin-tuc-tab-left {
            top: 80px;
            left: 15px;
            color: #ffffff;
        }

        .phusa-tin-tuc-tab-left:hover {
            color: #f1763e;
        }

        .phusa-tin-tuc-tab-right {
            top: 80px;
            left: 15px;
            color: #ffffff;
        }

        .phusa-tin-tuc-tab-right:hover {
            color: #f1763e;
        }

        /* Hover effects cho Tab Background Container */
        .phusa-tin-tuc-tab-bg-container:hover .phusa-tin-tuc-tab-left,
        .phusa-tin-tuc-tab-bg-container:hover .phusa-tin-tuc-tab-right {
            color: #0D0C55;
            transition: color 0.3s ease;
        }

        /* Overlay cho hình nền tab khi hover - sử dụng element thực tế để khớp với hình ảnh */
        .phusa-tin-tuc-tab-bg-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: #EEFFFF;
            opacity: 0;
            z-index: 2;
            transition: opacity 0.3s ease;
            pointer-events: none;
            box-sizing: border-box;
            /* Sử dụng cùng hình ảnh SVG làm mask để overlay khớp với shape chính xác */
            mask-image: url('https://c.animaapp.com/B1pFyg11/img/rectangle-45.svg');
            -webkit-mask-image: url('https://c.animaapp.com/B1pFyg11/img/rectangle-45.svg');
            mask-size: 100% 100%;
            -webkit-mask-size: 100% 100%;
            mask-position: center;
            -webkit-mask-position: center;
            mask-repeat: no-repeat;
            -webkit-mask-repeat: no-repeat;
            /* Đảm bảo overlay có cùng object-fit behavior */
            object-fit: cover;
        }

        /* Xử lý riêng cho tab bên trái (có scaleX(-1)) */
        .phusa-tin-tuc-tab-bg-overlay-left {
            transform: scaleX(-1);
        }

        .phusa-tin-tuc-tab-bg-container:hover .phusa-tin-tuc-tab-bg-overlay {
            opacity: 0.8;
        }
        
        /* Đảm bảo hình ảnh nền và overlay có cùng kích thước chính xác */
        .phusa-tin-tuc-tab-bg-left,
        .phusa-tin-tuc-tab-bg-right {
            box-sizing: border-box;
        }

        /* Hover effect cho mũi tên - ngoài #0D0C55, trong trắng */
        .phusa-tin-tuc-nav-arrow {
            position: relative;
        }

        .phusa-tin-tuc-tab-bg-container:hover .phusa-tin-tuc-nav-arrow::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 22px;
            height: 22px;
            background-color: #ffffff;
            border-radius: 50%;
            z-index: 1;
        }

        .phusa-tin-tuc-tab-bg-container:hover .phusa-tin-tuc-nav-arrow img {
            filter: brightness(0) saturate(100%) invert(8%) sepia(95%) saturate(2000%) hue-rotate(230deg) brightness(0.4);
            transition: filter 0.3s ease;
            position: relative;
            z-index: 2;
        }

        /* Slide Control Area - Vùng điều khiển chuyển slide */
        .phusa-tin-tuc-slide-control-area {
            position: absolute;
            top: 300px;
            left: 50%;
            transform: translateX(-50%);
            width: 1200px;
            max-width: calc(100% - 60px);
            height: 60px;
            z-index: 4;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: opacity 0.3s ease;
        }

        .phusa-tin-tuc-slide-control-area:hover {
            opacity: 0.8;
        }

        .phusa-tin-tuc-slide-control-area img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            pointer-events: none;
        }

        /* Chia thành 2 vùng click: trái = previous, phải = next */
        .phusa-tin-tuc-slide-control-left,
        .phusa-tin-tuc-slide-control-right {
            position: absolute;
            top: 0;
            left: 0;
            width: 50%;
            height: 100%;
            cursor: pointer;
            z-index: 5;
        }

        .phusa-tin-tuc-slide-control-left {
            left: 0;
        }

        .phusa-tin-tuc-slide-control-right {
            left: 50%;
            right: auto;
        }

        .phusa-tin-tuc-slide-control-left:hover,
        .phusa-tin-tuc-slide-control-right:hover {
            background-color: rgba(255, 255, 255, 0.1);
            transition: background-color 0.2s ease;
        }

        .phusa-tin-tuc-slide-control-left:active,
        .phusa-tin-tuc-slide-control-right:active {
            background-color: rgba(255, 255, 255, 0.15);
        }

        /* Carousel Dots Container */
        .phusa-tin-tuc-carousel-dots {
            position: absolute;
            top: 630px;
            left: 50%;
            transform: translateX(-50%);
            width: 90px;
            height: 14px;
            z-index: 3;
        }

        /* Dot riêng biệt - mỗi dot chứa 1 slide và di chuyển giữa các vị trí */
        .phusa-tin-tuc-dot {
            position: absolute;
            width: 14px;
            height: 14px;
            background-color: #fffefe;
            border-radius: 7px;
            cursor: pointer;
            transition: 
                left 0.5s cubic-bezier(0.4, 0, 0.2, 1),
                opacity 0.4s cubic-bezier(0.4, 0, 0.2, 1),
                transform 0.3s ease;
            margin: 0;
            will-change: left, opacity;
            backface-visibility: hidden;
            -webkit-backface-visibility: hidden;
            pointer-events: none;
        }

        .phusa-tin-tuc-dot.active {
            pointer-events: auto;
        }

        /* 5 vị trí cố định cho dots - tương tự như cards, khoảng cách gần hơn */
        .phusa-tin-tuc-dot.position-dot-0 {
            left: 0px;
            opacity: 0.2;
        }

        .phusa-tin-tuc-dot.position-dot-1 {
            left: 20px;
            opacity: 0.5;
        }

        .phusa-tin-tuc-dot.position-dot-2 {
            left: 40px;
            opacity: 1;
        }

        .phusa-tin-tuc-dot.position-dot-3 {
            left: 60px;
            opacity: 0.5;
        }

        .phusa-tin-tuc-dot.position-dot-4 {
            left: 80px;
            opacity: 0.2;
        }

        /* Dot ẩn (ngoài màn hình) */
        .phusa-tin-tuc-dot.position-dot-hidden {
            opacity: 0;
            pointer-events: none;
            left: 100px;
        }

        .phusa-tin-tuc-dot.position-dot-hidden-left {
            opacity: 0;
            pointer-events: none;
            left: -20px;
        }

        /* Navigation Arrows - Nằm bên trong tab buttons, góc trên */
        .phusa-tin-tuc-nav-arrow {
            position: absolute;
            width: 28px;
            height: 28px;
            z-index: 5;
            top: 8px;
            pointer-events: auto;
            user-select: none;
            transition: opacity 0.3s ease;
            display: block;
        }
        
        .phusa-tin-tuc-nav-arrow img {
            width: 100%;
            height: 100%;
            display: block;
        }

        .phusa-tin-tuc-nav-arrow:hover {
            opacity: 0.8;
        }

        .phusa-tin-tuc-nav-arrow:active {
            opacity: 0.6;
        }

        .phusa-tin-tuc-nav-arrow-left {
            right: 10px; /* Góc trên bên phải tab "Hoạt đồng cộng đồng" */
        }

        .phusa-tin-tuc-nav-arrow-left img {
            transform: scaleX(-1);
        }

        .phusa-tin-tuc-nav-arrow-right {
            left: 10px; /* Góc trên bên trái tab "Tin tức mới" */
        }

    /* Responsive */
    /* Laptop nhỏ (1025px - 1280px) */
    @media (min-width: 1025px) and (max-width: 1280px) {
        .phusa-tin-tuc-container {
            max-width: 1150px;
            padding: 0 25px;
            min-height: 850px;
        }
        
        .phusa-tin-tuc-title {
            font-size: 30px;
            top: 25px;
        }
        
        .phusa-tin-tuc-card.position-main {
            width: 280px;
            height: 340px;
            left: calc(50% - 140px);
        }
        
        .phusa-tin-tuc-main-card-bg {
            width: 300px;
            height: 450px;
            top: 120px;
        }
        
        .phusa-tin-tuc-card.position-main-description {
            top: 490px;
            width: 280px;
        }
    }
    
    /* Laptop trung bình (1281px - 1400px) */
    @media (min-width: 1281px) and (max-width: 1400px) {
        .phusa-tin-tuc-container {
            max-width: 1250px;
            padding: 0 28px;
            min-height: 880px;
        }
        
        .phusa-tin-tuc-title {
            font-size: 31px;
            top: 28px;
        }
        
        .phusa-tin-tuc-card.position-main {
            width: 290px;
            height: 350px;
            left: calc(50% - 145px);
        }
        
        .phusa-tin-tuc-main-card-bg {
            width: 310px;
            height: 465px;
            top: 125px;
        }
        
        .phusa-tin-tuc-card.position-main-description {
            top: 510px;
            width: 290px;
        }
    }
    
    @media (max-width: 1600px) {
        .phusa-tin-tuc-container {
            padding: 0 30px;
        }

            .phusa-tin-tuc-slide-control-area {
                width: calc(100% - 60px);
                max-width: calc(100% - 60px);
                left: 50%;
                transform: translateX(-50%);
            }

            .phusa-tin-tuc-card.position-grid-left {
                left: calc(50% - 460px);
            }

            .phusa-tin-tuc-card.position-grid-right {
                left: calc(50% + 180px);
            }

            .phusa-tin-tuc-card.position-side-left {
                left: calc(50% - 700px - 60px);
            }

            .phusa-tin-tuc-card.position-side-right {
                left: calc(50% + 510px);
            }

            .phusa-tin-tuc-main-card-bg {
                left: 50%;
                transform: perspective(1000px) rotateX(2deg) translateX(-50%);
            }

            .phusa-tin-tuc-card.position-main {
                left: calc(50% - 150px);
            }

            .phusa-tin-tuc-card.position-main-description {
                left: 50%;
                transform: perspective(1000px) rotateX(2deg) translateX(-50%);
            }

            .phusa-tin-tuc-tab-bg-container-left {
                left: calc(50% - 450px);
            }

            .phusa-tin-tuc-tab-bg-container-right {
                left: calc(50% + 200px);
            }
        }

        /* Mobile/Tablet: Carousel đơn giản với 3 cards ngang */
        @media (max-width: 1200px) {
            .phusa-tin-tuc-container-bg {
                min-height: 750px;
                padding: 40px 0 80px 0;
                overflow: hidden;
            }

            .phusa-tin-tuc-container {
                min-height: 750px;
                max-width: 100%;
                overflow: hidden;
            }

            .phusa-tin-tuc-title {
                font-size: 28px;
                position: relative;
                top: auto;
                left: auto;
                transform: none;
                margin-bottom: 30px;
            }

            /* Ẩn main card background */
            .phusa-tin-tuc-main-card-bg {
                display: none !important;
            }

            /* Hiển thị slide control area trên mobile với kích thước phù hợp */
            .phusa-tin-tuc-slide-control-area {
                display: flex !important;
                position: absolute;
                top: 30% !important;
                left: 50% !important;
                transform: translate(-50%, -50%) !important;
                width: calc(100% - 40px) !important;
                max-width: 600px !important;
                height: 60px !important;
                z-index: 4;
                opacity: 0.7;
            }

            .phusa-tin-tuc-slide-control-area:hover {
                opacity: 1;
            }

            /* Hiển thị carousel dots trên mobile - điều chỉnh kích thước và vị trí */
            /* Main card: top 60px + height 360px = bottom 420px, Description: top 450px */
            /* Dots nằm giữa: (420 + 450) / 2 = 435px */
            .phusa-tin-tuc-carousel-dots {
                display: block !important;
                top: 435px !important;
                width: 60px !important;
                height: 14px !important;
                left: 50% !important;
                transform: translateX(-50%) !important;
                z-index: 4 !important;
            }
            
            /* Dots nhỏ hơn trên mobile */
            .phusa-tin-tuc-dot {
                width: 12px !important;
                height: 12px !important;
                border-radius: 6px !important;
            }
            
            /* Điều chỉnh vị trí dots trên mobile - chỉ hiển thị 3 dots */
            .phusa-tin-tuc-dot.position-dot-0 {
                left: 0px !important;
                opacity: 0.5 !important;
            }
            
            .phusa-tin-tuc-dot.position-dot-1 {
                left: 24px !important;
                opacity: 1 !important;
            }
            
            .phusa-tin-tuc-dot.position-dot-2 {
                left: 48px !important;
                opacity: 0.5 !important;
            }
            
            /* Ẩn dots 3 và 4 trên mobile */
            .phusa-tin-tuc-dot.position-dot-3,
            .phusa-tin-tuc-dot.position-dot-4 {
                display: none !important;
            }

            /* Vị trí cho 3 cards: left, main, right */
            .phusa-tin-tuc-card.position-side-left,
            .phusa-tin-tuc-card.position-grid-left {
                top: 80px !important;
                left: 10% !important;
                width: 25% !important;
                height: 300px !important;
                transform: none !important;
                z-index: 1;
            }

            .phusa-tin-tuc-card.position-main {
                top: 60px !important;
                left: 50% !important;
                transform: translateX(-50%) !important;
                width: 35% !important;
                max-width: 280px !important;
                height: 360px !important;
                z-index: 3;
            }

            .phusa-tin-tuc-card.position-grid-right,
            .phusa-tin-tuc-card.position-side-right {
                top: 80px !important;
                right: 10% !important;
                left: auto !important;
                width: 25% !important;
                height: 300px !important;
                transform: none !important;
                z-index: 1;
            }

            .phusa-tin-tuc-card.position-hidden,
            .phusa-tin-tuc-card.position-hidden-left {
                opacity: 0 !important;
                pointer-events: none !important;
                z-index: 0;
            }

            /* Main description dưới main card */
            .phusa-tin-tuc-card.position-main-description {
                top: 450px !important;
                left: 50% !important;
                transform: translateX(-50%) !important;
                width: 35% !important;
                max-width: 280px !important;
                min-height: auto !important;
                z-index: 3;
            }

            /* Đảm bảo chỉ hiển thị description chính trên mobile */
            .phusa-tin-tuc-card.position-main-description:not(.active) {
                visibility: hidden !important;
                opacity: 0 !important;
                pointer-events: none !important;
            }

            .phusa-tin-tuc-card.position-main-description.active {
                visibility: visible !important;
            }

            .phusa-tin-tuc-card.position-main-description .phusa-tin-tuc-main-description {
                font-size: 12px;
                padding: 12px;
                background-color: rgba(0, 0, 0, 0.6);
                border-radius: 0 0 20px 20px;
            }

            /* Ẩn tabs navigation trên mobile */
            .phusa-tin-tuc-tab-bg-container {
                display: none !important;
            }
        }

        /* Mobile nhỏ: Điều chỉnh kích thước */
        @media (max-width: 768px) {
            .phusa-tin-tuc-container-bg {
                padding: 30px 0 60px 0;
                min-height: 650px;
            }

            .phusa-tin-tuc-container {
                min-height: 650px;
                padding: 0 10px;
            }

            .phusa-tin-tuc-title {
                font-size: 24px;
                margin-bottom: 20px;
            }

            /* Cards nhỏ hơn trên mobile */
            .phusa-tin-tuc-card.position-side-left,
            .phusa-tin-tuc-card.position-grid-left {
                left: 5% !important;
                width: 28% !important;
                height: 250px !important;
                top: 70px !important;
            }

            .phusa-tin-tuc-card.position-main {
                width: 38% !important;
                max-width: 220px !important;
                height: 320px !important;
                top: 50px !important;
            }

            .phusa-tin-tuc-card.position-grid-right,
            .phusa-tin-tuc-card.position-side-right {
                right: 5% !important;
                width: 28% !important;
                height: 250px !important;
                top: 70px !important;
            }

            .phusa-tin-tuc-card.position-main-description {
                top: 400px !important;
                width: 38% !important;
                max-width: 220px !important;
            }

            /* Đảm bảo chỉ hiển thị description chính trên mobile nhỏ */
            .phusa-tin-tuc-card.position-main-description:not(.active) {
                visibility: hidden !important;
                opacity: 0 !important;
                pointer-events: none !important;
            }

            .phusa-tin-tuc-card.position-main-description.active {
                visibility: visible !important;
            }

            .phusa-tin-tuc-card.position-main-description .phusa-tin-tuc-main-description {
                font-size: 11px;
                padding: 10px;
            }

            /* Hiển thị carousel dots trên mobile nhỏ - điều chỉnh kích thước và vị trí */
            /* Main card: top 50px + height 320px = bottom 370px, Description: top 400px */
            /* Dots nằm giữa: (370 + 400) / 2 = 385px */
            .phusa-tin-tuc-carousel-dots {
                display: block !important;
                top: 385px !important;
                width: 50px !important;
                height: 12px !important;
                left: 50% !important;
                transform: translateX(-50%) !important;
                z-index: 4 !important;
            }
            
            /* Dots nhỏ hơn trên mobile nhỏ */
            .phusa-tin-tuc-dot {
                width: 10px !important;
                height: 10px !important;
                border-radius: 5px !important;
            }
            
            /* Điều chỉnh vị trí dots trên mobile nhỏ - chỉ hiển thị 3 dots */
            .phusa-tin-tuc-dot.position-dot-0 {
                left: 0px !important;
                opacity: 0.5 !important;
            }
            
            .phusa-tin-tuc-dot.position-dot-1 {
                left: 20px !important;
                opacity: 1 !important;
            }
            
            .phusa-tin-tuc-dot.position-dot-2 {
                left: 40px !important;
                opacity: 0.5 !important;
            }
            
            /* Ẩn dots 3 và 4 trên mobile nhỏ */
            .phusa-tin-tuc-dot.position-dot-3,
            .phusa-tin-tuc-dot.position-dot-4 {
                display: none !important;
            }

            /* Ẩn tabs navigation trên mobile nhỏ */
            .phusa-tin-tuc-tab-bg-container {
                display: none !important;
            }

            /* Slide control area trên mobile nhỏ */
            .phusa-tin-tuc-slide-control-area {
                width: calc(100% - 20px) !important;
                max-width: 500px !important;
                height: 50px !important;
            }
        }

        /* Mobile nhỏ hơn */
        @media (max-width: 480px) {
            .phusa-tin-tuc-title {
                font-size: 22px;
            }
        }

        /* Mobile rất nhỏ */
        @media (max-width: 360px) {
            .phusa-tin-tuc-title {
                font-size: 20px;
            }
        }
    </style>

    <div class="phusa-tin-tuc-container-bg">
        <div class="phusa-tin-tuc-container">
            <h1 class="phusa-tin-tuc-title"><?php echo e(__('messages.post.news')); ?></h1>

            <!-- Grid Cards - Left -->
            <?php
                $workshopPosts = [];
                $tinTucMoiPosts = [];
                $hdCongDongPosts = [];
                
                // Lấy posts từ workshop
                if (isset($widgets) && isset($widgets['workshop']) && isset($widgets['workshop']->object)) {
                    foreach ($widgets['workshop']->object as $catalogue) {
                        if (isset($catalogue->posts) && count($catalogue->posts)) {
                            foreach ($catalogue->posts as $post) {
                                $workshopPosts[] = $post;
                            }
                        }
                    }
                }
                
                // Lấy posts từ tin tức mới
                if (isset($widgets) && isset($widgets['tin-tuc-moi']) && isset($widgets['tin-tuc-moi']->object)) {
                    foreach ($widgets['tin-tuc-moi']->object as $catalogue) {
                        if (isset($catalogue->posts) && count($catalogue->posts)) {
                            foreach ($catalogue->posts as $post) {
                                $tinTucMoiPosts[] = $post;
                            }
                        }
                    }
                }
                
                // Lấy posts từ hoạt động cộng đồng
                if (isset($widgets) && isset($widgets['hd-cong-dong']) && isset($widgets['hd-cong-dong']->object)) {
                    foreach ($widgets['hd-cong-dong']->object as $catalogue) {
                        if (isset($catalogue->posts) && count($catalogue->posts)) {
                            foreach ($catalogue->posts as $post) {
                                $hdCongDongPosts[] = $post;
                            }
                        }
                    }
                }
                
                // Gộp và xen kẽ bài viết từ cả 3 nhóm (workshop, tin tức mới, hoạt động cộng đồng) - lộn xộn
                $allPosts = [];
                $maxCount = max(count($workshopPosts), count($tinTucMoiPosts), count($hdCongDongPosts));
                
                // Xen kẽ bài viết: 1 từ workshop, 1 từ tin tức mới, 1 từ hoạt động cộng đồng, lặp lại
                for ($i = 0; $i < $maxCount; $i++) {
                    if (isset($workshopPosts[$i])) {
                        $allPosts[] = $workshopPosts[$i];
                    }
                    if (isset($tinTucMoiPosts[$i])) {
                        $allPosts[] = $tinTucMoiPosts[$i];
                    }
                    if (isset($hdCongDongPosts[$i])) {
                        $allPosts[] = $hdCongDongPosts[$i];
                    }
                }
                
                // Trộn lộn xộn thêm bằng cách shuffle
                shuffle($allPosts);
            ?>

            <!-- Main Card Background (cố định) -->
            <div class="phusa-tin-tuc-main-card-bg"></div>
            
            <?php
                $totalPosts = count($allPosts);
            ?>
            
            <!-- Tạo các card riêng biệt - mỗi card chứa 1 bài viết -->
            <?php $__currentLoopData = $allPosts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $post): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php
                    $name = $post->languages->first()->pivot->name ?? '';
                    $description = $post->languages->first()->pivot->description ?? '';
                    
                    // Decode HTML entities để hiển thị đúng ký tự tiếng Việt
                    $name = html_entity_decode($name, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    $description = html_entity_decode($description, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    
                    $image = image($post->image ?? '');
                    $canonical = write_url($post->languages->first()->pivot->canonical ?? '#');
                    $descriptionText = cutnchar(strip_tags($description), 200);
                    
                    // Xác định vị trí ban đầu của card dựa trên index (slide 0)
                    // Slide 0: card 0 ở side-left, card 1 ở grid-left, card 2 ở main, card 3 ở grid-right, card 4 ở side-right
                    $positionIndex = $index % 5;
                    $initialPosition = '';
                    if ($positionIndex === 0) $initialPosition = 'position-side-left';
                    elseif ($positionIndex === 1) $initialPosition = 'position-grid-left';
                    elseif ($positionIndex === 2) $initialPosition = 'position-main';
                    elseif ($positionIndex === 3) $initialPosition = 'position-grid-right';
                    else $initialPosition = 'position-side-right';
                    
                    // Chỉ hiển thị 5 card đầu tiên ban đầu (slide 0), các card khác sẽ ẩn và được JavaScript điều khiển
                    $isVisible = $index < 5;
                ?>
                
                <!-- Card Image -->
                <div class="phusa-tin-tuc-card <?php echo e($initialPosition); ?> <?php echo e($isVisible ? 'active' : 'position-hidden'); ?>" data-card-index="<?php echo e($index); ?>" data-post-id="<?php echo e($post->id ?? $index); ?>">
                    <?php if($positionIndex === 2 && $isVisible): ?>
                        <!-- Main card - có cả image và description -->
                        <a href="<?php echo e($canonical); ?>">
                            <img src="<?php echo e($image); ?>" alt="<?php echo e($name); ?>" class="phusa-tin-tuc-main-image" style="width: 100%; height: 100%; object-fit: cover; border-radius: 20px; display: block; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.4);">
                        </a>
                    <?php else: ?>
                        <!-- Side và Grid cards - chỉ có image -->
                        <?php
                            $boxShadow = ($positionIndex === 0 || $positionIndex === 4) ? '10px 10px 30px rgba(0, 0, 0, 0.3)' : '8px 8px 25px rgba(0, 0, 0, 0.25)';
                        ?>
                        <a href="<?php echo e($canonical); ?>">
                            <img src="<?php echo e($image); ?>" alt="<?php echo e($name); ?>" style="width: 100%; height: 100%; object-fit: cover; border-radius: 20px; display: block; box-shadow: <?php echo e($boxShadow); ?>;">
                        </a>
                    <?php endif; ?>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            
            <!-- Main Description Cards - tạo cho mỗi post có thể là main -->
            <?php $__currentLoopData = $allPosts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $post): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php
                    $description = $post->languages->first()->pivot->description ?? '';
                    
                    // Decode HTML entities để hiển thị đúng ký tự tiếng Việt
                    $description = html_entity_decode($description, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    
                    $canonical = write_url($post->languages->first()->pivot->canonical ?? '#');
                    $descriptionText = cutnchar(strip_tags($description), 200);
                    // Main card ban đầu (slide 0) là card index 2
                    $isMain = ($index === 2);
                ?>
                <div class="phusa-tin-tuc-card position-main-description <?php echo e($isMain ? 'active' : ''); ?>" data-card-index="main-desc-<?php echo e($index); ?>" data-main-index="<?php echo e($index); ?>" style="<?php echo e($isMain ? 'visibility: visible; opacity: 1; pointer-events: auto;' : 'visibility: hidden; opacity: 0; pointer-events: none;'); ?>">
                    <div class="phusa-tin-tuc-main-description" style="width: 100%; min-height: 96px; text-align: justify; font-size: 12px; line-height: 1.6; font-family: 'SVN-Shape', sans-serif; text-shadow: 5px 5px 10px rgba(0, 0, 0, 0.25);">
                        <span class="phusa-tin-tuc-text"><?php echo e($descriptionText); ?></span>
                        <a href="<?php echo e($canonical); ?>" class="phusa-tin-tuc-read-more"><?php echo e(__('messages.post.read_more')); ?></a>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

            <!-- Tab Background Left - Chứa Tab và Navigation Arrow -->
            <a href="<?php echo e(write_url('hoat-dong-cong-dong')); ?>" class="phusa-tin-tuc-tab-bg-container phusa-tin-tuc-tab-bg-container-left" data-tab="hoat-dong-cong-dong">
                <img src="https://c.animaapp.com/B1pFyg11/img/rectangle-45.svg" alt="<?php echo e(__('messages.post.tab_background')); ?>" class="phusa-tin-tuc-tab-bg-left">
                <div class="phusa-tin-tuc-tab-bg-overlay phusa-tin-tuc-tab-bg-overlay-left"></div>
                <span class="phusa-tin-tuc-tab-left"><?php echo e(__('messages.post.community_activities')); ?></span>
                <span class="phusa-tin-tuc-nav-arrow phusa-tin-tuc-nav-arrow-left" id="phusaTinTucPrev">
                    <img src="https://c.animaapp.com/B1pFyg11/img/exclude-1.svg" alt="<?php echo e(__('messages.post.previous')); ?>">
                </span>
            </a>

            <!-- Tab Background Right - Chứa Tab và Navigation Arrow -->
            <a href="<?php echo e(write_url('tin-tuc-moi')); ?>" class="phusa-tin-tuc-tab-bg-container phusa-tin-tuc-tab-bg-container-right active" data-tab="tin-tuc-moi">
                <img src="https://c.animaapp.com/B1pFyg11/img/rectangle-45.svg" alt="<?php echo e(__('messages.post.tab_background')); ?>" class="phusa-tin-tuc-tab-bg-right">
                <div class="phusa-tin-tuc-tab-bg-overlay phusa-tin-tuc-tab-bg-overlay-right"></div>
                <span class="phusa-tin-tuc-tab-right"><?php echo e(__('messages.post.new_news')); ?></span>
                <span class="phusa-tin-tuc-nav-arrow phusa-tin-tuc-nav-arrow-right" id="phusaTinTucNext">
                    <img src="https://c.animaapp.com/B1pFyg11/img/exclude-1.svg" alt="<?php echo e(__('messages.post.next')); ?>">
                </span>
            </a>

            <!-- Slide Control Area - Vùng điều khiển chuyển slide -->
            <div class="phusa-tin-tuc-slide-control-area" id="phusaTinTucSlideControl">
                <img src="https://c.animaapp.com/B1pFyg11/img/group-9.png" alt="<?php echo e(__('messages.post.slide_control')); ?>">
                <div class="phusa-tin-tuc-slide-control-left" id="phusaTinTucSlideControlLeft"></div>
                <div class="phusa-tin-tuc-slide-control-right" id="phusaTinTucSlideControlRight"></div>
            </div>

            <!-- Carousel Dots - Dots động, mỗi slide = 1 dot, di chuyển giữa các vị trí -->
            <div class="phusa-tin-tuc-carousel-dots" id="phusaTinTucCarouselDots">
                <?php $__currentLoopData = $allPosts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $post): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                        // Xác định vị trí ban đầu của dot dựa trên index (slide 0)
                        // Slide 0: dot 0 ở position 0, dot 1 ở position 1, dot 2 ở position 2, dot 3 ở position 3, dot 4 ở position 4
                        $positionIndex = $index % 5;
                        $initialPosition = 'position-dot-' . $positionIndex;
                        
                        // Chỉ hiển thị 5 dots đầu tiên ban đầu (slide 0), các dots khác sẽ ẩn và được JavaScript điều khiển
                        $isVisible = $index < 5;
                    ?>
                    <div class="phusa-tin-tuc-dot <?php echo e($initialPosition); ?> <?php echo e(($isVisible && $positionIndex === 2) ? 'active' : ''); ?> <?php echo e(!$isVisible ? 'position-dot-hidden' : ''); ?>" 
                         data-dot-index="<?php echo e($index); ?>" 
                         data-slide-index="<?php echo e($index); ?>"
                         style="<?php echo e(!$isVisible ? 'opacity: 0; pointer-events: none;' : ''); ?>">
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </div>
    </div>

    <script>
        (function() {
            'use strict';

            // Tin tức Component
            const TinTucComponent = {
                currentSlide: 0,
                previousSlide: 0,
                totalSlides: 5,
                autoPlayInterval: null,
                autoPlayDelay: 5000, // 5 giây
                isInitialized: false,
                isDestroyed: false,
                isAnimating: false, // Flag để ngăn chặn chuyển slide khi đang animate
                eventListeners: [], // Lưu lại event listeners để cleanup
                animationTimeouts: [], // Lưu lại timeouts để cleanup
                savedCurrentSlide: 0, // Lưu slide hiện tại khi resize
                lastViewMode: null, // Lưu view mode cuối cùng (mobile/desktop)

                init: function() {
                    // Cleanup trước khi khởi tạo lại
                    if (this.isInitialized) {
                        this.destroy();
                    }
                    
                    // Khôi phục currentSlide nếu có (từ resize)
                    if (this.savedCurrentSlide !== undefined && this.savedCurrentSlide !== null) {
                        this.currentSlide = this.savedCurrentSlide;
                        this.previousSlide = this.savedCurrentSlide;
                    }
                    
                    // Lưu view mode hiện tại
                    this.lastViewMode = this.isMobileView() ? 'mobile' : 'desktop';
                    
                    this.initCarousel();
                    this.initKeyboardNavigation();
                    this.initTouchSupport();
                    this.initHoverPause();
                    this.initPageVisibility();
                    this.initResizeHandler();
                    
                    this.isInitialized = true;
                },
                
                // Xử lý resize window - chuyển đổi giữa mobile và desktop view
                initResizeHandler: function() {
                    let resizeTimeout;
                    let isResizing = false;
                    
                    const handleResize = () => {
                        if (this.isDestroyed || !this.isInitialized) return;
                        
                        clearTimeout(resizeTimeout);
                        
                        // Ngăn chặn animation khi đang resize
                        if (!isResizing) {
                            isResizing = true;
                            this.isAnimating = true; // Tạm thời block animation
                        }
                        
                        resizeTimeout = setTimeout(() => {
                            if (this.isDestroyed) {
                                isResizing = false;
                                return;
                            }
                            
                            const currentViewMode = this.isMobileView() ? 'mobile' : 'desktop';
                            const viewModeChanged = this.lastViewMode !== currentViewMode;
                            
                            // Chỉ reinit nếu view mode thay đổi (mobile <-> desktop)
                            if (viewModeChanged) {
                                // Lưu currentSlide trước khi destroy
                                this.savedCurrentSlide = this.currentSlide;
                                
                                // Dừng auto-play
                                this.stopAutoPlay();
                                
                                // Tắt transitions tạm thời để tránh animation khi resize
                                this.disableTransitions();
                                
                                // Reinit component với slide đã lưu
                                this.destroy();
                                
                                // Đợi một frame để đảm bảo DOM đã update
                                requestAnimationFrame(() => {
                                    requestAnimationFrame(() => {
                                        if (!this.isDestroyed) {
                                            this.init();
                                            // Reset animation flag và bật lại transitions sau khi init xong
                                            setTimeout(() => {
                                                this.enableTransitions();
                                                this.isAnimating = false;
                                                isResizing = false;
                                                // Reset savedCurrentSlide sau khi đã khôi phục
                                                this.savedCurrentSlide = null;
                                            }, 150);
                                        } else {
                                            isResizing = false;
                                        }
                                    });
                                });
                            } else {
                                // Chỉ resize trong cùng view mode - chỉ cần update layout
                                // Tắt transitions tạm thời
                                this.disableTransitions();
                                
                                // Cập nhật lại carousel để đảm bảo vị trí đúng
                                requestAnimationFrame(() => {
                                    if (!this.isDestroyed) {
                                        this.updateCarousel();
                                        // Bật lại transitions sau khi update
                                        setTimeout(() => {
                                            this.enableTransitions();
                                            this.isAnimating = false;
                                            isResizing = false;
                                        }, 50);
                                    } else {
                                        isResizing = false;
                                    }
                                });
                            }
                        }, 300); // Tăng delay lên 300ms để tránh resize quá nhiều lần
                    };
                    
                    this.addEventListener(window, 'resize', handleResize);
                },
                
                // Cleanup component
                destroy: function() {
                    this.isDestroyed = true;
                    this.isAnimating = false; // Reset animation flag
                    
                    // Dừng auto-play
                    this.stopAutoPlay();
                    
                    // Clear tất cả timeouts
                    this.animationTimeouts.forEach(timeout => {
                        if (timeout) clearTimeout(timeout);
                    });
                    this.animationTimeouts = [];
                    
                    // Remove tất cả event listeners
                    this.eventListeners.forEach(({ element, event, handler, options }) => {
                        if (element && handler) {
                            element.removeEventListener(event, handler, options);
                        }
                    });
                    this.eventListeners = [];
                    
                    this.isInitialized = false;
                    this.isDestroyed = false; // Reset để có thể khởi tạo lại
                },
                
                // Helper để lưu event listener
                addEventListener: function(element, event, handler, options) {
                    if (!element || !handler) return;
                    element.addEventListener(event, handler, options);
                    this.eventListeners.push({ element, event, handler, options });
                },
                
                // Helper để lưu timeout
                setTimeout: function(handler, delay) {
                    const self = this;
                    const timeout = window.setTimeout(() => {
                        handler();
                        const index = self.animationTimeouts.indexOf(timeout);
                        if (index > -1) {
                            self.animationTimeouts.splice(index, 1);
                        }
                    }, delay);
                    this.animationTimeouts.push(timeout);
                    return timeout;
                },
                
                // Page Visibility API - pause khi tab không active
                initPageVisibility: function() {
                    const handleVisibilityChange = () => {
                        if (document.hidden) {
                            // Tab không active - pause auto-play
                            this.stopAutoPlay();
                        } else {
                            // Tab active lại - resume auto-play nếu đang visible
                            const container = document.querySelector('.phusa-tin-tuc-container');
                            if (container) {
                                const rect = container.getBoundingClientRect();
                                const isVisible = rect.top < window.innerHeight && rect.bottom > 0;
                                if (isVisible) {
                                    this.startAutoPlay();
                                }
                            }
                        }
                    };
                    
                    this.addEventListener(document, 'visibilitychange', handleVisibilityChange);
                },
                
                // Tạm dừng auto-play khi hover
                initHoverPause: function() {
                    const container = document.querySelector('.phusa-tin-tuc-container');
                    if (!container) return;
                    
                    const handleMouseEnter = () => {
                        this.stopAutoPlay();
                    };
                    
                    const handleMouseLeave = () => {
                        // Chỉ start auto-play nếu tab đang visible
                        if (!document.hidden) {
                            this.startAutoPlay();
                        }
                    };
                    
                    this.addEventListener(container, 'mouseenter', handleMouseEnter);
                    this.addEventListener(container, 'mouseleave', handleMouseLeave);
                },

                // Kiểm tra xem có phải mobile/tablet không
                isMobileView: function() {
                    return window.innerWidth <= 1200;
                },

                // Số lượng cards hiển thị: 5 cho desktop, 3 cho mobile
                getVisibleCardsCount: function() {
                    return this.isMobileView() ? 3 : 5;
                },

                // Carousel functionality
                initCarousel: function() {
                    // Lấy tất cả dot elements có data-dot-index
                    const allDotElements = document.querySelectorAll('.phusa-tin-tuc-dot[data-dot-index]');
                    const dots = Array.from(allDotElements);
                    
                    // Lấy tất cả card elements và filter chỉ lấy image cards
                    const allCardElements = document.querySelectorAll('.phusa-tin-tuc-card[data-card-index]');
                    const cards = Array.from(allCardElements).filter(card => {
                        const cardIndex = card.getAttribute('data-card-index');
                        // Chỉ lấy cards có data-card-index là số, không phải "main-desc-X"
                        return !isNaN(parseInt(cardIndex)) && !cardIndex.startsWith('main-desc');
                    });
                    
                    // Tính số slides từ số lượng image cards hoặc dots thực tế
                    // Tổng số slides = số lượng posts (mỗi post = 1 slide = 1 dot)
                    this.totalSlides = cards.length > 0 ? cards.length : (dots.length || 5);
                    
                    if (!dots.length && cards.length === 0) {
                        console.warn('TinTucComponent: No cards or dots found');
                        return;
                    }

                    // Nav arrows chỉ là icon trang trí, không có chức năng chuyển slide

                    // Dots navigation - dots động, mỗi dot đại diện cho 1 slide
                    dots.forEach((dot) => {
                        // Chỉ attach event listener cho dots đang hiển thị (active)
                        // Dots sẽ được cập nhật trong updateDots
                        dot.style.cursor = 'pointer';
                        
                        const handleDotClick = (e) => {
                            e.preventDefault();
                            e.stopPropagation();
                            
                            // Ngăn chặn click khi đang animate
                            if (this.isAnimating) {
                                return;
                            }
                            
                            // Tính slide index dựa trên vị trí hiện tại của dot
                            // Dot ở position-dot-0 = currentSlide - 2
                            // Dot ở position-dot-1 = currentSlide - 1
                            // Dot ở position-dot-2 = currentSlide
                            // Dot ở position-dot-3 = currentSlide + 1
                            // Dot ở position-dot-4 = currentSlide + 2
                            let positionIndex = -1;
                            
                            // Xác định vị trí hiện tại của dot
                            if (dot.classList.contains('position-dot-0')) {
                                positionIndex = 0;
                            } else if (dot.classList.contains('position-dot-1')) {
                                positionIndex = 1;
                            } else if (dot.classList.contains('position-dot-2')) {
                                positionIndex = 2;
                            } else if (dot.classList.contains('position-dot-3')) {
                                positionIndex = 3;
                            } else if (dot.classList.contains('position-dot-4')) {
                                positionIndex = 4;
                            }
                            
                            // Nếu không tìm thấy vị trí, thử đọc từ data-slide-index hoặc data-dot-index
                            let slideIndex = -1;
                            if (positionIndex >= 0) {
                                // Tính slide index từ vị trí: slideIndex = (currentSlide + positionIndex - 2 + totalSlides) % totalSlides
                                slideIndex = (this.currentSlide + positionIndex - 2 + this.totalSlides) % this.totalSlides;
                            } else {
                                // Fallback: đọc từ data-slide-index hoặc data-dot-index
                                let slideIndexAttr = dot.getAttribute('data-slide-index');
                                if (!slideIndexAttr || slideIndexAttr === '') {
                                    slideIndexAttr = dot.getAttribute('data-dot-index');
                                }
                                slideIndex = parseInt(slideIndexAttr);
                            }
                            
                            // Đảm bảo slideIndex là số hợp lệ
                            if (isNaN(slideIndex) || slideIndex < 0 || slideIndex >= this.totalSlides) {
                                return;
                            }
                            
                            // Chuyển đến slide tương ứng
                            if (slideIndex >= 0 && slideIndex < this.totalSlides) {
                                this.goToSlide(slideIndex);
                            }
                        };
                        
                        this.addEventListener(dot, 'click', handleDotClick);
                    });
                    
                    // Khởi tạo data-slide-index cho dots ngay lập tức sau khi attach event listeners
                    // Cập nhật dots ngay để có giá trị ban đầu
                    this.updateDots();

                    // Slide Control Area - Vùng điều khiển lớn
                    const slideControlLeft = document.getElementById('phusaTinTucSlideControlLeft');
                    const slideControlRight = document.getElementById('phusaTinTucSlideControlRight');
                    
                    if (slideControlLeft) {
                        const handleControlLeftClick = (e) => {
                            e.preventDefault();
                            e.stopPropagation();
                            this.goToPreviousSlide();
                        };
                        this.addEventListener(slideControlLeft, 'click', handleControlLeftClick);
                    }

                    if (slideControlRight) {
                        const handleControlRightClick = (e) => {
                            e.preventDefault();
                            e.stopPropagation();
                            this.goToNextSlide();
                        };
                        this.addEventListener(slideControlRight, 'click', handleControlRightClick);
                    }

                    // Auto-play - tự động chuyển slide (chỉ nếu tab đang visible)
                    if (!document.hidden) {
                        this.startAutoPlay();
                    }
                    
                    // Cập nhật vị trí ban đầu của các cards
                    // Delay một chút để đảm bảo DOM đã render xong
                    const initTimeoutId = setTimeout(() => {
                        if (!this.isDestroyed && this.isInitialized) {
                            // Nếu đang resize, tắt transition tạm thời
                            const isResizing = this.savedCurrentSlide !== undefined && this.savedCurrentSlide !== null;
                            if (isResizing) {
                                this.disableTransitions();
                            }
                            
                            this.updateCarousel();
                            
                            // Bật lại transition sau khi update xong
                            if (isResizing) {
                                setTimeout(() => {
                                    this.enableTransitions();
                                    // Reset savedCurrentSlide sau khi đã khôi phục
                                    this.savedCurrentSlide = null;
                                }, 100);
                            }
                        }
                    }, 50);
                    this.animationTimeouts.push(initTimeoutId);
                },
                
                // Tắt transitions tạm thời khi resize
                disableTransitions: function() {
                    const cards = document.querySelectorAll('.phusa-tin-tuc-card');
                    const dots = document.querySelectorAll('.phusa-tin-tuc-dot');
                    
                    if (cards.length === 0 && dots.length === 0) return;
                    
                    [...cards, ...dots].forEach(element => {
                        if (element) {
                            element.style.transition = 'none';
                        }
                    });
                },
                
                // Bật lại transitions
                enableTransitions: function() {
                    const cards = document.querySelectorAll('.phusa-tin-tuc-card');
                    const dots = document.querySelectorAll('.phusa-tin-tuc-dot');
                    
                    if (cards.length === 0 && dots.length === 0) return;
                    
                    [...cards, ...dots].forEach(element => {
                        if (element) {
                            element.style.transition = '';
                        }
                    });
                },

                goToSlide: function(index) {
                    if (this.isDestroyed || !this.isInitialized) return;
                    if (index < 0 || index >= this.totalSlides) return;
                    // Ngăn chặn chuyển slide khi đang animate
                    if (this.isAnimating) return;
                    
                    // Nếu cùng slide thì không làm gì
                    if (index === this.currentSlide) return;
                    
                    this.previousSlide = this.currentSlide;
                    this.currentSlide = index;
                    this.updateCarousel();
                    this.resetAutoPlay();
                },

                goToPreviousSlide: function() {
                    if (this.isDestroyed || !this.isInitialized) return;
                    // Ngăn chặn chuyển slide khi đang animate
                    if (this.isAnimating) return;
                    
                    const nextSlide = (this.currentSlide - 1 + this.totalSlides) % this.totalSlides;
                    // Nếu cùng slide thì không làm gì
                    if (nextSlide === this.currentSlide) return;
                    
                    this.previousSlide = this.currentSlide;
                    this.currentSlide = nextSlide;
                    this.updateCarousel();
                    this.resetAutoPlay();
                },

                goToNextSlide: function() {
                    if (this.isDestroyed || !this.isInitialized) return;
                    // Ngăn chặn chuyển slide khi đang animate
                    if (this.isAnimating) return;
                    
                    const nextSlide = (this.currentSlide + 1) % this.totalSlides;
                    // Nếu cùng slide thì không làm gì
                    if (nextSlide === this.currentSlide) return;
                    
                    this.previousSlide = this.currentSlide;
                    this.currentSlide = nextSlide;
                    this.updateCarousel();
                    this.resetAutoPlay();
                },

                // Cập nhật dots - tách riêng để có thể gọi từ nhiều nơi
                // Logic tương tự như cards: dots di chuyển động giữa các vị trí
                updateDots: function() {
                    // Đảm bảo totalSlides đã được tính toán
                    if (!this.totalSlides || this.totalSlides <= 0) {
                        return;
                    }
                    
                    // Lấy tất cả dot elements
                    const allDotElements = document.querySelectorAll('.phusa-tin-tuc-dot[data-dot-index]');
                    const dots = Array.from(allDotElements);
                    
                    if (dots.length === 0) {
                        return;
                    }
                    
                    // Đảm bảo totalSlides = số lượng dots thực tế
                    if (this.totalSlides !== dots.length) {
                        this.totalSlides = dots.length;
                    }
                    
                    // Xác định số lượng dots cần hiển thị
                    const visibleCount = this.getVisibleCardsCount();
                    let dotPositions;
                    
                    if (this.isMobileView()) {
                        // Mobile: 3 dots
                        dotPositions = ['position-dot-0', 'position-dot-1', 'position-dot-2'];
                    } else {
                        // Desktop: 5 dots
                        dotPositions = ['position-dot-0', 'position-dot-1', 'position-dot-2', 'position-dot-3', 'position-dot-4'];
                    }
                    
                    const dotsToShow = [];
                    
                    // Tính dotIndex sẽ được hiển thị - quay vòng
                    for (let i = 0; i < visibleCount; i++) {
                        const dotIndex = (this.currentSlide + i) % this.totalSlides;
                        dotsToShow.push(dotIndex);
                    }
                    
                    // Detect hướng chuyển slide: true = next (đi phải), false = previous (đi trái)
                    const isInitialUpdate = (this.previousSlide === this.currentSlide);
                    let isMovingRight = false;
                    
                    if (!isInitialUpdate) {
                        const forwardDistance = (this.currentSlide - this.previousSlide + this.totalSlides) % this.totalSlides;
                        const backwardDistance = (this.previousSlide - this.currentSlide + this.totalSlides) % this.totalSlides;
                        
                        if (forwardDistance <= backwardDistance) {
                            isMovingRight = true;
                        } else {
                            isMovingRight = false;
                        }
                        
                        if (this.currentSlide === 0 && this.previousSlide === this.totalSlides - 1) {
                            isMovingRight = true;
                        }
                        if (this.currentSlide === this.totalSlides - 1 && this.previousSlide === 0) {
                            isMovingRight = false;
                        }
                    }
                    
                    // Tính toán dotIndex của slide trước đó để so sánh
                    const previousDotsToShow = [];
                    for (let i = 0; i < visibleCount; i++) {
                        const dotIndex = (this.previousSlide + i) % this.totalSlides;
                        previousDotsToShow.push(dotIndex);
                    }
                    
                    // Cập nhật vị trí của tất cả các dots
                    if (isInitialUpdate) {
                        // Initial update - chỉ set vị trí ban đầu, không cần animation
                        dots.forEach((dot) => {
                            const dotIndexAttr = dot.getAttribute('data-dot-index');
                            const dotIndex = parseInt(dotIndexAttr);
                            
                            if (isNaN(dotIndex)) return;
                            
                            const positionIndex = dotsToShow.indexOf(dotIndex);
                            const isVisible = positionIndex !== -1;
                            
                            // Reset transition delay
                            dot.style.transitionDelay = '0ms';
                            
                            // Xóa tất cả class vị trí cũ
                            dot.classList.remove('position-dot-0', 'position-dot-1', 'position-dot-2', 'position-dot-3', 'position-dot-4', 'position-dot-hidden', 'position-dot-hidden-left', 'active');
                            
                            if (isVisible) {
                                dot.classList.add(dotPositions[positionIndex], 'active');
                                dot.style.opacity = '';
                                dot.style.pointerEvents = 'auto';
                            } else {
                                dot.classList.add('position-dot-hidden');
                                dot.style.opacity = '0';
                                dot.style.pointerEvents = 'none';
                            }
                        });
                    } else {
                        // Normal update - có animation
                        // Phase 1: Xử lý dots bị ẩn (fade-out) trước
                        dots.forEach((dot) => {
                            const dotIndexAttr = dot.getAttribute('data-dot-index');
                            const dotIndex = parseInt(dotIndexAttr);
                            
                            if (isNaN(dotIndex)) return;
                            
                            const positionIndex = dotsToShow.indexOf(dotIndex);
                            const wasPositionIndex = previousDotsToShow.indexOf(dotIndex);
                            const wasVisible = wasPositionIndex !== -1;
                            const isVisible = positionIndex !== -1;
                            
                            dot.style.transitionDelay = '0ms';
                            
                            // Xử lý dot bị ẩn (fade-out) trước
                            if (!isVisible && wasVisible) {
                                dot.classList.remove('active');
                                
                                const delayMs = isMovingRight
                                    ? (wasPositionIndex * 30)
                                    : ((4 - wasPositionIndex) * 30);
                                
                                this.setTimeout(() => {
                                    if (this.isDestroyed) return;
                                    dot.style.opacity = '0';
                                    dot.style.pointerEvents = 'none';
                                    
                                    this.setTimeout(() => {
                                        if (this.isDestroyed) return;
                                        if (!dotsToShow.includes(dotIndex)) {
                                            dot.classList.remove('position-dot-0', 'position-dot-1', 'position-dot-2', 'position-dot-3', 'position-dot-4', 'position-dot-hidden', 'position-dot-hidden-left');
                                            if (isMovingRight) {
                                                dot.classList.add('position-dot-hidden');
                                            } else {
                                                dot.classList.add('position-dot-hidden-left');
                                            }
                                        }
                                    }, 400);
                                }, delayMs);
                            }
                        });
                        
                        // Phase 2: Xử lý dots cần hiển thị (fade-in hoặc di chuyển)
                        dots.forEach((dot) => {
                            const dotIndexAttr = dot.getAttribute('data-dot-index');
                            const dotIndex = parseInt(dotIndexAttr);
                            
                            if (isNaN(dotIndex)) return;
                            
                            const positionIndex = dotsToShow.indexOf(dotIndex);
                            const wasPositionIndex = previousDotsToShow.indexOf(dotIndex);
                            const wasVisible = wasPositionIndex !== -1;
                            const isVisible = positionIndex !== -1;
                            
                            if (isVisible) {
                                if (!wasVisible) {
                                    // Dot từ hidden vào - fade-in với delay
                                    const currentHidden = dot.classList.contains('position-dot-hidden');
                                    const currentHiddenLeft = dot.classList.contains('position-dot-hidden-left');
                                    
                                    dot.classList.remove('position-dot-0', 'position-dot-1', 'position-dot-2', 'position-dot-3', 'position-dot-4', 'position-dot-hidden', 'position-dot-hidden-left', 'active');
                                    
                                    if (isMovingRight) {
                                        dot.classList.add('position-dot-hidden-left');
                                    } else {
                                        dot.classList.add('position-dot-hidden');
                                    }
                                    
                                    dot.style.opacity = '0';
                                    dot.style.pointerEvents = 'none';
                                    
                                    requestAnimationFrame(() => {
                                        if (this.isDestroyed) return;
                                        dot.classList.remove('position-dot-hidden', 'position-dot-hidden-left');
                                        dot.classList.add(dotPositions[positionIndex], 'active');
                                        
                                        requestAnimationFrame(() => {
                                            if (this.isDestroyed) return;
                                            requestAnimationFrame(() => {
                                                if (this.isDestroyed) return;
                                                const delayMs = isMovingRight 
                                                    ? (positionIndex * 30)
                                                    : ((4 - positionIndex) * 30);
                                                
                                                this.setTimeout(() => {
                                                    if (this.isDestroyed) return;
                                                    if (dotsToShow.includes(dotIndex)) {
                                                        dot.style.opacity = '';
                                                        dot.style.pointerEvents = 'auto';
                                                    }
                                                }, delayMs);
                                            });
                                        });
                                    });
                                } else {
                                    // Dot đã hiển thị - chỉ di chuyển vị trí
                                    if (wasPositionIndex !== positionIndex) {
                                        dot.classList.remove('position-dot-0', 'position-dot-1', 'position-dot-2', 'position-dot-3', 'position-dot-4');
                                        dot.classList.add(dotPositions[positionIndex], 'active');
                                        dot.style.opacity = '';
                                        dot.style.pointerEvents = 'auto';
                                    } else {
                                        dot.classList.add('active');
                                        dot.style.opacity = '';
                                        dot.style.pointerEvents = 'auto';
                                    }
                                }
                            } else if (!wasVisible) {
                                // Dot đã ẩn từ trước - giữ ẩn
                                const hasHidden = dot.classList.contains('position-dot-hidden');
                                const hasHiddenLeft = dot.classList.contains('position-dot-hidden-left');
                                if (!hasHidden && !hasHiddenLeft) {
                                    dot.classList.remove('position-dot-0', 'position-dot-1', 'position-dot-2', 'position-dot-3', 'position-dot-4', 'active');
                                    dot.classList.add('position-dot-hidden');
                                }
                                dot.style.opacity = '0';
                                dot.style.pointerEvents = 'none';
                            }
                        });
                    }
                    
                    // Cập nhật data-slide-index cho các dots đang hiển thị (để có thể click)
                    dotsToShow.forEach((dotIndex, positionIndex) => {
                        const dot = dots.find(d => parseInt(d.getAttribute('data-dot-index')) === dotIndex);
                        if (dot) {
                            dot.setAttribute('data-slide-index', dotIndex);
                        }
                    });
                },

                updateCarousel: function() {
                    if (this.isDestroyed || !this.isInitialized) return;
                    
                    // Cập nhật dots ngay lập tức - không bị chặn bởi isAnimating
                    this.updateDots();
                    
                    // Nếu đang animate thì không làm gì (chỉ chặn animation, không chặn cập nhật dots)
                    if (this.isAnimating) return;
                    
                    // Lấy tất cả card elements và filter chỉ lấy image cards
                    const allCardElements = document.querySelectorAll('.phusa-tin-tuc-card[data-card-index]');
                    const cards = Array.from(allCardElements).filter(card => {
                        const cardIndex = card.getAttribute('data-card-index');
                        return !isNaN(parseInt(cardIndex)) && !cardIndex.startsWith('main-desc');
                    });
                    
                    // Kiểm tra nếu không có cards
                    if (cards.length === 0) {
                        return;
                    }

                    // Đảm bảo totalSlides = số lượng image cards thực tế
                    if (this.totalSlides !== cards.length) {
                        this.totalSlides = cards.length;
                    }

                    // Xác định số lượng và vị trí cards cần hiển thị
                    const visibleCount = this.getVisibleCardsCount();
                    let positions, mainCardOffset;
                    
                    if (this.isMobileView()) {
                        // Mobile: 3 cards (left, main, right)
                        positions = ['position-side-left', 'position-main', 'position-side-right'];
                        mainCardOffset = 1; // Card giữa
                    } else {
                        // Desktop: 5 cards
                        positions = ['position-side-left', 'position-grid-left', 'position-main', 'position-grid-right', 'position-side-right'];
                        mainCardOffset = 2; // Card giữa
                    }
                    
                    const cardsToShow = [];
                    
                    // Tính cardIndex sẽ được hiển thị - quay vòng
                    for (let i = 0; i < visibleCount; i++) {
                        const cardIndex = (this.currentSlide + i) % this.totalSlides;
                        cardsToShow.push(cardIndex);
                    }
                    
                    // Tính toán main card index (card ở vị trí giữa)
                    const mainCardIndex = (this.currentSlide + mainCardOffset) % this.totalSlides;
                    
                    // Detect hướng chuyển slide: true = next (đi phải), false = previous (đi trái)
                    // Kiểm tra nếu đây là lần đầu khởi tạo (previousSlide === currentSlide)
                    const isInitialUpdate = (this.previousSlide === this.currentSlide);
                    let isMovingRight = false;
                    
                    if (!isInitialUpdate) {
                        // Tính toán khoảng cách forward và backward
                        const forwardDistance = (this.currentSlide - this.previousSlide + this.totalSlides) % this.totalSlides;
                        const backwardDistance = (this.previousSlide - this.currentSlide + this.totalSlides) % this.totalSlides;
                        
                        // Chọn hướng ngắn nhất (shortest path)
                        // Nếu khoảng cách bằng nhau, ưu tiên forward (đi phải)
                        if (forwardDistance <= backwardDistance) {
                            isMovingRight = true;
                        } else {
                            isMovingRight = false;
                        }
                        
                        // Trường hợp đặc biệt: nếu chuyển từ slide cuối về slide đầu, đi phải
                        if (this.currentSlide === 0 && this.previousSlide === this.totalSlides - 1) {
                            isMovingRight = true;
                        }
                        // Trường hợp đặc biệt: nếu chuyển từ slide đầu về slide cuối, đi trái
                        if (this.currentSlide === this.totalSlides - 1 && this.previousSlide === 0) {
                            isMovingRight = false;
                        }
                    }
                    
                    // Tính toán cardIndex của slide trước đó để so sánh
                    const previousCardsToShow = [];
                    for (let i = 0; i < visibleCount; i++) {
                        const cardIndex = (this.previousSlide + i) % this.totalSlides;
                        previousCardsToShow.push(cardIndex);
                    }
                    
                    // Nếu là initial update (lần đầu khởi tạo), không cần animation
                    if (!isInitialUpdate) {
                        // Set flag đang animate để ngăn chặn chuyển slide khác
                        this.isAnimating = true;
                        
                        // Tính toán thời gian animation dài nhất (500ms transition + 400ms fade + delay)
                        const maxAnimationTime = 500 + 400 + (4 * 50); // ~1100ms
                        
                        // Clear flag sau khi animation hoàn tất
                        const clearAnimationFlagTimeout = setTimeout(() => {
                            this.isAnimating = false;
                        }, maxAnimationTime);
                        this.animationTimeouts.push(clearAnimationFlagTimeout);
                    }
                    
                    // Sử dụng requestAnimationFrame để đảm bảo animation mượt và đồng bộ với browser repaint
                    requestAnimationFrame(() => {
                        if (this.isDestroyed) {
                            if (!isInitialUpdate) {
                                this.isAnimating = false;
                            }
                            return;
                        }
                    // Cập nhật vị trí của tất cả các card images
                    // Nếu là initial update, chỉ cần set vị trí ban đầu, không cần animation
                    if (isInitialUpdate) {
                        cards.forEach((card) => {
                            const cardIndexAttr = card.getAttribute('data-card-index');
                            const cardIndex = parseInt(cardIndexAttr);
                            
                            if (isNaN(cardIndex)) return;
                            
                            const positionIndex = cardsToShow.indexOf(cardIndex);
                            const isVisible = positionIndex !== -1;
                            
                            // Reset transition delay
                            card.style.transitionDelay = '0ms';
                            
                            // Xóa tất cả class vị trí cũ
                            card.classList.remove('position-side-left', 'position-grid-left', 'position-main', 'position-grid-right', 'position-side-right', 'position-hidden', 'position-hidden-left', 'active');
                            
                            if (isVisible) {
                                card.classList.add(positions[positionIndex], 'active');
                                card.style.opacity = '1';
                                card.style.pointerEvents = 'auto';
                            } else {
                                card.classList.add('position-hidden');
                                card.style.opacity = '0';
                                card.style.pointerEvents = 'none';
                            }
                        });
                    } else {
                        // Phase 1: Xử lý cards bị ẩn (fade-out) trước
                        cards.forEach((card) => {
                        const cardIndexAttr = card.getAttribute('data-card-index');
                        const cardIndex = parseInt(cardIndexAttr);
                        
                        // Skip nếu không phải số
                        if (isNaN(cardIndex)) return;
                        
                        // Tìm vị trí của card này trong danh sách 5 card cần hiển thị
                        const positionIndex = cardsToShow.indexOf(cardIndex);
                        const wasPositionIndex = previousCardsToShow.indexOf(cardIndex);
                        const wasVisible = wasPositionIndex !== -1;
                        const isVisible = positionIndex !== -1;
                        
                        // Reset transition delay
                        card.style.transitionDelay = '0ms';
                        
                        // Xử lý card bị ẩn (fade-out) trước để giữ vị trí cũ
                        if (!isVisible && wasVisible) {
                            // Card đang hiển thị bây giờ bị ẩn - cần fade-out ở vị trí cũ
                            // Giữ class vị trí cũ, chỉ remove active
                            card.classList.remove('active');
                            
                            // Delay fade-out: nếu next (đi phải) thì card bên trái (position 0) ra trước
                            // Nếu previous (đi trái) thì card bên phải (position 4) ra trước
                            const delayMs = isMovingRight
                                ? (wasPositionIndex * 50)
                                : ((4 - wasPositionIndex) * 50);
                            
                            this.setTimeout(() => {
                                if (this.isDestroyed) return;
                                // Bắt đầu fade-out
                                card.style.opacity = '0';
                                card.style.pointerEvents = 'none';
                                
                                // Sau khi fade-out xong (400ms - khớp với opacity transition), mới di chuyển đến position-hidden
                                this.setTimeout(() => {
                                    if (this.isDestroyed) return;
                                    // Chỉ remove class nếu card vẫn bị ẩn (tránh conflict nếu slide đã chuyển lại)
                                    if (!cardsToShow.includes(cardIndex)) {
                                        card.classList.remove('position-side-left', 'position-grid-left', 'position-main', 'position-grid-right', 'position-side-right', 'position-hidden', 'position-hidden-left');
                                        // Nếu đi sang phải: card fade-out di chuyển ra bên phải (position-hidden)
                                        // Nếu đi sang trái: card fade-out di chuyển ra bên trái (position-hidden-left)
                                        if (isMovingRight) {
                                            card.classList.add('position-hidden');
                                        } else {
                                            card.classList.add('position-hidden-left');
                                        }
                                    }
                                }, 400);
                            }, delayMs);
                        }
                    });
                    
                    // Phase 2: Xử lý cards cần hiển thị (fade-in hoặc di chuyển)
                    cards.forEach((card) => {
                        const cardIndexAttr = card.getAttribute('data-card-index');
                        const cardIndex = parseInt(cardIndexAttr);
                        
                        // Skip nếu không phải số
                        if (isNaN(cardIndex)) return;
                        
                        // Tìm vị trí của card này trong danh sách 5 card cần hiển thị
                        const positionIndex = cardsToShow.indexOf(cardIndex);
                        const wasPositionIndex = previousCardsToShow.indexOf(cardIndex);
                        const wasVisible = wasPositionIndex !== -1;
                        const isVisible = positionIndex !== -1;
                        
                        // Chỉ xử lý cards cần hiển thị hoặc cần ẩn
                        if (isVisible) {
                            // Card cần hiển thị
                            if (!wasVisible) {
                                // Card từ hidden vào - fade-in với delay theo vị trí
                                // Đảm bảo card bắt đầu từ vị trí ẩn đúng hướng
                                const currentHidden = card.classList.contains('position-hidden');
                                const currentHiddenLeft = card.classList.contains('position-hidden-left');
                                
                                // Xóa tất cả class vị trí cũ
                                card.classList.remove('position-side-left', 'position-grid-left', 'position-main', 'position-grid-right', 'position-side-right', 'position-hidden', 'position-hidden-left', 'active');
                                
                                if (isMovingRight) {
                                    // Đi sang phải: card vào từ bên trái
                                    card.classList.add('position-hidden-left');
                                } else {
                                    // Đi sang trái: card vào từ bên phải
                                    card.classList.add('position-hidden');
                                }
                                
                                card.style.opacity = '0';
                                card.style.pointerEvents = 'none';
                                
                                // Đợi một frame để browser render vị trí ẩn
                                requestAnimationFrame(() => {
                                    if (this.isDestroyed) return;
                                    // Di chuyển đến vị trí thực tế
                                    card.classList.remove('position-hidden', 'position-hidden-left');
                                    card.classList.add(positions[positionIndex], 'active');
                                    
                                    // Đợi browser render vị trí mới trước khi fade-in
                                    requestAnimationFrame(() => {
                                        if (this.isDestroyed) return;
                                        requestAnimationFrame(() => {
                                            if (this.isDestroyed) return;
                                            // Delay fade-in: nếu next (đi phải) thì card vào từ bên trái (position 0) trước
                                            // Nếu previous (đi trái) thì card vào từ bên phải (position 4) trước
                                            const delayMs = isMovingRight 
                                                ? (positionIndex * 50)
                                                : ((4 - positionIndex) * 50);
                                            
                                            this.setTimeout(() => {
                                                if (this.isDestroyed) return;
                                                // Đảm bảo card vẫn cần hiển thị (tránh conflict)
                                                if (cardsToShow.includes(cardIndex)) {
                                                    card.style.opacity = '1';
                                                    card.style.pointerEvents = 'auto';
                                                }
                                            }, delayMs);
                                        });
                                    });
                                });
                            } else {
                                // Card đã hiển thị - chỉ di chuyển vị trí, không cần fade
                                // Chỉ di chuyển nếu vị trí thay đổi
                                if (wasPositionIndex !== positionIndex) {
                                    card.classList.remove('position-side-left', 'position-grid-left', 'position-main', 'position-grid-right', 'position-side-right');
                                    card.classList.add(positions[positionIndex], 'active');
                                    card.style.opacity = '1';
                                    card.style.pointerEvents = 'auto';
                                } else {
                                    // Giữ nguyên vị trí, chỉ đảm bảo active
                                    card.classList.add('active');
                                    card.style.opacity = '1';
                                    card.style.pointerEvents = 'auto';
                                }
                            }
                        } else if (!wasVisible) {
                            // Card đã ẩn từ trước - giữ ẩn
                            // Kiểm tra xem card đang ở position-hidden hay position-hidden-left
                            const hasHidden = card.classList.contains('position-hidden');
                            const hasHiddenLeft = card.classList.contains('position-hidden-left');
                            if (!hasHidden && !hasHiddenLeft) {
                                // Nếu không có class ẩn nào, mặc định là position-hidden (bên phải)
                                card.classList.remove('position-side-left', 'position-grid-left', 'position-main', 'position-grid-right', 'position-side-right', 'active');
                                card.classList.add('position-hidden');
                            }
                            card.style.opacity = '0';
                            card.style.pointerEvents = 'none';
                        }
                    });
                    } // End else block for animation updates
                    
                    // Cập nhật main description cards (chạy cho cả initial và normal update)
                    const mainDescCards = document.querySelectorAll('.phusa-tin-tuc-card[data-main-index]');
                    mainDescCards.forEach((descCard) => {
                        const mainIndex = parseInt(descCard.getAttribute('data-main-index'));
                        if (isNaN(mainIndex)) return;
                        
                        if (mainIndex === mainCardIndex) {
                            descCard.classList.add('active');
                            descCard.style.visibility = 'visible';
                            descCard.style.opacity = '1';
                            descCard.style.pointerEvents = 'auto';
                        } else {
                            descCard.classList.remove('active');
                            descCard.style.visibility = 'hidden';
                            descCard.style.opacity = '0';
                            descCard.style.pointerEvents = 'none';
                        }
                    });
                });
            },

                // Keyboard navigation
                initKeyboardNavigation: function() {
                    const handleKeyDown = (e) => {
                        const container = document.querySelector('.phusa-tin-tuc-container');
                        if (!container) return;

                        // Chỉ xử lý khi đang ở trong phần tin tức
                        const rect = container.getBoundingClientRect();
                        const isVisible = rect.top < window.innerHeight && rect.bottom > 0;

                        if (!isVisible) return;

                        switch(e.key) {
                            case 'ArrowLeft':
                                e.preventDefault();
                                this.goToPreviousSlide();
                                break;
                            case 'ArrowRight':
                                e.preventDefault();
                                this.goToNextSlide();
                                break;
                        }
                    };
                    
                    this.addEventListener(document, 'keydown', handleKeyDown);
                },

                // Touch/Swipe support
                initTouchSupport: function() {
                    const container = document.querySelector('.phusa-tin-tuc-container');
                    if (!container) return;

                    let touchStartX = 0;
                    let touchEndX = 0;
                    const minSwipeDistance = 50;

                    const handleTouchStart = (e) => {
                        touchStartX = e.changedTouches[0].screenX;
                    };
                    
                    const handleTouchEnd = (e) => {
                        touchEndX = e.changedTouches[0].screenX;
                        this.handleSwipe();
                    };

                    this.handleSwipe = () => {
                        const swipeDistance = touchEndX - touchStartX;
                        
                        if (Math.abs(swipeDistance) > minSwipeDistance) {
                            if (swipeDistance > 0) {
                                // Swipe right - previous slide
                                this.goToPreviousSlide();
                            } else {
                                // Swipe left - next slide
                                this.goToNextSlide();
                            }
                        }
                    };
                    
                    this.addEventListener(container, 'touchstart', handleTouchStart, { passive: true });
                    this.addEventListener(container, 'touchend', handleTouchEnd, { passive: true });
                },

                // Auto-play functionality (optional)
                startAutoPlay: function() {
                    this.stopAutoPlay();
                    this.autoPlayInterval = setInterval(() => {
                        this.goToNextSlide();
                    }, this.autoPlayDelay);
                },

                stopAutoPlay: function() {
                    if (this.autoPlayInterval) {
                        clearInterval(this.autoPlayInterval);
                        this.autoPlayInterval = null;
                    }
                },

                resetAutoPlay: function() {
                    // Reset auto-play timer khi user tương tác
                    this.stopAutoPlay();
                    this.startAutoPlay();
                }
            };

            // Khởi tạo khi DOM ready
            let initTimeout = null;
            function initTinTucComponent() {
                // Clear timeout cũ nếu có
                if (initTimeout) {
                    clearTimeout(initTimeout);
                    initTimeout = null;
                }
                
                // Cleanup trước khi khởi tạo lại (nếu đã được khởi tạo)
                if (TinTucComponent.isInitialized) {
                    TinTucComponent.destroy();
                }
                
                // Đợi một chút để đảm bảo tất cả elements đã được render
                initTimeout = setTimeout(() => {
                    try {
                        TinTucComponent.init();
                        console.log('TinTucComponent initialized');
                    } catch (error) {
                        console.error('TinTucComponent initialization error:', error);
                    }
                    initTimeout = null;
                }, 100);
            }

            // Khởi tạo khi DOM ready
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initTinTucComponent);
            } else {
                initTinTucComponent();
            }
            
            // Cleanup khi page unload
            window.addEventListener('beforeunload', () => {
                if (TinTucComponent.isInitialized) {
                    TinTucComponent.destroy();
                }
                if (initTimeout) {
                    clearTimeout(initTimeout);
                }
            });

            // Expose component globally để có thể truy cập từ bên ngoài
            window.TinTucComponent = TinTucComponent;
            
            // Expose init function để có thể reinit nếu cần
            window.reinitTinTucComponent = initTinTucComponent;
        })();
    </script>
<?php /**PATH C:\xampp\htdocs\phusa\resources\views/frontend/component/phusa/tin-tuc.blade.php ENDPATH**/ ?>