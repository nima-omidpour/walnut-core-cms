import { useState, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { validationErrors } from '../../components/form/server-errors';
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
import type { BlockTypeData, LibraryItemData } from '../../types/generated';
import { BlockDocumentEditor } from '../blocks/BlockDocumentEditor';
import type { BlockLibrary, MediaSource } from '../blocks/context';
import { loadBlocks } from '../blocks/schema';
import type { BlockNode } from '../blocks/types';
import { createLibraryItem, updateLibraryItem, type LibraryKind } from './api';

/**
 * Creates or edits a library item: its name and its blocks, in the same block editor as an
 * entry. The server checks the blocks (and refuses a reusable block inside a reusable block);
 * its first message is shown here.
 */
export default function LibraryItemDialog({
    kind,
    item,
    open,
    onOpenChange,
    onSaved,
    definitions,
    media,
    permissions,
    library,
}: {
    kind: LibraryKind;
    /** The item to edit, or null for a new one. */
    item: LibraryItemData | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onSaved: (item: LibraryItemData) => void;
    definitions: ReadonlyMap<string, BlockTypeData>;
    media: MediaSource | null;
    permissions: ReadonlySet<string> | null;
    /** Reusable blocks a page template may use; none for a reusable block itself. */
    library: BlockLibrary | null;
}) {
    const { t } = useTranslation();
    const [name, setName] = useState(item?.name ?? '');
    const [blocks, setBlocks] = useState<BlockNode[]>(() => loadBlocks(item?.content ?? []));
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);

    async function submit(event: FormEvent) {
        event.preventDefault();
        if (busy || name.trim() === '') {
            return;
        }
        setBusy(true);
        setError(null);
        try {
            const input = { name: name.trim(), content: blocks };
            const saved =
                item === null
                    ? await createLibraryItem(kind, input)
                    : await updateLibraryItem(kind, item.id, input);
            onSaved(saved);
            onOpenChange(false);
        } catch (failure) {
            const errors = validationErrors(failure);
            const first = errors === null ? undefined : Object.values(errors)[0]?.[0];
            setError(first ?? t('library.saveFailed'));
        } finally {
            setBusy(false);
        }
    }

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90vh] max-w-3xl overflow-y-auto">
                <form onSubmit={(event) => void submit(event)} className="space-y-4">
                    <DialogHeader>
                        <DialogTitle>
                            {item === null ? t(`library.new.${kind}`) : t(`library.edit.${kind}`)}
                        </DialogTitle>
                        <DialogDescription>{t(`library.editHint.${kind}`)}</DialogDescription>
                    </DialogHeader>
                    <Input
                        aria-label={t('library.name')}
                        placeholder={t('library.name')}
                        maxLength={100}
                        dir="auto"
                        value={name}
                        onChange={(event) => setName(event.target.value)}
                    />
                    <div className="rounded-md border p-3 text-[16px] leading-[1.8]">
                        <BlockDocumentEditor
                            value={blocks}
                            onChange={(update) => setBlocks(update)}
                            definitions={definitions}
                            media={media}
                            permissions={permissions}
                            library={library}
                        />
                    </div>
                    {error !== null && (
                        <p role="alert" className="text-sm text-destructive">
                            {error}
                        </p>
                    )}
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>
                            {t('editor.cancel')}
                        </Button>
                        <Button type="submit" disabled={busy || name.trim() === ''}>
                            {t('library.save')}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
