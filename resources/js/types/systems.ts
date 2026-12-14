export type System = {
    id: number;
    name: string;
    description: string | null;
};

export type SystemStatus = 'operational' | 'under_maintenance' | 'incident';

export type SystemWithStatus = System & {
    status: SystemStatus;
};

export type SystemOverview = SystemWithStatus & {
    is_member: boolean;
    is_subscribed: boolean;
};

export type SystemListItem = SystemOverview & {
    members_count: number;
};

export type SystemReference = Pick<System, 'id' | 'name'>;

export type Member = {
    id: number;
    name: string;
    email: string;
};
