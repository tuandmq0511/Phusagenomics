<!DOCTYPE html>
<html lang="<?php echo e(app()->getLocale()); ?>">

<head>
    <base href="<?php echo e(config('app.url')); ?>" />
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="<?php echo e($system['homepage_favicon']); ?>" type="image/png" sizes="30x30">
    <title><?php echo e(__('messages.auth.login_title')); ?></title>
    <?php echo $__env->make('frontend.component.tuan.lab.head', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('custom/lab.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('frontend/css/phusa-header.css')); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <style>
        .phusa-search-box input {
            background: #72ACD6 !important;
            color: white !important;
        }
        
        .phusa-search-box input::placeholder {
            color: rgba(255, 255, 255, 0.85) !important;
        }
        
        .phusa-search-box i {
            color: #fff !important;
        }
        
        .phusa-language-toggle {
            background: #72ACD6 !important;
        }
        
        .phusa-btn-login,
        .phusa-btn-cart {
            background: #72ACD6 !important;
            color: white !important;
        }
        
        .phusa-btn-login:hover,
        .phusa-btn-cart:hover {
            background: #5a8bb8 !important;
            color: white !important;
        }

        .layout-wrap {
            overflow: visible !important;
        }
        
        /* Ensure scroll to top button is visible */
        html, body {
            overflow-x: hidden !important;
            overflow-y: auto !important;
        }
        
        .phusa-scroll-top {
            z-index: 10002 !important;
            position: fixed !important;
            display: flex !important;
        }
        
        .phusa-scroll-top.show {
            opacity: 1 !important;
            visibility: visible !important;
            pointer-events: auto !important;
        }

        .footer-contact p {
            color: #111111 !important;
            font-size: 16px !important;
            margin-bottom: 0rem !important;
        }
    </style>

    <?php echo $__env->make('frontend.component.tuan.lab.head', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

</head>

<body>
<?php
        $displayBanner = filter_var(config('apps.general.display_lab_booking_banner'), FILTER_VALIDATE_BOOLEAN);
        $banner = config('apps.general.lab_booking_banner');
        $banner_link = config('apps.general.lab_booking_banner_link');
        $banner_width = config('apps.general.width_lab_booking_banner', '100%');
        $banner_height = config('apps.general.height_lab_booking_banner', 'auto');
    ?>
    <?php if($displayBanner && $banner): ?>
        <div id="lab-banner-overlay" style="position:fixed;z-index:9998;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,0.45);display:flex;align-items:center;justify-content:center;">
            <div id="lab-banner-popup" style="position:relative;background:#fff;padding:0;border-radius:18px;box-shadow:0 8px 32px rgba(0,0,0,0.25);max-width:96vw;max-height:96vh;overflow:auto;">
                <button id="lab-banner-close" style="position:absolute;top:12px;right:16px;background:#e53935;color:#fff;border:none;border-radius:50%;width:36px;height:36px;font-size:1.6rem;cursor:pointer;z-index:2;display:flex;align-items:center;justify-content:center;">&times;</button>
                <img src="<?php echo e($banner); ?>" alt="<?php echo e(__('opcen_login.lab_banner_alt')); ?>" style="display:block;width:<?php echo e($banner_width); ?>;height:<?php echo e($banner_height); ?>;max-width:90vw;max-height:90vh;object-fit:contain;border-radius:12px;">
            </div>
        </div>
    <?php endif; ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var closeBtn = document.getElementById('lab-banner-close');
            var overlay = document.getElementById('lab-banner-overlay');
            if(closeBtn && overlay) {
                closeBtn.addEventListener('click', function() {
                    overlay.style.display = 'none';
                });
            }
        });
    </script>
    
    <?php
        // Lấy slide banner-login-opce cho trang loginOPCE
        $bannerLoginSlide = isset($slides) && is_array($slides) ? ($slides['banner-login-opce'] ?? null) : null;
        $bannerLoginSettings = $bannerLoginSlide['setting'] ?? [];
        $bannerLoginItems = $bannerLoginSlide['item'] ?? [];
        // Kiểm tra slide có publish không (toggle "Tình trạng" trong admin)
        // QUAN TRỌNG: publish = 2 là BẬT (toggle checked), publish = 1 là TẮT (toggle unchecked)
        // Convention: Backend slide table: {{ ($slide->publish == 2) ? 'checked' : '' }}
        $bannerLoginPublish = $bannerLoginSlide['publish'] ?? 0;
        $isPublished = $bannerLoginPublish == 2;
        
        // Kiểm tra giá trị display_anhquangcao (có thể là string 'true' hoặc boolean true)
        $displayAnhQuangCaoValue = $bannerLoginSettings['display_anhquangcao'] ?? false;
        $displayAnhQuangCao = ($displayAnhQuangCaoValue === 'true' || $displayAnhQuangCaoValue === true || $displayAnhQuangCaoValue === 1 || $displayAnhQuangCaoValue === '1');
        
        // Banner chỉ hiển thị khi slide được publish (publish = 2) VÀ display_anhquangcao = true
        $displayBannerLogin = $isPublished && $displayAnhQuangCao;
        
        // Lấy ảnh đầu tiên từ slide items (ưu tiên image, nếu không có thì lấy video poster)
        $bannerLoginImage = '';
        if (!empty($bannerLoginItems) && is_array($bannerLoginItems)) {
            foreach ($bannerLoginItems as $item) {
                if (isset($item['type']) && $item['type'] === 'image' && !empty($item['media'] ?? $item['image'] ?? '')) {
                    $bannerLoginImage = $item['media'] ?? $item['image'] ?? '';
                    break;
                } elseif (isset($item['type']) && $item['type'] === 'video' && !empty($item['poster'] ?? '')) {
                    $bannerLoginImage = $item['poster'] ?? '';
                    break;
                }
            }
        }
        
        // Fallback: nếu không có item, dùng ảnh từ setting cũ (backward compatibility)
        if (empty($bannerLoginImage)) {
            $bannerLoginImage = $bannerLoginSettings['anhquangcao'] ?? '';
        }
        
        // Dùng chung width và height của slide (đã có sẵn trong cài đặt slide)
        // Chuyển đổi từ pixel sang viewport units (vw/vh) để không bị ảnh hưởng khi zoom
        $slideWidth = $bannerLoginSettings['width'] ?? null;
        $slideHeight = $bannerLoginSettings['height'] ?? null;
        
        // Xử lý width: chuyển pixel sang viewport width (vw)
        // Giả sử màn hình chuẩn là 1920px, tính tỷ lệ
        if ($slideWidth !== null && $slideWidth !== '') {
            if (is_numeric($slideWidth)) {
                // Chuyển pixel sang vw (1vw = 1% của viewport width, giả sử màn hình chuẩn 1920px)
                // Công thức: (pixel / 1920) * 100 = vw
                $widthInVw = round((int)$slideWidth / 19.2, 2);
                $bannerLoginWidth = $widthInVw . 'vw';
            } elseif (strpos($slideWidth, '%') !== false || strpos($slideWidth, 'vw') !== false || strpos($slideWidth, 'vh') !== false) {
                // Nếu đã là string có đơn vị %, vw, vh, giữ nguyên
                $bannerLoginWidth = $slideWidth;
            } else {
                // Nếu có đơn vị px, loại bỏ và chuyển sang vw
                $pxValue = (int)preg_replace('/[^0-9]/', '', $slideWidth);
                if ($pxValue > 0) {
                    $widthInVw = round($pxValue / 19.2, 2);
                    $bannerLoginWidth = $widthInVw . 'vw';
                } else {
                    $bannerLoginWidth = '46.35vw'; // Mặc định (890px)
                }
            }
        } else {
            $bannerLoginWidth = '46.35vw'; // Mặc định (890px / 1920 * 100)
        }
        
        // Xử lý height: chuyển pixel sang viewport height (vh)
        // Giả sử màn hình chuẩn là 1080px height, tính tỷ lệ
        if ($slideHeight !== null && $slideHeight !== '') {
            if (is_numeric($slideHeight)) {
                // Chuyển pixel sang vh (1vh = 1% của viewport height, giả sử màn hình chuẩn 1080px)
                // Công thức: (pixel / 1080) * 100 = vh
                $heightInVh = round((int)$slideHeight / 10.8, 2);
                $bannerLoginHeight = $heightInVh . 'vh';
            } elseif (strpos($slideHeight, '%') !== false || strpos($slideHeight, 'vw') !== false || strpos($slideHeight, 'vh') !== false) {
                // Nếu đã là string có đơn vị %, vw, vh, giữ nguyên
                $bannerLoginHeight = $slideHeight;
            } else {
                // Nếu có đơn vị px, loại bỏ và chuyển sang vh
                $pxValue = (int)preg_replace('/[^0-9]/', '', $slideHeight);
                if ($pxValue > 0) {
                    $heightInVh = round($pxValue / 10.8, 2);
                    $bannerLoginHeight = $heightInVh . 'vh';
                } else {
                    $bannerLoginHeight = '78.7vh'; // Mặc định (850px)
                }
            }
        } else {
            $bannerLoginHeight = '78.7vh'; // Mặc định (850px / 1080 * 100)
        }
    ?>
    
    
    <?php if($displayBannerLogin && !empty($bannerLoginImage)): ?>
        <div id="banner-login-opce-overlay" style="position:fixed;z-index:9998;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,0.45);display:flex;align-items:center;justify-content:center;">
            <div id="banner-login-opce-popup" style="position:relative;background:#fff;padding:0;border-radius:18px;box-shadow:0 8px 32px rgba(0,0,0,0.25);width:<?php echo e($bannerLoginWidth); ?>;max-width:95vw;height:<?php echo e($bannerLoginHeight); ?>;max-height:90vh;min-width:50vw;min-height:50vh;overflow:hidden;">
                <button id="banner-login-opce-close" style="position:absolute;top:12px;right:16px;background:#e53935;color:#fff;border:none;border-radius:50%;width:36px;height:36px;font-size:1.6rem;cursor:pointer;z-index:2;display:flex;align-items:center;justify-content:center;">&times;</button>
                <img src="<?php echo e(image($bannerLoginImage)); ?>" alt="<?php echo e(__('opcen_login.opce_slide_banner_alt')); ?>" style="display:block;width:100%;height:100%;object-fit:cover;border-radius:18px;">
            </div>
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                var closeBtn = document.getElementById('banner-login-opce-close');
                var overlay = document.getElementById('banner-login-opce-overlay');
                if(closeBtn && overlay) {
                    closeBtn.addEventListener('click', function() {
                        overlay.style.display = 'none';
                    });
                }
            });
        </script>
    <?php endif; ?>
    
    <?php echo $__env->make('frontend.component.phusa.header', ['menu' => $menu ?? [], 'system' => $system ?? config('apps.general')], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

<div class="login-main-wrapper">
  <div class="login-card-illustration-wrapper">
    <div class="login-illustration">
      <div class="info-tabs">
        <div class="info-tab-headers">
          <button class="info-tab-btn active" data-tab="tab1"><?php echo e(__('opcen_login.tab_btn_1')); ?></button>
          <button class="info-tab-btn" data-tab="tab2"><?php echo e(__('opcen_login.tab_btn_2')); ?></button>
          <button class="info-tab-btn" data-tab="tab3"><?php echo e(__('opcen_login.tab_btn_3')); ?></button>
          <button class="info-tab-btn" data-tab="tab4"><?php echo e(__('opcen_login.tab_btn_4')); ?></button>
        </div>
        <div class="info-tab-bodies">
          <div class="info-tab-body active" id="tab1">
            <?php echo __('opcen_login.tab1_html'); ?>

          </div>
          <div class="info-tab-body" id="tab2">
            <?php echo __('opcen_login.tab2_html'); ?>

          </div>
          <div class="info-tab-body" id="tab3">
            <?php echo __('opcen_login.tab3_html'); ?>

          </div>
          <div class="info-tab-body" id="tab4">
            <div style="text-align:center; margin-bottom: 18px;">
              <img src="/userfiles/image/dang-nhap/hdsd.png" alt="<?php echo e(__('opcen_login.guide_image_alt')); ?>" style="max-width:100%;height:auto;border-radius:12px;box-shadow:0 4px 16px rgba(0,0,0,0.08);">
            </div>
            <?php echo __('opcen_login.tab4_html'); ?>

          </div>
        </div>
      </div>
    </div>
    <div class="login-form-modern">
      <?php if(session('error')): ?>
        <div class="alert alert-danger">
          <i class="fas fa-exclamation-circle"></i>
          <?php echo e(session('error')); ?>

        </div>
      <?php endif; ?>
      <?php if(session('success')): ?>
        <div class="alert alert-success">
          <i class="fas fa-check-circle"></i>
          <?php echo e(session('success')); ?>

        </div>
      <?php endif; ?>
      <?php if(session('info')): ?>
        <div class="alert alert-info">
          <i class="fas fa-info-circle"></i>
          <?php echo e(session('info')); ?>

        </div>
      <?php endif; ?>
      <?php if(session('unverified_email')): ?>
        <div class="alert alert-warning">
          <i class="fas fa-exclamation-triangle"></i>
          <strong><?php echo e(__('opcen_login.unverified_title')); ?></strong>
          <p style="margin: 10px 0 15px 0; font-size: 0.95rem;"><?php echo e(__('opcen_login.unverified_hint')); ?></p>
          <form action="<?php echo e(route('customer.resend.verification')); ?>" method="POST" style="margin: 0;">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="email" value="<?php echo e(session('unverified_email')); ?>">
            <button type="submit" class="resend-verification-btn">
              <i class="fas fa-paper-plane"></i> <?php echo e(__('opcen_login.resend_verification_btn')); ?>

            </button>
          </form>
        </div>
      <?php endif; ?>
      <form action="<?php echo e(route('fe.auth.dologin')); ?>" class="modern-form" id="customerLoginForm">
        <?php echo csrf_field(); ?>
        <div class="login-header">
          <div class="login-logo">
            <i class="fas fa-flask"></i>
          </div>
        <h2 class="modern-login-title"><?php echo e(__('messages.auth.login')); ?></h2>
          <p class="login-subtitle"><?php echo e(__('messages.auth.login_subtitle')); ?></p>
        </div>
        <div class="modern-form-group">
          <label class="modern-form-label">
            <i class="fas fa-envelope"></i>
            <?php echo e(__('messages.auth.email')); ?>

          </label>
          <input type="email" name="email" value="" placeholder="<?php echo e(__('messages.auth.email_placeholder')); ?>" class="modern-form-control">
          <?php if($errors->has('email')): ?>
          <span class="modern-text-danger">
            <i class="fas fa-exclamation-triangle"></i>
            <?php echo e($errors->first('email')); ?>

          </span>
          <?php endif; ?>
        </div>
        <div class="modern-form-group">
          <label class="modern-form-label">
            <i class="fas fa-lock"></i>
            <?php echo e(__('messages.auth.password')); ?>

          </label>
          <div class="input-wrapper">
            <input type="password" name="password" value="" placeholder="<?php echo e(__('messages.auth.password_placeholder')); ?>" class="modern-form-control" id="passwordInput">
            <button type="button" class="password-toggle" id="passwordToggle">
              <i class="fas fa-eye"></i>
            </button>
          </div>
          <?php if($errors->has('password')): ?>
          <span class="modern-text-danger">
            <i class="fas fa-exclamation-triangle"></i>
            <?php echo e($errors->first('password')); ?>

          </span>
          <?php endif; ?>
        </div>
        <div class="remember-me-group">
          <label class="remember-me-checkbox">
            <input type="checkbox" name="remember" id="remember">
            <span class="checkmark"></span>
            <span class="remember-text"><?php echo e(__('messages.auth.remember_me')); ?></span>
          </label>
        </div>
        <button type="submit" class="modern-btn">
          <i class="fas fa-sign-in-alt"></i>
          <?php echo e(__('messages.auth.login')); ?>

        </button>
        <div class="modern-login-links">
          <a href="<?php echo e(route('forgot.customer.password')); ?>">
            <i class="fas fa-key"></i>
            <?php echo e(__('messages.auth.forgot_password')); ?>

          </a>
          <span class="separator">|</span>
          <a href="<?php echo e(route('customer.register')); ?>">
            <i class="fas fa-user-plus"></i>
            <?php echo e(__('messages.auth.register_now')); ?>

          </a>
        </div>
      </form>
    </div>
  </div>
</div>

<?php echo $__env->make('frontend.component.phusa.footer', [
    'system' => $system ?? config('apps.general'),
    'menu' => $menu ?? []
], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

<style>
body {
  background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 50%, #F4763E 100%);
  min-height: 100vh;
  font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
  margin: 0;
  padding: 0;
}

.login-main-wrapper {
  min-height: 80vh;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 48px 0 32px 0;
  position: relative;
}

.login-card-illustration-wrapper {
  display: flex;
  flex-direction: row;
  align-items: stretch;
  justify-content: center;
  background: rgba(255,255,255,0.97);
  border-radius: 32px;
  box-shadow: 0 16px 48px rgba(102,126,234,0.15);
  padding: 0;
  max-width: 1050px;
  width: 100%;
  min-height: 520px;
  overflow: visible;
}
.login-illustration {
  flex: 1 1 0;
  min-width: 320px;
  max-width: 570px;
  background: linear-gradient(135deg, #e0e7ff 0%, #fff 100%);
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: flex-start;
  padding: 64px 32px 64px 48px;
  border-right: 1.5px solid #f0f0f0;
}
.login-illustration svg {
  width: 220px;
  height: 220px;
  margin-bottom: 24px;
}
.illustration-caption {
  text-align: center;
}
.illustration-caption h3 {
  color: #667eea;
  font-size: 1.3rem;
  font-weight: 700;
  margin-bottom: 8px;
}
.illustration-caption p {
  color: #555;
  font-size: 1rem;
  margin: 0;
}
.login-form-modern {
  flex: 1 1 0;
  min-width: 320px;
  max-width: 480px;
  padding: 64px 48px 64px 36px;
  background: transparent;
  box-shadow: none;
  border-radius: 0;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: flex-start;
  min-height: auto;
  overflow: visible;
}

.login-header {
  text-align: center;
  margin-bottom: 40px;
  padding: 0;
  height: auto;
  overflow: visible;
}

.login-logo {
  width: 80px;
  height: 80px;
  background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 20px;
  box-shadow: 0 8px 20px rgba(13, 12, 85, 0.3);
}

.login-logo i {
  font-size: 2rem;
  color: white;
}

.modern-login-title {
  font-size: 2.4rem;
  font-weight: 700;
  background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
  margin-bottom: 10px;
  letter-spacing: 0.5px;
  text-align: center;
  line-height: 1.2;
  padding: 0;
  height: auto;
  overflow: visible;
}

.login-subtitle {
  color: #666;
  font-size: 1.1rem;
  text-align: center;
  margin: 0;
}

 .modern-form-group {
   margin-bottom: 24px;
   width: 100%;
   position: relative;
 }
 
 .modern-form-label {
   font-weight: 600;
   color: #333;
   margin-bottom: 8px;
   display: block;
   font-size: 1rem;
 }
 
 .modern-form-label i {
   margin-right: 8px;
   color: #0D0C55;
 }

 .input-wrapper {
   position: relative;
   width: 100%;
 }
 
 .modern-form-control {
   width: 100%;
   padding: 16px 20px;
   border-radius: 12px;
   border: 2px solid #e1e5e9;
   font-size: 1.1rem;
   background: rgba(255,255,255,0.8);
   margin-bottom: 4px;
   transition: all 0.3s ease;
   box-sizing: border-box;
 }

 .input-wrapper .modern-form-control {
   padding-right: 50px;
 }
 
 .modern-form-control:focus {
   border: 2px solid #0D0C55;
   outline: none;
   background: white;
   box-shadow: 0 0 0 4px rgba(13, 12, 85, 0.1);
   transform: translateY(-2px);
 }

 .password-toggle {
   position: absolute;
   right: 16px;
   top: 50%;
   transform: translateY(-50%);
   background: none;
   border: none;
   color: #718096;
   cursor: pointer;
   padding: 8px;
   transition: color 0.3s ease;
   display: flex;
   align-items: center;
   justify-content: center;
 }

 .password-toggle:hover {
   color: #0D0C55;
 }

 .password-toggle i {
   font-size: 1.1rem;
 }

 .remember-me-group {
   margin-bottom: 20px;
   display: flex;
   align-items: center;
 }

 .remember-me-checkbox {
   display: flex;
   align-items: center;
   cursor: pointer;
   user-select: none;
   position: relative;
   padding-left: 35px;
   font-size: 1rem;
   color: #4a5568;
 }

 .remember-me-checkbox input[type="checkbox"] {
   position: absolute;
   opacity: 0;
   cursor: pointer;
   height: 0;
   width: 0;
 }

 .checkmark {
   position: absolute;
   left: 0;
   height: 22px;
   width: 22px;
   background-color: rgba(255,255,255,0.8);
   border: 2px solid #e1e5e9;
   border-radius: 6px;
   transition: all 0.3s ease;
 }

 .remember-me-checkbox:hover .checkmark {
   background-color: rgba(255,255,255,0.95);
   border-color: #0D0C55;
 }

 .remember-me-checkbox input:checked ~ .checkmark {
   background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
   border-color: #0D0C55;
 }

 .checkmark:after {
   content: "";
   position: absolute;
   display: none;
   left: 6px;
   top: 2px;
   width: 6px;
   height: 11px;
   border: solid white;
   border-width: 0 2px 2px 0;
   transform: rotate(45deg);
 }

 .remember-me-checkbox input:checked ~ .checkmark:after {
   display: block;
 }

 .remember-text {
   font-weight: 500;
   color: #4a5568;
   transition: color 0.3s ease;
 }

 .remember-me-checkbox:hover .remember-text {
   color: #0D0C55;
 }

.modern-btn {
  width: 100%;
  background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
  color: #fff;
  font-weight: 700;
  border: none;
  border-radius: 12px;
  padding: 16px 0;
  font-size: 1.2rem;
  margin-top: 16px;
  margin-bottom: 20px;
  box-shadow: 0 8px 20px rgba(13, 12, 85, 0.3);
  transition: all 0.3s ease;
  cursor: pointer;
  position: relative;
  overflow: hidden;
}

.modern-btn::before {
  content: '';
  position: absolute;
  top: 0;
  left: -100%;
  width: 100%;
  height: 100%;
  background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
  transition: left 0.5s;
}

.modern-btn:hover::before {
  left: 100%;
}

.modern-btn:hover {
  transform: translateY(-3px);
  box-shadow: 0 12px 25px rgba(13, 12, 85, 0.4);
}

.modern-btn i {
  margin-right: 8px;
}

.modern-login-links {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 15px;
  margin-top: 20px;
  font-size: 1rem;
}

.modern-login-links a {
  color: #0D0C55;
  font-weight: 600;
  text-decoration: none;
  transition: all 0.3s ease;
  padding: 8px 12px;
  border-radius: 8px;
  background: rgba(13, 12, 85, 0.1);
}

.modern-login-links a:hover {
  color: #F4763E;
  background: rgba(244, 118, 62, 0.1);
  transform: translateY(-2px);
}

.modern-login-links .separator {
  color: #ccc;
  font-weight: 300;
}

.modern-text-danger {
  color: #F4763E;
  font-size: 0.95rem;
  margin-top: 4px;
  display: block;
  padding: 8px 12px;
  background: rgba(244, 118, 62, 0.1);
  border-radius: 8px;
  border-left: 3px solid #F4763E;
}

.modern-text-danger i {
  margin-right: 6px;
}

.alert {
  padding: 16px 20px;
  border-radius: 12px;
  margin-bottom: 24px;
  font-weight: 500;
  display: flex;
  align-items: center;
  gap: 12px;
}

.alert-danger {
  background: rgba(244, 118, 62, 0.1);
  color: #F4763E;
  border: 1px solid rgba(244, 118, 62, 0.2);
}

.alert-success {
  background: rgba(238, 255, 255, 0.8);
  color: #0D0C55;
  border: 1px solid rgba(114, 172, 214, 0.2);
}

.alert-info {
  background: rgba(13, 202, 240, 0.1);
  color: #055160;
  border: 1px solid rgba(13, 202, 240, 0.2);
}

.alert-warning {
  background: rgba(255, 193, 7, 0.1);
  color: #856404;
  border: 1px solid rgba(255, 193, 7, 0.3);
  flex-direction: column;
  align-items: flex-start;
}

.alert-warning strong {
  margin-bottom: 5px;
}

.resend-verification-btn {
  background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);
  color: #fff;
  border: none;
  padding: 10px 20px;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-size: 0.95rem;
  box-shadow: 0 4px 12px rgba(255, 193, 7, 0.3);
}

.resend-verification-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 16px rgba(255, 193, 7, 0.4);
  background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);
}

.resend-verification-btn i {
  font-size: 0.9rem;
}

.login-tabs {
  width: 100%;
  margin-top: 48px;
}

.login-tab-headers {
  display: flex;
  justify-content: center;
  gap: 12px;
  margin-bottom: 0;
  flex-wrap: wrap;
}

.login-tab-btn {
  background: rgba(255,255,255,0.8);
  border: 2px solid transparent;
  border-radius: 16px;
  padding: 16px 24px;
  font-size: 1.1rem;
  font-weight: 600;
  color: #0D0C55;
  cursor: pointer;
  transition: all 0.3s ease;
  outline: none;
  display: flex;
  align-items: center;
  gap: 8px;
  backdrop-filter: blur(10px);
}

.login-tab-btn i {
  font-size: 1rem;
}

.login-tab-btn.active, .login-tab-btn:hover {
  background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
  color: #fff;
  transform: translateY(-2px);
  box-shadow: 0 8px 20px rgba(13, 12, 85, 0.3);
}

.login-tab-bodies {
  background: rgba(255,255,255,0.8);
  backdrop-filter: blur(10px);
  border-radius: 20px;
  box-shadow: 0 8px 20px rgba(0,0,0,0.05);
  padding: 40px 32px 32px 32px;
  min-height: 300px;
  font-size: 1.1rem;
  margin-top: 20px;
  border: 1px solid rgba(255,255,255,0.2);
}

.login-tab-body { 
  display: none; 
  animation: fadeIn 0.5s ease-in;
}

.login-tab-body.active { 
  display: block; 
}

/* Info Cards */
.info-card {
  background: white;
  border-radius: 16px;
  padding: 24px;
  margin-bottom: 20px;
  box-shadow: 0 4px 12px rgba(0,0,0,0.05);
  border-left: 4px solid #0D0C55;
  transition: all 0.3s ease;
}

.info-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}

.info-icon {
  width: 50px;
  height: 50px;
  background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 16px;
}

.info-icon i {
  font-size: 1.5rem;
  color: white;
}

.info-card h4 {
  color: #333;
  margin: 0 0 12px 0;
  font-size: 1.2rem;
  font-weight: 600;
}

.info-card p {
  color: #666;
  margin: 0;
  line-height: 1.6;
}

/* Pricing Section */
.pricing-section {
  width: 100%;
}

.pricing-header {
  margin-bottom: 24px;
}

.pricing-header h3 {
  color: #333;
  font-size: 1.4rem;
  margin-bottom: 16px;
  display: flex;
  align-items: center;
  gap: 12px;
}

.pricing-header h3 i {
  color: #0D0C55;
}

.pricing-cards {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 20px;
  margin-bottom: 32px;
}

.pricing-card {
  background: white;
  border-radius: 16px;
  padding: 24px;
  box-shadow: 0 4px 12px rgba(0,0,0,0.05);
  transition: all 0.3s ease;
  border: 2px solid transparent;
}

.pricing-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}

.pricing-card.featured {
  border-color: #0D0C55;
  background: linear-gradient(135deg, rgba(13, 12, 85, 0.05) 0%, rgba(114, 172, 214, 0.05) 100%);
}

.pricing-card-header h4 {
  color: #333;
  font-size: 1.1rem;
  margin: 0 0 12px 0;
  font-weight: 600;
}

.price {
  font-size: 1.5rem;
  font-weight: 700;
  color: #0D0C55;
  margin-bottom: 16px;
}

.pricing-card-body p {
  color: #666;
  margin: 0;
  display: flex;
  align-items: center;
  gap: 8px;
}

.pricing-card-body i {
  color: #0D0C55;
}

/* Booking Flow */
.booking-flow {
  display: flex;
  align-items: flex-start;
  gap: 20px;
  flex-wrap: wrap;
  margin-bottom: 24px;
}

.flow-step {
  background: white;
  border-radius: 16px;
  padding: 24px;
  min-width: 200px;
  max-width: 250px;
  box-shadow: 0 4px 12px rgba(0,0,0,0.05);
  transition: all 0.3s ease;
  flex: 1;
}

.flow-step:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}

.flow-step-number {
  width: 40px;
  height: 40px;
  background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
  color: white;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 1.2rem;
  margin-bottom: 16px;
}

.flow-step-content h4 {
  color: #333;
  font-size: 1.1rem;
  margin: 0 0 12px 0;
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 8px;
}

.flow-step-content h4 i {
  color: #0D0C55;
}

.flow-step-content ul {
  margin: 0;
  padding-left: 20px;
  color: #666;
}

.flow-step-content li {
  margin-bottom: 6px;
  line-height: 1.5;
}

.flow-arrow {
  font-size: 2rem;
  color: #0D0C55;
  align-self: center;
  margin: 0 8px;
}

.modern-notice {
  background: rgba(255, 193, 7, 0.1);
  border-left: 4px solid #ffc107;
  padding: 20px;
  border-radius: 12px;
  display: flex;
  align-items: flex-start;
  gap: 12px;
  margin-top: 24px;
}

.modern-notice i {
  color: #ffc107;
  font-size: 1.2rem;
  margin-top: 2px;
}

.modern-notice div {
  color: #856404;
  font-size: 1rem;
  line-height: 1.6;
}

.modern-note {
  background: rgba(13, 12, 85, 0.1);
  border-left: 4px solid #0D0C55;
  padding: 16px;
  margin-bottom: 20px;
  font-size: 1rem;
  border-radius: 12px;
  display: flex;
  align-items: flex-start;
  gap: 12px;
}

.modern-note i {
  color: #0D0C55;
  margin-top: 2px;
}

/* Animations */
@keyframes slideInLeft {
  from {
    opacity: 0;
    transform: translateX(-50px);
  }
  to {
    opacity: 1;
    transform: translateX(0);
  }
}

@keyframes slideInRight {
  from {
    opacity: 0;
    transform: translateX(50px);
  }
  to {
    opacity: 1;
    transform: translateX(0);
  }
}

@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(20px);
}
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

/* Responsive Design */
@media (max-width: 1000px) {
  .login-main-wrapper {
    padding: 24px 0;
  }
  
  .login-card-illustration-wrapper {
    flex-direction: column;
    max-width: 98vw;
    min-height: unset;
    border-radius: 24px;
  }
  
  .login-illustration, .login-form-modern {
    max-width: 98vw;
    min-width: unset;
    padding: 32px 16px;
    border-radius: 0;
    border-right: none;
    border-bottom: 1.5px solid #f0f0f0;
  }
  .login-form-modern {
    border-bottom: none;
  }
  .login-illustration svg {
    width: 160px;
    height: 160px;
  }
}

@media (max-width: 600px) {
  .login-main-wrapper {
    padding: 16px 0;
  }
  
  .login-card-illustration-wrapper {
    border-radius: 12px;
    box-shadow: 0 4px 16px rgba(102,126,234,0.10);
  }
  
  .login-illustration, .login-form-modern {
    padding: 16px 4vw;
  }
  
  .modern-login-title {
    font-size: 1.8rem;
  }
  
  .login-subtitle {
    font-size: 1rem;
  }
  
  .modern-form-control {
    padding: 14px 16px;
    font-size: 1rem;
  }
  
  .modern-btn {
    padding: 14px 0;
    font-size: 1.1rem;
  }
}
.info-tabs {
  width: 100%;
  margin-top: 32px;
  max-width: 570px;
  margin-left: auto;
  margin-right: auto;
  background: #f5f7fa;
  border-radius: 18px;
  box-shadow: 0 2px 8px rgba(102,126,234,0.06);
  padding: 24px 0 18px 0;
  display: flex;
  flex-direction: column;
  align-items: center;
}
.info-tab-headers {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 16px;
  justify-items: center;
  align-items: center;
  margin-bottom: 18px;
  padding: 0 0 0 0;
  border: none;
  width: 100%;
  max-width: 570px;
}
@media (max-width: 600px) {
  .info-tab-headers {
    grid-template-columns: 1fr;
    gap: 8px;
  }
}
.info-tab-btn {
  background: #fff;
  border: none;
  border-radius: 14px;
  padding: 12px 24px;
  font-size: 1rem;
  font-weight: 600;
  color: #0D0C55;
  cursor: pointer;
  transition: background 0.2s, color 0.2s, box-shadow 0.2s;
  outline: none;
  min-width: 140px;
  box-shadow: 0 2px 8px rgba(13,12,85,0.04);
  margin-bottom: 0;
}
.info-tab-btn.active, .info-tab-btn:hover {
  background: #0D0C55;
  color: #fff;
  box-shadow: 0 4px 16px rgba(13,12,85,0.12);
}
@media (max-width: 900px) {
  .info-tab-headers {
    gap: 8px;
  }
  .info-tab-btn {
    min-width: 120px;
    padding: 10px 10px;
    font-size: 0.98rem;
  }
}
@media (max-width: 600px) {
  .info-tab-headers {
    gap: 4px;
  }
  .info-tab-btn {
    min-width: 90px;
    padding: 8px 6px;
    font-size: 0.95rem;
  }
}
.info-tab-bodies {
  background: #fff;
  border-radius: 12px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.04);
  padding: 24px 22px 16px 22px;
  min-height: 120px;
  font-size: 1.05rem;
  margin-top: 0;
  width: 100%;
  max-width: 570px;
  text-align: left;
  margin-left: auto;
  margin-right: auto;
}
.info-tab-body { display: none; }
.info-tab-body.active { display: block; animation: fadeIn 0.4s; }
.info-tab-body ul, .info-tab-body ol {
  padding-left: 18px;
  margin: 0 0 0 0;
}
.info-tab-body table {
  width: 100%;
}
.modern-table th {
  background: #EEFFFF;
  color: #0D0C55;
  font-weight: 700;
  font-size: 1.05rem;
  text-align: center !important;
  vertical-align: middle;
}
.modern-table th, .modern-table td {
  vertical-align: middle;
}
.modern-table th:nth-child(1), .modern-table td:nth-child(1) {
  text-align: left;
}
.modern-table th:nth-child(2), .modern-table td:nth-child(2),
.modern-table th:nth-child(3), .modern-table td:nth-child(3) {
  text-align: center;
}
.modern-table th:nth-child(1), .modern-table td:nth-child(1) {
  min-width: 140px;
  max-width: 220px;
  width: 50%;
}
.modern-table th:nth-child(2), .modern-table td:nth-child(2) {
  min-width: 70px;
  max-width: 90px;
  width: 15%;
  text-align: center;
}
.modern-table th:nth-child(3), .modern-table td:nth-child(3) {
  min-width: 90px;
  max-width: 120px;
  width: 18%;
  text-align: center;
}
/* --- Đảm bảo căn giữa tuyệt đối cột 3 (THỜI GIAN SỬ DỤNG/QR CODE) --- */
.modern-table th:nth-child(3), .modern-table td:nth-child(3) {
  text-align: center !important;
  vertical-align: middle;
  padding-left: 0 !important;
  padding-right: 0 !important;
}
/* --- Đảm bảo căn giữa tuyệt đối cột 2 (GIÁ) --- */
.modern-table th:nth-child(2), .modern-table td:nth-child(2) {
  text-align: center !important;
  vertical-align: middle;
  padding-left: 0 !important;
  padding-right: 0 !important;
}
.modern-table th:last-child, .modern-table td:last-child {
  min-width: 80px;
  max-width: 120px;
  width: 15%;
  text-align: left;
  word-break: break-word;
}
/* Tab3: Bảng giá hóa chất và vật tư tiêu hao */
.modern-table th:nth-child(1), .modern-table td:nth-child(1) {
  min-width: 100px;
  max-width: 180px;
  width: 28%;
  text-align: left;
}
</style>

 <script>
document.addEventListener('DOMContentLoaded', function() {
  const STORAGE_KEY = 'phusa_customer_login';
  const loginForm = document.getElementById('customerLoginForm');
  const loginEmailInput = loginForm ? loginForm.querySelector('input[name="email"]') : null;
  const loginPasswordInput = loginForm ? loginForm.querySelector('input[name="password"]') : null;
  const loginRememberCheckbox = loginForm ? loginForm.querySelector('input[name="remember"]') : null;

  const encodeValue = (value) => {
    try {
      return window.btoa(unescape(encodeURIComponent(value || '')));
    } catch (error) {
      return '';
    }
  };

  const decodeValue = (value) => {
    try {
      return decodeURIComponent(escape(window.atob(value)));
    } catch (error) {
      return '';
    }
  };

  if (loginForm && loginEmailInput && loginPasswordInput && loginRememberCheckbox) {
    try {
      const savedData = JSON.parse(localStorage.getItem(STORAGE_KEY));
      if (savedData && savedData.remember) {
        loginEmailInput.value = savedData.email || '';
        loginPasswordInput.value = savedData.password ? decodeValue(savedData.password) : '';
        loginRememberCheckbox.checked = true;
      }
    } catch (error) {
      localStorage.removeItem(STORAGE_KEY);
    }

    loginForm.addEventListener('submit', function() {
      // Tránh trang đích bị ẩn: dọn overlay và overflow trước khi redirect
      document.body.style.overflow = '';
      document.body.classList.remove('modal-open');
      var ob = document.getElementById('lab-banner-overlay');
      if (ob) ob.style.display = 'none';
      ob = document.getElementById('banner-login-opce-overlay');
      if (ob) ob.style.display = 'none';
      if (!loginRememberCheckbox.checked) {
        localStorage.removeItem(STORAGE_KEY);
        return;
      }

      const payload = {
        email: loginEmailInput.value || '',
        password: encodeValue(loginPasswordInput.value || ''),
        remember: true,
      };

      localStorage.setItem(STORAGE_KEY, JSON.stringify(payload));
    });
  }

   const tabBtns = document.querySelectorAll('.login-tab-btn');
   const tabBodies = document.querySelectorAll('.login-tab-body');
   
   tabBtns.forEach(btn => {
     btn.addEventListener('click', function() {
       // Remove active class from all buttons and bodies
       tabBtns.forEach(b => b.classList.remove('active'));
       tabBodies.forEach(b => b.classList.remove('active'));
       
       // Add active class to clicked button and corresponding body
       btn.classList.add('active');
       const targetTab = btn.getAttribute('data-tab');
       document.getElementById(targetTab).classList.add('active');
     });
   });
   
   // Password toggle functionality
   const passwordInput = document.getElementById('passwordInput');
   const passwordToggle = document.getElementById('passwordToggle');
   
   if (passwordToggle && passwordInput) {
     passwordToggle.addEventListener('click', function() {
       const icon = this.querySelector('i');
       if (passwordInput.type === 'password') {
         passwordInput.type = 'text';
         icon.classList.remove('fa-eye');
         icon.classList.add('fa-eye-slash');
       } else {
         passwordInput.type = 'password';
         icon.classList.remove('fa-eye-slash');
         icon.classList.add('fa-eye');
       }
     });
   }
   
   // Add smooth scrolling for better UX
   const smoothScroll = (target) => {
     const element = document.querySelector(target);
     if (element) {
       element.scrollIntoView({
         behavior: 'smooth',
         block: 'start'
       });
     }
   };
   
   // Add form validation feedback
   const formInputs = document.querySelectorAll('.modern-form-control');
   formInputs.forEach(input => {
     input.addEventListener('focus', function() {
       const parent = this.closest('.modern-form-group');
       if (parent) {
         parent.classList.add('focused');
       }
     });
     
     input.addEventListener('blur', function() {
       if (!this.value) {
         const parent = this.closest('.modern-form-group');
         if (parent) {
           parent.classList.remove('focused');
         }
       }
     });
   });
   
   // Info tab logic for left illustration
   const infoTabBtns = document.querySelectorAll('.info-tab-btn');
   const infoTabBodies = document.querySelectorAll('.info-tab-body');
   infoTabBtns.forEach(btn => {
     btn.addEventListener('click', function() {
       infoTabBtns.forEach(b => b.classList.remove('active'));
       infoTabBodies.forEach(b => b.classList.remove('active'));
       btn.classList.add('active');
       document.getElementById(btn.getAttribute('data-tab')).classList.add('active');
     });
   });
 });
 </script>

<script src="<?php echo e(asset('frontend/js/phusa-header.js')); ?>"></script>

</body>

</html><?php /**PATH C:\xampp\htdocs\phusa\resources\views/frontend/auth/index.blade.php ENDPATH**/ ?>