<?php

namespace Database\Seeders;

use App\Models\CmsMenu;
use App\Models\CmsMenuItem;
use App\Models\Institution;
use Illuminate\Database\Seeder;

class WebsiteSeeder extends Seeder
{
    /**
     * Default public menus pointing only at routes that exist.
     * Content editors replace/extend these via /admin/menus.
     */
    public function run(): void
    {
        $institutionId = Institution::value('id');

        $header = CmsMenu::updateOrCreate(
            ['institution_id' => $institutionId, 'location' => 'header'],
            ['name' => 'Header Navigation', 'is_active' => true, 'sort_order' => 0],
        );

        $headerItems = [
            ['label_en' => 'Home', 'label_bn' => 'হোম', 'route_name' => 'public.home', 'sort_order' => 0],
            ['label_en' => 'About Us', 'label_bn' => 'আমাদের সম্পর্কে', 'route_name' => 'public.about', 'sort_order' => 1],
            ['label_en' => 'Programs', 'label_bn' => 'প্রোগ্রাম', 'route_name' => 'public.programs.index', 'sort_order' => 2],
            ['label_en' => 'Campuses', 'label_bn' => 'ক্যাম্পাস', 'route_name' => 'public.campuses.index', 'sort_order' => 3],
            ['label_en' => 'Notices', 'label_bn' => 'নোটিশ', 'route_name' => 'public.announcements.index', 'sort_order' => 4],
            ['label_en' => 'Contact', 'label_bn' => 'যোগাযোগ', 'route_name' => 'public.contact', 'sort_order' => 5],
        ];

        foreach ($headerItems as $i => $item) {
            CmsMenuItem::updateOrCreate(
                ['menu_id' => $header->id, 'label_en' => $item['label_en'], 'parent_id' => null],
                $item + [
                    'link_type' => 'route',
                    'is_visible' => true,
                    'target' => '_self',
                ],
            );
        }

        $footer = CmsMenu::updateOrCreate(
            ['institution_id' => $institutionId, 'location' => 'footer'],
            ['name' => 'Footer Links', 'is_active' => true, 'sort_order' => 1],
        );

        $footerItems = [
            ['label_en' => 'About Us', 'label_bn' => 'আমাদের সম্পর্কে', 'route_name' => 'public.about'],
            ['label_en' => 'Programs', 'label_bn' => 'প্রোগ্রাম', 'route_name' => 'public.programs.index'],
            ['label_en' => 'Campuses', 'label_bn' => 'ক্যাম্পাস', 'route_name' => 'public.campuses.index'],
            ['label_en' => 'Notices', 'label_bn' => 'নোটিশ', 'route_name' => 'public.announcements.index'],
            ['label_en' => 'Contact', 'label_bn' => 'যোগাযোগ', 'route_name' => 'public.contact'],
        ];

        foreach ($footerItems as $i => $item) {
            CmsMenuItem::updateOrCreate(
                ['menu_id' => $footer->id, 'label_en' => $item['label_en'], 'parent_id' => null],
                $item + [
                    'link_type' => 'route',
                    'is_visible' => true,
                    'target' => '_self',
                    'sort_order' => $i,
                ],
            );
        }
    }
}
