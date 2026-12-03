<?php

namespace App\Http\Controllers;

use App\Models\SecurityPost;
use Illuminate\View\View;

class SecurityPostController extends Controller
{
    public function index(): View
    {
        $posts = SecurityPost::query()
            ->withCount(['assignedUsers', 'returnRecords'])
            ->orderBy('name')
            ->get();

        return view('admin.posts.index', compact('posts'));
    }
}