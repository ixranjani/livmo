@php
$isSuperAdmin = auth()->user()->hasRole('superadmin');
//echo "asasasa".$isSuperAdmin;
// dd(auth()->user()->roles->pluck('name'));


@endphp
<aside class="app-sidebar sticky" id="sidebar">

    <!-- Start::main-sidebar-header -->
    <div class="main-sidebar-header">
        @include('layouts.core.logo')
    </div>
    <!-- End::main-sidebar-header -->

    <!-- Start::main-sidebar -->
    <div class="main-sidebar" id="sidebar-scroll">

        <!-- Start::nav -->
        <nav class="main-menu-container nav nav-pills flex-column sub-open">
            <div class="slide-left" id="slide-left">
                <svg xmlns="http://www.w3.org/2000/svg" fill="#7b8191" width="24" height="24" viewBox="0 0 24 24">
                    <path d="M13.293 6.293 7.586 12l5.707 5.707 1.414-1.414L10.414 12l4.293-4.293z"></path>
                </svg>
            </div>
            <ul class="main-menu">
                <!-- Start::slide__category -->
                <li class="slide__category"><span class="category-name">Menus</span></li>
                <!-- End::slide__category -->

                <!-- Start::slide -->
                <li class="slide {{ request()->routeIs('home') ? 'active' : '' }}">
                    <a href="{{ route('home') }}" class="side-menu__item  {{ request()->routeIs('home') ? 'active' : '' }}">
                        <i class="side-menu__icon fa-solid fa-house-flag "></i>
                        <span class="side-menu__label">Dashboard</span>

                    </a>
                </li>
                <!-- End::slide -->
                <!-- Start::slide -->
                <li class="slide has-sub {{ request()->is('provider*') ? 'active open' : '' }}">
                    <a href="javascript:void(0);" class="side-menu__item {{ request()->is('provider*') ? 'active' : '' }}">
                        <i class="side-menu__icon fa-solid fa-car"></i>
                        <span class="side-menu__label ">Providers</span>
                        <i class="fe fe-chevron-right side-menu__angle"></i>
                    </a>
                    <ul class="slide-menu child1">
                        <li class="slide">
                            <a href="{{ route('provider_master') }}" class="side-menu__item {{ request()->routeIs('provider_master') ? 'active' : '' }}">Master</a>
                        </li>
                        
                        <li class="slide">
                            <a href="{{ route('provider_create') }}" class="side-menu__item {{ request()->routeIs('provider_create') ? 'active' : '' }}">Add</a>
                        </li>
                       
                        <li class="slide">
                            <a href="{{ route('provider_verification') }}" class="side-menu__item {{ request()->routeIs('provider_verification') ? 'active' : '' }}">Under Verification</a>
                        </li>
                    </ul>
                </li>
               
                <!-- End::slide -->

                <!-- Start::slide -->
                <li class="slide has-sub {{ request()->is('visibility*') ? 'active open' : '' }}">
                    <a href="javascript:void(0);" class="side-menu__item {{ request()->is('visibility*') ? 'active' : '' }}">
                        <i class="side-menu__icon fa-solid fa-car"></i>
                        <span class="side-menu__label ">Admin Visibility</span>
                        <i class="fe fe-chevron-right side-menu__angle"></i>
                    </a>
                    <ul class="slide-menu child1">
                        <li class="slide">
                            <a href="{{ route('visibility_master') }}" class="side-menu__item {{ request()->routeIs('visibility_master') ? 'active' : '' }}">Master</a>
                        </li>
                        
                        <li class="slide">
                            <a href="{{ route('visibility_add') }}" class="side-menu__item {{ request()->routeIs('visibility_add') ? 'active' : '' }}">Add</a>
                        </li>
                       
                       
                    </ul>
                </li>
                <!-- End::slide --> 
                <li class="slide has-sub {{ request()->is('report*') ? 'active open' : '' }}">
                    <a href="javascript:void(0);" class="side-menu__item {{ request()->is('report*') ? 'active' : '' }}">
                        <i class="side-menu__icon fa-solid fa-chart-line"></i>
                        <span class="side-menu__label ">Report</span>
                        <i class="fe fe-chevron-right side-menu__angle"></i>
                    </a>
                    <ul class="slide-menu child1">
                        <li class="slide">
                            <a href="" class="side-menu__item">Appointment Reports</a>
                        </li>
                         <li class="slide">
                            <a href="" class="side-menu__item">Provider Performance</a>
                        </li>
                         <li class="slide">
                            <a href="" class="side-menu__item">Clinic Reports</a>
                        </li>
                     
                    </ul>
                </li>
                <!-- Start::slide -->
                <li class="slide has-sub {{ request()->is('settings*') ? 'active open' : '' }}">
                    <a href="javascript:void(0);" class="side-menu__item {{ request()->is('settings*') ? 'active' : '' }}">
                        <i class="side-menu__icon fa-solid fa-gears"></i>
                        <span class="side-menu__label ">Settings</span>
                        <i class="fe fe-chevron-right side-menu__angle"></i>
                    </a>
                    <ul class="slide-menu child1">
                        <li class="slide">
                            <a href="{{ route('services_master') }}" class="side-menu__item {{ request()->routeIs('services_master') ? 'active' : '' }}">Services</a>
                        </li>
                       
                    </ul>
                </li>
                <!-- End::slide -->
            </ul>
            <div class="slide-right" id="slide-right"><svg xmlns="http://www.w3.org/2000/svg" fill="#7b8191" width="24" height="24" viewBox="0 0 24 24">
                    <path d="M10.707 17.707 16.414 12l-5.707-5.707-1.414 1.414L13.586 12l-4.293 4.293z"></path>
                </svg></div>
        </nav>
        <!-- End::nav -->

    </div>
    <!-- End::main-sidebar -->

</aside>