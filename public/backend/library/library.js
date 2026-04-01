(function($) {
	"use strict";
	var HT = {}; 
    var _token = $('meta[name="csrf-token"]').attr('content');

    HT.switchery = () => {
        $('.js-switch').each(function(){
            // let _this = $(this)
            var switchery = new Switchery(this, { color: '#1AB394', size: 'small'});
        })
    }

    HT.select2 = () => {
        if($('.setupSelect2').length){
            $('.setupSelect2').select2();
        }
        
    }

    HT.sortui = () => {
        $( "#sortable" ).sortable();
		$( "#sortable" ).disableSelection();
    }

    HT.changeStatus = () => {
        // Chỉ attach event listener một lần bằng cách kiểm tra flag
        if (window.changeStatusHandlerAttached) {
            return;
        }
        window.changeStatusHandlerAttached = true;
        
        $(document).on('change', '.status', function(e){
            // Ngăn event propagation để tránh duplicate handler
            e.stopImmediatePropagation();
            
            let _this = $(this)
            
            // Kiểm tra xem đã được xử lý chưa để tránh duplicate
            if (_this.data('processing')) {
                return false;
            }
            
            // Đánh dấu đang xử lý
            _this.data('processing', true);
            
            let isChecked = _this.is(':checked')
            let field = _this.attr('data-field')
            
            // Xử lý riêng cho require_express_delivery: 1 = checked, 0 = unchecked
            // Các field khác: 2 = publish, 1 = unpublish
            let value = (field === 'require_express_delivery') 
                ? (isChecked ? 1 : 0) 
                : (isChecked ? 2 : 1)
            
            let option = {
                'value' : value,
                'modelId' : _this.attr('data-modelId') || _this.attr('data-modelid'),
                'model' : _this.attr('data-model'),
                'field' : field,
                '_token' : _token
            }

            // Disable checkbox trong lúc xử lý
            _this.prop('disabled', true);

            $.ajax({
                url: 'admin/ajax/dashboard/changeStatus', 
                type: 'POST', 
                data: option,
                dataType: 'json', 
                success: function(res) {
                    if(res.flag == true){
                        // Cập nhật value của input
                        _this.val(value)
                        // Hiển thị thông báo thành công (nếu có toastr)
                        if(typeof toastr !== 'undefined'){
                            toastr.success('Cập nhật trạng thái thành công');
                        }
                    } else {
                        // Revert checkbox nếu thất bại
                        _this.prop('checked', !isChecked)
                        let revertValue = (field === 'require_express_delivery') 
                            ? (isChecked ? 0 : 1) 
                            : (isChecked ? 1 : 2)
                        _this.val(revertValue)
                        // Hiển thị thông báo lỗi
                        if(typeof toastr !== 'undefined'){
                            toastr.error(res.error || 'Cập nhật trạng thái không thành công');
                        } else {
                            alert('Cập nhật trạng thái không thành công: ' + (res.error || ''));
                        }
                    }
                },
                error: function(jqXHR, textStatus, errorThrown) {
                    // Revert checkbox nếu có lỗi
                    _this.prop('checked', !isChecked)
                    let revertValue = (field === 'require_express_delivery') 
                        ? (isChecked ? 0 : 1) 
                        : (isChecked ? 1 : 2)
                    _this.val(revertValue)
                    
                    let errorMsg = 'Có lỗi xảy ra khi cập nhật trạng thái';
                    if(jqXHR.responseJSON && jqXHR.responseJSON.error){
                        errorMsg = jqXHR.responseJSON.error;
                    }
                    
                    if(typeof toastr !== 'undefined'){
                        toastr.error(errorMsg);
                    } else {
                        alert(errorMsg);
                    }
                    console.log('Lỗi: ' + textStatus + ' ' + errorThrown);
                },
                complete: function() {
                    // Re-enable checkbox sau khi hoàn thành
                    _this.prop('disabled', false);
                    // Xóa flag processing
                    _this.removeData('processing');
                }
            });

            e.preventDefault();
            return false;
        })
    }

    HT.changeStatusAll = () => {
        if($('.changeStatusAll').length){
            $(document).on('click', '.changeStatusAll', function(e){
                let _this = $(this)
                let id = []
                $('.checkBoxItem').each(function(){
                    let checkBox = $(this)
                    if(checkBox.prop('checked')){
                        id.push(checkBox.val())
                    }
                })

                let option = {
                    'value' : _this.attr('data-value'),
                    'model' : _this.attr('data-model'),
                    'field' : _this.attr('data-field'),
                    'id'    : id,
                    '_token' : _token
                }

                $.ajax({
                    url: 'admin/ajax/dashboard/changeStatusAll', 
                    type: 'POST', 
                    data: option,
                    dataType: 'json', 
                    success: function(res) {
                        if(res.flag == true){
                            let cssActive1 = 'background-color: rgb(26, 179, 148); border-color: rgb(26, 179, 148); box-shadow: rgb(26, 179, 148) 0px 0px 0px 16px inset; transition: border 0.4s ease 0s, box-shadow 0.4s ease 0s, background-color 1.2s ease 0s;';
                            let cssActive2 = 'left: 13px; background-color: rgb(255, 255, 255); transition: background-color 0.4s ease 0s, left 0.2s ease 0s;';
                            let cssUnActive = 'background-color: rgb(255, 255, 255); border-color: rgb(223, 223, 223); box-shadow: rgb(223, 223, 223) 0px 0px 0px 0px inset; transition: border 0.4s ease 0s, box-shadow 0.4s ease 0s;'
                            let cssUnActive2 = 'left: 0px; transition: background-color 0.4s ease 0s, left 0.2s ease 0s;'

                            for(let i = 0; i < id.length; i++){
                                if(option.value == 2){
                                    $('.js-switch-'+id[i]).find('span.switchery').attr('style', cssActive1).find('small').attr('style', cssActive2)
                                }else if(option.value == 1){
                                    $('.js-switch-'+id[i]).find('span.switchery').attr('style', cssUnActive).find('small').attr('style', cssUnActive2)
                                }
                            }
                        }
                    },
                    error: function(jqXHR, textStatus, errorThrown) {
                      
                      console.log('Lỗi: ' + textStatus + ' ' + errorThrown);
                    }
                });

                e.preventDefault()
            })
        }
    }

    HT.checkAll = () => {
        if($('#checkAll').length){
            $(document).on('click', '#checkAll', function(){
                let isChecked = $(this).prop('checked')
                $('.checkBoxItem').prop('checked', isChecked);
                $('.checkBoxItem').each(function(){
                    let _this = $(this)
                    HT.changeBackground(_this)
                })
            })
        }
    }

    HT.checkBoxItem = () => {
        if($('.checkBoxItem').length){
            $(document).on('click', '.checkBoxItem', function(){
                let _this = $(this)
                HT.changeBackground(_this)
                HT.allChecked()
            })
        }
    }

    HT.changeBackground = (object) => {
        let isChecked = object.prop('checked')
        if(isChecked){
            object.closest('tr').addClass('active-bg')
        }else{
            object.closest('tr').removeClass('active-bg')
        }
    }

    HT.allChecked = () => {
        let allChecked = $('.checkBoxItem:checked').length === $('.checkBoxItem').length;
        $('#checkAll').prop('checked', allChecked);
    }

    HT.int = () => {
        $(document).on('change keyup blur', '.int', function(){
            let _this = $(this)
            let value = _this.val()
            if(value === ''){
                $(this).val('0')
            }
            value = value.replace(/\./gi, "")
            _this.val(HT.addCommas(value))
            if(isNaN(value)){
                _this.val('0')
            }
        })

        $(document).on('keydown', '.int', function(e){
            let _this = $(this)
            let data = _this.val()
            if(data == 0){
                let unicode = e.keyCode || e.which;
                if(unicode != 190){
                    _this.val('')
                }
            }
        })
    }



    HT.addCommas = (nStr) => { 
        nStr = String(nStr);
        nStr = nStr.replace(/\./gi, "");
        let str ='';
        for (let i = nStr.length; i > 0; i -= 3){
            let a = ( (i-3) < 0 ) ? 0 : (i-3);
            str= nStr.slice(a,i) + '.' + str;
        }
        str= str.slice(0,str.length-1);
        return str;
    }

    HT.setupDatepicker = () => {
        if($('.datepicker').length){
            $('.datepicker').datetimepicker({
                timepicker:true,
                format:'d/m/Y H:i',
                minDate:new Date(),
            });
        }
        
    }


    HT.setupDateRangePicker = () => {
        if($('.rangepicker').length > 0){
            $('.rangepicker').daterangepicker({
                timePicker: true,
                locale: {
                    format: 'dd-mm-yy'
                }
            })
        }
    }

    HT.updateOrder = () => {
        // Hàm chung để cập nhật order
        const updateOrderValue = (inputElement, newValue) => {
            let orderValue = parseInt(newValue) || 0;
            let modelId = inputElement.attr('data-id');
            let model = inputElement.attr('data-model');

            if(!modelId || !model){
                return;
            }

            let option = {
                'value' : orderValue,
                'modelId' : modelId,
                'model' : model,
                'field' : 'order',
                '_token' : _token
            }

            $.ajax({
                url: 'admin/ajax/dashboard/updateOrder', 
                type: 'POST', 
                data: option,
                dataType: 'json', 
                success: function(res) {
                    if(res.flag == true){
                        // Cập nhật giá trị trong input
                        inputElement.val(orderValue);
                        console.log('Cập nhật thứ tự thành công');
                    } else {
                        alert('Cập nhật thứ tự không thành công');
                    }
                },
                error: function(jqXHR, textStatus, errorThrown) {
                    console.log('Lỗi: ' + textStatus + ' ' + errorThrown);
                    alert('Có lỗi xảy ra khi cập nhật thứ tự');
                }
            });
        }

        // Xử lý khi blur khỏi input
        $(document).on('blur', '.sort-order', function(e){
            let _this = $(this)
            let orderValue = parseInt(_this.val()) || 0;
            updateOrderValue(_this, orderValue);
        })

        // Xử lý khi click nút tăng order
        $(document).on('click', '.sort-order-up', function(e){
            e.preventDefault();
            let _this = $(this);
            let modelId = _this.attr('data-id');
            let model = _this.attr('data-model');
            
            // Tìm input order tương ứng
            let inputElement = $('.sort-order[data-id="' + modelId + '"][data-model="' + model + '"]');
            let currentValue = parseInt(inputElement.val()) || 0;
            let newValue = currentValue + 1;
            
            updateOrderValue(inputElement, newValue);
        })

        // Xử lý khi click nút giảm order
        $(document).on('click', '.sort-order-down', function(e){
            e.preventDefault();
            let _this = $(this);
            let modelId = _this.attr('data-id');
            let model = _this.attr('data-model');
            
            // Tìm input order tương ứng
            let inputElement = $('.sort-order[data-id="' + modelId + '"][data-model="' + model + '"]');
            let currentValue = parseInt(inputElement.val()) || 0;
            let newValue = Math.max(0, currentValue - 1); // Đảm bảo không âm
            
            updateOrderValue(inputElement, newValue);
        })
    }
    
    

	$(document).ready(function(){
        HT.switchery()
        HT.select2()
        HT.changeStatus()
        HT.checkAll()
        HT.checkBoxItem()
        HT.allChecked()
        HT.changeStatusAll()
        HT.sortui()
        HT.int()
        HT.setupDatepicker()
        HT.setupDateRangePicker()
        HT.updateOrder()
        
	});

})(jQuery);


addCommas = (nStr) => { 
    nStr = String(nStr);
    nStr = nStr.replace(/\./gi, "");
    let str ='';
    for (let i = nStr.length; i > 0; i -= 3){
        let a = ( (i-3) < 0 ) ? 0 : (i-3);
        str= nStr.slice(a,i) + '.' + str;
    }
    str= str.slice(0,str.length-1);
    return str;
}