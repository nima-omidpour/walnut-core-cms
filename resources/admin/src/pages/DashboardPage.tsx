import { useTranslation } from 'react-i18next';
import { PageHeader } from '../components/layout/PageHeader';
import { useCurrentUser } from '../features/auth/current-user';
import { displayDigits } from '../lib/digits';
import { jalaliParts } from '../lib/jalali';

/**
 * The dashboard header as designed (docs/05). Its cards (drafts, items that need the user,
 * scheduled posts, site health) arrive with the dashboard widget registry in task 1.21.
 */
export default function DashboardPage() {
    const { t, i18n } = useTranslation();
    const user = useCurrentUser();
    const months = t('datePicker.months', { returnObjects: true }) as string[];
    const today = jalaliParts(new Date());
    const date = `${displayDigits(today.day, i18n.language)} ${months[today.month - 1] ?? ''} ${displayDigits(today.year, i18n.language)}`;

    return (
        <>
            <PageHeader
                title={t('dashboard.greeting', { name: user?.name ?? '' })}
                description={date}
            />
            <section className="rounded-xl border bg-card p-6 text-sm text-muted-foreground">
                {t('dashboard.empty')}
            </section>
        </>
    );
}
