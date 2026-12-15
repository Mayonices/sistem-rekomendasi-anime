import { router } from '@inertiajs/react';
import { useEffect } from 'react';

type Surface = 'dashboard' | 'recommendations';

const partialProps: Record<Surface, string[]> = {
    dashboard: [
        'recommendations',
        'suggestions',
        'genrePicks',
        'newInCatalog',
        'refreshPending',
    ],
    recommendations: ['recommendations', 'refreshPending'],
};

/**
 * Refreshes only the current user's Inertia page while THEIR queue job is pending.
 * No recomputation or polling occurs when pending=false. It does not touch Admin.
 */
export default function useRecommendationRefreshV14(
    pending: boolean,
    surface: Surface,
): void {
    useEffect(() => {
        if (!pending) return;

        let inFlight = false;
        let alive = true;
        const timer = window.setInterval(() => {
            if (!alive || inFlight || document.visibilityState !== 'visible')
                return;
            inFlight = true;
            router.reload({
                only: partialProps[surface],
                onFinish: () => {
                    inFlight = false;
                },
            });
        }, 5000);

        return () => {
            alive = false;
            window.clearInterval(timer);
        };
    }, [pending, surface]);
}
