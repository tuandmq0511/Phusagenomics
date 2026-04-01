@if ($model->hasPages())
    <ul class="pagination">
        {{-- First Page Link (<<) --}}
        @php
            $firstPageUrl = ($model->currentPage() > 1) ? str_replace('?page=', '/trang-', $model->url(1)).config('apps.general.suffix') : null;
            $firstPageUrl = ($firstPageUrl && strpos($firstPageUrl, '/trang-1') !== false) ? str_replace('/trang-1', '', $firstPageUrl) : $firstPageUrl;
        @endphp
        @if ($firstPageUrl)
            <li class="page-item"><a class="page-link" href="{{ $firstPageUrl }}">&laquo;</a></li>
        @else
            <li class="page-item disabled"><span class="page-link">&laquo;</span></li>
        @endif

        {{-- Previous Page Link (<) --}}
        @php
            $prevPageUrl = ($model->currentPage() > 1) ? str_replace('?page=', '/trang-', $model->previousPageUrl()).config('apps.general.suffix') : null;
        @endphp
        @if ($prevPageUrl)
            <li class="page-item"><a class="page-link" href="{{ $prevPageUrl }}">&lt;</a></li>
        @else
            <li class="page-item disabled"><span class="page-link">&lt;</span></li>
        @endif

        {{-- Pagination Links --}}
        @foreach ($model->getUrlRange(max(1, $model->currentPage() - 2), min($model->lastPage(), $model->currentPage() + 2)) as $page => $url)
            @php
                $paginationUrl = str_replace('?page=', '/trang-', $url).config('apps.general.suffix');
                $paginationUrl = ($page == 1) ? str_replace('/trang-'.$page, '', $paginationUrl) : $paginationUrl;
            @endphp
            <li class="page-item {{ ($page == $model->currentPage()) ? 'active' : '' }}"><a class="page-link" href="{{ $paginationUrl }}">{{ $page }}</a></li>
        @endforeach

        {{-- Next Page Link (>) --}}
        @php
            $nextPageUrl = ($model->hasMorePages()) ? str_replace('?page=', '/trang-', $model->nextPageUrl()).config('apps.general.suffix') : null;
        @endphp
        @if ($nextPageUrl)
            <li class="page-item"><a class="page-link" href="{{ $nextPageUrl }}">&gt;</a></li>
        @else
            <li class="page-item disabled"><span class="page-link">&gt;</span></li>
        @endif

        {{-- Last Page Link (>>) --}}
        @php
            $lastPageUrl = ($model->currentPage() < $model->lastPage()) ? str_replace('?page=', '/trang-', $model->url($model->lastPage())).config('apps.general.suffix') : null;
        @endphp
        @if ($lastPageUrl)
            <li class="page-item"><a class="page-link" href="{{ $lastPageUrl }}">&raquo;</a></li>
        @else
            <li class="page-item disabled"><span class="page-link">&raquo;</span></li>
        @endif
    </ul>
@endif
