<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Title
    |--------------------------------------------------------------------------
    |
    | Here you can change the default title of your admin panel.
    |
    | For detailed instructions you can look the title section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'title' => 'SarielERP',
    'title_prefix' => '',
    'title_postfix' => '',

    /*
    |--------------------------------------------------------------------------
    | Favicon
    |--------------------------------------------------------------------------
    |
    | Here you can activate the favicon.
    |
    | For detailed instructions you can look the favicon section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'use_ico_only' => true,
    'use_full_favicon' => false,

    /*
    |--------------------------------------------------------------------------
    | Google Fonts
    |--------------------------------------------------------------------------
    |
    | Here you can allow or not the use of external google fonts. Disabling the
    | google fonts may be useful if your admin panel internet access is
    | restricted somehow.
    |
    | For detailed instructions you can look the google fonts section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'google_fonts' => [
        'allowed' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Admin Panel Logo
    |--------------------------------------------------------------------------
    |
    | Here you can change the logo of your admin panel.
    |
    | For detailed instructions you can look the logo section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'logo' => '<b>Sariel</b>ERP',
    'logo_img' => 'images/logo.jpg',
    'logo_img_class' => 'brand-image elevation-0',
    'logo_img_xl' => null,
    'logo_img_xl_class' => 'brand-image-xs',
    'logo_img_alt' => 'SarielERP Logo',

    /*
    |--------------------------------------------------------------------------
    | Authentication Logo
    |--------------------------------------------------------------------------
    |
    | Here you can setup an alternative logo to use on your login and register
    | screens. When disabled, the admin panel logo will be used instead.
    |
    | For detailed instructions you can look the auth logo section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'auth_logo' => [
        'enabled' => true,
        'img' => [
            'path' => 'images/logo.jpg',
            'alt' => 'SarielERP Logo',
            'class' => 'sariel-auth-logo',
            'width' => 260,
            'height' => null,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Preloader Animation
    |--------------------------------------------------------------------------
    |
    | Here you can change the preloader animation configuration. Currently, two
    | modes are supported: 'fullscreen' for a fullscreen preloader animation
    | and 'cwrapper' to attach the preloader animation into the content-wrapper
    | element and avoid overlapping it with the sidebars and the top navbar.
    |
    | For detailed instructions you can look the preloader section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'preloader' => [
        'enabled' => true,
        'mode' => 'fullscreen',
        'img' => [
            'path' => 'images/logo.jpg',
            'alt' => 'SarielERP Preloader Image',
            'effect' => 'animation__shake',
            'width' => 60,
            'height' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Menu
    |--------------------------------------------------------------------------
    |
    | Here you can activate and change the user menu.
    |
    | For detailed instructions you can look the user menu section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'usermenu_enabled' => true,
    'usermenu_header' => false,
    'usermenu_header_class' => 'bg-primary',
    'usermenu_image' => false,
    'usermenu_desc' => false,
    'usermenu_profile_url' => false,

    /*
    |--------------------------------------------------------------------------
    | Layout
    |--------------------------------------------------------------------------
    |
    | Here we change the layout of your admin panel.
    |
    | For detailed instructions you can look the layout section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'layout_topnav' => null,
    'layout_boxed' => null,
    'layout_fixed_sidebar' => null,
    'layout_fixed_navbar' => null,
    'layout_fixed_footer' => null,
    'layout_dark_mode' => null,

    /*
    |--------------------------------------------------------------------------
    | Authentication Views Classes
    |--------------------------------------------------------------------------
    |
    | Here you can change the look and behavior of the authentication views.
    |
    | For detailed instructions you can look the auth classes section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'classes_auth_card' => 'card-outline card-primary',
    'classes_auth_header' => '',
    'classes_auth_body' => '',
    'classes_auth_footer' => '',
    'classes_auth_icon' => '',
    'classes_auth_btn' => 'btn-flat btn-primary',

    /*
    |--------------------------------------------------------------------------
    | Admin Panel Classes
    |--------------------------------------------------------------------------
    |
    | Here you can change the look and behavior of the admin panel.
    |
    | For detailed instructions you can look the admin panel classes here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'classes_body' => '',
    'classes_brand' => '',
    'classes_brand_text' => '',
    'classes_content_wrapper' => '',
    'classes_content_header' => '',
    'classes_content' => '',
    'classes_sidebar' => 'sidebar-dark-primary elevation-4',
    'classes_sidebar_nav' => '',
    'classes_topnav' => 'navbar-white navbar-light',
    'classes_topnav_nav' => 'navbar-expand',
    'classes_topnav_container' => 'container',

    /*
    |--------------------------------------------------------------------------
    | Sidebar
    |--------------------------------------------------------------------------
    |
    | Here we can modify the sidebar of the admin panel.
    |
    | For detailed instructions you can look the sidebar section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'sidebar_mini' => 'lg',
    'sidebar_collapse' => false,
    'sidebar_collapse_auto_size' => false,
    'sidebar_collapse_remember' => false,
    'sidebar_collapse_remember_no_transition' => true,
    'sidebar_scrollbar_theme' => 'os-theme-light',
    'sidebar_scrollbar_auto_hide' => 'l',
    'sidebar_nav_accordion' => true,
    'sidebar_nav_animation_speed' => 300,

    /*
    |--------------------------------------------------------------------------
    | Control Sidebar (Right Sidebar)
    |--------------------------------------------------------------------------
    |
    | Here we can modify the right sidebar aka control sidebar of the admin panel.
    |
    | For detailed instructions you can look the right sidebar section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'right_sidebar' => false,
    'right_sidebar_icon' => 'fas fa-cogs',
    'right_sidebar_theme' => 'dark',
    'right_sidebar_slide' => true,
    'right_sidebar_push' => true,
    'right_sidebar_scrollbar_theme' => 'os-theme-light',
    'right_sidebar_scrollbar_auto_hide' => 'l',

    /*
    |--------------------------------------------------------------------------
    | URLs
    |--------------------------------------------------------------------------
    |
    | Here we can modify the url settings of the admin panel.
    |
    | For detailed instructions you can look the urls section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'use_route_url' => false,
    'dashboard_url' => 'dashboard',
    'logout_url' => 'logout',
    'login_url' => 'login',
    'register_url' => 'register',
    'password_reset_url' => 'password/reset',
    'password_email_url' => 'password/email',
    'profile_url' => false,
    'disable_darkmode_routes' => false,

    /*
    |--------------------------------------------------------------------------
    | Laravel Asset Bundling
    |--------------------------------------------------------------------------
    |
    | Here we can enable the Laravel Asset Bundling option for the admin panel.
    | Currently, the next modes are supported: 'mix', 'vite' and 'vite_js_only'.
    | When using 'vite_js_only', it's expected that your CSS is imported using
    | JavaScript. Typically, in your application's 'resources/js/app.js' file.
    | If you are not using any of these, leave it as 'false'.
    |
    | For detailed instructions you can look the asset bundling section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Other-Configuration
    |
    */

    'laravel_asset_bundling' => false,
    'laravel_css_path' => 'css/app.css',
    'laravel_js_path' => 'js/app.js',

    /*
    |--------------------------------------------------------------------------
    | Menu Items
    |--------------------------------------------------------------------------
    |
    | Here we can modify the sidebar/top navigation of the admin panel.
    |
    | For detailed instructions you can look here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Menu-Configuration
    |
    */

    'menu' => [
        // Navbar items:
        [
            'type' => 'navbar-search',
            'text' => 'search',
            'topnav_right' => true,
        ],
        [
            'type' => 'fullscreen-widget',
            'topnav_right' => true,
        ],
        [
            'text' => 'Context',
            'url' => '#',
            'icon' => 'fas fa-circle',
            'topnav_right' => true,
            'context_item' => true,
        ],

        // Sidebar items:
        [
            'type' => 'sidebar-menu-search',
            'text' => 'search',
        ],
        [
            'text' => 'Dashboard',
            'url' => 'dashboard',
            'icon' => 'fas fa-fw fa-tachometer-alt',
            'can' => 'dashboard.view',
        ],
        ['header' => 'Employee Portal', 'can' => 'employee.portal'],
        [
            'text' => 'Dashboard',
            'url' => 'self-service#employee-dashboard',
            'icon' => 'fas fa-fw fa-id-badge',
            'can' => 'employee.portal',
            'module' => 'hr_management',
        ],
        [
            'text' => 'Leave Management',
            'url' => 'self-service#leave-management',
            'icon' => 'fas fa-fw fa-calendar-check',
            'can' => 'employee.portal',
            'module' => 'leave_management',
        ],
        [
            'text' => 'Attendance',
            'url' => 'self-service#employee-attendance',
            'icon' => 'fas fa-fw fa-user-clock',
            'can' => 'employee.portal',
            'module' => 'timesheet_management',
        ],
        [
            'text' => 'Timesheets',
            'url' => 'self-service#self-service-timesheets',
            'icon' => 'fas fa-fw fa-clock',
            'can' => 'employee.portal',
            'module' => 'timesheet_management',
        ],
        [
            'text' => 'Payroll & Payslips',
            'url' => 'self-service#employee-payroll',
            'icon' => 'fas fa-fw fa-receipt',
            'can' => 'employee.portal',
            'module' => 'payroll',
        ],
        [
            'text' => 'Documents',
            'url' => 'self-service#employee-documents',
            'icon' => 'fas fa-fw fa-folder-open',
            'can' => 'employee.portal',
            'module' => 'hr_management',
        ],
        [
            'text' => 'Notifications',
            'url' => 'self-service#employee-notifications',
            'icon' => 'fas fa-fw fa-bell',
            'can' => 'employee.portal',
            'module' => 'hr_management',
        ],
        [
            'text' => 'Requests',
            'url' => 'self-service#my-advances',
            'icon' => 'fas fa-fw fa-hand-holding-usd',
            'can' => 'employee.portal',
            'module' => 'advance_retirement',
        ],
        [
            'text' => 'Workspace',
            'icon' => 'fas fa-fw fa-layer-group',
            'can' => 'users.manage',
            'module' => 'hr_management',
            'submenu' => [
                [
                    'text' => 'Subscription & Modules',
                    'url' => 'organization/subscription',
                    'icon' => 'fas fa-fw fa-puzzle-piece',
                    'can' => 'users.manage',
                ],
                [
                    'text' => 'Branding',
                    'url' => 'organization/branding',
                    'icon' => 'fas fa-fw fa-palette',
                    'can' => 'users.manage',
                ],
            ],
        ],
        ['header' => 'NGO Modules', 'can' => 'ngo.modules.view'],
        [
            'text' => 'HR Management',
            'icon' => 'fas fa-fw fa-users',
            'can' => 'hrm.manage',
            'module' => 'hr_management',
            'submenu' => [
                [
                    'text' => 'Employees',
                    'url' => 'hrm/employees',
                    'icon' => 'fas fa-fw fa-user-friends',
                    'can' => 'hrm.manage',
                    'module' => 'hr_management',
                ],
                [
                    'text' => 'Departments & Positions',
                    'url' => 'hrm/structure',
                    'icon' => 'fas fa-fw fa-sitemap',
                    'can' => 'hrm.manage',
                    'module' => 'hr_management',
                ],
                [
                    'text' => 'HR Configuration',
                    'url' => 'hrm/configuration',
                    'icon' => 'fas fa-fw fa-sliders-h',
                    'can' => 'hrm.manage',
                    'module' => 'hr_management',
                ],
                [
                    'text' => 'Organization Users',
                    'url' => 'admin/users',
                    'icon' => 'fas fa-fw fa-user-shield',
                    'can' => 'users.manage',
                    'module' => 'hr_management',
                ],
                [
                    'text' => 'Contracts',
                    'url' => 'hrm/contracts',
                    'icon' => 'fas fa-fw fa-file-contract',
                    'can' => 'hrm.manage',
                    'module' => 'hr_management',
                ],
                [
                    'text' => 'Employee Documents',
                    'url' => 'hrm/documents',
                    'icon' => 'fas fa-fw fa-folder-open',
                    'can' => 'hrm.manage',
                    'module' => 'hr_management',
                ],
            ],
        ],
        [
            'text' => 'Leave Management',
            'icon' => 'fas fa-fw fa-calendar-alt',
            'can' => 'hrm.leave.supervisor-approve',
            'module' => 'leave_management',
            'submenu' => [
                [
                    'text' => 'Leave Requests',
                    'url' => 'hrm/leave-requests',
                    'icon' => 'fas fa-fw fa-calendar-check',
                    'can' => 'hrm.leave.supervisor-approve',
                    'module' => 'leave_management',
                ],
                [
                    'text' => 'Leave Calendar',
                    'url' => 'hrm/leave-calendar',
                    'icon' => 'fas fa-fw fa-calendar-alt',
                    'can' => 'hrm.leave.supervisor-approve',
                    'module' => 'leave_management',
                ],
            ],
        ],
        [
            'text' => 'Timesheet Management',
            'icon' => 'fas fa-fw fa-clock',
            'can' => 'hrm.timesheets.manage',
            'module' => 'timesheet_management',
            'submenu' => [
                [
                    'text' => 'Timesheets',
                    'url' => 'hrm/timesheets',
                    'icon' => 'fas fa-fw fa-clock',
                    'can' => 'hrm.timesheets.manage',
                    'module' => 'timesheet_management',
                ],
                [
                    'text' => 'Attendance',
                    'url' => 'hrm/attendance',
                    'icon' => 'fas fa-fw fa-user-clock',
                    'can' => 'hrm.attendance.manage',
                    'module' => 'timesheet_management',
                ],
            ],
        ],
        [
            'text' => 'Payroll',
            'icon' => 'fas fa-fw fa-money-check-alt',
            'can' => 'payroll.view',
            'module' => 'payroll',
            'submenu' => [
                [
                    'text' => 'Salary Setup',
                    'url' => 'payroll/salary-setup',
                    'icon' => 'fas fa-fw fa-sliders-h',
                    'can' => 'payroll.manage',
                    'module' => 'payroll',
                ],
                [
                    'text' => 'Payroll Runs',
                    'url' => 'payroll/runs',
                    'icon' => 'fas fa-fw fa-cogs',
                    'can' => 'payroll.process',
                    'module' => 'payroll',
                ],
                [
                    'text' => 'Payslips',
                    'url' => 'payroll/payslips',
                    'icon' => 'fas fa-fw fa-receipt',
                    'can' => 'payroll.view',
                    'module' => 'payroll',
                ],
            ],
        ],
        [
            'text' => 'Project Management',
            'icon' => 'fas fa-fw fa-project-diagram',
            'can' => 'projects.view',
            'module' => 'project_management',
            'submenu' => [
                [
                    'text' => 'Dashboard',
                    'url' => 'projects?section=dashboard',
                    'icon' => 'fas fa-fw fa-chart-pie',
                    'can' => 'projects.view',
                    'module' => 'project_management',
                ],
                [
                    'text' => 'Projects',
                    'url' => 'projects?section=projects',
                    'icon' => 'fas fa-fw fa-project-diagram',
                    'can' => 'projects.view',
                    'module' => 'project_management',
                ],
                [
                    'text' => 'Donors',
                    'url' => 'projects?section=donors',
                    'icon' => 'fas fa-fw fa-handshake',
                    'can' => 'projects.view',
                    'module' => 'project_management',
                ],
                [
                    'text' => 'Budgets',
                    'url' => 'projects?section=budgets',
                    'icon' => 'fas fa-fw fa-wallet',
                    'can' => 'projects.view',
                    'module' => 'project_management',
                ],
                [
                    'text' => 'Work Plans',
                    'url' => 'projects?section=work-plans',
                    'icon' => 'fas fa-fw fa-calendar-alt',
                    'can' => 'projects.view',
                    'module' => 'project_management',
                ],
                [
                    'text' => 'Activities',
                    'url' => 'projects?section=activities',
                    'icon' => 'fas fa-fw fa-tasks',
                    'can' => 'projects.view',
                    'module' => 'project_management',
                ],
                [
                    'text' => 'Team Members',
                    'url' => 'projects?section=team-members',
                    'icon' => 'fas fa-fw fa-users',
                    'can' => 'projects.view',
                    'module' => 'project_management',
                ],
                [
                    'text' => 'Timesheets',
                    'url' => 'projects?section=timesheets',
                    'icon' => 'fas fa-fw fa-clock',
                    'can' => 'projects.view',
                    'module' => 'project_management',
                ],
                [
                    'text' => 'Risks & Issues',
                    'url' => 'projects?section=risks-issues',
                    'icon' => 'fas fa-fw fa-exclamation-triangle',
                    'can' => 'projects.view',
                    'module' => 'project_management',
                ],
                [
                    'text' => 'Deliverables',
                    'url' => 'projects?section=deliverables',
                    'icon' => 'fas fa-fw fa-clipboard-check',
                    'can' => 'projects.view',
                    'module' => 'project_management',
                ],
                [
                    'text' => 'Documents',
                    'url' => 'projects?section=documents',
                    'icon' => 'fas fa-fw fa-folder-open',
                    'can' => 'projects.view',
                    'module' => 'project_management',
                ],
                [
                    'text' => 'Indicators (M&E)',
                    'url' => 'projects?section=indicators',
                    'icon' => 'fas fa-fw fa-bullseye',
                    'can' => 'projects.view',
                    'module' => 'project_management',
                ],
                [
                    'text' => 'Financial Reports',
                    'url' => 'projects?section=financial-reports',
                    'icon' => 'fas fa-fw fa-chart-line',
                    'can' => 'projects.view',
                    'module' => 'project_management',
                ],
                [
                    'text' => 'Project Reports',
                    'url' => 'projects?section=project-reports',
                    'icon' => 'fas fa-fw fa-file-alt',
                    'can' => 'projects.view',
                    'module' => 'project_management',
                ],
            ],
        ],
        [
            'text' => 'Advance & Retirement',
            'url' => 'advance-retirement',
            'icon' => 'fas fa-fw fa-hand-holding-usd',
            'can' => 'advance.view',
            'module' => 'advance_retirement',
        ],
        [
            'text' => 'Reports',
            'url' => 'reports',
            'icon' => 'fas fa-fw fa-chart-line',
            'can' => 'payroll.view',
            'module' => 'payroll',
        ],
        ['header' => 'Platform', 'can' => 'platform.manage'],
        [
            'text' => 'Platform',
            'icon' => 'fas fa-fw fa-globe',
            'can' => 'platform.manage',
            'submenu' => [
                [
                    'text' => 'Super Admin Console',
                    'url' => 'admin/platform',
                    'icon' => 'fas fa-fw fa-chart-pie',
                    'can' => 'platform.manage',
                ],
                [
                    'text' => 'Organizations',
                    'url' => 'admin/organizations',
                    'icon' => 'fas fa-fw fa-building',
                    'can' => 'platform.manage',
                ],
                [
                    'text' => 'Subscriptions & Billing',
                    'url' => 'admin/platform/subscriptions',
                    'icon' => 'fas fa-fw fa-credit-card',
                    'can' => 'platform.manage',
                ],
                [
                    'text' => 'Platform Users',
                    'url' => 'admin/platform/users',
                    'icon' => 'fas fa-fw fa-user-shield',
                    'can' => 'platform.manage',
                ],
                [
                    'text' => 'Security & Audit',
                    'url' => 'admin/platform/security',
                    'icon' => 'fas fa-fw fa-shield-alt',
                    'can' => 'platform.manage',
                ],
                [
                    'text' => 'Global Reports',
                    'url' => 'admin/platform/reports',
                    'icon' => 'fas fa-fw fa-chart-line',
                    'can' => 'platform.manage',
                ],
                [
                    'text' => 'System & Backups',
                    'url' => 'admin/platform/system',
                    'icon' => 'fas fa-fw fa-server',
                    'can' => 'platform.manage',
                ],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Menu Filters
    |--------------------------------------------------------------------------
    |
    | Here we can modify the menu filters of the admin panel.
    |
    | For detailed instructions you can look the menu filters section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Menu-Configuration
    |
    */

    'filters' => [
        JeroenNoten\LaravelAdminLte\Menu\Filters\GateFilter::class,
        App\Support\AdminLteContextFilter::class,
        App\Support\AdminLteModuleFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\HrefFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\SearchFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\ActiveFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\ClassesFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\LangFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\DataFilter::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Plugins Initialization
    |--------------------------------------------------------------------------
    |
    | Here we can modify the plugins used inside the admin panel.
    |
    | For detailed instructions you can look the plugins section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Plugins-Configuration
    |
    */

    'plugins' => [
        'Datatables' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/1.10.19/js/dataTables.bootstrap4.min.js',
                ],
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/1.10.19/css/dataTables.bootstrap4.min.css',
                ],
            ],
        ],
        'Select2' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/select2/4.0.3/js/select2.min.js',
                ],
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/select2/4.0.3/css/select2.css',
                ],
            ],
        ],
        'Chartjs' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/Chart.js/2.7.0/Chart.bundle.min.js',
                ],
            ],
        ],
        'Sweetalert2' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.jsdelivr.net/npm/sweetalert2@8',
                ],
            ],
        ],
        'Pace' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/pace/1.0.2/themes/blue/pace-theme-center-radar.min.css',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/pace/1.0.2/pace.min.js',
                ],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | IFrame
    |--------------------------------------------------------------------------
    |
    | Here we change the IFrame mode configuration. Note these changes will
    | only apply to the view that extends and enable the IFrame mode.
    |
    | For detailed instructions you can look the iframe mode section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/IFrame-Mode-Configuration
    |
    */

    'iframe' => [
        'default_tab' => [
            'url' => null,
            'title' => null,
        ],
        'buttons' => [
            'close' => true,
            'close_all' => true,
            'close_all_other' => true,
            'scroll_left' => true,
            'scroll_right' => true,
            'fullscreen' => true,
        ],
        'options' => [
            'loading_screen' => 1000,
            'auto_show_new_tab' => true,
            'use_navbar_items' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Livewire
    |--------------------------------------------------------------------------
    |
    | Here we can enable the Livewire support.
    |
    | For detailed instructions you can look the livewire here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Other-Configuration
    |
    */

    'livewire' => false,
];
