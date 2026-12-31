<section class="slideshow" data-slideshow aria-label="Galerie: <?= e($gallery['title']) ?>">
    <button class="button" type="button" data-start hidden>Diashow starten (<?= count($gallery['images']) ?>)</button>
    <ul><?php foreach ($gallery['images'] as $i => $image) { ?>
        <li><a href="<?= e($image['url']) ?>" data-caption="<?= e($image['caption']) ?>"><img src="<?= e($image['thumb']) ?>" alt="<?= e($image['caption'] ?: 'Bild '.($i + 1).' aus '.$gallery['title']) ?>" loading="lazy"></a></li>
    <?php } ?></ul>
</section>
