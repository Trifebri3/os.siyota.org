export interface AuthUser {
    id: number;
    name: string;
    email: string;
    avatar_path: string | null;
    avatar_url?: string | null;
    phone: string | null;
    membership_status: string | null;
    membership_type?: string | null;
    membership_type_label?: string | null;
    member_code: string | null;
    job_title: string | null;
    role: string | null;
    role_label: string | null;
    permissions: string[];
}

export interface OrganizationSummary {
    id: number;
    name: string;
    tagline: string | null;
    logo_path: string | null;
}

export interface ImpersonationAccount {
    id: number;
    name: string;
    email: string;
    role_label: string | null;
}

export interface ImpersonationState {
    active: boolean;
    can_impersonate: boolean;
    impersonator: {
        id: number;
        name: string;
        email: string;
    } | null;
    accounts: ImpersonationAccount[];
}

export interface SharedPageProps {
    auth: {
        user: AuthUser | null;
    };
    impersonation?: ImpersonationState;
    organization: OrganizationSummary | null;
    flash: {
        success?: string | null;
        error?: string | null;
    };
    errors: Record<string, string>;
    [key: string]: unknown;
}

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
}
