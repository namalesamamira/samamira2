<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveMenuTreeRequest;
use App\Http\Requests\Admin\StoreMenuRequest;
use App\Models\Category;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Post;
use App\Services\MenuTreeService;
use Illuminate\Http\Request;

// Thin: the drag-and-drop editor posts a tree; all of its rules live in MenuTreeService.
class MenuController extends Controller
{
    public function __construct(private MenuTreeService $menuTree) {}

    public function index()
    {
        $menus = Menu::all();

        return view('admin.menus.index', compact('menus'));
    }

    public function create()
    {
        return view('admin.menus.create');
    }

    public function store(StoreMenuRequest $request)
    {
        $menu = Menu::create($request->validated());

        return redirect()->route('admin.menus.edit', $menu)->with('status', 'Menu created.');
    }

    public function edit(Menu $menu)
    {
        return view('admin.menus.edit', [
            'menu' => $menu,
            'items' => $menu->items()->get(),
            'posts' => Post::orderBy('title')->get(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function storeItem(Request $request, Menu $menu)
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:url,post,category,page_blog_index'],
            'url' => ['nullable', 'string', 'max:255'],
            'linked_id' => ['nullable', 'integer'],
            'open_in_new_tab' => ['nullable', 'boolean'],
        ]);

        $menu->items()->create($data + ['sort_order' => $menu->items()->count()]);

        return redirect()->route('admin.menus.edit', $menu)->with('status', 'Item added.');
    }

    public function updateItem(Request $request, Menu $menu, MenuItem $item)
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'url' => ['nullable', 'string', 'max:255'],
            'open_in_new_tab' => ['nullable', 'boolean'],
        ]);

        $item->update($data);

        return redirect()->route('admin.menus.edit', $menu)->with('status', 'Item updated.');
    }

    public function destroyItem(Menu $menu, MenuItem $item)
    {
        $item->delete();

        return redirect()->route('admin.menus.edit', $menu)->with('status', 'Item deleted.');
    }

    public function saveTree(SaveMenuTreeRequest $request, Menu $menu)
    {
        $this->menuTree->save($menu, $request->validated('nodes'));

        return response()->json(['status' => 'saved']);
    }
}
