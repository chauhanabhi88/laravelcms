<?php

namespace Modules\Role\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Modules\Role\Models\Role;
use Nwidart\Modules\Facades\Module;

/**
 * Gives the master admin every permission the enabled modules define. A permission is only a
 * name in the role's list, so a new screen stays closed to the master admin until it is added.
 * Only ever adds.
 */
class MasterAdminPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::where('slug', config('user.master_admin_slug', 'master_admin'))->first();

        if (! $role) {
            return;
        }

        $current = json_decode((string) $role->permissions, true) ?: [];
        $role->permissions = json_encode(array_values(array_unique(array_merge($current, $this->keys()))));
        $role->save();
    }

    /**
     * The keys listed in the modules' config/permissions.php, and those the routes ask for.
     *
     * @return list<string>
     */
    protected function keys(): array
    {
        $keys = [];

        foreach (Module::allEnabled() as $module) {
            $path = $module->getPath().'/config/permissions.php';

            foreach (is_file($path) ? require $path : [] as $group) {
                $keys = array_merge($keys, array_keys($group));
            }
        }

        foreach (Route::getRoutes()->getRoutes() as $route) {
            foreach ($route->middleware() as $middleware) {
                if (is_string($middleware) && str_starts_with($middleware, 'can:')) {
                    $keys[] = Str::after($middleware, 'can:');
                }
            }
        }

        return array_values(array_unique($keys));
    }
}
