<?php

namespace Modules\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Modules\User\Models\User;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the admin actions that write PHP files, run migrations or seeders, or switch modules on:
 * the module and entity builders and the cron command maker. Whoever can use them can run code on
 * the server, and migrations and seeders reach the database shared with the shop. So they need
 * `core.code_generation` on (by default only when APP_ENV is local) and the master admin role,
 * on top of the route's own permission. Every allowed use is logged.
 */
class AllowCodeGeneration
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! config('core.code_generation')) {
            return $this->refuse($request, trans('core::core.messages.code_generation_disabled'));
        }

        if (! static::allows($user)) {
            return $this->refuse($request, trans('core::core.messages.code_generation_master_admin_only'));
        }

        Log::info('Code generation action', [
            'route' => $request->route()?->getName(),
            'admin_id' => $user->getKey(),
            'ip' => $request->ip(),
        ]);

        return $next($request);
    }

    /**
     * Whether this admin may change generated code right now.
     */
    public static function allows(?User $user): bool
    {
        return (bool) config('core.code_generation')
            && $user !== null
            && $user->role?->slug === config('user.master_admin_slug');
    }

    private function refuse(Request $request, string $message): Response
    {
        // The builder screens' own scripts read `type` and show the message.
        if ($request->ajax() && ! $request->is('api/*')) {
            return response()->json(['type' => 'error', 'message' => $message]);
        }

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['type' => 'error', 'message' => $message], 403);
        }

        return redirect()->back(302, [], route('admin.dashboard.index', updateUrlParams()))->with('error', $message);
    }
}
