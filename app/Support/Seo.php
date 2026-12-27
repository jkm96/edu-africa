<?php

namespace App\Support;

class Seo
{
    /**
     * Names of the routes that search engines may list. Every other page asks not to be listed.
     *
     * @return list<string>
     */
    public static function routes(): array
    {
        return ['home', 'contribute.home', 'scribe', ...(Legal::ready() ? ['privacy', 'terms'] : [])];
    }

    /**
     * A full address on this site. From APP_URL, because the same page can also be reached under other host names.
     */
    public static function url(string $path): string
    {
        return rtrim((string) config('app.url'), '/').'/'.ltrim($path, '/');
    }

    public static function page(string $route): string
    {
        return self::url(route($route, absolute: false));
    }

    /**
     * The one address of a listed page, without a query. Null when the page must not be listed.
     */
    public static function canonical(): ?string
    {
        $route = request()->route()?->getName();

        return in_array($route, self::routes(), true) ? self::page($route) : null;
    }
}
