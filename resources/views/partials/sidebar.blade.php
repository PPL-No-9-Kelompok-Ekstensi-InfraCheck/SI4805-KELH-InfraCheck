@php
    $sidebarUser = auth()->user();
    $activeNav = $active ?? '';
    $can = fn (string $code): bool => $sidebarUser !== null && $sidebarUser->hasPermission($code);
    $canAny = fn (array $codes): bool => $sidebarUser !== null && $sidebarUser->hasAnyPermission($codes);
    $linkClass = 'flex items-center px-3.5 py-1.5 rounded-lg text-blue-100 hover:bg-blue-700/60 hover:text-white text-sm transition-colors';
    $activeClass = 'flex items-center px-3.5 py-1.5 rounded-lg bg-blue-600/70 text-white font-medium text-sm transition-colors shadow-sm';
    $showMasterData = $canAny(['buildings.view', 'rooms.view', 'categories.view', 'device-types.view', 'devices.view']);
    $showReports = $canAny(['reports.view', 'reports.create', 'report-verification.view', 'report-priorities.view', 'assignments.view', 'schedules.view', 'progress.view', 'repair-documents.view']);
    $showMonitoring = $canAny(['report-statuses.view', 'report-histories.view']);
    $showSettings = $can('users.view') || $sidebarUser?->isAdmin();
@endphp

<!-- ==================== SIDEBAR ==================== -->
<aside class="w-64 bg-[#1e40af] text-white shrink-0 min-h-screen flex flex-col justify-between select-none">
    <div class="p-5">
        <!-- Sidebar Brand Header -->
        <div class="mb-7 pl-1">
            <h1 class="text-2xl font-bold tracking-tight text-white">InfraCheck</h1>
            <p class="text-xs text-blue-200/90 mt-0.5">
                Masuk sebagai {{ $sidebarUser?->role?->nama_peran ?? 'Admin' }}
            </p>
        </div>

        <!-- Navigation Links -->
        <nav class="space-y-1">
            <!-- Dashboard -->
            <a href="{{ route('dashboard') }}" class="{{ $activeNav === 'dashboard' ? 'flex items-center px-3.5 py-2.5 rounded-lg bg-blue-600/70 text-white font-medium text-sm transition-colors shadow-sm' : 'flex items-center px-3.5 py-2.5 rounded-lg text-blue-100 hover:bg-blue-700/60 hover:text-white text-sm transition-colors' }}">
                Dashboard
            </a>

            <!-- Profil Saya -->
            <a href="{{ route('profile.index') }}" data-menu="profile" class="{{ $activeNav === 'profile' ? $activeClass : $linkClass }}">
                Profil Saya
            </a>

            @if ($showMasterData)
                <!-- SECTION: MASTER DATA -->
                <div class="pt-5 pb-1">
                    <p class="text-[10px] font-bold text-blue-200/70 uppercase tracking-wider px-3.5">
                        MASTER DATA
                    </p>
                </div>
                @if ($can('buildings.view') && $sidebarUser?->can('manage-buildings'))
                    <a href="{{ Route::has('buildings.index') ? route('buildings.index') : '#' }}" data-menu="buildings" class="{{ ($activeNav === 'buildings' || request()->routeIs('buildings.*')) ? $activeClass : $linkClass }}">Gedung</a>
                @endif
                @if ($can('rooms.view') && $sidebarUser?->can('manage-rooms'))
                    <a href="{{ Route::has('rooms.index') ? route('rooms.index') : '#' }}" data-menu="rooms" class="{{ ($activeNav === 'rooms' || request()->routeIs('rooms.*')) ? $activeClass : $linkClass }}">Ruangan</a>
                @endif
                @if ($can('categories.view') && $sidebarUser?->can('manage-categories'))
                    <a href="{{ route('categories.index') }}" data-menu="categories" class="{{ request()->routeIs('categories.*') ? $activeClass : $linkClass }}">Kategori Infrastruktur</a>
                @endif
                @if ($can('device-types.view'))
                    <a href="{{ Route::has('device-types.index') ? route('device-types.index') : '#' }}" class="{{ request()->routeIs('device-types.*') ? $activeClass : $linkClass }}">Jenis Perangkat</a>
                @endif
                @if ($can('devices.view'))
                    <a href="{{ Route::has('devices.index') ? route('devices.index') : '#' }}" class="{{ request()->routeIs('devices.*') ? $activeClass : $linkClass }}">Perangkat</a>
                @endif
            @endif

            @if ($showReports)
                <!-- SECTION: LAPORAN -->
                <div class="pt-5 pb-1">
                    <p class="text-[10px] font-bold text-blue-200/70 uppercase tracking-wider px-3.5">
                        LAPORAN
                    </p>
                </div>
                @if ($can('reports.create'))
                    <a href="{{ Route::has('reports.create') ? route('reports.create') : '#' }}" data-menu="reports-create" class="{{ request()->routeIs('reports.create') ? $activeClass : $linkClass }}">Buat Laporan</a>
                @endif
                @if ($can('reports.view'))
                    <a href="{{ Route::has('reports.index') ? route('reports.index') : '#' }}" data-menu="reports" class="{{ request()->routeIs('reports.index', 'reports.show', 'reports.edit') ? $activeClass : $linkClass }}">Laporan</a>
                @endif
                @if ($can('report-verification.view'))
                    <a href="{{ Route::has('admin.verification.index') ? route('admin.verification.index') : '#' }}" class="{{ request()->routeIs('admin.verification.*') ? $activeClass : $linkClass }}">Verifikasi Laporan</a>
                @endif
                @if ($can('report-priorities.view'))
                    <a href="{{ Route::has('admin.priority.index') ? route('admin.priority.index') : '#' }}" class="{{ request()->routeIs('admin.priority.*') ? $activeClass : $linkClass }}">Prioritas Penanganan</a>
                @endif
                @if ($can('assignments.view'))
                    <a href="{{ Route::has('admin.assignment.create') ? route('admin.assignment.create') : '#' }}" class="{{ request()->routeIs('admin.assignment.*') ? $activeClass : $linkClass }}">Penugasan Teknisi</a>
                @endif
                @if ($can('schedules.view'))
                    <a href="{{ Route::has('schedules.index') ? route('schedules.index') : '#' }}" class="{{ request()->routeIs('schedules.*') ? $activeClass : $linkClass }}">Jadwal Perbaikan</a>
                @endif
                @if ($can('progress.view'))
                    <a href="{{ Route::has('progress.index') ? route('progress.index') : '#' }}" class="{{ request()->routeIs('progress.*') ? $activeClass : $linkClass }}">Progres Perbaikan</a>
                @endif
                @if ($can('repair-documents.view'))
                    <a href="{{ Route::has('documents.index') ? route('documents.index') : '#' }}" class="{{ request()->routeIs('documents.*') ? $activeClass : $linkClass }}">Dokumentasi Perbaikan</a>
                @endif
            @endif

            @if ($showMonitoring)
                <!-- SECTION: PEMANTAUAN -->
                <div class="pt-5 pb-1">
                    <p class="text-[10px] font-bold text-blue-200/70 uppercase tracking-wider px-3.5">
                        PEMANTAUAN
                    </p>
                </div>
                @if ($can('report-statuses.view'))
                    <a href="{{ Route::has('reports.status') ? route('reports.status') : '#' }}" class="{{ request()->routeIs('reports.status') ? $activeClass : $linkClass }}">Status Laporan</a>
                @endif
                @if ($can('report-histories.view') && ! $sidebarUser?->hasRole('Pelapor'))
                    <a href="{{ Route::has('histories.index') ? route('histories.index') : '#' }}" class="{{ request()->routeIs('histories.*') ? $activeClass : $linkClass }}">Riwayat Penanganan</a>
                @endif
            @endif

            @if ($showSettings)
                <!-- SECTION: PENGATURAN -->
                <div class="pt-5 pb-1">
                    <p class="text-[10px] font-bold text-blue-200/70 uppercase tracking-wider px-3.5">
                        PENGATURAN
                    </p>
                </div>
                @if ($can('users.view'))
                    <a href="{{ route('users.index') }}" data-menu="users" class="{{ $activeNav === 'users' ? $activeClass : $linkClass }}">
                        Pengguna
                    </a>
                @endif
                @if ($sidebarUser?->isAdmin())
                    <a href="{{ route('access.index') }}" data-menu="access" class="{{ $activeNav === 'access' ? $activeClass : $linkClass }}">
                        Hak Akses
                    </a>
                @endif
            @endif

            <!-- Logout Button Form -->
            <form action="{{ route('logout') }}" method="POST" class="pt-1">
                @csrf
                <button type="submit" class="w-full text-left flex items-center px-3.5 py-1.5 rounded-lg text-blue-200 hover:bg-red-600/80 hover:text-white text-sm transition-colors">
                    Logout
                </button>
            </form>
        </nav>
    </div>
</aside>
