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

        // Rename the flat "Notices" item to the broader "News & Events" label.
        CmsMenuItem::where('menu_id', $header->id)
            ->whereNull('parent_id')
            ->where('label_en', 'Notices')
            ->update(['label_en' => 'News & Events', 'label_bn' => 'সংবাদ ও অনুষ্ঠান']);

        $headerItems = [
            ['label_en' => 'Home', 'label_bn' => 'হোম', 'link_type' => 'route', 'route_name' => 'public.home', 'sort_order' => 0],
            ['label_en' => 'About Us', 'label_bn' => 'আমাদের সম্পর্কে', 'link_type' => 'route', 'route_name' => 'public.about', 'sort_order' => 1],
            ['label_en' => 'News & Events', 'label_bn' => 'সংবাদ ও অনুষ্ঠান', 'link_type' => 'route', 'route_name' => 'public.announcements.index', 'sort_order' => 3],
            ['label_en' => 'Contact', 'label_bn' => 'যোগাযোগ', 'link_type' => 'route', 'route_name' => 'public.contact', 'sort_order' => 4],
        ];

        foreach ($headerItems as $item) {
            CmsMenuItem::updateOrCreate(
                ['menu_id' => $header->id, 'label_en' => $item['label_en'], 'parent_id' => null],
                $item + [
                    'is_visible' => true,
                    'target' => '_self',
                ],
            );
        }

        // "Academics" parent grouping Programs / Campuses / Admissions.
        $academics = CmsMenuItem::updateOrCreate(
            ['menu_id' => $header->id, 'label_en' => 'Academics', 'parent_id' => null],
            [
                'label_bn' => 'একাডেমিক্স',
                'link_type' => 'url',
                'url' => '#',
                'is_visible' => true,
                'target' => '_self',
                'sort_order' => 2,
            ],
        );

        // Re-parent any legacy top-level Programs/Campuses items first so the
        // child upserts below match them instead of creating duplicates.
        CmsMenuItem::where('menu_id', $header->id)
            ->whereNull('parent_id')
            ->whereIn('label_en', ['Programs', 'Campuses'])
            ->update(['parent_id' => $academics->id]);

        $academicChildren = [
            ['label_en' => 'Programs', 'label_bn' => 'প্রোগ্রাম', 'route_name' => 'public.programs.index', 'sort_order' => 0],
            ['label_en' => 'Campuses', 'label_bn' => 'ক্যাম্পাস', 'route_name' => 'public.campuses.index', 'sort_order' => 1],
            ['label_en' => 'Admissions', 'label_bn' => 'ভর্তি', 'route_name' => 'public.admissions.inquire', 'sort_order' => 2],
        ];

        foreach ($academicChildren as $child) {
            CmsMenuItem::updateOrCreate(
                ['menu_id' => $header->id, 'label_en' => $child['label_en'], 'parent_id' => $academics->id],
                $child + [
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

        // Legal pages + footer links.
        $pages = [
            [
                'slug' => 'privacy-policy',
                'title_en' => 'Privacy Policy',
                'title_bn' => 'গোপনীয়তা নীতি',
                'body_en' => "<p>We respect your privacy. This policy explains what information we collect through this website and portal, how it is used, and the choices you have.</p><h3>Information we collect</h3><p>When you submit an inquiry, contact form or admission application we collect the details you provide — such as your name, phone number, email and the program you are interested in. Portal accounts collect academic, attendance and financial records needed to run the institution.</p><h3>How we use it</h3><p>Your information is used to respond to inquiries, process admissions, provide academic services and meet our legal obligations. We do not sell personal data to third parties.</p><h3>Your choices</h3><p>You may request access, correction or deletion of your personal data by contacting the institution office.</p>",
                'body_bn' => "<p>আমরা আপনার গোপনীয়তা সম্মান করি। এই নীতি এই ওয়েবসাইট ও পোর্টালের মাধ্যমে আমরা কী তথ্য সংগ্রহ করি, তা কীভাবে ব্যবহৃত হয় এবং আপনার কী পছন্দ আছে তা ব্যাখ্যা করে।</p><h3>আমরা যে তথ্য সংগ্রহ করি</h3><p>আপনি যখন জিজ্ঞাসা, যোগাযোগ ফর্ম বা ভর্তি আবেদন জমা দেন তখন আপনার দেওয়া বিবরণ — যেমন নাম, ফোন নম্বর, ইমেইল এবং আগ্রহী প্রোগ্রাম — সংগ্রহ করি। পোর্টাল অ্যাকাউন্টে একাডেমিক, উপস্থিতি ও আর্থিক রেকর্ড থাকে যা প্রতিষ্ঠান পরিচালনায় প্রয়োজন।</p><h3>আমরা কীভাবে ব্যবহার করি</h3><p>আপনার তথ্য জিজ্ঞাসার উত্তর, ভর্তি প্রক্রিয়া, একাডেমিক সেবা প্রদান ও আইনি বাধ্যবাধকতা পূরণে ব্যবহৃত হয়। আমরা ব্যক্তিগত তথ্য তৃতীয় পক্ষের কাছে বিক্রি করি না।</p><h3>আপনার পছন্দ</h3><p>প্রতিষ্ঠানের অফিসে যোগাযোগ করে আপনি আপনার ব্যক্তিগত তথ্যের অ্যাক্সেস, সংশোধন বা মুছে ফেলার অনুরোধ করতে পারেন।</p>",
            ],
            [
                'slug' => 'terms-of-use',
                'title_en' => 'Terms of Use',
                'title_bn' => 'ব্যবহারের শর্তাবলী',
                'body_en' => "<p>By using this website and portals you agree to these terms.</p><h3>Acceptable use</h3><p>You agree not to misuse the portal, attempt unauthorized access, or upload unlawful content. Portal accounts are personal and must not be shared.</p><h3>Content</h3><p>Academic calendars, fee structures and program details published here are provided for information; official decisions are communicated through institutional channels.</p><h3>Changes</h3><p>We may update these terms from time to time. Continued use of the site means you accept the revised terms.</p>",
                'body_bn' => "<p>এই ওয়েবসাইট ও পোর্টাল ব্যবহার করে আপনি এই শর্তাবলীতে সম্মত হচ্ছেন।</p><h3>গ্রহণযোগ্য ব্যবহার</h3><p>আপনি পোর্টাল অপব্যবহার, অননুমোদিত অ্যাক্সেসের চেষ্টা বা আইনবিরোধী কনটেন্ট আপলোড করা থেকে বিরত থাকতে সম্মত। পোর্টাল অ্যাকাউন্ট ব্যক্তিগত এবং শেয়ার করা যাবে না।</p><h3>কনটেন্ট</h3><p>এখানে প্রকাশিত একাডেমিক ক্যালেন্ডার, ফি কাঠামো ও প্রোগ্রামের বিবরণ তথ্যের জন্য দেওয়া হয়; সরকারি সিদ্ধান্ত প্রতিষ্ঠানের চ্যানেলের মাধ্যমে জানানো হয়।</p><h3>পরিবর্তন</h3><p>আমরা সময়ে সময়ে এই শর্তাবলী হালনাগাদ করতে পারি। সাইট ব্যবহার চালিয়ে গেলে আপনি সংশোধিত শর্ত মেনে নিয়েছেন বলে গণ্য হবে।</p>",
            ],
        ];

        foreach ($pages as $i => $page) {
            $created = \App\Models\CmsPage::updateOrCreate(
                ['institution_id' => $institutionId, 'slug' => $page['slug']],
                $page + [
                    'institution_id' => $institutionId,
                    'type' => 'page',
                    'status' => 'published',
                    'published_at' => now()->subDay(),
                    'sort_order' => 90 + $i,
                ],
            );

            CmsMenuItem::updateOrCreate(
                ['menu_id' => $footer->id, 'label_en' => $page['title_en'], 'parent_id' => null],
                [
                    'label_bn' => $page['title_bn'],
                    'link_type' => 'page',
                    'cms_page_id' => $created->id,
                    'is_visible' => true,
                    'target' => '_self',
                    'sort_order' => 20 + $i,
                ],
            );
        }
    }
}
