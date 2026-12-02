import { CircleCheck, Video } from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { TextField, optionsOf } from '../FieldMessage';
import type { BlockEditProps, BlockEditor } from '../registry';
import { parseVideoUrl, videoPageUrl } from '../video-url';

/** Attributes of the `video` block (App\Core\Content\Blocks\Types\VideoBlock). */
export type VideoAttrs = { provider: string; video_id: string; title: string; caption: string };

/**
 * The editor pastes the video's address; the block keeps only the provider and the id. The
 * admin does not load the provider's player, so no foreign service is called while editing.
 */
function VideoEdit({ block, definition, onChange, errors }: BlockEditProps<VideoAttrs>) {
    const { t } = useTranslation();
    const allowed = optionsOf(definition, 'provider');
    const attrs = block.attrs;
    const [address, setAddress] = useState(() =>
        attrs.video_id === '' ? '' : videoPageUrl(attrs.provider, attrs.video_id),
    );
    const [problem, setProblem] = useState<'unknown' | 'provider' | null>(null);

    const providerName = (provider: string) =>
        t(`blocks.video.providers.${provider}`, { defaultValue: provider });

    const changeAddress = (text: string) => {
        setAddress(text);
        if (text.trim() === '') {
            setProblem(null);
            onChange({ video_id: '' });
            return;
        }
        const ref = parseVideoUrl(text);
        if (ref === null || !allowed.includes(ref.provider)) {
            setProblem(ref === null ? 'unknown' : 'provider');
            // Never keep an old video behind an address that no longer matches it.
            onChange({ video_id: '' });
            return;
        }
        setProblem(null);
        onChange({ provider: ref.provider, video_id: ref.id });
    };

    return (
        <div className="space-y-3">
            <TextField
                label={t('blocks.video.address')}
                hint={t('blocks.video.hint', { providers: allowed.map(providerName).join('، ') })}
                value={address}
                placeholder="https://www.aparat.com/v/…"
                dir="ltr"
                inputMode="url"
                error={problem === null ? errors.video_id : undefined}
                onChange={changeAddress}
            />
            {problem !== null && (
                <p role="alert" className="text-sm text-destructive">
                    {problem === 'unknown'
                        ? t('blocks.video.unknown')
                        : t('blocks.video.notAllowed', {
                              providers: allowed.map(providerName).join('، '),
                          })}
                </p>
            )}
            {problem === null && attrs.video_id !== '' && (
                <p className="flex items-center gap-2 text-sm text-muted-foreground">
                    <CircleCheck className="size-4 text-primary" aria-hidden />
                    {t('blocks.video.recognised', {
                        provider: providerName(attrs.provider),
                        id: attrs.video_id,
                    })}
                </p>
            )}
            <TextField
                label={t('blocks.video.title')}
                hint={t('blocks.video.titleHint')}
                value={attrs.title}
                error={errors.title}
                onChange={(title) => onChange({ title })}
            />
            <TextField
                label={t('blocks.image.caption')}
                value={attrs.caption}
                error={errors.caption}
                onChange={(caption) => onChange({ caption })}
            />
        </div>
    );
}

export const videoEditor: BlockEditor<VideoAttrs> = {
    name: 'video',
    labelKey: 'blocks.video.label',
    icon: Video,
    Edit: VideoEdit,
};
