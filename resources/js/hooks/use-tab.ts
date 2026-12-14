import { useCallback, useState } from 'react';

/**
 * The selected tab of a page, kept in the URL (`?tab=`) and in the session, so it survives
 * reloads and the redirects after submitting a form inside the tab.
 */
export function useTab<T extends string>(
    storageKey: string,
    values: readonly T[],
    fallback: T,
): [T, (value: T) => void] {
    const [tab, setTabState] = useState<T>(() => {
        if (typeof window === 'undefined') {
            return fallback;
        }

        const fromUrl = new URLSearchParams(window.location.search).get('tab');
        const stored = fromUrl ?? window.sessionStorage.getItem(storageKey);

        return values.includes(stored as T) ? (stored as T) : fallback;
    });

    const setTab = useCallback(
        (value: T) => {
            setTabState(value);
            window.sessionStorage.setItem(storageKey, value);

            const url = new URL(window.location.href);
            url.searchParams.set('tab', value);
            window.history.replaceState(window.history.state, '', url);
        },
        [storageKey],
    );

    return [values.includes(tab) ? tab : fallback, setTab];
}
