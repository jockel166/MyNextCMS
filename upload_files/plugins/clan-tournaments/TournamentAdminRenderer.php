<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\ClanTournaments;

use MyNextCMS\Core\AdminApp;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Request;
use MyNextCMS\Core\Response;
use MyNextCMS\Core\Security;
use MyNextCMS\Core\Session;
use MyNextCMS\Services\Bbcode;
use MyNextCMS\Services\Flags;
use MyNextCMS\Services\Icons;

/**
 * 1:1 Smaragd-Panel-ACP für AddOn #16 „Turniermanager 2.0“
 * (alle 8 Original-Bereiche: Turniere verwalten [inkl. Vorrunde, KO-Runde, Auslosung, Swap-Löschen],
 * Teams & Spieler, Spiele/Maps/Server, Konfiguration, Profilfelder, Fehlversuche, Statistik & Anleitung).
 */
final class TournamentAdminRenderer
{
    private static function acpImg(string $url): string
    {
        if ($url !== '' && !str_starts_with($url, 'data:') && !str_starts_with($url, '/') && !str_starts_with($url, 'http')) {
            return '../' . ltrim($url, '/');
        }
        return $url;
    }

    private static function css(): string
    {
        return '<style>
.mnc-ta-tabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px;align-items:center;}
.mnc-ta-panel{background:var(--mnc-surface,#fff);border:1px solid var(--mnc-acp-border,#cbd5e1);border-top:3px solid var(--mnc-acp-head-line,#34b352);border-radius:9px;overflow:hidden;margin-bottom:14px;box-shadow:0 1px 3px rgba(15,23,42,.06);}
.mnc-ta-head{background:linear-gradient(180deg,var(--mnc-acp-head-top,#1e6b3a) 0%,var(--mnc-acp-head-mid,#134a1d) 55%,var(--mnc-acp-head-bot,#154f2a) 100%);color:#fff;padding:10px 14px;font-weight:700;font-size:13.5px;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;}
.mnc-ta-head.is-center{justify-content:center;text-align:center;}
.mnc-ta-tbl{width:100%;border-collapse:collapse;font-size:12.5px;}
.mnc-ta-tbl thead th{background:var(--mnc-acp-th-top,#eaf4ed);color:var(--mnc-acp-th-text,#14532d);font-weight:700;padding:8px 10px;text-align:left;border-bottom:1px solid var(--mnc-acp-border,#cfe3d5);white-space:nowrap;}
.mnc-ta-tbl.is-centered thead th,.mnc-ta-tbl.is-centered tbody td{text-align:center;}
.mnc-ta-tbl tbody td{padding:8px 10px;border-bottom:1px solid #edf2f7;vertical-align:middle;color:var(--mnc-text,#1e293b);}
.mnc-ta-tbl tbody tr:nth-child(even) td{background:var(--mnc-acp-zebra,rgba(241,245,249,.55));}
.mnc-ta-tbl tbody tr:hover td{background:var(--mnc-acp-hover,#f0fdf4);}
.mnc-ta-tbl tbody tr:last-child td{border-bottom:none;}
.mnc-ta-link-clean{color:var(--mnc-text,#1e293b)!important;text-decoration:none!important;font-weight:500;}
.mnc-ta-link-clean:hover{color:var(--mnc-acp-link,#15803d)!important;text-decoration:underline!important;}
.mnc-ta-ico-btn{display:inline-flex;align-items:center;justify-content:center;padding:2px 3px;border-radius:4px;text-decoration:none!important;vertical-align:middle;}
.mnc-ta-ico-btn:hover{background:var(--mnc-acp-accent-soft,#dcfce7);}
.mnc-ta-newbar{display:block;text-align:center;padding:9px 14px;background:var(--mnc-acp-th-top,#eaf4ed);border-top:1px solid var(--mnc-acp-border,#cfe3d5);color:var(--mnc-acp-th-text,#14532d)!important;font-weight:700;font-size:12.5px;text-decoration:none!important;}
.mnc-ta-newbar:hover{background:var(--mnc-acp-hover,#dcfce7);}
.mnc-ta-tbl.is-darkhead thead th{background:linear-gradient(180deg,var(--mnc-acp-head-top,#1e6b3a) 0%,var(--mnc-acp-head-mid,#134a1d) 55%,var(--mnc-acp-head-bot,#154f2a) 100%);color:#fff;border-bottom:1px solid var(--mnc-acp-head-border,#14532d);padding:9px 10px;}
.mnc-ta-ico-delbtn{display:inline-flex;align-items:center;justify-content:center;padding:2px 3px;border:none;background:transparent;border-radius:4px;cursor:pointer;vertical-align:middle;}
.mnc-ta-ico-delbtn:hover{background:#fee2e2;}
.mnc-ta-foot{padding:9px 14px;background:var(--mnc-acp-th-top,#eaf4ed);border-top:1px solid var(--mnc-acp-border,#cfe3d5);display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;}
.mnc-ta-pill{display:inline-flex;align-items:center;gap:4px;padding:3px 11px;border-radius:999px;background:var(--mnc-acp-accent-soft,#f0fdf4);border:1px solid var(--mnc-acp-border,#bbf7d0);color:var(--mnc-acp-th-text,#166534)!important;text-decoration:none!important;font-size:12px;font-weight:700;cursor:pointer;}
.mnc-ta-pill:hover{background:var(--mnc-acp-hover,#dcfce7);}
.mnc-ta-pill-add{display:inline-flex;align-items:center;gap:5px;padding:6px 14px;border-radius:999px;background:linear-gradient(180deg,var(--mnc-acp-btn-top,#247b44) 0%,var(--mnc-acp-btn-bot,#17592f) 100%);color:#fff!important;text-decoration:none!important;font-size:12.5px;font-weight:700;border:1px solid var(--mnc-acp-btn-line,#14532d);cursor:pointer;}
.mnc-ta-pill-del{display:inline-flex;align-items:center;padding:3px 10px;border-radius:999px;background:#fef2f2;border:1px solid #fecaca;color:#b91c1c!important;font-size:12px;font-weight:700;cursor:pointer;text-decoration:none!important;}
.mnc-ta-form{width:100%;border-collapse:collapse;font-size:13px;}
.mnc-ta-form td{padding:9px 14px;border-bottom:1px solid var(--mnc-acp-border,#e5ede8);vertical-align:top;}
.mnc-ta-form td:first-child{width:34%;background:var(--mnc-acp-surface-soft,#f7fbf8);font-weight:700;color:var(--mnc-acp-th-text,#14532d);}
.mnc-ta-form input[type=text],.mnc-ta-form input[type=email],.mnc-ta-form input[type=number],.mnc-ta-form input[type=url],.mnc-ta-form input[type=date],.mnc-ta-form input[type=datetime-local],.mnc-ta-form select,.mnc-ta-form textarea{width:100%;box-sizing:border-box;padding:7px 9px;border:1px solid #cbd5e1;border-radius:6px;font-size:13px;background:#fff;color:#0f172a;font-family:inherit;}
.mnc-ta-desc{display:block;font-size:11.5px;color:#64748b;font-weight:400;margin-top:2px;}
.mnc-ta-sec td{background:var(--mnc-acp-th-top,#e6f2ea)!important;color:var(--mnc-acp-th-text,#14532d)!important;font-weight:800;font-size:13px;padding:8px 14px!important;}
.mnc-ta-submit{background:linear-gradient(180deg,var(--mnc-acp-head-top,#1e6b3a) 0%,var(--mnc-acp-head-mid,#134a1d) 55%,var(--mnc-acp-head-bot,#154f2a) 100%);padding:10px 14px;display:flex;justify-content:center;align-items:center;gap:10px;flex-wrap:wrap;}
.mnc-ta-btn-green{padding:6px 18px;border-radius:999px;background:linear-gradient(180deg,var(--mnc-acp-btn-top,#2fa357) 0%,var(--mnc-acp-btn-bot,#1f7d41) 100%);color:#fff!important;border:1px solid var(--mnc-acp-btn-line,rgba(134,239,172,.4));font-size:12.5px;font-weight:700;cursor:pointer;text-decoration:none!important;display:inline-flex;align-items:center;}
.mnc-ta-pager{font-size:12.5px;display:flex;gap:6px;flex-wrap:wrap;align-items:center;}
.mnc-ta-pager a{color:var(--mnc-acp-link,#15803d);font-weight:700;text-decoration:none;padding:1px 5px;border-radius:4px;}
.mnc-ta-pager a:hover{background:var(--mnc-acp-accent-soft,#dcfce7);}
.mnc-ta-mapgrid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;padding:14px;}
@media(max-width:1280px){.mnc-ta-mapgrid{grid-template-columns:repeat(2,minmax(0,1fr));}}
@media(max-width:700px){.mnc-ta-mapgrid{grid-template-columns:1fr;}}
.mnc-ta-mapcard{background:#fff;border:1px solid var(--mnc-acp-border,#d1e3d6);border-top:2px solid var(--mnc-acp-accent,#2e7d47);border-radius:8px;overflow:hidden;display:flex;flex-direction:column;}
.mnc-ta-grpbox{border:1px solid var(--mnc-acp-border,#cce3d3);border-radius:8px;overflow:hidden;background:#fff;margin-bottom:10px;}
.mnc-ta-grpbox-h{background:linear-gradient(180deg,var(--mnc-acp-head-top,#18552d) 0%,var(--mnc-acp-head-bot,#144926) 100%);color:#fff;font-weight:700;font-size:12.5px;padding:6px 12px;display:flex;justify-content:space-between;align-items:center;}
.mnc-ta-grid2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;}
@media(max-width:900px){.mnc-ta-grid2{grid-template-columns:1fr;}}
.mnc-ta-grid3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;padding:12px;}
@media(max-width:800px){.mnc-ta-grid3{grid-template-columns:1fr;}}
.mnc-ta-kvbox{display:flex;justify-content:space-between;align-items:center;padding:8px 12px;background:var(--mnc-acp-surface-soft,#f8fcf9);border:1px solid var(--mnc-acp-border,#dcece1);border-radius:7px;font-size:12.5px;}
.mnc-ta-sumtbl{width:100%;border-collapse:collapse;font-size:12.5px;}
.mnc-ta-sumtbl td{padding:9px 14px;border-bottom:1px solid #edf2f7;vertical-align:top;}
.mnc-ta-sumtbl tr:last-child td{border-bottom:none;}
.mnc-ta-sumtbl td:first-child{width:38%;font-weight:700;color:#1e293b;background:var(--mnc-acp-surface-soft,#fafdfb);}
.mnc-ta-sumtbl td:last-child{font-weight:700;color:#0f172a;background:#fff;}
.mnc-ta-wbtn{display:inline-flex;align-items:center;gap:5px;padding:5px 13px;border-radius:6px;background:#fff;border:1px solid rgba(255,255,255,.85);color:var(--mnc-acp-th-text,#14532d)!important;text-decoration:none!important;font-size:12px;font-weight:700;box-shadow:0 1px 3px rgba(0,0,0,.14);}
.mnc-ta-wbtn:hover{background:var(--mnc-acp-surface-soft,#f0fdf4);}
.mnc-ta-tog{display:inline-flex;align-items:center;gap:7px;cursor:pointer;user-select:none;color:#fff;}
.mnc-ta-tog-box{display:inline-flex;align-items:center;justify-content:center;width:15px;height:15px;border-radius:3px;background:rgba(255,255,255,.18);border:1px solid rgba(255,255,255,.55);font-size:11px;font-weight:800;line-height:1;}
.mnc-ta-secbody{padding:12px;background:var(--mnc-acp-surface-soft,#f5faf7);}
.mnc-ta-legend{display:flex;justify-content:center;align-items:center;gap:10px;flex-wrap:wrap;margin:0 0 12px;padding:8px 12px;background:#fff;border:1px solid var(--mnc-acp-border,#d5e6da);border-radius:8px;}
.mnc-ta-leg{display:inline-flex;align-items:center;gap:5px;padding:3px 11px;border-radius:999px;font-size:11px;font-weight:700;border:1px solid var(--mnc-acp-border,#d5e6da);background:#f8fafc;color:#475569;}
.mnc-ta-leg.is-win{background:#eefaf1;border-color:#bbf7d0;color:#15803d;}
.mnc-ta-leg.is-loss{background:#fdecec;border-color:#f5bcbc;color:#b91c1c;}
.mnc-ta-grpgrid4{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;}
@media(max-width:1180px){.mnc-ta-grpgrid4{grid-template-columns:repeat(2,minmax(0,1fr));}}
@media(max-width:640px){.mnc-ta-grpgrid4{grid-template-columns:1fr;}}
.mnc-ta-gcard{border:1px solid var(--mnc-acp-border,#cce3d3);border-top:2.5px solid var(--mnc-acp-accent,#2b8a3e);border-radius:8px;overflow:hidden;background:#fff;box-shadow:0 1px 3px rgba(15,23,42,.04);}
.mnc-ta-gcard-h{background:var(--mnc-acp-th-top,#e5f2e9);color:var(--mnc-acp-th-text,#14532d);font-weight:700;font-size:11px;text-transform:uppercase;letter-spacing:.04em;padding:6px 10px;border-bottom:1px solid var(--mnc-acp-border,#cde2d3);}
.mnc-ta-gtbl{width:100%;border-collapse:collapse;font-size:11.5px;}
.mnc-ta-gtbl thead th{background:var(--mnc-acp-surface-soft,#f7fbf8);color:#64748b;font-weight:700;font-size:9.5px;text-transform:uppercase;padding:5px 5px;text-align:left;border-bottom:1px solid var(--mnc-acp-border,#e2ece5);}
.mnc-ta-gtbl tbody td{padding:5px 5px;border-bottom:1px solid #edf2f7;vertical-align:middle;}
.mnc-ta-gtbl tbody tr:last-child td{border-bottom:none;}
.mnc-ta-gtbl tbody tr.is-adv td{background:var(--mnc-acp-accent-soft,#d8f3e0);color:var(--mnc-acp-th-text,#14532d);}
.mnc-ta-gtbl tbody tr.is-out td{background:#fff;color:#1e293b;}
.mnc-ta-pbadge{display:inline-flex;align-items:center;justify-content:center;width:19px;height:19px;border-radius:5px;font-size:10.5px;font-weight:800;}
.mnc-ta-pbadge.is-adv{background:var(--mnc-acp-accent,#15803d);color:#fff;}
.mnc-ta-pbadge.is-out{background:#f1f5f9;border:1px solid #e2e8f0;color:#475569;}
.mnc-ta-ptpill{display:inline-flex;align-items:center;justify-content:center;min-width:21px;height:19px;padding:0 4px;border-radius:5px;font-size:10.5px;font-weight:800;}
.mnc-ta-ptpill.is-adv{background:var(--mnc-acp-accent-soft,#bbf7d0);border:1px solid var(--mnc-acp-accent,#4ade80);color:var(--mnc-acp-th-text,#14532d);}
.mnc-ta-ptpill.is-out{background:#f8fafc;border:1px solid #e2e8f0;color:#334155;}
.mnc-ta-br-wrap{overflow-x:auto;padding:4px 2px;}
.mnc-ta-br-rounds{display:grid;grid-auto-flow:column;grid-auto-columns:minmax(195px,1fr);gap:24px;align-items:stretch;}
.mnc-ta-br-col{display:flex;flex-direction:column;gap:8px;min-width:0;}
.mnc-ta-br-rhead{background:var(--mnc-acp-th-top,#e3f1e7);border:1px solid var(--mnc-acp-border,#c6decb);color:var(--mnc-acp-th-text,#14532d);text-align:center;font-size:10.5px;font-weight:800;text-transform:uppercase;letter-spacing:.05em;padding:6px 8px;border-radius:6px;}
.mnc-ta-br-rhead.is-final{background:linear-gradient(180deg,#fef2bf 0%,#fde088 100%);border-color:#f3cb63;color:#78350f;}
.mnc-ta-br-matches{flex:1;display:flex;flex-direction:column;justify-content:space-around;gap:0;}
.mnc-ta-br-slot{position:relative;display:flex;flex-direction:column;justify-content:center;flex:1;padding:5px 0;}
.mnc-ta-br-col:not(:last-child) .mnc-ta-br-slot::after{content:"";position:absolute;right:-12px;top:50%;width:12px;border-top:1.5px solid var(--mnc-acp-border,#94b89f);}
.mnc-ta-br-col:not(:first-child) .mnc-ta-br-slot::before{content:"";position:absolute;left:-12px;top:50%;width:12px;border-top:1.5px solid var(--mnc-acp-border,#94b89f);}
.mnc-ta-br-col:not(:last-child) .mnc-ta-br-slot:nth-child(odd)::after{height:50%;border-right:1.5px solid var(--mnc-acp-border,#94b89f);border-top-right-radius:4px;}
.mnc-ta-br-col:not(:last-child) .mnc-ta-br-slot:nth-child(even)::after{top:0;height:50%;border-top:none;border-bottom:1.5px solid var(--mnc-acp-border,#94b89f);border-right:1.5px solid var(--mnc-acp-border,#94b89f);border-bottom-right-radius:4px;}
.mnc-ta-br-match{background:#fff;border:1px solid var(--mnc-acp-border,#c6decb);border-left:3px solid var(--mnc-acp-accent,#2b8a3e);border-radius:7px;overflow:hidden;box-shadow:0 2px 5px rgba(15,23,42,.05);}
.mnc-ta-br-match.is-tbd{border-left-color:var(--mnc-acp-border,#94b89f);}
.mnc-ta-br-match.is-final{border:1.5px solid #eab308;border-left:3.5px solid #d97706;box-shadow:0 2px 10px rgba(234,179,8,.18);}
.mnc-ta-br-match.is-third{border-color:#f4bd82;border-left:3.5px solid #c2410c;}
.mnc-ta-br-team{display:flex;align-items:center;justify-content:space-between;gap:6px;padding:6px 8px;font-size:11.5px;border-bottom:1px solid #edf2f7;}
.mnc-ta-br-team:last-child{border-bottom:none;}
.mnc-ta-br-team.is-win{background:var(--mnc-acp-accent-soft,#eefaf1);font-weight:700;color:var(--mnc-acp-th-text,#14532d);}
.mnc-ta-br-tleft{display:flex;align-items:center;gap:5px;min-width:0;overflow:hidden;}
.mnc-ta-br-tleft a{color:#1e293b;font-weight:700;text-decoration:none;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.mnc-ta-br-tleft .mnc-ta-tbd{color:#94a3b8;font-style:italic;font-weight:500;}
.mnc-ta-br-score{font-weight:700;min-width:22px;text-align:center;padding:2px 6px;border-radius:5px;background:var(--mnc-acp-surface-soft,#eef7f1);border:1px solid var(--mnc-acp-border,#cce3d3);color:var(--mnc-acp-th-text,#14532d);font-size:11px;}
.mnc-ta-br-team.is-win .mnc-ta-br-score{background:var(--mnc-acp-accent,#166534);border-color:var(--mnc-acp-accent,#166534);color:#fff;}
.mnc-ta-br-third{position:absolute;left:0;right:0;top:calc(50% + 56px);}
@media(max-width:900px){.mnc-ta-br-third{position:static;margin-top:10px;}}
.mnc-ta-sched-wrap{margin-top:12px;border:1px solid var(--mnc-acp-border,#cde2d3);border-top:2.5px solid var(--mnc-acp-accent,#2b8a3e);border-radius:8px;overflow:hidden;background:#fff;overflow-x:auto;}
.mnc-ta-sched{width:100%;border-collapse:collapse;font-size:11.5px;}
.mnc-ta-sched thead th{background:var(--mnc-acp-th-top,#eef7f1);color:var(--mnc-acp-th-text,#14532d);font-weight:700;font-size:10px;text-transform:uppercase;letter-spacing:.03em;padding:7px 8px;border-bottom:1px solid var(--mnc-acp-border,#cde2d3);text-align:center;white-space:nowrap;}
.mnc-ta-sched tbody td{padding:6px 8px;border-bottom:1px solid #edf2f7;vertical-align:middle;text-align:center;color:#1e293b;}
.mnc-ta-sched tbody tr:last-child td{border-bottom:none;}
.mnc-ta-sched tbody tr:hover td{background:var(--mnc-acp-hover,#f8fcf9);}
.mnc-ta-sched-sub td{background:var(--mnc-acp-th-top,#dff0e4)!important;color:var(--mnc-acp-th-text,#14532d)!important;font-weight:800;font-size:10.5px;text-transform:uppercase;letter-spacing:.04em;text-align:center;padding:5px 10px!important;border-top:1px solid var(--mnc-acp-border,#cde2d3);border-bottom:1px solid var(--mnc-acp-border,#cde2d3);}
.mnc-ta-sched-sub.is-third td{background:linear-gradient(180deg,#fdebd4 0%,#fbd8b2 100%)!important;color:#9a3412!important;border-color:#f4bd82;}
.mnc-ta-sched-sub.is-final td{background:linear-gradient(180deg,#fef2bf 0%,#fde088 100%)!important;color:#78350f!important;border-color:#f3cb63;}
.mnc-ta-modal-bg{position:fixed;inset:0;background:rgba(15,23,42,.72);z-index:9999;display:none;align-items:center;justify-content:center;padding:18px;}
.mnc-ta-modal-bg.is-open{display:flex;}
.mnc-ta-modal{background:#fff;border-radius:10px;border:1px solid var(--mnc-acp-border,#cde2d3);max-width:440px;width:100%;overflow:hidden;box-shadow:0 16px 40px rgba(0,0,0,.35);}
.mnc-ta-lb-img{max-width:92vw;max-height:88vh;border-radius:8px;box-shadow:0 12px 40px rgba(0,0,0,.6);}
.mnc-ta-ptsbox{background:var(--mnc-acp-surface-soft,#f7fbf8);border:1px solid var(--mnc-acp-border,#d5e6da);border-radius:8px;padding:10px 12px;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;text-align:center;}
.mnc-ta-ptsbox label{display:block;font-size:11.5px;font-weight:700;color:var(--mnc-acp-th-text,#14532d);margin-bottom:5px;}
.mnc-ta-ptsbox input{width:96px;max-width:100%;text-align:center;padding:5px 8px;border:1px solid #cbd5e1;border-radius:6px;font-size:12.5px;font-weight:700;background:#fff;color:#0f172a;}
.mnc-ta-ge-wrap{background:var(--mnc-acp-surface-soft,#f4faf6);border:1px solid var(--mnc-acp-border,#d5e6da);border-radius:8px;padding:10px;}
.mnc-ta-ge-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;}
@media(max-width:1240px){.mnc-ta-ge-grid{grid-template-columns:repeat(2,minmax(0,1fr));}}
@media(max-width:640px){.mnc-ta-ge-grid{grid-template-columns:1fr;}}
.mnc-ta-ge-card{background:#fff;border:1px solid var(--mnc-acp-border,#cce3d3);border-top:2.5px solid var(--mnc-acp-accent,#2b8a3e);border-radius:8px;overflow:hidden;box-shadow:0 1px 3px rgba(15,23,42,.04);}
.mnc-ta-ge-head{display:flex;align-items:center;justify-content:center;gap:6px;padding:6px 8px;background:var(--mnc-acp-th-top,#e5f2e9);border-bottom:1px solid var(--mnc-acp-border,#cde2d3);font-size:12px;font-weight:700;color:var(--mnc-acp-th-text,#14532d);cursor:pointer;margin:0;}
.mnc-ta-ge-body{padding:8px;display:flex;flex-direction:column;gap:6px;}
.mnc-ta-ge-row{display:flex;align-items:center;gap:6px;}
.mnc-ta-ge-subbar{margin:12px 12px 0;padding:8px 12px;background:var(--mnc-acp-th-top,#dcefe2);border:1px solid var(--mnc-acp-border,#c5e0cd);border-bottom:2px solid var(--mnc-acp-accent,#2b8a3e);border-radius:8px 8px 0 0;color:var(--mnc-acp-th-text,#14532d);font-size:11.5px;font-weight:800;text-transform:uppercase;letter-spacing:.04em;text-align:center;}
.mnc-ta-ge-tblwrap{margin:0 12px 4px;border:1px solid var(--mnc-acp-border,#d5e6da);border-top:none;border-radius:0 0 8px 8px;background:#fff;overflow-x:auto;}
.mnc-ta-ge-tbl{width:100%;border-collapse:collapse;font-size:12px;}
.mnc-ta-ge-tbl thead th{background:var(--mnc-acp-surface-soft,#f8fcf9);color:#334155;font-size:10.5px;font-weight:800;text-transform:uppercase;letter-spacing:.03em;padding:8px 6px;border-bottom:1px solid var(--mnc-acp-border,#e2ece5);text-align:center;white-space:nowrap;}
.mnc-ta-ge-tbl tbody td{padding:6px 6px;border-bottom:1px solid #edf2f7;text-align:center;vertical-align:middle;}
.mnc-ta-ge-tbl tbody tr:nth-child(even) td{background:var(--mnc-acp-zebra,#fafdfb);}
.mnc-ta-ge-tbl tbody tr:last-child td{border-bottom:none;}
.mnc-ta-ge-dt{width:158px;padding:4px 7px;border:1px solid #cbd5e1;border-radius:6px;font-size:11.5px;background:#fff;color:#0f172a;font-family:inherit;}
.mnc-ta-sel{height:28px;padding:2px 8px;border:1px solid #cbd5e1;border-radius:6px;font-size:11.5px;font-weight:700;background:#fff;color:#0f172a;font-family:inherit;max-width:100%;}
.mnc-ta-ge-row .mnc-ta-sel{flex:1;min-width:0;width:100%;}
.mnc-ta-ge-tbl .mnc-ta-sel{width:128px;}
.mnc-ta-ge-tbl .mnc-ta-sel.is-plain{width:118px;font-weight:600;color:#1e293b;}
.mnc-ta-ge-score{width:56px;height:28px;padding:2px 7px;border:1px solid #cbd5e1;border-radius:6px;font-size:11.5px;font-weight:700;text-align:left;background:#fff;color:#0f172a;box-sizing:border-box;}
.mnc-ta-sel.is-win,.mnc-ta-ge-score.is-win{background:#d4f2dc!important;border-color:#7dd89b!important;color:#14532d!important;}
.mnc-ta-sel.is-loss,.mnc-ta-ge-score.is-loss{background:#fad8d8!important;border-color:#f0a8a8!important;color:#991b1b!important;}
.mnc-ta-sel.is-draw,.mnc-ta-ge-score.is-draw{background:#fef3c7!important;border-color:#f2c94c!important;color:#92400e!important;}
.mnc-ta-ge-editinfo{text-align:center;font-size:12px;font-weight:700;color:#1e293b;padding:12px 14px;background:#fff;border-top:1px solid var(--mnc-acp-border,#e2ece5);margin-top:12px;}
.mnc-ta-ge-subbar.is-third{background:linear-gradient(180deg,#fdebd4 0%,#fbd8b2 100%);border-color:#f4bd82;border-bottom-color:#c2410c;color:#9a3412;}
.mnc-ta-ge-subbar.is-final{background:linear-gradient(180deg,#fef2bf 0%,#fde088 100%);border-color:#f3cb63;border-bottom-color:#d97706;color:#78350f;}
.mnc-ta-ko-toolbar{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;padding:8px 10px;margin-bottom:10px;background:#fff;border:1px solid var(--mnc-acp-border,#d5e6da);border-radius:8px;font-size:11.5px;font-weight:600;color:#334155;}
@media(max-width:980px){.mnc-ta-ko-toolbar{grid-template-columns:repeat(2,minmax(0,1fr));}}
.mnc-ta-ko-tool{display:flex;align-items:center;justify-content:center;gap:6px;margin:0;cursor:pointer;}
.mnc-ta-ko-br-edit{padding:6px 8px;display:flex;flex-direction:column;gap:5px;}
.mnc-ta-ko-br-edit select,.mnc-ta-ko-br-edit input[type=text]{width:100%;box-sizing:border-box;height:28px;padding:2px 8px;border:1px solid var(--mnc-acp-border,#d5e2d9);border-radius:6px;font-size:11.5px;font-weight:600;background:#fff;color:#0f172a;font-family:inherit;}
.mnc-ta-ko-br-edit input[readonly]{background:var(--mnc-acp-surface-soft,#f8fbf9);color:#475569;font-weight:500;}
.mnc-ta-ko-ro{width:136px;max-width:100%;height:28px;padding:2px 8px;border:1px solid var(--mnc-acp-border,#d5e2d9);border-radius:6px;font-size:11.5px;font-weight:600;background:var(--mnc-acp-surface-soft,#f8fbf9);color:#0f172a;box-sizing:border-box;}
.mnc-ta-ko-ro.is-tbd{color:#64748b;font-weight:500;}
.mnc-ta-ko-ro.is-win{background:#d4f2dc!important;border-color:#7dd89b!important;color:#14532d!important;font-weight:700;}
.mnc-ta-ko-ro.is-loss{background:#fad8d8!important;border-color:#f0a8a8!important;color:#991b1b!important;font-weight:700;}
.mnc-ta-dd-body{display:grid;grid-template-columns:25% 75%;background:#fff;border-bottom:1px solid var(--mnc-acp-border,#d5e6da);}
@media(max-width:760px){.mnc-ta-dd-body{grid-template-columns:1fr;}}
.mnc-ta-dd-thumb{padding:10px 12px;background:var(--mnc-acp-surface-soft,#fafdfb);border-right:1px solid var(--mnc-acp-border,#e6efe9);vertical-align:top;}
.mnc-ta-dd-thumb img{width:160px;height:80px;max-width:100%;object-fit:cover;display:block;border-radius:4px;border:1px solid #cbd5e1;}
.mnc-ta-dd-kv{width:100%;border-collapse:collapse;font-size:12px;}
.mnc-ta-dd-kv td{padding:7px 12px;border-bottom:1px solid #edf2f7;vertical-align:middle;color:#1e293b;background:#fff;}
.mnc-ta-dd-kv tr:last-child td{border-bottom:none;}
.mnc-ta-dd-kv td:first-child{width:34%;font-weight:700;color:#0f172a;background:var(--mnc-acp-surface-soft,#fafdfb);border-right:1px solid #edf2f7;}
.mnc-ta-dd-foot{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;padding:9px 14px;background:var(--mnc-acp-surface-soft,#f3faf5);border-top:1px solid var(--mnc-acp-border,#d5e6da);font-size:12.5px;}
.mnc-ta-dd-foot a.is-add{color:var(--mnc-acp-link,#14532d);font-weight:700;text-decoration:none;}
.mnc-ta-dd-foot a.is-add:hover{text-decoration:underline;}
.mnc-ta-cfg-tbl{width:100%;border-collapse:collapse;font-size:12.5px;}
.mnc-ta-cfg-tbl td{padding:9px 14px;border-bottom:1px solid #edf2f7;vertical-align:top;background:#fff;color:#1e293b;}
.mnc-ta-cfg-tbl td:first-child{width:50%;background:var(--mnc-acp-surface-soft,#fafdfb);color:#0f172a;}
.mnc-ta-cfg-tbl td:first-child strong{display:block;font-weight:700;color:#0f172a;margin-bottom:2px;}
.mnc-ta-cfg-tbl tr.mnc-ta-cfg-sec td{background:linear-gradient(180deg,var(--mnc-acp-head-top,#1f6636) 0%,var(--mnc-acp-head-mid,#134a1d) 55%,var(--mnc-acp-head-bot,#144926) 100%)!important;color:#fff!important;font-weight:700;font-size:13px;text-align:center;padding:8px 14px!important;border-bottom:none;}
.mnc-ta-cfg-tbl input[type=text],.mnc-ta-cfg-tbl input[type=number],.mnc-ta-cfg-tbl select,.mnc-ta-cfg-tbl textarea{padding:5px 8px;border:1px solid #cbd5e1;border-radius:6px;font-size:12.5px;background:#fff;color:#0f172a;font-family:inherit;box-sizing:border-box;}
.mnc-ta-cfg-tbl .is-xs{width:70px;}
.mnc-ta-cfg-tbl .is-sm{width:190px;max-width:100%;}
.mnc-ta-cfg-tbl .is-md{width:230px;max-width:100%;}
.mnc-ta-cfg-tbl textarea{width:300px;max-width:100%;}
.mnc-ta-cfg-ok{display:block;color:#16a34a;font-weight:700;font-size:11.5px;margin-top:2px;}
.mnc-ta-cfg-bad{display:block;color:#dc2626;font-weight:700;font-size:11.5px;margin-top:2px;}
.mnc-ta-cfg-meta{display:block;font-size:11.5px;color:#334155;margin-top:1px;}
.mnc-ta-st-tbl{width:100%;border-collapse:collapse;font-size:12px;}
.mnc-ta-st-tbl tr.is-head td{background:linear-gradient(180deg,var(--mnc-acp-head-top,#1f6636) 0%,var(--mnc-acp-head-mid,#134a1d) 55%,var(--mnc-acp-head-bot,#144926) 100%);color:#fff;font-weight:700;font-size:12.5px;text-align:center;padding:8px 10px;border-bottom:1px solid var(--mnc-acp-head-border,#123f21);}
.mnc-ta-st-tbl tr.is-sub td{background:var(--mnc-acp-accent,#1b5c30);color:#fff;font-weight:700;font-size:12px;text-align:center;padding:7px 10px;border-right:1px solid rgba(255,255,255,.15);}
.mnc-ta-st-tbl td.is-k{width:23.3%;background:var(--mnc-acp-surface-soft,#f7fbf8);color:#0f172a;font-weight:700;padding:7px 10px;border-bottom:1px solid var(--mnc-acp-border,#e4eee7);border-right:1px solid var(--mnc-acp-border,#e4eee7);}
.mnc-ta-st-tbl td.is-v{width:10%;background:var(--mnc-acp-th-top,#eaf5ee);color:var(--mnc-acp-th-text,#14532d);font-weight:800;text-align:center;padding:7px 8px;border-bottom:1px solid var(--mnc-acp-border,#e4eee7);border-right:1px solid var(--mnc-acp-border,#d5e6da);}
.mnc-ta-st-tbl td.is-v:last-child{border-right:none;}
.mnc-ta-st-tbl tr.is-win td{text-align:center;padding:7px 10px;border-bottom:1px solid #edf2f7;color:#1e293b;background:#fff;}
.mnc-ta-st-tbl tr.is-win:nth-child(even) td{background:var(--mnc-acp-zebra,#f8fcf9);}
.mnc-ta-st-tbl tr.is-win a{color:var(--mnc-acp-link,#14532d);font-weight:700;text-decoration:none;}
.mnc-ta-st-tbl tr.is-win a:hover{text-decoration:underline;}
.mnc-ta-man-toc{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;padding:14px 16px;background:var(--mnc-acp-surface-soft,#fafdfb);border-bottom:1px solid var(--mnc-acp-border,#dcece1);font-size:12.5px;}
@media(max-width:760px){.mnc-ta-man-toc{grid-template-columns:1fr;}}
.mnc-ta-man-toc h4{margin:0 0 6px;font-size:12.5px;font-weight:800;color:var(--mnc-acp-th-text,#14532d);}
.mnc-ta-man-toc ul{margin:0;padding:0;list-style:none;}
.mnc-ta-man-toc li{margin:3px 0;}
.mnc-ta-man-toc a{color:var(--mnc-acp-link,#15803d);font-weight:600;text-decoration:none;}
.mnc-ta-man-toc a:hover{text-decoration:underline;}
.mnc-ta-man-sec{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(0,1fr);gap:16px;padding:14px 16px;background:#fff;border-bottom:1px solid var(--mnc-acp-border,#e2ece5);align-items:start;}
@media(max-width:960px){.mnc-ta-man-sec{grid-template-columns:1fr;}}
.mnc-ta-man-fig{background:var(--mnc-acp-surface-soft,#f4faf6);border:1px solid var(--mnc-acp-border,#cde2d3);border-radius:8px;padding:8px;cursor:zoom-in;transition:box-shadow .15s;}
.mnc-ta-man-fig:hover{box-shadow:0 4px 14px rgba(15,23,42,.14);}
.mnc-ta-man-fig svg{width:100%;height:auto;display:block;border-radius:5px;}
.mnc-ta-man-figcap{font-size:11px;color:#475569;text-align:center;margin-top:5px;}
.mnc-ta-man-txt{font-size:12.5px;line-height:1.6;color:#1e293b;}
.mnc-ta-man-txt p{margin:0 0 9px;}
.mnc-ta-man-txt p:last-child{margin-bottom:0;}
.mnc-ta-man-pin{display:inline-flex;align-items:center;justify-content:center;width:19px;height:19px;border-radius:999px;background:#dc2626;color:#fff;font-size:11px;font-weight:800;margin-right:5px;vertical-align:middle;}
.mnc-ta-man-nav{display:inline-flex;gap:5px;align-items:center;}
.mnc-ta-man-nav a{display:inline-flex;align-items:center;justify-content:center;width:22px;height:22px;border-radius:4px;background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.35);color:#fff!important;text-decoration:none!important;font-size:12px;font-weight:800;}
.mnc-ta-man-nav a:hover{background:rgba(255,255,255,.3);}
.mnc-ta-man-zoom{max-width:92vw;max-height:88vh;width:820px;background:#fff;border-radius:10px;padding:12px;box-shadow:0 16px 42px rgba(0,0,0,.55);overflow:auto;}
.mnc-ta-man-zoom svg{width:100%;height:auto;display:block;}
.mnc-ta-gcard-deact{background:#fff5f5;color:#991b1b;font-weight:700;font-size:11.5px;text-align:center;padding:18px 10px;}
.mnc-ta-meta2x2{width:100%;border-collapse:collapse;font-size:12px;margin-bottom:4px;border:1px solid var(--mnc-acp-border,#d5e6da);border-radius:8px;overflow:hidden;}
.mnc-ta-meta2x2 td{padding:8px 12px;border-bottom:1px solid var(--mnc-acp-border,#e6efe9);border-right:1px solid var(--mnc-acp-border,#e6efe9);background:#fff;color:#0f172a;}
.mnc-ta-meta2x2 td.is-lbl{width:25%;background:var(--mnc-acp-surface-soft,#f7fbf8);font-weight:700;color:var(--mnc-acp-th-text,#14532d);}
.mnc-ta-meta2x2 td:last-child{border-right:none;}
.mnc-ta-meta2x2 tr:last-child td{border-bottom:none;}
.mnc-ta-tm-top{background:linear-gradient(180deg,var(--mnc-acp-head-top,#1f6636) 0%,var(--mnc-acp-head-mid,#134a1d) 55%,var(--mnc-acp-head-bot,#144926) 100%);padding:9px 14px;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;color:#fff;}
.mnc-ta-tm-top-title{font-size:13px;font-weight:700;color:#fff;}
.mnc-ta-tm-top-ctrl{display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin:0;}
.mnc-ta-tm-top-ctrl select{height:28px;padding:2px 8px;border:1px solid rgba(255,255,255,.35);border-radius:6px;background:#fff;color:#0f172a;font-size:12px;font-family:inherit;max-width:190px;}
.mnc-ta-tm-go{height:28px;padding:0 12px;border-radius:6px;background:linear-gradient(180deg,var(--mnc-acp-btn-top,#2fa357) 0%,var(--mnc-acp-btn-bot,#1f7d41) 100%);border:1px solid var(--mnc-acp-btn-line,rgba(134,239,172,.45));color:#fff;font-size:12px;font-weight:700;cursor:pointer;font-family:inherit;}
.mnc-ta-tm-go:hover{background:linear-gradient(180deg,var(--mnc-acp-btn-hover-top,#34b560) 0%,var(--mnc-acp-btn-hover-bot,#238c49) 100%);}
.mnc-ta-tm-sbar{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;padding:11px 14px;background:#fff;border-bottom:1px solid var(--mnc-acp-border,#d5e6da);}
@media(max-width:780px){.mnc-ta-tm-sbar{grid-template-columns:1fr;}}
.mnc-ta-tm-sform{display:flex;align-items:center;justify-content:center;gap:7px;flex-wrap:wrap;margin:0;font-size:12px;color:#1e293b;}
.mnc-ta-tm-sform input{width:86px;height:28px;padding:2px 8px;border:1px solid #cbd5e1;border-radius:6px;font-size:12px;background:#fff;color:#0f172a;box-sizing:border-box;}
.mnc-ta-head.is-stack{flex-direction:column;gap:4px;padding:11px 14px;}
.mnc-ta-head-warn{color:#ff453a;font-size:13px;font-weight:700;text-shadow:0 1px 2px rgba(0,0,0,.45);}
.mnc-ta-wiz-tbl{width:100%;border-collapse:collapse;font-size:13px;background:#fff;}
.mnc-ta-wiz-tbl td{padding:11px 14px;border-bottom:1px solid #edf2f7;vertical-align:middle;color:#0f172a;}
.mnc-ta-wiz-tbl tr:nth-child(even) td{background:var(--mnc-acp-zebra,#f8fafc);}
.mnc-ta-wiz-tbl td:first-child{width:50%;font-weight:500;color:#0f172a;}
.mnc-ta-wiz-tbl .mnc-ta-wiz-sub{display:block;font-size:12px;color:#334155;font-weight:400;margin-top:2px;}
.mnc-ta-wiz-tbl select{width:auto;min-width:120px;max-width:100%;padding:6px 10px;border:1px solid #cbd5e1;border-radius:6px;font-size:13px;background:#fff;color:#0f172a;font-family:inherit;}
.mnc-ta-wiz-foot{background:#fff;padding:14px;display:flex;justify-content:center;align-items:center;gap:8px;flex-wrap:wrap;}
.mnc-ta-wiz-btn{padding:6px 16px;border-radius:6px;background:linear-gradient(180deg,var(--mnc-acp-btn-top,#2fa357) 0%,var(--mnc-acp-btn-bot,#1f7d41) 100%);color:#fff!important;border:1px solid var(--mnc-acp-btn-line,#14532d);font-size:12.5px;font-weight:700;cursor:pointer;text-decoration:none!important;display:inline-flex;align-items:center;font-family:inherit;}
.mnc-ta-wiz-btn:hover{background:linear-gradient(180deg,var(--mnc-acp-btn-hover-top,#34b560) 0%,var(--mnc-acp-btn-hover-bot,#238c49) 100%);}
</style>';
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
            $parts[] = '<a href="' . $baseUrl . $sep . 'page=' . ($page - 1) . '">&lt; zurück</a>';
        }
        for ($i = max(1, $page - 4); $i <= min($pages, max(10, $page + 4)); $i++) {
            $parts[] = $i === $page ? '<strong>(' . $i . ')</strong>' : '<a href="' . $baseUrl . $sep . 'page=' . $i . '">' . $i . '</a>';
        }
        if ($page < $pages) {
            $parts[] = '<a href="' . $baseUrl . $sep . 'page=' . ($page + 1) . '">weiter &gt;</a>';
        }
        return '<div class="mnc-ta-pager">' . implode(' ', $parts) . '</div>';
    }

    public static function handle(Request $request, AdminApp $admin): Response
    {
        $app = $admin->app();
        $db = $app->db();
        TournamentService::ensureSchema($db);
        $cfg = TournamentService::getConfig($app->config());

        if ($request->isPost()) {
            return self::handlePost($request, $admin, $cfg);
        }

        // Legacy-GET: ?route=clan-tournaments&manage=ID -> Direkt in Turnier bearbeiten
        $manageId = $request->getInt('manage', 0);
        if ($manageId > 0) {
            $tab = 'tournaments';
        } else {
            $tab = $request->getString('tab', 'tournaments');
        }
        $validTabs = ['tournaments', 'teams', 'dropdowns', 'config', 'fields', 'locks', 'stats', 'manual'];
        if (!in_array($tab, $validTabs, true)) {
            $tab = 'tournaments';
        }

        $e = static fn(mixed $v): string => Security::escape($v);
        $openCnt = (int)($db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('plug_tournaments') . " WHERE is_finished = 0 AND status != 'finished'") ?? 0);
        $lockCnt = (int)($db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('plug_tournament_locks') . ' WHERE locked_at >= ?', [time() - 86400]) ?? 0);

        $tabs = [
            'tournaments' => 'Turniere verwalten' . ($openCnt > 0 ? " ({$openCnt})" : ''),
            'teams'       => 'Teams & Spieler',
            'dropdowns'   => 'Spiele, Maps & Server',
            'config'      => 'Konfiguration',
            'fields'      => 'Profilfelder',
            'locks'       => 'Fehlversuche' . ($lockCnt > 0 ? " ({$lockCnt})" : ''),
            'stats'       => 'Statistik',
            'manual'      => 'Anleitung',
        ];
        $tabBar = '<div class="mnc-ta-tabs">';
        foreach ($tabs as $tk => $tl) {
            $cls = $tk === $tab ? 'mnc-btn mnc-btn-primary mnc-btn-sm' : 'mnc-btn mnc-btn-sm';
            $tabBar .= '<a class="' . $cls . '" href="index.php?route=clan-tournaments&amp;tab=' . $tk . '">' . $e($tl) . '</a>';
        }
        $tabBar .= '<a class="mnc-btn mnc-btn-sm" href="../index.php?route=tournaments" target="_blank" rel="noopener">Frontend öffnen &nearr;</a></div>';

        $body = match ($tab) {
            'teams'     => self::renderTeamsTab($request, $admin, $cfg),
            'dropdowns' => self::renderDropdownsTab($request, $admin),
            'config'    => self::renderConfigTab($admin, $cfg),
            'fields'    => self::renderFieldsTab($request, $admin),
            'locks'     => self::renderLocksTab($admin),
            'stats'     => self::renderStatsTab($admin),
            'manual'    => self::renderManualTab($admin),
            default     => self::renderTournamentsTab($request, $admin, $cfg, $manageId),
        };

        $content = self::css() . $body;

        return Response::html($admin->view()->render('layout', [
            'pageTitle' => 'Turniermanager',
            'content'   => $content,
        ]));
    }

    // =========================================================================
    // TAB 1: TURNIERE VERWALTEN (Liste, Neu, Bearbeiten, Vorrunde, KO, Ansicht, Löschen)
    // =========================================================================

    private static function renderTournamentsTab(Request $request, AdminApp $admin, array $cfg, int $manageId = 0): string
    {
        $db = $admin->app()->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $action = $request->getString('action', '');
        $editId = $manageId > 0 ? $manageId : $request->getInt('edit', 0);
        $viewId = $request->getInt('view_id', 0);
        $groupId = $request->getInt('group_edit', 0);
        $koId = $request->getInt('ko_edit', 0);
        $delId = $request->getInt('del_id', 0);

        if ($action === 'new') {
            return self::renderNewTournamentForm($db);
        }
        if ($groupId > 0) {
            return self::renderGroupEditForm($db, $groupId);
        }
        if ($koId > 0) {
            return self::renderKoEditForm($db, $koId);
        }
        if ($editId > 0) {
            return self::renderEditTournament($db, $editId, $cfg);
        }
        if ($viewId > 0) {
            return self::renderFinishedDetail($db, $viewId);
        }
        if ($delId > 0) {
            return self::renderDeleteConfirm($db, $delId);
        }

        $games = TournamentService::loadGamesMap($db);
        $tTbl = $db->table('plug_tournaments');
        $eTbl = $db->table('plug_tournament_entries');
        $pTbl = $db->table('plug_tournament_players');

        $openList = $db->fetchAll("SELECT * FROM {$tTbl} WHERE is_finished = 0 AND status != 'finished' ORDER BY id DESC");
        $perPage = 10;
        $page = max(1, $request->getInt('page', 1));
        $doneTotal = (int)($db->fetchValue("SELECT COUNT(*) FROM {$tTbl} WHERE is_finished = 1 OR status = 'finished'") ?? 0);
        $doneOffset = ($page - 1) * $perPage;
        $doneList = $db->fetchAll("SELECT * FROM {$tTbl} WHERE is_finished = 1 OR status = 'finished' ORDER BY id DESC LIMIT {$perPage} OFFSET {$doneOffset}");

        $countStats = static function (int $tid, bool $isTeam) use ($db, $eTbl, $pTbl): string {
            $act = (int)($db->fetchValue("SELECT COUNT(*) FROM {$eTbl} WHERE tournament_id = ? AND is_active = 1 AND is_locked = 0", [$tid]) ?? 0);
            $inact = (int)($db->fetchValue("SELECT COUNT(*) FROM {$eTbl} WHERE tournament_id = ? AND is_active = 0 AND is_locked = 0", [$tid]) ?? 0);
            $lck = (int)($db->fetchValue("SELECT COUNT(*) FROM {$eTbl} WHERE tournament_id = ? AND is_locked = 1", [$tid]) ?? 0);
            $tot = $act + $inact + $lck;
            if ($isTeam) {
                $pl = (int)($db->fetchValue("SELECT COUNT(*) FROM {$pTbl} WHERE tournament_id = ?", [$tid]) ?? 0);
                return "{$act} / {$inact} / {$lck} / {$pl} / {$tot}";
            }
            return "{$act} / {$inact} / {$lck} / {$tot}";
        };

        $now = time();
        $openRows = '';
        foreach ($openList as $t) {
            $tid = (int)$t['id'];
            $gObj = $games[(int)($t['game_id'] ?? 0)] ?? null;
            $gName = $gObj !== null ? (string)$gObj['name'] : ((string)$t['game'] ?: '–');
            $gImg = self::acpImg(TournamentService::imageUrl('games', $gObj !== null ? (string)$gObj['image_file'] : '', $gName));
            $regEnd = (int)($t['reg_end'] ?? 0);
            $timer = $regEnd > 0 ? ($now > $regEnd ? '<span style="color:#dc2626;font-weight:600;">abgelaufen</span>' : '<span style="color:#15803d;font-weight:600;">offen</span>') : '–';
            $cntStr = $countStats($tid, !empty($t['is_team_mode']));

            $openRows .= '<tr>'
                . '<td><img src="' . $e($gImg) . '" alt="' . $e($gName) . '" style="width:18px;height:18px;object-fit:contain;vertical-align:middle;" title="' . $e($gName) . '"></td>'
                . '<td><a class="mnc-ta-link-clean" href="index.php?route=clan-tournaments&amp;tab=tournaments&amp;edit=' . $tid . '">' . $e($t['title']) . '</a></td>'
                . '<td style="white-space:nowrap;">' . ((int)$t['created_at'] > 0 ? date('d.m.Y - H:i', (int)$t['created_at']) : '–') . '</td>'
                . '<td style="white-space:nowrap;"><a class="mnc-ta-link-clean" href="index.php?route=clan-tournaments&amp;tab=teams&amp;tid=' . $tid . '">' . $e($cntStr) . '</a></td>'
                . '<td>' . $timer . '</td>'
                . '<td>' . (!empty($t['is_team_mode']) ? 'Team' : 'Einzelspieler') . '</td>'
                . '<td>' . $e(TournamentService::roleLabel((string)($t['min_role_apply'] ?? 'guest'))) . '</td>'
                . '<td>' . (!empty($t['is_active']) ? 'aktiv' : '<span class="mnc-muted">inaktiv</span>') . '</td>'
                . '<td style="white-space:nowrap;">'
                . '<a class="mnc-ta-ico-btn" href="index.php?route=clan-tournaments&amp;tab=tournaments&amp;edit=' . $tid . '" title="Turnier bearbeiten">' . Icons::svg('edit', 16) . '</a> '
                . '<a class="mnc-ta-ico-btn" href="index.php?route=clan-tournaments&amp;tab=tournaments&amp;del_id=' . $tid . '" title="Turnier löschen">' . Icons::svg('delete-circle', 16) . '</a>'
                . '</td>'
                . '</tr>';
        }
        if ($openRows === '') {
            $openRows = '<tr><td colspan="9" class="mnc-muted" style="text-align:center;padding:16px;">Derzeit keine offenen Turniere.</td></tr>';
        }

        $doneRows = '';
        foreach ($doneList as $t) {
            $tid = (int)$t['id'];
            $gObj = $games[(int)($t['game_id'] ?? 0)] ?? null;
            $gName = $gObj !== null ? (string)$gObj['name'] : ((string)$t['game'] ?: '–');
            $gImg = self::acpImg(TournamentService::imageUrl('games', $gObj !== null ? (string)$gObj['image_file'] : '', $gName));
            $cntStr = $countStats($tid, !empty($t['is_team_mode']));
            $endTs = (int)($t['edited_at'] ?? 0);
            if ($endTs <= 0) {
                $endTs = (int)($t['reg_end'] ?? 0) ?: (int)($t['created_at'] ?? 0);
            }
            $doneRows .= '<tr>'
                . '<td><img src="' . $e($gImg) . '" alt="' . $e($gName) . '" style="width:18px;height:18px;object-fit:contain;vertical-align:middle;" title="' . $e($gName) . '"></td>'
                . '<td>' . $e($t['title']) . '</td>'
                . '<td style="white-space:nowrap;">' . ((int)$t['created_at'] > 0 ? date('d.m.Y - H:i', (int)$t['created_at']) : '–') . '</td>'
                . '<td style="white-space:nowrap;"><a class="mnc-ta-link-clean" href="index.php?route=clan-tournaments&amp;tab=teams&amp;tid=' . $tid . '">' . $e($cntStr) . '</a></td>'
                . '<td style="white-space:nowrap;">' . ($endTs > 0 ? date('d.m.Y - H:i', $endTs) : '–') . '</td>'
                . '<td>' . ($t['winner_name'] !== '' ? $e($t['winner_name']) : '–') . '</td>'
                . '<td>' . $e(TournamentService::roleLabel((string)($t['min_role_apply'] ?? 'guest'))) . '</td>'
                . '<td>' . (!empty($t['is_team_mode']) ? 'Team' : 'Einzelspieler') . '</td>'
                . '<td style="white-space:nowrap;">'
                . '<a class="mnc-ta-ico-btn" href="index.php?route=clan-tournaments&amp;tab=tournaments&amp;view_id=' . $tid . '" title="Turnier anschauen">' . Icons::svg('eye', 16) . '</a>'
                . '</td>'
                . '</tr>';
        }
        if ($doneRows === '') {
            $doneRows = '<tr><td colspan="9" class="mnc-muted" style="text-align:center;padding:16px;">Noch keine abgeschlossenen Turniere.</td></tr>';
        }

        return '<div class="mnc-ta-panel">'
            . '<div class="mnc-ta-head is-center"><span>Turniermanager Hauptmenü</span></div>'
            . '<div style="overflow-x:auto;"><table class="mnc-ta-tbl is-centered">'
            . '<thead><tr><th>Game</th><th>Titel</th><th>Erstelldatum</th><th>Anmeldung</th><th>Timer</th><th>Gruppe</th><th>Reg.-Zwang</th><th>Status</th><th>Option</th></tr></thead>'
            . '<tbody>' . $openRows . '</tbody></table></div>'
            . '<a class="mnc-ta-newbar" href="index.php?route=clan-tournaments&amp;tab=tournaments&amp;action=new">Neues Turnier erstellen</a></div>'
            . '<div class="mnc-ta-panel">'
            . '<div class="mnc-ta-head is-center"><span>Turniere erledigt</span></div>'
            . '<div style="overflow-x:auto;"><table class="mnc-ta-tbl is-centered">'
            . '<thead><tr><th>Game</th><th>Titel</th><th>Erstelldatum</th><th>Teilnehmer</th><th>Ende</th><th>Sieger</th><th>Reg.-Zwang</th><th>Info</th><th>Ansicht</th></tr></thead>'
            . '<tbody>' . $doneRows . '</tbody></table></div>'
            . '<div class="mnc-ta-foot">' . self::pager($doneTotal, $perPage, $page, 'index.php?route=clan-tournaments&amp;tab=tournaments') . '</div></div>';
    }

    private static function renderNewTournamentForm(Database $db): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $locs = TournamentService::loadLocationsMap($db);
        $maps = TournamentService::loadMapsMap($db);
        $locOpts = '<option value="0">-- Keine Vorbelegung (leer lassen) --</option>';
        foreach ($locs as $l) {
            $locOpts .= '<option value="' . (int)$l['id'] . '">' . $e($l['name']) . ($l['server_ip'] !== '' ? ' (' . $e($l['server_ip']) . ')' : '') . '</option>';
        }
        $mapOpts = '<option value="0">-- Keine Vorbelegung (leer lassen) --</option>';
        foreach ($maps as $m) {
            $mapOpts .= '<option value="' . (int)$m['id'] . '">' . $e($m['name']) . '</option>';
        }

        return '<div class="mnc-ta-panel">'
            . '<div class="mnc-ta-head is-center is-stack">'
            . '<span>Neues Turnier erstellen</span>'
            . '<span class="mnc-ta-head-warn">Diese Angaben können später nicht mehr geändert werden!</span>'
            . '</div>'
            . '<form method="post" action="index.php?route=clan-tournaments">'
            . '<input type="hidden" name="t_action" value="create_wizard">'
            . '<table class="mnc-ta-wiz-tbl">'
            . '<tr><td>Mit oder ohne Vorrunde</td><td><select name="has_group_stage" id="mnc-tn-group"><option value="0">Direkt KO System</option><option value="1">Mit Vorrunde (Gruppen A–H)</option></select></td></tr>'
            . '<tr><td>Teams oder Einzelspieler</td><td><select name="is_team_mode" id="mnc-tn-team"><option value="1">Team</option><option value="0">Einzelspieler</option></select></td></tr>'
            . '<tr><td>Mit oder ohne Achtelfinale <span id="mnc-tn-cap">(Max. 16 Teams)</span></td><td><select name="has_round16" id="mnc-tn-r16"><option value="1">Achtelfinale</option><option value="0">Viertelfinale</option></select></td></tr>'
            . '<tr><td>Standard-Location / Server (optional)<span class="mnc-ta-wiz-sub">Wird automatisch in alle Spiele voreingetragen (leer lassen = keine Vorbelegung).</span></td><td><select name="default_loc_id">' . $locOpts . '</select></td></tr>'
            . '<tr><td>Standard-Map / Arena (optional)<span class="mnc-ta-wiz-sub">Wird automatisch in alle Spiele voreingetragen (leer lassen = keine Vorbelegung).</span></td><td><select name="default_map_id">' . $mapOpts . '</select></td></tr>'
            . '</table>'
            . '<div class="mnc-ta-wiz-foot">'
            . '<button type="submit" class="mnc-ta-wiz-btn">erstellen</button>'
            . '<a class="mnc-ta-wiz-btn" href="index.php?route=clan-tournaments&amp;tab=tournaments">abbruch</a>'
            . '</div>'
            . '</form></div>'
            . '<script>(function(){var g=document.getElementById("mnc-tn-group"),t=document.getElementById("mnc-tn-team"),r=document.getElementById("mnc-tn-r16"),c=document.getElementById("mnc-tn-cap");if(!g||!t||!r||!c)return;function upd(){var max=(g.value==="1")?(r.value==="1"?32:16):(r.value==="1"?16:8);c.textContent="(Max. "+max+" "+(t.value==="1"?"Teams":"Spieler")+")";}g.addEventListener("change",upd);t.addEventListener("change",upd);r.addEventListener("change",upd);upd();})();</script>';
    }

    private static function renderEditTournament(Database $db, int $id, array $cfg): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $t = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournaments') . ' WHERE id = ? LIMIT 1', [$id]);
        if ($t === null) {
            return '<div class="mnc-alert mnc-alert-danger">Turnier nicht gefunden.</div>';
        }
        $games = TournamentService::loadGamesMap($db);
        $locs  = TournamentService::loadLocationsMap($db);
        $maps  = TournamentService::loadMapsMap($db);
        $entries = $db->fetchAll('SELECT * FROM ' . $db->table('plug_tournament_entries') . ' WHERE tournament_id = ? ORDER BY seed ASC, id ASC', [$id]);
        $matches = $db->fetchAll('SELECT * FROM ' . $db->table('plug_tournament_matches') . ' WHERE tournament_id = ? ORDER BY group_num ASC, round_num ASC, match_slot ASC', [$id]);
        $entryMap = [];
        foreach ($entries as $en) {
            $entryMap[(int)$en['id']] = $en;
        }

        // 1. Kopfkarte: Turnier <Titel> bearbeiten (4 Basis-Zeilen exakt wie 1:1)
        $eTbl = $db->table('plug_tournament_entries');
        $pTbl = $db->table('plug_tournament_players');
        $actCnt = (int)($db->fetchValue("SELECT COUNT(*) FROM {$eTbl} WHERE tournament_id = ? AND is_active = 1 AND is_locked = 0", [$id]) ?? 0);
        $inactCnt = (int)($db->fetchValue("SELECT COUNT(*) FROM {$eTbl} WHERE tournament_id = ? AND is_active = 0 AND is_locked = 0", [$id]) ?? 0);
        $lckCnt = (int)($db->fetchValue("SELECT COUNT(*) FROM {$eTbl} WHERE tournament_id = ? AND is_locked = 1", [$id]) ?? 0);
        $totCnt = $actCnt + $inactCnt + $lckCnt;
        $teamSubLine = '';
        if (!empty($t['is_team_mode'])) {
            $pAppCnt = (int)($db->fetchValue("SELECT COUNT(*) FROM {$pTbl} WHERE tournament_id = ?", [$id]) ?? 0);
            $inlineTotal = 0;
            foreach ($entries as $en) {
                $inlineTotal += count(TournamentService::decodeStringList((string)($en['team_players_json'] ?? '')));
            }
            $maxPerTeam = max(0, (int)($t['max_team_players'] ?? 2) - 1);
            $maxAll = TournamentService::maxParticipantsFor($t) * $maxPerTeam;
            $teamSubLine = '<div style="font-size:12px;margin-top:2px;">' . $pAppCnt . ' / ' . $inlineTotal . ' / ' . $maxAll . ' eingetragene Spieler</div>';
        }

        $summaryPanel = '<div class="mnc-ta-panel">'
            . '<div class="mnc-ta-head is-center"><span>Turnier ' . $e($t['title']) . ' bearbeiten</span></div>'
            . '<table class="mnc-ta-sumtbl">'
            . '<tr><td>Mit oder ohne Vorrunde</td><td>' . (!empty($t['has_group_stage']) ? 'Mit Vorrunde' : 'Direkt KO System') . '</td></tr>'
            . '<tr><td>Teams oder Einzelspieler</td><td>' . (!empty($t['is_team_mode']) ? 'Team' : 'Einzelspieler') . '</td></tr>'
            . '<tr><td>Mit oder ohne Achtelfinale</td><td>' . (!empty($t['has_round16']) ? 'Mit Achtelfinale' : 'Ohne Achtelfinale') . '</td></tr>'
            . '<tr><td>Anzahl der Bewerber</td><td><a class="mnc-ta-link-clean" style="font-weight:700;" href="index.php?route=clan-tournaments&amp;tab=teams&amp;tid=' . $id . '">' . $actCnt . ' / ' . $inactCnt . ' / ' . $lckCnt . ' / ' . $totCnt . '</a>' . $teamSubLine . '</td></tr>'
            . '</table></div>';

        // Hilfsfunktion: 1:1 Spielplan-Zeile für Vorrunde & K.o.-Runde im ACP (inkl. Bild-Lightbox + 1-Klick-Upload-Modal)
        $renderAcpSchedRow = static function (array $m, bool $withPoints) use ($entryMap, $locs, $maps, $e): string {
            $mid = (int)$m['id'];
            $aId = (int)$m['entry_a_id'];
            $bId = (int)$m['entry_b_id'];
            $na = isset($entryMap[$aId]) ? (string)$entryMap[$aId]['participant_name'] : 'Keine Angabe';
            $nb = isset($entryMap[$bId]) ? (string)$entryMap[$bId]['participant_name'] : 'Keine Angabe';
            $sa = (int)$m['score_a'];
            $sb = (int)$m['score_b'];
            $hasRes = ((string)$m['status'] === 'done') || !empty($m['is_rated']) || ($sa + $sb > 0);
            $aCol = '#1e293b';
            $bCol = '#1e293b';
            if ($hasRes) {
                if ($sa > $sb) {
                    $aCol = '#15803d';
                    $bCol = '#dc2626';
                } elseif ($sb > $sa) {
                    $aCol = '#dc2626';
                    $bCol = '#15803d';
                } else {
                    $aCol = '#b45309';
                    $bCol = '#b45309';
                }
            }
            $aHtml = $aId > 0
                ? '<a href="index.php?route=clan-tournaments&amp;tab=teams&amp;edit_entry=' . $aId . '" style="font-weight:700;color:' . $aCol . ';text-decoration:none;">' . $e($na) . '</a>'
                : '<span class="mnc-muted">Keine Angabe</span>';
            $bHtml = $bId > 0
                ? '<a href="index.php?route=clan-tournaments&amp;tab=teams&amp;edit_entry=' . $bId . '" style="font-weight:700;color:' . $bCol . ';text-decoration:none;">' . $e($nb) . '</a>'
                : '<span class="mnc-muted">Keine Angabe</span>';
            $resStr = $hasRes
                ? '<span style="color:' . $aCol . ';font-weight:800;">' . $sa . '</span><span style="color:#94a3b8;margin:0 3px;">:</span><span style="color:' . $bCol . ';font-weight:800;">' . $sb . '</span>'
                : '<span class="mnc-muted">x</span>';
            $ptsTd = $withPoints
                ? ('<td style="white-space:nowrap;">' . ($hasRes ? ((int)$m['points_a'] . ' : ' . (int)$m['points_b']) : '–') . '</td>')
                : '';
            $locObj = $locs[(int)($m['location_id'] ?? 0)] ?? null;
            $locStr = $locObj !== null ? ((string)$locObj['server_ip'] !== '' ? (string)$locObj['server_ip'] : (string)$locObj['name']) : '–';
            $mapObj = $maps[(int)($m['map_id'] ?? 0)] ?? null;
            $mapStr = $mapObj !== null ? (string)$mapObj['name'] : '–';

            $ts = (int)($m['scheduled_at'] ?? 0);
            if ($ts > 0) {
                $wdMap = ['So.', 'Mo.', 'Di.', 'Mi.', 'Do.', 'Fr.', 'Sa.'];
                $dateDisp = $wdMap[(int)date('w', $ts)] . ' ' . date('d.m.Y H:i', $ts);
            } else {
                $dateDisp = 'Keine Angabe';
            }

            $scrFile = trim((string)($m['screen_file'] ?? ''));
            $bildBtns = '';
            if ($scrFile !== '' && TournamentService::hasImageFile('screens', $scrFile)) {
                $sUrl = self::acpImg(TournamentService::imageUrl('screens', $scrFile));
                $bildBtns .= '<button type="button" class="mnc-ta-ico-btn" style="border:none;background:transparent;cursor:pointer;" onclick="mncTaOpenLb(\'' . $e($sUrl) . '\')" title="Screenshot ansehen">' . Icons::svg('image', 15) . '</button> ';
            }
            $lblJs = htmlspecialchars($na . ' vs ' . $nb, ENT_QUOTES, 'UTF-8');
            $bildBtns .= '<button type="button" class="mnc-ta-ico-btn" style="border:none;background:transparent;cursor:pointer;" onclick="mncTaOpenUpload(' . $mid . ',\'' . $lblJs . '\')" title="Screenshot hochladen / ersetzen">' . Icons::svg('upload', 15) . '</button>';

            return '<tr>'
                . '<td style="white-space:nowrap;font-size:11px;color:#475569;">' . $e($dateDisp) . '</td>'
                . '<td style="text-align:right;width:18%;">' . $aHtml . '</td>'
                . '<td style="width:26px;color:#64748b;font-weight:700;font-size:10.5px;">VS</td>'
                . '<td style="text-align:left;width:18%;">' . $bHtml . '</td>'
                . '<td style="white-space:nowrap;">' . $resStr . '</td>'
                . $ptsTd
                . '<td style="font-size:11px;font-weight:700;">' . $e($locStr) . '</td>'
                . '<td style="font-size:11px;font-weight:600;">' . $e($mapStr) . '</td>'
                . '<td style="white-space:nowrap;">' . $bildBtns . '</td>'
                . '</tr>';
        };

        // 2. Aufklappbare Vorrunde / Gruppenansicht (4-Spalten-Raster + Punkte-Legende + Vorrunden-Spielplan)
        $phasePanel = '';
        if (!empty($t['has_group_stage'])) {
            $standings = TournamentService::computeGroupStandings($t, $entries, $matches);
            $pWin  = (int)($t['point_win'] ?? 3);
            $pDraw = (int)($t['point_draw'] ?? 1);
            $pLoss = (int)($t['point_loss'] ?? 0);
            $gHtml = '<div class="mnc-ta-secbody" id="mnc-ta-grp-body">';
            $gHtml .= '<div class="mnc-ta-legend">'
                . '<span class="mnc-ta-leg is-win">&#9679; Sieg: ' . $pWin . ' Punkte</span>'
                . '<span class="mnc-ta-leg">&#9679; Unentschieden: ' . $pDraw . ' Punkte</span>'
                . '<span class="mnc-ta-leg is-loss">&#9679; Niederlage: ' . $pLoss . ' Punkte</span>'
                . '</div>';
            if ($standings !== []) {
                $gHtml .= '<div class="mnc-ta-grpgrid4">';
                foreach ($standings as $gNum => $rows) {
                    $gl = TournamentService::GROUP_LETTERS[$gNum] ?? (string)$gNum;
                    $gHtml .= '<div class="mnc-ta-gcard"><div class="mnc-ta-gcard-h">Gruppe ' . $e($gl) . '</div>'
                        . '<table class="mnc-ta-gtbl"><thead><tr><th style="width:30px;text-align:center;">Platz</th><th>Name</th><th style="width:26px;text-align:center;">P</th><th style="width:42px;text-align:center;">SP</th><th style="width:28px;text-align:center;">V</th><th style="width:20px;"></th></tr></thead><tbody>';
                    $pos = 1;
                    foreach ($rows as $r) {
                        $isAdv = ($pos <= 2);
                        $cls = $isAdv ? 'is-adv' : 'is-out';
                        $upIco = $pos > 1
                            ? '<a href="index.php?route=clan-tournaments&amp;tab=tournaments&amp;group_edit=' . $id . '" title="Rang / Gruppe bearbeiten">' . Icons::svg('arrow-right', 13) . '</a>'
                            : '';
                        $gHtml .= '<tr class="' . $cls . '">'
                            . '<td style="text-align:center;"><span class="mnc-ta-pbadge ' . $cls . '">' . $pos++ . '</span></td>'
                            . '<td style="font-weight:700;"><a href="index.php?route=clan-tournaments&amp;tab=teams&amp;edit_entry=' . $r['entry_id'] . '" style="color:inherit;text-decoration:none;">' . $e($r['name']) . '</a></td>'
                            . '<td style="text-align:center;"><span class="mnc-ta-ptpill ' . $cls . '">' . $r['points'] . '</span></td>'
                            . '<td style="text-align:center;white-space:nowrap;font-size:10.5px;">' . $r['wins'] . '/' . $r['losses'] . '/' . $r['draws'] . '</td>'
                            . '<td style="text-align:center;font-size:10.5px;">' . $r['diff'] . '</td>'
                            . '<td style="text-align:center;">' . $upIco . '</td></tr>';
                    }
                    $gHtml .= '</tbody></table></div>';
                }
                $gHtml .= '</div>';
            } else {
                $gHtml .= '<p class="mnc-muted" style="margin:0;text-align:center;">Noch keine Gruppen zugewiesen – über „Vorrunde bearbeiten“ oder „Auslosung durchführen“ starten.</p>';
            }

            // Kompletter Vorrunden-Spielplan direkt darunter (standardmäßig zugeklappt, per [+] aufklappbar – 1:1!)
            $grpMatches = array_values(array_filter($matches, static fn(array $m): bool => (string)($m['stage'] ?? '') === 'group'));
            if ($grpMatches !== []) {
                $gHtml .= '<div class="mnc-ta-sched-wrap" id="mnc-ta-grp-sched" style="display:none;"><table class="mnc-ta-sched">'
                    . '<thead><tr><th style="width:136px;">Datum</th><th colspan="3">Spieler A VS Spieler B</th><th style="width:72px;">Ergebnis</th><th style="width:60px;">Punkte</th><th>Location</th><th>Map/Arena</th><th style="width:68px;">Bild</th></tr></thead><tbody>';
                $lastG = 0;
                foreach ($grpMatches as $gm) {
                    $gn = (int)$gm['group_num'];
                    if ($gn !== $lastG) {
                        $gl = TournamentService::GROUP_LETTERS[$gn] ?? (string)$gn;
                        $gHtml .= '<tr class="mnc-ta-sched-sub"><td colspan="9">Spielplan Gruppe ' . $e($gl) . '</td></tr>';
                        $lastG = $gn;
                    }
                    $gHtml .= $renderAcpSchedRow($gm, true);
                }
                $gHtml .= '</tbody></table></div>';
            }

            $gHtml .= '</div>';
            $phasePanel .= '<div class="mnc-ta-panel">'
                . '<div class="mnc-ta-head">'
                . '<span class="mnc-ta-tog" onclick="mncTaToggle(\'mnc-ta-grp-sched\',\'mnc-ta-grp-ico\')" title="Vorrunden-Spielplan auf-/zuklappen"><span class="mnc-ta-tog-box" id="mnc-ta-grp-ico">+</span><span>Ansicht Vorrunde / Gruppenansicht</span></span>'
                . '<a class="mnc-ta-wbtn" href="index.php?route=clan-tournaments&amp;tab=tournaments&amp;group_edit=' . $id . '">&#9998; Vorrunde bearbeiten</a></div>'
                . $gHtml
                . '<a class="mnc-ta-newbar" href="index.php?route=clan-tournaments&amp;tab=tournaments&amp;group_edit=' . $id . '">Vorrunde bearbeiten</a></div>';
        }

        // 3. Aufklappbare Ansicht KO System (visueller 4-Spalten-Turnierbaum + kompletter K.o.-Spielplan)
        $koMatches = array_values(array_filter($matches, static fn(array $m): bool => (string)($m['stage'] ?? 'ko') !== 'group' && (string)($m['stage'] ?? '') !== 'league'));
        $byStage = [];
        foreach ($koMatches as $km) {
            $byStage[(string)($km['stage'] ?? 'ko')][] = $km;
        }
        $renderAcpMatchCard = static function (array $m, string $extraCls = '', string $subLbl = '', string $subColor = '') use ($entryMap, $e): string {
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
            $flagA = $enA !== null ? Flags::svg((string)($enA['country'] ?? 'DE'), 14) : '<span class="mnc-ta-tbd">x</span>';
            $flagB = $enB !== null ? Flags::svg((string)($enB['country'] ?? 'DE'), 14) : '<span class="mnc-ta-tbd">x</span>';
            $linkA = $aId > 0 ? '<a href="index.php?route=clan-tournaments&amp;tab=teams&amp;edit_entry=' . $aId . '">' . $e($nameA) . '</a>' : '<span class="mnc-ta-tbd">' . $e($nameA) . '</span>';
            $linkB = $bId > 0 ? '<a href="index.php?route=clan-tournaments&amp;tab=teams&amp;edit_entry=' . $bId . '">' . $e($nameB) . '</a>' : '<span class="mnc-ta-tbd">' . $e($nameB) . '</span>';
            $tbdCls = ($enA === null && $enB === null && $extraCls === '') ? ' is-tbd' : '';
            return ($subLbl !== '' ? '<div style="font-size:10px;font-weight:800;text-transform:uppercase;color:' . $subColor . ';margin-bottom:4px;">' . $subLbl . '</div>' : '')
                . '<div class="mnc-ta-br-match' . ($extraCls !== '' ? ' ' . $extraCls : '') . $tbdCls . '">'
                . '<div class="mnc-ta-br-team' . ($win > 0 && $win === $aId ? ' is-win' : '') . '"><span class="mnc-ta-br-tleft">' . $flagA . $linkA . '</span><span class="mnc-ta-br-score">' . $sa . '</span></div>'
                . '<div class="mnc-ta-br-team' . ($win > 0 && $win === $bId ? ' is-win' : '') . '"><span class="mnc-ta-br-tleft">' . $flagB . $linkB . '</span><span class="mnc-ta-br-score">' . $sb . '</span></div>'
                . '</div>';
        };

        $brCols = '';
        $stageDefs = [];
        if (!empty($t['has_round16']) || !empty($byStage['r16'])) {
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
                $cards .= '<div class="mnc-ta-br-slot">' . $renderAcpMatchCard($m) . '</div>';
            }
            $brCols .= '<div class="mnc-ta-br-col"><div class="mnc-ta-br-rhead">' . $e($label) . '</div><div class="mnc-ta-br-matches">' . $cards . '</div></div>';
        }
        $finMain = '';
        foreach ($byStage['final'] ?? [] as $fm) {
            $finMain .= $renderAcpMatchCard($fm, 'is-final', '&#9733; Finale', '#b45309');
        }
        $thirdBlk = '';
        if (!empty($t['has_third_place']) && !empty($byStage['third'])) {
            foreach ($byStage['third'] as $tm) {
                $thirdBlk .= $renderAcpMatchCard($tm, 'is-third', 'Platz 3 und 4', '#9a3412');
            }
            $thirdBlk = '<div class="mnc-ta-br-third">' . $thirdBlk . '</div>';
        }
        if ($finMain !== '' || $thirdBlk !== '') {
            $brCols .= '<div class="mnc-ta-br-col"><div class="mnc-ta-br-rhead is-final">&#127942; Finale</div><div class="mnc-ta-br-matches"><div class="mnc-ta-br-slot">' . $finMain . $thirdBlk . '</div></div></div>';
        }

        $koBracketHtml = $brCols !== ''
            ? '<div class="mnc-ta-br-wrap"><div class="mnc-ta-br-rounds">' . $brCols . '</div></div>'
            : '<p class="mnc-muted" style="margin:0;text-align:center;">Noch keine KO-Runden angelegt.</p>';

        $koSchedHtml = '';
        if ($koMatches !== []) {
            $stageOrder = [
                'r16'   => ['Achtelfinale', ''],
                'qf'    => ['Viertelfinale', ''],
                'sf'    => ['Halbfinale', ''],
                'third' => ['Platz 3 und 4', ' is-third'],
                'final' => ['&#127942; Finale', ' is-final'],
            ];
            $koSchedHtml .= '<div class="mnc-ta-sched-wrap" id="mnc-ta-ko-sched" style="display:none;"><table class="mnc-ta-sched">'
                . '<thead><tr><th style="width:136px;">Datum</th><th colspan="3">Spieler A VS Spieler B</th><th style="width:72px;">Ergebnis</th><th>Location</th><th>Map/Arena</th><th style="width:68px;">Bild</th></tr></thead><tbody>';
            foreach ($stageOrder as $stKey => [$stLabel, $subCls]) {
                if (empty($byStage[$stKey])) {
                    continue;
                }
                $koSchedHtml .= '<tr class="mnc-ta-sched-sub' . $subCls . '"><td colspan="8">' . $stLabel . '</td></tr>';
                foreach ($byStage[$stKey] as $km) {
                    $koSchedHtml .= $renderAcpSchedRow($km, false);
                }
            }
            $koSchedHtml .= '</tbody></table></div>';
        }

        $phasePanel .= '<div class="mnc-ta-panel">'
            . '<div class="mnc-ta-head">'
            . '<span class="mnc-ta-tog" onclick="mncTaToggle(\'mnc-ta-ko-sched\',\'mnc-ta-ko-ico\')" title="K.o.-Spielplan auf-/zuklappen"><span class="mnc-ta-tog-box" id="mnc-ta-ko-ico">+</span><span>Ansicht KO System</span></span>'
            . '<a class="mnc-ta-wbtn" href="index.php?route=clan-tournaments&amp;tab=tournaments&amp;ko_edit=' . $id . '">&#9998; KO Runde bearbeiten</a></div>'
            . '<div class="mnc-ta-secbody" id="mnc-ta-ko-body">' . $koBracketHtml . $koSchedHtml . '</div>'
            . '<a class="mnc-ta-newbar" href="index.php?route=clan-tournaments&amp;tab=tournaments&amp;ko_edit=' . $id . '">KO Runde bearbeiten</a></div>';

        // Lightbox + 1-Klick Screenshot-Upload-Modal + Auf-/Zuklapp-Helfer
        $phasePanel .= '<div id="mnc-ta-lb" class="mnc-ta-modal-bg" onclick="this.classList.remove(\'is-open\')"><img id="mnc-ta-lb-img" class="mnc-ta-lb-img" src="" alt="Screenshot"></div>'
            . '<div id="mnc-ta-upmodal" class="mnc-ta-modal-bg" onclick="if(event.target===this)this.classList.remove(\'is-open\')">'
            . '<div class="mnc-ta-modal"><div class="mnc-ta-head"><span id="mnc-ta-up-title">Match-Screenshot hochladen</span><button type="button" onclick="document.getElementById(\'mnc-ta-upmodal\').classList.remove(\'is-open\')" style="background:transparent;border:none;color:#fff;font-size:18px;cursor:pointer;line-height:1;">&times;</button></div>'
            . '<form method="post" action="index.php?route=clan-tournaments" enctype="multipart/form-data" style="padding:14px;">'
            . '<input type="hidden" name="t_action" value="upload_match_screen">'
            . '<input type="hidden" name="tournament_id" value="' . $id . '">'
            . '<input type="hidden" id="mnc-ta-up-mid" name="match_id" value="0">'
            . '<p style="margin:0 0 10px;font-size:12.5px;color:#334155;">Wähle ein Screenshot-Bild (JPG, PNG, GIF, WebP) für diese Partie:</p>'
            . '<input type="file" name="screen_file" accept="image/*" required style="width:100%;margin-bottom:12px;">'
            . '<div style="display:flex;justify-content:flex-end;gap:8px;">'
            . '<button type="button" class="mnc-ta-pill" onclick="document.getElementById(\'mnc-ta-upmodal\').classList.remove(\'is-open\')">Abbrechen</button>'
            . '<button type="submit" class="mnc-ta-pill-add">Hochladen</button>'
            . '</div></form></div></div>'
            . '<script>function mncTaToggle(boxId,icoId){var el=document.getElementById(boxId),ic=document.getElementById(icoId);if(!el)return;var open=el.style.display==="none";el.style.display=open?"":"none";if(ic)ic.textContent=open?"\u2212":"+";}function mncTaOpenLb(s){var b=document.getElementById("mnc-ta-lb"),i=document.getElementById("mnc-ta-lb-img");if(b&&i){i.src=s;b.classList.add("is-open");}}function mncTaOpenUpload(mid,lbl){var b=document.getElementById("mnc-ta-upmodal"),inp=document.getElementById("mnc-ta-up-mid"),t=document.getElementById("mnc-ta-up-title");if(b&&inp){inp.value=String(mid);if(t)t.textContent="Screenshot: "+lbl;b.classList.add("is-open");}}</script>';

        // Dropdowns für Edit-Form
        $gameOpts = '<option value="0">Kein Spiel auswählen</option>';
        foreach ($games as $g) {
            $sel = (int)$t['game_id'] === (int)$g['id'] ? ' selected' : '';
            $gameOpts .= '<option value="' . (int)$g['id'] . '"' . $sel . '>' . $e($g['name']) . '</option>';
        }
        $locOpts = '<option value="0">-- Keine Vorbelegung --</option>';
        foreach ($locs as $l) {
            $sel = (int)$t['default_loc_id'] === (int)$l['id'] ? ' selected' : '';
            $locOpts .= '<option value="' . (int)$l['id'] . '"' . $sel . '>' . $e($l['name']) . '</option>';
        }
        $mapOpts = '<option value="0">-- Keine Vorbelegung --</option>';
        foreach ($maps as $m) {
            $sel = (int)$t['default_map_id'] === (int)$m['id'] ? ' selected' : '';
            $mapOpts .= '<option value="' . (int)$m['id'] . '"' . $sel . '>' . $e($m['name']) . '</option>';
        }
        $roleSelect = static function (string $name, string $cur) use ($e): string {
            $h = '<select name="' . $name . '">';
            foreach (TournamentService::roleOptions() as $rk => $rl) {
                $h .= '<option value="' . $e($rk) . '"' . ($cur === $rk ? ' selected' : '') . '>' . $e($rl) . '</option>';
            }
            return $h . '</select>';
        };
        $fmtDt = static fn(int $ts): string => $ts > 0 ? date('Y-m-d\TH:i', $ts) : '';

        // Aktuelle Banner-Vorschau
        $curBannerPreview = '';
        if ((string)$t['banner_file'] !== '' && TournamentService::hasImageFile('banners', (string)$t['banner_file'])) {
            $bUrl = self::acpImg(TournamentService::imageUrl('banners', (string)$t['banner_file']));
            $curBannerPreview = '<div style="margin-bottom:6px;"><img src="' . $e($bUrl) . '" alt="" style="max-width:460px;max-height:70px;height:auto;border-radius:5px;border:1px solid #cbd5e1;display:block;margin-bottom:4px;">'
                . '<label><input type="checkbox" name="banner_delete" value="1"> Grafik löschen?</label></div>';
        } elseif ((string)$t['banner_file'] !== '') {
            $curBannerPreview = '<div style="margin-bottom:6px;"><label><input type="checkbox" name="banner_delete" value="1"> Grafik löschen? (' . $e($t['banner_file']) . ')</label></div>';
        }

        $editInfo = '';
        if ((int)($t['edit_count'] ?? 0) > 0 || (int)($t['edited_at'] ?? 0) > 0) {
            $editInfo = '<tr><td colspan="2" style="text-align:center;font-size:11.5px;color:#64748b;background:#fafdfb;">'
                . (int)($t['edit_count'] ?? 0) . ' x editiert.'
                . ((int)($t['edited_at'] ?? 0) > 0 ? ' Zuletzt am ' . date('d.m.Y - H:i', (int)$t['edited_at']) : '')
                . ((string)($t['edited_by'] ?? '') !== '' ? ' von <strong>' . $e($t['edited_by']) . '</strong>' : '')
                . '</td></tr>';
        }

        $drawActionsInline = '<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">'
            . '<input type="datetime-local" name="draw_at" value="' . $fmtDt((int)($t['draw_at'] ?? 0)) . '" style="width:auto;min-width:200px;">'
            . '<button type="submit" form="mnc-ta-draw-run" class="mnc-ta-pill">Auslosung jetzt durchführen</button>'
            . (!empty($t['draw_done']) ? '<button type="submit" form="mnc-ta-draw-reset" class="mnc-ta-pill-del" onclick="return confirm(\'Auslosung wirklich zurücksetzen?\');">Auslosung löschen</button>' : '')
            . '</div>';

        $configForm = '<form id="mnc-ta-draw-run" method="post" action="index.php?route=clan-tournaments" style="display:none;"><input type="hidden" name="t_action" value="run_draw"><input type="hidden" name="tournament_id" value="' . $id . '"></form>'
            . '<form id="mnc-ta-draw-reset" method="post" action="index.php?route=clan-tournaments" style="display:none;"><input type="hidden" name="t_action" value="reset_draw"><input type="hidden" name="tournament_id" value="' . $id . '"></form>'
            . '<div class="mnc-ta-panel">'
            . '<div class="mnc-ta-head is-center"><span>Konfiguration</span></div>'
            . '<form method="post" action="index.php?route=clan-tournaments" enctype="multipart/form-data">'
            . '<input type="hidden" name="t_action" value="update_tournament">'
            . '<input type="hidden" name="tournament_id" value="' . $id . '">'
            . '<table class="mnc-ta-form">'
            . '<tr><td>Gameauswahl<span class="mnc-ta-desc">Für welches Game soll das Turnier sein?</span></td><td><select name="game_id">' . $gameOpts . '</select></td></tr>'
            . '<tr><td>Standard-Location / Server (optional)<span class="mnc-ta-desc">Wird automatisch in alle Spiele mit leerer Location eingetragen.</span></td><td><select name="default_loc_id">' . $locOpts . '</select></td></tr>'
            . '<tr><td>Standard-Map / Arena (optional)<span class="mnc-ta-desc">Wird automatisch in alle Spiele mit leerer Map eingetragen.</span></td><td><select name="default_map_id">' . $mapOpts . '</select></td></tr>'
            . '<tr><td>Titel<span class="mnc-ta-desc">Hier den Namen vom Turnier eintragen. Bsp. CSS Cup</span></td><td><input type="text" name="title" value="' . $e($t['title']) . '" required maxlength="140"></td></tr>'
            . '<tr><td>Bild<span class="mnc-ta-desc">optimal 480x80 Pixel:</span></td><td>' . $curBannerPreview . '<input type="file" name="banner_file" accept="image/*"></td></tr>'
            . '<tr><td>Teamanzahl<span class="mnc-ta-desc">Wie viele Spieler dürfen maximal in einem Team spielen</span></td><td><input type="number" name="max_team_players" value="' . (int)($t['max_team_players'] ?: 2) . '" min="1" max="32" style="width:120px;"></td></tr>'
            . '<tr><td>Team-Bewerbungen<span class="mnc-ta-desc">Dürfen sich User auf Team-Bewerbungen bewerben? Der Hauptbewerber kann dies deaktivieren.</span></td><td><label><input type="checkbox" name="allow_team_apps" value="1"' . (!empty($t['allow_team_apps']) ? ' checked' : '') . '> aktivieren</label></td></tr>'
            . '<tr><td>Runde(n)<span class="mnc-ta-desc">Wie viele Runden müssen gespielt werden. Bleibt dieses Feld leer, wird eine Runde angegeben.</span></td><td><input type="number" name="rounds_count" value="' . (int)($t['rounds_count'] ?: 1) . '" min="0" max="99" style="width:120px;"></td></tr>'
            . '<tr><td>Alter<span class="mnc-ta-desc">Min. Alter wer mitspielen darf.</span></td><td><input type="number" name="min_age" value="' . (int)($t['min_age'] ?? 0) . '" min="0" max="99" style="width:120px;"></td></tr>'
            . '<tr><td>Anmeldungsbeginn<span class="mnc-ta-desc">Ab wann dürfen sich die User für das Turnier anmelden?</span></td><td><input type="datetime-local" name="reg_start" value="' . $fmtDt((int)($t['reg_start'] ?? 0)) . '" style="width:auto;min-width:200px;"></td></tr>'
            . '<tr><td>Anmeldungsende<span class="mnc-ta-desc">Bis wann dürfen sich die User für das Turnier anmelden?</span></td><td><input type="datetime-local" name="reg_end" value="' . $fmtDt((int)($t['reg_end'] ?? 0)) . '" style="width:auto;min-width:200px;"></td></tr>'
            . '<tr><td>Status<span class="mnc-ta-desc">Ab welchem Status darf man sich bewerben?</span></td><td>' . $roleSelect('min_role_apply', (string)($t['min_role_apply'] ?? 'guest')) . '</td></tr>'
            . '<tr><td>Sichtbarkeit<span class="mnc-ta-desc">Ab welchem Status darf man das Turnier einsehen. Bitte nicht höher als den Status für Bewerbungen setzen.</span></td><td>' . $roleSelect('min_role_view', (string)($t['min_role_view'] ?? 'guest')) . '</td></tr>'
            . '<tr><td>Auslosung<span class="mnc-ta-desc">Wann soll die Auslosung automatisch starten?</span></td><td>' . $drawActionsInline . '</td></tr>'
            . '<tr><td>Info<span class="mnc-ta-desc">Infos für dieses Turnier</span></td><td><textarea name="info_text" rows="3">' . $e($t['info_text']) . '</textarea></td></tr>'
            . '<tr><td>Regeln<span class="mnc-ta-desc">Alle Regeln für dieses Turnier</span></td><td><textarea name="rules" rows="3">' . $e($t['rules']) . '</textarea></td></tr>'
            . '<tr><td>Gewinne<span class="mnc-ta-desc">Was kann man mit welchem Platz gewinnen</span></td><td><textarea name="prizes_text" rows="3">' . $e($t['prizes_text']) . '</textarea></td></tr>'
            . '<tr><td>Map<span class="mnc-ta-desc">Trage hier die Maps/Arenas ein die gespielt werden</span></td><td><textarea name="mapcycle_text" rows="2">' . $e($t['mapcycle_text']) . '</textarea></td></tr>'
            . '<tr><td>Spiel um Platz 3<span class="mnc-ta-desc">Soll um Platz 3 und 4 gespielt werden?</span></td><td><label><input type="checkbox" name="has_third_place" value="1"' . (!empty($t['has_third_place']) ? ' checked' : '') . '> aktivieren</label></td></tr>'
            . '<tr><td>Freigabe<span class="mnc-ta-desc">Müssen Bewerbungen von einem Admin freigeschaltet werden?</span></td><td><label><input type="checkbox" name="require_approval" value="1"' . (!empty($t['require_approval']) ? ' checked' : '') . '> aktivieren</label></td></tr>'
            . '<tr><td>Ergebnis eintragen<span class="mnc-ta-desc">Die Bewerber können die Ergebnisse selber eintragen.</span></td><td><label><input type="checkbox" name="allow_self_result" value="1"' . (!empty($t['allow_self_result']) ? ' checked' : '') . '> aktivieren</label></td></tr>'
            . '<tr><td>Screenshot hochladen<span class="mnc-ta-desc">Die Bewerber können die Screenshots selber hochladen.</span></td><td><label><input type="checkbox" name="allow_self_screen" value="1"' . (!empty($t['allow_self_screen']) ? ' checked' : '') . '> aktivieren</label></td></tr>'
            . '<tr><td>Turnier aktivieren<span class="mnc-ta-desc">Ohne einen Haken ist dieses Turnier nicht sichtbar</span></td><td><label><input type="checkbox" name="is_active" value="1"' . (!empty($t['is_active']) ? ' checked' : '') . '> aktivieren</label></td></tr>'
            . '<tr><td>Archivierung<span class="mnc-ta-desc">Bitte einen Haken setzen wenn das komplette Turnier abgeschlossen ist.</span></td><td><label><input type="checkbox" name="is_finished" value="1"' . (!empty($t['is_finished']) ? ' checked' : '') . '> aktivieren</label></td></tr>'
            . $editInfo
            . '</table>'
            . '<div class="mnc-ta-submit"><button type="submit" class="mnc-ta-btn-green">Speichern</button>'
            . '<a class="mnc-ta-pill" href="index.php?route=clan-tournaments&amp;tab=tournaments">Abbruch</a></div>'
            . '</form></div>';

        return $summaryPanel . $phasePanel . $configForm;
    }

    private static function renderGroupEditForm(Database $db, int $id): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $t = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournaments') . ' WHERE id = ? LIMIT 1', [$id]);
        if ($t === null) {
            return '<div class="mnc-alert mnc-alert-danger">Turnier nicht gefunden.</div>';
        }
        $entries = $db->fetchAll('SELECT id, participant_name, group_num FROM ' . $db->table('plug_tournament_entries') . ' WHERE tournament_id = ? ORDER BY id ASC', [$id]);
        $entryMap = [];
        foreach ($entries as $en) {
            $entryMap[(int)$en['id']] = (string)$en['participant_name'];
        }
        $locs = TournamentService::loadLocationsMap($db);
        $maps = TournamentService::loadMapsMap($db);
        $slots = TournamentService::decodeIntMap((string)($t['group_slots_json'] ?? ''));
        $activeG = TournamentService::decodeIntMap((string)($t['group_active_json'] ?? ''));
        $advancers = TournamentService::decodeIntMap((string)($t['group_advancers_json'] ?? ''));
        $maxG = !empty($t['has_round16']) ? 8 : 4;

        $entryOpts = static function (int $sel, ?array $limitIds = null) use ($entries, $entryMap, $e): string {
            $h = '<option value="0">Keine Auswahl</option>';
            if ($limitIds !== null && $limitIds !== []) {
                $ids = $limitIds;
                if ($sel > 0 && !in_array($sel, $ids, true)) {
                    $ids[] = $sel;
                }
                foreach ($ids as $eid) {
                    if (!isset($entryMap[$eid])) {
                        continue;
                    }
                    $h .= '<option value="' . $eid . '"' . ($eid === $sel ? ' selected' : '') . '>' . $e($entryMap[$eid]) . '</option>';
                }
                return $h;
            }
            foreach ($entries as $en) {
                $h .= '<option value="' . (int)$en['id'] . '"' . ((int)$en['id'] === $sel ? ' selected' : '') . '>' . $e($en['participant_name']) . '</option>';
            }
            return $h;
        };

        $groupMembers = [];
        $groupCards = '<div class="mnc-ta-ge-wrap"><div class="mnc-ta-ge-grid">';
        for ($g = 1; $g <= $maxG; $g++) {
            $gl = TournamentService::GROUP_LETTERS[$g] ?? (string)$g;
            $chk = !empty($activeG[$g]) ? ' checked' : '';
            $selRows = '';
            $groupMembers[$g] = [];
            for ($s = 1; $s <= 4; $s++) {
                $slotIdx = ($g - 1) * 4 + $s;
                $selEid = (int)($slots[$slotIdx] ?? 0);
                if ($selEid > 0) {
                    $groupMembers[$g][] = $selEid;
                }
                $isAdv = $advancers !== [] ? !empty($advancers[$slotIdx]) : ($s <= 2 && $selEid > 0);
                $sCls = $selEid > 0 ? ($isAdv ? ' is-win' : ' is-loss') : '';
                $selRows .= '<div class="mnc-ta-ge-row">'
                    . '<input type="checkbox" name="adv_slot_' . $slotIdx . '" value="1"' . ($isAdv ? ' checked' : '') . ' onchange="mncTaGeSlotColor(this)" title="Kommt weiter (grün) / scheidet aus (rot)">'
                    . '<select name="slot_' . $slotIdx . '" class="mnc-ta-sel' . $sCls . '">' . $entryOpts($selEid) . '</select>'
                    . '</div>';
            }
            $groupCards .= '<div class="mnc-ta-ge-card">'
                . '<label class="mnc-ta-ge-head"><input type="checkbox" name="active_g_' . $g . '" value="1"' . $chk . '><span>Gruppe ' . $e($gl) . '</span></label>'
                . '<div class="mnc-ta-ge-body">' . $selRows . '</div></div>';
        }
        $groupCards .= '</div></div>';

        // Vorrundenspiele gruppiert nach Gruppe A..H (1:1 wie Screenshot 21-43-52)
        $matches = $db->fetchAll('SELECT * FROM ' . $db->table('plug_tournament_matches') . " WHERE tournament_id = ? AND stage = 'group' ORDER BY group_num ASC, match_slot ASC, id ASC", [$id]);
        $byGroup = [];
        foreach ($matches as $m) {
            $byGroup[(int)$m['group_num']][] = $m;
        }

        $groupTablesHtml = '';
        foreach ($byGroup as $gNum => $gMatches) {
            $gl = TournamentService::GROUP_LETTERS[$gNum] ?? (string)$gNum;
            $gMembers = $groupMembers[$gNum] ?? [];
            $rowsHtml = '';
            foreach ($gMatches as $m) {
                $mid = (int)$m['id'];
                $dtVal = (int)($m['scheduled_at'] ?? 0) > 0 ? date('Y-m-d\TH:i', (int)$m['scheduled_at']) : '';
                $sa = (int)$m['score_a'];
                $sb = (int)$m['score_b'];
                $rated = !empty($m['is_rated']);
                $hasRes = $rated || ((string)$m['status'] === 'done') || ($sa + $sb > 0);
                $clsA = '';
                $clsB = '';
                if ($hasRes) {
                    if ($sa > $sb) {
                        $clsA = ' is-win';
                        $clsB = ' is-loss';
                    } elseif ($sb > $sa) {
                        $clsA = ' is-loss';
                        $clsB = ' is-win';
                    } else {
                        $clsA = ' is-draw';
                        $clsB = ' is-draw';
                    }
                }
                $lOpts = '<option value="0">Wahl Location</option>';
                foreach ($locs as $l) {
                    $lOpts .= '<option value="' . (int)$l['id'] . '"' . ((int)$m['location_id'] === (int)$l['id'] ? ' selected' : '') . '>' . $e($l['name']) . '</option>';
                }
                $mOpts = '<option value="0">Wahl Map</option>';
                foreach ($maps as $mp) {
                    $mOpts .= '<option value="' . (int)$mp['id'] . '"' . ((int)$m['map_id'] === (int)$mp['id'] ? ' selected' : '') . '>' . $e($mp['name']) . '</option>';
                }
                $rowsHtml .= '<tr data-ge-row="1">'
                    . '<td><input type="datetime-local" class="mnc-ta-ge-dt" name="m_dt[' . $mid . ']" value="' . $dtVal . '"></td>'
                    . '<td><select class="mnc-ta-sel' . $clsA . '" data-ge-a="1" name="m_a[' . $mid . ']">' . $entryOpts((int)$m['entry_a_id'], $gMembers) . '</select></td>'
                    . '<td style="width:28px;font-weight:800;font-size:11px;color:#0f172a;">VS</td>'
                    . '<td><select class="mnc-ta-sel' . $clsB . '" data-ge-b="1" name="m_b[' . $mid . ']">' . $entryOpts((int)$m['entry_b_id'], $gMembers) . '</select></td>'
                    . '<td><input type="text" inputmode="numeric" maxlength="5" class="mnc-ta-ge-score' . $clsA . '" data-ge-sa="1" name="m_sa[' . $mid . ']" value="' . $sa . '" oninput="this.value=this.value.replace(/[^0-9]/g,\'\');mncTaGeRowColor(this)"></td>'
                    . '<td><input type="text" inputmode="numeric" maxlength="5" class="mnc-ta-ge-score' . $clsB . '" data-ge-sb="1" name="m_sb[' . $mid . ']" value="' . $sb . '" oninput="this.value=this.value.replace(/[^0-9]/g,\'\');mncTaGeRowColor(this)"></td>'
                    . '<td><input type="checkbox" data-ge-w="1" name="m_rated[' . $mid . ']" value="1"' . ($rated ? ' checked' : '') . ' onchange="mncTaGeRowColor(this)" title="Spiel werten (Punkte berechnen)"></td>'
                    . '<td><select class="mnc-ta-sel is-plain" name="m_loc[' . $mid . ']">' . $lOpts . '</select></td>'
                    . '<td><select class="mnc-ta-sel is-plain" name="m_map[' . $mid . ']">' . $mOpts . '</select></td>'
                    . '</tr>';
            }
            $groupTablesHtml .= '<div class="mnc-ta-ge-subbar">Spielzeiten Gruppe ' . $e($gl) . '</div>'
                . '<div class="mnc-ta-ge-tblwrap"><table class="mnc-ta-ge-tbl">'
                . '<thead><tr><th style="width:21%;">Datum / Uhrzeit</th><th colspan="3" style="width:31%;">A vs B</th><th colspan="2" style="width:14%;">Ergebnis</th><th style="width:5%;" title="Wertung">W</th><th style="width:14%;">Location</th><th style="width:15%;">Map/Arena</th></tr></thead>'
                . '<tbody>' . $rowsHtml . '</tbody></table></div>';
        }
        if ($groupTablesHtml === '') {
            $groupTablesHtml = '<div style="padding:14px;text-align:center;" class="mnc-muted">Beim Speichern werden die Gruppenspiele für aktivierte Gruppen automatisch erzeugt.</div>';
        }

        $editInfo = '';
        if ((int)($t['edit_count'] ?? 0) > 0 || (int)($t['edited_at'] ?? 0) > 0) {
            $edCnt = max(1, (int)($t['edit_count'] ?? 0));
            $edAt = (int)($t['edited_at'] ?? 0) > 0 ? date('d.m.Y - H:i', (int)$t['edited_at']) : '–';
            $edBy = trim((string)($t['edited_by'] ?? '')) ?: 'Admin';
            $editInfo = '<div class="mnc-ta-ge-editinfo">' . $edCnt . ' x editiert. Zuletzt am ' . $e($edAt) . ' von ' . $e($edBy) . '</div>';
        }

        return '<div class="mnc-ta-panel">'
            . '<div class="mnc-ta-head is-center"><span>Turnier bearbeiten</span></div>'
            . '<form method="post" action="index.php?route=clan-tournaments">'
            . '<input type="hidden" name="t_action" value="save_groups">'
            . '<input type="hidden" name="tournament_id" value="' . $id . '">'
            . '<table class="mnc-ta-form">'
            . '<tr><td style="width:24%;">Punktevergabe<span class="mnc-ta-desc">Wie viele Punkte sollen die Teams/Player bei einem Sieg, Niederlage oder Unentschieden erhalten</span></td>'
            . '<td><div class="mnc-ta-ptsbox">'
            . '<div><label>Sieg</label><input type="number" name="point_win" value="' . (int)($t['point_win'] ?? 3) . '"></div>'
            . '<div><label>Unentschieden</label><input type="number" name="point_draw" value="' . (int)($t['point_draw'] ?? 1) . '"></div>'
            . '<div><label>Niederlage</label><input type="number" name="point_loss" value="' . (int)($t['point_loss'] ?? 0) . '"></div>'
            . '</div></td></tr>'
            . '<tr><td style="width:24%;vertical-align:top;">Gruppen bearbeiten<span class="mnc-ta-desc">Über den Dropdowns könnt ihr die Gruppen aktivieren und neben den Dropdowns bestimmt Ihr welcher Player/Team weiter kommt. Nach der Auswahl müsst Ihr speichern, erst dann sind die Dropdowns gefüllt bzw. muss es auch Bewerbungen geben.</span></td>'
            . '<td>' . $groupCards . '</td></tr>'
            . '</table>'
            . '<div style="background:var(--mnc-acp-surface-soft,#f5faf7);padding-top:2px;padding-bottom:8px;">' . $groupTablesHtml . '</div>'
            . $editInfo
            . '<div class="mnc-ta-submit"><button type="submit" class="mnc-ta-btn-green">speichern</button>'
            . '<a class="mnc-ta-pill" href="index.php?route=clan-tournaments&amp;tab=tournaments&amp;edit=' . $id . '">zurück zum Turnier</a></div>'
            . '</form></div>'
            . '<script>function mncTaGeSlotColor(cb){var s=cb.parentElement&&cb.parentElement.querySelector("select");if(!s)return;s.classList.remove("is-win","is-loss");if(s.value&&s.value!=="0"){s.classList.add(cb.checked?"is-win":"is-loss");}}function mncTaGeRowColor(el){var tr=el.closest("tr");if(!tr)return;var saEl=tr.querySelector("[data-ge-sa]"),sbEl=tr.querySelector("[data-ge-sb]"),aEl=tr.querySelector("[data-ge-a]"),bEl=tr.querySelector("[data-ge-b]"),wEl=tr.querySelector("[data-ge-w]");var sa=parseInt(saEl?saEl.value:"0",10)||0,sb=parseInt(sbEl?sbEl.value:"0",10)||0,rated=(wEl&&wEl.checked)||(sa+sb>0);[aEl,bEl,saEl,sbEl].forEach(function(n){if(n)n.classList.remove("is-win","is-loss","is-draw");});if(!rated)return;var ca=sa>sb?"is-win":(sb>sa?"is-loss":"is-draw"),cb=sb>sa?"is-win":(sa>sb?"is-loss":"is-draw");if(aEl)aEl.classList.add(ca);if(saEl)saEl.classList.add(ca);if(bEl)bEl.classList.add(cb);if(sbEl)sbEl.classList.add(cb);}</script>';
    }

    private static function renderKoEditForm(Database $db, int $id): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $t = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournaments') . ' WHERE id = ? LIMIT 1', [$id]);
        if ($t === null) {
            return '<div class="mnc-alert mnc-alert-danger">Turnier nicht gefunden.</div>';
        }
        $hasR16 = !empty($t['has_round16']);
        $hasThird = !empty($t['has_third_place']);
        TournamentService::ensureKoMatchSkeleton($db, $id, $hasR16, $hasThird, (int)($t['default_loc_id'] ?? 0), (int)($t['default_map_id'] ?? 0));
        $entries = $db->fetchAll('SELECT id, participant_name FROM ' . $db->table('plug_tournament_entries') . ' WHERE tournament_id = ? ORDER BY id ASC', [$id]);
        $entryMap = [];
        foreach ($entries as $en) {
            $entryMap[(int)$en['id']] = (string)$en['participant_name'];
        }
        $locs = TournamentService::loadLocationsMap($db);
        $maps = TournamentService::loadMapsMap($db);
        $matches = $db->fetchAll('SELECT * FROM ' . $db->table('plug_tournament_matches') . " WHERE tournament_id = ? AND stage != 'group' AND stage != 'league' ORDER BY round_num ASC, match_slot ASC, id ASC", [$id]);
        $byStage = [];
        foreach ($matches as $m) {
            $byStage[(string)($m['stage'] ?? 'ko')][] = $m;
        }

        // Auswahl-Kandidaten für die erste KO-Runde: bevorzugt weitergekommene/zugewiesene Teams, sonst alle
        $firstStage = ($hasR16 || !empty($byStage['r16'])) ? 'r16' : 'qf';
        $preferredIds = [];
        foreach ($byStage[$firstStage] ?? [] as $fm) {
            if ((int)$fm['entry_a_id'] > 0) {
                $preferredIds[(int)$fm['entry_a_id']] = true;
            }
            if ((int)$fm['entry_b_id'] > 0) {
                $preferredIds[(int)$fm['entry_b_id']] = true;
            }
        }
        $entryOpts = static function (int $sel) use ($entries, $entryMap, $preferredIds, $e): string {
            $h = '<option value="0">Keine Auswahl</option>';
            if (count($preferredIds) >= 2) {
                $shown = [];
                foreach (array_keys($preferredIds) as $pid) {
                    if (isset($entryMap[$pid])) {
                        $shown[$pid] = true;
                        $h .= '<option value="' . $pid . '"' . ($pid === $sel ? ' selected' : '') . '>' . $e($entryMap[$pid]) . '</option>';
                    }
                }
                foreach ($entries as $en) {
                    $eid = (int)$en['id'];
                    if (isset($shown[$eid])) {
                        continue;
                    }
                    $h .= '<option value="' . $eid . '"' . ($eid === $sel ? ' selected' : '') . '>' . $e($en['participant_name']) . '</option>';
                }
                return $h;
            }
            foreach ($entries as $en) {
                $h .= '<option value="' . (int)$en['id'] . '"' . ((int)$en['id'] === $sel ? ' selected' : '') . '>' . $e($en['participant_name']) . '</option>';
            }
            return $h;
        };

        // 1. Visueller 4-Spalten-KO-Turnierbaum (1. Runde editierbare Dropdowns, Folgerunden readonly – 1:1!)
        $renderBracketEditCard = static function (array $m, bool $editable, string $extraCls = '', string $subLbl = '', string $subCol = '') use ($entryMap, $entryOpts, $e): string {
            $mid = (int)$m['id'];
            $aId = (int)$m['entry_a_id'];
            $bId = (int)$m['entry_b_id'];
            $na = isset($entryMap[$aId]) ? $entryMap[$aId] : 'Noch offen';
            $nb = isset($entryMap[$bId]) ? $entryMap[$bId] : 'Noch offen';
            $tbdCls = (!$editable && $aId === 0 && $bId === 0 && $extraCls === '') ? ' is-tbd' : '';
            if ($editable) {
                $inner = '<div class="mnc-ta-ko-br-edit">'
                    . '<select name="k_a[' . $mid . ']" onchange="mncTaKoSyncName(' . $mid . ',\'a\',this)">' . $entryOpts($aId) . '</select>'
                    . '<select name="k_b[' . $mid . ']" onchange="mncTaKoSyncName(' . $mid . ',\'b\',this)">' . $entryOpts($bId) . '</select>'
                    . '</div>';
            } else {
                $inner = '<div class="mnc-ta-ko-br-edit">'
                    . '<input type="text" value="' . $e($na) . '" readonly>'
                    . '<input type="hidden" name="k_a[' . $mid . ']" value="' . $aId . '">'
                    . '<input type="text" value="' . $e($nb) . '" readonly>'
                    . '<input type="hidden" name="k_b[' . $mid . ']" value="' . $bId . '">'
                    . '</div>';
            }
            return ($subLbl !== '' ? '<div style="font-size:10px;font-weight:800;text-transform:uppercase;color:' . $subCol . ';margin-bottom:4px;">' . $subLbl . '</div>' : '')
                . '<div class="mnc-ta-br-match' . ($extraCls !== '' ? ' ' . $extraCls : '') . $tbdCls . '">' . $inner . '</div>';
        };

        $brCols = '';
        $stageDefs = [];
        if ($firstStage === 'r16') {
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
            $isFirst = ($sk === $firstStage);
            foreach ($byStage[$sk] ?? [] as $m) {
                $cards .= '<div class="mnc-ta-br-slot">' . $renderBracketEditCard($m, $isFirst) . '</div>';
            }
            $brCols .= '<div class="mnc-ta-br-col"><div class="mnc-ta-br-rhead">' . $e($label) . '</div><div class="mnc-ta-br-matches">' . $cards . '</div></div>';
        }
        $finMain = '';
        foreach ($byStage['final'] ?? [] as $fm) {
            $finMain .= $renderBracketEditCard($fm, false, 'is-final', '&#9733; Finale', '#b45309');
        }
        $thirdBlk = '';
        if ($hasThird && !empty($byStage['third'])) {
            foreach ($byStage['third'] as $tm) {
                $thirdBlk .= $renderBracketEditCard($tm, false, 'is-third', 'Platz 3 und 4', '#9a3412');
            }
            $thirdBlk = '<div class="mnc-ta-br-third">' . $thirdBlk . '</div>';
        }
        if ($finMain !== '' || $thirdBlk !== '') {
            $brCols .= '<div class="mnc-ta-br-col"><div class="mnc-ta-br-rhead is-final">&#127942; Finale</div><div class="mnc-ta-br-matches"><div class="mnc-ta-br-slot">' . $finMain . $thirdBlk . '</div></div></div>';
        }

        $toolbar = '<div class="mnc-ta-ko-toolbar">'
            . '<label class="mnc-ta-ko-tool"><input type="checkbox" checked disabled><span>' . ($firstStage === 'r16' ? 'Achtelfinale sperren' : 'Viertelfinale sperren') . '</span></label>'
            . '<label class="mnc-ta-ko-tool"><input type="checkbox" checked disabled><span>Kann nicht deaktiviert werden</span></label>'
            . '<label class="mnc-ta-ko-tool"><input type="checkbox" name="has_third_place" value="1"' . ($hasThird ? ' checked' : '') . '><span>Spiel um Platz 3</span></label>'
            . '<label class="mnc-ta-ko-tool"><input type="checkbox" checked disabled><span>Kann nicht deaktiviert werden</span></label>'
            . '</div>';

        $bracketArea = '<div class="mnc-ta-secbody">'
            . $toolbar
            . '<div class="mnc-ta-br-wrap"><div class="mnc-ta-br-rounds">' . $brCols . '</div></div>'
            . '</div>';

        // 2. Getrennte Spielplan-Tabellen je K.o.-Runde (1:1 wie Screenshot 21-53-56!)
        $stageOrder = [
            'r16'   => ['Spielplan Achtelfinale', ''],
            'qf'    => ['Spielplan Viertelfinale', ''],
            'sf'    => ['Spielplan Halbfinale', ''],
            'third' => ['Spielplan Platz 3 und 4', ' is-third'],
            'final' => ['&#127942; Spielplan Finale', ' is-final'],
        ];
        $schedTables = '';
        foreach ($stageOrder as $stKey => [$stLabel, $barCls]) {
            if (empty($byStage[$stKey])) {
                continue;
            }
            $rowsHtml = '';
            foreach ($byStage[$stKey] as $m) {
                $mid = (int)$m['id'];
                $aId = (int)$m['entry_a_id'];
                $bId = (int)$m['entry_b_id'];
                $na = isset($entryMap[$aId]) ? $entryMap[$aId] : 'Noch offen';
                $nb = isset($entryMap[$bId]) ? $entryMap[$bId] : 'Noch offen';
                $dtVal = (int)($m['scheduled_at'] ?? 0) > 0 ? date('Y-m-d\TH:i', (int)$m['scheduled_at']) : '';
                $sa = (int)$m['score_a'];
                $sb = (int)$m['score_b'];
                $hasRes = ((string)$m['status'] === 'done') || !empty($m['is_rated']) || ($sa + $sb > 0);
                $clsA = '';
                $clsB = '';
                if ($hasRes && $sa !== $sb) {
                    $clsA = $sa > $sb ? ' is-win' : ' is-loss';
                    $clsB = $sb > $sa ? ' is-win' : ' is-loss';
                }
                $lOpts = '<option value="0">Wahl Location</option>';
                foreach ($locs as $l) {
                    $lOpts .= '<option value="' . (int)$l['id'] . '"' . ((int)$m['location_id'] === (int)$l['id'] ? ' selected' : '') . '>' . $e($l['name']) . '</option>';
                }
                $mOpts = '<option value="0">Wahl Map</option>';
                foreach ($maps as $mp) {
                    $mOpts .= '<option value="' . (int)$mp['id'] . '"' . ((int)$m['map_id'] === (int)$mp['id'] ? ' selected' : '') . '>' . $e($mp['name']) . '</option>';
                }
                $rowsHtml .= '<tr>'
                    . '<td><input type="datetime-local" class="mnc-ta-ge-dt" name="k_dt[' . $mid . ']" value="' . $dtVal . '"></td>'
                    . '<td><input type="text" id="mnc-ko-na-' . $mid . '" class="mnc-ta-ko-ro' . ($aId === 0 ? ' is-tbd' : '') . $clsA . '" data-ko-a="1" value="' . $e($na) . '" readonly></td>'
                    . '<td style="width:28px;font-weight:800;font-size:11px;color:#0f172a;">VS</td>'
                    . '<td><input type="text" id="mnc-ko-nb-' . $mid . '" class="mnc-ta-ko-ro' . ($bId === 0 ? ' is-tbd' : '') . $clsB . '" data-ko-b="1" value="' . $e($nb) . '" readonly></td>'
                    . '<td><input type="text" inputmode="numeric" maxlength="5" class="mnc-ta-ge-score' . $clsA . '" data-ko-sa="1" name="k_sa[' . $mid . ']" value="' . $sa . '" oninput="this.value=this.value.replace(/[^0-9]/g,\'\');mncTaKoRowColor(this)"></td>'
                    . '<td><input type="text" inputmode="numeric" maxlength="5" class="mnc-ta-ge-score' . $clsB . '" data-ko-sb="1" name="k_sb[' . $mid . ']" value="' . $sb . '" oninput="this.value=this.value.replace(/[^0-9]/g,\'\');mncTaKoRowColor(this)"></td>'
                    . '<td><select class="mnc-ta-sel is-plain" name="k_loc[' . $mid . ']">' . $lOpts . '</select></td>'
                    . '<td><select class="mnc-ta-sel is-plain" name="k_map[' . $mid . ']">' . $mOpts . '</select></td>'
                    . '</tr>';
            }
            $schedTables .= '<div class="mnc-ta-ge-subbar' . $barCls . '">' . $stLabel . '</div>'
                . '<div class="mnc-ta-ge-tblwrap"><table class="mnc-ta-ge-tbl">'
                . '<thead><tr><th style="width:22%;">Datum / Uhrzeit</th><th colspan="3" style="width:32%;">A vs B</th><th colspan="2" style="width:14%;">Ergebnis</th><th style="width:16%;">Location</th><th style="width:16%;">Map/Arena</th></tr></thead>'
                . '<tbody>' . $rowsHtml . '</tbody></table></div>';
        }

        $editInfo = '';
        if ((int)($t['edit_count'] ?? 0) > 0 || (int)($t['edited_at'] ?? 0) > 0) {
            $edCnt = max(1, (int)($t['edit_count'] ?? 0));
            $edAt = (int)($t['edited_at'] ?? 0) > 0 ? date('d.m.Y - H:i', (int)$t['edited_at']) : '–';
            $edBy = trim((string)($t['edited_by'] ?? '')) ?: 'Admin';
            $editInfo = '<div class="mnc-ta-ge-editinfo">' . $edCnt . ' x editiert. Zuletzt am ' . $e($edAt) . ' von ' . $e($edBy) . '</div>';
        }

        return '<div class="mnc-ta-panel">'
            . '<div class="mnc-ta-head is-center"><span>KO Runde bearbeiten</span></div>'
            . '<form method="post" action="index.php?route=clan-tournaments">'
            . '<input type="hidden" name="t_action" value="save_ko">'
            . '<input type="hidden" name="tournament_id" value="' . $id . '">'
            . $bracketArea
            . '<div style="background:var(--mnc-acp-surface-soft,#f5faf7);padding-top:2px;padding-bottom:8px;">' . $schedTables . '</div>'
            . $editInfo
            . '<div class="mnc-ta-submit"><button type="submit" class="mnc-ta-btn-green">KO Runde speichern</button>'
            . '<a class="mnc-ta-pill" href="index.php?route=clan-tournaments&amp;tab=tournaments&amp;edit=' . $id . '">zurück zum Turnier</a></div>'
            . '</form></div>'
            . '<script>function mncTaKoSyncName(mid,side,sel){var inp=document.getElementById("mnc-ko-n"+side+"-"+mid);if(!inp)return;var txt=sel.value&&sel.value!=="0"?sel.options[sel.selectedIndex].text:"Noch offen";inp.value=txt;inp.classList.toggle("is-tbd",!sel.value||sel.value==="0");}function mncTaKoRowColor(el){var tr=el.closest("tr");if(!tr)return;var saEl=tr.querySelector("[data-ko-sa]"),sbEl=tr.querySelector("[data-ko-sb]"),aEl=tr.querySelector("[data-ko-a]"),bEl=tr.querySelector("[data-ko-b]");var sa=parseInt(saEl?saEl.value:"0",10)||0,sb=parseInt(sbEl?sbEl.value:"0",10)||0;[aEl,bEl,saEl,sbEl].forEach(function(n){if(n)n.classList.remove("is-win","is-loss");});if(sa===sb)return;var ca=sa>sb?"is-win":"is-loss",cb=sb>sa?"is-win":"is-loss";if(aEl)aEl.classList.add(ca);if(saEl)saEl.classList.add(ca);if(bEl)bEl.classList.add(cb);if(sbEl)sbEl.classList.add(cb);}</script>';
    }

    private static function renderFinishedDetail(Database $db, int $id): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $t = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournaments') . ' WHERE id = ? LIMIT 1', [$id]);
        if ($t === null) {
            return '<div class="mnc-alert mnc-alert-danger">Turnier nicht gefunden.</div>';
        }
        $games = TournamentService::loadGamesMap($db);
        $locs  = TournamentService::loadLocationsMap($db);
        $maps  = TournamentService::loadMapsMap($db);
        $entries = $db->fetchAll('SELECT * FROM ' . $db->table('plug_tournament_entries') . ' WHERE tournament_id = ? ORDER BY seed ASC, id ASC', [$id]);
        $matches = $db->fetchAll('SELECT * FROM ' . $db->table('plug_tournament_matches') . ' WHERE tournament_id = ? ORDER BY group_num ASC, round_num ASC, match_slot ASC, id ASC', [$id]);
        $entryMap = [];
        foreach ($entries as $en) {
            $entryMap[(int)$en['id']] = $en;
        }

        // 1. Kopfkarte: Turniermanager Einzelansicht (1:1 wie acp_turnier_alone_28.html!)
        $eTbl = $db->table('plug_tournament_entries');
        $pTbl = $db->table('plug_tournament_players');
        $actCnt = (int)($db->fetchValue("SELECT COUNT(*) FROM {$eTbl} WHERE tournament_id = ? AND is_active = 1 AND is_locked = 0", [$id]) ?? 0);
        $inactCnt = (int)($db->fetchValue("SELECT COUNT(*) FROM {$eTbl} WHERE tournament_id = ? AND is_active = 0 AND is_locked = 0", [$id]) ?? 0);
        $lckCnt = (int)($db->fetchValue("SELECT COUNT(*) FROM {$eTbl} WHERE tournament_id = ? AND is_locked = 1", [$id]) ?? 0);
        $totCnt = $actCnt + $inactCnt + $lckCnt;
        $teamSubLine = '';
        $teamAppRow = '';
        if (!empty($t['is_team_mode'])) {
            $pAppCnt = (int)($db->fetchValue("SELECT COUNT(*) FROM {$pTbl} WHERE tournament_id = ?", [$id]) ?? 0);
            $inlineTotal = 0;
            foreach ($entries as $en) {
                $inlineTotal += count(TournamentService::decodeStringList((string)($en['team_players_json'] ?? '')));
            }
            $maxPerTeam = max(0, (int)($t['max_team_players'] ?? 2) - 1);
            $maxAll = TournamentService::maxParticipantsFor($t) * $maxPerTeam;
            $teamSubLine = '<div style="font-size:12px;margin-top:2px;">' . $pAppCnt . ' / ' . $inlineTotal . ' / ' . $maxAll . ' eingetragene Spieler</div>';
            $teamAppRow = '<tr><td>Team-Bewerbungen</td><td>' . (!empty($t['allow_team_apps']) ? 'aktiv' : 'inaktiv') . '</td></tr>';
        }

        $summaryPanel = '<div class="mnc-ta-panel">'
            . '<div class="mnc-ta-head is-center"><span>Turniermanager Einzelansicht</span></div>'
            . '<table class="mnc-ta-sumtbl">'
            . '<tr><td>Mit oder ohne Vorrunde</td><td>' . (!empty($t['has_group_stage']) ? 'Mit Vorrunde' : 'Direkt KO System') . '</td></tr>'
            . '<tr><td>Teams oder Einzelspieler</td><td>' . (!empty($t['is_team_mode']) ? 'Team' : 'Einzelspieler') . '</td></tr>'
            . $teamAppRow
            . '<tr><td>Mit oder ohne Achtelfinale</td><td>' . (!empty($t['has_round16']) ? 'Mit Achtelfinale' : 'Ohne Achtelfinale') . '</td></tr>'
            . '<tr><td>Anzahl der Bewerber</td><td><a class="mnc-ta-link-clean" style="font-weight:700;" href="index.php?route=clan-tournaments&amp;tab=teams&amp;tid=' . $id . '">' . $actCnt . ' / ' . $inactCnt . ' / ' . $lckCnt . ' / ' . $totCnt . '</a>' . $teamSubLine . '</td></tr>'
            . '</table></div>';

        // Read-only Spielplan-Zeilenhelfer (mit Screenshot-Lightbox, ohne Upload-Button)
        $renderRoSchedRow = static function (array $m, bool $withPoints) use ($entryMap, $locs, $maps, $e): string {
            $aId = (int)$m['entry_a_id'];
            $bId = (int)$m['entry_b_id'];
            $na = isset($entryMap[$aId]) ? (string)$entryMap[$aId]['participant_name'] : 'Keine Angabe';
            $nb = isset($entryMap[$bId]) ? (string)$entryMap[$bId]['participant_name'] : 'Keine Angabe';
            $sa = (int)$m['score_a'];
            $sb = (int)$m['score_b'];
            $hasRes = ((string)$m['status'] === 'done') || !empty($m['is_rated']) || ($sa + $sb > 0);
            $aCol = '#1e293b';
            $bCol = '#1e293b';
            if ($hasRes) {
                if ($sa > $sb) {
                    $aCol = '#15803d';
                    $bCol = '#dc2626';
                } elseif ($sb > $sa) {
                    $aCol = '#dc2626';
                    $bCol = '#15803d';
                } else {
                    $aCol = '#c2410c';
                    $bCol = '#c2410c';
                }
            }
            $aHtml = $aId > 0
                ? '<a href="../index.php?route=tournaments&amp;view=applicant&amp;tid=' . $aId . '" target="_blank" rel="noopener" style="font-weight:700;color:' . $aCol . ';text-decoration:none;">' . $e($na) . '</a>'
                : '<span class="mnc-muted">Keine Angabe</span>';
            $bHtml = $bId > 0
                ? '<a href="../index.php?route=tournaments&amp;view=applicant&amp;tid=' . $bId . '" target="_blank" rel="noopener" style="font-weight:700;color:' . $bCol . ';text-decoration:none;">' . $e($nb) . '</a>'
                : '<span class="mnc-muted">Keine Angabe</span>';
            $resStr = $hasRes
                ? '<span style="color:' . $aCol . ';font-weight:800;">' . $sa . '</span><span style="color:#94a3b8;margin:0 3px;">:</span><span style="color:' . $bCol . ';font-weight:800;">' . $sb . '</span>'
                : '<span class="mnc-muted">x</span>';
            $ptsTd = $withPoints
                ? ('<td style="white-space:nowrap;">' . ($hasRes ? ((int)$m['points_a'] . ' : ' . (int)$m['points_b']) : '–') . '</td>')
                : '';
            $locObj = $locs[(int)($m['location_id'] ?? 0)] ?? null;
            $locStr = $locObj !== null ? ((string)$locObj['server_ip'] !== '' ? (string)$locObj['server_ip'] : (string)$locObj['name']) : '–';
            $mapObj = $maps[(int)($m['map_id'] ?? 0)] ?? null;
            $mapStr = $mapObj !== null ? (string)$mapObj['name'] : '–';
            $ts = (int)($m['scheduled_at'] ?? 0);
            if ($ts > 0) {
                $wdMap = ['So.', 'Mo.', 'Di.', 'Mi.', 'Do.', 'Fr.', 'Sa.'];
                $dateDisp = $wdMap[(int)date('w', $ts)] . ' ' . date('d.m.Y H:i', $ts);
            } else {
                $dateDisp = 'Keine Angabe';
            }
            $scrFile = trim((string)($m['screen_file'] ?? ''));
            $bildBtn = ($scrFile !== '' && TournamentService::hasImageFile('screens', $scrFile))
                ? '<button type="button" class="mnc-ta-ico-btn" style="border:none;background:transparent;cursor:pointer;" onclick="mncTaOpenLb(\'' . $e(self::acpImg(TournamentService::imageUrl('screens', $scrFile))) . '\')" title="Screenshot ansehen">' . Icons::svg('image', 15) . '</button>'
                : '<span class="mnc-muted">–</span>';
            return '<tr>'
                . '<td style="white-space:nowrap;font-size:11px;color:#475569;">' . $e($dateDisp) . '</td>'
                . '<td style="text-align:right;width:18%;">' . $aHtml . '</td>'
                . '<td style="width:26px;color:#64748b;font-weight:700;font-size:10.5px;">VS</td>'
                . '<td style="text-align:left;width:18%;">' . $bHtml . '</td>'
                . '<td style="white-space:nowrap;">' . $resStr . '</td>'
                . $ptsTd
                . '<td style="font-size:11px;font-weight:700;">' . $e($locStr) . '</td>'
                . '<td style="font-size:11px;font-weight:600;">' . $e($mapStr) . '</td>'
                . '<td style="white-space:nowrap;">' . $bildBtn . '</td>'
                . '</tr>';
        };

        // 2. Ansicht Vorrunde / Gruppenansicht (Gruppen A–H inkl. deaktivierter Gruppen + kompletter Vorrunden-Spielplan!)
        $phasePanels = '';
        if (!empty($t['has_group_stage'])) {
            $standings = TournamentService::computeGroupStandings($t, $entries, $matches);
            $pWin  = (int)($t['point_win'] ?? 3);
            $pDraw = (int)($t['point_draw'] ?? 1);
            $pLoss = (int)($t['point_loss'] ?? 0);
            $gBody = '<div class="mnc-ta-secbody">';
            $gBody .= '<div class="mnc-ta-legend">'
                . '<span class="mnc-ta-leg is-win">&#9679; Sieg: ' . $pWin . ' Punkte</span>'
                . '<span class="mnc-ta-leg">&#9679; Unentschieden: ' . $pDraw . ' Punkte</span>'
                . '<span class="mnc-ta-leg is-loss">&#9679; Niederlage: ' . $pLoss . ' Punkte</span>'
                . '</div>';
            $gBody .= '<div class="mnc-ta-grpgrid4">';
            for ($gNum = 1; $gNum <= 8; $gNum++) {
                $gl = TournamentService::GROUP_LETTERS[$gNum] ?? (string)$gNum;
                $rows = $standings[$gNum] ?? [];
                $gBody .= '<div class="mnc-ta-gcard"><div class="mnc-ta-gcard-h">Gruppe ' . $e($gl) . '</div>';
                if ($rows !== []) {
                    $gBody .= '<table class="mnc-ta-gtbl"><thead><tr><th style="width:30px;text-align:center;">Platz</th><th>Name</th><th style="width:26px;text-align:center;">P</th><th style="width:42px;text-align:center;">SP</th><th style="width:28px;text-align:center;">V</th></tr></thead><tbody>';
                    $pos = 1;
                    foreach ($rows as $r) {
                        $cls = ($pos <= 2) ? 'is-adv' : 'is-out';
                        $gBody .= '<tr class="' . $cls . '">'
                            . '<td style="text-align:center;"><span class="mnc-ta-pbadge ' . $cls . '">' . $pos++ . '</span></td>'
                            . '<td style="font-weight:700;"><a href="index.php?route=clan-tournaments&amp;tab=teams&amp;edit_entry=' . $r['entry_id'] . '" style="color:inherit;text-decoration:none;">' . $e($r['name']) . '</a></td>'
                            . '<td style="text-align:center;"><span class="mnc-ta-ptpill ' . $cls . '">' . $r['points'] . '</span></td>'
                            . '<td style="text-align:center;white-space:nowrap;font-size:10.5px;">' . $r['wins'] . '/' . $r['losses'] . '/' . $r['draws'] . '</td>'
                            . '<td style="text-align:center;font-size:10.5px;">' . $r['diff'] . '</td></tr>';
                    }
                    $gBody .= '</tbody></table>';
                } else {
                    $gBody .= '<div class="mnc-ta-gcard-deact">deaktiviert</div>';
                }
                $gBody .= '</div>';
            }
            $gBody .= '</div>';

            $grpMatches = array_values(array_filter($matches, static fn(array $m): bool => (string)($m['stage'] ?? '') === 'group'));
            if ($grpMatches !== []) {
                $gBody .= '<div class="mnc-ta-sched-wrap"><table class="mnc-ta-sched">'
                    . '<thead><tr><th style="width:136px;">Datum</th><th colspan="3">Spieler A VS Spieler B</th><th style="width:72px;">Ergebnis</th><th style="width:60px;">Punkte</th><th>Location</th><th>Map/Arena</th><th style="width:52px;">Bild</th></tr></thead><tbody>';
                $lastG = 0;
                foreach ($grpMatches as $gm) {
                    $gn = (int)$gm['group_num'];
                    if ($gn !== $lastG) {
                        $gl = TournamentService::GROUP_LETTERS[$gn] ?? (string)$gn;
                        $gBody .= '<tr class="mnc-ta-sched-sub"><td colspan="9">Spielplan Gruppe ' . $e($gl) . '</td></tr>';
                        $lastG = $gn;
                    }
                    $gBody .= $renderRoSchedRow($gm, true);
                }
                $gBody .= '</tbody></table></div>';
            }
            $gBody .= '</div>';
            $phasePanels .= '<div class="mnc-ta-panel"><div class="mnc-ta-head"><span>Ansicht Vorrunde / Gruppenansicht</span></div>' . $gBody . '</div>';
        }

        // 3. Ansicht KO System (visueller K.o.-Turnierbaum + kompletter K.o.-Spielplan offen)
        $koMatches = array_values(array_filter($matches, static fn(array $m): bool => (string)($m['stage'] ?? 'ko') !== 'group' && (string)($m['stage'] ?? '') !== 'league'));
        $byStage = [];
        foreach ($koMatches as $km) {
            $byStage[(string)($km['stage'] ?? 'ko')][] = $km;
        }
        $renderRoCard = static function (array $m, string $extraCls = '', string $subLbl = '', string $subColor = '') use ($entryMap, $e): string {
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
            $flagA = $enA !== null ? Flags::svg((string)($enA['country'] ?? 'DE'), 14) : '<span class="mnc-ta-tbd">x</span>';
            $flagB = $enB !== null ? Flags::svg((string)($enB['country'] ?? 'DE'), 14) : '<span class="mnc-ta-tbd">x</span>';
            $linkA = $aId > 0 ? '<a href="../index.php?route=tournaments&amp;view=applicant&amp;tid=' . $aId . '" target="_blank" rel="noopener">' . $e($nameA) . '</a>' : '<span class="mnc-ta-tbd">' . $e($nameA) . '</span>';
            $linkB = $bId > 0 ? '<a href="../index.php?route=tournaments&amp;view=applicant&amp;tid=' . $bId . '" target="_blank" rel="noopener">' . $e($nameB) . '</a>' : '<span class="mnc-ta-tbd">' . $e($nameB) . '</span>';
            return ($subLbl !== '' ? '<div style="font-size:10px;font-weight:800;text-transform:uppercase;color:' . $subColor . ';margin-bottom:4px;">' . $subLbl . '</div>' : '')
                . '<div class="mnc-ta-br-match' . ($extraCls !== '' ? ' ' . $extraCls : '') . '">'
                . '<div class="mnc-ta-br-team' . ($win > 0 && $win === $aId ? ' is-win' : '') . '"><span class="mnc-ta-br-tleft">' . $flagA . $linkA . '</span><span class="mnc-ta-br-score">' . $sa . '</span></div>'
                . '<div class="mnc-ta-br-team' . ($win > 0 && $win === $bId ? ' is-win' : '') . '"><span class="mnc-ta-br-tleft">' . $flagB . $linkB . '</span><span class="mnc-ta-br-score">' . $sb . '</span></div>'
                . '</div>';
        };
        $brCols = '';
        $stageDefs = [];
        if (!empty($byStage['r16'])) {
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
            foreach ($byStage[$sk] as $m) {
                $cards .= '<div class="mnc-ta-br-slot">' . $renderRoCard($m) . '</div>';
            }
            $brCols .= '<div class="mnc-ta-br-col"><div class="mnc-ta-br-rhead">' . $e($label) . '</div><div class="mnc-ta-br-matches">' . $cards . '</div></div>';
        }
        $finMain = '';
        foreach ($byStage['final'] ?? [] as $fm) {
            $finMain .= $renderRoCard($fm, 'is-final', '&#9733; Finale', '#b45309');
        }
        $thirdBlk = '';
        if (!empty($t['has_third_place']) && !empty($byStage['third'])) {
            foreach ($byStage['third'] as $tm) {
                $thirdBlk .= $renderRoCard($tm, 'is-third', 'Platz 3 und 4', '#9a3412');
            }
            $thirdBlk = '<div class="mnc-ta-br-third">' . $thirdBlk . '</div>';
        }
        if ($finMain !== '' || $thirdBlk !== '') {
            $brCols .= '<div class="mnc-ta-br-col"><div class="mnc-ta-br-rhead is-final">&#127942; Finale</div><div class="mnc-ta-br-matches"><div class="mnc-ta-br-slot">' . $finMain . $thirdBlk . '</div></div></div>';
        }
        $koSchedHtml = '';
        if ($koMatches !== []) {
            $stageOrder = [
                'r16'   => ['Achtelfinale', ''],
                'qf'    => ['Viertelfinale', ''],
                'sf'    => ['Halbfinale', ''],
                'third' => ['Platz 3 und 4', ' is-third'],
                'final' => ['&#127942; Finale', ' is-final'],
            ];
            $koSchedHtml .= '<div class="mnc-ta-sched-wrap"><table class="mnc-ta-sched">'
                . '<thead><tr><th style="width:136px;">Datum</th><th colspan="3">Spieler A VS Spieler B</th><th style="width:72px;">Ergebnis</th><th>Location</th><th>Map/Arena</th><th style="width:52px;">Bild</th></tr></thead><tbody>';
            foreach ($stageOrder as $stKey => [$stLabel, $subCls]) {
                if (empty($byStage[$stKey])) {
                    continue;
                }
                $koSchedHtml .= '<tr class="mnc-ta-sched-sub' . $subCls . '"><td colspan="8">' . $stLabel . '</td></tr>';
                foreach ($byStage[$stKey] as $km) {
                    $koSchedHtml .= $renderRoSchedRow($km, false);
                }
            }
            $koSchedHtml .= '</tbody></table></div>';
        }
        $koBody = '<div class="mnc-ta-secbody">'
            . ($brCols !== '' ? '<div class="mnc-ta-br-wrap"><div class="mnc-ta-br-rounds">' . $brCols . '</div></div>' : '<p class="mnc-muted" style="margin:0;text-align:center;">Keine KO-Runden vorhanden.</p>')
            . $koSchedHtml . '</div>';
        $phasePanels .= '<div class="mnc-ta-panel"><div class="mnc-ta-head"><span>Ansicht KO System</span></div>' . $koBody . '</div>';

        // 4. Panel Konfiguration (Read-only 1:1 wie acp_turnier_alone_28.html!)
        $gObj = $games[(int)($t['game_id'] ?? 0)] ?? null;
        $gName = $gObj !== null ? (string)$gObj['name'] : ((string)$t['game'] ?: '–');
        $gImg = self::acpImg(TournamentService::imageUrl('games', $gObj !== null ? (string)$gObj['image_file'] : '', $gName));
        $bFile = trim((string)($t['banner_file'] ?? ''));
        $bannerHtml = ($bFile !== '' && TournamentService::hasImageFile('banners', $bFile))
            ? '<img src="' . $e(self::acpImg(TournamentService::imageUrl('banners', $bFile))) . '" alt="' . $e($t['title']) . '" style="max-width:480px;max-height:80px;border-radius:4px;">'
            : '<span class="mnc-muted">Keine Angabe</span>';
        $fmtTs = static fn(int $ts): string => $ts > 0 ? date('d.m.Y H:i', $ts) : 'Keine Angabe';
        $bbOrNone = static fn(string $txt): string => trim($txt) !== '' ? Bbcode::toHtml($txt) : '<span class="mnc-muted">Keine</span>';

        $cfgPanel = '<div class="mnc-ta-panel">'
            . '<div class="mnc-ta-head is-center"><span>Konfiguration</span></div>'
            . '<div style="padding:10px 12px 4px;background:var(--mnc-acp-surface-soft,#f5faf7);"><table class="mnc-ta-meta2x2">'
            . '<tr><td class="is-lbl">Teamanzahl</td><td>' . (int)($t['max_team_players'] ?: 1) . '</td><td class="is-lbl">Alter</td><td>' . ((int)($t['min_age'] ?? 0) > 0 ? (int)$t['min_age'] : 'Keine Angabe') . '</td></tr>'
            . '<tr><td class="is-lbl">Anmeldungsbeginn</td><td>' . $e($fmtTs((int)($t['reg_start'] ?? 0))) . '</td><td class="is-lbl">Anmeldungsende</td><td>' . $e($fmtTs((int)($t['reg_end'] ?? 0))) . '</td></tr>'
            . '</table></div>'
            . '<table class="mnc-ta-sumtbl">'
            . '<tr><td>Gameauswahl</td><td><img src="' . $e($gImg) . '" alt="' . $e($gName) . '" style="width:16px;height:16px;object-fit:contain;vertical-align:middle;margin-right:6px;">' . $e($gName) . '</td></tr>'
            . '<tr><td>Titel</td><td>' . $e($t['title']) . '</td></tr>'
            . '<tr><td>Bild zum Titel. Optimal 480x60 Pixel</td><td>' . $bannerHtml . '</td></tr>'
            . '<tr><td>Runde(n)</td><td>' . ((int)($t['rounds_count'] ?? 0) > 0 ? (int)$t['rounds_count'] : 'Keine Angabe') . '</td></tr>'
            . '<tr><td>Status</td><td>' . $e(TournamentService::roleLabel((string)($t['min_role_apply'] ?? 'guest'))) . '</td></tr>'
            . '<tr><td>Auslosung</td><td>' . (!empty($t['draw_done']) ? 'Die Auslosung wurde durchgeführt' : 'Noch nicht durchgeführt') . '</td></tr>'
            . '<tr><td>Info</td><td style="font-weight:400;">' . $bbOrNone((string)($t['info_text'] ?? '')) . '</td></tr>'
            . '<tr><td>Regeln</td><td style="font-weight:400;">' . $bbOrNone((string)($t['rules'] ?? '')) . '</td></tr>'
            . '<tr><td>Gewinne</td><td style="font-weight:400;">' . $bbOrNone((string)($t['prizes_text'] ?? '')) . '</td></tr>'
            . '<tr><td>Map</td><td style="font-weight:400;">' . $bbOrNone((string)($t['mapcycle_text'] ?? '')) . '</td></tr>'
            . '<tr><td>Freigabe</td><td>' . (!empty($t['require_approval']) ? 'Bewerber müssen freigegeben werden' : 'Bewerber müssen nicht freigegeben werden') . '</td></tr>'
            . '<tr><td>Turnier aktivieren</td><td>' . (!empty($t['is_active']) ? 'Aktiviert' : 'Deaktiviert') . '</td></tr>'
            . '</table>'
            . '<div class="mnc-ta-submit">'
            . '<form method="post" action="index.php?route=clan-tournaments" style="display:inline;"><input type="hidden" name="t_action" value="reactivate"><input type="hidden" name="tournament_id" value="' . $id . '"><button type="submit" class="mnc-ta-btn-green">Turnier wieder zum editieren aktivieren</button></form>'
            . '<a class="mnc-ta-pill" href="index.php?route=clan-tournaments&amp;tab=tournaments">zurück</a>'
            . '</div></div>'
            . '<div id="mnc-ta-lb" class="mnc-ta-modal-bg" onclick="this.classList.remove(\'is-open\')"><img id="mnc-ta-lb-img" class="mnc-ta-lb-img" src="" alt="Screenshot"></div>'
            . '<script>function mncTaOpenLb(s){var b=document.getElementById("mnc-ta-lb"),i=document.getElementById("mnc-ta-lb-img");if(b&&i){i.src=s;b.classList.add("is-open");}}</script>';

        return $summaryPanel . $phasePanels . $cfgPanel;
    }

    private static function renderDeleteConfirm(Database $db, int $id): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $t = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournaments') . ' WHERE id = ? LIMIT 1', [$id]);
        if ($t === null) {
            return '<div class="mnc-alert mnc-alert-danger">Turnier nicht gefunden.</div>';
        }
        $others = $db->fetchAll('SELECT id, title FROM ' . $db->table('plug_tournaments') . ' WHERE id != ? ORDER BY id DESC', [$id]);
        $swapOpts = '<option value="0">Bewerber mit löschen (kein Swap)</option>';
        foreach ($others as $ot) {
            $swapOpts .= '<option value="' . (int)$ot['id'] . '">Bewerber verschieben nach: ' . $e($ot['title']) . '</option>';
        }
        return '<div class="mnc-ta-panel">'
            . '<div class="mnc-ta-head"><span>Löschung bestätigen: ' . $e($t['title']) . '</span></div>'
            . '<form method="post" action="index.php?route=clan-tournaments">'
            . '<input type="hidden" name="t_action" value="delete">'
            . '<input type="hidden" name="tournament_id" value="' . $id . '">'
            . '<table class="mnc-ta-form">'
            . '<tr><td>Warnung</td><td>Soll das Turnier <strong>' . $e($t['title']) . '</strong> wirklich gelöscht werden?</td></tr>'
            . '<tr><td>Optional: Bewerber swappen</td><td><select name="swap_target_id">' . $swapOpts . '</select></td></tr>'
            . '</table>'
            . '<div class="mnc-ta-submit"><button type="submit" class="mnc-ta-pill-del" style="padding:7px 18px;">Ja, endgültig löschen</button>'
            . '<a class="mnc-ta-pill" href="index.php?route=clan-tournaments&amp;tab=tournaments">Nein, abbrechen</a></div></form></div>';
    }

    // =========================================================================
    // TAB 2: TEAMS & SPIELER
    // =========================================================================

    private static function renderTeamsTab(Request $request, AdminApp $admin, array $cfg): string
    {
        $db = $admin->app()->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $editEntry = $request->getInt('edit_entry', 0);
        $mailEntry = $request->getInt('mail_entry', 0);
        if ($editEntry > 0) {
            return self::renderEditEntryForm($db, $editEntry);
        }
        if ($mailEntry > 0) {
            return self::renderEntryMailForm($db, $mailEntry);
        }

        $filterTid = $request->getInt('tid', 0);
        $playerTid = $request->getInt('player_tid', 0);
        $searchEntryId = $request->getInt('search_entry_id', 0);
        $searchPlayerId = $request->getInt('search_player_id', 0);
        $eTbl = $db->table('plug_tournament_entries');
        $tTbl = $db->table('plug_tournaments');
        $pTbl = $db->table('plug_tournament_players');
        $sc = $admin->app()->statusColors();

        // Beide Header-Dropdowns (1. Turniere mit Mitspieler-Bewerbungen, 2. Alle Turniere)
        $allTourneys = $db->fetchAll("SELECT id, title FROM {$tTbl} ORDER BY id ASC");
        $pTourneyCounts = [];
        foreach ($db->fetchAll("SELECT tournament_id, COUNT(*) AS cnt FROM {$pTbl} GROUP BY tournament_id") as $ptc) {
            $pTourneyCounts[(int)$ptc['tournament_id']] = (int)$ptc['cnt'];
        }
        $pTourneyOpts = '<option value="0">Keine Auswahl</option>';
        $tOpts = '<option value="0">Keine Auswahl</option>';
        foreach ($allTourneys as $at) {
            $atid = (int)$at['id'];
            if (!empty($pTourneyCounts[$atid])) {
                $pTourneyOpts .= '<option value="' . $atid . '"' . ($playerTid === $atid ? ' selected' : '') . '>' . $e($at['title']) . ' (' . $pTourneyCounts[$atid] . ')</option>';
            }
            $tOpts .= '<option value="' . $atid . '"' . ($filterTid === $atid ? ' selected' : '') . '>' . $e($at['title']) . '</option>';
        }

        $isPlayerMode = ($playerTid > 0 || $searchPlayerId > 0);
        $perPage = 40;
        $page = max(1, $request->getInt('page', 1));
        $offset = ($page - 1) * $perPage;
        $tbody = '';
        $total = 0;
        $pagerUrl = 'index.php?route=clan-tournaments&amp;tab=teams';

        if ($isPlayerMode) {
            $pWhere = ['1=1'];
            $pParams = [];
            if ($playerTid > 0) {
                $pWhere[] = 'p.tournament_id = ?';
                $pParams[] = $playerTid;
                $pagerUrl .= '&amp;player_tid=' . $playerTid;
            }
            if ($searchPlayerId > 0) {
                $pWhere[] = 'p.id = ?';
                $pParams[] = $searchPlayerId;
                $pagerUrl .= '&amp;search_player_id=' . $searchPlayerId;
            }
            $pWhereSql = implode(' AND ', $pWhere);
            $total = (int)($db->fetchValue("SELECT COUNT(*) FROM {$pTbl} p WHERE {$pWhereSql}", $pParams) ?? 0);
            $pRows = $db->fetchAll(
                "SELECT p.*, t.title AS t_title, e.participant_name AS team_name
                 FROM {$pTbl} p
                 LEFT JOIN {$tTbl} t ON t.id = p.tournament_id
                 LEFT JOIN {$eTbl} e ON e.id = p.entry_id
                 WHERE {$pWhereSql}
                 ORDER BY p.id ASC LIMIT {$perPage} OFFSET {$offset}",
                $pParams
            );
            $nr = $offset + 1;
            foreach ($pRows as $pr) {
                $pid = (int)$pr['id'];
                $uid = (int)($pr['user_id'] ?? 0);
                $pDisp = trim((string)($pr['nick'] ?: $pr['name']));
                $teamNote = trim((string)($pr['team_name'] ?? '')) !== '' ? ' <span style="font-size:11px;color:#64748b;">(' . $e($pr['team_name']) . ')</span>' : '';
                $regUser = $uid > 0 ? '<span style="color:#16a34a;font-weight:700;">Ja</span>' : '<span style="color:#dc2626;font-weight:700;">Nein</span>';
                $aktivHtml = !empty($pr['is_locked'])
                    ? '<span style="color:#dc2626;font-weight:700;">Gesperrt</span>'
                    : (!empty($pr['is_active']) ? '<span style="color:#16a34a;font-weight:700;">Ja</span>' : '<span style="color:#dc2626;font-weight:700;">Nein</span>');
                $tbody .= '<tr>'
                    . '<td>' . $nr++ . '</td>'
                    . '<td><strong>' . $e($pDisp) . '</strong>' . $teamNote . '</td>'
                    . '<td>' . $regUser . '</td>'
                    . '<td>' . $e($pr['t_title'] ?: '–') . '</td>'
                    . '<td>' . $aktivHtml . '</td>'
                    . '<td style="white-space:nowrap;">' . ((int)$pr['created_at'] > 0 ? date('d.m.Y - H:i', (int)$pr['created_at']) : '–') . '</td>'
                    . '<td style="white-space:nowrap;">'
                    . '<form method="post" action="index.php?route=clan-tournaments" style="display:inline;" onsubmit="return confirm(\'Mitspieler wirklich löschen?\');"><input type="hidden" name="t_action" value="remove_player"><input type="hidden" name="player_id" value="' . $pid . '"><button type="submit" class="mnc-ta-ico-delbtn" title="Mitspieler löschen">' . Icons::svg('delete-circle', 16) . '</button></form> '
                    . '<a class="mnc-ta-ico-btn" href="../index.php?route=tournaments&amp;view=player&amp;pid=' . $pid . '" target="_blank" rel="noopener" title="Mitspieler ansehen">' . Icons::svg('eye', 16) . '</a>'
                    . '</td></tr>';
            }
            if ($tbody === '') {
                $tbody = '<tr><td colspan="7" class="mnc-muted" style="text-align:center;padding:16px;">Kein Teammitglied gefunden.</td></tr>';
            }
        } else {
            $where = ['1=1'];
            $params = [];
            if ($filterTid > 0) {
                $where[] = 'e.tournament_id = ?';
                $params[] = $filterTid;
                $pagerUrl .= '&amp;tid=' . $filterTid;
            }
            if ($searchEntryId > 0) {
                $where[] = 'e.id = ?';
                $params[] = $searchEntryId;
            }
            $whereSql = implode(' AND ', $where);
            $total = (int)($db->fetchValue("SELECT COUNT(*) FROM {$eTbl} e WHERE {$whereSql}", $params) ?? 0);
            $rows = $db->fetchAll(
                "SELECT e.*, t.title AS t_title, t.is_team_mode, t.max_team_players
                 FROM {$eTbl} e
                 LEFT JOIN {$tTbl} t ON t.id = e.tournament_id
                 WHERE {$whereSql}
                 ORDER BY e.id ASC LIMIT {$perPage} OFFSET {$offset}",
                $params
            );
            $uMap = [];
            $uIds = array_values(array_unique(array_filter(array_map(static fn(array $r): int => (int)$r['user_id'], $rows))));
            if ($uIds !== []) {
                $ph = implode(',', array_fill(0, count($uIds), '?'));
                foreach ($db->fetchAll('SELECT id, username, role_slug, is_main_admin FROM ' . $db->table('users') . " WHERE id IN ({$ph})", $uIds) as $ur) {
                    $uMap[(int)$ur['id']] = $ur;
                }
            }
            $pAppCounts = [];
            $eIds = array_map(static fn(array $r): int => (int)$r['id'], $rows);
            if ($eIds !== []) {
                $ph = implode(',', array_fill(0, count($eIds), '?'));
                foreach ($db->fetchAll("SELECT entry_id, COUNT(*) AS cnt FROM {$pTbl} WHERE entry_id IN ({$ph}) GROUP BY entry_id", $eIds) as $pc) {
                    $pAppCounts[(int)$pc['entry_id']] = (int)$pc['cnt'];
                }
            }

            $nr = $offset + 1;
            foreach ($rows as $r) {
                $eid = (int)$r['id'];
                $uid = (int)($r['user_id'] ?? 0);
                $nameHtml = $e($r['participant_name']);
                if ($uid > 0 && isset($uMap[$uid])) {
                    $u = $uMap[$uid];
                    $nameHtml = $sc->renderUsername((string)$r['participant_name'], (string)$u['role_slug'], 'body', 'index.php?route=clan-tournaments&tab=teams&edit_entry=' . $eid, !empty($u['is_main_admin']));
                }
                $pCnt = count(TournamentService::decodeStringList((string)($r['team_players_json'] ?? '')));
                $pApps = $pAppCounts[$eid] ?? 0;
                $maxEx = max(0, (int)($r['max_team_players'] ?? 2) - 1);
                $extra = !empty($r['is_team_mode']) ? ' <span style="font-size:11.5px;color:#334155;">(' . $pCnt . ' / ' . $pApps . ' / ' . $maxEx . ')</span>' : '';
                $regUser = $uid > 0
                    ? '<span style="color:#16a34a;font-weight:700;">Ja</span>'
                    : '<span style="color:#dc2626;font-weight:700;">Nein</span>';
                $aktivHtml = !empty($r['is_locked'])
                    ? '<span style="color:#dc2626;font-weight:700;">Gesperrt</span>'
                    : (!empty($r['is_active'])
                        ? '<span style="color:#16a34a;font-weight:700;">Ja</span>'
                        : '<span style="color:#dc2626;font-weight:700;">Nein</span>');

                $tbody .= '<tr>'
                    . '<td>' . $nr++ . '</td>'
                    . '<td>' . $nameHtml . $extra . '</td>'
                    . '<td>' . $regUser . '</td>'
                    . '<td>' . $e($r['t_title'] ?: '–') . '</td>'
                    . '<td>' . $aktivHtml . '</td>'
                    . '<td style="white-space:nowrap;">' . ((int)$r['created_at'] > 0 ? date('d.m.Y - H:i', (int)$r['created_at']) : '–') . '</td>'
                    . '<td style="white-space:nowrap;">'
                    . '<a class="mnc-ta-ico-btn" href="index.php?route=clan-tournaments&amp;tab=teams&amp;edit_entry=' . $eid . '" title="Bewerber bearbeiten">' . Icons::svg('edit', 16) . '</a> '
                    . '<form method="post" action="index.php?route=clan-tournaments" style="display:inline;" onsubmit="return confirm(\'Bewerber wirklich löschen?\');"><input type="hidden" name="t_action" value="remove_entry"><input type="hidden" name="tournament_id" value="' . (int)$r['tournament_id'] . '"><input type="hidden" name="entry_id" value="' . $eid . '"><button type="submit" class="mnc-ta-ico-delbtn" title="Bewerber löschen">' . Icons::svg('delete-circle', 16) . '</button></form> '
                    . '<a class="mnc-ta-ico-btn" href="../index.php?route=tournaments&amp;view=applicant&amp;tid=' . $eid . '" target="_blank" rel="noopener" title="Bewerber im Frontend ansehen">' . Icons::svg('eye', 16) . '</a>'
                    . '</td>'
                    . '</tr>';
            }
            if ($tbody === '') {
                $tbody = '<tr><td colspan="7" class="mnc-muted" style="text-align:center;padding:16px;">Keine Bewerber gefunden.</td></tr>';
            }
        }

        $topBar = '<div class="mnc-ta-tm-top">'
            . '<span class="mnc-ta-tm-top-title">' . ($isPlayerMode ? 'Teammitglieder' : 'Alle Teams/Player') . '</span>'
            . '<form method="get" action="index.php" class="mnc-ta-tm-top-ctrl">'
            . '<input type="hidden" name="route" value="clan-tournaments"><input type="hidden" name="tab" value="teams">'
            . '<select name="player_tid" title="Mitspieler nach Turnier filtern" onchange="if(this.value!==\'0\'){window.location.href=\'index.php?route=clan-tournaments&tab=teams&player_tid=\'+this.value;}else{window.location.href=\'index.php?route=clan-tournaments&tab=teams\';}">' . $pTourneyOpts . '</select>'
            . '<select name="tid" title="Bewerber nach Turnier filtern" onchange="if(this.value!==\'0\'){window.location.href=\'index.php?route=clan-tournaments&tab=teams&tid=\'+this.value;}else{window.location.href=\'index.php?route=clan-tournaments&tab=teams\';}">' . $tOpts . '</select>'
            . '<button type="submit" class="mnc-ta-tm-go">Go</button>'
            . '</form></div>'
            . '<div class="mnc-ta-tm-sbar">'
            . '<form method="get" action="index.php" class="mnc-ta-tm-sform">'
            . '<input type="hidden" name="route" value="clan-tournaments"><input type="hidden" name="tab" value="teams">'
            . '<span>ID vom Bewerber suchen</span>'
            . '<input type="text" inputmode="numeric" maxlength="8" name="search_entry_id" value="' . ($searchEntryId > 0 ? $searchEntryId : '') . '">'
            . '<button type="submit" class="mnc-ta-tm-go">Go</button>'
            . '</form>'
            . '<form method="get" action="index.php" class="mnc-ta-tm-sform">'
            . '<input type="hidden" name="route" value="clan-tournaments"><input type="hidden" name="tab" value="teams">'
            . '<span>ID vom Teammitglied suchen</span>'
            . '<input type="text" inputmode="numeric" maxlength="8" name="search_player_id" value="' . ($searchPlayerId > 0 ? $searchPlayerId : '') . '">'
            . '<button type="submit" class="mnc-ta-tm-go">Go</button>'
            . '</form></div>';

        return '<div class="mnc-ta-panel">'
            . $topBar
            . '<div style="overflow-x:auto;"><table class="mnc-ta-tbl is-centered is-darkhead">'
            . '<thead><tr><th style="width:56px;">Nr.</th><th>Name</th><th style="width:96px;">Reg.-User</th><th>Turnier</th><th style="width:84px;">aktiv</th><th style="width:150px;">Datum</th><th style="width:110px;">Option</th></tr></thead>'
            . '<tbody>' . $tbody . '</tbody></table></div>'
            . '<div class="mnc-ta-foot">' . self::pager($total, $perPage, $page, $pagerUrl) . '</div></div>';
    }

    private static function renderEditEntryForm(Database $db, int $entryId): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $en = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournament_entries') . ' WHERE id = ? LIMIT 1', [$entryId]);
        if ($en === null) {
            return '<div class="mnc-alert mnc-alert-danger">Bewerber nicht gefunden.</div>';
        }
        $tid = (int)$en['tournament_id'];
        $t = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournaments') . ' WHERE id = ? LIMIT 1', [$tid]);
        $users = $db->fetchAll('SELECT id, username FROM ' . $db->table('users') . ' ORDER BY username ASC LIMIT 300');
        $uOpts = '<option value="0">Keinen User</option>';
        foreach ($users as $u) {
            $uOpts .= '<option value="' . (int)$u['id'] . '"' . ((int)$en['user_id'] === (int)$u['id'] ? ' selected' : '') . '>' . $e($u['username']) . '</option>';
        }

        // Geburtstag für <input type="date"> normalisieren (auch DD.MM.YYYY -> YYYY-MM-DD)
        $bdayRaw = trim((string)($en['birthday'] ?? ''));
        $bdayVal = '';
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $bdayRaw) === 1 && $bdayRaw !== '0000-00-00') {
            $bdayVal = $bdayRaw;
        } elseif (preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/', $bdayRaw, $bm) === 1) {
            $bdayVal = sprintf('%04d-%02d-%02d', (int)$bm[3], (int)$bm[2], (int)$bm[1]);
        }

        $cOpts = '';
        $curCode = Flags::resolveCode((string)($en['country'] ?? 'DE')) ?: 'DE';
        foreach (Flags::supportedCodes() as $cc => $cl) {
            $cOpts .= '<option value="' . $e($cc) . '"' . ($curCode === $cc ? ' selected' : '') . '>' . $e($cl) . '</option>';
        }
        $curGender = (string)($en['gender'] ?? '');

        // Benutzerdefinierte Profilfelder
        $cfVals = TournamentService::decodeCustomValues((string)($en['custom_fields_json'] ?? ''));
        $cfRows = '';
        foreach (TournamentService::loadActiveFields($db) as $fld) {
            $fid = (int)$fld['id'];
            $val = (string)($cfVals[$fid] ?? '');
            if ((string)$fld['field_type'] === 'textarea') {
                $ctrl = '<textarea name="cf_' . $fid . '" rows="3" style="max-width:440px;">' . $e($val) . '</textarea>';
            } elseif ((string)$fld['field_type'] === 'select') {
                $opts = TournamentService::decodeStringList((string)($fld['options_json'] ?? ''));
                $ctrl = '<select name="cf_' . $fid . '" style="max-width:220px;"><option value="">– Bitte wählen –</option>';
                foreach ($opts as $op) {
                    $ctrl .= '<option value="' . $e($op) . '"' . ($op === $val ? ' selected' : '') . '>' . $e($op) . '</option>';
                }
                $ctrl .= '</select>';
            } else {
                $tAttr = !empty($fld['numbers_only']) ? 'number' : 'text';
                $maxL = max(1, (int)($fld['max_length'] ?? 60));
                $ctrl = '<input type="' . $tAttr . '" name="cf_' . $fid . '" value="' . $e($val) . '" maxlength="' . $maxL . '" style="max-width:190px;">';
            }
            $cfRows .= '<tr><td>' . $e(strip_tags((string)$fld['name'])) . '</td><td>' . $ctrl . '</td></tr>';
        }

        // Team-Grafik Vorschau + Löschen + Upload
        $curBanner = trim((string)($en['banner_file'] ?? ''));
        $bannerHtml = '';
        if ($curBanner !== '' && TournamentService::hasImageFile('teams', $curBanner)) {
            $bUrl = self::acpImg(TournamentService::imageUrl('teams', $curBanner));
            $bannerHtml .= '<div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:6px;">'
                . '<img src="' . $e($bUrl) . '" alt="Team-Grafik" style="max-width:480px;max-height:80px;border-radius:4px;border:1px solid #cbd5e1;">'
                . '<label style="font-size:12px;cursor:pointer;"><input type="checkbox" name="delete_banner" value="1"> Grafik löschen</label></div>';
        }
        $bannerHtml .= '<input type="file" name="banner_file" accept="image/*" style="font-size:12px;">';

        // 1. Spieler .. N. Spieler bei Team-Turnieren
        $teamRows = '';
        if ($t !== null && !empty($t['is_team_mode'])) {
            $maxExtra = min(64, max(1, (int)($t['max_team_players'] ?? 2) - 1));
            $players = TournamentService::decodeStringList((string)($en['team_players_json'] ?? ''));
            for ($i = 1; $i <= $maxExtra; $i++) {
                $pVal = (string)($players[$i - 1] ?? '');
                $teamRows .= '<tr><td>' . $i . '. Spieler:</td><td><input type="text" name="team_players[]" value="' . $e($pVal) . '" maxlength="60" style="max-width:210px;"></td></tr>';
            }
        }

        $mailLink = (string)($en['email'] ?? '') !== ''
            ? '<div style="margin-top:3px;"><a class="mnc-ta-link-clean" style="font-size:11.5px;font-weight:700;" href="index.php?route=clan-tournaments&amp;tab=teams&amp;mail_entry=' . $entryId . '">eine Mail versenden</a></div>'
            : '';

        $editInfo = '';
        if ((int)($en['edit_count'] ?? 0) > 0 || (int)($en['edited_at'] ?? 0) > 0) {
            $edCnt = max(1, (int)($en['edit_count'] ?? 0));
            $edAt = (int)($en['edited_at'] ?? 0) > 0 ? date('d.m.Y - H:i', (int)$en['edited_at']) : '–';
            $edBy = trim((string)($en['edited_by'] ?? '')) ?: 'Admin';
            $editInfo = '<tr><td colspan="2" style="text-align:center;font-weight:700;padding:10px;background:#fff;">' . $edCnt . ' x editiert. Zuletzt am ' . $e($edAt) . ' von ' . $e($edBy) . '</td></tr>';
        }

        return '<div class="mnc-ta-panel">'
            . '<div class="mnc-ta-head is-center"><span>Bewerber bearbeiten: ' . $e($en['participant_name']) . '</span></div>'
            . '<form method="post" action="index.php?route=clan-tournaments" enctype="multipart/form-data">'
            . '<input type="hidden" name="t_action" value="admin_update_entry">'
            . '<input type="hidden" name="entry_id" value="' . $entryId . '">'
            . '<input type="hidden" name="entry_form_v2" value="1">'
            . '<table class="mnc-ta-form">'
            . '<tr><td>Einem User zuordnen:</td><td><select name="user_id" style="max-width:220px;">' . $uOpts . '</select></td></tr>'
            . '<tr><td>Turnier:</td><td><strong>' . $e($t !== null ? (string)$t['title'] : '–') . '</strong></td></tr>'
            . '<tr><td>Nick*:</td><td><input type="text" name="nick" value="' . $e((string)($en['nick'] !== '' ? $en['nick'] : $en['participant_name'])) . '" maxlength="80" style="max-width:220px;"></td></tr>'
            . '<tr><td>' . ($t !== null && !empty($t['is_team_mode']) ? 'Teamname*:' : 'Spielername*:') . '</td><td><input type="text" name="participant_name" value="' . $e($en['participant_name']) . '" required maxlength="120" style="max-width:220px;"></td></tr>'
            . '<tr><td>Deine Mail*:' . $mailLink . '</td><td><input type="email" name="email" value="' . $e($en['email']) . '" maxlength="120" style="max-width:260px;"></td></tr>'
            . '<tr><td>Ein Link für eMail versenden anzeigen?<span class="mnc-ta-desc">Deine eMail wird nicht angezeigt(Spamschutz).:</span></td><td><input type="checkbox" name="email_show" value="1"' . (!empty($en['email_show']) ? ' checked' : '') . '></td></tr>'
            . '<tr><td>Geburtstag*:</td><td><input type="date" name="birthday" value="' . $e($bdayVal) . '" style="max-width:170px;"></td></tr>'
            . '<tr><td>Auswahl Wohnort:</td><td><select name="country" style="max-width:220px;">' . $cOpts . '</select></td></tr>'
            . '<tr><td>Auswahl Geschlecht:</td><td><select name="gender" style="max-width:160px;"><option value=""' . ($curGender === '' ? ' selected' : '') . '>Kein Geschlecht</option><option value="m"' . ($curGender === 'm' ? ' selected' : '') . '>männlich</option><option value="w"' . ($curGender === 'w' ? ' selected' : '') . '>weiblich</option></select></td></tr>'
            . '<tr><td>Homepage:</td><td><input type="url" name="homepage" value="' . $e($en['homepage']) . '" maxlength="160" style="max-width:440px;"></td></tr>'
            . '<tr><td>Discord:</td><td><input type="text" name="discord" value="' . $e($en['discord']) . '" maxlength="120" style="max-width:220px;"></td></tr>'
            . '<tr><td>Discord öffentlich anzeigen. Alle Teilnehmer können dies sehen.:</td><td><input type="checkbox" name="discord_show" value="1"' . (!empty($en['discord_show']) ? ' checked' : '') . '></td></tr>'
            . '<tr><td>STEAM:</td><td><input type="text" name="steam" value="' . $e($en['steam']) . '" maxlength="80" style="max-width:190px;"></td></tr>'
            . '<tr><td>STEAM öffentliches einsehen. Alle Bewerber können diese sehen.:</td><td><input type="checkbox" name="steam_show" value="1"' . (!empty($en['steam_show']) ? ' checked' : '') . '></td></tr>'
            . '<tr><td>Andere Erreichbarkeit:</td><td><input type="text" name="other_contact" value="' . $e($en['other_contact']) . '" maxlength="200" style="max-width:440px;"></td></tr>'
            . '<tr><td>Öffentliches einsehen. Alle Bewerber können diese sehen.:</td><td><input type="checkbox" name="other_show" value="1"' . (!empty($en['other_show']) ? ' checked' : '') . '></td></tr>'
            . $cfRows
            . '<tr><td style="vertical-align:top;">Info:</td><td><textarea id="mncTaEntryInfo" name="info_text" rows="7" data-mnc-bbcode="1" style="width:100%;">' . $e($en['info_text']) . '</textarea></td></tr>'
            . '<tr><td>PW angeben. Dieses benötigt der User um dieses Profil zu editieren.*:</td><td><input type="text" name="new_password" value="" placeholder="Leer lassen = unverändert" style="max-width:190px;"></td></tr>'
            . '<tr><td>Bild hochladen.<span class="mnc-ta-desc">Optimal 480x60 Pixel:</span></td><td>' . $bannerHtml . '</td></tr>'
            . $teamRows
            . '<tr><td>Status:</td><td>'
            . '<label style="margin-right:16px;"><input type="checkbox" name="is_active" value="1"' . (!empty($en['is_active']) ? ' checked' : '') . '> Aktiviert</label>'
            . '<label><input type="checkbox" name="is_locked" value="1"' . (!empty($en['is_locked']) ? ' checked' : '') . '> Gesperrt</label></td></tr>'
            . $editInfo
            . '</table>'
            . '<div class="mnc-ta-submit"><button type="submit" class="mnc-ta-btn-green">Speichern</button>'
            . '<a class="mnc-ta-pill" href="index.php?route=clan-tournaments&amp;tab=teams&amp;tid=' . $tid . '">Abbruch</a></div></form></div>';
    }

    private static function renderEntryMailForm(Database $db, int $entryId): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $en = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournament_entries') . ' WHERE id = ? LIMIT 1', [$entryId]);
        if ($en === null) {
            return '<div class="mnc-alert mnc-alert-danger">Bewerber nicht gefunden.</div>';
        }
        return '<div class="mnc-ta-panel">'
            . '<div class="mnc-ta-head"><span>' . $e($en['participant_name']) . ' eine E-Mail senden</span></div>'
            . '<form method="post" action="index.php?route=clan-tournaments">'
            . '<input type="hidden" name="t_action" value="admin_send_mail">'
            . '<input type="hidden" name="entry_id" value="' . $entryId . '">'
            . '<table class="mnc-ta-form">'
            . '<tr><td>Empfänger</td><td><strong>' . $e($en['email'] ?: 'Keine E-Mail hinterlegt') . '</strong></td></tr>'
            . '<tr><td>Betreff *</td><td><input type="text" name="subject" required></td></tr>'
            . '<tr><td>Nachricht *</td><td><textarea name="body" rows="5" required></textarea></td></tr>'
            . '</table>'
            . '<div class="mnc-ta-submit"><button type="submit" class="mnc-ta-btn-green">Absenden</button>'
            . '<a class="mnc-ta-pill" href="index.php?route=clan-tournaments&amp;tab=teams">Abbruch</a></div></form></div>';
    }

    // =========================================================================
    // TAB 3: SPIELE, MAPS & SERVER
    // =========================================================================

    private static function renderDropdownsTab(Request $request, AdminApp $admin): string
    {
        $db = $admin->app()->db();
        $e = static fn(mixed $v): string => Security::escape($v);

        // Erstellen- / Bearbeiten-Unterformulare für Map, Game oder Location
        $ddType = $request->getString('dd_type', '');
        $ddEdit = $request->getInt('dd_edit', 0);
        $ddNew  = $request->getInt('dd_new', 0) === 1;
        if (in_array($ddType, ['map', 'game', 'loc'], true) && ($ddNew || $ddEdit > 0)) {
            return self::renderDropdownEditForm($db, $ddType, $ddEdit);
        }

        $perPage = 5;
        $page = max(1, $request->getInt('page', 1));
        $mTbl = $db->table('plug_tournament_maps');
        $mapTotal = (int)($db->fetchValue("SELECT COUNT(*) FROM {$mTbl}") ?? 0);
        $mapOffset = ($page - 1) * $perPage;
        $maps = $db->fetchAll("SELECT * FROM {$mTbl} ORDER BY sorting ASC, id ASC LIMIT {$perPage} OFFSET {$mapOffset}");
        $games = $db->fetchAll('SELECT * FROM ' . $db->table('plug_tournament_games') . ' ORDER BY sorting ASC, id ASC');
        $locs  = $db->fetchAll('SELECT * FROM ' . $db->table('plug_tournament_locations') . ' ORDER BY sorting ASC, id ASC');

        $ynHtml = static fn(bool $v): string => $v
            ? '<span style="color:#16a34a;font-weight:700;">Ja</span>'
            : '<span style="color:#dc2626;font-weight:700;">Nein</span>';

        // 1. Maps / Arenas (5 pro Seite, 1:1 Vollbreiten-Blöcke nach Screenshot 22-00-09!)
        $mapBlocks = '';
        $nr = $mapOffset + 1;
        foreach ($maps as $mp) {
            $mid = (int)$mp['id'];
            $imgFile = trim((string)($mp['image_file'] ?? ''));
            $img = self::acpImg(TournamentService::imageUrl('maps', $imgFile, (string)$mp['name']));
            $pathTxt = $imgFile !== '' ? ('uploads/tournaments/maps/' . $imgFile) : 'Keine Angabe';
            $descTxt = trim((string)($mp['description'] ?? '')) !== '' ? (string)$mp['description'] : 'Keine Angabe';

            $mapBlocks .= '<div class="mnc-ta-head"><span>' . $nr++ . '. Map`s oder Arenas ' . $e($mp['name']) . '</span></div>'
                . '<div class="mnc-ta-dd-body">'
                . '<div class="mnc-ta-dd-thumb"><img src="' . $e($img) . '" alt="' . $e($mp['name']) . '" title="' . $e($pathTxt) . '"></div>'
                . '<div><table class="mnc-ta-dd-kv">'
                . '<tr><td>Sortierung</td><td>' . (int)$mp['sorting'] . '</td></tr>'
                . '<tr><td>Name</td><td>' . $e($mp['name']) . '</td></tr>'
                . '<tr><td>Beschreibung</td><td>' . $e($descTxt) . '</td></tr>'
                . '<tr><td>Standard</td><td>' . $ynHtml(!empty($mp['is_default'])) . '</td></tr>'
                . '<tr><td>Aktiv</td><td>' . $ynHtml(!empty($mp['is_active'])) . '</td></tr>'
                . '<tr><td>Pfad</td><td style="word-break:break-all;">' . $e($pathTxt) . '</td></tr>'
                . '<tr><td>Option</td><td style="white-space:nowrap;">'
                . '<a class="mnc-ta-ico-btn" href="index.php?route=clan-tournaments&amp;tab=dropdowns&amp;dd_type=map&amp;dd_edit=' . $mid . '" title="MAP bearbeiten">' . Icons::svg('edit', 16) . '</a> '
                . '<form method="post" action="index.php?route=clan-tournaments" style="display:inline;" onsubmit="return confirm(\'Map wirklich löschen?\');"><input type="hidden" name="t_action" value="dd_delete"><input type="hidden" name="dd_type" value="map"><input type="hidden" name="dd_id" value="' . $mid . '"><button type="submit" class="mnc-ta-ico-delbtn" title="MAP löschen">' . Icons::svg('delete-circle', 16) . '</button></form>'
                . '</td></tr>'
                . '</table></div></div>';
        }
        if ($mapBlocks === '') {
            $mapBlocks = '<div class="mnc-ta-head"><span>Map`s oder Arenas</span></div><div style="padding:16px;text-align:center;" class="mnc-muted">Noch keine Maps angelegt.</div>';
        }
        $mapsPanel = '<div class="mnc-ta-panel">'
            . $mapBlocks
            . '<div class="mnc-ta-dd-foot">'
            . '<div>' . self::pager($mapTotal, $perPage, $page, 'index.php?route=clan-tournaments&amp;tab=dropdowns') . '</div>'
            . '<a class="is-add" href="index.php?route=clan-tournaments&amp;tab=dropdowns&amp;dd_type=map&amp;dd_new=1">Neue Map anlegen</a>'
            . '</div></div>';

        // 2. Games (Vollbreiten-Panel 1:1)
        $gameRows = '';
        foreach ($games as $g) {
            $gid = (int)$g['id'];
            $img = self::acpImg(TournamentService::imageUrl('games', (string)$g['image_file'], (string)$g['name']));
            $gameRows .= '<tr>'
                . '<td>' . (int)$g['sorting'] . '</td>'
                . '<td><img src="' . $e($img) . '" alt="' . $e($g['name']) . '" style="width:16px;height:16px;object-fit:contain;vertical-align:middle;"></td>'
                . '<td>' . $e($g['name']) . '</td>'
                . '<td>' . $e((string)($g['description'] !== '' ? $g['description'] : 'Keine Angabe')) . '</td>'
                . '<td>' . $ynHtml(!empty($g['is_default'])) . '</td>'
                . '<td>' . $ynHtml(!empty($g['is_active'])) . '</td>'
                . '<td style="white-space:nowrap;">'
                . '<a class="mnc-ta-ico-btn" href="index.php?route=clan-tournaments&amp;tab=dropdowns&amp;dd_type=game&amp;dd_edit=' . $gid . '" title="Game bearbeiten">' . Icons::svg('edit', 16) . '</a> '
                . '<form method="post" action="index.php?route=clan-tournaments" style="display:inline;" onsubmit="return confirm(\'Game wirklich löschen?\');"><input type="hidden" name="t_action" value="dd_delete"><input type="hidden" name="dd_type" value="game"><input type="hidden" name="dd_id" value="' . $gid . '"><button type="submit" class="mnc-ta-ico-delbtn" title="Game löschen">' . Icons::svg('delete-circle', 16) . '</button></form>'
                . '</td></tr>';
        }
        $gamesPanel = '<div class="mnc-ta-panel">'
            . '<div class="mnc-ta-head"><span>Games</span></div>'
            . '<div style="overflow-x:auto;"><table class="mnc-ta-tbl is-centered">'
            . '<thead><tr><th style="width:7%;">Sort</th><th style="width:8%;">Spiel</th><th style="width:28%;">Name</th><th style="width:32%;">Info</th><th style="width:7%;">Vorrang</th><th style="width:8%;">Aktiv</th><th style="width:10%;">Option</th></tr></thead>'
            . '<tbody>' . ($gameRows ?: '<tr><td colspan="7" class="mnc-muted" style="text-align:center;padding:12px;">Noch keine Games angelegt.</td></tr>') . '</tbody></table></div>'
            . '<div class="mnc-ta-dd-foot"><span></span><a class="is-add" href="index.php?route=clan-tournaments&amp;tab=dropdowns&amp;dd_type=game&amp;dd_new=1">Neues Game erstellen</a></div></div>';

        // 3. Location (Vollbreiten-Panel 1:1)
        $locRows = '';
        foreach ($locs as $l) {
            $lid = (int)$l['id'];
            $locRows .= '<tr>'
                . '<td>' . (int)$l['sorting'] . '</td>'
                . '<td>' . $e((string)($l['server_ip'] !== '' ? $l['server_ip'] : $l['name'])) . '</td>'
                . '<td>' . $e((string)($l['server_pw'] !== '' ? $l['server_pw'] : 'Keine Angabe')) . '</td>'
                . '<td>' . $e($l['name']) . '</td>'
                . '<td>' . $ynHtml(!empty($l['is_default'])) . '</td>'
                . '<td>' . $ynHtml(!empty($l['is_active'])) . '</td>'
                . '<td style="white-space:nowrap;">'
                . '<a class="mnc-ta-ico-btn" href="index.php?route=clan-tournaments&amp;tab=dropdowns&amp;dd_type=loc&amp;dd_edit=' . $lid . '" title="Location bearbeiten">' . Icons::svg('edit', 16) . '</a> '
                . '<form method="post" action="index.php?route=clan-tournaments" style="display:inline;" onsubmit="return confirm(\'Location wirklich löschen?\');"><input type="hidden" name="t_action" value="dd_delete"><input type="hidden" name="dd_type" value="loc"><input type="hidden" name="dd_id" value="' . $lid . '"><button type="submit" class="mnc-ta-ico-delbtn" title="Location löschen">' . Icons::svg('delete-circle', 16) . '</button></form>'
                . '</td></tr>';
        }
        $locsPanel = '<div class="mnc-ta-panel">'
            . '<div class="mnc-ta-head"><span>Location</span></div>'
            . '<div style="overflow-x:auto;"><table class="mnc-ta-tbl is-centered">'
            . '<thead><tr><th style="width:6%;">Sort</th><th style="width:22%;">Server IP</th><th style="width:14%;">Passwort</th><th style="width:33%;">Name</th><th style="width:7%;">Vorrang</th><th style="width:8%;">Aktiv</th><th style="width:10%;">Option</th></tr></thead>'
            . '<tbody>' . ($locRows ?: '<tr><td colspan="7" class="mnc-muted" style="text-align:center;padding:12px;">Noch keine Locations angelegt.</td></tr>') . '</tbody></table></div>'
            . '<div class="mnc-ta-dd-foot"><span></span><a class="is-add" href="index.php?route=clan-tournaments&amp;tab=dropdowns&amp;dd_type=loc&amp;dd_new=1">Neue Location erstellen</a></div></div>';

        return $mapsPanel . $gamesPanel . $locsPanel;
    }

    private static function renderDropdownEditForm(Database $db, string $type, int $id): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $tbl = match ($type) {
            'map'  => 'plug_tournament_maps',
            'game' => 'plug_tournament_games',
            default => 'plug_tournament_locations',
        };
        $actionVal = match ($type) {
            'map'  => 'dd_save_map',
            'game' => 'dd_save_game',
            default => 'dd_save_loc',
        };
        $row = $id > 0 ? $db->fetchOne('SELECT * FROM ' . $db->table($tbl) . ' WHERE id = ? LIMIT 1', [$id]) : null;
        $isEdit = $row !== null;
        $defSort = $isEdit ? (int)$row['sorting'] : ((int)$db->fetchValue('SELECT COUNT(*) FROM ' . $db->table($tbl)) + 1);
        $title = match ($type) {
            'map'  => $isEdit ? 'MAP bearbeiten' : 'Neue Map anlegen',
            'game' => $isEdit ? 'Game bearbeiten' : 'Neues Game erstellen',
            default => $isEdit ? 'Location bearbeiten' : 'Neue Location erstellen',
        };
        $curDef = $isEdit ? !empty($row['is_default']) : false;
        $curAct = $isEdit ? !empty($row['is_active']) : true;

        $extraRows = '';
        if ($type === 'loc') {
            $extraRows .= '<tr><td>Server IP</td><td><input type="text" name="server_ip" value="' . $e((string)($row['server_ip'] ?? '')) . '" maxlength="100" placeholder="z. B. 88.99.10.130:28960"></td></tr>'
                . '<tr><td>Passwort</td><td><input type="text" name="server_pw" value="' . $e((string)($row['server_pw'] ?? '')) . '" maxlength="80" placeholder="optional"></td></tr>';
        }
        $extraRows .= '<tr><td>' . ($type === 'game' ? 'Info' : 'Beschreibung') . '</td><td><input type="text" name="description" value="' . $e((string)($row['description'] ?? '')) . '" maxlength="255"></td></tr>';

        if ($type === 'map' || $type === 'game') {
            $sub = $type === 'map' ? 'maps' : 'games';
            $curImg = trim((string)($row['image_file'] ?? ''));
            $prev = '';
            if ($curImg !== '' && TournamentService::hasImageFile($sub, $curImg)) {
                $u = self::acpImg(TournamentService::imageUrl($sub, $curImg));
                $prev = '<div style="margin-bottom:6px;"><img src="' . $e($u) . '" alt="" style="max-width:160px;max-height:80px;border-radius:4px;border:1px solid #cbd5e1;display:block;margin-bottom:4px;">'
                    . '<label style="font-size:12px;"><input type="checkbox" name="delete_image" value="1"> Grafik löschen?</label></div>';
            }
            $extraRows .= '<tr><td>' . ($type === 'map' ? 'Map-Bild (optimal 160×80 px)' : 'Spiel-Icon (optimal 16×16 px)') . '</td><td>' . $prev . '<input type="file" name="image_file" accept="image/*"></td></tr>';
        }

        return '<div class="mnc-ta-panel">'
            . '<div class="mnc-ta-head is-center"><span>' . $e($title) . '</span></div>'
            . '<form method="post" action="index.php?route=clan-tournaments" enctype="multipart/form-data">'
            . '<input type="hidden" name="t_action" value="' . $actionVal . '">'
            . '<input type="hidden" name="dd_id" value="' . ($isEdit ? $id : 0) . '">'
            . '<input type="hidden" name="dd_form_mode" value="1">'
            . '<table class="mnc-ta-form">'
            . '<tr><td>Sortierung</td><td><input type="number" name="sorting" value="' . $defSort . '" min="0" style="width:120px;"></td></tr>'
            . '<tr><td>Name *</td><td><input type="text" name="name" value="' . $e((string)($row['name'] ?? '')) . '" required maxlength="100"></td></tr>'
            . $extraRows
            . '<tr><td>' . ($type === 'map' ? 'Standard' : 'Vorrang') . '</td><td><label><input type="checkbox" name="is_default" value="1"' . ($curDef ? ' checked' : '') . '> aktivieren</label></td></tr>'
            . '<tr><td>Aktiv</td><td><label><input type="checkbox" name="is_active" value="1"' . ($curAct ? ' checked' : '') . '> aktivieren</label></td></tr>'
            . '</table>'
            . '<div class="mnc-ta-submit"><button type="submit" class="mnc-ta-btn-green">Speichern</button>'
            . '<a class="mnc-ta-pill" href="index.php?route=clan-tournaments&amp;tab=dropdowns">Abbruch</a></div>'
            . '</form></div>';
    }

    // =========================================================================
    // TAB 4: KONFIGURATION (ALLE 27 ORIGINAL-OPTIONEN)
    // =========================================================================

    private static function renderConfigTab(AdminApp $admin, array $cfg): string
    {
        $db = $admin->app()->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        $yn = static function (string $name, int $val, string $l1 = 'Ja', string $l0 = 'Nein'): string {
            return '<label style="margin-right:14px;cursor:pointer;"><input type="radio" name="' . $name . '" value="1"' . ($val === 1 ? ' checked' : '') . '> ' . $l1 . '</label>'
                . '<label style="cursor:pointer;"><input type="radio" name="' . $name . '" value="0"' . ($val === 0 ? ' checked' : '') . '> ' . $l0 . '</label>';
        };
        $roleSel = static function (string $name, string $cur) use ($e): string {
            $h = '<select class="is-sm" name="' . $name . '">';
            foreach (TournamentService::roleOptions() as $rk => $rl) {
                $h .= '<option value="' . $e($rk) . '"' . ($cur === $rk ? ' selected' : '') . '>' . $e($rl) . '</option>';
            }
            return $h . '</select>';
        };

        // Verzeichnis-Rechte & reale Größe (MB) live berechnen
        $calcDirMb = static function (array $subDirs): array {
            $base = TournamentService::uploadBaseDir();
            $ok = is_dir($base) && is_writable($base);
            $bytes = 0;
            foreach ($subDirs as $sd) {
                $p = $base . DIRECTORY_SEPARATOR . $sd;
                if (!is_dir($p)) {
                    continue;
                }
                if (!is_writable($p)) {
                    $ok = false;
                }
                $it = @scandir($p);
                if (is_array($it)) {
                    foreach ($it as $f) {
                        if ($f === '.' || $f === '..' || $f === '.htaccess') {
                            continue;
                        }
                        $fp = $p . DIRECTORY_SEPARATOR . $f;
                        if (is_file($fp)) {
                            $bytes += (int)@filesize($fp);
                        }
                    }
                }
            }
            $mbStr = number_format($bytes / (1024 * 1024), 1, ',', '.') . ' MB';
            return [$ok, $mbStr];
        };
        [$picDirOk, $picMb] = $calcDirMb(['screens', 'teams']);
        [$intDirOk, $intMb] = $calcDirMb(['banners', 'games', 'maps', 'fields']);
        $picBadge = $picDirOk
            ? '<span class="mnc-ta-cfg-ok">Das gewählte Verzeichnis hat die gewünschten Rechte</span>'
            : '<span class="mnc-ta-cfg-bad">Verzeichnis wird beim ersten Upload erstellt</span>';
        $intBadge = $intDirOk
            ? '<span class="mnc-ta-cfg-ok">Das gewählte Verzeichnis hat die gewünschten Rechte</span>'
            : '<span class="mnc-ta-cfg-bad">Verzeichnis wird beim ersten Upload erstellt</span>';

        // Gewählte PN-Benutzer auflösen + Admin-Schnellauswahl
        $me = $admin->app()->auth()->user();
        $myId = $me !== null ? (int)$me['id'] : 0;
        $pmIds = array_values(array_unique(array_filter(array_map('intval', preg_split('/[\r\n,; ]+/', (string)($cfg['notify_pm_ids'] ?? '')) ?: []))));
        $pmNames = [];
        if ($pmIds !== []) {
            $ph = implode(',', array_fill(0, count($pmIds), '?'));
            foreach ($db->fetchAll('SELECT id, username FROM ' . $db->table('users') . " WHERE id IN ({$ph})", $pmIds) as $ur) {
                $pmNames[] = (string)$ur['username'];
            }
        }
        $pmChosenStr = $pmNames !== [] ? implode(', ', $pmNames) . ',' : '–';
        $staffUsers = $db->fetchAll('SELECT id, username FROM ' . $db->table('users') . ' ORDER BY id ASC LIMIT 80');
        $userPickOpts = '<option value="">Benutzer suchen…</option>';
        foreach ($staffUsers as $su) {
            $userPickOpts .= '<option value="' . (int)$su['id'] . '">' . $e($su['username']) . ' (ID ' . (int)$su['id'] . ')</option>';
        }

        $captchaOk = (int)($cfg['use_captcha'] ?? 1) === 1;
        $captchaBadge = $captchaOk
            ? '<span class="mnc-ta-cfg-ok">Captcha ist aktiviert</span>'
            : '<span class="mnc-ta-cfg-bad">Captcha ist deaktiviert</span>';

        $intDirVal = trim((string)($cfg['upload_dir_internal'] ?? 'uploads/tournaments/banners/'));
        if ($intDirVal === '') {
            $intDirVal = 'uploads/tournaments/banners/';
        }

        $editInfo = '';
        if ((int)($cfg['edit_count'] ?? 0) > 0 || (int)($cfg['edited_at'] ?? 0) > 0) {
            $edCnt = max(1, (int)($cfg['edit_count'] ?? 0));
            $edAt = (int)($cfg['edited_at'] ?? 0) > 0 ? date('d.m.Y - H:i', (int)$cfg['edited_at']) : '–';
            $edBy = trim((string)($cfg['edited_by'] ?? '')) ?: 'Admin';
            $edUid = (int)($cfg['edited_uid'] ?? $myId);
            $editInfo = '<tr><td colspan="2" style="text-align:center;font-weight:700;padding:10px;background:#fff;">'
                . $edCnt . ' x editiert. Zuletzt am ' . $e($edAt) . ' von ' . $e($edBy)
                . ($edUid > 0 ? ' mit der USERID ' . $edUid : '') . '</td></tr>';
        }

        return '<div class="mnc-ta-panel">'
            . '<div class="mnc-ta-head is-center"><span>Turniermanager Konfiguration</span></div>'
            . '<form method="post" action="index.php?route=clan-tournaments">'
            . '<input type="hidden" name="t_action" value="save_config">'
            . '<table class="mnc-ta-cfg-tbl">'
            . '<tr><td><strong>Turniermanager aktivieren</strong><span class="mnc-ta-desc">Soll der Turniermanager aktiviert werden?</span></td><td>' . $yn('enabled', (int)$cfg['enabled']) . '</td></tr>'
            . '<tr><td><strong>Euer Clantag</strong><span class="mnc-ta-desc">Hier bitte Euren Clantag eintragen.<br>Bsp. mNG |</span></td><td><input class="is-sm" type="text" name="clan_tag" value="' . $e($cfg['clan_tag']) . '"></td></tr>'
            . '<tr><td><strong>Max. Anzeige</strong><span class="mnc-ta-desc">Maximale Anzeige der Turniere</span></td><td><input class="is-xs" type="text" inputmode="numeric" maxlength="5" name="max_tournaments" value="' . (int)$cfg['max_tournaments'] . '"></td></tr>'
            . '<tr><td><strong>Max. Anzeige der Spieler</strong><span class="mnc-ta-desc">Maximale Anzeige der Team/Player Übersicht</span></td><td><input class="is-xs" type="text" inputmode="numeric" maxlength="5" name="max_teams" value="' . (int)$cfg['max_teams'] . '"></td></tr>'
            . '<tr><td><strong>Bilder hochladen</strong><span class="mnc-ta-desc">Dürfen die User Bilder hochladen?</span></td><td>' . $yn('allow_uploads', (int)$cfg['allow_uploads']) . '</td></tr>'
            . '<tr><td><strong>Dateigröße</strong><span class="mnc-ta-desc">Maximale Größe der Grafiken in KB</span></td><td><input class="is-xs" type="text" inputmode="numeric" maxlength="5" name="max_pic_kb" value="' . (int)$cfg['max_pic_kb'] . '"> <span style="margin-left:4px;font-size:12px;">KB</span></td></tr>'
            . '<tr><td><strong>Abmessungen der Grafik</strong><span class="mnc-ta-desc">Maximale Größe von Grafiken in Pixeln. Breite x Höhe</span></td><td style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;"><input class="is-xs" type="text" inputmode="numeric" maxlength="5" name="max_pic_width" value="' . (int)$cfg['max_pic_width'] . '"> <span>Breite &nbsp;x&nbsp;</span> <input class="is-xs" type="text" inputmode="numeric" maxlength="5" name="max_pic_height" value="' . (int)$cfg['max_pic_height'] . '"> <span>Höhe</span></td></tr>'
            . '<tr><td><strong>Status für Bilder</strong><span class="mnc-ta-desc">Ab welchem Status darf man Bilder hochladen?</span></td><td>' . $roleSel('pic_min_role', (string)$cfg['pic_min_role']) . '</td></tr>'
            . '<tr><td><strong>Verzeichnispfad Bilder</strong><span class="mnc-ta-desc">Verzeichnis in dem die Bilder gespeichert werden.</span>' . $picBadge . '<span class="mnc-ta-cfg-meta">Inhalt: ' . $picMb . '</span></td><td><input class="is-md" type="text" name="upload_dir_public" value="' . $e($cfg['upload_dir_public']) . '"></td></tr>'
            . '<tr><td><strong>Pfadangabe</strong><span class="mnc-ta-desc">Hier den Pfad eintragen, wo die internen Grafiken gespeichert werden.</span>' . $intBadge . '<span class="mnc-ta-cfg-meta">Inhalt: ' . $intMb . '</span></td><td><input class="is-md" type="text" name="upload_dir_internal" value="' . $e($intDirVal) . '"></td></tr>'
            . '<tr><td><strong>Benachrichtigung per Email</strong><span class="mnc-ta-desc">Trage hier die Emailadressen ein, an die eine Information bei einer Bewerbung gesendet werden soll.<br>Mehrere Angaben möglich, je Zeile nur eine Angabe.</span></td><td><textarea name="notify_emails" rows="4">' . $e($cfg['notify_emails']) . '</textarea></td></tr>'
            . '<tr><td><strong>Benachrichtigung per PN</strong><span class="mnc-ta-desc">Trage hier die ID der Benutzer ein, die eine Kurznachricht bei einer Bewerbung erhalten sollen.<br>Mehrere Angaben möglich, je Zeile nur eine Angabe.</span><span class="mnc-ta-cfg-meta"><b>Gewählte Benutzer:</b> ' . $e($pmChosenStr) . '<br>Deine-ID: <b>' . $myId . '</b></span></td><td><textarea id="mnc-ta-pm-ids" name="notify_pm_ids" rows="4">' . $e($cfg['notify_pm_ids']) . '</textarea><div style="margin-top:5px;"><select style="width:200px;font-size:11.5px;" onchange="if(this.value){var t=document.getElementById(\'mnc-ta-pm-ids\');t.value=(t.value.trim()?t.value.trim()+\'\\n\':\'\')+this.value;this.value=\'\';}">' . $userPickOpts . '</select></div></td></tr>'
            . '<tr><td><strong>CMS-Captcha</strong><span class="mnc-ta-desc">Soll das CMS-Captcha verwendet werden?</span>' . $captchaBadge . '</td><td>' . $yn('use_captcha', (int)$cfg['use_captcha']) . '</td></tr>'
            . '<tr class="mnc-ta-cfg-sec"><td colspan="2">Einstellungen Navbox neue Turniere</td></tr>'
            . '<tr><td><strong>Turniere scrollen</strong><span class="mnc-ta-desc">Sollen die Einträge scrollen?</span></td><td>' . $yn('scroll_new_enabled', (int)$cfg['scroll_new_enabled'], 'aktivieren', 'deaktivieren') . '</td></tr>'
            . '<tr><td><strong>Sortierung</strong><span class="mnc-ta-desc">Sollen die neusten zuerst angezeigt werden</span></td><td>' . $yn('scroll_new_oldest', (int)$cfg['scroll_new_oldest'], 'die ältesten', 'die neusten') . '</td></tr>'
            . '<tr><td><strong>Scrollrichtung</strong></td><td>' . $yn('scroll_new_up', (int)$cfg['scroll_new_up'], 'von unten nach oben', 'von oben nach unten') . '</td></tr>'
            . '<tr><td><strong>Höhe der Scrollleiste (1-999)</strong></td><td><input class="is-xs" type="text" inputmode="numeric" maxlength="3" name="scroll_new_height" value="' . (int)$cfg['scroll_new_height'] . '"></td></tr>'
            . '<tr><td><strong>Geschwindigkeit (1-99)</strong></td><td><input class="is-xs" type="text" inputmode="numeric" maxlength="2" name="scroll_new_speed" value="' . (int)$cfg['scroll_new_speed'] . '"></td></tr>'
            . '<tr class="mnc-ta-cfg-sec"><td colspan="2">Einstellungen Navbox alte Turniere</td></tr>'
            . '<tr><td><strong>Turniere scrollen</strong><span class="mnc-ta-desc">Sollen die Einträge scrollen?</span></td><td>' . $yn('scroll_old_enabled', (int)$cfg['scroll_old_enabled'], 'aktivieren', 'deaktivieren') . '</td></tr>'
            . '<tr><td><strong>Sortierung</strong><span class="mnc-ta-desc">Sollen die neusten zuerst angezeigt werden</span></td><td>' . $yn('scroll_old_oldest', (int)$cfg['scroll_old_oldest'], 'die ältesten', 'die neusten') . '</td></tr>'
            . '<tr><td><strong>Scrollrichtung</strong></td><td>' . $yn('scroll_old_up', (int)$cfg['scroll_old_up'], 'von unten nach oben', 'von oben nach unten') . '</td></tr>'
            . '<tr><td><strong>Höhe der Scrollleiste (1-999)</strong></td><td><input class="is-xs" type="text" inputmode="numeric" maxlength="3" name="scroll_old_height" value="' . (int)$cfg['scroll_old_height'] . '"></td></tr>'
            . '<tr><td><strong>Geschwindigkeit (1-99)</strong></td><td><input class="is-xs" type="text" inputmode="numeric" maxlength="2" name="scroll_old_speed" value="' . (int)$cfg['scroll_old_speed'] . '"></td></tr>'
            . '<tr class="mnc-ta-cfg-sec"><td colspan="2">Einstellungen Statistik</td></tr>'
            . '<tr><td><strong>Soll ein Link zu der Statistik angezeigt werden?</strong></td><td>' . $yn('stats_link_enabled', (int)$cfg['stats_link_enabled']) . '</td></tr>'
            . '<tr><td><strong>Status</strong><span class="mnc-ta-desc">Ab welchem Status darf man die Statistik einsehen?</span></td><td>' . $roleSel('stats_min_role', (string)$cfg['stats_min_role']) . '</td></tr>'
            . $editInfo
            . '</table>'
            . '<div class="mnc-ta-submit"><button type="submit" class="mnc-ta-btn-green">Speichern</button>'
            . '<button type="reset" class="mnc-ta-pill">Zurücksetzen</button></div>'
            . '</form></div>';
    }

    // =========================================================================
    // TAB 5: PROFILFELDER
    // =========================================================================

    private static function renderFieldsTab(Request $request, AdminApp $admin): string
    {
        $db = $admin->app()->db();
        $e = static fn(mixed $v): string => Security::escape($v);

        $editId = $request->getInt('field_edit', 0);
        $isNew = $request->getInt('field_new', 0) === 1;
        if ($isNew || $editId > 0) {
            return self::renderFieldEditForm($db, $editId);
        }

        $fields = $db->fetchAll('SELECT * FROM ' . $db->table('plug_tournament_fields') . ' ORDER BY sorting ASC, id ASC');
        $typeLbl = static fn(string $ft): string => match ($ft) {
            'textarea' => 'Textarea',
            'select'   => 'Dropdown',
            default    => 'Inputfeld',
        };
        $ynHtml = static fn(bool $v): string => $v
            ? '<span style="color:#16a34a;font-weight:700;">Ja</span>'
            : '<span style="color:#dc2626;font-weight:700;">Nein</span>';

        $rows = '';
        foreach ($fields as $f) {
            $fid = (int)$f['id'];
            $icoFile = trim((string)($f['icon_file'] ?? ''));
            $icoHtml = ($icoFile !== '' && TournamentService::hasImageFile('fields', $icoFile))
                ? '<img src="' . $e(self::acpImg(TournamentService::imageUrl('fields', $icoFile))) . '" alt="" style="width:16px;height:16px;object-fit:contain;vertical-align:middle;">'
                : '<span class="mnc-muted">–</span>';
            $rows .= '<tr>'
                . '<td>' . (int)$f['sorting'] . '</td>'
                . '<td>' . $icoHtml . '</td>'
                . '<td>' . $e(strip_tags((string)$f['name'])) . '</td>'
                . '<td>' . $ynHtml(!empty($f['is_required'])) . ' / ' . $e(TournamentService::roleLabel((string)$f['edit_role'])) . '</td>'
                . '<td>' . $e($typeLbl((string)$f['field_type'])) . '</td>'
                . '<td>' . $ynHtml(!empty($f['is_active'])) . '</td>'
                . '<td style="white-space:nowrap;">'
                . '<a class="mnc-ta-ico-btn" href="index.php?route=clan-tournaments&amp;tab=fields&amp;field_edit=' . $fid . '" title="Profilfeld bearbeiten">' . Icons::svg('edit', 16) . '</a> '
                . '<form method="post" action="index.php?route=clan-tournaments" style="display:inline;" onsubmit="return confirm(\'Profilfeld wirklich löschen?\');"><input type="hidden" name="t_action" value="delete_field"><input type="hidden" name="field_id" value="' . $fid . '"><button type="submit" class="mnc-ta-ico-delbtn" title="Profilfeld löschen">' . Icons::svg('delete-circle', 16) . '</button></form>'
                . '</td></tr>';
        }

        return '<div class="mnc-ta-panel">'
            . '<div class="mnc-ta-head is-center"><span>Profilfelder für die Bewerbungen erstellen</span></div>'
            . '<div style="overflow-x:auto;"><table class="mnc-ta-tbl is-centered">'
            . '<thead><tr><th style="width:6%;">Sort</th><th style="width:9%;">Bild</th><th style="width:26%;">Name</th><th style="width:21%;">Pflicht</th><th style="width:18%;">Info</th><th style="width:9%;">Aktiv</th><th style="width:11%;">Option</th></tr></thead>'
            . '<tbody>'
            . ($rows ?: '<tr><td colspan="7" class="mnc-muted" style="text-align:center;padding:14px;">Noch keine benutzerdefinierten Profilfelder angelegt.</td></tr>')
            . '</tbody></table></div>'
            . '<div class="mnc-ta-dd-foot"><span></span><a class="is-add" href="index.php?route=clan-tournaments&amp;tab=fields&amp;field_new=1">Neues Profilfeld erstellen</a></div>'
            . '</div>';
    }

    private static function renderFieldEditForm(Database $db, int $id): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $f = $id > 0 ? $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournament_fields') . ' WHERE id = ? LIMIT 1', [$id]) : null;
        $isEdit = $f !== null;
        $defSort = $isEdit ? (int)$f['sorting'] : ((int)$db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('plug_tournament_fields')) + 1);
        $curType = $isEdit ? (string)$f['field_type'] : 'input';
        $curEdit = $isEdit ? (string)$f['edit_role'] : 'user';
        $curView = $isEdit ? (string)$f['view_role'] : 'guest';
        $curOpts = $isEdit ? implode("\n", TournamentService::decodeStringList((string)($f['options_json'] ?? ''))) : '';
        $curAct  = $isEdit ? !empty($f['is_active']) : true;

        $roleSelect = static function (string $name, string $cur) use ($e): string {
            $h = '<select name="' . $name . '" style="max-width:200px;">';
            foreach (TournamentService::roleOptions() as $rk => $rl) {
                $h .= '<option value="' . $e($rk) . '"' . ($cur === $rk ? ' selected' : '') . '>' . $e($rl) . '</option>';
            }
            return $h . '</select>';
        };

        $icoPrev = '';
        $curIco = trim((string)($f['icon_file'] ?? ''));
        if ($curIco !== '' && TournamentService::hasImageFile('fields', $curIco)) {
            $u = self::acpImg(TournamentService::imageUrl('fields', $curIco));
            $icoPrev = '<div style="margin-bottom:6px;display:flex;align-items:center;gap:10px;"><img src="' . $e($u) . '" alt="" style="width:16px;height:16px;object-fit:contain;">'
                . '<label style="font-size:12px;"><input type="checkbox" name="delete_icon" value="1"> Grafik löschen?</label></div>';
        }

        return '<div class="mnc-ta-panel">'
            . '<div class="mnc-ta-head is-center"><span>' . ($isEdit ? 'Profilfeld bearbeiten' : 'Neues Profilfeld erstellen') . '</span></div>'
            . '<form method="post" action="index.php?route=clan-tournaments" enctype="multipart/form-data">'
            . '<input type="hidden" name="t_action" value="save_field">'
            . '<input type="hidden" name="field_id" value="' . ($isEdit ? $id : 0) . '">'
            . '<input type="hidden" name="field_form_mode" value="1">'
            . '<table class="mnc-ta-form">'
            . '<tr><td>Feldname *<span class="mnc-ta-desc">Bezeichnung des Profilfelds im Bewerbungsformular</span></td><td><input type="text" name="name" value="' . $e((string)($f['name'] ?? '')) . '" required maxlength="140" placeholder="z. B. Telefonnummer oder Steam-ID"></td></tr>'
            . '<tr><td>Sortierungsnummer<span class="mnc-ta-desc">Reihenfolge der Anzeige</span></td><td><input type="number" name="sorting" value="' . $defSort . '" min="0" style="width:120px;"></td></tr>'
            . '<tr><td>Feldtyp</td><td><select name="field_type" style="max-width:260px;">'
            . '<option value="input"' . ($curType === 'input' ? ' selected' : '') . '>Inputfeld</option>'
            . '<option value="textarea"' . ($curType === 'textarea' ? ' selected' : '') . '>Textarea</option>'
            . '<option value="select"' . ($curType === 'select' ? ' selected' : '') . '>Dropdown (Optionen unten je Zeile)</option>'
            . '</select></td></tr>'
            . '<tr><td>Dropdown-Optionen<span class="mnc-ta-desc">Nur bei Feldtyp „Dropdown“ – je Zeile eine Auswahlmöglichkeit</span></td><td><textarea name="options_text" rows="3" placeholder="Option 1&#10;Option 2">' . $e($curOpts) . '</textarea></td></tr>'
            . '<tr><td>Editier-Status<span class="mnc-ta-desc">Ab welchem Status darf das Feld ausgefüllt/bearbeitet werden?</span></td><td>' . $roleSelect('edit_role', $curEdit) . '</td></tr>'
            . '<tr><td>Sichtbarkeits-Status<span class="mnc-ta-desc">Ab welchem Status darf der Wert im Bewerberprofil gesehen werden?</span></td><td>' . $roleSelect('view_role', $curView) . '</td></tr>'
            . '<tr><td>Maximale Zeichenlänge</td><td><input type="number" name="max_length" value="' . (int)($f['max_length'] ?? 60) . '" min="1" max="500" style="width:120px;"></td></tr>'
            . '<tr><td>Feld-Optionen</td><td style="display:flex;gap:14px;flex-wrap:wrap;">'
            . '<label><input type="checkbox" name="is_required" value="1"' . (!empty($f['is_required']) ? ' checked' : '') . '> Pflichtfeld</label>'
            . '<label><input type="checkbox" name="numbers_only" value="1"' . (!empty($f['numbers_only']) ? ' checked' : '') . '> Nur Zahlen</label>'
            . '<label><input type="checkbox" name="allow_bbcode" value="1"' . (!empty($f['allow_bbcode']) ? ' checked' : '') . '> BBCode erlauben</label>'
            . '<label><input type="checkbox" name="hide_value" value="1"' . (!empty($f['hide_value']) ? ' checked' : '') . '> Wert als „Link öffnen“ verbergen</label>'
            . '<label><input type="checkbox" name="is_active" value="1"' . ($curAct ? ' checked' : '') . '> Aktiv</label>'
            . '</td></tr>'
            . '<tr><td>Verlinkung Anfang / Ende (optional)<span class="mnc-ta-desc">Verlinkt die Benutzereingabe automatisch (z. B. https://steamcommunity.com/id/ + Eingabe)</span></td><td style="display:flex;gap:8px;flex-wrap:wrap;"><input type="text" name="link_prefix" value="' . $e((string)($f['link_prefix'] ?? '')) . '" placeholder="Anfang (z. B. https://...)" style="flex:1;min-width:180px;"><input type="text" name="link_suffix" value="' . $e((string)($f['link_suffix'] ?? '')) . '" placeholder="Ende (optional)" style="flex:1;min-width:140px;"></td></tr>'
            . '<tr><td>Feld-Icon (optimal 16×16 px)<span class="mnc-ta-desc">Optionales Symbol für die Übersicht</span></td><td>' . $icoPrev . '<input type="file" name="icon_file" accept="image/*"></td></tr>'
            . '</table>'
            . '<div class="mnc-ta-submit"><button type="submit" class="mnc-ta-btn-green">Speichern</button>'
            . '<a class="mnc-ta-pill" href="index.php?route=clan-tournaments&amp;tab=fields">Abbruch</a></div>'
            . '</form></div>';
    }

    // =========================================================================
    // TAB 6: FEHLVERSUCHE
    // =========================================================================

    private static function renderLocksTab(AdminApp $admin): string
    {
        $db = $admin->app()->db();
        $e = static fn(mixed $v): string => Security::escape($v);
        TournamentService::cleanupExpiredLocks($db);
        $locks = $db->fetchAll('SELECT * FROM ' . $db->table('plug_tournament_locks') . ' ORDER BY locked_at DESC LIMIT 100');
        $rows = '';
        foreach ($locks as $lk) {
            $rows .= '<tr><td><strong>' . $e($lk['ip_address']) . '</strong></td><td>' . (int)$lk['attempts'] . '</td><td>#' . (int)$lk['entry_id'] . '</td>'
                . '<td>' . date('d.m.Y H:i', (int)$lk['locked_at']) . '</td><td style="font-size:11.5px;">' . $e(mb_substr((string)$lk['user_agent'], 0, 80)) . '</td>'
                . '<td><form method="post" action="index.php?route=clan-tournaments" style="display:inline;"><input type="hidden" name="t_action" value="unlock_ip"><input type="hidden" name="lock_id" value="' . (int)$lk['id'] . '"><button type="submit" class="mnc-ta-pill">Entsperren</button></form></td></tr>';
        }
        return '<div class="mnc-ta-panel"><div class="mnc-ta-head"><span>Fehlversuche beim Bewerber-Login (automatische 24h-Sperre nach 3 Fehlversuchen)</span></div>'
            . '<table class="mnc-ta-tbl"><thead><tr><th>IP-Adresse</th><th>Versuche</th><th>Bewerber</th><th>Zeitpunkt</th><th>Browser</th><th>Aktion</th></tr></thead><tbody>'
            . ($rows ?: '<tr><td colspan="6" class="mnc-muted" style="text-align:center;padding:16px;">Zurzeit gibt es keine Fehlversuche beim Einloggen.</td></tr>')
            . '</tbody></table></div>';
    }

    // =========================================================================
    // TAB 7: ADMIN-STATISTIK (INKL. INTERNE INFOS)
    // =========================================================================

    private static function renderStatsTab(AdminApp $admin): string
    {
        $e = static fn(mixed $v): string => Security::escape($v);
        $s = TournamentService::computeStats($admin->app()->db(), $admin->app()->config());

        $kvRow = static function (string $k1, string|int $v1, string $k2 = '', string|int $v2 = '', string $k3 = '', string|int $v3 = ''): string {
            return '<tr>'
                . '<td class="is-k">' . $k1 . '</td><td class="is-v">' . $v1 . '</td>'
                . '<td class="is-k">' . $k2 . '</td><td class="is-v">' . $v2 . '</td>'
                . '<td class="is-k">' . $k3 . '</td><td class="is-v">' . $v3 . '</td>'
                . '</tr>';
        };

        $winRows = '';
        foreach ($s['winners'] as $w) {
            $wId = (int)($w['winner_entry_id'] ?? 0);
            $wLink = $wId > 0
                ? '<a href="../index.php?route=tournaments&amp;view=applicant&amp;tid=' . $wId . '" target="_blank" rel="noopener" title="Profil vom Sieger anschauen">' . $e($w['winner_name']) . '</a>'
                : $e($w['winner_name']);
            $tLink = '<a href="index.php?route=clan-tournaments&amp;tab=tournaments&amp;view_id=' . (int)$w['tournament_id'] . '" title="Turnier anschauen">' . $e($w['tournament_title']) . '</a>';
            $exPid = (int)($w['extra_player_id'] ?? 0);
            $exHtml = $exPid > 0
                ? '<a href="../index.php?route=tournaments&amp;view=player&amp;pid=' . $exPid . '" target="_blank" rel="noopener">' . $e($w['extra']) . '</a>'
                : $e($w['extra']);
            $winRows .= '<tr class="is-win">'
                . '<td colspan="2">' . $wLink . '</td>'
                . '<td colspan="2">' . $tLink . '</td>'
                . '<td colspan="2">' . $exHtml . '</td>'
                . '</tr>';
        }
        if ($winRows === '') {
            $winRows = '<tr class="is-win"><td colspan="6" class="mnc-muted">Noch keine abgeschlossenen Turniere mit Sieger.</td></tr>';
        }

        return '<div class="mnc-ta-panel"><div style="overflow-x:auto;"><table class="mnc-ta-st-tbl">'
            . '<tr class="is-head"><td colspan="6">Statistik</td></tr>'
            . '<tr class="is-head"><td colspan="6">Infos zu den Turnieren</td></tr>'
            . $kvRow('Turniere gesamt', (int)$s['total_tournaments'], 'Davon offen', (int)$s['open_tournaments'], 'Davon abgeschlossen', (int)$s['finished_tournaments'])
            . $kvRow('Für Sie sichtbar', (int)$s['visible_tournaments'], 'Mit Vorrunde', (int)$s['with_group_stage'], 'Teams', (int)$s['team_tournaments'])
            . $kvRow('Einzelspieler', (int)$s['solo_tournaments'], 'Mit Achtelfinale', (int)$s['with_r16'], 'Ohne Achtelfinale', (int)$s['without_r16'])
            . '<tr class="is-head"><td colspan="6">Infos von den Bewerbern</td></tr>'
            . $kvRow('Spieler/Teamleader', (int)$s['entries_total'], 'Mitspieler', (int)$s['players_total'], 'Eingetragene Mitspieler', (int)$s['inline_players_total'])
            . $kvRow('Spieler/Teamleader registriert', (int)$s['entries_registered'], 'Spieler/Teamleader noch registriert', (int)$s['entries_still_reg'], 'Spieler/Teamleader als Gäste', (int)$s['entries_guests'])
            . $kvRow('Mitspieler registriert', (int)$s['players_registered'], 'Mitspieler noch registriert', (int)$s['players_still_reg'], 'Mitspieler als Gäste', (int)$s['players_guests'])
            . $kvRow('Screenshots', (int)$s['screenshots_total'], '&nbsp;', '&nbsp;', '&nbsp;', '&nbsp;')
            . '<tr class="is-head"><td colspan="6">Zusatzinfo</td></tr>'
            . $kvRow('Locations / Server', (int)$s['locations_count'], 'Maps / Arenas', (int)$s['maps_count'], 'Games', (int)$s['games_count'])
            . '<tr class="is-head"><td colspan="6">Interne Infos</td></tr>'
            . $kvRow('Aufrufe der Anleitung', (int)$s['views_manual'], 'Aufrufe der Bilder', (int)$s['views_pic'], 'Aufrufe der Statistik', (int)$s['views_stats'])
            . $kvRow('Aufrufe vom Turnierplan', (int)$s['views_plan'], 'Aufrufe der Druckansicht', (int)$s['views_print'], 'Aufrufe der Turnierübersicht', (int)$s['views_overview'])
            . $kvRow('Aufrufe der Bewerberansicht', (int)$s['entries_views'], 'Neues PW zusenden lassen', (int)$s['entries_pw_resets'], 'Aufrufe der Referenzübersicht', (int)$s['views_ref'])
            . $kvRow('Aufrufe der Auslosung', (int)$s['views_draw'], 'eMails an Bewerber', (int)$s['entries_mails'], 'eMails an Mitspieler', (int)$s['players_mails'])
            . $kvRow('Aufrufe der Mitspieler', (int)$s['players_views'], 'Neues PW (Mitspieler)', 0, 'Aufrufe Referenz Mitspieler', 0)
            . $kvRow('Aufrufe von Location', (int)$s['locations_views'], 'Aufrufe von Maps', (int)$s['maps_views'], 'Aufrufe von Games', (int)$s['games_views'])
            . '<tr class="is-head"><td colspan="6">Die letzten Gewinner</td></tr>'
            . '<tr class="is-sub"><td colspan="2">Spielername</td><td colspan="2">Turnier</td><td colspan="2">Zusatzinfo</td></tr>'
            . $winRows
            . '<tr class="is-head"><td colspan="6" style="padding:5px;">&nbsp;</td></tr>'
            . '</table></div></div>';
    }

    // =========================================================================
    // TAB 8: BEBILDERTE ANLEITUNG (100 % CLEAN-ROOM MIT VEKTOR-UI-GRAFIKEN)
    // =========================================================================

    private static function renderManualTab(AdminApp $admin): string
    {
        TournamentService::incrementConfigCounter($admin->app()->db(), $admin->app()->config(), 'views_manual');

        $pin = static fn(int $n): string => '<span class="mnc-ta-man-pin">' . $n . '</span>';
        $svgPin = static fn(int $cx, int $cy, int $n): string =>
            '<circle cx="' . $cx . '" cy="' . $cy . '" r="11" fill="#dc2626" stroke="#fff" stroke-width="2"/>'
            . '<text x="' . $cx . '" y="' . ($cy + 4) . '" text-anchor="middle" fill="#fff" font-family="system-ui,sans-serif" font-size="11" font-weight="800">' . $n . '</text>';

        $svgFrame = static function (string $title, string $inner, int $h = 240): string {
            return '<svg viewBox="0 0 640 ' . $h . '" xmlns="http://www.w3.org/2000/svg">'
                . '<rect x="1" y="1" width="638" height="' . ($h - 2) . '" rx="8" fill="#ffffff" stroke="#cde2d3" stroke-width="1.5"/>'
                . '<rect x="1" y="1" width="638" height="30" rx="8" fill="#18552d"/>'
                . '<rect x="1" y="21" width="638" height="10" fill="#18552d"/>'
                . '<text x="320" y="20" text-anchor="middle" fill="#ffffff" font-family="system-ui,sans-serif" font-size="12" font-weight="700">' . $title . '</text>'
                . $inner
                . '</svg>';
        };

        $section = static function (string $anchor, string $title, string $svg, string $caption, string $textHtml): string {
            return '<div id="' . $anchor . '" class="mnc-ta-head">'
                . '<span>' . $title . '</span>'
                . '<span class="mnc-ta-man-nav">'
                . '<a href="#mnc-man-bottom" title="Nach unten">&darr;</a>'
                . '<a href="#mnc-man-top" title="Nach oben">&uarr;</a>'
                . '</span></div>'
                . '<div class="mnc-ta-man-sec">'
                . '<div class="mnc-ta-man-fig" onclick="mncTaManZoom(this)" title="Zum Vergrößern anklicken">' . $svg . '<div class="mnc-ta-man-figcap">' . $caption . ' (Klick zum Vergrößern)</div></div>'
                . '<div class="mnc-ta-man-txt">' . $textHtml . '</div>'
                . '</div>';
        };

        // 1. Turnier erstellen
        $svg1 = $svgFrame('Neues Turnier erstellen',
            '<rect x="16" y="42" width="190" height="24" rx="4" fill="#f7fbf8" stroke="#e2ece5"/><text x="24" y="58" font-family="system-ui,sans-serif" font-size="11" font-weight="700" fill="#14532d">Turniertitel *</text>'
            . '<rect x="216" y="42" width="380" height="24" rx="4" fill="#fff" stroke="#cbd5e1"/><text x="224" y="58" font-family="system-ui,sans-serif" font-size="11" fill="#334155">Winter Cup 2026</text>'
            . '<rect x="16" y="72" width="190" height="24" rx="4" fill="#f7fbf8" stroke="#e2ece5"/><text x="24" y="88" font-family="system-ui,sans-serif" font-size="11" font-weight="700" fill="#14532d">Mit oder ohne Vorrunde</text>'
            . '<rect x="216" y="72" width="240" height="24" rx="4" fill="#eaf5ee" stroke="#2b8a3e" stroke-width="1.5"/><text x="224" y="88" font-family="system-ui,sans-serif" font-size="11" font-weight="700" fill="#14532d">Mit Vorrunde (Gruppen A–H) &#9662;</text>'
            . '<rect x="16" y="102" width="190" height="24" rx="4" fill="#f7fbf8" stroke="#e2ece5"/><text x="24" y="118" font-family="system-ui,sans-serif" font-size="11" font-weight="700" fill="#14532d">Teams oder Einzelspieler</text>'
            . '<rect x="216" y="102" width="240" height="24" rx="4" fill="#eaf5ee" stroke="#2b8a3e" stroke-width="1.5"/><text x="224" y="118" font-family="system-ui,sans-serif" font-size="11" font-weight="700" fill="#14532d">Team &#9662;</text>'
            . '<rect x="16" y="132" width="190" height="24" rx="4" fill="#f7fbf8" stroke="#e2ece5"/><text x="24" y="148" font-family="system-ui,sans-serif" font-size="11" font-weight="700" fill="#14532d">Mit oder ohne Achtelfinale</text>'
            . '<rect x="216" y="132" width="240" height="24" rx="4" fill="#eaf5ee" stroke="#2b8a3e" stroke-width="1.5"/><text x="224" y="148" font-family="system-ui,sans-serif" font-size="11" font-weight="700" fill="#14532d">Achtelfinale (32 Plätze) &#9662;</text>'
            . '<rect x="240" y="170" width="160" height="26" rx="13" fill="#237a3f"/><text x="320" y="187" text-anchor="middle" font-family="system-ui,sans-serif" font-size="11" font-weight="700" fill="#fff">Turnier erstellen</text>'
            . $svgPin(472, 114, 1),
            210
        );

        // 2. Adminbereich Turnier (Hauptmenü + Turnier bearbeiten)
        $svg2 = $svgFrame('Turniermanager Hauptmenü &amp; Turnier bearbeiten',
            '<rect x="16" y="42" width="608" height="24" rx="4" fill="#eef7f1" stroke="#cde2d3"/>'
            . '<text x="28" y="58" font-family="system-ui,sans-serif" font-size="10" font-weight="800" fill="#14532d">GAME   |   TITEL                  |   ANMELDUNG           |   TIMER       |   STATUS   |   OPTION</text>'
            . '<rect x="16" y="68" width="608" height="28" fill="#fff" stroke="#e2ece5"/>'
            . '<text x="28" y="86" font-family="system-ui,sans-serif" font-size="11" fill="#1e293b">COD4    Testturnier die 13te     32 / 0 / 0 / 0 / 32     abgelaufen     aktiv         &#9998;   &#10006;</text>'
            . $svgPin(282, 82, 1) . $svgPin(594, 82, 2)
            . '<rect x="16" y="110" width="608" height="26" rx="4" fill="#18552d"/>'
            . '<rect x="24" y="116" width="14" height="14" rx="2" fill="rgba(255,255,255,.25)" stroke="#fff"/><text x="31" y="127" text-anchor="middle" font-family="system-ui,sans-serif" font-size="11" font-weight="800" fill="#fff">+</text>'
            . '<text x="48" y="127" font-family="system-ui,sans-serif" font-size="11" font-weight="700" fill="#fff">Ansicht Vorrunde / Gruppenansicht</text>'
            . '<rect x="492" y="114" width="124" height="18" rx="4" fill="#fff"/><text x="554" y="126" text-anchor="middle" font-family="system-ui,sans-serif" font-size="10" font-weight="700" fill="#14532d">&#9998; Vorrunde bearbeiten</text>'
            . '<rect x="16" y="142" width="145" height="72" rx="6" fill="#fff" stroke="#2b8a3e"/><rect x="16" y="142" width="145" height="18" rx="5" fill="#e5f2e9"/><text x="24" y="154" font-family="system-ui,sans-serif" font-size="10" font-weight="800" fill="#14532d">GRUPPE A</text>'
            . '<rect x="20" y="164" width="137" height="18" rx="3" fill="#d4f2dc"/><text x="26" y="177" font-family="system-ui,sans-serif" font-size="10" font-weight="700" fill="#14532d">1  Team 11         6 P</text>'
            . '<rect x="20" y="186" width="137" height="18" rx="3" fill="#fad8d8"/><text x="26" y="199" font-family="system-ui,sans-serif" font-size="10" fill="#991b1b">3  Team 17         3 P</text>'
            . '<rect x="172" y="142" width="452" height="72" rx="6" fill="#f8fcf9" stroke="#cde2d3"/>'
            . '<text x="184" y="164" font-family="system-ui,sans-serif" font-size="11" font-weight="700" fill="#14532d">Spielplan (per [+] aufklappbar) &amp; Screenshot-Upload</text>'
            . '<text x="184" y="184" font-family="system-ui,sans-serif" font-size="10.5" fill="#475569">Sa. 19.12.2026   Team 13  VS  Team 17   15 : 5   3 : 0   COD MW   vacant   [Bild] [Upload]</text>'
            . $svgPin(31, 123, 3) . $svgPin(554, 123, 4) . $svgPin(572, 180, 5),
            230
        );

        // 3. Vorrunde & KO Runde bearbeiten
        $svg3 = $svgFrame('Vorrunde bearbeiten &amp; KO Runde bearbeiten',
            '<rect x="16" y="42" width="290" height="86" rx="6" fill="#f4faf6" stroke="#2b8a3e"/>'
            . '<rect x="16" y="42" width="290" height="20" rx="5" fill="#e5f2e9"/><text x="161" y="56" text-anchor="middle" font-family="system-ui,sans-serif" font-size="10.5" font-weight="800" fill="#14532d">&#9745; Gruppe A (4-Spalten-Raster A–H)</text>'
            . '<rect x="28" y="68" width="266" height="22" rx="4" fill="#d4f2dc" stroke="#7dd89b"/><text x="36" y="83" font-family="system-ui,sans-serif" font-size="10.5" font-weight="700" fill="#14532d">&#9745; Team 13 (kommt weiter – grün)</text>'
            . '<rect x="28" y="96" width="266" height="22" rx="4" fill="#fad8d8" stroke="#f0a8a8"/><text x="36" y="111" font-family="system-ui,sans-serif" font-size="10.5" font-weight="700" fill="#991b1b">&#9744; Team 25 (scheidet aus – rot)</text>'
            . '<rect x="322" y="42" width="302" height="86" rx="6" fill="#fff" stroke="#cde2d3"/>'
            . '<rect x="322" y="42" width="302" height="20" rx="5" fill="#dcefe2"/><text x="473" y="56" text-anchor="middle" font-family="system-ui,sans-serif" font-size="10" font-weight="800" fill="#14532d">SPIELZEITEN GRUPPE A</text>'
            . '<text x="332" y="80" font-family="system-ui,sans-serif" font-size="10" fill="#14532d" font-weight="700">Team 13</text><text x="388" y="80" font-family="system-ui,sans-serif" font-size="10" font-weight="800">VS</text><text x="412" y="80" font-family="system-ui,sans-serif" font-size="10" fill="#991b1b" font-weight="700">Team 17</text>'
            . '<rect x="466" y="68" width="26" height="18" rx="3" fill="#d4f2dc" stroke="#7dd89b"/><text x="479" y="80" text-anchor="middle" font-family="system-ui,sans-serif" font-size="10" font-weight="700" fill="#14532d">15</text>'
            . '<rect x="498" y="68" width="26" height="18" rx="3" fill="#fad8d8" stroke="#f0a8a8"/><text x="511" y="80" text-anchor="middle" font-family="system-ui,sans-serif" font-size="10" font-weight="700" fill="#991b1b">5</text>'
            . '<text x="538" y="81" font-family="system-ui,sans-serif" font-size="11" font-weight="800" fill="#1d4ed8">&#9745; W</text>'
            . '<text x="332" y="110" font-family="system-ui,sans-serif" font-size="10" fill="#475569">K.o.-Turnierbaum: 1. Runde Dropdowns &rarr; VF &rarr; HF &rarr; &#9733; Finale + Platz 3</text>'
            . '<rect x="16" y="142" width="140" height="44" rx="6" fill="#fff" stroke="#2b8a3e" stroke-width="1.5"/><text x="26" y="160" font-family="system-ui,sans-serif" font-size="10" font-weight="700" fill="#1e293b">Team 11 &#9662;</text><text x="26" y="177" font-family="system-ui,sans-serif" font-size="10" font-weight="700" fill="#1e293b">Team 13 &#9662;</text>'
            . '<line x1="156" y1="164" x2="210" y2="164" stroke="#94b89f" stroke-width="2"/>'
            . '<rect x="210" y="142" width="120" height="44" rx="6" fill="#f8fbf9" stroke="#94b89f"/><text x="220" y="168" font-family="system-ui,sans-serif" font-size="10" fill="#64748b">Viertelfinale (auto)</text>'
            . '<line x1="330" y1="164" x2="384" y2="164" stroke="#94b89f" stroke-width="2"/>'
            . '<rect x="384" y="142" width="108" height="44" rx="6" fill="#fffbeb" stroke="#eab308" stroke-width="2"/><text x="438" y="168" text-anchor="middle" font-family="system-ui,sans-serif" font-size="10.5" font-weight="800" fill="#92400e">&#9733; FINALE</text>'
            . '<rect x="506" y="142" width="118" height="44" rx="6" fill="#fff7ed" stroke="#ea580c" stroke-width="1.5"/><text x="565" y="168" text-anchor="middle" font-family="system-ui,sans-serif" font-size="10.5" font-weight="800" fill="#9a3412">PLATZ 3 &amp; 4</text>'
            . $svgPin(92, 52, 1) . $svgPin(284, 79, 2) . $svgPin(552, 77, 3) . $svgPin(565, 146, 4),
            204
        );

        // 4. Adminbereich Teams & Spieler
        $svg4 = $svgFrame('Adminbereich Teams &amp; Spieler',
            '<rect x="16" y="42" width="210" height="24" rx="5" fill="#fff" stroke="#cbd5e1"/><text x="24" y="58" font-family="system-ui,sans-serif" font-size="10.5" fill="#334155">Testturnier die 13te &#9662;</text>'
            . '<rect x="232" y="42" width="36" height="24" rx="5" fill="#237a3f"/><text x="250" y="58" text-anchor="middle" font-family="system-ui,sans-serif" font-size="10.5" font-weight="700" fill="#fff">Go</text>'
            . '<rect x="442" y="42" width="136" height="24" rx="5" fill="#fff" stroke="#cbd5e1"/><text x="450" y="58" font-family="system-ui,sans-serif" font-size="10.5" fill="#94a3b8">Bewerber-ID...</text>'
            . '<rect x="584" y="42" width="36" height="24" rx="5" fill="#237a3f"/><text x="602" y="58" text-anchor="middle" font-family="system-ui,sans-serif" font-size="10.5" font-weight="700" fill="#fff">Go</text>'
            . '<rect x="16" y="76" width="608" height="24" rx="4" fill="#18552d"/><text x="28" y="92" font-family="system-ui,sans-serif" font-size="10" font-weight="700" fill="#fff">NR.   |   NAME (Spieler)             |   REG.-USER   |   TURNIER             |   AKTIV   |   OPTION</text>'
            . '<rect x="16" y="102" width="608" height="28" fill="#fff" stroke="#e2ece5"/><text x="28" y="120" font-family="system-ui,sans-serif" font-size="11" fill="#1e293b">1       Meins (3 / 0 / 31)             Ja (grün)        Testturnier die 13te    Ja          &#9998;  &#10006;  &#128065;</text>'
            . '<rect x="16" y="130" width="608" height="28" fill="#fafdfb" stroke="#e2ece5"/><text x="28" y="148" font-family="system-ui,sans-serif" font-size="11" fill="#1e293b">2       Team 2 (3 / 0 / 31)           Nein (rot)       Testturnier die 13te    Ja          &#9998;  &#10006;  &#128065;</text>'
            . $svgPin(142, 54, 1) . $svgPin(512, 54, 2) . $svgPin(178, 116, 3),
            178
        );

        // 5. Spiele, Maps & Server
        $svg5 = $svgFrame('Spiele, Maps &amp; Server (Dropdowns)',
            '<rect x="16" y="42" width="608" height="84" rx="6" fill="#fff" stroke="#cde2d3"/>'
            . '<rect x="16" y="42" width="608" height="22" rx="5" fill="#18552d"/><text x="26" y="57" font-family="system-ui,sans-serif" font-size="10.5" font-weight="700" fill="#fff">1. Map\'s oder Arenas afghan</text>'
            . '<rect x="26" y="72" width="120" height="46" rx="4" fill="#dcefe2" stroke="#2b8a3e"/><text x="86" y="99" text-anchor="middle" font-family="system-ui,sans-serif" font-size="10" font-weight="700" fill="#14532d">160 × 80 Bild</text>'
            . '<text x="164" y="84" font-family="system-ui,sans-serif" font-size="10.5" fill="#1e293b">Sortierung: 1   |   Name: afghan   |   Standard: Nein   |   Aktiv: Ja</text>'
            . '<text x="164" y="106" font-family="system-ui,sans-serif" font-size="10.5" fill="#475569">Pfad: uploads/tournaments/maps/...   |   Option: &#9998;  &#10006;</text>'
            . '<rect x="16" y="136" width="296" height="44" rx="6" fill="#f7fbf8" stroke="#2b8a3e"/><text x="28" y="156" font-family="system-ui,sans-serif" font-size="11" font-weight="700" fill="#14532d">Games (COD4, COD MW2, COD BO, …)</text><text x="28" y="172" font-family="system-ui,sans-serif" font-size="10" fill="#475569">16×16 Icon + Vorrang + Aktiv + Bearbeiten</text>'
            . '<rect x="328" y="136" width="296" height="44" rx="6" fill="#f7fbf8" stroke="#2b8a3e"/><text x="340" y="156" font-family="system-ui,sans-serif" font-size="11" font-weight="700" fill="#14532d">Location / Server (IP:Port &amp; Passwort)</text><text x="340" y="172" font-family="system-ui,sans-serif" font-size="10" fill="#475569">Vorbelegung für alle neuen Turniere</text>'
            . $svgPin(602, 53, 1) . $svgPin(296, 158, 2) . $svgPin(608, 158, 3),
            196
        );

        // 6. Konfiguration, Fehlversuche & Profilfelder
        $svg6 = $svgFrame('Konfiguration, Fehlversuche &amp; Profilfelder',
            '<rect x="16" y="42" width="196" height="122" rx="6" fill="#f7fbf8" stroke="#2b8a3e"/>'
            . '<text x="26" y="62" font-family="system-ui,sans-serif" font-size="11" font-weight="800" fill="#14532d">Konfiguration</text>'
            . '<text x="26" y="82" font-family="system-ui,sans-serif" font-size="10" fill="#334155">&bull; Clantag &amp; Limits</text>'
            . '<text x="26" y="100" font-family="system-ui,sans-serif" font-size="10" fill="#16a34a" font-weight="700">&bull; Ordner-Rechte &amp; MB</text>'
            . '<text x="26" y="118" font-family="system-ui,sans-serif" font-size="10" fill="#334155">&bull; E-Mail &amp; PN-Empfänger</text>'
            . '<text x="26" y="136" font-family="system-ui,sans-serif" font-size="10" fill="#334155">&bull; Navbox-Scroll &amp; Captcha</text>'
            . '<rect x="222" y="42" width="196" height="122" rx="6" fill="#fff5f5" stroke="#dc2626"/>'
            . '<text x="232" y="62" font-family="system-ui,sans-serif" font-size="11" font-weight="800" fill="#991b1b">Fehlversuche (IP-Schutz)</text>'
            . '<text x="232" y="84" font-family="system-ui,sans-serif" font-size="10" fill="#334155">3 falsche Gast-Passwörter</text>'
            . '<text x="232" y="102" font-family="system-ui,sans-serif" font-size="10" fill="#991b1b" font-weight="700">&rarr; 24 Stunden IP-Sperre</text>'
            . '<text x="232" y="124" font-family="system-ui,sans-serif" font-size="10" fill="#334155">Jederzeit 1-Klick entsperrbar</text>'
            . '<rect x="428" y="42" width="196" height="122" rx="6" fill="#f7fbf8" stroke="#2b8a3e"/>'
            . '<text x="438" y="62" font-family="system-ui,sans-serif" font-size="11" font-weight="800" fill="#14532d">Profilfelder</text>'
            . '<text x="438" y="82" font-family="system-ui,sans-serif" font-size="10" fill="#334155">&bull; Input / Textarea / Dropdown</text>'
            . '<text x="438" y="100" font-family="system-ui,sans-serif" font-size="10" fill="#334155">&bull; Pflichtfeld &amp; Rollen-Rechte</text>'
            . '<text x="438" y="118" font-family="system-ui,sans-serif" font-size="10" fill="#334155">&bull; Auto-Verlinkung &amp; BBCode</text>'
            . '<text x="438" y="136" font-family="system-ui,sans-serif" font-size="10" fill="#334155">&bull; 16×16 Feld-Icon</text>'
            . $svgPin(196, 56, 1) . $svgPin(402, 56, 2) . $svgPin(608, 56, 3),
            182
        );

        // 7. Homepage: Navboxen, Turnierübersicht, Detail & Spielplan
        $svg7 = $svgFrame('Homepage: Navbox „Turnier neu“, Detailansicht &amp; Spielplan',
            '<rect x="16" y="42" width="150" height="162" rx="6" fill="#fff" stroke="#cde2d3"/>'
            . '<rect x="16" y="42" width="150" height="22" rx="5" fill="#18552d"/><text x="91" y="57" text-anchor="middle" font-family="system-ui,sans-serif" font-size="10.5" font-weight="700" fill="#fff">Turnier neu</text>'
            . '<rect x="26" y="72" width="130" height="32" rx="4" fill="#144926"/><text x="91" y="92" text-anchor="middle" font-family="system-ui,sans-serif" font-size="9.5" font-weight="700" fill="#86efac">Turnier-Banner</text>'
            . '<rect x="26" y="112" width="130" height="44" rx="5" fill="#fdecec" stroke="#f5bcbc"/><text x="91" y="128" text-anchor="middle" font-family="system-ui,sans-serif" font-size="9.5" font-weight="800" fill="#b91c1c">ANMELDUNG</text><text x="91" y="144" text-anchor="middle" font-family="system-ui,sans-serif" font-size="9" fill="#b91c1c">Grün = offen / Rot = zu</text>'
            . '<rect x="52" y="164" width="78" height="20" rx="10" fill="#fff5f5" stroke="#f5bcbc"/><text x="91" y="178" text-anchor="middle" font-family="system-ui,sans-serif" font-size="10" font-weight="700" fill="#b91c1c">32 / 32</text>'
            . '<rect x="180" y="42" width="444" height="162" rx="6" fill="#f8fcf9" stroke="#cde2d3"/>'
            . '<rect x="180" y="42" width="444" height="58" rx="5" fill="#144926"/>'
            . '<text x="402" y="64" text-anchor="middle" font-family="system-ui,sans-serif" font-size="12" font-weight="800" fill="#fff">Testturnier die 13te</text>'
            . '<rect x="260" y="72" width="84" height="20" rx="5" fill="rgba(255,255,255,.15)" stroke="#fff"/><text x="302" y="86" text-anchor="middle" font-family="system-ui,sans-serif" font-size="9.5" font-weight="700" fill="#fff">Bewerber</text>'
            . '<rect x="356" y="72" width="84" height="20" rx="5" fill="#fff"/><text x="398" y="86" text-anchor="middle" font-family="system-ui,sans-serif" font-size="9.5" font-weight="800" fill="#14532d">Spielplan</text>'
            . '<rect x="452" y="72" width="84" height="20" rx="5" fill="rgba(255,255,255,.15)" stroke="#fff"/><text x="494" y="86" text-anchor="middle" font-family="system-ui,sans-serif" font-size="9.5" font-weight="700" fill="#fff">Drucken</text>'
            . '<rect x="196" y="112" width="412" height="16" rx="8" fill="#e2ece5"/><rect x="196" y="112" width="308" height="16" rx="8" fill="#237a3f"/><text x="350" y="124" text-anchor="middle" font-family="system-ui,sans-serif" font-size="9.5" font-weight="800" fill="#fff">Fortschritt 75%</text>'
            . '<text x="196" y="150" font-family="system-ui,sans-serif" font-size="10.5" fill="#1e293b">&bull; Spielplan öffnet in voller Portalbreite ohne Seitenboxen</text>'
            . '<text x="196" y="170" font-family="system-ui,sans-serif" font-size="10.5" fill="#1e293b">&bull; Bewerberprofil &amp; Bearbeiten inkl. BBCode-Editor &amp; 31 Mitspieler-Slots</text>'
            . '<text x="196" y="190" font-family="system-ui,sans-serif" font-size="10.5" fill="#1e293b">&bull; Druckansicht öffnet sofort den Browser-Druckdialog mit allen Seiten</text>'
            . $svgPin(150, 128, 1) . $svgPin(302, 82, 2) . $svgPin(398, 82, 3) . $svgPin(494, 82, 4),
            218
        );

        return '<div id="mnc-man-top" class="mnc-ta-panel">'
            . '<div class="mnc-ta-head is-center"><span>Anleitung – Turniermanager 2.0 (MyNextCMS)</span></div>'
            . '<div class="mnc-ta-man-toc">'
            . '<div><h4>Adminbereich Turniermanager</h4><ul>'
            . '<li>&bull; <a href="#mnc-man-1">1. Turnier erstellen (Basisformat)</a></li>'
            . '<li>&bull; <a href="#mnc-man-2">2. Adminbereich Turnier (Übersicht &amp; Bearbeiten)</a></li>'
            . '<li>&bull; <a href="#mnc-man-3">3. Vorrunde &amp; KO Runde bearbeiten</a></li>'
            . '<li>&bull; <a href="#mnc-man-4">4. Adminbereich Teams &amp; Spieler</a></li>'
            . '<li>&bull; <a href="#mnc-man-5">5. Spiele, Maps &amp; Server</a></li>'
            . '<li>&bull; <a href="#mnc-man-6">6. Konfiguration, Fehlversuche &amp; Profilfelder</a></li>'
            . '</ul></div>'
            . '<div><h4>Homepage (Frontend)</h4><ul>'
            . '<li>&bull; <a href="#mnc-man-7">7. Navboxen, Turnieransicht, Spielplan &amp; Bewerber</a></li>'
            . '</ul></div></div>'
            . $section('mnc-man-1', '1. Turnier erstellen', $svg1, 'Assistent: Neues Turnier erstellen',
                '<p>' . $pin(1) . '<strong>Grundformat festlegen:</strong> <em>Vorrunde vs. Direkt-K.o.</em>, <em>Team vs. Einzelspieler</em> und <em>Achtelfinale vs. Viertelfinale</em> bestimmen die Turnierstruktur (8, 16 oder 32 Plätze) und sollten vor dem Start korrekt gewählt werden.</p>'
                . '<p>Soll ein Turnier später komplett ersetzt werden, kannst du beim Löschen alle bestehenden Bewerber bequem in ein anderes Turnier verschieben (<strong>Bewerber swappen</strong>).</p>'
            )
            . $section('mnc-man-2', '2. Adminbereich Turnier (Übersicht &amp; Bearbeiten)', $svg2, 'Hauptmenü &amp; Turnier bearbeiten',
                '<p>' . $pin(1) . '<strong>Anmelde-Zähler:</strong> Zeigt <code>Aktiv / Inaktiv / Gesperrt / Mitspieler / Gesamt</code> – ein Klick springt direkt zur gefilterten Liste in <em>Teams &amp; Spieler</em>.</p>'
                . '<p>' . $pin(2) . '<strong>Optionen:</strong> Über den Stift öffnest du <em>Turnier bearbeiten</em>, über das rote Symbol löschst du das Turnier (optional mit Bewerber-Swap).</p>'
                . '<p>' . $pin(3) . '<strong>Spielplan auf-/zuklappen:</strong> Die Gruppenkarten <strong>GRUPPE A–H</strong> und der <strong>K.o.-Turnierbaum</strong> sind immer sichtbar. Ein Klick auf <strong>[+]</strong> klappt den zugehörigen Spielplan auf bzw. zu.</p>'
                . '<p>' . $pin(4) . '<strong>Vorrunde / KO Runde bearbeiten:</strong> Führt direkt in die jeweilige Bearbeitungsmaske.</p>'
                . '<p>' . $pin(5) . '<strong>Match-Screenshots:</strong> Direkt im Spielplan per Klick in der Lightbox ansehen oder neue Screenshots per 1-Klick-Modal hochladen.</p>'
            )
            . $section('mnc-man-3', '3. Vorrunde &amp; KO Runde bearbeiten', $svg3, 'Gruppen-Zuweisung, Wertung &amp; K.o.-Bracket',
                '<p>' . $pin(1) . '<strong>Gruppen aktivieren:</strong> Über die Checkbox im Gruppenkopf (<code>Gruppe A</code>–<code>H</code>) aktivierst du die benötigten Gruppen; fehlende Gruppenspiele werden beim Speichern automatisch angelegt.</p>'
                . '<p>' . $pin(2) . '<strong>Weiterkommen markieren:</strong> Die Checkbox links neben jedem Team-Dropdown markiert grün (kommt weiter) oder rot (scheidet aus).</p>'
                . '<p>' . $pin(3) . '<strong>Wertungs-Haken (W):</strong> Nur Vorrunden-Partien mit gesetztem <code>W</code>-Haken fließen in die Punktwertung ein. Sieg, Niederlage und Unentschieden werden live grün, rot und gelb gefärbt.</p>'
                . '<p>' . $pin(4) . '<strong>KO Runde &amp; Platz 3:</strong> In der 1. K.o.-Runde werden die Paarungen per Dropdown gewählt; alle Folgerunden (Viertel-, Halbfinale, <strong>★ Finale</strong> und optional <strong>Platz 3 und 4</strong>) schreiben sich nach dem Speichern automatisch fort.</p>'
            )
            . $section('mnc-man-4', '4. Adminbereich Teams &amp; Spieler', $svg4, 'Bewerber- &amp; Teamverwaltung',
                '<p>' . $pin(1) . '<strong>Turnierfilter:</strong> Filtert alle Bewerber gezielt auf ein einzelnes Turnier.</p>'
                . '<p>' . $pin(2) . '<strong>Bewerber-ID-Suche:</strong> Springt direkt zu einem bestimmten Bewerber anhand seiner ID.</p>'
                . '<p>' . $pin(3) . '<strong>Spielerzähler:</strong> Bei Team-Turnieren steht hinter dem Teamnamen <code>(eingetragene Spieler / Mitspieler-Bewerbungen / max. Plätze)</code>. Registrierte Benutzer erscheinen automatisch in ihrer ACP-Statusfarbe.</p>'
            )
            . $section('mnc-man-5', '5. Spiele, Maps &amp; Server', $svg5, 'Verwaltung von Maps, Games &amp; Locations',
                '<p>' . $pin(1) . '<strong>Maps / Arenas:</strong> Werden mit 160×80-Vorschaubild, Sortierung, Standard-Flag, Aktiv-Status und Pfad gelistet (5 pro Seite). Über <em>Neue Map anlegen</em> oder das Bearbeiten-Icon lassen sich Bilder jederzeit tauschen.</p>'
                . '<p>' . $pin(2) . '<strong>Games:</strong> 16×16-Spielicons für die Turnierübersicht, Profil-Tabs und ACP-Tabellen.</p>'
                . '<p>' . $pin(3) . '<strong>Location / Server:</strong> Hinterlege mindestens je eine Map, ein Game und eine Location, damit diese beim Turnier-Assistenten direkt vorbelegt werden können.</p>'
            )
            . $section('mnc-man-6', '6. Konfiguration, Fehlversuche &amp; Profilfelder', $svg6, 'System-Einstellungen, IP-Sperren &amp; Custom-Felder',
                '<p>' . $pin(1) . '<strong>Konfiguration:</strong> Steuert Clantag, Upload-Limits, Verzeichnis-Rechte &amp; Speicherverbrauch, E-Mail-/PN-Benachrichtigungen bei neuen Bewerbungen, CMS-Captcha sowie Scroll-Verhalten der Seitenboxen.</p>'
                . '<p>' . $pin(2) . '<strong>Fehlversuche:</strong> Nach 3 falschen Gast-Passwort-Versuchen beim Bearbeiten einer Bewerbung wird die IP automatisch für 24 Stunden gesperrt und kann hier manuell entsperrt werden.</p>'
                . '<p>' . $pin(3) . '<strong>Profilfelder:</strong> Beliebige Zusatzfelder (Inputfeld, Textarea oder Dropdown) mit Rollen-Rechten, Pflichtfeld-Markierung, Auto-Verlinkung, BBCode und 16×16-Icon.</p>'
            )
            . $section('mnc-man-7', '7. Homepage: Navboxen, Turnieransicht, Spielplan &amp; Bewerber', $svg7, 'Frontend-Ansichten &amp; Navboxen',
                '<p>' . $pin(1) . '<strong>Seitenboxen:</strong> Unter <em>Navigation &amp; Widgets</em> stehen <strong>Turnier neu</strong>, <strong>Turnier alt</strong> und <strong>Turniere</strong> bereit. Grüner Kasten = Anmeldung offen, roter Kasten = Anmeldung geschlossen.</p>'
                . '<p>' . $pin(2) . '<strong>Bewerberübersicht &amp; Profil bearbeiten:</strong> Zeigt alle Teilnehmer in ACP-Statusfarben. Eigentümer und Admins können über <em>Profil bearbeiten</em> alle Daten inkl. BBCode-Editor, Team-Banner und Mitspieler pflegen.</p>'
                . '<p>' . $pin(3) . '<strong>Spielplan &amp; Auslosung:</strong> Der Spielplan blendet automatisch die Seitenboxen aus, damit alle Gruppen A–H und das 4-Spalten-K.o.-Bracket in voller Breite lesbar sind.</p>'
                . '<p>' . $pin(4) . '<strong>Druckansicht &amp; Profil-Tab:</strong> Die Druckansicht öffnet sofort den Druckdialog mit dem gesamten Turnier. Registrierte Teilnehmer erhalten automatisch den Profil-Tab <strong>Turniere</strong>, und Termine erscheinen im Eventkalender.</p>'
            )
            . '<div id="mnc-man-bottom" class="mnc-ta-submit"><a class="mnc-ta-pill" href="#mnc-man-top">&uarr; Nach oben</a></div>'
            . '</div>'
            . '<div id="mnc-ta-man-lb" class="mnc-ta-modal-bg" onclick="if(event.target===this)this.classList.remove(\'is-open\')"><div id="mnc-ta-man-zoom" class="mnc-ta-man-zoom" onclick="document.getElementById(\'mnc-ta-man-lb\').classList.remove(\'is-open\')"></div></div>'
            . '<script>function mncTaManZoom(fig){var b=document.getElementById("mnc-ta-man-lb"),z=document.getElementById("mnc-ta-man-zoom"),s=fig.querySelector("svg");if(b&&z&&s){z.innerHTML=s.outerHTML;b.classList.add("is-open");}}</script>';
    }

    // =========================================================================
    // POST-HANDLER (ALLE 2.0 + LEGACY TEST-#47 ACTIONS)
    // =========================================================================

    private static function handlePost(Request $request, AdminApp $admin, array $cfg): Response
    {
        $app = $admin->app();
        $db = $app->db();
        $action = $request->postString('t_action');
        $me = $app->auth()->user();
        $meName = $me !== null ? (string)$me['username'] : 'Admin';

        // 1. Legacy-Create (100 % Test #47 kompatibel)
        if ($action === 'create') {
            $title = mb_substr(trim($request->postString('title')), 0, 140);
            if ($title !== '') {
                $fmt = $request->postString('format', 'ko') === 'league' ? 'league' : 'ko';
                $maxP = max(2, min(32, $request->postInt('max_participants', 8)));
                $startsRaw = $request->postString('starts_at');
                $startsTs = $startsRaw !== '' ? (int)(strtotime($startsRaw) ?: time()) : time() + 86400;
                $newId = $db->insert('plug_tournaments', [
                    'title'            => $title,
                    'game'             => mb_substr($request->postString('game'), 0, 80),
                    'format'           => $fmt,
                    'team_size'        => mb_substr($request->postString('team_size', '1on1'), 0, 24),
                    'max_participants' => $maxP,
                    'status'           => 'open',
                    'rules'            => $request->postString('rules'),
                    'starts_at'        => $startsTs,
                    'winner_name'      => '',
                    'created_at'       => time(),
                    'is_active'        => 1,
                    'is_finished'      => 0,
                    'info_text'        => '',
                    'prizes_text'      => '',
                    'mapcycle_text'    => '',
                    'group_slots_json' => '',
                    'group_active_json'=> '',
                    'group_advancers_json' => '',
                ]);
                Session::flash('success', 'Turnier "' . $title . '" wurde angelegt.');
                return Response::redirect('index.php?route=clan-tournaments&manage=' . $newId);
            }
            return Response::redirect('index.php?route=clan-tournaments');
        }

        // 2. 1:1 Wizard Create
        if ($action === 'create_wizard') {
            $title = mb_substr(trim($request->postString('title')), 0, 140);
            if ($title === '') {
                $title = 'Neues Turnier';
            }
            $hasGroup = $request->postInt('has_group_stage', 0) === 1 ? 1 : 0;
            $isTeam   = $request->postInt('is_team_mode', 1) === 1 ? 1 : 0;
            $hasR16   = $request->postInt('has_round16', 0) === 1 ? 1 : 0;
            $maxP     = $hasGroup === 1 ? ($hasR16 === 1 ? 32 : 16) : ($hasR16 === 1 ? 16 : 8);
            $newId = $db->insert('plug_tournaments', [
                'title'            => $title,
                'game'             => '',
                'format'           => 'ko',
                'team_size'        => $isTeam === 1 ? '2on2' : '1on1',
                'max_participants' => $maxP,
                'status'           => 'open',
                'rules'            => '',
                'starts_at'        => time() + 86400,
                'winner_name'      => '',
                'created_at'       => time(),
                'has_group_stage'  => $hasGroup,
                'is_team_mode'     => $isTeam,
                'has_round16'      => $hasR16,
                'has_third_place'  => 1,
                'rounds_count'     => 1,
                'max_team_players' => $isTeam === 1 ? 2 : 1,
                'default_loc_id'   => max(0, $request->postInt('default_loc_id', 0)),
                'default_map_id'   => max(0, $request->postInt('default_map_id', 0)),
                'is_active'        => 1,
                'is_finished'      => 0,
                'info_text'        => '',
                'prizes_text'      => '',
                'mapcycle_text'    => '',
                'group_slots_json' => '',
                'group_active_json'=> '',
                'group_advancers_json' => '',
            ]);
            Session::flash('success', 'Turnier "' . $title . '" wurde erstellt. Vervollständige jetzt die Details.');
            return Response::redirect('index.php?route=clan-tournaments&tab=tournaments&edit=' . $newId);
        }

        if ($action === 'update_tournament') {
            $tid = $request->postInt('tournament_id', 0);
            $t = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournaments') . ' WHERE id = ? LIMIT 1', [$tid]);
            if ($t === null) {
                return Response::redirect('index.php?route=clan-tournaments');
            }
            $gid = max(0, $request->postInt('game_id', 0));
            $gName = '';
            if ($gid > 0) {
                $gName = (string)($db->fetchValue('SELECT name FROM ' . $db->table('plug_tournament_games') . ' WHERE id = ? LIMIT 1', [$gid]) ?? '');
            }
            $banner = (string)($t['banner_file'] ?? '');
            if ($request->postInt('banner_delete', 0) === 1) {
                $banner = '';
            }
            $bannerUp = $request->file('banner_file');
            if ($bannerUp !== null && !empty($bannerUp['tmp_name'])) {
                $up = TournamentService::handleImageUpload($bannerUp, 'banners', 't_' . $tid, 2048);
                if ($up['ok'] && !empty($up['filename'])) {
                    $banner = (string)$up['filename'];
                }
            }
            $parseDt = static fn(string $s): int => $s !== '' ? (int)(strtotime($s) ?: 0) : 0;
            $isFin = $request->postInt('is_finished', 0) === 1 ? 1 : 0;
            $db->update('plug_tournaments', [
                'game_id'           => $gid,
                'game'              => $gName !== '' ? $gName : (string)$t['game'],
                'default_loc_id'    => max(0, $request->postInt('default_loc_id', 0)),
                'default_map_id'    => max(0, $request->postInt('default_map_id', 0)),
                'title'             => mb_substr(trim($request->postString('title', (string)$t['title'])), 0, 140),
                'banner_file'       => $banner,
                'max_team_players'  => max(1, min(32, $request->postInt('max_team_players', 2))),
                'allow_team_apps'   => $request->postInt('allow_team_apps', 0) === 1 ? 1 : 0,
                'rounds_count'      => max(0, min(99, $request->postInt('rounds_count', 1))),
                'min_age'           => max(0, min(99, $request->postInt('min_age', 0))),
                'reg_start'         => $parseDt($request->postString('reg_start')),
                'reg_end'           => $parseDt($request->postString('reg_end')),
                'min_role_apply'    => mb_substr($request->postString('min_role_apply', 'guest'), 0, 24),
                'min_role_view'     => mb_substr($request->postString('min_role_view', 'guest'), 0, 24),
                'draw_at'           => $parseDt($request->postString('draw_at')),
                'require_approval'  => $request->postInt('require_approval', 0) === 1 ? 1 : 0,
                'allow_self_result' => $request->postInt('allow_self_result', 0) === 1 ? 1 : 0,
                'allow_self_screen' => $request->postInt('allow_self_screen', 0) === 1 ? 1 : 0,
                'has_third_place'   => $request->postInt('has_third_place', 0) === 1 ? 1 : 0,
                'is_active'         => $request->postInt('is_active', 0) === 1 ? 1 : 0,
                'is_finished'       => $isFin,
                'status'            => $isFin === 1 ? 'finished' : (!empty($t['draw_done']) ? 'running' : 'open'),
                'info_text'         => $request->postString('info_text'),
                'rules'             => $request->postString('rules'),
                'prizes_text'       => $request->postString('prizes_text'),
                'mapcycle_text'     => $request->postString('mapcycle_text'),
                'edited_by'         => $meName,
                'edited_at'         => time(),
                'edit_count'        => (int)($t['edit_count'] ?? 0) + 1,
            ], ['id' => $tid]);
            Session::flash('success', 'Turnier wurde aktualisiert.');
            return Response::redirect('index.php?route=clan-tournaments&tab=tournaments&edit=' . $tid);
        }

        if ($action === 'run_draw') {
            $tid = $request->postInt('tournament_id', 0);
            $ok = TournamentService::performDraw($db, $tid);
            Session::flash($ok ? 'success' : 'danger', $ok ? 'Auslosung durchgeführt & Spielplan erstellt.' : 'Mindestens 2 aktive Teilnehmer erforderlich.');
            return Response::redirect('index.php?route=clan-tournaments&tab=tournaments&edit=' . $tid);
        }

        if ($action === 'reset_draw') {
            $tid = $request->postInt('tournament_id', 0);
            $db->delete('plug_tournament_draws', ['tournament_id' => $tid]);
            $db->delete('plug_tournament_matches', ['tournament_id' => $tid]);
            $db->update('plug_tournaments', ['draw_done' => 0, 'status' => 'open', 'group_slots_json' => '', 'group_active_json' => ''], ['id' => $tid]);
            Session::flash('success', 'Auslosung wurde zurückgesetzt.');
            return Response::redirect('index.php?route=clan-tournaments&tab=tournaments&edit=' . $tid);
        }

        if ($action === 'save_groups') {
            $tid = $request->postInt('tournament_id', 0);
            $t = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournaments') . ' WHERE id = ? LIMIT 1', [$tid]);
            if ($t === null) {
                return Response::redirect('index.php?route=clan-tournaments');
            }
            $pWin  = $request->postInt('point_win', 3);
            $pDraw = $request->postInt('point_draw', 1);
            $pLoss = $request->postInt('point_loss', 0);
            $maxG = !empty($t['has_round16']) ? 8 : 4;
            $slots = [];
            $activeG = [];
            $advancers = [];
            for ($g = 1; $g <= $maxG; $g++) {
                if ($request->postInt('active_g_' . $g, 0) === 1) {
                    $activeG[$g] = 1;
                }
                for ($s = 1; $s <= 4; $s++) {
                    $idx = ($g - 1) * 4 + $s;
                    $eid = max(0, $request->postInt('slot_' . $idx, 0));
                    if ($eid > 0) {
                        $slots[$idx] = $eid;
                        $db->update('plug_tournament_entries', ['group_num' => $g], ['id' => $eid, 'tournament_id' => $tid]);
                    }
                    if ($request->postInt('adv_slot_' . $idx, 0) === 1) {
                        $advancers[$idx] = 1;
                    }
                }
            }
            $db->update('plug_tournaments', [
                'point_win'            => $pWin,
                'point_draw'           => $pDraw,
                'point_loss'           => $pLoss,
                'group_slots_json'     => (string)json_encode($slots),
                'group_active_json'    => (string)json_encode($activeG),
                'group_advancers_json' => (string)json_encode($advancers),
                'draw_done'            => $slots !== [] ? 1 : (int)$t['draw_done'],
                'edited_by'            => $meName,
                'edited_at'            => time(),
                'edit_count'           => (int)($t['edit_count'] ?? 0) + 1,
            ], ['id' => $tid]);

            // Fehlende Vorrunden-Spiele für aktivierte Gruppen automatisch anlegen (6 Partien je 4er-Gruppe)
            $pairs = [[1, 2], [3, 4], [1, 3], [2, 4], [1, 4], [2, 3]];
            $mTbl = $db->table('plug_tournament_matches');
            for ($g = 1; $g <= $maxG; $g++) {
                if (empty($activeG[$g])) {
                    continue;
                }
                $exCnt = (int)($db->fetchValue("SELECT COUNT(*) FROM {$mTbl} WHERE tournament_id = ? AND stage = 'group' AND group_num = ?", [$tid, $g]) ?? 0);
                if ($exCnt > 0) {
                    continue;
                }
                $slotNo = 1;
                foreach ($pairs as [$sA, $sB]) {
                    $ea = (int)($slots[($g - 1) * 4 + $sA] ?? 0);
                    $eb = (int)($slots[($g - 1) * 4 + $sB] ?? 0);
                    $db->insert('plug_tournament_matches', [
                        'tournament_id' => $tid,
                        'round_num'     => 1,
                        'match_slot'    => $slotNo++,
                        'entry_a_id'    => $ea,
                        'entry_b_id'    => $eb,
                        'score_a'       => 0,
                        'score_b'       => 0,
                        'status'        => 'pending',
                        'stage'         => 'group',
                        'group_num'     => $g,
                        'is_rated'      => 0,
                        'location_id'   => (int)($t['default_loc_id'] ?? 0),
                        'map_id'        => (int)($t['default_map_id'] ?? 0),
                    ]);
                }
            }

            // Vorrunden-Matches aktualisieren
            $mDt = (array)$request->post('m_dt', []);
            $mA  = (array)$request->post('m_a', []);
            $mB  = (array)$request->post('m_b', []);
            $mSa = (array)$request->post('m_sa', []);
            $mSb = (array)$request->post('m_sb', []);
            $mRt = (array)$request->post('m_rated', []);
            $mLc = (array)$request->post('m_loc', []);
            $mMp = (array)$request->post('m_map', []);
            foreach ($mA as $midRaw => $aVal) {
                $mid = (int)$midRaw;
                $sa = max(0, (int)($mSa[$mid] ?? 0));
                $sb = max(0, (int)($mSb[$mid] ?? 0));
                $rated = !empty($mRt[$mid]) ? 1 : 0;
                $pa = $rated ? ($sa > $sb ? $pWin : ($sa < $sb ? $pLoss : $pDraw)) : 0;
                $pb = $rated ? ($sb > $sa ? $pWin : ($sb < $sa ? $pLoss : $pDraw)) : 0;
                $dtStr = trim((string)($mDt[$mid] ?? ''));
                $db->update('plug_tournament_matches', [
                    'scheduled_at' => $dtStr !== '' ? (int)(strtotime($dtStr) ?: 0) : 0,
                    'entry_a_id'   => (int)$aVal,
                    'entry_b_id'   => (int)($mB[$mid] ?? 0),
                    'score_a'      => $sa,
                    'score_b'      => $sb,
                    'is_rated'     => $rated,
                    'points_a'     => $pa,
                    'points_b'     => $pb,
                    'status'       => $rated === 1 ? 'done' : 'pending',
                    'location_id'  => (int)($mLc[$mid] ?? 0),
                    'map_id'       => (int)($mMp[$mid] ?? 0),
                    'edited_by'    => $meName,
                    'edited_at'    => time(),
                ], ['id' => $mid, 'tournament_id' => $tid]);
            }
            Session::flash('success', 'Vorrunde wurde gespeichert.');
            return Response::redirect('index.php?route=clan-tournaments&tab=tournaments&group_edit=' . $tid);
        }

        if ($action === 'save_ko') {
            $tid = $request->postInt('tournament_id', 0);
            $tRow = $db->fetchOne('SELECT edit_count FROM ' . $db->table('plug_tournaments') . ' WHERE id = ? LIMIT 1', [$tid]);
            $db->update('plug_tournaments', [
                'has_third_place' => $request->postInt('has_third_place', 0) === 1 ? 1 : 0,
                'edited_by'       => $meName,
                'edited_at'       => time(),
                'edit_count'      => (int)($tRow['edit_count'] ?? 0) + 1,
            ], ['id' => $tid]);
            $kDt = (array)$request->post('k_dt', []);
            $kA  = (array)$request->post('k_a', []);
            $kB  = (array)$request->post('k_b', []);
            $kSa = (array)$request->post('k_sa', []);
            $kSb = (array)$request->post('k_sb', []);
            $kLc = (array)$request->post('k_loc', []);
            $kMp = (array)$request->post('k_map', []);
            foreach ($kA as $midRaw => $aVal) {
                $mid = (int)$midRaw;
                $aId = (int)$aVal;
                $bId = (int)($kB[$mid] ?? 0);
                $sa = max(0, (int)($kSa[$mid] ?? 0));
                $sb = max(0, (int)($kSb[$mid] ?? 0));
                $win = ($aId > 0 && $bId > 0 && $sa !== $sb) ? ($sa > $sb ? $aId : $bId) : 0;
                $dtStr = trim((string)($kDt[$mid] ?? ''));
                $db->update('plug_tournament_matches', [
                    'scheduled_at'    => $dtStr !== '' ? (int)(strtotime($dtStr) ?: 0) : 0,
                    'entry_a_id'      => $aId,
                    'entry_b_id'      => $bId,
                    'score_a'         => $sa,
                    'score_b'         => $sb,
                    'winner_entry_id' => $win,
                    'status'          => $win > 0 ? 'done' : 'pending',
                    'is_rated'        => $win > 0 ? 1 : 0,
                    'location_id'     => (int)($kLc[$mid] ?? 0),
                    'map_id'          => (int)($kMp[$mid] ?? 0),
                    'edited_by'       => $meName,
                    'edited_at'       => time(),
                ], ['id' => $mid, 'tournament_id' => $tid]);
            }
            TournamentService::syncKoProgression($db, $tid);
            Session::flash('success', 'KO-Runde wurde gespeichert & Sieger fortgeschrieben.');
            return Response::redirect('index.php?route=clan-tournaments&tab=tournaments&ko_edit=' . $tid);
        }

        if ($action === 'upload_match_screen') {
            $tid = $request->postInt('tournament_id', 0);
            $mid = $request->postInt('match_id', 0);
            $screenUp = $request->file('screen_file');
            if ($mid > 0 && $screenUp !== null && !empty($screenUp['tmp_name'])) {
                $up = TournamentService::handleImageUpload($screenUp, 'screens', 'screen_' . $mid, 4096);
                if ($up['ok'] && !empty($up['filename'])) {
                    $db->update('plug_tournament_matches', [
                        'screen_file'   => (string)$up['filename'],
                        'screen_width'  => (int)($up['width'] ?? 0),
                        'screen_height' => (int)($up['height'] ?? 0),
                    ], ['id' => $mid, 'tournament_id' => $tid]);
                    Session::flash('success', 'Screenshot wurde hochgeladen.');
                } else {
                    Session::flash('danger', (string)($up['error'] ?? 'Upload fehlgeschlagen.'));
                }
            }
            return Response::redirect('index.php?route=clan-tournaments&tab=tournaments&edit=' . $tid);
        }

        if ($action === 'reactivate') {
            $tid = $request->postInt('tournament_id', 0);
            $db->update('plug_tournaments', ['is_finished' => 0, 'status' => 'running'], ['id' => $tid]);
            Session::flash('success', 'Turnier wurde wieder aktiviert.');
            return Response::redirect('index.php?route=clan-tournaments&tab=tournaments&edit=' . $tid);
        }

        if ($action === 'delete') {
            $tid = $request->postInt('tournament_id', 0);
            $swapId = $request->postInt('swap_target_id', 0);
            if ($swapId > 0 && $swapId !== $tid) {
                $db->update('plug_tournament_entries', ['tournament_id' => $swapId], ['tournament_id' => $tid]);
                $db->update('plug_tournament_players', ['tournament_id' => $swapId], ['tournament_id' => $tid]);
            } else {
                $db->delete('plug_tournament_entries', ['tournament_id' => $tid]);
                $db->delete('plug_tournament_players', ['tournament_id' => $tid]);
            }
            $db->delete('plug_tournament_matches', ['tournament_id' => $tid]);
            $db->delete('plug_tournament_draws', ['tournament_id' => $tid]);
            $db->delete('plug_tournaments', ['id' => $tid]);
            Session::flash('success', 'Turnier wurde vollständig entfernt.');
            return Response::redirect('index.php?route=clan-tournaments');
        }

        // Legacy + 2.0 Teilnehmer & Match Actions (100 % Test #47 kompatibel)
        if ($action === 'add_entry') {
            $tid = $request->postInt('tournament_id', 0);
            $pName = mb_substr(trim($request->postString('participant_name')), 0, 120);
            if ($tid > 0 && $pName !== '') {
                $dup = $db->fetchValue(
                    'SELECT id FROM ' . $db->table('plug_tournament_entries') . ' WHERE tournament_id = ? AND LOWER(participant_name) = LOWER(?) LIMIT 1',
                    [$tid, $pName]
                );
                if ($dup === null) {
                    $cnt = (int)$db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('plug_tournament_entries') . ' WHERE tournament_id = ?', [$tid]);
                    $db->insert('plug_tournament_entries', [
                        'tournament_id'      => $tid,
                        'user_id'            => 0,
                        'participant_name'   => $pName,
                        'nick'               => $pName,
                        'seed'               => $cnt + 1,
                        'checked_in'         => 1,
                        'created_at'         => time(),
                        'is_active'          => 1,
                        'is_locked'          => 0,
                        'info_text'          => '',
                        'team_players_json'  => '',
                        'custom_fields_json' => '',
                    ]);
                    Session::flash('success', 'Teilnehmer "' . $pName . '" wurde hinzugefügt.');
                }
            }
            return Response::redirect('index.php?route=clan-tournaments&manage=' . $tid);
        }

        if ($action === 'remove_entry') {
            $tid = $request->postInt('tournament_id', 0);
            $db->delete('plug_tournament_entries', ['id' => $request->postInt('entry_id', 0), 'tournament_id' => $tid]);
            Session::flash('success', 'Teilnehmer wurde entfernt.');
            return Response::redirect('index.php?route=clan-tournaments&tab=teams&tid=' . $tid);
        }

        if ($action === 'remove_player') {
            $db->delete('plug_tournament_players', ['id' => $request->postInt('player_id', 0)]);
            Session::flash('success', 'Teammitglied wurde entfernt.');
            return Response::redirect('index.php?route=clan-tournaments&tab=teams');
        }

        if ($action === 'generate_bracket') {
            $tid = $request->postInt('tournament_id', 0);
            $ok = TournamentService::generateLegacySchedule($db, $tid);
            Session::flash($ok ? 'success' : 'danger', $ok ? 'Turnierbaum / Spielplan wurde generiert und Turnier gestartet.' : 'Mindestens 2 Teilnehmer erforderlich.');
            return Response::redirect('index.php?route=clan-tournaments&manage=' . $tid);
        }

        if ($action === 'report_match') {
            $tid = $request->postInt('tournament_id', 0);
            $mid = $request->postInt('match_id', 0);
            $res = TournamentService::reportLegacyMatchResult($db, $tid, $mid, max(0, $request->postInt('score_a', 0)), max(0, $request->postInt('score_b', 0)));
            Session::flash($res['ok'] ? 'success' : 'danger', $res['message']);
            return Response::redirect('index.php?route=clan-tournaments&manage=' . $tid);
        }

        if ($action === 'admin_update_entry') {
            $eid = $request->postInt('entry_id', 0);
            $en = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournament_entries') . ' WHERE id = ? LIMIT 1', [$eid]);
            if ($en !== null) {
                $isV2 = $request->postInt('entry_form_v2', 0) === 1;
                if ($isV2) {
                    $rawPlayers = (array)$request->post('team_players', []);
                    $cleanP = [];
                    foreach ($rawPlayers as $rp) {
                        $s = mb_substr(trim((string)$rp), 0, 60);
                        if ($s !== '') {
                            $cleanP[] = $s;
                        }
                    }
                } else {
                    $pLines = preg_split('/\r?\n/', $request->postString('team_players_text')) ?: [];
                    $cleanP = array_values(array_filter(array_map('trim', $pLines), static fn(string $s): bool => $s !== ''));
                }

                $cfVals = TournamentService::decodeCustomValues((string)($en['custom_fields_json'] ?? ''));
                if ($isV2) {
                    foreach (TournamentService::loadActiveFields($db) as $fld) {
                        $fid = (int)$fld['id'];
                        $cfVals[$fid] = mb_substr(trim($request->postString('cf_' . $fid)), 0, max(1, (int)($fld['max_length'] ?? 200)));
                    }
                }

                $bannerFile = (string)($en['banner_file'] ?? '');
                if ($request->postInt('delete_banner', 0) === 1) {
                    $bannerFile = '';
                }
                $bannerUp = $request->file('banner_file');
                if ($bannerUp !== null && !empty($bannerUp['tmp_name'])) {
                    $up = TournamentService::handleImageUpload($bannerUp, 'teams', 'team_' . $eid, 2048);
                    if ($up['ok'] && !empty($up['filename'])) {
                        $bannerFile = (string)$up['filename'];
                    }
                }

                $upd = [
                    'user_id'            => max(0, $request->postInt('user_id', 0)),
                    'nick'               => mb_substr(trim($request->postString('nick')), 0, 80),
                    'participant_name'   => mb_substr(trim($request->postString('participant_name', (string)$en['participant_name'])), 0, 120),
                    'email'              => mb_substr(trim($request->postString('email')), 0, 120),
                    'email_show'         => $request->postInt('email_show', 0) === 1 ? 1 : 0,
                    'birthday'           => trim($request->postString('birthday')),
                    'country'            => mb_substr($request->postString('country', 'DE'), 0, 10),
                    'gender'             => in_array($request->postString('gender'), ['m', 'w'], true) ? $request->postString('gender') : '',
                    'homepage'           => mb_substr(trim($request->postString('homepage')), 0, 160),
                    'discord'            => mb_substr(trim($request->postString('discord')), 0, 120),
                    'discord_show'       => $isV2 ? ($request->postInt('discord_show', 0) === 1 ? 1 : 0) : (int)($en['discord_show'] ?? 0),
                    'steam'              => mb_substr(trim($request->postString('steam')), 0, 80),
                    'steam_show'         => $isV2 ? ($request->postInt('steam_show', 0) === 1 ? 1 : 0) : (int)($en['steam_show'] ?? 0),
                    'other_contact'      => mb_substr(trim($request->postString('other_contact')), 0, 200),
                    'other_show'         => $isV2 ? ($request->postInt('other_show', 0) === 1 ? 1 : 0) : (int)($en['other_show'] ?? 0),
                    'custom_fields_json' => (string)json_encode($cfVals, JSON_UNESCAPED_UNICODE),
                    'banner_file'        => $bannerFile,
                    'team_players_json'  => (string)json_encode($cleanP, JSON_UNESCAPED_UNICODE),
                    'info_text'          => $request->postString('info_text'),
                    'is_active'          => $request->postInt('is_active', 0) === 1 ? 1 : 0,
                    'is_locked'          => $request->postInt('is_locked', 0) === 1 ? 1 : 0,
                    'edited_by'          => $meName,
                    'edited_at'          => time(),
                    'edit_count'         => (int)($en['edit_count'] ?? 0) + 1,
                ];
                $newPw = trim($request->postString('new_password'));
                if ($newPw !== '') {
                    $upd['password_hash'] = Security::hashPassword($newPw);
                }
                $db->update('plug_tournament_entries', $upd, ['id' => $eid]);
                Session::flash('success', 'Bewerber wurde aktualisiert.');
                return Response::redirect('index.php?route=clan-tournaments&tab=teams&tid=' . (int)$en['tournament_id']);
            }
        }

        if ($action === 'admin_send_mail') {
            $eid = $request->postInt('entry_id', 0);
            $en = $db->fetchOne('SELECT * FROM ' . $db->table('plug_tournament_entries') . ' WHERE id = ? LIMIT 1', [$eid]);
            if ($en !== null && (string)$en['email'] !== '') {
                $app->mailer()->send((string)$en['email'], trim($request->postString('subject')), trim($request->postString('body')));
                $db->update('plug_tournament_entries', ['mail_count' => (int)($en['mail_count'] ?? 0) + 1], ['id' => $eid]);
                Session::flash('success', 'E-Mail wurde versendet.');
            }
            return Response::redirect('index.php?route=clan-tournaments&tab=teams');
        }

        if ($action === 'dd_save_map' || $action === 'dd_save_game' || $action === 'dd_save_loc') {
            $name = mb_substr(trim($request->postString('name')), 0, 100);
            $ddId = $request->postInt('dd_id', 0);
            $formMode = $request->postInt('dd_form_mode', 0) === 1;
            $isDef = $request->postInt('is_default', 0) === 1 ? 1 : 0;
            $isAct = $formMode ? ($request->postInt('is_active', 0) === 1 ? 1 : 0) : 1;
            $delImg = $request->postInt('delete_image', 0) === 1;
            if ($name !== '') {
                $imgUp = $request->file('image_file');
                if ($action === 'dd_save_map') {
                    $cur = $ddId > 0 ? $db->fetchOne('SELECT image_file FROM ' . $db->table('plug_tournament_maps') . ' WHERE id = ? LIMIT 1', [$ddId]) : null;
                    $img = ($cur !== null && !$delImg) ? (string)$cur['image_file'] : '';
                    if ($imgUp !== null && !empty($imgUp['tmp_name'])) {
                        $up = TournamentService::handleImageUpload($imgUp, 'maps', 'map', 2048);
                        if ($up['ok'] && !empty($up['filename'])) {
                            $img = (string)$up['filename'];
                        }
                    }
                    $data = [
                        'sorting'     => max(0, $request->postInt('sorting', 0)),
                        'name'        => $name,
                        'description' => mb_substr($request->postString('description'), 0, 255),
                        'image_file'  => $img,
                        'is_default'  => $isDef,
                        'is_active'   => $isAct,
                    ];
                    if ($cur !== null) {
                        $db->update('plug_tournament_maps', $data, ['id' => $ddId]);
                    } else {
                        $db->insert('plug_tournament_maps', $data);
                    }
                } elseif ($action === 'dd_save_game') {
                    $cur = $ddId > 0 ? $db->fetchOne('SELECT image_file, sorting FROM ' . $db->table('plug_tournament_games') . ' WHERE id = ? LIMIT 1', [$ddId]) : null;
                    $img = ($cur !== null && !$delImg) ? (string)$cur['image_file'] : '';
                    if ($imgUp !== null && !empty($imgUp['tmp_name'])) {
                        $up = TournamentService::handleImageUpload($imgUp, 'games', 'game', 512);
                        if ($up['ok'] && !empty($up['filename'])) {
                            $img = (string)$up['filename'];
                        }
                    }
                    $defSort = $cur !== null ? (int)$cur['sorting'] : ((int)$db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('plug_tournament_games')) + 1);
                    $data = [
                        'sorting'     => $formMode ? max(0, $request->postInt('sorting', $defSort)) : $defSort,
                        'name'        => $name,
                        'description' => mb_substr($request->postString('description'), 0, 200),
                        'image_file'  => $img,
                        'is_default'  => $isDef,
                        'is_active'   => $isAct,
                    ];
                    if ($cur !== null) {
                        $db->update('plug_tournament_games', $data, ['id' => $ddId]);
                    } else {
                        $db->insert('plug_tournament_games', $data);
                    }
                } else {
                    $cur = $ddId > 0 ? $db->fetchOne('SELECT sorting FROM ' . $db->table('plug_tournament_locations') . ' WHERE id = ? LIMIT 1', [$ddId]) : null;
                    $defSort = $cur !== null ? (int)$cur['sorting'] : ((int)$db->fetchValue('SELECT COUNT(*) FROM ' . $db->table('plug_tournament_locations')) + 1);
                    $data = [
                        'sorting'     => $formMode ? max(0, $request->postInt('sorting', $defSort)) : $defSort,
                        'name'        => $name,
                        'server_ip'   => mb_substr($request->postString('server_ip'), 0, 100),
                        'server_pw'   => mb_substr($request->postString('server_pw'), 0, 80),
                        'description' => mb_substr($request->postString('description'), 0, 255),
                        'is_default'  => $isDef,
                        'is_active'   => $isAct,
                    ];
                    if ($cur !== null) {
                        $db->update('plug_tournament_locations', $data, ['id' => $ddId]);
                    } else {
                        $db->insert('plug_tournament_locations', $data);
                    }
                }
                Session::flash('success', 'Eintrag "' . $name . '" wurde gespeichert.');
            }
            return Response::redirect('index.php?route=clan-tournaments&tab=dropdowns');
        }

        if ($action === 'dd_delete') {
            $type = $request->postString('dd_type');
            $did = $request->postInt('dd_id', 0);
            $tbl = match ($type) {
                'map'  => 'plug_tournament_maps',
                'game' => 'plug_tournament_games',
                'loc'  => 'plug_tournament_locations',
                default => '',
            };
            if ($tbl !== '' && $did > 0) {
                $db->delete($tbl, ['id' => $did]);
                Session::flash('success', 'Eintrag wurde gelöscht.');
            }
            return Response::redirect('index.php?route=clan-tournaments&tab=dropdowns');
        }

        if ($action === 'save_config') {
            $newCfg = array_merge($cfg, [
                'enabled'            => $request->postInt('enabled', 1) === 1 ? 1 : 0,
                'clan_tag'           => mb_substr(trim($request->postString('clan_tag', 'mNG |')), 0, 60),
                'max_tournaments'    => max(1, min(100, $request->postInt('max_tournaments', 10))),
                'max_teams'          => max(1, min(100, $request->postInt('max_teams', 10))),
                'allow_uploads'      => $request->postInt('allow_uploads', 1) === 1 ? 1 : 0,
                'max_pic_kb'         => max(10, min(10240, $request->postInt('max_pic_kb', 250))),
                'max_pic_width'      => max(32, min(2000, $request->postInt('max_pic_width', 480))),
                'max_pic_height'     => max(32, min(2000, $request->postInt('max_pic_height', 80))),
                'pic_min_role'       => $request->postString('pic_min_role', 'guest'),
                'upload_dir_public'   => mb_substr(trim($request->postString('upload_dir_public', 'uploads/tournaments/pics/')), 0, 120),
                'upload_dir_internal' => mb_substr(trim($request->postString('upload_dir_internal', 'uploads/tournaments/banners/')), 0, 120),
                'notify_emails'       => $request->postString('notify_emails'),
                'notify_pm_ids'       => $request->postString('notify_pm_ids'),
                'use_captcha'         => $request->postInt('use_captcha', 1) === 1 ? 1 : 0,
                'scroll_new_enabled'  => $request->postInt('scroll_new_enabled', 1) === 1 ? 1 : 0,
                'scroll_new_oldest'   => $request->postInt('scroll_new_oldest', 0) === 1 ? 1 : 0,
                'scroll_new_up'       => $request->postInt('scroll_new_up', 0) === 1 ? 1 : 0,
                'scroll_new_height'   => max(100, min(999, $request->postInt('scroll_new_height', 200))),
                'scroll_new_speed'    => max(1, min(99, $request->postInt('scroll_new_speed', 1))),
                'scroll_old_enabled'  => $request->postInt('scroll_old_enabled', 1) === 1 ? 1 : 0,
                'scroll_old_oldest'   => $request->postInt('scroll_old_oldest', 0) === 1 ? 1 : 0,
                'scroll_old_up'       => $request->postInt('scroll_old_up', 0) === 1 ? 1 : 0,
                'scroll_old_height'   => max(100, min(999, $request->postInt('scroll_old_height', 200))),
                'scroll_old_speed'    => max(1, min(99, $request->postInt('scroll_old_speed', 1))),
                'stats_link_enabled'  => $request->postInt('stats_link_enabled', 1) === 1 ? 1 : 0,
                'stats_min_role'      => $request->postString('stats_min_role', 'guest'),
                'edit_count'          => (int)($cfg['edit_count'] ?? 0) + 1,
                'edited_by'           => $meName,
                'edited_uid'          => $me !== null ? (int)$me['id'] : 0,
                'edited_at'           => time(),
            ]);
            TournamentService::saveConfig($db, $app->config(), $newCfg);
            Session::flash('success', 'Konfiguration wurde gespeichert.');
            return Response::redirect('index.php?route=clan-tournaments&tab=config');
        }

        if ($action === 'save_field') {
            $name = mb_substr(trim($request->postString('name')), 0, 160);
            $fid = $request->postInt('field_id', 0);
            $formMode = $request->postInt('field_form_mode', 0) === 1;
            $delIcon = $request->postInt('delete_icon', 0) === 1;
            if ($name !== '') {
                $cur = $fid > 0 ? $db->fetchOne('SELECT icon_file FROM ' . $db->table('plug_tournament_fields') . ' WHERE id = ? LIMIT 1', [$fid]) : null;
                $icoFile = ($cur !== null && !$delIcon) ? (string)$cur['icon_file'] : '';
                $icoUp = $request->file('icon_file');
                if ($icoUp !== null && !empty($icoUp['tmp_name'])) {
                    $up = TournamentService::handleImageUpload($icoUp, 'fields', 'field', 512);
                    if ($up['ok'] && !empty($up['filename'])) {
                        $icoFile = (string)$up['filename'];
                    }
                }
                $opts = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $request->postString('options_text')) ?: []), static fn(string $s): bool => $s !== ''));
                $data = [
                    'name'         => $name,
                    'sorting'      => max(0, $request->postInt('sorting', 0)),
                    'is_required'  => $request->postInt('is_required', 0) === 1 ? 1 : 0,
                    'edit_role'    => $request->postString('edit_role', 'user'),
                    'view_role'    => $request->postString('view_role', 'guest'),
                    'field_type'   => in_array($request->postString('field_type'), ['input', 'textarea', 'select'], true) ? $request->postString('field_type') : 'input',
                    'max_length'   => max(1, min(500, $request->postInt('max_length', 60))),
                    'numbers_only' => $request->postInt('numbers_only', 0) === 1 ? 1 : 0,
                    'hide_value'   => $request->postInt('hide_value', 0) === 1 ? 1 : 0,
                    'link_prefix'  => $request->postString('link_prefix'),
                    'link_suffix'  => $request->postString('link_suffix'),
                    'allow_bbcode' => $request->postInt('allow_bbcode', 0) === 1 ? 1 : 0,
                    'icon_file'    => $icoFile,
                    'icon_title'   => '',
                    'options_json' => (string)json_encode($opts, JSON_UNESCAPED_UNICODE),
                    'is_active'    => $formMode ? ($request->postInt('is_active', 0) === 1 ? 1 : 0) : 1,
                ];
                if ($cur !== null) {
                    $db->update('plug_tournament_fields', $data, ['id' => $fid]);
                    Session::flash('success', 'Profilfeld "' . $name . '" wurde aktualisiert.');
                } else {
                    $db->insert('plug_tournament_fields', $data);
                    Session::flash('success', 'Profilfeld "' . $name . '" wurde erstellt.');
                }
            }
            return Response::redirect('index.php?route=clan-tournaments&tab=fields');
        }

        if ($action === 'delete_field') {
            $db->delete('plug_tournament_fields', ['id' => $request->postInt('field_id', 0)]);
            Session::flash('success', 'Profilfeld wurde gelöscht.');
            return Response::redirect('index.php?route=clan-tournaments&tab=fields');
        }

        if ($action === 'unlock_ip') {
            $db->delete('plug_tournament_locks', ['id' => $request->postInt('lock_id', 0)]);
            Session::flash('success', 'IP-Sperre wurde aufgehoben.');
            return Response::redirect('index.php?route=clan-tournaments&tab=locks');
        }

        return Response::redirect('index.php?route=clan-tournaments');
    }
}
