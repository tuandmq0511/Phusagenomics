<table class="table table-striped table-bordered">
    <thead>
    <tr>
        <th>
            <input type="checkbox" value="" id="checkAll" class="input-checkbox">
        </th>
        <th>{{ __('content.review.full_name') }}</th>
        <th>{{ __('content.review.phone') }}</th>
        <th>Email</th>
        <th style="width: 300px;">{{ __('content.review.content') }}</th>
        <th>Rate</th>
        <th>{{ __('content.review.status') }}</th>
        <th>{{ __('content.review.target') }}</th>
        <th class="text-center">{{ __('content.review.actions') }}</th>
    </tr>
    </thead>
    <tbody>
        @if(isset($reviews) && is_object($reviews))
            @foreach($reviews as $review)
            @php
                $reviewableLink = '';
                if ($review->reviewable) {
                    $language = $review->reviewable->languages->first();
                    if ($language) {
                        $reviewableLink = $language->pivot->canonical;
                    }
                }
            @endphp
            <tr >
                <td>
                    <input type="checkbox" value="{{ $review->id }}" class="input-checkbox checkBoxItem">
                </td>
                <td>
                    {{ $review->fullname }}
                </td>
                <td>
                    {{ $review->phone }}
                </td>
                <td>
                    {{ $review->email }}
                </td>
                <td>
                    {{ $review->description }}
                </td>
                <td class="text-center">
                    <div class="text-navy">{{ $review->score }}</div>
                </td>
                <td class="text-center">
                    @if($review->publish == 1)
                        <span class="label label-success">{{ __('content.review.approved') }}</span>
                    @elseif($review->publish == 2)
                        <span class="label label-danger">{{ __('content.review.rejected') }}</span>
                    @else
                        <span class="label label-warning">{{ __('content.review.pending') }}</span>
                    @endif
                </td>
                <td>
                    <a href="{{ write_url($reviewableLink) }}" target="_blank">{{ __('content.review.view_target') }}</a>
                </td>
                <td class="text-center"> 
                    <div class="btn-group">
                        @if($review->publish != 1)
                            <a href="{{ route('review.approve', $review->id) }}" class="btn btn-success btn-sm" title="{{ __('content.review.approve') }}">
                                <i class="fa fa-check"></i>
                            </a>
                        @endif
                        @if($review->publish != 2)
                            <a href="{{ route('review.reject', $review->id) }}" class="btn btn-warning btn-sm" title="{{ __('content.review.reject') }}">
                                <i class="fa fa-ban"></i>
                            </a>
                        @endif
                        <a href="{{ route('review.delete', $review->id) }}" class="btn btn-danger btn-sm" title="{{ __('content.review.delete') }}">
                            <i class="fa fa-trash"></i>
                        </a>
                    </div>
                </td>
            </tr>
            @endforeach
        @endif
    </tbody>
</table>
{{  $reviews->links('pagination::bootstrap-4') }}
