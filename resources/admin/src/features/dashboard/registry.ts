import type { ComponentType } from 'react';

/** What every dashboard card component receives: its own data, as the server sent it. */
export type DashboardWidgetProps<T> = { data: T };

const widgets = new Map<string, ComponentType<DashboardWidgetProps<never>>>();

/**
 * Registers the React component for a dashboard card (task 1.21, docs/06). `key` is the key of the
 * server-side `DashboardWidget`; the server only sends cards the user may see, so a component
 * needs no permission check of its own. A card whose key has no component is not drawn.
 */
export function registerDashboardWidget<T>(
    key: string,
    component: ComponentType<DashboardWidgetProps<T>>,
): void {
    widgets.set(key, component as ComponentType<DashboardWidgetProps<never>>);
}

export function dashboardWidget(
    key: string,
): ComponentType<DashboardWidgetProps<never>> | undefined {
    return widgets.get(key);
}
