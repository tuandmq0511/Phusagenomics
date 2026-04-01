<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Slide;
use App\Models\Language;
use Illuminate\Support\Facades\DB;

class SlideSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Lấy giá trị từ .env
        $displayAnhQuangCao = env('DISPLAY_ANHQUANGCAO', 'false') === 'true' ? 'true' : 'false';
        $anhQuangCao = env('ANHQUANGCAO', '/userfiles/image/slide/gtt-sanger-2025.jpg');
        $widthAnhQuangCao = env('WIDTH_ANHQUANGCAO', '100%');
        $heightAnhQuangCao = env('HEIGHT_ANHQUANGCAO', '700px');

        // Lấy language ID mặc định (tiếng Việt)
        $defaultLanguage = Language::where('canonical', 'vi')->first();
        $languageId = $defaultLanguage ? $defaultLanguage->id : 1;

        // Tạo slide cho login.html (banner-login)
        $slideLogin = Slide::firstOrCreate(
            ['keyword' => 'banner-login'],
            [
                'name' => 'Banner Login',
                'description' => 'Banner quảng cáo cho trang đăng nhập (login.html)',
                'item' => [
                    $languageId => [] // Mảng rỗng, có thể thêm slide items sau
                ],
                'setting' => [
                    'width' => null,
                    'height' => null,
                    'animation' => 'fade',
                    'arrow' => 'accept',
                    'navigate' => 'dots',
                    'autoplay' => 'accept',
                    'pauseHover' => 'accept',
                    'animationDelay' => 5000,
                    'animationSpeed' => 1000,
                    // Cài đặt ảnh quảng cáo từ .env (chỉ cần display flag, ảnh sẽ lấy từ slide items)
                    'display_anhquangcao' => $displayAnhQuangCao,
                ],
                'short_code' => '[slide keyword="banner-login"]',
                'publish' => 1,
            ]
        );

        // Nếu slide đã tồn tại, cập nhật cài đặt hiển thị ảnh quảng cáo
        if ($slideLogin->wasRecentlyCreated === false) {
            $setting = $slideLogin->setting ?? [];
            $setting['display_anhquangcao'] = $displayAnhQuangCao;
            $slideLogin->setting = $setting;
            $slideLogin->save();
        }

        // Tạo slide mới cho loginOPCE.html (banner-login-opce)
        $slideLoginOPCE = Slide::firstOrCreate(
            ['keyword' => 'banner-login-opce'],
            [
                'name' => 'Banner Login OPCE',
                'description' => 'Banner quảng cáo cho trang đăng nhập OPCE (loginOPCE.html)',
                'item' => [
                    $languageId => [] // Mảng rỗng, có thể thêm slide items sau
                ],
                'setting' => [
                    'width' => null,
                    'height' => null,
                    'animation' => 'fade',
                    'arrow' => 'accept',
                    'navigate' => 'dots',
                    'autoplay' => 'accept',
                    'pauseHover' => 'accept',
                    'animationDelay' => 5000,
                    'animationSpeed' => 1000,
                    // Cài đặt ảnh quảng cáo từ .env (chỉ cần display flag, ảnh sẽ lấy từ slide items)
                    'display_anhquangcao' => $displayAnhQuangCao,
                ],
                'short_code' => '[slide keyword="banner-login-opce"]',
                'publish' => 1,
            ]
        );

        // Nếu slide đã tồn tại, cập nhật cài đặt hiển thị ảnh quảng cáo
        if ($slideLoginOPCE->wasRecentlyCreated === false) {
            $setting = $slideLoginOPCE->setting ?? [];
            $setting['display_anhquangcao'] = $displayAnhQuangCao;
            $slideLoginOPCE->setting = $setting;
            $slideLoginOPCE->save();
        }

        $this->command->info('Đã tạo/cập nhật 2 slide:');
        $this->command->info('1. Slide "banner-login" cho login.html');
        $this->command->info('2. Slide "banner-login-opce" cho loginOPCE.html');
        $this->command->info('- DISPLAY_ANHQUANGCAO: ' . $displayAnhQuangCao);
        $this->command->info('Lưu ý: Ảnh quảng cáo sẽ tự động lấy từ slide items (ảnh đầu tiên)');
        $this->command->info('       Chiều rộng và chiều cao sẽ dùng chung với cài đặt slide');
    }
}

