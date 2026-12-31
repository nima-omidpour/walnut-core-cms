import { Box, Link2, Search } from 'lucide-react';
import { useId, useMemo, useState, type ReactNode } from 'react';
import { useTranslation } from 'react-i18next';
import { Input } from '../../components/ui/input';
import { Popover, PopoverContent, PopoverTrigger } from '../../components/ui/popover';
import { normalizeSearch } from '../../lib/search';
import type { BlockTypeData } from '../../types/generated';
import type { BlockAttrs } from './types';
import { useBlockLabel } from './BlockEdit';
import { useBlockEditor } from './context';
import { fits } from './schema';

const CATEGORIES = ['text', 'media', 'design', 'layout', 'widgets'] as const;

/**
 * The block picker: the block types that may go into this container (null: the top level),
 * grouped by category, with a search box. Enter in the search box picks the first match.
 */
export function BlockInserter({
    parent,
    onSelect,
    open,
    onOpenChange,
    children,
}: {
    parent: BlockTypeData | null;
    onSelect: (type: string, attrs?: BlockAttrs) => void;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** The trigger button. */
    children: ReactNode;
}) {
    const { t } = useTranslation();

    return (
        <Popover open={open} onOpenChange={onOpenChange}>
            <PopoverTrigger asChild>{children}</PopoverTrigger>
            <PopoverContent aria-label={t('blocks.add')} className="w-72 p-2">
                {open && (
                    <InserterList
                        parent={parent}
                        onSelect={(type, attrs) => {
                            onOpenChange(false);
                            onSelect(type, attrs);
                        }}
                    />
                )}
            </PopoverContent>
        </Popover>
    );
}

function InserterList({
    parent,
    onSelect,
}: {
    parent: BlockTypeData | null;
    onSelect: (type: string, attrs?: BlockAttrs) => void;
}) {
    const { t } = useTranslation();
    const id = useId();
    const { definitions, registry, permissions, library } = useBlockEditor();
    const labelOf = useBlockLabel();
    const [query, setQuery] = useState('');

    const choices = useMemo(
        () =>
            [...definitions.values()]
                .filter(
                    (definition) =>
                        fits(definition, parent) &&
                        registry.get(definition.name)?.hidden !== true &&
                        // Blocks that need a permission the user lacks (raw HTML) are not offered.
                        (definition.permission === null ||
                            permissions === null ||
                            permissions.has(definition.permission)),
                )
                .map((definition) => {
                    const editor = registry.get(definition.name);
                    return {
                        definition,
                        label: labelOf(definition.name, definition, editor),
                        Icon: editor?.icon ?? Box,
                    };
                }),
        [definitions, parent, registry, labelOf, permissions],
    );

    const needle = normalizeSearch(query);
    const matches = choices.filter(
        (choice) =>
            needle === '' ||
            normalizeSearch(choice.label).includes(needle) ||
            choice.definition.name.includes(needle),
    );
    // Saved reusable blocks (task 3.3), when the `reusable` block may go here.
    const reusableDefinition = definitions.get('reusable');
    const reusable =
        library === null || reusableDefinition === undefined || !fits(reusableDefinition, parent)
            ? []
            : library.reusableBlocks.filter(
                  (item) => needle === '' || normalizeSearch(item.name).includes(needle),
              );
    const groups = [
        ...CATEGORIES,
        ...new Set(
            matches
                .map((choice) => choice.definition.category)
                .filter((c) => !(CATEGORIES as readonly string[]).includes(c)),
        ),
    ]
        .map((category) => ({
            category,
            items: matches.filter((choice) => choice.definition.category === category),
        }))
        .filter((group) => group.items.length > 0);

    return (
        <div className="space-y-2">
            <div className="relative">
                <Search
                    className="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                    aria-hidden
                />
                <Input
                    autoFocus
                    aria-label={t('blocks.inserter.search')}
                    placeholder={t('blocks.inserter.search')}
                    className="ps-9"
                    value={query}
                    onChange={(event) => setQuery(event.target.value)}
                    onKeyDown={(event) => {
                        if (event.key === 'Enter' && matches[0] !== undefined) {
                            event.preventDefault();
                            onSelect(matches[0].definition.name);
                        }
                    }}
                />
            </div>
            {groups.length === 0 && reusable.length === 0 && (
                <p className="p-2 text-sm text-muted-foreground">{t('blocks.inserter.empty')}</p>
            )}
            <div className="max-h-80 space-y-2 overflow-y-auto">
                {groups.map((group) => (
                    <div
                        key={group.category}
                        role="group"
                        aria-labelledby={`${id}-${group.category}`}
                    >
                        <p
                            id={`${id}-${group.category}`}
                            className="px-2 py-1 text-xs text-muted-foreground"
                        >
                            {t(`blocks.categories.${group.category}`, {
                                defaultValue: group.category,
                            })}
                        </p>
                        <div className="grid grid-cols-2 gap-1">
                            {group.items.map(({ definition, label, Icon }) => (
                                <button
                                    key={definition.name}
                                    type="button"
                                    onClick={() => onSelect(definition.name)}
                                    className="flex min-h-11 items-center gap-2 rounded-md px-2 text-start text-sm hover:bg-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                >
                                    <Icon
                                        className="size-4 shrink-0 text-muted-foreground"
                                        aria-hidden
                                    />
                                    {label}
                                </button>
                            ))}
                        </div>
                    </div>
                ))}
                {reusable.length > 0 && (
                    <div role="group" aria-labelledby={`${id}-reusable`}>
                        <p
                            id={`${id}-reusable`}
                            className="px-2 py-1 text-xs text-muted-foreground"
                        >
                            {t('blocks.reusable.group')}
                        </p>
                        <div className="grid grid-cols-1 gap-1">
                            {reusable.map((item) => (
                                <button
                                    key={item.id}
                                    type="button"
                                    onClick={() => onSelect('reusable', { ref: item.id })}
                                    className="flex min-h-11 items-center gap-2 rounded-md px-2 text-start text-sm hover:bg-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                >
                                    <Link2
                                        className="size-4 shrink-0 text-muted-foreground"
                                        aria-hidden
                                    />
                                    <span className="truncate">{item.name}</span>
                                </button>
                            ))}
                        </div>
                    </div>
                )}
            </div>
        </div>
    );
}
