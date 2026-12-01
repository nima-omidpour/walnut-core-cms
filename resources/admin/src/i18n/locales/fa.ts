// Persian is the primary language: every key exists here. Other languages may be incomplete and
// fall back to these strings.
export const fa = {
    app: { name: 'والنات' },
    common: { close: 'بستن' },
    nav: {
        label: 'منوی اصلی',
        groups: { daily: 'کار روزانه', manage: 'مدیریت' },
        dashboard: 'داشبورد',
        users: 'کاربران',
        roles: 'نقش‌ها',
    },
    auth: {
        title: 'ورود به پنل مدیریت',
        identifier: 'ایمیل یا شماره موبایل',
        password: 'گذرواژه',
        submit: 'ورود',
        failed: 'ورود انجام نشد. دوباره تلاش کنید.',
        logout: 'خروج',
    },
    theme: { toLight: 'تم روشن', toDark: 'تم تیره' },
    datePicker: {
        placeholder: 'تاریخ را انتخاب کنید',
        open: 'باز کردن تقویم',
        previousMonth: 'ماه قبل',
        nextMonth: 'ماه بعد',
        clear: 'پاک کردن تاریخ',
        weekdays: ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'],
        months: [
            'فروردین',
            'اردیبهشت',
            'خرداد',
            'تیر',
            'مرداد',
            'شهریور',
            'مهر',
            'آبان',
            'آذر',
            'دی',
            'بهمن',
            'اسفند',
        ],
    },
} as const;

export type Translation = typeof fa;
