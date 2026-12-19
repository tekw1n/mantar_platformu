<?php declare(strict_types=1); ?>
</main>
<footer class="site-footer">
    <div class="container">
        <p class="site-footer__note">Bu platform bilgilendirme amaçlıdır. Fotoğraf veya çevrimiçi bilgiyle yenilebilirlik kararı vermeyin: yanlış tür tayini ölümcül olabilir. Yenilebilirlik için uzman mikolog onayı gerekir.</p>
    </div>
</footer>
<?= $footExtra ?? '' ?>
<script src="<?= e(BASE_URL) ?>/assets/js/reveal.js?v=<?= (int)@filemtime(__DIR__ . '/../assets/js/reveal.js') ?>" defer></script>
<script src="<?= e(BASE_URL) ?>/assets/js/lightbox.js" defer></script>
</body>
</html>
