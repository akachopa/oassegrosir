import { usePage } from '@inertiajs/vue3';
import type { SharedProps } from '@/types';

export function useAuth() {
    const page = usePage<SharedProps>();

    const can = (permission: string): boolean => {
        if (page.props.auth.user?.is_platform_admin) {
            return true;
        }

        return page.props.auth.permissions.includes(permission);
    };

    const canAny = (permissions: string[]): boolean => permissions.some(can);

    return {
        user: () => page.props.auth.user,
        can,
        canAny,
    };
}
