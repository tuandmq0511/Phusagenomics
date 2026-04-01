<?php

namespace App\Services;

use App\Services\Interfaces\PostServiceInterface;
use App\Services\BaseService;
use App\Repositories\Interfaces\PostRepositoryInterface as PostRepository;
use App\Repositories\Interfaces\RouterRepositoryInterface as RouterRepository;
use App\Models\Language;
use App\Models\Post;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Class PostService
 * @package App\Services
 */
class PostService extends BaseService implements PostServiceInterface
{
    protected $postRepository;
    protected $routerRepository;
    
    public function __construct(
        PostRepository $postRepository,
        RouterRepository $routerRepository,
    ){
        $this->postRepository = $postRepository;
        $this->routerRepository = $routerRepository;
        $this->controllerName = 'PostController';
    }

    private function whereRaw($request, $languageId, $postCatalogue = null){
        $rawCondition = [];
        if($request->integer('post_catalogue_id') > 0 || !is_null($postCatalogue)){
            $catId = ($request->integer('post_catalogue_id') > 0) ? $request->integer('post_catalogue_id') : $postCatalogue->id;
            // Cho phép cả ngôn ngữ hiện tại và ngôn ngữ mặc định (1) để có thể fallback
            $rawCondition['whereRaw'] =  [
                [
                    'tb3.post_catalogue_id IN (
                        SELECT DISTINCT post_catalogues.id
                        FROM post_catalogues
                        JOIN post_catalogue_language ON post_catalogues.id = post_catalogue_language.post_catalogue_id
                        WHERE lft >= (SELECT lft FROM post_catalogues as pc WHERE pc.id = ?)
                        AND rgt <= (SELECT rgt FROM post_catalogues as pc WHERE pc.id = ?)
                        AND post_catalogue_language.language_id IN ('.$languageId.', 1)
                    )',
                    [$catId, $catId]
                ]
            ];
            
        }
        return $rawCondition;
    }

    public function paginate($request, $languageId, $postCatalogue = null, $page = 1, $extend = []){
        if($request->is('admin/*') && is_null($postCatalogue)){
            return $this->postRepository->paginateWithLanguageFallback($request, $languageId, 1);
        }

        // Set current page resolver if page is provided or if it's a post catalogue
        if(!is_null($postCatalogue) || $page > 1){
            Paginator::currentPageResolver(function () use ($request, $page) {
                // Get page from request query string if available, otherwise use provided $page
                return $request->query('page', $page);
            });
        }
     
        $perPage = (!is_null($postCatalogue))  ? 9 : 20;
        // Thử load với ngôn ngữ hiện tại trước
        $condition = [
            'keyword' => addslashes($request->input('keyword')),
            'publish' => $request->integer('publish'),
            'where' => [
                ['tb2.language_id', '=', $languageId],
            ],
        ];

        $paginationConfig = [
            'path' => ($extend['path']) ?? 'admin/post/index', 
            'groupBy' => $this->paginateSelect()
        ];

        // Sắp xếp theo order hoặc theo tham số từ request
        $sortBy = $request->input('sortBy', 'id');
        $sortOrder = $request->input('sortOrder', 'desc');
        
        // Validate sortOrder
        $sortOrder = strtolower($sortOrder) === 'desc' ? 'DESC' : 'ASC';
        
        // Xử lý sắp xếp
        if ($sortBy === 'order') {
            $orderBy = [
                ['posts.order', $sortOrder],
                ['posts.id', 'DESC']
            ];
        } else {
            // Mặc định sắp xếp theo id DESC
            $orderBy = ['posts.id', 'DESC'];
        }
        $relations = ['post_catalogues', 'languages'];
        $rawQuery = $this->whereRaw($request, $languageId, $postCatalogue);

        $joins = [
            ['post_language as tb2', 'tb2.post_id', '=', 'posts.id'],
            ['post_catalogue_post as tb3', 'posts.id', '=', 'tb3.post_id'],
        ];

        $posts = $this->postRepository->pagination(
            $this->paginateSelect(), 
            $condition, 
            $perPage,
            $paginationConfig,  
            $orderBy,
            $joins,  
            $relations,
            $rawQuery
        ); 

        // Nếu không có posts với ngôn ngữ hiện tại, thử fallback về ngôn ngữ mặc định (1)
        if($posts->total() == 0 && $languageId != 1){
            $condition['where'] = [
                ['tb2.language_id', '=', 1], // Fallback về tiếng Việt
            ];
            // Tạo lại rawQuery với languageId = 1
            $rawQuery = $this->whereRaw($request, 1, $postCatalogue);
            $posts = $this->postRepository->pagination(
                $this->paginateSelect(), 
                $condition, 
                $perPage,
                $paginationConfig,  
                $orderBy,
                $joins,  
                $relations,
                $rawQuery
            );
        }

        return $posts;
    }

    public function create($request, $languageId){
        DB::beginTransaction();
        try{
            $post = $this->createPost($request);
            if($post->id > 0){
                $this->updateLanguageForPost($post, $request, $languageId);
                $this->updateCatalogueForPost($post, $request);
                $this->createRouter($post, $request, $this->controllerName, $languageId);
            }
            DB::commit();
            return true;
        }catch(\Exception $e ){
            DB::rollBack();
            // Log::error($e->getMessage());
            echo $e->getMessage();die();
            return false;
        }
    }

    public function update($id, $request, $languageId){
        DB::beginTransaction();
        try{
            $post = $this->postRepository->findById($id);
            if($this->uploadPost($post, $request)){
                $this->updateLanguageForPost($post, $request, $languageId);
                $this->updateCatalogueForPost($post, $request);
                $this->updateRouter(
                    $post, $request, $this->controllerName, $languageId
                );
            }
            DB::commit();
            return true;
        }catch(\Exception $e ){
            DB::rollBack();
            // Log::error($e->getMessage());
            echo $e->getMessage();die();
            return false;
        }
    }

    public function destroy($id){
        DB::beginTransaction();
        try{
            $post = $this->postRepository->delete($id);
            $this->routerRepository->forceDeleteByCondition([
                ['module_id', '=', $id],
                ['controllers', '=', 'App\Http\Controllers\Frontend\PostController'],
            ]);
            DB::commit();
            return true;
        }catch(\Exception $e ){
            DB::rollBack();
            // Log::error($e->getMessage());
            // echo $e->getMessage();die();
            return false;
        }
    }

    private function createPost($request){
        $payload = $request->only($this->payload());
        $payload['user_id'] = Auth::id();
        $payload['album'] = $this->formatAlbum($request);
        $post = $this->postRepository->create($payload);
        return $post;
    }

    private function uploadPost($post, $request){
        $payload = $request->only($this->payload());
        $payload['album'] = $this->formatAlbum($request);
        return $this->postRepository->update($post->id, $payload);
    }

    private function updateLanguageForPost($post, $request, $languageId){
        $payload = $request->only($this->payloadLanguage());
        $payload = $this->formatLanguagePayload($payload, $post->id, $languageId);
        $post->languages()->detach([$languageId, $post->id]);
        return $this->postRepository->createPivot($post, $payload, 'languages');
    }

    private function updateCatalogueForPost($post, $request){
        $post->post_catalogues()->sync($this->catalogue($request));
    }

    private function formatLanguagePayload($payload, $postId, $languageId){
        $payload['canonical'] = Str::slug($payload['canonical']);
        $payload['language_id'] =  $languageId;
        $payload['post_id'] = $postId;
        return $payload;
    }


    private function catalogue($request){
        if($request->input('catalogue') != null){
            return array_unique(array_merge($request->input('catalogue'), [$request->post_catalogue_id]));
        }
        return [$request->post_catalogue_id];
    }
    
    

    private function paginateSelect(){
        return [
            'posts.id', 
            'posts.publish',
            'posts.image',
            'posts.order',
            'tb2.name', 
            'tb2.canonical',
        ];
    }

    private function payload(){
        return [
            'follow',
            'publish',
            'image',
            'album',
            'post_catalogue_id',
            'product_id',
            'video',
        ];
    }

    private function payloadLanguage(){
        return [
            'name',
            'description',
            'content',
            'meta_title',
            'meta_keyword',
            'meta_description',
            'canonical'
        ];
    }

    public function getLatestPostsByCatalogue($postCatalogue, $languageId, $limit = 3){
        if(is_null($postCatalogue)){
            return collect([]);
        }

        // Lấy lft/rgt của catalogue gốc — không join post_catalogue_language theo locale
        // (join theo ngôn ngữ có thể loại bỏ nhầm bài khi cây danh mục thiếu bản dịch).
        $catalogueLft = $postCatalogue->lft;
        $catalogueRgt = $postCatalogue->rgt;

        $postIds = Post::query()
            ->select('posts.id')
            ->distinct()
            ->join('post_catalogue_post as tb3', 'posts.id', '=', 'tb3.post_id')
            ->join('post_catalogues as pc', 'tb3.post_catalogue_id', '=', 'pc.id')
            ->where('posts.publish', '=', 2)
            ->where('pc.lft', '>=', $catalogueLft)
            ->where('pc.rgt', '<=', $catalogueRgt)
            ->orderBy('posts.created_at', 'DESC')
            ->orderBy('posts.id', 'DESC')
            ->limit($limit)
            ->pluck('posts.id');

        if($postIds->isEmpty()){
            return collect([]);
        }

        $postIdsArray = $postIds->toArray();
        $fallbackLanguageId = Language::defaultVietnameseLanguageId();
        $languageIds = array_values(array_unique(array_filter([(int) $languageId, $fallbackLanguageId])));

        $posts = Post::whereIn('id', $postIds)
            ->where('publish', '=', 2)
            ->with(['languages' => function($query) use ($languageIds) {
                $query->whereIn('language_id', $languageIds);
            }])
            ->get()
            ->sortBy(function($post) use ($postIdsArray) {
                $index = array_search($post->id, $postIdsArray);

                return $index !== false ? $index : 9999;
            })
            ->values()
            ->map(function ($post) use ($languageId, $fallbackLanguageId) {
                $langs = $post->languages;
                $pick = $langs->firstWhere('id', $languageId)
                    ?? $langs->firstWhere('id', $fallbackLanguageId)
                    ?? $langs->first();
                $post->setRelation('languages', $pick ? collect([$pick]) : collect());

                return $post;
            })
            ->filter(fn ($p) => $p->languages->isNotEmpty())
            ->values()
            ->take($limit);

        return $posts;
    }


}
