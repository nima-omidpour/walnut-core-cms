import { Link } from '@tanstack/react-router';
import type { CurrentUserData } from '../../types/generated';
import { visibleNav } from './nav';

export function Sidebar({ user }: { user: CurrentUserData }) {
    const groups = visibleNav(user);

    return (
        <nav aria-label="منوی اصلی" className="bg-surface w-60 shrink-0 border-e border-line p-4">
            <p className="mb-6 text-lg font-bold">والنات</p>
            {groups.map((group) => (
                <div key={group.label} className="mb-4">
                    <p className="text-muted mb-1 px-2 text-xs">{group.label}</p>
                    <ul>
                        {group.items.map((item) => (
                            <li key={item.to}>
                                <Link
                                    to={item.to}
                                    activeOptions={{ exact: item.to === '/' }}
                                    className="block rounded px-2 py-1.5 hover:bg-black/5 dark:hover:bg-white/10"
                                    activeProps={{
                                        className: 'bg-black/10 font-semibold dark:bg-white/15',
                                    }}
                                >
                                    {item.label}
                                </Link>
                            </li>
                        ))}
                    </ul>
                </div>
            ))}
        </nav>
    );
}
