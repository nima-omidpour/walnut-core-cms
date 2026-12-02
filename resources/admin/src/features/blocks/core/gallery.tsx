import { ChevronLeft, ChevronRight, Images, Plus, X } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { useDirection } from '../../../components/direction-provider';
import { Button } from '../../../components/ui/button';
import { displayDigits } from '../../../lib/digits';
import { useMediaSource, type MediaItem } from '../context';
import { ChoiceGroup, FieldMessage, TextField, optionsOf } from '../FieldMessage';
import type { BlockEditProps, BlockEditor } from '../registry';
import { MediaChooser, MediaPreview } from './MediaChooser';

export type GalleryImage = { media_id: number; alt: string; caption: string };

/** Attributes of the `gallery` block (App\Core\Content\Blocks\Types\GalleryBlock). */
export type GalleryAttrs = { images: GalleryImage[]; columns: number };

const toImage = (item: MediaItem): GalleryImage => ({
    media_id: item.id,
    alt: item.alt,
    caption: '',
});

function GalleryEdit({ block, definition, onChange, errors }: BlockEditProps<GalleryAttrs>) {
    const { t, i18n } = useTranslation();
    const { dir } = useDirection();
    const media = useMediaSource();
    const { images, columns } = block.attrs;
    const max = definition.fields.find((field) => field.name === 'images')?.max ?? null;

    const setImages = (next: GalleryImage[]) => onChange({ images: next });
    const update = (index: number, patch: Partial<GalleryImage>) =>
        setImages(images.map((image, i) => (i === index ? { ...image, ...patch } : image)));
    const move = (index: number, offset: number) => {
        const next = [...images];
        const [moved] = next.splice(index, 1);
        if (moved !== undefined) {
            next.splice(index + offset, 0, moved);
            setImages(next);
        }
    };
    const add = async () => {
        const items = (await media?.pick({ multiple: true })) ?? [];
        setImages([...images, ...items.map(toImage)].slice(0, max ?? undefined));
    };

    if (images.length === 0) {
        return (
            <MediaChooser
                multiple
                label={t('blocks.media.chooseMany')}
                onPick={(items) => setImages(items.map(toImage).slice(0, max ?? undefined))}
            />
        );
    }

    // "Earlier" points to the start side: right in Persian, left in English.
    const Earlier = dir === 'rtl' ? ChevronRight : ChevronLeft;
    const Later = dir === 'rtl' ? ChevronLeft : ChevronRight;

    return (
        <div className="space-y-3">
            <ul className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                {images.map((image, index) => {
                    const number = displayDigits(index + 1, i18n.language);

                    return (
                        <li
                            key={`${image.media_id}-${index}`}
                            aria-label={t('blocks.gallery.image', { number })}
                            className="space-y-2 rounded-md border border-input p-2"
                        >
                            <MediaPreview
                                id={image.media_id}
                                alt={image.alt}
                                className="aspect-square w-full"
                            />
                            <div className="flex justify-between">
                                <div className="flex gap-1">
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        aria-label={t('blocks.gallery.moveEarlier', { number })}
                                        disabled={index === 0}
                                        onClick={() => move(index, -1)}
                                    >
                                        <Earlier className="size-4" aria-hidden />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        aria-label={t('blocks.gallery.moveLater', { number })}
                                        disabled={index === images.length - 1}
                                        onClick={() => move(index, 1)}
                                    >
                                        <Later className="size-4" aria-hidden />
                                    </Button>
                                </div>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    aria-label={t('blocks.gallery.remove', { number })}
                                    onClick={() => setImages(images.filter((_, i) => i !== index))}
                                >
                                    <X className="size-4" aria-hidden />
                                </Button>
                            </div>
                            <TextField
                                label={t('blocks.image.alt')}
                                value={image.alt}
                                onChange={(alt) => update(index, { alt })}
                            />
                            <TextField
                                label={t('blocks.image.caption')}
                                value={image.caption}
                                onChange={(caption) => update(index, { caption })}
                            />
                        </li>
                    );
                })}
            </ul>
            <FieldMessage id={`${block.id}-images`} error={errors.images} />
            <div className="flex flex-wrap items-center gap-3">
                <Button
                    variant="outline"
                    size="sm"
                    disabled={media === null || (max !== null && images.length >= max)}
                    onClick={() => void add()}
                >
                    <Plus className="size-4" aria-hidden />
                    {t('blocks.gallery.add')}
                </Button>
                <ChoiceGroup
                    label={t('blocks.gallery.columns')}
                    options={optionsOf(definition, 'columns').map(Number)}
                    value={columns}
                    onChange={(value) => onChange({ columns: value })}
                    optionLabel={(option) => displayDigits(option, i18n.language)}
                />
            </div>
        </div>
    );
}

export const galleryEditor: BlockEditor<GalleryAttrs> = {
    name: 'gallery',
    labelKey: 'blocks.gallery.label',
    icon: Images,
    Edit: GalleryEdit,
};
