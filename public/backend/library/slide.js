(function($) {
	"use strict";
	var HT = {}; 
    var counter = 1;
    var _token = $('meta[name="csrf-token"]').attr('content');
    var I18N = window.slideI18n || {};
    var T = function(key, fallback){
        return (I18N[key] !== undefined && I18N[key] !== null && I18N[key] !== '') ? I18N[key] : fallback;
    }

    HT.addSlide = (type) => {
        $(document).on('click', '.addSlide', function(e){
            e.preventDefault()
            let mediaType = $(this).data('type') || 'image';
            let ckfinderType = mediaType === 'video' ? 'Video' : 'Images';
            
            var finder = new CKFinder();
            finder.resourceType = ckfinderType;
            finder.selectActionFunction = function( fileUrl, data, allFiles ) {
                let html = ''
                for(var i = 0; i < allFiles.length; i++){
                    let media = allFiles[i].url
                    html += HT.renderSlideItemHtml(media, mediaType)
                }

                $('.slide-list').append(html)
                HT.checkSlideNotification()
            }
            finder.popup();
        })
    }

    HT.checkSlideNotification = () => {
        let slideItem = $('.slide-item')
        if(slideItem.length){
            $('.slide-notification').hide()
        }else{
            $('.slide-notification').show()
        }
    }

    HT.renderSlideItemHtml = (media, type = 'image') => {
       let tab_1 = "tab-" + counter
       let tab_2 = "tab-" + (counter + 1)

        let mediaHtml = '';
        let inputName = '';
        let badgeHtml = '';
        
        if(type === 'video') {
            mediaHtml = `
                <div class="video-placeholder">
                    <i class="fa fa-play-circle fa-3x"></i>
                    <p>Video</p>
                </div>`;
            inputName = 'slide[video][]';
            badgeHtml = '<span class="media-type-badge video">VIDEO</span>';
        } else {
            mediaHtml = `<img src="${media}" alt="">`;
            inputName = 'slide[image][]';
            badgeHtml = '<span class="media-type-badge">IMG</span>';
        }

        let html = `
        <div class="col-lg-12 ui-state-default">
            <div class="slide-item mb20">
                <div class="row custom-row">
                    <div class="col-lg-3 mb-10">
                        <span class="slide-${type} img-cover">
                            ${mediaHtml}
                            <input type="hidden" name="${inputName}" value="${media}">
                            <span class="deleteSlide btn btn-danger"><i class="fa fa-trash"></i></span>
                            <span class="select-image" data-type="${type}">${type === 'video' ? T('select_video', 'Select video') : T('select_image', 'Select image')}</span>
                            ${badgeHtml}
                        </span>
                    </div>
                    <div class="col-lg-9">
                        <div class="tabs-container">
                            <ul class="nav nav-tabs">
                                <li class="active"><a data-toggle="tab" href="#${tab_1}" aria-expanded="true"> ${T('general_info', 'General information')}</a></li>
                                <li class=""><a data-toggle="tab" href="#${tab_2}" aria-expanded="false">SEO</a></li>
                            </ul>
                            <div class="tab-content">
                                <div id="${tab_1}" class="tab-pane active">
                                    <div class="panel-body">
                                        <div class="label-text mb5">${T('description', 'Description')}</div>
                                        <div class="form-row mb10">
                                            <textarea name="slide[${type === 'video' ? 'video_' : ''}description][]" class="form-control"></textarea>
                                        </div>
                                        <div class="form-row form-row-url">
                                            <input 
                                                type="text" 
                                                name="slide[${type === 'video' ? 'video_' : ''}canonical][]" 
                                                class="form-control"
                                                placeholder="URL"
                                            >
                                            <div class="overlay">
                                                <div class="uk-flex uk-flex-middle">
                                                    <label for="input_${tab_1}">${T('open_new_tab', 'Open in new tab')}</label>
                                                    <input 
                                                        type="checkbox"
                                                        name="slide[${type === 'video' ? 'video_' : ''}window][]"
                                                        value="_blank"
                                                        id="input_${tab_1}"
                                                    >
                                                </div>
                                            </div>
                                        </div>
                                        ${type === 'video' ? `
                                        <div class="label-text mb5 mt12">${T('video_poster', 'Poster (Thumbnail)')}</div>
                                        <div class="form-row form-row-url">
                                            <input 
                                                type="text" 
                                                name="slide[video_poster][]" 
                                                class="form-control"
                                                placeholder="${T('thumbnail_path', 'Thumbnail image path')}"
                                            >
                                            <button type="button" class="btn btn-sm btn-info select-image" data-type="image" data-target="slide[video_poster][]">${T('select_image', 'Select image')}</button>
                                        </div>` : ''}
                                    </div>
                                </div>
                                <div id="${tab_2}" class="tab-pane">
                                    <div class="panel-body">
                                        <div class="label-text mb5">${type === 'video' ? T('video_title', 'Video title') : T('image_title', 'Image title')}</div>
                                        <div class="form-row form-row-url slide-seo-tab">
                                            <input 
                                                type="text" 
                                                name="slide[${type === 'video' ? 'video_' : ''}name][]" 
                                                class="form-control"
                                                placeholder="${type === 'video' ? T('video_title', 'Video title') : T('image_title', 'Image title')}"
                                            >
                                        </div>
                                        <div class="label-text mb5 mt12">${type === 'video' ? T('video_description', 'Video description') : T('image_description', 'Image description')}</div>
                                        <div class="form-row form-row-url slide-seo-tab">
                                            <input 
                                                type="text" 
                                                name="slide[${type === 'video' ? 'video_' : ''}alt][]" 
                                                class="form-control"
                                                placeholder="${type === 'video' ? T('video_description', 'Video description') : T('image_description', 'Image description')}"
                                            >
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
        `

        counter += 2

        return html
    }


    HT.deleteSlide = () => {
        $(document).on('click', '.deleteSlide', function(){
            let _this = $(this)
            _this.parents('.ui-state-default').remove()
            HT.checkSlideNotification()
        })
    }

    HT.selectImage = (type) => {
        $(document).on('click', '.select-image', function(e){
            e.preventDefault()
            let _this = $(this);
            let mediaType = _this.data('type') || 'image';
            let targetField = _this.data('target');
            let ckfinderType = mediaType === 'video' ? 'Video' : 'Images';
            
            // Tìm container cha (slide-image hoặc slide-video) để giới hạn phạm vi tìm kiếm
            let container = _this.closest('.slide-image, .slide-video');
            
            var finder = new CKFinder();
            finder.resourceType = ckfinderType;
            finder.selectActionFunction = function( fileUrl, data) {
                let media = fileUrl
                
                if(targetField) {
                    // Xử lý cho poster thumbnail - tìm input trong cùng slide-item
                    let slideItem = _this.closest('.slide-item');
                    slideItem.find('input[name="' + targetField + '"]').val(media);
                } else {
                    // Xử lý cho media chính - chỉ cập nhật trong container hiện tại
                    if(mediaType === 'video') {
                        container.find('.video-placeholder').remove();
                        let img = container.find('img');
                        if(img.length === 0) {
                            _this.before(`<img src="${media}" alt="Video thumbnail">`);
                        } else {
                            img.attr('src', media);
                        }
                    } else {
                        // Cập nhật img trong cùng container
                        container.find('img').attr('src', media);
                    }
                    // Cập nhật input trong cùng container với name phù hợp
                    let inputName = mediaType === 'video' ? 'slide[video][]' : 'slide[image][]';
                    container.find('input[name="' + inputName + '"]').val(media);
                }
            }
            finder.popup();
        })
    }


    HT.changeImageOrder = () => {
        $('.table-slide').sortable({
            start: function(event, ui) {
                // Xử lý sự kiện khi bắt đầu kéo phần tử
            },
            stop: function(event, ui) {
                // Xử lý sự kiện khi kết thúc kéo phần tử
            },
            update: function(event, ui) {
                let data = []

                ui.item.parent('.sortui').find('.ui-state-default').each(function(){
                    let _this = $(this)
                    let itemData = {
                        id: _this.find('input[name="slide[id][]"]').val(),
                        image: _this.find('input[name="slide[image][]"]').val(),
                        name: _this.find('input[name="slide[name][]"]').val(),
                        alt: _this.find('input[name="slide[alt][]"]').val(),
                        description: _this.find('input[name="slide[description][]"]').val(),
                        canonical: _this.find('input[name="slide[canonical][]"]').val(),
                        window: _this.find('input[name="slide[window][]"]').val()
                    }

                    data.push(itemData)

                })

                $.ajax({
                    url: 'ajax/slide/order', 
                    type: 'POST', 
                    data: {
                        payload: data,
                        _token: _token
                    },
                    dataType: 'json', 
                    success: function(res) {
                        console.log(res)
                    },
                });
            }
        });
    }

   
	$(document).ready(function(){
        HT.addSlide()
        HT.deleteSlide()
        HT.selectImage()
        HT.changeImageOrder()
        
      
	});

    

})(jQuery);
