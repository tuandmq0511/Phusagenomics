<style>
    /* Brand Carousel Styling */
.brand-section {
    padding: 40px 0;
    background-color: #f9f9f9;
}

.brand-container {
    max-width: 1200px;
    margin: 0 auto;
}

.brand-owl-carousel {
    position: relative;
    cursor: grab;
}

.brand-owl-carousel:active {
    cursor: grabbing;
}

.brand-item {
    padding: 10px;
    text-align: center;
    transition: transform 0.3s ease;
}

.brand-item img {
    max-width: 100%;
    height: auto;
    filter: grayscale(50%);
    opacity: 0.7;
    transition: all 0.3s ease;
}

.brand-item:hover img {
    filter: grayscale(0%);
    opacity: 1;
    transform: scale(1.05);
}

.brand-owl-stage-outer {
    overflow: hidden;
}

.brand-owl-stage {
    display: flex;
    transition: all 0.25s ease;
}

.brand-owl-item {
    min-width: 162px;
    transition: all 0.3s ease;
}

.brand-owl-item.active.center .brand-item img {
    filter: grayscale(0%);
    opacity: 1;
    transform: scale(1.1);
}

.brand-owl-nav {
    position: absolute;
    top: 50%;
    width: 100%;
    transform: translateY(-50%);
    display: flex;
    justify-content: space-between;
    z-index: 1;
}

.brand-owl-prev, 
.brand-owl-next {
    background-color: rgba(255, 255, 255, 0.7);
    border-radius: 50%;
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    color: #333;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
}

.brand-owl-prev:hover, 
.brand-owl-next:hover {
    background-color: rgba(255, 255, 255, 0.9);
}

.brand-owl-dots {
    text-align: center;
    margin-top: 15px;
}

.brand-owl-dot {
    display: inline-block;
    width: 10px;
    height: 10px;
    margin: 0 5px;
    border-radius: 50%;
    background-color: #ddd;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
}

.brand-owl-dot.active {
    background-color: #888;
    transform: scale(1.2);
}

/* Responsive adjustments */
@media (max-width: 992px) {
    .brand-owl-nav {
        display: none;
    }
}

@media (max-width: 768px) {
    .brand-section {
        padding: 30px 0;
    }
    
    .brand-item {
        padding: 5px;
    }
}
</style>


<section class="brand-section">
    <div class="brand-container container">
        <div class="brand-owl-carousel owl-carousel owl-loaded owl-drag">
            <div class="brand-owl-stage-outer">
                <div class="brand-owl-stage" style="transition: 0.25s; width: 4212px; transform: translate3d(-1377px, 0px, 0px);">
                    <!-- Brand items -->
                    <div class="brand-owl-item" style="width: 162px;">
                        <div class="brand-item">
                            <img src="https://phusagenomics.com/fe/images/brands/logo_clrri.png" alt="CLRRI brand logo">
                        </div>
                    </div>
                    <div class="brand-owl-item active" style="width: 162px;">
                        <div class="brand-item">
                            <img src="https://phusagenomics.com/fe/images/brands/logo_ctu.png" alt="CTU brand logo">
                        </div>
                    </div>
                    <div class="brand-owl-item active" style="width: 162px;">
                        <div class="brand-item">
                            <img src="https://phusagenomics.com/fe/images/brands/logo_ctump.png" alt="CTUMP brand logo">
                        </div>
                    </div>
                    <div class="brand-owl-item active" style="width: 162px;">
                        <div class="brand-item">
                            <img src="https://phusagenomics.com/fe/images/brands/logo_eurogentec.png" alt="Eurogentec brand logo">
                        </div>
                    </div>
                    <div class="brand-owl-item active center" style="width: 162px;">
                        <div class="brand-item">
                            <img src="https://phusagenomics.com/fe/images/brands/logo_khtn.png" alt="KHTN brand logo">
                        </div>
                    </div>
                    <div class="brand-owl-item active" style="width: 162px;">
                        <div class="brand-item">
                            <img src="https://phusagenomics.com/fe/images/brands/logo_millipore_sigma.png" alt="Millipore Sigma brand logo">
                        </div>
                    </div>
                    <div class="brand-owl-item active" style="width: 162px;">
                        <div class="brand-item">
                            <img src="https://phusagenomics.com/fe/images/brands/logo_t4oligo.png" alt="T4Oligo brand logo">
                        </div>
                    </div>
                    <div class="brand-owl-item active" style="width: 162px;">
                        <div class="brand-item">
                            <img src="https://phusagenomics.com/fe/images/brands/logo_utah.png" alt="Utah brand logo">
                        </div>
                    </div>
                    <div class="brand-owl-item active" style="width: 162px;">
                        <div class="brand-item">
                            <img src="https://phusagenomics.com/fe/images/brands/logo_vienhanlam.png" alt="Vien Han Lam brand logo">
                        </div>
                    </div>
                    <div class="brand-owl-item" style="width: 162px;">
                        <div class="brand-item">
                            <img src="https://phusagenomics.com/fe/images/brands/logo_yale.png" alt="Yale brand logo">
                        </div>
                    </div>
                </div>
            </div>
            <div class="brand-owl-nav"><button type="button" role="presentation" class="brand-owl-prev"><span aria-label="Previous">‹</span></button><button type="button" role="presentation" class="brand-owl-next"><span aria-label="Next">›</span></button></div>
            <div class="brand-owl-dots">
                <button role="button" class="brand-owl-dot"><span></span></button>
                <button role="button" class="brand-owl-dot"><span></span></button>
                <button role="button" class="brand-owl-dot active"><span></span></button>
                <button role="button" class="brand-owl-dot"><span></span></button>
                <button role="button" class="brand-owl-dot"><span></span></button>
            </div>
        </div>
    </div>
</section>


{{-- <script>
    // Brand Carousel Script
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize the Owl Carousel with custom options
        $('.brand-owl-carousel').owlCarousel({
            loop: true,
            margin: 15,
            nav: true,
            dots: true,
            autoplay: true,
            autoplayTimeout: 3000,
            autoplayHoverPause: true,
            responsive: {
                0: {
                    items: 2
                },
                576: {
                    items: 3
                },
                768: {
                    items: 5
                },
                992: {
                    items: 7
                },
                1200: {
                    items: 8
                }
            }
        });

        // Add touch and mouse drag capabilities
        const brandCarousel = document.querySelector('.brand-owl-carousel');
        
        // Variables for drag scrolling
        let isDown = false;
        let startX;
        let scrollLeft;

        // Mouse events for desktop
        brandCarousel.addEventListener('mouseenter', function() {
            // Pause autoplay on hover
            $('.brand-owl-carousel').trigger('stop.owl.autoplay');
        });

        brandCarousel.addEventListener('mouseleave', function() {
            // Resume autoplay when not hovering
            $('.brand-owl-carousel').trigger('play.owl.autoplay', [3000]);
        });

        brandCarousel.addEventListener('mousedown', function(e) {
            isDown = true;
            startX = e.pageX - brandCarousel.offsetLeft;
            scrollLeft = brandCarousel.scrollLeft;
            brandCarousel.style.cursor = 'grabbing';
            // Prevent default behavior to avoid text selection
            e.preventDefault();
        });

        brandCarousel.addEventListener('mouseleave', function() {
            isDown = false;
            brandCarousel.style.cursor = 'grab';
        });

        brandCarousel.addEventListener('mouseup', function() {
            isDown = false;
            brandCarousel.style.cursor = 'grab';
        });

        brandCarousel.addEventListener('mousemove', function(e) {
            if (!isDown) return;
            e.preventDefault();
            const x = e.pageX - brandCarousel.offsetLeft;
            const walk = (x - startX) * 2; // Scroll speed multiplier
            
            // Use Owl Carousel API to translate the carousel
            const currentTranslate = parseInt($('.brand-owl-carousel .owl-stage').css('transform').split(',')[4]);
            $('.brand-owl-carousel .owl-stage').css('transform', 
                `translate3d(${currentTranslate - walk}px, 0px, 0px)`);
            
            startX = x;
        });
    });
</script> --}}