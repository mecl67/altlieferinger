<div class="wrap wide section"><header class="page-head"><h1><?= e($overview['title']) ?></h1><?php if ($overview['intro']) { ?><p><?= e($overview['intro']) ?></p><?php } ?></header>
    <?php if (! $overview['items']) { ?><p>Hier gibt es noch keine Galerien.</p><?php } ?>
    <div class="gallery-grid"><?php foreach ($overview['items'] as $gallery) { ?><?= view('gallery-card', ['gallery' => $gallery]) ?><?php } ?></div>
    <?= view('pagination', ['meta' => $overview['meta'], 'url' => $overview['url']]) ?></div>
