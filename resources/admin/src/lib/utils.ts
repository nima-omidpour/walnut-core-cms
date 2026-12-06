import { clsx, type ClassValue } from 'clsx';
import { twMerge } from 'tailwind-merge';

/** Joins class names and lets later Tailwind utilities win over earlier ones. */
export function cn(...inputs: ClassValue[]): string {
    return twMerge(clsx(inputs));
}

/**
 * The `dir` of a text field whose direction follows its content. An empty field has no content,
 * and browsers then treat `dir="auto"` as left to right, which would flip the placeholder. So an
 * empty field gets no `dir` and inherits the page direction; typed text switches to `auto`.
 */
export function autoDir(value: unknown): 'auto' | undefined {
    return typeof value === 'string' && value !== '' ? 'auto' : undefined;
}
