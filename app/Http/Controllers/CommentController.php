<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;

class CommentController extends Controller
{
    public function store(Request $request, Post $post)
    {
        abort_unless(Post::published()->whereKey($post->id)->exists(), 404);
        $data = $request->validate([
            'author_name' => ['required', 'string', 'max:100'],
            'author_email' => ['required', 'email', 'max:255'],
            'body' => ['required', 'string', 'min:3', 'max:3000'],
            'website' => ['nullable', 'string', 'max:0'],
            'comment_token' => ['required', 'string'],
        ]);
        try {
            $token = json_decode(Crypt::decryptString($data['comment_token']), true, flags: JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException $exception) {
            throw ValidationException::withMessages(['body' => 'The comment form expired. Reload the article and try again.']);
        }
        if (! is_array($token) || ($token['post'] ?? null) !== $post->id || ! is_int($token['time'] ?? null)
            || now()->timestamp - $token['time'] < 3 || now()->timestamp - $token['time'] > 7200) {
            throw ValidationException::withMessages(['body' => 'Please reload the article, wait a few seconds, then submit your comment.']);
        }
        if (preg_match_all('~https?://~i', $data['body']) > 2) {
            throw ValidationException::withMessages(['body' => 'Comments may contain at most two links.']);
        }
        $post->comments()->create([
            'author_name' => $data['author_name'],
            'author_email' => $data['author_email'],
            'body' => $data['body'],
            'approved' => false,
        ]);

        return redirect()->to(route('blog.show', $post->slug).'#comments')
            ->with('status', 'Your comment was submitted and is awaiting moderation.');
    }
}
