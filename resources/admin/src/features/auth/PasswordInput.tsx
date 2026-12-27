import { Eye, EyeOff } from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Input, type InputProps } from '../../components/ui/input';
import { cn } from '../../lib/utils';

/** A password field with a button that shows what was typed. */
export function PasswordInput({ className, ...props }: Omit<InputProps, 'type' | 'dir'>) {
    const { t } = useTranslation();
    const [shown, setShown] = useState(false);
    const Icon = shown ? EyeOff : Eye;

    return (
        <span dir="ltr" className="relative block">
            <Input
                {...props}
                type={shown ? 'text' : 'password'}
                spellCheck={false}
                autoCapitalize="none"
                className={cn('pe-12 text-start', className)}
            />
            <button
                type="button"
                aria-label={t('auth.showPassword')}
                aria-pressed={shown}
                onClick={() => setShown(!shown)}
                className="absolute inset-y-0 end-0 flex w-11 items-center justify-center rounded-lg text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
                <Icon className="size-4" aria-hidden="true" />
            </button>
        </span>
    );
}
