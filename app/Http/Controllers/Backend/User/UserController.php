<?php

namespace App\Http\Controllers\Backend\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Interfaces\UserServiceInterface  as UserService;
use App\Repositories\Interfaces\ProvinceRepositoryInterface  as ProvinceRepository;
use App\Repositories\Interfaces\UserRepositoryInterface as UserRepository;

use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;

class UserController extends Controller
{
    protected $userService;
    protected $provinceRepository;
    protected $userRepository;

    public function __construct(
        UserService $userService,
        ProvinceRepository $provinceRepository,
        UserRepository $userRepository,
    ){
        $this->userService = $userService;
        $this->provinceRepository = $provinceRepository;
        $this->userRepository = $userRepository;
    }

    public function index(Request $request){
        $this->authorize('modules', 'user.index');
        $users = $this->userService->paginate($request);
      
        $config = [
            'js' => [
                'backend/js/plugins/switchery/switchery.js',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js'
            ],
            'css' => [
                'backend/css/plugins/switchery/switchery.css',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css'
            ],
            'model' => 'User'
        ];
        $config['seo'] = __('messages.user');
        $template = 'backend.user.user.index';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'users'
        ));
    }

    public function create(){
        $this->authorize('modules', 'user.create');
        $provinces = $this->provinceRepository->all();
        $userCatalogues = app(\App\Repositories\Interfaces\UserCatalogueRepositoryInterface::class)->all();
        $distributions = \App\Models\Distribution::where('publish', 2)->orderBy('name', 'ASC')->get();
        $productCatalogues = \App\Models\ProductCatalogue::where('publish', 2)
            ->with(['languages' => function($query) {
                $query->where('language_id', 1); // Vietnamese
            }])
            ->orderBy('order', 'ASC')
            ->get();
        $config = $this->config();
        $config['seo'] = __('messages.user');
        $config['method'] = 'create';
        $template = 'backend.user.user.store';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'provinces',
            'userCatalogues',
            'distributions',
            'productCatalogues',
        ));
    }

    public function store(StoreUserRequest $request){
        if($this->userService->create($request)){
            return redirect()->route('user.index')->with('success', __('messages.success.create'));
        }
        return redirect()->route('user.index')->with('error', __('messages.error.create'));
    }

    public function edit($id){
        $this->authorize('modules', 'user.update');
        $user = $this->userRepository->findById($id);
        $user->load('productCatalogues'); // Load product catalogues của user
        $provinces = $this->provinceRepository->all();
        
        // Load wards nếu user có province_id
        $wards = [];
        if ($user->province_id) {
            $wards = \App\Models\Ward::where('province_code', $user->province_id)->get();
        }
        
        $userCatalogues = app(\App\Repositories\Interfaces\UserCatalogueRepositoryInterface::class)->all();
        $distributions = \App\Models\Distribution::where('publish', 2)->orderBy('name', 'ASC')->get();
        $productCatalogues = \App\Models\ProductCatalogue::where('publish', 2)
            ->with(['languages' => function($query) {
                $query->where('language_id', 1); // Vietnamese
            }])
            ->orderBy('order', 'ASC')
            ->get();
        $config = $this->config();
        $config['seo'] = __('messages.user');
        $config['method'] = 'edit';
        $template = 'backend.user.user.store';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'provinces',
            'wards',
            'user',
            'userCatalogues',
            'distributions',
            'productCatalogues',
        ));
    }

    public function update($id, UpdateUserRequest $request){
        // Kiểm tra nếu có nhập mật khẩu mới thì chỉ cho phép admin (user_catalogue_id == 1)
        if($request->filled('new_password') || $request->filled('re_new_password')) {
            $currentUser = currentAdminUser();
            if($currentUser && $currentUser->user_catalogue_id != 1) {
                // Nếu không phải admin, bỏ qua trường mật khẩu mới
                $request->request->remove('new_password');
                $request->request->remove('re_new_password');
            }
        }
        if($this->userService->update($id, $request)){
            return redirect()->route('user.index')->with('success', __('messages.success.update'));
        }
        return redirect()->route('user.index')->with('error', __('messages.error.update'));
    }

    public function delete($id){
        $this->authorize('modules', 'user.destroy');
        $config['seo'] = __('messages.user');
        $user = $this->userRepository->findById($id);
        $template = 'backend.user.user.delete';
        return view('backend.dashboard.layout', compact(
            'template',
            'user',
            'config',
        ));
    }

    public function destroy($id){
        if($this->userService->destroy($id)){
            return redirect()->route('user.index')->with('success', __('messages.success.delete'));
        }
        return redirect()->route('user.index')->with('error', __('messages.error.delete'));
    }

    private function config(){
        return [
            'css' => [
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css'
            ],
            'js' => [
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js',
                'backend/library/location.js',
                'backend/plugins/ckfinder_2/ckfinder.js',
                'backend/library/finder.js',
                
            ]
        ];
    }

}
