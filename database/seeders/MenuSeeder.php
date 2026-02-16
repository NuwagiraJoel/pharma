<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Menu;

class MenuSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Uses updateOrCreate for idempotent seeding - safe to run multiple times
     */
    public function run(): void
    {
        $menus = [
            [
                'name' => 'Dashboard',
                'icon' => '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>',
                'route' => 'dashboard',
                'permission' => null,
                'order' => 1,
            ],
            [
                'name' => 'POS',
                'icon' => '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>',
                'route' => 'admin.pos.dashboard',
                'permission' => 'pos.view',
                'order' => 2,
                'children' => [
                    [
                        'name' => 'New Sale',
                        'route' => 'admin.pos.dashboard',
                        'permission' => 'pos.view',
                        'order' => 1,
                    ],
                    [
                        'name' => 'Sales History',
                        'route' => 'admin.pos.sales.index',
                        'permission' => 'pos.view',
                        'order' => 2,
                    ],
                    [
                        'name' => 'Sales Return',
                        'route' => 'admin.pos.sales-return.index',
                        'permission' => 'pos.view',
                        'order' => 3,
                    ],
                    [
                        'name' => 'Sales Return History',
                        'route' => 'admin.pos.sales-return.history',
                        'permission' => 'pos.view',
                        'order' => 4,
                    ],
                ],
            ],
            [
                'name' => 'Inventory',
                'icon' => '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>',
                'route' => null,
                'permission' => null,
                'order' => 3,
                'children' => [
                    [
                        'name' => 'Products',
                        'route' => 'admin.products.index',
                        'permission' => 'products.view',
                        'order' => 1,
                    ],
                    [
                        'name' => 'Add Product',
                        'route' => 'admin.products.create',
                        'permission' => 'products.create',
                        'order' => 2,
                    ],
                    [
                        'name' => 'Bulk Upload',
                        'route' => 'admin.products.bulk-upload',
                        'permission' => 'products.create',
                        'order' => 3,
                    ],
                    [
                        'name' => 'Batches',
                        'route' => 'admin.pos.batch.stock',
                        'permission' => 'inventory.view',
                        'order' => 4,
                    ],
                    [
                        'name' => 'Stock Report',
                        'route' => 'admin.pos.batch.stock',
                        'permission' => 'inventory.view',
                        'order' => 5,
                    ],
                ],
            ],
            [
                'name' => 'Purchase',
                'icon' => '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>',
                'route' => null,
                'permission' => null,
                'order' => 4,
                'children' => [
                    [
                        'name' => 'Vendors',
                        'route' => 'admin.purchase.vendors.index',
                        'permission' => 'purchase.view',
                        'order' => 1,
                    ],
                    [
                        'name' => 'Purchase Invoice',
                        'route' => 'admin.purchase.index',
                        'permission' => 'purchase.view',
                        'order' => 2,
                    ],
                    [
                        'name' => 'Return Purchase',
                        'route' => 'admin.purchase.returns.index',
                        'permission' => 'purchase.view',
                        'order' => 3,
                    ],
                    [
                        'name' => 'Purchase Return History',
                        'route' => 'admin.purchase.returns.history',
                        'permission' => 'purchase.view',
                        'order' => 4,
                    ],
                ],
            ],
            [
                'name' => 'Customers',
                'icon' => '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-1a4 4 0 00-3-3.87M9 20h6m-3-4a4 4 0 100-8 4 4 0 000 8zm-6 4h5v-1a4 4 0 00-3-3.87M5 12a4 4 0 118 0 4 4 0 01-8 0z" /></svg>',
                'route' => null,
                'permission' => null,
                'order' => 5,
                'children' => [
                    [
                        'name' => 'All Customers',
                        'route' => 'admin.customers.index',
                        'permission' => null,
                        'order' => 1,
                    ],
                    [
                        'name' => 'Due Management',
                        'route' => 'admin.customers.due.index',
                        'permission' => null,
                        'order' => 2,
                    ],
                ],
            ],
            [
                'name' => 'Prescriptions',
                'icon' => '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>',
                'route' => null,
                'permission' => null,
                'order' => 6,
                'children' => [
                    [
                        'name' => 'Prescription List',
                        'route' => 'admin.prescription.index',
                        'permission' => 'prescriptions.view',
                        'order' => 1,
                    ],
                    [
                        'name' => 'Doctor List',
                        'route' => 'admin.prescription.doctors.index',
                        'permission' => 'doctors.view',
                        'order' => 2,
                    ],
                ],
            ],
            [
                'name' => 'Reports',
                'icon' => '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>',
                'route' => 'admin.reports.index',
                'permission' => 'reports.view',
                'order' => 7,
                'children' => [
                    [
                        'name' => 'Profit & Loss',
                        'route' => 'admin.profit-loss.index',
                        'permission' => 'reports.view',
                        'order' => 1,
                    ],
                ],
            ],
            [
                'name' => 'Cash Store Management',
                'icon' => '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>',
                'route' => null,
                'permission' => 'settings.view',
                'order' => 8,
                'children' => [
                    [
                        'name' => 'Store Balance',
                        'route' => 'admin.cash-store.index',
                        'permission' => 'settings.view',
                        'order' => 1,
                    ],
                    [
                        'name' => 'Payment Methods',
                        'route' => 'admin.payment-methods.index',
                        'permission' => 'settings.manage',
                        'order' => 2,
                    ],
                ],
            ],
            [
                'name' => 'Users',
                'icon' => '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>',
                'route' => 'admin.users.index',
                'permission' => 'users.view',
                'order' => 9,
            ],
            [
                'name' => 'Settings',
                'icon' => '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>',
                'route' => 'admin.settings.index',
                'permission' => 'settings.view',
                'order' => 10,
                'children' => [
                    [
                        'name' => 'General Settings',
                        'route' => 'admin.settings.index',
                        'permission' => 'settings.view',
                        'order' => 1,
                    ],
                    [
                        'name' => 'Email Settings',
                        'route' => 'admin.settings.email.index',
                        'permission' => 'settings.manage',
                        'order' => 2,
                    ],
                    [
                        'name' => 'Menu Management',
                        'route' => 'admin.menus.index',
                        'permission' => 'settings.manage',
                        'order' => 3,
                    ],
                    [
                        'name' => 'Languages',
                        'route' => 'admin.languages.index',
                        'permission' => 'settings.view',
                        'order' => 4,
                    ],
                    [
                        'name' => 'Add-on Management',
                        'route' => 'admin.modules.index',
                        'permission' => 'settings.manage',
                        'order' => 5,
                    ],
                ],
            ],
            [
                'name' => 'License',
                'icon' => '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m-7 4h8a2 2 0 002-2V6a2 2 0 00-2-2H8a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>',
                'route' => 'admin.license.index',
                'permission' => 'settings.manage',
                'order' => 21,
            ],
        ];

        foreach ($menus as $menuData) {
            $children = $menuData['children'] ?? [];
            unset($menuData['children']);

            // Ensure parent_id is null for root menus and is_active defaults to true
            $menuData['parent_id'] = null;
            if (!isset($menuData['is_active'])) {
                $menuData['is_active'] = true;
            }

            // Use updateOrCreate for idempotent seeding
            // Match by name and parent_id (null for root menus)
            $menu = Menu::updateOrCreate(
                [
                    'name' => $menuData['name'],
                    'parent_id' => null, // Root menus have null parent_id
                ],
                $menuData
            );

            // Process children menus
            foreach ($children as $childData) {
                // Ensure icon and is_active are set for children
                if (!isset($childData['icon'])) {
                    $childData['icon'] = null;
                }
                if (!isset($childData['is_active'])) {
                    $childData['is_active'] = true;
                }

                // Use updateOrCreate for idempotent seeding
                // Match by name and parent_id
                Menu::updateOrCreate(
                    [
                        'name' => $childData['name'],
                        'parent_id' => $menu->id, // Children have parent_id
                    ],
                    array_merge($childData, [
                        'parent_id' => $menu->id,
                    ])
                );
            }
        }
    }
}
