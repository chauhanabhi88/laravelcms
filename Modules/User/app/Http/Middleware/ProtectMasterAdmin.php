<?php

namespace Modules\User\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Role\Models\Role;
use Modules\User\Models\User;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only a master admin may change the master admin role or a master admin account, or give someone
 * that role. The role dropdown already hides it; this enforces the same thing for hand-made
 * requests, on the admin screens and the admin API.
 */
class ProtectMasterAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $slug = config('user.master_admin_slug');
        $actor = Auth::user();

        if (! $actor || $actor->role?->slug === $slug) {
            return $next($request);
        }

        $roleIds = Role::query()->where('slug', $slug)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $routeName = (string) $request->route()?->getName();

        if (str_starts_with($routeName, 'admin.role.')) {
            return $this->targets($request) === [] || array_intersect($this->targets($request), $roleIds) === []
                ? $next($request)
                : $this->refuse($request, $routeName);
        }

        $masterIds = User::withTrashed()->whereIn('role_id', $roleIds)->pluck('id')->map(fn ($id) => (int) $id)->all();

        $named = array_merge($this->targets($request), $this->listed($request));

        if (array_intersect($named, $masterIds) !== [] || in_array((int) $request->input('user.role_id'), $roleIds, true)) {
            return $this->refuse($request, $routeName);
        }

        $this->leaveOutOfSelectAll($request, $masterIds);

        return $next($request);
    }

    /**
     * The single record a request is about. Controllers read the input before the route, and the
     * restore route carries an encrypted id, so all three are looked at.
     *
     * @return list<int>
     */
    private function targets(Request $request): array
    {
        $values = [$request->input('id'), $request->route('id')];

        if (is_string($request->route('id')) && ! is_numeric($request->route('id'))) {
            $values[] = rescue(fn () => decrypt_It($request->route('id')), null, false);
        }

        return $this->integers($values);
    }

    /**
     * Ids named one by one in a bulk action.
     *
     * @return list<int>
     */
    private function listed(Request $request): array
    {
        $values = [];

        foreach (['idsToDelete', 'restoreIdToDelete', 'selected_ids'] as $key) {
            $value = $request->input($key, []);
            $values = array_merge($values, is_array($value) ? $value : explode(',', (string) $value));
        }

        return $this->integers($values);
    }

    /**
     * "Select all" names nobody, so the master admins are added to the rows to leave alone.
     *
     * @param  list<int>  $masterIds
     */
    private function leaveOutOfSelectAll(Request $request, array $masterIds): void
    {
        if ($masterIds === []) {
            return;
        }

        if ($request->input('selectAll')) {
            foreach (['idsNotToDelete', 'restoreIdsNotDelete'] as $key) {
                $kept = array_filter(explode(',', (string) $request->input($key)));
                $request->merge([$key => implode(',', array_unique(array_merge($kept, $masterIds)))]);
            }
        }

        // The API's bulk delete has its own "select all".
        if ($request->input('select_all')) {
            $request->merge([
                'select_all' => false,
                'selected_ids' => User::whereNotIn('id', $masterIds)->pluck('id')->all(),
            ]);
        }
    }

    /**
     * @param  array<int, mixed>  $values
     * @return list<int>
     */
    private function integers(array $values): array
    {
        return array_values(array_map('intval', array_filter($values, fn ($value) => is_scalar($value) && is_numeric($value))));
    }

    private function refuse(Request $request, string $routeName): Response
    {
        $message = trans('user::user.messages.master_admin_protected');

        if ($request->is('api/*')) {
            return response()->json(['success' => false, 'message' => $message], 403);
        }

        // The grids' own scripts read `type` and show the message.
        if ($request->ajax()) {
            return response()->json(['type' => 'error', 'message' => $message]);
        }

        $index = match (true) {
            str_starts_with($routeName, 'admin.role.') => 'admin.role.index',
            str_starts_with($routeName, 'admin.deleted_user.') => 'admin.deleted_user.index',
            default => 'admin.user.index',
        };

        return redirect()->route($index, updateUrlParams())->with('error', $message);
    }
}
