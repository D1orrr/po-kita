<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends a visitor with an old store or batch link to its current address. Only pages move: an order sent from a page
 * that was open while the link changed is still taken.
 */
class RedirectOldLinks
{
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();

        if ($request->isMethodSafe() && $route !== null) {
            foreach ($route->parameters() as $name => $model) {
                if ($model instanceof Model && $model->getAttribute('slug') !== $route->originalParameter($name)) {
                    // Not permanent, because browsers would remember it even after the seller changes the link back.
                    return redirect()->route((string) $route->getName(), [$name => $model, ...$request->query()]);
                }
            }
        }

        return $next($request);
    }
}
