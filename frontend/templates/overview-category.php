<div class="wrap section"><header class="page-head"><h1><?= e($overview['title']) ?></h1><?php if ($overview['intro']) { ?><p><?= e($overview['intro']) ?></p><?php } ?></header>
    <?php if (! $overview['items']) { ?><p>Hier gibt es noch keine Beiträge.</p><?php } ?>
    <div class="cards"><?php foreach ($overview['items'] as $article) { ?><?= view('article-card', ['article' => $article]) ?><?php } ?></div>
    <?= view('pagination', ['meta' => $overview['meta'], 'url' => $overview['url']]) ?></div>
