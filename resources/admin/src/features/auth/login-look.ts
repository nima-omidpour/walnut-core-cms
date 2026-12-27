import type { CSSProperties } from 'react';

/** How the sign-in pages look, from the admin shell's `<meta name="walnut-login">` (LoginPage.php). */
export type LoginLook = {
    title: string | null;
    text: string | null;
    logo: { url: string; width: number | null; height: number | null } | null;
    background: { url: string; srcset: string | null } | null;
    accent: string | null;
    sharp: boolean;
    dark: boolean;
};

const PLAIN: LoginLook = {
    title: null,
    text: null,
    logo: null,
    background: null,
    accent: null,
    sharp: false,
    dark: false,
};

/** The plain look when the page has none (tests, or a shell from an older build). */
export function loginLook(): LoginLook {
    const content = document.querySelector<HTMLMetaElement>('meta[name="walnut-login"]')?.content;
    if (content === undefined || content === '') {
        return PLAIN;
    }
    try {
        return { ...PLAIN, ...(JSON.parse(content) as Partial<LoginLook>) };
    } catch {
        return PLAIN;
    }
}

function channel(value: number): number {
    const share = value / 255;
    return share <= 0.04045 ? share / 12.92 : ((share + 0.055) / 1.055) ** 2.4;
}

/** Near-black or white, whichever is easier to read on the colour (WCAG contrast). */
export function textOn(hex: string): string {
    const [red = 0, green = 0, blue = 0] = [1, 3, 5].map((at) =>
        channel(parseInt(hex.slice(at, at + 2), 16)),
    );
    const light = 0.2126 * red + 0.7152 * green + 0.0722 * blue;
    return (light + 0.05) / 0.055 > 1.05 / (light + 0.05) ? '#0c0c0e' : '#ffffff';
}

/** The look as overrides of the admin's design tokens, for these pages only. */
export function lookStyle(look: LoginLook): CSSProperties {
    return {
        ...(look.accent !== null && {
            '--primary': look.accent,
            '--primary-foreground': textOn(look.accent),
            // Any accent may be too faint for a focus ring; the text colour never is.
            '--ring': 'var(--foreground)',
        }),
        ...(look.sharp && { '--radius': '0px' }),
        ...(look.dark && { colorScheme: 'dark' }),
    };
}
