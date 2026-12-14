import { Head, Link, usePage } from '@inertiajs/react';
import { BellRing, Megaphone, Server } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { home, login, register } from '@/routes';

const steps = [
    {
        icon: Server,
        title: 'Map your systems',
        text: 'Add the services, databases and tools your teams run, and who is a member of each.',
    },
    {
        icon: BellRing,
        title: 'Subscribe to what matters',
        text: 'People subscribe to the systems they want to hear about; systems subscribe to the ones that affect them.',
    },
    {
        icon: Megaphone,
        title: 'Publish, and everyone affected hears',
        text: 'Publish an incident or a maintenance: its members and subscribers, and those of the systems subscribed to it, are emailed.',
    },
];

export default function Welcome() {
    const { name } = usePage().props;

    return (
        <>
            <Head title="Who needs to know?" />
            <div className="flex min-h-screen flex-col bg-background text-foreground">
                <header className="border-b">
                    <div className="mx-auto flex max-w-5xl items-center justify-between gap-4 px-6 py-4">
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
                            <Button variant="ghost" asChild>
                                <Link href={login()}>Log in</Link>
                            </Button>
                            <Button asChild>
                                <Link href={register()}>Register</Link>
                            </Button>
                        </nav>
                    </div>
                </header>

                <main className="mx-auto flex w-full max-w-5xl flex-1 flex-col justify-center gap-16 px-6 py-16">
                    <section className="max-w-2xl space-y-6">
                        <h1 className="text-4xl font-semibold tracking-tight sm:text-5xl">
                            Who needs to know?
                        </h1>
                        <p className="text-lg text-muted-foreground">
                            Publish an incident or a maintenance on a system,
                            and everyone who needs to know hears about it: its
                            team, its subscribers and the systems subscribed to
                            it.
                        </p>
                        <div className="flex flex-wrap gap-3">
                            <Button size="lg" asChild>
                                <Link href={register()}>Get started</Link>
                            </Button>
                            <Button size="lg" variant="outline" asChild>
                                <Link href={login()}>Log in</Link>
                            </Button>
                        </div>
                    </section>

                    <ol className="grid gap-6 md:grid-cols-3">
                        {steps.map((step, index) => (
                            <li
                                key={step.title}
                                className="space-y-3 rounded-xl border p-6"
                            >
                                <div className="flex items-center gap-3">
                                    <span className="flex size-9 items-center justify-center rounded-lg bg-muted">
                                        <step.icon className="size-5" />
                                    </span>
                                    <span className="text-xs font-medium text-muted-foreground">
                                        Step {index + 1}
                                    </span>
                                </div>
                                <h2 className="font-medium">{step.title}</h2>
                                <p className="text-sm text-muted-foreground">
                                    {step.text}
                                </p>
                            </li>
                        ))}
                    </ol>
                </main>
            </div>
        </>
    );
}
