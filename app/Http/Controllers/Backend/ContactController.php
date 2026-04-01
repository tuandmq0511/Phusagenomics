<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Hiển thị danh sách tin nhắn liên hệ
     */
    public function index(Request $request)
    {
        $config = [
            'seo' => [
                'meta_title' => __('content.contact.seo_title'),
                'meta_description' => __('content.contact.seo_description')
            ]
        ];

        // Lấy danh sách tin nhắn liên hệ
        $contacts = Contact::orderBy('created_at', 'desc')
                          ->paginate(20);

        // Nếu có ID trong request, đánh dấu đã đọc
        if ($request->has('id')) {
            $contact = Contact::find($request->id);
            if ($contact && !$contact->is_read) {
                $contact->markAsRead();
            }
        }

        return view('backend.contact.index', compact('config', 'contacts'));
    }

    /**
     * Hiển thị chi tiết tin nhắn liên hệ
     */
    public function show($id)
    {
        $contact = Contact::findOrFail($id);
        
        // Đánh dấu đã đọc nếu chưa đọc
        if (!$contact->is_read) {
            $contact->markAsRead();
        }
        
        return view('backend.contact.show', compact('contact'));
    }

    /**
     * Đánh dấu tin nhắn đã đọc
     */
    public function markAsRead($id)
    {
        try {
            $contact = Contact::findOrFail($id);
            $contact->markAsRead();
            
            return response()->json([
                'success' => true,
                'message' => __('content.contact.marked_read')
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => __('content.contact.error_generic')
            ]);
        }
    }
}
