<?php

namespace App\Http\Controllers;

use App\Models\Author;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use XMLWriter;

class BlogFeedController extends Controller
{
    public function feed()
    {
        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('rss');
        $xml->writeAttribute('version', '2.0');
        $xml->startElement('channel');
        $xml->writeElement('title', config('app.name'));
        $xml->writeElement('link', route('blog.index'));
        $xml->writeElement('description', 'Latest published articles');
        foreach (Post::published()->latest('published_at')->orderByDesc('id')->limit(50)->get() as $post) {
            $xml->startElement('item');
            $xml->writeElement('title', $post->title);
            $xml->writeElement('link', route('blog.show', $post->slug));
            $xml->writeElement('guid', route('blog.show', $post->slug));
            $xml->writeElement('pubDate', $post->published_at->toRssString());
            $xml->writeElement('description', $post->excerpt ?: strip_tags($post->renderedBody()));
            $xml->endElement();
        }
        $xml->endElement();
        $xml->endElement();
        $xml->endDocument();

        return response($xml->outputMemory(), 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }

    public function sitemap()
    {
        return response()->stream(function () {
            $xml = new XMLWriter;
            $xml->openMemory();
            $xml->startDocument('1.0', 'UTF-8');
            $xml->startElement('urlset');
            $xml->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');
            $write = function (string $url, ?string $modified = null) use ($xml) {
                $xml->startElement('url');
                $xml->writeElement('loc', $url);
                if ($modified) {
                    $xml->writeElement('lastmod', $modified);
                }
                $xml->endElement();
                echo $xml->flush();
            };
            $write(route('blog.index'));
            foreach (Post::published()->orderBy('id')->lazyById(200) as $post) {
                $write(route('blog.show', $post->slug), $post->updated_at->toIso8601String());
            }
            foreach ([Category::class => 'category', Tag::class => 'tag', Author::class => 'author'] as $model => $route) {
                foreach ($model::whereHas('posts', fn ($query) => $query->whereIn('posts.id', Post::published()->select('id')))->orderBy('id')->lazyById(200) as $record) {
                    $write(route("blog.{$route}", $record->slug));
                }
            }
            $xml->endElement();
            $xml->endDocument();
            echo $xml->flush();
        }, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
