export interface AuthUser {
    id: number | string;
    username: string;
    nama: string;
    level: 'Admin' | 'Peserta' | string;
}

export interface FlashMessages {
    success: string | null;
    error: string | null;
}

export interface SharedPageProps {
    auth: {
        user: AuthUser | null;
    };
    flash: FlashMessages;
    [key: string]: unknown;
}
