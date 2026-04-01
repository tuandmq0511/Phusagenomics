(function($) {
	"use strict";
	var HT = {};
	
	// Khai báo mặc định cho các biến location để tránh lỗi ReferenceError
	if (typeof province_id === 'undefined') {
		var province_id = '';
	}
	if (typeof ward_id === 'undefined') {
		var ward_id = '';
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
        // Use absolute URL to avoid path issues
        var baseUrl = window.location.origin;
        var url = baseUrl + '/ajax/location/getLocation';
        
        // Check if location_id is valid
        if (!option.data || !option.data.location_id || option.data.location_id === '' || option.data.location_id === '0') {
            // Clear target if no location selected
            if (option.target) {
                $('.'+option.target).html('<option value="">[Chọn Phường/Xã]</option>');
            }
            return;
        }
        
        $.ajax({
            url: url, 
            type: 'GET', 
            data: option,
            dataType: 'json', 
            success: function(res) {
                if (res && res.html) {
                    $('.'+option.target).html(res.html);

                    // Auto-select ward if ward_id is set
                    if(typeof ward_id !== 'undefined' && ward_id != '' && option.target == 'wards'){
                        $('.wards').val(ward_id);
                    }

                    // Also handle payment_wards and shipping_wards
                    if(typeof ward_id !== 'undefined' && ward_id != '' && option.target == 'payment_wards'){
                        $('.payment_wards').val(ward_id);
                    }

                    if(typeof ward_id !== 'undefined' && ward_id != '' && option.target == 'shipping_wards'){
                        $('.shipping_wards').val(ward_id);
                    }
                } else {
                    console.error('Invalid response from server');
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                console.error('Lỗi khi load địa điểm: ' + textStatus + ' ' + errorThrown);
                console.error('URL: ' + url);
                console.error('Data: ', option);
                // Show user-friendly error
                if (option.target) {
                    $('.'+option.target).html('<option value="">[Lỗi khi tải dữ liệu]</option>');
                }
            }
        });
    }

    HT.loadCity = () => {
        if(typeof province_id !== 'undefined' && province_id != ''){
            $(".province").val(province_id).trigger('change');
        }
    }

    

	$(document).ready(function(){
        HT.getLocation();
        HT.loadCity();
	});

})(jQuery);