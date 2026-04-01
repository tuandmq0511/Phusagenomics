<table class="table table-striped table-bordered">
    <thead>
    <tr>
        <th>
            <input type="checkbox" value="" id="checkAll" class="input-checkbox">
        </th>
        <th>{{ __('content.configuration.slide.group_name') }}</th>
        <th>{{ __('content.configuration.slide.keyword') }}</th>
        <th>{{ __('content.configuration.slide.media_list') }}</th>
        @include('backend.dashboard.component.languageTh')
        <th class="text-center">{{ __('content.configuration.slide.status') }}</th>
        <th class="text-center">{{ __('content.configuration.slide.actions') }}</th>
    </tr>
    </thead>
    <tbody>
        @if(isset($slides) && is_object($slides))
            @foreach($slides as $slide)
            @php
                $langId = $config['language'];
                $fallbackId = $config['fallback_language_id'] ?? 1;
                $allItems = is_array($slide->item) ? $slide->item : [];
                $displayItems = $allItems[$langId] ?? null;
                if (empty($displayItems) || !is_array($displayItems)) {
                    $displayItems = $allItems[$fallbackId] ?? null;
                }
                if (empty($displayItems) || !is_array($displayItems)) {
                    foreach ($allItems as $langItems) {
                        if (is_array($langItems) && count($langItems)) {
                            $displayItems = $langItems;
                            break;
                        }
                    }
                }
                $displayItems = is_array($displayItems) ? $displayItems : [];
            @endphp
            <tr >
                <td>
                    <input type="checkbox" value="{{ $slide->id }}" class="input-checkbox checkBoxItem">
                </td>
                <td>
                    {{ $slide->name }}
                </td>
                <td>
                    {{ $slide->keyword }}
                </td>
                <td>
                    <div class="sortui ui-sortable table-slide clearfix">
                        @if(count($displayItems))
                            @foreach($displayItems as $item)
                        <li class="ui-state-default">
                            @if(isset($item['type']) && $item['type'] == 'video')
                                <span class="video img-cover">
                                    @if(!empty($item['poster']))
                                        <img src="{{ image($item['poster']) }}" alt="Video thumbnail">
                                    @else
                                        <div class="video-placeholder">
                                            <i class="fa fa-play-circle"></i>
                                        </div>
                                    @endif
                                    <span class="media-badge video">VIDEO</span>
                                </span>
                            @else
                                <span class="image img-cover">
                                    <img src="{{ image($item['image'] ?? $item['media']) }}" alt="">
                                    <span class="media-badge">IMG</span>
                                </span>
                            @endif
                            <div class="hidden">
                                <input type="text" name="slide[id][]" value="{{ $slide->id }}">
                                <input type="text" name="slide[name][]" value="{{ $item['name'] ?? '' }}">
                                <input type="text" name="slide[image][]" value="{{ $item['image'] ?? $item['media'] ?? '' }}">
                                <input type="text" name="slide[alt][]" value="{{ $item['alt'] ?? '' }}">
                                <input type="text" name="slide[description][]" value="{{ $item['description'] ?? '' }}">
                                <input type="text" name="slide[canonical][]" value="{{ $item['canonical'] ?? '' }}">
                                <input type="text" name="slide[window][]" value="{{ $item['window'] ?? '' }}">
                            </div>
                        </li>
                            @endforeach
                        @else
                            <li class="text-muted">{{ __('content.configuration.slide.no_media') }}</li>
                        @endif
                    </div>
                </td>
                @foreach($languages as $language)
                    @if(session('app_locale') === $language->canonical)
                        @continue
                    @endif
                    @php
                        $translated = isset($slide->item[$language->id]) && is_array($slide->item[$language->id]) && count($slide->item[$language->id]) > 0;
                        $editUrl = route('slide.edit', ['id' => $slide->id, 'languageId' => $language->id]);
                    @endphp
                    <td class="text-center">
                        <a class="{{ $translated ? '' : 'text-danger' }}" href="{{ $editUrl }}">
                            {{ $translated ? __('messages.translated_status_done') : __('messages.translated_status_pending') }}
                        </a>
                    </td>
                @endforeach
                
                <td class="text-center js-switch-{{ $slide->id }}"> 
                    <input type="checkbox" value="{{ $slide->publish }}" class="js-switch status " data-field="publish" data-model="{{ $config['model'] }}" {{ ($slide->publish == 2) ? 'checked' : '' }} data-modelId="{{ $slide->id }}" />
                </td>
                <td class="text-center"> 
                    <a href="{{ route('slide.edit', $slide->id) }}" class="btn btn-success"><i class="fa fa-edit"></i></a>
                    <a href="{{ route('slide.delete', $slide->id) }}" class="btn btn-danger"><i class="fa fa-trash"></i></a>
                </td>
            </tr>
            @endforeach
        @endif
    </tbody>
</table>
{{  $slides->links('pagination::bootstrap-4') }}
