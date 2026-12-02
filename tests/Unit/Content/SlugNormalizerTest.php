<?php

declare(strict_types=1);

use App\Core\Content\Support\SlugNormalizer;
use App\Core\Content\Support\UniqueSlug;

function slug(string $text, int $max = SlugNormalizer::MAX_LENGTH): string
{
    return (new SlugNormalizer)->normalize($text, $max);
}

describe('real Persian titles', function (): void {
    it('turns "%s" into "%s"', function (string $title, string $expected): void {
        expect(slug($title))->toBe($expected);
    })->with([
        ['راهنمای انتخاب بیمه برای کسب‌وکارهای کوچک', 'راهنمای-انتخاب-بیمه-برای-کسب-وکارهای-کوچک'],
        ['بیمه مسئولیت مدنی چیست؟', 'بیمه-مسئولیت-مدنی-چیست'],
        ['ده نکته برای عکاسی محصول با موبایل', 'ده-نکته-برای-عکاسی-محصول-با-موبایل'],
        ['گزارش رویداد نمایشگاه تهران (۱۴۰۴)', 'گزارش-رویداد-نمایشگاه-تهران-1404'],
        ['پرسش‌های پرتکرار درباره خدمات پس از فروش', 'پرسش-های-پرتکرار-درباره-خدمات-پس-از-فروش'],
        ['آموزش Laravel ۱۳ و PHP برای مبتدی‌ها', 'آموزش-laravel-13-و-php-برای-مبتدی-ها'],
        ['درباره ما', 'درباره-ما'],
    ]);
});

describe('Arabic letter forms', function (): void {
    it('use Persian yeh and kaf', function (): void {
        expect(slug('كتاب علي'))->toBe('کتاب-علی')
            ->and(slug('مصطفى'))->toBe('مصطفی')
            ->and(slug('كتاب علي'))->toBe(slug('کتاب علی'));
    });

    it('fold other Arabic forms into the Persian letter', function (): void {
        expect(slug('مدرسة'))->toBe('مدرسه')
            ->and(slug('خانۀ ما'))->toBe('خانه-ما')
            ->and(slug('أحمد و إبراهيم'))->toBe('احمد-و-ابراهیم')
            ->and(slug('مسؤول'))->toBe('مسوول');
    });

    it('keep the Persian alef with madda, composed or decomposed', function (): void {
        expect(slug('آموزش'))->toBe('آموزش')
            ->and(slug("\u{0627}\u{0653}موزش"))->toBe('آموزش');
    });

    it('drop diacritics and the tatweel', function (): void {
        expect(slug('مُحَمَّد'))->toBe('محمد')
            ->and(slug('بیــــمه'))->toBe('بیمه')
            ->and(slug('رحمٰن'))->toBe('رحمن');
    });
});

describe('digits', function (): void {
    it('use Latin digits for Persian and Arabic-Indic ones', function (): void {
        expect(slug('سال ۱۴۰۵'))->toBe('سال-1405')
            ->and(slug('عام ٢٠٢٦'))->toBe('عام-2026')
            ->and(slug('نسخه 2.0'))->toBe('نسخه-2-0')
            ->and(slug('۱۴۰۵'))->toBe(slug('1405'));
    });
});

describe('the zero-width non-joiner and other invisible characters', function (): void {
    it('treat ZWNJ as a word break', function (): void {
        expect(slug('می‌خواهم'))->toBe('می-خواهم')
            ->and(slug('کتاب‌ها'))->toBe('کتاب-ها');
    });

    it('remove zero-width spaces and joiners', function (): void {
        expect(slug("بیمه\u{200B}نامه"))->toBe('بیمهنامه')
            ->and(slug("\u{FEFF}سلام"))->toBe('سلام')
            ->and(slug("سلا\u{200D}م"))->toBe('سلام');
    });
});

describe('spaces, punctuation and emoji', function (): void {
    it('become single dashes, never at either end', function (): void {
        expect(slug('  سلام   دنیا  '))->toBe('سلام-دنیا')
            ->and(slug("سلام\u{00A0}دنیا\tو\nجهان"))->toBe('سلام-دنیا-و-جهان')
            ->and(slug('سلام، دنیا! «بیمه» چیست؟ ؛ تمام.'))->toBe('سلام-دنیا-بیمه-چیست-تمام')
            ->and(slug('---سلام---'))->toBe('سلام')
            ->and(slug('my_post / draft #2'))->toBe('my-post-draft-2');
    });

    it('drop emoji and symbols', function (): void {
        expect(slug('تخفیف 🎉 ویژه'))->toBe('تخفیف-ویژه')
            ->and(slug('👍🏽 عالی ✔️'))->toBe('عالی')
            ->and(slug('قیمت: ۱۰۰٪ — $5 & 10€'))->toBe('قیمت-100-5-10');
    });

    it('lower-case Latin letters and leave a typed slug alone', function (): void {
        expect(slug('My Great Post'))->toBe('my-great-post')
            ->and(slug('my-great-post'))->toBe('my-great-post');
    });

    it('returns nothing when there is nothing to keep', function (): void {
        expect(slug('🎉🎉 !!! ؟'))->toBe('')
            ->and(slug(''))->toBe('');
    });

    it('is stable: normalising a slug again changes nothing', function (string $title): void {
        expect(slug(slug($title)))->toBe(slug($title));
    })->with(['راهنمای انتخاب بیمه برای کسب‌وکارهای کوچک', 'كتاب علي ۱۴۰۵', 'Hello, World!']);
});

describe('maximum length', function (): void {
    it('allows 190 characters by default, the column size', function (): void {
        expect(SlugNormalizer::MAX_LENGTH)->toBe(190)
            ->and(mb_strlen(slug(str_repeat('کلمه ', 100))))->toBeLessThanOrEqual(190);
    });

    it('cuts at a dash so words stay whole', function (): void {
        expect(slug('بیمه مسئولیت مدنی چیست', 15))->toBe('بیمه-مسئولیت');
    });

    it('cuts inside a word only when the first word is too long', function (): void {
        expect(slug(str_repeat('ب', 30), 10))->toBe(str_repeat('ب', 10));
    });

    it('counts characters, not bytes', function (): void {
        expect(mb_strlen(slug(str_repeat('آ', 300))))->toBe(190);
    });

    it('never ends with a dash after cutting', function (): void {
        expect(slug('سلام دنیا', 5))->toBe('سلام');
    });
});

describe('unique suffix', function (): void {
    $pick = fn (string $base, array $taken, int $max = 190): string => (new UniqueSlug(new SlugNormalizer))->pick($base, $taken, $max);

    it('keeps a free slug', function () use ($pick): void {
        expect($pick('درباره-ما', []))->toBe('درباره-ما');
    });

    it('adds -2, -3 and fills the first gap', function () use ($pick): void {
        expect($pick('about', ['about']))->toBe('about-2')
            ->and($pick('about', ['about', 'about-2']))->toBe('about-3')
            ->and($pick('about', ['about', 'about-3']))->toBe('about-2');
    });

    it('is not confused by similar slugs', function () use ($pick): void {
        expect($pick('about', ['about-us', 'about-2x']))->toBe('about');
    });

    it('shortens the base so the suffix fits the maximum length', function () use ($pick): void {
        $base = str_repeat('a', 190);

        $slug = $pick($base, [$base]);

        expect($slug)->toBe(str_repeat('a', 188).'-2')
            ->and(mb_strlen($slug))->toBe(190);
    });

    it('stays within the limit for large numbers too', function () use ($pick): void {
        $taken = ['ab-cd'];
        for ($n = 2; $n <= 10; $n++) {
            $taken[] = 'ab-'.$n;
        }

        expect($pick('ab-cd', $taken, 5))->toBe('ab-11');
    });
});
