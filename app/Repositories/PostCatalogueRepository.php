<?php

namespace App\Repositories;

use App\Models\Language;
use App\Models\PostCatalogue;
use App\Repositories\Interfaces\PostCatalogueRepositoryInterface;
use App\Repositories\BaseRepository;


/**
 * Class UserService
 * @package App\Services
 */
class PostCatalogueRepository extends BaseRepository implements PostCatalogueRepositoryInterface
{
    protected $model;

    public function __construct(
        PostCatalogue $model
    ){
        $this->model = $model;
    }

    

    public function getPostCatalogueById(int $id = 0, $language_id = 0){
        // Tìm với ngôn ngữ hiện tại
        $postCatalogue = $this->model->select([
                'post_catalogues.id',
                'post_catalogues.parent_id',
                'post_catalogues.image',
                'post_catalogues.icon',
                'post_catalogues.album',
                'post_catalogues.publish',
                'post_catalogues.follow',
                'post_catalogues.lft',
                'post_catalogues.rgt',
                'tb2.name',
                'tb2.description',
                'tb2.content',
                'tb2.meta_title',
                'tb2.meta_keyword',
                'tb2.meta_description',
                'tb2.canonical',
            ]
        )
        ->join('post_catalogue_language as tb2', 'tb2.post_catalogue_id', '=','post_catalogues.id')
        ->where('tb2.language_id', '=', $language_id)
        ->find($id);
        
        // Nếu không tìm thấy, fallback về ngôn ngữ mặc định (vi = 1)
        if(is_null($postCatalogue) && $language_id != 1){
            $postCatalogue = $this->model->select([
                    'post_catalogues.id',
                    'post_catalogues.parent_id',
                    'post_catalogues.image',
                    'post_catalogues.icon',
                    'post_catalogues.album',
                    'post_catalogues.publish',
                    'post_catalogues.follow',
                    'post_catalogues.lft',
                    'post_catalogues.rgt',
                    'tb2.name',
                    'tb2.description',
                    'tb2.content',
                    'tb2.meta_title',
                    'tb2.meta_keyword',
                    'tb2.meta_description',
                    'tb2.canonical',
                ]
            )
            ->join('post_catalogue_language as tb2', 'tb2.post_catalogue_id', '=','post_catalogues.id')
            ->where('tb2.language_id', '=', 1) // Ngôn ngữ mặc định (tiếng Việt)
            ->find($id);
        }
        
        return $postCatalogue;
    }

    public function getPostCatalogueByName(string $name = '', $language_id = 0){
        // Thử tìm chính xác trước
        $catalogue = $this->model->select([
                'post_catalogues.id',
                'post_catalogues.parent_id',
                'post_catalogues.image',
                'post_catalogues.icon',
                'post_catalogues.album',
                'post_catalogues.publish',
                'post_catalogues.follow',
                'post_catalogues.lft',
                'post_catalogues.rgt',
                'tb2.name',
                'tb2.description',
                'tb2.content',
                'tb2.meta_title',
                'tb2.meta_keyword',
                'tb2.meta_description',
                'tb2.canonical',
            ]
        )
        ->join('post_catalogue_language as tb2', 'tb2.post_catalogue_id', '=','post_catalogues.id')
        ->where('tb2.language_id', '=', $language_id)
        ->where('tb2.name', '=', $name)
        ->where('post_catalogues.publish', '=', 2)
        ->first();
        
        // Nếu không tìm thấy, thử tìm với LIKE (linh hoạt hơn)
        if(!$catalogue){
            $catalogue = $this->model->select([
                    'post_catalogues.id',
                    'post_catalogues.parent_id',
                    'post_catalogues.image',
                    'post_catalogues.icon',
                    'post_catalogues.album',
                    'post_catalogues.publish',
                    'post_catalogues.follow',
                    'post_catalogues.lft',
                    'post_catalogues.rgt',
                    'tb2.name',
                    'tb2.description',
                    'tb2.content',
                    'tb2.meta_title',
                    'tb2.meta_keyword',
                    'tb2.meta_description',
                    'tb2.canonical',
                ]
            )
            ->join('post_catalogue_language as tb2', 'tb2.post_catalogue_id', '=','post_catalogues.id')
            ->where('tb2.language_id', '=', $language_id)
            ->where('tb2.name', 'LIKE', '%'.$name.'%')
            ->where('post_catalogues.publish', '=', 2)
            ->first();
        }
        
        return $catalogue;
    }

    /**
     * Tìm danh mục theo tên: thử locale hiện tại (mọi biến thể tên), rồi thử tiếng Việt (canonical vn/vi).
     * Không giả định language_id=1 là tiếng Việt.
     *
     * @param  array<int, string>  $alternativeNames  Ví dụ EN: "Featured Research"
     */
    public function getPostCatalogueByNameOrFallback(string $name = '', int $language_id = 0, array $alternativeNames = [])
    {
        $viLangId = Language::defaultVietnameseLanguageId();
        $names = array_values(array_unique(array_filter(array_merge([$name], $alternativeNames))));

        foreach ($names as $tryName) {
            $catalogue = $this->getPostCatalogueByName($tryName, $language_id);
            if ($catalogue) {
                return $catalogue;
            }
        }

        if ($language_id !== $viLangId) {
            foreach ($names as $tryName) {
                $catalogue = $this->getPostCatalogueByName($tryName, $viLangId);
                if ($catalogue) {
                    return $catalogue;
                }
            }
        }

        return null;
    }

    public function paginateWithLanguageFallback($request, int $languageId, int $fallbackLanguageId = 1)
    {
        $perPage = $request->integer('perpage');
        $keyword = addslashes($request->input('keyword'));
        $publish = $request->integer('publish');

        $query = $this->model->select([
                'post_catalogues.id',
                'post_catalogues.publish',
                'post_catalogues.image',
                'post_catalogues.level',
                'post_catalogues.order',
                \DB::raw('COALESCE(cur.name, fb.name) as name'),
                \DB::raw('COALESCE(cur.canonical, fb.canonical) as canonical'),
            ])
            ->leftJoin('post_catalogue_language as cur', function($join) use ($languageId) {
                $join->on('cur.post_catalogue_id', '=', 'post_catalogues.id')
                    ->where('cur.language_id', '=', $languageId);
            })
            ->leftJoin('post_catalogue_language as fb', function($join) use ($fallbackLanguageId) {
                $join->on('fb.post_catalogue_id', '=', 'post_catalogues.id')
                    ->where('fb.language_id', '=', $fallbackLanguageId);
            })
            ->with(['languages'])
            // Chỉ lấy các danh mục có ít nhất 1 bản ghi ngôn ngữ (current hoặc fallback)
            ->where(function($q){
                $q->whereNotNull('cur.post_catalogue_id')
                  ->orWhereNotNull('fb.post_catalogue_id');
            });

        if(!empty($keyword)){
            $query->where(function($q) use ($keyword){
                $q->whereRaw('COALESCE(cur.name, fb.name) LIKE ?', ['%' . $keyword . '%']);
            });
        }

        if(!empty($publish)){
            $query->where('post_catalogues.publish', '=', $publish);
        }

        return $query->orderBy('post_catalogues.lft', 'ASC')
            ->paginate($perPage)
            ->withQueryString()
            ->withPath('/post.catalogue.index');
    }

   

}