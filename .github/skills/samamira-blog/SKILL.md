---
name: samamira-blog
description: 'Maintain Samamira blog posts, Tabler administration, public blog/API visibility, category/menu trees and roles. Use for search, archives, RSS/sitemap/SEO, Markdown previews, comment moderation, media-library metadata/cleanup, image uploads and ordering, main-image selection, or image resizing and rebuild progress.'
---

# Samamira blog and image maintenance

Run commands from the repository root. Read the relevant sections of
[README.md](../../../README.md) and follow the affected request through
routes, validation, service, model, resource, and view before changing behavior.

## Find the correct surface

| Surface | Entry points |
| --- | --- |
| Public blog and image delivery | [routes/blog.php](../../../routes/blog.php), [BlogController.php](../../../app/Http/Controllers/BlogController.php), [blog views](../../../resources/views/blog) |
| Admin CRUD and image tools | [routes/admin.php](../../../routes/admin.php), [admin controllers](../../../app/Http/Controllers/Admin), [admin views](../../../resources/views/admin) |
| Read API | [routes/api.php](../../../routes/api.php), [API controllers](../../../app/Http/Controllers/Api), [resources](../../../app/Http/Resources) |
| Roles and permissions | [RolesAndPermissionsSeeder.php](../../../database/seeders/RolesAndPermissionsSeeder.php) |
| Trees and navigation caching | [services](../../../app/Services), [observers](../../../app/Observers), [navigation component](../../../app/View/Components/Nav.php) |

`/blogs/table` is the Tabler listing, not the public `/blog` listing. Its edit
links lead to `/admin/posts/{id}/edit`. Preserve the existing admin list and
the table-specific delete redirect.

Admin blog routes require an admin or editor role. Post deletion additionally
requires `posts.delete`; editors do not receive that permission by default.
Global image rebuilding requires the admin role. Do not broaden route access
based only on a permission name or a role's intended future use.

Use the `Post::published()` scope for public visibility: drafts, future dates,
and undated posts must not leak through direct URLs, listings, or API reads.
Keep category/menu cycle, depth, ordering, transaction, and cache behavior in
the existing services and observers rather than duplicating it in views.

## Preserve the image contract

1. [Post.php](../../../app/Models/Post.php) casts `images` to an ordered JSON
   array. Index zero is the main image; later entries are attachments.
2. New uploads use UUID filenames. Originals stay unchanged in `img/full`;
   named variants live in `img/<size>`, under the `blog-images` disk.
3. [PostImageController.php](../../../app/Http/Controllers/Admin/PostImageController.php)
   uploads/resizes on selection. [ValidatesPostImages.php](../../../app/Http/Requests/Admin/ValidatesPostImages.php)
   accepts existing post paths, session uploads and shared catalogued images.
   Keep library access restricted to admins/editors, lock/check selected media
   during saves, and require at least one main image.
4. [admin-images.js](../../../resources/js/admin-images.js) uses the native
   multiple-file picker and existing SortableJS. Keep immediate previews,
   accessible move/remove buttons, pending-upload save protection, and visible
   failures. Preserve submitted image order.
5. [post-image.blade.php](../../../resources/views/components/post-image.blade.php)
   renders the large main image above article titles and thumbnails above
   listing titles. Attachments are not currently rendered in articles.
6. Preserve legacy paths migrated from `post_images`; do not recreate an
   `images()` relationship that conflicts with the JSON attribute.

JPG/JPEG, PNG, and GIF use GD through
[BlogImageService.php](../../../app/Services/BlogImageService.php). Keep exact
focal-point crop dimensions (center by default), PNG/GIF transparency, original bytes, generated-file
atomic replacement, and upload/pixel/memory limits. Resized GIFs use the first
frame; only the full original preserves animation. Removing a post or preview
must not silently delete retained originals.

## Publishing, comments and discovery

Public search uses [BlogSearch.php](../../../app/Services/BlogSearch.php) for
weighted relevance, A-Z and newest-created ordering. Preserve bound literal
LIKE queries, all-term matching, stable ties and scoped archive pagination.
Tag/author archives, related posts, RSS and sitemap must use `published()`.
Keep `/blog/feed.xml` before the article slug catchall.

[BlogMarkdown.php](../../../app/Services/BlogMarkdown.php) is the shared
sanitized renderer for public bodies and protected editor previews. Preserve
toolbar selection, visible preview failures and the 200,000-character limit.
SEO/social/JSON-LD live in the blog SEO component; escape structured data for
HTML script contexts and never include private author emails.

Public comments are pending by default. Keep post-bound encrypted timing
tokens, honeypot, rate and link limits; never trust submitted approval flags.
Only admins/editors may approve/reject at `/admin/comments`. Public queries
must filter approval and never render email addresses.

The media library is shared between admins/editors. Metadata includes alt,
caption and focal point; crop changes affect every sharing post. Cleanup is
admin-only and explicitly confirmed. Check attachment arrays and inline body
references across all saved posts, not just public ones. Lock media rows during
post saves and cleanup; reject missing/stale references. Do not silently remove
originals on post deletion or sweep arbitrary image folders.

## Change sizes and rebuild

The configuration is read through [config/blog.php](../../../config/blog.php):

```dotenv
BLOG_IMAGE_SIZES='{"thumb":[120,120],"medium":[420,240],"large":[1100,720]}'
```

Additional pairs such as `"square":[300,300]` create corresponding folders.
Keep `thumb`, `medium`, and `large`; `full` is reserved for originals. Maintain
the service's safe-name and dimension validation. Document new settings in
[.env.example](../../../.env.example) and the README without exposing secrets.

After an authorized size change, clear/rebuild Laravel's config cache, then
use `/admin/images/resize`. [BlogImageRebuild.php](../../../app/Services/BlogImageRebuild.php)
snapshots sizes and originals, locks progress updates, and processes one
original per POST. Preserve resumability, explicit per-file failures, and the
`completed_with_errors` result. Never bulk-delete image folders to regenerate
them, mutate originals, or trigger a rebuild through GET.

## Verify the change

Use [samamira-testing](../samamira-testing/SKILL.md). Select relevant tests
from `PostImagesTest`, `ImageResizeTest`, `PostImageMigrationTest`,
`AdminPostTest`, `BlogApiTest`, `BlogTableTest`, `BlogPagesTest`,
`BlogNavigationTest`, `CategoryTreeTest`, `MenuTreeTest`, `BlogDiscoveryTest`,
`CommentWorkflowTest`, `MarkdownEditorTest`, `MediaLibraryTest`, and
`MediaLibraryMigrationTest`.
For frontend changes, rebuild assets and verify the corresponding browser flow,
including invalid inputs, permissions, order persistence, and mobile behavior.
