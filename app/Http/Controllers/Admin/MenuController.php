<?php

/**
 * Medicine Care - Pharmacy Management System
 * * This file is part of the Medicine Care PMS project.
 *
 * @package    MedicineCare
 * @author     Masud Hossen <https://codecanyon.net/user/ayaantec>
 * @copyright  2025 Masud Hossen (ayaantec)
 * @license    Envato Market Regular/Extended License
 * @version    2.0.0
 * @link       https://codecanyon.net/user/ayaantec
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Services\MenuService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MenuController extends Controller
{
    protected $menuService;

    public function __construct(MenuService $menuService)
    {
        $this->menuService = $menuService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $menus = $this->menuService->getAllMenus();
        return view('admin.menus.index', compact('menus'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $parentMenus = Menu::roots()->get();
        return view('admin.menus.create', compact('parentMenus'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'icon' => 'nullable|string|max:255',
            'route' => 'nullable|string|max:255',
            'parent_id' => 'nullable|exists:menus,id',
            'permission' => 'nullable|string|max:255',
            'order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        // Handle is_active checkbox (if not checked, set to false)
        if (!isset($validated['is_active'])) {
            $validated['is_active'] = false;
        }

        Menu::create($validated);
        $this->menuService->clearCache();

        return redirect()->route('admin.menus.index')
            ->with('success', 'Menu created successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Menu $menu)
    {
        // Get all root menus except the current menu and its descendants
        $excludedIds = $this->getDescendantIds($menu);
        $excludedIds[] = $menu->id;
        
        $parentMenus = Menu::roots()
            ->whereNotIn('id', $excludedIds)
            ->get();
        
        return view('admin.menus.edit', compact('menu', 'parentMenus'));
    }
    
    /**
     * Get all descendant IDs of a menu (to prevent circular references)
     */
    private function getDescendantIds(Menu $menu): array
    {
        $ids = [];
        foreach ($menu->children as $child) {
            $ids[] = $child->id;
            $ids = array_merge($ids, $this->getDescendantIds($child));
        }
        return $ids;
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Menu $menu)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'icon' => 'nullable|string|max:255',
            'route' => 'nullable|string|max:255',
            'parent_id' => 'nullable|exists:menus,id',
            'permission' => 'nullable|string|max:255',
            'order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        // Prevent setting itself as parent
        if (isset($validated['parent_id']) && $validated['parent_id'] == $menu->id) {
            return redirect()->back()
                ->withErrors(['parent_id' => 'A menu cannot be its own parent.'])
                ->withInput();
        }

        // Prevent setting a descendant as parent (circular reference)
        if (isset($validated['parent_id']) && $validated['parent_id']) {
            $descendantIds = $this->getDescendantIds($menu);
            if (in_array($validated['parent_id'], $descendantIds)) {
                return redirect()->back()
                    ->withErrors(['parent_id' => 'A menu cannot be a parent of its own descendant.'])
                    ->withInput();
            }
        }

        // Handle is_active checkbox (if not checked, set to false)
        if (!isset($validated['is_active'])) {
            $validated['is_active'] = false;
        }

        $menu->update($validated);
        $this->menuService->clearCache();

        return redirect()->route('admin.menus.index')
            ->with('success', 'Menu updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Menu $menu)
    {
        $childrenCount = $menu->children()->count();
        
        $menu->delete();
        $this->menuService->clearCache();

        $message = 'Menu deleted successfully.';
        if ($childrenCount > 0) {
            $message .= " {$childrenCount} child menu(s) were also deleted.";
        }

        return redirect()->route('admin.menus.index')
            ->with('success', $message);
    }

    /**
     * Update menu order
     */
    public function updateOrder(Request $request)
    {
        $request->validate([
            'menus' => 'required|array',
            'menus.*.id' => 'required|exists:menus,id',
            'menus.*.order' => 'required|integer',
        ]);

        DB::transaction(function () use ($request) {
            foreach ($request->menus as $menuData) {
                Menu::where('id', $menuData['id'])
                    ->update(['order' => $menuData['order']]);
            }
        });

        $this->menuService->clearCache();

        return response()->json(['success' => true]);
    }
}
