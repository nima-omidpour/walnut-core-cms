import { Image } from 'lucide-react';
import { useId } from 'react';
import { useTranslation } from 'react-i18next';
import { Button } from '../../../components/ui/button';
import { useMediaSource } from '../context';
import { ChoiceGroup, FieldMessage, TextField, fieldOf, optionsOf } from '../FieldMessage';
import type { BlockEditProps, BlockEditor } from '../registry';
import { RichTextInput } from '../RichTextInput';
import type { RichText } from '../types';
import { MediaChooser, MediaPreview } from './MediaChooser';

/** Attributes of the `image` block (App\Core\Content\Blocks\Types\ImageBlock). */
export type ImageAttrs = {
    media_id: number | null;
    alt: string;
    caption: RichText;
    link: string;
    size: string;
};

function ImageEdit({ block, definition, onChange, errors }: BlockEditProps<ImageAttrs>) {
    const { t } = useTranslation();
    const id = useId();
    const media = useMediaSource();
    const attrs = block.attrs;

    if (attrs.media_id === null) {
        return (
            <MediaChooser
                multiple={false}
                label={t('blocks.media.choose')}
                onPick={([item]) =>
                    item !== undefined &&
                    onChange({ media_id: item.id, alt: attrs.alt === '' ? item.alt : attrs.alt })
                }
            />
        );
    }

    const replace = async () => {
        const [item] = (await media?.pick({ multiple: false })) ?? [];
        if (item !== undefined) {
            onChange({ media_id: item.id });
        }
    };

    return (
        <div className="space-y-3">
            <MediaPreview
                id={attrs.media_id}
                alt={attrs.alt}
                className="max-h-80 min-h-32 w-full"
            />
            <div className="flex gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    disabled={media === null}
                    onClick={() => void replace()}
                >
                    {t('blocks.media.replace')}
                </Button>
                <Button variant="ghost" size="sm" onClick={() => onChange({ media_id: null })}>
                    {t('blocks.media.remove')}
                </Button>
            </div>
            <TextField
                label={t('blocks.image.alt')}
                hint={t('blocks.image.altHint')}
                value={attrs.alt}
                error={errors.alt}
                onChange={(alt) => onChange({ alt })}
            />
            <RichTextInput
                value={attrs.caption}
                onChange={(caption) => onChange({ caption })}
                marks={fieldOf(definition, 'caption')?.marks ?? []}
                label={t('blocks.image.caption')}
                placeholder={t('blocks.image.captionPlaceholder')}
                className="text-sm"
                invalid={errors.caption !== undefined}
                describedBy={errors.caption === undefined ? undefined : `${id}-caption`}
            />
            <FieldMessage id={`${id}-caption`} error={errors.caption} />
            <TextField
                label={t('blocks.image.link')}
                value={attrs.link}
                placeholder={t('blocks.button.urlHint')}
                dir="ltr"
                inputMode="url"
                error={errors.link}
                onChange={(link) => onChange({ link: link.trim() })}
            />
            <ChoiceGroup
                label={t('blocks.image.size')}
                options={optionsOf(definition, 'size')}
                value={attrs.size}
                onChange={(size) => onChange({ size })}
                optionLabel={(option) =>
                    t(`blocks.image.sizes.${option}`, { defaultValue: option })
                }
            />
        </div>
    );
}

export const imageEditor: BlockEditor<ImageAttrs> = {
    name: 'image',
    labelKey: 'blocks.image.label',
    icon: Image,
    Edit: ImageEdit,
};
