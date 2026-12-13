import { Head, Link, usePage } from '@inertiajs/react';
import { CircleAlert, CircleCheck, Wrench } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import SystemStatusBadge from '@/components/system-status-badge';
import { Button } from '@/components/ui/button';
import UpcomingMaintenances from '@/components/upcoming-maintenances';
import { cn } from '@/lib/utils';
import { dashboard, home, login, register } from '@/routes';
import { show } from '@/routes/systems';
import type { SystemWithStatus, UpcomingMaintenance } from '@/types';

function overall(systems: SystemWithStatus[]) {
    const incidents = systems.filter((s) => s.status === 'incident').length;
    const maintenances = systems.filter(
        (s) => s.status === 'under_maintenance',
    ).length;

    if (incidents > 0) {
        return {
            icon: CircleAlert,
            title:
                incidents === 1
                    ? '1 system has an incident'
                    : `${incidents} systems have an incident`,
            className:
                'border-red-200 bg-red-50 text-red-900 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-100',
        };
    }

    if (maintenances > 0) {
        return {
            icon: Wrench,
            title:
                maintenances === 1
                    ? '1 system is under maintenance'
                    : `${maintenances} systems are under maintenance`,
            className:
                'border-sky-200 bg-sky-50 text-sky-900 dark:border-sky-900/60 dark:bg-sky-950/40 dark:text-sky-100',
        };
    }

    return {
        icon: CircleCheck,
        title: 'All systems operational',
        className:
            'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-100',
    };
}

export default function StatusPage({
    systems,
    upcomingMaintenances,
}: {
    systems: SystemWithStatus[];
    upcomingMaintenances: UpcomingMaintenance[] | null;
}) {
    const { auth, name } = usePage().props;
    const banner = overall(systems);
    const loggedIn = Boolean(auth.user);

    return (
        <>
            <Head title="Status" />
            <div className="min-h-screen bg-background text-foreground">
                <header className="border-b">
                    <div className="mx-auto flex max-w-3xl items-center justify-between gap-4 px-4 py-4">
                        <Link
                            href={home()}
                            className="flex items-center gap-2 font-semibold"
                        >
                            <span className="flex size-8 items-center justify-center rounded-md bg-primary text-primary-foreground">
                                <AppLogoIcon className="size-5 fill-current" />
                            </span>
                            {name}
                        </Link>
                        <nav className="flex items-center gap-2">
                            {loggedIn ? (
                                <Button asChild>
                                    <Link href={dashboard()}>Dashboard</Link>
                                </Button>
                            ) : (
                                <>
                                    <Button variant="ghost" asChild>
                                        <Link href={login()}>Log in</Link>
                                    </Button>
                                    <Button asChild>
                                        <Link href={register()}>Register</Link>
                                    </Button>
                                </>
                            )}
                        </nav>
                    </div>
                </header>

                <main className="mx-auto flex max-w-3xl flex-col gap-10 px-4 py-10">
                    <div
                        className={cn(
                            'flex items-center gap-3 rounded-xl border p-5',
                            banner.className,
                        )}
                    >
                        <banner.icon className="size-6 shrink-0" />
                        <h1 className="text-lg font-semibold">
                            {banner.title}
                        </h1>
                    </div>

                    <section className="flex flex-col gap-3">
                        <h2 className="text-base font-medium">Systems</h2>
                        {systems.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No systems yet.
                            </p>
                        ) : (
                            <ul className="divide-y rounded-xl border">
                                {systems.map((system) => {
                                    const row = (
                                        <>
                                            <div className="min-w-0">
                                                <p className="font-medium">
                                                    {system.name}
                                                </p>
                                                {system.description && (
                                                    <p className="truncate text-sm text-muted-foreground">
                                                        {system.description}
                                                    </p>
                                                )}
                                            </div>
                                            <SystemStatusBadge
                                                status={system.status}
                                            />
                                        </>
                                    );

                                    return (
                                        <li key={system.id}>
                                            {loggedIn ? (
                                                <Link
                                                    href={show(system)}
                                                    className="flex items-center justify-between gap-4 p-4 hover:bg-accent"
                                                >
                                                    {row}
                                                </Link>
                                            ) : (
                                                <div className="flex items-center justify-between gap-4 p-4">
                                                    {row}
                                                </div>
                                            )}
                                        </li>
                                    );
                                })}
                            </ul>
                        )}
                    </section>

                    <section className="flex flex-col gap-3">
                        <h2 className="text-base font-medium">
                            Upcoming maintenances
                        </h2>
                        {upcomingMaintenances === null ? (
                            <p className="text-sm text-muted-foreground">
                                <Link
                                    href={login()}
                                    className="font-medium text-foreground underline underline-offset-4"
                                >
                                    Log in
                                </Link>{' '}
                                to see incidents and upcoming maintenances.
                            </p>
                        ) : (
                            <UpcomingMaintenances
                                maintenances={upcomingMaintenances}
                                emptyMessage="No maintenances scheduled."
                            />
                        )}
                    </section>
                </main>
            </div>
        </>
    );
}
