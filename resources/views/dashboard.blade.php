<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dashboard - GulayGuideAI</title>
    <meta name="theme-color" content="#1a3a2a">
    <meta name="description" content="GulayGuideAI - Your AI-powered vegetable gardening companion">
    
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/gulayguide.css') }}">
    <link rel="stylesheet" href="{{ asset('css/toast-ui.css') }}?v={{ filemtime(public_path('css/toast-ui.css')) }}">
    <style>
        #dashboardApp .market-section {
            margin-bottom: 2.5rem;
        }

        #dashboardApp .market-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.25rem;
            margin-top: 1.5rem;
        }

        #dashboardApp .market-card {
            background: linear-gradient(180deg, rgba(249, 253, 249, 0.95) 0%, #ffffff 100%);
            border: 1px solid rgba(56, 142, 60, 0.12);
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 18px 40px rgba(35, 65, 35, 0.08);
            min-height: 180px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 0.75rem;
        }

        #dashboardApp .market-card h3 {
            margin: 0;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #2e7d32;
        }

        #dashboardApp .market-value {
            font-size: 2rem;
            font-weight: 700;
            color: #1a2818;
            line-height: 1.1;
        }

        #dashboardApp .market-sub {
            color: #4a5e46;
            line-height: 1.6;
            font-size: 0.95rem;
        }

        #dashboardApp .metric-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            padding: 0.55rem 0.95rem;
            border-radius: 999px;
            font-size: 0.84rem;
            font-weight: 700;
            color: #ffffff;
            background: #4caf50;
        }

        #dashboardApp .metric-pill.warning { background: #f9a825; }
        #dashboardApp .metric-pill.danger { background: #d32f2f; }

        #dashboardApp .section-header {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            align-items: center;
            flex-wrap: wrap;
        }

        #dashboardApp .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.85rem 1.2rem;
            border-radius: 999px;
            font-weight: 700;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }

        #dashboardApp .btn-primary {
            background: #2e7d32;
            color: #ffffff;
            border: 1px solid rgba(46, 125, 50, 0.25);
        }

        #dashboardApp .btn-primary:hover {
            background: #245924;
        }

        #dashboardApp .loading-card {
            justify-content: center;
            align-items: center;
            text-align: center;
            color: #4a5e46;
        }

        #dashboardApp .loading-spinner {
            width: 32px;
            height: 32px;
            border: 4px solid rgba(76, 175, 80, 0.2);
            border-top-color: #4caf50;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 1rem auto 0;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        #dashboardApp .market-card.error-card {
            background: rgba(255, 235, 238, 0.95);
            border-color: #ef5350;
            color: #b71c1c;
        }
        /* Summary cards */
        /* Allow dashboard content to use the full page width (no centered max-width) */
        #dashboardApp .right-panel > main { max-width: none !important; width: 100% !important; padding-left: 32px !important; padding-right: 32px !important; }
        /* Make dashboard container stretch to available width and use side padding instead of centering */
        #dashboardApp .dashboard-container { max-width: none !important; margin: 0; width: 100%; padding: 0 24px; box-sizing: border-box; }

        #dashboardApp .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 1rem;
            margin: 1.5rem 0;
            align-items: stretch;
        }

        #dashboardApp .summary-card {
            background: white;
            border: 1px solid rgba(34,62,40,0.06);
            border-radius: 12px;
            padding: 0.9rem 1rem;
            box-shadow: 0 8px 20px rgba(31,55,34,0.04);
            text-align: left;
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
            justify-content: center;
        }

        #dashboardApp .summary-card .label {
            font-size: 0.75rem;
            color: var(--text-muted);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }

        #dashboardApp .summary-card .value {
            font-size: 1.4rem;
            font-weight: 800;
            color: var(--text-dark);
        }

        /* Color variants with full colored backgrounds */
        #dashboardApp .summary-card { background: white; color: var(--text-dark); }
        #dashboardApp .summary-card.green { 
            background: linear-gradient(135deg, rgba(76, 175, 80, 0.12) 0%, rgba(76, 175, 80, 0.08) 100%);
            border: 1px solid rgba(76, 175, 80, 0.2);
        }
        #dashboardApp .summary-card.yellow { 
            background: linear-gradient(135deg, rgba(255, 179, 0, 0.12) 0%, rgba(255, 179, 0, 0.08) 100%);
            border: 1px solid rgba(255, 179, 0, 0.2);
        }
        #dashboardApp .summary-card.red { 
            background: linear-gradient(135deg, rgba(229, 115, 115, 0.12) 0%, rgba(229, 115, 115, 0.08) 100%);
            border: 1px solid rgba(229, 115, 115, 0.2);
        }
        #dashboardApp .summary-card.blue { 
            background: linear-gradient(135deg, rgba(37, 99, 235, 0.12) 0%, rgba(37, 99, 235, 0.08) 100%);
            border: 1px solid rgba(37, 99, 235, 0.2);
        }

        #dashboardApp .summary-card.green .value { color: var(--green-mid); }
        #dashboardApp .summary-card.yellow .value { color: var(--gold); }
        #dashboardApp .summary-card.red .value { color: var(--error); }
        #dashboardApp .summary-card.blue .value { color: #2563eb; }

        /* Generic section card */
        #dashboardApp .section-card {
            background: white;
            border: 1px solid rgba(34,62,40,0.08);
            border-radius: 14px;
            padding: 1.5rem;
            box-shadow: 0 10px 30px rgba(31,55,34,0.06);
            margin-bottom: 1.5rem;
        }

        #dashboardApp .section-card h2 {
            margin: 0 0 0.5rem 0;
            font-size: 1rem;
            font-weight: 800;
            color: #1a2818;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        #dashboardApp .section-card h3 {
            margin: 0 0 1rem 0;
            font-size: 0.95rem;
            font-weight: 800;
            color: #1a2818;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        #dashboardApp .section-card > .task-meta {
            margin-bottom: 1rem;
            font-size: 0.9rem;
        }

        /* Category usage donut */
        #dashboardApp .category-donut-wrap {
            display: grid;
            grid-template-columns: minmax(190px, 260px) minmax(0, 1fr);
            gap: 1.5rem;
            align-items: center;
        }

        #dashboardApp .category-donut {
            position: relative;
            width: min(100%, 240px);
            aspect-ratio: 1;
            border-radius: 50%;
            margin: 0 auto;
            background: var(--category-donut-gradient);
            box-shadow: 0 18px 42px rgba(31, 55, 34, 0.12);
        }

        #dashboardApp .category-donut::before {
            content: '';
            position: absolute;
            inset: 18%;
            border-radius: 50%;
            background: #ffffff;
            box-shadow: inset 0 0 0 1px rgba(34, 62, 40, 0.08);
        }

        #dashboardApp .category-donut-center {
            position: absolute;
            inset: 28%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            z-index: 1;
        }

        #dashboardApp .category-donut-total {
            color: #1a2818;
            font-size: clamp(1.6rem, 3vw, 2.35rem);
            font-weight: 800;
            line-height: 1;
        }

        #dashboardApp .category-donut-caption {
            margin-top: 0.35rem;
            color: var(--text-muted);
            font-size: 0.78rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        #dashboardApp .category-legend {
            display: grid;
            gap: 0.75rem;
        }

        #dashboardApp .category-row {
            display: grid;
            grid-template-columns: auto minmax(0, 1fr) auto auto;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem;
            background: linear-gradient(135deg, rgba(76, 175, 80, 0.05) 0%, rgba(76, 175, 80, 0.02) 100%);
            border-radius: 10px;
            border: 1px solid rgba(76, 175, 80, 0.1);
        }

        #dashboardApp .category-swatch {
            width: 0.8rem;
            height: 0.8rem;
            border-radius: 50%;
            background: var(--category-color);
            box-shadow: 0 0 0 3px rgba(255, 255, 255, 0.72);
        }

        #dashboardApp .category-label {
            color: #1a2818;
            font-weight: 700;
            font-size: 0.9rem;
            overflow-wrap: anywhere;
        }

        #dashboardApp .category-percent,
        #dashboardApp .category-count {
            min-width: 46px;
            text-align: right;
            color: #1a2818;
            font-size: 0.9rem;
            font-weight: 700;
        }

        #dashboardApp .task-list,
        #dashboardApp .notifications-list {
            display: grid;
            gap: 0.75rem;
            margin-top: 0.75rem;
        }

        #dashboardApp .task-item,
        #dashboardApp .notification-item {
            background: linear-gradient(135deg, rgba(76, 175, 80, 0.08) 0%, rgba(76, 175, 80, 0.04) 100%);
            border-radius: 12px;
            padding: 1rem;
            border: 1px solid rgba(76, 175, 80, 0.15);
            display:flex;
            justify-content:space-between;
            align-items:center;
            gap:0.75rem;
            color: var(--text-dark);
            transition: all 0.2s ease;
        }

        #dashboardApp .task-item:hover,
        #dashboardApp .notification-item:hover {
            box-shadow: 0 4px 12px rgba(76, 175, 80, 0.1);
            border-color: rgba(76, 175, 80, 0.25);
        }

        #dashboardApp .task-meta {
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        /* Metric pills */
        #dashboardApp .metric-pill { background: var(--green-mid); color: #fff; }
        #dashboardApp .metric-pill.success { background: linear-gradient(135deg,var(--green-fresh),var(--green-mid)); }
        #dashboardApp .metric-pill.warning { background: var(--warn); }
        #dashboardApp .metric-pill.danger { background: var(--error); }

        /* Dashboard grid */
        /* Give left column more room and right column a flexible sidebar width */
        #dashboardApp .dashboard-grid { display:grid; grid-template-columns: 1fr minmax(240px, 360px); gap:1.5rem; align-items:start; }

        /* Responsive adjustments */
        @media (max-width: 1000px) {
            #dashboardApp .dashboard-grid { grid-template-columns: 1fr; }
            #dashboardApp aside { order: 2; }
            #dashboardApp .dashboard-container { padding-left: 16px !important; padding-right: 16px !important; }
            #dashboardApp .summary-grid { grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); }
        }

        @media (max-width: 600px) {
            #dashboardApp .market-card { padding: 1rem; min-height: auto; }
            #dashboardApp .market-value { font-size: 1.6rem; }
            #dashboardApp .market-grid { grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); }
        }

        #dashboardApp aside h3 { 
            margin: 0 0 0.75rem 0; 
            color: #1a2818;
            font-size: 0.95rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        #dashboardApp .market-card { 
            background: linear-gradient(135deg, rgba(76, 175, 80, 0.15) 0%, rgba(76, 175, 80, 0.08) 100%);
            border: 1.5px solid rgba(76, 175, 80, 0.25);
            border-radius: 12px;
            transition: all 0.2s ease;
        }

        #dashboardApp .market-card:hover {
            box-shadow: 0 4px 12px rgba(76, 175, 80, 0.1);
            border-color: rgba(76, 175, 80, 0.35);
        }

        /* Weather card - use darker dashboard green gradient (match main banner) */
        #dashboardApp section[data-navigate="weather"] .market-card {
            background: linear-gradient(135deg, #163F2E 0%, #234F3E 100%);
            border-color: rgba(20, 63, 46, 0.55);
            color: #ffffff;
        }

        #dashboardApp section[data-navigate="weather"] .market-card:hover {
            border-color: rgba(20, 63, 46, 0.75);
            box-shadow: 0 4px 12px rgba(20, 63, 46, 0.25);
        }

        /* Clickable sections */
        #dashboardApp .clickable-section {
            cursor: pointer;
            transition: all 0.2s ease;
        }

        #dashboardApp .clickable-section:hover {
            transform: translateY(-2px);
        }

        #dashboardApp .task-item.clickable,
        #dashboardApp .notification-item.clickable,
        #dashboardApp .plant-snapshot-item.clickable {
            cursor: pointer;
        }

        #dashboardApp .task-item.clickable:hover,
        #dashboardApp .notification-item.clickable:hover,
        #dashboardApp .plant-snapshot-item.clickable:hover {
            box-shadow: 0 6px 16px rgba(76, 175, 80, 0.15) !important;
            transform: translateY(-2px);
        }

        /* Plant Snapshot - hide items after first 2 by default */
        #dashboardApp .plant-snapshot-item[data-index="2"],
        #dashboardApp .plant-snapshot-item[data-index="3"],
        #dashboardApp .plant-snapshot-item[data-index="4"],
        #dashboardApp .plant-snapshot-item[data-index="5"],
        #dashboardApp .plant-snapshot-item[data-index="6"],
        #dashboardApp .plant-snapshot-item[data-index="7"],
        #dashboardApp .plant-snapshot-item[data-index="8"],
        #dashboardApp .plant-snapshot-item[data-index="9"] {
            display: none;
        }

        #dashboardApp .plant-snapshot-item.show-all {
            display: block !important;
        }

        #dashboardApp #seeMorePlants {
            font-size: 0.9rem;
            padding: 0.7rem 1rem;
        }

        body {
            background:
                radial-gradient(circle at 12% 6%, rgba(232, 201, 111, .2), transparent 26%),
                radial-gradient(circle at 88% 12%, rgba(82, 183, 136, .18), transparent 31%),
                radial-gradient(circle at 45% 100%, rgba(45, 138, 93, .3), transparent 38%),
                linear-gradient(150deg, #1f6b45 0%, #0f5132 34%, #0b3323 68%, #061f16 100%);
        }

        #dashboardApp {
            --about-green-950: #061f16;
            --about-green-900: #0b3323;
            --about-green-800: #0f5132;
            --about-green-700: #1f6b45;
            --about-green-300: #95d5b2;
            --about-cream: #f8f4ec;
            --about-cream-soft: rgba(248, 244, 236, .84);
            --about-gold: #c9a84c;
            --about-gold-light: #e8c96f;
            --about-border: rgba(232, 201, 111, .34);
            --about-shadow: 0 28px 70px rgba(0, 0, 0, .28);
        }

        #dashboardApp .right-panel {
            background:
                radial-gradient(circle at 12% 6%, rgba(232, 201, 111, .2), transparent 26%),
                radial-gradient(circle at 88% 12%, rgba(82, 183, 136, .18), transparent 31%),
                radial-gradient(circle at 45% 100%, rgba(45, 138, 93, .3), transparent 38%),
                linear-gradient(150deg, var(--about-green-700) 0%, var(--about-green-800) 34%, var(--about-green-900) 68%, var(--about-green-950) 100%) !important;
            color: var(--about-cream);
        }

        #dashboardApp .right-panel::before {
            width: 100%;
            background-image: url("data:image/svg+xml,%3Csvg width='140' height='140' viewBox='0 0 140 140' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' stroke='%2395d5b2' stroke-opacity='.42' stroke-width='1.2'%3E%3Cpath d='M32 103C19 72 29 43 63 26c15 33 4 63-31 77Z'/%3E%3Cpath d='M39 91c9-24 21-43 24-65'/%3E%3Cpath d='M85 112c-13-28-5-53 26-70 14 31 4 58-26 70Z'/%3E%3Cpath d='M91 101c8-23 16-39 20-59'/%3E%3C/g%3E%3C/svg%3E");
            background-size: 220px 220px;
            opacity: .16;
            pointer-events: none;
        }

        #dashboardApp .page-header h1 {
            color: var(--about-cream) !important;
        }

        #dashboardApp .page-header p {
            color: var(--about-cream-soft) !important;
        }

        #dashboardApp .summary-card,
        #dashboardApp .summary-card.green,
        #dashboardApp .summary-card.yellow,
        #dashboardApp .summary-card.red,
        #dashboardApp .summary-card.blue,
        #dashboardApp .section-card,
        #dashboardApp .market-card,
        #dashboardApp .task-item,
        #dashboardApp .notification-item,
        #dashboardApp .category-row {
            border: 1px solid var(--about-border) !important;
            background:
                radial-gradient(circle at 100% 0%, rgba(232, 201, 111, .16), transparent 36%),
                linear-gradient(145deg, rgba(255, 255, 255, .12), rgba(6, 31, 22, .62)) !important;
            box-shadow: var(--about-shadow) !important;
            color: var(--about-cream) !important;
            backdrop-filter: blur(18px);
        }

        #dashboardApp .summary-card .label,
        #dashboardApp .section-card h2,
        #dashboardApp .section-card h3,
        #dashboardApp aside h3,
        #dashboardApp .market-card h3 {
            color: var(--about-gold-light) !important;
        }

        #dashboardApp .summary-card .value,
        #dashboardApp .summary-card.green .value,
        #dashboardApp .summary-card.yellow .value,
        #dashboardApp .summary-card.red .value,
        #dashboardApp .summary-card.blue .value,
        #dashboardApp .market-value,
        #dashboardApp .category-label,
        #dashboardApp .category-donut-total {
            color: var(--about-cream) !important;
        }

        #dashboardApp .task-meta,
        #dashboardApp .market-sub,
        #dashboardApp .category-count,
        #dashboardApp .category-percent,
        #dashboardApp .category-donut-caption {
            color: var(--about-cream-soft) !important;
        }

        #dashboardApp .category-donut::before {
            background:
                radial-gradient(circle at 35% 25%, rgba(248, 244, 236, .12), transparent 36%),
                linear-gradient(145deg, rgba(15, 81, 50, .96), rgba(6, 31, 22, .94)) !important;
            box-shadow: inset 0 0 0 1px rgba(248, 244, 236, .12);
        }

        #dashboardApp .metric-pill.success {
            background: linear-gradient(90deg, var(--about-gold-light), var(--about-green-300)) !important;
        }

        #dashboardApp .metric-pill,
        #dashboardApp .metric-pill.warning {
            color: #173121 !important;
            background: linear-gradient(135deg, var(--about-gold-light), var(--about-gold)) !important;
            box-shadow: 0 14px 30px rgba(232, 201, 111, .18);
        }

        #dashboardApp .metric-pill.danger {
            color: var(--about-cream) !important;
            background: linear-gradient(135deg, #b84a3f, #7d251d) !important;
        }

        #dashboardApp .btn-primary {
            color: #142a1d !important;
            background: linear-gradient(135deg, var(--about-gold-light), var(--about-gold)) !important;
            border: 1px solid rgba(232, 201, 111, .42) !important;
            box-shadow: 0 16px 38px rgba(232, 201, 111, .22);
        }

        #dashboardApp .btn-primary:hover {
            background: linear-gradient(135deg, #f0d781, var(--about-gold)) !important;
            box-shadow: 0 22px 44px rgba(0, 0, 0, .24);
        }

        #dashboardApp section[data-navigate="weather"] .market-card {
            border-color: var(--about-border) !important;
            background:
                radial-gradient(circle at 100% 0%, rgba(232, 201, 111, .2), transparent 36%),
                linear-gradient(145deg, rgba(255, 255, 255, .12), rgba(6, 31, 22, .72)) !important;
        }

        /* Final dashboard theme pass: About-inspired, but each card keeps its own accent. */
        #dashboardApp {
            --dash-radius: 18px;
            --dash-border-soft: rgba(248, 244, 236, .14);
            --dash-shadow-soft: 0 20px 48px rgba(0, 0, 0, .22);
            --dash-shadow-card: 0 16px 34px rgba(0, 0, 0, .18);
        }

        #dashboardApp .right-panel {
            padding: 42px clamp(18px, 3vw, 48px) !important;
        }

        #dashboardApp .right-panel > main {
            position: relative;
            z-index: 1;
            max-width: 1440px !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
        }

        #dashboardApp .page-header {
            margin-bottom: clamp(22px, 3vw, 34px) !important;
            padding-bottom: 0;
        }

        #dashboardApp .page-header h1 {
            font-size: clamp(28px, 3vw, 42px) !important;
            line-height: 1.05 !important;
        }

        #dashboardApp .dashboard-container {
            padding: 0 !important;
        }

        #dashboardApp .summary-grid {
            grid-template-columns: repeat(4, minmax(150px, 1fr));
            gap: clamp(14px, 1.7vw, 22px);
            margin: 0 0 clamp(18px, 2.4vw, 28px);
        }

        #dashboardApp .summary-card {
            position: relative;
            overflow: hidden;
            min-height: 128px;
            padding: 18px 20px;
            border-radius: var(--dash-radius);
            border: 1px solid var(--dash-border-soft) !important;
            box-shadow: var(--dash-shadow-card) !important;
            isolation: isolate;
        }

        #dashboardApp .summary-card::before {
            content: '';
            position: absolute;
            inset: 0;
            z-index: -1;
            opacity: .95;
        }

        #dashboardApp .summary-card::after {
            content: '';
            position: absolute;
            right: -34px;
            top: -40px;
            width: 112px;
            height: 112px;
            border-radius: 50%;
            background: rgba(248, 244, 236, .11);
            box-shadow: -42px 74px 0 rgba(248, 244, 236, .055);
            pointer-events: none;
        }

        #dashboardApp .summary-card.green::before {
            background:
                radial-gradient(circle at 100% 0%, rgba(232, 201, 111, .18), transparent 42%),
                linear-gradient(145deg, rgba(31, 107, 69, .96), rgba(6, 31, 22, .86));
        }

        #dashboardApp .summary-card.yellow::before {
            background:
                radial-gradient(circle at 100% 0%, rgba(248, 244, 236, .24), transparent 42%),
                linear-gradient(145deg, rgba(232, 201, 111, .94), rgba(126, 101, 31, .9));
        }

        #dashboardApp .summary-card.red::before {
            background:
                radial-gradient(circle at 100% 0%, rgba(232, 201, 111, .18), transparent 42%),
                linear-gradient(145deg, rgba(99, 118, 54, .94), rgba(45, 62, 31, .92));
        }

        #dashboardApp .summary-card.blue::before {
            background:
                radial-gradient(circle at 100% 0%, rgba(149, 213, 178, .2), transparent 42%),
                linear-gradient(145deg, rgba(45, 138, 93, .94), rgba(11, 51, 35, .92));
        }

        #dashboardApp .summary-card .label {
            color: rgba(248, 244, 236, .76) !important;
            font-size: .78rem;
            letter-spacing: .1em;
        }

        #dashboardApp .summary-card .value {
            color: var(--about-cream) !important;
            font-size: clamp(1.7rem, 2.4vw, 2.25rem);
            line-height: 1;
            margin-top: 6px;
        }

        #dashboardApp .summary-card .task-meta {
            color: rgba(248, 244, 236, .82) !important;
            margin-top: 6px;
        }

        #dashboardApp .section-card {
            border-radius: var(--dash-radius);
            border: 1px solid rgba(232, 201, 111, .3) !important;
            background:
                radial-gradient(circle at 100% 0%, rgba(232, 201, 111, .12), transparent 34%),
                linear-gradient(145deg, rgba(255, 255, 255, .13), rgba(6, 31, 22, .58)) !important;
            box-shadow: var(--dash-shadow-soft) !important;
            padding: clamp(18px, 2vw, 26px);
            margin-bottom: clamp(18px, 2vw, 24px);
        }

        #dashboardApp .section-card h2,
        #dashboardApp .section-card h3,
        #dashboardApp aside h3 {
            color: var(--about-gold-light) !important;
            letter-spacing: .08em;
        }

        #dashboardApp .dashboard-grid {
            grid-template-columns: minmax(0, 1fr) minmax(260px, 360px);
            gap: clamp(18px, 2vw, 26px);
        }

        #dashboardApp .category-row,
        #dashboardApp .task-item,
        #dashboardApp .notification-item,
        #dashboardApp .market-card {
            border-radius: 14px;
            box-shadow: 0 10px 24px rgba(0, 0, 0, .14) !important;
        }

        #dashboardApp .category-row {
            background: linear-gradient(135deg, rgba(149, 213, 178, .16), rgba(6, 31, 22, .34)) !important;
            border-color: rgba(149, 213, 178, .22) !important;
        }

        #dashboardApp .task-item {
            background: linear-gradient(135deg, rgba(149, 213, 178, .18), rgba(15, 81, 50, .42)) !important;
            border-color: rgba(149, 213, 178, .24) !important;
        }

        #dashboardApp .notification-item {
            background: linear-gradient(135deg, rgba(232, 201, 111, .18), rgba(77, 70, 32, .46)) !important;
            border-color: rgba(232, 201, 111, .28) !important;
        }

        #dashboardApp .market-card {
            min-height: auto;
            background:
                radial-gradient(circle at 100% 0%, rgba(149, 213, 178, .16), transparent 38%),
                linear-gradient(145deg, rgba(45, 138, 93, .36), rgba(6, 31, 22, .66)) !important;
            border-color: rgba(149, 213, 178, .26) !important;
        }

        #dashboardApp section[data-navigate="weather"] .market-card {
            background:
                radial-gradient(circle at 0% 0%, rgba(232, 201, 111, .22), transparent 38%),
                linear-gradient(145deg, rgba(15, 81, 50, .94), rgba(6, 31, 22, .86)) !important;
            border-color: rgba(232, 201, 111, .34) !important;
        }

        #dashboardApp .metric-pill,
        #dashboardApp .metric-pill.warning,
        #dashboardApp .metric-pill.success {
            color: #173121 !important;
            background: linear-gradient(135deg, var(--about-gold-light), var(--about-gold)) !important;
            border: 1px solid rgba(248, 244, 236, .24);
        }

        #dashboardApp .metric-pill.danger {
            color: var(--about-cream) !important;
            background: linear-gradient(135deg, #7f6f2e, #3b4c25) !important;
        }

        #dashboardApp .clickable-section:hover,
        #dashboardApp .task-item.clickable:hover,
        #dashboardApp .notification-item.clickable:hover,
        #dashboardApp .plant-snapshot-item.clickable:hover {
            border-color: rgba(232, 201, 111, .48) !important;
        }

        @media (max-width: 1100px) {
            #dashboardApp .summary-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            #dashboardApp .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 640px) {
            #dashboardApp .right-panel {
                padding: 28px 16px !important;
            }

            #dashboardApp .summary-grid {
                grid-template-columns: 1fr;
            }

            #dashboardApp .summary-card {
                min-height: 112px;
            }

            #dashboardApp .category-donut-wrap {
                grid-template-columns: 1fr;
            }

            #dashboardApp .category-row {
                grid-template-columns: auto minmax(0, 1fr) auto;
            }

            #dashboardApp .category-count {
                display: none;
            }

            #dashboardApp .section-card {
                padding: 16px;
            }
        }

        #dashboardApp .page-header h1 {
            color: var(--about-gold-light) !important;
            text-shadow: 0 14px 30px rgba(0, 0, 0, .26);
        }

        #dashboardApp .page-header p {
            color: #f2df9a !important;
            font-weight: 700 !important;
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/page-header.css') }}?v={{ filemtime(public_path('css/page-header.css')) }}">
</head>
<body>
    <div class="wrapper" id="dashboardApp">
        <svg class="leaf-deco tl" viewBox="0 0 100 100" width="120" height="120" aria-hidden="true">
            <path d="M50 10 Q80 30 70 70 Q50 85 30 70 Q20 30 50 10" fill="#2e7d32" opacity="0.15"/>
            <path d="M50 20 Q70 35 62 65 Q50 75 38 65 Q30 35 50 20" fill="#1a3a2a" opacity="0.08"/>
        </svg>
        <svg class="leaf-deco br" viewBox="0 0 100 100" width="140" height="140" aria-hidden="true">
            <path d="M50 10 Q80 30 70 70 Q50 85 30 70 Q20 30 50 10" fill="#2e7d32" opacity="0.12"/>
            <path d="M50 20 Q70 35 62 65 Q50 75 38 65 Q30 35 50 20" fill="#1a3a2a" opacity="0.06"/>
        </svg>
        @include('components.sidebar')

        <main class="right-panel">
            <x-page-header
                title="Dashboard"
                subtitle="Welcome to GulayGuideAI - Your personal vegetable gardening companion"
            />

            <div class="page-container dashboard-container">
            <section class="summary-grid" aria-label="Dashboard summary">
                <div class="summary-card green">
                    <div class="label">Active plants</div>
                    <div class="value">{{ $activePlantCount ?? 0 }}</div>
                    <div class="task-meta">Saved schedules</div>
                </div>

                <div class="summary-card yellow">
                    <div class="label">Due today</div>
                    <div class="value">{{ $dueTodayCount ?? 0 }}</div>
                    <div class="task-meta">Tasks due today</div>
                </div>

                <div class="summary-card red">
                    <div class="label">Overdue</div>
                    <div class="value">{{ $overdueCount ?? 0 }}</div>
                    <div class="task-meta">Past due tasks</div>
                </div>

                <div class="summary-card blue">
                    <div class="label">Notifications</div>
                    <div class="value">{{ $unreadNotificationsCount ?? 0 }}</div>
                    <div class="task-meta">Unread</div>
                </div>
            </section>

            {{-- Category usage donut --}}
            <section class="section-card">
                <h3 style="margin:0 0 0.6rem 0;">Plant Categories Used</h3>
                @php
                    $totalCats = array_sum($categoryCounts ?? []);
                    $colors = ['#e8c96f','#95d5b2','#2d8a5d','#c9a84c','#f8f4ec'];
                    $categoryColors = [];
                    $offset = 0;
                    $segments = [];

                    foreach (array_keys($categoryCounts ?? []) as $index => $cat) {
                        $categoryColors[$cat] = $colors[$index % count($colors)];
                    }

                    foreach (($categoryCounts ?? []) as $cat => $cnt) {
                        if ($cnt <= 0) {
                            continue;
                        }

                        $pct = round(($cnt / $totalCats) * 100, 2);
                        $color = $categoryColors[$cat];
                        $segments[] = "{$color} {$offset}% " . min(100, $offset + $pct) . "%";
                        $offset += $pct;
                    }

                    $donutGradient = $segments
                        ? 'conic-gradient(' . implode(', ', $segments) . ')'
                        : 'conic-gradient(rgba(76, 175, 80, 0.14) 0 100%)';
                @endphp
                @if($totalCats > 0)
                    <div class="category-donut-wrap">
                        <div class="category-donut" style="--category-donut-gradient: {{ $donutGradient }};" role="img" aria-label="Plant categories used">
                            <div class="category-donut-center">
                                <div class="category-donut-total">{{ $totalCats }}</div>
                                <div class="category-donut-caption">Used</div>
                            </div>
                        </div>
                        <div class="category-legend">
                        @foreach($categoryCounts as $cat => $cnt)
                            @php $pct = $totalCats > 0 ? round(($cnt / $totalCats) * 100, 1) : 0; $color = $categoryColors[$cat]; @endphp
                            <div class="category-row" style="--category-color: {{ $color }};">
                                <span class="category-swatch" aria-hidden="true"></span>
                                <div class="category-label">{{ $cat }}</div>
                                <div class="category-percent">{{ $pct }}%</div>
                                <div class="category-count">{{ $cnt }}</div>
                            </div>
                        @endforeach
                        </div>
                    </div>
                @else
                    <div class="task-meta">No categories available yet.</div>
                @endif
            </section>

            <div class="dashboard-grid">
                <div>
                    <section class="section-card today-tasks clickable-section" data-navigate="tasks">
                        <h2>TODAY'S TASKS</h2>
                        <p class="task-meta">This list highlights today's priority work and what's overdue.</p>
                        <div class="task-list">
                            @if(isset($dueTodayTasks) && $dueTodayTasks->isNotEmpty())
                                @foreach($dueTodayTasks as $task)
                                    <div class="task-item clickable" data-task-id="{{ $task->id }}" data-schedule-id="{{ $task->savedSchedule->id ?? '' }}">
                                        <div>
                                            <div style="font-weight:700; color:var(--about-cream);">{{ $task->plant_name ?? $task->savedSchedule->plant_name ?? 'Plant' }} — {{ $task->task_name }}</div>
                                            <div class="task-meta">Due {{ \Carbon\Carbon::parse($task->task_date)->format('M j, Y') }}</div>
                                        </div>
                                        <div><span class="metric-pill success">Today</span></div>
                                    </div>
                                @endforeach
                            @else
                                <div class="task-item">No tasks scheduled for today.</div>
                            @endif
                        </div>
                    </section>

                    <section class="section-card clickable-section" style="margin-top:1.5rem;" data-navigate="notifications">
                        <h2>RECENT NOTIFICATIONS</h2>
                        <div class="notifications-list">
                            @if(isset($recentNotifications) && $recentNotifications->isNotEmpty())
                                @foreach($recentNotifications as $note)
                                    <div class="notification-item clickable" data-notification-id="{{ $note->id }}">
                                        <div style="max-width:85%;">
                                            <div style="font-weight:700; color:var(--about-cream);">{{ $note->data['message'] ?? 'Notification' }}</div>
                                            <div class="task-meta">{{ $note->created_at->diffForHumans() }}</div>
                                        </div>
                                        <div>
                                            @if(!$note->read_at)
                                                <span class="metric-pill warning">New</span>
                                            @else
                                                <span class="metric-pill" style="background:rgba(248,244,236,.68);">Read</span>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <div class="notification-item">No recent notifications.</div>
                            @endif
                        </div>
                    </section>
                </div>

                <aside>
                    <section style="margin-bottom:1rem;" class="clickable-section" data-navigate="schedules">
                        <h3>Plant Care Snapshot</h3>
                        @if(isset($activeSchedules) && $activeSchedules->isNotEmpty())
                            <div id="plantSnapshot">
                                @foreach($activeSchedules as $s)
                                    <div class="market-card plant-snapshot-item clickable" style="margin-bottom:0.75rem;" data-index="{{ $loop->index }}" data-schedule-id="{{ $s['id'] }}">
                                        <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:0.75rem;">
                                            <div>
                                                <div style="font-weight:700; color:var(--about-cream);">{{ $s['plant_name'] }}</div>
                                                <div class="task-meta">Next task: {{ $s['next_task'] ?? '—' }}</div>
                                                <div class="task-meta">Next date: {{ $s['next_task_date'] ?? '—' }}</div>
                                            </div>
                                            <div style="display:flex; align-items:center;">
                                                <div class="metric-pill success">{{ number_format($s['completion'],1) }}%</div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            @if($activeSchedules->count() > 2)
                                <button id="seeMorePlants" class="btn btn-primary" style="width:100%; margin-top:0.75rem;">See More</button>
                            @endif
                        @else
                            <div class="market-card">No active schedules found.</div>
                        @endif
                    </section>

                    <section class="clickable-section" data-navigate="weather">
                        <h3>Weather</h3>
                        @php
                            if (!function_exists('WeatherIconHelper')) {
                                function WeatherIconHelper($condition = '') {
                                    return match(strtolower($condition)) {
                                        'clear', 'sunny' => '☀️',
                                        'cloudy', 'clouds', 'overcast' => '☁️',
                                        'rainy', 'rain', 'drizzle', 'light rain' => '🌧️',
                                        'thunderstorm', 'storm' => '⛈️',
                                        'snow', 'snowy' => '❄️',
                                        'fog', 'mist', 'haze' => '🌫️',
                                        default => '🌤️',
                                    };
                                }
                            }
                        @endphp

                        <div class="market-card clickable" style="color:#ffffff; display:flex; flex-direction:row !important; gap:0.75rem; align-items:center;">
                            <div style="font-size:1.6rem; padding:0.35rem; border-radius:0; background:transparent; display:inline-flex; align-items:center; justify-content:center;">{{ WeatherIconHelper($weatherData['condition'] ?? $weatherData['description'] ?? '') }}</div>
                            <div style="flex:1; text-align:left;">
                                <div style="font-weight:700; color:var(--text-light, #ffffff);">Weather in {{ $weatherData['city'] ?? 'your area' }}</div>
                                <div style="font-size:1.25rem; font-weight:700; color:#ffffff;">{{ isset($weatherData['temperature']) && $weatherData['temperature'] !== null ? round($weatherData['temperature']) . '°C' : '—' }}</div>
                                <div class="task-meta" style="color:rgba(255,255,255,0.85);">{{ $weatherData['condition'] ?? $weatherData['description'] ?? '' }}</div>
                            </div>
                        </div>
                    </section>
                </aside>
            </div>
        </main>
    </div>

    {{-- Toast --}}
    <div class="toast" id="toast">
        <span>✅</span> <span id="toastMsg">Success!</span>
    </div>

    <script src="{{ asset('js/gulayguide-auth.js') }}"></script>
    <script src="{{ asset('js/weather-api-client.js') }}"></script>
    <script src="{{ asset('js/sidebar.js') }}" defer></script>
    <script src="{{ asset('js/pwa-registration.js') }}"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Handle "See More" button for Plant Snapshot
            const seeMoreBtn = document.getElementById('seeMorePlants');
            if (seeMoreBtn) {
                seeMoreBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    const items = document.querySelectorAll('.plant-snapshot-item');
                    const isExpanded = seeMoreBtn.textContent.trim() === 'See Less';
                    
                    items.forEach(item => {
                        if (isExpanded) {
                            item.classList.remove('show-all');
                        } else {
                            item.classList.add('show-all');
                        }
                    });
                    
                    seeMoreBtn.textContent = isExpanded ? 'See More' : 'See Less';
                });
            }

            // Handle clickable sections with navigation
            const clickableSections = document.querySelectorAll('.clickable-section');
            clickableSections.forEach(section => {
                section.style.cursor = 'pointer';
                section.addEventListener('click', function(e) {
                    if (e.target.id === 'seeMorePlants' || e.target.closest('#seeMorePlants')) {
                        return;
                    }
                    const navigate = this.getAttribute('data-navigate');
                    navigateTo(navigate);
                });
            });

            // Handle individual task clicks
            const taskItems = document.querySelectorAll('.task-item.clickable');
            taskItems.forEach(task => {
                task.addEventListener('click', function(e) {
                    e.stopPropagation();
                    const scheduleId = this.getAttribute('data-schedule-id');
                    if (scheduleId) {
                        window.location.href = `/my-saved-schedule/${scheduleId}`;
                    }
                });
            });

            // Handle individual notification clicks
            const notificationItems = document.querySelectorAll('.notification-item.clickable');
            notificationItems.forEach(notif => {
                notif.addEventListener('click', function(e) {
                    e.stopPropagation();
                    window.location.href = '/notifications';
                });
            });

            // Handle individual plant snapshot clicks
            const plantItems = document.querySelectorAll('.plant-snapshot-item.clickable');
            plantItems.forEach(plant => {
                plant.addEventListener('click', function(e) {
                    e.stopPropagation();
                    const scheduleId = this.getAttribute('data-schedule-id');
                    if (scheduleId) {
                        window.location.href = `/my-saved-schedule/${scheduleId}`;
                    }
                });
            });

            // Handle weather clicks
            const weatherCard = document.querySelector('section[data-navigate="weather"] .market-card.clickable');
            if (weatherCard) {
                weatherCard.addEventListener('click', function(e) {
                    e.stopPropagation();
                    window.location.href = '/planting-recommendation';
                });
            }

            function navigateTo(page) {
                const routes = {
                    'tasks': '/planting-history',
                    'notifications': '/notifications',
                    'schedules': '/my-saved-schedule',
                    'weather': '/planting-recommendation'
                };
                if (routes[page]) {
                    window.location.href = routes[page];
                }
            }
        });
    </script>
    {{-- Dashboard market widget removed --}}
</body>
</html>
