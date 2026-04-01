<form action="{{ route('chatbot.knowledge.index') }}">
    <div class="filter-wrapper">
        <div class="uk-flex uk-flex-middle uk-flex-space-between">
            @include('backend.dashboard.component.perpage')
            <div class="action">
                <div class="uk-flex uk-flex-middle">
                    <div class="form-row mr10">
                        <select name="category" class="form-control setupSelect2">
                            <option value="">Tất cả danh mục</option>
                            @foreach($categories as $category)
                                <option value="{{ $category }}" {{ request('category') == $category ? 'selected' : '' }}>
                                    {{ $category }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-row mr10">
                        <select name="language" class="form-control setupSelect2">
                            <option value="">Tất cả ngôn ngữ</option>
                            <option value="vn" {{ request('language') === 'vn' ? 'selected' : '' }}>Tiếng Việt</option>
                            <option value="en" {{ request('language') === 'en' ? 'selected' : '' }}>English</option>
                            <option value="cn" {{ request('language') === 'cn' ? 'selected' : '' }}>中文</option>
                        </select>
                    </div>
                    <div class="form-row mr10">
                        <select name="publish" class="form-control setupSelect2">
                            <option value="">Tất cả trạng thái</option>
                            <option value="1" {{ request('publish') === '1' ? 'selected' : '' }}>Đã kích hoạt</option>
                            <option value="0" {{ request('publish') === '0' ? 'selected' : '' }}>Tạm dừng</option>
                        </select>
                    </div>
                    @include('backend.dashboard.component.keyword')
                    <button type="submit" class="btn btn-primary ml10">Lọc</button>
                </div>
            </div>
        </div>
    </div>
</form>

