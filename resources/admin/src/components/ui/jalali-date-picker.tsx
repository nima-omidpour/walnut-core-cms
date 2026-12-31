import { CalendarDays, ChevronLeft, ChevronRight } from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { displayDigits } from '../../lib/digits';
import {
    DISPLAY_TIME_ZONE,
    formatJalali,
    jalaliMonthGrid,
    jalaliParts,
    jalaliToInstant,
    parseJalaliText,
    shiftJalaliMonth,
    withTimeOfDay,
} from '../../lib/jalali';
import { cn } from '../../lib/utils';
import { useDirection } from '../direction-provider';
import { Button } from './button';
import { Input } from './input';
import { Popover, PopoverContent, PopoverTrigger } from './popover';

export type JalaliDatePickerProps = {
    /** An ISO 8601 UTC timestamp, or null for no date. */
    value: string | null;
    /** Called with an ISO 8601 UTC timestamp (the start of the picked Jalali day in Tehran), or null. */
    onChange: (value: string | null) => void;
    id?: string;
    'aria-label'?: string;
    disabled?: boolean;
    timeZone?: string;
};

/**
 * A Jalali date field: type `1404/01/01` (any digit set) or pick from the calendar. The value
 * going in and out is UTC; the Jalali calendar and the display timezone are only for the person.
 * When the value already has a time, picking another day keeps that time.
 */
export function JalaliDatePicker({
    value,
    onChange,
    id,
    'aria-label': ariaLabel,
    disabled = false,
    timeZone = DISPLAY_TIME_ZONE,
}: JalaliDatePickerProps) {
    const { t, i18n } = useTranslation();
    const { dir } = useDirection();
    const lang = i18n.language;
    const current = value === null ? null : new Date(value);
    const zone = { timeZone };

    const shown = (date: Date | null) =>
        date === null ? '' : displayDigits(formatJalali(date, zone), lang);

    const [draft, setDraft] = useState<string | null>(null);
    const [open, setOpen] = useState(false);
    const [view, setView] = useState(() => viewFor(current, timeZone));

    const months = t('datePicker.months', { returnObjects: true }) as string[];
    const weekdays = t('datePicker.weekdays', { returnObjects: true }) as string[];
    const grid = jalaliMonthGrid(view.year, view.month, zone);
    const selected = current === null ? null : jalaliParts(current, zone);
    const today = jalaliParts(new Date(), zone);

    function commit(text: string) {
        setDraft(null);
        if (text.trim() === '') {
            onChange(null);
            return;
        }
        const day = parseJalaliText(text, zone);
        // Not a real date: drop the draft and show the last good value again.
        if (day !== null) {
            onChange(withTimeOfDay(day, current, zone).toISOString());
        }
    }

    function pick(day: number) {
        const start = jalaliToInstant({ year: view.year, month: view.month, day }, zone);
        if (start !== null) {
            onChange(withTimeOfDay(start, current, zone).toISOString());
        }
        setOpen(false);
    }

    // "Previous" points toward where the text starts: right in RTL, left in LTR.
    const Previous = dir === 'rtl' ? ChevronRight : ChevronLeft;
    const Next = dir === 'rtl' ? ChevronLeft : ChevronRight;

    return (
        <div className="flex items-center gap-2">
            <Input
                id={id}
                aria-label={ariaLabel}
                disabled={disabled}
                dir="ltr"
                className="min-w-0 text-start"
                placeholder={displayDigits('1404/01/01', lang)}
                inputMode="numeric"
                value={draft ?? shown(current)}
                onChange={(event) => setDraft(event.target.value)}
                onBlur={(event) => commit(event.target.value)}
                onKeyDown={(event) => {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        commit(event.currentTarget.value);
                    }
                }}
            />
            <Popover
                open={open}
                onOpenChange={(isOpen) => {
                    if (isOpen) {
                        setView(viewFor(current, timeZone));
                    }
                    setOpen(isOpen);
                }}
            >
                <PopoverTrigger asChild>
                    <Button
                        variant="outline"
                        size="icon"
                        className="shrink-0"
                        disabled={disabled}
                        aria-label={t('datePicker.open')}
                    >
                        <CalendarDays className="size-4" aria-hidden="true" />
                    </Button>
                </PopoverTrigger>
                <PopoverContent aria-label={t('datePicker.placeholder')} className="w-72">
                    <div className="mb-2 flex items-center justify-between">
                        <Button
                            variant="ghost"
                            size="icon"
                            aria-label={t('datePicker.previousMonth')}
                            onClick={() => setView(shiftJalaliMonth(view, -1))}
                        >
                            <Previous className="size-4" aria-hidden="true" />
                        </Button>
                        <span className="text-sm font-medium" aria-live="polite">
                            {months[view.month - 1]} {displayDigits(view.year, lang)}
                        </span>
                        <Button
                            variant="ghost"
                            size="icon"
                            aria-label={t('datePicker.nextMonth')}
                            onClick={() => setView(shiftJalaliMonth(view, 1))}
                        >
                            <Next className="size-4" aria-hidden="true" />
                        </Button>
                    </div>
                    <div className="grid grid-cols-7 gap-1 text-center text-xs text-muted-foreground">
                        {weekdays.map((weekday) => (
                            <span key={weekday} className="py-1">
                                {weekday}
                            </span>
                        ))}
                    </div>
                    <div className="grid grid-cols-7 gap-1">
                        {grid.flat().map((day, index) =>
                            day === null ? (
                                <span key={`blank-${index}`} />
                            ) : (
                                <button
                                    key={day}
                                    type="button"
                                    onClick={() => pick(day)}
                                    aria-label={`${displayDigits(day, lang)} ${months[view.month - 1]} ${displayDigits(view.year, lang)}`}
                                    aria-pressed={isSame(selected, view, day)}
                                    className={cn(
                                        'size-8 rounded-md text-sm hover:bg-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                                        isSame(today, view, day) && 'border border-input',
                                        isSame(selected, view, day) &&
                                            'bg-primary text-primary-foreground hover:bg-primary',
                                    )}
                                >
                                    {displayDigits(day, lang)}
                                </button>
                            ),
                        )}
                    </div>
                </PopoverContent>
            </Popover>
            {current !== null && !disabled && (
                <Button variant="ghost" size="sm" onClick={() => onChange(null)}>
                    {t('datePicker.clear')}
                </Button>
            )}
        </div>
    );
}

function viewFor(date: Date | null, timeZone: string) {
    const parts = jalaliParts(date ?? new Date(), { timeZone });
    return { year: parts.year, month: parts.month };
}

function isSame(
    parts: { year: number; month: number; day: number } | null,
    view: { year: number; month: number },
    day: number,
): boolean {
    return (
        parts !== null &&
        parts.year === view.year &&
        parts.month === view.month &&
        parts.day === day
    );
}
