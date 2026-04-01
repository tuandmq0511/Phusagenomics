@include('backend.dashboard.component.breadcrumb', ['title' => $config['seo']['create']['title']])

<form action="{{ route('review.destroy', $review->id) }}" method="post" class="box">
    @csrf
    @method('DELETE')
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row">
            <div class="col-lg-5">
                <div class="panel-head">
                    <div class="panel-title">{{ __('content.review.delete_title') }}</div>
                    <div class="panel-description">
                        <p>{{ __('content.review.delete_desc') }}</p>
                        <p>{{ __('content.review.delete_warning') }}</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="ibox">
                    <div class="ibox-content">
                        <div class="row mb15">
                            <div class="col-lg-12">
                                 <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('content.review.customer') }} <span class="text-danger">(*)</span></label>
                                    <input 
                                        type="text"
                                        name="fullname"
                                        value="{{ old('fullname', ($review->fullname) ?? '' ) }}"
                                        class="form-control"
                                        placeholder=""
                                        autocomplete="off"
                                        readonly
                                    >
                                </div>
                                <br>
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('content.review.rating') }}<span class="text-danger">(*)</span></label>
                                    <input 
                                        type="text"
                                        name="score"
                                        value="{{ old('score', ($review->score) ?? '' ) }} {{ __('content.review.rating_suffix') }}"
                                        class="form-control"
                                        placeholder=""
                                        autocomplete="off"
                                        readonly
                                    >
                                </div>
                                <br>
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('content.review.review_content') }} <span class="text-danger">(*)</span></label>
                                    <input 
                                        type="text"
                                        name="description"
                                        value="{{ old('description', ($review->description) ?? '' ) }}"
                                        class="form-control"
                                        placeholder=""
                                        autocomplete="off"
                                        readonly
                                    >
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
       
        <div class="text-right mb15">
            <button class="btn btn-danger" type="submit" name="send" value="send">{{ __('content.review.delete_button') }}</button>
        </div>
    </div>
</form>
