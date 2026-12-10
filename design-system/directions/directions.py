#!/usr/bin/env python3
"""The five MyTel Remote design directions.

    python design-system/directions/directions.py

Writes 01…05 *.html (one per direction) and index.html next to this file.
build.py holds everything the five share: content, brand geometry, icons,
charts, widgets and the base style sheet. Each direction below adds its own
style sheet and arranges the same widgets its own way.
"""

from __future__ import annotations

from pathlib import Path

import build as b
from build import (DEVICES, KPIS, OPERATORS, PRODUCT, SESSIONS, T, alerts_card, avatar_menu,
                   card, chart_card, emblem, icon, kpi, link, page, paths_card, platforms_card,
                   seg, sessions_card, versions_card)

HERE = Path(__file__).resolve().parent


# --------------------------------------------------------------------------
# Shell pieces shared by the sidebar directions
# --------------------------------------------------------------------------

def shell_top(right_extra: str = "") -> str:
    return (
        '<header class="top"><div class="top-s">'
        f'<button class="iconbtn menu-btn" type="button">{icon("menu", 20)}</button>'
        f'<div class="m-brand">{b.app_icon()}<span class="m-word" dir="ltr">{PRODUCT[:-7]}<b> Remote</b></span></div>'
        f'<div class="crumb"><span data-i="console">{T["console"][0]}</span>{icon("chev", 14)}'
        f'<b data-i="page_title">{T["page_title"][0]}</b></div></div>'
        f'<div class="top-e">{right_extra}{b.top_actions()}{avatar_menu("Amir Rezaei", "امیر رضایی", "role_admin")}</div></header>')


def side_foot() -> str:
    return ('<div class="sidefoot"><div class="vrow">'
            '<button class="vpill" type="button">v1.24.0</button>'
            f'<button class="iconbtn" type="button"><span data-i="theme">{T["theme"][0]}</span>{icon("sun", 18)}</button></div>'
            f'<a href="#">{icon("book", 16)}<span data-i="docs">{T["docs"][0]}</span></a>'
            f'<a href="#">{icon("headset", 16)}<span data-i="support">{T["support"][0]}</span></a></div>')


def head_html(right: str = "") -> str:
    return ('<div class="head"><div><h1 data-i="page_title">Overview</h1>'
            f'<p data-i="page_sub">{T["page_sub"][0]}</p></div>{right or seg()}</div>')


# --------------------------------------------------------------------------
# Direction 1 — premium enterprise administration
# --------------------------------------------------------------------------

D1_CSS = """
.app{display:grid;grid-template-columns:268px minmax(0,1fr);min-height:100vh}
.brand{height:72px;padding:0 20px}
.brand-name{font-size:16.5px}
.glabel{padding:18px 12px 6px}
.item{height:38px;border-radius:9px}
.item.on::before{inset-inline-start:-12px;top:8px;bottom:8px}
.sub .item{height:32px;font-size:13px}
.sidefoot{flex-direction:row;align-items:center;gap:10px;font-size:12px}
.sidefoot .iconbtn{margin-inline-start:auto}
.sidefoot a{display:none}
.top{height:64px}
.main{min-width:0;display:flex;flex-direction:column}
.content{padding:28px;display:flex;flex-direction:column;gap:20px;max-width:1560px;width:100%;margin:0 auto}
.head h1{font-size:24px;font-weight:600}
.kpi,.card{background:var(--surface);border:1px solid var(--line);border-radius:14px;box-shadow:var(--shadow)}
.kpi:hover{transform:translateY(-2px)}
@media (max-width:1360px){.kpis{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media (max-width:1100px){.s8,.s6,.s5,.s4{grid-column:span 12}}
@media (max-width:1023px){.content{padding:18px 14px;gap:16px}}
"""

D1_BODY = ('<div class="app"><aside class="side">'
           f'<a class="brand" href="#">{emblem()}{b.wordmark()}</a>{b.nav()}{side_foot()}</aside>'
           f'<div class="main">{shell_top()}<main class="content">{head_html()}'
           '<div class="kpis">' + "".join(kpi(i) for i in KPIS) + "</div>"
           f'<div class="grid"><div class="s8">{chart_card()}</div><div class="s4">{platforms_card()}</div></div>'
           f'<div class="grid"><div class="s8">{sessions_card()}</div><div class="s4 stack">{versions_card()}{paths_card()}</div></div>'
           f'<div class="grid"><div class="s12">{alerts_card()}</div></div>'
           "</main></div></div>")


# --------------------------------------------------------------------------
# Direction 2 — minimal professional remote support
# --------------------------------------------------------------------------

D2_CSS = """
.dot.off{color:var(--muted)}
.app{min-height:100vh;display:grid;grid-template-columns:72px minmax(0,1fr)}
.rail{position:sticky;top:0;height:100vh;display:flex;flex-direction:column;align-items:center;gap:4px;padding:14px 0;background:var(--surface);border-inline-end:1px solid var(--line)}
.rail .appicon{width:38px;height:38px;margin-bottom:10px}
.rail .sep{width:24px;height:1px;background:var(--line);margin:8px 0}
.ritem{width:44px;height:44px;border-radius:12px;display:grid;place-items:center;color:var(--muted);transition:background-color var(--motion),color var(--motion)}
.ritem:hover{background:var(--surface-2);color:var(--ink)}
.ritem.on{background:var(--ink);color:var(--surface)}
.rail .avatar{margin-top:auto;width:34px;height:34px;font-size:13px}
.main{min-width:0}
.top{background:var(--bg)}
.crumb{display:none}
.m-brand{display:flex}
.m-brand .m-word{font-size:17px}
.content{max-width:1240px;margin:0 auto;padding:40px 32px 72px;display:flex;flex-direction:column;gap:48px}
.hero h1{font-size:32px;font-weight:600}
.hero p{margin:6px 0 0;color:var(--muted);font-size:16px;max-width:60ch}
.connect{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.2fr);gap:56px;align-items:start;margin-top:28px}
.connect .q-box{height:60px;border-radius:14px;padding:0 6px 0 18px;border-color:var(--line);background:var(--surface)}
.connect .q-i{font-size:18px}
.connect .q-b{height:48px;padding:0 22px;font-size:15px;border-radius:11px}
.q-title{font-size:13px;font-weight:600;color:var(--muted);margin-bottom:10px}
.recent{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:2px 32px}
.recent a{display:flex;align-items:center;gap:12px;padding:12px 0;border-bottom:1px solid var(--line-soft);min-width:0}
.recent .cell-t{font-size:14.5px;overflow:hidden;text-overflow:ellipsis}
.recent .cell-s{font-size:12.5px}
.recent .mono{margin-inline-start:auto}
.kpis{grid-template-columns:repeat(6,minmax(0,1fr));gap:0;border-block:1px solid var(--line)}
.kpi{background:none;border:0;border-radius:0;box-shadow:none;padding:22px 18px;border-inline-start:1px solid var(--line-soft);gap:8px}
.kpi:first-child{border-inline-start:0}
.kpi-ic{width:auto;height:auto;background:none}
.kpi-value{font-size:36px}
.kpi:hover{transform:none}
.kpi-spark{display:none}
.card{background:none;border:0;border-top:1px solid var(--line);border-radius:0;box-shadow:none}
.card-h{padding:24px 0 0}
.card-b{padding:18px 0 0}
.two{display:grid;grid-template-columns:minmax(0,3fr) minmax(0,2fr);gap:56px}
.two .card-h{padding-top:0}
.two .card{border-top:0}
.two>.card:first-child{padding-inline-end:56px;border-inline-end:1px solid var(--line-soft)}
.sessions-title{display:flex;align-items:baseline;justify-content:space-between;gap:16px;border-top:1px solid var(--line);padding-top:24px}
.sessions-title h2{font-size:20px}
.sessions-title span{color:var(--muted);font-size:14px}
.sessions{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:20px;margin-top:20px}
.session{display:flex;flex-direction:column;gap:20px;padding:24px;border:1px solid var(--line);border-radius:18px;background:var(--surface);transition:border-color var(--motion),transform var(--motion)}
.session:hover{border-color:var(--ink);transform:translateY(-2px)}
.session-h{display:flex;align-items:center;justify-content:space-between;gap:12px}
.duration{font-family:var(--font-head);font-size:34px;font-weight:600;line-height:1}
.duration small{font-family:var(--font-body);font-size:13px;font-weight:500;color:var(--muted);margin-inline-start:6px}
.session-d{display:flex;flex-direction:column;gap:2px}
.session-d .cell-t{font-size:15.5px}
.session-f{display:flex;align-items:center;justify-content:space-between;gap:12px}
.session-f .danger{font-size:14px}
@media (max-width:1180px){.kpis{grid-template-columns:repeat(3,minmax(0,1fr))}.sessions{grid-template-columns:minmax(0,1fr)}.two{grid-template-columns:minmax(0,1fr);gap:24px}.two>.card:first-child{padding:0;border:0}.connect{grid-template-columns:minmax(0,1fr);gap:32px}}
@media (max-width:900px){
.app{grid-template-columns:minmax(0,1fr)}
.rail{display:none}
.content{padding:24px 16px 56px;gap:36px}
.hero h1{font-size:26px}
}
@media (max-width:640px){.kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.kpi:nth-child(n+3){border-top:1px solid var(--line-soft)}.kpi{padding:16px 14px}.kpi-value{font-size:28px}.recent{grid-template-columns:minmax(0,1fr)}}
"""

RECENT = [("ACCOUNTING-PC07", "1 842 207 331", "ok"), ("CEO-MACBOOK", "2 260 917 804", "ok"),
          ("WAREHOUSE-TAB-03", "7 415 330 292", "off"), ("HR-LAPTOP-14", "3 718 204 559", "ok")]
DURATIONS = ("42", "12", "3")


def body_d2() -> str:
    keys = ("home", "monitor", "book", "globe", "group", "list", "sliders")
    rail = "".join(('<span class="sep"></span>' if key == "sliders" else "") +
                   f'<a class="ritem {"on" if key == "home" else ""}" href="#">{icon(key, 21)}</a>'
                   for key in keys)
    recent = "".join(
        f'<a href="#"><span class="dot {state}"></span><span class="cell-t"><bdi dir="ltr">{name}</bdi></span>'
        f'<span class="cell-s mono" dir="ltr">{ident}</span></a>' for name, ident, state in RECENT)
    sessions = []
    for minutes, (op, device, device_id, kind, _, _), (_, _, _, initial) in zip(DURATIONS, SESSIONS, OPERATORS):
        name_en, name_fa, op_id, _ = OPERATORS[op]
        sessions.append(
            f'<article class="session"><div class="session-h"><span class="badge b-{kind}" data-i="type_{kind}">{T["type_" + kind][0]}</span>'
            f'<button class="iconbtn" type="button">{icon("dots", 20)}</button></div>'
            f'<div class="duration"><span class="num" data-d="{minutes}">{minutes}</span><small data-i="unit_min">{T["unit_min"][0]}</small></div>'
            f'<div class="who"><span class="avatar">{initial}</span><div class="who-t">'
            f'<span class="cell-t" data-l data-en="{name_en}" data-fa="{name_fa}">{name_en}</span>'
            f'<span class="cell-s mono" dir="ltr">{op_id}</span></div></div>'
            f'<div class="session-d"><span class="cell-t"><bdi dir="ltr">{device}</bdi></span>'
            f'<span class="cell-s mono" dir="ltr">{device_id}</span></div>'
            f'<div class="session-f"><a class="more" href="#"><span data-i="col_to">{T["col_to"][0]}</span>{icon("arrow", 15)}</a>'
            f'<a class="danger" href="#"><span data-i="disconnect">{T["disconnect"][0]}</span></a></div></article>')
    return (
        '<div class="app"><aside class="rail">' + b.app_icon() + rail + '<span class="avatar">A</span></aside>'
        '<div class="main">' + shell_top() + '<main class="content">'
        f'<section class="hero"><h1 data-i="connect_title">{T["connect_title"][0]}</h1>'
        f'<p data-i="page_sub">{T["page_sub"][0]}</p>'
        f'<div class="connect"><div>{b.quick_connect()}</div>'
        f'<div><div class="q-title" data-i="recent">{T["recent"][0]}</div><div class="recent">{recent}</div></div></div></section>'
        '<div class="kpis">' + "".join(kpi(i) for i in KPIS) + "</div>"
        f'<div class="two">{chart_card()}{platforms_card()}</div>'
        f'<section><div class="sessions-title"><h2 data-i="sessions_title">{T["sessions_title"][0]}</h2>'
        f'<span data-i="sessions_sub">{T["sessions_sub"][0]}</span></div>'
        f'<div class="sessions">{"".join(sessions)}</div></section>'
        "</main></div></div>")


# --------------------------------------------------------------------------
# Direction 3 — high-density network operations
# --------------------------------------------------------------------------

D3_CSS = """
body{font-size:13px;line-height:1.45}
html[lang="fa"] body{line-height:1.7}
.app{display:grid;grid-template-columns:228px minmax(0,1fr);min-height:100vh}
.side{background:#050d18}
[data-theme="light"] .side{background:#071321}
.brand{height:52px;padding:0 14px;gap:9px}
.emblem{height:16px}
.brand-name{font-size:14px}
.nav{padding:6px 8px}
.glabel{font-size:11px;padding:12px 10px 4px;color:#5f7a97}
.item{height:30px;gap:10px;border-radius:6px;font-size:13px}
.item.on{background:rgba(22,139,255,.16);color:#83c7ff}
.item.on::before{inset-inline-start:-8px;top:6px;bottom:6px;width:2px;background:#168bff}
.sub .item{height:26px;padding-inline-start:39px;font-size:12px}
.sidefoot{flex-direction:row;align-items:center;justify-content:space-between;padding:8px 10px;font-size:11px}
.sidefoot a{display:none}
.top{height:46px;padding:0 16px;background:#050d18}
[data-theme="light"] .top{background:var(--surface)}
.main{min-width:0}
.content{padding:12px 14px 20px;display:flex;flex-direction:column;gap:12px}
.head{align-items:center}
.head h1{font-size:17px}
.ok-line{display:inline-flex;align-items:center;gap:8px;font-size:12px;color:var(--ok)}
.kpis{grid-template-columns:repeat(6,minmax(0,1fr));gap:1px;background:var(--line);border:1px solid var(--line);border-radius:8px;overflow:hidden}
.kpi{background:var(--surface);border:0;border-radius:0;box-shadow:none;padding:9px 12px;gap:2px;display:grid;grid-template-columns:26px minmax(0,1fr);grid-template-areas:"ic top" "ic val" "ic foot";column-gap:10px}
.kpi:hover{transform:none;background:var(--surface-2)}
.kpi-ic{grid-area:ic;width:26px;height:26px;border-radius:6px}
.kpi-ic .ic{width:16px;height:16px}
.kpi-top{grid-area:top;display:contents}.kpi-row{grid-area:val}.kpi-foot{grid-area:foot}
.kpi-value{font-size:22px}
.kpi-spark{display:none}
.kpi-label{font-size:11.5px}
.kpi-foot{font-size:11px}
.grid{gap:12px}
.card{background:var(--surface);border:1px solid var(--line);border-radius:8px}
.card-h{padding:8px 12px 0}
.ct{font-size:13px}.cs{font-size:11.5px;margin-top:1px}
.card-b{padding:8px 12px 10px}
.tbl{font-size:12.5px}
.tbl th{font-size:11px;padding:6px 8px}
.tbl td{padding:6px 8px}
.tbl th:first-child,.tbl td:first-child{padding-inline-start:12px}
.tbl th:last-child,.tbl td:last-child{padding-inline-end:12px}
.status{display:inline-flex;align-items:center;gap:6px;font-weight:600;font-size:12px;white-space:nowrap}
.status.online{color:var(--ok)}.status.offline{color:var(--muted)}.status.pending{color:var(--warn)}
.pf{display:inline-block;width:13px;height:13px;border-radius:4px;vertical-align:-2px;margin-inline-end:7px;background:var(--c1)}
.pf.linux{background:var(--c3)}.pf.mac{background:var(--c4)}.pf.android{background:var(--c2)}
.rowact{display:inline-flex;align-items:center;gap:10px;font-size:12px;font-weight:600}
.rowact .go{color:var(--link)}
.feed-item{padding:8px 0}
.feed-item:first-child{padding-top:0}
.feed-n{font-size:12.5px}
.feed-s{font-size:11.5px}
.minis{display:flex;flex-direction:column}
.mini{display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid var(--line-soft)}
.mini:last-child{border-bottom:0;padding-bottom:0}
.mini:first-child{padding-top:2px}
.mini .avatar{width:28px;height:28px;font-size:12px}
.mini-t{min-width:0;flex:1;display:flex;flex-direction:column;gap:2px}
.mini .cell-t{display:flex;align-items:center;gap:5px;overflow:hidden;text-overflow:ellipsis;font-size:12.5px}
.mini .cell-s{display:flex;align-items:center;gap:6px}
.mini .badge{padding:0 7px;font-size:11px}
.mini .danger{font-size:12px}
.arrowic{display:inline-flex;color:var(--muted)}
.legend{margin-top:6px;gap:2px 14px;font-size:11.5px}
.card-a .more{font-size:12px}
@media (max-width:1360px){.kpis{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media (max-width:1100px){.s8,.s6,.s5,.s4{grid-column:span 12}}
@media (max-width:1023px){.content{padding:12px;gap:10px}}
"""

PLATFORM_CLASS = {0: "", 1: "linux", 2: "mac", 3: "android"}


def devices_card() -> str:
    head_keys = (("col_device", ""), ("col_id", "hide-sm"), ("col_platform", "hide-sm"),
                 ("col_version", "hide-sm"), ("col_status", ""), ("col_last_seen", "hide-sm"), ("col_action", "act"))
    head = "".join(f'<th class="{cls}"><span data-i="{key}">{T[key][0]}</span></th>' for key, cls in head_keys)
    rows = []
    for name, ident, platform, pclass, version, status, seen_en, seen_fa in DEVICES:
        rows.append(
            f'<tr><td><span class="cell-t"><bdi dir="ltr">{name}</bdi></span></td>'
            f'<td class="hide-sm"><span class="cell-s mono id" dir="ltr">{ident}</span></td>'
            f'<td class="hide-sm"><span class="cell-s"><i class="pf {PLATFORM_CLASS[pclass]}"></i>{platform}</span></td>'
            f'<td class="hide-sm"><span class="cell-s mono" dir="ltr">{version}</span></td>'
            f'<td><span class="status {status}"><i class="dot {"ok" if status == "online" else ("warn" if status == "pending" else "off")}"></i>'
            f'<span data-i="{status}">{T[status][0]}</span></span></td>'
            f'<td class="hide-sm"><span class="cell-s" data-l data-en="{seen_en}" data-fa="{seen_fa}">{seen_en}</span></td>'
            f'<td class="act"><span class="rowact"><a class="go" href="#" data-i="connect_btn">Connect</a></span></td></tr>')
    return card("devices_title", "platforms_sub",
                f'<div class="tbl-wrap"><table class="tbl"><thead><tr>{head}</tr></thead><tbody>{"".join(rows)}</tbody></table></div>',
                link("all_devices"))


def sessions_compact() -> str:
    """One line per live session, for the narrow operations column."""
    rows = []
    for op, device, device_id, kind, started_en, started_fa in SESSIONS:
        name_en, name_fa, _, initial = OPERATORS[op]
        rows.append(
            f'<li class="mini"><span class="avatar">{initial}</span><div class="mini-t">'
            f'<span class="cell-t"><span data-l data-en="{name_en}" data-fa="{name_fa}">{name_en}</span>'
            f'<span class="arrowic">{icon("arrow", 13)}</span><bdi dir="ltr">{device}</bdi></span>'
            f'<span class="cell-s"><span class="badge b-{kind}" data-i="type_{kind}">{T["type_" + kind][0]}</span>'
            f'<i class="dot ok"></i><span data-l data-en="{started_en}" data-fa="{started_fa}">{started_en}</span></span>'
            f'</div><a class="danger" href="#" data-i="disconnect">Disconnect</a></li>')
    return card("sessions_title", "sessions_sub", '<ul class="minis">' + "".join(rows) + "</ul>",
                '<span class="badge b-ok"><i class="dot ok"></i><span data-i="live">3 live</span></span>')


def body_d3() -> str:
    ok = ('<span class="ok-line"><i class="dot ok"></i>'
          f'<span data-i="all_ok">{T["all_ok"][0]}</span></span>')
    return ('<div class="app"><aside class="side">'
            f'<a class="brand" href="#">{emblem()}{b.wordmark()}</a>{b.nav()}{side_foot()}</aside>'
            f'<div class="main">{shell_top()}<main class="content">{head_html(ok)}'
            '<div class="kpis">' + "".join(kpi(i) for i in KPIS) + "</div>"
            f'<div class="grid"><div class="s8">{devices_card()}</div><div class="s4">{sessions_compact()}</div></div>'
            f'<div class="grid"><div class="s6">{chart_card()}</div><div class="s3">{paths_card()}</div><div class="s3">{alerts_card()}</div></div>'
            "</main></div></div>")


# --------------------------------------------------------------------------
# Direction 4 — modern corporate SaaS
# --------------------------------------------------------------------------

D4_CSS = """
.app{min-height:100vh}
.topnav{position:sticky;top:0;z-index:20;height:68px;display:flex;align-items:center;gap:24px;padding:0 32px;background:var(--surface);border-bottom:1px solid var(--line)}
.topnav .appicon{width:36px;height:36px}
.wordmark{font-family:var(--font-head);font-weight:700;font-size:18px;color:var(--ink);white-space:nowrap}
.wordmark b{color:var(--accent);font-weight:700}
.tabs{display:flex;gap:2px;min-width:0;overflow-x:auto;scrollbar-width:none}
.tab{padding:8px 14px;border-radius:999px;color:var(--copy);font-weight:500;white-space:nowrap;font-size:14px}
.tab:hover{background:var(--surface-2)}
.tab.on{background:var(--accent-soft);color:var(--accent);font-weight:600}
.top-e{display:flex;align-items:center;gap:8px;margin-inline-start:auto}
.top-word{display:flex}
.content{max-width:1320px;margin:0 auto;padding:32px;display:flex;flex-direction:column;gap:24px}
.head h1{font-size:28px;font-weight:700}
.head p{font-size:15px}
.kpi,.card{background:var(--surface);border:1px solid var(--line);border-radius:20px;box-shadow:var(--shadow)}
.kpi{position:relative;overflow:hidden;padding-top:22px}
.kpi::before{content:"";position:absolute;top:0;inset-inline-start:18px;width:44px;height:3px;border-radius:0 0 3px 3px;background:var(--tone)}
.kpi:hover{transform:translateY(-4px)}
.kpi-ic{border-radius:50%}
.kpi-value{font-size:32px}
.banner{display:flex;align-items:center;gap:14px;padding:12px 12px 12px 20px;border-radius:16px;border:1px solid var(--line);background:var(--surface)}
.banner>.ic{color:var(--accent)}
.banner>span{flex:1;min-width:0}
.banner .btn{height:36px;padding:0 14px;font-size:13px}
@media (max-width:1180px){.kpis{grid-template-columns:repeat(3,minmax(0,1fr))}.s8,.s6,.s5,.s4{grid-column:span 12}.tabs{display:none}}
@media (max-width:640px){
.topnav{padding:0 10px;gap:8px}
.top-e{gap:6px}
.top-e .btn{width:38px;height:38px;padding:0}
.top-e .btn span{display:none}
.topnav .lang{display:none}
.topnav .wordmark{font-size:15px}
.content{padding:20px 14px;gap:18px}
.kpi{padding:16px 14px;gap:8px}.kpi-value{font-size:26px}
.banner{padding:12px 14px;flex-wrap:wrap}
}
"""


def body_d4() -> str:
    tabs = "".join(
        f'<a class="tab {"on" if i == 0 else ""}" href="#"><span data-i="{key}">{T[key][0]}</span></a>'
        for i, key in enumerate(("nav_overview", "nav_devices", "nav_address_books", "nav_groups",
                                 "nav_users", "nav_logs", "nav_settings")))
    top = ('<header class="topnav"><button class="iconbtn menu-btn" type="button">' + icon("menu", 20) + "</button>"
           f'<a class="m-brand top-word" href="#">{b.app_icon()}<span class="wordmark" dir="ltr">{PRODUCT[:-7]}<b> Remote</b></span></a>'
           f'<nav class="tabs">{tabs}</nav>'
           f'<div class="top-e"><button class="btn btn-primary" type="button">{icon("monitor", 18)}<span data-i="connect_btn">{T["connect_btn"][0]}</span></button>'
           f'{b.top_actions()}{avatar_menu("Amir Rezaei", "امیر رضایی", "role_admin")}</div></header>')
    banner = (f'<div class="banner">{icon("shield", 22)}<span data-i="approval_banner">{T["approval_banner"][0]}</span>'
              f'<button class="btn btn-primary" type="button"><span data-i="review">{T["review"][0]}</span>{icon("arrow", 16)}</button></div>')
    return (f'<div class="app">{top}<main class="content">'
            f'<div class="head"><div><h1 data-i="hello">{T["hello"][0]}</h1><p data-i="page_sub">{T["page_sub"][0]}</p></div>{seg()}</div>'
            f'{banner}'
            '<div class="kpis">' + "".join(kpi(i) for i in KPIS) + "</div>"
            f'<div class="grid"><div class="s8">{chart_card()}</div><div class="s4">{platforms_card()}</div></div>'
            f'<div class="grid"><div class="s7">{sessions_card()}</div><div class="s5">{alerts_card()}</div></div>'
            "</main></div>")


# --------------------------------------------------------------------------
# Direction 5 — the MyTel hybrid
# --------------------------------------------------------------------------

D5_CSS = """
.dot.off{color:var(--muted)}
.app{display:grid;grid-template-columns:256px minmax(0,1fr);min-height:100vh}
.brand{height:72px}
.main{min-width:0;display:flex;flex-direction:column;min-height:100vh}
.top{min-height:60px;padding:0 24px}
.top h1{font-size:18px;font-weight:600;white-space:nowrap}
.content{padding:24px;display:flex;flex-direction:column;gap:20px;max-width:1560px;width:100%;margin:0 auto}
.head h1{font-size:26px;font-weight:600}
.quick .q-l{position:static;width:auto;height:auto;clip:auto;overflow:visible;font-size:13px;font-weight:600;color:var(--muted);white-space:nowrap}
.m-quick{display:none}
.kpi,.card{background:var(--surface);border:1px solid var(--line);border-radius:20px}
.card{box-shadow:var(--shadow)}
[data-theme="dark"] .card{background:linear-gradient(150deg,#0c1e32,#071423);border-color:#263b53}
.kpi{transition:transform var(--motion),box-shadow var(--motion),border-color var(--motion)}
.kpi:hover{transform:translateY(-4px);border-color:#4f94cb;box-shadow:0 18px 42px rgba(0,0,0,.28)}
.kpi-ic{border-radius:12px}
.kpi-value{font-size:32px}
.card-h{padding:20px 22px 0}
.card-b{padding:14px 22px 20px}
.ct{font-size:16px}
.tbl th:first-child,.tbl td:first-child{padding-inline-start:22px}
.tbl th:last-child,.tbl td:last-child{padding-inline-end:22px}
.bar-row{grid-template-columns:minmax(0,1fr) auto 42px;row-gap:8px}
.track{height:8px}
.feed-item{padding:14px 0}
.sidefoot{padding:12px 14px}
@media (max-width:1360px){.kpis{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media (max-width:1180px){.s8,.s6,.s5,.s4{grid-column:span 12}.top .quick{display:none}.m-quick{display:flex;padding:18px 20px;border:1px solid var(--line);border-radius:20px;background:var(--surface)}}
@media (max-width:1023px){.content{padding:18px 14px;gap:16px}.top-e .quick{display:none}}
@media (max-width:640px){.kpi{padding:16px 14px;gap:8px}.kpi-value{font-size:26px}.kpi-ic{width:34px;height:34px}}
"""


def body_d5() -> str:
    return ('<div class="app"><aside class="side">'
            f'<a class="brand" href="#">{b.app_icon()}{b.wordmark()}</a>{b.nav()}{side_foot()}</aside>'
            f'<div class="main">{shell_top(b.quick_connect())}'
            '<main class="content">'
            f'<div class="m-quick">{b.quick_connect()}</div>{head_html()}'
            '<div class="kpis">' + "".join(kpi(i) for i in KPIS) + "</div>"
            f'<div class="grid"><div class="s8">{chart_card()}</div><div class="s4">{platforms_card()}</div></div>'
            f'<div class="grid"><div class="s8">{sessions_card()}</div><div class="s4 stack">{alerts_card()}{paths_card()}</div></div>'
            f'<div class="grid"><div class="s6">{versions_card()}</div></div>'
            "</main></div></div>")


# --------------------------------------------------------------------------

DIRECTIONS = [
    ("01-enterprise-admin", "Direction 1 — premium enterprise administration", "light",
     "A calm institutional console: navy rail, light content, crisp bordered cards, "
     "one accent reserved for the active item and the primary action.", D1_CSS, D1_BODY),
    ("02-support-desk", "Direction 2 — minimal professional remote support", "light",
     "The technician's desk: an icon rail, a connect bar first, live sessions as large "
     "cards, hairlines instead of cards, almost no colour.", D2_CSS, None),
    ("03-network-operations", "Direction 3 — high-density network operations", "dark",
     "An operations board: 13 px type, a counter strip, a dense device table, tight "
     "grid, status colour as the only decoration.", D3_CSS, None),
    ("04-corporate-saas", "Direction 4 — modern corporate SaaS", "light",
     "Top tabs instead of a sidebar, a greeting, round 20 px cards with icon bubbles, "
     "pill controls and a soft accent.", D4_CSS, None),
    ("05-mytel-hybrid", "Direction 5 — the MyTel hybrid", "dark",
     "The strongest parts together on the brand navy: emblem sidebar, quick connect, "
     "brand card geometry, orange primary action, dense where it helps.", D5_CSS, None),
]

BODIES = {"02-support-desk": body_d2, "03-network-operations": body_d3,
          "04-corporate-saas": body_d4, "05-mytel-hybrid": body_d5}


def index_html() -> str:
    rows = []
    for slug, title, theme, blurb, _, _ in DIRECTIONS:
        options = " · ".join(
            f'<a href="{slug}.html?lang={lang}&amp;theme={th}">{lang} / {th}</a>'
            for lang in ("en", "fa") for th in ("dark", "light"))
        rows.append(
            f'<figure><a href="{slug}.html"><img src="screenshots/{slug}-en-{theme}-1440x900.png" '
            f'alt="{title}"></a><figcaption><b>{title}</b><p>{blurb}</p>'
            f'<p class="opts">{options}</p></figcaption></figure>')
    style = (
        "body{padding:40px;max-width:1500px;margin:0 auto}"
        "h1{font-size:28px;margin-bottom:6px}p.lead{color:var(--muted);margin:0 0 32px}"
        "figure{margin:0 0 48px;display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1fr);"
        "gap:28px;align-items:start}"
        "figure img{width:100%;display:block;border:1px solid var(--line);border-radius:14px}"
        "figcaption b{font-family:var(--font-head);font-size:17px;display:block;margin-bottom:8px}"
        "figcaption p{margin:0 0 10px;color:var(--copy)}"
        "figcaption .opts a{color:var(--link);margin-inline-end:10px}"
        "@media (max-width:900px){figure{grid-template-columns:1fr}}")
    head = (f'<!doctype html>\n<html lang="en" dir="ltr" data-theme="light">\n<head>\n<meta charset="utf-8">\n'
            f"<title>{PRODUCT} — design directions</title>\n<style>{b.FONT_CSS}{b.BASE_CSS}{style}"
            "</style></head>\n<body>\n")
    return (head + f"<h1>{PRODUCT} — five design directions</h1>\n"
            '<p class="lead">Mock-ups of the same dashboard with the same data. Not product screens. '
            "Scores and the decision: DESIGN_DIRECTIONS.md.</p>\n" + "".join(rows) + "\n</body>\n</html>\n")


def main() -> int:
    for slug, title, theme, blurb, css, body in DIRECTIONS:
        html = body if body is not None else BODIES[slug]()
        target = HERE / f"{slug}.html"
        target.write_text(page(slug, title, blurb, theme, css, html), encoding="utf-8", newline="\n")
        print(f"  {target.name}")
    (HERE / "index.html").write_text(index_html(), encoding="utf-8", newline="\n")
    print("  index.html")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())


