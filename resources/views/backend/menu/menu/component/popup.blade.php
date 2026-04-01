<div id="createMenuCatalogue" class="modal fade">
    <form action="" class="form create-menu-catalogue" method="">
       
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">×</span><span class="sr-only">Close</span></button>
                    <h4 class="modal-title">{{ __('content.configuration.menu.create_position_title') }}</h4>
                    <small class="font-bold">{{ __('content.configuration.menu.create_position_desc') }}</small>
                </div>
                <div class="modal-body">
                    <div class="form-error text-success"></div>
                    <div class="row">
                        <div class="col-lg-12 mb10">
                            <div class="text-bold">{{ __('content.configuration.menu.position_name') }}</div>
                            <input type="text" class="form-control" value="" name="name">
                            <div class="error name"></div>
                        </div>
                        <div class="col-lg-12 mb10">
                            <div class="text-bold">{{ __('content.configuration.menu.keyword') }}</div>
                            <input type="text" class="form-control" value="" name="keyword">
                            <div class="error keyword"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-white" data-dismiss="modal">Close</button>
                    <button type="submit" name="create" value="create" class="btn btn-primary">{{ __('content.configuration.save') }}</button>
                </div>
            </div>
        </div>
    </form>
</div>