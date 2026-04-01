


<style>
    .text-truncate-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2; /* Giới hạn 2 dòng */
        -webkit-box-orient: vertical;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: normal;
        max-height: 3em;
    }

    .hover-pd:hover {
        border-color: #00319a !important;
        cursor: pointer;
    }

    .hover-pd:hover .name-sp {
        color: #00319a !important;
    }

</style>



<div class="container pb-5">
    <main class="card p-3">
        <div class="row">
            <div class="col-lg-8">
                <div id="carouselSlider" class="carousel slide" data-bs-ride="carousel">
                    <!-- Carousel indicators -->
                    <div class="carousel-indicators">
                        @php
                            $smallProducts = collect($widgets['product_banner']->object)
                        @endphp
                        @foreach ($smallProducts as $key => $product)
                            <button type="button" data-bs-target="#carouselSlider" data-bs-slide-to="{{ $key }}" 
                                class="{{ $key == 0 ? 'active' : '' }}" aria-current="{{ $key == 0 ? 'true' : 'false' }}" 
                                aria-label="Slide {{ $key + 1 }}"></button>
                        @endforeach
                    </div>
                    
                    <!-- Carousel items -->
                    <div class="carousel-inner">
                        
                        @foreach ($smallProducts as $key => $product)
                            @php
                                $name = $product->languages->first()->pivot->name;
                                $canonical = write_url($product->languages->first()->pivot->canonical);
                                $image  = $product->image;
                                $price = getPrice($product);
                            @endphp
                            <div class="carousel-item {{ $key == 0 ? 'active' : '' }}">
                                <a href="{{ $canonical  }}">
                                    <img src="{{ $image  }}" class="d-block w-100 rounded-3" 
                                        alt="{{ $name }}">
                                </a>
                            </div>
                            
                        @endforeach
                    </div>
                    
                    <!-- Carousel controls -->
                    <button class="carousel-control-prev" type="button" data-bs-target="#carouselSlider" data-bs-slide="prev">
                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Previous</span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#carouselSlider" data-bs-slide="next">
                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Next</span>
                    </button>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="d-flex flex-column gap-2">
                    @foreach ($smallProducts as $key => $product)
                            @php
                                $name = $product->languages->first()->pivot->name;
                                $canonical = write_url($product->languages->first()->pivot->canonical);
                                $image  = $product->image;
                                $price = getPrice($product);
                            @endphp

                        <a href="#" class="text-dark d-flex align-items-center p-2 border rounded hover-pd product-item"
                            data-image="{{ $image }}" data-url="{{ $canonical }}"
                            data-catalogue="{{ $product['product_catalogue_id'] }}" data-index="{{ $key }}">
                            <img src="{{ $image }}" class="rounded" alt="{{  $name }}"
                                width="100" style="height: 52px !important;">
                            <p class="mb-0 ms-3 text-truncate-2 name-sp">{{  $name }}</p>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </main>
</div>



<script>
    document.addEventListener("DOMContentLoaded", function() {
    let carousel = document.getElementById("carouselSlider");
    let carouselInstance = new bootstrap.Carousel(carousel);
    let productItems = document.querySelectorAll(".product-item");
    
    // Function to update carousel with new products
    function updateCarousel(products) {
        // Clear existing carousel indicators
        const indicators = document.querySelector('.carousel-indicators');
        indicators.innerHTML = '';
        
        // Clear existing carousel items
        const carouselInner = document.querySelector('.carousel-inner');
        carouselInner.innerHTML = '';
        
        // Add new carousel items
        products.forEach((product, index) => {
            // Create indicator button
            const indicatorBtn = document.createElement('button');
            indicatorBtn.setAttribute('type', 'button');
            indicatorBtn.setAttribute('data-bs-target', '#carouselSlider');
            indicatorBtn.setAttribute('data-bs-slide-to', index);
            if (index === 0) {
                indicatorBtn.classList.add('active');
                indicatorBtn.setAttribute('aria-current', 'true');
            }
            indicatorBtn.setAttribute('aria-label', `Slide ${index + 1}`);
            indicators.appendChild(indicatorBtn);
            
            // Create carousel item
            const carouselItem = document.createElement('div');
            carouselItem.classList.add('carousel-item');
            if (index === 0) {
                carouselItem.classList.add('active');
            }
            
            const link = document.createElement('a');
            link.setAttribute('href', product.canonical);
            
            const img = document.createElement('img');
            img.setAttribute('src', product.image);
            img.setAttribute('class', 'd-block w-100 rounded-3');
            img.setAttribute('alt', product.name);
            
            link.appendChild(img);
            carouselItem.appendChild(link);
            carouselInner.appendChild(carouselItem);
        });
        
        // Reset carousel
        carouselInstance = new bootstrap.Carousel(carousel);
    }
    
    // Update product list in sidebar
    function updateProductList(products) {
        const productList = document.querySelector('.col-lg-4 .d-flex.flex-column.gap-2');
        productList.innerHTML = '';
        
        products.forEach((product, index) => {
            const productLink = document.createElement('a');
            productLink.setAttribute('href', '#');
            productLink.setAttribute('class', 'text-dark d-flex align-items-center p-2 border rounded hover-pd product-item');
            productLink.setAttribute('data-image', product.image);
            productLink.setAttribute('data-url', product.canonical);
            productLink.setAttribute('data-catalogue', product.product_catalogue_id);
            productLink.setAttribute('data-index', index);
            
            const img = document.createElement('img');
            img.setAttribute('src', product.image);
            img.setAttribute('class', 'rounded');
            img.setAttribute('alt', product.name);
            img.setAttribute('width', '100');
            img.style.height = '52px !important';
            
            const p = document.createElement('p');
            p.setAttribute('class', 'mb-0 ms-3 text-truncate-2 name-sp');
            p.textContent = product.name;
            
            productLink.appendChild(img);
            productLink.appendChild(p);
            productList.appendChild(productLink);
            
            // Add click event for new product
            productLink.addEventListener('click', function(event) {
                event.preventDefault();
                
                // Show current item in carousel
                let index = parseInt(this.getAttribute("data-index"));
                carouselInstance.to(index);
                
                // If clicked on different category product, load that category
                const catalogueId = this.getAttribute("data-catalogue");
                loadProductsByCategory(catalogueId);
            });
        });
    }
    
    
    // Function to load products by category
    function loadProductsByCategory(catalogueId) {
        fetch(`/api/products/by-category?catalogue_id=${catalogueId}`, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success && data.products.length > 0) {
                // Chỉ cập nhật phần carousel (slider)
                updateCarousel(data.products);
            }
        })
        .catch(error => console.error('Error loading products:', error));
    }
    
    // Add click event to products
    productItems.forEach(item => {
        item.addEventListener("click", function(event) {
            event.preventDefault();
            
            // Show current item in carousel
            let index = parseInt(this.getAttribute("data-index"));
            carouselInstance.to(index);
            
            // Load products from the same category
            const catalogueId = this.getAttribute("data-catalogue");
            loadProductsByCategory(catalogueId);
        });
    });
});
</script>


{{-- <script>
    document.addEventListener("DOMContentLoaded", function() {
        let carousel = document.getElementById("carouselSlider");
        let carouselInstance = new bootstrap.Carousel(carousel);
        let productItems = document.querySelectorAll(".product-item");

        productItems.forEach(item => {
            item.addEventListener("click", function(event) {
                event.preventDefault();
                let index = parseInt(this.getAttribute("data-index"));
                
                // Move carousel to the selected slide
                carouselInstance.to(index);
            });
        });
    });
</script> --}}
