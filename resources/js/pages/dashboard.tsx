import { Head, router } from '@inertiajs/react';
import { Activity, AlertCircle, CalendarCheck, Target } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { dashboard } from '@/routes';

type FunnelRow = {
    stage: string;
    label: string;
    count: number;
    conversion: number | null;
};

type ActivityRow = {
    name: string;
    calls_logged: number;
    appointments_set: number;
    deals_won: number;
};

type ShowRateRow = {
    name: string;
    attended: number;
    no_show: number;
    rate: number | null;
};

type Props = {
    range: '30' | '90';
    funnel: FunnelRow[];
    activityVolume: ActivityRow[];
    showRates: ShowRateRow[];
    riskCounts: {
        overdue_callbacks: number;
        stale_contacting: number;
    };
};

export default function Dashboard({
    activityVolume,
    funnel,
    range,
    riskCounts,
    showRates,
}: Props) {
    const totalLeads = funnel.reduce((total, row) => total + row.count, 0);
    const won = funnel.find((row) => row.stage === 'won')?.count ?? 0;
    const appointmentsSet =
        funnel.find((row) => row.stage === 'appointment_set')?.count ?? 0;

    return (
        <>
            <Head title="Dashboard" />
            <div className="flex flex-col gap-4 p-4">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Dashboard
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Supplier acquisition overview.
                        </p>
                    </div>
                    <ToggleGroup
                        onValueChange={(value) => {
                            if (value === '30' || value === '90') {
                                router.get(
                                    dashboard.url(),
                                    { range: value },
                                    { preserveScroll: true, replace: true },
                                );
                            }
                        }}
                        type="single"
                        value={range}
                    >
                        <ToggleGroupItem value="30">30 days</ToggleGroupItem>
                        <ToggleGroupItem value="90">90 days</ToggleGroupItem>
                    </ToggleGroup>
                </div>

                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <MetricCard
                        icon={Target}
                        label="Funnel leads"
                        value={String(totalLeads)}
                    />
                    <MetricCard
                        icon={CalendarCheck}
                        label="Appointments set"
                        value={String(appointmentsSet)}
                    />
                    <MetricCard
                        icon={Activity}
                        label="Won"
                        value={String(won)}
                    />
                    <MetricCard
                        icon={AlertCircle}
                        label="Overdue callbacks"
                        value={String(riskCounts.overdue_callbacks)}
                    />
                </div>

                <div className="grid gap-4 xl:grid-cols-[minmax(0,1.15fr)_minmax(0,0.85fr)]">
                    <Card>
                        <CardHeader>
                            <CardTitle>Funnel</CardTitle>
                            <CardDescription>
                                Counts and adjacent conversion for the selected
                                range.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Stage</TableHead>
                                        <TableHead>Count</TableHead>
                                        <TableHead>Conversion</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {funnel.map((row) => (
                                        <TableRow key={row.stage}>
                                            <TableCell>
                                                <Badge variant="secondary">
                                                    {row.label}
                                                </Badge>
                                            </TableCell>
                                            <TableCell>{row.count}</TableCell>
                                            <TableCell>
                                                {row.conversion === null
                                                    ? 'n/a'
                                                    : `${row.conversion}%`}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Risk</CardTitle>
                            <CardDescription>
                                Queues needing attention now.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="grid gap-3">
                            <RiskRow
                                label="Overdue callbacks"
                                value={riskCounts.overdue_callbacks}
                            />
                            <RiskRow
                                label="Stale contacting leads"
                                value={riskCounts.stale_contacting}
                            />
                        </CardContent>
                    </Card>
                </div>

                <div className="grid gap-4 xl:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Activity this week</CardTitle>
                            <CardDescription>
                                Calls logged, appointments set, and deals won.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>User</TableHead>
                                        <TableHead>Calls</TableHead>
                                        <TableHead>Appointments</TableHead>
                                        <TableHead>Won</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {activityVolume.map((row) => (
                                        <TableRow key={row.name}>
                                            <TableCell>{row.name}</TableCell>
                                            <TableCell>
                                                {row.calls_logged}
                                            </TableCell>
                                            <TableCell>
                                                {row.appointments_set}
                                            </TableCell>
                                            <TableCell>
                                                {row.deals_won}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                    {activityVolume.length === 0 && (
                                        <EmptyRow colSpan={4} />
                                    )}
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Appointment show rate</CardTitle>
                            <CardDescription>
                                Attended divided by attended plus no-show.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Setter</TableHead>
                                        <TableHead>Attended</TableHead>
                                        <TableHead>No-show</TableHead>
                                        <TableHead>Rate</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {showRates.map((row) => (
                                        <TableRow key={row.name}>
                                            <TableCell>{row.name}</TableCell>
                                            <TableCell>
                                                {row.attended}
                                            </TableCell>
                                            <TableCell>{row.no_show}</TableCell>
                                            <TableCell>
                                                {row.rate === null
                                                    ? 'n/a'
                                                    : `${row.rate}%`}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                    {showRates.length === 0 && (
                                        <EmptyRow colSpan={4} />
                                    )}
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

function MetricCard({
    icon: Icon,
    label,
    value,
}: {
    icon: typeof Target;
    label: string;
    value: string;
}) {
    return (
        <Card>
            <CardHeader className="flex-row items-center justify-between">
                <CardTitle>{label}</CardTitle>
                <Icon />
            </CardHeader>
            <CardContent className="text-3xl font-semibold">
                {value}
            </CardContent>
        </Card>
    );
}

function RiskRow({ label, value }: { label: string; value: number }) {
    return (
        <div className="flex items-center justify-between rounded-md border p-3">
            <span className="text-sm">{label}</span>
            <Badge variant={value > 0 ? 'destructive' : 'secondary'}>
                {value}
            </Badge>
        </div>
    );
}

function EmptyRow({ colSpan }: { colSpan: number }) {
    return (
        <TableRow>
            <TableCell
                className="h-20 text-center text-muted-foreground"
                colSpan={colSpan}
            >
                No activity yet.
            </TableCell>
        </TableRow>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
