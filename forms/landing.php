<?php
require_once __DIR__ . '/../config/applicant-session.php';
if ($_SESSION['logged'] ?? false) { header('Location: dashboard.php'); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Apply to The Campus Headliner, SLSU-Sogod Campus's official student publication.">
    <title>The Campus Headliner | Applications</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --ink:#0f172a;
            --navy:#0b1f3a;
            --paper:#fff;
            --white:#fff;
            --line:#dfe5ec;
            --muted:#64748b;
            --accent:#2563eb;
        }
        * { box-sizing:border-box; margin:0; }
        html { scroll-behavior:smooth; }
        body {
            min-width:320px;
            overflow-x:hidden;
            background:var(--paper);
            color:var(--ink);
            font-family:"DM Sans",Arial,sans-serif;
            -webkit-font-smoothing:antialiased;
        }
        a { color:inherit; text-decoration:none; }
        a:focus-visible, button:focus-visible { outline:3px solid #a8beff; outline-offset:4px; }
        .container { width:min(1240px,calc(100% - 64px)); margin-inline:auto; }

        .site-header {
            position:absolute;
            z-index:20;
            width:100%;
            color:var(--white);
        }
        .nav {
            min-height:92px;
            display:flex;
            align-items:center;
            justify-content:space-between;
            border-bottom:1px solid rgba(255,255,255,.22);
        }
        .brand { display:flex; align-items:center; gap:12px; max-width:310px; }
        .brand img { width:44px; height:44px; object-fit:contain; }
        .brand-name { font-size:.88rem; font-weight:700; line-height:1.15; }
        .brand-name span { display:block; margin-top:5px; font-size:.67rem; font-weight:400; opacity:.72; }
        .nav-actions { display:flex; align-items:center; gap:6px; }
        .nav-link {
            min-height:42px;
            display:inline-flex;
            align-items:center;
            padding:10px 13px;
            font-size:.82rem;
            font-weight:600;
        }
        .nav-link:not(.nav-cta):hover { opacity:.68; }
        .nav-cta {
            border:1px solid rgba(255,255,255,.55);
            border-radius:999px;
            padding-inline:17px;
        }

        .hero {
            min-height:620px;
            display:flex;
            align-items:center;
            position:relative;
            overflow:hidden;
            background:var(--navy);
            color:var(--white);
        }
        .hero-carousel {
            position:absolute;
            inset:0;
            z-index:0;
        }
        .hero-carousel-image {
            width:100%;
            height:100%;
            display:block;
            object-fit:cover;
            object-position:center 42%;
            opacity:.62;
            transition:opacity .24s ease;
        }
        .hero-carousel-image.is-changing { opacity:.18; }
        .hero-carousel-shade {
            position:absolute;
            inset:0;
            background:linear-gradient(90deg,rgba(7,20,40,.76),rgba(7,20,40,.64) 50%,rgba(7,20,40,.76));
        }
        .hero::after {
            content:"";
            position:absolute;
            z-index:1;
            width:520px;
            height:520px;
            right:-150px;
            top:-210px;
            border:1px solid rgba(255,255,255,.12);
            border-radius:50%;
            box-shadow:0 0 0 70px rgba(255,255,255,.025),0 0 0 140px rgba(255,255,255,.018);
        }
        .hero-inner {
            position:relative;
            z-index:2;
            width:100%;
            display:grid;
            grid-template-columns:1fr;
            gap:24px;
            align-items:center;
            justify-items:center;
            text-align:center;
            padding:145px 0 58px;
        }
        .hero-carousel-controls {
            display:flex;
            align-items:center;
            justify-content:center;
            gap:12px;
            margin-top:4px;
        }
        .hero-carousel-controls[hidden] { display:none; }
        .carousel-control {
            width:36px;
            height:36px;
            display:grid;
            place-items:center;
            border:1px solid rgba(255,255,255,.48);
            border-radius:50%;
            background:rgba(7,20,40,.28);
            color:var(--white);
            cursor:pointer;
            transition:background .18s ease, transform .18s ease;
        }
        .carousel-control:hover { background:rgba(255,255,255,.16); transform:translateY(-1px); }
        .carousel-control svg { width:16px; height:16px; fill:none; stroke:currentColor; stroke-width:2; stroke-linecap:round; stroke-linejoin:round; }
        .carousel-control .play-icon { display:none; fill:currentColor; stroke:none; }
        .carousel-control.is-paused .pause-icon { display:none; }
        .carousel-control.is-paused .play-icon { display:block; }
        .hero-carousel-dots { display:flex; align-items:center; justify-content:center; gap:7px; }
        .carousel-dot {
            width:8px;
            height:8px;
            padding:0;
            border:0;
            border-radius:99px;
            background:rgba(255,255,255,.48);
            cursor:pointer;
            transition:width .2s ease, background .2s ease;
        }
        .carousel-dot[aria-current="true"] { width:22px; background:#fff; }
        .carousel-dot:focus-visible,
        .carousel-control:focus-visible { outline:3px solid #fff; outline-offset:3px; }
        h1 {
            max-width:900px;
            font-family:"DM Sans",Arial,sans-serif;
            font-size:clamp(4rem,7vw,6.8rem);
            font-weight:700;
            line-height:.92;
            letter-spacing:-.06em;
        }
        h1 em { display:block; color:var(--white); font-weight:700; }
        .hero-copy { max-width:620px; justify-self:center; padding-top:0; }
        .hero-copy p {
            color:rgba(255,255,255,.72);
            font-size:1.02rem;
            line-height:1.72;
        }
        .hero-actions { display:flex; flex-wrap:wrap; gap:10px; margin-top:28px; }
        .hero-copy .hero-actions { justify-content:center; }
        .button {
            min-height:50px;
            display:inline-flex;
            align-items:center;
            justify-content:center;
            border:1px solid var(--ink);
            border-radius:999px;
            padding:13px 20px;
            background:var(--ink);
            color:var(--white);
            font-size:.86rem;
            font-weight:700;
            transition:transform .2s ease, background .2s ease;
        }
        .button:hover { transform:translateY(-2px); }
        .hero-actions .button { border-color:var(--white); background:var(--white); color:var(--navy); }
        .hero-actions .button--secondary { border-color:rgba(255,255,255,.38); background:transparent; color:var(--white); }

        .manifesto {
            padding:120px 0;
            background:var(--paper);
        }
        .manifesto-grid {
            display:block;
        }
        .section-index {
            display:flex;
            align-items:flex-start;
            gap:10px;
            color:var(--muted);
            font-size:.7rem;
            font-weight:700;
            letter-spacing:.12em;
            text-transform:uppercase;
        }
        .section-index span {
            display:grid;
            width:28px;
            height:28px;
            place-items:center;
            border:1px solid var(--line);
            border-radius:50%;
            color:var(--ink);
            letter-spacing:0;
        }
        .manifesto h2 {
            max-width:940px;
            font-family:"DM Sans",Arial,sans-serif;
            font-size:clamp(3.2rem,6vw,6.4rem);
            font-weight:700;
            line-height:.98;
            letter-spacing:-.045em;
        }
        .manifesto h2 em { color:var(--navy); }
        .manifesto-bottom {
            max-width:620px;
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:40px;
            margin:42px 0 0 0;
            padding-top:22px;
            border-top:1px solid var(--line);
        }
        .manifesto-bottom p { color:var(--muted); font-size:.92rem; line-height:1.75; }

        .roles {
            padding:0 0 120px;
            background:var(--paper);
        }
        .roles-head {
            display:flex;
            align-items:end;
            justify-content:space-between;
            gap:30px;
            margin-bottom:30px;
        }
        .roles-head h2 {
            font-family:"DM Sans",Arial,sans-serif;
            font-size:clamp(2.8rem,5vw,5rem);
            font-weight:700;
            line-height:1;
            letter-spacing:-.04em;
        }
        .roles-head p { max-width:410px; color:var(--muted); line-height:1.7; }
        .role-list { border-top:1px solid var(--ink); }
        .role-item {
            min-height:118px;
            display:grid;
            grid-template-columns:70px minmax(180px,.7fr) minmax(280px,1.3fr);
            gap:24px;
            align-items:center;
            border-bottom:1px solid var(--line);
        }
        .role-number { color:var(--muted); font-size:.76rem; }
        .role-item h3 { font-size:clamp(1.25rem,2vw,1.65rem); }
        .role-item p { max-width:520px; color:var(--muted); font-size:.92rem; line-height:1.65; }

        .positions-section {
            padding:100px 0;
            background:var(--white);
        }
        .positions-heading {
            display:flex;
            align-items:end;
            justify-content:space-between;
            gap:30px;
            margin-bottom:34px;
        }
        .positions-heading h2 {
            font-size:clamp(2.8rem,5vw,5rem);
            line-height:1;
            letter-spacing:-.04em;
        }
        .positions-heading p { max-width:420px; color:var(--muted); line-height:1.7; }
        .positions-grid {
            display:grid;
            grid-template-columns:repeat(4,minmax(0,1fr));
            gap:12px;
        }
        .position-card {
            min-height:210px;
            display:flex;
            flex-direction:column;
            padding:24px;
            border:1px solid var(--line);
            border-radius:14px;
            background:var(--paper);
        }
        .position-card span { color:var(--muted); font-size:.68rem; font-weight:700; letter-spacing:.12em; }
        .position-card h3 { margin-top:auto; margin-bottom:10px; font-size:1.12rem; }
        .position-card p { color:var(--muted); font-size:.86rem; line-height:1.65; }

        .latest-section {
            padding:100px 0;
            background:var(--navy);
            color:var(--white);
        }
        .latest-grid {
            display:grid;
            grid-template-columns:minmax(0,1fr) minmax(280px,.55fr);
            gap:60px;
            align-items:center;
        }
        .latest-section h2 {
            max-width:720px;
            font-size:clamp(3rem,6vw,6rem);
            line-height:.96;
            letter-spacing:-.05em;
        }
        .latest-copy p { color:rgba(255,255,255,.68); line-height:1.75; }
        .latest-copy a {
            display:inline-flex;
            margin-top:24px;
            padding-bottom:5px;
            border-bottom:1px solid var(--white);
            font-size:.86rem;
            font-weight:700;
        }

        .contact-section {
            padding:90px 0;
            background:var(--paper);
        }
        .contact-grid {
            display:grid;
            grid-template-columns:minmax(0,1fr) repeat(2,minmax(220px,.38fr));
            gap:40px;
            padding-top:28px;
            border-top:1px solid var(--ink);
        }
        .contact-grid > * { min-width:0; }
        .contact-grid h2 { max-width:420px; font-size:clamp(2.5rem,4vw,4.5rem); line-height:1; letter-spacing:-.04em; }
        .contact-grid h3 { margin-bottom:10px; color:var(--navy); font-size:.76rem; letter-spacing:.11em; text-transform:uppercase; }
        .contact-grid p, .contact-grid a { color:var(--muted); font-size:.9rem; line-height:1.75; }
        .contact-grid a { display:inline-block; max-width:100%; overflow-wrap:anywhere; }
        .contact-grid a[href^="mailto:"] { overflow-wrap:normal; }

        .work-section {
            padding:110px 0 120px;
            background:var(--white);
        }
        .work-heading {
            display:grid;
            grid-template-columns:minmax(0,1fr) minmax(280px,.45fr);
            gap:60px;
            align-items:end;
            margin-bottom:42px;
        }
        .work-heading h2 {
            max-width:750px;
            font-family:"DM Sans",Arial,sans-serif;
            font-size:clamp(3.4rem,7vw,7rem);
            font-weight:700;
            line-height:.9;
            letter-spacing:-.05em;
        }
        .work-heading p { max-width:390px; color:var(--muted); line-height:1.7; }
        .work-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:14px; }
        .work-card {
            min-height:330px;
            display:flex;
            flex-direction:column;
            padding:28px;
            border:1px solid var(--line);
            border-radius:18px;
            background:var(--paper);
            transition:background .22s ease, transform .22s ease;
        }
        .work-card:hover { background:#ecebe6; transform:translateY(-4px); }
        .work-number {
            color:var(--muted);
            font-size:.68rem;
            font-weight:700;
            letter-spacing:.12em;
            text-transform:uppercase;
        }
        .work-card h3 {
            max-width:280px;
            margin-top:auto;
            padding-bottom:14px;
            font-family:"DM Sans",Arial,sans-serif;
            font-size:clamp(2rem,3vw,3rem);
            font-weight:700;
            line-height:1;
            letter-spacing:-.03em;
        }
        .work-card p { max-width:300px; min-height:78px; color:var(--muted); font-size:.88rem; line-height:1.65; }
        .work-card a {
            width:max-content;
            margin-top:22px;
            padding-bottom:5px;
            border-bottom:1px solid var(--ink);
            font-size:.82rem;
            font-weight:700;
        }

        .cta-section { padding:0 0 90px; background:var(--white); }
        .cta-panel {
            min-height:310px;
            display:flex;
            align-items:center;
            justify-content:space-between;
            position:relative;
            isolation:isolate;
            overflow:hidden;
            gap:40px;
            padding:55px;
            border-radius:18px;
            background:var(--navy);
            color:var(--white);
        }
        .cta-panel::before {
            content:"";
            position:absolute;
            z-index:1;
            inset:0;
            background:linear-gradient(90deg,rgba(7,20,40,.92),rgba(7,20,40,.72) 55%,rgba(7,20,40,.34));
        }
        .cta-photo {
            position:absolute;
            z-index:0;
            inset:0;
            width:100%;
            height:100%;
            object-fit:cover;
            object-position:72% 18%;
        }
        .cta-panel > *:not(.cta-photo) {
            position:relative;
            z-index:2;
        }
        .cta-panel h2 {
            max-width:660px;
            font-family:"DM Sans",Arial,sans-serif;
            font-size:clamp(3.2rem,6vw,6rem);
            font-weight:700;
            line-height:.92;
            letter-spacing:-.04em;
        }
        .cta-panel p { max-width:520px; margin-top:18px; color:rgba(255,255,255,.68); line-height:1.7; }
        .cta-panel .button { flex:0 0 auto; border-color:var(--white); background:var(--white); color:var(--navy); }

        .footer { background:var(--navy); color:var(--white); }
        .footer-main {
            display:grid;
            grid-template-columns:1.3fr .7fr 1fr;
            gap:70px;
            padding:64px 0 48px;
        }
        .footer-title { font-family:"DM Sans",Arial,sans-serif; font-size:2.1rem; font-weight:700; }
        .footer-brand { display:flex; align-items:center; gap:13px; }
        .footer-brand img { width:54px; height:54px; object-fit:contain; }
        .footer-description { max-width:330px; margin-top:12px; color:rgba(255,255,255,.58); font-size:.86rem; line-height:1.7; }
        .footer-heading { margin-bottom:16px; color:var(--white); font-size:.68rem; letter-spacing:.12em; text-transform:uppercase; }
        .footer-nav { display:grid; gap:9px; }
        .footer-nav a { width:max-content; color:rgba(255,255,255,.72); font-size:.84rem; }
        .footer-nav a:hover { color:var(--white); }
        .social-links { display:flex; flex-wrap:wrap; gap:8px; }
        .social-link {
            min-height:38px;
            display:inline-flex;
            align-items:center;
            gap:8px;
            padding:8px 11px;
            border:1px solid rgba(255,255,255,.18);
            border-radius:999px;
            font-size:.78rem;
            font-weight:600;
        }
        .social-icon { width:14px; height:14px; fill:currentColor; }
        .footer-bottom {
            display:flex;
            justify-content:space-between;
            gap:20px;
            padding:20px 0 24px;
            border-top:1px solid rgba(255,255,255,.12);
            color:rgba(255,255,255,.48);
            font-size:.72rem;
        }
        .footer-motto { color:rgba(255,255,255,.72); letter-spacing:.08em; }

        @media (max-width:900px) {
            .container { width:min(100% - 40px,1240px); }
            .hero { min-height:680px; }
            .hero-inner { grid-template-columns:1fr; gap:36px; padding-top:150px; }
            .hero-copy { max-width:580px; justify-self:center; padding-top:0; }
            .manifesto-grid { grid-template-columns:1fr; gap:38px; }
            .manifesto-bottom { margin-left:0; }
            .work-heading { grid-template-columns:1fr; gap:22px; }
            .work-grid { grid-template-columns:1fr; }
            .work-card { min-height:280px; }
            .positions-grid { grid-template-columns:repeat(2,minmax(0,1fr)); }
            .positions-heading { align-items:flex-start; flex-direction:column; }
            .latest-grid { grid-template-columns:1fr; gap:30px; }
            .contact-grid { grid-template-columns:1fr 1fr; }
            .contact-grid > :first-child { grid-column:1 / -1; }
            .cta-panel { align-items:flex-start; flex-direction:column; }
            .cta-panel::before { background:rgba(7,20,40,.76); }
            .footer-main { grid-template-columns:1fr 1fr; }
            .footer-main > :first-child { grid-column:1 / -1; }
        }
        @media (max-width:620px) {
            .container { width:min(100% - 32px,1240px); }
            .nav { min-height:76px; }
            .brand-name span { display:none; }
            .nav-actions .nav-link:not(.nav-cta) { display:none; }
            .nav-cta { min-height:38px; padding-inline:12px; font-size:.76rem; }
            .hero { min-height:620px; }
            .hero-inner { padding:130px 0 52px; }
            h1 { font-size:clamp(3.8rem,18vw,5.4rem); }
            .hero-carousel-shade { background:rgba(7,20,40,.72); }
            .hero-carousel-controls { gap:8px; }
            .carousel-control { width:34px; height:34px; }
            .hero-carousel-dots { gap:5px; }
            .carousel-dot { width:6px; height:6px; }
            .carousel-dot[aria-current="true"] { width:18px; }
            .hero-actions { width:100%; }
            .hero-actions .button { width:100%; }
            .manifesto { padding:82px 0; }
            .manifesto-bottom { grid-template-columns:1fr; gap:16px; }
            .roles { padding-bottom:82px; }
            .roles-head { align-items:flex-start; flex-direction:column; }
            .role-item { grid-template-columns:42px 1fr; padding:22px 0; }
            .role-item p { grid-column:2; }
            .work-section { padding:82px 0; }
            .positions-section { padding:82px 0; }
            .positions-grid { grid-template-columns:1fr; }
            .latest-section { padding:82px 0; }
            .contact-section { padding:82px 0; }
            .contact-grid { grid-template-columns:1fr; }
            .contact-grid > :first-child { grid-column:auto; }
            .cta-section { padding-bottom:32px; }
            .cta-section .container { width:100%; }
            .cta-panel { min-height:330px; padding:38px 24px; }
            .cta-panel .button { width:100%; }
            .footer-main { grid-template-columns:1fr; gap:34px; }
            .footer-main > :first-child { grid-column:auto; }
            .footer-bottom { align-items:flex-start; flex-direction:column; }
        }
    </style>
</head>
<body>
    <div class="landing">
        <header class="site-header">
            <nav class="nav container" aria-label="Primary navigation">
                <a class="brand" href="landing.php" aria-label="The Campus Headliner applications home">
                    <img src="../assets/ch-mark.png" alt="">
                    <span class="brand-name">The Campus Headliner<span>Southern Leyte State University · Sogod Campus</span></span>
                </a>
                <div class="nav-actions">
                    <a class="nav-link" href="#about">About</a>
                    <a class="nav-link" href="#positions">Editorial positions</a>
                    <a class="nav-link" href="#our-work">Our work</a>
                    <a class="nav-link" href="login.php">Sign in</a>
                    <a class="nav-link nav-cta" href="registration.php">Apply now</a>
                </div>
            </nav>
        </header>

        <main>
            <section class="hero" aria-labelledby="hero-title">
                <div class="hero-carousel" data-hero-carousel role="region" aria-label="Campus Headliner photo carousel" aria-roledescription="carousel">
                    <img class="hero-carousel-image" data-carousel-image src="../assets/landing-carousel/FB_IMG_1765383715213.jpg" alt="Campus Headliner members taking part in a campus activity" fetchpriority="high">
                    <div class="hero-carousel-shade" aria-hidden="true"></div>
                </div>
                <div class="hero-inner container">
                    <div>
                        <h1 id="hero-title">Your story <em>starts here.</em></h1>
                    </div>
                    <div class="hero-copy">
                        <p>Join the official student publication and help inform, inspire, and give voice to the stories that matter.</p>
                        <div class="hero-actions">
                            <a class="button" href="registration.php">Start your application</a>
                            <a class="button button--secondary" href="#our-work">Explore our works</a>
                        </div>
                    </div>
                    <div class="hero-carousel-controls" data-carousel-controls hidden>
                        <button class="carousel-control" type="button" data-carousel-previous aria-label="Previous photo">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                        </button>
                        <div class="hero-carousel-dots" data-carousel-dots role="group" aria-label="Choose a photo"></div>
                        <button class="carousel-control" type="button" data-carousel-next aria-label="Next photo">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                        </button>
                        <button class="carousel-control" type="button" data-carousel-pause aria-label="Pause slideshow" aria-pressed="false">
                            <svg class="pause-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5h3v14H8zM15 5h3v14h-3z"/></svg>
                            <svg class="play-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4v16l13-8z"/></svg>
                        </button>
                    </div>
                </div>
            </section>

            <section class="manifesto" id="about" aria-labelledby="manifesto-title">
                <div class="manifesto-grid container">
                    <div>
                        <h2 id="manifesto-title">A campus publication built for <em>curiosity, craft, and truth.</em></h2>
                        <div class="manifesto-bottom">
                            <p><strong>Mission.</strong> To gather, produce, and disseminate accurate and relevant information, amplify student voices, and uphold the principles of truth, integrity, and excellence in campus journalism.</p>
                            <p><strong>Vision.</strong> To be a trusted and influential student publication that inspires an informed, engaged, and socially responsible academic community through truth-driven journalism.</p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="roles" aria-labelledby="roles-title">
                <div class="container">
                    <div class="roles-head">
                        <h2 id="roles-title">Find your place.</h2>
                        <p>There is room for every perspective. Bring your skill, curiosity, and commitment to the newsroom.</p>
                    </div>
                    <div class="role-list">
                        <article class="role-item"><span class="role-number">01</span><h3>Tell meaningful stories</h3><p>Report on people, issues, and events that matter to the campus community.</p></article>
                        <article class="role-item"><span class="role-number">02</span><h3>Build your craft</h3><p>Develop your voice and learn from a team that values thoughtful, responsible journalism.</p></article>
                        <article class="role-item"><span class="role-number">03</span><h3>Work as a team</h3><p>Collaborate across writing, photography, design, broadcasting, and editorial production.</p></article>
                    </div>
                </div>
            </section>

            <section class="positions-section" id="positions" aria-labelledby="positions-title">
                <div class="container">
                    <div class="positions-heading">
                        <h2 id="positions-title">Editorial positions.</h2>
                        <p>Find a role that fits your interests and bring a distinct skill to the student publication.</p>
                    </div>
                    <div class="positions-grid">
                        <article class="position-card"><span>01</span><h3>News Writer</h3><p>Report verified campus news, issues, and community developments.</p></article>
                        <article class="position-card"><span>02</span><h3>Photojournalist</h3><p>Document people and events through responsible visual storytelling.</p></article>
                        <article class="position-card"><span>03</span><h3>Cartoonist</h3><p>Create original visual commentary and illustrations for publication features.</p></article>
                        <article class="position-card"><span>04</span><h3>Layout Artist</h3><p>Shape editorial layouts with clear hierarchy, typography, and publication design.</p></article>
                        <article class="position-card"><span>05</span><h3>Broadcast Journalist</h3><p>Produce news reports and campus stories for broadcast and digital audiences.</p></article>
                        <article class="position-card"><span>06</span><h3>Videojournalist</h3><p>Capture, produce, and edit video reporting for publication platforms.</p></article>
                        <article class="position-card"><span>07</span><h3>Sports Writer</h3><p>Cover campus athletic events, athletes, and sports-related stories.</p></article>
                        <article class="position-card"><span>08</span><h3>Staff Writer</h3><p>Write features, profiles, and assigned stories across publication sections.</p></article>
                    </div>
                </div>
            </section>

            <section class="latest-section" aria-labelledby="latest-title">
                <div class="latest-grid container">
                    <h2 id="latest-title">Follow the latest campus stories.</h2>
                    <div class="latest-copy">
                        <p>Visit the official Campus Headliner Facebook page for current publications, campus updates, event coverage, and announcements.</p>
                        <a href="https://www.facebook.com/thecampusheadlinerofficial" target="_blank" rel="noopener noreferrer">View latest updates ↗</a>
                    </div>
                </div>
            </section>

            <section class="work-section" id="our-work" aria-labelledby="work-title">
                <div class="container">
                    <div class="work-heading">
                        <h2 id="work-title">Our work and world.</h2>
                        <p>Follow the publication, discover our story, and explore a growing archive of campus reporting and creative work.</p>
                    </div>
                    <div class="work-grid">
                        <article class="work-card">
                            <span class="work-number">About the publication</span>
                            <h3>Meet The Campus Headliner</h3>
                            <p>Learn about our mission, people, and role in the campus community.</p>
                            <a href="https://campusheadliner.southernleytestateu.edu.ph/about/" target="_blank" rel="noopener noreferrer">Explore our story ↗</a>
                        </article>
                        <article class="work-card">
                            <span class="work-number">Publication archive</span>
                            <h3>Our collective body of work</h3>
                            <p>Browse campus reporting, features, and creative contributions from the publication.</p>
                            <a href="https://campusheadliner.southernleytestateu.edu.ph/" target="_blank" rel="noopener noreferrer">Read The Campus Headliner ↗</a>
                        </article>
                    </div>
                </div>
            </section>

            <section class="contact-section" id="contact" aria-labelledby="contact-title">
                <div class="contact-grid container">
                    <h2 id="contact-title">Connect with the publication.</h2>
                    <div>
                        <h3>Campus</h3>
                        <p>Southern Leyte State University<br>Main Campus, Sogod, Southern Leyte</p>
                        <p><a href="mailto:thecampusheadliner@southernleytestateu.edu.ph">thecampusheadliner@<wbr>southernleytestateu.edu.ph</a></p>
                        <p><a href="https://www.southernleytestateu.edu.ph/index.php/en/" target="_blank" rel="noopener noreferrer">Visit the official SLSU website ↗</a></p>
                    </div>
                    <div>
                        <h3>Official social accounts</h3>
                        <p><a href="https://www.facebook.com/thecampusheadlinerofficial" target="_blank" rel="noopener noreferrer">Facebook</a></p>
                        <p><a href="https://www.instagram.com/the.campusheadliner" target="_blank" rel="noopener noreferrer">Instagram</a></p>
                        <p><a href="https://www.youtube.com/@TheCampusHeadliner" target="_blank" rel="noopener noreferrer">YouTube</a></p>
                    </div>
                </div>
            </section>

            <section class="cta-section" aria-labelledby="cta-title">
                <div class="container">
                    <div class="cta-panel">
                        <div>
                            <h2 id="cta-title">Ready to become a Headliner?</h2>
                            <p>Create an account to begin your application and take the first step toward sharing stories that matter.</p>
                        </div>
                        <img class="cta-photo" src="../assets/jhella-profile.jpg" alt="" aria-hidden="true">
                        <a class="button" href="registration.php">Create your account</a>
                    </div>
                </div>
            </section>
        </main>

        <footer class="footer">
            <div class="container">
                <div class="footer-main">
                    <section aria-labelledby="footer-brand-title">
                        <div class="footer-brand"><img src="../assets/ch-mark.png" alt=""><h2 class="footer-title" id="footer-brand-title">The Campus Headliner</h2></div>
                        <p class="footer-description">The official student publication of Southern Leyte State University—Sogod Campus. San Roque, Sogod, Southern Leyte, Philippines.</p>
                        <p class="footer-description"><a href="mailto:thecampusheadliner@southernleytestateu.edu.ph">thecampusheadliner@southernleytestateu.edu.ph</a></p>
                    </section>
                    <nav aria-labelledby="footer-links-title">
                        <h2 class="footer-heading" id="footer-links-title">Explore</h2>
                        <div class="footer-nav">
                            <a href="landing.php">Home</a>
                            <a href="#about">About</a>
                            <a href="#positions">Editorial positions</a>
                            <a href="#our-work">Our work</a>
                            <a href="#contact">Contact</a>
                            <a href="https://www.southernleytestateu.edu.ph/index.php/en/" target="_blank" rel="noopener noreferrer">Official SLSU website</a>
                            <a href="registration.php">Apply</a>
                            <a href="admin/login.php">Admin sign in</a>
                        </div>
                    </nav>
                    <section aria-labelledby="footer-follow-title">
                        <h2 class="footer-heading" id="footer-follow-title">Follow us</h2>
                        <div class="social-links">
                            <a class="social-link" href="https://www.facebook.com/thecampusheadlinerofficial" target="_blank" rel="noopener noreferrer"><svg class="social-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M13.5 21v-8h2.75l.41-3h-3.16V8.08c0-.87.25-1.46 1.52-1.46H16.7V3.94c-.29-.04-1.27-.12-2.42-.12-2.39 0-4.03 1.46-4.03 4.14V10H7.5v3h2.75v8h3.25Z"/></svg>Facebook</a>
                            <a class="social-link" href="https://www.instagram.com/the.campusheadliner" target="_blank" rel="noopener noreferrer"><svg class="social-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M7.7 2h8.6A5.7 5.7 0 0 1 22 7.7v8.6a5.7 5.7 0 0 1-5.7 5.7H7.7A5.7 5.7 0 0 1 2 16.3V7.7A5.7 5.7 0 0 1 7.7 2Zm-.2 2A3.5 3.5 0 0 0 4 7.5v9A3.5 3.5 0 0 0 7.5 20h9a3.5 3.5 0 0 0 3.5-3.5v-9A3.5 3.5 0 0 0 16.5 4h-9ZM12 7a5 5 0 1 1 0 10 5 5 0 0 1 0-10Zm0 2a3 3 0 1 0 0 6 3 3 0 0 0 0-6Zm5.2-3.5a1.2 1.2 0 1 1 0 2.4 1.2 1.2 0 0 1 0-2.4Z"/></svg>Instagram</a>
                            <a class="social-link" href="https://www.youtube.com/@TheCampusHeadliner" target="_blank" rel="noopener noreferrer"><svg class="social-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.6 12 3.6 12 3.6s-7.5 0-9.4.5A3 3 0 0 0 .5 6.2 31 31 0 0 0 0 12a31 31 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.5 9.4.5 9.4.5s7.5 0 9.4-.5a3 3 0 0 0 2.1-2.1A31 31 0 0 0 24 12a31 31 0 0 0-.5-5.8ZM9.6 15.6V8.4l6.3 3.6-6.3 3.6Z"/></svg>YouTube</a>
                        </div>
                    </section>
                </div>
                <div class="footer-bottom">
                    <span>&copy; <?= date('Y') ?> The Campus Headliner. All rights reserved.</span>
                    <span class="footer-motto">GROUNDING ALL EYES IN THE TRUTH.</span>
                </div>
            </div>
        </footer>
    </div>
    <script src="../js/landing-carousel.js"></script>
</body>
</html>
