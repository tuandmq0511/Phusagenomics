<div class="search-modal" id="searchModal" style="display: none;">
    <div class="search-modal__overlay">
        <div class="search-modal__container">
            <div class="search-modal__header">
                {{-- <button type="button" class="search-modal__close" id="searchModalClose">
                    <svg class="icon-search-main" width="24" height="24" viewBox="0 0 24 24" fill="none"
                        xmlns="http://www.w3.org/2000/svg">
                        <path d="M18 6L6 18M6 6L18 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                            stroke-linejoin="round"></path>
                    </svg>
                </button> --}}

                <svg class="search-modal__close" id="searchModalClose" width="24" height="24" viewBox="0 0 24 24" fill="none"
                        xmlns="http://www.w3.org/2000/svg">
                        <path d="M18 6L6 18M6 6L18 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                            stroke-linejoin="round"></path>
                    </svg>

            </div>
            <div class="search-modal__content">
                <form class="search-modal__form" id="searchForm">
                    <div class="search-modal__input-wrapper">
                        <input type="text" class="search-modal__input" id="searchInput"
                            placeholder="Vui lòng nhập từ khóa..." autocomplete="off">
                        <button type="submit" class="search-modal__submit">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path
                                    d="M21 21L16.65 16.65M19 11C19 15.4183 15.4183 19 11 19C6.58172 19 3 15.4183 3 11C3 6.58172 6.58172 3 11 3C15.4183 3 19 6.58172 19 11Z"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round"></path>
                            </svg>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
    /* CSS để ẩn nút tìm kiếm trên thiết bị di động */
@media only screen and (max-width: 768px) {
    #seach-main {
        display: none !important;
    }
    
    /* Đảm bảo ẩn cả khi có JavaScript thay đổi style inline */
    #seach-main[style] {
        display: none !important;
    }
    
    /* Tùy chọn: Ẩn cả phần tử cha nếu cần */
    .header-element__item.search--element:first-child {
        display: none !important;
    }
}

    /* Chỉ thêm CSS tối thiểu để modal hoạt động đúng */
    .search-modal {
    position: fixed;
    top: 0;
    right: 0;
    width: 600px;
    height: 100%;
    z-index: 1000;
    background-color: white;
    display: none;
}


    .search-modal.active {
        display: block;
    }

    .search-modal__container {
    position: relative;
    width: 600px;
    padding: 60px 30px;
    margin: 0 0 0 auto; /* căn phải */
}


    /* .search-modal__close {
        position: absolute;
        top: 15px;
        left: auto;
        right: 15px;
        width: 54px;
        height: 54px;
        line-height: 54px;
        color: #fff;
        text-align: center;
        font-size: 25px;
        cursor: pointer;
        background-color: #00319a;
    } */

    .search-modal__close {
        position: absolute;
        top: 20px;
        left: auto;
        right: 15px;
        width: 40px;
        height: 40px;
        line-height: 54px;
        color: #111111;
        text-align: center;
        font-size: 25px;
        cursor: pointer;
        /* background-color: #00319a; */
    }

    .search-modal__input-wrapper {
        position: relative;
        width: 100%;
    }

    .search-modal__input {
        width: 100%;
        padding: 12px 0;
        font-size: 18px;
        border: none;
        border-bottom: 1px solid #ccc;
        background: transparent;
        outline: none;
    }

    .search-modal__submit {
        position: absolute;
        right: 0;
        top: 50%;
        transform: translateY(-50%);
        background: transparent;
        border: none;
        cursor: pointer;
        color: #0047AB;
    }
</style>




<script>
    
// Đợi cho DOM load xong để tránh các vấn đề timing
document.addEventListener('DOMContentLoaded', function() {
    // Lấy các phần tử cần thiết
    const searchIcon = document.getElementById('seach-main');
    const searchModal = document.getElementById('searchModal');
    const searchModalClose = document.getElementById('searchModalClose');
    const searchInput = document.getElementById('searchInput');
    const searchForm = document.getElementById('searchForm');
    
    // Hàm mở modal tìm kiếm
    function openSearchModal() {
        console.log('Opening search modal');
        searchModal.style.display = 'block';
        searchModal.classList.add('active');
        document.body.style.overflow = 'hidden';
        setTimeout(() => {
            searchInput.focus();
        }, 100);
    }
    
    // Hàm đóng modal tìm kiếm
    function closeSearchModal() {
        console.log('Closing search modal');
        searchModal.classList.remove('active');
        setTimeout(() => {
            searchModal.style.display = 'none';
        }, 300);
        document.body.style.overflow = '';
    }
    
    // Thêm sự kiện click cho icon tìm kiếm
    if (searchIcon) {
        searchIcon.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            openSearchModal();
        });
    }
    
    // Đóng modal khi nhấn nút đóng
    if (searchModalClose) {
        searchModalClose.addEventListener('click', function(e) {
            e.preventDefault();
            closeSearchModal();
        });
    }
    
    // Đóng modal khi nhấn ESC
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && searchModal && searchModal.classList.contains('active')) {
            closeSearchModal();
        }
    });
    
    // Đóng modal khi click vào overlay (cả searchModal và search-modal__overlay)
    if (searchModal) {
        searchModal.addEventListener('click', function(e) {
            if (e.target === searchModal || e.target.classList.contains('search-modal__overlay')) {
                closeSearchModal();
            }
        });
    }
    
    // Xử lý form tìm kiếm - đóng modal trước khi chuyển trang để tránh body overflow bị kẹt
    if (searchForm) {
        searchForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const searchTerm = searchInput.value.trim();
            if (searchTerm) {
                closeSearchModal();
                window.location.href = '/tim-kiem.html?keyword=' + encodeURIComponent(searchTerm);
            }
        });
    }
    
    // Chỉ áp dụng event delegation cho các phần tử tìm kiếm thực sự
    // và loại trừ liên kết đăng nhập
    document.addEventListener('click', function(e) {
        const target = e.target.closest('.header-icon.search-icon');
        // Kiểm tra xem đây có phải là nút đăng nhập không
        if (target && !target.closest('a[href*="login"]')) {
            e.preventDefault();
            openSearchModal();
        }
    });
});
</script>
