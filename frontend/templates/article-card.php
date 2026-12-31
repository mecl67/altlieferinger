<article class="card">
    <?php if ($article['image']) { ?><img src="<?= e($article['image']['thumb']) ?>" alt="" loading="lazy"><?php } ?>
    <div><time datetime="<?= e($article['publishedAt']) ?>"><?= e(day($article['publishedAt'])) ?></time>
        <h3><a href="<?= e($article['url']) ?>"><?= e($article['title']) ?></a></h3>
        <p><?= e($article['excerpt']) ?></p></div>
</article>
