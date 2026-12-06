import { useEffect, useState } from 'react';

/** True while the screen matches a CSS media query, such as `(min-width: 1280px)`. */
export function useMediaQuery(query: string): boolean {
    const [matches, setMatches] = useState(
        () => typeof window.matchMedia === 'function' && window.matchMedia(query).matches,
    );

    useEffect(() => {
        if (typeof window.matchMedia !== 'function') {
            return;
        }
        const list = window.matchMedia(query);
        const update = () => setMatches(list.matches);
        update();
        list.addEventListener('change', update);
        return () => list.removeEventListener('change', update);
    }, [query]);

    return matches;
}
