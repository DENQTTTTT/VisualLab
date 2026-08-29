<?php
// ============================================================
// VISUALLAB — SIDEBAR COMPONENT
// Set $active_page before including:
// 'dashboard' | 'analytics' | 'surveys' | 'published'
// ============================================================
require_once __DIR__ . '/../includes/session.php';

$active_page = $active_page ?? '';
$name        = current_user_name();
$picture     = current_user_picture();
$initials    = strtoupper(substr(trim($name), 0, 1));
?>

<aside class="vl-sidebar" id="vlSidebar">

    <!-- LOGO -->
    <div class="vl-logo">
        <a href="<?= BASE_URL ?>/index.php">
            <img id="vlLogoImg"
                 src="<?= BASE_URL ?>/assets/images/logo.png"
                 alt="VisualLab"
                 onerror="this.style.display='none';this.nextElementSibling.style.display='block'">
            <span class="vl-logo-fallback">VISUALLAB</span>
        </a>
    </div>

    <!-- NAV -->
    <nav class="vl-nav">
        <a href="<?= BASE_URL ?>/researcher/dashboard.php"
           class="vl-nav-item <?= $active_page === 'dashboard' ? 'active' : '' ?>">
            <span class="vl-nav-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 9.5L12 3l9 6.5V20a1 1 0 01-1 1H4a1 1 0 01-1-1V9.5z"/>
                    <path d="M9 21V12h6v9"/>
                </svg>
            </span>
            <span class="vl-nav-label">Home</span>
        </a>

        <a href="<?= BASE_URL ?>/researcher/analytics.php"
           class="vl-nav-item <?= $active_page === 'analytics' ? 'active' : '' ?>">
            <span class="vl-nav-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
                </svg>
            </span>
            <span class="vl-nav-label">Analytics</span>
        </a>

        <a href="<?= BASE_URL ?>/researcher/studies.php"
           class="vl-nav-item <?= $active_page === 'surveys' ? 'active' : '' ?>">
            <span class="vl-nav-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="7" rx="1"/>
                    <rect x="14" y="3" width="7" height="7" rx="1"/>
                    <rect x="3" y="14" width="7" height="7" rx="1"/>
                    <rect x="14" y="14" width="7" height="7" rx="1"/>
                </svg>
            </span>
            <span class="vl-nav-label">Surveys</span>
        </a>

        <a href="<?= BASE_URL ?>/researcher/studies.php?filter=published"
           class="vl-nav-item <?= $active_page === 'published' ? 'active' : '' ?>">
            <span class="vl-nav-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="22" y1="2" x2="11" y2="13"/>
                    <polygon points="22 2 15 22 11 13 2 9 22 2"/>
                </svg>
            </span>
            <span class="vl-nav-label">Published</span>
        </a>
    </nav>

    <!-- SPACER -->
    <div class="vl-spacer"></div>

    <!-- BOTTOM -->
    <div class="vl-bottom">

        <!-- NEED HELP -->
        <div class="vl-help">
            <p class="vl-help-title">Need Help?</p>
            <p class="vl-help-sub">Learn how to create the perfect experiment.</p>
            <a href="<?= BASE_URL ?>/how-it-works.php" class="vl-help-btn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M2 3h6a4 4 0 014 4v14a3 3 0 00-3-3H2z"/>
                    <path d="M22 3h-6a4 4 0 00-4 4v14a3 3 0 013-3h7z"/>
                </svg>
                View Guide
            </a>
        </div>

        <!-- THEME TOGGLE -->
        <button class="vl-theme-btn" id="vlThemeBtn" type="button" title="Toggle light/dark mode">
            <!-- Moon icon (shown in dark mode) -->
            <svg class="vl-theme-icon vl-icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
            </svg>
            <!-- Sun icon (shown in light mode) -->
            <svg class="vl-theme-icon vl-icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="5"/>
                <line x1="12" y1="1"  x2="12" y2="3"/>
                <line x1="12" y1="21" x2="12" y2="23"/>
                <line x1="4.22" y1="4.22"   x2="5.64" y2="5.64"/>
                <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/>
                <line x1="1"  y1="12" x2="3"  y2="12"/>
                <line x1="21" y1="12" x2="23" y2="12"/>
                <line x1="4.22" y1="19.78"  x2="5.64" y2="18.36"/>
                <line x1="18.36" y1="5.64"  x2="19.78" y2="4.22"/>
            </svg>
            <span class="vl-theme-label">Light Mode</span>
        </button>

        <!-- PROFILE ROW -->
        <div class="vl-profile-wrap" id="vlProfileWrap">
            <button class="vl-user-row" id="vlProfileBtn" type="button" aria-expanded="false" aria-haspopup="true">
                <div class="vl-avatar">
                    <?php if ($picture): ?>
                        <img src="<?= BASE_URL . '/' . htmlspecialchars($picture) ?>" alt="avatar">
                    <?php else: ?>
                        <span><?= htmlspecialchars($initials) ?></span>
                    <?php endif; ?>
                </div>
                <div class="vl-user-info">
                    <p class="vl-user-name"><?= htmlspecialchars($name) ?></p>
                    <p class="vl-user-role">Researcher</p>
                </div>
                <svg class="vl-profile-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="18 15 12 9 6 15"/>
                </svg>
            </button>

            <!-- DROPDOWN -->
            <div class="vl-profile-dropdown" id="vlProfileDropdown" role="menu">
                <div class="vl-pd-header">
                    <div class="vl-pd-avatar">
                        <?php if ($picture): ?>
                            <img src="<?= BASE_URL . '/' . htmlspecialchars($picture) ?>" alt="avatar">
                        <?php else: ?>
                            <span><?= htmlspecialchars($initials) ?></span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <p class="vl-pd-name"><?= htmlspecialchars($name) ?></p>
                        <p class="vl-pd-role">Researcher</p>
                    </div>
                </div>

                <div class="vl-pd-divider"></div>

                <a href="<?= BASE_URL ?>/researcher/settings.php" class="vl-pd-item" role="menuitem">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="3"/>
                        <path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-2 2 2 2 0 01-2-2v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83 0 2 2 0 010-2.83l.06-.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 01-2-2 2 2 0 012-2h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 010-2.83 2 2 0 012.83 0l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 012-2 2 2 0 012 2v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 0 2 2 0 010 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 012 2 2 2 0 01-2 2h-.09a1.65 1.65 0 00-1.51 1z"/>
                    </svg>
                    Settings
                </a>

                <div class="vl-pd-divider"></div>

                <a href="<?= BASE_URL ?>/auth/logout.php" class="vl-pd-item vl-pd-logout" id="vlLogoutBtn" role="menuitem">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/>
                        <polyline points="16 17 21 12 16 7"/>
                        <line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                    Log out
                </a>
            </div>
        </div>

    </div>

</aside>

<button class="vl-hamburger" id="vlHamburger" aria-label="Open menu">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
        <line x1="3" y1="6"  x2="21" y2="6"/>
        <line x1="3" y1="12" x2="21" y2="12"/>
        <line x1="3" y1="18" x2="21" y2="18"/>
    </svg>
</button>
<div class="vl-overlay" id="vlOverlay"></div>

<style>
:root {
    --green:        #69B900;
    --green-dim:    rgba(105,185,0,0.10);
    --green-dim2:   rgba(105,185,0,0.16);
    --red:          #E8220A;
    --vl-sidebar-w: 260px;
    --sb-body:      #0d0d0d;
    --sb-bottom:    #000000;
}

/* ── SIDEBAR SHELL ── */
.vl-sidebar {
    width: var(--vl-sidebar-w);
    min-width: var(--vl-sidebar-w);
    height: 100vh;
    display: flex;
    flex-direction: column;
    position: fixed;
    top: 0; left: 0; bottom: 0;
    z-index: 200;
    font-family: 'Inter', sans-serif;
    overflow: hidden;
    flex-shrink: 0;
    border-right: 1px solid #141414;
    animation: vl-sidebar-in 0.36s cubic-bezier(0.22,1,0.36,1) both;
    transition: border-color 0.3s;
}
@keyframes vl-sidebar-in {
    from { transform: translateX(-100%); opacity: 0; }
    to   { transform: translateX(0);     opacity: 1; }
}

/* ── LOGO ── */
.vl-logo {
    background: var(--sb-body);
    padding: 26px 22px 20px;
    flex-shrink: 0;
    border-bottom: 1px solid #141414;
    transition: background 0.3s, border-color 0.3s;
}
.vl-logo a { display: flex; align-items: center; text-decoration: none; }
.vl-logo img { height: 30px; width: auto; display: block; transition: opacity 0.2s; }
.vl-logo-fallback {
    display: none;
    font-size: 16px; font-weight: 900; letter-spacing: 0.12em;
    color: #fff; text-transform: uppercase;
}

/* ── NAV ── */
.vl-nav {
    background: var(--sb-body);
    display: flex;
    flex-direction: column;
    padding: 18px 14px 8px;
    flex-shrink: 0;
    gap: 2px;
    transition: background 0.3s;
}
.vl-nav-item {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 11px 14px;
    border-radius: 8px;
    font-size: 13.5px;
    font-weight: 500;
    color: #444;
    text-decoration: none;
    white-space: nowrap;
    transition: background 0.18s, color 0.18s, transform 0.16s;
    position: relative;
    animation: vl-nav-in 0.4s ease both;
}
.vl-nav-item:nth-child(1) { animation-delay: 0.10s; }
.vl-nav-item:nth-child(2) { animation-delay: 0.16s; }
.vl-nav-item:nth-child(3) { animation-delay: 0.22s; }
.vl-nav-item:nth-child(4) { animation-delay: 0.28s; }
@keyframes vl-nav-in {
    from { opacity: 0; transform: translateX(-14px); }
    to   { opacity: 1; transform: translateX(0); }
}
.vl-nav-item:hover { background: rgba(255,255,255,0.04); color: #888; transform: translateX(3px); }
.vl-nav-item.active { background: var(--green-dim); color: #fff; }
.vl-nav-item.active::before {
    content: '';
    position: absolute;
    left: 0; top: 8px; bottom: 8px;
    width: 3px;
    background: var(--green);
    border-radius: 0 3px 3px 0;
}
.vl-nav-item.active .vl-nav-icon svg { stroke: var(--green); }
.vl-nav-item.active:hover { background: var(--green-dim2); transform: translateX(3px); }
.vl-nav-icon { display: flex; align-items: center; justify-content: center; width: 20px; height: 20px; flex-shrink: 0; }
.vl-nav-icon svg { width: 16px; height: 16px; display: block; }
.vl-nav-label { font-size: 13.5px; font-weight: 500; letter-spacing: -0.01em; }

/* ── SPACER ── */
.vl-spacer { flex: 1; background: var(--sb-body); min-height: 0; transition: background 0.3s; }

/* ── BOTTOM ── */
.vl-bottom {
    background: var(--sb-bottom);
    flex-shrink: 0;
    padding: 14px 14px 16px;
    display: flex;
    flex-direction: column;
    border-top: 1px solid #141414;
    gap: 10px;
    transition: background 0.3s, border-color 0.3s;
}

/* NEED HELP */
.vl-help {
    background: #0a0a0a;
    border: 1px solid #1e1e1e;
    border-radius: 10px;
    padding: 14px;
    animation: vl-nav-in 0.4s 0.40s ease both;
    transition: background 0.3s, border-color 0.3s;
}
.vl-help-title { font-size: 13px; font-weight: 700; color: #fff; margin: 0 0 5px; transition: color 0.3s; }
.vl-help-sub { font-size: 11px; color: #383838; line-height: 1.55; margin: 0 0 12px; transition: color 0.3s; }
.vl-help-btn {
    display: inline-flex; align-items: center; gap: 7px;
    font-size: 11.5px; font-weight: 600; color: #777;
    background: #111; border: 1px solid #222; border-radius: 6px;
    padding: 7px 14px; text-decoration: none;
    font-family: 'Inter', sans-serif; transition: background 0.15s, color 0.15s; cursor: pointer;
}
.vl-help-btn svg { width: 12px; height: 12px; display: block; flex-shrink: 0; }
.vl-help-btn:hover { background: #181818; color: #bbb; }

/* ── THEME TOGGLE BUTTON ── */
.vl-theme-btn {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    background: #0d0d0d;
    border: 1px solid #1a1a1a;
    border-radius: 8px;
    padding: 9px 11px;
    cursor: pointer;
    font-family: 'Inter', sans-serif;
    transition: background 0.15s, border-color 0.15s;
}
.vl-theme-btn:hover { background: #141414; border-color: #2a2a2a; }
.vl-theme-icon { width: 16px; height: 16px; display: block; flex-shrink: 0; stroke: #555; transition: stroke 0.2s; }
.vl-theme-btn:hover .vl-theme-icon { stroke: #aaa; }
.vl-icon-sun  { display: none; }
.vl-icon-moon { display: block; }
.vl-theme-label { font-size: 12px; font-weight: 500; color: #555; transition: color 0.2s; }
.vl-theme-btn:hover .vl-theme-label { color: #aaa; }

/* Light mode icon swap */
html.vl-light .vl-icon-moon { display: none; }
html.vl-light .vl-icon-sun  { display: block; }
html.vl-light .vl-theme-label { color: #888; }

/* ── PROFILE WRAP ── */
.vl-profile-wrap { position: relative; animation: vl-nav-in 0.4s 0.32s ease both; }
.vl-user-row {
    display: flex; align-items: center; gap: 10px; width: 100%;
    background: #0d0d0d; border: 1px solid #1a1a1a; border-radius: 10px;
    padding: 9px 11px; cursor: pointer; text-align: left;
    transition: background 0.15s, border-color 0.15s; font-family: 'Inter', sans-serif;
}
.vl-user-row:hover { background: #141414; border-color: #2a2a2a; }
.vl-user-row[aria-expanded="true"] { background: #141414; border-color: var(--green); }
.vl-avatar {
    width: 32px; height: 32px; border-radius: 50%;
    background: #1a1a1a; border: 1.5px solid #2a2a2a;
    display: flex; align-items: center; justify-content: center;
    font-size: 12px; font-weight: 700; color: #fff; overflow: hidden; flex-shrink: 0;
}
.vl-avatar img { width: 100%; height: 100%; object-fit: cover; display: block; }
.vl-user-info { flex: 1; min-width: 0; }
.vl-user-name { font-size: 12px; font-weight: 600; color: #ddd; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin: 0; line-height: 1.3; transition: color 0.3s; }
.vl-user-role { font-size: 10px; color: #444; margin: 1px 0 0; transition: color 0.3s; }
.vl-profile-chevron { width: 13px; height: 13px; stroke: #444; flex-shrink: 0; transition: transform 0.22s ease, stroke 0.15s; }
.vl-user-row[aria-expanded="true"] .vl-profile-chevron { transform: rotate(180deg); stroke: var(--green); }

/* ── PROFILE DROPDOWN ── */
.vl-profile-dropdown {
    position: absolute; bottom: calc(100% + 8px); left: 0; right: 0;
    background: #111; border: 1px solid #222; border-radius: 12px;
    overflow: hidden; z-index: 9999;
    opacity: 0; transform: translateY(8px) scale(0.97); pointer-events: none;
    transition: opacity 0.18s ease, transform 0.18s ease;
    box-shadow: 0 -8px 32px rgba(0,0,0,0.6);
}
.vl-profile-dropdown.open { opacity: 1; transform: translateY(0) scale(1); pointer-events: auto; }
.vl-pd-header { display: flex; align-items: center; gap: 10px; padding: 12px 14px; }
.vl-pd-avatar {
    width: 36px; height: 36px; border-radius: 50%;
    background: #1a1a1a; border: 1.5px solid #2a2a2a;
    display: flex; align-items: center; justify-content: center;
    font-size: 13px; font-weight: 700; color: var(--green); overflow: hidden; flex-shrink: 0;
}
.vl-pd-avatar img { width: 100%; height: 100%; object-fit: cover; display: block; }
.vl-pd-name { font-size: 13px; font-weight: 600; color: #fff; margin: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 150px; }
.vl-pd-role { font-size: 11px; color: #444; margin: 2px 0 0; }
.vl-pd-divider { height: 1px; background: #1e1e1e; margin: 0; }
.vl-pd-item {
    display: flex; align-items: center; gap: 10px; padding: 11px 14px;
    font-size: 13px; font-weight: 500; color: #aaa; text-decoration: none;
    transition: background 0.15s, color 0.15s; font-family: 'Inter', sans-serif; cursor: pointer;
}
.vl-pd-item svg { width: 15px; height: 15px; flex-shrink: 0; }
.vl-pd-item:hover { background: #1a1a1a; color: #fff; }
.vl-pd-item:hover svg { stroke: #fff; }
.vl-pd-logout { color: #555; }
.vl-pd-logout:hover { background: rgba(232,34,10,0.08); color: var(--red); }
.vl-pd-logout:hover svg { stroke: var(--red); }

/* ── HAMBURGER ── */
.vl-hamburger {
    display: none; position: fixed; top: 12px; left: 12px; z-index: 300;
    background: #111; border: 1px solid #2a2a2a; border-radius: 7px;
    padding: 8px; cursor: pointer; color: #fff;
    align-items: center; justify-content: center; transition: background 0.15s;
}
.vl-hamburger:hover { background: #1a1a1a; }
.vl-hamburger svg { width: 16px; height: 16px; display: block; }

/* ── OVERLAY ── */
.vl-overlay {
    display: none; position: fixed; inset: 0;
    background: rgba(0,0,0,0.75); z-index: 150;
    backdrop-filter: blur(3px); opacity: 0; transition: opacity 0.25s ease;
}
.vl-overlay.open { opacity: 1; }

/* ══════════════════════════════════════════════
   LIGHT MODE — sidebar-specific overrides
   ══════════════════════════════════════════════ */
html.vl-light .vl-sidebar          { border-right-color: #e0e0e0; }
html.vl-light .vl-logo             { background: #ffffff; border-bottom-color: #e0e0e0; }
html.vl-light .vl-logo-fallback    { color: #111; }
html.vl-light .vl-nav              { background: #ffffff; }
html.vl-light .vl-nav-item         { color: #999; }
html.vl-light .vl-nav-item:hover   { background: rgba(0,0,0,0.04); color: #555; }
html.vl-light .vl-nav-item.active  { background: rgba(105,185,0,0.10); color: #111; }
html.vl-light .vl-nav-item.active .vl-nav-icon svg { stroke: var(--green); }
html.vl-light .vl-spacer           { background: #ffffff; }
html.vl-light .vl-bottom           { background: #f5f5f5; border-top-color: #e0e0e0; }
html.vl-light .vl-help             { background: #f0f0f0; border-color: #e0e0e0; }
html.vl-light .vl-help-title       { color: #111; }
html.vl-light .vl-help-sub         { color: #888; }
html.vl-light .vl-help-btn         { background: #e8e8e8; border-color: #d0d0d0; color: #555; }
html.vl-light .vl-help-btn:hover   { background: #ddd; color: #111; }
html.vl-light .vl-theme-btn        { background: #f0f0f0; border-color: #e0e0e0; }
html.vl-light .vl-theme-btn:hover  { background: #e8e8e8; border-color: #ccc; }
html.vl-light .vl-theme-icon       { stroke: #888; }
html.vl-light .vl-theme-btn:hover .vl-theme-icon { stroke: #333; }
html.vl-light .vl-theme-label      { color: #888; }
html.vl-light .vl-theme-btn:hover .vl-theme-label { color: #333; }
html.vl-light .vl-user-row         { background: #f0f0f0; border-color: #e0e0e0; }
html.vl-light .vl-user-row:hover   { background: #e8e8e8; border-color: #ccc; }
html.vl-light .vl-user-row[aria-expanded="true"] { background: #e8e8e8; border-color: var(--green); }
html.vl-light .vl-user-name        { color: #333; }
html.vl-light .vl-user-role        { color: #888; }
html.vl-light .vl-profile-chevron  { stroke: #888; }
html.vl-light .vl-profile-dropdown { background: #fff; border-color: #e0e0e0; box-shadow: 0 -8px 32px rgba(0,0,0,0.1); }
html.vl-light .vl-pd-name          { color: #111; }
html.vl-light .vl-pd-role          { color: #888; }
html.vl-light .vl-pd-divider       { background: #e8e8e8; }
html.vl-light .vl-pd-item          { color: #555; }
html.vl-light .vl-pd-item:hover    { background: #f5f5f5; color: #111; }
html.vl-light .vl-pd-logout        { color: #aaa; }
html.vl-light .vl-pd-logout:hover  { background: rgba(232,34,10,0.06); color: var(--red); }
html.vl-light .vl-hamburger        { background: #fff; border-color: #e0e0e0; color: #333; }
html.vl-light .vl-hamburger:hover  { background: #f0f0f0; }

/* ── RESPONSIVE ── */
@media (max-width: 1280px) {
    :root { --vl-sidebar-w: 72px; }
    .vl-sidebar { width: 72px; min-width: 72px; }
    .vl-logo { padding: 20px 0; justify-content: center; display: flex; }
    .vl-logo img { height: 24px; }
    .vl-logo-fallback { display: none !important; }
    .vl-nav { padding: 14px 10px; }
    .vl-nav-item { justify-content: center; padding: 13px 0; gap: 0; }
    .vl-nav-item:hover { transform: none; }
    .vl-nav-item.active:hover { transform: none; }
    .vl-nav-label { display: none; }
    .vl-nav-icon { width: 24px; height: 24px; }
    .vl-nav-icon svg { width: 18px; height: 18px; }
    .vl-bottom { padding: 10px 8px 12px; align-items: center; gap: 8px; }
    .vl-help { display: none; }
    .vl-theme-btn { width: 44px; height: 44px; padding: 0; border-radius: 50%; justify-content: center; }
    .vl-theme-label { display: none; }
    .vl-user-row { width: 44px; height: 44px; border-radius: 50%; padding: 0; justify-content: center; background: #0d0d0d; }
    .vl-user-info { display: none; }
    .vl-profile-chevron { display: none; }
    .vl-profile-dropdown { left: 64px; bottom: 0; right: auto; width: 210px; }
}

@media (max-width: 640px) {
    :root { --vl-sidebar-w: 0px; }
    .vl-sidebar { width: 260px; min-width: 260px; transform: translateX(-100%); animation: none; transition: transform 0.28s cubic-bezier(0.4,0,0.2,1); }
    .vl-sidebar.open { transform: translateX(0); }
    .vl-logo { padding: 24px 22px 20px; display: block; }
    .vl-logo img { height: 28px; }
    .vl-nav { padding: 18px 14px 8px; }
    .vl-nav-item { justify-content: flex-start; padding: 11px 14px; gap: 13px; }
    .vl-nav-label { display: block; }
    .vl-nav-icon { width: 20px; height: 20px; }
    .vl-nav-icon svg { width: 16px; height: 16px; }
    .vl-bottom { padding: 14px 14px 16px; align-items: stretch; gap: 10px; }
    .vl-theme-btn { width: 100%; height: auto; border-radius: 8px; padding: 9px 11px; justify-content: flex-start; }
    .vl-theme-label { display: block; }
    .vl-user-row { width: 100%; height: auto; border-radius: 10px; padding: 9px 11px; justify-content: flex-start; background: #0d0d0d; }
    .vl-user-info { display: block; }
    .vl-profile-chevron { display: block; }
    .vl-help { display: block; }
    .vl-hamburger { display: flex; }
    .vl-overlay { display: block; }
    .vl-profile-dropdown { left: 0; right: 0; width: auto; bottom: calc(100% + 8px); }
}
</style>

<script>
if (!window._vlSidebarInit) {
    window._vlSidebarInit = true;
    document.addEventListener('DOMContentLoaded', function () {
        const sidebar    = document.getElementById('vlSidebar');
        const overlay    = document.getElementById('vlOverlay');
        const hamburger  = document.getElementById('vlHamburger');
        const profileBtn = document.getElementById('vlProfileBtn');
        const profileDd  = document.getElementById('vlProfileDropdown');
        const themeBtn   = document.getElementById('vlThemeBtn');
        const themeLabel = themeBtn ? themeBtn.querySelector('.vl-theme-label') : null;
        const logoImg    = document.getElementById('vlLogoImg');

        // Resolve base URL for logo paths
        const baseUrl = (typeof window.VL !== 'undefined' && window.VL.baseUrl)
            ? window.VL.baseUrl
            : '';
        const LOGO_DARK  = baseUrl + '/assets/images/logo.png';
        const LOGO_LIGHT = baseUrl + '/assets/images/logo_black.png';

        /* ── Sidebar open/close (mobile) ── */
        const openSidebar  = () => { sidebar?.classList.add('open'); overlay?.classList.add('open'); document.body.style.overflow = 'hidden'; };
        const closeSidebar = () => { sidebar?.classList.remove('open'); overlay?.classList.remove('open'); document.body.style.overflow = ''; };
        hamburger?.addEventListener('click', openSidebar);
        overlay?.addEventListener('click', closeSidebar);
        document.addEventListener('keydown', e => { if (e.key === 'Escape') { closeSidebar(); closeProfile(); } });

        /* ── Profile dropdown ── */
        const openProfile   = () => { profileDd?.classList.add('open'); profileBtn?.setAttribute('aria-expanded', 'true'); };
        const closeProfile  = () => { profileDd?.classList.remove('open'); profileBtn?.setAttribute('aria-expanded', 'false'); };
        const toggleProfile = () => { profileDd?.classList.contains('open') ? closeProfile() : openProfile(); };
        profileBtn?.addEventListener('click', e => { e.stopPropagation(); toggleProfile(); });
        document.addEventListener('click', e => { if (!document.getElementById('vlProfileWrap')?.contains(e.target)) closeProfile(); });

        /* ── Logo swap ── */
        function updateLogo(isLight) {
            if (!logoImg) return;
            logoImg.src = isLight ? LOGO_LIGHT : LOGO_DARK;
        }

        /* ── Theme apply ── */
        function applyTheme(theme) {
            const isLight = theme === 'light';
            document.documentElement.classList.toggle('vl-light', isLight);
            if (themeLabel) themeLabel.textContent = isLight ? 'Dark Mode' : 'Light Mode';
            updateLogo(isLight);
        }

        /* ── Theme toggle click ── */
        themeBtn?.addEventListener('click', function () {
            const isLight = document.documentElement.classList.contains('vl-light');
            const next    = isLight ? 'dark' : 'light';
            localStorage.setItem('vl_theme', next);
            applyTheme(next);
            // Sync settings page toggle if present on same page
            const settingsToggle = document.getElementById('settingsThemeToggle');
            if (settingsToggle) settingsToggle.checked = (next === 'light');
            const settingsLabel = document.getElementById('themeLabel');
            if (settingsLabel) settingsLabel.textContent = next === 'light' ? 'Light Mode' : 'Dark Mode';
        });

        /* ── Apply saved theme on DOMContentLoaded ── */
        // Anti-FOUC script already added the class; here we just sync the
        // label text and logo since the DOM is now fully ready.
        const saved = localStorage.getItem('vl_theme') || 'dark';
        applyTheme(saved);

        /* ── Logout confirm (fallback — pages can also bind their own) ── */
        document.getElementById('vlLogoutBtn')?.addEventListener('click', function (e) {
            e.preventDefault();
            const href = this.href;
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Log out?', text: 'You will be returned to the login screen.',
                    icon: 'warning', showCancelButton: true,
                    confirmButtonText: 'Log out', cancelButtonText: 'Cancel',
                    confirmButtonColor: '#E8220A', cancelButtonColor: '#1a1a1a',
                    background: '#0e0e0e', color: '#fff'
                }).then(result => { if (result.isConfirmed) window.location.href = href; });
            } else {
                window.location.href = href;
            }
        });
    });
}
</script>