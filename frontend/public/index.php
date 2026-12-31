<?php

declare(strict_types=1);

require __DIR__.'/../src/Api.php';
require __DIR__.'/../src/helpers.php';

$env = is_file(__DIR__.'/../.env') ? (parse_ini_file(__DIR__.'/../.env') ?: []) : [];
$setting = fn (string $key, string $default): string => (string) (getenv($key) ?: ($env[$key] ?? $default));
$siteUrl = rtrim($setting('SITE_URL', 'http://localhost:8080'), '/');
$api = new Api(rtrim($setting('API_URL', 'http://localhost:8000/api/v1'), '/'), __DIR__.'/../cache', (int) $setting('CACHE_SECONDS', '60'));

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' https: http: data:; style-src 'self' 'unsafe-inline'; frame-src https:; media-src 'self' https:; frame-ancestors 'self'; base-uri 'self'");

$path = '/'.trim(rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH)), '/');
$page = max(1, (int) ($_GET['page'] ?? 1));

$redirect = function (string $to): never {
    header('Location: '.$to, true, 301);
    exit;
};
$render = function (string $template, array $data, string $title, ?string $description = null, ?string $canonical = null, ?string $image = null, int $status = 200) use ($api, $siteUrl, $path): never {
    http_response_code($status);
    $content = view($template, $data);
    echo view('layout', [...$api->get('/site') ?? ['settings' => [], 'menus' => []],
        'content' => $content, 'title' => $title, 'description' => $description,
        'canonical' => $canonical ? $siteUrl.$canonical : null, 'image' => $image, 'path' => $path, 'status' => $status]);
    exit;
};

try {
    if ($path === '/robots.txt') {
        header('Content-Type: text/plain; charset=utf-8');
        exit("User-agent: *\nAllow: /\nSitemap: {$siteUrl}/sitemap.xml\n");
    }
    if ($path === '/sitemap.xml') {
        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($api->get('/sitemap') ?? [] as $url) {
            echo '<url><loc>'.e($siteUrl.$url).'</loc></url>';
        }
        exit('</urlset>');
    }
    if ($path === '/termine.ics') {
        header('Content-Type: text/calendar; charset=utf-8');
        exit((string) $api->raw('/events.ics'));
    }

    // Alte Joomla-Adressen: /index.php?option=com_content&view=article&id=22 und /index.php/...
    if ($path === '/index.php') {
        $id = ($_GET['view'] ?? '') === 'article' ? (int) ($_GET['id'] ?? 0) : 0;
        $hit = $id ? $api->get('/resolve', ['legacyId' => $id]) : null;
        $redirect($hit['to'] ?? '/');
    }
    if (str_starts_with($path, '/index.php/')) {
        $redirect('/'.ltrim(substr($path, 10), '/'));
    }

    if ($path === '/') {
        $site = $api->get('/site')['settings'] ?? [];
        $events = $api->get('/events') ?? ['upcoming' => []];
        $render('home', [
            'title' => $site['home_title'] ?? 'Altlieferinger', 'intro' => $site['home_intro'] ?? '',
            'events' => array_slice($events['upcoming'], 0, 3),
            'articles' => $api->get('/articles', ['per_page' => 7])['items'] ?? [],
            'galleries' => $api->get('/galleries', ['per_page' => 4])['items'] ?? [],
        ], '', $site['tagline'] ?? null, '/');
    }

    $hit = $api->get('/resolve', ['path' => trim($path, '/'), 'page' => $page]);
    if ($hit === null) {
        $render('message', ['title' => 'Seite nicht gefunden', 'text' => 'Diese Adresse gibt es nicht oder nicht mehr.'], 'Seite nicht gefunden', status: 404);
    }
    if ($hit['type'] === 'redirect') {
        $redirect($hit['to']);
    }

    $data = $hit['data'];
    match ($hit['type']) {
        'article' => $render('article', ['article' => $data], $data['seo']['title'] ?: $data['title'],
            $data['seo']['description'] ?: $data['excerpt'], $data['url'], $data['fullImage']['url'] ?? null),
        'gallery' => $render('gallery', ['gallery' => $data], $data['title'], $data['description'], $data['url'], $data['images'][0]['url'] ?? null),
        'event' => $render('event', ['event' => $data], $data['name'], event_time($data), $data['url'], $data['bild']['url'] ?? null),
        default => $render('overview-'.$data['type'], ['overview' => $data], $data['title'], $data['metaDescription'] ?: $data['intro'],
            $data['url'].($page > 1 ? '?page='.$page : '')),
    };
} catch (ApiException|JsonException $exception) {
    error_log($exception->getMessage());
    http_response_code(503);
    header('Retry-After: 120');
    echo '<!doctype html><html lang="de"><meta charset="utf-8"><title>Altlieferinger</title><h1>Gerade nicht erreichbar</h1><p>Bitte versuch es in ein paar Minuten noch einmal.</p></html>';
}
