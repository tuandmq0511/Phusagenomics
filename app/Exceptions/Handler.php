<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Throwable;
use Illuminate\Support\Facades\Log;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    /**
     * Render an exception into an HTTP response.
     * ✅ Cải thiện để trả về JSON cho AJAX requests
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Throwable  $e
     * @return \Symfony\Component\HttpFoundation\Response
     *
     * @throws \Throwable
     */
    public function render($request, Throwable $e)
    {
        // ✅ Kiểm tra nhiều cách để nhận diện AJAX/JSON request
        $isAjaxRequest = $request->ajax() 
            || $request->wantsJson() 
            || $request->expectsJson()
            || $request->header('X-Requested-With') === 'XMLHttpRequest'
            || str_contains($request->header('Accept', ''), 'application/json')
            || $request->is('api/*')
            || str_contains($request->path(), 'process-payment'); // ✅ Đặc biệt cho route này
        
        if ($isAjaxRequest) {
            return $this->renderJsonException($request, $e);
        }

        return parent::render($request, $e);
    }

    /**
     * Render exception as JSON response
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Throwable  $e
     * @return \Illuminate\Http\JsonResponse
     */
    protected function renderJsonException(Request $request, Throwable $e)
    {
        // ✅ Log exception để debug - QUAN TRỌNG để tìm nguyên nhân
        try {
            Log::error('Unhandled exception in AJAX request', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'session_id' => session()->getId(),
                'exception_class' => get_class($e),
                'request_data' => $request->all(),
                'headers' => [
                    'Accept' => $request->header('Accept'),
                    'Content-Type' => $request->header('Content-Type'),
                    'X-Requested-With' => $request->header('X-Requested-With'),
                ]
            ]);
        } catch (\Exception $logError) {
            // Nếu không log được, ít nhất vẫn trả về JSON
            error_log('Failed to log exception: ' . $logError->getMessage());
        }

        $statusCode = 500;
        $message = 'Có lỗi xảy ra. Vui lòng thử lại.';

        // Xử lý các loại exception khác nhau
        if ($e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
            $statusCode = 404;
            $message = 'Dữ liệu không tồn tại.';
        } elseif ($e instanceof \Illuminate\Database\QueryException) {
            $statusCode = 500;
            $message = 'Lỗi kết nối database. Vui lòng thử lại sau.';
            
            // ✅ Log SQL error chi tiết
            Log::error('Database Query Exception', [
                'sql' => $e->getSql() ?? 'N/A',
                'bindings' => $e->getBindings() ?? [],
                'error' => $e->getMessage()
            ]);
        } elseif ($e instanceof \Illuminate\Session\TokenMismatchException) {
            $statusCode = 419;
            $message = 'Phiên đăng nhập đã hết hạn. Vui lòng làm mới trang và thử lại.';
        } elseif ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpException) {
            $statusCode = $e->getStatusCode();
            $message = $e->getMessage() ?: 'Có lỗi xảy ra.';
        } elseif ($e instanceof \Error) {
            // ✅ Xử lý PHP Fatal Errors (syntax errors, missing classes, etc.)
            $statusCode = 500;
            $message = 'Lỗi hệ thống. Vui lòng liên hệ quản trị viên.';
            Log::critical('PHP Fatal Error', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
        }

        // ✅ Trong development, hiển thị thêm thông tin
        if (config('app.debug')) {
            $message .= ' (' . $e->getMessage() . ')';
        }

        // ✅ Luôn trả về status 200 cho AJAX để frontend có thể xử lý
        // Frontend sẽ dựa vào success: false để biết có lỗi
        return response()->json([
            'success' => false,
            'message' => $message
        ], 200); // ✅ Đổi từ $statusCode sang 200
    }
}
