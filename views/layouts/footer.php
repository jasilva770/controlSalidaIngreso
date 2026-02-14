<!-- Scripts comunes -->
    <?php if (isset($js_extra)): ?>
        <?php foreach ($js_extra as $js): ?>
            <script src="<?php echo htmlspecialchars($js, ENT_QUOTES, 'UTF-8'); ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>

    <!-- Script principal -->
    <?php if (isset($body_class) && strpos($body_class, 'public') !== false): ?>
        <script src="/assets/js/public.js"></script>
    <?php else: ?>
        <script src="/assets/js/admin.js"></script>
    <?php endif; ?>

</body>
</html>