<?php
$name = $settings['site_name'] ?? 'Altlieferinger';
$current = fn (string $url): string => $path === $url || str_starts_with($path, $url.'/') ? ' aria-current="page"' : '';
?>
<!doctype html>
<html lang="de-AT">
<head>
    <meta charset="utf-8">
    <base href="/">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ? $title.' | '.$name : $name) ?></title>
    <?php if ($description) { ?><meta name="description" content="<?= e($description) ?>"><?php } ?>
    <?php if ($canonical) { ?><link rel="canonical" href="<?= e($canonical) ?>"><meta property="og:url" content="<?= e($canonical) ?>"><?php } ?>
    <?php if ($status !== 200) { ?><meta name="robots" content="noindex"><?php } ?>
    <meta property="og:title" content="<?= e($title ?: $name) ?>">
    <?php if ($image) { ?><meta property="og:image" content="<?= e($image) ?>"><?php } ?>
    <meta name="theme-color" content="#810102">
    <link rel="stylesheet" href="/assets/site.css">
    <script src="/assets/site.js" defer></script>
</head>
<body>
<a class="skip" href="<?= e($path) ?>#inhalt">Zum Inhalt springen</a>
<header class="site-header">
    <div class="wrap">
        <a class="brand" href="/"><strong><?= e($name) ?></strong><span><?= e($settings['tagline'] ?? '') ?></span></a>
        <button class="menu-button" type="button" aria-expanded="false" aria-controls="hauptmenue">Menü</button>
        <nav id="hauptmenue" aria-label="Hauptmenü"><ul>
            <?php foreach ($menus['main'] ?? [] as $item) { ?>
                <li<?= $item['children'] ? ' class="has-children"' : '' ?>>
                    <a href="<?= e($item['url']) ?>"<?= $current($item['url']) ?><?= $item['newTab'] ? ' target="_blank" rel="noopener"' : '' ?>><?= e($item['label']) ?></a>
                    <?php if ($item['children']) { ?><ul><?php foreach ($item['children'] as $child) { ?>
                        <li><a href="<?= e($child['url']) ?>"<?= $current($child['url']) ?><?= $child['newTab'] ? ' target="_blank" rel="noopener"' : '' ?>><?= e($child['label']) ?></a></li>
                    <?php } ?></ul><?php } ?>
                </li>
            <?php } ?>
        </ul></nav>
    </div>
</header>
<main id="inhalt" tabindex="-1"><?= $content ?></main>
<footer class="site-footer"><div class="wrap">
    <div><strong><?= e($name) ?></strong><p><?= nl2br(e($settings['address'] ?? '')) ?></p>
        <?php if (! empty($settings['email'])) { ?><p><a href="mailto:<?= e($settings['email']) ?>"><?= e($settings['email']) ?></a></p><?php } ?></div>
    <?php if (! empty($settings['iban'])) { ?><div><strong>Bankverbindung</strong><p>IBAN <?= e($settings['iban']) ?><br>BIC <?= e($settings['bic'] ?? '') ?></p></div><?php } ?>
    <nav aria-label="Fußzeile"><ul><?php foreach ($menus['footer'] ?? [] as $item) { ?>
        <li><a href="<?= e($item['url']) ?>"<?= $item['newTab'] ? ' target="_blank" rel="noopener"' : '' ?>><?= e($item['label']) ?></a></li>
    <?php } ?></ul></nav>
</div></footer>
</body>
</html>
