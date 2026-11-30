# 02 — Public Information Architecture

CMS-configurable menus (header/footer/utility/mobile) backed by `cms_menu_items`.
All routes named `public.*`, server-rendered Blade.

## Primary navigation

```
Home (/)
About Us (/about ...)          — history, leadership, governance, vision/mission
Academics (/academics ...)     — levels, faculties, departments, programs, curriculum, calendar
Admissions (/admissions ...)   — sessions, requirements, process, scholarships, apply, track
Campuses (/campuses, /campuses/{slug})
Student Life (/student-life ...) — clubs, sports, culture, achievements, services
Research & Innovation (/research ...) — only when enabled content exists
News & Events (/news, /notices, /events ...)
Resources (/resources ...)     — prospectus, forms, policies, handbooks, FAQs
Contact (/contact, /request-information, /campus-visit, /search)
```

Utility nav: language switch (EN/BN), Apply Online, Request Info, Prospectus
download, Student/Parent/Staff login (only routes that exist), search.

## Route map (target)

| Path | Name | Source |
| --- | --- | --- |
| `/` | public.home | CMS homepage sections + live academic data |
| `/about`, `/about/{page}` | public.about.* | cms_pages (type=about) |
| `/academics` | public.academics.index | education_levels + counts |
| `/academics/levels/{slug}` | public.academics.level | education_levels + programs/classes |
| `/academics/faculties`, `/academics/faculties/{slug}` | public.academics.faculties.* | faculties/department/programs |
| `/academics/departments/{slug}` | public.academics.departments.show | departments + programs |
| `/programs`, `/programs/{slug}` | public.programs.* | programs (extend: slug, filters) |
| `/curriculum` | public.curriculum.index | curricula + versions |
| `/admissions`, `/admissions/{session-slug}` | public.admissions.* | admission_sessions (new) |
| `/admissions/requirements|process|scholarships|faq` | public.admissions.* | cms_pages (type=admission) |
| `/apply`, `/apply/{session}` | public.apply.* | inquiry/application entry |
| `/application/track` | public.application.track | secure token lookup |
| `/campuses`, `/campuses/{slug}` | public.campuses.* | campuses + facilities + gallery |
| `/campus-visit` | public.campus-visit.* | visit request form |
| `/student-life/...` | public.student-life.* | cms_pages + clubs/events |
| `/research/...` | public.research.* | gated by enabled flag |
| `/news`, `/news/{slug}` | public.news.* | cms news articles |
| `/notices`, `/notices/{slug}` | public.notices.* | announcements (migrated/extended) |
| `/events`, `/events/{slug}` | public.events.* | cms events + academic_calendar_events |
| `/resources`, `/resources/{slug}` | public.resources.* | cms documents/media |
| `/gallery`, `/gallery/{slug}` | public.gallery.* | cms galleries |
| `/student-services`, `/parent-services` | public.services.* | service directory (portal-aware) |
| `/contact`, `/request-information` | public.contact.* | contact_messages + inquiry |
| `/search` | public.search | unified public search |
| `/privacy-policy`, `/terms-and-conditions` | public.legal.* | cms_pages (type=policy) |
| `/sitemap.xml`, `/robots.txt` | seo.* | dynamic sitemap controller |
| `/locale/{locale}` | locale.switch | session locale switcher |

Existing `/announcements*` routes → 301 redirect to `/notices*` (or keep as
deprecated alias during transition — decision at implementation).

## Information-architecture rules

- Only `status=published` + within publish window + correct locale content is
  publicly visible. Drafts never leak via search or sitemap.
- Campus-scoped content (`campus_id` set) is visible to all visitors but
  labeled; internal-only records are never public.
- Education-level-scoped menus/sections hide levels the institution has not
  enabled (driven by `education_levels` + published programs).
- Every indexable page emits canonical, OG, JSON-LD where valid.
