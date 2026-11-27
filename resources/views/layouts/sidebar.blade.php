<!-- Mobile Backdrop -->
<div id="mobileSidebarBackdrop"
    class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-xs transition-opacity duration-300 hidden opacity-0 lg:hidden"
    aria-hidden="true"></div>

<!-- Sidebar Container -->
<aside id="appSidebar"
    class="fixed inset-y-0 left-0 z-50 flex w-72 flex-col bg-slate-900 border-r border-slate-800/90 text-slate-300 transition-all duration-300 ease-in-out -translate-x-full lg:sticky lg:top-0 lg:h-screen lg:translate-x-0 lg:w-68 shrink-0 shadow-2xl lg:shadow-none">

    <!-- Sidebar Header / Logo (Pinned Top) -->
    <div class="flex h-16 shrink-0 items-center justify-between px-5 border-b border-slate-800/80 bg-slate-950/40">
        <a href="{{ route('home') }}" class="flex items-center gap-3">
            <img src="{{ asset('storage/logo/samping.png') }}" class="h-9 w-auto object-contain brightness-110 logo-full"
                alt="Logo PION Yayasan Prima Insani" onerror="this.src='{{ asset('logo.png') }}'; this.onerror=null;">
            <img src="{{ asset('logo.png') }}" class="h-9 w-9 object-contain brightness-110 logo-mini hidden"
                alt="Logo Mini" onerror="this.src='{{ asset('storage/logo/samping.png') }}'; this.onerror=null;">
        </a>
        <!-- Close button on mobile -->
        <button type="button" id="closeMobileSidebarBtn"
            class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-800 hover:text-white lg:hidden"
            aria-label="Tutup Menu">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <!-- Navigation Menu (Scrolls ONLY if items overflow screen height) -->
    <div class="flex-1 overflow-y-auto min-h-0 px-4 py-4 space-y-4 sidebar-scroll">

        @php
            $authUser = Auth::user();
            $isSuperAdmin = $authUser?->hasRole('super admin') ?? false;
            $showAdminMenus = $authUser === null || $isSuperAdmin;
            $isDashboardActive = request()->routeIs('home');
            $isMasterSarprasActive = request()->routeIs('admin.master.*');
            $isInventarisAsetActive = request()->routeIs('admin.inventaris.aset.*');
            $menuActiveClass = 'bg-gradient-to-r from-orange-600 to-amber-600 text-white shadow-md shadow-orange-600/30';
            $menuInactiveClass = 'text-slate-300 hover:text-white hover:bg-slate-800/80';
            $menuIconActiveClass = 'text-white';
            $menuIconInactiveClass = 'text-slate-400 group-hover:text-orange-400';
        @endphp

        <!-- Section 1: Menu Utama -->
        <div>
            <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2 menu-heading">
                Menu Utama
            </p>
            <nav class="space-y-1">
                <!-- Dashboard -->
                <div class="relative group/tooltip">
                    <a href="{{ route('home') }}"
                        class="group flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all {{ $isDashboardActive ? $menuActiveClass : $menuInactiveClass }}">
                        <div class="flex items-center gap-3">
                            <svg class="h-4 w-4 shrink-0 {{ $isDashboardActive ? $menuIconActiveClass : $menuIconInactiveClass }}"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                            </svg>
                            <span class="menu-text">Dashboard</span>
                        </div>
                    </a>
                    <div class="sidebar-tooltip">Dashboard</div>
                </div>

                @if ($showAdminMenus)
                    @php
                        $dataMasterGroups = [
                            [
                                'id' => 'submenu-master-sarpras',
                                'label' => 'Master Sarpras',
                                'active' => $isMasterSarprasActive,
                                'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
                                'items' => [
                                    [
                                        'label' => 'Gedung',
                                        'route' => 'admin.master.gedung.index',
                                        'active' => request()->routeIs('admin.master.gedung.*'),
                                    ],
                                    [
                                        'label' => 'Ruangan',
                                        'route' => 'admin.master.ruangan.index',
                                        'active' => request()->routeIs('admin.master.ruangan.*'),
                                    ],
                                    [
                                        'label' => 'Kategori',
                                        'route' => 'admin.master.kategori.index',
                                        'active' => request()->routeIs('admin.master.kategori.*'),
                                    ],
                                    [
                                        'label' => 'Data Barang',
                                        'route' => 'admin.master.data-barang.index',
                                        'active' => request()->routeIs('admin.master.data-barang.*'),
                                    ],
                                ],
                            ],
                        ];
                    @endphp
                    @foreach ($dataMasterGroups as $masterGroup)
                        <div class="has-submenu relative group/submenu">
                            <button type="button" data-sidebar-toggle="{{ $masterGroup['id'] }}"
                                aria-expanded="{{ $masterGroup['active'] ? 'true' : 'false' }}"
                                class="w-full group flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all {{ $masterGroup['active'] ? $menuActiveClass : $menuInactiveClass }}">
                                <div class="flex items-center gap-3">
                                    <svg class="h-4 w-4 shrink-0 {{ $masterGroup['active'] ? $menuIconActiveClass : $menuIconInactiveClass }}"
                                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="{{ $masterGroup['icon'] }}" />
                                    </svg>
                                    <span class="menu-text">{{ $masterGroup['label'] }}</span>
                                </div>
                                <svg class="menu-chevron h-3.5 w-3.5 transition-transform duration-200 {{ $masterGroup['active'] ? 'text-white rotate-180' : 'text-slate-400 group-hover:text-white' }}"
                                    fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                            <div id="{{ $masterGroup['id'] }}"
                                class="{{ $masterGroup['active'] ? '' : 'hidden' }} submenu-flyout mt-1 space-y-1 pl-4 border-l border-slate-800 ml-5 py-1">
                                <div class="flyout-header hidden">
                                    <span>{{ $masterGroup['label'] }}</span>
                                </div>
                                @foreach ($masterGroup['items'] as $masterItem)
                                    <a href="{{ route($masterItem['route']) }}"
                                        class="block px-3 py-1.5 rounded-lg text-xs font-medium transition-colors {{ $masterItem['active'] ? 'text-orange-400 bg-orange-500/10 font-bold' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' }}">
                                        {{ $masterItem['label'] }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    <!-- Inventaris Aset -->
                    <div class="relative group/tooltip">
                        <a href="{{ route('admin.inventaris.aset.index') }}"
                            class="group flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all {{ $isInventarisAsetActive ? $menuActiveClass : $menuInactiveClass }}">
                            <div class="flex items-center gap-3">
                                <svg class="h-4 w-4 shrink-0 {{ $isInventarisAsetActive ? $menuIconActiveClass : $menuIconInactiveClass }}"
                                    fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                </svg>
                                <span class="menu-text">Inventaris Aset</span>
                            </div>
                        </a>
                        <div class="sidebar-tooltip">Inventaris Aset</div>
                    </div>
                @endif
            </nav>
        </div>
    </div>

    <!-- Section 3: Akun & Logout (Pinned Bottom) -->
    <div class="shrink-0 p-3 border-t border-slate-800/80 bg-slate-950/40 relative group/tooltip">
        <a href="{{ route('logout') }}"
            onclick="event.preventDefault(); document.getElementById('sidebar-logout-form').submit();"
            class="group flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold text-rose-400 hover:text-rose-300 hover:bg-rose-500/10 transition-all">
            <div class="flex items-center gap-3">
                <svg class="h-4 w-4 shrink-0 text-rose-400 group-hover:text-rose-300" fill="none"
                    stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                <span class="menu-text">Keluar Sistem</span>
            </div>
        </a>
        <div class="sidebar-tooltip">Keluar Sistem</div>
        <form id="sidebar-logout-form" action="{{ route('logout') }}" method="POST" class="hidden">
            @csrf
        </form>
    </div>
</aside>
