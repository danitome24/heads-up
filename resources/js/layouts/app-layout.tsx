import TopBar from '@/components/top-bar';
import type { BreadcrumbItem } from '@/types';

export default function AppLayout({
    children,
}: {
    breadcrumbs?: BreadcrumbItem[];
    children: React.ReactNode;
}) {
    return (
        <div className="flex min-h-screen flex-col bg-background">
            <TopBar />
            <main className="mx-auto w-full max-w-5xl flex-1 px-4 py-8 [&>*]:p-0">
                {children}
            </main>
        </div>
    );
}
