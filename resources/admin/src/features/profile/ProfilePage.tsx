import { useMutation, useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { serverMessage } from '../../components/form/server-errors';
import { displayDigits } from '../../lib/digits';
import { setLanguage, type Language } from '../../i18n';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '../../components/ui/select';
import { toast } from '../../components/ui/toaster';
import { PageHeader } from '../../components/layout/PageHeader';
import { saveOwnLanguage } from '../auth/api';
import { useCurrentUser } from '../auth/current-user';
import { roleLabel } from '../roles/labels';
import { TwoFactorSection } from '../two-factor/TwoFactorSection';

export default function ProfilePage() {
    const { t, i18n } = useTranslation();
    const user = useCurrentUser();
    const queryClient = useQueryClient();

    // Saved first, shown after: the language on the screen is always the account's.
    const changeLanguage = useMutation({
        mutationFn: (language: Language) => saveOwnLanguage(queryClient, language),
        onSuccess: async (_, language) => {
            await setLanguage(language);
            toast.success(i18n.t('common.saved'));
        },
        onError: (error) => toast.error(serverMessage(error) ?? t('form.unexpected')),
    });

    if (user === undefined) {
        return null;
    }

    const language = i18n.language === 'en' ? 'en' : 'fa';

    return (
        <div className="max-w-xl space-y-6">
            <PageHeader title={t('profile.title')} />

            <dl className="grid grid-cols-[auto_1fr] gap-x-6 gap-y-3 rounded-xl border bg-card p-6 text-sm">
                <dt className="text-muted-foreground">{t('users.name')}</dt>
                <dd>{user.name}</dd>

                <dt className="text-muted-foreground">{t('users.email')}</dt>
                <dd dir="ltr" className="text-start">
                    {user.email}
                </dd>

                <dt className="text-muted-foreground">{t('users.mobile')}</dt>
                <dd dir="ltr" className="text-start">
                    {user.mobile ? displayDigits(user.mobile, i18n.language) : '—'}
                </dd>

                <dt className="text-muted-foreground">{t('users.roles')}</dt>
                <dd>
                    {user.roles.length > 0
                        ? user.roles.map((name) => roleLabel(name, t)).join('، ')
                        : '—'}
                </dd>
            </dl>

            <section className="space-y-2">
                <h2 className="text-sm font-medium">{t('profile.language')}</h2>
                <div className="w-48">
                    <Select
                        value={language}
                        disabled={changeLanguage.isPending}
                        onValueChange={(value) => changeLanguage.mutate(value as Language)}
                    >
                        <SelectTrigger aria-label={t('profile.language')}>
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="fa">{t('language.fa')}</SelectItem>
                            <SelectItem value="en">{t('language.en')}</SelectItem>
                        </SelectContent>
                    </Select>
                </div>
                <p className="text-xs text-muted-foreground">{t('profile.languageNote')}</p>
            </section>

            <TwoFactorSection user={user} />
        </div>
    );
}
