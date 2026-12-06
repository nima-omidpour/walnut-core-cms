import { useState, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { Button } from '../../components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '../../components/ui/dialog';
import { Input } from '../../components/ui/input';

/**
 * Asks for the name of a new library item (task 3.3): a reusable block by default, or a page
 * template with its own texts. `onSave` does the saving and may fail; the dialog stays open
 * then, with a message.
 */
export function SaveReusableDialog({
    open,
    onOpenChange,
    onSave,
    title,
    description,
    confirmLabel,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onSave: (name: string) => Promise<void>;
    title?: string;
    description?: string;
    confirmLabel?: string;
}) {
    const { t } = useTranslation();
    const [name, setName] = useState('');
    const [busy, setBusy] = useState(false);
    const [failed, setFailed] = useState(false);

    async function submit(event: FormEvent) {
        event.preventDefault();
        if (name.trim() === '' || busy) {
            return;
        }
        setBusy(true);
        setFailed(false);
        try {
            await onSave(name.trim());
            setName('');
            onOpenChange(false);
        } catch {
            setFailed(true);
        } finally {
            setBusy(false);
        }
    }

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <form onSubmit={(event) => void submit(event)} className="space-y-4">
                    <DialogHeader>
                        <DialogTitle>{title ?? t('blocks.reusable.saveTitle')}</DialogTitle>
                        <DialogDescription>
                            {description ?? t('blocks.reusable.saveDescription')}
                        </DialogDescription>
                    </DialogHeader>
                    <Input
                        autoFocus
                        aria-label={t('library.name')}
                        placeholder={t('library.name')}
                        maxLength={100}
                        dir="auto"
                        value={name}
                        onChange={(event) => setName(event.target.value)}
                    />
                    {failed && (
                        <p role="alert" className="text-sm text-destructive">
                            {t('library.saveFailed')}
                        </p>
                    )}
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>
                            {t('editor.cancel')}
                        </Button>
                        <Button type="submit" disabled={busy || name.trim() === ''}>
                            {confirmLabel ?? t('blocks.reusable.saveConfirm')}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
