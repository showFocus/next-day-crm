import { Link, usePage } from '@inertiajs/react';
import {
    CalendarCheck,
    ClipboardList,
    LayoutGrid,
    PhoneCall,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index as appointmentsIndex } from '@/routes/appointments';
import { index as leadsIndex } from '@/routes/leads';
import { index as queueIndex } from '@/routes/queue';
import { index as usersIndex } from '@/routes/users';
import type { NavItem } from '@/types';

export function AppSidebar() {
    const { auth } = usePage().props;
    const user = auth.user;

    const mainNavItems: NavItem[] = [
        ...(user?.role === 'admin'
            ? [
                  {
                      title: 'Dashboard',
                      href: dashboard(),
                      icon: LayoutGrid,
                  },
              ]
            : []),
        {
            title: 'Leads',
            href: leadsIndex(),
            icon: ClipboardList,
        },
        ...(user?.role === 'admin' || user?.role === 'setter'
            ? [
                  {
                      title: 'Queue',
                      href: queueIndex(),
                      icon: PhoneCall,
                  },
              ]
            : []),
        ...(user?.role === 'admin' || user?.role === 'field_rep'
            ? [
                  {
                      title: 'Appointments',
                      href: appointmentsIndex(),
                      icon: CalendarCheck,
                  },
              ]
            : []),
        ...(user?.role === 'admin'
            ? [
                  {
                      title: 'Users',
                      href: usersIndex(),
                      icon: Users,
                  },
              ]
            : []),
    ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
