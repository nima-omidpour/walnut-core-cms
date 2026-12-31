import { useTranslation } from 'react-i18next';
import { Checkbox } from '../../components/ui/checkbox';
import type { PermissionGroup } from '../users/api';
import { permissionLabel } from './labels';

export type PermissionMatrixProps = {
    groups: PermissionGroup[];
    value: string[];
    onChange: (permissions: string[]) => void;
    disabled?: boolean;
    id?: string;
    'aria-invalid'?: boolean;
    'aria-describedby'?: string;
};

/**
 * Every permission, grouped by module. Each module has a box that selects or clears all of its
 * permissions. A module without permissions of its own is left out. The value is always a sorted, unique list of permission names (what the API stores).
 */
export function PermissionMatrix({
    groups,
    value,
    onChange,
    disabled = false,
    id,
    ...aria
}: PermissionMatrixProps) {
    const { t } = useTranslation();
    const selected = new Set(value);

    function toggle(name: string) {
        const next = new Set(selected);
        if (next.has(name)) {
            next.delete(name);
        } else {
            next.add(name);
        }
        onChange([...next].sort());
    }

    function toggleModule(group: PermissionGroup) {
        const next = new Set(selected);
        const allChecked = group.permissions.every((name) => next.has(name));
        for (const name of group.permissions) {
            if (allChecked) {
                next.delete(name);
            } else {
                next.add(name);
            }
        }
        onChange([...next].sort());
    }

    return (
        <div id={id} className="space-y-3" {...aria}>
            {groups
                .filter((group) => group.permissions.length > 0)
                .map((group) => {
                    const count = group.permissions.filter((name) => selected.has(name)).length;
                    const all = count === group.permissions.length;
                    // The API names groups "Users", "Content"...; translation keys are lower-case.
                    const moduleLabel = t(`permissions.modules.${group.module.toLowerCase()}`, {
                        defaultValue: group.module,
                    });

                    return (
                        <fieldset
                            key={group.module}
                            className="rounded-md border p-3"
                            disabled={disabled}
                        >
                            <legend className="px-1">
                                <label className="flex min-h-9 items-center gap-2 text-sm font-medium">
                                    <Checkbox
                                        checked={all}
                                        indeterminate={count > 0 && !all}
                                        disabled={disabled}
                                        onChange={() => toggleModule(group)}
                                    />
                                    {moduleLabel}
                                    <span className="text-xs font-normal text-muted-foreground">
                                        {t('roles.count', { count: group.permissions.length })}
                                    </span>
                                </label>
                            </legend>
                            <div className="mt-1 grid grid-cols-1 gap-x-2 sm:grid-cols-2">
                                {group.permissions.map((name) => (
                                    <label
                                        key={name}
                                        className="flex min-h-9 items-center gap-2 text-sm"
                                    >
                                        <Checkbox
                                            checked={selected.has(name)}
                                            disabled={disabled}
                                            onChange={() => toggle(name)}
                                        />
                                        <span title={name}>{permissionLabel(name, t)}</span>
                                    </label>
                                ))}
                            </div>
                        </fieldset>
                    );
                })}
        </div>
    );
}
