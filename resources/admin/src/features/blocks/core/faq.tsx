import { ChevronDown, ChevronUp, CircleHelp, Plus, X } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { Button } from '../../../components/ui/button';
import { displayDigits } from '../../../lib/digits';
import { FieldMessage, TextField, fieldOf } from '../FieldMessage';
import type { BlockEditProps, BlockEditor } from '../registry';
import { RichTextInput } from '../RichTextInput';
import type { RichText } from '../types';

export type FaqItem = { question: string; answer: RichText };

/** Attributes of the `faq` block (App\Core\Content\Blocks\Types\FaqBlock). */
export type FaqAttrs = { items: FaqItem[] };

function FaqEdit({ block, definition, onChange, errors }: BlockEditProps<FaqAttrs>) {
    const { t, i18n } = useTranslation();
    const { items } = block.attrs;
    const list = fieldOf(definition, 'items');
    const answerMarks = list?.fields?.find((field) => field.name === 'answer')?.marks ?? [];
    const max = list?.max ?? null;

    const setItems = (next: FaqItem[]) => onChange({ items: next });
    const update = (index: number, patch: Partial<FaqItem>) =>
        setItems(items.map((item, i) => (i === index ? { ...item, ...patch } : item)));
    const move = (index: number, offset: number) => {
        const next = [...items];
        const [moved] = next.splice(index, 1);
        if (moved !== undefined) {
            next.splice(index + offset, 0, moved);
            setItems(next);
        }
    };

    return (
        <div className="space-y-3">
            {items.length === 0 && (
                <p className="text-sm text-muted-foreground">{t('blocks.faq.empty')}</p>
            )}
            <ol className="space-y-3">
                {items.map((item, index) => {
                    const number = displayDigits(index + 1, i18n.language);
                    return (
                        // Items have no id of their own; the position is their identity here.
                        <li
                            key={index}
                            aria-label={t('blocks.faq.item', { number })}
                            className="space-y-2 rounded-md border border-input p-3"
                        >
                            <div className="flex items-center justify-between">
                                <span className="text-sm font-medium">
                                    {t('blocks.faq.item', { number })}
                                </span>
                                <div className="flex gap-1">
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        aria-label={t('blocks.faq.moveUp', { number })}
                                        disabled={index === 0}
                                        onClick={() => move(index, -1)}
                                    >
                                        <ChevronUp className="size-4" aria-hidden />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        aria-label={t('blocks.faq.moveDown', { number })}
                                        disabled={index === items.length - 1}
                                        onClick={() => move(index, 1)}
                                    >
                                        <ChevronDown className="size-4" aria-hidden />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        aria-label={t('blocks.faq.remove', { number })}
                                        onClick={() =>
                                            setItems(items.filter((_, i) => i !== index))
                                        }
                                    >
                                        <X className="size-4" aria-hidden />
                                    </Button>
                                </div>
                            </div>
                            <TextField
                                label={t('blocks.faq.question')}
                                value={item.question}
                                placeholder={t('blocks.faq.questionPlaceholder')}
                                onChange={(question) => update(index, { question })}
                            />
                            <RichTextInput
                                value={item.answer}
                                onChange={(answer) => update(index, { answer })}
                                marks={answerMarks}
                                label={t('blocks.faq.answer')}
                                placeholder={t('blocks.faq.answerPlaceholder')}
                            />
                        </li>
                    );
                })}
            </ol>
            <FieldMessage id={`${block.id}-items`} error={errors.items} />
            <Button
                variant="outline"
                size="sm"
                disabled={max !== null && items.length >= max}
                onClick={() => setItems([...items, { question: '', answer: [] }])}
            >
                <Plus className="size-4" aria-hidden />
                {t('blocks.faq.add')}
            </Button>
        </div>
    );
}

export const faqEditor: BlockEditor<FaqAttrs> = {
    name: 'faq',
    labelKey: 'blocks.faq.label',
    icon: CircleHelp,
    Edit: FaqEdit,
};
