import { Link, usePage } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { UserMenuContent } from '@/components/user-menu-content';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useInitials } from '@/hooks/use-initials';
import { cn } from '@/lib/utils';
import { dashboard, report } from '@/routes';
import { index as systemsIndex } from '@/routes/systems';

const navItems = [
    { title: 'Now', href: dashboard() },
    { title: 'Systems', href: systemsIndex() },
];

/**
 * The app's only navigation: what is happening now, the systems, and reporting an event.
 */
export default function TopBar() {
    const { auth, name } = usePage().props;
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const getInitials = useInitials();

    return (
        <header className="sticky top-0 z-30 border-b bg-background/90 backdrop-blur">
            <div className="mx-auto flex h-14 max-w-5xl items-center gap-6 px-4">
                <Link
                    href={dashboard()}
                    className="flex items-center gap-2 font-semibold tracking-tight"
                >
                    <span className="flex size-7 items-center justify-center rounded-md bg-foreground text-background">
                        <AppLogoIcon className="size-4 fill-current" />
                    </span>
                    <span className="hidden sm:inline">{name}</span>
                </Link>

                <nav className="flex h-full items-stretch gap-1">
                    {navItems.map((item) => {
                        const active = isCurrentOrParentUrl(item.href);

                        return (
                            <Link
                                key={item.title}
                                href={item.href}
                                className={cn(
                                    'relative flex items-center px-3 text-sm font-medium transition-colors',
                                    active
                                        ? 'text-foreground after:absolute after:inset-x-3 after:bottom-0 after:h-0.5 after:bg-foreground'
                                        : 'text-muted-foreground hover:text-foreground',
                                )}
                            >
                                {item.title}
                            </Link>
                        );
                    })}
                </nav>

                <div className="ml-auto flex items-center gap-2">
                    <Button size="sm" asChild>
                        <Link href={report()}>
                            <Plus />
                            Report
                        </Link>
                    </Button>
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <Button
                                variant="ghost"
                                className="size-9 rounded-full p-0.5"
                                aria-label="Account"
                            >
                                <Avatar className="size-8 overflow-hidden rounded-full">
                                    <AvatarImage
                                        src={auth.user?.avatar}
                                        alt={auth.user?.name}
                                    />
                                    <AvatarFallback className="rounded-full bg-muted text-xs">
                                        {getInitials(auth.user?.name ?? '')}
                                    </AvatarFallback>
                                </Avatar>
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent className="w-56" align="end">
                            {auth.user && <UserMenuContent user={auth.user} />}
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </div>
        </header>
    );
}
