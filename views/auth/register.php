<div class="min-h-[70vh] flex items-center justify-center">
    <div class="w-full max-w-md">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-8">
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-14 h-14 bg-amber-100 dark:bg-amber-500/15 rounded-full mb-4">
                    <i class="fa-solid fa-user-plus text-2xl text-amber-600 dark:text-amber-400"></i>
                </div>
                <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white">Create your account</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Start cataloguing your collection today</p>
            </div>

            <form action="/auth/register" method="POST" class="space-y-5">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Username</label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
                            <i class="fa-solid fa-at text-sm"></i>
                        </span>
                        <input type="text" name="username" required minlength="3" maxlength="30"
                            autocomplete="username"
                            class="w-full pl-9 pr-3 py-2.5 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-amber-400 focus:border-transparent"
                            placeholder="coolcollector">
                    </div>
                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">3–30 characters</p>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Email address</label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
                            <i class="fa-solid fa-envelope text-sm"></i>
                        </span>
                        <input type="email" name="email" required autocomplete="email"
                            class="w-full pl-9 pr-3 py-2.5 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-amber-400 focus:border-transparent"
                            placeholder="you@example.com">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Password</label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
                            <i class="fa-solid fa-lock text-sm"></i>
                        </span>
                        <input type="password" name="password" required minlength="6"
                            autocomplete="new-password"
                            class="w-full pl-9 pr-3 py-2.5 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-amber-400 focus:border-transparent"
                            placeholder="at least 6 characters">
                    </div>
                </div>

                <button type="submit"
                    class="w-full py-2.5 bg-amber-400 text-gray-900 font-bold rounded-lg hover:bg-amber-300 active:bg-amber-500 transition text-sm">
                    Create Account
                </button>
            </form>

            <p class="text-center text-sm text-gray-500 dark:text-gray-400 mt-6">
                Already have an account?
                <a href="/auth/login" class="font-semibold text-amber-600 dark:text-amber-400 hover:text-amber-700">Sign in</a>
            </p>
        </div>
    </div>
</div>
