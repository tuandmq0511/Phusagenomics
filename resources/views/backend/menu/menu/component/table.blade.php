<table class="table table-striped table-bordered">
    <thead>
    <tr>
        <th>
            <input type="checkbox" value="" id="checkAll" class="input-checkbox">
        </th>
        <th>{{ __('content.configuration.menu.menu_name') }}</th>
        <th>{{ __('content.configuration.menu.keyword') }}</th>
        @include('backend.dashboard.component.languageTh')
        <th class="text-center">{{ __('content.configuration.menu.status') }}</th>
        <th class="text-center">{{ __('content.configuration.menu.actions') }}</th>
    </tr>
    </thead>
    <tbody>
        @if(isset($menuCatalogues) && is_object($menuCatalogues))
            @foreach($menuCatalogues as $menuCatalogue)
            <tr >
                <td>
                    <input type="checkbox" value="{{ $menuCatalogue->id }}" class="input-checkbox checkBoxItem">
                </td>
                <td>
                    {{ $menuCatalogue->name }}
                </td>
                <td>
                    {{ $menuCatalogue->keyword }}
                </td>
                @foreach($languages as $language)
                    @if(session('app_locale') === $language->canonical) 
                        @continue
                    @endif
                    @php
                        $translated = \App\Models\Menu::where('menu_catalogue_id', $menuCatalogue->id)
                            ->whereHas('languages', function($query) use ($language) {
                                $query->where('language_id', $language->id);
                            })
                            ->exists();
                    @endphp
                    <td class="text-center">
                        <a class="{{ $translated ? '' : 'text-danger' }}"
                           href="{{ route('menu.translate', ['languageId' => $language->id, 'id' => $menuCatalogue->id]) }}">
                           {{ $translated ? __('messages.translated_status_done')  : __('messages.translated_status_pending') }}
                        </a>
                    </td>
                @endforeach
               
                <td class="text-center js-switch-{{ $menuCatalogue->id }}"> 
                    <input type="checkbox" value="{{ $menuCatalogue->publish }}" class="js-switch status " data-field="publish" data-model="{{ $config['model'] }}" {{ ($menuCatalogue->publish == 2) ? 'checked' : '' }} data-modelId="{{ $menuCatalogue->id }}" />
                </td>
                <td class="text-center"> 
                    <a href="{{ route('menu.edit', $menuCatalogue->id) }}" class="btn btn-success"><i class="fa fa-edit"></i></a>
                    
                    @if($menuCatalogue->keyword == 'main-menu' ||  
                    $menuCatalogue->keyword == 'footer-menu') 

                    @else
                        <a href="{{ route('menu.delete', $menuCatalogue->id) }}" class="btn btn-danger"><i class="fa fa-trash"></i></a>
                    @endif
                </td>
            </tr>
            @endforeach
        @endif
    </tbody>
</table>
