<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'CollectHub') ?> | CollectHub</title>
    <meta name="description" content="CollectHub — catalogue, showcase and trade your collectibles.">
    <meta name="theme-color" content="#f59e0b">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ctext y='.9em' font-size='90'%3E%F0%9F%93%A6%3C/text%3E%3C/svg%3E">

    <!-- Apply the saved theme before first paint to avoid a flash of the wrong colours -->
    <script>
        (function () {
            try {
                var t = localStorage.getItem('theme');
                if (t === 'dark' || (!t && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: { brand: { DEFAULT: '#f59e0b', dark: '#d97706' } },
                    fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] },
                }
            }
        }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="bg-gray-50 text-gray-800 dark:bg-gray-900 dark:text-gray-200 min-h-screen flex flex-col">

    <?php require ROOT_PATH . '/views/partials/navbar.php'; ?>

    <main class="flex-1 container mx-auto px-4 py-6 max-w-7xl w-full">
        <?php require ROOT_PATH . '/views/partials/flash.php'; ?>
        <?= $content ?>
    </main>

    <?php require ROOT_PATH . '/views/partials/footer.php'; ?>

    <!-- Toast notifications -->
    <div id="toast-container" class="fixed top-4 right-4 z-[100] flex flex-col gap-2 w-80 max-w-[calc(100vw-2rem)]" aria-live="polite" aria-atomic="true"></div>

    <script src="https://cdn.jsdelivr.net/npm/handlebars@4.7.8/dist/handlebars.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script src="/assets/js/api.js"></script>
    <script src="/assets/js/app.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            CollectHub.initUI();
            CollectHub.notifications.init();
            // Surface server-side flash messages as toasts
            <?php foreach ($flashSuccess ?? [] as $m): ?>
            CollectHub.toast(<?= json_encode($m) ?>, 'success');
            <?php endforeach; ?>
            <?php foreach ($flashError ?? [] as $m): ?>
            CollectHub.toast(<?= json_encode($m) ?>, 'error');
            <?php endforeach; ?>
        });
    </script>
</body>
</html>
