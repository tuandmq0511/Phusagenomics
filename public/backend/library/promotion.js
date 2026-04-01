(function($) {
	"use strict";
	var HT = {}; 
    const I18N = window.promotionI18n || {};
    const T = (key, fallback) => I18N[key] ?? fallback;
    var typingTimer;
    var doneTyingInterval = 500; // 1s

    $.fn.elExist = function () {
        return this.length > 0
    }

    HT.promotionNeverEnd = () => {
        $(document).on('change', '#neverEnd', function(){
            let _this = $(this)
            let isChecked = _this.prop('checked')
            if(isChecked){
                $('input[name=endDate]').val('').attr('disabled', true)
            }else{
                let endDate = $('input[name=startDate]').val()
                $('input[name=endDate]').val(endDate).attr('disabled', false)
            }
        })
    }

    HT.promotionSource = () => {
        $(document).on('click', '.chooseSource', function(){
            let _this = $(this)
            let flag = (_this.attr('id') == 'allSource') ? true : false;
            if(flag){
                _this.parents('.ibox-content').find('.source-wrapper').remove()
            }else{
                $.ajax({
                    url: 'ajax/source/getAllSource', 
                    type: 'GET', 
                    // data: option,
                    dataType: 'json', 
                    success: function(res) {
                        let sourceData = res.data
                        if(!$('.source-wrapper').length){
                            let sourceHtml = HT.renderPromotionSource(sourceData).prop('outerHTML')
                            _this.parents('.ibox-content').append(sourceHtml)
                            HT.promotionMultipleSelect2()
                        } 
                    },
                });


                
            }
        })
    }

    HT.renderPromotionSource = (sourceData) => {
        
        let wrapper = $('<div>').addClass('source-wrapper')
        // if(sourceData.length){
            let select = $('<select>')
                        .addClass('multipleSelect2')
                        .attr('name', 'sourceValue[]')
                        .attr('multiple', true)
            
            for(let i = 0; i < sourceData.length; i++ ){
                let option = $('<option>').attr('value', sourceData[i].id).text(sourceData[i].name)
                select.append(option)
            }
            wrapper.append(select)
        // }
        return wrapper
    }

    HT.chooseCustomerCondition = () => {
        $(document).on('change', '.chooseApply', function(){
            let _this = $(this)
            let id = _this.attr('id')
            if(id === 'allApply'){
                _this.parents('.ibox-content').find('.apply-wrapper').remove()
            }else{
                let applyHtml = HT.renderApplyCondition().prop('outerHTML')
                _this.parents('.ibox-content').append(applyHtml)
                HT.promotionMultipleSelect2()
            }
        })
    }
    
    HT.renderApplyCondition = () => {

        let applyConditionData = JSON.parse($('.applyStatusList').val())
        let wrapper = $('<div>').addClass('apply-wrapper')
        let wrapperContionItem = $('<div>').addClass('wrapper-condition')
        if(applyConditionData.length){
            let select = $('<select>')
                        .addClass('multipleSelect2 conditionItem')
                        .attr('name', 'applyValue[]')
                        .attr('multiple', true)
            
            for(let i = 0; i < applyConditionData.length; i++ ){
                let option = $('<option>').attr('value', applyConditionData[i].id).text(applyConditionData[i].name)
                select.append(option)
            }
            wrapper.append(select)
            wrapper.append(wrapperContionItem)
        }
        return wrapper 
    }

    HT.chooseApplyItem = () => {
        $(document).on('change', '.conditionItem', function(){
            let _this  = $(this)
            let condition = {
                value: _this.val(),
                label: _this.select2('data')
            }


            $('.wrapperConditionItem').each(function(){
                let _item = $(this)
                let itemClass = _item.attr('class').split(' ')[2]
                if(condition.value.includes(itemClass) == false){
                    _item.remove()
                }
            })

            for(let i = 0; i < condition.value.length; i++){
                let value = condition.value[i]
                HT.createConditionItem(value, condition.label[i].text)
            }
        })
    }

    HT.checkConditionItemSet = () => {
        let checkedValue = $('.conditionItemSelected').val()
        if(checkedValue.length && $('.conditionItem').length){
            checkedValue = JSON.parse(checkedValue)
            $('.conditionItem').val(checkedValue).trigger('change')
        }
    }

    HT.createConditionItem = (value, label) => {
        if(!$('.wrapper-condition').find('.' + value).elExist()){
            $.ajax({
                url: 'ajax/dashboard/getPromotionConditionValue', 
                type: 'GET', 
                data: {
                    value: value
                },
                dataType: 'json', 
                success: function(res) {
                    let optionData = res.data
                    let conditionItem = $('<div>').addClass('wrapperConditionItem mt10 '+ value)
                    let conditionHiddenInput = $('.condition_input_' + value)
                    let conditionHiddenInputValue = []
                    if(conditionHiddenInput.length){
                        conditionHiddenInputValue = JSON.parse(conditionHiddenInput.val())
                    }
                    
                    let select = $('<select>')
                                    .addClass('multipleSelect2 objectItem')
                                    .attr('name', value + "[]")
                                    .attr('multiple', true)
                    for(let i = 0; i < optionData.length; i++){
                        let option = $('<option>').attr('value', optionData[i].id)
                                                    .text(optionData[i].text)
                        select.append(option)
                    }
                    select.val(conditionHiddenInputValue).trigger('change')
                    

                    const conditionLabel = HT.createConditionLabel(label, value)
                    conditionItem.append(conditionLabel)
                    conditionItem.append(select)
            
                   
                    $('.wrapper-condition').append(conditionItem)
                    HT.promotionMultipleSelect2()
                },
            });
        } 
    }

    HT.createConditionLabel = (label, value) => {

        // let deleteButton = $('<div>').addClass('delete').html('<svg data-icon="TrashSolidLarge" aria-hidden="true" focusable="false" width="15" height="16" viewBox="0 0 15 16" class="bem-Svg" style="display: block;"><path fill="currentColor" d="M2 14a1 1 0 001 1h9a1 1 0 001-1V6H2v8zM13 2h-3a1 1 0 01-1-1H6a1 1 0 01-1 1H1v2h13V2h-1z"></path></svg>').attr('data-condition-item', value)

        let conditionLabel = $('<div>').addClass('conditionLabel').text(label)

        let flex = $('<div>').addClass('uk-flex uk-flex-middle uk-flex-space-between')

        let wrapperBox = $('<div>').addClass('mb5')
        flex.append(conditionLabel)
        wrapperBox.append(flex)
        return wrapperBox.prop('outerHTML')
        
    }

    // HT.deleteCondition = () => {
    //     $(document).on('click', '.wrapperConditionItem .delete', function(){
    //         let _this = $(this)
    //         let unSelectedValue = _this.attr('data-condition-item')
    //         let selectedItem = $('.conditionItem').val()
    //         let indexOf = selectedItem.indexOf(unSelectedValue)
    //         if(indexOf !== -1){
    //             selectedItem.splice(selectedItem, indexOf)
    //         }

    //         console.log(selectedItem);

    //         // $('.conditionItem').val(unSelectedValue).trigger('change')
    //     })
    // }

   
    HT.promotionMultipleSelect2 = () => {
        $('.multipleSelect2').select2({
            // minimumInputLength: 2,
            placeholder: T('multi_select_placeholder', 'Click vào ô để lựa chọn...'),
            closeOnSelect: true
            // ajax: {
            //     url: 'ajax/attribute/getAttribute',
            //     type: 'GET',
            //     dataType: 'json',
            //     deley: 250,
            //     data: function (params){
            //         return {
            //             search: params.term,
            //             option: option,
            //         }
            //     },
            //     processResults: function(data){
            //         return {
            //             results: data.items
            //         }
            //     },
            //     cache: true
              
            //   }
        });
    }


    HT.btnJs100 = () => {
        $(document).on('click', '.btn-js-100', function(){
            let _button = $(this)
            let trLastChild = $('.order_amount_range').find('tbody tr:last-child')
            let newTo = parseInt(trLastChild.find('.order_amount_range_to input').val().replace(/\./g, ''))


            let $tr = $('<tr>')
            let tdList = [
                {
                    class: 'order_amount_range_from td-range',
                    name: 'promotion_order_amount_range[amountFrom][]', 
                    value: addCommas(parseInt(newTo) + 1), 
                },
                {
                    class: 'order_amount_range_to td-range',
                    name: 'promotion_order_amount_range[amountTo][]', 
                    value: 0, 
                },
            ]


            for(let i = 0; i < tdList.length; i++){
                let $td = $('<td>', { class: tdList[i].class })
                let $input = $('<input>')
                                .addClass('form-control int')
                                .attr('name', tdList[i].name)
                                .attr('value', tdList[i].value)

                $td.append($input)
                $tr.append($td)
            }

            let $discountTd = $('<td>').addClass('discountType')
            $discountTd.append(
                $('<div>', { class: 'uk-flex uk-flex-middle'}).append(
                    $('<input>', {
                        type: 'text',
                        name: 'promotion_order_amount_range[amountValue][]',
                        class: 'form-control int',
                        placeholder: 0,
                        value: 0
                    })
                ).append(
                    $('<select>', {
                        class: 'multipleSelect2'
                    })
                    .attr('name', 'promotion_order_amount_range[amountType][]')
                    .append( $('<option>', {value: 'cash', text: T('currency_vnd_symbol', 'đ')}) )
                    .append( $('<option>', {value: 'percent', text: '%'}) )
                )
            )
            $tr.append($discountTd)
            let deleteButton = $('<td>').append(
                $('<div>', {
                    class: 'delete-some-item delete-order-amount-range-condition'
                }).append('<svg data-icon="TrashSolidLarge" aria-hidden="true" focusable="false" width="15" height="16" viewBox="0 0 15 16" class="bem-Svg" style="display: block;"><path fill="currentColor" d="M2 14a1 1 0 001 1h9a1 1 0 001-1V6H2v8zM13 2h-3a1 1 0 01-1-1H6a1 1 0 01-1 1H1v2h13V2h-1z"></path></svg>')
            )
            $tr.append(deleteButton)

            $('.order_amount_range table tbody').append($tr)
            HT.promotionMultipleSelect2()
        })
    }

    HT.deleteAmountRangeCondition = () => {
        $(document).on('click','.delete-order-amount-range-condition', function(){
            let _this = $(this)
            _this.parents('tr').remove()
        })
    }

    HT.renderOrderRangeConditionContainer = () => {

        
        
        $(document).on('change', '.promotionMethod', function(){
            let _this = $(this)
            let option = _this.val()
            console.log(option)
            switch (option) {
                case "order_amount_range":
                    HT.renderOrderAmountRange()
                    break;
                case "product_and_quantity":
                    HT.renderProductAndQuantity()
                    break;
                case "voucher":
                    HT.renderVoucher()
                    break;
                // case "product_quantity_range":
                //     console.log("product_quantity_range");
                //     break;
                // case "goods_discount_by_quantity":
                //     console.log("goods_discount_by_quantity");
                //     break;
                default:
                    HT.removePromotionContainer()
            }
        })

        let method = $('.preload_promotionMethod').val()
        if(method.length && typeof method !== 'undefined'){
            console.log(123);
            $('.promotionMethod').val(method).trigger('change')
        }
    }


    HT.removePromotionContainer = () => {
        $('.promotion-container').html('')
    }

    HT.renderOrderAmountRange = () => {
        let $tr = ''
        let order_amount_range = JSON.parse($('.input_order_amount_range').val()) || {
            amountFrom: ['0'],
            amountTo: ['0'],
            amountValue: ['0'],
            amountType: ['cash'],
        }

        for(let i = 0 ; i < order_amount_range.amountFrom.length; i++){
            let $amountFrom = order_amount_range.amountFrom[i]
            let $amountTo = order_amount_range.amountTo[i]
            let $amountType = order_amount_range.amountType[i]
            let $amountValue = order_amount_range.amountValue[i]

            $tr += `<tr>
                <td class="order_amount_range_from td-range">
                    <input 
                        type="text"
                        name="promotion_order_amount_range[amountFrom][]"
                        class="form-control int"
                        placeholder="0"
                        value="${$amountFrom}"
                    >
                </td>
                <td class="order_amount_range_to td-range">
                    <input 
                        type="text"
                        name="promotion_order_amount_range[amountTo][]"
                        class="form-control int"
                        placeholder="0"
                        value="${$amountTo}"
                    >
                </td>
                <td class="discountType">
                    <div class="uk-flex uk-flex-middle">
                        <input 
                            type="text"
                            name="promotion_order_amount_range[amountValue][]"
                            class="form-control int"
                            placeholder="0"
                            value="${$amountValue}"
                        >
                        <select name="promotion_order_amount_range[amountType][]" class="multipleSelect2" id="">
                            <option value="cash" ${ ($amountType == 'cash') ? 'selected' : '' }>${T('currency_vnd_symbol', 'đ')}</option>
                            <option value="percent" ${ ($amountType == 'percent') ? 'selected' : '' }>%</option>
                        </select>
                    </div>
                </td>
                <td>
                    <div class="delete-some-item delete-order-amount-range-condition"><svg data-icon="TrashSolidLarge" aria-hidden="true" focusable="false" width="15" height="16" viewBox="0 0 15 16" class="bem-Svg" style="display: block;"><path fill="currentColor" d="M2 14a1 1 0 001 1h9a1 1 0 001-1V6H2v8zM13 2h-3a1 1 0 01-1-1H6a1 1 0 01-1 1H1v2h13V2h-1z"></path></svg></div>
                </td>
            </tr>`
        }

        let html = `<div class="order_amount_range">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th class="text-right">${T('amount_from', 'Giá trị từ')}</th>
                        <th class="text-right">${T('amount_to', 'Giá trị đến')}</th>
                        <th class="text-right">${T('discount', 'Chiết khấu')}</th>
                        <th class="text-right"></th>
                    </tr>
                </thead>
                <tbody>
                    ${$tr}
                </tbody>
            </table>
            <button class="btn btn-success btn-custom btn-js-100" value="" type="button">${T('add_condition', 'Thêm điều kiện')}</button>
        </div>`
        HT.renderPromionalContainer(html)
    }

    HT.renderProductAndQuantity = () => {
        let selectData = JSON.parse($('.input-product-and-quantity').val())
        let selectHtml = ''
        let moduleType = $('.preload_select-product-and-quantity').val()
        
        for(let key in selectData){
            selectHtml += '<option '+ ((moduleType.length && typeof moduleType !== 'undefined' && moduleType == key) ? 'selected' : '') +'  value="'+key+'"> '+selectData[key]+' </option>'
        }

        let preloadData = JSON.parse($('.input_product_and_quantity').val()) || {
            quantity: ['1'],
            maxDiscountValue: ['0'],
            discountValue: ['0'],
            discountType: ['cash'],
        }
        let html = `<div class="product_and_quantity">
            <div class="choose-module mt20">
                <div class="fix-label" style="color:blue;" for="">${T('apply_product', 'Sản phẩm áp dụng')}</div>
                <select name="module_type" id="" class="multipleSelect2 select-product-and-quantity">
                    ${selectHtml}
                </select>
            </div>
            <table class="table table-striped mt20">
                <thead>
                    <tr>
                        <th class="text-right" style="width:400px;max-width:400px;">${T('buy_product', 'Sản phẩm mua')}</th>
                        <th class="text-right" style="width:80px">${T('minimum', 'Tối thiểu')}</th>
                        <th class="text-right">${T('promotion_limit', 'Giới hạn KM')}</th>
                        <th class="text-right">${T('discount', 'Chiết khấu')}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="chooseProductPromotionTd">
                            <div 
                                class="product-quantity"
                                data-toggle="modal" 
                                data-target="#findProduct" 
                            >
                                <div class="boxWrapper">
                                    <div class="boxSearchIcon">
                                        <i class="fa fa-search"></i>
                                    </div>   
                                    <div class="boxSearchInput fixGrid6">
                                        <p>${T('search_by_name_or_code', 'Tìm theo tên, mã sản phẩm')}</p>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <input 
                                type="text"
                                name="product_and_quantity[quantity]"
                                class="form-control int"
                                value="${preloadData.quantity}"
                            >
                        </td>
                        <td class="order_amount_range_to td-range">
                            <input 
                                type="text"
                                name="product_and_quantity[maxDiscountValue]"
                                class="form-control int"
                                placeholder="0"
                                value="${preloadData.maxDiscountValue}"
                            >
                        </td>
                        <td class="discountType">
                            <div class="uk-flex uk-flex-middle">
                                <input 
                                    type="text"
                                    name="product_and_quantity[discountValue]"
                                    class="form-control int"
                                    placeholder="0"
                                    value="${preloadData.discountValue}"
                                >
                                <select name="product_and_quantity[discountType]" class="multipleSelect2" id="">
                                <option value="cash" ${ (preloadData.discountType == 'cash') ? 'selected' : '' }>${T('currency_vnd_symbol', 'đ')}</option>
                                <option value="percent" ${ (preloadData.discountType == 'percent') ? 'selected' : '' }>%</option>
                                </select>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>`

        
        HT.renderPromionalContainer(html)
    }

    HT.renderVoucher = () => {
        let preloadData = JSON.parse($('.input_voucher').val()) || {
            discountValue: ['0'],
            discountType: ['percent'],
            maxDiscountValue: ['0'],
            usage_limit: ['0'],
            used_count: ['0']
        }

        let html = `<div class="voucher">
            <div class="row">
                <div class="col-lg-6">
                    <div class="form-row">
                        <label class="control-label text-left">${T('discount_value', 'Giá trị giảm giá')} <span class="text-danger">(*)</span></label>
                        <input 
                            type="text"
                            name="voucher[discountValue]"
                            class="form-control int voucher-discount-value"
                            placeholder="0"
                            value="${preloadData.discountValue[0]}"
                            required
                        >
                        <div class="invalid-feedback">${T('discount_value_positive', 'Giá trị giảm giá phải là số dương')}</div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="form-row">
                        <label class="control-label text-left">${T('discount_type', 'Loại giảm giá')} <span class="text-danger">(*)</span></label>
                        <select name="voucher[discountType]" class="multipleSelect2 voucher-discount-type">
                            <option value="percent" ${ (preloadData.discountType[0] == 'percent') ? 'selected' : '' }>${T('discount_type_percent', 'Phần trăm (%)')}</option>
                            <option value="cash" ${ (preloadData.discountType[0] == 'cash') ? 'selected' : '' }>${T('discount_type_cash', 'Số tiền cố định (đ)')}</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-6">
                    <div class="form-row">
                        <label class="control-label text-left">${T('max_discount_value', 'Giới hạn giảm giá tối đa (đ)')}</label>
                        <input 
                            type="text"
                            name="voucher[maxDiscountValue]"
                            class="form-control int voucher-max-discount"
                            placeholder="${T('max_discount_placeholder', '0 (không giới hạn)')}"
                            value="${preloadData.maxDiscountValue[0]}"
                        >
                        <small class="text-muted">${T('max_discount_hint', 'Chỉ áp dụng khi chọn giảm theo phần trăm')}</small>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="form-row">
                        <label class="control-label text-left">${T('usage_limit', 'Số lần sử dụng tối đa')}</label>
                        <input 
                            type="text"
                            name="voucher[usage_limit]"
                            class="form-control int voucher-usage-limit"
                            placeholder="${T('usage_limit_placeholder', '0 (không giới hạn)')}"
                            value="${preloadData.usage_limit[0]}"
                        >
                        <small class="text-muted">${T('usage_limit_hint', 'Để trống hoặc 0 = không giới hạn')}</small>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-6">
                    <div class="form-row">
                        <label class="control-label text-left">${T('used_count', 'Số lần đã sử dụng')}</label>
                        <input 
                            type="text"
                            name="voucher[used_count]"
                            class="form-control int"
                            placeholder="0"
                            value="${preloadData.used_count[0]}"
                            readonly
                        >
                        <small class="text-muted">${T('used_count_hint', 'Hệ thống tự động cập nhật')}</small>
                    </div>
                </div>
            </div>
        </div>`

        HT.renderPromionalContainer(html)
        HT.initVoucherValidation()
    }

    HT.initVoucherValidation = () => {
        // Validation cho discount value
        $(document).on('blur', '.voucher-discount-value', function() {
            let value = $(this).val()
            if (!value || isNaN(value) || parseFloat(value) <= 0) {
                $(this).addClass('is-invalid')
                $(this).siblings('.invalid-feedback').show()
            } else {
                $(this).removeClass('is-invalid')
                $(this).siblings('.invalid-feedback').hide()
            }
        })

        // Validation cho max discount value khi là percent
        $(document).on('change', '.voucher-discount-type', function() {
            let type = $(this).val()
            let maxDiscountInput = $('.voucher-max-discount')
            
            if (type === 'percent') {
                maxDiscountInput.prop('disabled', false)
                maxDiscountInput.siblings('small').show()
            } else {
                maxDiscountInput.prop('disabled', true)
                maxDiscountInput.siblings('small').hide()
            }
        })

        // Validation cho usage limit
        $(document).on('blur', '.voucher-usage-limit', function() {
            let value = $(this).val()
            if (value && (isNaN(value) || parseFloat(value) < 0)) {
                $(this).addClass('is-invalid')
            } else {
                $(this).removeClass('is-invalid')
            }
        })

        // Trigger change event cho discount type
        $('.voucher-discount-type').trigger('change')
    }

    HT.renderPromionalContainer = (html) => {
        $('.promotion-container').html(html)
        HT.promotionMultipleSelect2()
    }

    HT.loadProduct = (option) => {
        $.ajax({
            url: 'ajax/product/loadProductPromotion', 
            type: 'GET', 
            data: option,
            dataType: 'json', 
            success: function(res) {
                HT.fillToObjectList(res)
            },
        });
    }

    HT.getPaginationMenu = () => {
        $(document).on('click', '.page-link', function(e){
            e.preventDefault()
            let _this = $(this)
            let option = {
                model: $('.select-product-and-quantity').val(),
                page: _this.text(),
                keyword : $('.search-model').val()
            }
            HT.loadProduct(option)
        })
    }

    HT.productQuantityListProduct = () => {
        $(document).on('click', '.product-quantity', function(e){
            e.preventDefault()
            let option = {
                model: $('.select-product-and-quantity').val(),
            }
            HT.loadProduct(option)
        })
    }

    HT.fillToObjectList = (data) => {
        switch (data.model) {
            case "Product":
                HT.fillProductToList(data.objects)
                break;
            case "ProductCatalogue":
                HT.fillProductCatalogueToList(data.objects)
                break;
        }
    }

    HT.fillProductCatalogueToList = (object) => {
        let html = ''
        if(object.data.length){
            let model = $('.select-product-and-quantity').val() 
            for(let i = 0; i < object.data.length; i++){
                let name = object.data[i].name
                let id = object.data[i].id
                let classBox = model + '_' + id
                let isChecked = ($('.boxWrapper .'+classBox+'').length ) ? true : false

                html += ` <div class="search-object-item" data-productid="${id}" data-name="${name}">
                <div class="uk-flex uk-flex-middle uk-flex-space-between">
                    <div class="object-info">
                        <div class="uk-flex uk-flex-middle">
                            <input 
                                type="checkbox"
                                name=""
                                value="${id}"
                                class="input-checkbox"
                                ${ (isChecked) ? 'checked' : '' }
                            >
                            <div class="object-name">
                                <div class="name" style="margin:0 0 0 5px">${name}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>`
           }
        }
        html = html + HT.paginationLinks(object.links).prop('outerHTML')
        
        $('.search-list').html(html)
    }

    HT.fillProductToList = (object) => {
        let html = ''
        if(object.data.length){
            let model = $('.select-product-and-quantity').val() 
            for(let i = 0; i < object.data.length; i++){
                let image = object.data[i].image
                let name = object.data[i].variant_name
                let product_variant_id = object.data[i].product_variant_id
                let product_id = object.data[i].id
                let inventory = (typeof  object.data.inventory != 'undefined') ? inventory : 0
                let couldSell = (typeof  object.data.couldSell != 'undefined') ? couldSell : 0
                let sku = object.data[i].sku
                let price = object.data[i].price
                let classBox = model + '_' + product_id + '_' + product_variant_id
                let isChecked = ($('.boxWrapper .'+classBox+'').length ) ? true : false
                let uuid = object.data[i].uuid

                html += ` <div 
                    class="search-object-item" 
                    data-productid="${product_id}" 
                    data-variant_id="${product_variant_id}" 
                    data-name="${name}" 
                    data-uuid="${uuid}"
                >
                <div class="uk-flex uk-flex-middle uk-flex-space-between">
                    <div class="object-info">
                        <div class="uk-flex uk-flex-middle">
                            <input 
                                type="checkbox"
                                name=""
                                value="${product_id+'_'+product_variant_id}"
                                class="input-checkbox"
                                ${ (isChecked) ? 'checked' : '' }
                            >
                            <span class="image img-scaledown">
                                <img src="${image}" alt="">
                            </span>
                            <div class="object-name">
                                <div class="name">${name}</div>
                                <div class="jscode">${T('product_code', 'Mã SP')}: ${sku}</div>
                            </div>
                        </div>
                    </div>
                    <div class="object-extra-info">
                        <div class="price">${addCommas(price)}</div>
                        <div class="object-inventory">
                            <div class="uk-flex uk-flex-middle">
                                <span class="text-1">${T('inventory', 'Tồn kho')}:</span>
                                <span class="text-value">${inventory}</span>
                                <span class="text-1 slash">|</span>
                                <span class="text-value">${T('can_sell', 'Có thể bán')}: ${couldSell}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>`
           }
        }
        html = html + HT.paginationLinks(object.links).prop('outerHTML')
        
        $('.search-list').html(html)
    }

    HT.changePromotionMethod = () => {
        $(document).on('change', '.select-product-and-quantity', function(){
            $('.fixGrid6').remove()
            objectChoose = []
        })
    }

    HT.paginationLinks = (links) => {
        let nav = $('<nav>')
        if(links.length > 3){
            let paginationUl = $('<ul>').addClass('pagination')
            $.each(links, function(index, link){
                let liClass = 'page-item'
                if(link.active){
                    liClass += ' active disabled'
                }else if(!link.url){
                    liClass += ' disabled'
                }
    
                let li = $('<li>').addClass(liClass)
                if(link.label == 'pagination.previous'){
                    let span = $('<span>').addClass('page-link').attr('aria-hidden', true).html('‹')
                    li.append(span)
                }else if(link.label == 'pagination.next'){
                    let span = $('<a>').addClass('page-link').attr('aria-hidden', true).html('›')
                    li.append(span)
                }else if(link.url){
                    let a = $('<a>').addClass('page-link').text(link.label).attr('href', link.url).attr('data-page', link.label)
                    li.append(a)
                }
                paginationUl.append(li)
            })  
            nav.append(paginationUl)
        }
        return nav
    }

    HT.searchObject = () => {
        $(document).on('keyup', '.search-model', function(e){
            let _this = $(this)
            let keyword = _this.val()
            let option = {
                model: $('.select-product-and-quantity').val(),
                keyword : keyword
            }
            clearTimeout(typingTimer);
            typingTimer = setTimeout(function(){
                HT.loadProduct(option)
               
            }, doneTyingInterval)
        })
    }


    var objectChoose = []
    HT.chooseProductPromotion = () => {
        $(document).on('click', '.search-object-item', function(e){
            e.preventDefault()
            let _this = $(this)
            let isChecked = _this.find('input[type=checkbox]').prop('checked')
            let objectItem = {
                product_id: _this.attr('data-productid'),
                product_variant_id: _this.attr('data-variant_id'),
                name: _this.attr('data-name'),
                uuid: _this.attr('data-uuid')
            }
            if(isChecked){
                objectChoose = objectChoose.filter(item => item.product_id !== objectItem.product_id)
                _this.find('input[type=checkbox]').prop('checked', false)
            }else{
                objectChoose.push(objectItem)
                _this.find('input[type=checkbox]').prop('checked', true)
            }

        })
    }

    HT.confirmProductPromotion = () => {

        let preloadObject =  JSON.parse($('.input_object').val()) || {
            id: [],
            product_variant_id: [],
            name: [],
            variant_uuid: [],
        }

        console.log(preloadObject);

        let objectArray = []
        if(preloadObject.id && preloadObject.id.length > 0){
            objectArray = preloadObject.id.map((id, index) => ({
                product_id: id || 'null',
                product_variant_id: preloadObject.product_variant_id[index] || 'null',
                name: preloadObject.name[index] || 'null', 
                uuid: preloadObject.variant_uuid[index] || 'null',
            }))
        }
        
        if(objectArray.length && typeof objectArray !== 'undefined'){
            let preloadHtml = HT.renderBoxWrapper(objectArray)
            HT.checkFixGrid(preloadHtml)
        }
        $(document).on('click', '.confirm-product-promotion', function(e){
           
            
            let html = HT.renderBoxWrapper(objectChoose)
            HT.checkFixGrid(html)
            $('#findProduct').modal('hide')
        })
    }

    HT.renderBoxWrapper = (objectData) => {

        console.log(objectData)

        let html = ''
        let model = $('.select-product-and-quantity').val()
        if(objectData.length){
            for(let i = 0; i < objectData.length; i++){
                let { product_id, product_variant_id, name, uuid } = objectData[i]
                let classBox = `${model}_${product_id}_${product_variant_id}`
                if(!$(`.boxWrapper .${classBox}`).length){
                    html += `<div class="fixGrid6 ${classBox}">
                        <div class="goods-item">
                            <a class="goods-item-name" title="${name}">${name}</a>
                            <button class="delete-goods-item">
                                <svg viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" width="20" height="20" font-size="20"><path d="m12.667 4.273-.94-.94L8 7.06 4.273 3.333l-.94.94L7.06 8l-3.727 3.727.94.94L8 8.94l3.727 3.727.94-.94L8.94 8l3.727-3.727Z" fill="currentColor"></path></svg>
                            </button>
                            <div class="hidden">
                                <input name="object[id][]" value="${product_id}">
                                <input name="object[product_variant_id][]" value="${product_variant_id}">
                                <input name="object[variant_uuid][]" value="${uuid}">
                                <input name="object[name][]" value="${name}">
                            </div>
                        </div>
                    </div>`
                }
            }
        }
        return html
    }

    HT.checkFixGrid = (html) => {
        if($('.fixGrid6').elExist){
           $('.boxSearchIcon').remove()
           $('.boxWrapper').prepend(html)
        }else{
            $('.fixGrid6').remove()
            $('.boxWrapper').prepend(HT.boxSearchIcon())
        }
    }

    HT.boxSearchIcon = () => {
        return `<div class="boxSearchIcon">
            <i class="fa fa-search"></i>
        </div>`
    }

    HT.deleteGoodsItem = () => {
        $(document).on('click', '.delete-goods-item', function(e){
            e.stopPropagation()
            let _button = $(this)
            _button.parents('.fixGrid6').remove()
        })
    }

    
   
	$(document).ready(function(){
        HT.promotionNeverEnd()
        HT.promotionSource()
        HT.promotionMultipleSelect2()
        HT.chooseCustomerCondition()
        HT.chooseApplyItem()
        // HT.deleteCondition()
        HT.btnJs100()
        HT.deleteAmountRangeCondition()
        HT.renderOrderRangeConditionContainer()
        HT.productQuantityListProduct()
        HT.getPaginationMenu()
        HT.searchObject()
        HT.chooseProductPromotion()
        HT.confirmProductPromotion()
        HT.deleteGoodsItem()
        HT.changePromotionMethod()
        HT.checkConditionItemSet()
	});


})(jQuery);
