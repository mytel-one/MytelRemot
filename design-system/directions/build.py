#!/usr/bin/env python3
"""Build the five MyTel Remote design-direction mock-ups.

    python design-system/directions/build.py

Writes one static, self-contained HTML file per direction plus an index page
into this folder. Every direction shows the same dashboard content (DATA
below), the same brand tokens and the same official emblem, so the five can be
compared on design alone. Open a file with query options:

    05-mytel-hybrid.html?lang=fa&theme=light      Persian, right-to-left, light
    05-mytel-hybrid.html                          English, left-to-right, default theme

Fonts are referenced from the console's font folder with a relative URL; the
emblem geometry is read from branding/ through branding/tools/build.py, never
redrawn. These are mock-ups for a design decision, not product screens.
"""

from __future__ import annotations

import argparse
import importlib.util
import json
import math
from pathlib import Path

HERE = Path(__file__).resolve().parent
ROOT = HERE.parents[1]
FONTS = "../../upstream/cortendesk/public/assets/fonts"

# --------------------------------------------------------------------------
# Content: the same for every direction
# --------------------------------------------------------------------------

PRODUCT = "MyTel Remote"

T = {
    "nav_overview": ("Overview", "نمای کلی"),
    "nav_manage": ("Manage", "مدیریت"),
    "nav_devices": ("Devices", "دستگاه‌ها"),
    "nav_address_books": ("Address books", "دفترچه‌های آدرس"),
    "nav_web_client": ("Web client", "کلاینت وب"),
    "nav_groups": ("Groups", "گروه‌ها"),
    "nav_users": ("Users", "کاربران"),
    "nav_roles": ("Roles", "نقش‌ها"),
    "nav_strategies": ("Strategies", "سیاست‌ها"),
    "nav_monitor": ("Monitor", "پایش"),
    "nav_logs": ("Logs", "گزارش‌ها"),
    "nav_connections": ("Connections", "اتصال‌ها"),
    "nav_file_transfers": ("File transfers", "انتقال فایل‌ها"),
    "nav_alarms": ("Alarms", "هشدارها"),
    "nav_logins": ("Logins", "ورودها"),
    "nav_console": ("Console", "کنسول"),
    "nav_system": ("System", "سیستم"),
    "nav_settings": ("Settings", "تنظیمات"),
    "nav_diagnostics": ("Diagnostics", "عیب‌یابی"),
    "nav_downloads": ("Client downloads", "دانلود کلاینت"),
    "docs": ("Documentation", "مستندات"),
    "support": ("Support", "پشتیبانی"),
    "theme": ("Theme mode", "حالت نمایش"),
    "language": ("Language", "زبان"),
    "fullscreen": ("Full screen", "تمام‌صفحه"),
    "menu": ("Menu", "منو"),
    "account": ("My account", "حساب کاربری من"),
    "two_factor": ("Two-factor authentication", "احراز هویت دومرحله‌ای"),
    "logout": ("Sign out", "خروج"),
    "role_admin": ("Administrator", "مدیر سیستم"),
    "role_support": ("Support technician", "کارشناس پشتیبانی"),
    "console": ("Console", "کنسول"),
    "page_title": ("Overview", "نمای کلی"),
    "page_sub": ("Fleet status and activity over the last 14 days.",
                 "وضعیت و فعالیت ناوگان در ۱۴ روز گذشته."),
    "hello": ("Good morning, Amir", "صبح بخیر، امیر"),
    "range": ("Range", "بازه"),
    "view_log": ("View log", "مشاهدهٔ گزارش"),
    "kpi_devices": ("Devices", "دستگاه‌ها"),
    "kpi_devices_foot": ("+6 vs last 14 days", "۶+ نسبت به ۱۴ روز گذشته"),
    "kpi_online": ("Online now", "آنلاین اکنون"),
    "kpi_online_foot": ("73% of the fleet", "۷۳ درصد از ناوگان"),
    "kpi_users": ("Users", "کاربران"),
    "kpi_users_foot": ("5 signed in today", "۵ ورود امروز"),
    "kpi_sessions": ("Sessions", "نشست‌ها"),
    "kpi_sessions_foot": ("Live now", "در حال اجرا"),
    "kpi_connections": ("Connections", "اتصال‌ها"),
    "kpi_connections_foot": ("+7 vs yesterday", "۷+ نسبت به دیروز"),
    "kpi_alarms": ("Alarms (24h)", "هشدارها (۲۴ ساعت)"),
    "kpi_alarms_foot": ("Latest 18 min ago", "آخرین، ۱۸ دقیقه پیش"),
    "chart_title": ("Connections", "اتصال‌ها"),
    "chart_sub": ("Sessions per day by type · last 14 days",
                  "نشست‌های روزانه بر اساس نوع · ۱۴ روز گذشته"),
    "legend_remote": ("Remote control", "کنترل از راه دور"),
    "legend_file": ("File transfer", "انتقال فایل"),
    "legend_other": ("Other", "سایر"),
    "platforms_title": ("Device platforms", "سیستم‌عامل دستگاه‌ها"),
    "platforms_sub": ("Share of 128 devices", "سهم از ۱۲۸ دستگاه"),
    "all_devices": ("All devices", "همهٔ دستگاه‌ها"),
    "paths_title": ("How sessions connected", "روش اتصال نشست‌ها"),
    "paths_sub": ("Sessions · last 14 days", "نشست‌ها · ۱۴ روز گذشته"),
    "path_relay": ("Relay", "رله"),
    "path_direct": ("Direct", "مستقیم"),
    "path_lan": ("LAN", "شبکهٔ محلی"),
    "path_unknown": ("Unknown", "نامشخص"),
    "sessions_title": ("Active sessions", "نشست‌های فعال"),
    "sessions_sub": ("Connections open right now", "اتصال‌های باز در این لحظه"),
    "col_from": ("From", "مبدأ"),
    "col_to": ("To", "مقصد"),
    "col_type": ("Type", "نوع"),
    "col_started": ("Started", "شروع"),
    "col_action": ("Action", "عملیات"),
    "disconnect": ("Disconnect", "قطع اتصال"),
    "type_remote": ("Remote control", "کنترل از راه دور"),
    "type_file": ("File transfer", "انتقال فایل"),
    "type_terminal": ("Terminal", "ترمینال"),
    "versions_title": ("Client versions", "نسخه‌های کلاینت"),
    "versions_sub": ("Top 6 in use", "۶ نسخهٔ پرکاربرد"),
    "alerts_title": ("Alerts", "هشدارها"),
    "alerts_sub": ("Last 24 hours", "۲۴ ساعت گذشته"),
    "alarm_log": ("Alarm log", "گزارش هشدارها"),
    "alert_more": ("Many failed attempts (>30)", "تلاش‌های ناموفق زیاد (بیش از ۳۰)"),
    "alert_rapid": ("Rapid access attempts", "تلاش‌های پیاپی برای دسترسی"),
    "connect_title": ("Connect to a device", "اتصال به دستگاه"),
    "connect_hint": ("Device ID", "شناسهٔ دستگاه"),
    "connect_btn": ("Connect", "اتصال"),
    "recent": ("Recent devices", "دستگاه‌های اخیر"),
    "live": ("3 live", "۳ نشست فعال"),
    "devices_title": ("Devices", "دستگاه‌ها"),
    "col_device": ("Device", "دستگاه"),
    "col_id": ("ID", "شناسه"),
    "col_platform": ("Platform", "سیستم‌عامل"),
    "col_version": ("Version", "نسخه"),
    "col_status": ("Status", "وضعیت"),
    "col_last_seen": ("Last seen", "آخرین حضور"),
    "online": ("Online", "آنلاین"),
    "offline": ("Offline", "آفلاین"),
    "pending": ("Pending approval", "در انتظار تأیید"),
    "all_ok": ("All relay and ID servers are reachable", "همهٔ سرورهای رله و شناسه در دسترس‌اند"),
    "approval_banner": ("2 devices are waiting for approval.",
                        "۲ دستگاه در انتظار تأیید هستند."),
    "review": ("Review", "بررسی"),
    "quick": ("Quick connect", "اتصال سریع"),
    "unit_min": ("min", "دقیقه"),
}
FA_DIGITS = str.maketrans("0123456789", "۰۱۲۳۴۵۶۷۸۹")

# 14 days ending 10 December 2026 = 19 Azar 1405.
DAYS = [("Nov 27", "۶ آذر"), ("Nov 28", "۷ آذر"), ("Nov 29", "۸ آذر"), ("Nov 30", "۹ آذر"),
        ("Dec 1", "۱۰ آذر"), ("Dec 2", "۱۱ آذر"), ("Dec 3", "۱۲ آذر"), ("Dec 4", "۱۳ آذر"),
        ("Dec 5", "۱۴ آذر"), ("Dec 6", "۱۵ آذر"), ("Dec 7", "۱۶ آذر"), ("Dec 8", "۱۷ آذر"),
        ("Dec 9", "۱۸ آذر"), ("Dec 10", "۱۹ آذر")]
# Remote control, file transfer, other.
SERIES = [(9, 2, 1), (25, 8, 3), (31, 9, 2), (28, 11, 4), (34, 7, 3), (29, 10, 2), (18, 5, 1),
          (7, 1, 0), (27, 9, 3), (33, 12, 4), (30, 8, 2), (36, 10, 3), (32, 9, 2), (29, 9, 3)]
PLATFORMS = [("Windows", "ویندوز", 71), ("Linux", "لینوکس", 24), ("macOS", "مک", 19), ("Other", "سایر", 14)]
PATHS = [("relay", "path_relay", 312, "relay"), ("direct", "path_direct", 148, "direct"),
         ("lan", "path_lan", 41, "lan"), ("unknown", "path_unknown", 10, "unknown")]
VERSIONS = [("1.4.5", 64), ("1.4.2", 31), ("1.4.0", 18), ("1.3.9", 9), ("1.3.7", 4), ("?", 2)]
OPERATORS = [("Sara Mohammadi", "سارا محمدی", "2 914 775 210", "S"),
             ("Reza Karimi", "رضا کریمی", "7 402 118 936", "R"),
             ("Niloofar Ahmadi", "نیلوفر احمدی", "3 665 290 417", "N")]
SESSIONS = [  # operator index, device, id, type key, started en, started fa
    (0, "ACCOUNTING-PC07", "1 842 207 331", "remote", "42 min ago", "۴۲ دقیقه پیش"),
    (1, "FRONT-DESK-02", "5 129 664 018", "file", "12 min ago", "۱۲ دقیقه پیش"),
    (2, "BACKUP-SRV-01", "9 330 412 775", "terminal", "3 min ago", "۳ دقیقه پیش"),
]
DEVICES = [
    ("ACCOUNTING-PC07", "1 842 207 331", "Windows 11", 0, "1.4.5", "online", "just now", "همین حالا"),
    ("FRONT-DESK-02", "5 129 664 018", "Windows 10", 0, "1.4.5", "online", "just now", "همین حالا"),
    ("BACKUP-SRV-01", "9 330 412 775", "Ubuntu 24.04", 1, "1.4.2", "online", "1 min ago", "۱ دقیقه پیش"),
    ("HR-LAPTOP-14", "3 718 204 559", "Windows 11", 0, "1.4.5", "online", "2 min ago", "۲ دقیقه پیش"),
    ("CEO-MACBOOK", "2 260 917 804", "macOS 15", 2, "1.4.5", "online", "4 min ago", "۴ دقیقه پیش"),
    ("WAREHOUSE-TAB-03", "7 415 330 292", "Android 14", 3, "1.4.2", "offline", "38 min ago", "۳۸ دقیقه پیش"),
    ("BRANCH-POS-11", "4 902 551 637", "Windows 10", 0, "1.4.0", "offline", "2 h ago", "۲ ساعت پیش"),
    ("SALES-LAPTOP-21", "6 118 740 023", "Windows 11", 0, "1.4.5", "pending", "yesterday", "دیروز"),
]
ALERTS = [("bad", "alert_more", "FRONT-DESK-02", "18 min ago", "۱۸ دقیقه پیش"),
          ("warn", "alert_rapid", "ACCOUNTING-PC07", "1 h ago", "۱ ساعت پیش")]

# --------------------------------------------------------------------------
# Brand geometry (never redrawn)
# --------------------------------------------------------------------------

def load_brand_build():
    spec = importlib.util.spec_from_file_location("brand_build", ROOT / "branding/tools/build.py")
    module = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(module)
    return module


BRAND = load_brand_build()
OFFICIAL = BRAND.Official(ROOT / "branding/official/00-mytel-elementor-logo-icon.svg")
EMBLEM = BRAND.Emblem(OFFICIAL, "m-", OFFICIAL.blue_bars, OFFICIAL.orange_bars)
ICON_EMBLEM = BRAND.icon_emblem(OFFICIAL, "m-i-", BRAND.ICON_BARS)
n = BRAND.n


def brand_defs() -> str:
    return ('<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false"><defs>'
            + EMBLEM.defs() + ICON_EMBLEM.defs()
            + '<linearGradient id="m-tile" x1="0" y1="0" x2="1" y2="1">'
              f'<stop offset="0" stop-color="{BRAND.NAVY_TILE_TOP}"/>'
              f'<stop offset="1" stop-color="{BRAND.NAVY_TILE_BOTTOM}"/></linearGradient>'
            "</defs></svg>")


def emblem(cls: str = "") -> str:
    pad = 1.5
    box = (n(EMBLEM.x_min - pad), n(EMBLEM.y_min - pad),
           n(EMBLEM.width + 2 * pad), n(EMBLEM.height + 2 * pad))
    return f'<svg class="emblem {cls}" viewBox="{" ".join(box)}" aria-hidden="true" focusable="false">{EMBLEM.body(indent="")}</svg>'


def app_icon() -> str:
    scale, dx, dy = BRAND.place(ICON_EMBLEM, 512, BRAND.ICON_WIDTH_SHARE)
    radius = n(round(512 * BRAND.TILE_CORNER_SHARE, 1))
    return (f'<svg class="appicon" viewBox="0 0 512 512" aria-hidden="true" focusable="false">'
            f'<rect width="512" height="512" rx="{radius}" fill="url(#m-tile)"/>'
            f'<g transform="translate({n(dx)} {n(dy)}) scale({n(scale)})">{ICON_EMBLEM.body(indent="")}</g></svg>')


def wordmark(cls: str = "brand-name") -> str:
    return f'<span class="{cls}" dir="ltr">{PRODUCT[:-len(" Remote")]}<b> Remote</b></span>'


# --------------------------------------------------------------------------
# Icons (generic line icons drawn for the mock-ups only)
# --------------------------------------------------------------------------

ICONS = {
    "home": '<path d="M3.5 11.2 12 4l8.5 7.2M5.8 9.8v9.7h12.4V9.8"/>',
    "monitor": '<rect x="3" y="4.5" width="18" height="12" rx="2"/><path d="M8.5 20h7M12 16.5V20"/>',
    "book": '<path d="M5 4.5h11.5A2.5 2.5 0 0 1 19 7v13H7.5A2.5 2.5 0 0 1 5 17.5zM5 17.5A2.5 2.5 0 0 1 7.5 15H19M9 8.5h6"/>',
    "globe": '<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5c2.6 2.4 3.9 5.3 3.9 8.5s-1.3 6.1-3.9 8.5c-2.6-2.4-3.9-5.3-3.9-8.5S9.4 5.9 12 3.5z"/>',
    "group": '<circle cx="9" cy="8.5" r="3.5"/><path d="M2.8 19.2c.7-3.2 3.2-5 6.2-5s5.5 1.8 6.2 5M16 5.4a3.5 3.5 0 0 1 0 6.2M17.6 14.5c2 .7 3.2 2.3 3.6 4.7"/>',
    "users": '<circle cx="10" cy="8" r="3.6"/><path d="M3.6 19.6c.8-3.4 3.4-5.3 6.4-5.3 1.2 0 2.3.3 3.3.9"/><circle cx="17.8" cy="17.3" r="2.6"/><path d="M17.8 13.6v1.1M17.8 19.9v1.1M14.6 17.3h1.1M19.9 17.3h1.1"/>',
    "shield": '<path d="M12 3.3 5 6v5.4c0 4.3 2.9 7.7 7 9.3 4.1-1.6 7-5 7-9.3V6z"/>',
    "keyhole": '<path d="M12 3.3 5 6v5.4c0 4.3 2.9 7.7 7 9.3 4.1-1.6 7-5 7-9.3V6z"/><circle cx="12" cy="10.8" r="2.2"/><path d="M12 13v3.2"/>',
    "list": '<path d="M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01"/>',
    "sliders": '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>',
    "pulse": '<path d="M3 12h4l2.5-6 4 12L16 12h5"/>',
    "download": '<path d="M12 4v10M7.5 10.5 12 15l4.5-4.5M4.5 19.5h15"/>',
    "sun": '<circle cx="12" cy="12" r="4"/><path d="M12 2.5v2M12 19.5v2M2.5 12h2M19.5 12h2M5.3 5.3l1.4 1.4M17.3 17.3l1.4 1.4M5.3 18.7l1.4-1.4M17.3 6.7l1.4-1.4"/>',
    "translate": '<path d="M4 5.5h9M8.5 3.5v2M11 5.5c-.8 4-3.6 7.2-7 8.6M6 9c1.3 2.4 3.7 4.2 6.2 5M13 20.5l4.2-10 4.3 10M14.7 16.8h5.6"/>',
    "expand": '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>',
    "chev": '<path class="flip" d="M9.5 6 15 12l-5.5 6"/>',
    "arrow": '<path class="flip" d="M5 12h14M13 6l6 6-6 6"/>',
    "back": '<path class="flip" d="M19 12H5M11 6l-6 6 6 6"/>',
    "logout": '<path class="flip" d="M9.5 4.5H6a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h3.5M14 8l4 4-4 4M18 12H9.5"/>',
    "file": '<path d="M7 4h7l5 5v11H7zM14 4v5h5M9.5 14.5h6M13 12l2.5 2.5L13 17"/>',
    "terminal": '<rect x="4" y="5.5" width="16" height="13" rx="2"/><path d="M7.5 9.5 10.5 12l-3 2.5M12.5 15h4"/>',
    "remote": '<rect x="3" y="5" width="18" height="12" rx="2"/><path d="M12 17v3.5M8.5 20.5h7M12 9v4M10 11h4"/>',
    "broadcast": '<circle cx="12" cy="12" r="2.2"/><path d="M7.8 7.8a6 6 0 0 0 0 8.4M16.2 7.8a6 6 0 0 1 0 8.4M5 5a10 10 0 0 0 0 14M19 5a10 10 0 0 1 0 14"/>',
    "alarm": '<path d="M12 5a6 6 0 0 1 6 6v3.5l1.8 3H4.2L6 14.5V11a6 6 0 0 1 6-6zM10 20.5a2.3 2.3 0 0 0 4 0M12 9v3.5M12 15.3h.01"/>',
    "link": '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1.2 1.2M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1.2-1.2"/>',
    "sidebar": '<rect x="3.5" y="4.5" width="17" height="15" rx="2.5"/><path d="M9.5 4.5v15"/>',
    "menu": '<path d="M4 7h16M4 12h16M4 17h16"/>',
    "search": '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/>',
    "headset": '<path d="M4.5 13.5V11a7.5 7.5 0 0 1 15 0v2.5M4.5 13.5a2 2 0 0 0-2 2v1.5a2 2 0 0 0 2 2h1.5v-5.5M19.5 13.5a2 2 0 0 1 2 2v1.5a2 2 0 0 1-2 2H18v-5.5M17.5 19.8c0 1.5-1.7 2.2-4 2.2"/>',
    "check": '<path d="M5 12.5 10 17.5 19 7"/>',
    "dots": '<circle class="f" cx="5.5" cy="12" r="1.6"/><circle class="f" cx="12" cy="12" r="1.6"/><circle class="f" cx="18.5" cy="12" r="1.6"/>',
    "up": '<path d="M12 19V5M6 11l6-6 6 6"/>',
    "down": '<path d="M12 5v14M6 13l6 6 6-6"/>',
}


def icon(name: str, size: int = 20, cls: str = "") -> str:
    return (f'<svg class="ic {cls}" width="{size}" height="{size}" viewBox="0 0 24 24" '
            f'aria-hidden="true" focusable="false">{ICONS[name]}</svg>')


# --------------------------------------------------------------------------
# SVG charts
# --------------------------------------------------------------------------

CHART_COLORS = {"remote": "var(--c1)", "file": "var(--c2)", "other": "var(--c3)"}
DONUT_COLORS = ["var(--c1)", "var(--c2)", "var(--c4)", "var(--c5)"]


def stacked_bars(width=680, height=250) -> str:
    left, right, top, bottom = 34, 8, 8, 26
    plot_w, plot_h = width - left - right, height - top - bottom
    ceiling = 60
    slot = plot_w / len(DAYS)
    bar_w = slot * 0.52
    out = [f'<svg class="chart" viewBox="0 0 {width} {height}" role="img">']
    for step in range(0, ceiling + 1, 20):
        y = top + plot_h - plot_h * step / ceiling
        out.append(f'<line class="grid" x1="{left}" x2="{width - right}" y1="{n(y)}" y2="{n(y)}"/>')
        out.append(f'<text class="lab num" x="{left - 8}" y="{n(y + 4)}" text-anchor="end">{step}</text>')
    for i, totals in enumerate(SERIES):
        x = n(left + i * slot + (slot - bar_w) / 2)
        y_base = top + plot_h
        for value, key in zip(totals, ("remote", "file", "other")):
            h = plot_h * value / ceiling
            y_base -= h
            r = 2
            out.append(f'<rect x="{x}" y="{n(y_base)}" width="{n(bar_w)}" height="{n(h)}" rx="{r}" fill="{CHART_COLORS[key]}"/>')
        if i % 2 == 1:
            out.append(f'<text class="lab" x="{n(left + i * slot + slot / 2)}" y="{height - 6}" text-anchor="middle" data-l data-en="{DAYS[i][0]}" data-fa="{DAYS[i][1]}">{DAYS[i][0]}</text>')
    out.append("</svg>")
    return "".join(out)


def donut(size=168, thickness=22) -> str:
    total = sum(value for _, _, value in PLATFORMS)
    radius = (size - thickness) / 2
    cx = cy = size / 2
    angle = -90.0
    out = [f'<svg class="donut" viewBox="0 0 {size} {size}" role="img">',
           f'<circle cx="{cx}" cy="{cy}" r="{radius}" fill="none" stroke="var(--track)" stroke-width="{thickness}"/>']
    for i, (_, _, value) in enumerate(PLATFORMS):
        sweep = 360 * value / total
        a0, a1 = math.radians(angle), math.radians(angle + sweep)
        large = 1 if sweep > 180 else 0
        x0, y0 = cx + radius * math.cos(a0), cy + radius * math.sin(a0)
        x1, y1 = cx + radius * math.cos(a1), cy + radius * math.sin(a1)
        out.append(f'<path d="M{n(x0)} {n(y0)}A{radius} {radius} 0 {large} 1 {n(x1)} {n(y1)}" fill="none" stroke="{DONUT_COLORS[i]}" stroke-width="{thickness}"/>')
        angle += sweep
    out.append("</svg>")
    return "".join(out)


def spark(values, width=104, height=30) -> str:
    low, high = min(values), max(values)
    span = (high - low) or 1
    points = " ".join(
        f"{n(2 + i * (width - 4) / (len(values) - 1))},{n(height - 3 - (v - low) / span * (height - 6))}"
        for i, v in enumerate(values))
    return (f'<svg class="spark" viewBox="0 0 {width} {height}" aria-hidden="true">'
            f'<polyline points="{points}" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>')


# --------------------------------------------------------------------------
# Shared widgets (same structure in every direction, skinned per direction)
# --------------------------------------------------------------------------

KPIS = [
    ("monitor", "kpi_devices", "128", "kpi_devices_foot", "blue", [96, 98, 101, 104, 107, 110, 112, 115, 117, 119, 121, 122, 124, 128], "up"),
    ("broadcast", "kpi_online", "94", "kpi_online_foot", "green", [71, 74, 80, 83, 85, 88, 79, 61, 84, 89, 91, 90, 93, 94], "up"),
    ("users", "kpi_users", "12", "kpi_users_foot", "purple", [9, 9, 10, 10, 11, 11, 11, 8, 11, 12, 12, 12, 12, 12], "flat"),
    ("remote", "kpi_sessions", "3", "kpi_sessions_foot", "teal", [2, 4, 5, 6, 7, 5, 3, 1, 4, 6, 5, 7, 4, 3], "live"),
    ("link", "kpi_connections", "41", "kpi_connections_foot", "blue", [12, 36, 42, 43, 44, 41, 24, 8, 39, 49, 40, 49, 34, 41], "up"),
    ("alarm", "kpi_alarms", "2", "kpi_alarms_foot", "red", [0, 0, 1, 0, 0, 2, 0, 0, 0, 1, 0, 0, 1, 2], "warn"),
]


def kpi(item, show_spark=True) -> str:
    ic, label, value, foot, tone, values, trend = item
    mark = {"up": f'<i class="trend up">{icon("up", 13)}</i>', "live": '<i class="dot ok"></i>',
            "warn": '<i class="dot warn"></i>', "flat": ""}[trend]
    sparkline = f'<span class="kpi-spark">{spark(values)}</span>' if show_spark else ""
    return (f'<a class="kpi t-{tone}" href="#">'
            f'<span class="kpi-top"><span class="kpi-ic">{icon(ic, 20)}</span>'
            f'<span class="kpi-label" data-i="{label}">{T[label][0]}</span></span>'
            f'<span class="kpi-row"><span class="kpi-value num" data-d="{value}">{value}</span>{sparkline}</span>'
            f'<span class="kpi-foot">{mark}<span data-i="{foot}">{T[foot][0]}</span></span></a>')


def card(title, sub, body, actions="", cls="") -> str:
    return (f'<section class="card {cls}"><header class="card-h"><div class="card-t">'
            f'<h3 class="ct" data-i="{title}">{T[title][0]}</h3>'
            f'<div class="cs" data-i="{sub}">{T[sub][0]}</div></div>'
            f'<div class="card-a">{actions}</div></header><div class="card-b">{body}</div></section>')


def seg() -> str:
    return ('<div class="seg" role="group"><span class="seg-i on">14D</span><span class="seg-i">30D</span>'
            '<span class="seg-i">90D</span></div>')


def link(key) -> str:
    return f'<a class="more" href="#"><span data-i="{key}">{T[key][0]}</span>{icon("arrow", 15)}</a>'


def legend() -> str:
    return '<ul class="legend">' + "".join(
        f'<li><i class="sw" style="background:{CHART_COLORS[k]}"></i><span data-i="legend_{k}">{T["legend_" + k][0]}</span></li>'
        for k in ("remote", "file", "other")) + "</ul>"


def chart_card() -> str:
    return card("chart_title", "chart_sub", f'<div class="chart-wrap">{stacked_bars()}</div>{legend()}', seg())


def platforms_card() -> str:
    total = sum(v for _, _, v in PLATFORMS)
    rows = "".join(
        f'<li><i class="sw" style="background:{DONUT_COLORS[i]}"></i>'
        f'<span class="lg-l" data-l data-en="{name_en}" data-fa="{name_fa}">{name_en}</span>'
        f'<span class="lg-c num" data-d="{value}">{value}</span>'
        f'<span class="lg-p num" data-d="{round(value / total * 100)}%">{round(value / total * 100)}%</span></li>'
        for i, (name_en, name_fa, value) in enumerate(PLATFORMS))
    body = (f'<div class="donut-row"><div class="donut-box">{donut()}'
            f'<div class="donut-c"><b class="num" data-d="128">128</b><span data-i="kpi_devices">Devices</span></div></div>'
            f'<ul class="legend v">{rows}</ul></div>')
    return card("platforms_title", "platforms_sub", body, link("all_devices"))


def bars(rows) -> str:
    out = []
    for label_key, label_en, count, pct, tone, hint in rows:
        label = f'<span data-i="{label_key}">{label_en}</span>' if label_key else f'<span class="mono">{label_en}</span>'
        out.append(
            f'<li class="bar-row t-{tone}"><a class="bar-l" href="#">{label}</a>'
            f'<span class="bar-c num" data-d="{count}">{count}</span>'
            f'<span class="bar-p num" data-d="{pct}%">{pct}%</span>'
            f'<span class="track"><span class="fill" style="width:{pct}%"></span></span></li>')
    return '<ul class="bars">' + "".join(out) + "</ul>"


def paths_card() -> str:
    total = sum(c for _, _, c, _ in PATHS)
    rows = [(label_key, T[label_key][0], count, round(count / total * 100), tone, "")
            for _, label_key, count, tone in PATHS]
    return card("paths_title", "paths_sub", bars(rows), link("view_log"))


def versions_card() -> str:
    total = sum(c for _, c in VERSIONS)
    rows = [("", label, count, round(count / total * 100), "blue", "") for label, count in VERSIONS]
    return card("versions_title", "versions_sub", bars(rows), link("all_devices"))


def alerts_card() -> str:
    items = "".join(
        f'<li class="feed-item"><i class="dot {tone}"></i><div class="feed-t">'
        f'<span class="feed-n" data-i="{key}">{T[key][0]}</span>'
        f'<span class="feed-s"><bdi dir="ltr">{device}</bdi> · <span data-l data-en="{en}" data-fa="{fa}">{en}</span></span></div></li>'
        for tone, key, device, en, fa in ALERTS)
    return card("alerts_title", "alerts_sub", f'<ul class="feed">{items}</ul>', link("alarm_log"))


def sessions_card() -> str:
    rows = []
    for op, device, device_id, kind, started_en, started_fa in SESSIONS:
        name_en, name_fa, op_id, initial = OPERATORS[op]
        label = T["type_" + kind][0]
        rows.append(
            f'<tr><td><div class="who"><span class="avatar">{initial}</span><div class="who-t">'
            f'<span class="cell-t" data-l data-en="{name_en}" data-fa="{name_fa}">{name_en}</span><span class="cell-s mono" dir="ltr">{op_id}</span></div></div></td>'
            f'<td><span class="cell-t"><bdi dir="ltr">{device}</bdi></span>'
            f'<a class="cell-s mono id" href="#" dir="ltr">{device_id}</a></td>'
            f'<td class="hide-sm"><span class="badge b-{kind}" data-i="type_{kind}">{label}</span></td>'
            f'<td class="hide-sm"><span class="cell-t live"><i class="dot ok"></i><span data-l data-en="{started_en}" data-fa="{started_fa}">{started_en}</span></span></td>'
            f'<td class="act"><a class="danger" href="#"><span data-i="disconnect">Disconnect</span></a></td></tr>')
    head = "".join(
        f'<th class="{cls}"><span data-i="{key}">{T[key][0]}</span></th>'
        for key, cls in (("col_from", ""), ("col_to", ""), ("col_type", "hide-sm"),
                         ("col_started", "hide-sm"), ("col_action", "act")))
    body = (f'<div class="tbl-wrap"><table class="tbl"><thead><tr>{head}</tr></thead>'
            f'<tbody>{"".join(rows)}</tbody></table></div>')
    return card("sessions_title", "sessions_sub", body, '<span class="badge b-ok"><i class="dot ok"></i><span data-i="live">3 live</span></span>')


def nav(active="overview", cls="") -> str:
    item = '<a class="item{on}" href="#">{ic}<span class="il" data-i="{key}">{label}</span>{count}</a>'
    html = [f'<nav class="nav {cls}">']
    html.append(item.format(on=" on" if active == "overview" else "", ic=icon("home", 19),
                            key="nav_overview", label=T["nav_overview"][0], count=""))
    html.append(f'<div class="glabel" data-i="nav_manage">{T["nav_manage"][0]}</div>')
    for key, ic, count in (("nav_devices", "monitor", "128"), ("nav_address_books", "book", ""),
                           ("nav_web_client", "globe", ""), ("nav_groups", "group", ""),
                           ("nav_users", "users", ""), ("nav_roles", "shield", ""),
                           ("nav_strategies", "keyhole", "")):
        badge = f'<span class="count num" data-d="{count}">{count}</span>' if count else ""
        html.append(item.format(on="", ic=icon(ic, 19), key=key, label=T[key][0], count=badge))
    html.append(f'<div class="glabel" data-i="nav_monitor">{T["nav_monitor"][0]}</div>')
    html.append(item.format(on="", ic=icon("list", 19), key="nav_logs", label=T["nav_logs"][0],
                            count=f'<i class="chev">{icon("chev", 16)}</i>'))
    # The log sub-list is open only on a log screen, as in the console.
    if active.startswith("logs"):
        html.append('<div class="sub">' + "".join(
            item.format(on=" on" if key == active else "", ic="", key=key, label=T[key][0], count="")
            for key in ("nav_connections", "nav_file_transfers", "nav_alarms", "nav_logins", "nav_console")) + "</div>")
    html.append(f'<div class="glabel" data-i="nav_system">{T["nav_system"][0]}</div>')
    for key, ic in (("nav_settings", "sliders"), ("nav_diagnostics", "pulse"), ("nav_downloads", "download")):
        html.append(item.format(on="", ic=icon(ic, 19), key=key, label=T[key][0], count=""))
    html.append("</nav>")
    return "".join(html)


def avatar_menu(name_en: str, name_fa: str, role_key: str) -> str:
    return (f'<button class="user" type="button"><span class="avatar">{name_en[0]}</span>'
            f'<span class="user-t"><span class="user-n" data-l data-en="{name_en}" data-fa="{name_fa}">{name_en}</span>'
            f'<span class="user-r" data-i="{role_key}">{T[role_key][0]}</span></span>{icon("chev", 14)}</button>')


def top_actions() -> str:
    button = lambda cls, key, ic: (  # noqa: E731
        f'<button class="iconbtn {cls}" type="button"><span data-i="{key}">{T[key][0]}</span>{icon(ic, 19)}</button>')
    return ('<div class="acts">' + button("lang", "language", "translate")
            + button("theme", "theme", "sun") + button("fs", "fullscreen", "expand") + "</div>")


def quick_connect() -> str:
    return ('<form class="quick" action="#"><label class="q-l" for="q" data-i="connect_hint">Device ID</label>'
            f'<div class="q-box">{icon("monitor", 18)}<input id="q" class="q-i" dir="ltr" inputmode="text" '
            f'placeholder="1 842 207 331" data-ph-en="1 842 207 331" data-ph-fa="1 842 207 331">'
            f'<button class="btn btn-primary q-b" type="submit">{icon("arrow", 17)}<span data-i="connect_btn">{T["connect_btn"][0]}</span></button></div></form>')


# --------------------------------------------------------------------------
# Base CSS
# --------------------------------------------------------------------------

FONT_CSS = f"""
@font-face{{font-family:"Estedad";src:url("{FONTS}/estedad/Estedad-VF.woff2") format("woff2");font-weight:100 900;font-display:swap}}
@font-face{{font-family:"Roboto";src:url("{FONTS}/roboto/Roboto-VF-latin.woff2") format("woff2");font-weight:100 900;font-display:swap}}
@font-face{{font-family:"Vazirmatn";src:url("{FONTS}/vazirmatn/Vazirmatn-Regular.woff2") format("woff2");font-weight:400;font-display:swap}}
@font-face{{font-family:"Vazirmatn";src:url("{FONTS}/vazirmatn/Vazirmatn-Medium.woff2") format("woff2");font-weight:500;font-display:swap}}
@font-face{{font-family:"Vazirmatn";src:url("{FONTS}/vazirmatn/Vazirmatn-SemiBold.woff2") format("woff2");font-weight:600;font-display:swap}}
@font-face{{font-family:"Vazirmatn";src:url("{FONTS}/vazirmatn/Vazirmatn-Bold.woff2") format("woff2");font-weight:700;font-display:swap}}
"""

BASE_CSS = """
:root{--font-head:"Estedad","Vazirmatn",Tahoma,"Segoe UI",sans-serif;--font-body:"Roboto","Vazirmatn","Segoe UI",Tahoma,sans-serif;--font-mono:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;--on-orange:#020914;--motion:180ms cubic-bezier(.2,.7,.3,1)}
[data-theme="dark"]{color-scheme:dark;--bg:#020914;--surface:#0b1d31;--surface-2:#10253c;--surface-3:#16304d;--line:#29445e;--line-soft:#1a3250;--ink:#edf5ff;--copy:#c0d1e4;--muted:#8fa6bf;--accent:#ff9f22;--accent-soft:rgba(255,159,34,.14);--link:#83c7ff;--ok:#00c2b8;--ok-soft:rgba(0,194,184,.15);--warn:#ffb020;--warn-soft:rgba(255,176,32,.15);--bad:#ff5252;--bad-soft:rgba(255,82,82,.15);--info:#83c7ff;--info-soft:rgba(131,199,255,.15);--track:#16304d;--shadow:0 12px 32px rgba(0,0,0,.35);--c1:#168bff;--c2:#ff9f22;--c3:#00c2b8;--c4:#8b5cf6;--c5:#83c7ff}
[data-theme="light"]{color-scheme:light;--bg:#f2f6fb;--surface:#ffffff;--surface-2:#f4f7fb;--surface-3:#e8eef6;--line:#d3deea;--line-soft:#e4ebf3;--ink:#0b1d31;--copy:#33475f;--muted:#5b6f86;--accent:#b4530a;--accent-soft:rgba(255,138,0,.12);--link:#0857d6;--ok:#0b7d75;--ok-soft:rgba(11,125,117,.13);--warn:#9a5b00;--warn-soft:rgba(154,91,0,.13);--bad:#d92d20;--bad-soft:rgba(217,45,32,.10);--info:#0857d6;--info-soft:rgba(10,103,255,.10);--track:#dfe8f2;--shadow:0 8px 24px rgba(11,29,49,.08);--c1:#0a67ff;--c2:#ff8a00;--c3:#00a396;--c4:#7c3aed;--c5:#0a67ff}
[data-theme="dark"] body{--side-a:#071321;--side-b:#020914;--side-line:#13273c;--side-ink:#edf5ff;--side-copy:#8fa6bf;--side-hover:rgba(131,199,255,.09)}
[data-theme="light"] body{--side-a:#0b1d31;--side-b:#020914;--side-line:#1b3350;--side-ink:#edf5ff;--side-copy:#8fa6bf;--side-hover:rgba(131,199,255,.09)}
*,*::before,*::after{box-sizing:border-box}
html,body{margin:0;min-height:100%}
body{font-family:var(--font-body);font-size:14px;line-height:1.5;color:var(--ink);background:var(--bg);-webkit-font-smoothing:antialiased;text-rendering:optimizeLegibility}
html[lang="fa"] body{line-height:1.8}
h1,h2,h3,h4{font-family:var(--font-head);margin:0;font-weight:600;line-height:1.3;color:var(--ink)}
html[lang="fa"] h1,html[lang="fa"] h2,html[lang="fa"] h3,html[lang="fa"] h4{line-height:1.5}
a{color:inherit;text-decoration:none}
button,input{font:inherit;color:inherit}
button{background:none;border:0;padding:0;cursor:pointer}
input{background:none;border:0;outline:0;min-width:0}
ul{margin:0;padding:0;list-style:none}
:focus-visible{outline:2px solid var(--focus,#ff9f22);outline-offset:3px}
[data-theme="light"] :focus-visible{--focus:#c2560a}
.num{font-variant-numeric:tabular-nums}
.mono{font-family:var(--font-mono);font-size:.92em}
.ic{fill:none;stroke:currentColor;stroke-width:1.75;stroke-linecap:round;stroke-linejoin:round;flex:none;vertical-align:middle}
.ic .f{fill:currentColor;stroke:none}
[dir="rtl"] .flip{transform:scaleX(-1)}
.dot{display:inline-block;width:8px;height:8px;border-radius:50%;background:currentColor;flex:none}
.dot.ok{color:var(--ok);box-shadow:0 0 0 3px var(--ok-soft)}
.dot.warn{color:var(--warn)}
.dot.bad{color:var(--bad)}
.avatar{width:34px;height:34px;border-radius:50%;display:inline-grid;place-items:center;flex:none;font-family:var(--font-head);font-weight:700;font-size:14px;color:#0b1d31;background:linear-gradient(135deg,#83c7ff,#168bff)}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;height:40px;padding:0 16px;border-radius:12px;font-weight:600;font-size:14px;white-space:nowrap;transition:transform var(--motion),box-shadow var(--motion),background-color var(--motion)}
.btn-primary{background:linear-gradient(135deg,#ff8a00,#ff9f22);color:var(--on-orange);box-shadow:0 8px 20px rgba(255,138,0,.22)}
.btn-primary:hover{transform:translateY(-1px)}
.btn-ghost{border:1px solid var(--line);color:var(--ink);background:var(--surface)}
.more{display:inline-flex;align-items:center;gap:4px;font-size:13px;font-weight:600;color:var(--link)}
.more .ic{transition:transform var(--motion)}
.more:hover .ic{transform:translateX(2px)}
[dir="rtl"] .more:hover .ic{transform:scaleX(-1) translateX(2px)}
"""

WIDGET_CSS = """
.kpis{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:16px}
.kpi{--tone:var(--info);display:flex;flex-direction:column;gap:10px;padding:18px 18px 14px;min-width:0;transition:transform var(--motion),box-shadow var(--motion),border-color var(--motion)}
.kpi.t-blue{--tone:var(--info)}.kpi.t-green{--tone:var(--ok)}.kpi.t-purple{--tone:#8b5cf6}.kpi.t-teal{--tone:var(--c3)}.kpi.t-red{--tone:var(--bad)}
.kpi-top{display:flex;align-items:center;gap:12px;min-width:0}
.kpi-ic{width:38px;height:38px;border-radius:11px;display:grid;place-items:center;flex:none;color:var(--tone);background:color-mix(in srgb,var(--tone) 14%,transparent)}
.kpi-label{font-size:13px;color:var(--muted);font-weight:500;line-height:1.35;overflow-wrap:anywhere}
.kpi-row{display:flex;align-items:flex-end;justify-content:space-between;gap:8px}
.kpi-value{font-family:var(--font-head);font-size:30px;font-weight:700;line-height:1;color:var(--ink)}
.kpi-spark{color:var(--tone);opacity:.9}
.spark{width:84px;height:26px;display:block}
.kpi-foot{display:flex;align-items:center;gap:6px;font-size:12px;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.trend{display:inline-flex;color:var(--ok)}
.card{min-width:0;display:flex;flex-direction:column}
.card-h{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;padding:18px 20px 0}
.card-t{min-width:0}
.ct{font-size:15px;font-weight:600}
.cs{font-size:12.5px;color:var(--muted);margin-top:3px}
.card-a{display:flex;align-items:center;gap:12px;flex:none}
.card-b{padding:14px 20px 18px;min-width:0;flex:1}
.seg{display:inline-flex;padding:3px;border-radius:10px;background:var(--surface-2);border:1px solid var(--line-soft)}
.seg-i{padding:4px 10px;border-radius:7px;font-size:12.5px;font-weight:600;color:var(--muted)}
.seg-i.on{background:var(--surface);color:var(--ink);box-shadow:0 1px 2px rgba(0,0,0,.18)}
.chart-wrap{width:100%}
.chart{width:100%;height:auto;display:block}
.chart .grid{stroke:var(--line-soft);stroke-width:1}
.chart .lab{fill:var(--muted);font-size:11px;font-family:var(--font-body)}
.legend{display:flex;flex-wrap:wrap;gap:4px 18px;margin-top:10px;font-size:12.5px;color:var(--copy)}
.legend li{display:flex;align-items:center;gap:8px}
.sw{width:9px;height:9px;border-radius:3px;flex:none;display:inline-block}
.legend.v{flex-direction:column;gap:0;margin:0;flex:1}
.legend.v li{justify-content:space-between;padding:9px 0;border-bottom:1px solid var(--line-soft);gap:12px}
.legend.v li:last-child{border-bottom:0}
.lg-c{margin-inline-start:auto;color:var(--ink);font-weight:600}
.lg-p{color:var(--muted);min-width:36px;text-align:end}
.donut-row{display:flex;align-items:center;gap:20px}
.donut-box{position:relative;flex:none}
.donut{width:150px;height:150px;display:block}
.donut-c{position:absolute;inset:0;display:grid;place-content:center;text-align:center}
.donut-c b{font-family:var(--font-head);font-size:28px;line-height:1}
.donut-c span{font-size:12px;color:var(--muted)}
.bars{display:flex;flex-direction:column;gap:14px}
.bar-row{--tone:var(--info);display:grid;grid-template-columns:minmax(0,1fr) auto 40px;grid-template-areas:"l c p" "t t t";align-items:center;column-gap:12px;row-gap:6px;font-size:13px}
.bar-row.t-blue{--tone:var(--info)}.bar-row.t-green{--tone:var(--ok)}.bar-row.t-amber{--tone:var(--warn)}.bar-row.t-muted{--tone:var(--muted)}
.bar-l{grid-area:l;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.bar-c{grid-area:c;font-weight:600}
.bar-p{grid-area:p;color:var(--muted);text-align:end}
.track{grid-area:t;height:7px;border-radius:999px;background:var(--track);overflow:hidden}
.fill{display:block;height:100%;border-radius:999px;background:var(--tone)}
.badge{display:inline-flex;align-items:center;gap:6px;padding:2px 9px;border-radius:999px;font-size:12px;font-weight:600;white-space:nowrap}
.b-remote{background:var(--info-soft);color:var(--info)}
.b-file{background:var(--accent-soft);color:var(--accent)}
.b-terminal{background:var(--ok-soft);color:var(--ok)}
.b-ok{background:var(--ok-soft);color:var(--ok)}
.b-bad{background:var(--bad-soft);color:var(--bad)}
.tbl-wrap{overflow-x:auto;margin:0 -20px}
.tbl{width:100%;border-collapse:collapse;font-size:13.5px}
.tbl th{text-align:start;font-size:12px;font-weight:600;color:var(--muted);padding:8px 12px;border-bottom:1px solid var(--line);white-space:nowrap}
.tbl td{padding:12px;border-bottom:1px solid var(--line-soft);vertical-align:middle}
.tbl tr:last-child td{border-bottom:0}
.tbl tbody tr{transition:background-color var(--motion)}
.tbl tbody tr:hover{background:var(--surface-2)}
.tbl th:first-child,.tbl td:first-child{padding-inline-start:20px}
.tbl th:last-child,.tbl td:last-child{padding-inline-end:20px}
.who{display:flex;align-items:center;gap:12px;min-width:0}
.who-t{min-width:0;display:flex;flex-direction:column}
.cell-t{display:block;font-weight:600;color:var(--ink);white-space:nowrap}
.cell-t.live{display:inline-flex;align-items:center;gap:8px;font-weight:500}
.cell-s{display:block;font-size:12px;color:var(--muted);white-space:nowrap}
.cell-s.id{color:var(--link)}
.act{text-align:end}
.danger{color:var(--bad);font-weight:600;font-size:13px}
.feed{display:flex;flex-direction:column}
.feed-item{display:flex;align-items:flex-start;gap:12px;padding:12px 0;border-bottom:1px solid var(--line-soft)}
.feed-item:last-child{border-bottom:0;padding-bottom:0}
.feed-item .dot{margin-top:8px}
.feed-item .dot.bad{background:var(--bad);color:var(--bad)}
.feed-item .dot.warn{background:var(--warn);color:var(--warn)}
.feed-t{min-width:0;display:flex;flex-direction:column;gap:2px}
.feed-n{font-weight:600;color:var(--ink)}
.feed-s{font-size:12.5px;color:var(--muted)}
.acts{display:flex;align-items:center;gap:4px}
.iconbtn{position:relative;width:38px;height:38px;border-radius:10px;display:grid;place-items:center;color:var(--muted);transition:background-color var(--motion),color var(--motion)}
.iconbtn:hover{background:var(--surface-2);color:var(--ink)}
.iconbtn span{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
.user{display:flex;align-items:center;gap:10px;padding:4px 8px 4px 4px;border-radius:999px;transition:background-color var(--motion)}
.user:hover{background:var(--surface-2)}
.user-t{display:flex;flex-direction:column;align-items:flex-start;line-height:1.25}
.user-n{font-weight:600;font-size:13px;color:var(--ink);white-space:nowrap}
.user-r{font-size:11.5px;color:var(--muted);white-space:nowrap}
.quick{display:flex;align-items:center;gap:10px}
.q-l{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)}
.q-box{display:flex;align-items:center;gap:8px;height:40px;min-width:0;padding:0 5px 0 12px;border-radius:12px;border:1px solid var(--line);background:var(--surface);color:var(--muted);transition:border-color var(--motion),box-shadow var(--motion)}
.q-box:focus-within{border-color:var(--accent);box-shadow:0 0 0 3px var(--accent-soft)}
.q-i{flex:1 1 0px;width:190px;font-size:14px;color:var(--ink);text-align:start}
[dir="rtl"] .q-i{text-align:end}
.q-b{height:32px;padding:0 13px;border-radius:9px;font-size:13px}
"""

PAGE_SCRIPT = r"""
<script>
(function () {
  var q = new URLSearchParams(location.search);
  var lang = q.get('lang') || ((navigator.language || 'en').indexOf('fa') === 0 ? 'fa' : 'en');
  var root = document.documentElement;
  root.setAttribute('data-theme', q.get('theme') || root.getAttribute('data-theme-default'));
  root.setAttribute('lang', lang);
  root.setAttribute('dir', lang === 'fa' ? 'rtl' : 'ltr');
  function digits(s) { return lang === 'fa' ? s.replace(/\d/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; }) : s; }
  document.querySelectorAll('[data-i]').forEach(function (el) { var k = el.getAttribute('data-i'); var v = T[k] && T[k][lang]; if (v) { el.innerHTML = v; } });
  document.querySelectorAll('[data-l]').forEach(function (el) { var v = el.getAttribute('data-' + lang); if (v) { el.textContent = v; } });
  document.querySelectorAll('[data-d]').forEach(function (el) { el.textContent = digits(el.getAttribute('data-d')); });
  document.querySelectorAll('[data-ph-fa]').forEach(function (el) { el.setAttribute('placeholder', el.getAttribute('data-ph-' + lang)); });
})();
</script>
"""

# Shell (top bar, sidebar, page grid) and its phone rules; every direction
# gets them and restyles what it needs.
SHELL_CSS = """
.top{position:sticky;top:0;z-index:20;display:flex;align-items:center;justify-content:space-between;gap:16px;padding:0 28px;background:var(--surface);border-bottom:1px solid var(--line)}
.top-s,.top-e{display:flex;align-items:center;gap:12px;min-width:0}
.m-brand{display:none;align-items:center;gap:9px}
.m-brand .appicon{width:30px;height:30px;display:block}
.m-word{font-family:var(--font-head);font-weight:700;font-size:15px;color:var(--ink);white-space:nowrap}
.m-word b{color:var(--accent);font-weight:700}
.menu-btn{display:none}
.crumb{display:flex;align-items:center;gap:8px;font-size:13px;color:var(--muted);white-space:nowrap}
.crumb b{color:var(--ink);font-weight:600}
.side{position:sticky;top:0;height:100vh;display:flex;flex-direction:column;background:linear-gradient(180deg,var(--side-a),var(--side-b));border-inline-end:1px solid var(--side-line);color:var(--side-copy)}
.brand{display:flex;align-items:center;gap:11px;padding:0 18px;border-bottom:1px solid var(--side-line);color:var(--side-ink)}
.emblem{height:22px;width:auto;display:block}
.appicon{width:38px;height:38px;display:block;flex:none}
.brand-name{font-family:var(--font-head);font-weight:700;font-size:17px;color:var(--side-ink);white-space:nowrap}
.brand-name b{color:#ff9f22;font-weight:700}
.nav{flex:1;overflow-y:auto;padding:8px 10px 14px;scrollbar-width:thin}
.glabel{font-size:12px;font-weight:600;color:#6f8ba8;padding:18px 12px 6px}
.item{position:relative;display:flex;align-items:center;gap:12px;height:40px;padding:0 12px;border-radius:11px;color:var(--side-copy);font-size:14px;white-space:nowrap;transition:background-color var(--motion),color var(--motion)}
.item:hover{background:var(--side-hover);color:var(--side-ink)}
.item.on{background:rgba(255,159,34,.14);color:#ff9f22;font-weight:600}
.item.on::before{content:"";position:absolute;inset-inline-start:-10px;top:9px;bottom:9px;width:3px;border-radius:0 3px 3px 0;background:linear-gradient(180deg,#168bff,#ff8a00)}
[dir="rtl"] .item.on::before{border-radius:3px 0 0 3px}
.il{min-width:0;overflow:hidden;text-overflow:ellipsis}
.count{margin-inline-start:auto;font-size:12px;color:var(--side-copy);background:rgba(131,199,255,.13);border-radius:999px;padding:1px 8px}
.chev{margin-inline-start:auto;color:var(--side-copy);display:inline-flex}
.sub .item{height:34px;padding-inline-start:43px;font-size:13px}
.sidefoot{padding:12px 14px;border-top:1px solid var(--side-line);display:flex;flex-direction:column;gap:10px;font-size:12.5px;color:var(--side-copy)}
.vrow{display:flex;align-items:center;justify-content:space-between}
.vpill{font-family:var(--font-mono);font-size:12px;border:1px solid var(--side-line);border-radius:999px;padding:3px 9px;color:var(--side-copy)}
.sidefoot a{display:inline-flex;align-items:center;gap:8px}
.sidefoot a:hover{color:var(--side-ink)}
.sidefoot .iconbtn{color:var(--side-copy)}
.sidefoot .iconbtn:hover{background:var(--side-hover);color:var(--side-ink)}
.head{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;flex-wrap:wrap}
.head p{margin:4px 0 0;color:var(--muted);font-size:14px}
.grid{display:grid;grid-template-columns:repeat(12,minmax(0,1fr));gap:20px}
.s12{grid-column:span 12}.s8{grid-column:span 8}.s7{grid-column:span 7}.s6{grid-column:span 6}
.s5{grid-column:span 5}.s4{grid-column:span 4}.s3{grid-column:span 3}
.stack{display:flex;flex-direction:column;gap:20px;min-width:0}
.stack .card{flex:1}
.main{min-width:0;display:flex;flex-direction:column}
.content{padding:24px;display:flex;flex-direction:column;gap:20px;max-width:1560px;width:100%;margin:0 auto}
"""

SHELL_MOBILE_CSS = """
@media (max-width:1023px){
.app{grid-template-columns:minmax(0,1fr)}
.side{display:none}
.top{padding:0 14px}
.top .crumb{display:none}
.menu-btn{display:grid}
.m-brand{display:flex}
.user-t{display:none}
.user{padding:4px}
.user>.ic{display:none}
.iconbtn.fs{display:none}
}
@media (max-width:640px){
.kpis{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.kpi{padding:14px;gap:8px}.kpi-value{font-size:24px}.kpi-spark{display:none}.kpi-ic{width:32px;height:32px}
.head h1{font-size:20px}
.hide-sm{display:none}
.m-quick{padding:14px 16px}
.m-quick .q-l{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)}
.q-i{width:auto}
.card-h{flex-wrap:wrap}
.tbl-wrap{margin:0}
.tbl th:first-child,.tbl td:first-child{padding-inline-start:16px}
.tbl th:last-child,.tbl td:last-child{padding-inline-end:16px}
}
"""

def page(slug, title, blurb, default_theme, css, body) -> str:
    """One self-contained mock-up page. Text sits in the HTML in English and
    is swapped for Persian by an inline script when ?lang=fa is requested."""
    strings = {key: {"en": en, "fa": fa} for key, (en, fa) in T.items()}
    return (
        '<!doctype html>\n<html lang="en" dir="ltr" data-theme="' + default_theme + '" data-theme-default="' + default_theme + '">\n<head>\n'
        '<meta charset="utf-8">\n<meta name="viewport" content="width=device-width, initial-scale=1">\n'
        f"<title>{PRODUCT} — {title}</title>\n<style>{FONT_CSS}{BASE_CSS}{WIDGET_CSS}{SHELL_CSS}{css}{SHELL_MOBILE_CSS}</style>\n</head>\n<body>\n"
        f"{brand_defs()}\n{body}\n"
        f"<script>var T = {json.dumps(strings, ensure_ascii=False)};</script>{PAGE_SCRIPT}</body>\n</html>\n")
