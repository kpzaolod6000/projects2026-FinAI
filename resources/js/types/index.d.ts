export interface User {
    id: number;
    name: string;
    email: string;
    email_verified_at?: string;
    tenant_id?: string;
}

export interface DocumentResource {
    id: string;
    original_name: string;
    type: string;
    status: string;
    uploaded_at: string;
}

export interface AnomalyReportResource {
    id: string;
    type: string;
    description: string;
    confidence: number;
    detected_at: string;
}

export type PageProps<
    T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
    auth: {
        user: User;
    };
};
