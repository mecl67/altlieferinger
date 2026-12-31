<a class="gallery-card" href="<?= e($gallery['url']) ?>">
    <img src="<?= e($gallery['cover']) ?>" alt="" loading="lazy">
    <span><strong><?= e($gallery['title']) ?></strong><small><?= $gallery['count'] === 1 ? '1 Bild' : (int) $gallery['count'].' Bilder' ?><?= $gallery['date'] ? ', '.e(substr($gallery['date'], 0, 4)) : '' ?></small></span>
</a>
