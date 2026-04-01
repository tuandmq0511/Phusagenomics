<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use App\Traits\QueryScopes;

class Language extends Model
{
    use HasFactory, SoftDeletes, QueryScopes;

    protected $fillable = [
        'name',
        'canonical',
        'publish',
        'user_id',
        'image',
        'current',
    ];

    protected $table = 'languages';


    public function post_catalogues(){
        return $this->belongsToMany(PostCatalogue::class, 'post_catalogue_language' , 'language_id', 'post_catalogue_id')
        ->withPivot(
            'name',
            'canonical',
            'meta_title',
            'meta_keyword',
            'meta_description',
            'description',
            'content'
        )->withTimestamps();
    }

    public function posts(){
        return $this->belongsToMany(Post::class, 'post_language' , 'language_id', 'post_id')
        ->withPivot(
            'name',
            'canonical',
            'meta_title',
            'meta_keyword',
            'meta_description',
            'description',
            'content'
        )->withTimestamps();
    }

    public function product_catalogues(){
        return $this->belongsToMany(ProductCatalogue::class, 'product_catalogue_language' , 'language_id', 'product_catalogue_id')
        ->withPivot(
            'name',
            'canonical',
            'meta_title',
            'meta_keyword',
            'meta_description',
            'description',
            'content'
        )->withTimestamps();
    }

    public function products(){
        return $this->belongsToMany(Product::class, 'product_language' , 'language_id', 'product_id')
        ->withPivot(
            'name',
            'canonical',
            'meta_title',
            'meta_keyword',
            'meta_description',
            'description',
            'content'
        )->withTimestamps();
    }

    public function product_variants(){
        return $this->belongsToMany(Product::class, 'product_variant_language' , 'language_id', 'product_variant_id')
        ->withPivot(
            'name',
        )->withTimestamps();
    }

    public function menus(){
        return $this->belongsToMany(Menu::class, 'post_catalogue_language' , 'language_id', 'menu_id')
        ->withPivot(
            'name',
            'canonical',
        )->withTimestamps();
    }

    public function systems(){
        return  $this->hasMany(System::class, 'language_id', 'id');
    }

    /**
     * ID ngôn ngữ tiếng Việt (canonical vn/vi). Không giả định id=1 — nhiều DB đặt EN=1, VI=2.
     */
    public static function defaultVietnameseLanguageId(): int
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }

        $id = static::query()
            ->whereNull('deleted_at')
            ->whereIn(DB::raw('LOWER(TRIM(canonical))'), ['vn', 'vi'])
            ->value('id');

        if (! $id) {
            $id = static::query()
                ->whereNull('deleted_at')
                ->where('current', 1)
                ->value('id');
        }

        if (! $id) {
            $id = static::query()->value('id');
        }

        $cached = (int) $id;

        return $cached;
    }
    
}
