<?php  
namespace App\Http\ViewComposers;

use Illuminate\View\View;
use App\Repositories\Interfaces\LanguageRepositoryInterface  as LanguageRepository;

class LanguageComposer
{

    protected $language;
    protected $languageRepository;
    public function __construct(
        LanguageRepository $languageRepository,
        $language
    ){
        $this->languageRepository = $languageRepository;
    }

    public function compose(View $view)
    {
        // Cache languages để tránh query DB mỗi page load (ViewComposer chạy trên mọi view)
        $languages = \Cache::remember('languages_all', 3600, function(){
            return $this->languageRepository->findByCondition(...$this->agrument());
        });
        $view->with('languages', $languages);
    }

    private function agrument(){
        return [
            'condition' => [
                config('apps.general.defaultPublish')
            ],
            'flag' => true,
            'relation' => [],
            'orderBy' => ['current', 'desc']
        ];
    }

}