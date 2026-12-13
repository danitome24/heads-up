export type System = {
    id: number;
    name: string;
    description: string | null;
};

export type SystemListItem = System & {
    members_count: number;
    is_member: boolean;
    is_subscribed: boolean;
};

export type SystemReference = Pick<System, 'id' | 'name'>;

export type Member = {
    id: number;
    name: string;
    email: string;
};
