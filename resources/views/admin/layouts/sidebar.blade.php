        <aside class="app-sidebar sticky" id="sidebar">

            <!-- Start::main-sidebar-header -->
            <div class="main-sidebar-header">
                <a href="{{ route('dashboard') }}" class="header-logo">
                    <img src="../assets/images/brand-logos/desktop-logo.png" alt="logo" class="desktop-logo">
                    <img src="../assets/images/brand-logos/toggle-dark.png" alt="logo" class="toggle-dark">
                    <img src="/assets/images/brand-logos/desktop-dark.png" alt="logo" class="desktop-dark">
                    <img src="../assets/images/brand-logos/toggle-logo.png" alt="logo" class="toggle-logo">
                    <img src="../assets/images/brand-logos/toggle-white.png" alt="logo" class="toggle-white">
                    <img src="../assets/images/brand-logos/desktop-white.png" alt="logo" class="desktop-white">
                </a>
            </div>
            <!-- End::main-sidebar-header -->
            <!-- Start::main-sidebar -->
            <div class="main-sidebar" id="sidebar-scroll">

                <!-- Start::nav -->
                <nav class="main-menu-container nav nav-pills flex-column sub-open">
                    <div class="slide-left" id="slide-left">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="#7b8191" width="24" height="24" viewBox="0 0 24 24"> <path d="M13.293 6.293 7.586 12l5.707 5.707 1.414-1.414L10.414 12l4.293-4.293z"></path> </svg>
                    </div>
                    <ul class="main-menu">
                        <!-- Start::slide__category -->
                        <li class="slide__category"><span class="category-name">Keats' Library Collection</span></li>
                        <!-- End::slide__category -->
                        <!-- Start::slide -->
                                                <li class="slide">
                            <a href="{{route ('dashboard')}}" class="side-menu__item">
                              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <rect x="3" y="3" width="7" height="9" rx="1" ry="1"/>
    <rect x="14" y="3" width="7" height="5" rx="1" ry="1"/>
    <rect x="3" y="15" width="7" height="6" rx="1" ry="1"/>
    <rect x="14" y="11" width="7" height="10" rx="1" ry="1"/>
</svg>
                                <span class="side-menu__label">Dashboard</span>
                            </a>
                        </li>
                        </li>
                        <!-- End::slide --> 
                        <!-- Start::slide -->
                        <li class="slide">
                            
                        </li>
                        <!--Books-->
                         <li class="slide">
                            <a href="{{route ('book.index')}}" class="side-menu__item">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
            <path d="M6.5 2H20v20c-1.5-1.5-3-2-5-2-1 0-2 0.5-3 1-1-0.5-2-1-3-1-2 0-3.5 0.5-5 2H6.5c-2.5 0-2.5-1.5-2.5-2.5z" />
            <path d="M12 2v10" />
        </svg>
                                <span class="side-menu__label">Books</span>
                            </a>
                        </li>

                        <!-- Categories -->
                        <li class="slide">
                            <a href="{{route ('category.index')}}" class="side-menu__item">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M12.5 22H6c-2.21 0-4-1.79-4-4V6c0-2.21 1.79-4 4-4h12c2.21 0 4 1.79 4 4v6.5" />
    <circle cx="10" cy="10" r="2" />
    <path d="M19 16l3 6 3-6" />
</svg>
                                <span class="side-menu__label">Categories</span>
                            </a>
                        </li>

                        <!-- Students -->
                         <li class="slide">
                            <a href="{{route ('student.index')}}" class="side-menu__item">
<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M12 21V12M12 3L2 8l10 5 10-5L12 3z" />
    <path d="M12 19.5c5.523 0 10-1.22 10-2.75V15" />
    <path d="M2 15v1.75c0 1.53 4.477 2.75 10 2.75" />
    <path d="M22 17.5v-1.75c0-1.53-4.477-2.75-10-2.75S2 13.97 2 15v1.75" />
</svg>
                                <span class="side-menu__label">Students</span>
                            </a>
                        </li>
                        <!-- Transactions -->
                         <li class="slide">
                            <a href="{{route ('transaction.index')}}" class="side-menu__item">
                              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M1 4v6h6" />
    <path d="M3 10a9 9 0 0 0 16 5.16l-2-2" />
    <path d="M23 20v-6h-6" />
    <path d="M21 14a9 9 0 0 0-16-5.16l2 2" />
</svg>
                                  </svg>
                                <span class="side-menu__label">Transactions</span>
                            </a>
                        </li>

 <li class="slide has-sub">
                            <a class="side-menu__item">
                                <i class="ri-arrow-down-s-line side-menu__angle"></i>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
    <circle cx="9" cy="7" r="4" />
    <path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
</svg>
                                <span class="side-menu__label">Users</span>
                            </a>
                            <ul class="slide-menu child1">
                                <li class="slide">
                                    <a href="{{ route('user.index') }}" class="side-menu__item">Students</a>
                                 </li>
                                     <li class="slide">
                                    <a href="index.html" class="side-menu__item">Admin</a>
                                 </li>  
                             </ul>
                        </li>
                    </ul>
                    <div class="slide-right" id="slide-right"><svg xmlns="http://www.w3.org/2000/svg" fill="#7b8191" width="24" height="24" viewBox="0 0 24 24"> <path d="M10.707 17.707 16.414 12l-5.707-5.707-1.414 1.414L13.586 12l-4.293 4.293z"></path> </svg></div>
                </nav>
                <!-- End::nav -->

            </div>
            <!-- End::main-sidebar -->

        </aside> 