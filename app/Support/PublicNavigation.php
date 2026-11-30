<?php

namespace App\Support;

/**
 * Public site navigation. Phase 2: static, route-validated fallback.
 * Phase 3 (CMS): menu items will be loaded from cms_menus/cms_menu_items;
 * this class is the single swap point.
 *
 * Only links to routes that exist are included — admissions, student-life,
 * research, resources entries are added when their phases ship.
 */
class PublicNavigation
{
    /**
     * Primary header menu. Each item: label key (site.php), route name,
     * active route patterns, optional children.
     */
    public static function primary(): array
    {
        return [
            ['key' => 'nav.home', 'route' => 'public.home', 'match' => 'public.home'],
            ['key' => 'nav.about', 'route' => 'public.about', 'match' => 'public.about'],
            [
                'key' => 'nav.academics',
                'route' => 'public.programs.index',
                'match' => ['public.programs.*', 'public.campuses.*'],
                'children' => [
                    ['key' => 'nav.programs', 'route' => 'public.programs.index'],
                    ['key' => 'nav.campuses', 'route' => 'public.campuses.index'],
                ],
            ],
            ['key' => 'nav.news', 'route' => 'public.announcements.index', 'match' => 'public.announcements.*'],
            ['key' => 'nav.contact', 'route' => 'public.contact', 'match' => 'public.contact*'],
            ['key' => 'nav.admissions', 'route' => 'public.admissions.inquire', 'match' => 'public.admissions.*'],
        ];
    }

    /** Utility bar actions — only routes that actually exist. */
    public static function utility(): array
    {
        return [
            ['key' => 'utility.request_info', 'route' => 'public.admissions.inquire'],
            ['key' => 'utility.portals', 'route' => 'public.access'],
            ['key' => 'utility.staff_login', 'route' => 'login'],
        ];
    }

    /** Footer quick links. */
    public static function footerLinks(): array
    {
        return [
            ['key' => 'nav.about', 'route' => 'public.about'],
            ['key' => 'nav.programs', 'route' => 'public.programs.index'],
            ['key' => 'nav.campuses', 'route' => 'public.campuses.index'],
            ['key' => 'nav.news', 'route' => 'public.announcements.index'],
            ['key' => 'nav.contact', 'route' => 'public.contact'],
            ['key' => 'nav.admissions', 'route' => 'public.admissions.inquire'],
            ['key' => 'nav.visit', 'route' => 'public.admissions.visit'],
            ['key' => 'nav.faqs', 'route' => 'public.faqs'],
            ['key' => 'nav.gallery', 'route' => 'public.gallery.index'],
            ['key' => 'nav.events', 'route' => 'public.events.index'],
            ['key' => 'nav.resources', 'route' => 'public.resources'],
            ['key' => 'access.title', 'route' => 'public.access'],
        ];
    }
}
