<table class="table table-striped table-bordered">
    <thead>
    <tr>
        <th width="50">
            <input type="checkbox" value="" id="checkAll" class="input-checkbox">
        </th>
        <th width="200">{{ __('messages.userCatalogue.index.col_group_name') }}</th>
        <th class="text-center" width="120">{{ __('messages.userCatalogue.index.col_member_count') }}</th>
        <th class="text-center" width="100">{{ __('messages.userCatalogue.index.col_permission_count') }}</th>
        <th>{{ __('messages.userCatalogue.index.col_main_permissions') }}</th>
        <th class="text-center" width="100">{{ __('messages.userCatalogue.index.col_status') }}</th>
        <th class="text-center" width="250">{{ __('messages.userCatalogue.index.col_action') }}</th>
    </tr>
    </thead>
    <tbody>
        @if(isset($userCatalogues) && is_object($userCatalogues))
            @foreach($userCatalogues as $userCatalogue)
            <tr>
                <td>
                    <input type="checkbox" value="{{ $userCatalogue->id }}" class="input-checkbox checkBoxItem">
                </td>
                <td>
                    <strong>{{ $userCatalogue->name }}</strong>
                    @if($userCatalogue->description)
                        <br><small class="text-muted">{{ $userCatalogue->description }}</small>
                    @endif
                </td>
                <td class="text-center">
                    <span class="label label-info">{{ $userCatalogue->users_count }} {{ __('messages.userCatalogue.index.unit_people') }}</span>
                </td>
                <td class="text-center">
                    @php
                        $permCount = $userCatalogue->permissions ? $userCatalogue->permissions->count() : 0;
                    @endphp
                    @if($permCount > 0)
                        <span class="label label-success" style="font-size: 13px;">{{ $permCount }} {{ __('messages.userCatalogue.index.unit_permissions') }}</span>
                    @else
                        <span class="label label-danger" style="font-size: 13px;">{{ __('messages.userCatalogue.index.none') }}</span>
                    @endif
                </td>
                <td>
                    @if($userCatalogue->permissions && $userCatalogue->permissions->count() > 0)
                        @php
                            $displayPerms = $userCatalogue->permissions->take(8);
                            $remaining = $userCatalogue->permissions->count() - 8;
                        @endphp
                        <div style="max-height: 100px; overflow-y: auto;">
                            @foreach($displayPerms as $perm)
                                <span class="label label-primary" style="margin: 2px; display: inline-block; font-size: 11px;">
                                    {{ $perm->name }}
                                </span>
                            @endforeach
                            @if($remaining > 0)
                                <span class="label label-warning" style="margin: 2px; display: inline-block; font-size: 11px;">
                                    {{ __('messages.userCatalogue.index.and_more_permissions', ['count' => $remaining]) }}
                                </span>
                            @endif
                        </div>
                    @else
                        <span class="text-danger">
                            <i class="fa fa-exclamation-triangle"></i> {{ __('messages.userCatalogue.index.not_assigned') }}
                        </span>
                    @endif
                </td>
                <td class="text-center js-switch-{{ $userCatalogue->id }}"> 
                    <input type="checkbox" value="{{ $userCatalogue->publish }}" class="js-switch status " data-field="publish" data-model="{{ $config['model'] }}" {{ ($userCatalogue->publish == 2) ? 'checked' : '' }} data-modelId="{{ $userCatalogue->id }}" />
                </td>
                <td class="text-center"> 
                    @if($userCatalogue->publish == 2)
                        <a href="{{ route('user.catalogue.edit', $userCatalogue->id) }}" class="btn btn-success btn-sm"><i class="fa fa-edit"></i></a>
                        <a href="{{ route('user.catalogue.delete', $userCatalogue->id) }}" class="btn btn-danger btn-sm"><i class="fa fa-trash"></i></a>
                        <a href="{{ route('user.catalogue.permission', $userCatalogue->id) }}" class="btn btn-warning btn-sm"><i class="fa fa-key"></i> {{ __('messages.userCatalogue.index.button_permission') }}</a>
                    @endif
                </td>
            </tr>
            @endforeach
        @endif
    </tbody>
</table>
{{  $userCatalogues->links('pagination::bootstrap-4') }}
