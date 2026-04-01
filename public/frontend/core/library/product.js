(function($) {
	"use strict";
	var HT = {}; // Khai báo là 1 đối tượng
	var timer;


	HT.popupSwiperSlide = () => {
		// Check if Swiper is available
		if (typeof Swiper === 'undefined') {
			console.log('Swiper not available, skipping popupSwiperSlide');
			return;
		}
		
		const popupGallery = document.querySelector(".popup-gallery");
		if (!popupGallery) {
			console.log('Popup gallery not found');
			return;
		}
		
		// Lấy container chính (không phải thumbs) - container đầu tiên
		const mainContainer = popupGallery.querySelector('.swiper-container:not(.swiper-container-thumbs)');
		const thumbsContainer = popupGallery.querySelector('.swiper-container-thumbs');
		
		if (!mainContainer) {
			console.log('Main swiper container not found');
			return;
		}
		
		console.log('Initializing product gallery swiper...');
		
		// Khởi tạo thumbnail swiper trước (nếu có)
		let galleryThumbs = null;
		if (thumbsContainer) {
			galleryThumbs = new Swiper(thumbsContainer, {
				spaceBetween: 10,
				slidesPerView: 3,
				freeMode: true,
				watchSlidesProgress: true,
			});
			console.log('Thumbnail swiper initialized');
		}
		
		// Khởi tạo main swiper
		const galleryMain = new Swiper(mainContainer, {
			spaceBetween: 0,
			slidesPerView: 1,
			loop: true,
			autoplay: {
				delay: 2000,
				disableOnInteraction: false,
			},
			speed: 600,
			navigation: {
				nextEl: '.swiper-button-next',
				prevEl: '.swiper-button-prev',
			},
			pagination: {
				el: '.swiper-pagination',
				clickable: true,
			},
			thumbs: galleryThumbs ? {
				swiper: galleryThumbs
			} : undefined,
			on: {
				init: function() {
					console.log('Main swiper initialized with', this.slides.length, 'slides');
				},
				slideChange: function() {
					console.log('Slide changed to:', this.activeIndex);
				}
			}
		});
		
		console.log('Product gallery swiper initialization complete');
	}

	HT.changeQuantity = () => {
		// Kiểm tra xem event listener đã được attach chưa để tránh duplicate
		if (window.productQuantityListenerAttached) {
			console.log('Product quantity event listener already attached, skipping');
			return;
		}
		
		$(document).on('click','.quantity-button', function(){
			// Chỉ xử lý trên trang sản phẩm, không xử lý trong giỏ hàng
			if ($(this).closest('.cart-item').length > 0) {
				console.log('Quantity button in cart, skipping product.js handler');
				return;
			}
			
			// Chỉ xử lý quantity-button, không xử lý btn-qty (dành cho cart)
			if ($(this).hasClass('btn-qty')) {
				console.log('btn-qty button detected, skipping product.js handler');
				return;
			}
			
			let _this = $(this)
			let quantity = $('.quantity-text').val()
			let newQuantity = 0
			if(_this.hasClass('minus')){
				 newQuantity =  quantity - 1
			}else{
				 newQuantity = parseInt(quantity) + 1
			}
			if(newQuantity < 1){
				newQuantity = 1
			}
			$('.quantity-text').val(newQuantity)
		})
		
		// Đánh dấu event listener đã được attach
		window.productQuantityListenerAttached = true;
	}

	HT.selectVariantProduct = () => {};

	// HT.handleAttribute đã không còn cần thiết vì attributeCatalogue đã bị xóa khỏi database
	// Hệ thống hiện sử dụng product_variants thay thế
	HT.handleAttribute = () => {};

	HT.setupVariantUrl = (res, attribute_id) => {
		let queryString = '?attribute_id=' + attribute_id.join(',')
		let productCanonical = $('.productCanonical').val()
		productCanonical = productCanonical + queryString
		let stateObject = { attribute_id: attribute_id };
		history.pushState(stateObject, "Page Title", productCanonical);
	}

	HT.setUpVariantPrice = (res) => {
		$('.popup-product .price').html(res.variantPrice.html)
	}

	HT.setupVariantName = (res) => {
		let productName = $('.productName').val()
		let productVariantName = productName + ' ' + res.variant.languages[0].pivot.name
		$('.product-main-title span').html(productVariantName)
	}

	HT.setupVariantGallery = (gallery) => {
		let album = gallery.variant.album.split(',')

		if(album[0] == 0){
			album = JSON.parse($('input[name=product_gallery]').val())
		}

		console.log(album);

		let html = `<div class="swiper-container">
			<div class="swiper-button-next"></div>
			<div class="swiper-button-prev"></div>
			<div class="swiper-wrapper big-pic">`
			album.forEach((val) => {
				html += ` <div class="swiper-slide" data-swiper-autoplay="2000">
					<a href="${val}" data-uk-lightbox="{group:'my-group'}" class="image img-scaledown"><img src="${val}" alt="${val}"></a>
				</div>`
			})

			html += `</div>
			<div class="swiper-pagination"></div>
		</div>
		<div class="swiper-container-thumbs">
			<div class="swiper-wrapper pic-list">`;
		
		album.forEach((val) => {
			html += ` <div class="swiper-slide">
				<span class="image img-scaledown"><img src="${val}" alt="${val}"></span>
			</div>`
		})

		html += `</div>
		</div>`

		$('.popup-gallery').html(html)
		HT.popupSwiperSlide()
			
	}

	// HT.loadProductVariant: Đã không còn cần thiết vì attributeCatalogue đã bị xóa khỏi database
	// Hệ thống hiện sử dụng product_variants (xem variant.blade.php) thay thế
	// Giữ lại hàm rỗng để tránh lỗi nếu có code khác gọi
	HT.loadProductVariant = () => {
		// attributeCatalogue đã bị xóa khỏi database (migration 2025_11_16_000001_drop_attribute_entities.php)
		// Hệ thống hiện sử dụng product_variants thay thế, được xử lý trong variant.blade.php
		return;
	}


	HT.chooseReviewStar = () => {
		$(document).on('click', '.popup-rating label', function(){
			let _this = $(this)
			let title = _this.attr('title')
			$('.rate-text').removeClass('uk-hidden').html(title)
		})
	}

	$(document).ready(function(){
		/* CORE JS */
		HT.changeQuantity()
		HT.popupSwiperSlide()
		HT.selectVariantProduct()
		HT.loadProductVariant()
		HT.chooseReviewStar()
	});

})(jQuery);

