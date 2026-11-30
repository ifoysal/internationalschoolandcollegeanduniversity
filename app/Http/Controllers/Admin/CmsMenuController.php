<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CmsMenuItemRequest;
use App\Models\CmsMenu;
use App\Models\CmsMenuItem;
use App\Models\CmsPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class CmsMenuController extends Controller
{
    public function store(\Illuminate\Http\Request $request): RedirectResponse
    {
        $data = $request->validate([
            'location' => ['required', 'in:header,footer,utility,mobile'],
            'name' => ['required', 'string', 'max:120'],
        ]);

        CmsMenu::create($data + ['institution_id' => \App\Models\Institution::value('id')]);
        \App\Services\PublicMenu::flush();

        return redirect()->route('admin.menus.index')->with('status', 'Menu created.');
    }

    public function index(): View
    {
        $menus = CmsMenu::withCount('items')->orderBy('location')->get();

        return view('admin.menus.index', compact('menus'));
    }

    public function edit(CmsMenu $menu): View
    {
        $menu->load(['items' => fn ($q) => $q->orderBy('sort_order'), 'items.children' => fn ($q) => $q->orderBy('sort_order')]);

        return view('admin.menus.edit', [
            'menu' => $menu,
            'pages' => CmsPage::orderBy('title_en')->get(['id', 'title_en', 'type']),
            'routes' => collect(Route::getRoutes()->getRoutesByName())
                ->keys()
                ->filter(fn ($name) => str_starts_with($name, 'public.'))
                ->sort()
                ->values(),
        ]);
    }

    public function storeItem(CmsMenuItemRequest $request, CmsMenu $menu): RedirectResponse
    {
        $menu->items()->create($request->validated() + ['is_visible' => $request->boolean('is_visible', true)]);
        \App\Services\PublicMenu::flush();

        return redirect()->route('admin.menus.edit', $menu)->with('status', 'Menu item added.');
    }

    public function updateItem(CmsMenuItemRequest $request, CmsMenu $menu, CmsMenuItem $item): RedirectResponse
    {
        abort_unless($item->menu_id === $menu->id, 404);

        $item->update($request->validated() + ['is_visible' => $request->boolean('is_visible', true)]);
        \App\Services\PublicMenu::flush();

        return redirect()->route('admin.menus.edit', $menu)->with('status', 'Menu item updated.');
    }

    public function destroyItem(CmsMenu $menu, CmsMenuItem $item): RedirectResponse
    {
        abort_unless($item->menu_id === $menu->id, 404);

        $item->delete();
        \App\Services\PublicMenu::flush();

        return redirect()->route('admin.menus.edit', $menu)->with('status', 'Menu item deleted.');
    }
}
