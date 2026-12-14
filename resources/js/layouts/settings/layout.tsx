import type { PropsWithChildren } from 'react';
import PageHeader from '@/components/page-header';
import TabsNav from '@/components/tabs-nav';
import type { TabItem } from '@/components/tabs-nav';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { edit as editAppearance } from '@/routes/appearance';
import { edit } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';

const tabs: TabItem[] = [
    { value: 'profile', label: 'Profile', href: edit() },
    { value: 'security', label: 'Security', href: editSecurity() },
    { value: 'appearance', label: 'Appearance', href: editAppearance() },
];

export default function SettingsLayout({ children }: PropsWithChildren) {
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const current =
        tabs.find((tab) => tab.href && isCurrentOrParentUrl(tab.href))?.value ??
        'profile';

    return (
        <div className="flex max-w-3xl flex-col gap-6 p-4">
            <PageHeader
                title="Settings"
                description="Manage your profile and account settings"
            />
            <TabsNav label="Settings" items={tabs} value={current} />
            <section className="max-w-xl space-y-12">{children}</section>
        </div>
    );
}
