import { Moon, Sun } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { Button } from './ui/button';
import { useTheme } from './theme-provider';

export function ThemeToggle() {
    const { t } = useTranslation();
    const { resolvedTheme, toggleTheme } = useTheme();
    const dark = resolvedTheme === 'dark';

    return (
        <Button
            variant="ghost"
            size="icon"
            onClick={toggleTheme}
            aria-label={dark ? t('theme.toLight') : t('theme.toDark')}
            aria-pressed={dark}
        >
            {dark ? (
                <Sun className="size-4" aria-hidden="true" />
            ) : (
                <Moon className="size-4" aria-hidden="true" />
            )}
        </Button>
    );
}
