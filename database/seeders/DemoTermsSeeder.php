<?php

namespace Database\Seeders;

use App\Core\Content\Models\Taxonomy;
use App\Core\Content\Models\Term;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Realistic Persian categories (nested) and tags for local development:
 * `php artisan db:seed --class=DemoTermsSeeder`. Safe to run again (terms are matched by slug),
 * and refuses to run in production.
 */
class DemoTermsSeeder extends Seeder
{
    /** @var array<string, array{description: string, children?: array<string, string>}> */
    private const CATEGORIES = [
        'news' => [
            'name' => 'اخبار',
            'description' => 'تازه‌ترین خبرها و رویدادهای شرکت و صنعت.',
            'children' => [
                'company-news' => 'اخبار شرکت',
                'industry-news' => 'اخبار صنعت',
                'events' => 'رویدادها و نمایشگاه‌ها',
            ],
        ],
        'guides' => [
            'name' => 'راهنما',
            'description' => 'آموزش‌های گام‌به‌گام برای استفاده بهتر از خدمات.',
            'children' => [
                'getting-started' => 'شروع کار',
                'faq' => 'پرسش‌های متداول',
                'troubleshooting' => 'رفع اشکال',
            ],
        ],
        'technology' => [
            'name' => 'فناوری',
            'description' => 'مقاله‌هایی درباره وب، طراحی و برنامه‌نویسی.',
            'children' => [
                'web-design' => 'طراحی وب',
                'seo' => 'بهینه‌سازی موتور جستجو',
                'security' => 'امنیت',
            ],
        ],
        'case-studies' => [
            'name' => 'نمونه‌کارها',
            'description' => 'پروژه‌های انجام‌شده و تجربه همکاری با مشتریان.',
        ],
        'interviews' => [
            'name' => 'گفت‌وگو',
            'description' => 'مصاحبه با متخصصان و مدیران.',
        ],
    ];

    /** @var array<string, string> slug => name */
    private const TAGS = [
        'tehran' => 'تهران',
        'startup' => 'استارتاپ',
        'design' => 'طراحی',
        'persian-typography' => 'تایپوگرافی فارسی',
        'laravel' => 'لاراول',
        'react' => 'ری‌اکت',
        'performance' => 'سرعت سایت',
        'hosting' => 'هاستینگ',
        'content-marketing' => 'بازاریابی محتوا',
        'ux' => 'تجربه کاربری',
        'accessibility' => 'دسترس‌پذیری',
        'ecommerce' => 'فروشگاه اینترنتی',
        'branding' => 'برندینگ',
        'tutorial' => 'آموزش',
        'announcement' => 'اطلاعیه',
        'open-source' => 'متن‌باز',
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoTermsSeeder adds sample content and does not run in production.');
        }

        $this->call(ContentSeeder::class);

        $category = Taxonomy::query()->where('key', Taxonomy::CATEGORY)->firstOrFail();
        $tag = Taxonomy::query()->where('key', Taxonomy::TAG)->firstOrFail();

        $position = 0;
        foreach (self::CATEGORIES as $slug => $data) {
            $parent = $this->term($category, $slug, $data['name'], $data['description'], null, $position++);

            $childPosition = 0;
            foreach ($data['children'] ?? [] as $childSlug => $childName) {
                $this->term($category, $childSlug, $childName, null, $parent, $childPosition++);
            }
        }

        $position = 0;
        foreach (self::TAGS as $slug => $name) {
            $this->term($tag, $slug, $name, null, null, $position++);
        }
    }

    private function term(Taxonomy $taxonomy, string $slug, string $name, ?string $description, ?Term $parent, int $position): Term
    {
        return Term::query()->updateOrCreate(
            ['taxonomy_id' => $taxonomy->id, 'slug' => $slug],
            [
                'name' => $name,
                'description' => $description,
                'parent_id' => $parent?->id,
                'position' => $position,
            ],
        );
    }
}
