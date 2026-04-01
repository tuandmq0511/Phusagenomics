<form action="{{ route('review.index') }}">
    <div class="filter-wrapper">
        <div class="uk-flex uk-flex-middle uk-flex-space-between">
            @include('backend.dashboard.component.perpage')
            <div class="action">
                <div class="uk-flex uk-flex-middle">
                    <div class="form-row mr10">
                        <select name="publish" class="form-control setupSelect2">
                            <option value="">{{ __('content.review.all_status') }}</option>
                            <option value="0" {{ request('publish') === '0' ? 'selected' : '' }}>{{ __('content.review.pending') }}</option>
                            <option value="1" {{ request('publish') === '1' ? 'selected' : '' }}>{{ __('content.review.approved') }}</option>
                            <option value="2" {{ request('publish') === '2' ? 'selected' : '' }}>{{ __('content.review.rejected') }}</option>
                        </select>
                    </div>
                    <div class="form-row mr10">
                        <select name="score" class="form-control setupSelect2">
                            <option value="">{{ __('content.review.all_ratings') }}</option>
                            <option value="5" {{ request('score') === '5' ? 'selected' : '' }}>{{ __('content.review.star', ['count' => 5]) }}</option>
                            <option value="4" {{ request('score') === '4' ? 'selected' : '' }}>{{ __('content.review.star', ['count' => 4]) }}</option>
                            <option value="3" {{ request('score') === '3' ? 'selected' : '' }}>{{ __('content.review.star', ['count' => 3]) }}</option>
                            <option value="2" {{ request('score') === '2' ? 'selected' : '' }}>{{ __('content.review.star', ['count' => 2]) }}</option>
                            <option value="1" {{ request('score') === '1' ? 'selected' : '' }}>{{ __('content.review.star', ['count' => 1]) }}</option>
                        </select>
                    </div>
                    @include('backend.dashboard.component.keyword')
                    <button type="submit" class="btn btn-primary ml10">{{ __('content.review.filter') }}</button>
                </div>
            </div>
        </div>
    </div>
</form>