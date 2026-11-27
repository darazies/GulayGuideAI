<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f5132">
    <meta name="description" content="About GulayGuideAI, an AI-powered gardening companion for Filipino vegetable growers.">

    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/pwa-icon-192.png') }}">
    <link rel="icon" type="image/png" sizes="512x512" href="{{ asset('images/pwa-icon-512.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/pwa-icon-192.png') }}">

    <title>About Us - GulayGuideAI</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --green-950: #061f16;
            --green-900: #0b3323;
            --green-800: #0f5132;
            --green-700: #1f6b45;
            --green-600: #2d8a5d;
            --green-300: #95d5b2;
            --cream: #f8f4ec;
            --cream-soft: rgba(248, 244, 236, .9);
            --gold: #c9a84c;
            --gold-light: #e8c96f;
            --border: rgba(232, 201, 111, .34);
            --green-border: rgba(149, 213, 178, .24);
            --shadow: 0 28px 70px rgba(0, 0, 0, .28);
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            height: 100vh;
            font-family: 'DM Sans', sans-serif;
            color: var(--cream);
            background:
                radial-gradient(circle at 12% 6%, rgba(232, 201, 111, .2), transparent 26%),
                radial-gradient(circle at 88% 12%, rgba(82, 183, 136, .18), transparent 31%),
                radial-gradient(circle at 45% 100%, rgba(45, 138, 93, .3), transparent 38%),
                linear-gradient(150deg, var(--green-700) 0%, var(--green-800) 34%, var(--green-900) 68%, var(--green-950) 100%);
            overflow: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 0;
            opacity: .2;
            background-image: url("data:image/svg+xml,%3Csvg width='140' height='140' viewBox='0 0 140 140' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' stroke='%2395d5b2' stroke-opacity='.42' stroke-width='1.2'%3E%3Cpath d='M32 103C19 72 29 43 63 26c15 33 4 63-31 77Z'/%3E%3Cpath d='M39 91c9-24 21-43 24-65'/%3E%3Cpath d='M85 112c-13-28-5-53 26-70 14 31 4 58-26 70Z'/%3E%3Cpath d='M91 101c8-23 16-39 20-59'/%3E%3C/g%3E%3C/svg%3E");
            background-size: 220px 220px;
        }

        a { color: inherit; }

        h1,
        h2,
        h3,
        p,
        span,
        a,
        button {
            overflow-wrap: break-word;
            word-break: normal;
        }

        .page {
            position: relative;
            z-index: 1;
            height: 100vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .container {
            width: min(1560px, 92vw);
            margin: 0 auto;
        }

        .site-header {
            flex: 0 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            min-height: 78px;
            padding: 12px 0;
        }

        .brand,
        .footer-brand {
            display: inline-flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
            text-decoration: none;
        }

        .brand img,
        .footer-brand img {
            width: 52px;
            height: 52px;
            flex: 0 0 auto;
            border-radius: 16px;
            object-fit: cover;
            box-shadow: 0 16px 36px rgba(0, 0, 0, .26);
        }

        .brand-name {
            display: block;
            font-family: 'Playfair Display', serif;
            font-size: clamp(18px, 1.6vw, 24px);
            font-weight: 700;
            line-height: 1.1;
            letter-spacing: .4px;
        }

        .brand-tagline {
            display: block;
            margin-top: 2px;
            color: var(--green-300);
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 1.45px;
            text-transform: uppercase;
        }

        .nav-actions,
        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 48px;
            padding: 12px 20px;
            border: 1px solid transparent;
            border-radius: 14px;
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            font-weight: 900;
            text-decoration: none;
            white-space: nowrap;
            cursor: pointer;
            transition: transform .22s ease, box-shadow .22s ease, border-color .22s ease, background .22s ease;
            will-change: transform;
        }

        .btn-primary {
            color: #142a1d;
            background: linear-gradient(135deg, var(--gold-light), var(--gold));
            box-shadow: 0 16px 38px rgba(232, 201, 111, .3);
        }

        .btn-secondary {
            color: var(--cream);
            background: rgba(255, 255, 255, .08);
            border-color: rgba(255, 255, 255, .18);
            backdrop-filter: blur(14px);
        }

        .btn:hover {
            transform: translateY(-4px);
            box-shadow: 0 22px 44px rgba(0, 0, 0, .24);
        }

        .hero {
            min-height: calc(100vh - 78px);
            display: grid;
            align-items: center;
            padding: clamp(24px, 3vw, 44px) 0 clamp(28px, 3.4vw, 52px);
        }

        .hero-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: clamp(22px, 3.5vw, 56px);
            align-items: center;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 14px;
            padding: 8px 13px;
            border: 1px solid rgba(232, 201, 111, .42);
            border-radius: 999px;
            color: var(--gold-light);
            background: rgba(255, 255, 255, .08);
            font-size: 11px;
            font-weight: 900;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            backdrop-filter: blur(12px);
        }

        .hero h1 {
            max-width: min(980px, 100%);
            font-family: 'Playfair Display', serif;
            font-size: clamp(3rem, 5vw, 5rem);
            line-height: .96;
            text-wrap: balance;
            overflow-wrap: normal;
        }

        em,
        .gold {
            color: var(--gold-light);
            font-style: italic;
            display: inline;
            white-space: nowrap;
        }

        .hero-sub {
            max-width: 780px;
            margin-top: 18px;
            color: var(--cream-soft);
            font-size: clamp(16px, 1.4vw, 20px);
            line-height: 1.5;
        }

        .hero-actions {
            margin-top: 24px;
        }

        .badge-row {
            display: flex;
            flex-wrap: wrap;
            gap: 9px;
            margin-top: 20px;
        }

        .feature-badge {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            min-height: 34px;
            padding: 8px 12px;
            border: 1px solid rgba(232, 201, 111, .32);
            border-radius: 999px;
            color: var(--cream-soft);
            background: rgba(255, 255, 255, .08);
            font-size: 12px;
            font-weight: 900;
            backdrop-filter: blur(12px);
        }

        .hero-visual {
            display: none;
        }

        .vegetable-chip {
            position: absolute;
            z-index: 3;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 14px;
            border: 1px solid rgba(232, 201, 111, .36);
            border-radius: 999px;
            color: var(--cream);
            background: rgba(6, 31, 22, .78);
            box-shadow: 0 18px 38px rgba(0, 0, 0, .22);
            font-size: 13px;
            font-weight: 900;
            backdrop-filter: blur(14px);
        }

        .vegetable-chip::before {
            content: '';
            width: 13px;
            height: 13px;
            border-radius: 999px 999px 999px 0;
            background: linear-gradient(135deg, var(--gold-light), var(--green-300));
            transform: rotate(-35deg);
        }

        .chip-one { top: 28px; left: -16px; }
        .chip-two { right: -12px; top: 28%; }
        .chip-three { left: 12%; bottom: -18px; }

        .dashboard-mockup,
        .slide,
        .card,
        .stat-card,
        .cta-card {
            border: 1px solid var(--border);
            background:
                radial-gradient(circle at 100% 0%, rgba(232, 201, 111, .16), transparent 36%),
                linear-gradient(145deg, rgba(255, 255, 255, .12), rgba(6, 31, 22, .62));
            box-shadow: var(--shadow);
            backdrop-filter: blur(18px);
        }

        .dashboard-mockup {
            position: relative;
            min-height: min(680px, 72vh);
            padding: clamp(22px, 2.4vw, 34px);
            border-radius: 34px;
            overflow: hidden;
        }

        .dashboard-mockup::before {
            content: '';
            position: absolute;
            inset: 20px;
            border-radius: 26px;
            border: 1px solid rgba(149, 213, 178, .14);
            pointer-events: none;
        }

        .mockup-top,
        .mockup-grid {
            position: relative;
            z-index: 1;
        }

        .mockup-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            margin-bottom: 22px;
        }

        .mockup-title {
            font-family: 'Playfair Display', serif;
            font-size: clamp(28px, 2.6vw, 44px);
            line-height: 1.08;
        }

        .ai-chip {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 82px;
            min-height: 38px;
            border-radius: 999px;
            color: #173121;
            background: linear-gradient(135deg, var(--gold-light), var(--gold));
            font-weight: 900;
            box-shadow: 0 14px 30px rgba(232, 201, 111, .24);
        }

        .mockup-grid {
            display: grid;
            grid-template-columns: 1.15fr .85fr;
            gap: 18px;
        }

        .mock-card {
            padding: clamp(18px, 2vw, 26px);
            border: 1px solid rgba(232, 201, 111, .24);
            border-radius: 22px;
            background: rgba(5, 37, 25, .5);
            box-shadow: 0 18px 38px rgba(0, 0, 0, .2);
        }

        .mock-card.large {
            min-height: 310px;
        }

        .mock-card h3 {
            margin-bottom: 12px;
            color: var(--gold-light);
            font-size: 14px;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .plant-status,
        .task-list {
            display: grid;
            gap: 12px;
            margin-top: 20px;
        }

        .status-row {
            display: grid;
            grid-template-columns: 96px 1fr 46px;
            gap: 12px;
            align-items: center;
            color: var(--cream-soft);
            font-size: 14px;
            font-weight: 800;
        }

        .bar {
            height: 10px;
            overflow: hidden;
            border-radius: 999px;
            background: rgba(255, 255, 255, .12);
        }

        .bar span {
            display: block;
            height: 100%;
            border-radius: inherit;
            background: linear-gradient(90deg, var(--gold-light), var(--green-300));
        }

        .weather-orb {
            display: grid;
            place-items: center;
            width: 132px;
            height: 132px;
            margin: 10px auto 18px;
            border: 1px solid rgba(232, 201, 111, .32);
            border-radius: 50%;
            color: var(--gold-light);
            background: radial-gradient(circle, rgba(232, 201, 111, .28), rgba(82, 183, 136, .12) 58%, rgba(5, 37, 25, .5));
            box-shadow: inset 0 0 34px rgba(232, 201, 111, .16);
            font-family: 'Playfair Display', serif;
            font-size: 44px;
        }

        .task-list span {
            display: block;
            padding: 11px 12px;
            border: 1px solid rgba(149, 213, 178, .16);
            border-radius: 14px;
            color: var(--cream-soft);
            background: rgba(255, 255, 255, .07);
            font-size: 13px;
            font-weight: 800;
        }

        .carousel-section {
            margin: 0;
        }

        .horizontal-scroll {
            flex: 1 1 auto;
            min-height: 0;
            width: 100vw;
            display: flex;
            overflow-x: auto;
            overflow-y: hidden;
            scroll-snap-type: x mandatory;
            scroll-behavior: smooth;
            scrollbar-width: thin;
            scrollbar-color: rgba(232, 201, 111, .65) rgba(255, 255, 255, .08);
            overscroll-behavior-x: contain;
        }

        .horizontal-scroll::-webkit-scrollbar {
            height: 10px;
        }

        .horizontal-scroll::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, .08);
            border-radius: 999px;
        }

        .horizontal-scroll::-webkit-scrollbar-thumb {
            background: rgba(232, 201, 111, .68);
            border-radius: 999px;
        }

        .horizontal-panel,
        .horizontal-scroll > .hero,
        .horizontal-scroll > .container.carousel-section,
        .horizontal-scroll > .cta,
        .horizontal-scroll > .site-footer {
            flex: 0 0 100vw;
            width: 100vw;
            min-width: 100vw;
            height: calc(100vh - 78px);
            min-height: calc(100vh - 78px);
            scroll-snap-align: start;
            scroll-snap-stop: always;
            overflow-y: hidden;
            overflow-x: hidden;
            padding-left: max(3vw, calc((100vw - 1400px) / 2));
            padding-right: max(3vw, calc((100vw - 1400px) / 2));
        }

        .horizontal-scroll > .container.carousel-section {
            max-width: none;
            display: grid;
            align-items: center;
            padding-top: clamp(10px, 1.4vw, 18px);
            padding-bottom: clamp(10px, 1.4vw, 18px);
        }

        .horizontal-scroll > .hero {
            padding-top: clamp(22px, 3vw, 42px);
            padding-bottom: clamp(22px, 3vw, 42px);
        }

        .horizontal-scroll > .cta,
        .horizontal-scroll > .site-footer {
            display: grid;
            align-items: center;
        }

        .carousel-shell {
            width: min(1400px, 100%);
            margin: 0 auto;
            display: grid;
            grid-template-rows: auto minmax(0, 1fr) auto;
            gap: clamp(8px, 1.1vw, 14px);
            max-height: calc(100vh - 112px);
        }

        .carousel-top {
            display: flex;
            align-items: end;
            justify-content: space-between;
            gap: 16px;
        }

        .section-kicker {
            color: var(--gold-light);
            font-size: 11px;
            font-weight: 900;
            letter-spacing: 1.35px;
            text-transform: uppercase;
        }

        .section-title {
            max-width: min(1080px, 100%);
            margin-top: 4px;
            margin-bottom: 0;
            font-family: 'Playfair Display', serif;
            font-size: clamp(2.25rem, 3.2vw, 3.9rem);
            line-height: 1;
            text-wrap: balance;
            overflow-wrap: normal;
        }

        .section-copy {
            max-width: 760px;
            color: var(--cream-soft);
            font-size: clamp(14px, 1.05vw, 17px);
            line-height: 1.55;
        }

        .carousel-controls {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .arrow {
            width: 42px;
            height: 42px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(232, 201, 111, .34);
            border-radius: 50%;
            color: var(--cream);
            background: rgba(255, 255, 255, .08);
            cursor: pointer;
            transition: transform .2s ease, border-color .2s ease, background .2s ease;
            backdrop-filter: blur(12px);
        }

        .arrow:hover,
        .arrow:focus-visible {
            transform: translateY(-2px);
            border-color: rgba(232, 201, 111, .72);
            background: rgba(232, 201, 111, .13);
            outline: none;
        }

        .carousel {
            position: relative;
            width: 100%;
            max-width: 1400px;
            margin: 0 auto;
            overflow: hidden;
            border-radius: 26px;
            touch-action: pan-y;
            min-height: 0;
        }

        .track {
            display: flex;
            height: 100%;
            will-change: transform;
            transition: transform .6s ease;
        }

        .slide {
            flex: 0 0 100%;
            width: 100%;
            min-width: 100%;
            height: auto;
            min-height: 0;
            max-height: none;
            display: flex;
            flex-direction: column;
            justify-content: center;
            height: 100%;
            padding: clamp(16px, 2vw, 26px);
            border-radius: 26px;
            overflow: hidden;
        }

        .slide-layout {
            display: grid;
            grid-template-columns: minmax(0, .92fr) minmax(0, 1.08fr);
            gap: clamp(18px, 2.7vw, 42px);
            align-items: center;
        }

        .slide h2 {
            max-width: min(980px, 100%);
            font-family: 'Playfair Display', serif;
            font-size: clamp(2.4rem, 3.8vw, 4.7rem);
            line-height: 1;
            text-wrap: balance;
            overflow-wrap: normal;
        }

        .slide-lede {
            margin-top: 10px;
            color: var(--cream-soft);
            font-size: clamp(14px, 1.05vw, 17px);
            line-height: 1.45;
        }

        .grid {
            display: grid;
            gap: clamp(12px, 1.4vw, 18px);
            align-items: stretch;
            width: 100%;
        }

        .grid-4 {
            grid-template-columns: repeat(4, minmax(160px, 1fr));
        }

        .grid-3 {
            grid-template-columns: repeat(3, minmax(160px, 1fr));
        }

        .grid-2 {
            grid-template-columns: repeat(2, minmax(180px, 1fr));
        }

        .card,
        .stat-card {
            min-width: 0;
            min-height: 168px;
            height: auto;
            padding: clamp(13px, 1.45vw, 18px);
            border-radius: 18px;
            overflow-wrap: break-word;
            word-break: normal;
            transition: transform .24s ease, border-color .24s ease, box-shadow .24s ease, background .24s ease;
            will-change: transform;
        }

        .card:hover,
        .stat-card:hover {
            transform: translateY(-5px);
            border-color: rgba(232, 201, 111, .68);
            box-shadow: 0 34px 78px rgba(0, 0, 0, .34), 0 0 40px rgba(232, 201, 111, .08);
        }

        .icon {
            width: 42px;
            height: 42px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 10px;
            border: 1px solid rgba(232, 201, 111, .36);
            border-radius: 14px;
            color: var(--gold-light);
            background: rgba(232, 201, 111, .14);
            box-shadow: 0 16px 32px rgba(0, 0, 0, .18);
        }

        .icon svg {
            width: 21px;
            height: 21px;
            stroke: currentColor;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
            fill: none;
        }

        .card h3 {
            margin-bottom: 6px;
            font-family: 'Playfair Display', serif;
            font-size: clamp(17px, 1.25vw, 22px);
            line-height: 1.12;
            max-width: 100%;
            overflow-wrap: break-word;
        }

        .card p,
        .stat-card p {
            max-width: 65ch;
            color: var(--cream-soft);
            font-size: clamp(12.5px, .85vw, 14.5px);
            line-height: 1.45;
            overflow-wrap: break-word;
        }

        .benefit {
            display: block;
            margin-top: 10px;
            color: var(--gold-light);
            font-size: 11px;
            font-weight: 900;
            letter-spacing: .8px;
            text-transform: uppercase;
        }

        .stat-card {
            min-height: 168px;
        }

        .stat-card strong {
            display: block;
            margin-bottom: 7px;
            color: var(--gold-light);
            font-family: 'Playfair Display', serif;
            font-size: clamp(2.2rem, 3vw, 3.8rem);
            line-height: .9;
        }

        .stat-card span {
            display: block;
            margin-bottom: 7px;
            color: var(--cream);
            font-size: 14px;
            font-weight: 900;
            line-height: 1.32;
        }

        .step-number {
            width: 42px;
            height: 42px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 10px;
            border-radius: 50%;
            color: #173121;
            background: linear-gradient(135deg, var(--gold-light), var(--gold));
            box-shadow: 0 14px 28px rgba(232, 201, 111, .2);
            font-size: 15px;
            font-weight: 900;
        }

        .dots {
            display: flex;
            justify-content: center;
            gap: 8px;
        }

        .dot {
            width: 8px;
            height: 8px;
            border: 0;
            border-radius: 999px;
            background: rgba(248, 244, 236, .38);
            cursor: pointer;
            transition: width .24s ease, background .24s ease;
        }

        .dot[aria-selected="true"] {
            width: 26px;
            background: var(--gold-light);
        }

        .cta {
            min-height: calc(100vh - 78px);
            display: grid;
            align-items: center;
            padding: clamp(20px, 3vw, 42px) 0;
        }

        .cta .container {
            width: min(1200px, 92vw);
        }

        .cta-card {
            min-height: auto;
            display: grid;
            align-items: center;
            padding: clamp(24px, 4vw, 52px);
            border-radius: 28px;
            overflow: hidden;
        }

        .cta-content {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 24px;
            align-items: center;
        }

        .cta h2 {
            max-width: min(980px, 100%);
            font-family: 'Playfair Display', serif;
            font-size: clamp(2.6rem, 4.2vw, 5rem);
            line-height: 1;
            text-wrap: balance;
            overflow-wrap: normal;
        }

        .cta p {
            max-width: 720px;
            margin-top: 12px;
            color: var(--cream-soft);
            font-size: clamp(14px, 1.05vw, 17px);
            line-height: 1.55;
        }

        .cta .btn {
            min-height: 48px;
            padding: 12px 22px;
            font-size: 14px;
        }

        .site-footer {
            padding: 22px 0 20px;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: minmax(300px, 1.2fr) repeat(3, minmax(150px, .6fr));
            gap: 22px;
            align-items: start;
        }

        .footer-copy {
            max-width: 460px;
            margin-top: 10px;
            color: var(--cream-soft);
            line-height: 1.5;
            font-size: 13px;
        }

        .footer-column h3 {
            margin-bottom: 10px;
            color: var(--gold-light);
            font-size: 13px;
            font-weight: 900;
            letter-spacing: 1.1px;
            text-transform: uppercase;
        }

        .footer-links {
            display: grid;
            gap: 8px;
            list-style: none;
        }

        .footer-links a {
            color: var(--cream-soft);
            font-size: 14px;
            font-weight: 800;
            text-decoration: none;
        }

        .footer-links a:hover {
            color: var(--gold-light);
        }

        .footer-bottom {
            margin-top: 18px;
            color: rgba(248, 244, 236, .9);
            font-size: 13px;
        }

        @media (max-width: 1260px) {
            .hero-grid,
            .slide-layout,
            .cta-content {
                grid-template-columns: 1fr;
            }

            .grid-4,
            .grid-3 {
                grid-template-columns: repeat(2, minmax(180px, 1fr));
            }

            .grid-2 {
                grid-template-columns: repeat(2, minmax(180px, 1fr));
            }

            .footer-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .hero h1 {
                font-size: clamp(2.5rem, 4vw, 4rem);
            }

            .section-title,
            .slide h2 {
                font-size: clamp(2rem, 3.2vw, 3.5rem);
            }

            .cta h2 {
                font-size: clamp(2.2rem, 3.4vw, 4rem);
            }
        }

        @media (max-width: 820px) {
            html {
                scroll-behavior: smooth;
            }

            body {
                height: auto;
                min-height: 100svh;
                overflow-x: hidden;
                overflow-y: auto;
            }

            body::before {
                opacity: .14;
                background-size: 180px 180px;
            }

            .page {
                min-height: 100svh;
                height: auto;
                overflow: visible;
            }

            .container {
                width: min(100% - 28px, 1560px);
            }

            .site-header {
                position: sticky;
                top: 0;
                z-index: 20;
                width: 100%;
                align-items: center;
                flex-direction: row;
                gap: 12px;
                min-height: auto;
                padding: max(10px, env(safe-area-inset-top)) 14px 10px;
                border-bottom: 1px solid rgba(232, 201, 111, .18);
                background: rgba(6, 31, 22, .82);
                backdrop-filter: blur(18px);
            }

            .brand {
                flex: 1 1 auto;
                gap: 10px;
            }

            .brand img {
                width: 44px;
                height: 44px;
                border-radius: 14px;
            }

            .brand-name {
                font-size: 18px;
            }

            .brand-tagline {
                display: none;
            }

            .nav-actions {
                flex: 0 0 auto;
                display: grid;
                grid-template-columns: repeat(2, minmax(72px, 1fr));
                gap: 8px;
            }

            .btn {
                min-height: 42px;
                padding: 10px 13px;
                border-radius: 12px;
                font-size: 13px;
            }

            .nav-actions .btn {
                width: auto;
                min-width: 0;
            }

            .hero-actions {
                width: 100%;
                display: grid;
                grid-template-columns: 1fr;
            }

            .hero-actions .btn {
                width: 100%;
            }

            .horizontal-scroll {
                width: 100%;
                display: block;
                overflow: visible;
                scroll-snap-type: none;
                scrollbar-width: none;
            }

            .horizontal-scroll::-webkit-scrollbar {
                display: none;
            }

            .horizontal-panel,
            .horizontal-scroll > .hero,
            .horizontal-scroll > .container.carousel-section,
            .horizontal-scroll > .cta,
            .horizontal-scroll > .site-footer {
                flex: none;
                width: 100%;
                min-width: 0;
                height: auto;
                min-height: auto;
                overflow: visible;
                scroll-snap-align: none;
                padding-left: 0;
                padding-right: 0;
            }

            .hero {
                min-height: auto;
                padding: clamp(28px, 8vw, 44px) 0 clamp(36px, 10vw, 58px);
            }

            .hero-grid {
                gap: 20px;
            }

            .hero h1 {
                font-size: clamp(2.25rem, 12vw, 3.6rem);
                line-height: .98;
            }

            em,
            .gold {
                white-space: normal;
            }

            .hero-sub,
            .section-copy,
            .cta p {
                font-size: 15px;
                line-height: 1.55;
            }

            .badge-row {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 8px;
            }

            .feature-badge {
                width: 100%;
                justify-content: center;
                min-height: 40px;
                padding: 8px 10px;
                text-align: center;
                font-size: 11px;
            }

            .vegetable-chip {
                position: static;
                margin: 8px 8px 0 0;
            }

            .horizontal-scroll > .container.carousel-section {
                display: block;
                max-width: none;
                padding-top: 28px;
                padding-bottom: 28px;
            }

            .carousel-shell {
                width: min(100% - 28px, 680px);
                max-height: none;
                gap: 14px;
            }

            .dashboard-mockup {
                min-height: 0;
                padding: 16px;
            }

            .mockup-grid,
            .footer-grid {
                grid-template-columns: 1fr;
            }

            .grid-4,
            .grid-3,
            .grid-2 {
                grid-template-columns: 1fr;
            }

            .mockup-top,
            .carousel-top {
                align-items: flex-start;
                flex-direction: column;
                gap: 10px;
            }

            .carousel-controls {
                width: 100%;
                justify-content: space-between;
            }

            .arrow {
                width: 44px;
                height: 44px;
            }

            .slide {
                height: auto;
                min-height: 0;
                padding: 16px;
                border-radius: 20px;
                overflow: visible;
            }

            .card,
            .stat-card {
                min-height: auto;
                padding: 16px;
                border-radius: 16px;
            }

            .icon {
                width: 38px;
                height: 38px;
                margin-bottom: 8px;
                border-radius: 12px;
            }

            .icon svg {
                width: 19px;
                height: 19px;
            }

            .section-title,
            .slide h2,
            .cta h2 {
                font-size: clamp(2rem, 10vw, 3rem);
                line-height: 1.03;
            }

            .cta {
                min-height: auto;
                padding: 30px 0 max(38px, env(safe-area-inset-bottom));
            }

            .cta .container {
                width: min(100% - 28px, 680px);
            }

            .cta-card {
                padding: 20px;
                border-radius: 22px;
            }

            .cta-content {
                grid-template-columns: 1fr;
            }

            .cta .btn {
                width: 100%;
            }
        }

        @media (max-width: 520px) {
            .site-header {
                gap: 10px;
                padding-left: 12px;
                padding-right: 12px;
            }

            .brand img {
                width: 40px;
                height: 40px;
            }

            .brand-name {
                font-size: 16px;
            }

            .nav-actions {
                grid-template-columns: 1fr;
                gap: 6px;
            }

            .nav-actions .btn {
                min-height: 36px;
                padding: 8px 10px;
                font-size: 12px;
            }

            .container,
            .carousel-shell,
            .cta .container {
                width: min(100% - 22px, 680px);
            }

            .eyebrow {
                max-width: 100%;
                white-space: normal;
                line-height: 1.25;
            }

            .hero h1 {
                font-size: clamp(2rem, 13vw, 3rem);
            }

            .badge-row {
                grid-template-columns: 1fr;
            }

            .card h3 {
                font-size: 18px;
            }

            .card p,
            .stat-card p {
                font-size: 14px;
            }
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/button-system.css') }}?v={{ filemtime(public_path('css/button-system.css')) }}">
</head>
<body>
    <div class="page">
        @php
            $primaryRoute = auth()->check() ? route('dashboard') : route('register');
            $secondaryRoute = auth()->check() ? route('profile') : route('login');
            $navCtaLabel = auth()->check() ? 'Dashboard' : 'Get Started';
            $heroCtaLabel = auth()->check() ? 'Open Dashboard' : 'Start Your Garden Journey';
            $secondaryCtaLabel = auth()->check() ? 'Profile' : 'Login';
        @endphp

        <header class="container site-header">
            <a href="{{ route('about') }}" class="brand" aria-label="GulayGuideAI About page">
                <img src="{{ asset('images/plants/logo.png') }}" alt="GulayGuideAI Logo">
                <span>
                    <span class="brand-name">GulayGuideAI</span>
                    <span class="brand-tagline">Philippine Vegetable Companion</span>
                </span>
            </a>
            <div class="nav-actions">
                <a href="{{ $secondaryRoute }}" class="btn btn-secondary">{{ $secondaryCtaLabel }}</a>
                <a href="{{ $primaryRoute }}" class="btn btn-primary">{{ $navCtaLabel }}</a>
            </div>
        </header>

        <main class="horizontal-scroll" tabindex="0" aria-label="Horizontal About page sections">
            <section class="hero">
                <div class="container hero-grid">
                    <div>
                        <div class="eyebrow">AI-powered vegetable gardening</div>
                        <h1>Grow smarter, <em>harvest better.</em></h1>
                        <p class="hero-sub">
                            GulayGuideAI helps Filipino vegetable growers make better planting, watering, and harvesting decisions with AI care schedules, weather-aware guidance, and smart reminders.
                        </p>
                        <div class="hero-actions">
                            <a href="{{ $primaryRoute }}" class="btn btn-primary">{{ $heroCtaLabel }}</a>
                            <a href="{{ $secondaryRoute }}" class="btn btn-secondary">{{ $secondaryCtaLabel }}</a>
                        </div>
                        <div class="badge-row" aria-label="GulayGuideAI highlights">
                            <span class="feature-badge">AI care schedules</span>
                            <span class="feature-badge">Weather-aware tasks</span>
                            <span class="feature-badge">Philippine vegetables</span>
                            <span class="feature-badge">Plant reminders</span>
                        </div>
                    </div>

                    <div class="hero-visual" aria-hidden="true">
                        <span class="vegetable-chip chip-one">Pechay care ready</span>
                        <span class="vegetable-chip chip-two">Rain check active</span>
                        <span class="vegetable-chip chip-three">Harvest window soon</span>
                        <div class="dashboard-mockup">
                            <div class="mockup-top">
                                <div>
                                    <div class="eyebrow" style="margin-bottom: 10px;">Garden intelligence</div>
                                    <h2 class="mockup-title">Today’s AI garden plan</h2>
                                </div>
                                <span class="ai-chip">AI Live</span>
                            </div>
                            <div class="mockup-grid">
                                <article class="mock-card large">
                                    <h3>Plant progress</h3>
                                    <p class="section-copy" style="font-size: 15px;">Schedules adjust as your garden, plant stage, and weather conditions change.</p>
                                    <div class="plant-status">
                                        <div class="status-row"><span>Kamatis</span><div class="bar"><span style="width: 78%;"></span></div><span>78%</span></div>
                                        <div class="status-row"><span>Pechay</span><div class="bar"><span style="width: 64%;"></span></div><span>64%</span></div>
                                        <div class="status-row"><span>Talong</span><div class="bar"><span style="width: 52%;"></span></div><span>52%</span></div>
                                    </div>
                                </article>
                                <article class="mock-card">
                                    <h3>Weather signal</h3>
                                    <div class="weather-orb">29</div>
                                    <p>Water lightly in the late afternoon. Rain chances may reduce tomorrow's watering task.</p>
                                </article>
                                <article class="mock-card">
                                    <h3>Smart tasks</h3>
                                    <div class="task-list">
                                        <span>Check soil moisture</span>
                                        <span>Prune dry leaves</span>
                                        <span>Review harvest timing</span>
                                    </div>
                                </article>
                            </div>
                        </div>
                    </div>
                </div>
            </section>


                <section class="container carousel-section" id="features" aria-labelledby="features-slider-title">
                    <div class="carousel-shell" data-carousel>
                        <div class="carousel-top">
                            <div>
                                <div class="section-kicker">Features</div>
                                <h2 class="section-title" id="features-slider-title">A toolkit for&nbsp;<em>smarter vegetable care.</em></h2>
                            </div>
                            <div class="carousel-controls">
                                <button class="arrow" type="button" data-prev aria-label="Previous feature slide">‹</button>
                                <button class="arrow" type="button" data-next aria-label="Next feature slide">›</button>
                            </div>
                        </div>
                        <div class="carousel" tabindex="0" aria-roledescription="carousel">
                            <div class="track">
                                <article class="slide" aria-label="Feature set one">
                                    <div class="grid grid-3">
                                        <article class="card"><span class="icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M8 2v4"/><path d="M16 2v4"/><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M3 10h18"/></svg></span><h3>Personalized Care Schedules</h3><p>Organized plans for watering, checking, maintenance, and harvest preparation.</p><span class="benefit">Benefit: fewer missed tasks</span></article>
                                        <article class="card"><span class="icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M17.5 19H7a4 4 0 1 1 .6-7.95A6 6 0 0 1 19 13a3 3 0 0 1-1.5 6Z"/><path d="M8 19v2"/><path d="M13 19v2"/><path d="M18 19v2"/></svg></span><h3>Weather-Aware Guidance</h3><p>Recommendations that consider weather before users water, prune, or reschedule care.</p><span class="benefit">Benefit: better timing</span></article>
                                        <article class="card"><span class="icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg></span><h3>Smart Task Reminders</h3><p>Helpful notifications for important garden activities and scheduled plant care.</p><span class="benefit">Benefit: consistent care</span></article>
                                    </div>
                                </article>
                                <article class="slide" aria-label="Feature set two">
                                    <div class="grid grid-3">
                                        <article class="card"><span class="icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3v3"/><path d="M18.4 5.6l-2.1 2.1"/><path d="M21 12h-3"/><path d="M12 18v3"/><circle cx="12" cy="12" r="3"/></svg></span><h3>AI Gardening Insights</h3><p>Plain-language guidance that helps users understand what their vegetables need next.</p><span class="benefit">Benefit: clearer decisions</span></article>
                                        <article class="card"><span class="icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 19V5"/><path d="M4 19h16"/><path d="m7 15 4-4 3 3 5-7"/></svg></span><h3>Plant Progress Tracking</h3><p>Track care work, plant schedules, and garden progress as vegetables grow.</p><span class="benefit">Benefit: visible growth</span></article>
                                        <article class="card"><span class="icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M4 4.5A2.5 2.5 0 0 1 6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15Z"/><path d="M8 7h8"/><path d="M8 11h8"/></svg></span><h3>Filipino Vegetable Database</h3><p>Locally relevant vegetable information for growers in Philippine environments.</p><span class="benefit">Benefit: local relevance</span></article>
                                    </div>
                                </article>
                            </div>
                        </div>
                        <div class="dots" role="tablist" aria-label="Feature slides"></div>
                    </div>
                </section>

                <section class="container carousel-section" aria-labelledby="benefits-slider-title">
                    <div class="carousel-shell" data-carousel>
                        <div class="carousel-top">
                            <div>
                                <div class="section-kicker">Why choose us</div>
                                <h2 class="section-title" id="benefits-slider-title">Designed around the way&nbsp;<em>Filipinos grow food.</em></h2>
                            </div>
                            <div class="carousel-controls">
                                <button class="arrow" type="button" data-prev aria-label="Previous benefit slide">‹</button>
                                <button class="arrow" type="button" data-next aria-label="Next benefit slide">›</button>
                            </div>
                        </div>
                        <div class="carousel" tabindex="0" aria-roledescription="carousel">
                            <div class="track">
                                <article class="slide" aria-label="Benefits one">
                                    <div class="grid grid-3">
                                        <article class="card"><span class="icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3v18"/><path d="M5 8h14"/><path d="M7 16h10"/></svg></span><h3>AI-Powered Recommendations</h3><p>Get care guidance that adapts to plant context and user garden details.</p></article>
                                        <article class="card"><span class="icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M17.5 19H7a4 4 0 1 1 .6-7.95A6 6 0 0 1 19 13a3 3 0 0 1-1.5 6Z"/></svg></span><h3>Weather-Aware Planning</h3><p>Use local weather signals to plan watering and maintenance intelligently.</p></article>
                                        <article class="card"><span class="icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M8 2v4"/><path d="M16 2v4"/><rect x="3" y="4" width="18" height="18" rx="2"/></svg></span><h3>Personalized Care Schedules</h3><p>Turn vegetable care into clear daily, weekly, and seasonal routines.</p></article>
                                    </div>
                                </article>
                                <article class="slide" aria-label="Benefits two">
                                    <div class="grid grid-3">
                                        <article class="card"><span class="icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M4 4.5A2.5 2.5 0 0 1 6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15Z"/></svg></span><h3>Philippine Vegetable Expertise</h3><p>Focus on vegetables and growing needs familiar to Filipino households.</p></article>
                                        <article class="card"><span class="icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg></span><h3>Smart Reminders</h3><p>Keep users aware of watering, checking, pruning, and harvest prep tasks.</p></article>
                                        <article class="card"><span class="icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 19V5"/><path d="M4 19h16"/><path d="m7 15 4-4 3 3 5-7"/></svg></span><h3>Growth Tracking</h3><p>See plant care history and progress signals in one simple dashboard.</p></article>
                                    </div>
                                </article>
                            </div>
                        </div>
                        <div class="dots" role="tablist" aria-label="Benefit slides"></div>
                    </div>
                </section>

                <section class="container carousel-section" aria-labelledby="users-slider-title">
                    <div class="carousel-shell" data-carousel>
                        <div class="carousel-top">
                            <div>
                                <div class="section-kicker">Target users</div>
                                <h2 class="section-title" id="users-slider-title">Helpful for growers at&nbsp;<em>every starting point.</em></h2>
                            </div>

                        </div>
                        <div class="carousel" tabindex="0" aria-roledescription="carousel">
                            <div class="track">
                                <article class="slide" aria-label="Target users">
                                    <div class="grid grid-4">
                                        <article class="card"><span class="icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 22V12"/><path d="M12 12C7 12 4 9 4 4c5 0 8 3 8 8Z"/><path d="M12 12c5 0 8-3 8-8-5 0-8 3-8 8Z"/></svg></span><h3>Beginner Gardeners</h3><p>Start with clearer steps and friendlier plant care guidance.</p></article>
                                        <article class="card"><span class="icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 11 12 3l9 8"/><path d="M5 10v10h14V10"/><path d="M9 20v-6h6v6"/></svg></span><h3>Home Vegetable Growers</h3><p>Manage backyard and container vegetables with practical reminders.</p></article>
                                        <article class="card"><span class="icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="9" width="6" height="12"/><rect x="15" y="5" width="6" height="16"/><rect x="9" y="13" width="6" height="8"/><path d="M7 5c3 0 5 2 5 5-3 0-5-2-5-5Z"/></svg></span><h3>Urban Gardeners</h3><p>Support small-space planting in balconies, patios, and city homes.</p></article>
                                        <article class="card"><span class="icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/><path d="M22 10v6"/></svg></span><h3>Students and Educators</h3><p>Learn plant care concepts through hands-on vegetable growing.</p></article>
                                    </div>
                                </article>
                            </div>
                        </div>
                        <div class="dots" role="tablist" aria-label="Target user slides"></div>
                    </div>
                </section>

            <section class="cta">
                <div class="container">
                    <div class="cta-card">
                        <div class="cta-content">
                            <div>
                                <h2>Ready to grow healthier vegetables with&nbsp;<em>AI?</em></h2>
                                <p>Build a smarter garden routine with personalized schedules, weather-aware suggestions, growth tracking, and reminders made for Filipino vegetable growers.</p>
                            </div>
                            <a href="{{ $primaryRoute }}" class="btn btn-primary">{{ $heroCtaLabel }}</a>
                        </div>
                    </div>
                </div>
            </section>

        </main>
    </div>

    <script src="{{ asset('js/pwa-registration.js') }}"></script>
    <script>
        const horizontalPage = document.querySelector('.horizontal-scroll');
        let pageScrollLocked = false;

        function goToHorizontalPanel(direction) {
            if (!horizontalPage || pageScrollLocked) return;

            const panels = Array.from(horizontalPage.children);
            const currentIndex = Math.round(horizontalPage.scrollLeft / Math.max(1, horizontalPage.clientWidth));
            const nextIndex = Math.max(0, Math.min(panels.length - 1, currentIndex + direction));

            if (nextIndex === currentIndex) return;

            pageScrollLocked = true;
            panels[nextIndex].scrollIntoView({ behavior: 'smooth', inline: 'start', block: 'nearest' });

            window.setTimeout(() => {
                pageScrollLocked = false;
            }, 720);
        }

        horizontalPage?.addEventListener('wheel', (event) => {
            if (Math.abs(event.deltaY) <= Math.abs(event.deltaX)) return;

            const target = event.target;
            const scrollablePanel = target?.closest?.('.horizontal-scroll > *');
            const canScrollVertically = scrollablePanel
                && scrollablePanel.scrollHeight > scrollablePanel.clientHeight
                && ((event.deltaY > 0 && scrollablePanel.scrollTop + scrollablePanel.clientHeight < scrollablePanel.scrollHeight - 1)
                    || (event.deltaY < 0 && scrollablePanel.scrollTop > 0));

            if (canScrollVertically) return;

            event.preventDefault();
            goToHorizontalPanel(event.deltaY > 0 ? 1 : -1);
        }, { passive: false });

        horizontalPage?.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowRight' || event.key === 'PageDown') {
                event.preventDefault();
                goToHorizontalPanel(1);
            }

            if (event.key === 'ArrowLeft' || event.key === 'PageUp') {
                event.preventDefault();
                goToHorizontalPanel(-1);
            }
        });

        document.querySelectorAll('[data-carousel]').forEach((shell) => {
            const track = shell.querySelector('.track');
            const slides = Array.from(shell.querySelectorAll('.slide'));
            const prev = shell.querySelector('[data-prev]');
            const next = shell.querySelector('[data-next]');
            const dots = shell.querySelector('.dots');
            const viewport = shell.querySelector('.carousel');
            let index = 0;
            let startX = 0;
            let deltaX = 0;

            if (!track || slides.length === 0) return;

            slides.forEach((_, dotIndex) => {
                const dot = document.createElement('button');
                dot.className = 'dot';
                dot.type = 'button';
                dot.setAttribute('role', 'tab');
                dot.setAttribute('aria-label', `Go to slide ${dotIndex + 1}`);
                dot.addEventListener('click', () => goTo(dotIndex));
                dots.appendChild(dot);
            });

            const dotButtons = Array.from(dots.querySelectorAll('.dot'));

            function goTo(nextIndex) {
                index = (nextIndex + slides.length) % slides.length;
                track.style.transform = `translate3d(${-index * 100}%, 0, 0)`;
                slides.forEach((slide, slideIndex) => {
                    slide.setAttribute('aria-hidden', slideIndex === index ? 'false' : 'true');
                });
                dotButtons.forEach((dot, dotIndex) => {
                    dot.setAttribute('aria-selected', dotIndex === index ? 'true' : 'false');
                    dot.tabIndex = dotIndex === index ? 0 : -1;
                });
            }

            prev?.addEventListener('click', () => goTo(index - 1));
            next?.addEventListener('click', () => goTo(index + 1));

            viewport?.addEventListener('keydown', (event) => {
                if (event.key === 'ArrowLeft') {
                    event.preventDefault();
                    goTo(index - 1);
                }
                if (event.key === 'ArrowRight') {
                    event.preventDefault();
                    goTo(index + 1);
                }
            });

            viewport?.addEventListener('pointerdown', (event) => {
                startX = event.clientX;
                deltaX = 0;
                viewport.setPointerCapture?.(event.pointerId);
            });

            viewport?.addEventListener('pointermove', (event) => {
                deltaX = event.clientX - startX;
            });

            viewport?.addEventListener('pointerup', () => {
                if (Math.abs(deltaX) > 60) {
                    goTo(index + (deltaX < 0 ? 1 : -1));
                }
                startX = 0;
                deltaX = 0;
            });

            goTo(0);
        });
    </script>
</body>
</html>
