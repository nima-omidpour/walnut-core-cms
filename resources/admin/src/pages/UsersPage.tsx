import { useTranslation } from 'react-i18next';
import PlaceholderPage from './PlaceholderPage';

export default function UsersPage() {
    const { t } = useTranslation();
    return <PlaceholderPage title={t('nav.users')} />;
}
