import { Link } from '@tanstack/react-router';
import type { CurrentUserData } from '../../types/generated';
import { visibleNav } from './nav';

export function Sidebar({ user }: { user: CurrentUserData }) {
    const groups = visibleNav(user);

    return (
        <nav
            aria-label="منوی اصلی"
            className="w-60 shrink-0 border-e bg-card p-4 text-card-foreground"
        >
            <p className="mb-6 text-lg font-bold">والنات</p>
            {groups.map((group) => (
                <div key={group.label} className="mb-4">
                    <p className="mb-1 px-2 text-xs text-muted-foreground">{group.label}</p>
                    <ul>
                        {group.items.map((item) => (
                            <li key={item.to}>
                                <Link
                                    to={item.to}
                                    activeOptions={{ exact: item.to === '/' }}
                                    className="block rounded-md px-2 py-1.5 hover:bg-accent hover:text-accent-foreground"
                                    activeProps={{
                                        className: 'bg-accent font-semibold text-accent-foreground',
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
