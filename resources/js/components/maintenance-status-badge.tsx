import { Badge } from '@/components/ui/badge';
import type { MaintenanceStatus } from '@/types';

const labels: Record<MaintenanceStatus, string> = {
    scheduled: 'Scheduled',
    in_progress: 'In progress',
    completed: 'Completed',
    cancelled: 'Cancelled',
};

export default function MaintenanceStatusBadge({
    status,
}: {
    status: MaintenanceStatus;
}) {
    return (
        <Badge variant={status === 'in_progress' ? 'default' : 'outline'}>
            {labels[status]}
        </Badge>
    );
}
