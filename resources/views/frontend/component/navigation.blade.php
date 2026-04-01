<style>
    .navigation .dropdown-menu li:hover a{
        background: blue !important;
        color:#fff;
    }
</style>

<div class="navigation">
    <ul class="uk-list uk-clearfix uk-navbar-nav main-menu">
        {!! $menu['main-menu'] ?? '' !!}
    </ul>
</div>