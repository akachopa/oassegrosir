export interface AuthUser {
    id: string;
    name: string;
    email: string;
    is_platform_admin: boolean;
}

export interface OutletOption {
    id: string;
    name: string;
    code: string;
}

export interface SharedProps {
    app: { name: string };
    auth: {
        user: AuthUser | null;
        permissions: string[];
        roles: string[];
    };
    context: {
        company: { id: string; name: string; currency: string; timezone: string } | null;
        outlet: OutletOption | null;
        outlets: OutletOption[];
    };
    flash: {
        success: string | null;
        error: string | null;
    };
    [key: string]: unknown;
}

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Paginated<T> {
    data: T[];
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
    current_page: number;
    last_page: number;
}
