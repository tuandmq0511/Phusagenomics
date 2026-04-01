{{-- <style>
    .custom-wrokshop {
        border: 1px solid rgb(222, 222, 222);
        border-radius: 10px;
        padding: 30px !important;
        max-width: 1100px;
    }

    .nav-tabs .nav-link {
        color: #111111 !important;
        margin-left: 8px !important;
        border-radius: 5px !important;
        border-color: #00319a !important;
    }

    .nav-tabs .nav-link:focus,
    .nav-tabs .nav-link:hover {
        isolation: isolate;
        border-color: #00319a !important;
    }

    .nav-tabs .nav-item.show .nav-link,
    .nav-tabs .nav-link.active {
        color: #ffffff !important;
        background-color: #00319a !important;
        border-color: #00319a !important;
        border-radius: 5px !important;
    }

    .position-relative {
        position: relative;
    }

    .custom-main-tab {
        /* position: absolute;
        top: 50px;
        z-index: 10000; */
    }
</style>





<style>
    .card {
        border-radius: 12px;
        overflow: hidden;
        transition: transform 0.3s;
        margin-bottom: 20px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    }

    .card:hover {
        transform: translateY(-5px);
    }

    .card-img-top {
        height: 200px;
        object-fit: cover;
    }

    .card-title {
        color: #00319a;
        font-weight: bold;
        font-size: 1.1rem;
    }

    .section-title {
        color: #00319a;
        font-size: 2.3rem;
        font-weight: bold;
        margin-bottom: 1.5rem;
    }

    .subtitle {
        margin-bottom: 2rem;
        color: #555;
    }

    .nav-tabs {

        border-bottom: none !important;
    }

    .nav-tabs .nav-link {
        font-weight: bold;
        color: #555;
        border-radius: 0;
        padding: 12px 25px;
    }

    .nav-tabs .nav-link.active {
        color: #00319a;
        border-bottom: 3px solid #00319a;
    }

    .tab-content {
        padding-top: 30px;
    }
</style>



<div class="container pb-5 pt-1">
    <!-- Header -->
    <div class="text-center mb-4">
        <h1 class="section-title">TIN TỨC WORKSHOP</h1>
    </div>

    <!-- Tabs Navigation -->
    <ul class="nav nav-tabs justify-content-center mb-4" id="eventTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="past-tab" data-bs-toggle="tab" data-bs-target="#past-events"
                type="button" role="tab" aria-controls="past-events" aria-selected="true">Đã diễn ra</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="upcoming-tab" data-bs-toggle="tab" data-bs-target="#upcoming-events"
                type="button" role="tab" aria-controls="upcoming-events" aria-selected="false">Sắp diễn ra</button>
        </li>
    </ul>

    <!-- Tabs Content -->
    <div class="tab-content" id="eventTabsContent">
        <!-- Past Events Tab -->
        <div class="tab-pane fade show active" id="past-events" role="tabpanel" aria-labelledby="past-tab">
            <div class="row">
                @if (isset($widgets['workshop2']->object))
                    @foreach ($widgets['workshop2']->object as $key => $val)
                        @if (count($val->posts))
                            @foreach ($val->posts as $post)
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
                                <div class="col-md-6 col-lg-4">
                                    <div class="card">
                                        <img src="{{ $image }}" class="card-img-top" alt="{{ $name }}">
                                        <div class="card-body text-center">
                                            <h5 class="card-title">{{ $name }}</h5>
                                            <div class="description">{!! $description !!}</div>
                                            <div class="d-flex justify-content-between align-items-center mt-3">
                                                <a href="{{ $canonical }}" class="btn-custom-view">Xem
                                                    thêm</a>
                                                <span class="text-muted">{{ $createdAt }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        @endif
                    @endforeach
                @endif
            </div>
        </div>

        <!-- Upcoming Events Tab -->
        <div class="tab-pane fade" id="upcoming-events" role="tabpanel" aria-labelledby="upcoming-tab">
            <div class="row">
                @if (isset($widgets['workshop1']->object))
                    @foreach ($widgets['workshop1']->object as $key => $val)
                        @if (count($val->posts))
                            @foreach ($val->posts as $post)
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
                                <div class="col-md-6 col-lg-4">
                                    <div class="card">
                                        <img src="{{ $image }}" class="card-img-top" alt="{{ $name }}">
                                        <div class="card-body text-center">
                                            <h5 class="card-title">{{ $name }}</h5>
                                            <div class="description">{!! $description !!}</div>
                                            <div class="d-flex justify-content-between align-items-center mt-3">
                                                <a href="{{ $canonical }}" class="btn-custom-view">Xem
                                                    thêm</a>
                                                <span class="text-muted">{{ $createdAt }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        @endif
                    @endforeach
                @endif
            </div>
        </div>
    </div>
</div>






<script>
    document.addEventListener("DOMContentLoaded", function() {
        let workshopTabs = document.querySelectorAll("#workshopTabs .nav-link");
        workshopTabs.forEach(tab => {
            tab.addEventListener("click", function() {
                workshopTabs.forEach(t => t.classList.remove("active"));
                this.classList.add("active");
            });
        });
    });
</script> --}}



<style>
    /* First custom style block with more specific selectors */
    .custom-workshop {
        /* border: 1px solid rgb(222, 222, 222); */
        border-radius: 10px;
        padding: 10px !important;
        max-width: 1100px;
    }

    /* Make all tab selectors more specific by adding a custom class */
    .workshop-tabs .nav-link {
        color: #111111 !important;
        margin-left: 8px !important;
        border-radius: 5px !important;
        border-color: #00319a !important;
    }

    .workshop-tabs .nav-link:focus,
    .workshop-tabs .nav-link:hover {
        isolation: isolate;
        border-color: #00319a !important;
    }

    .workshop-tabs .nav-item.show .nav-link,
    .workshop-tabs .nav-link.active {
        color: #ffffff !important;
        background-color: #00319a !important;
        border-color: #00319a !important;
        border-radius: 5px !important;
    }

    .position-relative {
        position: relative;
    }

    .custom-main-tab {
        /* position: absolute;
    top: 50px;
    z-index: 10000; */
    }

    /* Second style block with more specific selectors */
    .workshop-card {
        border-radius: 12px;
        overflow: hidden;
        transition: transform 0.3s;
        margin-bottom: 20px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    }

    .workshop-card:hover {
        transform: translateY(-5px);
    }

    .workshop-card .card-img-top {
        height: 200px;
        object-fit: cover;
    }

    .workshop-card .card-title {
        color: #00319a;
        font-weight: bold;
        font-size: 1.1rem;
    }

    .workshop-section-title {
        color: #00319a;
        font-size: 2.3rem;
        font-weight: bold;
        margin-bottom: 1.5rem;
    }

    .workshop-subtitle {
        margin-bottom: 2rem;
        color: #555;
    }

    /* Make workshop tabs more specific */
    .workshop-tabs {
        border-bottom: none !important;
    }

    .workshop-tabs .nav-link {
        font-weight: bold;
        color: #555;
        border-radius: 0;
        padding: 12px 25px;
    }

    .workshop-tabs .nav-link.active {
        color: #00319a;
        border-bottom: 3px solid #00319a;
    }

    .workshop-tab-content {
        padding-top: 30px;
    }

    .btn-custom-view {
        display: block;
    }
</style>


<div class="container pb-5 pt-1 custom-workshop mt-5">
    <!-- Header -->
    {{-- <div class="text-center mb-4">
        <h1 class="workshop-section-title">TIN TỨC WORKSHOP</h1>
    </div> --}}

    <h2 class="heading-2 my-4">
        <span style="color: #00319a">tIN TỨC WORKSHOP</span>
    </h2>

    <!-- Tabs Navigation -->
    <ul class="nav nav-tabs workshop-tabs justify-content-center mb-4 pb-1" id="eventTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="past-tab" data-bs-toggle="tab" data-bs-target="#past-events"
                type="button" role="tab" aria-controls="past-events" aria-selected="true">Đã diễn ra</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="upcoming-tab" data-bs-toggle="tab" data-bs-target="#upcoming-events"
                type="button" role="tab" aria-controls="upcoming-events" aria-selected="false">Sắp diễn ra</button>
        </li>
    </ul>

    <!-- Tabs Content -->
    <div class="tab-content workshop-tab-content mt-2" style="border: none" id="eventTabsContent">
        <!-- Past Events Tab -->
        <div class="tab-pane fade show active" id="past-events" role="tabpanel" aria-labelledby="past-tab">
            <div class="row">
                @if (isset($widgets['workshop2']->object))
                    @foreach ($widgets['workshop2']->object as $key => $val)
                        @if (count($val->posts))
                            @foreach ($val->posts as $post)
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
                                <div class="col-md-6 col-lg-4">
                                    <div class="card workshop-card">
                                        <img src="{{ $image }}" class="card-img-top" alt="{{ $name }}">
                                        <div class="card-body text-center">
                                            <h5 class="card-title">{{ $name }}</h5>
                                            <div class="description">{!! $description !!}</div>
                                            <div class="d-flex justify-content-between align-items-center mt-3">
                                                <a href="{{ $canonical }}"
                                                    class="btn-custom-view btn-custom-view">Xem
                                                    thêm</a>
                                                <span class="text-muted">{{ $createdAt }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        @endif
                    @endforeach
                @endif
            </div>
        </div>

        <!-- Upcoming Events Tab -->
        <div class="tab-pane fade" id="upcoming-events" role="tabpanel" aria-labelledby="upcoming-tab">
            <div class="row">
                @if (isset($widgets['workshop1']->object))
                    @foreach ($widgets['workshop1']->object as $key => $val)
                        @if (count($val->posts))
                            @foreach ($val->posts as $post)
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
                                <div class="col-md-6 col-lg-4">
                                    <div class="card workshop-card">
                                        <img src="{{ $image }}" class="card-img-top" alt="{{ $name }}">
                                        <div class="card-body text-center">
                                            <h5 class="card-title">{{ $name }}</h5>
                                            <div class="description">{!! $description !!}</div>
                                            <div class="d-flex justify-content-between align-items-center mt-3">
                                                <a href="{{ $canonical }}" class="btn-custom-view">Xem
                                                    thêm</a>
                                                <span class="text-muted">{{ $createdAt }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        @endif
                    @endforeach
                @endif
            </div>
        </div>
    </div>
</div>


<script>
    document.addEventListener("DOMContentLoaded", function() {
        let workshopTabs = document.querySelectorAll(".workshop-tabs .nav-link");
        workshopTabs.forEach(tab => {
            tab.addEventListener("click", function() {
                workshopTabs.forEach(t => t.classList.remove("active"));
                this.classList.add("active");
            });
        });
    });
</script>
