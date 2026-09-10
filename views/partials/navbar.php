<nav class="bg-gray-900 text-white shadow-lg sticky top-0 z-50">
    <div class="container mx-auto px-4 max-w-7xl">
        <div class="flex items-center justify-between h-16 gap-3">
            <!-- Logo -->
            <a href="/" class="flex items-center gap-2 text-xl font-bold text-amber-400 hover:text-amber-300 shrink-0">
                <i class="fa-solid fa-box-archive"></i> <span class="hidden sm:inline">CollectHub</span>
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
                <a href="/auctions" class="text-gray-300 hover:text-white transition text-sm">
                    <i class="fa-solid fa-gavel mr-1"></i>Auctions
                </a>
            </div>

            <!-- Desktop search -->
            <form action="/collectibles" method="GET" class="hidden md:flex flex-1 max-w-xs">
                <div class="flex w-full">
                    <input type="text" name="q" placeholder="Search collectibles…" aria-label="Search collectibles"
                        class="w-full px-3 py-1.5 text-sm rounded-l-md bg-gray-700 text-white placeholder-gray-400 border border-gray-600 focus:outline-none focus:border-amber-400"
                        value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
                    <button type="submit" aria-label="Search" class="px-3 py-1.5 bg-amber-400 text-gray-900 rounded-r-md hover:bg-amber-300 text-sm font-semibold">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                </div>
            </form>

            <!-- Right cluster -->
            <div class="flex items-center gap-2 sm:gap-3">
                <!-- Dark-mode toggle -->
                <button type="button" id="theme-toggle" aria-label="Toggle dark mode"
                    class="w-9 h-9 flex items-center justify-center rounded-md text-gray-300 hover:text-white hover:bg-gray-700 transition">
                    <i class="fa-solid fa-moon dark:hidden"></i>
                    <i class="fa-solid fa-sun hidden dark:inline text-amber-400"></i>
                </button>

                <?php if ($session): ?>
                <!-- Notifications -->
                <div class="relative" data-dropdown>
                    <button type="button" id="notif-bell" data-dropdown-toggle aria-expanded="false" aria-haspopup="true"
                        aria-label="Notifications"
                        class="relative w-9 h-9 flex items-center justify-center rounded-md text-gray-300 hover:text-white hover:bg-gray-700 transition">
                        <i class="fa-solid fa-bell"></i>
                        <span id="notif-badge" hidden
                            class="absolute -top-0.5 -right-0.5 min-w-[16px] h-4 px-1 rounded-full bg-red-500 text-white text-[10px] font-bold flex items-center justify-center">0</span>
                    </button>
                    <div data-dropdown-menu
                        class="absolute right-0 mt-2 w-80 max-w-[calc(100vw-1rem)] bg-white dark:bg-gray-800 rounded-lg shadow-xl text-gray-700 dark:text-gray-200 ring-1 ring-black/5 dark:ring-white/10 hidden overflow-hidden">
                        <div class="flex items-center justify-between px-4 py-2 border-b border-gray-100 dark:border-gray-700">
                            <span class="text-sm font-bold">Notifications</span>
                            <button id="notif-markall" class="text-xs text-amber-600 dark:text-amber-400 hover:underline">Mark all read</button>
                        </div>
                        <div id="notif-list" class="max-h-96 overflow-y-auto">
                            <p class="px-4 py-6 text-center text-sm text-gray-400 dark:text-gray-500">Loading…</p>
                        </div>
                    </div>
                </div>

                <a href="/collectibles/new" class="hidden md:flex items-center gap-1 px-3 py-1.5 bg-amber-400 text-gray-900 rounded-md text-sm font-semibold hover:bg-amber-300">
                    <i class="fa-solid fa-plus"></i> Add Item
                </a>

                <!-- User menu (click-based) -->
                <div class="relative" data-dropdown>
                    <button type="button" data-dropdown-toggle aria-expanded="false" aria-haspopup="true"
                        class="flex items-center gap-2 text-gray-300 hover:text-white">
                        <?php if ($session['avatar']): ?>
                            <img src="<?= htmlspecialchars($session['avatar']) ?>" alt="" class="w-8 h-8 rounded-full object-cover border-2 border-amber-400">
                        <?php else: ?>
                            <i class="fa-solid fa-circle-user text-2xl text-amber-400"></i>
                        <?php endif; ?>
                        <span class="hidden sm:inline text-sm"><?= htmlspecialchars($session['username']) ?></span>
                        <i class="fa-solid fa-chevron-down text-xs transition-transform" data-dropdown-caret></i>
                    </button>
                    <div data-dropdown-menu
                        class="absolute right-0 mt-2 w-48 bg-white dark:bg-gray-800 rounded-lg shadow-xl py-1 text-gray-700 dark:text-gray-200 text-sm ring-1 ring-black/5 dark:ring-white/10 hidden">
                        <a href="/dashboard" class="flex items-center gap-2 px-4 py-2 hover:bg-gray-100 dark:hover:bg-gray-700">
                            <i class="fa-solid fa-gauge-high w-4"></i> Dashboard
                        </a>
                        <a href="/dashboard/profile" class="flex items-center gap-2 px-4 py-2 hover:bg-gray-100 dark:hover:bg-gray-700">
                            <i class="fa-solid fa-user w-4"></i> Profile
                        </a>
                        <a href="/marketplace/trades" class="flex items-center gap-2 px-4 py-2 hover:bg-gray-100 dark:hover:bg-gray-700">
                            <i class="fa-solid fa-right-left w-4"></i> My Trades
                        </a>
                        <hr class="my-1 border-gray-200 dark:border-gray-700">
                        <form action="/auth/logout" method="POST">
                            <button type="submit" class="w-full flex items-center gap-2 px-4 py-2 hover:bg-red-50 dark:hover:bg-red-900/30 text-red-600 dark:text-red-400">
                                <i class="fa-solid fa-right-from-bracket w-4"></i> Logout
                            </button>
                        </form>
                    </div>
                </div>
                <?php else: ?>
                <a href="/auth/login" class="hidden sm:inline text-gray-300 hover:text-white text-sm">Login</a>
                <a href="/auth/register" class="hidden sm:inline px-3 py-1.5 bg-amber-400 text-gray-900 rounded-md text-sm font-semibold hover:bg-amber-300">Sign Up</a>
                <?php endif; ?>

                <!-- Mobile hamburger -->
                <button type="button" id="mobile-menu-toggle" aria-expanded="false" aria-controls="mobile-menu" aria-label="Open menu"
                    class="md:hidden w-9 h-9 flex items-center justify-center rounded-md text-gray-300 hover:text-white hover:bg-gray-700 transition">
                    <i class="fa-solid fa-bars" id="mobile-menu-icon"></i>
                </button>
            </div>
        </div>

        <!-- Mobile menu -->
        <div id="mobile-menu" class="md:hidden hidden pb-4 space-y-3">
            <form action="/collectibles" method="GET" class="flex">
                <input type="text" name="q" placeholder="Search collectibles…" aria-label="Search collectibles"
                    class="w-full px-3 py-2 text-sm rounded-l-md bg-gray-700 text-white placeholder-gray-400 border border-gray-600 focus:outline-none focus:border-amber-400"
                    value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
                <button type="submit" aria-label="Search" class="px-4 py-2 bg-amber-400 text-gray-900 rounded-r-md hover:bg-amber-300 text-sm font-semibold">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
            </form>
            <a href="/collectibles" class="block px-3 py-2 rounded-md text-gray-300 hover:text-white hover:bg-gray-800 text-sm">
                <i class="fa-solid fa-grid-2 mr-2 w-4"></i>Explore
            </a>
            <a href="/collections" class="block px-3 py-2 rounded-md text-gray-300 hover:text-white hover:bg-gray-800 text-sm">
                <i class="fa-solid fa-folder-open mr-2 w-4"></i>Collections
            </a>
            <a href="/marketplace" class="block px-3 py-2 rounded-md text-gray-300 hover:text-white hover:bg-gray-800 text-sm">
                <i class="fa-solid fa-store mr-2 w-4"></i>Marketplace
            </a>
            <a href="/auctions" class="block px-3 py-2 rounded-md text-gray-300 hover:text-white hover:bg-gray-800 text-sm">
                <i class="fa-solid fa-gavel mr-2 w-4"></i>Auctions
            </a>
            <?php if ($session): ?>
            <hr class="border-gray-700">
            <a href="/collectibles/new" class="block px-3 py-2 rounded-md bg-amber-400 text-gray-900 font-semibold text-sm text-center">
                <i class="fa-solid fa-plus mr-1"></i> Add Item
            </a>
            <a href="/dashboard" class="block px-3 py-2 rounded-md text-gray-300 hover:text-white hover:bg-gray-800 text-sm">
                <i class="fa-solid fa-gauge-high mr-2 w-4"></i>Dashboard
            </a>
            <a href="/dashboard/profile" class="block px-3 py-2 rounded-md text-gray-300 hover:text-white hover:bg-gray-800 text-sm">
                <i class="fa-solid fa-user mr-2 w-4"></i>Profile
            </a>
            <a href="/marketplace/trades" class="block px-3 py-2 rounded-md text-gray-300 hover:text-white hover:bg-gray-800 text-sm">
                <i class="fa-solid fa-right-left mr-2 w-4"></i>My Trades
            </a>
            <form action="/auth/logout" method="POST">
                <button type="submit" class="w-full text-left px-3 py-2 rounded-md text-red-400 hover:bg-gray-800 text-sm">
                    <i class="fa-solid fa-right-from-bracket mr-2 w-4"></i>Logout
                </button>
            </form>
            <?php else: ?>
            <hr class="border-gray-700">
            <a href="/auth/login" class="block px-3 py-2 rounded-md text-gray-300 hover:text-white hover:bg-gray-800 text-sm">Login</a>
            <a href="/auth/register" class="block px-3 py-2 rounded-md bg-amber-400 text-gray-900 font-semibold text-sm text-center">Sign Up</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
