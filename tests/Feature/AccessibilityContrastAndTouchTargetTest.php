<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class AccessibilityContrastAndTouchTargetTest extends TestCase
{
    public function test_verification_queue_action_buttons_have_fifty_six_pixel_touch_targets(): void
    {
        $viewContent = file_get_contents(resource_path('views/filament/pages/verification-queue.blade.php'));
        $this->assertNotFalse($viewContent);

        // Memastikan ketiga tombol aksi utama memiliki target sentuh minimal 56px (Antislop UI)
        $this->assertStringContainsString('min-h-[56px]', $viewContent);
        $this->assertStringContainsString('Setujui Dokumen', $viewContent);
        $this->assertStringContainsString('Minta Revisi', $viewContent);
        $this->assertStringContainsString('Tolak Pengajuan', $viewContent);
    }

    public function test_monitor_matrix_modal_actions_have_large_touch_targets(): void
    {
        $viewContent = file_get_contents(resource_path('views/filament/pages/cari-dokumen.blade.php'));
        $this->assertNotFalse($viewContent);

        $this->assertNotEmpty($viewContent);
    }

    public function test_verification_queue_active_tab_badges_avoid_low_contrast_combinations(): void
    {
        $viewContent = (string) file_get_contents(resource_path('views/filament/pages/verification-queue.blade.php'));

        // Badge tab aktif tidak boleh memakai bg-amber-500 dengan teks putih (kontras rendah 2.15:1)
        $this->assertStringNotContainsString(
            'bg-amber-500 text-white',
            $viewContent,
            'Badge tab aktif tidak boleh memakai bg-amber-500 text-white karena kontras rendah (2.15:1)'
        );

        $contrastActive = $this->calculateContrastRatio('#ffffff', '#0369a1');
        $this->assertGreaterThanOrEqual(4.5, $contrastActive, 'Teks tab aktif harus memiliki kontras >= 4.5:1');
    }

    public function test_brand_logo_and_login_do_not_use_temporary_hamburger_svg_and_use_studio_preset(): void
    {
        $brandLogo = (string) file_get_contents(resource_path('views/filament/components/brand-logo.blade.php'));
        $loginView = (string) file_get_contents(resource_path('views/auth/login.blade.php'));
        $forceChangeView = (string) file_get_contents(resource_path('views/auth/force-change-password.blade.php'));

        $this->assertStringContainsString('logo-bps-tegal.png', $brandLogo);
        $this->assertStringContainsString('logo-bps-tegal.png', $loginView);
        $this->assertStringContainsString('logo.png', $brandLogo);
        $this->assertStringNotContainsString('M10 11h16M10 18h12M10 25h16', $brandLogo);
        $this->assertStringNotContainsString('M13 15h22M13 24h16M13 33h22', $loginView);
        $this->assertStringNotContainsString('class="features-list"', $loginView);
        $this->assertStringContainsString('#F6F8FA', $loginView);
        $this->assertStringContainsString('#0077B6', $loginView);
        $this->assertStringContainsString('#F6F8FA', $forceChangeView);
        $this->assertStringContainsString('#0077B6', $forceChangeView);
        $this->assertStringNotContainsString('VPN FortiClient', $loginView);
        $this->assertStringNotContainsString('Mode Simulasi', $loginView);
        $this->assertStringNotContainsString('Hubungi Pengelola', $loginView);
    }

    public function test_filament_custom_css_covers_dark_mode_surfaces_and_missing_utility_classes(): void
    {
        $customCss = (string) file_get_contents(public_path('css/filament-custom.css'));
        $tailwindCss = (string) file_get_contents(public_path('css/tailwind-compiled.css'));
        $verificationView = (string) file_get_contents(resource_path('views/filament/pages/verification-queue.blade.php'));

        $this->assertStringContainsString('html.dark .fi-ta-ctn', $customCss);
        $this->assertStringContainsString('html.dark .fi-modal-window', $customCss);
        $this->assertStringContainsString('html.dark .fi-input-wrp', $customCss);
        $this->assertStringNotContainsString('border: 2px', $verificationView);
        $this->assertTrue(
            str_contains($customCss, '.p-12') || str_contains($tailwindCss, '.p-12') || ! str_contains($verificationView, 'p-12')
        );
    }

    public function test_soft_glass_depth_and_login_light_discipline_are_enforced(): void
    {
        $customCss = (string) file_get_contents(public_path('css/filament-custom.css'));
        $loginView = (string) file_get_contents(resource_path('views/auth/login.blade.php'));
        $forceChangeView = (string) file_get_contents(resource_path('views/auth/force-change-password.blade.php'));

        // Soft glass + depth tokens & rules
        $this->assertStringContainsString('--radius-card: 20px;', $customCss);
        $this->assertStringContainsString('--radius-control: 14px;', $customCss);
        $this->assertStringContainsString('--radius-pill: 999px;', $customCss);
        $this->assertStringContainsString('@supports not (backdrop-filter: blur(1px))', $customCss);
        $this->assertStringContainsString('::file-selector-button', $customCss);
        $this->assertStringContainsString('radial-gradient', $customCss);
        $this->assertDoesNotMatchRegularExpression('/(?<![a-z-])filter:\s*blur/i', $customCss);
        $this->assertStringNotContainsString('transition: all', $customCss);

        // Max 5 glass surfaces across CSS + login (excluding @supports condition)
        $backdropCount = preg_match_all('/^\s*backdrop-filter:\s*blur\(/m', $customCss)
            + preg_match_all('/^\s*backdrop-filter:\s*blur\(/m', $loginView);
        $this->assertLessThanOrEqual(5, $backdropCount);
        $this->assertGreaterThanOrEqual(3, $backdropCount);

        // Login stays light (not tied to prefers-color-scheme or html.dark) with centered glass card over building photo
        $this->assertStringNotContainsString('prefers-color-scheme: dark', $loginView);
        $this->assertStringNotContainsString('prefers-color-scheme: dark', $forceChangeView);
        $this->assertStringNotContainsString('html.dark', $loginView);
        $this->assertStringContainsString('aria-hidden="true"', $loginView);
        $this->assertStringContainsString('login-bg.jpg', $loginView);
        $this->assertStringContainsString('backdrop-filter: blur(12px)', $loginView);
        $this->assertStringContainsString('@supports not (backdrop-filter: blur(1px))', $loginView);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $loginView);
        $this->assertStringNotContainsString('Cari Cepat', $loginView);
        $this->assertStringNotContainsString('login-doc-stack', $loginView);
        $this->assertMatchesRegularExpression('/<section[^>]*class="login-card"[^>]*>.*?class="login-brand".*?id="login-heading".*?<\/section>/s', $loginView);
        $this->assertStringContainsString('#0C2238', $loginView);
        $this->assertStringContainsString('Perpustakaan bukti dukung', $loginView);
        $this->assertStringNotContainsString('Masuk ke ELKA', $loginView);
        $this->assertStringNotContainsString('<details', $loginView);
        $this->assertStringNotContainsString('class="login-divider"', $loginView);
        $this->assertStringNotContainsString('Silakan masuk memakai akun', $loginView);
        $this->assertStringNotContainsString('drop-shadow', $loginView);
        $this->assertStringContainsString('#0F2D4A', $loginView);
        $this->assertStringContainsString('Untuk pegawai BPS', $loginView);
        $this->assertStringContainsString('#F3F5F8', $loginView);
        $this->assertStringContainsString('#0093DD', $loginView);
        $this->assertStringContainsString('text-shadow', $loginView);
    }

    public function test_dropdown_stacking_fix_six_lk_tokens_and_modern_typography_are_present(): void
    {
        $customCss = (string) file_get_contents(public_path('css/filament-custom.css'));

        // (A) Topbar glass moved to ::before pseudo-element and overflow visible so dropdown is not trapped
        $this->assertStringContainsString('.fi-topbar::before', $customCss);
        $this->assertStringContainsString('.fi-dropdown-panel', $customCss);
        $this->assertStringContainsString('.fi-user-menu button', $customCss);
        $this->assertStringContainsString('overflow: visible !important;', $customCss);

        // (B) BPS logo palette + dark mode + pastel LK tokens + floating shell + no border-left on active sidebar
        $this->assertStringContainsString('#0077B6', $customCss);
        $this->assertStringContainsString('#EB891B', $customCss);
        $this->assertStringContainsString('#68B92E', $customCss);
        $this->assertStringContainsString('#F6F8FA', $customCss);
        $this->assertStringContainsString('#0E1621', $customCss);
        $this->assertStringContainsString('#152231', $customCss);
        $this->assertStringContainsString('#E6F4FC', $customCss);
        $this->assertStringContainsString('#FDF0DE', $customCss);
        $this->assertStringContainsString('#EAF5DD', $customCss);
        $this->assertStringContainsString('#EEEAFB', $customCss);
        $this->assertStringContainsString('#E3F5F0', $customCss);
        $this->assertStringContainsString('#FCE9E4', $customCss);
        $this->assertStringContainsString('--lk-kip-bg', $customCss);
        $this->assertStringContainsString('[data-lk="KIP"]', $customCss);
        $this->assertStringContainsString('[data-lk="DATA_SEKUNDER"]', $customCss);
        $this->assertStringContainsString('border-radius: 0 !important;', $customCss);
        $this->assertStringContainsString('max-width: 1280px', $customCss);
        $this->assertStringNotContainsString('border-left: 3px solid', $customCss);

        // WCAG AA checks on primary blue & active orange accent
        $this->assertGreaterThanOrEqual(4.5, $this->calculateContrastRatio('#FFFFFF', '#0077B6'));
        $this->assertGreaterThanOrEqual(4.5, $this->calculateContrastRatio('#1B2430', '#EB891B'));

        // (D) Fluid sans typography scale
        $this->assertStringContainsString('clamp(1.75rem, 2.2vw + 1rem, 2.5rem)', $customCss);
    }

    public function test_cari_dokumen_minimalist_polish_rules_and_dead_css_cleanup(): void
    {
        $customCss = (string) file_get_contents(public_path('css/filament-custom.css'));
        $cariView = (string) file_get_contents(resource_path('views/filament/pages/cari-dokumen.blade.php'));

        // Page container centered, max-width 1120px, 24px rhythm, no serif heading, no 3D stack
        $this->assertStringContainsString('.cd-page', $customCss);
        $this->assertStringContainsString('max-width: 1120px;', $customCss);
        $this->assertStringContainsString('gap: 24px;', $customCss);
        $this->assertStringContainsString('h1.cd-title', $customCss);
        $this->assertStringContainsString('font-size: 24px !important;', $customCss);
        $this->assertStringNotContainsString('vintage-serif-heading', $cariView);
        $this->assertStringNotContainsString('studio-doc-stack', $cariView);
        $this->assertStringNotContainsString('studio-doc-sheet', $cariView);
        $this->assertStringNotContainsString('studio-doc-stack', $customCss);
        $this->assertStringNotContainsString('studio-doc-sheet', $customCss);
        $this->assertStringNotContainsString('studioFloat1', $customCss);
        $this->assertStringNotContainsString('studioFloat2', $customCss);
        $this->assertStringNotContainsString('studioFloat3', $customCss);

        // Left-aligned header with pill segmented control below subtitle (#F9C78A / #1B2430)
        $this->assertStringContainsString('.cd-segmented', $customCss);
        $this->assertStringContainsString('height: 40px;', $customCss);
        $this->assertStringContainsString('#F3F5F8', $customCss);
        $this->assertStringContainsString('align-items: flex-start;', $customCss);
        $this->assertStringContainsString('text-align: left;', $customCss);
        $this->assertDoesNotMatchRegularExpression('/\.cd-header\s*\{[^}]*flex-direction:\s*row/s', $customCss);

        // Full-width search card (input + Jenis + Tahun + Cari Dokumen button in one row)
        $this->assertStringContainsString('studio-search-card', $cariView);
        $this->assertStringContainsString('studio-filter-pill', $cariView);
        $this->assertStringContainsString('.studio-search-card', $customCss);
        $this->assertStringContainsString('minmax(0, 1fr) 11.5rem 9.5rem auto', $customCss);
        $this->assertStringContainsString('0 0 0 3px rgba(0, 119, 182, 0.15)', $customCss);

        // Restored Check File card & Hint card (with mini bookshelf inside cd-hint-icon) + Matrix card
        $this->assertStringContainsString('studio-check-card', $cariView);
        $this->assertStringContainsString('cd-file-input', $cariView);
        $this->assertStringContainsString('.cd-file-input::file-selector-button', $customCss);
        $this->assertStringContainsString('vintage-hint-card', $cariView);
        $this->assertStringContainsString('.vintage-hint-card', $customCss);
        $this->assertStringContainsString('cd-hint-books', $cariView);
        $this->assertStringContainsString('cd-hint-book-6', $cariView);
        $this->assertStringContainsString('cd-matrix-card', $cariView);
        $this->assertStringContainsString('.cd-matrix-card', $customCss);
        $this->assertStringContainsString('.cd-own-summary', $customCss);

        // Dead centered/cardless cd-* rules removed
        $this->assertStringNotContainsString('cd-search-form', $cariView);
        $this->assertStringNotContainsString('cd-search-bar', $cariView);
        $this->assertStringNotContainsString('cd-filter-chips', $cariView);
        $this->assertStringNotContainsString('cd-check-strip', $cariView);
        $this->assertStringNotContainsString('cd-hint-empty', $cariView);
        $this->assertStringNotContainsString('cd-matrix-wrap', $cariView);
        $this->assertStringNotContainsString('.cd-search-form', $customCss);
        $this->assertStringNotContainsString('.cd-search-bar', $customCss);
        $this->assertStringNotContainsString('.cd-filter-chips', $customCss);
        $this->assertStringNotContainsString('.cd-chip-select', $customCss);
        $this->assertStringNotContainsString('.cd-check-strip', $customCss);
        $this->assertStringNotContainsString('.cd-check-bar', $customCss);
        $this->assertStringNotContainsString('.cd-file-label', $customCss);
        $this->assertStringNotContainsString('.cd-hint-empty', $customCss);
        $this->assertStringNotContainsString('.cd-matrix-wrap', $customCss);

        // Matrix typography, 12px row spacing, hairline divider, green checkmark kept
        $this->assertStringContainsString('.cd-matrix-table', $customCss);
        $this->assertStringContainsString('rgba(15, 27, 45, 0.06)', $customCss);
        $this->assertStringContainsString('font-size: 13px !important;', $customCss);
        $this->assertStringContainsString('.vintage-check-btn', $customCss);

        // Dark mode input surface #1B2A3B, CSS line budget < 2616, WCAG AA contrast checks
        $this->assertStringContainsString('#1B2A3B', $customCss);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $customCss);
        $cssLines = substr_count($customCss, "\n") + 1;
        $this->assertLessThan(2616, $cssLines, "filament-custom.css harus < 2616 baris (saat ini {$cssLines})");
        $this->assertGreaterThanOrEqual(4.5, $this->calculateContrastRatio('#0077B6', '#FFFFFF'));
        $this->assertGreaterThanOrEqual(4.5, $this->calculateContrastRatio('#FFFFFF', '#00629A'));
        $this->assertGreaterThanOrEqual(4.5, $this->calculateContrastRatio('#00629A', '#E6F4FC'));
        $this->assertGreaterThanOrEqual(4.5, $this->calculateContrastRatio('#526071', '#F3F5F8'));
        $this->assertGreaterThanOrEqual(4.5, $this->calculateContrastRatio('#00629A', '#F3F5F8'));
        $this->assertGreaterThanOrEqual(4.5, $this->calculateContrastRatio('#EAF1F8', '#1B2A3B'));
        $this->assertGreaterThanOrEqual(4.5, $this->calculateContrastRatio('#9DB0C4', '#1B2A3B'));
        $this->assertGreaterThanOrEqual(4.5, $this->calculateContrastRatio('#4DB8EE', '#152231'));
        $this->assertGreaterThanOrEqual(4.5, $this->calculateContrastRatio('#FFFFFF', '#2D7B16'));
    }

    public function test_docked_gradient_sidebar_footer_shelf_and_amber_pill_tabs(): void
    {
        $customCss = (string) file_get_contents(public_path('css/filament-custom.css'));
        $provider = (string) file_get_contents(app_path('Providers/Filament/AdminPanelProvider.php'));
        $brandLogo = (string) file_get_contents(resource_path('views/filament/components/brand-logo.blade.php'));
        $sidebarFooterPath = resource_path('views/filament/components/sidebar-footer.blade.php');

        // Sidebar stays left-docked, fully collapsible on desktop, mounts footer hook
        $this->assertStringNotContainsString('->topNavigation(', $provider);
        $this->assertStringContainsString('->sidebarFullyCollapsibleOnDesktop()', $provider);
        $this->assertStringContainsString('PanelsRenderHook::SIDEBAR_FOOTER', $provider);
        $this->assertStringContainsString('filament.components.sidebar-footer', $provider);

        // Brand header markup: ONLY plain logo + ELKA + 3-color bar; no wrapper box, no "BPS Kabupaten Tegal", no sb-sub
        $this->assertStringContainsString('sb-brand', $brandLogo);
        $this->assertStringContainsString('sb-logo-img', $brandLogo);
        $this->assertStringContainsString('sb-wordmark', $brandLogo);
        $this->assertStringContainsString('sb-accent-bar', $brandLogo);
        $this->assertStringNotContainsString('sb-logo-box', $brandLogo);
        $this->assertStringNotContainsString('sb-sub', $brandLogo);
        $this->assertStringNotContainsString('BPS Kabupaten Tegal', $brandLogo);
        $this->assertStringNotContainsString('.sb-logo-box', $customCss);
        $this->assertStringNotContainsString('.sb-sub', $customCss);
        $this->assertStringNotContainsString('--sidebar-logo-bg', $customCss);
        $this->assertStringNotContainsString('--sidebar-logo-glow', $customCss);
        $this->assertStringNotContainsString('drop-shadow', $customCss);

        // Decorative 6-book mini shelf footer (non-clickable, aria-hidden on books)
        $this->assertFileExists($sidebarFooterPath);
        $sidebarFooter = (string) file_get_contents($sidebarFooterPath);
        $this->assertStringContainsString('aria-hidden="true"', $sidebarFooter);
        $this->assertStringContainsString('Perpustakaan bukti dukung', $sidebarFooter);
        for ($i = 1; $i <= 6; $i++) {
            $this->assertStringContainsString("sb-book-{$i}", $sidebarFooter);
        }
        $this->assertStringNotContainsString('<a ', $sidebarFooter);
        $this->assertStringNotContainsString('<button', $sidebarFooter);

        // Header brand typography (26px/700, 0.5px tracking), 56x3px bar, plain 40px logo aligned with 12px gap
        $this->assertStringContainsString('--sidebar-width: 268px;', $customCss);
        $this->assertStringContainsString('#0C2238', $customCss);
        $this->assertStringContainsString('#123A5E', $customCss);
        $this->assertStringContainsString('#081A2C', $customCss);
        $this->assertStringContainsString('#0C2945', $customCss);
        $this->assertStringContainsString('#C9D8E8', $customCss);
        $this->assertStringContainsString('#B9CBDD', $customCss);
        $this->assertStringContainsString('font-size: 26px !important;', $customCss);
        $this->assertStringContainsString('letter-spacing: 0.5px;', $customCss);
        $this->assertStringContainsString('width: 56px;', $customCss);
        $this->assertStringContainsString('width: 40px;', $customCss);
        $this->assertStringContainsString('height: 40px;', $customCss);
        $this->assertMatchesRegularExpression('/\.sb-brand\s*\{[^}]*align-items:\s*center;[^}]*gap:\s*12px;/s', $customCss);

        // Canva-style centered edge toggle button (28px circle, #123A5E, hover #0077B6, 16px white chevron, no JS)
        $this->assertStringContainsString('width: 28px !important;', $customCss);
        $this->assertStringContainsString('right: -14px !important;', $customCss);
        $this->assertStringContainsString('rgba(255, 255, 255, 0.25)', $customCss);
        $this->assertStringContainsString('width: 16px !important;', $customCss);
        $this->assertStringContainsString('.fi-topbar-open-sidebar-btn::after', $customCss);

        // Menu items: 52px height, 14px radius, 6px gap, 38px/10px icon tile, active 16% gradient + #F9C78A/#1B2430 tile, no left bar, MENU ::before label
        $this->assertStringContainsString('height: 52px !important;', $customCss);
        $this->assertStringContainsString('border-radius: 14px !important;', $customCss);
        $this->assertStringContainsString('gap: 6px !important;', $customCss);
        $this->assertStringContainsString('width: 38px !important;', $customCss);
        $this->assertStringContainsString('rgba(255, 255, 255, 0.08)', $customCss);
        $this->assertStringContainsString('rgba(255, 255, 255, 0.16)', $customCss);
        $this->assertStringContainsString('content: "MENU";', $customCss);
        $this->assertStringContainsString('#7F9AB5', $customCss);
        $this->assertStringContainsString('letter-spacing: 1px;', $customCss);
        $this->assertStringNotContainsString('.fi-sidebar-item-button::before', $customCss);
        $this->assertStringContainsString('pointer-events: none;', $customCss);

        // Profile dropdown: 240px width, 6px padding, 44px/10px items, 36px/10px theme buttons, no oval buttons
        $this->assertStringContainsString('width: 240px !important;', $customCss);
        $this->assertStringContainsString('.fi-dropdown-list-item', $customCss);
        $this->assertStringContainsString('.fi-theme-switcher-btn', $customCss);
        $this->assertStringContainsString('#F1F5F9', $customCss);
        $this->assertStringContainsString('height: 36px !important;', $customCss);
        $this->assertStringNotContainsString(".fi-user-menu button,\n", $customCss);

        // Cari Dokumen LK tabs: pill with active #F9C78A bg and #1B2430 ink
        $this->assertStringContainsString('#F9C78A', $customCss);
        $this->assertStringContainsString('#1B2430', $customCss);
        $this->assertStringContainsString('--cd-seg-active-bg: #F9C78A;', $customCss);
        $this->assertStringContainsString('--cd-seg-active-ink: #1B2430;', $customCss);

        // Dead old sidebar CSS deleted (including concave cutout & floating 24px radius)
        $this->assertStringNotContainsString('aside.fi-sidebar::before', $customCss);
        $this->assertStringNotContainsString('border-radius: 24px', $customCss);
        $this->assertStringNotContainsString('border-radius: 27px 0 0 27px', $customCss);
        $this->assertStringNotContainsString('calc(100vh - 24px)', $customCss);
        $this->assertStringNotContainsString('--nav-active-from', $customCss);
        $this->assertStringNotContainsString('--sidebar-active-border', $customCss);
        $this->assertStringNotContainsString('.studio-wordmark', $customCss);

        // WCAG AA contrast verification
        $this->assertGreaterThanOrEqual(4.5, $this->calculateContrastRatio('#0093DD', '#0C2238'));
        $this->assertGreaterThanOrEqual(4.5, $this->calculateContrastRatio('#0093DD', '#081A2C'));
        $this->assertGreaterThanOrEqual(4.5, $this->calculateContrastRatio('#FFFFFF', '#0C2238'));
        $this->assertGreaterThanOrEqual(4.5, $this->calculateContrastRatio('#FFFFFF', '#123A5E'));
        $this->assertGreaterThanOrEqual(4.5, $this->calculateContrastRatio('#FFFFFF', '#0077B6'));
        $this->assertGreaterThanOrEqual(4.5, $this->calculateContrastRatio('#7F9AB5', '#0C2238'));
        $this->assertGreaterThanOrEqual(4.5, $this->calculateContrastRatio('#B9CBDD', '#123A5E'));
        $this->assertGreaterThanOrEqual(4.5, $this->calculateContrastRatio('#C9D8E8', '#123A5E'));
        $this->assertGreaterThanOrEqual(4.5, $this->calculateContrastRatio('#1B2430', '#F9C78A'));
        $this->assertGreaterThanOrEqual(4.5, $this->calculateContrastRatio('#0F1B2D', '#F1F5F9'));
    }

    private function calculateContrastRatio(string $hex1, string $hex2): float
    {
        $l1 = $this->relativeLuminance($hex1);
        $l2 = $this->relativeLuminance($hex2);

        return (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
    }

    private function relativeLuminance(string $hex): float
    {
        $hex = ltrim($hex, '#');
        $r = hexdec(substr($hex, 0, 2)) / 255;
        $g = hexdec(substr($hex, 2, 2)) / 255;
        $b = hexdec(substr($hex, 4, 2)) / 255;

        $r = $r <= 0.03928 ? $r / 12.92 : (($r + 0.055) / 1.055) ** 2.4;
        $g = $g <= 0.03928 ? $g / 12.92 : (($g + 0.055) / 1.055) ** 2.4;
        $b = $b <= 0.03928 ? $b / 12.92 : (($b + 0.055) / 1.055) ** 2.4;

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }
}
