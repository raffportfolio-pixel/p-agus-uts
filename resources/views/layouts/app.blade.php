<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SIPAK Cloud') - Peminjaman Alat Kampus</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/sipak.css') }}?v=3">
</head>
<body>
    <a href="#main-content" class="skip-link">Langsung ke isi utama</a>

    <header class="topbar">
        <div class="topbar-inner">
            <a href="{{ route('home') }}" class="brand">
                <span class="brand-mark" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                        <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                        <line x1="12" y1="22.08" x2="12" y2="12"></line>
                    </svg>
                </span>
                <span class="brand-copy">
                    <span class="brand-text">SIPAK Cloud</span>
                    <span class="brand-sub">Loket Alat Kampus</span>
                </span>
            </a>

            @auth
                <button type="button" id="mobile-menu-toggle" class="mobile-menu-btn" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="nav-collapse">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                    </svg>
                    <span>Menu</span>
                </button>

                <div id="nav-collapse" class="nav-collapse">
                    <nav class="nav-links" aria-label="Navigasi Utama">
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                                Beranda
                            </a>
                            <a href="{{ route('admin.loans.index') }}" class="nav-link {{ request()->routeIs('admin.loans.*') || request()->routeIs('admin.returns.*') ? 'active' : '' }}">
                                Peminjaman
                            </a>
                            <a href="{{ route('admin.equipment.index') }}" class="nav-link {{ request()->routeIs('admin.equipment.*') || request()->routeIs('admin.categories.*') || request()->routeIs('catalog.*') ? 'active' : '' }}">
                                Inventaris Alat
                            </a>
                            <a href="{{ route('admin.reports.index') }}" class="nav-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}" @if(request()->routeIs('admin.reports.*')) aria-current="page" @endif>
                                Laporan
                            </a>
                        @else
                            <a href="{{ route('student.dashboard') }}" class="nav-link {{ request()->routeIs('student.dashboard') ? 'active' : '' }}" @if(request()->routeIs('student.dashboard')) aria-current="page" @endif>
                                Beranda
                            </a>
                            <a href="{{ route('catalog.index') }}" class="nav-link {{ request()->routeIs('catalog.*') ? 'active' : '' }}">
                                Cari Alat
                            </a>
                            <a href="{{ route('student.loans.index') }}" class="nav-link {{ request()->routeIs('student.loans.index') || request()->routeIs('student.loans.show') || request()->routeIs('student.loans.history') ? 'active' : '' }}">
                                Pinjaman Saya
                            </a>
                        @endif
                    </nav>

                    <div class="user-menu">
                        @if(auth()->user()->isMahasiswa() && ! request()->routeIs('student.loans.create'))
                            <a href="{{ route('student.loans.create') }}" class="btn btn-sm btn-primary">+ Pinjam Alat</a>
                        @endif
                        <a href="{{ route('profile.edit') }}" class="user-profile-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                            <span class="user-name">{{ Str::limit(auth()->user()->name, 18) }}</span>
                            <span class="user-role-label">{{ auth()->user()->isAdmin() ? 'Admin' : 'Mahasiswa' }}</span>
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="logout-form">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-secondary">
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            @else
                <div class="user-menu">
                    <a href="{{ route('login') }}" class="btn btn-sm {{ request()->routeIs('login') ? 'btn-primary' : 'btn-secondary' }}">Masuk</a>
                    <a href="{{ route('register') }}" class="btn btn-sm {{ request()->routeIs('register') ? 'btn-primary' : 'btn-secondary' }}">Daftar Mahasiswa</a>
                </div>
            @endauth
        </div>
    </header>

    <main id="main-content" class="main-container">
        @if(session('success'))
            <div class="alert alert-success" role="status">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" style="flex-shrink: 0; margin-top: 2px;"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                <div>{{ session('success') }}</div>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger" role="alert">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" style="flex-shrink: 0; margin-top: 2px;"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                <div>{{ session('error') }}</div>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" style="flex-shrink: 0; margin-top: 2px;"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                <div>
                    <strong>Mohon periksa kembali isian berikut:</strong>
                    <ul style="margin: 0.35rem 0 0; padding-left: 1.2rem;">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="app-footer">
        <div class="app-footer-inner">
            <div>
                <strong>SIPAK Cloud</strong>: Layanan Peminjaman Alat Laboratorium Kampus
            </div>
            <div>
                UPT Laboratorium &amp; Sarana Akademik &copy; {{ date('Y') }}
            </div>
        </div>
    </footer>

    <script src="{{ asset('js/sipak.js') }}?v=3" defer></script>
    @stack('scripts')
</body>
</html>
