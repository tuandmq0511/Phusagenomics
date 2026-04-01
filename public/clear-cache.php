<?php
/**
 * Emergency Cache Clear Script
 * Truy cập: https://your-domain.com/clear-cache.php
 * XÓA FILE NÀY SAU KHI SỬ DỤNG!
 */

// Security: Uncomment và thay YOUR_SECRET_KEY
// if (!isset($_GET['key']) || $_GET['key'] !== 'YOUR_SECRET_KEY') {
//     die('Unauthorized');
// }

echo "<h1>🔧 Laravel Cache Clear</h1>";
echo "<pre>";

// Change to Laravel root directory
chdir(__DIR__ . '/..');

// Clear Laravel caches
$commands = [
    'php artisan cache:clear' => 'Application Cache',
    'php artisan config:clear' => 'Configuration Cache',
    'php artisan route:clear' => 'Route Cache',
    'php artisan view:clear' => 'View/Blade Cache',
    'php artisan clear-compiled' => 'Compiled Classes',
];

echo "====================================\n";
echo "CLEARING LARAVEL CACHES\n";
echo "====================================\n\n";

foreach ($commands as $command => $description) {
    echo "🔄 Clearing {$description}...\n";
    $output = [];
    $return = 0;
    exec($command . ' 2>&1', $output, $return);
    
    if ($return === 0) {
        echo "✅ SUCCESS: " . implode("\n", $output) . "\n";
    } else {
        echo "❌ ERROR: " . implode("\n", $output) . "\n";
    }
    echo "\n";
}

// Clear storage cache manually if artisan fails
echo "====================================\n";
echo "CLEARING STORAGE CACHES MANUALLY\n";
echo "====================================\n\n";

$cachePaths = [
    'bootstrap/cache/config.php',
    'bootstrap/cache/routes-v7.php',
    'bootstrap/cache/packages.php',
    'bootstrap/cache/services.php',
];

foreach ($cachePaths as $path) {
    if (file_exists($path)) {
        if (unlink($path)) {
            echo "✅ Deleted: {$path}\n";
        } else {
            echo "❌ Failed to delete: {$path}\n";
        }
    } else {
        echo "ℹ️  Not found: {$path}\n";
    }
}

echo "\n====================================\n";
echo "CLEARING VIEW CACHE MANUALLY\n";
echo "====================================\n\n";

$viewCachePath = 'storage/framework/views';
if (is_dir($viewCachePath)) {
    $files = glob($viewCachePath . '/*');
    $count = 0;
    foreach ($files as $file) {
        if (is_file($file)) {
            unlink($file);
            $count++;
        }
    }
    echo "✅ Deleted {$count} view cache files\n";
} else {
    echo "❌ View cache directory not found\n";
}

echo "\n====================================\n";
echo "✅ CACHE CLEARING COMPLETED!\n";
echo "====================================\n\n";

echo "Next steps:\n";
echo "1. Clear your browser cache (Ctrl+Shift+Delete)\n";
echo "2. Hard reload: Ctrl+Shift+R (Windows) or Cmd+Shift+R (Mac)\n";
echo "3. Try accessing your site in Incognito/Private mode\n";
echo "4. If using CDN/Cloudflare, purge CDN cache\n";
echo "5. DELETE THIS FILE for security!\n\n";

echo "Current time: " . date('Y-m-d H:i:s') . "\n";
echo "</pre>";

echo "<h2>🌐 Browser Cache Clear</h2>";
echo "<button onclick='location.reload(true)'>Hard Reload This Page</button>";
echo "<script>
// Clear browser cache for CSS/JS
if ('caches' in window) {
    caches.keys().then(function(names) {
        names.forEach(function(name) {
            caches.delete(name);
        });
    });
    console.log('✅ Browser cache cleared');
}
</script>";
?>

