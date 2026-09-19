<?php
session_start();
if ($_SESSION['logged'] ?? false) { header('Location: dashboard.php'); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Apply to The Campus Headliner, SLSU-Sogod Campus's longest-standing campus publication.">
    <title>The Campus Headliner | Applications</title>
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/3.0.0/uicons-regular-rounded/css/uicons-regular-rounded.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap');
        :root { --navy:#0b1f3a; --navy-mid:#102a4c; --blue:#2563eb; --blue-soft:#eff6ff; --ink:#0f172a; --muted:#64748b; --line:#e2e8f0; --surface:#f8fafc; --white:#fff; }
        * { box-sizing:border-box; margin:0; } html { scroll-behavior:smooth; }
        body { min-width:320px; overflow-x:hidden; background:var(--surface); color:var(--ink); font-family:'DM Sans',Arial,sans-serif; }
        a { color:inherit; text-decoration:none; } a:focus-visible { outline:3px solid #93c5fd; outline-offset:3px; border-radius:5px; }
        .landing { min-height:100vh; background:var(--surface); } .container { width:min(1160px,calc(100% - 48px)); margin:0 auto; }
        .site-header { background:var(--white); border-bottom:1px solid var(--line); } .nav { min-height:78px; display:flex; align-items:center; justify-content:space-between; gap:24px; }
        .brand { display:flex; align-items:center; gap:11px; color:var(--navy); font-size:.94rem; font-weight:700; line-height:1.2; } .brand img { width:42px; height:42px; object-fit:contain; } .brand > span > span { display:block; margin-top:3px; color:var(--muted); font-size:.72rem; font-weight:500; }
        .nav-actions { display:flex; align-items:center; gap:8px; font-size:.88rem; font-weight:600; } .text-link { padding:10px 12px; color:var(--navy); border-radius:7px; } .text-link:hover { background:var(--blue-soft); }
        .button { display:inline-flex; align-items:center; justify-content:center; min-height:44px; padding:11px 18px; border:1px solid var(--navy); border-radius:8px; background:var(--navy); color:var(--white); font-size:.9rem; font-weight:700; line-height:1; transition:background-color .18s ease,border-color .18s ease,transform .18s ease; } .button:hover { background:var(--navy-mid); border-color:var(--navy-mid); transform:translateY(-1px); } .button--secondary { background:var(--white); color:var(--navy); } .button--secondary:hover { background:var(--blue-soft); border-color:#93c5fd; }
        .hero { position:relative; overflow:hidden; padding:clamp(66px,9vw,112px) 0 clamp(72px,9vw,116px); background:var(--white); } .hero::before { content:''; position:absolute; width:530px; height:530px; top:-370px; right:-115px; border:78px solid #e8f0fb; border-radius:50%; pointer-events:none; }
        .hero-grid { position:relative; display:grid; grid-template-columns:minmax(0,1.15fr) minmax(310px,.85fr); gap:clamp(45px,7vw,94px); align-items:center; } .eyebrow { display:flex; align-items:center; gap:9px; color:var(--blue); font-size:.76rem; font-weight:700; letter-spacing:.1em; text-transform:uppercase; } .eyebrow::before { width:25px; height:2px; background:currentColor; content:''; }
        h1,h2,h3 { color:var(--navy); letter-spacing:-.035em; } h1 { max-width:700px; margin:17px 0 20px; font-size:clamp(2.75rem,5.4vw,4.65rem); line-height:1.04; } .intro { max-width:610px; color:var(--muted); font-size:clamp(1rem,1.4vw,1.1rem); line-height:1.72; }
        .hero-actions { display:flex; flex-wrap:wrap; gap:12px; margin-top:30px; } .hero-note { display:flex; align-items:center; gap:8px; margin-top:19px; color:var(--muted); font-size:.82rem; } .hero-note::before { width:7px; height:7px; border-radius:50%; background:#22c55e; box-shadow:0 0 0 4px #dcfce7; content:''; }
        .feature-card { position:relative; padding:clamp(27px,4vw,38px); border:1px solid #cbd5e1; border-radius:14px; background:var(--white); box-shadow:0 18px 42px rgba(15,23,42,.08); } .card-header { display:flex; align-items:center; gap:14px; margin-bottom:28px; } .card-logo { width:58px; height:58px; padding:6px; object-fit:contain; border:1px solid var(--line); border-radius:11px; background:var(--white); } .card-kicker { color:var(--muted); font-size:.76rem; font-weight:600; } .card-title { margin-top:3px; color:var(--navy); font-size:1rem; font-weight:700; }
        .feature-card h2 { font-size:clamp(1.65rem,3vw,2.05rem); line-height:1.14; } .feature-card > p { margin:12px 0 24px; color:var(--muted); font-size:.94rem; line-height:1.68; } .details { display:grid; gap:14px; padding-top:21px; border-top:1px solid var(--line); } .details div { display:flex; align-items:flex-start; gap:11px; color:#334155; font-size:.86rem; font-weight:600; line-height:1.4; } .detail-icon { display:grid; flex:0 0 20px; width:20px; height:20px; place-items:center; color:var(--blue); font-size:16px; line-height:1; } .detail-icon::before { display:block; }
        .value-section { padding:clamp(56px,8vw,88px) 0; border-top:1px solid var(--line); } .section-heading { max-width:610px; } .section-heading h2 { margin-top:12px; font-size:clamp(1.75rem,3.4vw,2.55rem); line-height:1.15; } .section-heading p { margin-top:13px; color:var(--muted); line-height:1.7; } .value-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:18px; margin-top:35px; } .value-item { padding:24px; border:1px solid var(--line); border-radius:12px; background:var(--white); } .value-number { display:block; margin-bottom:15px; color:var(--blue); font-size:.78rem; font-weight:700; letter-spacing:.08em; } .value-item h3 { font-size:1.05rem; } .value-item p { margin-top:8px; color:var(--muted); font-size:.9rem; line-height:1.6; }
        .cta-section { padding:0 0 clamp(60px,8vw,96px); } .cta-panel { display:flex; align-items:center; justify-content:space-between; gap:32px; padding:clamp(31px,5vw,50px); border-radius:14px; background:var(--navy); color:var(--white); } .cta-panel h2 { color:var(--white); font-size:clamp(1.6rem,3vw,2.3rem); line-height:1.15; } .cta-panel p { max-width:575px; margin-top:10px; color:#cbd5e1; line-height:1.65; } .cta-panel .button { flex:0 0 auto; border-color:var(--white); background:var(--white); color:var(--navy); } .cta-panel .button:hover { background:#dbeafe; border-color:#dbeafe; }
        .footer { background:var(--navy); color:var(--white); }
        .footer-main { display:grid; grid-template-columns:1.25fr .8fr 1fr; gap:clamp(32px,6vw,80px); padding:clamp(48px,7vw,70px) 0 42px; }
        .footer-title { color:var(--white); font-size:1.02rem; font-weight:700; letter-spacing:-.02em; }
        .footer-description { max-width:310px; margin-top:12px; color:#cbd5e1; font-size:.88rem; line-height:1.7; }
        .footer-heading { margin-bottom:15px; color:#93c5fd; font-size:.74rem; font-weight:700; letter-spacing:.09em; text-transform:uppercase; }
        .footer-nav { display:grid; gap:10px; }
        .footer-nav a { width:max-content; color:#dbeafe; font-size:.88rem; transition:color .18s ease; }
        .footer-nav a:hover { color:var(--white); }
        .footer-connect { color:#cbd5e1; font-size:.88rem; line-height:1.65; }
        .social-links { display:flex; flex-wrap:wrap; gap:9px; margin-top:17px; }
        .social-link { display:inline-flex; align-items:center; gap:7px; min-height:38px; padding:9px 12px; border:1px solid rgba(203,213,225,.35); border-radius:7px; color:var(--white); font-size:.82rem; font-weight:600; transition:background-color .18s ease,border-color .18s ease; }
        .social-icon { width:16px; height:16px; flex:0 0 16px; fill:currentColor; }
        .social-link:hover { border-color:#93c5fd; background:var(--navy-mid); }
        .footer-bottom { display:flex; align-items:center; justify-content:space-between; gap:18px; padding:19px 0 23px; border-top:1px solid rgba(203,213,225,.25); color:#94a3b8; font-size:.75rem; }
        .footer-motto { color:#cbd5e1; font-size:.68rem; font-weight:700; letter-spacing:.1em; white-space:nowrap; }
        @media (max-width:800px) { .hero-grid { grid-template-columns:1fr; gap:45px; } .feature-card { max-width:580px; } .value-grid { grid-template-columns:1fr; gap:12px; } .value-item { padding:21px; } .cta-panel { align-items:flex-start; flex-direction:column; } .footer-main { grid-template-columns:repeat(2,1fr); } .footer-main > :first-child { grid-column:1 / -1; } }
        @media (max-width:520px) { .container { width:min(100% - 32px,1160px); } .nav { min-height:70px; gap:10px; } .brand { gap:8px; font-size:.82rem; } .brand img { width:35px; height:35px; } .nav-actions { gap:1px; font-size:.8rem; } .text-link { padding:9px 7px; } .nav-actions .button { min-height:37px; padding:9px 10px; font-size:.78rem; } .hero { padding-top:57px; } h1 { font-size:clamp(2.35rem,12vw,3.15rem); } .hero-actions .button,.cta-panel .button { width:100%; } .feature-card { padding:25px; } .footer-main { grid-template-columns:1fr; gap:31px; padding:43px 0 35px; } .footer-main > :first-child { grid-column:auto; } .footer-bottom { align-items:flex-start; flex-direction:column; gap:8px; } }
    </style>
</head>
<body>
    <div class="landing">
        <header class="site-header">
            <nav class="nav container" aria-label="Primary navigation">
                <a class="brand" href="landing.php" aria-label="The Campus Headliner applications home"><img src="../assets/ch-mark.png" alt="The Campus Headliner logo"><span>The Campus Headliner<span>Applicant Portal</span></span></a>
                <div class="nav-actions"><a class="text-link" href="login.php">Sign in</a><a class="button" href="registration.php">Create account</a></div>
            </nav>
        </header>
        <main>
            <section class="hero" aria-labelledby="hero-title">
                <div class="hero-grid container">
                    <div>
                        <p class="eyebrow">Applications &middot; SLSU-Sogod Campus</p>
                        <h1 id="hero-title">Your story starts here, Headliner.</h1>
                        <p class="intro">Be a Headliner today. Join the longest-standing campus publication of SLSU-Sogod Campus and help inform, inspire, and give voice to the stories that matter.</p>
                        <div class="hero-actions"><a class="button" href="registration.php">Start your application</a><a class="button button--secondary" href="login.php">I already have an account</a></div>
                        <p class="hero-note">Your application can be saved and continued after signing in.</p>
                    </div>
                    <aside class="feature-card" aria-label="About the applicant portal">
                        <div class="card-header"><img class="card-logo" src="../assets/ch-logo.png" alt=""><div><p class="card-kicker">The Campus Headliner</p><p class="card-title">Applicant Portal</p></div></div>
                        <h2>Bring your perspective to the newsroom.</h2>
                        <p>Writers, designers, photographers, and broadcasters are welcome to apply and contribute to the stories that connect our campus community.</p>
                        <div class="details"><div><i class="fi fi-rr-document detail-icon" aria-hidden="true"></i>Start and manage your application in one place</div><div><i class="fi fi-rr-sign-in-alt detail-icon" aria-hidden="true"></i>Sign in anytime to continue your Headliner journey</div></div>
                    </aside>
                </div>
            </section>
            <section class="value-section" aria-labelledby="value-title"><div class="container"><div class="section-heading"><p class="eyebrow">Find your place</p><h2 id="value-title">Make work that moves the campus forward.</h2><p>Whether you tell stories with words, images, layouts, or broadcasts, there is space for your voice in our publication.</p></div><div class="value-grid"><article class="value-item"><span class="value-number">01</span><h3>Tell meaningful stories</h3><p>Cover people, ideas, and events that matter to the SLSU-Sogod community.</p></article><article class="value-item"><span class="value-number">02</span><h3>Build your craft</h3><p>Develop your skills alongside a team that values thoughtful, responsible journalism.</p></article><article class="value-item"><span class="value-number">03</span><h3>Join a shared purpose</h3><p>Collaborate with fellow students committed to informing and inspiring the campus.</p></article></div></div></section>
            <section class="cta-section" aria-labelledby="cta-title"><div class="container"><div class="cta-panel"><div><h2 id="cta-title">Ready to become a Headliner?</h2><p>Create an account to begin your application and take the first step toward sharing stories that matter.</p></div><a class="button" href="registration.php">Create your account</a></div></div></section>
        </main>
        <footer class="footer">
            <div class="container">
                <div class="footer-main">
                    <section aria-labelledby="footer-brand-title">
                        <h2 class="footer-title" id="footer-brand-title">The Campus Headliner</h2>
                        <p class="footer-description">Your trusted source for campus news, stories, and updates.</p>
                    </section>
                    <nav aria-labelledby="footer-links-title">
                        <h2 class="footer-heading" id="footer-links-title">Quick links</h2>
                        <div class="footer-nav">
                            <a href="landing.php">Home</a>
                            <a href="about.php">About</a>
                            <a href="#value-title">Why join us</a>
                            <a href="registration.php">Apply</a>
                        </div>
                    </nav>
                    <section aria-labelledby="footer-follow-title">
                        <h2 class="footer-heading" id="footer-follow-title">Follow us</h2>
                        <p class="footer-connect">Stay connected with The Campus Headliner.</p>
                        <div class="social-links">
                            <a class="social-link" href="https://www.facebook.com/thecampusheadlinerofficial" target="_blank" rel="noopener noreferrer"><svg class="social-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M13.5 21v-8h2.75l.41-3h-3.16V8.08c0-.87.25-1.46 1.52-1.46H16.7V3.94c-.29-.04-1.27-.12-2.42-.12-2.39 0-4.03 1.46-4.03 4.14V10H7.5v3h2.75v8h3.25Z"/></svg>Facebook</a>
                            <a class="social-link" href="https://www.instagram.com/the.campusheadliner" target="_blank" rel="noopener noreferrer"><svg class="social-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M7.7 2h8.6A5.7 5.7 0 0 1 22 7.7v8.6a5.7 5.7 0 0 1-5.7 5.7H7.7A5.7 5.7 0 0 1 2 16.3V7.7A5.7 5.7 0 0 1 7.7 2Zm-.2 2A3.5 3.5 0 0 0 4 7.5v9A3.5 3.5 0 0 0 7.5 20h9a3.5 3.5 0 0 0 3.5-3.5v-9A3.5 3.5 0 0 0 16.5 4h-9ZM12 7a5 5 0 1 1 0 10 5 5 0 0 1 0-10Zm0 2a3 3 0 1 0 0 6 3 3 0 0 0 0-6Zm5.2-3.5a1.2 1.2 0 1 1 0 2.4 1.2 1.2 0 0 1 0-2.4Z"/></svg>Instagram</a>
                            <a class="social-link" href="https://www.youtube.com/@TheCampusHeadliner" target="_blank" rel="noopener noreferrer"><svg class="social-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.6 12 3.6 12 3.6s-7.5 0-9.4.5A3 3 0 0 0 .5 6.2 31 31 0 0 0 0 12a31 31 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.5 9.4.5 9.4.5s7.5 0 9.4-.5a3 3 0 0 0 2.1-2.1A31 31 0 0 0 24 12a31 31 0 0 0-.5-5.8ZM9.6 15.6V8.4l6.3 3.6-6.3 3.6Z"/></svg>YouTube</a>
                        </div>
                    </section>
                </div>
                <div class="footer-bottom">
                    <span>&copy; 2025 The Campus Headliner. All rights reserved. &middot; Ui icons by <a href="https://www.flaticon.com/uicons" target="_blank" rel="noopener noreferrer">Flaticon</a></span>
                    <span class="footer-motto">GROUNDING ALL EYES IN THE TRUTH.</span>
                </div>
            </div>
        </footer>
    </div>
</body>
</html>
