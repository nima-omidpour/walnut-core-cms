import { Toaster as Sonner, toast } from 'sonner';
import { useDirection } from '../direction-provider';
import { useTheme } from '../theme-provider';

/** Toast host: follows the page direction and the light/dark theme. Call `toast(...)` anywhere. */
export function Toaster() {
    const { dir } = useDirection();
    const { resolvedTheme } = useTheme();

    return (
        <Sonner
            dir={dir}
            theme={resolvedTheme}
            position={dir === 'rtl' ? 'bottom-left' : 'bottom-right'}
        />
    );
}

export { toast };
