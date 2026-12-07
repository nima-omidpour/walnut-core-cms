import { Copy, Download } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { Button } from '../../components/ui/button';
import { toast } from '../../components/ui/toaster';

/**
 * Freshly made recovery codes, shown once: each works once, in place of an app code. They can
 * be copied or saved as a text file.
 */
export function RecoveryCodes({ codes }: { codes: string[] }) {
    const { t } = useTranslation();
    const text = codes.join('\n');

    async function copy() {
        try {
            await navigator.clipboard.writeText(text);
            toast.success(t('twoFactor.codesCopied'));
        } catch {
            toast.error(t('twoFactor.copyFailed'));
        }
    }

    function download() {
        const url = URL.createObjectURL(new Blob([`${text}\n`], { type: 'text/plain' }));
        const link = document.createElement('a');
        link.href = url;
        link.download = 'recovery-codes.txt';
        link.click();
        URL.revokeObjectURL(url);
    }

    return (
        <div className="space-y-3">
            <p className="text-sm text-muted-foreground">{t('twoFactor.codesHint')}</p>
            <ul
                dir="ltr"
                aria-label={t('twoFactor.recoveryCodes')}
                className="grid grid-cols-2 gap-2 rounded-lg border bg-muted/40 p-4 font-mono text-sm"
            >
                {codes.map((code) => (
                    <li key={code} className="text-center">
                        {code}
                    </li>
                ))}
            </ul>
            <div className="flex flex-wrap gap-2">
                <Button variant="outline" onClick={() => void copy()}>
                    <Copy className="size-4" aria-hidden="true" />
                    {t('twoFactor.copy')}
                </Button>
                <Button variant="outline" onClick={download}>
                    <Download className="size-4" aria-hidden="true" />
                    {t('twoFactor.download')}
                </Button>
            </div>
        </div>
    );
}
