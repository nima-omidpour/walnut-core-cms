import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { useEffect, useEffectEvent, useId, useRef, useState } from 'react';
import { useFormContext } from 'react-hook-form';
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
import { displayDigits } from '../../lib/digits';
import { API_BASE, http } from '../../lib/http';
import type { ApiItem } from '../../types/api';
import type { ContentFieldData, ContentFieldMapData } from '../../types/generated';
import type { EntryFormValues } from './form';
import { readPlace, writePlace, type Place } from './place';

const ZOOM = { far: 13, near: 16, max: 18 };

/** Drawn here: Leaflet's own pin is a picture whose address a build would break. */
const PIN = L.divIcon({
    className: '',
    html: '<svg viewBox="0 0 24 32" width="36" height="48" aria-hidden="true"><path d="M12 1a11 11 0 0 0-11 11c0 7.5 11 19 11 19s11-11.5 11-19A11 11 0 0 0 12 1Z" fill="#c2185b" stroke="#fff" stroke-width="1.5"/><circle cx="12" cy="12" r="4" fill="#fff"/></svg>',
    iconSize: [36, 48],
    iconAnchor: [18, 47],
});

type Lookup = 'idle' | 'loading' | 'found' | 'partly' | 'nothing';

/**
 * Picks the place of a text field on a map (ADR 0024): a click puts the pin, which can also be
 * dragged. The texts known about the place (a street) are shown to be corrected, and go into
 * their own fields together with it. Loaded when it is first opened, because of the map library.
 */
export default function PlaceDialog({
    field,
    map,
    fields,
    type,
    locale,
    onClose,
}: {
    field: ContentFieldData;
    map: ContentFieldMapData;
    fields: readonly ContentFieldData[];
    /** The entry's content type and language. */
    type: string;
    locale: string | undefined;
    onClose: () => void;
}) {
    const { t, i18n } = useTranslation();
    const { getValues, setValue } = useFormContext<EntryFormValues>();
    const id = useId();
    const [place, setPlace] = useState(() => readPlace(getValues(`fields.${field.name}`)));
    const [texts, setTexts] = useState<Record<string, string>>(() =>
        Object.fromEntries(
            map.fills.map((name) => {
                const value: unknown = getValues(`fields.${name}`);
                return [name, typeof value === 'string' ? value : ''];
            }),
        ),
    );
    const [lookup, setLookup] = useState<Lookup>('idle');
    const request = useRef<AbortController | null>(null);
    const filled = map.fills.flatMap((name) => fields.find((other) => other.name === name) ?? []);

    useEffect(() => () => request.current?.abort(), []);

    const describe = async (at: Place) => {
        request.current?.abort();
        if (map.fills.length === 0) {
            return;
        }
        const current = new AbortController();
        request.current = current;
        setLookup('loading');
        let values: Record<string, string> = {};
        try {
            const response = await http.get<ApiItem<{ values: Record<string, string> }>>(
                `${API_BASE}/content-types/${type}/fields/${field.name}/place`,
                { params: { ...at, locale }, signal: current.signal },
            );
            values = response.data.data.values;
        } catch {
            // The address is only a help: without it the person types it.
        }
        if (current.signal.aborted) {
            return;
        }
        setTexts((before) => ({ ...before, ...values }));
        const count = map.fills.filter((name) => values[name] !== undefined).length;
        setLookup(count === 0 ? 'nothing' : count < map.fills.length ? 'partly' : 'found');
    };

    const pick = (at: Place) => {
        setPlace(at);
        void describe(at);
    };

    const save = () => {
        if (place === null) {
            return;
        }
        const options = { shouldDirty: true, shouldTouch: true, shouldValidate: true };
        setValue(`fields.${field.name}`, writePlace(place), options);
        for (const [name, text] of Object.entries(texts)) {
            setValue(`fields.${name}`, text.trim(), options);
        }
        onClose();
    };

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-h-[calc(100dvh-1rem)] max-w-3xl overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>{t('editor.place.title')}</DialogTitle>
                    <DialogDescription>{t('editor.place.description')}</DialogDescription>
                </DialogHeader>
                <div>
                    <PlaceMap map={map} start={place} onPick={pick} />
                    <p className="mt-1 text-xs text-muted-foreground">
                        {map.credit_url === null ? (
                            map.credit
                        ) : (
                            <a
                                href={map.credit_url}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="underline"
                            >
                                {map.credit}
                            </a>
                        )}
                    </p>
                </div>
                {filled.length > 0 && (
                    <div className="grid gap-4 sm:grid-cols-2">
                        {filled.map((other) => (
                            <div key={other.name} className="space-y-1.5">
                                <label
                                    htmlFor={`${id}-${other.name}`}
                                    className="block text-sm font-medium"
                                >
                                    {other.label}
                                </label>
                                <Input
                                    id={`${id}-${other.name}`}
                                    dir="auto"
                                    maxLength={other.max ?? undefined}
                                    value={texts[other.name] ?? ''}
                                    onChange={(event) =>
                                        setTexts((before) => ({
                                            ...before,
                                            [other.name]: event.target.value,
                                        }))
                                    }
                                />
                            </div>
                        ))}
                    </div>
                )}
                <p role="status" className="min-h-5 text-sm text-muted-foreground">
                    {place === null
                        ? t('editor.place.none')
                        : lookup === 'idle'
                          ? null
                          : t(`editor.place.${lookup}`)}
                    {place !== null && (
                        <bdi dir="ltr" className="ms-2">
                            {displayDigits(writePlace(place), i18n.language)}
                        </bdi>
                    )}
                </p>
                <DialogFooter>
                    <Button variant="outline" onClick={onClose}>
                        {t('editor.cancel')}
                    </Button>
                    <Button onClick={save} disabled={place === null || lookup === 'loading'}>
                        {t('editor.place.save')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

/** The map itself. Leaflet owns what is inside the box; React only makes and removes it. */
function PlaceMap({
    map,
    start,
    onPick,
}: {
    map: ContentFieldMapData;
    start: Place | null;
    onPick: (place: Place) => void;
}) {
    const { t } = useTranslation();
    const box = useRef<HTMLDivElement>(null);
    const [broken, setBroken] = useState(false);
    const picked = useEffectEvent((at: L.LatLng) => {
        // A map dragged around the world counts on past 180 degrees.
        const { lat, lng } = at.wrap();
        onPick({ latitude: lat, longitude: lng });
    });
    const create = useEffectEvent((element: HTMLDivElement) => {
        const leaflet = L.map(element, { attributionControl: false, zoomControl: false }).setView(
            start === null ? [map.latitude, map.longitude] : [start.latitude, start.longitude],
            start === null ? ZOOM.far : ZOOM.near,
        );
        L.control
            .zoom({
                zoomInTitle: t('editor.place.zoomIn'),
                zoomOutTitle: t('editor.place.zoomOut'),
            })
            .addTo(leaflet);
        L.tileLayer(map.tiles, { maxZoom: ZOOM.max })
            .on('tileerror', () => setBroken(true))
            .on('tileload', () => setBroken(false))
            .addTo(leaflet);

        let pin: L.Marker | null = null;
        const put = (at: L.LatLngExpression) => {
            if (pin !== null) {
                pin.setLatLng(at);
                return;
            }
            pin = L.marker(at, { icon: PIN, draggable: true, keyboard: false }).addTo(leaflet);
            pin.on('dragend', () => pin !== null && picked(pin.getLatLng()));
        };
        if (start !== null) {
            put([start.latitude, start.longitude]);
        }
        leaflet.on('click', (event) => {
            put(event.latlng);
            picked(event.latlng);
        });
        // By keyboard: the arrows move the map and Enter puts the pin in its middle.
        leaflet.on('keydown', ({ originalEvent }) => {
            if (originalEvent.key === 'Enter' && originalEvent.target === element) {
                originalEvent.preventDefault();
                put(leaflet.getCenter());
                picked(leaflet.getCenter());
            }
        });
        // The dialog grows while it opens, and the map must know its final size.
        const size = new ResizeObserver(() => leaflet.invalidateSize());
        size.observe(element);

        return () => {
            size.disconnect();
            leaflet.remove();
        };
    });

    useEffect(() => (box.current === null ? undefined : create(box.current)), []);

    return (
        <>
            {/* Its own stacking order, so Leaflet's high layers stay under the dialog's buttons. */}
            <div
                ref={box}
                dir="ltr"
                role="application"
                aria-label={t('editor.place.map')}
                className="isolate h-[min(24rem,45dvh)] w-full rounded-lg border focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
            />
            {broken && (
                <p role="alert" className="mt-2 text-sm text-warning-foreground">
                    {t('editor.place.broken')}
                </p>
            )}
        </>
    );
}
