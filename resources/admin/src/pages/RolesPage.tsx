import { useTranslation } from 'react-i18next';
import PlaceholderPage from './PlaceholderPage';

export default function RolesPage() {
    const { t } = useTranslation();
    return <PlaceholderPage title={t('nav.roles')} />;
}
