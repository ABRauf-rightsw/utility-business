<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Services\CompressedImages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BlogController
{
    public function index()
    {
        $posts = Post::published()->with('cover')->latest('published_at')->latest('id')->paginate(9);
        abort_if($posts->currentPage() > $posts->lastPage(), 404);

        return view('blog', ['posts' => $posts, 'intro' => DB::table('pages')->whereSlug('blog')->value('body')]);
    }

    public function article(string $slug)
    {
        return view('post', ['post' => Post::published()->whereSlug($slug)->firstOrFail()]);
    }

    public function cover(string $slug, CompressedImages $images)
    {
        $post = Post::whereSlug($slug)->firstOrFail();
        abort_unless($post->published_at?->isPast() || request()->user()?->can('publish'), 404);

        return $images->serve($post->cover);
    }

    public function manage()
    {
        return view('posts', ['posts' => Post::latest('updated_at')->paginate(20)]);
    }

    public function editor(?Post $post = null)
    {
        return view('editor', ['post' => $post ?? new Post]);
    }

    public function save(Request $request, CompressedImages $images, ?Post $post = null)
    {
        $data = $request->validate(['title' => 'required|string|max:160', 'body' => 'required|string|max:50000', 'category' => 'required|string|max:60', 'mode' => 'required|in:draft,publish', 'cover' => CompressedImages::RULE]);
        $images->replace($request->file('cover'), 'cover', function () use ($data, $post) {
            return DB::transaction(function () use ($data, $post) {
                $item = $post ? Post::lockForUpdate()->findOrFail($post->id) : new Post;
                $item->title = $data['title'];
                $item->body = $data['body'];
                $item->category = $data['category'];
                $item->slug ??= (substr(Str::slug($item->title), 0, 145) ?: 'article').'-'.Str::lower(Str::random(10));
                $item->published_at = $data['mode'] === 'publish' ? ($item->published_at ?? now()) : null;
                $item->save();

                return $item;
            });
        });

        return redirect('/platform/posts')->with('notice', $data['mode'] === 'publish' ? 'Article published.' : 'Draft saved. Article is private.');
    }
}
