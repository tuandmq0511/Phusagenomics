<?php

namespace App\Http\Controllers\Backend\Post;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Interfaces\PostServiceInterface  as PostService;
use App\Repositories\Interfaces\PostRepositoryInterface  as PostRepository;
use App\Repositories\Interfaces\ProductRepositoryInterface  as ProductRepository;
use App\Http\Requests\Post\StorePostRequest;
use App\Http\Requests\Post\UpdatePostRequest;
use App\Classes\Nestedsetbie;
use App\Models\Language;

class PostController extends Controller
{
    protected $postService;
    protected $postRepository;
    protected $productRepository;
    protected $languageRepository;
    protected $language;

    public function __construct(
        PostService $postService,
        PostRepository $postRepository,
        ProductRepository $productRepository,
    ){
        $this->middleware(function($request, $next){
            $locale = app()->getLocale(); // vn en cn
            $language = Language::where('canonical', $locale)->first();
            $this->language = $language->id;
            $this->initialize();
            return $next($request);
        });

        $this->postService = $postService;
        $this->postRepository = $postRepository;
        $this->productRepository = $productRepository;
        $this->initialize();
        
    }

    private function initialize(){
        $this->nestedset = new Nestedsetbie([
            'table' => 'post_catalogues',
            'foreignkey' => 'post_catalogue_id',
            'language_id' =>  $this->language,
        ]);
    } 

    public function index(Request $request){
        $this->authorize('modules', 'post.index');
        $posts = $this->postService->paginate($request, $this->language);
        $config = [
            'js' => [
                'backend/js/plugins/switchery/switchery.js',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js'
            ],
            'css' => [
                'backend/css/plugins/switchery/switchery.css',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css'
            ],
            'model' => 'Post'
        ];
        $config['seo'] = __('messages.post');
        $template = 'backend.post.post.index';
        $dropdown  = $this->nestedset->Dropdown();
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'dropdown',
            'posts'
        ));
    }

    public function create(){
        $this->authorize('modules', 'post.create');
        $config = $this->configData();
        $config['seo'] = __('messages.post');
        $config['method'] = 'create';
        $dropdown  = $this->nestedset->Dropdown();
        $products = \App\Models\Product::where('publish', 2)
            ->with(['languages' => function($query){
                $query->where('language_id', $this->language);
            }])
            ->orderBy('order', 'ASC')
            ->orderBy('id', 'DESC')
            ->get();
        $template = 'backend.post.post.store';
        return view('backend.dashboard.layout', compact(
            'template',
            'dropdown',
            'config',
            'products',
        ));
    }

    public function store(StorePostRequest $request){
        $this->authorize('modules', 'post.create');
        if($this->postService->create($request, $this->language)){
            return redirect()->route('post.index')->with('success', __('messages.success.create'));
        }
        return redirect()->route('post.index')->with('error', __('messages.error.create'));
    }

    public function edit($id){
        $this->authorize('modules', 'post.update');
        $post = $this->postRepository->getPostById($id, $this->language);
        $config = $this->configData();
        $config['seo'] = __('messages.post');
        $config['method'] = 'edit';
        $dropdown  = $this->nestedset->Dropdown();
        $products = \App\Models\Product::where('publish', 2)
            ->with(['languages' => function($query){
                $query->where('language_id', $this->language);
            }])
            ->orderBy('order', 'ASC')
            ->orderBy('id', 'DESC')
            ->get();
        $album = json_decode($post->album);
        $template = 'backend.post.post.store';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'dropdown',
            'post',
            'album',
            'products',
        ));
    }

    public function update($id, UpdatePostRequest $request){
        $this->authorize('modules', 'post.update');
        if($this->postService->update($id, $request, $this->language)){
            return redirect()->route('post.index')->with('success', __('messages.success.update'));
        }
        return redirect()->route('post.index')->with('error', __('messages.error.update'));
    }

    public function delete($id){
        $this->authorize('modules', 'post.destroy');
        $config['seo'] = __('messages.post');
        $post = $this->postRepository->getPostById($id, $this->language);
        $template = 'backend.post.post.delete';
        return view('backend.dashboard.layout', compact(
            'template',
            'post',
            'config',
        ));
    }

    public function destroy($id){
        $this->authorize('modules', 'post.destroy');
        if($this->postService->destroy($id)){
            return redirect()->route('post.index')->with('success', __('messages.success.delete'));
        }
        return redirect()->route('post.index')->with('error', __('messages.error.delete'));
    }

    private function configData(){
        return [
            'js' => [
                'backend/plugins/ckeditor/ckeditor.js',
                'backend/plugins/ckfinder_2/ckfinder.js',
                'backend/library/finder.js',
                'backend/library/seo.js',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js'
            ],
            'css' => [
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css'
            ]
          
        ];
    }

   

}
