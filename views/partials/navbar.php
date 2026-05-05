<nav class="bg-gray-900 text-white shadow-lg sticky top-0 z-50">
    <div class="container mx-auto px-4 max-w-7xl">
        <div class="flex items-center justify-between h-16">
            <!-- Logo -->
            <a href="/" class="flex items-center gap-2 text-xl font-bold text-amber-400 hover:text-amber-300">
                <i class="fa-solid fa-box-archive"></i> CollectHub
            </a>

            <!-- Desktop nav -->
            <div class="hidden md:flex items-center gap-6">
                <a href="/collectibles" class="text-gray-300 hover:text-white transition text-sm">
                    <i class="fa-solid fa-grid-2 mr-1"></i>Explore
                </a>
                <a href="/collections" class="text-gray-300 hover:text-white transition text-sm">
                    <i class="fa-solid fa-folder-open mr-1"></i>Collections
                </a>
                <a href="/marketplace" class="text-gray-300 hover:text-white transition text-sm">
                    <i class="fa-solid fa-store mr-1"></i>Marketplace
                </a>
            </div>

            <!-- Search -->
            <form action="/collectibles" method="GET" class="hidden md:flex">
                <div class="flex">
                    <input type="text" name="q" placeholder="Search collectibles…"
                        class="w-52 px-3 py-1.5 text-sm rounded-l-md bg-gray-700 text-white placeholder-gray-400 border border-gray-600 focus:outline-none focus:border-amber-400"
                        value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
                    <button type="submit" class="px-3 py-1.5 bg-amber-400 text-gray-900 rounded-r-md hover:bg-amber-300 text-sm font-semibold">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                </div>
            </form>

            <!-- User menu -->
            <div class="flex items-center gap-3">
                <?php if ($session): ?>
                <a href="/collectibles/new" class="hidden md:flex items-center gap-1 px-3 py-1.5 bg-amber-400 text-gray-900 rounded-md text-sm font-semibold hover:bg-amber-300">
                    <i class="fa-solid fa-plus"></i> Add Item
                </a>
                <div class="relative group">
                    <button class="flex items-center gap-2 text-gray-300 hover:text-white">
                        <?php if ($session['avatar']): ?>
                            <img src="<?= htmlspecialchars($session['avatar']) ?>" class="w-8 h-8 rounded-full object-cover border-2 border-amber-400">
                        <?php else: ?>
                            <i class="fa-solid fa-circle-user text-2xl text-amber-400"></i>
                        <?php endif; ?>
                        <span class="hidden md:inline text-sm"><?= htmlspecialchars($session['username']) ?></span>
                        <i class="fa-solid fa-chevron-down text-xs"></i>
                    </button>
                    <div class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-xl py-1 text-gray-700 text-sm opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all">
                        <a href="/dashboard" class="flex items-center gap-2 px-4 py-2 hover:bg-gray-100">
                            <i class="fa-solid fa-gauge-high w-4"></i> Dashboard
                        </a>
                        <a href="/dashboard/profile" class="flex items-center gap-2 px-4 py-2 hover:bg-gray-100">
                            <i class="fa-solid fa-user w-4"></i> Profile
                        </a>
                        <a href="/marketplace/trades" class="flex items-center gap-2 px-4 py-2 hover:bg-gray-100">
                            <i class="fa-solid fa-right-left w-4"></i> My Trades
                        </a>
                        <hr class="my-1">
                        <form action="/auth/logout" method="POST">
                            <button type="submit" class="w-full flex items-center gap-2 px-4 py-2 hover:bg-red-50 text-red-600">
                                <i class="fa-solid fa-right-from-bracket w-4"></i> Logout
                            </button>
                        </form>
                    </div>
                </div>
                <?php else: ?>
                <a href="/auth/login" class="text-gray-300 hover:text-white text-sm">Login</a>
                <a href="/auth/register" class="px-3 py-1.5 bg-amber-400 text-gray-900 rounded-md text-sm font-semibold hover:bg-amber-300">Sign Up</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
