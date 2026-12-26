export type UserSettings = {
    permissionsOnboardedAt?: string;
    pwaInstalledAt?: string;
    [key: string]: unknown;
};

export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    twoFactorEnabled?: boolean;
    can_view_ai_usage?: boolean;
    created_at: string;
    updated_at: string;
    settings?: UserSettings | null;
    [key: string]: unknown;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
