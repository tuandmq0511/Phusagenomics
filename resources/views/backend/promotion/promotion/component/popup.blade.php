<div id="findProduct" class="modal fade">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">×</span><span class="sr-only">Close</span></button>
                <h4 class="modal-title">{{ __('messages.promotion.form.find_product_title') }}</h4>
                <small class="font-bold text-navy">{{ __('messages.promotion.form.find_product_subtitle') }}</small>
            </div>
            <div class="modal-body">
                <div class="search-model-box">
                    <i class="fa fa-search"></i>
                    <input 
                        type="text" 
                        class="form-control search-model" 
                        placeholder="{{ __('messages.promotion.form.find_product_placeholder') }}"
                    >
                </div>
                <div class="search-list mt20">Loading...</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-white" data-dismiss="modal">Close</button>
                <button type="submit" name="create" value="create" class="btn btn-success confirm-product-promotion">{{ __('messages.promotion.form.confirm') }}</button>
            </div>
        </div>
    </div>
</div>