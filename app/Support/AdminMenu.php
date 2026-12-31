<?php

namespace App\Support;

use App\Services\Admin\AdminCounts;
use Illuminate\Support\Facades\Route;

/**
 * Every page of the admin panel, in one place. The side menu, the settings
 * menu and the search in the top bar are all made from these lists, so a page
 * added here appears in all of them.
 *
 * An item: label, icon (bootstrap-icons name), route, can (any one of these
 * permissions shows it), active (route names that mark it as open), add (route
 * of its "new" page), badge (a key of AdminCounts), words (more words the
 * search finds it by) and children.
 */
class AdminMenu
{
    /** @return array<string, array> heading => items */
    public static function main(): array
    {
        $lists = ['industry_types.view', 'professions.view'];

        return self::ready([
            '' => [
                self::item(__('dashboard'), 'grid-1x2', 'admin.dashboard', words: 'home overview figures'),
            ],
            __('People') => [
                self::item(__('Candidates'), 'people', can: ['candidate.view'], children: [
                    self::item(__('All candidates'), 'people', 'candidate.index', ['candidate.view'], ['candidate.index', 'candidate.show', 'candidate.edit', 'candidate.create'], 'candidate.create', add_can: 'candidate.create', words: 'job seekers cv cnic export'),
                    self::item(__('By district'), 'geo-alt', 'candidates.regions', ['candidate.view'], ['candidates.region*'], words: 'region location city'),
                ]),
                self::item(__('Companies'), 'building', 'company.index', ['company.view'], ['company.*', 'admin.company.*'], 'company.create', 'company_documents', 'company.create', 'employers documents verify'),
                self::item(__('Skilled labour'), 'tools', can: ['candidate.view'], children: [
                    self::item(__('Workers'), 'tools', 'admin-skilled-labour.index', ['candidate.view'], ['admin-skilled-labour.*', 'skilled-labour.details'], badge: 'workers', words: 'skilled labour labors electrician plumber'),
                    self::item(__('Riders'), 'bicycle', 'skilled-labour.riders', ['candidate.view'], ['skilled-labour.riders']),
                ]),
            ],
            __('jobs') => [
                self::item(__('jobs'), 'briefcase', can: ['job.view'], children: [
                    self::item(__('All jobs'), 'briefcase', 'job.index', ['job.view'], ['job.index', 'job.show', 'job.edit', 'job.create'], 'job.create', 'pending_jobs', 'job.create', 'vacancies posts bulk import'),
                    self::item(__('Edited jobs'), 'pencil-square', 'admin.job.edited.index', ['job.view'], ['admin.job.edited.*'], badge: 'edited_jobs', words: 'approve changes pending'),
                    self::item(__('Duplicate Jobs'), 'files', 'duplicate-job.index', ['job.view'], ['duplicate-job.*'], badge: 'duplicate_jobs', words: 'same job removed deleted'),
                ]),
                self::item(__('Applications'), 'send-check', 'applied.jobs', ['job.view'], ['applied.job*'], words: 'applied jobs'),
                self::item(__('Job categories'), 'collection', 'jobCategory.index', ['job_category.view'], ['jobCategory.*']),
                self::item(__('Job roles'), 'person-badge', 'jobRole.index', ['job_role.view'], ['jobRole.*']),
                self::item(__('Job posting'), 'clipboard-data', can: $lists, children: [
                    self::item(__('Job Posting Report'), 'clipboard-data', 'job-posting-report.index', $lists, ['job-posting-report.*'], words: 'who posted team'),
                    self::item(__('Team Members'), 'person-lines-fill', 'team-member.index', $lists, ['team-member.*']),
                    self::item(__('Job Sources'), 'diagram-3', 'job-source.index', $lists, ['job-source.*']),
                ]),
            ],
            __('Learning and counseling') => [
                self::item(__('Courses'), 'mortarboard', 'admin.courses.index', ['candidate.view'], ['admin.courses.*'], words: 'learn earn'),
                self::certificates(),
                self::item(__('Counselors'), 'person-heart', 'admin.counselors.index', ['candidate.view'], ['admin.counselors.*'], 'admin.counselors.create', 'counselors', words: 'expert invite'),
                self::item(__('Counseling sessions'), 'calendar-week', 'admin.counseling-sessions.index', ['candidate.view'], ['admin.counseling-sessions.*'], words: 'expert connect'),
                self::item(__('Counseling bookings'), 'calendar-check', 'admin.counseling-bookings.index', ['candidate.view'], ['admin.counseling-bookings.*'], badge: 'disputed_bookings', words: 'absent appointments'),
                self::item(__('Counseling reviews'), 'star', 'admin.counseling-reviews.index', ['candidate.view'], ['admin.counseling-reviews.*'], words: 'rating feedback'),
            ],
            __('Messages') => [
                self::item(__('Contact messages'), 'envelope', 'admin.contact-messages.index', ['contact.view'], ['admin.contact-messages.*'], badge: 'messages', words: 'inbox contact us'),
                self::item(__('Push Notifications'), 'bell', 'push-notification.index', ['setting.update'], ['push-notification.*'], words: 'app alert'),
                self::item(__('newsletter'), 'envelope-paper', can: ['newsletter.view', 'newsletter.sendmail'], children: [
                    self::item(__('email_list'), 'envelope-paper', 'module.newsletter.index', ['newsletter.view'], ['module.newsletter.index'], words: 'subscribers'),
                    self::item(__('send_mail'), 'send', 'module.newsletter.send_mail', ['newsletter.sendmail'], ['module.newsletter.send_mail']),
                ]),
            ],
            __('Website content') => [
                self::item(__('blog'), 'journal-text', can: ['post.view'], children: [
                    self::item(__('Posts'), 'journal-text', 'module.blog.index', ['post.view'], ['module.blog.*'], 'module.blog.create', words: 'news articles'),
                    self::item(__('Blog categories'), 'bookmarks', 'module.category.index', ['post.view'], ['module.category.*'], 'module.category.create'),
                ]),
                self::item(__('faq'), 'question-circle', can: ['faq.view'], children: [
                    self::item(__('Questions'), 'question-circle', 'module.faq.index', ['faq.view'], ['module.faq.index', 'module.faq.create', 'module.faq.edit'], 'module.faq.create', add_can: 'faq.create', words: 'help'),
                    self::item(__('FAQ categories'), 'bookmarks', 'module.faq.category.index', ['faq.view'], ['module.faq.category.*'], 'module.faq.category.create', add_can: 'faq.create'),
                ]),
                self::item(__('Testimonials'), 'chat-quote', 'module.testimonial.index', ['testimonial.view'], ['module.testimonial.*'], 'module.testimonial.create', add_can: 'testimonial.create', words: 'what officials say'),
            ],
            __('Plans and orders') => [
                self::item(__('orders'), 'receipt', 'order.index', ['order.view'], ['order.*'], 'order.create', 'unpaid_orders', words: 'payments invoices'),
                self::item(__('Price plans'), 'credit-card', 'module.plan.index', ['plan.view'], ['module.plan.*'], 'module.plan.create', add_can: 'plan.create', words: 'free plan package'),
            ],
            __('Lists used in forms') => [
                self::item(__('attributes'), 'sliders', can: $lists, children: [
                    self::item(__('industry_type'), 'buildings', 'industryType.index', ['industry_types.view'], ['industryType.*']),
                    self::item(__('organization_type'), 'bank', 'organizationType.index', $lists, ['organizationType.*']),
                    self::item(__('professions'), 'person-vcard', 'profession.index', ['professions.view'], ['profession.*']),
                    self::item(__('skills'), 'gear', 'skill.index', ['skills.view'], ['skill.*']),
                    self::item(__('education'), 'book', 'education.index', $lists, ['education.*']),
                    self::item(__('experience'), 'hourglass-split', 'experience.index', $lists, ['experience.*']),
                    self::item(__('job_type'), 'list-check', 'jobType.index', $lists, ['jobType.*']),
                    self::item(__('salary_type'), 'cash-coin', 'salaryType.index', $lists, ['salaryType.*']),
                    self::item(__('team_size'), 'people', 'teamSize.index', $lists, ['teamSize.*']),
                    self::item(__('benefits'), 'gift', 'benefit.index', ['benefits.view'], ['benefit.*']),
                    self::item(__('tags'), 'tags', 'tags.index', ['tags.view'], ['tags.*']),
                    self::item(__('Languages people speak'), 'translate', 'admin.candidate.language.index', ['candidate-language.view'], ['admin.candidate.language.*']),
                    self::item(__('Counseling Categories'), 'card-list', 'counseling-category.index', $lists, ['counseling-category.*']),
                ]),
                self::item(__('Countries'), 'flag', 'module.country.index', ['post.view', 'country.view'], ['module.country.*'], 'module.country.create', add_can: 'country.create'),
            ],
            __('Administration') => [
                self::item(__('Admin users'), 'person-gear', 'user.index', ['admin.view'], ['user.*'], 'user.create', add_can: 'admin.create', words: 'staff team login'),
                self::item(__('Roles and permissions'), 'shield-lock', 'role.index', ['role.view'], ['role.*'], 'role.create', add_can: 'role.create', words: 'rights access'),
                self::item(__('settings'), 'gear', 'settings.general', ['setting.view'], ['settings.*'], words: 'configuration'),
            ],
        ]);
    }

    /** The menu of the settings pages. */
    public static function settings(): array
    {
        return self::ready([
            '' => [
                self::item(__('Back to dashboard'), 'arrow-left', 'admin.dashboard'),
            ],
            __('Website') => [
                self::item(__('general'), 'gear', 'settings.general', words: 'name logo favicon time zone recaptcha analytics map pwa'),
                self::item(__('Website Figures'), 'bar-chart', 'settings.figures', words: 'numbers totals registered candidates companies active jobs'),
                self::item(__('Design and colours'), 'palette', 'settings.theme', words: 'theme classic modern layout'),
                self::item(__('menu_settings'), 'list', 'menu-settings.index', ['menu-setting.index'], ['menu-settings.*'], words: 'navigation links'),
                self::item(__('pages'), 'file-earmark-text', 'settings.pages.index', active: ['settings.pages.*'], words: 'custom page'),
                self::item(__('cms'), 'layout-text-window', 'settings.websitesetting', words: 'home about contact privacy terms text social links'),
                self::item(__('seo').' '.__('settings'), 'search', 'settings.seo.index', active: ['settings.seo.*'], words: 'google sitemap'),
                self::item(__('Place listing'), 'badge-ad', 'settings.ad_setting', words: 'ads advertisement banner'),
                self::item(__('cookies_alert'), 'cookie', 'settings.cookies'),
                self::item(__('custom_css_and_js'), 'code-slash', 'settings.custom'),
            ],
            __('Accounts and email') => [
                self::item(__('social_login'), 'person-check', 'settings.social.login', words: 'google facebook sign in'),
                self::item(__('smtp'), 'envelope-at', 'settings.email', words: 'mail server email settings'),
                self::item(__('email_templates'), 'envelope-paper', 'settings.email-templates.list'),
            ],
            __('Language and location') => [
                self::item(__('language'), 'globe', 'languages.index', ['setting.view', 'setting.update'], ['languages.*'], words: 'translate'),
                self::item(__('country'), 'flag', 'location.country.country', ['country.view'], ['location.country.*']),
                self::item(__('state'), 'map', 'location.state.state', ['country.view'], ['location.state.*'], words: 'province division'),
                self::item(__('city'), 'geo-alt', 'location.city.city', ['country.view'], ['location.city.*'], words: 'district'),
            ],
            __('Payments') => [
                self::item(__('currency'), 'currency-exchange', 'module.currency.index', active: ['module.currency.*']),
                self::item(__('auto_payment'), 'credit-card', 'settings.payment', ['country.view'], words: 'gateway paypal stripe'),
                self::item(__('manual_payment'), 'wallet2', 'settings.payment.manual', ['map.view'], ['settings.payment.manual*'], words: 'bank transfer'),
                self::item(__('affiliate'), 'link-45deg', 'settings.affiliate.index', words: 'indeed careerjet'),
            ],
            __('System') => [
                self::item(__('preferences'), 'toggles', 'settings.system', words: 'maintenance mode coming soon deadline indexing'),
                self::item(__('Log Viewer'), 'bug', 'log-viewer::dashboard', words: 'errors'),
                self::item(__('systemInfo'), 'info-circle', 'settings.systemInfo', words: 'php version server'),
                self::item(__('upgrade_guide'), 'cloud-arrow-up', 'settings.upgrade'),
            ],
        ]);
    }

    /**
     * What the search in the top bar can open: every page above and the
     * "new" page of each, for the signed-in admin.
     *
     * @return array<int, array{title: string, section: string, url: string, icon: string, words: string}>
     */
    public static function pages(): array
    {
        $pages = [];
        $settings = __('settings');
        foreach ([[self::main(), ''], [self::settings(), $settings]] as [$groups, $place]) {
            foreach ($groups as $heading => $items) {
                foreach ($items as $item) {
                    foreach ($item['children'] ?: [$item] as $page) {
                        $section = $item['children'] ? $item['label'] : ($place ?: $heading);
                        $pages[$page['url']] ??= ['title' => $page['label'], 'section' => $section, 'url' => $page['url'], 'icon' => $page['icon'], 'words' => $page['words']];
                        if ($page['add_url']) {
                            $pages[$page['add_url']] ??= ['title' => $page['label'].': '.__('add new'), 'section' => $section, 'url' => $page['add_url'], 'icon' => 'plus-circle', 'words' => $page['words'].' create new add'];
                        }
                    }
                }
            }
        }

        return array_values($pages);
    }

    /** The "New" button of the top bar. */
    public static function quickAdd(): array
    {
        return array_values(array_filter([
            [__('Job'), 'briefcase', 'job.create', 'job.create'],
            [__('Candidate'), 'person-plus', 'candidate.create', 'candidate.create'],
            [__('Company'), 'building-add', 'company.create', 'company.create'],
            [__('Invite a counselor'), 'person-heart', 'admin.counselors.create', 'candidate.view'],
            [__('Certificate'), 'award', 'admin.certificates.create', 'candidate.view'],
            [__('Blog post'), 'journal-plus', 'module.blog.create', 'post.create'],
            [__('Push notification'), 'bell', 'push-notification.index', 'setting.update'],
        ], fn ($link) => Route::has($link[2]) && userCan($link[3])));
    }

    /**
     * The list of issued certificates, and on servers that have it the page of
     * course candidates the old menu opened.
     */
    private static function certificates(): array
    {
        $issued = self::item(__('Certificates'), 'award', 'admin.certificates.index', ['candidate.view'], ['admin.certificates.index', 'admin.certificates.show', 'admin.certificates.create'], 'admin.certificates.create', words: 'learn earn issue');
        if (! view()->exists('backend.certificates.randomusers')) {
            return $issued;
        }

        return self::item(__('Certificates'), 'award', can: ['candidate.view'], children: [
            ['label' => __('Issued certificates')] + $issued,
            self::item(__('Course candidates'), 'people', 'admin.certificates.randomUsers', ['candidate.view'], ['admin.certificates.randomUsers']),
        ]);
    }

    private static function item(string $label, string $icon, ?string $route = null, array $can = [], array $active = [], ?string $add = null, ?string $badge = null, ?string $add_can = null, string $words = '', array $children = []): array
    {
        return compact('label', 'icon', 'route', 'can', 'active', 'add', 'badge', 'add_can', 'words', 'children');
    }

    /** Only what the signed-in admin may open, with addresses, open marks and counts. */
    private static function ready(array $groups): array
    {
        $counts = AdminCounts::all();
        $check = function (array $item) use (&$check, $counts) {
            if ($item['can'] && ! collect($item['can'])->contains(fn ($permission) => userCan($permission))) {
                return null;
            }

            $item['children'] = array_values(array_filter(array_map($check, $item['children'])));
            if (! $item['route']) {
                return $item['children'] ? [
                    'is_active' => collect($item['children'])->contains('is_active', true),
                    'count' => collect($item['children'])->sum('count'),
                    'url' => null, 'add_url' => null,
                ] + $item : null;
            }

            if (! Route::has($item['route'])) {
                return null;
            }

            return [
                'url' => route($item['route']),
                'is_active' => Route::is(...($item['active'] ?: [$item['route']])),
                'count' => $counts[$item['badge']] ?? 0,
                'add_url' => $item['add'] && Route::has($item['add']) && (! $item['add_can'] || userCan($item['add_can'])) ? route($item['add']) : null,
            ] + $item;
        };

        return array_filter(array_map(fn ($items) => array_values(array_filter(array_map($check, $items))), $groups));
    }
}
