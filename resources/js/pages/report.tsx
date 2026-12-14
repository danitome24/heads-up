import { Head, Link } from '@inertiajs/react';
import { CalendarClock, CircleAlert, Server } from 'lucide-react';
import { useState } from 'react';
import MaintenanceController from '@/actions/App/Http/Controllers/MaintenanceController';
import EmptyState from '@/components/empty-state';
import MaintenanceForm from '@/components/maintenance-form';
import PublishIncidentForm from '@/components/publish-incident-form';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { cn } from '@/lib/utils';
import { create, index } from '@/routes/systems';
import { show as showIncident } from '@/routes/systems/incidents';

type ReportType = 'incident' | 'maintenance';

type ReportableSystem = {
    id: number;
    name: string;
    open_incident_id: number | null;
};

const types = [
    {
        value: 'incident' as const,
        icon: CircleAlert,
        title: 'Incident',
        text: 'Something is broken right now.',
        accent: 'text-red-600 dark:text-red-400',
        selected: 'border-red-500 ring-2 ring-red-500/20',
    },
    {
        value: 'maintenance' as const,
        icon: CalendarClock,
        title: 'Maintenance',
        text: 'Planned work, announced in advance.',
        accent: 'text-sky-600 dark:text-sky-400',
        selected: 'border-sky-500 ring-2 ring-sky-500/20',
    },
];

function Step({
    number,
    title,
    children,
}: {
    number: number;
    title: string;
    children: React.ReactNode;
}) {
    return (
        <section className="grid gap-4 sm:grid-cols-[2rem_1fr]">
            <span className="flex size-7 items-center justify-center rounded-full border text-xs font-semibold tabular-nums">
                {number}
            </span>
            <div className="min-w-0 space-y-4">
                <h2 className="pt-0.5 font-medium">{title}</h2>
                {children}
            </div>
        </section>
    );
}

export default function Report({
    systems,
    type: initialType,
    selectedSystemId,
}: {
    systems: ReportableSystem[];
    type: ReportType | null;
    selectedSystemId: number | null;
}) {
    const [type, setType] = useState<ReportType | null>(initialType);
    const [systemId, setSystemId] = useState<number | null>(
        selectedSystemId ?? (systems.length === 1 ? systems[0].id : null),
    );
    const system = systems.find((s) => s.id === systemId) ?? null;

    return (
        <>
            <Head title="Report" />
            <div className="mx-auto flex max-w-2xl flex-col gap-10">
                <header className="space-y-1">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Report
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Publish an incident or a maintenance. The system's
                        members and subscribers, and the people of the systems
                        subscribed to it, are emailed.
                    </p>
                </header>

                {systems.length === 0 ? (
                    <EmptyState
                        icon={Server}
                        title="Only a system's members can report on it"
                        actions={
                            <>
                                <Button asChild>
                                    <Link href={create()}>Create a system</Link>
                                </Button>
                                <Button variant="outline" asChild>
                                    <Link href={index()}>Browse systems</Link>
                                </Button>
                            </>
                        }
                    >
                        You are not a member of any system yet. Create one to
                        become its first member, or ask a member of an existing
                        system to add you.
                    </EmptyState>
                ) : (
                    <>
                        <Step number={1} title="What is it?">
                            <div className="grid gap-3 sm:grid-cols-2">
                                {types.map((option) => (
                                    <button
                                        key={option.value}
                                        type="button"
                                        aria-pressed={type === option.value}
                                        onClick={() => setType(option.value)}
                                        className={cn(
                                            'flex items-start gap-3 rounded-xl border p-4 text-left transition-colors hover:bg-muted/50',
                                            type === option.value &&
                                                option.selected,
                                        )}
                                    >
                                        <option.icon
                                            className={cn(
                                                'mt-0.5 size-5 shrink-0',
                                                option.accent,
                                            )}
                                        />
                                        <span>
                                            <span className="block font-medium">
                                                {option.title}
                                            </span>
                                            <span className="text-sm text-muted-foreground">
                                                {option.text}
                                            </span>
                                        </span>
                                    </button>
                                ))}
                            </div>
                        </Step>

                        <Step number={2} title="On which system?">
                            <div className="grid max-w-sm gap-2">
                                <Label
                                    htmlFor="report-system"
                                    className="sr-only"
                                >
                                    System
                                </Label>
                                <Select
                                    value={systemId ? String(systemId) : ''}
                                    onValueChange={(value) =>
                                        setSystemId(Number(value))
                                    }
                                >
                                    <SelectTrigger
                                        id="report-system"
                                        className="w-full"
                                    >
                                        <SelectValue placeholder="Choose one of your systems" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {systems.map((s) => (
                                            <SelectItem
                                                key={s.id}
                                                value={String(s.id)}
                                            >
                                                {s.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <p className="text-xs text-muted-foreground">
                                    Only the systems you are a member of.
                                </p>
                            </div>
                        </Step>

                        <Step number={3} title="Details">
                            {!type || !system ? (
                                <p className="text-sm text-muted-foreground">
                                    Choose what it is and on which system first.
                                </p>
                            ) : type === 'incident' ? (
                                system.open_incident_id ? (
                                    <div className="space-y-3 rounded-xl border border-red-200 p-4 dark:border-red-900/60">
                                        <p className="text-sm">
                                            {system.name} already has an open
                                            incident. A system has at most one:
                                            add an update to it instead.
                                        </p>
                                        <Button variant="outline" asChild>
                                            <Link
                                                href={showIncident({
                                                    system: system.id,
                                                    incident:
                                                        system.open_incident_id,
                                                })}
                                            >
                                                Go to the open incident
                                            </Link>
                                        </Button>
                                    </div>
                                ) : (
                                    <PublishIncidentForm
                                        key={system.id}
                                        system={{
                                            id: system.id,
                                            name: system.name,
                                            description: null,
                                        }}
                                    />
                                )
                            ) : (
                                <MaintenanceForm
                                    key={system.id}
                                    action={MaintenanceController.store.form({
                                        system: system.id,
                                    })}
                                    submitLabel="Schedule maintenance"
                                />
                            )}
                        </Step>
                    </>
                )}
            </div>
        </>
    );
}
