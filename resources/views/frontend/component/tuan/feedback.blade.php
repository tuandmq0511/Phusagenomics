<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Ý KIẾN CHUYÊN GIA</title>
  <link
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css"
    rel="stylesheet" />
  <link
    href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,400;0,600;1,400&display=swap"
    rel="stylesheet" />
  <style>
    body {
      font-family: "Inter", sans-serif;
      background-color: white;
    }

    /* Outer container with blue background and padding */
    .outer-container {
      background-color: #d9f0f7;
      padding-top: 3rem;
      padding-bottom: 3rem;
    }

    /* Inner max width container */
    .inner-container {
      max-width: 1200px;
      margin-left: auto;
      margin-right: auto;
      padding-left: 1rem;
      padding-right: 1rem;
    }

    /* Container for cards and quote */
    .content-wrapper {
      display: flex;
      gap: 2rem;
      flex-wrap: nowrap;
      justify-content: space-between;
      align-items: center;
    }

    /* Cards container with fixed width and height */
    #cards-container {
      display: flex;
      gap: 1.5rem;
      overflow: hidden;
      width: 720px;
      /* fixed width to match screenshot */
      height: 280px;
      /* fixed height */
      box-sizing: border-box;
      flex-shrink: 0;
      position: relative;
    }

    /* Individual card styling */
    .card-new {
      border: 2px solid #3db1c8;
      border-radius: 0.5rem;
      padding: 1rem;
      width: calc(50% - 0.75rem);
      max-width: calc(50% - 0.75rem);
      display: flex;
      flex-direction: column;
      height: 280px;
      box-sizing: border-box;
      background-color: #ffffff;
      /* nền trắng */
      position: relative;
      flex-shrink: 0;
      transition: transform 0.5s ease;
    }

    /* Header section of card */
    .card-header {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      margin-bottom: 0.75rem;
      user-select: none;
    }

    .card-header-text {
      flex: 1;
    }

    .card-title-prefix {
      font-size: 12px;
      color: #7a7a7a;
      font-weight: 400;
      margin-bottom: 0;
      line-height: 1.2;
    }

    .card-name {
      font-size: 16px;
      color: #0a3c4f;
      font-weight: 600;
      line-height: 1.2;
      margin-bottom: 0;
    }

    .card-position {
      font-size: 12px;
      color: #a7a7a7;
      line-height: 1.2;
      white-space: pre-line;
      font-weight: 400;
    }

    .card-comment-icon {
      font-size: 16px;
      color: #0a3c4f;
      cursor: pointer;
      flex-shrink: 0;
      transition: color 0.2s ease;
    }

    .card-comment-icon:hover,
    .card-comment-icon:focus {
      color: #1a8fbf;
      outline: none;
    }

    /* Divider line */
    .divider {
      border-top: 3px solid #3db1c8;
      /* thicker line */
      margin-top: 0.25rem;
      margin-bottom: 0.5rem;
      width: 100%;
      user-select: none;
    }

    /* Comment text */
    .card-comment {
      font-size: 15px;
      color: #0a3c4f;
      line-height: 1.4;
      font-weight: 400;
      flex-grow: 1;
      overflow-y: auto;
      user-select: text;
    }

    /* Navigation buttons */
    .nav-button {
      position: absolute;
      top: 50%;
      transform: translateY(-50%);
      background-color: #d9f0f7;
      border: 1px solid #3db1c8;
      color: #3db1c8;
      width: 2rem;
      height: 2rem;
      border-radius: 9999px;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: background-color 0.3s ease, color 0.3s ease;
      z-index: 10;
    }

    .nav-button:hover,
    .nav-button:focus {
      background-color: #3db1c8;
      color: white;
      outline: none;
    }

    #prevBtn {
      left: -2.5rem;
    }

    #nextBtn {
      right: -2.5rem;
    }

    /* Pagination dots */
    .dots-container {
      display: flex;
      justify-content: center;
      margin-top: 1.5rem;
      gap: 0.75rem;
      flex-shrink: 0;
    }

    .dot {
      width: 5px;
      height: 5px;
      border-radius: 9999px;
      background-color: #a7a7a7;
      cursor: pointer;
      transition: background-color 0.3s ease;
    }

    .dot.active {
      background-color: #3db1c8;
    }

    /* Quote section */
    .quote-section {
      background-color: #d9f0f7;
      border-radius: 0.5rem;
      padding: 1.5rem 2.5rem 2rem 2.5rem;
      position: relative;
      display: flex;
      flex-direction: column;
      justify-content: center;
      min-height: 280px;
      max-width: 440px;
      color: #0a3c4f;
      flex-shrink: 0;
    }

    .quote-mark {
      font-size: 52px;
      color: #8ea9b3;
      font-weight: 200;
      line-height: 1;
      user-select: none;
      margin-bottom: 1rem;
      font-style: normal;
    }

    .quote-text {
      font-style: italic;
      font-weight: 300;
      font-size: 20px;
      line-height: 1.5;
      max-width: 480px;
      margin-bottom: 1rem;
      white-space: normal;
    }

    .quote-author {
      font-weight: 600;
      font-size: 16px;
      color: #a7a7a7;
      user-select: none;
      max-width: 480px;
    }

    .quote-cloud {
      position: absolute;
      bottom: 0;
      right: 0;
      width: 200px;
      height: 100px;
      object-fit: contain;
      user-select: none;
      pointer-events: none;
    }

    /* Responsive adjustments */
    @media (max-width: 1023px) {
      .content-wrapper {
        flex-direction: column;
        align-items: center;
      }

      #cards-container {
        width: 100%;
        height: auto;
        overflow-x: auto;
      }

      .card-new {
        width: 100% !important;
        max-width: 100% !important;
        height: auto;
        background-color: transparent;
      }

      #prevBtn,
      #nextBtn {
        display: none;
      }

      .dots-container {
        gap: 0.5rem;
      }

      .quote-section {
        max-width: 100%;
        min-height: auto;
        padding: 1.5rem 1.5rem 2rem 1.5rem;
        margin-top: 2rem;
      }

      .quote-cloud {
        display: none;
      }
    }
  </style>
</head>

<body class="bg-white">
  <div class="outer-container">
    <div class="inner-container">
      <h2 class="text-[#0a3c4f] text-[28px] sm:text-[32px] font-semibold flex items-center mb-6 sm:mb-10">
        <span class="inline-block w-1.5 h-10 bg-[#f9a14b] mr-3 rounded"></span>
        Ý KIẾN CHUYÊN GIA
      </h2>
      <section class="content-wrapper" aria-label="Ý kiến chuyên gia">
        <div class="relative" aria-label="Chuyên gia testimonials slider">
          <div id="cards-container" tabindex="0" aria-live="polite" aria-atomic="true" aria-relevant="additions removals"></div>
          <button
            id="prevBtn"
            aria-label="Previous testimonials"
            class="nav-button"
            type="button">
            <i class="fas fa-chevron-left" aria-hidden="true"></i>
          </button>
          <button
            id="nextBtn"
            aria-label="Next testimonials"
            class="nav-button"
            type="button">
            <i class="fas fa-chevron-right" aria-hidden="true"></i>
          </button>
          <nav class="dots-container" aria-label="Testimonial pagination">
            <button id="dot0" class="dot active" aria-label="Go to slide 1" type="button"></button>
            <button id="dot1" class="dot" aria-label="Go to slide 2" type="button"></button>
            <button id="dot2" class="dot" aria-label="Go to slide 3" type="button"></button>
            <button id="dot3" class="dot" aria-label="Go to slide 4" type="button"></button>
          </nav>
        </div>
        <aside class="quote-section" aria-label="Gene Solutions testimonial quote">
          <div class="quote-mark" aria-hidden="true">“</div>
          <p class="quote-text">
            Trong suốt hành trình 8 năm, Gene Solutions tự hào đã đồng hành và giúp
            đỡ được hàng trăm ngàn thai phụ, bệnh nhi, người mắc bệnh ung thư…
            2.200.000+ xét nghiệm gen được thực hiện mang đến ảnh hưởng tích cực cho
            việc sàng lọc và phát hiện bệnh sớm
          </p>
          <p class="quote-author">Gene Solutions</p>
        </aside>
      </section>
    </div>
  </div>

  <script>
    (() => {
      "use strict";

      const cardsData = [{
          img: "https://storage.googleapis.com/a1aa/image/a9f88c88-4a57-49f8-4952-fe28656395fa.jpg",
          alt: "Portrait of a middle-aged Asian male doctor with glasses wearing a white coat",
          titlePrefix: "ThS.BS.",
          name: "Nguyễn Cảnh Chương",
          position: "Giám đốc Trung tâm Đào Tạo và Chỉ đạo Tuyến Bệnh viện Phụ Sản Hà Nội",
          comment: "Khi phát hiện ra bản thân có gen đột biến gây ung thư, cần quan tâm tới những người thân trong gia đình đưa những người thân yêu đi tầm soát ung thư bằng xét nghiệm gen để kịp thời điều trị ở giai đoạn sớm.",
        },
        {
          img: "https://storage.googleapis.com/a1aa/image/58dff7c4-ed1e-442b-1389-007ba6c413ea.jpg",
          alt: "Portrait of a young Asian male doctor wearing glasses and a white coat",
          titlePrefix: "TS.BS.",
          name: "Trần Nhật Thắng",
          position: "Trưởng khoa Phụ sản - Bệnh viện Đại học Y Dược TPHCM",
          comment: "Với sự ra đời của xét nghiệm NIPT, những can thiệp xâm lấn giảm đi rất nhiều lần, giảm chi phí cho ngành y tế, giảm stress, khủng hoảng và lo lắng không đáng có của những cặp vợ chồng.",
        },
        {
          img: "https://placehold.co/48x48/png?text=BS3&font=Inter&font-size=14&color=0a3c4f&bg=ffffff",
          alt: "Placeholder image for doctor 3, white background with text BS3",
          titlePrefix: "TS.BS.",
          name: "Nguyễn Văn A",
          position: "Bác sĩ chuyên khoa ung bướu - Bệnh viện XYZ",
          comment: "Xét nghiệm gen giúp phát hiện sớm các nguy cơ ung thư, từ đó có phương án điều trị kịp thời và hiệu quả hơn.",
        },
        {
          img: "https://placehold.co/48x48/png?text=BS4&font=Inter&font-size=14&color=0a3c4f&bg=ffffff",
          alt: "Placeholder image for doctor 4, white background with text BS4",
          titlePrefix: "ThS.BS.",
          name: "Lê Thị B",
          position: "Chuyên gia di truyền học - Viện ABC",
          comment: "Việc tầm soát gen không chỉ giúp phát hiện bệnh mà còn giúp các gia đình yên tâm hơn trong chăm sóc sức khỏe.",
        },
        {
          img: "https://placehold.co/48x48/png?text=BS5&font=Inter&font-size=14&color=0a3c4f&bg=ffffff",
          alt: "Placeholder image for doctor 5, white background with text BS5",
          titlePrefix: "BS.CKII",
          name: "Phạm Văn C",
          position: "Bác sĩ sản khoa - Bệnh viện DEF",
          comment: "Xét nghiệm gen là bước tiến quan trọng trong y học hiện đại, giúp giảm thiểu các rủi ro cho mẹ và bé.",
        },
        {
          img: "https://placehold.co/48x48/png?text=BS6&font=Inter&font-size=14&color=0a3c4f&bg=ffffff",
          alt: "Placeholder image for doctor 6, white background with text BS6",
          titlePrefix: "TS.BS.",
          name: "Trần Thị D",
          position: "Chuyên gia tư vấn di truyền - Trung tâm GHI",
          comment: "Chúng tôi khuyến khích mọi người nên thực hiện xét nghiệm gen để bảo vệ sức khỏe bản thân và gia đình.",
        },
      ];

      const cardsContainer = document.getElementById("cards-container");
      const prevBtn = document.getElementById("prevBtn");
      const nextBtn = document.getElementById("nextBtn");
      const dots = [
        document.getElementById("dot0"),
        document.getElementById("dot1"),
        document.getElementById("dot2"),
        document.getElementById("dot3"),
      ];

      const cardsPerSlide = 2;
      const totalSlides = Math.ceil(cardsData.length / cardsPerSlide);
      let currentSlide = 0;
      let autoSlideInterval;

      // Create card elements for current slide only (2 cards)
      function renderSlide(slideIndex) {
        cardsContainer.innerHTML = "";
        const start = slideIndex * cardsPerSlide;
        const end = start + cardsPerSlide;
        const slice = cardsData.slice(start, end);
        slice.forEach((card) => {
          const cardDiv = document.createElement("article");
          cardDiv.className = "card-new"; // Sử dụng lớp mới
          cardDiv.setAttribute("tabindex", "0");
          cardDiv.setAttribute("aria-label", `Chuyên gia ${card.name} testimonial`);

          cardDiv.innerHTML = `
          <header class="card-header">
            <img src="${card.img}" alt="${card.alt}" class="w-12 h-12 rounded-full object-cover" width="48" height="48" />
            <div class="card-header-text">
              <p class="card-title-prefix">${card.titlePrefix}</p>
              <p class="card-name">${card.name}</p>
              <p class="card-position">${card.position}</p>
            </div>
            <button aria-label="Bình luận của ${card.name}" class="card-comment-icon" type="button" tabindex="-1">
              <i class="far fa-comment-alt" aria-hidden="true"></i>
            </button>
          </header>
          <div class="divider" aria-hidden="true"></div>
          <p class="card-comment">${card.comment}</p>
        `;
          cardsContainer.appendChild(cardDiv);
        });
        updateDots(slideIndex);
      }

      function updateDots(activeIndex) {
        dots.forEach((dot, i) => {
          if (i === activeIndex) {
            dot.classList.add("active");
            dot.setAttribute("aria-current", "true");
          } else {
            dot.classList.remove("active");
            dot.removeAttribute("aria-current");
          }
        });
      }

      function nextSlide() {
        currentSlide = (currentSlide + 1) % totalSlides;
        renderSlide(currentSlide);
      }

      function prevSlide() {
        currentSlide = (currentSlide - 1 + totalSlides) % totalSlides;
        renderSlide(currentSlide);
      }

      prevBtn.addEventListener("click", () => {
        prevSlide();
        resetAutoSlide();
      });

      nextBtn.addEventListener("click", () => {
        nextSlide();
        resetAutoSlide();
      });

      dots.forEach((dot, i) => {
        dot.addEventListener("click", () => {
          currentSlide = i;
          renderSlide(currentSlide);
          resetAutoSlide();
        });
      });

      cardsContainer.addEventListener("keydown", (e) => {
        if (e.key === "ArrowLeft" || e.key === "ArrowUp") {
          e.preventDefault();
          prevSlide();
          resetAutoSlide();
        } else if (e.key === "ArrowRight" || e.key === "ArrowDown") {
          e.preventDefault();
          nextSlide();
          resetAutoSlide();
        }
      });

      function startAutoSlide() {
        autoSlideInterval = setInterval(() => {
          nextSlide();
        }, 5000);
      }

      function resetAutoSlide() {
        clearInterval(autoSlideInterval);
        startAutoSlide();
      }

      // Initial render and start auto slide
      renderSlide(currentSlide);
      startAutoSlide();
    })();
  </script>

</body>

</html>