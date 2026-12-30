<?php

namespace Modules\CmsPanel\Support;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Foundation\Http\Middleware\TrimStrings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Pipeline;
use Illuminate\Routing\Redirector;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Facade;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Runs an action of the classic admin from a Livewire component.
 *
 * The controllers hold every rule of this CMS: form requests, uploads, cache flushes, "only one
 * default", the protection of master admins. The Filament screens post to them, exactly as the
 * classic screens do, so each rule exists once and both kinds of screen behave the same.
 */
class ClassicRoute
{
    public function __construct(private Application $app, private Router $router) {}

    public function exists(string $name): bool
    {
        return $this->router->has($name);
    }

    /**
     * Whether the signed-in admin holds the permission that guards the route. It is read from the
     * route, because it is not always the route's own name: "update_status" needs "edit".
     */
    public function allows(string $name): bool
    {
        $route = $this->router->getRoutes()->getByName($name);

        if ($route === null) {
            return false;
        }

        foreach ($route->gatherMiddleware() as $middleware) {
            if (is_string($middleware) && str_starts_with($middleware, 'can:') && ! auth()->user()?->can(substr($middleware, 4))) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int|string, mixed>  $parameters
     */
    public function url(string $name, array $parameters = []): string
    {
        // The helper only keeps the names of parameters that are wrapped in another array.
        return route($name, updateUrlParams(array_is_list($parameters) ? $parameters : [$parameters]));
    }

    /**
     * Post to the route as a browser would and read the answer.
     *
     * @param  array<string, mixed>  $input  the fields of the classic form, uploads included
     * @param  array<int|string, mixed>  $parameters  route parameters
     *
     * @throws ValidationException when the action's form request rejects the input
     */
    public function run(string $name, array $input = [], array $parameters = []): ClassicResult
    {
        $route = $this->router->getRoutes()->getByName($name)
            ?? throw new InvalidArgumentException("The classic admin has no route [{$name}].");

        abort_unless($this->allows($name), 403);

        $current = $this->app['request'];
        $redirector = $this->app['redirect'];
        $request = $this->makeRequest($route, $name, $input, $parameters, $current);

        $this->swapRequest($request);
        $this->swapRedirector($this->makeRedirector());

        try {
            $response = (new Pipeline($this->app))
                ->send($request)
                ->through([TrimStrings::class, ConvertEmptyStringsToNull::class, ...$this->moduleMiddleware($route)])
                ->then(fn (): mixed => $request->route()->run());
        } finally {
            $this->swapRequest($current);
            $this->swapRedirector($redirector);
        }

        return $this->readResponse($response);
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<int|string, mixed>  $parameters
     */
    private function makeRequest(Route $route, string $name, array $input, array $parameters, Request $current): Request
    {
        [$fields, $files] = $this->asPosted($input);

        $request = Request::create(
            $this->url($name, $parameters),
            collect($route->methods())->first(fn (string $method): bool => $method !== 'HEAD'),
            $fields,
            $current->cookies->all(),
            $files,
            array_filter([
                'REMOTE_ADDR' => $current->ip(),
                'HTTP_USER_AGENT' => $current->userAgent(),
                'HTTP_REFERER' => $current->headers->get('referer'),
            ]),
        );

        // A copy, so that the parameters and controller of this call do not stay on the shared route.
        $route = clone $route;
        $route->flushController();
        $route->setContainer($this->app);

        $request->setLaravelSession($this->app['session.store']);
        $request->setUserResolver($current->getUserResolver());
        $request->setRouteResolver(fn (): Route => $route);
        $route->bind($request);

        return $request;
    }

    /**
     * The same values as a posted form: text, and nothing at all for an unchecked box.
     *
     * @param  array<int|string, mixed>  $input
     * @return array{array<int|string, mixed>, array<int|string, mixed>}
     */
    private function asPosted(array $input): array
    {
        $fields = $files = [];

        foreach ($input as $key => $value) {
            if (is_array($value)) {
                [$fields[$key], $nested] = $this->asPosted($value);

                if ($nested !== []) {
                    $files[$key] = $nested;
                }
            } elseif ($value instanceof UploadedFile) {
                $files[$key] = $this->asPlainUpload($value);
            } elseif ($value !== false) {
                $fields[$key] = $value === null ? null : (string) $value;
            }
        }

        return [$fields, $files];
    }

    /**
     * Livewire's own upload class answers some questions from the name of the temporary file.
     * The repositories expect the class that a normal request has.
     */
    private function asPlainUpload(UploadedFile $file): UploadedFile
    {
        return $file instanceof TemporaryUploadedFile
            ? new UploadedFile($file->getRealPath(), $file->getClientOriginalName(), $file->getMimeType(), test: true)
            : $file;
    }

    /**
     * The session and CSRF middleware already ran for the Livewire request. What is left guards
     * the action itself: permissions, master admins, locale.
     *
     * @return list<string>
     */
    private function moduleMiddleware(Route $route): array
    {
        return array_values(array_diff(
            $this->router->gatherRouteMiddleware($route),
            $this->router->resolveMiddleware(['web']),
        ));
    }

    /**
     * Controllers, form requests and helpers read the request from the container.
     */
    private function swapRequest(Request $request): void
    {
        $this->app->instance('request', $request);

        Facade::clearResolvedInstance('request');
    }

    /**
     * Livewire's redirector would send the browser along with every redirect of the controller.
     * The component decides itself whether to follow.
     */
    private function makeRedirector(): Redirector
    {
        $redirector = new Redirector($this->app['url']);
        $redirector->setSession($this->app['session.store']);

        return $redirector;
    }

    private function swapRedirector(Redirector $redirector): void
    {
        $this->app->instance('redirect', $redirector);

        Facade::clearResolvedInstance('redirect');
    }

    /**
     * Redirects carry their message in the session, the grid scripts read JSON.
     */
    private function readResponse(mixed $response): ClassicResult
    {
        $session = $this->app['session.store'];
        $error = $session->pull('error');
        $success = $session->pull('success');

        if ($response instanceof JsonResponse) {
            $data = $response->getData(true);

            return new ClassicResult(($data['type'] ?? null) === 'success', $data['message'] ?? null);
        }

        return new ClassicResult(
            successful: $error === null && $response instanceof RedirectResponse,
            message: $error ?? $success,
            url: $response instanceof RedirectResponse ? $response->getTargetUrl() : null,
        );
    }
}
