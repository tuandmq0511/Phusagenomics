<div class="ibox">
    <div class="ibox-title">
        <div class="uk-flex uk-flex-middle uk-flex-space-between">
            <h5>{{ __('product.backend.documents.title') }}</h5>
            <div class="upload-document">
                <a href="" class="btn btn-sm btn-primary upload-document-btn">
                    <i class="fa fa-upload"></i> {{ __('product.backend.documents.upload') }}
                </a>
            </div>
        </div>
    </div>
    <div class="ibox-content">
        @php
            $documents = isset($product) && $product->documents ? $product->documents : collect();
        @endphp
        
        @if($documents->count() == 0)
        <div class="click-to-upload-document" style="text-align: center; padding: 40px 20px; border: 2px dashed #ddd; border-radius: 4px;">
            <div class="icon" style="margin-bottom: 15px;">
                <i class="fa fa-file-o" style="font-size: 48px; color: #d3dbe2;"></i>
            </div>
            <div class="small-text" style="color: #999; font-size: 13px;">
                {{ __('product.backend.documents.empty') }}
            </div>
        </div>
        @endif
        
        <div class="document-list {{ $documents->count() > 0 ? '' : 'hidden' }}" style="margin-top: 15px;">
            <ul id="sortable-documents" class="clearfix data-documents sortui ui-sortable" style="list-style: none; padding: 0; margin: 0;">
                @if($documents->count() > 0)
                    @foreach($documents as $index => $doc)
                    <li class="ui-state-default document-item" data-id="{{ $doc->id }}" style="margin-bottom: 10px; padding: 12px; background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 4px; position: relative;">
                        <div class="uk-flex uk-flex-middle uk-flex-space-between">
                            <div class="uk-flex uk-flex-middle" style="flex: 1;">
                                <i class="fa fa-grip-vertical" style="color: #999; margin-right: 10px; cursor: move;"></i>
                                <div>
                                    @php
                                        $fileIcon = 'fa-file-o';
                                        $fileColor = '#666';
                                        if ($doc->file_type) {
                                            $ext = strtolower($doc->file_type);
                                            if (in_array($ext, ['pdf'])) {
                                                $fileIcon = 'fa-file-pdf-o';
                                                $fileColor = '#d32f2f';
                                            } elseif (in_array($ext, ['doc', 'docx'])) {
                                                $fileIcon = 'fa-file-word-o';
                                                $fileColor = '#2b579a';
                                            } elseif (in_array($ext, ['xls', 'xlsx'])) {
                                                $fileIcon = 'fa-file-excel-o';
                                                $fileColor = '#1d6f42';
                                            } elseif (in_array($ext, ['zip', 'rar'])) {
                                                $fileIcon = 'fa-file-archive-o';
                                                $fileColor = '#ff9800';
                                            }
                                        }
                                    @endphp
                                    <i class="fa {{ $fileIcon }}" style="font-size: 20px; color: {{ $fileColor }}; margin-right: 10px;"></i>
                                    <div style="display: inline-block;">
                                        <strong style="display: block; font-size: 14px; color: #333;">{{ $doc->name ?? $doc->file_name ?? __('product.backend.documents.default_name') }}</strong>
                                        @if($doc->file_size)
                                            <small style="color: #999; font-size: 12px;">{{ number_format($doc->file_size / 1024, 2) }} KB</small>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="document-actions" style="margin-left: 15px;">
                                <input type="hidden" name="documents[{{ $index }}][id]" value="{{ $doc->id }}">
                                <input type="hidden" name="documents[{{ $index }}][name]" value="{{ $doc->name ?? $doc->file_name }}">
                                <input type="hidden" name="documents[{{ $index }}][file_path]" value="{{ $doc->file_path }}">
                                <input type="hidden" name="documents[{{ $index }}][file_url]" value="{{ $doc->file_url }}">
                                <input type="hidden" name="documents[{{ $index }}][order]" value="{{ $doc->order ?? $index }}" class="document-order">
                                <a href="{{ route('product.document.download', ['id' => $product->id, 'documentId' => $doc->id]) }}" target="_blank" class="btn btn-sm btn-info" title="{{ __('product.backend.documents.download') }}">
                                    <i class="fa fa-download"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-danger delete-document" data-id="{{ $doc->id }}" title="{{ __('product.backend.documents.delete') }}">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </li>
                    @endforeach
                @endif
            </ul>
        </div>
        
        <!-- Hidden input for new documents -->
        <div id="new-documents-container" style="display: none;"></div>
    </div>
</div>

<!-- Hidden file input -->
<input type="file" id="document-file-input" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.zip,.rar,.txt,.csv,.pptx,.ppt" style="display: none;">

<style>
.document-item:hover {
    background: #f0f0f0 !important;
    border-color: #0066cc !important;
}

.document-item.ui-sortable-helper {
    opacity: 0.8;
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
}

.click-to-upload-document:hover {
    border-color: #0066cc;
    background: #f8f9ff;
}
</style>

<script>
$(document).ready(function() {
    // Upload document button
    $('.upload-document-btn').on('click', function(e) {
        e.preventDefault();
        $('#document-file-input').click();
    });
    
    // Handle file selection
    $('#document-file-input').on('change', function(e) {
        var files = e.target.files;
        if (files.length > 0) {
            for (var i = 0; i < files.length; i++) {
                var file = files[i];
                addDocumentToList(file);
            }
        }
        // Reset input
        $(this).val('');
    });
    
    // Add document to list
    function addDocumentToList(file) {
        var fileSize = (file.size / 1024).toFixed(2);
        var fileName = file.name;
        var fileExt = fileName.split('.').pop().toLowerCase();
        
        // Determine icon
        var fileIcon = 'fa-file-o';
        var fileColor = '#666';
        if (fileExt === 'pdf') {
            fileIcon = 'fa-file-pdf-o';
            fileColor = '#d32f2f';
        } else if (['doc', 'docx'].includes(fileExt)) {
            fileIcon = 'fa-file-word-o';
            fileColor = '#2b579a';
        } else if (['xls', 'xlsx'].includes(fileExt)) {
            fileIcon = 'fa-file-excel-o';
            fileColor = '#1d6f42';
        } else if (['zip', 'rar'].includes(fileExt)) {
            fileIcon = 'fa-file-archive-o';
            fileColor = '#ff9800';
        }
        
        var index = $('.document-item').length;
        var newItem = `
            <li class="ui-state-default document-item new-document" data-file-name="${fileName}" style="margin-bottom: 10px; padding: 12px; background: #fff3cd; border: 1px solid #ffc107; border-radius: 4px; position: relative;">
                <div class="uk-flex uk-flex-middle uk-flex-space-between">
                    <div class="uk-flex uk-flex-middle" style="flex: 1;">
                        <i class="fa fa-grip-vertical" style="color: #999; margin-right: 10px; cursor: move;"></i>
                        <div>
                            <i class="fa ${fileIcon}" style="font-size: 20px; color: ${fileColor}; margin-right: 10px;"></i>
                            <div style="display: inline-block;">
                                <strong style="display: block; font-size: 14px; color: #333;">${fileName}</strong>
                                <small style="color: #999; font-size: 12px;">${fileSize} KB</small>
                            </div>
                        </div>
                    </div>
                    <div class="document-actions" style="margin-left: 15px;">
                        <input type="file" name="new_documents[]" style="display: none;" data-file-name="${fileName}">
                        <button type="button" class="btn btn-sm btn-danger remove-new-document" title="{{ __('product.backend.documents.delete') }}">
                            <i class="fa fa-trash"></i>
                        </button>
                    </div>
                </div>
            </li>
        `;
        
        // Hide "click to upload" message
        $('.click-to-upload-document').hide();
        $('.document-list').removeClass('hidden');
        
        // Append to list
        $('#sortable-documents').append(newItem);
        
        // Set file to hidden input
        var $newItem = $('#sortable-documents .new-document').last();
        var $fileInput = $newItem.find('input[type="file"]');
        var dataTransfer = new DataTransfer();
        dataTransfer.items.add(file);
        $fileInput[0].files = dataTransfer.files;
    }
    
    // Remove new document
    $(document).on('click', '.remove-new-document', function() {
        $(this).closest('.document-item').remove();
        
        // Show "click to upload" if no documents
        if ($('.document-item').length === 0) {
            $('.click-to-upload-document').show();
            $('.document-list').addClass('hidden');
        }
    });
    
    // Delete existing document
    $(document).on('click', '.delete-document', function() {
        var $item = $(this).closest('.document-item');
        var docId = $(this).data('id');
        
        if (confirm(@json(__('product.backend.documents.confirm_delete')))) {
            // Add hidden input to mark for deletion
            $item.append('<input type="hidden" name="documents_to_delete[]" value="' + docId + '">');
            $item.hide();
            
            // Show "click to upload" if no visible documents
            if ($('.document-item:visible').length === 0) {
                $('.click-to-upload-document').show();
                $('.document-list').addClass('hidden');
            }
        }
    });
    
    // Make documents sortable
    if ($('#sortable-documents').length) {
        $('#sortable-documents').sortable({
            handle: '.fa-grip-vertical',
            placeholder: 'ui-state-highlight',
            update: function(event, ui) {
                // Update order values
                $('#sortable-documents .document-item').each(function(index) {
                    $(this).find('.document-order').val(index);
                });
            }
        });
    }
});
</script>

