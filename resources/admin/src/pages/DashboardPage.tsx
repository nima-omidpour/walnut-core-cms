import { useTranslation } from 'react-i18next';

export default function DashboardPage() {
    const { t } = useTranslation();
    return <h1 className="text-xl font-bold">{t('nav.dashboard')}</h1>;
}
