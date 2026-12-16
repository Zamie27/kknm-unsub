export type PeranPengguna = 'admin' | 'dpl' | 'mahasiswa';

export type CustomRole = {
    id: number;
    name: PeranPengguna;
    display_name: string;
};

export type PoskoRingkas = {
    id: number;
    nama_posko: string;
    desa?: string | null;
    kecamatan?: string | null;
};

export type DivisionRingkas = {
    id: number;
    name: string;
};

export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    npm_or_nidn?: string | null;
    custom_role_id?: number | null;
    posko_id?: number | null;
    division_id?: number | null;
    is_verified?: boolean;
    device_id?: string | null;
    custom_role?: CustomRole | null;
    posko?: PoskoRingkas | null;
    division?: DivisionRingkas | null;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
    peran: PeranPengguna | null;
    punyaPasskey: boolean;
};

export type FlashMessage = {
    sukses?: string | null;
    galat?: string | null;
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};
