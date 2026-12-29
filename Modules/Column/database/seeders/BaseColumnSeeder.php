<?php

namespace Modules\Column\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Column\Models\Column;
use Modules\Menu\Models\Menu;

/**
 * Grid columns of the screens that came with the CMS (users, roles, mail and so on). Columns
 * belong to the sidebar row that links to the grid, so it runs after the sidebar is seeded.
 * Existing columns are left as they are.
 */
class BaseColumnSeeder extends Seeder
{
    public function run(): void
    {
        foreach (require __DIR__.'/../data/base_columns.php' as $link => $columns) {
            foreach (Menu::where('link', $link)->pluck('id') as $menuId) {
                foreach ($columns as $code => [$name, $description, $sortOrder, $default, $sortable]) {
                    Column::firstOrCreate(['code' => $code, 'menu_id' => $menuId], [
                        'name' => $name,
                        'description' => $description,
                        'sort_order' => $sortOrder,
                        'is_default' => $default ? 1 : 2,
                        'is_sortable' => $sortable ? 1 : 2,
                    ]);
                }
            }
        }
    }
}
