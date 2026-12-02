import type { RoleUser } from './models';

export type User = {
    id: number;
    nim_nip: string | null;
    name: string;
    email: string;
    role: RoleUser;
    role_label: string;
    jurusan_id: number | null;
    avatar?: string;
    email_verified_at?: string | null;
    created_at?: string;
    updated_at?: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
};
