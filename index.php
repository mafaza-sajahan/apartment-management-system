<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apartment Hub - Nawalapitiya</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        
       /* =========================================================
   APARTMENT HUB
   MAIN LANDING PAGE THEME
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
    font-family: 'Inter', sans-serif;
    background: var(--snow);
    color: var(--text);
    overflow-x: hidden;
}


/* =========================================================
   NAVBAR
========================================================= */

.navbar {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;

    z-index: 1000;

    padding: 20px 0;

    transition: all 0.35s ease;
}

.navbar.scrolled {
    padding: 13px 0;

    background:
        rgba(16, 47, 48, 0.96);

    backdrop-filter:
        blur(18px);

    border-bottom:
        1px solid rgba(255, 255, 255, 0.08);

    box-shadow:
        0 8px 30px
        rgba(16, 47, 48, 0.18);
}

.nav-inner {
    width: 100%;
    max-width: 1200px;

    margin: 0 auto;
    padding: 0 30px;

    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 25px;
}

.nav-brand {
    display: flex;
    align-items: center;

    gap: 11px;

    text-decoration: none;

    flex-shrink: 0;
}

.nav-brand-icon {
    width: 44px;
    height: 44px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 13px;

    background:
        rgba(255, 255, 255, 0.12);

    border:
        1px solid
        rgba(255, 255, 255, 0.15);

    color: #FFFFFF;

    font-size: 19px;

    box-shadow:
        0 8px 22px
        rgba(0, 0, 0, 0.12);
}

.nav-brand-name {
    color: #FFFFFF;

    font-size: 19px;
    font-weight: 800;

    letter-spacing: -0.5px;
}

.nav-brand-name span {
    color: #C7D2C4;
}

.nav-links {
    margin: 0;
    padding: 0;

    display: flex;
    align-items: center;
    justify-content: center;

    gap: 30px;

    list-style: none;

    flex: 1;
}

.nav-links a {
    color:
        rgba(255, 255, 255, 0.68);

    text-decoration: none;

    font-size: 13px;
    font-weight: 500;

    transition: color 0.2s ease;
}

.nav-links a:hover {
    color: #FFFFFF;
}

.nav-actions {
    display: flex;
    align-items: center;

    gap: 10px;

    flex-shrink: 0;
}

.btn-ghost {
    padding:
        10px 20px;

    border:
        1px solid
        rgba(255, 255, 255, 0.24);

    border-radius:
        50px;

    color:
        #FFFFFF;

    text-decoration:
        none;

    font-size:
        12px;

    font-weight:
        650;

    transition:
        all 0.25s ease;
}

.btn-ghost:hover {
    background:
        rgba(255, 255, 255, 0.09);

    border-color:
        rgba(255, 255, 255, 0.45);

    color:
        #FFFFFF;
}

.btn-solid {
    padding:
        10px 22px;

    display:
        inline-flex;

    align-items:
        center;

    gap:
        7px;

    border-radius:
        50px;

    background:
        var(--latte);

    color:
        var(--peacock);

    text-decoration:
        none;

    font-size:
        12px;

    font-weight:
        750;

    box-shadow:
        0 8px 22px
        rgba(179, 166, 146, 0.22);

    transition:
        all 0.25s ease;
}

.btn-solid:hover {
    transform:
        translateY(-2px);

    background:
        #C4B8A5;

    color:
        var(--peacock);

    box-shadow:
        0 12px 28px
        rgba(179, 166, 146, 0.32);
}


/* =========================================================
   HERO
========================================================= */

.hero {
    min-height: 100vh;

    position: relative;

    display: flex;
    align-items: center;

    overflow: hidden;

    background:
        var(--peacock);
}

.hero-bg {
    position: absolute;
    inset: 0;

    background-image:
        url('https://images.unsplash.com/photo-1486325212027-8081e485255e?w=1920&q=80');

    background-size: cover;
    background-position: center;
}

.hero-overlay {
    position: absolute;
    inset: 0;

    background:
        linear-gradient(
            110deg,
            rgba(16, 47, 48, 0.98) 0%,
            rgba(16, 47, 48, 0.94) 42%,
            rgba(24, 63, 64, 0.78) 72%,
            rgba(39, 71, 70, 0.70) 100%
        );
}

.hero-inner {
    position: relative;

    z-index: 2;

    width: 100%;
    max-width: 1200px;

    margin: 0 auto;

    padding:
        135px 30px
        80px;
}

.hero-badge {
    margin-bottom: 27px;

    padding:
        8px 17px;

    display:
        inline-flex;

    align-items:
        center;

    gap:
        9px;

    border:
        1px solid
        rgba(221, 229, 220, 0.18);

    border-radius:
        50px;

    background:
        rgba(221, 229, 220, 0.08);

    backdrop-filter:
        blur(12px);

    color:
        #DDE5DC;

    font-size:
        11px;

    font-weight:
        650;

    letter-spacing:
        0.2px;
}

.live-dot {
    width:
        7px;

    height:
        7px;

    border-radius:
        50%;

    background:
        var(--latte);

    box-shadow:
        0 0 0 5px
        rgba(179, 166, 146, 0.10);

    animation:
        livepulse 1.8s infinite;
}

@keyframes livepulse {

    0%,
    100% {
        opacity: 1;
        transform: scale(1);
    }

    50% {
        opacity: 0.55;
        transform: scale(0.75);
    }
}

.hero h1 {
    margin-bottom:
        22px;

    color:
        #FFFFFF;

    font-size:
        clamp(44px, 5.6vw, 68px);

    font-weight:
        850;

    line-height:
        1.04;

    letter-spacing:
        -2.4px;
}

.hero h1 .g {
    background:
        linear-gradient(
            135deg,
            #DDE5DC,
            #B3A692
        );

    -webkit-background-clip:
        text;

    -webkit-text-fill-color:
        transparent;

    background-clip:
        text;
}

.hero-sub {
    max-width:
        535px;

    margin-bottom:
        18px;

    color:
        rgba(255, 255, 255, 0.63);

    font-size:
        15px;

    line-height:
        1.75;

    font-weight:
        400;
}

.hero-address {
    margin-bottom:
        38px;

    display:
        inline-flex;

    align-items:
        center;

    gap:
        8px;

    color:
        rgba(255, 255, 255, 0.44);

    font-size:
        11px;
}

.hero-address i,
.hero-address span {
    color:
        #C7D2C4;
}

.hero-btns {
    margin-bottom:
        52px;

    display:
        flex;

    gap:
        12px;

    flex-wrap:
        wrap;
}

.btn-hero-p {
    padding:
        15px 30px;

    display:
        inline-flex;

    align-items:
        center;

    gap:
        9px;

    border-radius:
        50px;

    background:
        var(--latte);

    color:
        var(--peacock);

    text-decoration:
        none;

    font-size:
        13px;

    font-weight:
        750;

    box-shadow:
        0 10px 28px
        rgba(179, 166, 146, 0.22);

    transition:
        all 0.3s ease;
}

.btn-hero-p:hover {
    transform:
        translateY(-3px);

    background:
        #C5B9A6;

    color:
        var(--peacock);

    box-shadow:
        0 15px 36px
        rgba(179, 166, 146, 0.32);
}

.btn-hero-s {
    padding:
        15px 30px;

    display:
        inline-flex;

    align-items:
        center;

    gap:
        9px;

    border:
        1px solid
        rgba(255, 255, 255, 0.20);

    border-radius:
        50px;

    background:
        rgba(255, 255, 255, 0.07);

    backdrop-filter:
        blur(10px);

    color:
        #FFFFFF;

    text-decoration:
        none;

    font-size:
        13px;

    font-weight:
        650;

    transition:
        all 0.3s ease;
}

.btn-hero-s:hover {
    transform:
        translateY(-3px);

    background:
        rgba(255, 255, 255, 0.12);

    border-color:
        rgba(255, 255, 255, 0.38);

    color:
        #FFFFFF;
}


/* HERO NUMBERS */

.hero-numbers {
    display:
        flex;

    flex-wrap:
        wrap;
}

.hero-num {
    margin-right:
        28px;

    padding-right:
        28px;

    border-right:
        1px solid
        rgba(255, 255, 255, 0.12);
}

.hero-num:last-child {
    margin-right:
        0;

    padding-right:
        0;

    border-right:
        none;
}

.hero-num .n {
    color:
        #FFFFFF;

    font-size:
        30px;

    font-weight:
        800;

    line-height:
        1;
}

.hero-num .l {
    margin-top:
        6px;

    color:
        rgba(255, 255, 255, 0.42);

    font-size:
        10px;

    font-weight:
        500;
}


/* =========================================================
   DASHBOARD PREVIEW
========================================================= */

.preview-card {
    padding:
        27px;

    border:
        1px solid
        rgba(255, 255, 255, 0.12);

    border-radius:
        22px;

    background:
        rgba(255, 255, 255, 0.07);

    backdrop-filter:
        blur(28px);

    box-shadow:
        0 28px 70px
        rgba(0, 0, 0, 0.25);
}

.pc-header {
    margin-bottom:
        20px;

    display:
        flex;

    align-items:
        center;

    justify-content:
        space-between;
}

.pc-title {
    color:
        #FFFFFF;

    font-size:
        12px;

    font-weight:
        700;
}

.pc-live {
    display:
        flex;

    align-items:
        center;

    gap:
        7px;

    color:
        #C7D2C4;

    font-size:
        10px;

    font-weight:
        600;
}

.pc-grid {
    margin-bottom:
        15px;

    display:
        grid;

    grid-template-columns:
        repeat(2, minmax(0, 1fr));

    gap:
        11px;
}

.pc-box {
    padding:
        17px;

    border-radius:
        14px;
}

.pc-box-1 {
    background:
        linear-gradient(
            135deg,
            #102F30,
            #274746
        );
}

.pc-box-2 {
    background:
        linear-gradient(
            135deg,
            #4F6150,
            #627460
        );
}

.pc-box-3 {
    background:
        rgba(179, 166, 146, 0.16);

    border:
        1px solid
        rgba(179, 166, 146, 0.24);
}

.pc-box-4 {
    background:
        rgba(221, 229, 220, 0.11);

    border:
        1px solid
        rgba(221, 229, 220, 0.17);
}

.pc-box-icon {
    margin-bottom:
        9px;

    color:
        #FFFFFF;

    font-size:
        17px;
}

.pc-box-num {
    color:
        #FFFFFF;

    font-size:
        22px;

    font-weight:
        800;
}

.pc-box-label {
    margin-top:
        3px;

    color:
        rgba(255, 255, 255, 0.52);

    font-size:
        9px;
}

.pc-alert {
    margin-bottom:
        11px;

    padding:
        13px 14px;

    display:
        flex;

    align-items:
        center;

    gap:
        11px;

    border:
        1px solid
        rgba(179, 166, 146, 0.20);

    border-radius:
        13px;

    background:
        rgba(179, 166, 146, 0.10);
}

.pc-alert-icon {
    width:
        35px;

    height:
        35px;

    min-width:
        35px;

    display:
        flex;

    align-items:
        center;

    justify-content:
        center;

    border-radius:
        10px;

    background:
        var(--latte);

    color:
        var(--peacock);

    font-size:
        14px;
}

.pc-alert-text strong {
    display:
        block;

    color:
        #FFFFFF;

    font-size:
        10px;

    font-weight:
        650;
}

.pc-alert-text span {
    color:
        rgba(255, 255, 255, 0.43);

    font-size:
        9px;
}

.pc-units {
    padding:
        13px 14px;

    border-radius:
        11px;

    background:
        rgba(255, 255, 255, 0.045);
}

.pc-units-label {
    margin-bottom:
        9px;

    color:
        rgba(255, 255, 255, 0.43);

    font-size:
        9px;
}

.pc-units-dots {
    display:
        flex;

    gap:
        5px;

    flex-wrap:
        wrap;
}

.unit-dot {
    width:
        27px;

    height:
        27px;

    display:
        flex;

    align-items:
        center;

    justify-content:
        center;

    border-radius:
        7px;

    color:
        #FFFFFF;

    font-size:
        9px;

    font-weight:
        700;
}

.unit-dot.occ {
    background:
        var(--sage);
}

.unit-dot.vac {
    border:
        1px solid
        rgba(255, 255, 255, 0.14);

    background:
        rgba(255, 255, 255, 0.07);

    color:
        rgba(255, 255, 255, 0.38);
}


/* =========================================================
   TICKER
========================================================= */

.ticker {
    padding:
        15px 0;

    overflow:
        hidden;

    background:
        var(--peacock);

    border-top:
        1px solid
        rgba(255, 255, 255, 0.06);

    border-bottom:
        1px solid
        rgba(255, 255, 255, 0.06);
}

.ticker-track {
    display:
        flex;

    gap:
        44px;

    white-space:
        nowrap;

    animation:
        ticker 25s linear infinite;
}

.ticker-item {
    display:
        flex;

    align-items:
        center;

    gap:
        9px;

    color:
        #C7D2C4;

    font-size:
        11px;

    font-weight:
        600;

    flex-shrink:
        0;
}

.ticker-item i {
    color:
        var(--latte);
}

.ticker-item em {
    color:
        #DDE5DC;

    font-style:
        normal;
}

@keyframes ticker {

    from {
        transform:
            translateX(0);
    }

    to {
        transform:
            translateX(-50%);
    }
}


/* =========================================================
   SHARED
========================================================= */

.wrap {
    width:
        100%;

    max-width:
        1200px;

    margin:
        0 auto;

    padding:
        0 30px;
}

.sec-label {
    margin-bottom:
        13px;

    display:
        inline-flex;

    align-items:
        center;

    gap:
        8px;

    color:
        var(--sage-dark);

    font-size:
        10px;

    font-weight:
        750;

    text-transform:
        uppercase;

    letter-spacing:
        2px;
}

.sec-label i {
    font-size:
        12px;
}

.sec-h {
    margin-bottom:
        16px;

    color:
        var(--peacock);

    font-size:
        clamp(32px, 4vw, 42px);

    font-weight:
        850;

    line-height:
        1.1;

    letter-spacing:
        -1.1px;
}

.sec-h .g {
    color:
        var(--sage);

    background:
        none;

    -webkit-text-fill-color:
        initial;
}

.sec-p {
    max-width:
        500px;

    color:
        var(--text-medium);

    font-size:
        13px;

    line-height:
        1.75;
}


/* =========================================================
   ABOUT
========================================================= */

.about-section {
    padding:
        115px 0;

    background:
        var(--snow);
}

.about-img {
    position:
        relative;

    overflow:
        hidden;

    border-radius:
        22px;

    box-shadow:
        0 20px 50px
        rgba(16, 47, 48, 0.10);
}

.about-img img {
    width:
        100%;

    height:
        480px;

    display:
        block;

    object-fit:
        cover;

    transition:
        transform 0.5s ease;
}

.about-img:hover img {
    transform:
        scale(1.03);
}

.about-img-overlay {
    position:
        absolute;

    inset:
        0;

    background:
        linear-gradient(
            180deg,
            transparent 48%,
            rgba(16, 47, 48, 0.88)
        );
}

.about-card {
    position:
        absolute;

    left:
        23px;

    right:
        23px;

    bottom:
        23px;

    padding:
        17px 19px;

    display:
        flex;

    align-items:
        center;

    gap:
        13px;

    border:
        1px solid
        rgba(255, 255, 255, 0.12);

    border-radius:
        15px;

    background:
        rgba(16, 47, 48, 0.88);

    backdrop-filter:
        blur(15px);
}

.about-card-icon {
    width:
        44px;

    height:
        44px;

    min-width:
        44px;

    display:
        flex;

    align-items:
        center;

    justify-content:
        center;

    border-radius:
        12px;

    background:
        var(--latte);

    color:
        var(--peacock);

    font-size:
        17px;
}

.about-card-text strong {
    display:
        block;

    color:
        #FFFFFF;

    font-size:
        13px;

    font-weight:
        700;
}

.about-card-text span {
    color:
        #C7D2C4;

    font-size:
        10px;
}

.about-content {
    padding-left:
        48px;
}

.about-list {
    margin:
        30px 0 0;

    padding:
        0;

    list-style:
        none;
}

.about-list li {
    padding:
        16px 0;

    display:
        flex;

    align-items:
        flex-start;

    gap:
        14px;

    border-bottom:
        1px solid
        var(--border);
}

.about-list li:last-child {
    border-bottom:
        none;
}

.al-icon {
    width:
        42px;

    height:
        42px;

    min-width:
        42px;

    display:
        flex;

    align-items:
        center;

    justify-content:
        center;

    border-radius:
        12px;

    background:
        var(--sage-soft);

    color:
        var(--sage-dark);

    font-size:
        16px;
}

.al-text strong {
    margin-bottom:
        4px;

    display:
        block;

    color:
        var(--peacock);

    font-size:
        13px;

    font-weight:
        700;
}

.al-text span {
    color:
        var(--text-medium);

    font-size:
        11px;

    line-height:
        1.6;
}


/* =========================================================
   FEATURES
========================================================= */

.feat-section {
    position:
        relative;

    padding:
        115px 0;

    background:
        var(--page);
}

.feat-section::before {
    content:
        '';

    position:
        absolute;

    top:
        0;

    left:
        50%;

    width:
        500px;

    height:
        1px;

    transform:
        translateX(-50%);

    background:
        linear-gradient(
            90deg,
            transparent,
            rgba(98, 116, 96, 0.35),
            transparent
        );
}

.feat-grid {
    margin-top:
        55px;

    display:
        grid;

    grid-template-columns:
        repeat(3, minmax(0, 1fr));

    gap:
        17px;
}

.feat-card {
    position:
        relative;

    padding:
        27px;

    overflow:
        hidden;

    border:
        1px solid
        var(--border);

    border-radius:
        18px;

    background:
        rgba(255, 255, 255, 0.78);

    transition:
        all 0.35s ease;
}

.feat-card::before {
    content:
        '';

    position:
        absolute;

    top:
        0;

    left:
        0;

    right:
        0;

    height:
        3px;

    background:
        linear-gradient(
            90deg,
            var(--sage),
            var(--latte)
        );

    transform:
        scaleX(0);

    transform-origin:
        left;

    transition:
        transform 0.35s ease;
}

.feat-card:hover {
    transform:
        translateY(-6px);

    border-color:
        #C8D2C6;

    background:
        #FFFFFF;

    box-shadow:
        0 18px 42px
        rgba(16, 47, 48, 0.10);
}

.feat-card:hover::before {
    transform:
        scaleX(1);
}

.feat-icon {
    width:
        52px;

    height:
        52px;

    margin-bottom:
        18px;

    display:
        flex;

    align-items:
        center;

    justify-content:
        center;

    border:
        1px solid
        #D5DED3;

    border-radius:
        14px;

    background:
        var(--sage-soft);

    color:
        var(--sage-dark);

    font-size:
        20px;

    transition:
        all 0.3s ease;
}

.feat-card:hover .feat-icon {
    border-color:
        transparent;

    background:
        var(--peacock);

    color:
        #FFFFFF;
}

.feat-card h4 {
    margin-bottom:
        9px;

    color:
        var(--peacock);

    font-size:
        14px;

    font-weight:
        750;
}

.feat-card p {
    margin:
        0;

    color:
        var(--text-medium);

    font-size:
        11px;

    line-height:
        1.68;
}


/* =========================================================
   STATS
========================================================= */

.stats-section {
    position:
        relative;

    padding:
        75px 0;

    overflow:
        hidden;

    background:
        linear-gradient(
            135deg,
            var(--peacock),
            #274746
        );
}

.stats-section::before {
    content:
        '';

    position:
        absolute;

    width:
        420px;

    height:
        420px;

    top:
        -170px;

    right:
        -100px;

    border-radius:
        50%;

    background:
        radial-gradient(
            circle,
            rgba(179, 166, 146, 0.14),
            transparent 68%
        );
}

.stats-grid {
    position:
        relative;

    z-index:
        1;

    display:
        grid;

    grid-template-columns:
        repeat(4, minmax(0, 1fr));

    gap:
        35px;
}

.stat-box {
    text-align:
        center;
}

.stat-box .big {
    color:
        #FFFFFF;

    font-size:
        clamp(32px, 4vw, 48px);

    font-weight:
        850;

    line-height:
        1;

    background:
        none;

    -webkit-text-fill-color:
        initial;
}

.stat-box .lbl {
    margin-top:
        8px;

    color:
        #C7D2C4;

    font-size:
        11px;

    font-weight:
        500;
}


/* =========================================================
   HOW IT WORKS
========================================================= */

.how-section {
    padding:
        115px 0;

    background:
        var(--snow);
}

.how-grid {
    position:
        relative;

    margin-top:
        55px;

    display:
        grid;

    grid-template-columns:
        repeat(4, minmax(0, 1fr));

    gap:
        28px;
}

.how-grid::before {
    content:
        '';

    position:
        absolute;

    top:
        34px;

    left:
        10%;

    right:
        10%;

    height:
        1px;

    background:
        linear-gradient(
            90deg,
            transparent,
            rgba(98, 116, 96, 0.30),
            transparent
        );
}

.how-step {
    position:
        relative;

    z-index:
        1;

    text-align:
        center;
}

.how-circle {
    width:
        68px;

    height:
        68px;

    margin:
        0 auto 18px;

    display:
        flex;

    align-items:
        center;

    justify-content:
        center;

    border:
        1px solid
        #C8D2C6;

    border-radius:
        50%;

    background:
        var(--snow);

    color:
        var(--sage-dark);

    font-size:
        21px;

    transition:
        all 0.35s ease;
}

.how-step:hover .how-circle {
    transform:
        scale(1.08);

    border-color:
        var(--peacock);

    background:
        var(--peacock);

    color:
        #FFFFFF;

    box-shadow:
        0 12px 28px
        rgba(16, 47, 48, 0.18);
}

.how-step h5 {
    margin-bottom:
        7px;

    color:
        var(--peacock);

    font-size:
        13px;

    font-weight:
        750;
}

.how-step p {
    color:
        var(--text-medium);

    font-size:
        11px;

    line-height:
        1.62;
}


/* =========================================================
   CTA
========================================================= */

.cta-section {
    padding:
        115px 0;

    text-align:
        center;

    background:
        var(--page);
}

.cta-wrap {
    max-width:
        700px;

    margin:
        0 auto;
}

.cta-icon {
    width:
        90px;

    height:
        90px;

    margin:
        0 auto 27px;

    display:
        flex;

    align-items:
        center;

    justify-content:
        center;

    border:
        1px solid
        #D5DED3;

    border-radius:
        50%;

    background:
        var(--sage-soft);

    color:
        var(--sage-dark);

    font-size:
        34px;
}

.cta-section h2 {
    margin-bottom:
        15px;

    color:
        var(--peacock);

    font-size:
        clamp(34px, 5vw, 48px);

    font-weight:
        850;

    line-height:
        1.08;

    letter-spacing:
        -1.4px;
}

/* Override old inline gradient */
.cta-section h2 span {
    background:
        none !important;

    color:
        var(--sage) !important;

    -webkit-text-fill-color:
        var(--sage) !important;
}

.cta-section p {
    margin-bottom:
        35px;

    color:
        var(--text-medium);

    font-size:
        13px;

    line-height:
        1.75;
}

.cta-btns {
    display:
        flex;

    justify-content:
        center;

    gap:
        12px;

    flex-wrap:
        wrap;
}

/* CTA buttons need dark version */
.cta-section .btn-hero-p {
    background:
        var(--peacock);

    color:
        #FFFFFF;

    box-shadow:
        0 10px 25px
        rgba(16, 47, 48, 0.16);
}

.cta-section .btn-hero-p:hover {
    background:
        var(--peacock-soft);

    color:
        #FFFFFF;
}

.cta-section .btn-hero-s {
    border:
        1px solid
        var(--border);

    background:
        #FFFFFF;

    color:
        var(--peacock);
}

.cta-section .btn-hero-s:hover {
    border-color:
        var(--sage);

    background:
        var(--sage-soft);

    color:
        var(--peacock);
}


/* =========================================================
   FOOTER
========================================================= */

footer {
    padding:
        68px 0 28px;

    background:
        var(--peacock);

    border-top:
        1px solid
        rgba(255, 255, 255, 0.06);
}

.footer-grid {
    margin-bottom:
        45px;

    display:
        grid;

    grid-template-columns:
        1.8fr 1fr 1fr;

    gap:
        55px;
}

.footer-brand-row {
    margin-bottom:
        13px;

    display:
        flex;

    align-items:
        center;

    gap:
        10px;
}

.footer-brand-icon {
    width:
        38px;

    height:
        38px;

    display:
        flex;

    align-items:
        center;

    justify-content:
        center;

    border-radius:
        10px;

    background:
        rgba(255, 255, 255, 0.10);

    border:
        1px solid
        rgba(255, 255, 255, 0.12);

    color:
        #FFFFFF;

    font-size:
        15px;
}

.footer-brand-name {
    color:
        #FFFFFF;

    font-size:
        17px;

    font-weight:
        800;
}

.footer-desc {
    margin-bottom:
        17px;

    color:
        rgba(255, 255, 255, 0.43);

    font-size:
        11px;

    line-height:
        1.75;
}

.footer-addr {
    display:
        flex;

    align-items:
        flex-start;

    gap:
        8px;

    color:
        rgba(255, 255, 255, 0.43);

    font-size:
        11px;
}

.footer-addr i {
    color:
        var(--latte);
}

.footer-col-title {
    margin-bottom:
        17px;

    color:
        #FFFFFF;

    font-size:
        10px;

    font-weight:
        750;

    text-transform:
        uppercase;

    letter-spacing:
        1.7px;
}

.footer-links {
    margin:
        0;

    padding:
        0;

    list-style:
        none;
}

.footer-links li {
    margin-bottom:
        9px;
}

.footer-links a {
    color:
        rgba(255, 255, 255, 0.42);

    text-decoration:
        none;

    font-size:
        11px;

    transition:
        color 0.2s ease;
}

.footer-links a:hover {
    color:
        #DDE5DC;
}

.footer-bottom {
    padding-top:
        23px;

    display:
        flex;

    align-items:
        center;

    justify-content:
        space-between;

    gap:
        20px;

    border-top:
        1px solid
        rgba(255, 255, 255, 0.07);
}

.footer-bottom p {
    margin:
        0;

    color:
        rgba(255, 255, 255, 0.28);

    font-size:
        10px;
}

.footer-bottom span {
    color:
        #C7D2C4;
}


/* =========================================================
   BACK TO TOP
========================================================= */

.back-to-top {
    position:
        fixed;

    right:
        24px;

    bottom:
        24px;

    z-index:
        998;

    width:
        44px;

    height:
        44px;

    display:
        flex;

    align-items:
        center;

    justify-content:
        center;

    border-radius:
        50%;

    background:
        var(--peacock);

    color:
        #FFFFFF;

    text-decoration:
        none;

    font-size:
        16px;

    box-shadow:
        0 10px 25px
        rgba(16, 47, 48, 0.22);

    opacity:
        0;

    visibility:
        hidden;

    transition:
        all 0.3s ease;
}

.back-to-top.show {
    opacity:
        1;

    visibility:
        visible;
}

.back-to-top:hover {
    transform:
        translateY(-4px);

    background:
        var(--sage-dark);

    color:
        #FFFFFF;
}


/* =========================================================
   REVEAL
========================================================= */

.reveal {
    opacity:
        0;

    transform:
        translateY(25px);

    transition:
        opacity 0.7s ease,
        transform 0.7s ease;
}

.reveal.show {
    opacity:
        1;

    transform:
        translateY(0);
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 991px) {

    .hero h1 {
        font-size:
            48px;
    }

    .feat-grid {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }

    .stats-grid {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }

    .how-grid {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }

    .footer-grid {
        grid-template-columns:
            1fr 1fr;
    }

    .about-content {
        margin-top:
            35px;

        padding-left:
            0;
    }
}


@media (max-width: 820px) {

    .nav-links {
        display:
            none;
    }
}


@media (max-width: 767px) {

    .nav-inner {
        padding:
            0 18px;
    }

    .nav-brand-name {
        font-size:
            16px;
    }

    .nav-brand-icon {
        width:
            39px;

        height:
            39px;
    }

    .btn-ghost {
        padding:
            8px 14px;
    }

    .btn-solid {
        padding:
            8px 15px;
    }

    .hero-inner {
        padding:
            120px 20px
            65px;
    }

    .hero h1 {
        font-size:
            39px;

        letter-spacing:
            -1.3px;
    }

    .hero-sub {
        font-size:
            13px;
    }

    .hero-num {
        margin-right:
            17px;

        padding-right:
            17px;
    }

    .hero-num .n {
        font-size:
            24px;
    }

    .preview-card {
        padding:
            20px;
    }

    .feat-grid {
        grid-template-columns:
            1fr;
    }

    .how-grid {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }

    .how-grid::before {
        display:
            none;
    }

    .footer-grid {
        grid-template-columns:
            1fr;

        gap:
            30px;
    }

    .footer-bottom {
        align-items:
            flex-start;

        flex-direction:
            column;
    }

    .sec-h {
        font-size:
            31px;
    }

    .cta-section h2 {
        font-size:
            35px;
    }
}


@media (max-width: 520px) {

    .nav-brand-name {
        display:
            none;
    }

    .nav-actions {
        gap:
            6px;
    }

    .btn-ghost,
    .btn-solid {
        font-size:
            10px;
    }

    .hero h1 {
        font-size:
            34px;
    }

    .hero-btns {
        flex-direction:
            column;
    }

    .btn-hero-p,
    .btn-hero-s {
        width:
            100%;

        justify-content:
            center;
    }

    .hero-numbers {
        display:
            grid;

        grid-template-columns:
            repeat(2, 1fr);

        gap:
            20px;
    }

    .hero-num {
        margin:
            0;

        padding:
            0;

        border-right:
            none;
    }

    .pc-grid {
        grid-template-columns:
            1fr;
    }

    .stats-grid {
        grid-template-columns:
            1fr 1fr;

        gap:
            28px 15px;
    }

    .how-grid {
        grid-template-columns:
            1fr;
    }

    .about-img img {
        height:
            390px;
    }

    .about-card {
        left:
            15px;

        right:
            15px;

        bottom:
            15px;
    }
}
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar" id="mainNav">
    <div class="nav-inner">
        <a href="index.php" class="nav-brand">
            <div class="nav-brand-icon"><i class="bi bi-building"></i></div>
            <span class="nav-brand-name">Apartment <span>Hub</span></span>
        </a>
        <ul class="nav-links">
            <li><a href="#about">About</a></li>
            <li><a href="#features">Features</a></li>
            <li><a href="#how">How it Works</a></li>
            <li><a href="#contact">Contact</a></li>
        </ul>
        <div class="nav-actions">
            <a href="login.php" class="btn-ghost">Sign In</a>
            <a href="register.php" class="btn-solid">Register <i class="bi bi-arrow-right"></i></a>
        </div>
    </div>
</nav>

<!-- HERO -->
<section class="hero">
    <div class="hero-bg"></div>
    <div class="hero-overlay"></div>
    <div class="hero-inner">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <div class="hero-badge">
                    <div class="live-dot"></div>
                    Smart Apartment Management System
                </div>
                <h1>
                    Smart Living<br>
                    Starts at<br>
                    <span class="g">Apartment Hub</span>
                </h1>
                <p class="hero-sub">
                    Managing 10 families, 10 units, and 34+ members — all from one powerful platform in Nawalapitiya.
                </p>
                <div class="hero-address">
                    <i class="bi bi-geo-alt"></i>
                    <span>22/11 Soysakella Road, Nawalapitiya, Sri Lanka</span>
                </div>
                <div class="hero-btns">
                    <a href="register.php" class="btn-hero-p">
                        <i class="bi bi-house-door"></i> Register as Resident
                    </a>
                    <a href="login.php" class="btn-hero-s">
                        <i class="bi bi-shield-lock"></i> Sign In
                    </a>
                </div>
                <div class="hero-numbers">
                    <div class="hero-num">
                        <div class="n">10</div>
                        <div class="l">Family Units</div>
                    </div>
                    <div class="hero-num">
                        <div class="n">34+</div>
                        <div class="l">Members</div>
                    </div>
                    <div class="hero-num">
                        <div class="n">12</div>
                        <div class="l">Features</div>
                    </div>
                    <div class="hero-num">
                        <div class="n">24/7</div>
                        <div class="l">Emergency</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="preview-card">
                    <div class="pc-header">
                        <span class="pc-title">
                            <i class="bi bi-speedometer2 me-1"></i> Apartment Hub
                        </span>
                        <span class="pc-live">
                            <div class="live-dot"></div> Live
                        </span>
                    </div>
                    <div class="pc-grid">
                        <div class="pc-box pc-box-1">
                            <div class="pc-box-icon"><i class="bi bi-people"></i></div>
                            <div class="pc-box-num">34+</div>
                            <div class="pc-box-label">Total Members</div>
                        </div>
                        <div class="pc-box pc-box-2">
                            <div class="pc-box-icon"><i class="bi bi-house-door"></i></div>
                            <div class="pc-box-num">10</div>
                            <div class="pc-box-label">Family Units</div>
                        </div>
                        <div class="pc-box pc-box-3">
                            <div class="pc-box-icon"><i class="bi bi-cash-coin"></i></div>
                            <div class="pc-box-num">Rs.220,000</div>
                            <div class="pc-box-label">Monthly Rent</div>
                        </div>
                        <div class="pc-box pc-box-4">
                            <div class="pc-box-icon"><i class="bi bi-p-circle"></i></div>
                            <div class="pc-box-num">10</div>
                            <div class="pc-box-label">Parking Slots</div>
                        </div>
                    </div>
                    <div class="pc-alert">
                        <div class="pc-alert-icon">
                            <i class="bi bi-bell"></i>
                        </div>
                        <div class="pc-alert-text">
                            <strong>Rent Due Reminder — All Residents</strong>
                            <span>Monthly rent due on 30th · Sent by Admin</span>
                        </div>
                    </div>
                    <div class="pc-units">
                        <div class="pc-units-label">Unit Status — All 10 Units</div>
                        <div class="pc-units-dots">
                            <div class="unit-dot occ">01</div>
                            <div class="unit-dot occ">02</div>
                            <div class="unit-dot occ">03</div>
                            <div class="unit-dot occ">04</div>
                            <div class="unit-dot occ">05</div>
                            <div class="unit-dot occ">06</div>
                            <div class="unit-dot occ">07</div>
                            <div class="unit-dot occ">08</div>
                            <div class="unit-dot vac">09</div>
                            <div class="unit-dot vac">10</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- TICKER -->
<div class="ticker">
    <div class="ticker-track">
        <div class="ticker-item"><i class="bi bi-cash-coin"></i> <em>Rent Management</em></div>
        <div class="ticker-item"><i class="bi bi-lightning-charge"></i> <em>Utility Bills</em></div>
        <div class="ticker-item"><i class="bi bi-chat-left-text"></i> <em>Complaints</em></div>
        <div class="ticker-item"><i class="bi bi-tools"></i> <em>Maintenance</em></div>
        <div class="ticker-item"><i class="bi bi-p-circle"></i> <em>Parking</em></div>
        <div class="ticker-item"><i class="bi bi-exclamation-triangle"></i> <em>Emergency Alerts</em></div>
        <div class="ticker-item"><i class="bi bi-bell"></i> <em>Notifications</em></div>
        <div class="ticker-item"><i class="bi bi-person"></i> <em>Resident Portal</em></div>
        <div class="ticker-item"><i class="bi bi-speedometer2"></i> <em>Admin Dashboard</em></div>
        <div class="ticker-item"><i class="bi bi-building"></i> <em>Unit Management</em></div>
        <div class="ticker-item"><i class="bi bi-people"></i> <em>10 Families</em></div>
        <div class="ticker-item"><i class="bi bi-geo-alt"></i> <em>Nawalapitiya</em></div>
        <div class="ticker-item"><i class="bi bi-cash-coin"></i> <em>Rent Management</em></div>
        <div class="ticker-item"><i class="bi bi-lightning-charge"></i> <em>Utility Bills</em></div>
        <div class="ticker-item"><i class="bi bi-chat-left-text"></i> <em>Complaints</em></div>
        <div class="ticker-item"><i class="bi bi-tools"></i> <em>Maintenance</em></div>
        <div class="ticker-item"><i class="bi bi-p-circle"></i> <em>Parking</em></div>
        <div class="ticker-item"><i class="bi bi-exclamation-triangle"></i> <em>Emergency Alerts</em></div>
        <div class="ticker-item"><i class="bi bi-bell"></i> <em>Notifications</em></div>
        <div class="ticker-item"><i class="bi bi-person"></i> <em>Resident Portal</em></div>
        <div class="ticker-item"><i class="bi bi-speedometer2"></i> <em>Admin Dashboard</em></div>
        <div class="ticker-item"><i class="bi bi-building"></i> <em>Unit Management</em></div>
        <div class="ticker-item"><i class="bi bi-people"></i> <em>10 Families</em></div>
        <div class="ticker-item"><i class="bi bi-geo-alt"></i> <em>Nawalapitiya</em></div>
    </div>
</div>

<!-- ABOUT -->
<section class="about-section" id="about">
    <div class="wrap">
        <div class="row align-items-center">
            <div class="col-lg-6 reveal">
                <div class="about-img">
                    <img src="https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?w=900&q=80" alt="Apartment Building">
                    <div class="about-img-overlay"></div>
                    <div class="about-card">
                        <div class="about-card-icon"><i class="bi bi-building"></i></div>
                        <div class="about-card-text">
                            <strong>Apartment Hub · Nawalapitiya</strong>
                            <span>10 Units · 10 Families · 34+ Members</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 reveal">
                <div class="about-content">
                    <div class="sec-label"><i class="bi bi-info-circle"></i> About This System</div>
                    <h2 class="sec-h">Built for a <span class="g">real</span><br>family apartment</h2>
                    <p class="sec-p">This system was built specifically for Apartment Hub — a 10-unit residential building in Nawalapitiya, Sri Lanka. Managed by the building owner, it serves 10 families and 34+ members.</p>
                    <ul class="about-list">
                        <li>
                            <div class="al-icon"><i class="bi bi-person-badge"></i></div>
                            <div class="al-text">
                                <strong>Admin — Building Owner</strong>
                                <span>Full control over units, residents, rent, bills, complaints, parking and emergency alerts.</span>
                            </div>
                        </li>
                        <li>
                            <div class="al-icon"><i class="bi bi-house-door"></i></div>
                            <div class="al-text">
                                <strong>10 Residential Units</strong>
                                <span>Units 2, 5, 8 — Rs.15,000/month. All other units — Rs.25,000/month. Due on 30th every month.</span>
                            </div>
                        </li>
                        <li>
                            <div class="al-icon"><i class="bi bi-people"></i></div>
                            <div class="al-text">
                                <strong>10 Families · 34+ Members</strong>
                                <span>Each family gets their own resident account to view rent, bills, complaints and submit emergency alerts.</span>
                            </div>
                        </li>
                        <li>
                            <div class="al-icon"><i class="bi bi-p-circle"></i></div>
                            <div class="al-text">
                                <strong>10 Parking Slots (P1–P10)</strong>
                                <span>Each family is assigned a dedicated parking slot managed through the admin portal.</span>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FEATURES -->
<section class="feat-section" id="features">
    <div class="wrap">
        <div class="row align-items-end">
            <div class="col-lg-6">
                <div class="sec-label"><i class="bi bi-stars"></i> System Features</div>
                <h2 class="sec-h">Everything managed<br>in one <span class="g">platform</span></h2>
            </div>
            <div class="col-lg-6">
                <p class="sec-p">9 powerful modules built for both the admin and residents of Apartment Hub, Nawalapitiya.</p>
            </div>
        </div>
        <div class="feat-grid reveal">
            <div class="feat-card">
                <div class="feat-icon"><i class="bi bi-cash-coin"></i></div>
                <h4>Rent Management</h4>
                <p>Track monthly rent for all 10 units. Mark payments as paid, pending, or overdue. Rs.15K and Rs.25K tiers managed automatically.</p>
            </div>
            <div class="feat-card">
                <div class="feat-icon"><i class="bi bi-lightning-charge"></i></div>
                <h4>Utility Bills</h4>
                <p>Manage water and electricity bills per unit every month. Track paid and unpaid bills with ease.</p>
            </div>
            <div class="feat-card">
                <div class="feat-icon"><i class="bi bi-chat-left-text"></i></div>
                <h4>Complaints</h4>
                <p>Residents submit complaints directly. Admin views and updates status from pending to in progress to completed.</p>
            </div>
            <div class="feat-card">
                <div class="feat-icon"><i class="bi bi-tools"></i></div>
                <h4>Maintenance</h4>
                <p>Log maintenance requests, assign a worker, and track progress until the issue is fully resolved.</p>
            </div>
            <div class="feat-card">
                <div class="feat-icon"><i class="bi bi-exclamation-triangle"></i></div>
                <h4>Emergency Alerts</h4>
                <p>One-tap emergency SOS button for residents. Admin sees alerts instantly with resident name and unit.</p>
            </div>
            <div class="feat-card">
                <div class="feat-icon"><i class="bi bi-p-circle"></i></div>
                <h4>Parking (P1–P10)</h4>
                <p>10 parking slots assigned to 10 families. Admin assigns, unassigns, and tracks all slots visually.</p>
            </div>
            <div class="feat-card">
                <div class="feat-icon"><i class="bi bi-bell"></i></div>
                <h4>Notifications</h4>
                <p>Admin sends rent reminders, bill notices, and announcements to one resident or everyone at once.</p>
            </div>
            <div class="feat-card">
                <div class="feat-icon"><i class="bi bi-person-circle"></i></div>
                <h4>Resident Portal</h4>
                <p>Each family logs in to view their rent, bills, complaints, parking slot and notifications privately.</p>
            </div>
            <div class="feat-card">
                <div class="feat-icon"><i class="bi bi-speedometer2"></i></div>
                <h4>Admin Dashboard</h4>
                <p>Live overview of all units, residents, rent collection, pending bills, and emergency alerts in one view.</p>
            </div>
        </div>
    </div>
</section>

<!-- STATS -->
<section class="stats-section">
    <div class="wrap">
        <div class="stats-grid reveal">
            <div class="stat-box">
                <div class="big">10</div>
                <div class="lbl">Residential Units</div>
            </div>
            <div class="stat-box">
                <div class="big">34+</div>
                <div class="lbl">Family Members</div>
            </div>
            <div class="stat-box">
                <div class="big">Rs.220,000</div>
                <div class="lbl">Monthly Rent Total</div>
            </div>
            <div class="stat-box">
                <div class="big">12</div>
                <div class="lbl">System Modules</div>
            </div>
        </div>
    </div>
</section>

<!-- HOW IT WORKS -->
<section class="how-section" id="how">
    <div class="wrap">
        <div class="text-center">
            <div class="sec-label" style="justify-content:center">
                <i class="bi bi-signpost-2"></i> Simple Process
            </div>
            <h2 class="sec-h text-center">How it <span class="g">works</span></h2>
            <p class="sec-p text-center mx-auto" style="max-width:420px">
                Getting started takes less than 2 minutes for any resident.
            </p>
        </div>
        <div class="how-grid reveal">
            <div class="how-step">
                <div class="how-circle"><i class="bi bi-pencil-square"></i></div>
                <h5>Register</h5>
                <p>Create your account with your name, email, phone, moving date and unit number.</p>
            </div>
            <div class="how-step">
                <div class="how-circle"><i class="bi bi-shield-lock"></i></div>
                <h5>Login</h5>
                <p>Sign in securely. System detects your role and sends you to the right dashboard.</p>
            </div>
            <div class="how-step">
                <div class="how-circle"><i class="bi bi-eye"></i></div>
                <h5>View Your Info</h5>
                <p>See your rent, bills, parking slot, complaints, and notifications in one place.</p>
            </div>
            <div class="how-step">
                <div class="how-circle"><i class="bi bi-check-circle"></i></div>
                <h5>Stay Connected</h5>
                <p>Get notified by admin, submit requests, and send emergency alerts anytime.</p>
            </div>
        </div>
    </div>
</section>

<!-- CTA -->
<section class="cta-section">
    <div class="wrap">
        <div class="cta-wrap reveal">
            <div class="cta-icon"><i class="bi bi-building"></i></div>
            <h2>Ready to get<br>
                <span style="background:linear-gradient(135deg,#C18DB4,#87A7D0);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text">
                    started?
                </span>
            </h2>
            <p>Apartment Hub is already set up for all 10 families at 22/1 Soysakelle Road, Nawalapitiya. Register your account and get instant access.</p>
            <div class="cta-btns">
                <a href="register.php" class="btn-hero-p">
                    <i class="bi bi-house-door"></i> Register as Resident
                </a>
                <a href="login.php" class="btn-hero-s">
                    <i class="bi bi-shield-lock"></i> Sign In
                </a>
            </div>
        </div>
    </div>
</section>

<!-- FOOTER -->
<footer id="contact">
    <div class="wrap">
        <div class="footer-grid">
            <div>
                <div class="footer-brand-row">
                    <div class="footer-brand-icon"><i class="bi bi-building"></i></div>
                    <span class="footer-brand-name">Apartment Hub</span>
                </div>
                <p class="footer-desc">A dedicated apartment management system for 10 families at Soysakella Road, Nawalapitiya.</p>
                <p class="footer-addr">
                    <i class="bi bi-geo-alt"></i> 22/1 Soysakelle Road, Nawalapitiya, Sri Lanka
                </p>
            </div>
            <div>
                <p class="footer-col-title">Quick Access</p>
                <ul class="footer-links">
                    <li><a href="login.php">Admin Login</a></li>
                    <li><a href="register.php">Resident Register</a></li>
                    <li><a href="#features">Features</a></li>
                    <li><a href="#how">How it Works</a></li>
                    <li><a href="#about">About</a></li>
                </ul>
            </div>
            <div>
                <p class="footer-col-title">System Modules</p>
                <ul class="footer-links">
                    <li><a href="#features">Unit Management</a></li>
                    <li><a href="#features">Resident Management</a></li>
                    <li><a href="#features">Rent Management</a></li>
                    <li><a href="#features">Utility Bills</a></li>
                    <li><a href="#features">Complaints & Maintenance</a></li>
                    <li><a href="#features">Parking (P1–P10)</a></li>
                    <li><a href="#features">Emergency Alerts</a></li>
                    <li><a href="#features">Notifications</a></li>
                    <li><a href="#features">Announcements</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>© 2026 <span>Apartment Hub</span> · 22/11 Soysakella Road, Nawalapitiya</p>
            
        </div>
    </div>
</footer>

<!-- BACK TO TOP -->
<a href="#" class="back-to-top" id="backToTop">
    <i class="bi bi-arrow-up"></i>
</a>

<script>
// Navbar scroll effect
window.addEventListener('scroll', () => {
    document.getElementById('mainNav').classList.toggle('scrolled', window.scrollY > 60);
    document.getElementById('backToTop').classList.toggle('show', window.scrollY > 600);
});

// Scroll reveal animations
const observer = new IntersectionObserver((entries) => {
    entries.forEach(e => {
        if(e.isIntersecting) e.target.classList.add('show');
    });
}, { threshold: 0.1 });
document.querySelectorAll('.reveal').forEach(el => observer.observe(el));
</script>
</body>
</html>