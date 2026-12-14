export type MaintenanceStatus =
    | 'scheduled'
    | 'in_progress'
    | 'completed'
    | 'cancelled';

export type Maintenance = {
    id: number;
    title: string;
    description: string;
    status: MaintenanceStatus;
    scheduled_start: string;
    estimated_end: string;
    started_at: string | null;
    completed_at: string | null;
    cancelled_at: string | null;
};

export type UpcomingMaintenance = Pick<
    Maintenance,
    'id' | 'title' | 'status' | 'scheduled_start' | 'estimated_end'
> & {
    system: { id: number; name: string };
};
