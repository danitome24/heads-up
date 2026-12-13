export type System = {
    id: number;
    name: string;
    description: string | null;
};

export type SystemListItem = System & {
    members_count: number;
};

export type Member = {
    id: number;
    name: string;
    email: string;
};
