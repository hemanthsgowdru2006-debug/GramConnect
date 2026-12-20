</main>
<footer class="site-footer">
    <div class="footer-inner">
        <strong><?= e(t('app_name')) ?></strong>
        <span><?= e(t('app_subtitle')) ?></span>
        <div class="footer-links">
            <a href="index.php"><?= e(t('nav_home')) ?></a>
            <a href="schemes.php"><?= e(t('nav_schemes')) ?></a>
            <a href="announcements.php"><?= e(t('nav_announcements')) ?></a>
            <a href="track.php"><?= e(t('nav_track_complaint')) ?></a>
            <a href="scanner.php"><?= e(t('nav_scanner')) ?></a>
            <?php if (empty($_SESSION['admin_id']) && empty($_SESSION['user_id'])): ?>
                <a href="admin_login.php"><?= e(t('nav_admin_login')) ?></a>
            <?php endif; ?>
        </div>
        <small><?= e(t('app_disclaimer')) ?></small>
    </div>
</footer>
<script src="assets/js/app.js?v=2.0"></script>
</body>
</html>
