import type { KeyboardEvent } from 'react';

/**
 * Keys of a tab list (WAI-ARIA tabs, manual activation): one Tab stop, the arrows, Home and End
 * move between the tabs, Enter or Space opens one. "Next" follows the reading direction.
 * Each tab needs `tabIndex={active ? 0 : -1}`.
 */
export function onTabListKeyDown(event: KeyboardEvent<HTMLElement>): void {
    const tabs = [...event.currentTarget.querySelectorAll<HTMLElement>('[role="tab"]')];
    const current = tabs.indexOf(event.target as HTMLElement);
    if (current === -1) {
        return;
    }
    const rtl = getComputedStyle(event.currentTarget).direction === 'rtl';
    const next = {
        ArrowRight: rtl ? current - 1 : current + 1,
        ArrowLeft: rtl ? current + 1 : current - 1,
        Home: 0,
        End: tabs.length - 1,
    }[event.key];
    if (next === undefined) {
        return;
    }
    event.preventDefault();
    tabs[(next + tabs.length) % tabs.length]?.focus();
}
