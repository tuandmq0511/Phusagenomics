@extends('frontend.homepage.layout')
@section('content')
<div class="profile-container pt20 pb20" main-content>
    <div class="uk-container uk-container-center">
        <div class="uk-grid uk-grid-medium">
            <div class="uk-width-large-1-5">
                @include('frontend.auth.agency.components.sidebar')
            </div>
            <div class="uk-width-large-4-5">
                <div class="panel-head">
                    <h2 class="heading-2">{{ app()->getLocale() === 'en' ? 'Delete project information' : 'Xóa thông tin công trình' }}</h2>
                    <div class="description">
                        {{ app()->getLocale() === 'en' ? 'Manage detailed information for project lists at Omega Deco' : 'Quản lý thông tin chi tiết danh sách các công trình tại Omega Deco' }}
                    </div>
                </div>
                <div class="panel-profile">
                    @include('backend.dashboard.component.formError')
                    <form action="{{ route('agency.construction.destroy', $construct->id) }}" method="post" class="box">
                        @csrf
                        @method('DELETE')
                        <div class="panel-wrapper">
                            <div class="row">
                                <div class="col-lg-5">
                                    <div class="panel-head">
                                        <div class="panel-title">{{ app()->getLocale() === 'en' ? 'General information' : 'Thông tin chung' }}</div>
                                        <div class="panel-description">
                                            <p>{{ app()->getLocale() === 'en' ? 'You are about to delete project:' : 'Bạn đang muốn xóa công trình :' }} {{ $construct->name }}</p>
                                            <p>{{ app()->getLocale() === 'en' ? 'Note: Information cannot be restored after deletion. Please make sure you want to perform this action.' : 'Lưu ý: Không thể khôi phục thông tin  sau khi xóa. Hãy chắc chắn bạn muốn thực hiện chức năng này' }}</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-7">
                                    <div class="ibox">
                                        <div class="ibox-content">
                                            <div class="row mb15">
                                                <div class="col-lg-12">
                                                    <div class="form-row">
                                                        <label for="" class="control-label text-left">{{ app()->getLocale() === 'en' ? 'Project name' : 'Tên công trình' }}</label>
                                                        <input 
                                                            type="text"
                                                            name="name"
                                                            value="{{ old('name', ($construct->name) ?? '' ) }}"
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
                        
                           
                        </div>
                        <div class="text-right mb15">
                            <button class="btn btn-danger" type="submit" name="send" value="send">{{ app()->getLocale() === 'en' ? 'Delete data' : 'Xóa dữ liệu' }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
