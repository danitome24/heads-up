export type IncidentStatus = 'open' | 'resolved';

export type Person = {
    id: number;
    name: string;
};

export type IncidentUpdate = {
    id: number;
    message: string;
    created_at: string;
    author: Person | null;
};

export type Incident = {
    id: number;
    title: string;
    description: string;
    status: IncidentStatus;
    closing_message: string | null;
    created_at: string;
    resolved_at: string | null;
    author: Person | null;
    resolved_by: Person | null;
    updates: IncidentUpdate[];
};

export type PastIncident = {
    id: number;
    title: string;
    created_at: string;
    resolved_at: string;
};

export type FeedIncident = {
    id: number;
    title: string;
    description: string;
    created_at: string;
    updates_count: number;
    latest_update: { message: string; created_at: string } | null;
    can_manage: boolean;
    system: { id: number; name: string };
};
