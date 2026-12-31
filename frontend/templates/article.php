<article class="wrap narrow section">
    <header class="page-head"><a href="/<?= e($article['category']['path']) ?>"><?= e($article['category']['title']) ?></a>
        <h1><?= e($article['title']) ?></h1>
        <p class="meta"><time datetime="<?= e($article['publishedAt']) ?>"><?= e(day($article['publishedAt'])) ?></time><?php if ($article['authors']) { ?>, <?= e(implode(', ', array_column($article['authors'], 'name'))) ?><?php } ?></p></header>
    <?php if ($article['fullImage']) { ?><figure><img src="<?= e($article['fullImage']['url']) ?>" alt="<?= e($article['fullImage']['alt']) ?>">
        <?php if ($article['fullImage']['caption']) { ?><figcaption><?= e($article['fullImage']['caption']) ?></figcaption><?php } ?></figure><?php } ?>
    <div class="prose"><?= article_html($article['introHtml'].$article['bodyHtml'], $article['galleries'], $article['url']) ?></div>
</article>
