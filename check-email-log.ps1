# Script kiểm tra log email
Write-Host "=== KIỂM TRA LOG EMAIL ===" -ForegroundColor Cyan
Write-Host ""

$logFile = "storage\logs\laravel.log"

if (Test-Path $logFile) {
    Write-Host "Tìm kiếm trong log..." -ForegroundColor Yellow
    
    # Tìm dòng liên quan đến email
    $emailLogs = Get-Content $logFile | Select-String "Payment success email sent|OrderMail sent|promotional_account|sendPaymentSuccessMail called"
    
    if ($emailLogs) {
        Write-Host "`n✅ Tìm thấy log email:" -ForegroundColor Green
        $emailLogs | ForEach-Object { Write-Host $_ -ForegroundColor White }
    } else {
        Write-Host "`n⚠️ KHÔNG tìm thấy log email!" -ForegroundColor Red
        Write-Host "Điều này có nghĩa:" -ForegroundColor Yellow
        Write-Host "1. Bạn chưa tạo đơn hàng mới sau khi sửa code" -ForegroundColor White
        Write-Host "2. Hoặc có lỗi khi tạo đơn hàng" -ForegroundColor White
        Write-Host "`nHãy tạo một đơn hàng MỚI với promotional_account" -ForegroundColor Cyan
    }
    
    # Kiểm tra 50 dòng cuối
    Write-Host "`n=== 20 DÒNG LOG CUỐI ===" -ForegroundColor Cyan
    Get-Content $logFile -Tail 20
    
} else {
    Write-Host "❌ File log không tồn tại!" -ForegroundColor Red
}




