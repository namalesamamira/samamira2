<?php

namespace App\Services;

use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BlogSearch
{
    public function results(Request $request, ?Builder $query = null)
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'sort' => ['nullable', Rule::in(['relevance', 'alphabetical', 'created'])],
        ]);
        $term = mb_strtolower(trim($data['q'] ?? ''));
        $query ??= Post::published();
        $query->with('category', 'author', 'mainMedia');
        $score = [];
        $bindings = [];
        if ($term !== '') {
            $words = array_slice(preg_split('/\s+/u', $term), 0, 10);
            foreach ($words as $word) {
                // Escape LIKE wildcards so searches for '%' and '_' remain literal.
                $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $word).'%';
                $query->where(function (Builder $query) use ($like) {
                    $query->whereRaw("LOWER(title) LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("LOWER(COALESCE(excerpt, '')) LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("LOWER(body) LIKE ? ESCAPE '!'", [$like]);
                });
                $score[] = "(CASE WHEN LOWER(title) LIKE ? ESCAPE '!' THEN 10 ELSE 0 END
                    + CASE WHEN LOWER(COALESCE(excerpt, '')) LIKE ? ESCAPE '!' THEN 3 ELSE 0 END
                    + CASE WHEN LOWER(body) LIKE ? ESCAPE '!' THEN 1 ELSE 0 END)";
                array_push($bindings, $like, $like, $like);
            }
        }
        $sort = $data['sort'] ?? ($term === '' ? 'created' : 'relevance');
        if ($sort === 'alphabetical') {
            $query->orderByRaw('LOWER(title) ASC');
        } elseif ($sort === 'relevance' && $score) {
            $query->orderByRaw('('.implode(' + ', $score).' + CASE WHEN LOWER(title) = ? THEN 30 ELSE 0 END) DESC', [...$bindings, $term]);
        }

        return $query->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(config('blog.posts_per_page'))->withQueryString();
    }
}
