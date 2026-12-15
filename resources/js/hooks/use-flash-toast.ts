import { router } from '@inertiajs/react';
import { useEffect } from 'react';
import { toast } from 'sonner';
import type { FlashToast } from '@/types/ui';

export function useFlashToast(): void {
    useEffect(() => {
        return router.on('flash', (event) => {
            const flash = (event as CustomEvent).detail?.flash;
            const data = flash?.toast as FlashToast | undefined;

            if (!data) {
                return;
            }

            // A toast that tells the customer the order continues
            // elsewhere should hand them the door, not describe it.
            // `router.visit`, so the trip stays an Inertia one and the
            // page does not reload under the toast.
            toast[data.type](data.message, {
                action: data.action
                    ? {
                          label: data.action.label,
                          onClick: () => router.visit(data.action!.href),
                      }
                    : undefined,
            });
        });
    }, []);
}
