<?php

namespace App\Providers;

// use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        //
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();
        // Super admin bypass: allow admin users to pass all authorization checks
        Gate::before(function ($user, $ability) {
            // Allow if primary admin user
            if ($user->id === 1) {
                return true;
            }

            // Check if user belongs to admin catalogues (single or multiple)
            // Load user_catalogues relationship if it exists (many-to-many for customers)
            if (method_exists($user, 'user_catalogues')) {
                if (!$user->relationLoaded('user_catalogues')) {
                    $user->load('user_catalogues');
                }
                
                $userCatalogues = $user->user_catalogues;
                
                // Kiểm tra xem user_catalogues có phải là collection (many-to-many) hay object (belongsTo)
                if ($userCatalogues instanceof \Illuminate\Database\Eloquent\Collection) {
                    // Many-to-many relationship (Customer)
                    foreach ($userCatalogues as $catalogue) {
                        if ($catalogue) {
                            $catalogueName = strtolower($catalogue->name ?? '');
                            $isAdminCatalogue = in_array($catalogueName, [
                                'admin',
                                'administrator',
                                'quản trị',
                                'quản trị viên',
                                'super admin',
                                'superadmin',
                                'siêu quản trị',
                            ]);
                            
                            if ($isAdminCatalogue) {
                                return true;
                            }
                        }
                    }
                } elseif ($userCatalogues) {
                    // BelongsTo relationship (User) - treat as single catalogue
                    $catalogueName = strtolower($userCatalogues->name ?? '');
                    $isAdminCatalogue = in_array($catalogueName, [
                        'admin',
                        'administrator',
                        'quản trị',
                        'quản trị viên',
                        'super admin',
                        'superadmin',
                        'siêu quản trị',
                    ]);
                    
                    if ($isAdminCatalogue) {
                        return true;
                    }
                }
            }
            
            // Kiểm tra primary_user_catalogue (backward compatibility)
            if (method_exists($user, 'primary_user_catalogue')) {
                if (!$user->relationLoaded('primary_user_catalogue')) {
                    $user->load('primary_user_catalogue');
                }
                
                if ($user->primary_user_catalogue) {
                    $catalogueName = strtolower($user->primary_user_catalogue->name ?? '');
                    $isAdminCatalogue = in_array($catalogueName, [
                        'admin',
                        'administrator',
                        'quản trị',
                        'quản trị viên',
                        'super admin',
                        'superadmin',
                        'siêu quản trị',
                    ]);
                    
                    if ($isAdminCatalogue) {
                        return true;
                    }
                }
            }

            return null; // continue to other gates
        });
        Gate::define('modules', function($user, $permissionName){
            // Kiểm tra user có tồn tại và có publish = 1 (hoặc 2)
            if(!$user || ($user->publish != 1 && $user->publish != 2)) {
                return false;
            }

            // Lấy tất cả permissions từ các user catalogues
            $allPermissions = collect();

            // Kiểm tra nếu user có nhiều user catalogues (Customer - many-to-many)
            if (method_exists($user, 'user_catalogues')) {
                // Load relationship nếu chưa load
                if (!$user->relationLoaded('user_catalogues')) {
                    $user->load('user_catalogues.permissions');
                }

                // Kiểm tra xem user_catalogues có phải là collection (many-to-many) hay object (belongsTo)
                $userCatalogues = $user->user_catalogues;
                if ($userCatalogues instanceof \Illuminate\Database\Eloquent\Collection) {
                    // Many-to-many relationship (Customer)
                    foreach ($userCatalogues as $catalogue) {
                        if ($catalogue && $catalogue->permissions) {
                            $allPermissions = $allPermissions->merge($catalogue->permissions);
                        }
                    }
                } elseif ($userCatalogues) {
                    // BelongsTo relationship (User) - treat as single catalogue
                    if ($userCatalogues->permissions) {
                        $allPermissions = $allPermissions->merge($userCatalogues->permissions);
                    }
                }
            }

            // Kiểm tra nếu user có single user catalogue (User - belongs-to) - backward compatibility
            if (method_exists($user, 'primary_user_catalogue')) {
                if (!$user->relationLoaded('primary_user_catalogue')) {
                    $user->load('primary_user_catalogue.permissions');
                }
                
                if ($user->primary_user_catalogue && $user->primary_user_catalogue->permissions) {
                    $allPermissions = $allPermissions->merge($user->primary_user_catalogue->permissions);
                }
            }

            // Nếu không có permissions nào
            if ($allPermissions->isEmpty()) {
                return false;
            }

            // Kiểm tra permission cụ thể (unique để tránh duplicate)
            $allPermissions = $allPermissions->unique('id');
            
            return $allPermissions->contains('canonical', $permissionName);
        });
    }
}
