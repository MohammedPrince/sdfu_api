@php
    /*
    |--------------------------------------------------------------------------
    | Bottom navigation (phones only — hidden above 700px by admin-modern.css)
    |--------------------------------------------------------------------------
    | Shows the most used sections the administrator can access, plus a
    | "Menu" button that opens the full sidebar drawer.
    */
    $canBottom = fn(string $menu) => \App\Helpers\Helper::canAccessAdminMenu($menu);

    $timetableRoute = $canBottom('create_timetable')
        ? 'admin.timetable.display'
        : ($canBottom('pull_timetable') ? 'admin.timetable' : null);

    $bottomItems = array_filter([
        $canBottom('dashboard') ? [
            'route' => 'admin.dashboard',
            'label' => 'Home',
            'active' => request()->is('admin/dashboard'),
            'icon' => '<path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z"/><path d="M9 21v-8h6v8"/>',
        ] : null,
        $canBottom('notifications') ? [
            'route' => 'admin.notifications',
            'label' => 'Notify',
            'active' => request()->is('admin/notifications*'),
            'icon' => '<path d="M18 9A6 6 0 0 0 6 9c0 7-2.5 7-2.5 9h17C20.5 16 18 16 18 9Z"/><path d="M10 21h4"/>',
        ] : null,
        $canBottom('students') ? [
            'route' => 'admin.students',
            'label' => 'Students',
            'active' => request()->is('admin/students*'),
            'icon' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
        ] : null,
        $timetableRoute ? [
            'route' => $timetableRoute,
            'label' => 'Timetable',
            'active' => request()->is('admin/timetable*'),
            'icon' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        ] : null,
    ]);
@endphp

<nav class="admin-bottom-nav" aria-label="Quick navigation">

    @foreach ($bottomItems as $item)
        <a href="{{ route($item['route']) }}" class="{{ $item['active'] ? 'active' : '' }}"
            @if ($item['active']) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                stroke-linejoin="round" aria-hidden="true">{!! $item['icon'] !!}</svg>
            {{ $item['label'] }}
        </a>
    @endforeach

    <a href="#adminSidebar" data-sidebar-toggle-link>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
            aria-hidden="true">
            <path d="M4 7h16M4 12h16M4 17h16" />
        </svg>
        Menu
    </a>

</nav>
