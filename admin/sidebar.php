<?php
$current = basename($_SERVER['PHP_SELF']);
?>

<style>
/* =========================================================
   APARTMENT HUB - PROFESSIONAL ADMIN SIDEBAR
   Palette:
   Peacock       #102F30
   Deep Sage     #627460
   Vanilla Latte #B3A692
   Snow White    #FAF9F7
========================================================= */

:root {
    --peacock: #102F30;
    --peacock-soft: #183F40;
    --peacock-light: #285556;

    --sage: #627460;
    --sage-dark: #4F6150;
    --sage-light: #DDE5DC;
    --sage-soft: #EEF3ED;

    --latte: #B3A692;
    --latte-light: #EAE4DB;
    --latte-soft: #F3EFE9;

    --snow: #FAF9F7;
    --snow-soft: #F5F3EF;

    --sidebar-bg: #102F30;
    --sidebar-hover: #183F40;
    --sidebar-active: #627460;

    --page-bg: #F5F3EF;
    --surface: #FAF9F7;

    --text-main: #102F30;
    --text-secondary: #596762;
    --text-light: #D8E0DC;
    --text-muted: #9FAFA8;

    --border: #DDD7CE;
    --primary: #627460;
    --primary-dark: #4F6150;
    --primary-soft: #EEF3ED;

    --danger: #A8574F;
    --danger-dark: #914941;

    --sidebar-width: 272px;
    --topbar-height: 72px;

    --radius-sm: 8px;
    --radius-md: 12px;
    --radius-lg: 16px;

    --shadow-sm:
        0 1px 3px rgba(16, 47, 48, 0.06);

    --shadow-md:
        0 10px 28px rgba(16, 47, 48, 0.12);
}


/* =========================================================
   GLOBAL
========================================================= */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

html {
    scroll-behavior: smooth;
}

body {
    font-family:
        Inter,
        "Segoe UI",
        system-ui,
        -apple-system,
        BlinkMacSystemFont,
        sans-serif;

    background: var(--page-bg);
    color: var(--text-main);

    min-height: 100vh;

    overflow-x: hidden;
}


/* =========================================================
   SIDEBAR
========================================================= */

.sidebar {
    position: fixed;

    top: 0;
    left: 0;

    width: var(--sidebar-width);
    height: 100vh;

    background:
        linear-gradient(
            180deg,
            #102F30 0%,
            #123536 50%,
            #0D292A 100%
        );

    display: flex;
    flex-direction: column;

    z-index: 1050;

    overflow-y: auto;
    overflow-x: hidden;

    border-right:
        1px solid rgba(250, 249, 247, 0.06);

    box-shadow:
        8px 0 30px rgba(16, 47, 48, 0.08);

    transition:
        transform 0.3s ease;
}


/* =========================================================
   SIDEBAR SCROLLBAR
========================================================= */

.sidebar::-webkit-scrollbar {
    width: 5px;
}

.sidebar::-webkit-scrollbar-track {
    background: transparent;
}

.sidebar::-webkit-scrollbar-thumb {
    background: rgba(179, 166, 146, 0.35);
    border-radius: 10px;
}

.sidebar::-webkit-scrollbar-thumb:hover {
    background: rgba(179, 166, 146, 0.55);
}


/* =========================================================
   SIDEBAR HEADER
========================================================= */

.sidebar-header {
    padding: 24px 20px 20px;

    border-bottom:
        1px solid rgba(250, 249, 247, 0.09);
}

.brand-wrapper {
    display: flex;
    align-items: center;

    gap: 13px;
}

.sidebar-logo {
    width: 44px;
    height: 44px;

    min-width: 44px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 12px;

    background:
        linear-gradient(
            135deg,
            #627460,
            #7F8F7C
        );

    color: #FAF9F7;

    font-size: 20px;

    border:
        1px solid rgba(250, 249, 247, 0.12);

    box-shadow:
        0 8px 20px rgba(0, 0, 0, 0.16);
}

.brand-text {
    min-width: 0;
}

.sidebar-header h4 {
    color: #FAF9F7;

    font-size: 16px;
    font-weight: 700;

    margin: 0 0 3px;

    letter-spacing: -0.2px;
}

.sidebar-header p {
    color: #AEBDB7;

    font-size: 10px;

    line-height: 1.4;

    margin: 0;
}


/* =========================================================
   SIDEBAR MENU
========================================================= */

.sidebar-menu {
    flex: 1;

    padding: 16px 12px;
}

.menu-label {
    color: #8FA29A;

    font-size: 10px;
    font-weight: 700;

    text-transform: uppercase;

    letter-spacing: 1.1px;

    padding: 15px 12px 7px;
}


/* =========================================================
   MENU LINKS
========================================================= */

.sidebar-menu a {
    position: relative;

    display: flex;
    align-items: center;

    gap: 12px;

    min-height: 44px;

    padding: 10px 12px;

    margin-bottom: 3px;

    border-radius: 9px;

    color: #D3DDD8;

    text-decoration: none;

    font-size: 13px;
    font-weight: 500;

    transition:
        background 0.2s ease,
        color 0.2s ease,
        transform 0.2s ease,
        box-shadow 0.2s ease;
}


/* Hover */

.sidebar-menu a:hover {
    background:
        rgba(179, 166, 146, 0.13);

    color: #FAF9F7;

    transform: translateX(2px);
}


/* Active */

.sidebar-menu a.active {
    background:
        linear-gradient(
            135deg,
            #627460,
            #70836D
        );

    color: #FFFFFF;

    box-shadow:
        0 7px 18px rgba(0, 0, 0, 0.16);

    border:
        1px solid rgba(250, 249, 247, 0.08);
}


/* Active side accent */

.sidebar-menu a.active::before {
    content: "";

    position: absolute;

    left: 0;

    top: 10px;
    bottom: 10px;

    width: 3px;

    border-radius: 0 5px 5px 0;

    background: #EAE4DB;
}


/* Icons */

.sidebar-menu a .icon {
    width: 22px;
    min-width: 22px;

    display: flex;
    align-items: center;
    justify-content: center;

    font-size: 16px;

    color: #AEBDB7;

    transition:
        color 0.2s ease,
        transform 0.2s ease;
}

.sidebar-menu a:hover .icon {
    color: #FAF9F7;
}

.sidebar-menu a.active .icon {
    color: #FFFFFF;
}

.sidebar-menu a:hover .icon {
    transform: scale(1.04);
}


/* =========================================================
   SIDEBAR FOOTER
========================================================= */

.sidebar-footer {
    padding: 14px 12px 18px;

    border-top:
        1px solid rgba(250, 249, 247, 0.09);

    background:
        rgba(0, 0, 0, 0.035);
}

.sidebar-footer a {
    display: flex;
    align-items: center;

    gap: 12px;

    min-height: 42px;

    padding: 10px 12px;

    margin-bottom: 3px;

    border-radius: 9px;

    color: #D3DDD8;

    text-decoration: none;

    font-size: 13px;
    font-weight: 500;

    transition:
        background 0.2s ease,
        color 0.2s ease,
        transform 0.2s ease;
}

.sidebar-footer a:hover {
    background:
        rgba(179, 166, 146, 0.13);

    color: #FAF9F7;

    transform: translateX(2px);
}


/* Profile active */

.sidebar-footer a.active {
    background:
        rgba(98, 116, 96, 0.48);

    color: #FFFFFF;
}


/* Logout */

.sidebar-footer .logout-link {
    color: #E7B3AD;
}

.sidebar-footer .logout-link:hover {
    background:
        rgba(168, 87, 79, 0.17);

    color: #F4D2CE;
}


/* =========================================================
   MAIN CONTENT
========================================================= */

.main-content {
    margin-left: var(--sidebar-width);

    min-height: 100vh;

    background:
        linear-gradient(
            135deg,
            #F5F3EF 0%,
            #FAF9F7 55%,
            #F2EFEA 100%
        );

    transition:
        margin-left 0.3s ease;
}


/* =========================================================
   TOPBAR
========================================================= */

.topbar {
    min-height: var(--topbar-height);

    background:
        rgba(250, 249, 247, 0.96);

    padding: 14px 28px;

    display: flex;
    justify-content: space-between;
    align-items: center;

    gap: 16px;

    border-bottom:
        1px solid var(--border);

    box-shadow:
        0 2px 12px rgba(16, 47, 48, 0.04);

    position: sticky;

    top: 0;

    z-index: 900;

    backdrop-filter: blur(14px);
}

.topbar h5 {
    color: var(--peacock);

    font-size: 18px;
    font-weight: 700;

    letter-spacing: -0.3px;

    margin: 0;
}

.topbar .admin-info {
    display: flex;
    align-items: center;

    gap: 12px;
}


/* =========================================================
   ADMIN AVATAR
========================================================= */

.admin-avatar {
    width: 40px;
    height: 40px;

    min-width: 40px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 12px;

    background:
        linear-gradient(
            135deg,
            #627460,
            #102F30
        );

    color: #FAF9F7;

    font-size: 14px;
    font-weight: 700;

    box-shadow:
        0 5px 14px rgba(16, 47, 48, 0.20);
}


/* =========================================================
   PAGE BODY
========================================================= */

.page-body {
    width: 100%;

    max-width: 1600px;

    padding: 28px;

    margin: 0 auto;
}


/* =========================================================
   GLOBAL CARD POLISH
========================================================= */

.card {
    background:
        linear-gradient(
            145deg,
            #FAF9F7 0%,
            #F8F6F2 100%
        ) !important;

    border-color:
        var(--border) !important;

    box-shadow:
        0 5px 18px rgba(16, 47, 48, 0.055);
}

.shadow-sm {
    box-shadow:
        0 5px 18px rgba(16, 47, 48, 0.055) !important;
}


/* =========================================================
   FORMS
========================================================= */

.form-control,
.form-select {
    min-height: 42px;

    border:
        1px solid var(--border);

    border-radius: 9px;

    font-size: 13px;

    color: var(--text-main);

    background-color: #FAF9F7;

    transition:
        border-color 0.2s ease,
        box-shadow 0.2s ease,
        background 0.2s ease;
}

.form-control:focus,
.form-select:focus {
    border-color:
        var(--sage);

    background:
        #FFFFFF;

    box-shadow:
        0 0 0 3px rgba(98, 116, 96, 0.14);
}

.form-control::placeholder {
    color: #9A9F9B;
}


/* =========================================================
   TABLES
========================================================= */

.table-responsive {
    border-radius: 10px;
}

.table {
    margin-bottom: 0;

    --bs-table-bg: transparent;
}

.table > :not(caption) > * > * {
    padding: 13px 12px;

    border-bottom-color:
        var(--border);
}

.table thead th {
    color: #596762;

    font-size: 11px;
    font-weight: 700;

    text-transform: uppercase;

    letter-spacing: 0.35px;

    white-space: nowrap;

    background:
        rgba(179, 166, 146, 0.08);
}

.table tbody td {
    color: #43514C;

    font-size: 13px;
}

.table-hover tbody tr:hover {
    background:
        rgba(98, 116, 96, 0.055);
}


/* =========================================================
   BUTTONS
========================================================= */

.btn {
    border-radius: 8px;

    font-weight: 600;

    transition:
        transform 0.15s ease,
        box-shadow 0.15s ease,
        background 0.15s ease;
}

.btn:hover {
    transform: translateY(-1px);
}


/* Bootstrap primary button recolor */

.btn-primary {
    background-color:
        var(--sage) !important;

    border-color:
        var(--sage) !important;

    color:
        #FFFFFF !important;
}

.btn-primary:hover,
.btn-primary:focus {
    background-color:
        var(--sage-dark) !important;

    border-color:
        var(--sage-dark) !important;
}


/* Outline primary */

.btn-outline-primary {
    color:
        var(--sage-dark) !important;

    border-color:
        var(--sage) !important;
}

.btn-outline-primary:hover {
    background:
        var(--sage) !important;

    border-color:
        var(--sage) !important;

    color:
        #FFFFFF !important;
}


/* =========================================================
   ALERTS
========================================================= */

.alert {
    border-radius: 10px;
}


/* =========================================================
   MOBILE MENU BUTTON
========================================================= */

.mobile-menu-btn {
    display: none;

    width: 40px;
    height: 40px;

    border:
        1px solid var(--border);

    border-radius: 9px;

    background:
        #FAF9F7;

    color:
        var(--peacock);

    align-items: center;
    justify-content: center;

    font-size: 20px;

    cursor: pointer;

    box-shadow:
        var(--shadow-sm);

    transition:
        all 0.2s ease;
}

.mobile-menu-btn:hover {
    background:
        var(--sage-soft);

    color:
        var(--sage-dark);

    border-color:
        #C5D0C3;
}


/* =========================================================
   MOBILE OVERLAY
========================================================= */

.sidebar-overlay {
    display: none;

    position: fixed;

    inset: 0;

    background:
        rgba(16, 47, 48, 0.58);

    backdrop-filter:
        blur(2px);

    z-index: 1040;
}

.sidebar-overlay.show {
    display: block;
}


/* =========================================================
   RESPONSIVE - TABLET
========================================================= */

@media (max-width: 991.98px) {

    .sidebar {
        transform:
            translateX(-100%);

        box-shadow:
            var(--shadow-md);
    }

    .sidebar.show {
        transform:
            translateX(0);
    }

    .main-content {
        margin-left: 0;
    }

    .mobile-menu-btn {
        display: flex;
    }

    .topbar {
        padding:
            12px 20px;
    }

    .page-body {
        padding:
            22px 20px;
    }
}


/* =========================================================
   RESPONSIVE - MOBILE
========================================================= */

@media (max-width: 575.98px) {

    :root {
        --sidebar-width: 280px;
    }

    .sidebar {
        width:
            min(280px, 86vw);
    }

    .topbar {
        min-height: 64px;

        padding:
            10px 14px;
    }

    .topbar h5 {
        font-size: 15px;
    }

    .topbar .admin-info > div:not(.admin-avatar) {
        display: none;
    }

    .admin-avatar {
        width: 36px;
        height: 36px;

        min-width: 36px;

        border-radius: 10px;
    }

    .page-body {
        padding:
            16px 12px;
    }

    .card-body {
        padding:
            16px !important;
    }

    .table > :not(caption) > * > * {
        padding:
            11px 10px;
    }

    .btn {
        font-size: 12px;
    }
}


/* =========================================================
   SMALL MOBILE
========================================================= */

@media (max-width: 380px) {

    .topbar {
        padding-left: 10px;
        padding-right: 10px;
    }

    .topbar h5 {
        font-size: 14px;
    }

    .page-body {
        padding-left: 10px;
        padding-right: 10px;
    }
}


</style>


<!-- ======================================================
     MOBILE OVERLAY
====================================================== -->

<div
    class="sidebar-overlay"
    id="sidebarOverlay"
    onclick="closeAdminSidebar()"
></div>


<!-- ======================================================
     SIDEBAR
====================================================== -->

<aside
    class="sidebar"
    id="adminSidebar"
>

    <!-- BRAND -->
    <div class="sidebar-header">

        <div class="brand-wrapper">

            <div class="sidebar-logo">
                <i class="bi bi-buildings"></i>
            </div>

            <div class="brand-text">

                <h4>
                    Apartment Hub
                </h4>

                <p>
                    22/1, Soysakelle, nawalapitiya
                </p>

            </div>

        </div>

    </div>


    <!-- MENU -->
    <nav class="sidebar-menu">


        <!-- OVERVIEW -->
        <div class="menu-label">
            Overview
        </div>

        <a
            href="dashboard.php"
            class="<?php echo $current == 'dashboard.php' ? 'active' : ''; ?>"
        >
            <span class="icon">
                <i class="bi bi-grid-1x2"></i>
            </span>

            <span>
                Dashboard
            </span>
        </a>


        <!-- PROPERTY MANAGEMENT -->
        <div class="menu-label">
            Property Management
        </div>

        <a
            href="units.php"
            class="<?php echo $current == 'units.php' ? 'active' : ''; ?>"
        >
            <span class="icon">
                <i class="bi bi-buildings"></i>
            </span>

            <span>
                Units
            </span>
        </a>

        <a
            href="residents.php"
            class="<?php echo $current == 'residents.php' ? 'active' : ''; ?>"
        >
            <span class="icon">
                <i class="bi bi-people"></i>
            </span>

            <span>
                Residents Management
            </span>
        </a>

        <a
            href="parking.php"
            class="<?php echo $current == 'parking.php' ? 'active' : ''; ?>"
        >
            <span class="icon">
                <i class="bi bi-p-circle"></i>
            </span>

            <span>
                Parking
            </span>
        </a>

        <a href="bookings.php"
class="<?php echo $current == 'bookings.php' ? 'active' : ''; ?>">

    <span class="icon">
        <i class="bi bi-journal-check"></i>
    </span>

    <span>
        Bookings
    </span>

</a>

<a href="leases.php"
class="<?php echo $current == 'leases.php' ? 'active' : ''; ?>">

    <span class="icon">
        <i class="bi bi-file-earmark-text"></i>
    </span>

    <span>
        Lease Management
    </span>

</a>


        <!-- FINANCE -->
        <div class="menu-label">
            Finance
        </div>

        <a
            href="rents.php"
            class="<?php echo $current == 'rents.php' ? 'active' : ''; ?>"
        >
            <span class="icon">
                <i class="bi bi-wallet2"></i>
            </span>

            <span>
                Rent Management
            </span>
        </a>

        <a
            href="utilities.php"
            class="<?php echo $current == 'utilities.php' ? 'active' : ''; ?>"
        >
            <span class="icon">
                <i class="bi bi-receipt"></i>
            </span>

            <span>
                Utility Bills
            </span>
        </a>

        <a
            href="reports.php"
            class="<?php echo $current == 'reports.php' ? 'active' : ''; ?>"
        >
            <span class="icon">
                <i class="bi bi-bar-chart-line"></i>
            </span>

            <span>
                 Reports
            </span>
        </a>


        <!-- SERVICES -->
        <div class="menu-label">
            Services
        </div>

        <a
            href="complaints.php"
            class="<?php echo $current == 'complaints.php' ? 'active' : ''; ?>"
        >
            <span class="icon">
                <i class="bi bi-chat-square-text"></i>
            </span>

            <span>
                Complaints
            </span>
        </a>

        <a
            href="maintenance.php"
            class="<?php echo $current == 'maintenance.php' ? 'active' : ''; ?>"
        >
            <span class="icon">
                <i class="bi bi-tools"></i>
            </span>

            <span>
                Maintenance
            </span>
        </a>

        <a
            href="emergency.php"
            class="<?php echo $current == 'emergency.php' ? 'active' : ''; ?>"
        >
            <span class="icon">
                <i class="bi bi-exclamation-triangle"></i>
            </span>

            <span>
                Emergency Alerts
            </span>
        </a>


        <!-- COMMUNICATION -->
        <div class="menu-label">
            Communication
        </div>

        <a
            href="notifications.php"
            class="<?php echo $current == 'notifications.php' ? 'active' : ''; ?>"
        >
            <span class="icon">
                <i class="bi bi-bell"></i>
            </span>

            <span>
                Notifications
            </span>
        </a>

        <a
            href="announcements.php"
            class="<?php echo $current == 'announcements.php' ? 'active' : ''; ?>"
        >
            <span class="icon">
                <i class="bi bi-megaphone"></i>
            </span>

            <span>
                Announcements
            </span>
        </a>


        <!-- SYSTEM -->
        <div class="menu-label">
            System
        </div>

        <a
            href="activity.php"
            class="<?php echo $current == 'activity.php' ? 'active' : ''; ?>"
        >
            <span class="icon">
                <i class="bi bi-clock-history"></i>
            </span>

            <span>
                Activity Log
            </span>
        </a>

    </nav>


    <!-- FOOTER -->
    <div class="sidebar-footer">

        <a
            href="profile.php"
            class="<?php echo $current == 'profile.php' ? 'active' : ''; ?>"
        >
            <i class="bi bi-person-circle"></i>

            <span>
                My Profile
            </span>
        </a>

        <a
            href="../logout.php"
            class="logout-link"
            onclick="return confirm('Are you sure you want to logout?');"
        >
            <i class="bi bi-box-arrow-right"></i>

            <span>
                Logout
            </span>
        </a>

    </div>

</aside>


<script>
/* =========================================================
   RESPONSIVE SIDEBAR CONTROLS
========================================================= */

function openAdminSidebar() {

    const sidebar =
        document.getElementById('adminSidebar');

    const overlay =
        document.getElementById('sidebarOverlay');

    if (sidebar) {
        sidebar.classList.add('show');
    }

    if (overlay) {
        overlay.classList.add('show');
    }

    document.body.style.overflow = 'hidden';
}


function closeAdminSidebar() {

    const sidebar =
        document.getElementById('adminSidebar');

    const overlay =
        document.getElementById('sidebarOverlay');

    if (sidebar) {
        sidebar.classList.remove('show');
    }

    if (overlay) {
        overlay.classList.remove('show');
    }

    document.body.style.overflow = '';
}


function toggleAdminSidebar() {

    const sidebar =
        document.getElementById('adminSidebar');

    if (!sidebar) {
        return;
    }

    if (sidebar.classList.contains('show')) {
        closeAdminSidebar();
    } else {
        openAdminSidebar();
    }
}


/* Close after selecting menu item on mobile */

document.addEventListener(
    'DOMContentLoaded',
    function () {

        const links =
            document.querySelectorAll(
                '#adminSidebar .sidebar-menu a'
            );

        links.forEach(
            function (link) {

                link.addEventListener(
                    'click',
                    function () {

                        if (window.innerWidth < 992) {
                            closeAdminSidebar();
                        }

                    }
                );

            }
        );

    }
);


/* Close with Escape key */

document.addEventListener(
    'keydown',
    function (event) {

        if (event.key === 'Escape') {
            closeAdminSidebar();
        }

    }
);


/* Reset mobile state when returning to desktop */

window.addEventListener(
    'resize',
    function () {

        if (window.innerWidth >= 992) {

            const sidebar =
                document.getElementById(
                    'adminSidebar'
                );

            const overlay =
                document.getElementById(
                    'sidebarOverlay'
                );

            if (sidebar) {
                sidebar.classList.remove('show');
            }

            if (overlay) {
                overlay.classList.remove('show');
            }

            document.body.style.overflow = '';
        }

    }
);
</script>