<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CommentController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['status' => ['nullable', Rule::in(['pending', 'approved', 'rejected'])]]);
        $status = $data['status'] ?? 'pending';
        $comments = Comment::with('post')->when($status === 'approved', fn ($query) => $query->where('approved', true))
            ->when($status !== 'approved', fn ($query) => $query->where('approved', false))
            ->when($status === 'pending', fn ($query) => $query->whereNull('rejected_at'))
            ->when($status === 'rejected', fn ($query) => $query->whereNotNull('rejected_at'))
            ->latest()->orderByDesc('id')->paginate(20)->withQueryString();

        return view('admin.comments.index', compact('comments', 'status'));
    }

    public function update(Request $request, Comment $comment)
    {
        $data = $request->validate(['action' => ['required', Rule::in(['approve', 'reject'])]]);
        $comment->update([
            'approved' => $data['action'] === 'approve',
            'rejected_at' => $data['action'] === 'reject' ? now() : null,
        ]);

        return redirect()->route('admin.comments.index')->with('status', 'Comment '.$data['action'].'d.');
    }
}
