import { useTranslation } from 'react-i18next';
import type { HealthCardData } from '../../../types/generated';
import type { DashboardWidgetProps } from '../registry';
import { CardList, DashboardCard } from './DashboardCard';
import { HealthLines } from './HealthList';

/** "Site health": a line per check. */
export function HealthCard({ data }: DashboardWidgetProps<HealthCardData>) {
    const { t } = useTranslation();

    return (
        <DashboardCard title={t('dashboard.health.title')}>
            <CardList>
                <HealthLines checks={data.checks} />
            </CardList>
        </DashboardCard>
    );
}
