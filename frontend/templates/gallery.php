<div class="wrap wide section"><header class="page-head"><a href="/galerien">Galerien</a><h1><?= e($gallery['title']) ?></h1>
    <?php if ($gallery['description']) { ?><p><?= e($gallery['description']) ?></p><?php } ?>
    <?php if ($gallery['article']) { ?><p><a href="<?= e($gallery['article']['url']) ?>">Zum Beitrag</a></p><?php } ?></header>
    <?= $gallery['images'] ? view('slideshow', ['gallery' => $gallery]) : '<p>Diese Galerie enthält noch keine Bilder.</p>' ?></div>
