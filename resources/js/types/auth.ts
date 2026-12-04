export type User = {
    id: number;
    name: string;
    surname: string;
    patronymic?: string;
    phone?: string;
    email: string;
    role_name: string;
    avatar_path?: string;
};

export type Auth = {
    user: User | null;
    canOrder: boolean;
    canAccessStaffPanel: boolean;
};
