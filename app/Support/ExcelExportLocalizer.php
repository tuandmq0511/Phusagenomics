<?php

namespace App\Support;

class ExcelExportLocalizer
{
    public static function localizeText(string $content): string
    {
        $locale = app()->getLocale();
        if (!in_array($locale, ['en', 'en_US', 'en-GB'], true)) {
            return $content;
        }

        $map = [
            'BẢNG BÁO GIÁ' => 'QUOTATION',
            'BANG BAO GIA' => 'QUOTATION',
            'Thông tin khách hàng' => 'Customer information',
            'Thông tin khách hàng:' => 'Customer information:',
            'Xuất hóa đơn VAT' => 'VAT invoice',
            'Xuất hóa đơn VAT:' => 'VAT invoice:',
            'Tên đăng ký thuế' => 'Registered tax name',
            'Địa chỉ đăng ký hóa đơn' => 'Invoice registration address',
            'Địa chỉ xuất hóa đơn' => 'Invoice address',
            'Địa chỉ xuất hóa đơn:' => 'Invoice address:',
            'Mã số thuế' => 'Tax ID',
            'Mã số thuế:' => 'Tax ID:',
            'Họ và tên:' => 'Full name:',
            'Số điện thoại:' => 'Phone:',
            'Cơ quan / tổ chức:' => 'Organization:',
            'Địa chỉ:' => 'Address:',
            'Phường/Xã:' => 'Ward:',
            'Tỉnh/Thành phố:' => 'Province/City:',
            'Họ và tên người nhận:' => 'Recipient name:',
            'Số điện thoại người nhận:' => 'Recipient phone:',
            'Cơ quan / tổ chức người nhận:' => 'Recipient organization:',
            'Địa chỉ người nhận:' => 'Recipient address:',
            'Phường/Xã:' => 'Ward:',
            'Tỉnh/Thành phố:' => 'Province/City:',
            'Chuỗi trình tự (5\' - 3\')' => 'Sequence (5\' - 3\')',
            'Chuỗi trình tự' => 'Sequence',
            'Lượng giao hàng' => 'Delivery quantity',
            'Chuỗi trình tự/' => 'Sequence/',
            'Đơn giá' => 'Unit price',
            'Đơn giá ' => 'Unit price ',
            'Thành tiền (VNĐ)' => 'Amount (VND)',
            'Thành tiền' => 'Amount',
            'Tiền hàng' => 'Goods amount',
            'Còn lại' => 'Remaining',
            'Quý khách vui lòng thanh toán trước ngày' => 'Please complete payment before',
            'Người lập' => 'Prepared by',
            'THÔNG TIN ĐƠN HÀNG' => 'ORDER INFORMATION',
            'Danh sách chi tiết các Oligo' => 'Oligo details list',
            'Chi tiết sản phẩm' => 'Product details',
            'Tổng thành tiền:' => 'Total amount:',
            'Gồm các PO:' => 'PO list:',
            'Mã đơn hàng:' => 'Order code:',
            'Thời gian đặt hàng' => 'Order time',
            'Người đặt hàng' => 'Orderer',
            'Người nhận hàng' => 'Recipient',
            'Thông tin khác' => 'Other information',
            'Tên đăng ký thuế' => 'Registered tax name',
            'Địa chỉ đăng ký thuế' => 'Registered tax address',
            'Mã số thuế' => 'Tax ID',
            'Điện thoại' => 'Phone',
            'Cơ quan' => 'Organization',
            'Địa chỉ' => 'Address',
            'Email' => 'Email',
            'Hình thức thanh toán' => 'Payment method',
            'Tổng phí giao hàng' => 'Shipping fee',
            'GHI CHÚ:' => 'NOTE:',
            'Đơn giá' => 'Unit price',
            'Phụ phí' => 'Surcharge',
            'Thành tiền' => 'Amount',
            'Số lượng' => 'Qty',
            'Loại Oligo' => 'Oligo type',
            'Dạng Oligo' => 'Oligo form',
            'Tùy chỉnh' => 'Customization',
            'Chuỗi trình tự' => 'Sequence',
            'Độ dài' => 'Length',
            'Khối lượng' => 'Weight',
            'Mô tả' => 'Description',
            'ĐVT' => 'UoM',
            'STT' => 'No.',
            'Tên' => 'Name',
            'Khách hàng' => 'Customer',
            'Mã PO' => 'PO code',
            'Loại sản phẩm' => 'Product type',
            'Trạng thái' => 'Status',
            'Phương thức' => 'Method',
            'Đã xác nhận' => 'Confirmed',
            'Chưa xử lý' => 'Unprocessed',
            'Công nợ' => 'Debt',
            'Mới đặt' => 'New order',
            'Đã hủy' => 'Cancelled',
            'Đang xử lý' => 'Processing',
            'Đã hoàn thành' => 'Completed',
            'Đang giao hàng' => 'Shipping',
            'Đã giao hàng' => 'Delivered',
            'Chờ thanh toán' => 'Awaiting payment',
            'Không có dữ liệu để xuất Excel' => 'No data to export',
            'Có lỗi xảy ra khi xuất Excel:' => 'An error occurred while exporting Excel:',
            'Khách hàng' => 'Customers',
            'BÁO CÁO' => 'REPORT',
            'Từ ngày:' => 'From date:',
            'Đến ngày:' => 'To date:',
            'TỔNG CỘNG' => 'TOTAL',
            'Doanh thu' => 'Revenue',
            'Còn lại' => 'Remaining',
            'Đã thanh toán' => 'Paid',
            'Số đơn hàng' => 'Order count',
            'Loại khách hàng' => 'Customer type',
            'Ngày' => 'Date',
            'Tháng' => 'Month',
            'SL' => 'Qty',
            'Nạp quỹ tích lũy' => 'Accumulated fund deposit',
            'Tài khoản khuyến mãi' => 'Promotional account',
            'Giao dịch hoàn thành' => 'Completed transactions',
            'Giao dịch chờ xử lý' => 'Pending transactions',
        ];

        return strtr($content, $map);
    }

    public static function localizeXlsxFile(string $filePath): void
    {
        if (!is_file($filePath)) {
            return;
        }

        $locale = app()->getLocale();
        if (!in_array($locale, ['en', 'en_US', 'en-GB'], true)) {
            return;
        }

        $zip = new \ZipArchive();
        if ($zip->open($filePath) !== true) {
            return;
        }

        $count = $zip->numFiles;
        for ($i = 0; $i < $count; $i++) {
            $name = $zip->getNameIndex($i);
            if (!$name || !str_ends_with($name, '.xml')) {
                continue;
            }

            $content = $zip->getFromIndex($i);
            if ($content === false || $content === '') {
                continue;
            }

            $localized = self::localizeText($content);
            if ($localized !== $content) {
                $zip->deleteName($name);
                $zip->addFromString($name, $localized);
            }
        }

        $zip->close();
    }
}

