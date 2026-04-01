<!-- Include Slick Carousel CSS -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.8.1/slick.min.css"/>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.8.1/slick-theme.min.css"/>

<!-- Include jQuery and Slick Carousel JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.8.1/slick.min.js"></script>

<style>
  /* =====================================
     Container video + overlay
     ===================================== */
  .video-section {
    position: relative;
    width: 100%;
    height: 250px;        /* chỉnh chiều cao khung video */
    overflow: hidden;
    display: flex;
    justify-content: center;
    align-items: center;
  }
  .video-area { position: relative; width:100%; height:100%; }
  .playerBox-custom {
    position: absolute;
    top: 50%;
    left: 50%;
    width: auto;
    height: 100%;
    min-width: 100%;
    transform: translate(-50%, -50%);
    object-fit: cover;
    z-index: 0;
  }
  .video-dark-overlay {
    position: absolute;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(0,0,0,0.4);
    z-index: 1;
  }
  .video-overlay {
    position: absolute;
    top: 0; left: 0;
    width: 100%; height: 100%;
    z-index: 2;
    display: flex;
    justify-content: center;
    align-items: center;
  }

  /* =====================================
     Slick + Flex slide
     ===================================== */
  .slider {
    width: 100%;     /* slider rộng 100% khung video */
    margin: 0 auto;
    height: 100%;   /* để .slick-slide có chiều cao 100% */
  }
  .slick-slide {
    display: flex !important;
    justify-content: center;
    align-items: center;
    height: 100%;
    padding: 0 10px;
    box-sizing: border-box;
  }

  /* =====================================
     Block nội dung
     ===================================== */
  .block_dep {
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;

    width: 100%;
    max-width: 450px;   /* chỉnh rộng tối đa */
    height: 150px;      /* cố định chiều cao */

    padding: 20px;
    background-color: rgba(42,78,95,0.9);
    color: #fff;
    text-align: center;
    transition: background-color .3s, color .3s;
  }
  .block_dep h2,
  .block_dep h5 { margin: 0; }
  .block_dep:hover {
    background-color: #f3faac;
    color: #000;
  }

  /* =====================================
     Responsive
     ===================================== */
  @media (max-width: 992px) {
    .video-section { height: 350px; }
    .block_dep { height: auto; }  /* cho phép auto cao trên mobile */
  }
  @media (max-width: 768px) {
    .video-section { height: 300px; }
    .slider {
      width: 100%;
      flex-direction: column;
    }
    .slick-slide { margin-bottom: 20px; }
  }
</style>

<div class="slide-ws-header">
  <h2 class="heading-2 section-title">
    <span style="color: #00319a">Lĩnh Vực Kinh Doanh</span>
  </h2>
</div>

<div class="video-section">
  <div class="video-area">
    <!-- video background -->
    <video class="playerBox-custom" autoplay loop muted playsinline>
      <source src="/userfiles/video/Lab.mp4" type="video/mp4">
      Your browser does not support the video tag.
    </video>
    <div class="video-dark-overlay"></div>

    <!-- slider overlay -->
    <div class="video-overlay">
      <div class="slider">
        <!-- Section 1 -->
        <div>
          <a href="/khoa-hoc.html">
            <div class="block_dep">
              <h2><strong>Khoa học - học thuật</strong></h2>
              <h5>Sản phẩm, thiết bị và nghiên cứu phục vụ khám phá, ứng dụng và đổi mới công nghệ.</h5>
            </div>
          </a>
        </div>
        <!-- Section 2 -->
        <div>
          <a href="/giao-duc.html">
            <div class="block_dep">
              <h2><strong>Giáo dục</strong></h2>
              <h5>Tài liệu, khóa học và công cụ học tập giúp nâng cao kiến thức và kỹ năng toàn diện.</h5>
            </div>
          </a>
        </div>
        <!-- Section 3 -->
        <div>
          <a href="/nong-nghiep.html">
            <div class="block_dep">
              <h2><strong>Nông nghiệp</strong></h2>
              <h5>Giống cây, thiết bị, công nghệ và giải pháp cải thiện sản xuất nông nghiệp bền vững.</h5>
            </div>
          </a>
        </div>
        <!-- Section 4 -->
        <div>
          <a href="{{ route('booking.index') }}">
            <div class="block_dep">
              <h2><strong>Đặt lịch máy lab</strong></h2>
              <h5>Giải pháp tiện ích đáp ứng nhu cầu sinh hoạt, kinh doanh và hỗ trợ khách hàng hiệu quả.</h5>
            </div>
          </a>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Slick init -->
<script>
  $(function(){
    $('.slider').slick({
      infinite: true,
      slidesToShow: 4,
      slidesToScroll: 1,
      centerMode: true,
      centerPadding: '0px',
      autoplay: true,
      autoplaySpeed: 3000,
      responsive: [
        {
          breakpoint: 992,
          settings: {
            slidesToShow: 2,
            centerMode: false
          }
        },
        {
          breakpoint: 768,
          settings: {
            slidesToShow: 1,
            centerMode: false
          }
        }
      ]
    });
  });
</script>
