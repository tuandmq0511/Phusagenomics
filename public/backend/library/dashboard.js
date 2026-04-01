(function($) {
	"use strict";
	var HT = {}; 
	
	// Lưu dữ liệu chart để khôi phục khi cần
	HT.chartData = {
		label: [],
		orderData: [],
		bookingData: []
	};
	
	// Lưu dữ liệu ban đầu (từ server khi load trang)
	HT.initialChartData = null;
	
	// Lưu chartType hiện tại
	HT.currentChartType = null;
    HT.selectedRange = {
        startDate: null,
        endDate: null
    };

    // Helper function để normalize data
    HT.normalizeChartData = (label, orderData, bookingData) => {
        // Đảm bảo label là array
        if(!label || !Array.isArray(label)){
            label = [];
        }
        
        // Đảm bảo orderData và bookingData là array
        if(!orderData || !Array.isArray(orderData)){
            orderData = [];
        }
        if(!bookingData || !Array.isArray(bookingData)){
            bookingData = [];
        }
        
        // Xác định độ dài tối đa của dữ liệu
        var maxLength = Math.max(label.length, orderData.length, bookingData.length);
        
        // Nếu không có label nhưng có dữ liệu, tạo label mặc định
        if(label.length === 0 && maxLength > 0){
            for(var i = 0; i < maxLength; i++){
                label.push('Item ' + (i + 1));
            }
        }
        
        // Đảm bảo tất cả mảng có cùng độ dài
        if(label.length < maxLength){
            for(var i = label.length; i < maxLength; i++){
                label.push('Item ' + (i + 1));
            }
        }
        if(orderData.length < maxLength){
            for(var i = orderData.length; i < maxLength; i++){
                orderData.push(0);
            }
        }
        if(bookingData.length < maxLength){
            for(var i = bookingData.length; i < maxLength; i++){
                bookingData.push(0);
            }
        }
        
        return {
            label: label,
            orderData: orderData,
            bookingData: bookingData
        };
    };

    HT.createChart = (label, orderData, bookingData) => {

        let canvas = document.getElementById('barChart')
        if(!canvas){
            // Canvas element không tồn tại, có thể script đang chạy trên trang không có chart
            return;
        }
        
        let ctx = canvas.getContext('2d')

        // Normalize data trước
        var normalized = HT.normalizeChartData(label, orderData, bookingData);
        label = normalized.label;
        orderData = normalized.orderData;
        bookingData = normalized.bookingData;

        // Lưu dữ liệu đã normalize vào biến global
        HT.chartData = {
            label: label,
            orderData: orderData,
            bookingData: bookingData
        };
        
        // Nếu chart đã tồn tại và hợp lệ, chỉ update data thay vì destroy
        if(window.myBarChart && window.myBarChart.data && window.myBarChart.data.datasets && window.myBarChart.data.datasets.length >= 2){
            try {
                // Thử update chart thay vì destroy
                window.myBarChart.data.labels = label;
                window.myBarChart.data.datasets[0].data = orderData;
                window.myBarChart.data.datasets[1].data = bookingData;
                window.myBarChart.update();
                return;
            } catch(e) {
                console.error('Error updating chart, will recreate:', e);
                // Nếu update fail, destroy và tạo lại
                try {
                    window.myBarChart.destroy();
                } catch(destroyError) {
                    // Ignore destroy error
                }
            }
        } else if(window.myBarChart){
            // Chart tồn tại nhưng không đúng cấu trúc, destroy và tạo lại
            try {
                window.myBarChart.destroy();
            } catch(destroyError) {
                // Ignore destroy error
            }
        }

        let datasets = [];
        
        // Thêm dataset cho Orders (luôn thêm)
        var i18n = window.dashboardI18n || {};
        datasets.push({
            label: i18n.order_revenue || "Doanh thu Orders",
            backgroundColor: 'rgba(26,179,148,0.5)',
            borderColor: "rgba(26,179,148,0.7)",
            pointBackgroundColor: "rgba(26,179,148,1)",
            pointBorderColor: "#fff",
            data: orderData
        });
        
        // Thêm dataset cho Bookings (luôn thêm)
        datasets.push({
            label: i18n.booking_revenue || "Doanh thu Bookings",
            backgroundColor: 'rgba(54,162,235,0.5)',
            borderColor: "rgba(54,162,235,0.7)",
            pointBackgroundColor: "rgba(54,162,235,1)",
            pointBorderColor: "#fff",
            data: bookingData
        });

        let chartData = {
            labels: label,
            datasets: datasets
        }

        let chartOption = {
            tooltips: {
              callbacks: {
                    label: function(tooltipItem, data) {
                        var value = tooltipItem.yLabel;
                        value = value.toString();
                        value = value.split(/(?=(?:...)*$)/);
                        value = value.join('.');
                        var cur = (window.dashboardI18n && window.dashboardI18n.currency) ? window.dashboardI18n.currency : 'VNĐ';
                        return data.datasets[tooltipItem.datasetIndex].label + ': ' + value + ' ' + cur;
                    }
              } 
            }, 
            scales: {
                yAxes: [{
                    ticks: {
                        beginAtZero:true,
                        userCallback: function(value, index, values) {
                            // Convert the number to a string and splite the string every 3 charaters from the end
                            value = value.toString();
                            value = value.split(/(?=(?:...)*$)/);
                            value = value.join('.');
                            return value;
                        }
                    }
                }],
                xAxes: [{
                    ticks: {
                    }
                }]
            }
        }

        window.myBarChart = new Chart(ctx, {type: 'bar', data: chartData, options:chartOption});
        
        // Lưu reference chart để có thể restore sau
        HT.currentChart = window.myBarChart;

    }
    
    // Hàm restore chart khi tab active lại
    HT.restoreChart = () => {
        if(!HT.chartData || (!HT.chartData.label.length && !HT.chartData.orderData.length && !HT.chartData.bookingData.length)){
            return;
        }
        
        let canvas = document.getElementById('barChart')
        if(!canvas){
            return;
        }
        
        // Kiểm tra xem chart có đang hiển thị và hợp lệ không
        if(!window.myBarChart || !window.myBarChart.canvas || !window.myBarChart.data || !window.myBarChart.data.datasets || window.myBarChart.data.datasets.length < 2){
            // Re-create chart nếu bị mất hoặc không hợp lệ
            HT.createChart(HT.chartData.label, HT.chartData.orderData, HT.chartData.bookingData);
        } else {
            // Chỉ update nếu chart vẫn tồn tại và hợp lệ
            try {
                window.myBarChart.data.labels = HT.chartData.label;
                if(window.myBarChart.data.datasets[0]){
                    window.myBarChart.data.datasets[0].data = HT.chartData.orderData;
                }
                if(window.myBarChart.data.datasets[1]){
                    window.myBarChart.data.datasets[1].data = HT.chartData.bookingData;
                }
                window.myBarChart.update('none'); // 'none' mode để tránh animation khi restore
            } catch(e) {
                console.error('Error updating chart on restore:', e);
                // Nếu update fail, recreate
                HT.createChart(HT.chartData.label, HT.chartData.orderData, HT.chartData.bookingData);
            }
        }
    }

    HT.changeChart = () => {
        $(document).on('click', '.chartButton', function(e){
            e.preventDefault()
            let button = $(this)
            let chartType = button.attr('data-chart')
            
            // Nếu click vào tab đang active, không làm gì
            if(button.hasClass('active') && HT.currentChartType == chartType){
                return;
            }
            
            $('.chartButton').removeClass('active')
            button.addClass('active')
            HT.currentChartType = chartType;
            if(chartType === 'range'){
                $('#chartRangeFilter').show();
                return;
            }
            $('#chartRangeFilter').hide();
            HT.callChart(chartType)
        })
    }

    HT.callChart = (chartType, extraData = {}) => {
        // Đảm bảo chartType là string để so sánh đúng
        chartType = String(chartType);
        
        // Nếu là tab "Biểu đồ năm" (chartType = 1) và có dữ liệu ban đầu, sử dụng dữ liệu ban đầu thay vì gọi AJAX
        if(chartType === '1' && HT.initialChartData && HT.initialChartData.label && HT.initialChartData.label.length > 0){
            HT.createChart(HT.initialChartData.label, HT.initialChartData.orderData, HT.initialChartData.bookingData);
            return;
        }
        
        $.ajax({
            type        : 'GET',
            url         :  'admin/ajax/order/chart',
            data		: Object.assign({
                chartType : chartType
            }, extraData),
            dataType    : 'json',
            success: function(response){
                // Đảm bảo response có dữ liệu hợp lệ
                if(!response){
                    console.error('No response from server');
                    // Nếu là tab "Biểu đồ năm" và có dữ liệu ban đầu, restore lại
                    if(chartType === '1' && HT.initialChartData){
                        HT.createChart(HT.initialChartData.label, HT.initialChartData.orderData, HT.initialChartData.bookingData);
                    }
                    return;
                }
                
                // Kiểm tra xem response có chứa orders và bookings riêng biệt không
                if(response.orders !== undefined && response.bookings !== undefined){
                    HT.createChart(response.label || [], response.orders || [], response.bookings || [])
                } else if(response.data !== undefined){
                    // Fallback cho trường hợp chỉ có data (tương thích ngược)
                    HT.createChart(response.label || [], response.data || [], [])
                } else {
                    // Nếu không có dữ liệu, vẫn tạo biểu đồ rỗng
                    // Nhưng nếu là tab "Biểu đồ năm", thử restore từ dữ liệu ban đầu
                    if(chartType === '1' && HT.initialChartData){
                        HT.createChart(HT.initialChartData.label, HT.initialChartData.orderData, HT.initialChartData.bookingData);
                    } else {
                        HT.createChart(response.label || [], [], [])
                    }
                }
            },
            error: function(xhr, status, error){
                console.error('Error loading chart data:', error);
                // Nếu có lỗi và là tab "Biểu đồ năm", restore từ dữ liệu ban đầu
                if(chartType === '1' && HT.initialChartData){
                    HT.createChart(HT.initialChartData.label, HT.initialChartData.orderData, HT.initialChartData.bookingData);
                }
            }
        });
    }

    HT.bindRangeFilter = () => {
        $(document).on('click', '#applyChartRange', function(e){
            e.preventDefault();
            const startDate = $('#chart-start-date').val();
            const endDate = $('#chart-end-date').val();

            if(!startDate || !endDate){
                alert('Vui lòng chọn đầy đủ Từ ngày và Đến ngày');
                return;
            }
            if(startDate > endDate){
                alert('Từ ngày phải nhỏ hơn hoặc bằng Đến ngày');
                return;
            }

            HT.selectedRange.startDate = startDate;
            HT.selectedRange.endDate = endDate;
            HT.currentChartType = 'range';
            HT.callChart('range', {
                startDate: startDate,
                endDate: endDate
            });
        });
    }
   
   
	$(document).ready(function(){
        
        // Đảm bảo label, orderData, bookingData là array hợp lệ
        // Khai báo biến trước khi sử dụng để tránh lỗi trong strict mode
        var label = typeof window.label !== 'undefined' ? window.label : [];
        var orderData = typeof window.orderData !== 'undefined' ? window.orderData : [];
        var bookingData = typeof window.bookingData !== 'undefined' ? window.bookingData : [];
        
        // Đảm bảo chúng là array
        if(!Array.isArray(label)){
            label = [];
        }
        if(!Array.isArray(orderData)){
            orderData = [];
        }
        if(!Array.isArray(bookingData)){
            bookingData = [];
        }
        
        // Lưu dữ liệu ban đầu để khôi phục khi quay lại tab "Biểu đồ năm"
        HT.initialChartData = {
            label: JSON.parse(JSON.stringify(label)),
            orderData: JSON.parse(JSON.stringify(orderData)),
            bookingData: JSON.parse(JSON.stringify(bookingData))
        };
        
        // Set chartType ban đầu là 1 (Biểu đồ năm)
        HT.currentChartType = '1';
        
        // Chỉ tạo chart nếu canvas element tồn tại
        let canvas = document.getElementById('barChart');
        if(canvas){
            // Kiểm tra xem có orderData và bookingData không
            if(typeof orderData !== 'undefined' && typeof bookingData !== 'undefined'){
                HT.createChart(label, orderData, bookingData)
            } else if(typeof data !== 'undefined'){
                // Fallback cho trường hợp chỉ có data (tương thích ngược)
                HT.createChart(label, data, [])
            } else {
                // Nếu không có dữ liệu nào, vẫn tạo biểu đồ với dữ liệu rỗng
                HT.createChart(label || [], orderData || [], bookingData || [])
            }
        }

        HT.changeChart();
        HT.bindRangeFilter();
        
        // Xử lý khi tab được active lại (Page Visibility API)
        document.addEventListener('visibilitychange', function() {
            if(!document.hidden){
                // Tab được active lại, restore chart sau một chút delay
                setTimeout(function(){
                    HT.restoreChart();
                }, 100);
            }
        });
        
        // Xử lý khi window được focus lại
        $(window).on('focus', function(){
            setTimeout(function(){
                HT.restoreChart();
            }, 100);
        });


	});

    

})(jQuery);
