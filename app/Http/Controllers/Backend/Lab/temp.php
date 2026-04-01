<?php

namespace App\Http\Controllers\Backend\Lab;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Interfaces\PostServiceInterface  as PostService;
use App\Repositories\Interfaces\PostRepositoryInterface  as PostRepository;
use App\Http\Requests\Post\StorePostRequest;
use App\Http\Requests\Post\UpdatePostRequest;
use App\Classes\Nestedsetbie;
use App\Models\Language;

class temp extends Controller
{
    protected $postService;
    protected $postRepository;
    protected $languageRepository;
    protected $language;

    public function __construct(
        PostService $postService,
        PostRepository $postRepository,
    ){
        $this->middleware(function($request, $next){
            $locale = app()->getLocale(); // vn en cn
            $language = Language::where('canonical', $locale)->first();
            $this->language = $language->id;
            // $this->initialize();
            return $next($request);
        });

        $this->postService = $postService;
        $this->postRepository = $postRepository;
        // $this->initialize();
        
    }

    // private function initialize(){
    //     $this->nestedset = new Nestedsetbie([
    //         'table' => 'post_catalogues',
    //         'foreignkey' => 'post_catalogue_id',
    //         'language_id' =>  $this->language,
    //     ]);
    // } 

    public function index(Request $request){
        $this->authorize('modules', 'post.index');
        
       
        $template = 'backend.lab.lab.index';

        return view('backend.dashboard.layout', compact(
            'template',
            
        ));
    }

    public function create(){
        $this->authorize('modules', 'lab.create');
        
        $config = $this->configData();
        $config['seo'] = __('messages.lab');
        $config['method'] = 'create';
        $template = 'backend.lab.lab.create';
        
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
        ));
    }

    public function store(StorePostRequest $request){
        
    }

    public function edit($id){
        
        $template = 'backend.lab.lab.update';
        return view('backend.dashboard.layout', compact(
            'template',
            
        ));
    }

    public function update(){
        
    }

    public function delete($id){
        
       
    }

    public function destroy($id){
        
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