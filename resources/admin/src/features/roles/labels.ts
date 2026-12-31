import type { TFunction } from 'i18next';

/** The system roles' stored names (DefaultRoles.php) and their translation keys. */
const SYSTEM_ROLES = new Map([
    ['Super Admin', 'superAdmin'],
    ['Admin', 'admin'],
    ['Editor', 'editor'],
    ['Author', 'author'],
]);

/** A role's name for display: the system roles in the UI language, any other name as it was typed. */
export function roleLabel(name: string, t: TFunction): string {
    const key = SYSTEM_ROLES.get(name);
    return key === undefined ? name : t(`roles.names.${key}`);
}

/** What a permission allows, in words. A module's permission without a text shows its name. */
export function permissionLabel(name: string, t: TFunction): string {
    return t(`permissions.names.${name}`, { defaultValue: name });
}
