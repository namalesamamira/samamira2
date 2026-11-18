Build a minimal blog template with the features below and nothing else. Do not add features I haven't listed. Prefer plain Laravel conventions over third-party packages. ignore design, keep it minimal

## Stack reality check (read before coding)
- This repo has no Vue runtime set up (`vue-tsc` is only used for `tsc --noEmit`, not an actual app). Default to plain vanilla JavaScript for any interactivity (menu drag-and-drop tree via SortableJS, inline edit/delete). Only reach for Vue if a piece of UI genuinely needs component state/reactivity that plain JS would make unreadable — and if so, scope it to that one admin screen, don't adopt it project-wide.
- Routes are auto-discovered by `App\Support\RouteFiles::discover()` (see [app/Support/RouteFiles.php](app/Support/RouteFiles.php)): any `*.php` file in `routes/` becomes a `web` group unless it's `api.php`/`routes/api/*` or `console.php`/`routes/console/*`. So split routes into `routes/blog.php` (public) and `routes/admin.php` (admin) instead of stuffing everything into `web.php` — they'll be picked up automatically. Same idea for `routes/api.php` for the JSON API. Add a one-line comment above the `RouteFiles::discover()` call explaining why new route files need no manual registration.
- Testing is **PHPUnit** (no Pest installed) — write tests as classes extending `Tests\TestCase`, under `tests/Feature`.
- `dedoc/scramble` is already installed and auto-generates OpenAPI docs from controllers/FormRequests with no extra annotation work — lean on this for the "API for all the main models" requirement instead of hand-written docs.
- Auth scaffolding (Breeze + Google OAuth) already exists; reuse the existing `auth` middleware for `/admin/*` routes rather than building new auth.

## Architecture preference: services over helpers
- Controllers must stay **thin**: validate (via FormRequest), delegate to a service class, return a response. No business logic, query building, or tree-walking in controllers.
- Put domain logic in `app/Services/` (e.g. `CategoryTreeService`, `MenuTreeService`, `PostService`), not in static helper functions or model-stuffed logic. A service is a plain class you can type-hint and unit test in isolation — prefer that over `app/Helpers` procedural functions.
- Keep models focused on relationships/scopes/casts only; move anything resembling an algorithm (tree building, cycle detection, URL resolution) into a service.
- This whole plan doubles as a **learning reference** — favor readable, slightly-more-verbose code over clever one-liners. Don't put lessons/rationale in this plan file or in PR descriptions — put them as brief one-line code comments at the exact spot the decision was made (e.g. on the service class, the controller method, the cache call), so whoever reads the code later learns the concept in context. One line, no fluff, no restating what the next line already shows.

build with laravel and blade (plain vanilla JavaScript for interactivity; Vue only if truly necessary, and only for that one screen)

make an api for all the main models

## Feature scope (everything else is out of scope)

### 1. Posts
- Fields: title, slug (unique, auto-generated from title, editable), excerpt (nullable), body (plain text/markdown, rendered with Laravel's `Str::markdown()`), category_id (nullable FK), status (draft|published), published_at (nullable).
- Admin CRUD at /admin/posts, handled by a thin `Admin\PostController` delegating to a `PostService` for slug generation/uniqueness and publish-state transitions.
- Public: /blog (paginated list of published posts), /blog/{slug} (single post).
- include comments, tags, images, SEO fields, authors table and search.

### 2. Nested categories
- Table `categories`: id, name, slug (unique), parent_id (nullable, self-referencing FK, nullOnDelete), sort_order (int), timestamps.
- Unlimited nesting is not required; enforce a configurable max depth (default 3) in `config/blog.php`.
- Model: `parent()`, `children()` (ordered by sort_order), `posts()`, a `descendantIds()` helper, and a `scopeRoots()`. Add a one-line comment on `descendantIds()` noting it recurses over an eager-loaded in-memory collection rather than a recursive SQL CTE, to avoid N+1 queries.
- Cycle prevention (category can't be its own parent or a descendant's child) belongs in a `CategoryTreeService::wouldCreateCycle()` method, called from the FormRequest's `withValidator()` — keep the FormRequest thin and let the service own the tree logic so it's reusable and unit-testable.
- Admin CRUD at /admin/categories, showing an indented tree. Parent is chosen with a select showing the indented tree (excluding self and descendants).
- Deleting a category moves its children to the deleted category's parent and sets its posts' category_id to null. Implement this reparenting in the service, wrapped in a DB transaction (`DB::transaction()`), not in a model `deleting` event — model events make side effects easy to miss when reading the code later.
- Public: /blog/category/{slug}, which lists published posts in that category AND all its descendants, with breadcrumbs showing the ancestor chain.

### 3. Nested navigation with an editor
- Tables: `menus` (id, name, handle unique e.g. "main", "footer") and `menu_items` (id, menu_id, parent_id nullable self-FK, label, type [url|post|category|page_blog_index], url nullable, linked_id nullable, sort_order, open_in_new_tab bool).
- Seed one "main" menu and one "footer" menu.
- Admin editor at /admin/menus/{menu}:
  - Nested drag-and-drop tree using SortableJS (nested lists, plain JS — no framework needed for this).
  - Add item form: label + type selector. For type=post or category, show a dropdown of existing posts/categories. For url, a text input.
  - Inline edit and delete of items.
  - Saving posts the full tree as JSON (`[{id, children:[...]}, ...]`) to a single endpoint handled by a thin controller that hands the payload to `MenuTreeService::save()`, which validates all ids belong to this menu, enforces max depth, and updates parent_id/sort_order in one DB transaction.
- Linked items (post/category) resolve their URL at render time (via the service) so slug changes don't break links.
- A `<x-nav :handle="'main'" />` Blade component renders the menu as nested `<ul>` with a CSS-only dropdown for children. The component should be a thin wrapper that calls `MenuTreeService::tree($handle)`. Cache the built tree per handle (`Cache::rememberForever`) and bust it whenever a menu item, post slug, or category slug changes (use model observers calling back into the service's cache-bust method — observers should only trigger cache invalidation, not contain tree logic). Add a one-line comment on each observer explaining it only busts cache, keeping tree logic in the service.

### 4. Layout
- One public layout with header (main nav), content slot, footer (footer nav).
- One admin layout with a simple sidebar: Posts, Categories, Menus.
- Keep the design clean and unstyled-minimal. No hero sections, no dark mode.

## Implementation requirements
- Deliver: migrations, models, observers, FormRequests, services (`app/Services/`), controllers (non resourceful so ill want to see all routes), routes (`routes/blog.php`, `routes/admin.php`, `routes/api.php` — auto-loaded, see above), Blade views/components, seeders (a few nested categories, sample posts, default menus), and `config/blog.php`.
- Controllers stay thin: validate via FormRequest, call one service method, return a view/response. If a controller method has more than a few lines, that logic belongs in the service.
- Use a recursive Blade partial or a small `TreeBuilder` service class for tree rendering. Avoid N+1 queries: load all categories/menu items once (one query) and build the tree in memory in PHP.
- Feature tests (PHPUnit, matching the project — see [tests/TestCase.php](tests/TestCase.php)) covering: category cycle prevention, category deletion reparenting, descendant posts appearing in a parent category page, menu tree save (reorder + reparent + max depth rejection), and published vs draft visibility.
- Do not install packages for nesting (no nested-set packages), slugs, or admin panels (no Filament/Nova/Voyager).