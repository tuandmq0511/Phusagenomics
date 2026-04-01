<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Interfaces\ReviewServiceInterface  as ReviewService;
use App\Repositories\Interfaces\ReviewRepositoryInterface as ReviewRepository;

use App\Http\Requests\Review\StoreReviewRequest;
use App\Http\Requests\Review\UpdateReviewRequest;
use App\Models\Review;

class ReviewController extends Controller
{
    protected $reviewService;
    protected $reviewRepository;

    public function __construct(
        ReviewService $reviewService,
        ReviewRepository $reviewRepository,
    ){
        $this->reviewService = $reviewService;
        $this->reviewRepository = $reviewRepository;
        
    }

    public function index(Request $request){
        $this->authorize('modules', 'review.index');
        $reviews = $this->reviewService->paginate($request);

        // dd($reviews);
      
        $config = [
            'js' => [
                'backend/js/plugins/switchery/switchery.js',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js'
            ],
            'css' => [
                'backend/css/plugins/switchery/switchery.css',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css'
            ],
            'model' => 'Review'
        ];
        $config['seo'] = __('messages.review');
        $template = 'backend.review.index';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'reviews'
        ));
    }

    public function delete($id){
        $this->authorize('modules', 'review.destroy');
        $config['seo'] = __('messages.review');
        $review = $this->reviewRepository->findById($id);
        $template = 'backend.review.delete';
        return view('backend.dashboard.layout', compact(
            'template',
            'review',
            'config',
        ));
    }

    public function approve($id){
        $this->authorize('modules', 'review.index');
        
        $review = $this->reviewRepository->findById($id);
        if($review){
            $this->reviewRepository->update($id, ['publish' => 1]);
            return redirect()->route('review.index')->with('success', __('content.review.approve_success'));
        }
        return redirect()->route('review.index')->with('error', __('content.review.not_found'));
    }

    public function reject($id){
        $this->authorize('modules', 'review.index');
        
        $review = $this->reviewRepository->findById($id);
        if($review){
            $this->reviewRepository->update($id, ['publish' => 2]);
            return redirect()->route('review.index')->with('success', __('content.review.reject_success'));
        }
        return redirect()->route('review.index')->with('error', __('content.review.not_found'));
    }

    public function destroy($id){

        if($this->reviewRepository->delete($id)){
            return redirect()->route('review.index')->with('success', __('messages.success.delete'));
        }
        return redirect()->route('review.index')->with('error', __('messages.error.delete'));
    }

    
    private function config(){
        return [
            'css' => [
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css'
            ],
            'js' => [
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js',
                'backend/plugins/ckfinder_2/ckfinder.js',
                'backend/library/finder.js',
                'backend/library/widget.js',
                'backend/plugins/ckeditor/ckeditor.js',
            ]
        ];
    }

}
