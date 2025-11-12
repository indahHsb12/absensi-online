<!-- Footer -->
    <footer class="bg-white shadow-lg mt-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
            <div class="text-center text-gray-600 text-sm">
                &copy; <?= date('Y') ?> Sistem Absensi Online. All rights reserved.
            </div>
        </div>
    </footer>

    <!-- Main JavaScript -->
    <script src="<?= BASE_URL ?>/assets/js/main.js"></script>
    
    <!-- Page specific scripts -->
    <?php if (isset($pageScript)): ?>
        <script src="<?= BASE_URL ?>/assets/js/<?= $pageScript ?>"></script>
    <?php endif; ?>
</body>
</html>