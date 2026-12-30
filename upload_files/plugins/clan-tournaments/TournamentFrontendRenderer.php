<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\ClanTournaments;

use MyNextCMS\Core\App;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;
use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\Flags;

/**
 * 1:1 Frontend-Renderer für AddOn #16 „Turniermanager 2.0“
 * (Übersicht alle/offen/geschlossen, Detailseite, Spielplan + Vorrunden-Tabellen + K.o.-Bracket,
 * Bewerberliste, Bewerbungs- & Selbstbearbeitungsformular, Bewerber- & Mitspieler-Detail,
 * Auslosung + Countdown, Druckansicht, Statistik, Spamschutz-Mail, Navboxen & Profil-Tab).
 */
final class TournamentFrontendRenderer
{
    private static function css(): string
    {
        return '<style>
.mnc-ct-shell{background:var(--mnc-surface,#fff);border:1px solid var(--mnc-border,#d1e3d6);border-radius:10px;overflow:hidden;box-shadow:0 2px 8px rgba(15,23,42,.06);margin-bottom:16px;}
.mnc-ct-hero{background:linear-gradient(180deg,#1f6636 0%,#144926 100%);border-bottom:2px solid #2f9649;color:#fff;padding:12px 18px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;}
.mnc-ct-hero-title{margin:0;font-size:17px;font-weight:700;color:#fff;line-height:1.25;}
.mnc-ct-hero-kicker{font-size:11px;text-transform:uppercase;letter-spacing:.06em;color:#bbf7d0;font-weight:700;margin-bottom:2px;}
.mnc-ct-hero-actions{display:flex;gap:6px;flex-wrap:wrap;align-items:center;}
.mnc-ct-hbtn{display:inline-flex;align-items:center;gap:5px;padding:5px 12px;border-radius:999px;background:rgba(255,255,255,.13);border:1px solid rgba(255,255,255,.28);color:#fff!important;text-decoration:none!important;font-size:12px;font-weight:600;transition:all .15s;cursor:pointer;}
.mnc-ct-hbtn:hover,.mnc-ct-hbtn.is-active{background:#2ca043;border-color:#86efac;}
.mnc-ct-hbtn.is-primary{background:linear-gradient(180deg,#30a84c 0%,#1f7d36 100%);border-color:#86efac;}
.mnc-ct-body{padding:14px 16px;}
.mnc-ct-tbl{width:100%;border-collapse:collapse;font-size:13px;}
.mnc-ct-tbl thead th{background:#eaf5ed;color:#14532d;font-weight:700;padding:8px 10px;text-align:left;border-bottom:1px solid #cce3d3;white-space:nowrap;}
.mnc-ct-tbl tbody td{padding:9px 10px;border-bottom:1px solid #edf2f7;vertical-align:middle;color:var(--mnc-text,#1e293b);}
.mnc-ct-tbl tbody tr:nth-child(even) td{background:rgba(241,245,249,.5);}
.mnc-ct-tbl tbody tr:hover td{background:#f0fdf4;}
.mnc-ct-tbl tbody tr:last-child td{border-bottom:none;}
.mnc-ct-gamechip{display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:6px;background:#f0fdf4;border:1px solid #cce3d3;overflow:hidden;vertical-align:middle;}
.mnc-ct-gamechip img{width:20px;height:20px;object-fit:contain;display:block;}
.mnc-ct-pct{display:flex;align-items:center;gap:8px;min-width:110px;}
.mnc-ct-pct-bar{flex:1;height:8px;border-radius:999px;background:#e2e8f0;overflow:hidden;min-width:60px;}
.mnc-ct-pct-fill{height:100%;border-radius:999px;background:linear-gradient(90deg,#1f7a34 0%,#34b756 100%);}
.mnc-ct-pct-val{font-size:12px;font-weight:700;color:#166534;min-width:34px;text-align:right;}
.mnc-ct-pill{display:inline-flex;align-items:center;gap:4px;padding:2px 9px;border-radius:999px;font-size:11.5px;font-weight:700;background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;text-decoration:none!important;white-space:nowrap;}
.mnc-ct-pill.is-gold{background:#fef9c3;border-color:#facc15;color:#854d0e;}
.mnc-ct-pill.is-silver{background:#f1f5f9;border-color:#cbd5e1;color:#334155;}
.mnc-ct-pill.is-bronze{background:#ffedd5;border-color:#fdba74;color:#9a3412;}
.mnc-ct-pill.is-green{background:#dcfce7;border-color:#86efac;color:#166534;}
.mnc-ct-pill.is-red{background:#fee2e2;border-color:#fca5a5;color:#b91c1c;}
.mnc-ct-pill.is-neutral,.mnc-ct-pill.is-muted{background:#f8fafc;border-color:#e2e8f0;color:#64748b;}
.mnc-ct-foot{padding:10px 16px;background:#f5faf7;border-top:1px solid #dcece1;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;font-size:12.5px;}
.mnc-ct-pager{display:flex;gap:6px;flex-wrap:wrap;align-items:center;}
.mnc-ct-pager a{color:#15803d;font-weight:700;text-decoration:none;padding:2px 6px;border-radius:4px;}
.mnc-ct-pager a:hover{background:#dcfce7;}
.mnc-ct-banner-box{text-align:center;margin-bottom:12px;padding:10px;background:#f6fbf8;border:1px solid #d5e8db;border-radius:8px;}
.mnc-ct-banner-box img{max-width:100%;max-height:92px;height:auto;border-radius:6px;display:inline-block;}
.mnc-ct-hero-winner{display:inline-flex;align-items:center;justify-content:center;gap:6px;margin-top:11px;padding:5px 18px;border-radius:999px;background:linear-gradient(180deg,#fef3b8 0%,#fde08d 100%);border:1px solid #f5c84c;color:#78350f!important;font-size:12px;font-weight:800;box-shadow:0 2px 6px rgba(0,0,0,.18);text-decoration:none!important;}
.mnc-ct-hero-winner a{color:#78350f!important;text-decoration:none!important;}
.mnc-ct-hero-winner a:hover{text-decoration:underline!important;}
.mnc-ct-page{display:flex;flex-direction:column;gap:12px;margin-bottom:0;}
.mnc-ct-hero-detail{background:linear-gradient(180deg,#1d6435 0%,#124523 100%);border:1px solid #103a1e;border-radius:10px;color:#fff;padding:18px 20px 18px;text-align:center;box-shadow:0 2px 8px rgba(15,23,42,.08);}
.mnc-ct-hero-detail .mnc-ct-hero-kicker{font-size:10.5px;text-transform:uppercase;letter-spacing:.1em;color:#a7f3d0;font-weight:700;margin-bottom:4px;}
.mnc-ct-hero-detail .mnc-ct-hero-title{margin:0 0 12px;font-size:19.5px;font-weight:700;color:#fff;line-height:1.2;}
.mnc-ct-hero-banner{display:inline-block;padding:3px;border-radius:10px;background:rgba(0,0,0,.24);border:1px solid rgba(255,255,255,.16);margin-bottom:14px;max-width:100%;}
.mnc-ct-hero-banner img{max-width:460px;width:100%;max-height:78px;height:auto;border-radius:7px;display:block;margin:0 auto;}
.mnc-ct-hero-btns{display:flex;justify-content:center;gap:8px;flex-wrap:wrap;}
.mnc-ct-dbtn{display:inline-flex;align-items:center;justify-content:center;gap:6px;padding:7px 17px;border-radius:7px;background:rgba(255,255,255,.11);border:1px solid rgba(255,255,255,.26);color:#fff!important;text-decoration:none!important;font-size:12px;font-weight:700;transition:all .15s;min-width:108px;}
.mnc-ct-dbtn svg{width:14px;height:14px;flex-shrink:0;display:block;}
.mnc-ct-dbtn:hover{background:rgba(255,255,255,.21);}
.mnc-ct-dbtn.is-white{background:#fff;border-color:#fff;color:#14532d!important;box-shadow:0 2px 6px rgba(0,0,0,.15);}
.mnc-ct-dbtn.is-white:hover{background:#f0fdf4;}
.mnc-ct-status-box{background:var(--mnc-surface,#fff);border:1px solid #d5e6da;border-radius:9px;padding:12px 15px;box-shadow:0 1px 4px rgba(15,23,42,.04);}
.mnc-ct-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;}
@media(max-width:900px){.mnc-ct-stats{grid-template-columns:repeat(2,minmax(0,1fr));}}
.mnc-ct-mob-type{display:none;margin-top:3px;}
@media(max-width:640px){.mnc-ct-tbl{font-size:12px;}.mnc-ct-tbl thead th,.mnc-ct-tbl tbody td{padding:7px 5px;}.mnc-ct-tbl.is-list thead th:nth-child(5),.mnc-ct-tbl.is-list tbody td:nth-child(5){display:none;}.mnc-ct-mob-type{display:inline-block;font-size:10px;padding:1px 6px;border-radius:999px;background:#f1f5f9;color:#475569;border:1px solid #cbd5e1;font-weight:700;}.mnc-ct-pct{min-width:70px;gap:4px;}.mnc-ct-pct-bar{min-width:30px;}.mnc-ct-pct-val{min-width:26px;font-size:11px;}.mnc-ct-pill{padding:2px 6px;font-size:11px;}}
@media(max-width:520px){.mnc-ct-stats{grid-template-columns:1fr;}}
.mnc-ct-stat{background:var(--mnc-surface,#fff);border:1px solid #d5e6da;border-top:3px solid #2b8a3e;border-radius:9px;padding:12px 13px;box-shadow:0 1px 4px rgba(15,23,42,.04);}
.mnc-ct-stat.is-open{border-top-color:#16a34a;}
.mnc-ct-stat.is-gold{border-top-color:#d97706;background:#fffbeb;}
.mnc-ct-stat-lbl{font-size:10px;color:#64748b;font-weight:700;text-transform:uppercase;letter-spacing:.04em;margin-bottom:6px;}
.mnc-ct-stat-val{font-size:14.5px;font-weight:700;color:#14532d;line-height:1.25;}
.mnc-ct-stat-sub{font-size:11px;color:#64748b;margin-top:6px;line-height:1.4;}
.mnc-ct-reg-closed{background:#fdecec;border:1px solid #f5bcbc;color:#b91c1c;border-radius:6px;padding:6px 8px;font-size:11px;font-weight:700;line-height:1.35;}
.mnc-ct-reg-open{background:#dcfce7;border:1px solid #86efac;color:#15803d;border-radius:6px;padding:6px 8px;font-size:11px;font-weight:700;line-height:1.35;}
.mnc-ct-draw-pill{display:block;margin-top:8px;background:#dcfce7;border:1px solid #86efac;color:#14532d!important;text-decoration:none!important;border-radius:6px;padding:6px 8px;font-size:11px;font-weight:700;line-height:1.3;transition:background .15s;}
.mnc-ct-draw-pill:hover{background:#bbf7d0;}
.mnc-ct-eckdaten{background:var(--mnc-surface,#fff);border:1px solid #d5e6da;border-radius:9px;overflow:hidden;box-shadow:0 1px 4px rgba(15,23,42,.04);}
.mnc-ct-eck-head{background:#e5f2e9;color:#14532d;font-weight:700;font-size:11px;text-transform:uppercase;letter-spacing:.04em;padding:8px 14px;border-bottom:1px solid #cde2d3;}
.mnc-ct-eck-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));font-size:12px;}
@media(max-width:640px){.mnc-ct-eck-grid{grid-template-columns:1fr;}}
.mnc-ct-eck-cell{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:9px 14px;border-bottom:1px solid #edf2f7;color:var(--mnc-text,#1e293b);}
.mnc-ct-eck-cell:nth-child(odd){border-right:1px solid #edf2f7;}
.mnc-ct-eck-cell:nth-last-child(-n+2){border-bottom:none;}
.mnc-ct-cards{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;}
@media(max-width:720px){.mnc-ct-cards{grid-template-columns:1fr;}}
.mnc-ct-card{background:var(--mnc-surface,#fff);border:1px solid #d5e6da;border-radius:9px;overflow:hidden;box-shadow:0 1px 4px rgba(15,23,42,.04);}
.mnc-ct-card-h{background:#e5f2e9;color:#14532d;font-weight:700;font-size:11px;text-transform:uppercase;letter-spacing:.04em;padding:8px 14px;border-bottom:1px solid #cde2d3;}
.mnc-ct-card-h.is-gold{background:linear-gradient(180deg,#fef0b8 0%,#fde08d 100%);color:#78350f;border-bottom-color:#f3cb63;}
.mnc-ct-card-b{padding:11px 14px;font-size:12px;line-height:1.55;color:var(--mnc-text,#1e293b);min-height:42px;}
.mnc-ct-back-wrap{text-align:center;padding:4px 0 2px;}
.mnc-ct-back-btn{display:inline-flex;align-items:center;justify-content:center;padding:7px 22px;border-radius:8px;background:var(--mnc-surface,#fff);border:1px solid #cbd5e1;color:var(--mnc-text,#1e293b)!important;text-decoration:none!important;font-size:12px;font-weight:700;box-shadow:0 1px 3px rgba(0,0,0,.05);}
.mnc-ct-back-btn:hover{background:#f0fdf4;border-color:#86efac;color:#14532d!important;}
html[data-mode="dark"] .mnc-ct-status-box,html[data-mode="dark"] .mnc-ct-stat,html[data-mode="dark"] .mnc-ct-eckdaten,html[data-mode="dark"] .mnc-ct-card{background:#18241d;border-color:#2b4634;}
html[data-mode="dark"] .mnc-ct-stat-val{color:#bbf7d0;}
html[data-mode="dark"] .mnc-ct-stat-lbl,html[data-mode="dark"] .mnc-ct-stat-sub{color:#94a3b8;}
html[data-mode="dark"] .mnc-ct-eck-head,html[data-mode="dark"] .mnc-ct-card-h{background:#1f3527;color:#bbf7d0;border-bottom-color:#2b4634;}
html[data-mode="dark"] .mnc-ct-card-h.is-gold{background:linear-gradient(180deg,#5c4211 0%,#45310c 100%);color:#fde68a;border-bottom-color:#785616;}
html[data-mode="dark"] .mnc-ct-eck-cell{border-color:#24382c;color:#e2e8f0;}
html[data-mode="dark"] .mnc-ct-card-b{color:#e2e8f0;}
html[data-mode="dark"] .mnc-ct-reg-closed{background:rgba(185,28,28,.22);border-color:#991b1b;color:#fecaca;}
html[data-mode="dark"] .mnc-ct-reg-open,html[data-mode="dark"] .mnc-ct-draw-pill{background:rgba(22,163,74,.2);border-color:#15803d;color:#bbf7d0!important;}
html[data-mode="dark"] .mnc-ct-back-btn{background:#1f3527;border-color:#355942;color:#e2e8f0!important;}
.mnc-ct-plan-full .mnc-ct-plan-title{background:#eef7f1;border:1px solid #cde2d3;border-radius:8px;padding:10px 16px;text-align:center;font-size:15.5px;font-weight:700;color:#14532d;margin-bottom:10px;}
.mnc-ct-plan-bar{background:linear-gradient(180deg,#1f6636 0%,#144926 100%);color:#fff;font-weight:700;font-size:12.5px;text-align:center;padding:8px 14px;border-radius:7px;margin:14px 0 10px;letter-spacing:.01em;}
.mnc-ct-plan-bar:first-of-type{margin-top:0;}
.mnc-ct-plan-sec{background:#f5faf7;border:1px solid #d2e4d8;border-radius:10px;padding:12px;margin-bottom:14px;}
.mnc-ct-legend{display:flex;justify-content:center;align-items:center;gap:10px;flex-wrap:wrap;margin:0 0 12px;padding:8px 12px;background:#fff;border:1px solid #d5e6da;border-radius:8px;}
.mnc-ct-leg-pill{display:inline-flex;align-items:center;gap:5px;padding:3px 11px;border-radius:999px;font-size:11px;font-weight:700;border:1px solid #d5e6da;background:#f8fafc;color:#475569;}
.mnc-ct-leg-pill.is-win{background:#eefaf1;border-color:#bbf7d0;color:#15803d;}
.mnc-ct-leg-pill.is-loss{background:#fdecec;border-color:#f5bcbc;color:#b91c1c;}
.mnc-ct-grpgrid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-bottom:0;}
@media(max-width:960px){.mnc-ct-grpgrid{grid-template-columns:repeat(2,minmax(0,1fr));}}
@media(max-width:560px){.mnc-ct-grpgrid{grid-template-columns:1fr;}}
.mnc-ct-grpbox{border:1px solid #cce3d3;border-top:2.5px solid #2b8a3e;border-radius:8px;overflow:hidden;background:var(--mnc-surface,#fff);box-shadow:0 1px 4px rgba(15,23,42,.05);}
.mnc-ct-grpbox-h{background:#e5f2e9;color:#14532d;font-weight:700;font-size:11px;text-transform:uppercase;letter-spacing:.04em;padding:6px 10px;border-bottom:1px solid #cde2d3;}
.mnc-ct-grptbl{width:100%;border-collapse:collapse;font-size:11.5px;}
.mnc-ct-grptbl thead th{background:#f7fbf8;color:#64748b;font-weight:700;font-size:9.5px;text-transform:uppercase;padding:5px 6px;text-align:left;border-bottom:1px solid #e2ece5;}
.mnc-ct-grptbl tbody td{padding:5px 6px;border-bottom:1px solid #edf2f7;vertical-align:middle;}
.mnc-ct-grptbl tbody tr:last-child td{border-bottom:none;}
.mnc-ct-grptbl tbody tr.is-adv td{background:#d4f2dc;color:#14532d;}
.mnc-ct-grptbl tbody tr.is-adv td:first-child{border-left:3.5px solid #16a34a;}
.mnc-ct-grptbl tbody tr.is-out td{background:#f9d6d6;color:#7f1d1d;}
.mnc-ct-grptbl tbody tr.is-out td:first-child{border-left:3.5px solid #dc2626;}
.mnc-ct-posbadge{display:inline-flex;align-items:center;justify-content:center;width:20px;height:20px;border-radius:5px;font-size:10.5px;font-weight:800;}
.mnc-ct-posbadge.is-adv{background:#15803d;color:#fff;}
.mnc-ct-posbadge.is-out{background:#e27d7d;color:#fff;}
.mnc-ct-ptbadge{display:inline-flex;align-items:center;justify-content:center;min-width:22px;height:20px;padding:0 5px;border-radius:5px;font-size:11px;font-weight:800;}
.mnc-ct-ptbadge.is-adv{background:#bbf7d0;border:1px solid #4ade80;color:#14532d;}
.mnc-ct-ptbadge.is-out{background:#f5bcbc;border:1px solid #ef8a8a;color:#991b1b;}
.mnc-ct-sched-wrap{border:1px solid #cde2d3;border-top:2.5px solid #2b8a3e;border-radius:8px;overflow:hidden;background:var(--mnc-surface,#fff);margin-bottom:0;overflow-x:auto;}
.mnc-ct-sched{width:100%;border-collapse:collapse;font-size:11.5px;}
.mnc-ct-sched thead th{background:#f4faf6;color:#64748b;font-weight:700;font-size:10px;text-transform:uppercase;letter-spacing:.03em;padding:7px 8px;border-bottom:1px solid #d5e6da;white-space:nowrap;}
.mnc-ct-sched tbody td{padding:6px 8px;border-bottom:1px solid #edf2f7;vertical-align:middle;color:var(--mnc-text,#1e293b);}
.mnc-ct-sched tbody tr:last-child td{border-bottom:none;}
.mnc-ct-sched tbody tr:hover td{background:#f8fcf9;}
.mnc-ct-sched-sub td{background:#e5f3ea!important;color:#14532d!important;font-weight:800;font-size:10.5px;text-transform:uppercase;letter-spacing:.04em;text-align:center;padding:6px 10px!important;border-top:1px solid #cde2d3;border-bottom:1px solid #cde2d3;}
.mnc-ct-sched-sub.is-third td{background:linear-gradient(180deg,#fdebd4 0%,#fbd8b2 100%)!important;color:#9a3412!important;border-color:#f4bd82;}
.mnc-ct-sched-sub.is-final td{background:linear-gradient(180deg,#fef2bf 0%,#fde088 100%)!important;color:#78350f!important;border-color:#f3cb63;}
.mnc-ct-scrbtn{display:inline-flex;align-items:center;justify-content:center;width:22px;height:22px;border-radius:5px;background:#e0f2fe;border:1px solid #93c5fd;color:#0369a1;cursor:pointer;padding:0;vertical-align:middle;}
.mnc-ct-scrbtn:hover{background:#bae6fd;}
.mnc-ct-sec-head{background:#e7f4eb;color:#14532d;font-weight:700;font-size:13px;padding:7px 12px;border:1px solid #cce3d3;border-radius:7px;margin:14px 0 8px;}
.mnc-ct-br-wrap{overflow-x:auto;padding:12px 10px 14px;margin-bottom:14px;background:#f3faf5;border:1px solid #cde2d3;border-radius:9px;}
.mnc-ct-br-rounds{display:grid;grid-auto-flow:column;grid-auto-columns:minmax(200px,1fr);gap:24px;align-items:stretch;}
.mnc-ct-br-col{display:flex;flex-direction:column;gap:8px;min-width:0;}
.mnc-ct-br-rhead{background:#e3f1e7;border:1px solid #c6decb;color:#14532d;text-align:center;font-size:10.5px;font-weight:800;text-transform:uppercase;letter-spacing:.05em;padding:6px 8px;border-radius:6px;}
.mnc-ct-br-rhead.is-final{background:linear-gradient(180deg,#fef2bf 0%,#fde088 100%);border-color:#f3cb63;color:#78350f;}
.mnc-ct-br-matches{flex:1;display:flex;flex-direction:column;justify-content:space-around;gap:0;}
.mnc-ct-br-slot{position:relative;display:flex;flex-direction:column;justify-content:center;flex:1;padding:5px 0;}
.mnc-ct-br-slot.is-final-col{justify-content:center;}
.mnc-ct-br-third-wrap{position:absolute;left:0;right:0;top:calc(50% + 56px);}
@media(max-width:900px){.mnc-ct-br-third-wrap{position:static;margin-top:10px;}}
.mnc-ct-br-col:not(:last-child) .mnc-ct-br-slot::after{content:"";position:absolute;right:-12px;top:50%;width:12px;border-top:1.5px solid #94b89f;}
.mnc-ct-br-col:not(:first-child) .mnc-ct-br-slot::before{content:"";position:absolute;left:-12px;top:50%;width:12px;border-top:1.5px solid #94b89f;}
.mnc-ct-br-col:not(:last-child) .mnc-ct-br-slot:nth-child(odd)::after{height:50%;border-right:1.5px solid #94b89f;border-top-right-radius:4px;}
.mnc-ct-br-col:not(:last-child) .mnc-ct-br-slot:nth-child(even)::after{top:0;height:50%;border-top:none;border-bottom:1.5px solid #94b89f;border-right:1.5px solid #94b89f;border-bottom-right-radius:4px;}
.mnc-ct-br-match{background:#fff;border:1px solid #c6decb;border-left:3px solid #2b8a3e;border-radius:7px;overflow:hidden;box-shadow:0 2px 6px rgba(15,23,42,.06);}
.mnc-ct-br-match.is-tbd{border-left-color:#94b89f;}
.mnc-ct-br-match.is-final{border:1.5px solid #eab308;border-left:3.5px solid #d97706;box-shadow:0 2px 10px rgba(234,179,8,.18);}
.mnc-ct-br-match.is-third{border-color:#f4bd82;border-left:3.5px solid #c2410c;}
.mnc-ct-br-sublbl{font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.04em;margin-bottom:4px;}
.mnc-ct-br-sublbl.is-gold{color:#b45309;}
.mnc-ct-br-sublbl.is-bronze{color:#9a3412;margin-top:10px;}
.mnc-ct-br-team{display:flex;align-items:center;justify-content:space-between;gap:6px;padding:6px 9px;font-size:11.5px;border-bottom:1px solid #edf2f7;}
.mnc-ct-br-team:last-child{border-bottom:none;}
.mnc-ct-br-team.is-win{background:#eefaf1;font-weight:700;color:#14532d;}
.mnc-ct-br-tleft{display:flex;align-items:center;gap:6px;min-width:0;overflow:hidden;}
.mnc-ct-br-tleft a{color:#1e293b;font-weight:700;text-decoration:none;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.mnc-ct-br-team.is-win .mnc-ct-br-tleft a{color:#14532d;}
.mnc-ct-br-tleft .mnc-ct-tbd{color:#94a3b8;font-style:italic;font-weight:500;}
.mnc-ct-br-score{font-weight:700;min-width:22px;text-align:center;padding:2px 6px;border-radius:5px;background:#eef7f1;border:1px solid #cce3d3;color:#14532d;font-size:11px;}
.mnc-ct-br-team.is-win .mnc-ct-br-score{background:#166534;border-color:#166534;color:#fff;}
html[data-mode="dark"] .mnc-ct-plan-sec,html[data-mode="dark"] .mnc-ct-legend{background:#142019;border-color:#2b4634;}
.mnc-ct-plan-foot{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;padding:10px 36px;background:#eef7f1;border:1px solid #cde2d3;border-radius:8px;margin-top:6px;}
.mnc-ct-plan-fbtn{display:inline-flex;align-items:center;justify-content:center;padding:7px 20px;border-radius:6px;background:linear-gradient(180deg,#237a3f 0%,#15552b 100%);border:1px solid #124724;color:#fff!important;text-decoration:none!important;font-size:12px;font-weight:700;box-shadow:0 1px 3px rgba(0,0,0,.1);}
.mnc-ct-plan-fbtn:hover{background:linear-gradient(180deg,#298f4a 0%,#1a6634 100%);}
html[data-mode="dark"] .mnc-ct-plan-title,html[data-mode="dark"] .mnc-ct-plan-foot{background:#1a2b21;border-color:#2b4634;color:#bbf7d0;}
html[data-mode="dark"] .mnc-ct-grpbox,html[data-mode="dark"] .mnc-ct-sched-wrap,html[data-mode="dark"] .mnc-ct-br-match{background:#18241d;border-color:#2b4634;}
html[data-mode="dark"] .mnc-ct-grpbox-h,html[data-mode="dark"] .mnc-ct-br-rhead{background:#1f3527;border-color:#2b4634;color:#bbf7d0;}
html[data-mode="dark"] .mnc-ct-grptbl thead th,html[data-mode="dark"] .mnc-ct-sched thead th{background:#142019;color:#94a3b8;border-color:#24382c;}
html[data-mode="dark"] .mnc-ct-grptbl tbody tr.is-adv td{background:rgba(22,163,74,.16);color:#bbf7d0;}
html[data-mode="dark"] .mnc-ct-grptbl tbody tr.is-out td{background:rgba(185,28,28,.16);color:#fecaca;}
html[data-mode="dark"] .mnc-ct-sched tbody td{border-color:#24382c;color:#e2e8f0;}
html[data-mode="dark"] .mnc-ct-br-wrap{background:#131f18;border-color:#2b4634;}
html[data-mode="dark"] .mnc-ct-br-tleft a{color:#e2e8f0;}
.mnc-ct-kv{width:100%;border-collapse:collapse;font-size:13px;}
.mnc-ct-kv td{padding:8px 12px;border-bottom:1px solid #e8f0ea;vertical-align:top;}
.mnc-ct-kv td:first-child{width:34%;background:#f7fbf8;font-weight:700;color:#14532d;}
.mnc-ct-kv tr:last-child td{border-bottom:none;}
.mnc-ct-form-tbl{width:100%;border-collapse:collapse;font-size:13px;}
.mnc-ct-form-tbl td{padding:8px 12px;border-bottom:1px solid #e8f0ea;vertical-align:top;}
.mnc-ct-form-tbl td:first-child{width:34%;background:#f7fbf8;font-weight:700;color:#14532d;}
.mnc-ct-form-tbl input[type=text],.mnc-ct-form-tbl input[type=email],.mnc-ct-form-tbl input[type=password],.mnc-ct-form-tbl input[type=date],.mnc-ct-form-tbl input[type=url],.mnc-ct-form-tbl input[type=number],.mnc-ct-form-tbl select,.mnc-ct-form-tbl textarea{width:100%;box-sizing:border-box;padding:7px 10px;border:1px solid #cbd5e1;border-radius:6px;font-size:13px;background:#fff;color:#0f172a;font-family:inherit;}
.mnc-ct-draw-shell{background:var(--mnc-surface,#fff);border:1px solid #cde2d3;border-radius:10px;overflow:hidden;box-shadow:0 2px 8px rgba(15,23,42,.06);}
.mnc-ct-draw-hero{background:linear-gradient(180deg,#e9f5ed 0%,#d7ecde 100%);border-bottom:1px solid #cde2d3;color:#14532d;padding:10px 16px;text-align:center;}
.mnc-ct-draw-hero h1{margin:0;font-size:14.5px;font-weight:700;color:#14532d;line-height:1.3;}
.mnc-ct-draw-intro{padding:26px 12px 12px;text-align:center;font-size:12px;color:var(--mnc-text,#334155);background:var(--mnc-surface,#fff);}
.mnc-ct-draw-ghead{background:linear-gradient(180deg,#e9f5ed 0%,#d7ecde 100%);color:#14532d;font-weight:700;font-size:13px;text-align:center;padding:8px 12px;border-top:1px solid #cde2d3;border-bottom:1px solid #cde2d3;}
.mnc-ct-draw-ghead:first-child{border-top:none;}
.mnc-ct-draw-row{display:flex;align-items:center;justify-content:center;gap:7px;padding:7px 12px;border-bottom:1px solid #edf2f7;background:var(--mnc-surface,#fff);font-size:12.5px;}
.mnc-ct-draw-row:hover{background:#f5fbf7;}
.mnc-ct-draw-row a{font-weight:700;color:#14532d;text-decoration:none;}
.mnc-ct-draw-row a:hover{text-decoration:underline;}
.mnc-ct-draw-foot{display:flex;justify-content:space-evenly;align-items:center;gap:12px;flex-wrap:wrap;padding:11px 18px;background:#e9f5ed;border-top:1px solid #cde2d3;}
html[data-mode="dark"] .mnc-ct-draw-shell,html[data-mode="dark"] .mnc-ct-draw-row,html[data-mode="dark"] .mnc-ct-draw-intro{background:#18241d;border-color:#2b4634;color:#e2e8f0;}
html[data-mode="dark"] .mnc-ct-draw-hero,html[data-mode="dark"] .mnc-ct-draw-hero h1,html[data-mode="dark"] .mnc-ct-draw-ghead,html[data-mode="dark"] .mnc-ct-draw-foot{background:#1f3527;border-color:#2b4634;color:#bbf7d0;}
html[data-mode="dark"] .mnc-ct-draw-row a{color:#bbf7d0;}
.mnc-ct-app-bar{background:linear-gradient(180deg,#1f6636 0%,#144926 100%);border-radius:8px;padding:10px 14px;color:#fff;font-size:13.5px;font-weight:700;display:flex;align-items:center;gap:8px;margin-bottom:10px;box-shadow:0 2px 6px rgba(15,23,42,.08);}
.mnc-ct-app-bar svg{width:16px;height:16px;flex-shrink:0;opacity:.92;}
.mnc-ct-app-card{background:var(--mnc-surface,#fff);border:1px solid #cde2d3;border-top:2.5px solid #2b8a3e;border-radius:9px;overflow:hidden;box-shadow:0 1px 5px rgba(15,23,42,.05);}
.mnc-ct-app-tbl{width:100%;border-collapse:collapse;font-size:12px;}
.mnc-ct-app-tbl thead th{background:#e5f2e9;color:#14532d;font-weight:700;font-size:10.5px;text-transform:uppercase;letter-spacing:.03em;padding:9px 10px;border-bottom:1px solid #cde2d3;white-space:nowrap;}
.mnc-ct-app-tbl tbody td{padding:9px 10px;border-bottom:1px solid #edf2f7;vertical-align:middle;color:var(--mnc-text,#1e293b);}
.mnc-ct-app-tbl tbody tr:last-child td{border-bottom:none;}
.mnc-ct-app-tbl tbody tr:hover td{background:#f5fbf7;}
.mnc-ct-app-tbl tbody tr.is-mine td{background:#f3faf5;}
.mnc-ct-app-id{display:inline-flex;align-items:center;justify-content:center;min-width:26px;height:22px;padding:0 5px;border-radius:6px;background:#f8fbf9;border:1px solid #d5e6da;color:#14532d;font-size:11px;font-weight:700;}
.mnc-ct-app-foot{background:var(--mnc-surface,#fff);border:1px solid #cde2d3;border-radius:9px;padding:10px 14px;display:flex;justify-content:center;align-items:center;gap:10px;flex-wrap:wrap;box-shadow:0 1px 4px rgba(15,23,42,.04);}
.mnc-ct-app-btn{display:inline-flex;align-items:center;justify-content:center;min-width:124px;padding:7px 20px;border-radius:7px;background:var(--mnc-surface,#fff);border:1px solid #cbd5e1;color:var(--mnc-text,#1e293b)!important;text-decoration:none!important;font-size:12px;font-weight:700;box-shadow:0 1px 2px rgba(0,0,0,.04);transition:all .15s;}
.mnc-ct-app-btn:hover{background:#f0fdf4;border-color:#86efac;color:#14532d!important;}
.mnc-ct-app-btn.is-primary{background:linear-gradient(180deg,#237a3f 0%,#15552b 100%);border-color:#124724;color:#fff!important;box-shadow:0 2px 5px rgba(21,85,43,.22);}
.mnc-ct-app-btn.is-primary:hover{background:linear-gradient(180deg,#298f4a 0%,#1a6634 100%);color:#fff!important;}
html[data-mode="dark"] .mnc-ct-app-foot{background:#18241d;border-color:#2b4634;}
html[data-mode="dark"] .mnc-ct-app-btn{background:#1f3527;border-color:#355942;color:#e2e8f0!important;}
html[data-mode="dark"] .mnc-ct-app-card{background:#18241d;border-color:#2b4634;border-top-color:#2b8a3e;}
html[data-mode="dark"] .mnc-ct-app-tbl thead th{background:#1f3527;color:#bbf7d0;border-bottom-color:#2b4634;}
html[data-mode="dark"] .mnc-ct-app-tbl tbody td{border-color:#24382c;color:#e2e8f0;}
html[data-mode="dark"] .mnc-ct-app-tbl tbody tr.is-mine td{background:rgba(22,163,74,.14);}
html[data-mode="dark"] .mnc-ct-app-id{background:#1f3527;border-color:#355942;color:#bbf7d0;}
.mnc-ct-actbar{display:flex;gap:8px;flex-wrap:wrap;justify-content:center;padding:12px 14px;background:#f4faf6;border-top:1px solid #d5e6da;}
.mnc-ct-grid3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin-bottom:12px;}
@media(max-width:700px){.mnc-ct-grid3{grid-template-columns:1fr;}}
.mnc-ct-kvitem{display:flex;justify-content:space-between;align-items:center;padding:8px 12px;background:#f8fcf9;border:1px solid #dcece1;border-radius:7px;font-size:12.5px;}
.mnc-ct-lb-bg{position:fixed;inset:0;background:rgba(0,0,0,.82);z-index:9999;display:none;align-items:center;justify-content:center;padding:18px;}
.mnc-ct-lb-bg.is-open{display:flex;}
.mnc-ct-lb-bg img{max-width:94vw;max-height:88vh;border-radius:8px;box-shadow:0 12px 40px rgba(0,0,0,.6);}
.mnc-ct-edit-card{background:var(--mnc-surface,#f7fbf8);border:1px solid #cde2d3;border-radius:8px;overflow:hidden;box-shadow:0 1px 6px rgba(15,23,42,.05);}
.mnc-ct-edit-head{background:linear-gradient(180deg,#e9f5ed 0%,#d7ecde 100%);border-bottom:1px solid #cde2d3;padding:9px 14px;font-size:13.5px;font-weight:700;color:#14532d;}
.mnc-ct-edit-tbl{width:100%;border-collapse:collapse;font-size:12px;}
.mnc-ct-edit-tbl td{padding:7px 12px;border-bottom:1px solid #e6efe9;vertical-align:middle;color:var(--mnc-text,#1e293b);background:var(--mnc-surface,#f8fcf9);}
.mnc-ct-edit-tbl td:first-child{width:30%;color:var(--mnc-text,#334155);font-weight:500;line-height:1.35;}
.mnc-ct-edit-tbl tr:last-child td{border-bottom:none;}
.mnc-ct-edit-tbl input[type=text],.mnc-ct-edit-tbl input[type=email],.mnc-ct-edit-tbl input[type=password],.mnc-ct-edit-tbl input[type=date],.mnc-ct-edit-tbl input[type=url],.mnc-ct-edit-tbl input[type=number],.mnc-ct-edit-tbl select{height:28px;padding:3px 8px;border:1px solid #cbd5e1;border-radius:5px;font-size:12px;background:#fff;color:#0f172a;font-family:inherit;box-sizing:border-box;width:100%;}
.mnc-ct-edit-tbl .is-sm{max-width:190px;}
.mnc-ct-edit-tbl .is-md{max-width:260px;}
.mnc-ct-edit-tbl .is-lg{max-width:420px;}
.mnc-ct-edit-bbcell{padding:10px 12px!important;background:var(--mnc-surface,#f3f8f5)!important;}
.mnc-ct-edit-foot{display:flex;justify-content:center;align-items:center;gap:8px;padding:10px 14px;background:#edf6f0;border-top:1px solid #cde2d3;}
.mnc-ct-edit-btn{display:inline-flex;align-items:center;justify-content:center;padding:6px 18px;border-radius:5px;background:linear-gradient(180deg,#257f41 0%,#165a2d 100%);border:1px solid #124824;color:#fff!important;font-size:12px;font-weight:700;text-decoration:none!important;cursor:pointer;font-family:inherit;}
.mnc-ct-edit-btn:hover{background:linear-gradient(180deg,#2b944c 0%,#1a6b36 100%);color:#fff!important;}
html[data-mode="dark"] .mnc-ct-edit-card{background:#18241d;border-color:#2b4634;}
html[data-mode="dark"] .mnc-ct-edit-head,html[data-mode="dark"] .mnc-ct-edit-foot{background:#1f3527;border-color:#2b4634;color:#bbf7d0;}
html[data-mode="dark"] .mnc-ct-edit-tbl td,html[data-mode="dark"] .mnc-ct-edit-bbcell{background:#18241d!important;border-color:#24382c;color:#e2e8f0;}
html[data-mode="dark"] .mnc-ct-edit-tbl input[type=text],html[data-mode="dark"] .mnc-ct-edit-tbl input[type=email],html[data-mode="dark"] .mnc-ct-edit-tbl input[type=password],html[data-mode="dark"] .mnc-ct-edit-tbl input[type=date],html[data-mode="dark"] .mnc-ct-edit-tbl input[type=url],html[data-mode="dark"] .mnc-ct-edit-tbl input[type=number],html[data-mode="dark"] .mnc-ct-edit-tbl select{background:#111c15;border-color:#355942;color:#f1f5f9;}
</style>';
    }

    private static function lightboxScript(): string
    {
        return '<div id="mnc-ct-lb" class="mnc-ct-lb-bg" onclick="this.classList.remove(\'is-open\')"><img id="mnc-ct-lb-img" src="" alt="Screenshot"></div>'
            . '<script>function mncCtOpenLb(src){var bg=document.getElementById("mnc-ct-lb"),im=document.getElementById("mnc-ct-lb-img");if(bg&&im){im.src=src;bg.classList.add("is-open");}}</script>';
    }

    private static function pager(int $total, int $perPage, int $page, string $baseUrl): string
    {
        $pages = max(1, (int)ceil($total / max(1, $perPage)));
        if ($pages <= 1) {
            return '';
        }
        $sep = str_contains($baseUrl, '?') ? '&amp;' : '?';
        $parts = ['<strong>Seiten (' . $pages . '):</strong>'];
        if ($page > 1) {
            $parts[] = '<a href="' . $baseUrl . $sep . 'page=' . ($page - 1) . '">&lt;</a>';
        }
        for ($i = max(1, $page - 4); $i <= min($pages, max(10, $page + 4)); $i++) {
            $parts[] = $i === $page
                ? '<strong>(' . $i . ')</strong>'
                : '<a href="' . $baseUrl . $sep . 'page=' . $i . '">' . $i . '</a>';
        }
        if ($page < $pages) {
            $parts[] = '<a href="' . $baseUrl . $sep . 'page=' . ($page + 1) . '">&gt;</a>';
        }
        return '<div class="mnc-ct-pager">' . implode(' ', $parts) . '</div>';
    }

    // =========================================================================
    // HAUPT-ROUTER (?route=tournaments)
    // =========================================================================

    public static function render(Request $request, App $app): Response
    {
        $db = $app->db();
        TournamentService::ensureSchema($db);
        $cfg = TournamentService::getConfig($app->config());

        if (empty($cfg['enabled'])) {
            return $app->renderError(403, 'Turniermanager deaktiviert', 'Das Turniersystem ist derzeit deaktiviert.');
        }

        $view = $request->getString('view', '');
        $id   = $request->getInt('id', 0);

        if ($request->isPost()) {
            return self::handlePost($request, $app, $cfg);
        }

        if ($view === 'stats') {
            return self::renderStats($request, $app, $cfg);
        }
        if ($view === 'print' && $id > 0) {
            return self::renderPrint($request, $app, $id, $cfg);
        }
        if ($view === 'draw' && $id > 0) {
            return self::renderDraw($request, $app, $id, $cfg);
        }
        if ($view === 'plan' && $id > 0) {
            return self::renderPlan($request, $app, $id, $cfg);
        }
        if ($view === 'applicants' && $id > 0) {
            return self::renderApplicants($request, $app, $id, $cfg);
        }
        if ($view === 'apply' && $id > 0) {
            return self::renderApplyForm($request, $app, $id, $cfg);
        }
        if ($view === 'applicant') {
            $tid = $request->getInt('tid', $id);
            return self::renderApplicantDetail($request, $app, $tid, $cfg);
        }
        if ($view === 'edit-applicant') {
            $tid = $request->getInt('tid', $id);
            return self::renderEditApplicant($request, $app, $tid, $cfg);
        }
        if ($view === 'player') {
            $pid = $request->getInt('pid', $id);
            return self::renderPlayerDetail($request, $app, $pid, $cfg);
        }
        if ($view === 'mail') {
            $tid = $request->getInt('tid', $id);
            $pid = $request->getInt('pid', 0);
            return self::renderMailForm($request, $app, $tid, $pid, $cfg);
        }
        if ($id > 0) {
            return self::renderDetail($request, $app, $id, $cfg);
        }

        return self::renderOverview($request, $app, $view, $cfg);
    }

    // =========================================================================
    // 1. TURNIER-ÜBERSICHT (alle / offen / geschlossen)
    // =========================================================================

    private static function renderOverview(Request $request, App $app, string $view, array $cfg): Response
    {
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $games = TournamentService::loadGamesMap($db);
        $tTbl = $db->table('plug_tournaments');
        $eTbl = $db->table('plug_tournament_entries');

        $where = ['is_active = 1'];
        $title = 'Turnierübersicht';
        $baseUrl = 'index.php?route=tournaments';
        if ($view === 'new') {
            $where[] = "is_finished = 0 AND status != 'finished'";
            $title = 'Offene Turniere';
            $baseUrl = 'index.php?route=tournaments&amp;view=new';
        } elseif ($view === 'old') {
            $where[] = "(is_finished = 1 OR status = 'finished')";
            $title = 'Geschlossene Turniere';
            $baseUrl = 'index.php?route=tournaments&amp;view=old';
        }

        $whereSql = implode(' AND ', $where);
        $perPage = max(1, min(100, (int)($cfg['max_tournaments'] ?? 10)));
        $page = max(1, $request->getInt('page', 1));
        $total = (int)($db->fetchValue("SELECT COUNT(*) FROM {$tTbl} WHERE {$whereSql}") ?? 0);
        $offset = ($page - 1) * $perPage;

        $rows = $db->fetchAll("SELECT * FROM {$tTbl} WHERE {$whereSql} ORDER BY id DESC LIMIT {$perPage} OFFSET {$offset}");
        $entryCounts = [];
        foreach ($db->fetchAll("SELECT tournament_id, COUNT(*) AS cnt FROM {$eTbl} WHERE is_active = 1 AND is_locked = 0 GROUP BY tournament_id") as $cr) {
            $entryCounts[(int)$cr['tournament_id']] = (int)$cr['cnt'];
        }

        $tbody = '';
        foreach ($rows as $t) {
            if (!TournamentService::hasMinRole($app, (string)($t['min_role_view'] ?? 'guest'))) {
                continue;
            }
            $tid = (int)$t['id'];
            $gid = (int)($t['game_id'] ?? 0);
            $gObj = $games[$gid] ?? null;
            $gName = $gObj !== null ? (string)$gObj['name'] : ((string)$t['game'] !== '' ? (string)$t['game'] : 'Game');
            $gImg = TournamentService::imageUrl('games', $gObj !== null ? (string)$gObj['image_file'] : '', $gName);
            $cnt = $entryCounts[$tid] ?? 0;
            $maxP = TournamentService::maxParticipantsFor($t);
            $pct = TournamentService::computeProgressPercent($db, $t, $cnt);
            $typeLbl = !empty($t['is_team_mode']) ? 'Team' : 'Einzelspieler';

            $tbody .= '<tr>'
                . '<td style="width:44px;text-align:center;"><span class="mnc-ct-gamechip" title="' . $e($gName) . '"><img src="' . $e($gImg) . '" alt="' . $e($gName) . '"></span></td>'
                . '<td><a href="index.php?route=tournaments&amp;id=' . $tid . '" style="font-weight:700;color:#14532d;text-decoration:none;">' . $e($t['title']) . '</a><div><span class="mnc-ct-mob-type">' . $e($typeLbl) . '</span></div></td>'
                . '<td><div class="mnc-ct-pct"><div class="mnc-ct-pct-bar"><div class="mnc-ct-pct-fill" style="width:' . $pct . '%;"></div></div><span class="mnc-ct-pct-val">' . $pct . '%</span></div></td>'
                . '<td style="text-align:center;white-space:nowrap;"><a class="mnc-ct-pill" href="index.php?route=tournaments&amp;view=applicants&amp;id=' . $tid . '">' . $cnt . ' / ' . $maxP . '</a></td>'
                . '<td style="text-align:center;"><span class="mnc-ct-pill is-neutral">' . $e($typeLbl) . '</span></td>'
                . '</tr>';
        }
        if ($tbody === '') {
            $tbody = '<tr><td colspan="5" class="mnc-muted" style="text-align:center;padding:18px;">Derzeit sind keine Turniere in dieser Ansicht vorhanden.</td></tr>';
        }

        $statsBtn = (!empty($cfg['stats_link_enabled']) && TournamentService::hasMinRole($app, (string)($cfg['stats_min_role'] ?? 'guest')))
            ? '<a class="mnc-ct-pill is-green" href="index.php?route=tournaments&amp;view=stats">Statistik anschauen</a>'
            : '';

        $html = self::css()
            . '<div class="mnc-ct-shell">'
            . '<div class="mnc-ct-hero">'
            . '<div><div class="mnc-ct-hero-kicker">Turniermanager</div><h1 class="mnc-ct-hero-title">' . $e($title) . '</h1></div>'
            . '<div class="mnc-ct-hero-actions">'
            . '<a class="mnc-ct-hbtn' . ($view === '' ? ' is-active' : '') . '" href="index.php?route=tournaments">Alle Turniere</a>'
            . '<a class="mnc-ct-hbtn' . ($view === 'new' ? ' is-active' : '') . '" href="index.php?route=tournaments&amp;view=new">Offene Turniere</a>'
            . '<a class="mnc-ct-hbtn' . ($view === 'old' ? ' is-active' : '') . '" href="index.php?route=tournaments&amp;view=old">Geschlossene Turniere</a>'
            . '</div></div>'
            . '<div style="overflow-x:auto;"><table class="mnc-ct-tbl is-list">'
            . '<thead><tr><th style="width:48px;text-align:center;">Game</th><th>Turniertitel</th><th style="width:160px;">Status</th><th style="width:110px;text-align:center;">Spieler</th><th style="width:120px;text-align:center;">Info</th></tr></thead>'
            . '<tbody>' . $tbody . '</tbody></table></div>'
            . '<div class="mnc-ct-foot">' . self::pager($total, $perPage, $page, $baseUrl) . '<div>' . $statsBtn . '</div></div>'
            . '</div>';

        return Response::html($app->view()->render('layout', [
            'pageTitle' => $title,
            'content'   => $html,
        ]));
    }

    // =========================================================================
    // 2. TURNIER-DETAILSEITE (?route=tournaments&id=X)
    // =========================================================================

    private static function renderDetail(Request $request, App $app, int $id, array $cfg): Response
    {
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $t = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournaments') . ' WHERE id = ? LIMIT 1', [$id]);
        if ($t === null) {
            return $app->renderError(404, 'Turnier nicht gefunden', 'Das gewählte Turnier existiert nicht.');
        }
        if (!TournamentService::hasMinRole($app, (string)($t['min_role_view'] ?? 'guest'))) {
            return $app->renderError(403, 'Zugriff verweigert', 'Sie haben nicht die erforderlichen Rechte für dieses Turnier.');
        }

        // Aufrufzähler +1
        $db->update('plug_tournaments', ['views_overview' => (int)($t['views_overview'] ?? 0) + 1], ['id' => $id]);

        $games = TournamentService::loadGamesMap($db);
        $gid = (int)($t['game_id'] ?? 0);
        $gObj = $games[$gid] ?? null;
        $gName = $gObj !== null ? (string)$gObj['name'] : ((string)$t['game'] !== '' ? (string)$t['game'] : 'Allgemein');
        $gDesc = $gObj !== null && (string)$gObj['description'] !== '' ? (string)$gObj['description'] : $gName;
        $gImg = TournamentService::imageUrl('games', $gObj !== null ? (string)$gObj['image_file'] : '', $gName);

        $entries = $db->fetchAll(
            'SELECT * FROM ' . $db->table('plug_tournament_entries') . ' WHERE tournament_id = ? AND is_active = 1 AND is_locked = 0 ORDER BY seed ASC, id ASC',
            [$id]
        );
        $cnt = count($entries);
        $maxP = TournamentService::maxParticipantsFor($t);
        $pct = TournamentService::computeProgressPercent($db, $t, $cnt);
        $isFin = !empty($t['is_finished']) || (string)$t['status'] === 'finished';

        $now = time();
        $regStart = (int)($t['reg_start'] ?? 0);
        $regEnd   = (int)($t['reg_end'] ?? 0);
        $regOpen = !$isFin
            && $cnt < $maxP
            && ($regStart <= 0 || $now >= $regStart)
            && ($regEnd <= 0 || $now <= $regEnd)
            && TournamentService::hasMinRole($app, (string)($t['min_role_apply'] ?? 'guest'));

        $user = $app->auth()->user();
        $myEntry = null;
        if ($user !== null) {
            foreach ($entries as $en) {
                if ((int)$en['user_id'] === (int)$user['id']) {
                    $myEntry = $en;
                    break;
                }
            }
        }

        $bannerHtml = '';
        if ((string)($t['banner_file'] ?? '') !== '' && TournamentService::hasImageFile('banners', (string)$t['banner_file'])) {
            $bUrl = TournamentService::imageUrl('banners', (string)$t['banner_file'], (string)$t['title']);
            $bannerHtml = '<div class="mnc-ct-hero-banner"><img src="' . $e($bUrl) . '" alt="' . $e($t['title']) . '"></div>';
        }

        $winnerHtml = '';
        $winName = trim((string)($t['winner_name'] ?? ''));
        $winEid = (int)($t['winner_entry_id'] ?? 0);
        if ($winName !== '') {
            $wInner = '&#127942; Gewinner: ' . $e($winName);
            $winnerHtml = $winEid > 0
                ? '<div><a class="mnc-ct-hero-winner" href="index.php?route=tournaments&amp;view=applicant&amp;tid=' . $winEid . '">' . $wInner . '</a></div>'
                : '<div><span class="mnc-ct-hero-winner">' . $wInner . '</span></div>';
        }

        // Anmeldezeitraum-Box (rosa-rot bei abgelaufen, hellgrün bei offen)
        if ($regEnd > 0 && $now > $regEnd) {
            $regBox = '<div class="mnc-ct-reg-closed">Anmeldeschluss war der<br>' . date('d.m.Y - H:i', $regEnd) . '</div>';
        } elseif ($regStart > 0 && $now < $regStart) {
            $regBox = '<div class="mnc-ct-reg-open">Startet am<br>' . date('d.m.Y - H:i', $regStart) . '</div>';
        } elseif ($regEnd > 0) {
            $regBox = '<div class="mnc-ct-reg-open">Anmeldung offen bis<br>' . date('d.m.Y - H:i', $regEnd) . '</div>';
        } else {
            $regBox = '<div class="' . ($isFin ? 'mnc-ct-reg-closed' : 'mnc-ct-reg-open') . '">' . ($isFin ? 'Beendet' : 'Anmeldung offen') . '</div>';
        }

        // Auslosungs-Box (hellgrüner Kasten wie im Original)
        $drawAt = (int)($t['draw_at'] ?? 0);
        if (!empty($t['draw_done'])) {
            $drawLink = '<a class="mnc-ct-draw-pill" href="index.php?route=tournaments&amp;view=draw&amp;id=' . $id . '">Die Auslosung wurde durchgeführt</a>';
        } elseif ($drawAt > 0) {
            $drawLink = '<a class="mnc-ct-draw-pill" href="index.php?route=tournaments&amp;view=draw&amp;id=' . $id . '">Auslosung am ' . date('d.m.Y - H:i', $drawAt) . '</a>';
        } else {
            $drawLink = '<div class="mnc-ct-stat-sub">Auslosung noch offen</div>';
        }

        $rCnt = max(1, (int)($t['rounds_count'] ?: 1));
        $rLabel = $rCnt === 1 ? '1 Runde' : ($rCnt . ' Runde(n)');
        $modeDesc = !empty($t['is_team_mode'])
            ? ('Team / ' . max(1, (int)($t['max_team_players'] ?: 2)) . ' on ' . max(1, (int)($t['max_team_players'] ?: 2)) . ' / ' . $rLabel)
            : ('Einzelspieler / ' . $e((string)($t['team_size'] ?: '1on1')) . ' / ' . $rLabel);
        $vorrundeLbl = !empty($t['has_group_stage']) ? 'Mit Vorrunde' : ((string)$t['format'] === 'league' ? 'Liga (Jeder gegen Jeden)' : 'Direkt KO System');
        $achtelLbl   = !empty($t['has_round16']) ? 'Mit Achtelfinale' : 'Ohne Achtelfinale';
        $minAge      = (int)($t['min_age'] ?? 0);
        $roleApply   = TournamentService::roleLabel((string)($t['min_role_apply'] ?? 'guest'));
        $thirdTxt    = !empty($t['has_third_place']) ? 'Es wird um Platz 3 und 4 gespielt' : 'Kein Spiel um Platz 3';

        // Optional: Liga-Tabelle direkt einblenden (100 % Test-#47-Kompatibilität!)
        $extraBlock = '';
        if ((string)$t['format'] === 'league') {
            $matches = $db->fetchAll('SELECT * FROM ' . $db->table('plug_tournament_matches') . ' WHERE tournament_id = ? ORDER BY round_num ASC, match_slot ASC', [$id]);
            if ($matches !== []) {
                $standings = TournamentService::computeLeagueStandings($entries, $matches);
                $extraBlock .= '<div class="mnc-ct-eckdaten"><div class="mnc-ct-eck-head">Liga-Tabelle</div><div style="overflow-x:auto;"><table class="mnc-ct-tbl">'
                    . '<thead><tr><th>#</th><th>Teilnehmer</th><th>Sp</th><th>S</th><th>U</th><th>N</th><th>Tore/Pkt</th><th>Punkte</th></tr></thead><tbody>';
                $pos = 1;
                foreach ($standings as $row) {
                    $extraBlock .= '<tr><td>' . $pos++ . '</td><td><strong>' . $e($row['name']) . '</strong></td>'
                        . '<td>' . $row['played'] . '</td><td>' . $row['wins'] . '</td><td>' . $row['draws'] . '</td><td>' . $row['losses'] . '</td>'
                        . '<td>' . $row['scored'] . ':' . $row['conceded'] . '</td><td><strong>' . $row['points'] . '</strong></td></tr>';
                }
                $extraBlock .= '</tbody></table></div></div>';
            }
        }

        $infoHtml   = trim((string)($t['info_text'] ?? '')) !== '' ? Bbcode::toHtml((string)$t['info_text']) : '<span class="mnc-muted">Keine Angabe</span>';
        $rulesHtml  = trim((string)($t['rules'] ?? '')) !== '' ? Bbcode::toHtml((string)$t['rules']) : '<span class="mnc-muted">Keine Angabe</span>';
        $prizesHtml = trim((string)($t['prizes_text'] ?? '')) !== '' ? Bbcode::toHtml((string)$t['prizes_text']) : '<span class="mnc-muted">Keine Angabe</span>';
        $mapsHtml   = trim((string)($t['mapcycle_text'] ?? '')) !== '' ? Bbcode::toHtml((string)$t['mapcycle_text']) : '<span class="mnc-muted">Keine Angabe</span>';

        $svgUsers = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>';
        $svgCal   = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>';
        $svgPrint = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>';

        $heroActions = '<a class="mnc-ct-dbtn" href="index.php?route=tournaments&amp;view=applicants&amp;id=' . $id . '">' . $svgUsers . 'Bewerber</a>'
            . '<a class="mnc-ct-dbtn is-white" href="index.php?route=tournaments&amp;view=plan&amp;id=' . $id . '">' . $svgCal . 'Spielplan</a>'
            . '<a class="mnc-ct-dbtn" href="index.php?route=tournaments&amp;view=print&amp;id=' . $id . '" target="_blank" rel="noopener">' . $svgPrint . 'Drucken</a>';
        if ($myEntry === null && $regOpen) {
            $heroActions .= '<a class="mnc-ct-dbtn" href="index.php?route=tournaments&amp;view=apply&amp;id=' . $id . '">Bewerben</a>';
        }

        $html = self::css()
            . '<div class="mnc-ct-page">'
            . '<div class="mnc-ct-hero-detail">'
            . '<div class="mnc-ct-hero-kicker">Turnierübersicht</div>'
            . '<h1 class="mnc-ct-hero-title">' . $e($t['title']) . '</h1>'
            . $bannerHtml
            . '<div class="mnc-ct-hero-btns">' . $heroActions . '</div>'
            . $winnerHtml
            . '</div>'
            . '<div class="mnc-ct-status-box">'
            . '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;font-size:12.5px;font-weight:700;color:#14532d;"><span>Status</span><span class="mnc-ct-pill is-green">' . $pct . '%</span></div>'
            . '<div class="mnc-ct-pct-bar" style="height:8px;"><div class="mnc-ct-pct-fill" style="width:' . $pct . '%;"></div></div>'
            . '</div>'
            . '<div class="mnc-ct-stats">'
            . '<div class="mnc-ct-stat"><div class="mnc-ct-stat-lbl">Anzahl der Bewerber</div><div class="mnc-ct-stat-val"><a href="index.php?route=tournaments&amp;view=applicants&amp;id=' . $id . '" style="color:inherit;text-decoration:none;">' . $cnt . ' / ' . $maxP . '</a></div><div class="mnc-ct-stat-sub">' . $modeDesc . '</div></div>'
            . '<div class="mnc-ct-stat"><div class="mnc-ct-stat-lbl">Mit oder ohne Vorrunde</div><div class="mnc-ct-stat-val">' . $e($vorrundeLbl) . '</div><div class="mnc-ct-stat-sub">' . $e($achtelLbl) . '</div></div>'
            . '<div class="mnc-ct-stat"><div class="mnc-ct-stat-lbl">Anmeldungszeitraum</div>' . $regBox . '<div class="mnc-ct-stat-sub">' . $e($roleApply) . ($minAge > 0 ? ' &middot; Mindestalter für Bewerbung: ' . $minAge : '') . '</div></div>'
            . '<div class="mnc-ct-stat"><div class="mnc-ct-stat-lbl">Erstellt am</div><div class="mnc-ct-stat-val">' . ((int)$t['created_at'] > 0 ? date('d.m.Y - H:i', (int)$t['created_at']) : '–') . '</div>' . $drawLink . '</div>'
            . '</div>'
            . '<div class="mnc-ct-eckdaten">'
            . '<div class="mnc-ct-eck-head">Turnier-Eckdaten</div>'
            . '<div class="mnc-ct-eck-grid">'
            . '<div class="mnc-ct-eck-cell"><strong>Gespielt wird</strong><img src="' . $e($gImg) . '" alt="' . $e($gDesc) . '" title="' . $e($gDesc) . '" style="width:18px;height:18px;object-fit:contain;border-radius:3px;"></div>'
            . '<div class="mnc-ct-eck-cell"><strong>Status für Bewerbungen</strong><strong>' . $e($roleApply) . '</strong></div>'
            . '<div class="mnc-ct-eck-cell"><strong>Mindestalter für Bewerbung</strong><strong>' . ($minAge > 0 ? (string)$minAge : 'Keine') . '</strong></div>'
            . '<div class="mnc-ct-eck-cell"><strong>Wird um Platz 3 gespielt</strong><strong>' . $e($thirdTxt) . '</strong></div>'
            . '</div></div>'
            . '<div class="mnc-ct-cards">'
            . '<div class="mnc-ct-card"><div class="mnc-ct-card-h">Info</div><div class="mnc-ct-card-b">' . $infoHtml . '</div></div>'
            . '<div class="mnc-ct-card"><div class="mnc-ct-card-h">Regeln</div><div class="mnc-ct-card-b">' . $rulesHtml . '</div></div>'
            . '<div class="mnc-ct-card"><div class="mnc-ct-card-h is-gold">&#127942; Gewinne</div><div class="mnc-ct-card-b">' . $prizesHtml . '</div></div>'
            . '<div class="mnc-ct-card"><div class="mnc-ct-card-h">Map</div><div class="mnc-ct-card-b">' . $mapsHtml . '</div></div>'
            . '</div>'
            . $extraBlock
            . '<div class="mnc-ct-back-wrap"><a class="mnc-ct-back-btn" href="index.php?route=tournaments">zurück zum Turnier</a></div>'
            . '</div>';

        return Response::html($app->view()->render('layout', [
            'pageTitle' => (string)$t['title'] . ' – Turniermanager',
            'content'   => $html,
        ]));
    }

    // =========================================================================
    // 3. SPIELPLAN, VORRUNDE (A–H) & K.O.-BRACKET (?route=tournaments&view=plan&id=X)
    // =========================================================================

    private static function renderPlan(Request $request, App $app, int $id, array $cfg): Response
    {
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $t = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournaments') . ' WHERE id = ? LIMIT 1', [$id]);
        if ($t === null) {
            return $app->renderError(404, 'Turnier nicht gefunden', 'Das gewählte Turnier existiert nicht.');
        }
        if (!TournamentService::hasMinRole($app, (string)($t['min_role_view'] ?? 'guest'))) {
            return $app->renderError(403, 'Zugriff verweigert', 'Keine Berechtigung.');
        }
        $db->update('plug_tournaments', ['views_plan' => (int)($t['views_plan'] ?? 0) + 1], ['id' => $id]);

        $entries = $db->fetchAll('SELECT * FROM ' . $db->table('plug_tournament_entries') . ' WHERE tournament_id = ? ORDER BY seed ASC, id ASC', [$id]);
        $entryMap = [];
        foreach ($entries as $en) {
            $entryMap[(int)$en['id']] = $en;
        }
        $matches = $db->fetchAll('SELECT * FROM ' . $db->table('plug_tournament_matches') . ' WHERE tournament_id = ? ORDER BY group_num ASC, round_num ASC, match_slot ASC, id ASC', [$id]);
        $locs = TournamentService::loadLocationsMap($db);
        $maps = TournamentService::loadMapsMap($db);
        $user = $app->auth()->user();
        $myEntryId = 0;
        if ($user !== null) {
            foreach ($entries as $en) {
                if ((int)$en['user_id'] === (int)$user['id']) {
                    $myEntryId = (int)$en['id'];
                    break;
                }
            }
        }
        $canSelfReport = $myEntryId > 0 && empty($t['is_finished']) && (!empty($t['allow_self_result']) || !empty($t['allow_self_screen']));

        $body = '';

        // A) Vorrunde / Gruppenansicht (Tabellen A-H + Gruppen-Spielpläne)
        if (!empty($t['has_group_stage'])) {
            $standings = TournamentService::computeGroupStandings($t, $entries, $matches);
            $pWin  = (int)($t['point_win'] ?? 3);
            $pDraw = (int)($t['point_draw'] ?? 1);
            $pLoss = (int)($t['point_loss'] ?? 0);
            $body .= '<div class="mnc-ct-plan-bar">Ansicht Vorrunde / Gruppenansicht</div>';
            $body .= '<div class="mnc-ct-plan-sec">';
            $body .= '<div class="mnc-ct-legend">'
                . '<span class="mnc-ct-leg-pill is-win">&#9679; Sieg: ' . $pWin . ' Punkte</span>'
                . '<span class="mnc-ct-leg-pill">&#9679; Unentschieden: ' . $pDraw . ' Punkte</span>'
                . '<span class="mnc-ct-leg-pill is-loss">&#9679; Niederlage: ' . $pLoss . ' Punkte</span>'
                . '</div>';
            if ($standings !== []) {
                $body .= '<div class="mnc-ct-grpgrid">';
                foreach ($standings as $gNum => $gRows) {
                    $gl = TournamentService::GROUP_LETTERS[$gNum] ?? (string)$gNum;
                    $body .= '<div class="mnc-ct-grpbox"><div class="mnc-ct-grpbox-h">Gruppe ' . $e($gl) . '</div>'
                        . '<table class="mnc-ct-grptbl"><thead><tr><th style="width:36px;text-align:center;">Platz</th><th>Name</th><th style="width:30px;text-align:center;">P</th><th style="width:46px;text-align:center;">SP</th><th style="width:32px;text-align:center;">V</th></tr></thead><tbody>';
                    $pos = 1;
                    foreach ($gRows as $gr) {
                        $isAdv = ($pos <= 2);
                        $rowCls = $isAdv ? 'is-adv' : 'is-out';
                        $body .= '<tr class="' . $rowCls . '">'
                            . '<td style="text-align:center;"><span class="mnc-ct-posbadge ' . $rowCls . '">' . $pos++ . '</span></td>'
                            . '<td style="font-weight:700;"><a href="index.php?route=tournaments&amp;view=applicant&amp;tid=' . $gr['entry_id'] . '" style="color:inherit;text-decoration:none;">' . $e($gr['name']) . '</a></td>'
                            . '<td style="text-align:center;"><span class="mnc-ct-ptbadge ' . $rowCls . '">' . $gr['points'] . '</span></td>'
                            . '<td style="text-align:center;white-space:nowrap;font-size:10.5px;">' . $gr['wins'] . '/' . $gr['losses'] . '/' . $gr['draws'] . '</td>'
                            . '<td style="text-align:center;font-size:10.5px;">' . $gr['diff'] . '</td></tr>';
                    }
                    $body .= '</tbody></table></div>';
                }
                $body .= '</div>';
            }
            $body .= '</div>';

            // Gruppenspiele-Tabelle
            $grpMatches = array_values(array_filter($matches, static fn(array $m): bool => (string)($m['stage'] ?? '') === 'group'));
            if ($grpMatches !== []) {
                $body .= '<div class="mnc-ct-plan-bar">Ansicht Vorrunde / Gruppenansicht</div>';
                $body .= '<div class="mnc-ct-plan-sec"><div class="mnc-ct-sched-wrap"><table class="mnc-ct-sched">'
                    . '<thead><tr><th style="width:140px;">Datum</th><th colspan="3" style="text-align:center;">Spieler A VS Spieler B</th><th style="text-align:center;width:72px;">Ergebnis</th><th style="text-align:center;width:62px;">Punkte</th><th style="text-align:center;">Location</th><th style="text-align:center;">Map/Arena</th><th style="text-align:center;width:46px;">Bild</th></tr></thead><tbody>';
                $lastG = 0;
                foreach ($grpMatches as $m) {
                    $g = (int)$m['group_num'];
                    if ($g !== $lastG) {
                        $gl = TournamentService::GROUP_LETTERS[$g] ?? (string)$g;
                        $body .= '<tr class="mnc-ct-sched-sub"><td colspan="9">Spielplan Gruppe ' . $e($gl) . '</td></tr>';
                        $lastG = $g;
                    }
                    $body .= self::renderScheduleRow($m, $entryMap, $locs, $maps, true);
                }
                $body .= '</tbody></table></div></div>';
            }
        }

        // B) Visuelles K.o.-Bracket + K.o.-Spielplan
        $koMatches = array_values(array_filter($matches, static fn(array $m): bool => (string)($m['stage'] ?? 'ko') !== 'group' && (string)($m['stage'] ?? '') !== 'league'));
        if ($koMatches !== []) {
            $body .= '<div class="mnc-ct-plan-bar">Ansicht KO System</div>';
            $body .= self::renderKoBracket($koMatches, $entryMap, !empty($t['has_round16']), !empty($t['has_third_place']));

            // K.o.-Spielplan-Tabelle nach Runden gruppiert
            $stageOrder = [
                'r16'   => ['Achtelfinale', ''],
                'qf'    => ['Viertelfinale', ''],
                'sf'    => ['Halbfinale', ''],
                'third' => ['Platz 3 und 4', ' is-third'],
                'final' => ['&#127942; Finale', ' is-final'],
            ];
            $byStage = [];
            foreach ($koMatches as $m) {
                $st = (string)($m['stage'] ?? 'ko');
                $byStage[$st][] = $m;
            }
            $body .= '<div class="mnc-ct-plan-sec"><div class="mnc-ct-sched-wrap"><table class="mnc-ct-sched">'
                . '<thead><tr><th style="width:140px;">Datum</th><th colspan="3" style="text-align:center;">Spieler A VS Spieler B</th><th style="text-align:center;width:72px;">Ergebnis</th><th style="text-align:center;">Location</th><th style="text-align:center;">Map/Arena</th><th style="text-align:center;width:46px;">Bild</th></tr></thead><tbody>';
            foreach ($stageOrder as $stKey => [$stLabel, $subCls]) {
                if (empty($byStage[$stKey])) {
                    continue;
                }
                $body .= '<tr class="mnc-ct-sched-sub' . $subCls . '"><td colspan="8">' . $stLabel . '</td></tr>';
                foreach ($byStage[$stKey] as $m) {
                    $body .= self::renderScheduleRow($m, $entryMap, $locs, $maps, false);
                }
            }
            $body .= '</tbody></table></div></div>';
        } elseif (empty($t['has_group_stage'])) {
            $body .= '<p class="mnc-muted">Der Spielplan wird veröffentlicht, sobald die Auslosung abgeschlossen wurde.</p>';
        }

        // C) Optionale Selbsteintragung für eigene offene Matches
        if ($canSelfReport) {
            $myMatches = array_values(array_filter($matches, static fn(array $m): bool =>
                ((int)$m['entry_a_id'] === $myEntryId || (int)$m['entry_b_id'] === $myEntryId)
                && (int)$m['entry_a_id'] > 0 && (int)$m['entry_b_id'] > 0
            ));
            if ($myMatches !== []) {
                $body .= '<div class="mnc-ct-sec-head">Eigenes Match-Ergebnis / Screenshot melden</div>';
                foreach ($myMatches as $mm) {
                    $na = isset($entryMap[(int)$mm['entry_a_id']]) ? (string)$entryMap[(int)$mm['entry_a_id']]['participant_name'] : 'TBD';
                    $nb = isset($entryMap[(int)$mm['entry_b_id']]) ? (string)$entryMap[(int)$mm['entry_b_id']]['participant_name'] : 'TBD';
                    $body .= '<form method="post" action="index.php?route=tournaments" enctype="multipart/form-data" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;padding:8px 10px;border:1px solid #d5e6da;border-radius:7px;margin-bottom:8px;background:#fafdfb;">'
                        . '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e(Security::csrfToken()) . '">'
                        . '<input type="hidden" name="ct_action" value="self_report">'
                        . '<input type="hidden" name="tournament_id" value="' . $id . '">'
                        . '<input type="hidden" name="match_id" value="' . (int)$mm['id'] . '">'
                        . '<strong style="min-width:180px;">' . $e($na) . ' vs ' . $e($nb) . '</strong>';
                    if (!empty($t['allow_self_result'])) {
                        $body .= '<input type="number" name="score_a" value="' . (int)$mm['score_a'] . '" min="0" style="width:62px;padding:4px 6px;">'
                            . '<span>:</span>'
                            . '<input type="number" name="score_b" value="' . (int)$mm['score_b'] . '" min="0" style="width:62px;padding:4px 6px;">';
                    }
                    if (!empty($t['allow_self_screen'])) {
                        $body .= '<input type="file" name="screen_file" accept="image/*" style="font-size:12px;">';
                    }
                    $body .= '<button type="submit" class="mnc-btn mnc-btn-primary mnc-btn-sm">Melden</button></form>';
                }
            }
        }

        // Spielplan immer in voller Portalbreite OHNE linke & rechte Navboxen öffnen (0 Core-Patches!)
        $fullWidthCss = '<style>.mnc-mng-col-left,.mnc-mng-col-right,.mnc-classic-col-left,.mnc-classic-col-right{display:none!important;}.mnc-mng-portal,.mnc-classic-portal{grid-template-columns:minmax(0,1fr)!important;}</style>';

        $html = self::css() . $fullWidthCss
            . '<div class="mnc-ct-plan-full">'
            . '<div class="mnc-ct-plan-title">Spielplan von ' . $e($t['title']) . '</div>'
            . $body
            . '<div class="mnc-ct-plan-foot">'
            . '<a class="mnc-ct-plan-fbtn" href="index.php?route=tournaments&amp;id=' . $id . '">Turnieransicht</a>'
            . '<a class="mnc-ct-plan-fbtn" href="index.php?route=tournaments&amp;view=applicants&amp;id=' . $id . '">Bewerberübersicht</a>'
            . '<a class="mnc-ct-plan-fbtn" href="index.php?route=tournaments">Turnierübersicht</a>'
            . '</div></div>'
            . self::lightboxScript();

        return Response::html($app->view()->render('layout', [
            'pageTitle'     => 'Spielplan: ' . (string)$t['title'],
            'content'       => $html,
            'hnavHideLeft'  => true,
            'hnavHideRight' => true,
        ]));
    }

    /**
     * @param list<array<string, mixed>> $koMatches
     * @param array<int, array<string, mixed>> $entryMap
     */
    private static function renderKoBracket(array $koMatches, array $entryMap, bool $hasR16, bool $hasThird): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $byStage = [];
        foreach ($koMatches as $m) {
            $byStage[(string)($m['stage'] ?? 'ko')][] = $m;
        }
        $renderMatchCard = static function (array $m, string $extraCls = '', string $subLbl = '', string $subCls = '') use ($entryMap, $e): string {
            $aId = (int)$m['entry_a_id'];
            $bId = (int)$m['entry_b_id'];
            $enA = $entryMap[$aId] ?? null;
            $enB = $entryMap[$bId] ?? null;
            $nameA = $enA !== null ? (string)$enA['participant_name'] : 'Keine Angabe';
            $nameB = $enB !== null ? (string)$enB['participant_name'] : 'Keine Angabe';
            $win = TournamentService::matchWinnerId($m);
            $hasScore = ((string)$m['status'] === 'done') || !empty($m['is_rated']) || ((int)$m['score_a'] + (int)$m['score_b'] > 0);
            $sa = $hasScore ? (string)(int)$m['score_a'] : '0';
            $sb = $hasScore ? (string)(int)$m['score_b'] : '0';
            $flagA = $enA !== null ? Flags::svg((string)($enA['country'] ?? 'DE'), 14) : '<span class="mnc-ct-tbd">x</span>';
            $flagB = $enB !== null ? Flags::svg((string)($enB['country'] ?? 'DE'), 14) : '<span class="mnc-ct-tbd">x</span>';
            $linkA = $aId > 0 ? '<a href="index.php?route=tournaments&amp;view=applicant&amp;tid=' . $aId . '">' . $e($nameA) . '</a>' : '<span class="mnc-ct-tbd">' . $e($nameA) . '</span>';
            $linkB = $bId > 0 ? '<a href="index.php?route=tournaments&amp;view=applicant&amp;tid=' . $bId . '">' . $e($nameB) . '</a>' : '<span class="mnc-ct-tbd">' . $e($nameB) . '</span>';

            $tbdCls = ($enA === null && $enB === null && $extraCls === '') ? ' is-tbd' : '';
            return ($subLbl !== '' ? '<div class="mnc-ct-br-sublbl ' . $subCls . '">' . $subLbl . '</div>' : '')
                . '<div class="mnc-ct-br-match' . ($extraCls !== '' ? ' ' . $extraCls : '') . $tbdCls . '">'
                . '<div class="mnc-ct-br-team' . ($win > 0 && $win === $aId ? ' is-win' : '') . '"><span class="mnc-ct-br-tleft">' . $flagA . $linkA . '</span><span class="mnc-ct-br-score">' . $sa . '</span></div>'
                . '<div class="mnc-ct-br-team' . ($win > 0 && $win === $bId ? ' is-win' : '') . '"><span class="mnc-ct-br-tleft">' . $flagB . $linkB . '</span><span class="mnc-ct-br-score">' . $sb . '</span></div>'
                . '</div>';
        };

        $cols = '';
        $stageDefs = [];
        if ($hasR16 || !empty($byStage['r16'])) {
            $stageDefs['r16'] = 'Achtelfinale';
        }
        if (!empty($byStage['qf'])) {
            $stageDefs['qf'] = 'Viertelfinale';
        }
        if (!empty($byStage['sf'])) {
            $stageDefs['sf'] = 'Halbfinale';
        }
        foreach ($stageDefs as $sk => $label) {
            $cards = '';
            foreach ($byStage[$sk] ?? [] as $m) {
                $cards .= '<div class="mnc-ct-br-slot">' . $renderMatchCard($m) . '</div>';
            }
            $cols .= '<div class="mnc-ct-br-col"><div class="mnc-ct-br-rhead">' . $e($label) . '</div><div class="mnc-ct-br-matches">' . $cards . '</div></div>';
        }

        // Finale + Spiel um Platz 3 in letzter Spalte (Finale exakt auf Mittellinie, Platz 3 sauber darunter)
        $finalMain = '';
        foreach ($byStage['final'] ?? [] as $fm) {
            $finalMain .= $renderMatchCard($fm, 'is-final', '&#9733; Finale', 'is-gold');
        }
        $thirdBlock = '';
        if ($hasThird && !empty($byStage['third'])) {
            foreach ($byStage['third'] as $tm) {
                $thirdBlock .= $renderMatchCard($tm, 'is-third', 'Platz 3 und 4', 'is-bronze');
            }
            $thirdBlock = '<div class="mnc-ct-br-third-wrap">' . $thirdBlock . '</div>';
        }
        if ($finalMain !== '' || $thirdBlock !== '') {
            $cols .= '<div class="mnc-ct-br-col"><div class="mnc-ct-br-rhead is-final">&#127942; Finale</div><div class="mnc-ct-br-matches"><div class="mnc-ct-br-slot is-final-col">' . $finalMain . $thirdBlock . '</div></div></div>';
        }

        return '<div class="mnc-ct-br-wrap"><div class="mnc-ct-br-rounds">' . $cols . '</div></div>';
    }

    /**
     * @param array<int, array<string, mixed>> $entryMap
     * @param array<int, array<string, mixed>> $locs
     * @param array<int, array<string, mixed>> $maps
     */
    private static function renderScheduleRow(array $m, array $entryMap, array $locs, array $maps, bool $withPoints): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $aId = (int)$m['entry_a_id'];
        $bId = (int)$m['entry_b_id'];

        $sa = (int)$m['score_a'];
        $sb = (int)$m['score_b'];
        $hasRes = ((string)$m['status'] === 'done') || !empty($m['is_rated']) || ($sa + $sb > 0);
        $aColor = '#1e293b';
        $bColor = '#1e293b';
        if ($hasRes) {
            if ($sa > $sb) {
                $aColor = '#15803d';
                $bColor = '#b91c1c';
            } elseif ($sb > $sa) {
                $aColor = '#b91c1c';
                $bColor = '#15803d';
            } else {
                $aColor = '#475569';
                $bColor = '#475569';
            }
        }

        $aHtml = isset($entryMap[$aId])
            ? '<a href="index.php?route=tournaments&amp;view=applicant&amp;tid=' . $aId . '" style="font-weight:700;color:' . $aColor . ';text-decoration:none;">' . $e($entryMap[$aId]['participant_name']) . '</a>'
            : '<span class="mnc-muted">Keine Angabe</span>';
        $bHtml = isset($entryMap[$bId])
            ? '<a href="index.php?route=tournaments&amp;view=applicant&amp;tid=' . $bId . '" style="font-weight:700;color:' . $bColor . ';text-decoration:none;">' . $e($entryMap[$bId]['participant_name']) . '</a>'
            : '<span class="mnc-muted">Keine Angabe</span>';

        if ($hasRes) {
            $resStr = '<span style="color:' . $aColor . ';font-weight:800;">' . $sa . '</span>'
                . '<span style="color:#94a3b8;margin:0 3px;">:</span>'
                . '<span style="color:' . $bColor . ';font-weight:800;">' . $sb . '</span>';
        } else {
            $resStr = '<span class="mnc-muted">x</span>';
        }
        $ptsTd = '';
        if ($withPoints) {
            $ptsStr = $hasRes ? ((int)$m['points_a'] . ' : ' . (int)$m['points_b']) : '<span class="mnc-muted">–</span>';
            $ptsTd = '<td style="text-align:center;white-space:nowrap;color:#475569;">' . $ptsStr . '</td>';
        }
        $locObj = $locs[(int)($m['location_id'] ?? 0)] ?? null;
        $locStr = $locObj !== null ? ((string)$locObj['server_ip'] !== '' ? (string)$locObj['server_ip'] : (string)$locObj['name']) : '–';
        $mapObj = $maps[(int)($m['map_id'] ?? 0)] ?? null;
        $mapStr = $mapObj !== null ? (string)$mapObj['name'] : '–';

        $scrFile = trim((string)($m['screen_file'] ?? ''));
        if ($scrFile !== '' && TournamentService::hasImageFile('screens', $scrFile)) {
            $sUrl = TournamentService::imageUrl('screens', $scrFile);
            $imgSvg = '<svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>';
            $scrHtml = '<button type="button" class="mnc-ct-scrbtn" onclick="mncCtOpenLb(\'' . $e($sUrl) . '\')" title="Screenshot öffnen">' . $imgSvg . '</button>';
        } else {
            $scrHtml = '<span class="mnc-muted">x</span>';
        }

        $ts = (int)($m['scheduled_at'] ?? 0);
        if ($ts > 0) {
            $wdMap = ['So.', 'Mo.', 'Di.', 'Mi.', 'Do.', 'Fr.', 'Sa.'];
            $dateDisp = $wdMap[(int)date('w', $ts)] . ' ' . date('d.m.Y H:i', $ts);
        } else {
            $dateDisp = 'Keine Angabe';
        }

        return '<tr>'
            . '<td style="white-space:nowrap;font-size:11px;color:#475569;">' . $e($dateDisp) . '</td>'
            . '<td style="text-align:right;width:19%;">' . $aHtml . '</td>'
            . '<td style="text-align:center;width:28px;color:#64748b;font-weight:700;font-size:10.5px;">VS</td>'
            . '<td style="text-align:left;width:19%;">' . $bHtml . '</td>'
            . '<td style="text-align:center;white-space:nowrap;">' . $resStr . '</td>'
            . $ptsTd
            . '<td style="text-align:center;font-size:11px;font-weight:700;color:#1e293b;">' . $e($locStr) . '</td>'
            . '<td style="text-align:center;font-size:11px;color:#334155;">' . $e($mapStr) . '</td>'
            . '<td style="text-align:center;">' . $scrHtml . '</td>'
            . '</tr>';
    }

    // =========================================================================
    // 4. BEWERBER-ÜBERSICHT (?route=tournaments&view=applicants&id=X)
    // =========================================================================

    private static function renderApplicants(Request $request, App $app, int $id, array $cfg): Response
    {
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $sc = $app->statusColors();
        $t = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournaments') . ' WHERE id = ? LIMIT 1', [$id]);
        if ($t === null) {
            return $app->renderError(404, 'Turnier nicht gefunden', 'Turnier existiert nicht.');
        }

        $entries = $db->fetchAll('SELECT * FROM ' . $db->table('plug_tournament_entries') . ' WHERE tournament_id = ? ORDER BY id ASC', [$id]);
        $maxTeamExtra = max(0, (int)($t['max_team_players'] ?? 2) - 1);

        // User-Lookup für Statusfarben
        $uMap = [];
        $uIds = array_values(array_unique(array_filter(array_map(static fn(array $r): int => (int)$r['user_id'], $entries))));
        if ($uIds !== []) {
            $ph = implode(',', array_fill(0, count($uIds), '?'));
            foreach ($db->fetchAll('SELECT id, username, role_slug, is_main_admin FROM ' . $db->table('users') . " WHERE id IN ({$ph})", $uIds) as $ur) {
                $uMap[(int)$ur['id']] = $ur;
            }
        }

        $curUser = $app->auth()->user();
        $curUid = $curUser !== null ? (int)$curUser['id'] : 0;

        $rowsHtml = '';
        $nr = 1;
        foreach ($entries as $en) {
            $eid = (int)$en['id'];
            $uid = (int)($en['user_id'] ?? 0);
            $isMine = $curUid > 0 && $uid === $curUid;
            $nameDisp = '<a href="index.php?route=tournaments&amp;view=applicant&amp;tid=' . $eid . '" style="font-weight:700;color:var(--mnc-text,#1e293b);text-decoration:none;">' . $e($en['participant_name']) . '</a>';
            if ($uid > 0 && isset($uMap[$uid])) {
                $u = $uMap[$uid];
                $nameDisp = $sc->renderUsername((string)$en['participant_name'], (string)$u['role_slug'], 'body', 'index.php?route=profile&id=' . $uid, !empty($u['is_main_admin']));
            }
            if (!empty($t['is_team_mode'])) {
                $pCnt = count(TournamentService::decodeStringList((string)($en['team_players_json'] ?? '')));
                $nameDisp .= ' <span style="font-weight:700;font-size:11.5px;color:var(--mnc-text,#1e293b);">(' . $pCnt . ' / ' . $maxTeamExtra . ')</span>';
            }
            $ach = TournamentService::entryAchievement($en, $t);
            $achHtml = in_array($ach['badge'], ['is-neutral', 'is-muted'], true)
                ? '<span style="font-size:11.5px;font-weight:' . ($isMine ? '700;color:#14532d' : '500;color:#475569') . ';">' . $e($ach['label']) . '</span>'
                : '<span class="mnc-ct-pill ' . $ach['badge'] . '">' . $e($ach['label']) . '</span>';
            $stLabel = !empty($en['is_locked']) ? 'gesperrt' : (!empty($en['is_active']) ? 'aktiviert' : 'wartend');
            $stCls = !empty($en['is_locked']) ? 'is-red' : (!empty($en['is_active']) ? 'is-green' : 'is-neutral');

            $rowsHtml .= '<tr' . ($isMine ? ' class="is-mine"' : '') . '>'
                . '<td style="width:52px;text-align:center;"><span class="mnc-ct-app-id">' . $nr++ . '</span></td>'
                . '<td>' . $nameDisp . '</td>'
                . '<td style="text-align:center;white-space:nowrap;font-size:11.5px;color:#64748b;">' . ((int)$en['created_at'] > 0 ? date('d.m.Y - H:i', (int)$en['created_at']) : '–') . '</td>'
                . '<td style="text-align:center;">' . $achHtml . '</td>'
                . '<td style="text-align:center;"><a class="mnc-ct-pill ' . $stCls . '" href="index.php?route=tournaments&amp;view=applicant&amp;tid=' . $eid . '">' . $e($stLabel) . '</a></td>'
                . '</tr>';
        }
        if ($rowsHtml === '') {
            $rowsHtml = '<tr><td colspan="5" class="mnc-muted" style="text-align:center;padding:18px;">Noch keine Bewerbungen vorhanden.</td></tr>';
        }

        $svgUsers = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>';
        $html = self::css()
            . '<div class="mnc-ct-page">'
            . '<div class="mnc-ct-app-bar">' . $svgUsers . '<span>Bewerberübersicht von ' . $e($t['title']) . '</span></div>'
            . '<div class="mnc-ct-app-card">'
            . '<div style="overflow-x:auto;"><table class="mnc-ct-app-tbl">'
            . '<thead><tr><th style="text-align:center;width:54px;">ID</th><th style="text-align:left;">Name</th><th style="text-align:center;">Beworben</th><th style="text-align:center;">Erreicht</th><th style="text-align:center;width:104px;">Status</th></tr></thead>'
            . '<tbody>' . $rowsHtml . '</tbody></table></div>'
            . '</div>'
            . '<div class="mnc-ct-app-foot">'
            . '<a class="mnc-ct-app-btn" href="index.php?route=tournaments&amp;id=' . $id . '">Turnieransicht</a>'
            . '<a class="mnc-ct-app-btn is-primary" href="index.php?route=tournaments&amp;view=plan&amp;id=' . $id . '">Spielplan</a>'
            . '<a class="mnc-ct-app-btn" href="index.php?route=tournaments">Turnierübersicht</a>'
            . '</div></div>';

        return Response::html($app->view()->render('layout', [
            'pageTitle' => 'Bewerber: ' . (string)$t['title'],
            'content'   => $html,
        ]));
    }

    // =========================================================================
    // 5. BEWERBER- & MITSPIELER-DETAILANSICHT
    // =========================================================================

    private static function renderApplicantDetail(Request $request, App $app, int $entryId, array $cfg): Response
    {
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $en = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournament_entries') . ' WHERE id = ? LIMIT 1', [$entryId]);
        if ($en === null) {
            return $app->renderError(404, 'Bewerber nicht gefunden', 'Dieser Turnier-Teilnehmer existiert nicht.');
        }
        $tid = (int)$en['tournament_id'];
        $t = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournaments') . ' WHERE id = ? LIMIT 1', [$tid]);
        if ($t === null) {
            return $app->renderError(404, 'Turnier nicht gefunden', 'Zugehöriges Turnier existiert nicht.');
        }
        $db->update('plug_tournament_entries', ['views_count' => (int)($en['views_count'] ?? 0) + 1], ['id' => $entryId]);

        $uid = (int)($en['user_id'] ?? 0);
        $regUser = $uid > 0 ? $db->fetchOne('SELECT id, username, role_slug, is_main_admin FROM ' . $db->table('users') . ' WHERE id = ? LIMIT 1', [$uid]) : null;
        $regHtml = $regUser !== null
            ? $app->statusColors()->renderUsername((string)$regUser['username'], (string)$regUser['role_slug'], 'body', 'index.php?route=profile&id=' . $uid, !empty($regUser['is_main_admin']))
            : '<span class="mnc-muted">Nicht registriert</span>';

        $ach = TournamentService::entryAchievement($en, $t);
        $bannerHtml = '';
        if ((string)($en['banner_file'] ?? '') !== '' && TournamentService::hasImageFile('teams', (string)$en['banner_file'])) {
            $bUrl = TournamentService::imageUrl('teams', (string)$en['banner_file']);
            $bannerHtml = '<div class="mnc-ct-banner-box"><img src="' . $e($bUrl) . '" alt="' . $e($en['participant_name']) . '"></div>';
        }

        $genderTxt = match ((string)($en['gender'] ?? '')) {
            'm' => 'männlich',
            'w' => 'weiblich',
            default => 'Keine Angabe',
        };
        $countryCode = Flags::resolveCode((string)($en['country'] ?? 'DE')) ?: 'DE';
        $countryHtml = Flags::svg($countryCode, 16) . ' ' . $e(Flags::label($countryCode));

        $rows = ''
            . '<tr><td>Nick:</td><td><strong>' . $e((string)($en['nick'] !== '' ? $en['nick'] : $en['participant_name'])) . '</strong></td></tr>'
            . '<tr><td>Registriert:</td><td>' . $regHtml . '</td></tr>'
            . '<tr><td>Turnier:</td><td><a href="index.php?route=tournaments&amp;id=' . $tid . '" style="font-weight:700;color:#14532d;">' . $e($t['title']) . '</a></td></tr>'
            . '<tr><td>Ergebnis:</td><td><span class="mnc-ct-pill ' . $ach['badge'] . '">' . $e($ach['label']) . '</span></td></tr>'
            . '<tr><td>' . (!empty($t['is_team_mode']) ? 'Teamname:' : 'Spielername:') . '</td><td><strong>' . $e($en['participant_name']) . '</strong></td></tr>'
            . '<tr><td>Erstellt am:</td><td>' . ((int)$en['created_at'] > 0 ? date('d.m.Y - H:i', (int)$en['created_at']) : '–') . '</td></tr>';

        if (!empty($en['email_show']) && (string)$en['email'] !== '') {
            $rows .= '<tr><td>Mailadresse:</td><td><a class="mnc-ct-pill" href="index.php?route=tournaments&amp;view=mail&amp;tid=' . $entryId . '">Eine Mail an den Bewerber senden</a></td></tr>';
        }
        if ($regUser !== null) {
            $rows .= '<tr><td>PN:</td><td><a class="mnc-ct-pill" href="index.php?route=pm&amp;to=' . $uid . '">' . $e($regUser['username']) . ' eine PN senden</a></td></tr>';
        }
        $rows .= '<tr><td>Geburtstag:</td><td>' . $e(TournamentService::formatBirthdayDe((string)($en['birthday'] ?? ''))) . '</td></tr>'
            . '<tr><td>Wohnort:</td><td>' . $countryHtml . '</td></tr>'
            . '<tr><td>Geschlecht:</td><td>' . $e($genderTxt) . '</td></tr>'
            . '<tr><td>Homepage:</td><td>' . ((string)$en['homepage'] !== '' ? '<a href="' . $e($en['homepage']) . '" target="_blank" rel="noopener noreferrer">' . $e($en['homepage']) . '</a>' : '<span class="mnc-muted">Keine Angabe</span>') . '</td></tr>';

        if (!empty($en['discord_show']) && (string)$en['discord'] !== '') {
            $rows .= '<tr><td>Discord:</td><td>' . $e($en['discord']) . '</td></tr>';
        }
        if (!empty($en['steam_show']) && (string)$en['steam'] !== '') {
            $rows .= '<tr><td>STEAM:</td><td>' . $e($en['steam']) . '</td></tr>';
        }
        if (!empty($en['other_show']) && (string)$en['other_contact'] !== '') {
            $rows .= '<tr><td>Andere Erreichbarkeit:</td><td>' . $e($en['other_contact']) . '</td></tr>';
        }

        // Benutzerdefinierte Profilfelder
        $cfVals = TournamentService::decodeCustomValues((string)($en['custom_fields_json'] ?? ''));
        foreach (TournamentService::loadActiveFields($db) as $fld) {
            if (!TournamentService::hasMinRole($app, (string)($fld['view_role'] ?? 'guest'))) {
                continue;
            }
            $val = trim($cfVals[(int)$fld['id']] ?? '');
            if ($val === '') {
                continue;
            }
            $disp = !empty($fld['allow_bbcode']) ? Bbcode::toHtml($val) : $e($val);
            if ((string)($fld['link_prefix'] ?? '') !== '') {
                $href = $e((string)$fld['link_prefix'] . $val . (string)($fld['link_suffix'] ?? ''));
                $disp = '<a href="' . $href . '" target="_blank" rel="noopener noreferrer">' . (!empty($fld['hide_value']) ? 'Link öffnen' : $disp) . '</a>';
            }
            $rows .= '<tr><td>' . $e(strip_tags((string)$fld['name'])) . ':</td><td>' . $disp . '</td></tr>';
        }

        // Team-Mitspieler
        if (!empty($t['is_team_mode'])) {
            $maxExtra = max(1, (int)($t['max_team_players'] ?? 2) - 1);
            $inline = TournamentService::decodeStringList((string)($en['team_players_json'] ?? ''));
            $appPlayers = $db->fetchAll('SELECT * FROM ' . $db->table('plug_tournament_players') . ' WHERE entry_id = ? AND is_active = 1 ORDER BY id ASC', [$entryId]);
            $shown = 0;
            foreach ($inline as $idx => $pn) {
                $shown++;
                $rows .= '<tr><td>' . $shown . '. Spieler:</td><td>' . $e($pn) . '</td></tr>';
            }
            foreach ($appPlayers as $ap) {
                $shown++;
                $rows .= '<tr><td>' . $shown . '. Spieler (Bewerbung):</td><td><a href="index.php?route=tournaments&amp;view=player&amp;pid=' . (int)$ap['id'] . '" style="font-weight:700;color:#14532d;">' . $e($ap['nick'] ?: $ap['name']) . '</a></td></tr>';
            }
            if ($shown < $maxExtra && $shown < 12) {
                for ($k = $shown + 1; $k <= min($maxExtra, $shown + 3); $k++) {
                    $rows .= '<tr><td>' . $k . '. Spieler:</td><td><span class="mnc-muted">Keine Angabe</span></td></tr>';
                }
            }
        }

        $infoHtml = trim((string)($en['info_text'] ?? '')) !== '' ? Bbcode::toHtml((string)$en['info_text']) : '<span class="mnc-muted">Keine Angabe</span>';
        $stTxt = !empty($en['is_locked']) ? 'gesperrt' : (!empty($en['is_active']) ? 'aktiviert' : 'wartend');
        $rows .= '<tr><td>Info:</td><td>' . $infoHtml . '</td></tr>'
            . '<tr><td>Status:</td><td><span class="mnc-ct-pill ' . (!empty($en['is_active']) && empty($en['is_locked']) ? 'is-green' : 'is-red') . '">' . $e($stTxt) . '</span></td></tr>';

        // Bearbeiten-Button für Eigentümer oder Admin oder Gäste mit Passwort
        $user = $app->auth()->user();
        $isOwner = $user !== null && ($uid > 0 && (int)$user['id'] === $uid || $app->permissions()->can($user, 'plugin.clan_tournaments'));
        $editBtn = ($isOwner || (string)($en['password_hash'] ?? '') !== '')
            ? '<a class="mnc-ct-hbtn is-primary" href="index.php?route=tournaments&amp;view=edit-applicant&amp;tid=' . $entryId . '">Profil bearbeiten</a>'
            : '';

        $html = self::css()
            . '<div class="mnc-ct-shell">'
            . '<div class="mnc-ct-hero">'
            . '<div><div class="mnc-ct-hero-kicker">Ansicht Bewerber</div><h1 class="mnc-ct-hero-title">' . $e((string)($en['nick'] ?: $en['participant_name'])) . '</h1></div>'
            . '<div class="mnc-ct-hero-actions">' . $editBtn . '<a class="mnc-ct-hbtn" href="index.php?route=tournaments&amp;view=applicants&amp;id=' . $tid . '">Bewerberübersicht</a></div>'
            . '</div>'
            . '<div class="mnc-ct-body">' . $bannerHtml . '<table class="mnc-ct-kv">' . $rows . '</table></div>'
            . '<div class="mnc-ct-actbar">'
            . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=tournaments&amp;id=' . $tid . '">Turnieransicht</a>'
            . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=tournaments&amp;view=applicants&amp;id=' . $tid . '">Bewerberübersicht</a>'
            . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=tournaments">Turnierübersicht</a>'
            . '</div></div>';

        return Response::html($app->view()->render('layout', [
            'pageTitle' => 'Bewerber: ' . (string)$en['participant_name'],
            'content'   => $html,
        ]));
    }

    private static function renderPlayerDetail(Request $request, App $app, int $playerId, array $cfg): Response
    {
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $pl = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournament_players') . ' WHERE id = ? LIMIT 1', [$playerId]);
        if ($pl === null) {
            return $app->renderError(404, 'Mitspieler nicht gefunden', 'Dieser Mitspieler existiert nicht.');
        }
        $db->update('plug_tournament_players', ['views_count' => (int)($pl['views_count'] ?? 0) + 1], ['id' => $playerId]);
        $tid = (int)$pl['tournament_id'];
        $t = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournaments') . ' WHERE id = ? LIMIT 1', [$tid]);
        $team = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournament_entries') . ' WHERE id = ? LIMIT 1', [(int)$pl['entry_id']]);

        $ach = $team !== null ? TournamentService::entryAchievement($team, $t) : ['label' => 'Keine Wertung', 'badge' => 'is-muted'];
        $genderTxt = match ((string)($pl['gender'] ?? '')) {
            'm' => 'männlich',
            'w' => 'weiblich',
            default => 'Keine Angabe',
        };
        $cCode = Flags::resolveCode((string)($pl['country'] ?? 'DE')) ?: 'DE';

        $rows = ''
            . '<tr><td>Teamleader:</td><td>' . ($team !== null ? '<a href="index.php?route=tournaments&amp;view=applicant&amp;tid=' . (int)$team['id'] . '" style="font-weight:700;color:#14532d;">' . $e($team['participant_name']) . '</a>' : '–') . '</td></tr>'
            . '<tr><td>Nick:</td><td><strong>' . $e($pl['nick']) . '</strong></td></tr>'
            . '<tr><td>Turnier:</td><td>' . ($t !== null ? '<a href="index.php?route=tournaments&amp;id=' . $tid . '">' . $e($t['title']) . '</a>' : '–') . '</td></tr>'
            . '<tr><td>Name:</td><td>' . $e($pl['name']) . '</td></tr>'
            . '<tr><td>Erstellt am:</td><td>' . ((int)$pl['created_at'] > 0 ? date('d.m.Y - H:i', (int)$pl['created_at']) : '–') . '</td></tr>'
            . '<tr><td>Geburtstag:</td><td>' . $e(TournamentService::formatBirthdayDe((string)($pl['birthday'] ?? ''))) . '</td></tr>'
            . '<tr><td>Wohnort:</td><td>' . Flags::svg($cCode, 16) . ' ' . $e(Flags::label($cCode)) . '</td></tr>'
            . '<tr><td>Geschlecht:</td><td>' . $e($genderTxt) . '</td></tr>'
            . '<tr><td>Erreicht:</td><td><span class="mnc-ct-pill ' . $ach['badge'] . '">' . $e($ach['label']) . '</span></td></tr>'
            . '<tr><td>Status:</td><td><span class="mnc-ct-pill is-green">' . (!empty($pl['is_active']) ? 'aktiviert' : 'wartend') . '</span></td></tr>';

        $html = self::css()
            . '<div class="mnc-ct-shell">'
            . '<div class="mnc-ct-hero"><div><div class="mnc-ct-hero-kicker">Ansicht Mitspieler</div><h1 class="mnc-ct-hero-title">' . $e($pl['nick'] ?: $pl['name']) . '</h1></div></div>'
            . '<div class="mnc-ct-body"><table class="mnc-ct-kv">' . $rows . '</table></div>'
            . '<div class="mnc-ct-actbar">'
            . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=tournaments&amp;id=' . $tid . '">Turnieransicht</a>'
            . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=tournaments&amp;view=applicants&amp;id=' . $tid . '">Bewerberübersicht</a>'
            . '<a class="mnc-btn mnc-btn-sm" href="index.php?route=tournaments">Turnierübersicht</a>'
            . '</div></div>';

        return Response::html($app->view()->render('layout', [
            'pageTitle' => 'Mitspieler: ' . (string)($pl['nick'] ?: $pl['name']),
            'content'   => $html,
        ]));
    }

    // =========================================================================
    // 6. BEWERBUNGS- & SELBSTBEARBEITUNGS-FORMULAR
    // =========================================================================

    private static function renderApplyForm(Request $request, App $app, int $id, array $cfg): Response
    {
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $t = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournaments') . ' WHERE id = ? LIMIT 1', [$id]);
        if ($t === null) {
            return $app->renderError(404, 'Turnier nicht gefunden', 'Turnier existiert nicht.');
        }
        if (!TournamentService::hasMinRole($app, (string)($t['min_role_apply'] ?? 'guest'))) {
            return $app->renderError(403, 'Anmeldung nicht erlaubt', 'Bitte melde dich an, um an diesem Turnier teilzunehmen.');
        }

        $user = $app->auth()->user();
        $defNick = $user !== null ? (string)$user['username'] : '';
        $defMail = $user !== null ? (string)($user['email'] ?? '') : '';
        $defBirth = $user !== null ? (string)($user['birthday'] ?? '') : '';
        $fields = TournamentService::loadActiveFields($db);

        $cfRows = '';
        foreach ($fields as $fld) {
            if (!TournamentService::hasMinRole($app, (string)($fld['edit_role'] ?? 'guest'))) {
                continue;
            }
            $fid = (int)$fld['id'];
            $req = !empty($fld['is_required']) ? ' required' : '';
            $star = !empty($fld['is_required']) ? ' <span style="color:#dc2626;">*</span>' : '';
            $ctrl = '';
            if ((string)$fld['field_type'] === 'textarea') {
                $ctrl = '<textarea name="cf_' . $fid . '" rows="3"' . $req . '></textarea>';
            } elseif ((string)$fld['field_type'] === 'select') {
                $opts = TournamentService::decodeStringList((string)($fld['options_json'] ?? ''));
                $ctrl = '<select name="cf_' . $fid . '"' . $req . '><option value="">– Bitte wählen –</option>';
                foreach ($opts as $op) {
                    $ctrl .= '<option value="' . $e($op) . '">' . $e($op) . '</option>';
                }
                $ctrl .= '</select>';
            } else {
                $tAttr = !empty($fld['numbers_only']) ? 'number' : 'text';
                $maxL = max(1, (int)($fld['max_length'] ?? 60));
                $ctrl = '<input type="' . $tAttr . '" name="cf_' . $fid . '" maxlength="' . $maxL . '"' . $req . '>';
            }
            $cfRows .= '<tr><td>' . $e(strip_tags((string)$fld['name'])) . $star . '</td><td>' . $ctrl . '</td></tr>';
        }

        $teamRows = '';
        if (!empty($t['is_team_mode'])) {
            $maxExtra = min(31, max(1, (int)($t['max_team_players'] ?? 2) - 1));
            for ($i = 1; $i <= min(10, $maxExtra); $i++) {
                $teamRows .= '<tr><td>' . $i . '. Mitspieler:</td><td><input type="text" name="team_players[]" maxlength="60" placeholder="Spielername (optional)"></td></tr>';
            }
        }

        $captchaRow = '';
        if ($user === null && !empty($cfg['use_captcha'])) {
            $ch = $app->captcha()->generateLocalChallenge();
            $captchaRow = '<tr><td>Sicherheitsabfrage *</td><td><div style="margin-bottom:6px;">' . $ch['html'] . '</div><input type="text" name="_mnc_captcha" required placeholder="Ergebnis eingeben"></td></tr>';
        }

        $countryOpts = '';
        foreach (Flags::supportedCodes() as $code => $label) {
            $sel = $code === 'DE' ? ' selected' : '';
            $countryOpts .= '<option value="' . $e($code) . '"' . $sel . '>' . $e($label) . '</option>';
        }

        $html = self::css()
            . '<div class="mnc-ct-shell">'
            . '<div class="mnc-ct-hero"><div><div class="mnc-ct-hero-kicker">Turnier-Anmeldung</div><h1 class="mnc-ct-hero-title">Bewerben für: ' . $e($t['title']) . '</h1></div>'
            . '<div class="mnc-ct-hero-actions"><a class="mnc-ct-hbtn" href="index.php?route=tournaments&amp;id=' . $id . '">Zurück zum Turnier</a></div></div>'
            . '<form method="post" action="index.php?route=tournaments" enctype="multipart/form-data">'
            . '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e(Security::csrfToken()) . '">'
            . '<input type="hidden" name="ct_action" value="apply">'
            . '<input type="hidden" name="tournament_id" value="' . $id . '">'
            . '<table class="mnc-ct-form-tbl">'
            . '<tr><td>Nick *</td><td><input type="text" name="nick" value="' . $e($defNick) . '" required maxlength="60"></td></tr>'
            . '<tr><td>' . (!empty($t['is_team_mode']) ? 'Teamname *' : 'Spielername *') . '</td><td><input type="text" name="participant_name" value="' . $e($defNick) . '" required maxlength="100"></td></tr>'
            . '<tr><td>E-Mail *</td><td><input type="email" name="email" value="' . $e($defMail) . '" required maxlength="120"><label style="display:inline-flex;gap:6px;margin-top:5px;font-size:12px;"><input type="checkbox" name="email_show" value="1"> Spamschutz-Mailformular im Profil erlauben</label></td></tr>'
            . '<tr><td>Geburtstag' . ((int)($t['min_age'] ?? 0) > 0 ? ' * (ab ' . (int)$t['min_age'] . ' J.)' : '') . '</td><td><input type="date" name="birthday" value="' . $e($defBirth) . '"' . ((int)($t['min_age'] ?? 0) > 0 ? ' required' : '') . '></td></tr>'
            . '<tr><td>Wohnort / Land</td><td><select name="country">' . $countryOpts . '</select></td></tr>'
            . '<tr><td>Geschlecht</td><td><select name="gender"><option value="">Keine Angabe</option><option value="m">männlich</option><option value="w">weiblich</option></select></td></tr>'
            . '<tr><td>Homepage</td><td><input type="url" name="homepage" maxlength="160" placeholder="https://"></td></tr>'
            . '<tr><td>Discord</td><td><input type="text" name="discord" maxlength="100"><label style="display:inline-flex;gap:6px;margin-top:4px;font-size:12px;"><input type="checkbox" name="discord_show" value="1"> Öffentlich anzeigen</label></td></tr>'
            . '<tr><td>STEAM</td><td><input type="text" name="steam" maxlength="80"><label style="display:inline-flex;gap:6px;margin-top:4px;font-size:12px;"><input type="checkbox" name="steam_show" value="1"> Öffentlich anzeigen</label></td></tr>'
            . '<tr><td>Andere Erreichbarkeit</td><td><input type="text" name="other_contact" maxlength="160"><label style="display:inline-flex;gap:6px;margin-top:4px;font-size:12px;"><input type="checkbox" name="other_show" value="1"> Öffentlich anzeigen</label></td></tr>'
            . $cfRows
            . ($user === null ? '<tr><td>Bewerber-Passwort *</td><td><input type="password" name="entry_password" required minlength="4" placeholder="Zum späteren Bearbeiten deines Profils"></td></tr>' : '')
            . (!empty($cfg['allow_uploads']) && TournamentService::hasMinRole($app, (string)($cfg['pic_min_role'] ?? 'guest'))
                ? '<tr><td>Team-/Spieler-Banner (optimal ' . (int)$cfg['max_pic_width'] . '×' . (int)$cfg['max_pic_height'] . ' px)</td><td><input type="file" name="banner_file" accept="image/*"></td></tr>'
                : '')
            . $teamRows
            . '<tr><td>Info / Beschreibung</td><td><textarea name="info_text" rows="3" maxlength="2000"></textarea></td></tr>'
            . $captchaRow
            . '</table>'
            . '<div class="mnc-ct-actbar"><button type="submit" class="mnc-btn mnc-btn-primary">Bewerbung absenden</button><a class="mnc-btn" href="index.php?route=tournaments&amp;id=' . $id . '">Abbrechen</a></div>'
            . '</form></div>';

        return Response::html($app->view()->render('layout', [
            'pageTitle' => 'Bewerben: ' . (string)$t['title'],
            'content'   => $html,
        ]));
    }

    private static function renderEditApplicant(Request $request, App $app, int $entryId, array $cfg): Response
    {
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $en = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournament_entries') . ' WHERE id = ? LIMIT 1', [$entryId]);
        if ($en === null) {
            return $app->renderError(404, 'Bewerber nicht gefunden', 'Eintrag existiert nicht.');
        }
        $tid = (int)$en['tournament_id'];
        $t = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournaments') . ' WHERE id = ? LIMIT 1', [$tid]);
        $user = $app->auth()->user();
        $isOwner = $user !== null && (((int)$en['user_id'] > 0 && (int)$user['id'] === (int)$en['user_id']) || $app->permissions()->can($user, 'plugin.clan_tournaments'));
        $unlocked = $isOwner || !empty($_SESSION['mnc_ct_unlocked_' . $entryId]);

        if (!$unlocked) {
            if (TournamentService::isIpLocked($db, $request->clientIp())) {
                return $app->renderError(429, 'Zugriff vorübergehend gesperrt', 'Zu viele Fehlversuche. Deine IP wurde für 24 Stunden gesperrt.');
            }
            $html = self::css()
                . '<div class="mnc-ct-edit-card"><div class="mnc-ct-edit-head">Bewerber bearbeiten – Login</div>'
                . '<form method="post" action="index.php?route=tournaments">'
                . '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e(Security::csrfToken()) . '">'
                . '<input type="hidden" name="ct_action" value="unlock_applicant">'
                . '<input type="hidden" name="entry_id" value="' . $entryId . '">'
                . '<table class="mnc-ct-edit-tbl"><tr><td>Bewerber-Passwort *:</td><td><input class="is-sm" type="password" name="entry_password" required></td></tr></table>'
                . '<div class="mnc-ct-edit-foot"><button type="submit" class="mnc-ct-edit-btn">Einloggen</button><a class="mnc-ct-edit-btn" href="index.php?route=tournaments&amp;view=applicant&amp;tid=' . $entryId . '">abbruch</a></div>'
                . '</form></div>';
            return Response::html($app->view()->render('layout', ['pageTitle' => 'Bewerber-Login', 'content' => $html]));
        }

        // Geburtstag für <input type="date"> normalisieren
        $bdayRaw = trim((string)($en['birthday'] ?? ''));
        $bdayVal = '';
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $bdayRaw) === 1 && $bdayRaw !== '0000-00-00') {
            $bdayVal = $bdayRaw;
        } elseif (preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/', $bdayRaw, $bm) === 1) {
            $bdayVal = sprintf('%04d-%02d-%02d', (int)$bm[3], (int)$bm[2], (int)$bm[1]);
        }

        $curCountry = Flags::resolveCode((string)($en['country'] ?? 'DE')) ?: 'DE';
        $countryOpts = '';
        foreach (Flags::supportedCodes() as $code => $label) {
            $sel = $code === $curCountry ? ' selected' : '';
            $countryOpts .= '<option value="' . $e($code) . '"' . $sel . '>' . $e($label) . '</option>';
        }
        $curGender = (string)($en['gender'] ?? '');

        // Benutzerdefinierte Profilfelder
        $cfVals = TournamentService::decodeCustomValues((string)($en['custom_fields_json'] ?? ''));
        $cfRows = '';
        foreach (TournamentService::loadActiveFields($db) as $fld) {
            if (!TournamentService::hasMinRole($app, (string)($fld['edit_role'] ?? 'guest'))) {
                continue;
            }
            $fid = (int)$fld['id'];
            $val = (string)($cfVals[$fid] ?? '');
            $req = !empty($fld['is_required']) ? ' required' : '';
            $ctrl = '';
            if ((string)$fld['field_type'] === 'textarea') {
                $ctrl = '<textarea name="cf_' . $fid . '" rows="3" style="width:100%;max-width:420px;"' . $req . '>' . $e($val) . '</textarea>';
            } elseif ((string)$fld['field_type'] === 'select') {
                $opts = TournamentService::decodeStringList((string)($fld['options_json'] ?? ''));
                $ctrl = '<select class="is-sm" name="cf_' . $fid . '"' . $req . '><option value="">– Bitte wählen –</option>';
                foreach ($opts as $op) {
                    $ctrl .= '<option value="' . $e($op) . '"' . ($op === $val ? ' selected' : '') . '>' . $e($op) . '</option>';
                }
                $ctrl .= '</select>';
            } else {
                $tAttr = !empty($fld['numbers_only']) ? 'number' : 'text';
                $maxL = max(1, (int)($fld['max_length'] ?? 60));
                $ctrl = '<input class="is-sm" type="' . $tAttr . '" name="cf_' . $fid . '" value="' . $e($val) . '" maxlength="' . $maxL . '"' . $req . '>';
            }
            $cfRows .= '<tr><td>' . $e(strip_tags((string)$fld['name'])) . '</td><td>' . $ctrl . '</td></tr>';
        }

        // Team-/Spieler-Grafik Vorschau + Löschen + Upload
        $maxW = max(16, (int)($cfg['max_pic_width'] ?? 480));
        $maxH = max(16, (int)($cfg['max_pic_height'] ?? 80));
        $maxKb = max(10, (int)($cfg['max_pic_kb'] ?? 100));
        $curBanner = trim((string)($en['banner_file'] ?? ''));
        $bannerCtrl = '';
        if ($curBanner !== '' && TournamentService::hasImageFile('teams', $curBanner)) {
            $bUrl = TournamentService::imageUrl('teams', $curBanner);
            $bannerCtrl .= '<div style="margin-bottom:6px;"><img src="' . $e($bUrl) . '" alt="Team-Grafik" style="max-width:260px;max-height:90px;display:block;margin-bottom:4px;border-radius:4px;">'
                . '<label style="display:inline-flex;align-items:center;gap:5px;font-size:11.5px;cursor:pointer;"><input type="checkbox" name="delete_banner" value="1"> Grafik löschen</label></div>';
        }
        if (!empty($cfg['allow_uploads']) && TournamentService::hasMinRole($app, (string)($cfg['pic_min_role'] ?? 'guest'))) {
            $bannerCtrl .= '<input type="file" name="banner_file" accept="image/*" style="font-size:11.5px;">';
        }
        $bannerRow = $bannerCtrl !== ''
            ? '<tr><td>Max. ' . $maxW . ' x ' . $maxH . ' px und max. ' . $maxKb . ' Kb gross:</td><td>' . $bannerCtrl . '</td></tr>'
            : '';

        // 1. Spieler .. N. Spieler (1:1 wie Screenshot 21-56-55!)
        $teamRows = '';
        if ($t !== null && !empty($t['is_team_mode'])) {
            $maxExtra = min(64, max(1, (int)($t['max_team_players'] ?? 2) - 1));
            $inline = TournamentService::decodeStringList((string)($en['team_players_json'] ?? ''));
            for ($i = 1; $i <= $maxExtra; $i++) {
                $pVal = (string)($inline[$i - 1] ?? '');
                $teamRows .= '<tr><td>' . $i . '. Spieler:</td><td><input class="is-sm" type="text" name="team_players[]" value="' . $e($pVal) . '" maxlength="60"></td></tr>';
            }
        }

        $stHtml = !empty($en['is_locked'])
            ? '<span style="color:#dc2626;font-weight:600;">gesperrt</span>'
            : (!empty($en['is_active'])
                ? '<span style="color:#16a34a;font-weight:600;">aktiviert</span>'
                : '<span style="color:#b45309;font-weight:600;">wartend</span>');

        $html = self::css()
            . '<div class="mnc-ct-edit-card">'
            . '<div class="mnc-ct-edit-head">Bewerber bearbeiten</div>'
            . '<form method="post" action="index.php?route=tournaments" enctype="multipart/form-data">'
            . '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e(Security::csrfToken()) . '">'
            . '<input type="hidden" name="ct_action" value="save_applicant">'
            . '<input type="hidden" name="entry_id" value="' . $entryId . '">'
            . '<table class="mnc-ct-edit-tbl">'
            . '<tr><td>Nick*:</td><td><input class="is-sm" type="text" name="nick" value="' . $e((string)($en['nick'] !== '' ? $en['nick'] : $en['participant_name'])) . '" required maxlength="80"></td></tr>'
            . '<tr><td>Turnier:</td><td>' . $e($t !== null ? (string)$t['title'] : '–') . '</td></tr>'
            . '<tr><td>' . ($t !== null && !empty($t['is_team_mode']) ? 'Teamname*:' : 'Spielername*:') . '</td><td><input class="is-sm" type="text" name="participant_name" value="' . $e($en['participant_name']) . '" required maxlength="120"></td></tr>'
            . '<tr><td>Deine Mail*:</td><td><input class="is-md" type="email" name="email" value="' . $e($en['email']) . '" maxlength="120"></td></tr>'
            . '<tr><td>Ein Link für eMail versenden anzeigen? Deine eMail wird nicht angezeigt(Spamschutz).:</td><td><input type="checkbox" name="email_show" value="1"' . (!empty($en['email_show']) ? ' checked' : '') . '></td></tr>'
            . '<tr><td>Geburtstag*:</td><td><input class="is-sm" type="date" name="birthday" value="' . $e($bdayVal) . '"></td></tr>'
            . '<tr><td>Auswahl Wohnort:</td><td><select class="is-sm" name="country">' . $countryOpts . '</select></td></tr>'
            . '<tr><td>Auswahl Geschlecht:</td><td><select class="is-sm" name="gender"><option value=""' . ($curGender === '' ? ' selected' : '') . '>Kein Geschlecht</option><option value="m"' . ($curGender === 'm' ? ' selected' : '') . '>männlich</option><option value="w"' . ($curGender === 'w' ? ' selected' : '') . '>weiblich</option></select></td></tr>'
            . '<tr><td>Homepage:</td><td><input class="is-lg" type="url" name="homepage" value="' . $e($en['homepage']) . '" maxlength="160"></td></tr>'
            . '<tr><td>Discord:</td><td><input class="is-sm" type="text" name="discord" value="' . $e($en['discord']) . '" maxlength="120"></td></tr>'
            . '<tr><td>Discord öffentlich anzeigen. Alle Teilnehmer können dies sehen.:</td><td><input type="checkbox" name="discord_show" value="1"' . (!empty($en['discord_show']) ? ' checked' : '') . '></td></tr>'
            . '<tr><td>STEAM:</td><td><input class="is-sm" type="text" name="steam" value="' . $e($en['steam']) . '" maxlength="80"></td></tr>'
            . '<tr><td>STEAM öffentliches einsehen. Alle Bewerber können diese sehen.:</td><td><input type="checkbox" name="steam_show" value="1"' . (!empty($en['steam_show']) ? ' checked' : '') . '></td></tr>'
            . '<tr><td>Andere Erreichbarkeit:</td><td><input class="is-lg" type="text" name="other_contact" value="' . $e($en['other_contact']) . '" maxlength="200"></td></tr>'
            . $cfRows
            . '<tr><td>Öffentliches einsehen. Alle Bewerber können diese sehen.:</td><td><input type="checkbox" name="other_show" value="1"' . (!empty($en['other_show']) ? ' checked' : '') . '></td></tr>'
            . '<tr><td colspan="2" class="mnc-ct-edit-bbcell"><textarea id="mncCtEditInfo" name="info_text" rows="8" data-mnc-bbcode="1" maxlength="2000" style="width:100%;">' . $e($en['info_text']) . '</textarea></td></tr>'
            . '<tr><td>PW angeben. Dieses benötigt Sie um als Gast dieses Profil zu bearbeiten.:</td><td><input class="is-sm" type="password" name="entry_password" value="" autocomplete="new-password" maxlength="80"></td></tr>'
            . $bannerRow
            . $teamRows
            . '<tr><td>Aktivieren</td><td>' . $stHtml . '</td></tr>'
            . '</table>'
            . '<div class="mnc-ct-edit-foot"><button type="submit" class="mnc-ct-edit-btn">bearbeiten</button><a class="mnc-ct-edit-btn" href="index.php?route=tournaments&amp;view=applicant&amp;tid=' . $entryId . '">abbruch</a></div>'
            . '</form></div>';

        return Response::html($app->view()->render('layout', [
            'pageTitle' => 'Bewerber bearbeiten',
            'content'   => $html,
        ]));
    }

    // =========================================================================
    // 7. AUSLOSUNG & COUNTDOWN (?route=tournaments&view=draw&id=X)
    // =========================================================================

    private static function renderDraw(Request $request, App $app, int $id, array $cfg): Response
    {
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $t = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournaments') . ' WHERE id = ? LIMIT 1', [$id]);
        if ($t === null) {
            return $app->renderError(404, 'Turnier nicht gefunden', 'Turnier existiert nicht.');
        }
        $db->update('plug_tournaments', ['views_draw' => (int)($t['views_draw'] ?? 0) + 1], ['id' => $id]);

        // Automatische Auslosung auslösen, wenn Zeitpunkt erreicht & noch nicht ausgelost
        $drawAt = (int)($t['draw_at'] ?? 0);
        if (empty($t['draw_done']) && $drawAt > 0 && time() >= $drawAt) {
            TournamentService::performDraw($db, $id);
            $t = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournaments') . ' WHERE id = ? LIMIT 1', [$id]) ?? $t;
        }

        $entries = [];
        foreach ($db->fetchAll('SELECT id, participant_name, country FROM ' . $db->table('plug_tournament_entries') . ' WHERE tournament_id = ?', [$id]) as $en) {
            $entries[(int)$en['id']] = $en;
        }
        $draws = $db->fetchAll('SELECT * FROM ' . $db->table('plug_tournament_draws') . ' WHERE tournament_id = ? ORDER BY group_num ASC, slot_num ASC, id ASC', [$id]);

        $body = '';
        if (empty($t['draw_done'])) {
            $rem = max(0, $drawAt - time());
            $body .= '<div style="text-align:center;padding:24px 14px;">'
                . '<p style="font-size:15px;font-weight:700;color:#14532d;margin:0 0 8px;">Die automatische Auslosung steht noch bevor.</p>'
                . ($drawAt > 0 ? '<p class="mnc-muted">Geplanter Termin: <strong>' . date('d.m.Y - H:i', $drawAt) . '</strong></p><div id="mnc-ct-cd" data-sec="' . $rem . '" style="font-size:26px;font-weight:800;color:#15803d;margin-top:8px;"></div>'
                    . '<script>(function(){var el=document.getElementById("mnc-ct-cd");if(!el)return;var s=parseInt(el.getAttribute("data-sec")||"0",10);function tick(){if(s<=0){location.reload();return;}var d=Math.floor(s/86400),h=Math.floor((s%86400)/3600),m=Math.floor((s%3600)/60),sec=s%60;el.textContent=(d>0?d+"T ":"")+String(h).padStart(2,"0")+":"+String(m).padStart(2,"0")+":"+String(sec).padStart(2,"0");s--;setTimeout(tick,1000);}tick();})();</script>'
                    : '<p class="mnc-muted">Noch kein Auslosungstermin festgelegt.</p>')
                . '</div>';
        } elseif (!empty($t['has_group_stage'])) {
            $byG = [];
            foreach ($draws as $dr) {
                $byG[(int)$dr['group_num']][] = (int)$dr['entry_a_id'];
            }
            if ($byG === []) {
                $slots = TournamentService::decodeIntMap((string)($t['group_slots_json'] ?? ''));
                foreach ($slots as $slotIdx => $eid) {
                    if ($eid > 0) {
                        $g = (int)ceil($slotIdx / 4);
                        $byG[$g][] = $eid;
                    }
                }
            }
            ksort($byG);
            $body .= '<div class="mnc-ct-draw-intro">Hier nun die Auslosung</div>';
            foreach ($byG as $gNum => $eids) {
                $gl = TournamentService::GROUP_LETTERS[$gNum] ?? (string)$gNum;
                $body .= '<div class="mnc-ct-draw-ghead">Gruppe ' . $e($gl) . '</div>';
                foreach ($eids as $eid) {
                    $en = $entries[$eid] ?? null;
                    if ($en !== null) {
                        $body .= '<div class="mnc-ct-draw-row">' . Flags::svg((string)($en['country'] ?? 'DE'), 16)
                            . '<a href="index.php?route=tournaments&amp;view=applicant&amp;tid=' . $eid . '">' . $e($en['participant_name']) . '</a></div>';
                    }
                }
            }
        } else {
            $body .= '<table class="mnc-ct-tbl"><thead><tr><th>Spiel</th><th>Spieler A</th><th style="text-align:center;">VS</th><th>Spieler B</th></tr></thead><tbody>';
            $nr = 1;
            foreach ($draws as $dr) {
                $a = $entries[(int)$dr['entry_a_id']] ?? null;
                $b = $entries[(int)$dr['entry_b_id']] ?? null;
                $body .= '<tr><td>#' . $nr++ . '</td>'
                    . '<td>' . ($a !== null ? '<a href="index.php?route=tournaments&amp;view=applicant&amp;tid=' . (int)$a['id'] . '">' . $e($a['participant_name']) . '</a>' : '–') . '</td>'
                    . '<td style="text-align:center;font-weight:700;color:#64748b;">VS</td>'
                    . '<td>' . ($b !== null ? '<a href="index.php?route=tournaments&amp;view=applicant&amp;tid=' . (int)$b['id'] . '">' . $e($b['participant_name']) . '</a>' : '–') . '</td></tr>';
            }
            $body .= '</tbody></table>';
        }

        $drawnAt = $draws !== [] ? (int)$draws[0]['drawn_at'] : $drawAt;
        $html = self::css()
            . '<div class="mnc-ct-draw-shell">'
            . '<div class="mnc-ct-draw-hero"><h1>Auslosung vom Turnier ' . $e($t['title']) . ($drawnAt > 0 ? ' am ' . date('d.m.Y - H:i', $drawnAt) : '') . '</h1></div>'
            . $body
            . '<div class="mnc-ct-draw-foot">'
            . '<a class="mnc-ct-plan-fbtn" href="index.php?route=tournaments&amp;id=' . $id . '">Zurück zum Turnier</a>'
            . '<a class="mnc-ct-plan-fbtn" href="index.php?route=home">Zurück zur Homepage</a>'
            . '</div></div>';

        return Response::html($app->view()->render('layout', [
            'pageTitle' => 'Auslosung: ' . (string)$t['title'],
            'content'   => $html,
        ]));
    }

    // =========================================================================
    // 8. DRUCKANSICHT (?route=tournaments&view=print&id=X – Standalone)
    // =========================================================================

    private static function renderPrint(Request $request, App $app, int $id, array $cfg): Response
    {
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $t = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournaments') . ' WHERE id = ? LIMIT 1', [$id]);
        if ($t === null) {
            return Response::html('<h1>Turnier nicht gefunden</h1>', 404);
        }
        $db->update('plug_tournaments', ['views_print' => (int)($t['views_print'] ?? 0) + 1], ['id' => $id]);

        $entries = $db->fetchAll('SELECT * FROM ' . $db->table('plug_tournament_entries') . ' WHERE tournament_id = ? ORDER BY seed ASC, id ASC', [$id]);
        $entryMap = [];
        foreach ($entries as $en) {
            $entryMap[(int)$en['id']] = $en;
        }
        $matches = $db->fetchAll('SELECT * FROM ' . $db->table('plug_tournament_matches') . ' WHERE tournament_id = ? ORDER BY group_num ASC, round_num ASC, match_slot ASC, id ASC', [$id]);
        $locs  = TournamentService::loadLocationsMap($db);
        $maps  = TournamentService::loadMapsMap($db);
        $games = TournamentService::loadGamesMap($db);
        $gObj  = $games[(int)($t['game_id'] ?? 0)] ?? null;
        $gName = $gObj !== null ? (string)$gObj['name'] : ((string)$t['game'] !== '' ? (string)$t['game'] : 'Allgemein');

        $cnt  = count($entries);
        $maxP = TournamentService::maxParticipantsFor($t);
        $pct  = TournamentService::computeProgressPercent($db, $t, $cnt);
        $winName = trim((string)($t['winner_name'] ?? ''));

        $bannerHtml = '';
        if ((string)($t['banner_file'] ?? '') !== '' && TournamentService::hasImageFile('banners', (string)$t['banner_file'])) {
            $bUrl = TournamentService::imageUrl('banners', (string)$t['banner_file'], (string)$t['title']);
            $bannerHtml = '<div style="text-align:center;margin:0 0 10px;"><img src="' . $e($bUrl) . '" alt="' . $e($t['title']) . '" style="max-width:460px;max-height:76px;height:auto;border-radius:6px;"></div>';
        }

        $sections = '';

        // 1. Turnier-Eckdaten & Infos
        $modeDesc = !empty($t['is_team_mode'])
            ? ('Team / ' . max(1, (int)($t['max_team_players'] ?: 2)) . ' on ' . max(1, (int)($t['max_team_players'] ?: 2)))
            : ('Einzelspieler / ' . (string)($t['team_size'] ?: '1on1'));
        $sections .= '<div class="mnc-ct-eckdaten" style="margin-bottom:12px;">'
            . '<div class="mnc-ct-eck-head">Turnier-Eckdaten</div>'
            . '<div class="mnc-ct-eck-grid">'
            . '<div class="mnc-ct-eck-cell"><strong>Spiel</strong><span>' . $e($gName) . '</span></div>'
            . '<div class="mnc-ct-eck-cell"><strong>Status / Fortschritt</strong><strong>' . $pct . '%</strong></div>'
            . '<div class="mnc-ct-eck-cell"><strong>Teilnehmer</strong><strong>' . $cnt . ' / ' . $maxP . ' (' . $e($modeDesc) . ')</strong></div>'
            . '<div class="mnc-ct-eck-cell"><strong>Erstellt am</strong><span>' . ((int)$t['created_at'] > 0 ? date('d.m.Y - H:i', (int)$t['created_at']) : '–') . '</span></div>'
            . ($winName !== '' ? '<div class="mnc-ct-eck-cell"><strong>Gewinner</strong><strong style="color:#92400e;">&#127942; ' . $e($winName) . '</strong></div>' : '')
            . '<div class="mnc-ct-eck-cell"><strong>Spiel um Platz 3</strong><span>' . (!empty($t['has_third_place']) ? 'Ja (Platz 3 &amp; 4)' : 'Nein') . '</span></div>'
            . '</div></div>';

        $infoTxt   = trim((string)($t['info_text'] ?? ''));
        $rulesTxt  = trim((string)($t['rules'] ?? ''));
        $prizesTxt = trim((string)($t['prizes_text'] ?? ''));
        $mapsTxt   = trim((string)($t['mapcycle_text'] ?? ''));
        if ($infoTxt !== '' || $rulesTxt !== '' || $prizesTxt !== '' || $mapsTxt !== '') {
            $sections .= '<div class="mnc-ct-cards" style="margin-bottom:14px;">'
                . '<div class="mnc-ct-card"><div class="mnc-ct-card-h">Info</div><div class="mnc-ct-card-b">' . ($infoTxt !== '' ? Bbcode::toHtml($infoTxt) : '–') . '</div></div>'
                . '<div class="mnc-ct-card"><div class="mnc-ct-card-h">Regeln</div><div class="mnc-ct-card-b">' . ($rulesTxt !== '' ? Bbcode::toHtml($rulesTxt) : '–') . '</div></div>'
                . '<div class="mnc-ct-card"><div class="mnc-ct-card-h is-gold">&#127942; Gewinne</div><div class="mnc-ct-card-b">' . ($prizesTxt !== '' ? Bbcode::toHtml($prizesTxt) : '–') . '</div></div>'
                . '<div class="mnc-ct-card"><div class="mnc-ct-card-h">Map</div><div class="mnc-ct-card-b">' . ($mapsTxt !== '' ? Bbcode::toHtml($mapsTxt) : '–') . '</div></div>'
                . '</div>';
        }

        // 2. Vorrunde / Gruppen-Tabellen A-H + kompletter Gruppen-Spielplan
        if (!empty($t['has_group_stage'])) {
            $standings = TournamentService::computeGroupStandings($t, $entries, $matches);
            if ($standings !== []) {
                $sections .= '<div class="mnc-ct-plan-bar">Ansicht Vorrunde / Gruppenansicht</div>';
                $sections .= '<div class="mnc-ct-grpgrid" style="margin-bottom:14px;">';
                foreach ($standings as $gNum => $gRows) {
                    $gl = TournamentService::GROUP_LETTERS[$gNum] ?? (string)$gNum;
                    $sections .= '<div class="mnc-ct-grpbox"><div class="mnc-ct-grpbox-h">Gruppe ' . $e($gl) . '</div>'
                        . '<table class="mnc-ct-grptbl"><thead><tr><th style="width:32px;text-align:center;">Platz</th><th>Name</th><th style="width:28px;text-align:center;">P</th><th style="width:46px;text-align:center;">SP</th><th style="width:30px;text-align:center;">V</th></tr></thead><tbody>';
                    $pos = 1;
                    foreach ($gRows as $gr) {
                        $isAdv = ($pos <= 2);
                        $rowCls = $isAdv ? 'is-adv' : 'is-out';
                        $sections .= '<tr class="' . $rowCls . '">'
                            . '<td style="text-align:center;"><span class="mnc-ct-posbadge ' . $rowCls . '">' . $pos++ . '</span></td>'
                            . '<td style="font-weight:700;">' . $e($gr['name']) . '</td>'
                            . '<td style="text-align:center;"><span class="mnc-ct-ptbadge ' . $rowCls . '">' . $gr['points'] . '</span></td>'
                            . '<td style="text-align:center;">' . $gr['wins'] . '/' . $gr['losses'] . '/' . $gr['draws'] . '</td>'
                            . '<td style="text-align:center;">' . $gr['diff'] . '</td></tr>';
                    }
                    $sections .= '</tbody></table></div>';
                }
                $sections .= '</div>';
            }

            $grpMatches = array_values(array_filter($matches, static fn(array $m): bool => (string)($m['stage'] ?? '') === 'group'));
            if ($grpMatches !== []) {
                $sections .= '<div class="mnc-ct-plan-bar mnc-ct-print-break">Spielplan Vorrunde / Gruppen</div>';
                $sections .= '<div class="mnc-ct-sched-wrap" style="margin-bottom:14px;"><table class="mnc-ct-sched">'
                    . '<thead><tr><th style="width:125px;">Datum</th><th colspan="3" style="text-align:center;">Spieler A VS Spieler B</th><th style="text-align:center;width:64px;">Ergebnis</th><th style="text-align:center;width:54px;">Punkte</th><th style="text-align:center;">Location</th><th style="text-align:center;">Map</th><th style="text-align:center;width:36px;">Bild</th></tr></thead><tbody>';
                $lastG = 0;
                foreach ($grpMatches as $m) {
                    $g = (int)$m['group_num'];
                    if ($g !== $lastG) {
                        $gl = TournamentService::GROUP_LETTERS[$g] ?? (string)$g;
                        $sections .= '<tr class="mnc-ct-sched-sub"><td colspan="9">Spielplan Gruppe ' . $e($gl) . '</td></tr>';
                        $lastG = $g;
                    }
                    $sections .= self::renderScheduleRow($m, $entryMap, $locs, $maps, true);
                }
                $sections .= '</tbody></table></div>';
            }
        }

        // 3. K.o.-System (Turnierbaum + kompletter K.o.-Spielplan nach Runden)
        $koMatches = array_values(array_filter($matches, static fn(array $m): bool => (string)($m['stage'] ?? 'ko') !== 'group' && (string)($m['stage'] ?? '') !== 'league'));
        if ($koMatches !== []) {
            $sections .= '<div class="mnc-ct-plan-bar mnc-ct-print-break">Ansicht KO System</div>';
            $sections .= self::renderKoBracket($koMatches, $entryMap, !empty($t['has_round16']), !empty($t['has_third_place']));

            $stageOrder = [
                'r16'   => ['Achtelfinale', ''],
                'qf'    => ['Viertelfinale', ''],
                'sf'    => ['Halbfinale', ''],
                'third' => ['Platz 3 und 4', ' is-third'],
                'final' => ['&#127942; Finale', ' is-final'],
            ];
            $byStage = [];
            foreach ($koMatches as $m) {
                $byStage[(string)($m['stage'] ?? 'ko')][] = $m;
            }
            $sections .= '<div class="mnc-ct-sched-wrap" style="margin-bottom:14px;"><table class="mnc-ct-sched">'
                . '<thead><tr><th style="width:125px;">Datum</th><th colspan="3" style="text-align:center;">Spieler A VS Spieler B</th><th style="text-align:center;width:64px;">Ergebnis</th><th style="text-align:center;">Location</th><th style="text-align:center;">Map</th><th style="text-align:center;width:36px;">Bild</th></tr></thead><tbody>';
            foreach ($stageOrder as $stKey => [$stLabel, $subCls]) {
                if (empty($byStage[$stKey])) {
                    continue;
                }
                $sections .= '<tr class="mnc-ct-sched-sub' . $subCls . '"><td colspan="8">' . $stLabel . '</td></tr>';
                foreach ($byStage[$stKey] as $m) {
                    $sections .= self::renderScheduleRow($m, $entryMap, $locs, $maps, false);
                }
            }
            $sections .= '</tbody></table></div>';
        }

        // 4. Bewerberliste
        if ($entries !== []) {
            $sections .= '<div class="mnc-ct-plan-bar">Bewerberübersicht (' . $cnt . ' / ' . $maxP . ')</div>';
            $sections .= '<div class="mnc-ct-sched-wrap"><table class="mnc-ct-sched">'
                . '<thead><tr><th style="width:42px;text-align:center;">ID</th><th style="text-align:left;">Name</th><th style="text-align:center;">Beworben</th><th style="text-align:center;">Erreicht</th><th style="text-align:center;">Status</th></tr></thead><tbody>';
            $nr = 1;
            foreach ($entries as $en) {
                $ach = TournamentService::entryAchievement($en, $t);
                $stLabel = !empty($en['is_locked']) ? 'gesperrt' : (!empty($en['is_active']) ? 'aktiviert' : 'wartend');
                $sections .= '<tr>'
                    . '<td style="text-align:center;font-weight:700;">' . $nr++ . '</td>'
                    . '<td style="font-weight:700;">' . $e($en['participant_name']) . '</td>'
                    . '<td style="text-align:center;white-space:nowrap;">' . ((int)$en['created_at'] > 0 ? date('d.m.Y - H:i', (int)$en['created_at']) : '–') . '</td>'
                    . '<td style="text-align:center;">' . $e($ach['label']) . '</td>'
                    . '<td style="text-align:center;">' . $e($stLabel) . '</td>'
                    . '</tr>';
            }
            $sections .= '</tbody></table></div>';
        }

        $doc = '<!doctype html><html lang="de"><head><meta charset="utf-8"><title>Druckansicht – ' . $e($t['title']) . '</title>'
            . self::css()
            . '<style>'
            . '@page{size:A4 portrait;margin:9mm;}'
            . 'html,body{background:#fff;color:#1e293b;font-family:"Segoe UI",Arial,sans-serif;font-size:11.5px;margin:0;padding:0;height:auto;overflow:visible;}'
            . '.mnc-ct-print-wrap{max-width:1040px;margin:0 auto;padding:12px;}'
            . '@media print{'
            . 'html,body{height:auto!important;overflow:visible!important;background:#fff!important;}'
            . '.no-print{display:none!important;}'
            . '.mnc-ct-print-wrap{max-width:none!important;padding:0!important;overflow:visible!important;}'
            . '.mnc-ct-sched-wrap,.mnc-ct-br-wrap,.mnc-ct-grpbox,.mnc-ct-card,.mnc-ct-eckdaten,.mnc-ct-plan-sec{overflow:visible!important;box-shadow:none!important;}'
            . '.mnc-ct-grpgrid{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:8px!important;}'
            . '.mnc-ct-br-rounds{grid-auto-columns:minmax(130px,1fr)!important;gap:14px!important;}'
            . '.mnc-ct-grpbox,.mnc-ct-card,.mnc-ct-eckdaten{break-inside:avoid;page-break-inside:avoid;}'
            . '.mnc-ct-print-break{break-before:page;page-break-before:always;}'
            . 'table{page-break-inside:auto!important;}'
            . 'tr{break-inside:avoid;page-break-inside:avoid;}'
            . 'thead{display:table-header-group;}'
            . 'a{color:inherit!important;text-decoration:none!important;}'
            . '*{-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important;}'
            . '}'
            . '</style>'
            . '</head><body><div class="mnc-ct-print-wrap">'
            . '<div class="no-print" style="display:flex;justify-content:flex-end;gap:8px;margin-bottom:10px;">'
            . '<button type="button" onclick="window.print()" style="padding:6px 14px;border-radius:6px;background:#1f7a30;color:#fff;border:1px solid #14532d;font-weight:700;cursor:pointer;">Drucken</button>'
            . '<button type="button" onclick="window.close()" style="padding:6px 14px;border-radius:6px;background:#f5faf7;color:#165423;border:1px solid #b5d2be;font-weight:700;cursor:pointer;">Schließen</button>'
            . '</div>'
            . '<div class="mnc-ct-hero" style="border-radius:8px;margin-bottom:12px;">'
            . '<div><div class="mnc-ct-hero-kicker">Turnier-Druckansicht</div><h1 class="mnc-ct-hero-title">Turniertitel: ' . $e($t['title']) . '</h1></div>'
            . '<div style="font-size:12px;">Stand: ' . date('d.m.Y H:i') . '</div></div>'
            . $bannerHtml
            . $sections
            . '</div>'
            . '<script>window.addEventListener("load",function(){setTimeout(function(){window.print();},250);});</script>'
            . '</body></html>';

        return Response::html($doc);
    }

    // =========================================================================
    // 9. TURNIER-STATISTIK (?route=tournaments&view=stats)
    // =========================================================================

    private static function renderStats(Request $request, App $app, array $cfg): Response
    {
        if (!TournamentService::hasMinRole($app, (string)($cfg['stats_min_role'] ?? 'guest'))) {
            return $app->renderError(403, 'Zugriff verweigert', 'Keine Berechtigung für die Statistik.');
        }
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        TournamentService::incrementConfigCounter($db, $app->config(), 'views_stats');
        $s = TournamentService::computeStats($db, $app->config());

        $winRows = '';
        foreach ($s['winners'] as $w) {
            $wHtml = $w['winner_entry_id'] > 0
                ? '<a href="index.php?route=tournaments&amp;view=applicant&amp;tid=' . (int)$w['winner_entry_id'] . '" style="font-weight:700;color:#14532d;text-decoration:none;">&#127942; ' . $e($w['winner_name']) . '</a>'
                : '&#127942; ' . $e($w['winner_name']);
            $extraHtml = $w['extra_player_id'] > 0
                ? '<a href="index.php?route=tournaments&amp;view=player&amp;pid=' . (int)$w['extra_player_id'] . '">' . $e($w['extra']) . '</a>'
                : $e($w['extra']);
            $winRows .= '<tr><td>' . $wHtml . '</td>'
                . '<td><a href="index.php?route=tournaments&amp;id=' . (int)$w['tournament_id'] . '" style="color:#14532d;font-weight:600;text-decoration:none;">' . $e($w['tournament_title']) . '</a></td>'
                . '<td>' . $extraHtml . '</td></tr>';
        }
        if ($winRows === '') {
            $winRows = '<tr><td colspan="3" class="mnc-muted" style="text-align:center;">Noch keine Turniersieger verzeichnet.</td></tr>';
        }

        $html = self::css()
            . '<div class="mnc-ct-shell">'
            . '<div class="mnc-ct-hero"><div><div class="mnc-ct-hero-kicker">Turniermanager</div><h1 class="mnc-ct-hero-title">&#128202; Statistik</h1></div>'
            . '<div class="mnc-ct-hero-actions"><a class="mnc-ct-hbtn" href="index.php?route=tournaments">&larr; Zurück zur Übersicht</a></div></div>'
            . '<div class="mnc-ct-body">'
            . '<div class="mnc-ct-sec-head" style="margin-top:0;">Infos zu den Turnieren</div>'
            . '<div class="mnc-ct-stats">'
            . '<div class="mnc-ct-stat"><div class="mnc-ct-stat-lbl">Turniere gesamt</div><div class="mnc-ct-stat-val">' . $s['total_tournaments'] . '</div></div>'
            . '<div class="mnc-ct-stat is-open"><div class="mnc-ct-stat-lbl">Davon offen</div><div class="mnc-ct-stat-val">' . $s['open_tournaments'] . '</div></div>'
            . '<div class="mnc-ct-stat is-gold"><div class="mnc-ct-stat-lbl">Davon abgeschlossen</div><div class="mnc-ct-stat-val">' . $s['finished_tournaments'] . '</div></div>'
            . '<div class="mnc-ct-stat"><div class="mnc-ct-stat-lbl">Screenshots</div><div class="mnc-ct-stat-val">' . $s['screenshots_total'] . '</div></div>'
            . '</div>'
            . '<div class="mnc-ct-grid3">'
            . '<div class="mnc-ct-kvitem"><span>Für Sie sichtbar</span><strong>' . $s['visible_tournaments'] . '</strong></div>'
            . '<div class="mnc-ct-kvitem"><span>Mit Vorrunde</span><strong>' . $s['with_group_stage'] . '</strong></div>'
            . '<div class="mnc-ct-kvitem"><span>Teams</span><strong>' . $s['team_tournaments'] . '</strong></div>'
            . '<div class="mnc-ct-kvitem"><span>Einzelspieler</span><strong>' . $s['solo_tournaments'] . '</strong></div>'
            . '<div class="mnc-ct-kvitem"><span>Mit Achtelfinale</span><strong>' . $s['with_r16'] . '</strong></div>'
            . '<div class="mnc-ct-kvitem"><span>Ohne Achtelfinale</span><strong>' . $s['without_r16'] . '</strong></div>'
            . '</div>'
            . '<div class="mnc-ct-sec-head">Infos von den Bewerbern</div>'
            . '<div class="mnc-ct-grid3">'
            . '<div class="mnc-ct-kvitem"><span>Spieler/Teamleader</span><strong>' . $s['entries_total'] . '</strong></div>'
            . '<div class="mnc-ct-kvitem"><span>Mitspieler (Bewerbungen)</span><strong>' . $s['players_total'] . '</strong></div>'
            . '<div class="mnc-ct-kvitem"><span>Eingetragene Mitspieler</span><strong>' . $s['inline_players_total'] . '</strong></div>'
            . '<div class="mnc-ct-kvitem"><span>Teamleader registriert</span><strong>' . $s['entries_registered'] . '</strong></div>'
            . '<div class="mnc-ct-kvitem"><span>Teamleader noch registriert</span><strong>' . $s['entries_still_reg'] . '</strong></div>'
            . '<div class="mnc-ct-kvitem"><span>Teamleader als Gäste</span><strong>' . $s['entries_guests'] . '</strong></div>'
            . '</div>'
            . '<div class="mnc-ct-sec-head">Zusatzinfo</div>'
            . '<div class="mnc-ct-grid3">'
            . '<div class="mnc-ct-kvitem"><span>Locations / Server</span><strong>' . $s['locations_count'] . '</strong></div>'
            . '<div class="mnc-ct-kvitem"><span>Maps / Arenas</span><strong>' . $s['maps_count'] . '</strong></div>'
            . '<div class="mnc-ct-kvitem"><span>Games</span><strong>' . $s['games_count'] . '</strong></div>'
            . '</div>'
            . '<div class="mnc-ct-sec-head" style="background:#fef3c7;border-color:#fcd34d;color:#92400e;">&#127942; Die letzten Gewinner</div>'
            . '<div style="overflow-x:auto;"><table class="mnc-ct-tbl"><thead><tr><th>Spielername</th><th>Turnier</th><th>Zusatzinfo</th></tr></thead><tbody>' . $winRows . '</tbody></table></div>'
            . '</div>'
            . '<div class="mnc-ct-actbar"><a class="mnc-btn mnc-btn-sm" href="index.php?route=tournaments">&larr; zurück zur Übersicht</a></div>'
            . '</div>';

        return Response::html($app->view()->render('layout', [
            'pageTitle' => 'Turnier-Statistik',
            'content'   => $html,
        ]));
    }

    // =========================================================================
    // 10. SPAMSCHUTZ-MAILFORMULAR AN BEWERBER (?route=tournaments&view=mail&tid=X)
    // =========================================================================

    private static function renderMailForm(Request $request, App $app, int $entryId, int $playerId, array $cfg): Response
    {
        $db = $app->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $en = $entryId > 0 ? $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournament_entries') . ' WHERE id = ? LIMIT 1', [$entryId]) : null;
        if ($en === null || empty($en['email_show']) || (string)$en['email'] === '') {
            return $app->renderError(403, 'Mailversand nicht möglich', 'Dieser Bewerber hat den E-Mail-Kontakt nicht freigegeben.');
        }
        $user = $app->auth()->user();
        $captchaRow = '';
        if ($user === null && !empty($cfg['use_captcha'])) {
            $ch = $app->captcha()->generateLocalChallenge();
            $captchaRow = '<tr><td>Sicherheitsabfrage *</td><td><div style="margin-bottom:6px;">' . $ch['html'] . '</div><input type="text" name="_mnc_captcha" required></td></tr>';
        }
        $html = self::css()
            . '<div class="mnc-ct-shell"><div class="mnc-ct-hero"><div><div class="mnc-ct-hero-kicker">Spamschutz-Kontakt</div><h1 class="mnc-ct-hero-title">E-Mail an ' . $e($en['participant_name']) . ' senden</h1></div></div>'
            . '<form method="post" action="index.php?route=tournaments">'
            . '<input type="hidden" name="' . Security::CSRF_FIELD . '" value="' . $e(Security::csrfToken()) . '">'
            . '<input type="hidden" name="ct_action" value="send_mail">'
            . '<input type="hidden" name="entry_id" value="' . $entryId . '">'
            . '<table class="mnc-ct-form-tbl">'
            . '<tr><td>Dein Name *</td><td><input type="text" name="sender_name" value="' . $e($user !== null ? (string)$user['username'] : '') . '" required></td></tr>'
            . '<tr><td>Deine E-Mail *</td><td><input type="email" name="sender_email" value="' . $e($user !== null ? (string)($user['email'] ?? '') : '') . '" required></td></tr>'
            . '<tr><td>Betreff *</td><td><input type="text" name="subject" required maxlength="140"></td></tr>'
            . '<tr><td>Nachricht *</td><td><textarea name="body" rows="5" required maxlength="3000"></textarea></td></tr>'
            . $captchaRow
            . '</table>'
            . '<div class="mnc-ct-actbar"><button type="submit" class="mnc-btn mnc-btn-primary">E-Mail absenden</button><a class="mnc-btn" href="index.php?route=tournaments&amp;view=applicant&amp;tid=' . $entryId . '">Zurück</a></div>'
            . '</form></div>';

        return Response::html($app->view()->render('layout', [
            'pageTitle' => 'E-Mail an ' . (string)$en['participant_name'],
            'content'   => $html,
        ]));
    }

    // =========================================================================
    // FRONTEND POST-HANDLER (Bewerben, Edit, Unlock, Self-Report, Mail)
    // =========================================================================

    private static function handlePost(Request $request, App $app, array $cfg): Response
    {
        $db = $app->db();
        $action = $request->postString('ct_action');
        $user = $app->auth()->user();

        if ($action === 'apply') {
            $tid = $request->postInt('tournament_id', 0);
            $t = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournaments') . ' WHERE id = ? LIMIT 1', [$tid]);
            if ($t === null || !empty($t['is_finished'])) {
                Session::flash('danger', 'Anmeldung für dieses Turnier ist nicht mehr möglich.');
                return Response::redirect('index.php?route=tournaments');
            }
            if (!TournamentService::hasMinRole($app, (string)($t['min_role_apply'] ?? 'guest'))) {
                Session::flash('danger', 'Du hast nicht die erforderliche Rolle für dieses Turnier.');
                return Response::redirect('index.php?route=tournaments&id=' . $tid);
            }
            if ($user === null && !empty($cfg['use_captcha'])) {
                if (!$app->captcha()->verify($request->postString('_mnc_captcha'))) {
                    Session::flash('danger', 'Die Sicherheitsabfrage wurde nicht korrekt beantwortet.');
                    return Response::redirect('index.php?route=tournaments&view=apply&id=' . $tid);
                }
            }
            $cnt = (int)($db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('plug_tournament_entries') . ' WHERE tournament_id = ? AND is_active = 1 AND is_locked = 0', [$tid]) ?? 0);
            if ($cnt >= TournamentService::maxParticipantsFor($t)) {
                Session::flash('danger', 'Dieses Turnier ist bereits voll belegt.');
                return Response::redirect('index.php?route=tournaments&id=' . $tid);
            }
            $birthday = trim($request->postString('birthday'));
            $minAge = (int)($t['min_age'] ?? 0);
            if ($minAge > 0 && TournamentService::computeAge($birthday) < $minAge) {
                Session::flash('danger', 'Mindestalter für dieses Turnier beträgt ' . $minAge . ' Jahre.');
                return Response::redirect('index.php?route=tournaments&view=apply&id=' . $tid);
            }
            $name = mb_substr(trim($request->postString('participant_name')), 0, 120);
            $nick = mb_substr(trim($request->postString('nick')), 0, 80);
            if ($name === '') {
                $name = $nick;
            }
            if ($name === '') {
                Session::flash('danger', 'Bitte einen Teilnehmer-/Teamnamen angeben.');
                return Response::redirect('index.php?route=tournaments&view=apply&id=' . $tid);
            }

            // Custom-Profilfelder einsammeln
            $cfValues = [];
            foreach (TournamentService::loadActiveFields($db) as $fld) {
                $fid = (int)$fld['id'];
                $val = trim($request->postString('cf_' . $fid));
                if (!empty($fld['is_required']) && $val === '') {
                    Session::flash('danger', 'Pflichtfeld "' . strip_tags((string)$fld['name']) . '" muss ausgefüllt werden.');
                    return Response::redirect('index.php?route=tournaments&view=apply&id=' . $tid);
                }
                if ($val !== '') {
                    $cfValues[$fid] = mb_substr($val, 0, 500);
                }
            }

            // Optional Banner-Upload
            $bannerFile = '';
            $bannerUp = $request->file('banner_file');
            if (!empty($cfg['allow_uploads']) && $bannerUp !== null && !empty($bannerUp['tmp_name'])) {
                $res = TournamentService::handleImageUpload($bannerUp, 'teams', 'team', max(50, (int)($cfg['max_pic_kb'] ?? 250)));
                if ($res['ok'] && !empty($res['filename'])) {
                    $bannerFile = (string)$res['filename'];
                }
            }

            // Team-Mitspieler
            $rawPlayers = (array)$request->post('team_players', []);
            $cleanPlayers = [];
            foreach ($rawPlayers as $rp) {
                $s = mb_substr(trim((string)$rp), 0, 60);
                if ($s !== '') {
                    $cleanPlayers[] = $s;
                }
            }

            $pwRaw = $request->postString('entry_password');
            $pwHash = $pwRaw !== '' ? Security::hashPassword($pwRaw) : '';
            $isActive = !empty($t['require_approval']) ? 0 : 1;

            $newId = $db->insert('plug_tournament_entries', [
                'tournament_id'      => $tid,
                'user_id'            => $user !== null ? (int)$user['id'] : 0,
                'participant_name'   => $name,
                'seed'               => $cnt + 1,
                'checked_in'         => 1,
                'created_at'         => time(),
                'nick'               => $nick !== '' ? $nick : $name,
                'email'              => mb_substr(trim($request->postString('email')), 0, 120),
                'email_show'         => $request->postInt('email_show', 0) === 1 ? 1 : 0,
                'birthday'           => $birthday,
                'gender'             => in_array($request->postString('gender'), ['m', 'w'], true) ? $request->postString('gender') : '',
                'country'            => mb_substr($request->postString('country', 'DEU'), 0, 10),
                'homepage'           => mb_substr(trim($request->postString('homepage')), 0, 160),
                'discord'            => mb_substr(trim($request->postString('discord')), 0, 120),
                'discord_show'       => $request->postInt('discord_show', 0) === 1 ? 1 : 0,
                'steam'              => mb_substr(trim($request->postString('steam')), 0, 80),
                'steam_show'         => $request->postInt('steam_show', 0) === 1 ? 1 : 0,
                'other_contact'      => mb_substr(trim($request->postString('other_contact')), 0, 200),
                'other_show'         => $request->postInt('other_show', 0) === 1 ? 1 : 0,
                'password_hash'      => $pwHash,
                'info_text'          => mb_substr($request->postString('info_text'), 0, 2000),
                'banner_file'        => $bannerFile,
                'team_players_json'  => (string)json_encode($cleanPlayers, JSON_UNESCAPED_UNICODE),
                'custom_fields_json' => (string)json_encode($cfValues, JSON_UNESCAPED_UNICODE),
                'is_active'          => $isActive,
                'is_locked'          => 0,
            ]);

            // Benachrichtigungen an konfigurierte Admins (E-Mail & PN)
            self::notifyAdminsOnApplication($app, $cfg, $t, $name);

            Session::flash('success', $isActive === 1
                ? 'Deine Bewerbung als "' . $name . '" wurde erfolgreich eingetragen!'
                : 'Deine Bewerbung wurde gespeichert und wartet auf Freischaltung durch einen Admin.');
            return Response::redirect('index.php?route=tournaments&view=applicant&tid=' . $newId);
        }

        if ($action === 'unlock_applicant') {
            $eid = $request->postInt('entry_id', 0);
            $en = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournament_entries') . ' WHERE id = ? LIMIT 1', [$eid]);
            if ($en === null || TournamentService::isIpLocked($db, $request->clientIp())) {
                Session::flash('danger', 'Zugriff nicht möglich.');
                return Response::redirect('index.php?route=tournaments');
            }
            $pw = $request->postString('entry_password');
            $hash = (string)($en['password_hash'] ?? '');
            $ok = $hash !== '' && (str_starts_with($hash, '$') ? password_verify($pw, $hash) : hash_equals($hash, md5($pw)));
            if ($ok) {
                $_SESSION['mnc_ct_unlocked_' . $eid] = true;
                return Response::redirect('index.php?route=tournaments&view=edit-applicant&tid=' . $eid);
            }
            TournamentService::recordFailedLogin($db, $eid, $request->clientIp(), $user !== null ? (int)$user['id'] : 0, $request->userAgent(), 'tournaments&view=edit-applicant&tid=' . $eid);
            Session::flash('danger', 'Passwort ist falsch (nach 3 Fehlversuchen erfolgt eine 24h-Sperre).');
            return Response::redirect('index.php?route=tournaments&view=edit-applicant&tid=' . $eid);
        }

        if ($action === 'save_applicant') {
            $eid = $request->postInt('entry_id', 0);
            $en = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournament_entries') . ' WHERE id = ? LIMIT 1', [$eid]);
            $isOwner = $en !== null && ($user !== null && (((int)$en['user_id'] > 0 && (int)$user['id'] === (int)$en['user_id']) || $app->permissions()->can($user, 'plugin.clan_tournaments')) || !empty($_SESSION['mnc_ct_unlocked_' . $eid]));
            if (!$isOwner) {
                Session::flash('danger', 'Keine Berechtigung.');
                return Response::redirect('index.php?route=tournaments');
            }
            $cfVals = TournamentService::decodeCustomValues((string)($en['custom_fields_json'] ?? ''));
            foreach (TournamentService::loadActiveFields($db) as $fld) {
                if (!TournamentService::hasMinRole($app, (string)($fld['edit_role'] ?? 'guest'))) {
                    continue;
                }
                $fid = (int)$fld['id'];
                $val = mb_substr(trim($request->postString('cf_' . $fid)), 0, max(1, (int)($fld['max_length'] ?? 200)));
                $cfVals[$fid] = $val;
            }
            $rawPlayers = (array)$request->post('team_players', []);
            $cleanPlayers = [];
            foreach ($rawPlayers as $rp) {
                $s = mb_substr(trim((string)$rp), 0, 60);
                if ($s !== '') {
                    $cleanPlayers[] = $s;
                }
            }
            $bannerFile = (string)($en['banner_file'] ?? '');
            if ($request->postInt('delete_banner', 0) === 1) {
                $bannerFile = '';
            }
            $bannerUp = $request->file('banner_file');
            if (!empty($cfg['allow_uploads']) && $bannerUp !== null && !empty($bannerUp['tmp_name'])) {
                $up = TournamentService::handleImageUpload($bannerUp, 'teams', 'team_' . $eid, max(10, (int)($cfg['max_pic_kb'] ?? 100)));
                if ($up['ok'] && !empty($up['filename'])) {
                    $bannerFile = (string)$up['filename'];
                }
            }
            $upd = [
                'nick'               => mb_substr(trim($request->postString('nick')), 0, 80),
                'participant_name'   => mb_substr(trim($request->postString('participant_name', (string)$en['participant_name'])), 0, 120),
                'email'              => mb_substr(trim($request->postString('email')), 0, 120),
                'email_show'         => $request->postInt('email_show', 0) === 1 ? 1 : 0,
                'birthday'           => trim($request->postString('birthday')),
                'country'            => mb_substr($request->postString('country', (string)($en['country'] ?? 'DE')), 0, 10),
                'gender'             => in_array($request->postString('gender'), ['m', 'w'], true) ? $request->postString('gender') : '',
                'homepage'           => mb_substr(trim($request->postString('homepage')), 0, 160),
                'discord'            => mb_substr(trim($request->postString('discord')), 0, 120),
                'discord_show'       => $request->postInt('discord_show', 0) === 1 ? 1 : 0,
                'steam'              => mb_substr(trim($request->postString('steam')), 0, 80),
                'steam_show'         => $request->postInt('steam_show', 0) === 1 ? 1 : 0,
                'other_contact'      => mb_substr(trim($request->postString('other_contact')), 0, 200),
                'other_show'         => $request->postInt('other_show', 0) === 1 ? 1 : 0,
                'custom_fields_json' => (string)json_encode($cfVals, JSON_UNESCAPED_UNICODE),
                'info_text'          => mb_substr($request->postString('info_text'), 0, 2000),
                'banner_file'        => $bannerFile,
                'team_players_json'  => (string)json_encode($cleanPlayers, JSON_UNESCAPED_UNICODE),
                'edited_by'          => $user !== null ? (string)$user['username'] : 'Bewerber',
                'edited_at'          => time(),
                'edit_count'         => (int)($en['edit_count'] ?? 0) + 1,
            ];
            $newPw = trim($request->postString('entry_password'));
            if ($newPw !== '') {
                $upd['password_hash'] = Security::hashPassword($newPw);
            }
            $db->update('plug_tournament_entries', $upd, ['id' => $eid]);
            Session::flash('success', 'Profil wurde aktualisiert.');
            return Response::redirect('index.php?route=tournaments&view=applicant&tid=' . $eid);
        }

        if ($action === 'self_report' && $user !== null) {
            $tid = $request->postInt('tournament_id', 0);
            $mid = $request->postInt('match_id', 0);
            $t = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournaments') . ' WHERE id = ? LIMIT 1', [$tid]);
            $m = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournament_matches') . ' WHERE id = ? AND tournament_id = ? LIMIT 1', [$mid, $tid]);
            $myEntry = $db->fetchOne('SELECT id FROM ' . $db->table('plug_tournament_entries') . ' WHERE tournament_id = ? AND user_id = ? LIMIT 1', [$tid, (int)$user['id']]);
            if ($t !== null && $m !== null && $myEntry !== null && ((int)$m['entry_a_id'] === (int)$myEntry['id'] || (int)$m['entry_b_id'] === (int)$myEntry['id'])) {
                $upd = ['reported_by_user' => 1, 'edited_by' => (string)$user['username'], 'edited_at' => time()];
                if (!empty($t['allow_self_result'])) {
                    $sa = max(0, $request->postInt('score_a', 0));
                    $sb = max(0, $request->postInt('score_b', 0));
                    $upd['score_a'] = $sa;
                    $upd['score_b'] = $sb;
                    $upd['status'] = 'done';
                    $upd['played_at'] = time();
                    if ((string)$m['stage'] !== 'group') {
                        $upd['winner_entry_id'] = $sa > $sb ? (int)$m['entry_a_id'] : ($sb > $sa ? (int)$m['entry_b_id'] : 0);
                    }
                }
                $screenUp = $request->file('screen_file');
                if (!empty($t['allow_self_screen']) && $screenUp !== null && !empty($screenUp['tmp_name'])) {
                    $res = TournamentService::handleImageUpload($screenUp, 'screens', 'screen_' . $mid, 2048);
                    if ($res['ok'] && !empty($res['filename'])) {
                        $upd['screen_file'] = (string)$res['filename'];
                        $upd['screen_width'] = (int)($res['width'] ?? 0);
                        $upd['screen_height'] = (int)($res['height'] ?? 0);
                    }
                }
                $db->update('plug_tournament_matches', $upd, ['id' => $mid]);
                if ((string)$m['stage'] !== 'group') {
                    TournamentService::syncKoProgression($db, $tid);
                }
                Session::flash('success', 'Match-Meldung wurde gespeichert.');
            }
            return Response::redirect('index.php?route=tournaments&view=plan&id=' . $tid);
        }

        if ($action === 'send_mail') {
            $eid = $request->postInt('entry_id', 0);
            $en = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournament_entries') . ' WHERE id = ? LIMIT 1', [$eid]);
            if ($en === null || empty($en['email_show']) || (string)$en['email'] === '') {
                return Response::redirect('index.php?route=tournaments');
            }
            if ($user === null && !empty($cfg['use_captcha']) && !$app->captcha()->verify($request->postString('_mnc_captcha'))) {
                Session::flash('danger', 'Sicherheitsabfrage war nicht korrekt.');
                return Response::redirect('index.php?route=tournaments&view=mail&tid=' . $eid);
            }
            $sName = trim($request->postString('sender_name'));
            $sMail = trim($request->postString('sender_email'));
            $subj  = trim($request->postString('subject'));
            $body  = trim($request->postString('body'));
            if ($subj !== '' && $body !== '') {
                $app->mailer()->send((string)$en['email'], '[Turnier] ' . $subj, "Absender: {$sName} <{$sMail}>\n\n{$body}");
                $db->update('plug_tournament_entries', ['mail_count' => (int)($en['mail_count'] ?? 0) + 1], ['id' => $eid]);
                Session::flash('success', 'Deine E-Mail wurde versendet.');
            }
            return Response::redirect('index.php?route=tournaments&view=applicant&tid=' . $eid);
        }

        return Response::redirect('index.php?route=tournaments');
    }

    private static function notifyAdminsOnApplication(App $app, array $cfg, array $t, string $applicantName): void
    {
        $subj = 'Neue Turnier-Bewerbung: ' . (string)$t['title'];
        $msg  = 'Es gibt eine neue Bewerbung von "' . $applicantName . '" für das Turnier "' . (string)$t['title'] . '".';
        $emails = preg_split('/[\r\n,;]+/', (string)($cfg['notify_emails'] ?? '')) ?: [];
        foreach ($emails as $em) {
            $em = trim($em);
            if ($em !== '' && filter_var($em, FILTER_VALIDATE_EMAIL)) {
                try {
                    $app->mailer()->send($em, $subj, $msg);
                } catch (\Throwable) {
                }
            }
        }
        $pmIds = preg_split('/[\r\n,; ]+/', (string)($cfg['notify_pm_ids'] ?? '')) ?: [];
        foreach ($pmIds as $rawId) {
            $rid = (int)$rawId;
            if ($rid > 0) {
                try {
                    $app->pm()->send($rid, $rid, $subj, $msg);
                } catch (\Throwable) {
                }
            }
        }
    }

    // =========================================================================
    // 11. RECHTE SEITENBOXEN („Turnier neu“, „Turnier alt“, „Turniere“)
    // =========================================================================

    public static function renderWidget(App $app, string $mode = 'new'): string
    {
        $db = $app->db();
        TournamentService::ensureSchema($db);
        $cfg = TournamentService::getConfig($app->config());
        if (empty($cfg['enabled'])) {
            return '';
        }
        $e = static fn(mixed $v): string => Security::escape($v);
        $tTbl = $db->table('plug_tournaments');
        $eTbl = $db->table('plug_tournament_entries');

        $isOld = ($mode === 'old');
        $scrollOn  = $isOld ? !empty($cfg['scroll_old_enabled']) : !empty($cfg['scroll_new_enabled']);
        $oldest    = $isOld ? !empty($cfg['scroll_old_oldest']) : !empty($cfg['scroll_new_oldest']);
        $dirUp     = $isOld ? !empty($cfg['scroll_old_up']) : !empty($cfg['scroll_new_up']);
        $heightPx  = max(100, min(600, (int)($isOld ? ($cfg['scroll_old_height'] ?? 200) : ($cfg['scroll_new_height'] ?? 200))));
        $speed     = max(1, min(20, (int)($isOld ? ($cfg['scroll_old_speed'] ?? 1) : ($cfg['scroll_new_speed'] ?? 1))));
        $orderDir  = $oldest ? 'ASC' : 'DESC';

        $where = match ($mode) {
            'new' => "is_active = 1 AND is_finished = 0 AND status != 'finished'",
            'old' => "is_active = 1 AND (is_finished = 1 OR status = 'finished')",
            default => 'is_active = 1',
        };
        $rows = $db->fetchAll("SELECT * FROM {$tTbl} WHERE {$where} ORDER BY id {$orderDir} LIMIT 8");
        if ($rows === []) {
            return '<p class="mnc-muted" style="margin:0;font-size:12px;text-align:center;">Derzeit kein Turnier vorhanden.</p>'
                . '<div style="margin-top:6px;text-align:center;font-size:12px;"><a href="index.php?route=tournaments">Alle Turniere &raquo;</a></div>';
        }

        $now = time();
        $cards = '';
        foreach ($rows as $t) {
            $tid = (int)$t['id'];
            $cnt = (int)($db->fetchValue("SELECT COUNT(*) FROM {$eTbl} WHERE tournament_id = ? AND is_active = 1 AND is_locked = 0", [$tid]) ?? 0);
            $maxP = TournamentService::maxParticipantsFor($t);
            $bImg = TournamentService::imageUrl('banners', (string)($t['banner_file'] ?? ''), (string)$t['title']);
            $regStart = (int)($t['reg_start'] ?? 0);
            $regEnd   = (int)($t['reg_end'] ?? 0);
            $isClosed = !empty($t['is_finished']) || ($regEnd > 0 && $now > $regEnd) || ($maxP > 0 && $cnt >= $maxP);
            $stateCls = $isClosed ? 'is-closed' : 'is-open';
            $dateLine = '';
            if ($regStart > 0 && $regEnd > 0) {
                $dateLine = '<div class="mnc-tnb-reg ' . $stateCls . '">'
                    . '<div class="mnc-tnb-reg-lbl">ANMELDUNG</div>'
                    . date('d.m.Y - H:i', $regStart) . '<br>bis ' . date('d.m.Y - H:i', $regEnd)
                    . '</div>';
            } elseif ((string)($t['winner_name'] ?? '') !== '') {
                $dateLine = '<div class="mnc-tnb-reg is-gold">&#127942; ' . $e($t['winner_name']) . '</div>';
            }

            $cards .= '<div class="mnc-tnb-card">'
                . '<a href="index.php?route=tournaments&amp;id=' . $tid . '" title="Turnier anschauen" class="mnc-tnb-bwrap">'
                . '<img src="' . $e($bImg) . '" alt="' . $e($t['title']) . '">'
                . '</a>'
                . '<div class="mnc-tnb-title"><a href="index.php?route=tournaments&amp;id=' . $tid . '">' . $e($t['title']) . '</a></div>'
                . $dateLine
                . '<div class="mnc-tnb-cnt-wrap"><span class="mnc-tnb-cnt ' . $stateCls . '">' . $cnt . ' / ' . $maxP . '</span></div>'
                . '</div>';
        }

        $doScroll = $scrollOn && count($rows) >= 1;
        $uid = 'mnc_tnb_' . $mode;
        $anim = $dirUp ? 'mncTnbUp' : 'mncTnbDown';
        $dur = max(6, (int)round((14 * max(1, count($rows))) / max(1, $speed)));
        $css = '<style>'
            . '.mnc-tnb-card{padding:6px 6px 8px;margin-bottom:8px;border:1px solid var(--mnc-tint-border,#d5e6da);border-top:2px solid var(--mnc-tint-accent,var(--mnc-primary,#2e7d47));border-radius:8px;background:var(--mnc-surface,#fff);text-align:center;box-shadow:0 1px 3px rgba(15,23,42,.04);}'
            . '.mnc-tnb-card:hover{border-color:var(--mnc-tint-accent,var(--mnc-primary,#22c55e));}'
            . '.mnc-tnb-bwrap{display:block;text-align:center;margin-bottom:5px;}'
            . '.mnc-tnb-bwrap img{max-width:100%;max-height:44px;width:auto;height:auto;border-radius:4px;display:block;margin:0 auto;}'
            . '.mnc-tnb-title{font-weight:700;font-size:11.5px;line-height:1.25;margin-bottom:5px;}'
            . '.mnc-tnb-title a{color:var(--mnc-text,#1e293b);text-decoration:none;}'
            . '.mnc-tnb-title a:hover{color:var(--mnc-tint-ink,var(--mnc-primary,#15803d));text-decoration:underline;}'
            . '.mnc-tnb-reg{border-radius:6px;padding:5px 4px;margin:4px 0 6px;font-size:10px;line-height:1.35;text-align:center;}'
            . '.mnc-tnb-reg-lbl{font-weight:800;letter-spacing:.04em;margin-bottom:2px;font-size:10px;}'
            . '.mnc-tnb-reg.is-closed{background:#fdecec;border:1px solid #f5bcbc;color:#b91c1c;}'
            . '.mnc-tnb-reg.is-open{background:#dcfce7;border:1px solid #86efac;color:#15803d;}'
            . '.mnc-tnb-reg.is-gold{background:#fef9c3;border:1px solid #facc15;color:#854d0e;font-weight:700;}'
            . '.mnc-tnb-cnt-wrap{text-align:center;margin-top:4px;}'
            . '.mnc-tnb-cnt{display:inline-block;padding:2px 10px;border-radius:999px;font-size:10.5px;font-weight:700;}'
            . '.mnc-tnb-cnt.is-closed{background:#fff5f5;border:1px solid #f5bcbc;color:#b91c1c;}'
            . '.mnc-tnb-cnt.is-open{background:#f0fdf4;border:1px solid #86efac;color:#15803d;}'
            . 'html[data-mode="dark"] .mnc-tnb-card{background:#18241d;border-color:#2b4634;}'
            . 'html[data-mode="dark"] .mnc-tnb-title a{color:#e2e8f0;}'
            . 'html[data-mode="dark"] .mnc-tnb-reg.is-closed,html[data-mode="dark"] .mnc-tnb-cnt.is-closed{background:rgba(185,28,28,.22);border-color:#991b1b;color:#fecaca;}'
            . 'html[data-mode="dark"] .mnc-tnb-reg.is-open,html[data-mode="dark"] .mnc-tnb-cnt.is-open{background:rgba(22,163,74,.2);border-color:#15803d;color:#bbf7d0;}'
            . '.mnc-tnb-seg{display:flow-root;}'
            . '#' . $uid . '{' . ($doScroll ? 'height:' . $heightPx . 'px;overflow:hidden;position:relative;' : '') . '}'
            . '#' . $uid . ' .mnc-tnb-inner{' . ($doScroll ? 'will-change:transform;animation:' . $anim . ' ' . $dur . 's linear infinite;' : '') . '}'
            . '#' . $uid . ':hover .mnc-tnb-inner{animation-play-state:paused;}'
            . '@keyframes mncTnbUp{0%{transform:translateY(0%);}100%{transform:translateY(-50%);}}'
            . '@keyframes mncTnbDown{0%{transform:translateY(-50%);}100%{transform:translateY(0%);}}'
            . '</style>';

        $half = count($rows) === 1 ? ($cards . $cards) : $cards;
        $inner = $doScroll ? ('<div class="mnc-tnb-seg">' . $half . '</div><div class="mnc-tnb-seg">' . $half . '</div>') : $cards;
        return $css . '<div id="' . $uid . '"><div class="mnc-tnb-inner">' . $inner . '</div></div>';
    }

    // =========================================================================
    // 12. PROFIL-TAB „Turniere“ (0 Core-Patches via layout.after_footer)
    // =========================================================================

    public static function renderProfileTabHtml(Database $db, int $userId, string $username): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $list = TournamentService::userTournaments($db, $userId);
        if ($list === []) {
            return '<p class="mnc-muted" style="margin:0;">' . $e($username) . ' hat bisher an keinem Turnier teilgenommen.</p>';
        }
        $rows = '';
        foreach ($list as $it) {
            $gImg = TournamentService::imageUrl('games', (string)$it['game_img'], (string)$it['game_name']);
            $rows .= '<tr>'
                . '<td style="width:36px;text-align:center;"><img src="' . $e($gImg) . '" alt="' . $e($it['game_name']) . '" style="width:18px;height:18px;object-fit:contain;vertical-align:middle;"></td>'
                . '<td><a href="index.php?route=tournaments&amp;id=' . (int)$it['tournament_id'] . '" style="font-weight:700;color:#14532d;text-decoration:none;">' . $e($it['title']) . '</a></td>'
                . '<td style="white-space:nowrap;font-size:12px;">' . ((int)$it['applied_at'] > 0 ? date('d.m.Y - H:i', (int)$it['applied_at']) : '–') . '</td>'
                . '<td style="text-align:center;font-weight:700;">' . (int)$it['progress_pct'] . '%</td>'
                . '<td><span class="mnc-ct-pill ' . $e($it['badge']) . '">' . $e($it['achievement']) . '</span></td>'
                . '</tr>';
        }
        return self::css() . '<div style="overflow-x:auto;"><table class="mnc-ct-tbl">'
            . '<thead><tr><th style="text-align:center;">Game</th><th>Turniertitel</th><th>Beworben am</th><th style="text-align:center;">Status</th><th>Info</th></tr></thead>'
            . '<tbody>' . $rows . '</tbody></table></div>';
    }
}
