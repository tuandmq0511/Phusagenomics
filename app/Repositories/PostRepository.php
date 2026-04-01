<?php

namespace App\Repositories;

use App\Models\Post;
use App\Repositories\Interfaces\PostRepositoryInterface;
use App\Repositories\BaseRepository;

/**
 * Class UserService
 * @package App\Services
 */
class PostRepository extends BaseRepository implements PostRepositoryInterface
{
    protected $model;

    public function __construct(
        Post $model
    ){
        $this->model = $model;
    }

    

    public function getPostById(int $id = 0, $language_id = 0){
        // Tìm với ngôn ngữ hiện tại
        $post = $this->model->select([
                'posts.id',
                'posts.post_catalogue_id',
                'posts.product_id',
                'posts.image',
                'posts.icon',
                'posts.album',
                'posts.publish',
                'posts.follow',
                'posts.video',
                'tb2.name',
                'tb2.description',
                'tb2.content',
                'tb2.meta_title',
                'tb2.meta_keyword',
                'tb2.meta_description',
                'tb2.canonical',
            ]
        )
        ->join('post_language as tb2', 'tb2.post_id', '=','posts.id')
        ->with(['post_catalogues', 'product.languages'])
        ->where('tb2.language_id', '=', $language_id)
        ->find($id);
        
        // Nếu không tìm thấy, fallback về ngôn ngữ mặc định (vi = 1)
        if(is_null($post) && $language_id != 1){
            $post = $this->model->select([
                    'posts.id',
                    'posts.post_catalogue_id',
                    'posts.product_id',
                    'posts.image',
                    'posts.icon',
                    'posts.album',
                    'posts.publish',
                    'posts.follow',
                    'posts.video',
                    'tb2.name',
                    'tb2.description',
                    'tb2.content',
                    'tb2.meta_title',
                    'tb2.meta_keyword',
                    'tb2.meta_description',
                    'tb2.canonical',
                ]
            )
            ->join('post_language as tb2', 'tb2.post_id', '=','posts.id')
            ->with(['post_catalogues', 'product.languages'])
            ->where('tb2.language_id', '=', 1) // Ngôn ngữ mặc định (tiếng Việt)
            ->find($id);
        }
        
        return $post;
    }

    public function paginateWithLanguageFallback($request, int $languageId, int $fallbackLanguageId = 1)
    {
        $perPage = $request->integer('perpage', 20);
        $keyword = addslashes($request->input('keyword'));
        $publish = $request->integer('publish');
        $postCatalogueId = $request->integer('post_catalogue_id');

        $sortBy = $request->input('sortBy', 'id');
        $sortOrder = strtolower($request->input('sortOrder', 'desc')) === 'asc' ? 'ASC' : 'DESC';

        $query = $this->model->select([
                'posts.id',
                'posts.publish',
                'posts.image',
                'posts.order',
                \DB::raw('COALESCE(cur.name, fb.name) as name'),
                \DB::raw('COALESCE(cur.canonical, fb.canonical) as canonical'),
            ])
            ->leftJoin('post_language as cur', function($join) use ($languageId){
                $join->on('cur.post_id', '=', 'posts.id')
                    ->where('cur.language_id', '=', $languageId);
            })
            ->leftJoin('post_language as fb', function($join) use ($fallbackLanguageId){
                $join->on('fb.post_id', '=', 'posts.id')
                    ->where('fb.language_id', '=', $fallbackLanguageId);
            })
            ->leftJoin('post_catalogue_post as tb3', 'posts.id', '=', 'tb3.post_id')
            ->with(['post_catalogues', 'languages'])
            ->where(function($q){
                $q->whereNotNull('cur.post_id')->orWhereNotNull('fb.post_id');
            });

        if($postCatalogueId > 0){
            $query->whereRaw(
                'tb3.post_catalogue_id IN (
                    SELECT DISTINCT post_catalogues.id
                    FROM post_catalogues
                    WHERE lft >= (SELECT lft FROM post_catalogues as pc WHERE pc.id = ?)
                    AND rgt <= (SELECT rgt FROM post_catalogues as pc WHERE pc.id = ?)
                )',
                [$postCatalogueId, $postCatalogueId]
            );
        }

        if(!empty($keyword)){
            $query->whereRaw('COALESCE(cur.name, fb.name) LIKE ?', ['%' . $keyword . '%']);
        }

        if(!empty($publish)){
            $query->where('posts.publish', '=', $publish);
        }

        if ($sortBy === 'order') {
            $query->orderBy('posts.order', $sortOrder)->orderBy('posts.id', 'DESC');
        } else {
            $query->orderBy('posts.id', 'DESC');
        }

        return $query->distinct('posts.id')
            ->paginate($perPage)
            ->withQueryString()
            ->withPath('/admin/post/index');
    }

}
