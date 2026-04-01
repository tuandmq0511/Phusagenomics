<div class="uk-search uk-flex uk-flex-middle mr10">
    <div class="input-group">
        <input 
            type="text" 
            name="keyword" 
            value="{{ request('keyword') ?: old('keyword') }}" 
            placeholder="{{ __('messages.searchInput') }}" class="form-control keyword-input"
        >
       <span class="input-group-btn">
           <button type="submit" name="search" value="search" class="btn btn-primary mb0 btn-sm search-btn">{{ __('messages.search') }}
            </button>
       </span>
    </div>
</div>