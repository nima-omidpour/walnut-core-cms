import { useQuery } from '@tanstack/react-query';
import { Link } from '@tanstack/react-router';
import { FilePlus2, FileText, Plus, Upload } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { PageHeader } from '../../components/layout/PageHeader';
import { Button } from '../../components/ui/button';
import { displayDigits, formatNumber } from '../../lib/digits';
import { jalaliParts } from '../../lib/jalali';
import { can, useCurrentUser } from '../auth/current-user';
import { typeIcon, useCustomContentTypes } from '../content-types/api';
import { dashboardQuery } from './api';
import { dashboardWidget } from './registry';
import type { DashboardWidgetData } from '../../types/generated';
import './widgets';

/**
 * The dashboard (docs/05, as designed in task 0.17; task 1.21): the greeting with today's Jalali
 * date and how many things wait, quick actions, then the cards the server offers this user. Cards
 * are drawn by the components registered for their keys (registry.ts); the wide column comes first.
 */
export default function DashboardPage() {
    const { t, i18n } = useTranslation();
    const user = useCurrentUser();
    const dashboard = useQuery(dashboardQuery);
    // The modules' types that ask for a button here, such as a builder's projects.
    const quickTypes = useCustomContentTypes(can(user, 'content.view')).filter(
        (type) => type.quick_create,
    );
    const months = t('datePicker.months', { returnObjects: true }) as string[];
    const today = jalaliParts(new Date());
    const date = `${displayDigits(today.day, i18n.language)} ${months[today.month - 1] ?? ''} ${displayDigits(today.year, i18n.language)}`;
    const waiting = dashboard.data?.waiting ?? 0;
    const description =
        waiting > 0
            ? `${date} · ${t('dashboard.waiting', { shown: formatNumber(waiting, i18n.language) })}`
            : date;

    return (
        <>
            <PageHeader
                title={t('dashboard.greeting', { name: user?.name ?? '' })}
                description={description}
                actions={
                    <>
                        {can(user, 'content.create') && (
                            <>
                                <Button asChild>
                                    <Link
                                        to="/entries/$entryId"
                                        params={{ entryId: 'new' }}
                                        search={{ type: 'post' }}
                                    >
                                        <Plus className="size-[18px]" aria-hidden="true" />
                                        {t('entries.new.post')}
                                    </Link>
                                </Button>
                                <Button asChild variant="outline">
                                    <Link
                                        to="/entries/$entryId"
                                        params={{ entryId: 'new' }}
                                        search={{ type: 'page' }}
                                    >
                                        <FileText className="size-[18px]" aria-hidden="true" />
                                        {t('entries.new.page')}
                                    </Link>
                                </Button>
                                {quickTypes.map((type) => {
                                    const Icon = typeIcon(type.icon);
                                    return (
                                        <Button key={type.name} asChild variant="outline">
                                            <Link
                                                to="/entries/$entryId"
                                                params={{ entryId: 'new' }}
                                                search={{ type: type.name }}
                                            >
                                                <Icon className="size-[18px]" aria-hidden="true" />
                                                {t('entries.new.typed', {
                                                    label: type.singular_label,
                                                })}
                                            </Link>
                                        </Button>
                                    );
                                })}
                            </>
                        )}
                        {can(user, 'media.upload') && (
                            <Button asChild variant="outline">
                                <Link to="/media">
                                    <Upload className="size-[18px]" aria-hidden="true" />
                                    {t('dashboard.upload')}
                                </Link>
                            </Button>
                        )}
                    </>
                }
            />
            {dashboard.isError ? (
                <p role="alert" className="text-sm text-destructive">
                    {t('form.unexpected')}
                </p>
            ) : dashboard.data === undefined ? (
                <p role="status" className="text-sm text-muted-foreground">
                    {t('dashboard.loading')}
                </p>
            ) : dashboard.data.widgets.length === 0 ? (
                <section className="flex items-center gap-3 rounded-xl border bg-card p-6 text-sm text-muted-foreground">
                    <FilePlus2 className="size-5" aria-hidden="true" />
                    {t('dashboard.empty')}
                </section>
            ) : (
                <div className="grid grid-cols-[minmax(0,1fr)] items-start gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,22rem)]">
                    <Column
                        cards={dashboard.data.widgets.filter((card) => card.column === 'main')}
                    />
                    <Column
                        cards={dashboard.data.widgets.filter((card) => card.column === 'side')}
                    />
                </div>
            )}
        </>
    );
}

function Column({ cards }: { cards: DashboardWidgetData[] }) {
    return (
        <div className="space-y-6 empty:hidden">
            {cards.map((card) => {
                const Card = dashboardWidget(card.key);
                return Card === undefined ? null : (
                    <Card key={card.key} data={card.data as never} />
                );
            })}
        </div>
    );
}
