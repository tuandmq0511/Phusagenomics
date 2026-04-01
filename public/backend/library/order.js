(function($) {
	"use strict";
	var HT = {}; 
    var _token = $('meta[name="csrf-token"]').attr('content');

    function obT(key, fallback) {
        var o = (typeof window !== 'undefined' && (window.orderBackendI18n || window.orderCreateI18n)) ? (window.orderBackendI18n || window.orderCreateI18n) : {};
        var v = o[key];
        return (v !== undefined && v !== '') ? v : (fallback !== undefined ? fallback : key);
    }


    HT.select2 = () => {
        $('.setupSelect2').select2();
    }

    HT.autoSubmitFilter = () => {
        // Auto submit form when filter dropdowns change
        $(document).on('change', '.filter-wrapper select.setupSelect2', function(){
            $(this).closest('form').submit();
        });
        
        // Auto submit form when perpage changes
        $(document).on('change', '.perpage select', function(){
            $(this).closest('form').submit();
        });
        
        // Auto submit form when keyword search button is clicked
        $(document).on('click', '.search-btn', function(e){
            e.preventDefault();
            $(this).closest('form').submit();
        });
        
        // Auto submit form when Enter key is pressed in keyword input
        $(document).on('keypress', '.keyword-input', function(e){
            if(e.which === 13) { // Enter key
                e.preventDefault();
                $(this).closest('form').submit();
            }
        });
    }

    HT.loadCity = (province_id) => {
        if(province_id != ''){
            $(".province").val(province_id).trigger('change');
        }
    }

    HT.editOrder = () => {
        $(document).on('click', '.edit-order', function(){
            let _this = $(this)
            let target = _this.attr('data-target')
            let html = ''
            let originalHtml = _this.parents('.ibox').find('.ibox-content').html()
            if(target === 'description'){
                html = HT.renderDescriptionOrder(_this)
            }else if(target == 'customerInfo'){
                html = HT.renderCustomerOrderInformation()
                setTimeout(() => {
                    HT.select2();
                }, 0)
            }

            _this.parents('.ibox').find('.ibox-content').html(html)
            HT.changeEditToCancle(_this, originalHtml)
        })
    }

    HT.changeEditToCancle = (_this, originalHtml) => {
        let encodedHtml = btoa(encodeURIComponent(originalHtml.trim()));
        _this.html(obT('cancel_edit', 'Hủy bỏ')).removeClass('edit-order').addClass('cancle-edit').attr('data-html', encodedHtml)
    }

    HT.cancleEdit = () => {
        $(document).on('click', '.cancle-edit', function(){
            let _this = $(this);
            let originalHtml = decodeURIComponent(atob(_this.attr('data-html')))
            _this.html(obT('edit', 'Sửa')).removeClass('cancle-edit').addClass('edit-order')
            _this.parents('.ibox').find('.ibox-content').html(originalHtml)
        })
    }

    HT.renderCustomerOrderInformation = () => {

        let data = {
            fullname : $('.fullname').text(),
            email : $('.email').text(),
            phone: $('.phone').text(),
            address: $('.address').text(),
            ward_id: $('.ward_id').val(),
            district_id: $('.district_id').val(),
            province_id: $('.province_id').val(),
        }

        let html = `
            <div class="row mb15">
                <div class="col-lg-12">
                    <div class="form-row">
                        <label for="">Họ Tên</label>
                        <input type="text" name="fullname" value="${data.fullname}" class="form-control">
                    </div>
                </div>
            </div>
            <div class="row mb15">
                <div class="col-lg-12">
                    <div class="form-row">
                        <label for="">Email</label>
                        <input type="text" name="email" value="${data.email}" class="form-control">
                    </div>
                </div>
            </div>
            <div class="row mb15">
                <div class="col-lg-12">
                    <div class="form-row">
                        <label for="">Số điện thoại</label>
                        <input type="text" name="phone" value="${data.phone}" class="form-control">
                    </div>
                </div>
            </div>
            <div class="row mb15">
                <div class="col-lg-12">
                    <div class="form-row">
                        <label for="">Địa chỉ</label>
                        <input type="text" name="address" value="${data.address}" class="form-control">
                    </div>
                </div>
            </div>
            <div class="row mb15">
                <div class="col-lg-12">
                    <div class="form-row">
                        <label for="">Thành Phố</label>
                        <select name="province_id" class="setupSelect2 province location" data-target="districts">
                            <option>[Chọn Thành Phố]</option>
                            ${HT.provincesList(data.province_id)}
                        </select>
                    </div>
                </div>
            </div>
            <div class="row mb15">
                <div class="col-lg-12">
                    <div class="form-row">
                        <label for="">Quận/Huyện</label>
                        <select name="district_id" class="setupSelect2 districts location" data-target="wards">
                            <option>[Chọn Quận/Huyện]</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="row mb15">
                <div class="col-lg-12">
                    <div class="form-row">
                        <label for="">Phường Xã</label>
                        <select name="province_id" class="setupSelect2 wards">
                            <option>[Chọn Phường/Xã]</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="row mb15">
                <div class="col-lg-12">
                    <div class="form-row">
                       <button class="button confirm active saveCustomer">${obT('btn_save_changes', 'Save changes')}</button>
                    </div>
                </div>
            </div>
        `

        setTimeout(() => {
            HT.loadCity(data.province_id)
        }, 0)
        return  html;
    }

    HT.provincesList = () => {
        let html = ''
        for(let i = 0; i < provinces.length; i++){
            html += '<option value="'+provinces[i].id+'">'+provinces[i].name+'</option>'
        }
        return html
    }

    HT.renderDescriptionOrder = (_this) => {

        let inputValue = _this.parents('.ibox').find('.ibox-content').text().trim()

        return '<input class="form-control ajax-edit" name="description"  data-field="description" value="'+inputValue+'" data-description="'+inputValue+'">';
    }

    HT.updateDescription = () => {
        $(document).on('change', '.ajax-edit', function(){

            let _this = $(this)
            let field = _this.attr('data-field')
            let value = _this.val()
            let option = {
                id: $('.orderId').val(),
                payload: {
                    [field]: value
                },
                _token: _token
            }

            HT.ajaxUpdateOrderInfo(option, _this)
        })
    }

    HT.getLocation = () => {
        $(document).on('change', '.location', function(){
            let _this = $(this)
            let option = {
                'data' : {
                    'location_id' : _this.val(),
                },
                'target' : _this.attr('data-target')
            }


            HT.sendDataTogetLocation(option)
            
        })
    }

    HT.sendDataTogetLocation = (option) => {

        let district_id = $('.district_id').val()
        let ward_id = $('.ward_id').val()
        $.ajax({
            url: 'ajax/location/getLocation', 
            type: 'GET', 
            data: option,
            dataType: 'json', 
            success: function(res) {

               $('.'+option.target).html(res.html)

                if(district_id != '' && option.target == 'districts'){
                    $('.districts').val(district_id).trigger('change')
                }
        
                if(ward_id != '' && option.target == 'wards'){
                    $('.wards').val(ward_id).trigger('change')
                }
              
            }
        });
    }


    HT.ajaxUpdateOrderInfo = (option, _this) => {
        $.ajax({
            url: 'ajax/order/update', 
            type: 'POST', 
            data: option,
            dataType: 'json', 
            success: function(res) {
                if(res.error == 10){
                    if(_this.parents('.ibox').find('.cancle-edit').attr('data-target') == 'description'){
                        HT.renderDescriptionHtml(option.payload, _this.parents('.ibox'));
                    }else if(_this.parents('.ibox').find('.cancle-edit').attr('data-target') == 'customerInfo'){
                        HT.renderCustomerInfoHtml(res);
                    }
                }
            },
        });
    }

    HT.renderCustomerInfoHtml = (res) => {
        console.log(res);
        let html = `
            <div class="customer-line">
                <strong>N:</strong>
                <span class="fullname">${res.order.fullname}</span>
            </div>
            <div class="customer-line">
                <strong>E:</strong>
                <span class="email">${res.order.email}</span>
            </div>
            <div class="customer-line">
                <strong>P:</strong>
                <span class="phone">${res.order.phone}</span>
            </div>
            <div class="customer-line">
                <strong>A:</strong>
                <span class="address">${res.order.address}</span>
            </div>
            <div class="customer-line">
                <strong>P:</strong>
                ${res.order.ward_name}
                
            </div>
            <div class="customer-line">
                <strong>Q:</strong>
                ${res.order.district_name}
                
            </div>
            <div class="customer-line">
                <strong>T:</strong>
                ${res.order.province_name}
            </div>
        `
        $('.order-customer-information').html(html)
        $('.ward_id').val(res.order.ward_id)
        $('.district_id').val(res.order.district_id)
        $('.province_id').val(res.order.province_id)

        $('.order-customer-information').parents('.ibox').find('.cancle-edit').removeClass('cancle-edit').addClass('edit-order').attr('data-html','').html(obT('edit', 'Sửa'))
    }

    HT.renderDescriptionHtml = (payload, target) => {
        target.find('.ibox-content').html(payload.description)
        target.find('.cancle-edit').removeClass('cancle-edit').addClass('edit-order').attr('data-html','').html(obT('edit', 'Sửa'))
    }


    HT.saveCustomer = () => {
        $(document).on('click', '.saveCustomer', function(){
            let _this = $(this)
            let option = {
                id: $('.orderId').val(),
                payload: {
                    fullname: $('input[name=fullname]').val(),
                    email: $('input[name=email]').val(),
                    phone: $('input[name=phone]').val(),
                    address: $('input[name=address]').val(),
                    ward_id: $('.wards').val(),
                    district_id: $('.districts').val(),
                    province_id: $('.province').val(),
                },
                _token: _token
            }
            HT.ajaxUpdateOrderInfo(option, _this)
        })
    }

    HT.updateField = () => {
        $(document).on('click', '.updateField', function(){
            let _this = $(this)
            let option = {
                payload: {
                    [_this.attr('data-field')] : _this.attr('data-value')
                },
                id: $('.orderId').val(),
                _token: _token
            }

            // HT.createOrderConfirmSection(_this)

            $.ajax({
                url: 'ajax/order/update', 
                type: 'POST', 
                data: option,
                dataType: 'json', 
                success: function(res) {
                    if(res.error == 10){
                        HT.createOrderConfirmSection(_this)
                    }
                },
            });
        })
    }

    HT.updateBadge = () => {
        $(document).on('change', '.updateBadge', function(){
            let _this = $(this)
            let option = {
                payload: {
                    [_this.attr('data-field')] : _this.val()
                },
                id: _this.parents('tr').find('.checkBoxItem').val(),
                _token: _token
            }

            let confirmStatus = _this.parents('tr').find('.confirm').val()
            // console.log(confirmStatus);
            toastr.clear()
            if(confirmStatus != 'pending'){
                $.ajax({
                    url: 'ajax/order/update', 
                    type: 'POST', 
                    data: option,
                    dataType: 'json', 
                    success: function(res) {
                        if(res.error === 10){
                            toastr.success('Cập nhật trạng thái thành công', 'Thông báo từ hệ thống!')
                        }else{
                            toastr.error('Có vấn đề xảy ra! Hãy thử lại', 'Thông báo từ hệ thống!')
                        }
                    },
                });
            }else{
                // let originalStatus = _this.siblings('.changeOrderStatus').val()
                toastr.error('Bạn Phải xác nhận đơn hàng trước khi thực hiện cập nhật này', 'Thông báo từ hệ thống!')
            }
        })
    }

    HT.createOrderConfirmSection = (_this) => {


        let button = `<button class="button updateField" data-field="confirm" data-value="cancle" data-title="${obT('data_title_cancelled_order', 'ORDER PAYMENT CANCELLED')}">${obT('btn_cancel_order', 'Cancel order')}</button>`
        let correctImage = 'backend/img/correct.png'

        $('.confirm-box').find('img').attr('src', BASE_URL + correctImage)
        $('.isConfirm').html(_this.attr('data-title'))

        if(_this.attr('data-value') == 'confirm'){
            $('.confirm-block').html(obT('status_confirmed', 'Confirmed'))
            $('.cancle-block').html(button)
        }

        if(_this.attr('data-value') == 'cancle'){
           _this.parents('.cancle-block').html(obT('status_order_cancelled', 'Order cancelled'))
        }

        
    }

	$(document).ready(function(){
       HT.select2()
       HT.editOrder()
       HT.updateDescription()
       HT.cancleEdit()
       HT.getLocation()
       HT.saveCustomer()
       HT.updateField()
       HT.updateBadge()
       HT.autoSubmitFilter()
	});

})(jQuery);

