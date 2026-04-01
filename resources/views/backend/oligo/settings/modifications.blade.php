@extends('backend.dashboard.layout')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fa fa-cogs mr-2"></i>{{ __('oligo.backend.settings.mod_types_title') }}
                    </h3>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <i class="fa fa-info-circle mr-2"></i>
                        {{ __('oligo.backend.settings.mod_types_note') }}
                    </div>
                    
                    <form action="{{ route('admin.oligo-settings.update-modifications') }}" method="POST">
                        @csrf
                        @method('PUT')
                        
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead class="thead-light">
                                    <tr>
                                        <th style="width: 20%">Code</th>
                                        <th style="width: 50%">Description</th>
                                        <th style="width: 20%">Price (VND)</th>
                                        <th style="width: 10%">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="modifications-tbody">
                                    @foreach($modificationTypes as $index => $modification)
                                    <tr>
                                        <td>
                                            <input type="text" class="form-control" 
                                                   name="modifications[{{ $index }}][code]" 
                                                   value="{{ $modification[0] }}" 
                                                   placeholder="[I]" required>
                                        </td>
                                        <td>
                                            <input type="text" class="form-control" 
                                                   name="modifications[{{ $index }}][description]" 
                                                   value="{{ $modification[1] }}" 
                                                   placeholder="2'-deoxyInosine" required>
                                        </td>
                                        <td>
                                            <input type="number" class="form-control" 
                                                   name="modifications[{{ $index }}][price]" 
                                                   value="{{ $modification[2] }}" 
                                                   placeholder="25000" min="0" required>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-danger remove-modification">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="mt-3">
                            <button type="button" id="add-modification" class="btn btn-success">
                                <i class="fa fa-plus mr-1"></i>{{ __('oligo.backend.settings.add_mod') }}
                            </button>
                            <button type="submit" class="btn btn-primary ml-2">
                                <i class="fa fa-save mr-1"></i>{{ __('oligo.backend.settings.save_changes') }}
                            </button>
                            <a href="{{ route('admin.oligo-settings.index') }}" class="btn btn-secondary ml-2">
                                <i class="fa fa-arrow-left mr-1"></i>{{ __('oligo.backend.settings.back') }}
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    let modificationIndex = <?php echo count($modificationTypes); ?>;
    
    // Add new modification row
    $('#add-modification').on('click', function() {
        const newRow = `
            <tr>
                <td>
                    <input type="text" class="form-control" name="modifications[${modificationIndex}][code]" 
                           placeholder="[I]" required>
                </td>
                <td>
                    <input type="text" class="form-control" name="modifications[${modificationIndex}][description]" 
                           placeholder="2'-deoxyInosine" required>
                </td>
                <td>
                    <input type="number" class="form-control" name="modifications[${modificationIndex}][price]" 
                           placeholder="25000" min="0" required>
                </td>
                <td>
                    <button type="button" class="btn btn-sm btn-danger remove-modification">
                        <i class="fa fa-trash"></i>
                    </button>
                </td>
            </tr>
        `;
        $('#modifications-tbody').append(newRow);
        modificationIndex++;
    });
    
    // Remove modification row
    $(document).on('click', '.remove-modification', function() {
        if (confirm(@json(__('oligo.backend.settings.confirm_delete_mod_type')))) {
            $(this).closest('tr').remove();
        }
    });
    
    // Form validation
    $('form').on('submit', function(e) {
        const rows = $('#modifications-tbody tr');
        if (rows.length === 0) {
            e.preventDefault();
            alert(@json(__('oligo.backend.settings.at_least_one_mod_type')));
            return false;
        }
        
        // Check for duplicate codes
        const codes = [];
        let hasDuplicate = false;
        rows.each(function() {
            const code = $(this).find('input[name$="[code]"]').val().trim();
            if (codes.includes(code)) {
                hasDuplicate = true;
                return false;
            }
            codes.push(code);
        });
        
        if (hasDuplicate) {
            e.preventDefault();
            alert(@json(__('oligo.backend.settings.duplicate_mod_code')));
            return false;
        }
    });
});
</script>
@endpush
