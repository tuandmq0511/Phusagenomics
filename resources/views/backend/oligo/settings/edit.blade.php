@extends('backend.dashboard.layout')

@section('content')
<style>
.btn-sm {
    padding: 5px 10px;
    font-size: 12px;
    border-radius: 3px;
}

.remove-row, .remove-mod-row {
    min-width: 30px;
    height: 30px;
    line-height: 1;
    font-weight: bold;
    font-size: 16px;
}

.form-row {
    margin-bottom: 10px;
}

#add-item, #add-mod5, #add-mod3, #add-fee {
    margin-top: 10px;
    margin-bottom: 20px;
}

.table th {
    background-color: #f8f9fa;
    font-weight: 600;
}

.form-control {
    border-radius: 4px;
}

.ibox-content {
    padding: 20px;
}

/* Ensure buttons are visible */
.btn {
    display: inline-block !important;
    visibility: visible !important;
    opacity: 1 !important;
}

/* Add hover effects */
.btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    transition: all 0.2s ease;
}

/* Style for action buttons */
.remove-row, .remove-mod-row {
    background-color: #dc3545;
    border-color: #dc3545;
    color: white;
}

.remove-row:hover, .remove-mod-row:hover {
    background-color: #c82333;
    border-color: #bd2130;
}

/* Add button styling */
#add-item, #add-mod5, #add-mod3, #add-fee {
    background-color: #007bff;
    border-color: #007bff;
    color: white;
}

#add-item:hover, #add-mod5:hover, #add-mod3:hover, #add-fee:hover {
    background-color: #0056b3;
    border-color: #0056b3;
}

/* Ensure proper spacing */
.form-group {
    margin-bottom: 15px;
}

.table td {
    vertical-align: middle;
}


</style>

<div class="wrapper wrapper-content animated fadeInRight">
	<div class="row">
		<div class="col-lg-12">
			<div class="ibox">
				<div class="ibox-title d-flex justify-content-between align-items-center">
					<h5>{{ __('oligo.backend.settings.setting_title', ['type' => ucfirst($setting->product_type)]) }}</h5>
					<a href="{{ route('admin.oligo-settings.index') }}" class="btn btn-default">{{ __('oligo.backend.settings.back') }}</a>
				</div>
				<div class="ibox-content">
					<form method="post" action="{{ route('admin.oligo-settings.update', $setting->product_type) }}">
						@csrf
						@method('PUT')
						<div class="form-group">
							<label>Code:</label>
							<input type="text" class="form-control" name="code_chars" value="{{ old('code_chars', $setting->code_chars) }}" placeholder="A, T, C, G, Y, R, W, S, K, M, D, V, H, B, X, N" />
						</div>
						<div class="form-row d-flex" style="gap:10px;">
							<div class="form-group" style="flex:1;">
								<label>Name Length Min</label>
								<input type="number" min="1" class="form-control" name="name_min" value="{{ old('name_min', $setting->name_min) }}" />
							</div>
							<div class="form-group" style="flex:1;">
								<label>Name Length Max</label>
								<input type="number" min="1" class="form-control" name="name_max" value="{{ old('name_max', $setting->name_max) }}" />
							</div>
						</div>

						{{-- Enable/Disable Modifications - chỉ hiển thị cho oligo đặc biệt --}}
						@if(in_array($setting->product_type, ['endo_exo', 'single_fluor', 'probe']))
						<div class="row">
							<div class="col-md-12">
								<div class="card" style="border: 1px solid #e3e6f0; border-radius: 8px;">
									<div class="card-header" style="background-color: #f8f9fa; border-bottom: 1px solid #e3e6f0;">
										<h6 class="mb-0" style="color: #5a5c69; font-weight: 600;">
											<i class="fa fa-cog" style="margin-right: 8px;"></i>
											{{ __('oligo.backend.settings.mod_setting') }}
										</h6>
									</div>
									<div class="card-body" style="padding: 20px;">
										<div class="form-group">
											<div class="form-check">
												<input type="checkbox" class="form-check-input" id="enable_modifications" 
													   name="enable_modifications" value="1" 
													   {{ old('enable_modifications', data_get($setting->extras,'enable_modifications', false)) ? 'checked' : '' }}>
												<label class="form-check-label" for="enable_modifications">
													<strong>{{ __('oligo.backend.settings.enable_mod') }}</strong>
												</label>
											</div>
											<small class="form-text text-muted">
												{{ __('oligo.backend.settings.enable_mod_note') }}
												<a href="{{ route('admin.oligo-settings.modifications') }}" target="_blank">{{ __('oligo.backend.settings.mod_manage_link') }}</a>.
											</small>
										</div>
									</div>
								</div>
							</div>
						</div>
						@endif

						@if(in_array($setting->product_type, ['endo_exo','single_fluor','probe']))
							{{-- Fee lists for special tabs: store under extras JSON via items-like naming for now --}}
							<div class="row">
								@if($setting->product_type === 'endo_exo')
									<div class="col-md-6">
										<div class="d-flex justify-content-between align-items-center mb-3">
											<h4>Modified Base (5')</h4>
											<button type="button" class="btn btn-sm btn-success" data-toggle="modal" data-target="#modificationModal" data-type="mod5">
												<i class="fa fa-plus"></i> {{ __('oligo.backend.settings.mod_manage_btn') }}
											</button>
										</div>
										<div id="mod5-wrapper">
											@php $mod5 = old('extras.mod5', data_get($setting->extras,'mod5', [])); @endphp
											@foreach($mod5 as $i => $row)
												<div class="form-row d-flex" style="gap:10px;margin-bottom:10px;">
													<input type="text" class="form-control" style="flex:1;" name="extras[mod5][{{ $i }}][0]" value="{{ $row[0] ?? '' }}" placeholder="Modified Base (5')" />
													<input type="text" class="form-control" style="flex:1;" name="extras[mod5][{{ $i }}][1]" value="{{ $row[1] ?? '' }}" placeholder="Name" />
													<input type="number" class="form-control" style="width:160px;" name="extras[mod5][{{ $i }}][2]" value="{{ $row[2] ?? '' }}" placeholder="Fee (VND)" />
													<button type="button" class="btn btn-sm btn-danger remove-mod-row">×</button>
												</div>
											@endforeach
											<button type="button" id="add-mod5" class="btn btn-sm btn-primary">+ {{ __('oligo.backend.settings.add_5') }}</button>
										</div>
									</div>
									<div class="col-md-6">
										<div class="d-flex justify-content-between align-items-center mb-3">
											<h4>Modified Base (3')</h4>
											<button type="button" class="btn btn-sm btn-success" data-toggle="modal" data-target="#modificationModal" data-type="mod3">
												<i class="fa fa-plus"></i> {{ __('oligo.backend.settings.mod_manage_btn') }}
											</button>
										</div>
										<div id="mod3-wrapper">
											@php $mod3 = old('extras.mod3', data_get($setting->extras,'mod3', [])); @endphp
											@foreach($mod3 as $i => $row)
												<div class="form-row d-flex" style="gap:10px;margin-bottom:10px;">
													<input type="text" class="form-control" style="flex:1;" name="extras[mod3][{{ $i }}][0]" value="{{ $row[0] ?? '' }}" placeholder="Modified Base (3')" />
													<input type="text" class="form-control" style="flex:1;" name="extras[mod3][{{ $i }}][1]" value="{{ $row[1] ?? '' }}" placeholder="Name" />
													<input type="number" class="form-control" style="width:160px;" name="extras[mod3][{{ $i }}][2]" value="{{ $row[2] ?? '' }}" placeholder="Fee (VND)" />
													<button type="button" class="btn btn-sm btn-danger remove-mod-row">×</button>
												</div>
											@endforeach
											<button type="button" id="add-mod3" class="btn btn-sm btn-primary">+ {{ __('oligo.backend.settings.add_3') }}</button>
										</div>
									</div>
								@elseif(in_array($setting->product_type, ['single_fluor','probe']))
									<div class="col-md-12">
										<h4>Fee List</h4>
										<div id="fee-list-wrapper">
											@php $fees = old('extras.fee_list', data_get($setting->extras,'fee_list', [])); @endphp
											@foreach($fees as $i => $row)
												<div class="form-row d-flex" style="gap:10px;margin-bottom:10px;">
													<input type="text" class="form-control" style="flex:1;" name="extras[fee_list][{{ $i }}][0]" value="{{ $row[0] ?? '' }}" placeholder="Code" />
													<input type="number" class="form-control" style="width:200px;" name="extras[fee_list][{{ $i }}][1]" value="{{ $row[1] ?? '' }}" placeholder="Fee (VND)" />
													<button type="button" class="btn btn-sm btn-danger remove-mod-row">×</button>
												</div>
											@endforeach
											<button type="button" id="add-fee" class="btn btn-sm btn-primary">+ {{ __('oligo.backend.settings.add_fee') }}</button>
										</div>
									</div>
								@endif
							</div>
						@endif

						<hr />
						
						{{-- Phụ phí cho tất cả oligo types --}}
						<h5>{{ __('oligo.backend.settings.all_surcharge') }}</h5>
						<div class="row">
							<div class="col-md-6">
								<div class="form-group">
									<label>{{ __('oligo.backend.settings.dry_surcharge') }}</label>
									<input type="number" class="form-control" name="dry_form_surcharge" value="{{ old('dry_form_surcharge', $setting->dry_form_surcharge) }}" placeholder="30000" />
									<small class="form-text text-muted">{{ __('oligo.backend.settings.dry_surcharge_note') }}</small>
								</div>
							</div>
						</div>
						
						{{-- Phí đóng gói và ngưỡng áp dụng - nhóm lại --}}
						<div class="row">
							<div class="col-md-12">
								<div class="card" style="border: 1px solid #e3e6f0; border-radius: 8px;">
									<div class="card-header" style="background-color: #f8f9fa; border-bottom: 1px solid #e3e6f0;">
										<h6 class="mb-0" style="color: #5a5c69; font-weight: 600;">
											<i class="fa fa-box" style="margin-right: 8px;"></i>
											{{ __('oligo.backend.settings.packaging_group') }}
										</h6>
									</div>
									<div class="card-body" style="padding: 20px;">
										<div class="row">
											<div class="col-md-6">
												<div class="form-group">
													<label>{{ __('oligo.backend.settings.packaging_fee') }}</label>
													<input type="number" class="form-control" name="packaging_fee" value="{{ old('packaging_fee', $setting->packaging_fee ?? '') }}" placeholder="20000" />
													<small class="form-text text-muted">{{ __('oligo.backend.settings.packaging_fee_note') }}</small>
												</div>
											</div>
											<div class="col-md-6">
												<div class="form-group">
													<label>{{ __('oligo.backend.settings.packaging_threshold') }}</label>
													<input type="number" class="form-control" name="packaging_fee_threshold" value="{{ old('packaging_fee_threshold', $setting->packaging_fee_threshold ?? '') }}" placeholder="500000" />
													<small class="form-text text-muted">{{ __('oligo.backend.settings.packaging_threshold_note') }}</small>
												</div>
											</div>
										</div>
										<div class="alert alert-info" style="margin-bottom: 0; background-color: #e7f3ff; border-color: #b8daff; color: #0c5460;">
											<i class="fa fa-info-circle" style="margin-right: 8px;"></i>
											<strong>{{ __('oligo.backend.settings.packaging_alert') }}</strong>
										</div>
									</div>
								</div>
							</div>
						</div>
						

						
						<hr />
						
						<h5>{{ __('oligo.backend.settings.items_list') }}</h5>
						<div class="table-responsive">
							<table class="table table-bordered">
								<thead>
									<tr>
										<th>{{ __('oligo.backend.settings.item') }}</th>
										<th style="width:120px;">Start</th>
										<th style="width:120px;">End</th>
										<th>Guarantee OD Delivered</th>
										<th>Normalizing Conc</th>
										<th>Turn-around Time</th>
										<th style="width:160px;">Pricing (VND)</th>
										<th style="width:160px;">{{ __('oligo.backend.settings.surcharge') }} (VND)</th>
										<th style="width:50px;">Action</th>
									</tr>
								</thead>
								<tbody id="items-tbody">
									@php $items = $setting->items ?? []; @endphp
									@foreach($items as $idx => $item)
									<tr>
										<td><input class="form-control" name="items[{{ $idx }}][label]" value="{{ $item['label'] ?? $item['code'] ?? '' }}" /></td>
										<td><input class="form-control" name="items[{{ $idx }}][min]" value="{{ $item['min'] ?? '' }}" /></td>
										<td><input class="form-control" name="items[{{ $idx }}][max]" value="{{ $item['max'] ?? '' }}" /></td>
										<td><input class="form-control" name="items[{{ $idx }}][od]" value="{{ $item['od'] ?? '' }}" /></td>
										<td><input class="form-control" name="items[{{ $idx }}][purity]" value="{{ $item['purity'] ?? '' }}" /></td>
										<td><input class="form-control" name="items[{{ $idx }}][tat]" value="{{ $item['tat'] ?? '' }}" /></td>
										<td><input class="form-control" name="items[{{ $idx }}][unit_price]" value="{{ isset($item['unit_price']) ? number_format($item['unit_price'], 0, '.', '') : '' }}" /></td>
										<td><input type="number" class="form-control" name="items[{{ $idx }}][surcharge]" value="{{ isset($item['surcharge']) ? number_format($item['surcharge'], 0, '.', '') : '0' }}" placeholder="25000" /></td>
										<td><button type="button" class="btn btn-sm btn-danger remove-row">×</button></td>
									</tr>
									@endforeach
								</tbody>
							</table>
							<button type="button" id="add-item" class="btn btn-sm btn-primary">+ {{ __('oligo.backend.settings.add_item') }}</button>
						</div>

						<div class="text-right">
							<button type="submit" class="btn btn-primary">{{ __('messages.save') }}</button>
							<a href="{{ route('admin.oligo-settings.index') }}" class="btn btn-default">{{ __('oligo.backend.settings.cancel') }}</a>
						</div>
					</form>
				</div>
			</div>
		</div>
	</div>
</div>

<!-- Modification Management Modal -->
<div class="modal fade" id="modificationModal" tabindex="-1" role="dialog" aria-labelledby="modificationModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title" id="modificationModalLabel">{{ __('oligo.backend.settings.mod_types_title') }}</h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body">
				<div class="row mb-3">
					<div class="col-md-12">
						<button type="button" class="btn btn-primary" id="addModificationType" title="{{ __('oligo.backend.settings.add_mod_type') }}">
							<i class="fa fa-plus"></i> {{ __('oligo.backend.settings.add_mod_type') }}
						</button>
						<small class="text-muted ml-2">
							<i class="fa fa-info-circle"></i> 
							{{ __('oligo.backend.settings.mod_types_note') }}
						</small>
					</div>
				</div>
				
				<div class="table-responsive">
					<table class="table table-bordered table-hover" id="modificationTable">
						<thead class="thead-light">
							<tr>
								<th width="25%">Modified Base</th>
								<th width="35%">Name</th>
								<th width="20%">Fee (VND)</th>
								<th width="20%">Actions</th>
							</tr>
						</thead>
						<tbody id="modificationTableBody">
							<!-- Dynamic content will be loaded here -->
						</tbody>
					</table>
					<div id="noModificationsMessage" class="text-center text-muted py-4" style="display: none;">
						<i class="fa fa-info-circle fa-2x mb-2"></i>
						<p>{{ __('oligo.backend.settings.no_mod') }}</p>
					</div>
				</div>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('oligo.backend.settings.close') }}</button>
				<button type="button" class="btn btn-primary" id="saveModifications">{{ __('oligo.backend.settings.save_changes') }}</button>
			</div>
		</div>
	</div>
</div>

<!-- Add/Edit Modification Modal -->
<div class="modal fade" id="addEditModificationModal" tabindex="-1" role="dialog" aria-labelledby="addEditModificationModalLabel" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title" id="addEditModificationModalLabel">{{ __('oligo.backend.settings.add_edit_mod') }}</h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body">
				<form id="modificationForm">
					<div class="form-group">
						<label for="modificationBase">Modified Base:</label>
						<input type="text" class="form-control" id="modificationBase" placeholder="{{ __('oligo.backend.settings.example_base') }}" required>
					</div>
					<div class="form-group">
						<label for="modificationName">Name:</label>
						<input type="text" class="form-control" id="modificationName" placeholder="{{ __('oligo.backend.settings.example_name') }}" required>
					</div>
					<div class="form-group">
						<label for="modificationFee">Fee (VND):</label>
						<input type="number" class="form-control" id="modificationFee" placeholder="{{ __('oligo.backend.settings.example_fee') }}" required>
					</div>
				</form>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('oligo.backend.settings.cancel') }}</button>
				<button type="button" class="btn btn-primary" id="saveModification">{{ __('oligo.backend.settings.save') }}</button>
			</div>
		</div>
	</div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    console.log('Oligo Settings JavaScript Loading...');
    
    // Check if jQuery is available
    if (typeof $ === 'undefined') {
        console.error('jQuery is not loaded!');
        return;
    }
    console.log('jQuery version:', $.fn.jquery);
    
    // Debug form submission
    $('form').on('submit', function(e) {
        console.log('Form submitted!');
        console.log('Form action:', this.action);
        console.log('Form method:', this.method);
        console.log('Form data:', $(this).serialize());
    });
    
    // Check if all required elements exist
    var requiredElements = {
        'add-item': $('#add-item'),
        'items-tbody': $('#items-tbody'),
        'mod5-wrapper': $('#mod5-wrapper'),
        'mod3-wrapper': $('#mod3-wrapper'),
        'fee-list-wrapper': $('#fee-list-wrapper')
    };
    
    console.log('Checking required elements:');
    Object.keys(requiredElements).forEach(function(key) {
        var element = requiredElements[key];
        if (element.length > 0) {
            console.log('✓', key, 'found:', element.length, 'element(s)');
        } else {
            console.log('✗', key, 'NOT FOUND');
        }
    });
    
    // Function to get next index for form fields
    function getNextIndex(container, selector) {
        var count = $(container).find(selector).length;
        console.log('Next index for', selector, 'in', container.attr('id'), ':', count);
        return count;
    }
    
    // Add item row to the main items table
    $('#add-item').on('click', function(e) {
        e.preventDefault();
        console.log('Adding item row...');
        
        var tbody = $('#items-tbody');
        if (tbody.length === 0) {
            console.error('Items tbody not found!');
            return;
        }
        
        var idx = getNextIndex(tbody, 'tr');
        var surchargeColumn = '<td><input type="number" class="form-control" name="items[' + idx + '][surcharge]" placeholder="25000" /></td>';
        
        // Tính toán giá trị Start (min) tiếp theo
        var nextStartValue = '';
        var lastRow = tbody.find('tr:last');
        if (lastRow.length > 0) {
            var lastMaxInput = lastRow.find('input[name$="[max]"]');
            if (lastMaxInput.length > 0 && lastMaxInput.val()) {
                var lastMaxValue = parseInt(lastMaxInput.val());
                if (!isNaN(lastMaxValue)) {
                    nextStartValue = lastMaxValue + 1;
                }
            }
        }
        
        var newRow = `
            <tr>
                <td><input class="form-control" name="items[${idx}][label]" placeholder="Item Label" /></td>
                <td><input class="form-control" name="items[${idx}][min]" placeholder="Min Length" value="${nextStartValue}" /></td>
                <td><input class="form-control" name="items[${idx}][max]" placeholder="Max Length" /></td>
                <td><input class="form-control" name="items[${idx}][od]" placeholder="OD" /></td>
                <td><input class="form-control" name="items[${idx}][purity]" placeholder="Purity" /></td>
                <td><input class="form-control" name="items[${idx}][tat]" placeholder="TAT" /></td>
                <td><input class="form-control" name="items[${idx}][unit_price]" placeholder="Price" /></td>
                ${surchargeColumn}
                <td><button type="button" class="btn btn-sm btn-danger remove-row">×</button></td>
            </tr>
        `;
        tbody.append(newRow);
        console.log('Item row added successfully. Total rows:', tbody.find('tr').length);
        console.log('Next start value:', nextStartValue);
    });
    
    // Add mod5 row for endo_exo
    $('#add-mod5').on('click', function(e) {
        e.preventDefault();
        console.log('Adding mod5 row...');
        
        var wrapper = $('#mod5-wrapper');
        if (wrapper.length === 0) {
            console.error('Mod5 wrapper not found!');
            return;
        }
        
        var idx = getNextIndex(wrapper, '.form-row');
        var newRow = `
            <div class="form-row d-flex" style="gap:10px;margin-bottom:10px;">
                <input type="text" class="form-control" style="flex:1;" name="extras[mod5][${idx}][0]" placeholder="Modified Base (5')" />
                <input type="text" class="form-control" style="flex:1;" name="extras[mod5][${idx}][1]" placeholder="Name" />
                <input type="number" class="form-control" style="width:160px;" name="extras[mod5][${idx}][2]" placeholder="Fee (VND)" />
                <button type="button" class="btn btn-sm btn-danger remove-mod-row">×</button>
            </div>
        `;
        wrapper.append(newRow);
        console.log('Mod5 row added successfully');
    });
    
    // Add mod3 row for endo_exo
    $('#add-mod3').on('click', function(e) {
        e.preventDefault();
        console.log('Adding mod3 row...');
        
        var wrapper = $('#mod3-wrapper');
        if (wrapper.length === 0) {
            console.error('Mod3 wrapper not found!');
            return;
        }
        
        var idx = getNextIndex(wrapper, '.form-row');
        var newRow = `
            <div class="form-row d-flex" style="gap:10px;margin-bottom:10px;">
                <input type="text" class="form-control" style="flex:1;" name="extras[mod3][${idx}][0]" placeholder="Modified Base (3')" />
                <input type="text" class="form-control" style="flex:1;" name="extras[mod3][${idx}][1]" placeholder="Name" />
                <input type="number" class="form-control" style="width:160px;" name="extras[mod3][${idx}][2]" placeholder="Fee (VND)" />
                <button type="button" class="btn btn-sm btn-danger remove-mod-row">×</button>
            </div>
        `;
        wrapper.append(newRow);
        console.log('Mod3 row added successfully');
    });
    
    // Add fee row for single_fluor and probe
    $('#add-fee').on('click', function(e) {
        e.preventDefault();
        console.log('Adding fee row...');
        
        var wrapper = $('#fee-list-wrapper');
        if (wrapper.length === 0) {
            console.error('Fee list wrapper not found!');
            return;
        }
        
        var idx = getNextIndex(wrapper, '.form-row');
        var newRow = `
            <div class="form-row d-flex" style="gap:10px;margin-bottom:10px;">
                <input type="text" class="form-control" style="flex:1;" name="extras[fee_list][${idx}][0]" placeholder="Code" />
                <input type="number" class="form-control" style="width:200px;" name="extras[fee_list][${idx}][1]" placeholder="Fee (VND)" />
                <button type="button" class="btn btn-sm btn-danger remove-mod-row">×</button>
            </div>
        `;
        wrapper.append(newRow);
        console.log('Fee row added successfully');
    });
    
    // Add modifications row
    $('#add-modifications').on('click', function(e) {
        e.preventDefault();
        console.log('Adding modifications row...');
        
        var wrapper = $('#modifications-wrapper');
        if (wrapper.length === 0) {
            console.error('Modifications wrapper not found!');
            return;
        }
        
        var idx = getNextIndex(wrapper, '.form-row');
        var newRow = `
            <div class="form-row d-flex" style="gap:10px;margin-bottom:10px;">
                <input type="text" class="form-control" style="flex:1;" name="extras[modifications][${idx}][0]" placeholder="Modification Code" />
                <input type="text" class="form-control" style="flex:2;" name="extras[modifications][${idx}][1]" placeholder="Description" />
                <input type="number" class="form-control" style="width:160px;" name="extras[modifications][${idx}][2]" placeholder="Fee (VND)" />
                <button type="button" class="btn btn-sm btn-danger remove-mod-row">×</button>
            </div>
        `;
        wrapper.append(newRow);
        console.log('Modifications row added successfully');
    });
    

    
    // Remove row from items table (event delegation)
    $(document).on('click', '.remove-row', function(e) {
        e.preventDefault();
        console.log('Removing item row...');
        var row = $(this).closest('tr');
        if (row.length > 0) {
            row.remove();
            console.log('Item row removed successfully');
        } else {
            console.error('Failed to remove item row');
        }
    });
    
    // Remove mod row (event delegation)
    $(document).on('click', '.remove-mod-row', function(e) {
        e.preventDefault();
        console.log('Removing mod row...');
        var row = $(this).closest('.form-row');
        if (row.length > 0) {
            row.remove();
            console.log('Mod row removed successfully');
        } else {
            console.error('Failed to remove mod row');
        }
    });
    

    
    // Auto-update next row's Start value when Max value changes
    $(document).on('change', 'input[name$="[max]"]', function() {
        var currentRow = $(this).closest('tr');
        var nextRow = currentRow.next('tr');
        
        if (nextRow.length > 0) {
            var currentMaxValue = parseInt($(this).val());
            var nextStartInput = nextRow.find('input[name$="[min]"]');
            
            if (!isNaN(currentMaxValue) && nextStartInput.length > 0) {
                var nextStartValue = currentMaxValue + 1;
                nextStartInput.val(nextStartValue);
                console.log('Auto-updated next row start value to:', nextStartValue);
            }
        }
    });
    
    // Modification Management Variables
    var currentModificationType = '';
    var modificationData = {
        mod5: [],
        mod3: [],
        modifications: []
    };
    var editingIndex = -1;
    
    // Load existing modification data
    function loadModificationData() {
        // Load mod5 data
        var mod5Inputs = $('input[name^="extras[mod5]"]');
        modificationData.mod5 = [];
        for (var i = 0; i < mod5Inputs.length; i += 3) {
            if (mod5Inputs.eq(i).val() || mod5Inputs.eq(i+1).val() || mod5Inputs.eq(i+2).val()) {
                modificationData.mod5.push([
                    mod5Inputs.eq(i).val(),
                    mod5Inputs.eq(i+1).val(),
                    mod5Inputs.eq(i+2).val()
                ]);
            }
        }
        
        // Load mod3 data
        var mod3Inputs = $('input[name^="extras[mod3]"]');
        modificationData.mod3 = [];
        for (var i = 0; i < mod3Inputs.length; i += 3) {
            if (mod3Inputs.eq(i).val() || mod3Inputs.eq(i+1).val() || mod3Inputs.eq(i+2).val()) {
                modificationData.mod3.push([
                    mod3Inputs.eq(i).val(),
                    mod3Inputs.eq(i+1).val(),
                    mod3Inputs.eq(i+2).val()
                ]);
            }
        }
        
        // Load modifications data
        var modificationsInputs = $('input[name^="extras[modifications]"]');
        modificationData.modifications = [];
        for (var i = 0; i < modificationsInputs.length; i += 3) {
            if (modificationsInputs.eq(i).val() || modificationsInputs.eq(i+1).val() || modificationsInputs.eq(i+2).val()) {
                modificationData.modifications.push([
                    modificationsInputs.eq(i).val(),
                    modificationsInputs.eq(i+1).val(),
                    modificationsInputs.eq(i+2).val()
                ]);
            }
        }
        
        console.log('Loaded modification data:', modificationData);
    }
    
    // Populate modification table
    function populateModificationTable(type) {
        var tbody = $('#modificationTableBody');
        var noDataMessage = $('#noModificationsMessage');
        tbody.empty();
        
        var data = modificationData[type] || [];
        
        if (data.length === 0) {
            noDataMessage.show();
        } else {
            noDataMessage.hide();
            data.forEach(function(item, index) {
                var row = `
                    <tr>
                        <td><code>${item[0] || ''}</code></td>
                        <td>${item[1] || ''}</td>
                        <td class="text-right"><strong>${item[2] ? parseInt(item[2]).toLocaleString() : ''} VND</strong></td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-warning edit-modification" data-index="${index}" title="@json(__('oligo.backend.settings.edit_mod'))">
                                <i class="fa fa-edit"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-danger delete-modification" data-index="${index}" title="@json(__('oligo.backend.settings.delete_mod'))">
                                <i class="fa fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
                tbody.append(row);
            });
        }
    }
    
    // Open modification modal
    $('#modificationModal').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        currentModificationType = button.data('type');
        
        loadModificationData();
        populateModificationTable(currentModificationType);
        
        var title = '';
        if (currentModificationType === 'mod5') {
            title = 'Modified Base (5\')';
        } else if (currentModificationType === 'mod3') {
            title = 'Modified Base (3\')';
        } else if (currentModificationType === 'modifications') {
            title = 'Modifications';
        }
        $('#modificationModalLabel').text(@json(__('oligo.backend.settings.mod_manage_btn')) + ' ' + title);
    });
    
    // Add new modification type
    $('#addModificationType').on('click', function() {
        editingIndex = -1;
        $('#modificationForm')[0].reset();
        $('#addEditModificationModalLabel').text(@json(__('oligo.backend.settings.add_mod')));
        $('#addEditModificationModal').modal('show');
    });
    
    // Edit modification
    $(document).on('click', '.edit-modification', function() {
        editingIndex = $(this).data('index');
        var data = modificationData[currentModificationType][editingIndex];
        
        $('#modificationBase').val(data[0] || '');
        $('#modificationName').val(data[1] || '');
        $('#modificationFee').val(data[2] || '');
        
        $('#addEditModificationModalLabel').text(@json(__('oligo.backend.settings.edit_mod')));
        $('#addEditModificationModal').modal('show');
    });
    
    // Delete modification
    $(document).on('click', '.delete-modification', function() {
        var index = $(this).data('index');
        if (confirm(@json(__('oligo.backend.settings.confirm_delete_mod')))) {
            modificationData[currentModificationType].splice(index, 1);
            populateModificationTable(currentModificationType);
        }
    });
    
    // Save modification
    $('#saveModification').on('click', function() {
        var base = $('#modificationBase').val().trim();
        var name = $('#modificationName').val().trim();
        var fee = $('#modificationFee').val().trim();
        
        // Validation
        if (!base || !name || !fee) {
            if (typeof toastr !== 'undefined') {
                toastr.error(@json(__('oligo.backend.settings.fill_required')));
            } else {
                alert(@json(__('oligo.backend.settings.fill_required')));
            }
            return;
        }
        
        // Check if fee is a valid number
        if (isNaN(fee) || parseInt(fee) < 0) {
            if (typeof toastr !== 'undefined') {
                toastr.error(@json(__('oligo.backend.settings.fee_positive')));
            } else {
                alert(@json(__('oligo.backend.settings.fee_positive')));
            }
            return;
        }
        
        // Check for duplicate base
        var isDuplicate = false;
        modificationData[currentModificationType].forEach(function(item, index) {
            if (index !== editingIndex && item[0] === base) {
                isDuplicate = true;
            }
        });
        
        if (isDuplicate) {
            if (typeof toastr !== 'undefined') {
                toastr.error(@json(__('oligo.backend.settings.mod_base_exists')));
            } else {
                alert(@json(__('oligo.backend.settings.mod_base_exists')));
            }
            return;
        }
        
        var modification = [base, name, parseInt(fee)];
        
        if (editingIndex >= 0) {
            // Edit existing
            modificationData[currentModificationType][editingIndex] = modification;
        } else {
            // Add new
            modificationData[currentModificationType].push(modification);
        }
        
        populateModificationTable(currentModificationType);
        $('#addEditModificationModal').modal('hide');
        
        // Show success message
        if (typeof toastr !== 'undefined') {
            toastr.success(editingIndex >= 0 ? @json(__('oligo.backend.settings.updated_success')) : @json(__('oligo.backend.settings.added_success')));
        }
    });
    
    // Save all modifications
    $('#saveModifications').on('click', function() {
        // Update the form inputs with the new data
        updateFormInputs();
        $('#modificationModal').modal('hide');
        
        // Show success message using toastr if available, otherwise alert
        if (typeof toastr !== 'undefined') {
            toastr.success(@json(__('oligo.backend.settings.saved_success')));
        } else {
            alert(@json(__('oligo.backend.settings.saved_success')));
        }
    });
    
    // Update form inputs with modification data
    function updateFormInputs() {
        // Clear existing inputs
        $('input[name^="extras[' + currentModificationType + ']"]').closest('.form-row').remove();
        
        // Add new inputs
        var wrapper = $('#' + currentModificationType + '-wrapper');
        var data = modificationData[currentModificationType] || [];
        
        data.forEach(function(item, index) {
            var newRow = `
                <div class="form-row d-flex" style="gap:10px;margin-bottom:10px;">
                    <input type="text" class="form-control" style="flex:1;" name="extras[${currentModificationType}][${index}][0]" value="${item[0] || ''}" placeholder="Modified Base" />
                    <input type="text" class="form-control" style="flex:1;" name="extras[${currentModificationType}][${index}][1]" value="${item[1] || ''}" placeholder="Name" />
                    <input type="number" class="form-control" style="width:160px;" name="extras[${currentModificationType}][${index}][2]" value="${item[2] || ''}" placeholder="Fee (VND)" />
                    <button type="button" class="btn btn-sm btn-danger remove-mod-row">×</button>
                </div>
            `;
            wrapper.find('button[id^="add-"]').before(newRow);
        });
    }
    
    console.log('Oligo Settings JavaScript loaded successfully!');
    console.log('Available buttons:', {
        'add-item': $('#add-item').length,
        'add-mod5': $('#add-mod5').length,
        'add-mod3': $('#add-mod3').length,
        'add-fee': $('#add-fee').length
    });
});
</script>
@endpush


