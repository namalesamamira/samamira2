<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;
use InvalidArgumentException;
use RuntimeException;

class BlogContent
{
    public function editor(): string
    {
        $editor = config('blog.editor', 'markdown');
        if (! in_array($editor, ['markdown', 'html'], true)) {
            throw new InvalidArgumentException('BLOG_EDITOR must be markdown or html.');
        }

        return $editor;
    }

    public function render(string $body, string $format = 'markdown'): string
    {
        return match ($format) {
            'markdown' => app(BlogMarkdown::class)->render($body),
            'html' => $this->sanitizeHtml($body),
            default => throw new InvalidArgumentException('Unknown blog body format.'),
        };
    }

    public function inlineImages(string $body, string $format): array
    {
        $document = $this->document($this->render($body, $format));
        $filenames = [];
        $pattern = '~^(?:'.preg_quote(asset('img'), '~').'|/img)/[a-z][a-z0-9_-]*/([a-zA-Z0-9][a-zA-Z0-9._-]*\.(?:jpe?g|png|gif))(?:[?#].*)?$~i';
        foreach ($document->getElementsByTagName('img') as $image) {
            if (preg_match($pattern, $image->getAttribute('src'), $match)) {
                $filenames[] = $match[1];
            }
        }

        return array_unique($filenames);
    }

    private function document(string $html): DOMDocument
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            if (! $document->loadHTML('<?xml encoding="UTF-8"><!DOCTYPE html><html><body>'.$html.'</body></html>', LIBXML_NONET)) {
                throw new RuntimeException('Unable to parse blog HTML.');
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        return $document;
    }

    private function sanitizeHtml(string $html): string
    {
        if ($html === '') {
            return '';
        }

        $document = $this->document($html);
        $body = $document->getElementsByTagName('body')->item(0);

        return $body ? $this->children($body) : '';
    }

    private function children(DOMNode $node): string
    {
        $html = '';
        foreach ($node->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                $html .= htmlspecialchars($child->textContent, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            } elseif ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);
                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template', 'noscript'], true)) {
                    continue;
                }
                if (! in_array($tag, ['p', 'div', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li', 'blockquote', 'pre', 'code', 'a', 'img', 'hr'], true)) {
                    $html .= $this->children($child);

                    continue;
                }
                $attributes = '';
                foreach (match ($tag) {
                    'a' => ['href', 'title'],
                    'img' => ['src', 'alt', 'title'],
                    default => [],
                } as $attribute) {
                    if (! $child->hasAttribute($attribute)) {
                        continue;
                    }
                    $value = $child->getAttribute($attribute);
                    if (in_array($attribute, ['href', 'src'], true) && ! $this->safeUrl($value, $tag === 'a')) {
                        continue;
                    }
                    $attributes .= ' '.$attribute.'="'.htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'"';
                }
                $html .= '<'.$tag.$attributes.'>';
                if (! in_array($tag, ['br', 'img', 'hr'], true)) {
                    $html .= $this->children($child).'</'.$tag.'>';
                }
            }
        }

        return $html;
    }

    private function safeUrl(string $url, bool $link): bool
    {
        if (preg_match('/[\x00-\x20\x7f\\\\]/', $url)) {
            return false;
        }

        return preg_match($link ? '~^(?:https?://|mailto:|/(?!/)|\#)~i' : '~^(?:https?://|/(?!/))~i', $url) === 1;
    }
}
