<?php
$current = basename($_SERVER['PHP_SELF']);
?>

<style>
/* =========================================================
   RESIDENT PORTAL - GLOBAL THEME
========================================================= */

:root {
    --peacock: #102F30;
    --peacock-soft: #183F40;
    --peacock-mid: #274746;

    --sage: #627460;
    --sage-dark: #4F6150;
    --sage-light: #DDE5DC;
    --sage-soft: #EEF3ED;

    --latte: #B3A692;
    --latte-dark: #887864;
    --latte-light: #EAE4DB;
    --latte-soft: #F3EFE9;

    --snow: #FAF9F7;
    --white: #FFFFFF;
    --page: #F5F3EF;

    --border: #DDD7CE;

    --text: #102F30;
    --text-medium: #596762;
    --text-light: #8A918C;
}


/* =========================================================
   RESET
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
    font-family: 'Inter', 'Segoe UI', sans-serif;
    background: var(--page);
    color: var(--text);
}


/* =========================================================
   SIDEBAR
========================================================= */

.sidebar {
    width: 260px;
    height: 100vh;

    position: fixed;
    top: 0;
    left: 0;

    z-index: 1000;

    display: flex;
    flex-direction: column;

    overflow-y: auto;
    overflow-x: hidden;

    background:
        linear-gradient(
            180deg,
            #102F30 0%,
            #143738 55%,
            #183F40 100%
        );

    border-right:
        1px solid rgba(255, 255, 255, 0.06);

    box-shadow:
        8px 0 28px rgba(16, 47, 48, 0.08);

    scrollbar-width: thin;
    scrollbar-color:
        rgba(179, 166, 146, 0.35)
        transparent;
}

.sidebar::-webkit-scrollbar {
    width: 5px;
}

.sidebar::-webkit-scrollbar-track {
    background: transparent;
}

.sidebar::-webkit-scrollbar-thumb {
    background:
        rgba(179, 166, 146, 0.35);

    border-radius: 20px;
}


/* =========================================================
   SIDEBAR HEADER
========================================================= */

.sidebar-header {
    padding: 26px 20px 23px;

    text-align: center;

    border-bottom:
        1px solid rgba(255, 255, 255, 0.08);
}

.sidebar-logo {
    width: 56px;
    height: 56px;

    margin: 0 auto 11px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 16px;

    background:
        rgba(255, 255, 255, 0.10);

    border:
        1px solid rgba(255, 255, 255, 0.13);

    color: #FFFFFF;

    font-size: 22px;

    box-shadow:
        0 10px 24px rgba(0, 0, 0, 0.12);
}

.sidebar-header h4 {
    margin: 0;

    color: #FFFFFF;

    font-size: 16px;
    font-weight: 800;

    letter-spacing: -0.3px;
}

.sidebar-header h4 span {
    color: #C7D2C4;
}

.sidebar-header p {
    margin: 5px 0 0;

    color:
        rgba(255, 255, 255, 0.45);

    font-size: 10px;
    font-weight: 500;

    letter-spacing: 0.4px;
}


/* =========================================================
   SIDEBAR MENU
========================================================= */

.sidebar-menu {
    flex: 1;

    padding: 14px 10px 18px;
}

.menu-label {
    padding: 14px 11px 6px;

    color:
        rgba(221, 229, 220, 0.48);

    font-size: 9px;
    font-weight: 750;

    text-transform: uppercase;

    letter-spacing: 1.4px;
}

.sidebar-menu a {
    position: relative;

    min-height: 43px;

    margin-bottom: 3px;

    padding: 10px 12px;

    display: flex;
    align-items: center;

    gap: 11px;

    border-radius: 10px;

    color:
        rgba(255, 255, 255, 0.68);

    text-decoration: none;

    font-size: 12px;
    font-weight: 500;

    transition:
        background 0.2s ease,
        color 0.2s ease,
        transform 0.2s ease;
}

.sidebar-menu a:hover {
    transform: translateX(2px);

    background:
        rgba(255, 255, 255, 0.075);

    color: #FFFFFF;
}

.sidebar-menu a.active {
    background:
        rgba(221, 229, 220, 0.13);

    color: #FFFFFF;

    font-weight: 650;

    box-shadow:
        inset 0 0 0 1px
        rgba(221, 229, 220, 0.08);
}

.sidebar-menu a.active::before {
    content: '';

    position: absolute;

    left: -10px;
    top: 9px;
    bottom: 9px;

    width: 3px;

    border-radius:
        0 4px 4px 0;

    background: var(--latte);
}


/* =========================================================
   MENU ICONS
========================================================= */

.sidebar-menu a span.icon {
    width: 29px;
    height: 29px;

    min-width: 29px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 8px;

    background:
        rgba(255, 255, 255, 0.055);

    color: #C7D2C4;

    font-size: 14px;

    transition:
        background 0.2s ease,
        color 0.2s ease;
}

.sidebar-menu a:hover span.icon {
    background:
        rgba(255, 255, 255, 0.10);

    color: #FFFFFF;
}

.sidebar-menu a.active span.icon {
    background: var(--latte);

    color: var(--peacock);
}


/* =========================================================
   SIDEBAR FOOTER
========================================================= */

.sidebar-footer {
    padding: 14px 10px 18px;

    border-top:
        1px solid rgba(255, 255, 255, 0.08);
}

.sidebar-footer a {
    min-height: 42px;

    padding: 10px 12px;

    display: flex;
    align-items: center;

    gap: 11px;

    border-radius: 10px;

    color:
        rgba(255, 255, 255, 0.66);

    text-decoration: none;

    font-size: 12px;
    font-weight: 500;

    transition:
        background 0.2s ease,
        color 0.2s ease;
}

.sidebar-footer a:hover {
    background:
        rgba(255, 255, 255, 0.075);

    color: #FFFFFF;
}

.sidebar-footer a i {
    width: 20px;

    color: #C7D2C4;

    text-align: center;

    font-size: 14px;
}

.sidebar-footer a.active {
    background:
        rgba(221, 229, 220, 0.13);

    color: #FFFFFF;
}


/* =========================================================
   MAIN CONTENT
========================================================= */

.main-content {
    margin-left: 260px;

    min-height: 100vh;

    background:
        linear-gradient(
            145deg,
            #F5F3EF 0%,
            #FAF9F7 55%,
            #EEF3ED 100%
        );
}


/* =========================================================
   TOPBAR
========================================================= */

.topbar {
    min-height: 70px;

    padding: 13px 25px;

    position: sticky;
    top: 0;

    z-index: 999;

    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 20px;

    background:
        rgba(255, 255, 255, 0.94);

    backdrop-filter:
        blur(16px);

    border-bottom:
        1px solid var(--border);

    box-shadow:
        0 5px 20px
        rgba(16, 47, 48, 0.05);
}

.topbar h5 {
    margin: 0;

    color: var(--peacock);

    font-size: 16px;
    font-weight: 800;

    letter-spacing: -0.3px;
}


/* =========================================================
   USER INFO
========================================================= */

.topbar .user-info,
.topbar .admin-info {
    display: flex;
    align-items: center;

    gap: 11px;
}

.user-details {
    text-align: right;
}

.user-name {
    color: var(--peacock);

    font-size: 12px;
    font-weight: 700;
}

.user-role {
    margin-top: 2px;

    color: var(--text-light);

    font-size: 9px;
}


/* =========================================================
   AVATAR
========================================================= */

.user-avatar,
.admin-avatar {
    width: 39px;
    height: 39px;

    min-width: 39px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 12px;

    background:
        linear-gradient(
            135deg,
            var(--sage-dark),
            var(--sage)
        );

    border:
        1px solid rgba(255, 255, 255, 0.45);

    color: #FFFFFF;

    font-size: 13px;
    font-weight: 800;

    box-shadow:
        0 6px 16px
        rgba(79, 97, 80, 0.18);
}


/* =========================================================
   PAGE BODY
========================================================= */

.page-body {
    padding: 25px;
}


/* =========================================================
   GLOBAL CARD IMPROVEMENT
========================================================= */

.card {
    border-color:
        var(--border) !important;
}


/* =========================================================
   GLOBAL FORM CONTROLS
========================================================= */

.form-control,
.form-select {
    border-color:
        var(--border);
}

.form-control:focus,
.form-select:focus {
    border-color:
        var(--sage);

    box-shadow:
        0 0 0 3px
        rgba(98, 116, 96, 0.12);
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 991px) {

    .sidebar {
        width: 230px;
    }

    .main-content {
        margin-left: 230px;
    }

    .sidebar-menu a {
        font-size: 11px;
    }
}


@media (max-width: 767px) {

    .sidebar {
        width: 78px;
    }

    .main-content {
        margin-left: 78px;
    }

    .sidebar-header {
        padding:
            20px 10px;
    }

    .sidebar-logo {
        width: 45px;
        height: 45px;

        margin-bottom: 0;

        border-radius: 13px;

        font-size: 18px;
    }

    .sidebar-header h4,
    .sidebar-header p,
    .menu-label {
        display: none;
    }

    .sidebar-menu {
        padding:
            15px 8px;
    }

    .sidebar-menu a {
        width: 50px;
        height: 46px;

        min-height: 46px;

        margin:
            0 auto 6px;

        padding: 8px;

        justify-content: center;

        border-radius: 11px;

        font-size: 0;
    }

    .sidebar-menu a span.icon {
        width: 31px;
        height: 31px;

        min-width: 31px;

        font-size: 15px;
    }

    .sidebar-menu a.active::before {
        left: -8px;
    }

    .sidebar-footer {
        padding:
            12px 8px;
    }

    .sidebar-footer a {
        width: 50px;
        height: 44px;

        min-height: 44px;

        margin:
            0 auto 5px;

        padding: 8px;

        justify-content: center;

        font-size: 0;
    }

    .sidebar-footer a i {
        width: auto;

        font-size: 16px;
    }

    .topbar {
        min-height: 64px;

        padding:
            12px 17px;
    }

    .topbar h5 {
        font-size: 14px;
    }

    .page-body {
        padding: 18px;
    }
}


@media (max-width: 480px) {

    .sidebar {
        width: 66px;
    }

    .main-content {
        margin-left: 66px;
    }

    .sidebar-logo {
        width: 41px;
        height: 41px;
    }

    .sidebar-menu a,
    .sidebar-footer a {
        width: 44px;
    }

    .topbar {
        padding:
            10px 13px;
    }

    .topbar h5 {
        font-size: 13px;
    }

    .user-details,
    .topbar .admin-info > div:first-child {
        display: none;
    }

    .user-avatar,
    .admin-avatar {
        width: 36px;
        height: 36px;

        min-width: 36px;
    }

    .page-body {
        padding: 14px;
    }
}

</style>


<!-- =========================================================
     RESIDENT SIDEBAR
========================================================= -->

<div class="sidebar">

    <!-- HEADER -->
    <div class="sidebar-header">

        <div class="sidebar-logo">
            <i class="bi bi-buildings"></i>
        </div>

        <h4>
            Apartment <span>Hub</span>
        </h4>

        <p>
            Resident Portal
        </p>

    </div>


    <!-- MENU -->
    <div class="sidebar-menu">

        <!-- HOME -->
        <div class="menu-label">
            Home
        </div>

        <a
            href="dashboard.php"
            class="<?php echo $current == 'dashboard.php' ? 'active' : ''; ?>"
            title="Dashboard"
        >
            <span class="icon">
                <i class="bi bi-grid-1x2"></i>
            </span>

            Dashboard
        </a>


        <!-- BOOKING -->
        <div class="menu-label">
            Booking
        </div>

        <a
            href="units.php"
            class="<?php
                echo in_array(
                    $current,
                    ['units.php', 'unit_details.php']
                ) ? 'active' : '';
            ?>"
            title="Browse Units"
        >
            <span class="icon">
                <i class="bi bi-buildings"></i>
            </span>

            Browse Units
        </a>

        <a
            href="bookings.php"
            class="<?php
                echo in_array(
                    $current,
                    ['bookings.php', 'booking_details.php', 'advance_payment.php']
                ) ? 'active' : '';
            ?>"
            title="My Bookings"
        >
            <span class="icon">
                <i class="bi bi-calendar2-check"></i>
            </span>

            My Bookings
        </a>

        <a
            href="lease.php"
            class="<?php echo $current == 'lease.php' ? 'active' : ''; ?>"
            title="My Lease"
        >
            <span class="icon">
                <i class="bi bi-file-earmark-text"></i>
            </span>

            My Lease
        </a>


        <!-- PAYMENTS -->
        <div class="menu-label">
            Payments
        </div>

        <a
            href="rent.php"
            class="<?php echo $current == 'rent.php' ? 'active' : ''; ?>"
            title="My Rent"
        >
            <span class="icon">
                <i class="bi bi-cash-stack"></i>
            </span>

            My Rent
        </a>

        <a
            href="bills.php"
            class="<?php echo $current == 'bills.php' ? 'active' : ''; ?>"
            title="Utility Bills"
        >
            <span class="icon">
                <i class="bi bi-lightning-charge"></i>
            </span>

            Utility Bills
        </a>



        <!-- SERVICES -->
        <div class="menu-label">
            Services
        </div>

        <a
            href="complaints.php"
            class="<?php echo $current == 'complaints.php' ? 'active' : ''; ?>"
            title="Complaints"
        >
            <span class="icon">
                <i class="bi bi-chat-left-text"></i>
            </span>

            Complaints
        </a>

        <a
            href="maintenance.php"
            class="<?php echo $current == 'maintenance.php' ? 'active' : ''; ?>"
            title="Maintenance"
        >
            <span class="icon">
                <i class="bi bi-tools"></i>
            </span>

            Maintenance
        </a>
        <a
            href="parking.php"
            class="<?php echo $current == 'parking.php' ? 'active' : ''; ?>"
            title="parking"
        >
            <span class="icon">
                <i class="bi bi-tools"></i>
            </span>

            Parking
        </a>


        <!-- UPDATES -->
        <div class="menu-label">
            Updates
        </div>

        <a
            href="announcements.php"
            class="<?php echo $current == 'announcements.php' ? 'active' : ''; ?>"
            title="Announcements"
        >
            <span class="icon">
                <i class="bi bi-megaphone"></i>
            </span>

            Announcements
        </a>

        <a
            href="notifications.php"
            class="<?php echo $current == 'notifications.php' ? 'active' : ''; ?>"
            title="Notifications"
        >
            <span class="icon">
                <i class="bi bi-bell"></i>
            </span>

            Notifications
        </a>

        <a
            href="activity.php"
            class="<?php echo $current == 'activity.php' ? 'active' : ''; ?>"
            title="My Activity"
        >
            <span class="icon">
                <i class="bi bi-clock-history"></i>
            </span>

            My Activity
        </a>

    </div>


    <!-- FOOTER -->
    <div class="sidebar-footer">

        <a
            href="profile.php"
            class="<?php echo $current == 'profile.php' ? 'active' : ''; ?>"
            title="My Profile"
        >
            <i class="bi bi-person-circle"></i>

            My Profile
        </a>

        <a
            href="../logout.php"
            onclick="return confirm('Are you sure you want to logout?');"
            title="Logout"
        >
            <i class="bi bi-box-arrow-right"></i>

            Logout
        </a>

    </div>

</div>