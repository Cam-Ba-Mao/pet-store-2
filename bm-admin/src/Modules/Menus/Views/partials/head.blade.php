@php $tab = $tab ?? 'edit'; @endphp
<div class="bm-admin-title">
    <h1>Menu</h1>
</div>
<nav class="nav-tab-wrapper" aria-label="Menu phụ">
    <a class="nav-tab {{ $tab === 'edit' ? 'nav-tab-active' : '' }}" href="{{ admin_url('menus', '', ['lang' => $lang]) }}">Sửa menu</a>
    @if($menus && $locations)
        <a class="nav-tab {{ $tab === 'locations' ? 'nav-tab-active' : '' }}" href="{{ admin_url('menus', '', ['tab' => 'locations', 'lang' => $lang]) }}">Quản lý vị trí</a>
    @endif
</nav>
