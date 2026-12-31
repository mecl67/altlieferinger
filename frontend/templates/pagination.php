<?php if ($meta['pages'] > 1) { ?><nav class="pagination" aria-label="Seiten">
    <?php if ($meta['page'] > 1) { ?><a rel="prev" href="<?= e($url) ?>?page=<?= $meta['page'] - 1 ?>">Neuere</a><?php } ?>
    <span>Seite <?= (int) $meta['page'] ?> von <?= (int) $meta['pages'] ?></span>
    <?php if ($meta['page'] < $meta['pages']) { ?><a rel="next" href="<?= e($url) ?>?page=<?= $meta['page'] + 1 ?>">Ältere</a><?php } ?>
</nav><?php } ?>
