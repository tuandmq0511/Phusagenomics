<style>
    .card-text-3 {
        display: -webkit-box !important;
        -webkit-line-clamp: 5 !important; /* Số dòng tối đa */
        -webkit-box-orient: vertical !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
    }

    .card-title-3 {
         display: -webkit-box !important;
        -webkit-line-clamp: 3 !important; /* Số dòng tối đa */
        -webkit-box-orient: vertical !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
    }

    .btn-default.btn-outline {
        width: 160px; /* Chiều rộng */
        height: 55px; /* Chiều cao */
        display: flex; /* Để căn giữa nội dung */
        align-items: center; /* Căn giữa theo chiều dọc */
        justify-content: center; /* Căn giữa theo chiều ngang */
        font-size: 14px; /* Kích thước chữ (có thể điều chỉnh) */
        text-align: center; /* Căn giữa chữ */
    }
</style>

<div class="container-wrap clearfix mt-4">
    <h2 class="heading-2 section-title">
        <span style="color: #00319a">{{ __('messages.post.news') }}</span>
    </h2>

    <div class="block-content block-content-information blcard-area">
        <div class="nav nav-tabs d-flex" role="tablist">
            <a class="nav-item nav-link active show" data-toggle="tab" href="#tin-tuc-moi" role="tab"
                aria-selected="true">{{ __('messages.post.new_news') }}</a>
            <a class="nav-item nav-link" data-toggle="tab" href="#hoat-dong-cong-dong" role="tab"
                aria-selected="false">{{ __('messages.post.community_activities') }}</a>
        </div>

        <div class="field field-field-b-mb-block field-label-hidden field-items">
            <div class="tab-content">
                <!-- News Tab -->
                <div class="tab-pane fade active show" role="tabpanel" aria-labelledby="tab" id="tin-tuc-moi">
                    <div class="field-item blcard-default-wrap">
                        <div class="views-element-container block block-views block-views-blocknews-block-1"
                            id="block-views-block-news-block-1">
                            <div class="container-wrap clearfix">
                                <div class="block-content">
                                    <div>
                                        <div
                                            class="js-view-dom-id-c2a52d486c13acfbb000b941f71ae0b36ed5e6310c7c53a167f5b6e12b254b80">
                                            <div class="row row-gap-30">
                                                @if (isset($widgets['tin-tuc-moi']->object))
                                                    @foreach ($widgets['tin-tuc-moi']->object as $key => $val)
                                                        @if (count($val->posts))
                                                            @php $first = true; @endphp
                                                            @foreach ($val->posts as $post)
                                                                @php
                                                                    $name = $post->languages->first()->pivot->name;
                                                                    $canonical = write_url(
                                                                        $post->languages->first()->pivot->canonical,
                                                                    );
                                                                    $createdAt = convertDateTime(
                                                                        $post->created_at,
                                                                        'd/m/Y',
                                                                    );
                                                                    $description = cutnchar(
                                                                        strip_tags(
                                                                            $post->languages->first()->pivot
                                                                                ->description,
                                                                        ),
                                                                        100,
                                                                    );
                                                                    $image = $post->image;
                                                                @endphp

                                                                @if ($first)
                                                                    <div class="col-12 item-inner item-first">
                                                                        <div class="card blcard-default">
                                                                            <div class="row">
                                                                                <div class="col-12 col-lg-6 info-wrap">
                                                                                    <div class="card-info">
                                                                                        <h2
                                                                                            class="heading-h2 card-title card-title-3">
                                                                                            <a
                                                                                                href="{{ $canonical }}">
                                                                                                {{ $name }}
                                                                                            </a>
                                                                                        </h2>
                                                                                        <p class="card-text card-text-3">
                                                                                            {!! $description !!}
                                                                                        </p>
                                                                                        <a href="{{ $canonical }}"
                                                                                            class="btn-default btn-outline">{{ __('messages.post.read_more') }}</a>
                                                                                    </div>
                                                                                </div>
                                                                                <div class="col-12 col-lg-6 info-image">
                                                                                    <div style="background-image:url({{ $image }});"
                                                                                        class="card-image__inner"></div>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                    @php $first = false; @endphp
                                                                @else
                                                                    <div
                                                                        class="col-12 col-md-6 col-lg-6 item-inner item-second">
                                                                        <div class="card blcard-default">
                                                                            <div class="row">
                                                                                <div class="col-12 info-wrap">
                                                                                    <div class="card-info">
                                                                                        <h2
                                                                                            class="heading-h2 card-title card-title-3">
                                                                                            <a
                                                                                                href="{{ $canonical }}">
                                                                                                {{ $name }}
                                                                                            </a>
                                                                                        </h2>
                                                                                        <p class="card-text card-text-3">
                                                                                            {!! $description !!}
                                                                                        </p>
                                                                                        <a href="{{ $canonical }}"
                                                                                            class="btn-default btn-outline">{{ __('messages.post.read_more') }}</a>
                                                                                    </div>
                                                                                </div>
                                                                                <div class="col-12 d-none info-image">
                                                                                    <div style="background-image:url({{ $image }});"
                                                                                        class="card-image__inner"></div>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                @endif
                                                            @endforeach
                                                        @endif
                                                    @endforeach
                                                @endif
                                            </div>
                                            <footer>
                                                <div class="text-center footer-block-button">
                                                    <a href="/tin-tuc-moi.html" class="btn-default btn-non-outline">{{ __('messages.post.view_all') }}</a>
                                                </div>
                                            </footer>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Community Activities Tab -->
                <div class="tab-pane fade" role="tabpanel" aria-labelledby="tab" id="hoat-dong-cong-dong">
                    <div class="field-item blcard-default-wrap">
                        <div class="views-element-container block block-views block-views-blockcommunity-activities-block-1"
                            id="block-views-block-community-activities-block-1">
                            <div class="container-wrap clearfix">
                                <div class="block-content">
                                    <div>
                                        <div
                                            class="js-view-dom-id-e3705b3b8db3e9561e216feaa9329627dd23b030cf1b2496b2b387e9d433e6a9">
                                            <div class="row row-gap-30">
                                                @if (isset($widgets['hd-cong-dong']->object))
                                                    @foreach ($widgets['hd-cong-dong']->object as $key => $val)
                                                        @if (count($val->posts))
                                                            @php $first = true; @endphp
                                                            @foreach ($val->posts as $post)
                                                                @php
                                                                    $name = $post->languages->first()->pivot->name;
                                                                    $canonical = write_url(
                                                                        $post->languages->first()->pivot->canonical,
                                                                    );
                                                                    $createdAt = convertDateTime(
                                                                        $post->created_at,
                                                                        'd/m/Y',
                                                                    );
                                                                    $description = cutnchar(
                                                                        strip_tags(
                                                                            $post->languages->first()->pivot
                                                                                ->description,
                                                                        ),
                                                                        100,
                                                                    );
                                                                    $image = $post->image;
                                                                @endphp

                                                                @if ($first)
                                                                    <div class="col-12 item-inner item-first">
                                                                        <div class="card blcard-default">
                                                                            <div class="row">
                                                                                <div class="col-12 col-lg-6 info-wrap">
                                                                                    <div class="card-info">
                                                                                        <h2
                                                                                            class="heading-h2 card-title card-title-3">
                                                                                            <a
                                                                                                href="{{ $canonical }}">
                                                                                                {{ $name }}
                                                                                            </a>
                                                                                        </h2>
                                                                                        <p class="card-text card-text-3">
                                                                                            {!! $description !!}
                                                                                        </p>
                                                                                        <a href="{{ $canonical }}"
                                                                                            class="btn-default btn-outline">{{ __('messages.post.read_more') }}</a>
                                                                                    </div>
                                                                                </div>
                                                                                <div class="col-12 col-lg-6 info-image">
                                                                                    <div style="background-image:url({{ $image }});"
                                                                                        class="card-image__inner"></div>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                    @php $first = false; @endphp
                                                                @else
                                                                    <div
                                                                        class="col-12 col-md-6 col-lg-6 item-inner item-second">
                                                                        <div class="card blcard-default">
                                                                            <div class="row">
                                                                                <div class="col-12 info-wrap">
                                                                                    <div class="card-info">
                                                                                        <h2
                                                                                            class="heading-h2 card-title card-title-3">
                                                                                            <a
                                                                                                href="{{ $canonical }}">
                                                                                                {{ $name }}
                                                                                            </a>
                                                                                        </h2>
                                                                                        <p class="card-text card-text-3">
                                                                                            {!! $description !!}
                                                                                        </p>
                                                                                        <a href="{{ $canonical }}"
                                                                                            class="btn-default btn-outline">{{ __('messages.post.read_more') }}</a>
                                                                                    </div>
                                                                                </div>
                                                                                <div class="col-12 d-none info-image">
                                                                                    <div style="background-image:url({{ $image }});"
                                                                                        class="card-image__inner"></div>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                @endif
                                                            @endforeach
                                                        @endif
                                                    @endforeach
                                                @endif
                                            </div>
                                            <footer>
                                                <div class="text-center footer-block-button">
                                                    <a href="/hoat-dong-cong-dong.html" class="btn-default btn-non-outline">{{ __('messages.post.view_all') }}</a>
                                                </div>
                                            </footer>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Wait for DOM to fully load
    document.addEventListener('DOMContentLoaded', function() {
        const tabContainer = document.querySelector('.block-content-information');

        if (tabContainer) {
            const tabLinks = tabContainer.querySelectorAll('.nav-item.nav-link');

            tabLinks.forEach(function(tabLink) {
                tabLink.addEventListener('click', function(event) {
                    event.preventDefault();

                    const targetId = this.getAttribute('href').substring(1);

                    const tabContentContainer = tabContainer.querySelector(
                        '.field-field-b-mb-block .tab-content');

                    if (tabContentContainer) {
                        const tabPanes = tabContentContainer.querySelectorAll('.tab-pane');

                        tabLinks.forEach(function(link) {
                            link.classList.remove('active', 'show');
                        });

                        tabPanes.forEach(function(pane) {
                            pane.classList.remove('active', 'show');
                        });

                        this.classList.add('active', 'show');

                        const targetPane = tabContentContainer.querySelector(`#${targetId}`);

                        if (targetPane) {
                            targetPane.classList.add('active', 'show');
                        }
                    }
                });
            });
        }
    });
</script>

<!-- Additional CSS to ensure all cards have the same height -->
<style>
    .row.row-gap-30 {
        display: flex;
        flex-wrap: wrap;
    }

    .card.blcard-default {
        display: flex;
        flex-direction: column;
        height: 100%;
    }

    .col-12.col-md-6.col-lg-6 {
        display: flex;
        flex: 1;
    }

    .item-inner {
        display: flex;
        flex-direction: column;
        flex: 1;
    }

    .card-info {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        height: 100%;
    }
</style>
