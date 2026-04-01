@include('backend.dashboard.component.breadcrumb', ['title' => $config['seo']['create']['title']])
@include('backend.dashboard.component.formError')
@php
    $url = ($config['method'] == 'create')
        ? route('slide.store')
        : route('slide.update', ['id' => $slide->id, 'languageId' => ($config['language'] ?? null)]);
@endphp

@if(($config['method'] ?? '') === 'edit' && isset($slide) && isset($languages) && is_iterable($languages))
    @php
        $currentLangId = (int) ($config['language'] ?? 0);
        $currentLang = $languages->firstWhere('id', $currentLangId);
        $currentLabel = $currentLang?->canonical ? strtoupper((string) $currentLang->canonical) : '#';
    @endphp
    <div class="alert alert-info" style="margin: 15px 0;">
        <div class="uk-flex uk-flex-middle uk-flex-space-between">
            <div>
                <strong>Ngôn ngữ:</strong>
                <span>{{ $currentLabel }}</span>
                <span class="text-muted" style="margin-left: 8px;">(Đang sửa nội dung Slide theo ngôn ngữ này)</span>
            </div>
            <div class="uk-flex uk-flex-middle" style="gap: 8px; flex-wrap: wrap;">
                @foreach($languages as $lang)
                    <a
                        href="{{ route('slide.edit', ['id' => $slide->id, 'languageId' => $lang->id]) }}"
                        class="btn btn-sm {{ ((int)$lang->id === $currentLangId) ? 'btn-primary' : 'btn-white' }}"
                        style="display: inline-flex; align-items: center; gap: 6px;"
                        title="{{ $lang->name ?? ($lang->canonical ?? '') }}"
                    >
                        @if(!empty($lang->image))
                            <img src="{{ image($lang->image) }}" alt="" style="width: 18px; height: 12px; object-fit: cover; border-radius: 2px;">
                        @endif
                        <span>{{ strtoupper((string) ($lang->canonical ?? '')) }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
@endif
<form action="{{ $url }}" method="post" class="box">
    @csrf
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row">
            <div class="col-lg-9">
                @include('backend.slide.component.list')
            </div>
            <div class="col-lg-3">
                @include('backend.slide.component.aside')
            </div>
        </div>
        <script>
            window.slideI18n = @json(trans('content.configuration.slide'));
        </script>
        
        <div class="text-right mb15">
            <button class="btn btn-primary" type="submit" name="send" value="send">{{ __('content.configuration.save') }}</button>
        </div>
    </div>
</form>
