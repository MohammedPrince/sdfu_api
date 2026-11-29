<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>
        @yield('title', 'Admin Dashboard') | Future University
    </title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

    <!-- DataTables + Responsive (used by every admin table) -->
    <link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/3.0.3/css/responsive.dataTables.min.css">

    {{-- ?v= changes whenever the file changes, so browsers/CDN never serve a stale copy --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap">

    <link rel="stylesheet"
        href="{{ asset('css/admin-desk.css') }}?v={{ filemtime(public_path('css/admin-desk.css')) }}">

    {{-- Modern theme: re-skins admin-desk.css, must load after it --}}
    <link rel="stylesheet"
        href="{{ asset('css/admin-modern.css') }}?v={{ filemtime(public_path('css/admin-modern.css')) }}">

    @stack('styles')

</head>


<body class="admin-page">

    <div class="admin-layout">

        {{-- Navigation --}}
        @include('admin.layouts.navigation')


        <main class="admin-main">

            {{-- Header --}}
            <header class="admin-header">

                <div class="admin-header-title">

                    <button type="button" class="admin-menu-toggle" data-sidebar-toggle aria-label="Open menu"
                        aria-controls="adminSidebar" aria-expanded="false">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" aria-hidden="true">
                            <path d="M4 7h16M4 12h16M4 17h10" />
                        </svg>
                    </button>

                    <div>

                        <h1>
                            @yield('page-title', 'Dashboard')
                        </h1>

                        <p>
                            @yield('page-description', 'Future University Administration Desk')
                        </p>

                    </div>

                </div>


                <div class="admin-header-right">

                    @if (\App\Helpers\Helper::canAccessAdminMenu('students'))
                        <form method="GET" action="{{ route('admin.students') }}" class="admin-header-search"
                            role="search">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="7" />
                                <path d="m20 20-3.5-3.5" />
                            </svg>
                            <input type="search" name="search" placeholder="Search students by index..."
                                aria-label="Search students by index or name" value="{{ request('search') }}">
                        </form>
                    @endif

                    <div class="admin-header-date">
                        {{ now()->format('d M Y') }}
                    </div>

                    {{-- Notifications bell --}}
                    @if ($topbarCanSeeNotifications ?? false)
                        @php
                            $latestSendAt = optional($topbarSends->first())->sent_at;
                        @endphp

                        <div class="topbar-menu" data-topbar-menu>

                            <button type="button" class="topbar-icon-button" data-topbar-trigger
                                aria-haspopup="true" aria-expanded="false" aria-controls="topbarNotifications"
                                aria-label="Recent notifications"
                                data-latest="{{ $latestSendAt ? $latestSendAt->timestamp : 0 }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M18 9A6 6 0 0 0 6 9c0 7-2.5 7-2.5 9h17C20.5 16 18 16 18 9Z" />
                                    <path d="M10 21h4" />
                                </svg>
                                <span class="topbar-badge" data-topbar-badge hidden></span>
                            </button>

                            <div class="topbar-dropdown topbar-notifications" id="topbarNotifications" hidden>

                                <div class="topbar-dropdown-header">
                                    <strong>Notifications</strong>
                                    <span>Last 30 days</span>
                                </div>

                                @if ($topbarCampaigns->isNotEmpty())
                                    <div class="topbar-section-label">Running campaigns</div>

                                    @foreach ($topbarCampaigns as $campaign)
                                        @php $nextSend = $campaign->nextSendAt(); @endphp

                                        <a href="{{ route('admin.notifications') }}" class="topbar-item"
                                            data-open-tab="campaigns">
                                            <span class="topbar-item-icon is-gold" aria-hidden="true">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                    stroke-width="1.8" stroke-linecap="round">
                                                    <circle cx="12" cy="12" r="9" />
                                                    <path d="M12 7v5l3 2" />
                                                </svg>
                                            </span>
                                            <span class="topbar-item-body">
                                                <strong>{{ $campaign->name }}</strong>
                                                <span>
                                                    {{ $campaign->sent_count }} / {{ $campaign->total_sends }} sent
                                                    @if ($nextSend)
                                                        · next {{ $nextSend->diffForHumans() }}
                                                    @endif
                                                </span>
                                            </span>
                                        </a>
                                    @endforeach
                                @endif

                                <div class="topbar-section-label">Recent sends</div>

                                @forelse ($topbarSends as $send)
                                    <a href="{{ route('admin.notifications') }}" class="topbar-item"
                                        data-sent="{{ $send->sent_at->timestamp }}">
                                        <span class="topbar-item-icon" aria-hidden="true">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="m22 2-7 20-4-9-9-4z" />
                                                <path d="M22 2 11 13" />
                                            </svg>
                                        </span>
                                        <span class="topbar-item-body">
                                            <strong>{{ \Illuminate\Support\Str::limit($send->title, 48) }}</strong>
                                            <span>
                                                {{ number_format($send->recipients) }}
                                                {{ $send->recipients === 1 ? 'student' : 'students' }}
                                                · {{ number_format($send->read_count) }} read
                                                · {{ $send->sent_at->diffForHumans() }}
                                            </span>
                                        </span>
                                    </a>
                                @empty
                                    <p class="topbar-empty">No notifications sent in the last 30 days.</p>
                                @endforelse

                                <a href="{{ route('admin.notifications') }}" class="topbar-dropdown-footer">
                                    Open Push Notifications
                                </a>

                            </div>

                        </div>
                    @endif

                    {{-- Signed-in admin --}}
                    <div class="topbar-menu" data-topbar-menu>

                        <button type="button" class="topbar-user" data-topbar-trigger aria-haspopup="true"
                            aria-expanded="false" aria-controls="topbarUserMenu">
                            <span class="admin-header-avatar" aria-hidden="true">
                                {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
                            </span>
                            <span class="topbar-user-text">
                                <strong>{{ auth()->user()->name ?? 'Administrator' }}</strong>
                                <span>Administrator</span>
                            </span>
                            <svg class="topbar-user-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" aria-hidden="true">
                                <path d="m6 9 6 6 6-6" />
                            </svg>
                        </button>

                        <div class="topbar-dropdown topbar-user-menu" id="topbarUserMenu" hidden>

                            <div class="topbar-dropdown-header">
                                <strong>{{ auth()->user()->name ?? 'Administrator' }}</strong>
                                <span>{{ auth()->user()->username ?? '' }}</span>
                            </div>

                            <form method="POST" action="{{ url('/admin/logout') }}">
                                @csrf
                                <button type="submit" class="topbar-item topbar-item-button">
                                    <span class="topbar-item-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M10 17l5-5-5-5M15 12H3M21 3v18" />
                                        </svg>
                                    </span>
                                    <span class="topbar-item-body"><strong>Sign out</strong></span>
                                </button>
                            </form>

                        </div>

                    </div>

                </div>

            </header>


            {{-- Page Content --}}
            <section class="admin-content">

                @yield('content')

            </section>


            {{-- Footer --}}
            <footer class="admin-footer">

                <span>Student Desk Panel</span>

                <span>•</span>

                <span>
                    © {{ date('Y') }}
                    <a href="https://fu.edu.sd" target="_blank" rel="noopener"
                        style="text-decoration: none;color:#651522">
                        Future University
                    </a>
                </span>

                <span>•</span>

                <span>
                    <a href="https://fu.edu.sd/CESD" target="_blank" rel="noopener"
                        style="text-decoration: none; color:#651522">
                        CESD
                    </a>
                </span>

            </footer>

        </main>

    </div>

    {{-- Phones: dims the page while the sidebar drawer is open --}}
    <div class="admin-sidebar-backdrop" data-sidebar-close></div>

    @include('admin.layouts.bottom-nav')

    <script>
        // Sidebar drawer (tablet / phone)
        (function () {
            const body = document.body;
            const toggle = document.querySelector('[data-sidebar-toggle]');

            function setOpen(open) {
                body.classList.toggle('sidebar-open', open);
                if (toggle) {
                    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                }
            }

            if (toggle) {
                toggle.addEventListener('click', function () {
                    setOpen(!body.classList.contains('sidebar-open'));
                });
            }

            document.querySelectorAll('[data-sidebar-toggle-link]').forEach(function (link) {
                link.addEventListener('click', function (event) {
                    event.preventDefault();
                    setOpen(true);
                });
            });

            document.querySelectorAll('[data-sidebar-close]').forEach(function (element) {
                element.addEventListener('click', function () {
                    setOpen(false);
                });
            });

            // Top bar dropdowns (notifications bell, user menu)
            const menus = Array.from(document.querySelectorAll('[data-topbar-menu]'));
            const seenKey = 'admin.topbar.notificationsSeen';

            function closeMenus(except) {
                menus.forEach(function (menu) {
                    if (menu === except) {
                        return;
                    }
                    const trigger = menu.querySelector('[data-topbar-trigger]');
                    const panel = menu.querySelector('.topbar-dropdown');
                    if (panel && !panel.hidden) {
                        panel.hidden = true;
                        trigger.setAttribute('aria-expanded', 'false');
                    }
                });
            }

            function readSeen() {
                try {
                    return parseInt(localStorage.getItem(seenKey) || '0', 10) || 0;
                } catch (error) {
                    return 0;
                }
            }

            // Badge = sends newer than the last time this browser opened the bell
            const bell = document.querySelector('[data-latest]');
            const badge = document.querySelector('[data-topbar-badge]');

            if (bell && badge) {
                const seen = readSeen();
                const fresh = Array.from(document.querySelectorAll('[data-sent]'))
                    .filter(item => parseInt(item.dataset.sent, 10) > seen).length;

                if (fresh > 0 && seen > 0) {
                    badge.textContent = fresh > 9 ? '9+' : String(fresh);
                    badge.hidden = false;
                }

                if (seen === 0) {
                    // First visit: start counting from now instead of flagging old sends
                    try {
                        localStorage.setItem(seenKey, bell.dataset.latest);
                    } catch (error) {}
                }
            }

            menus.forEach(function (menu) {
                const trigger = menu.querySelector('[data-topbar-trigger]');
                const panel = menu.querySelector('.topbar-dropdown');

                trigger.addEventListener('click', function (event) {
                    event.stopPropagation();
                    const open = panel.hidden;
                    closeMenus(menu);
                    panel.hidden = !open;
                    trigger.setAttribute('aria-expanded', open ? 'true' : 'false');

                    if (open && trigger.dataset.latest && badge) {
                        badge.hidden = true;
                        try {
                            localStorage.setItem(seenKey, trigger.dataset.latest);
                        } catch (error) {}
                    }
                });

                panel.addEventListener('click', function (event) {
                    event.stopPropagation();
                });
            });

            // Campaign items open the Scheduled campaigns tab
            document.querySelectorAll('[data-open-tab]').forEach(function (link) {
                link.addEventListener('click', function () {
                    try {
                        sessionStorage.setItem('admin.notifications.tab', link.dataset.openTab);
                    } catch (error) {}
                });
            });

            document.addEventListener('click', function () {
                closeMenus(null);
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    const openMenu = menus.find(menu => !menu.querySelector('.topbar-dropdown').hidden);
                    if (openMenu) {
                        closeMenus(null);
                        openMenu.querySelector('[data-topbar-trigger]').focus();
                        return;
                    }
                }

                if (event.key === 'Escape' && body.classList.contains('sidebar-open')) {
                    setOpen(false);
                    if (toggle) {
                        toggle.focus();
                    }
                }
            });
        })();
    </script>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/3.0.3/js/dataTables.responsive.min.js"></script>
    <script src="{{ asset('js/admin/admin-datatables.js') }}?v={{ filemtime(public_path('js/admin/admin-datatables.js')) }}"></script>

    @stack('scripts')

</body>

</html>
