import { Head, Link, router } from '@inertiajs/react';
import { ArrowRight, CheckCircle2, Clock, PhoneCall } from 'lucide-react';
import { completeCallback } from '@/actions/App/Http/Controllers/QueueController';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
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
import { show } from '@/routes/leads';
import { index } from '@/routes/queue';

type QueuedLead = {
    id: number;
    business_name: string;
    stage: string;
    stage_label: string;
    phone: string | null;
    normalized_domain: string | null;
    city: string | null;
    category: string;
    owner_name: string | null;
    contacts_count?: number;
    callbacks_count?: number;
    last_call_at?: string | null;
    updated_at?: string | null;
};

type DueCallback = {
    id: number;
    due_at: string;
    is_overdue: boolean;
    notes: string | null;
    setter_name: string | null;
    lead: QueuedLead;
};

type Props = {
    dueCallbacks: DueCallback[];
    nextToContact: QueuedLead[];
};

const callLoggerUrl = (lead: QueuedLead) => `${show.url(lead.id)}#call-logger`;

const leadDescriptor = (lead: QueuedLead) =>
    [lead.city, lead.category].filter(Boolean).join(' · ');

const complete = (callback: DueCallback) => {
    router.post(
        completeCallback.url(callback.id),
        {},
        { preserveScroll: true },
    );
};

function EmptyState({ children }: { children: React.ReactNode }) {
    return (
        <div className="rounded-md border border-dashed p-6 text-sm text-muted-foreground">
            {children}
        </div>
    );
}

function LeadMeta({ lead }: { lead: QueuedLead }) {
    return (
        <div className="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
            <Badge variant="secondary">{lead.stage_label}</Badge>
            {lead.owner_name && <span>{lead.owner_name}</span>}
            {lead.phone && <span>{lead.phone}</span>}
            {lead.normalized_domain && <span>{lead.normalized_domain}</span>}
        </div>
    );
}

export default function QueueIndex({ dueCallbacks, nextToContact }: Props) {
    return (
        <>
            <Head title="Queue" />
            <div className="flex flex-col gap-4 p-4">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Setter queue
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Work overdue callbacks first, then move through
                            qualified and contacting leads.
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Badge variant="destructive">
                            {dueCallbacks.length} due
                        </Badge>
                        <Badge variant="secondary">
                            {nextToContact.length} next
                        </Badge>
                    </div>
                </div>

                <div className="grid gap-4 xl:grid-cols-[minmax(0,0.95fr)_minmax(0,1.35fr)]">
                    <Card>
                        <CardHeader>
                            <div className="flex items-center gap-2">
                                <Clock />
                                <CardTitle>Due callbacks</CardTitle>
                            </div>
                            <CardDescription>
                                Overdue callbacks appear first.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            {dueCallbacks.length === 0 ? (
                                <EmptyState>No callbacks due.</EmptyState>
                            ) : (
                                <div className="flex flex-col gap-3">
                                    {dueCallbacks.map((callback) => (
                                        <div
                                            key={callback.id}
                                            className="flex flex-col gap-3 rounded-md border p-4"
                                        >
                                            <div className="flex items-start justify-between gap-3">
                                                <div className="min-w-0">
                                                    <Link
                                                        className="font-medium hover:underline"
                                                        href={callLoggerUrl(
                                                            callback.lead,
                                                        )}
                                                    >
                                                        {
                                                            callback.lead
                                                                .business_name
                                                        }
                                                    </Link>
                                                    <p className="mt-1 text-sm text-muted-foreground">
                                                        {callback.notes ||
                                                            'Callback requested'}
                                                    </p>
                                                </div>
                                                <Badge
                                                    variant={
                                                        callback.is_overdue
                                                            ? 'destructive'
                                                            : 'outline'
                                                    }
                                                >
                                                    {callback.due_at}
                                                </Badge>
                                            </div>
                                            <LeadMeta lead={callback.lead} />
                                            <div className="flex flex-col gap-2 sm:flex-row sm:justify-end">
                                                <Button
                                                    asChild
                                                    size="sm"
                                                    variant="outline"
                                                >
                                                    <Link
                                                        href={callLoggerUrl(
                                                            callback.lead,
                                                        )}
                                                    >
                                                        <PhoneCall data-icon="inline-start" />
                                                        Open call
                                                    </Link>
                                                </Button>
                                                <Button
                                                    onClick={() =>
                                                        complete(callback)
                                                    }
                                                    size="sm"
                                                >
                                                    <CheckCircle2 data-icon="inline-start" />
                                                    Complete
                                                </Button>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <div className="flex items-center gap-2">
                                <PhoneCall />
                                <CardTitle>Next to contact</CardTitle>
                            </div>
                            <CardDescription>
                                Qualified and contacting leads, ordered by least
                                recent call activity.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            {nextToContact.length === 0 ? (
                                <EmptyState>No leads waiting.</EmptyState>
                            ) : (
                                <>
                                    <div className="hidden md:block">
                                        <Table>
                                            <TableHeader>
                                                <TableRow>
                                                    <TableHead>
                                                        Business
                                                    </TableHead>
                                                    <TableHead>
                                                        Contact
                                                    </TableHead>
                                                    <TableHead>
                                                        Last call
                                                    </TableHead>
                                                    <TableHead className="text-right">
                                                        Action
                                                    </TableHead>
                                                </TableRow>
                                            </TableHeader>
                                            <TableBody>
                                                {nextToContact.map((lead) => (
                                                    <TableRow key={lead.id}>
                                                        <TableCell>
                                                            <div className="flex flex-col gap-1">
                                                                <Link
                                                                    className="font-medium hover:underline"
                                                                    href={callLoggerUrl(
                                                                        lead,
                                                                    )}
                                                                >
                                                                    {
                                                                        lead.business_name
                                                                    }
                                                                </Link>
                                                                <span className="text-xs text-muted-foreground">
                                                                    {leadDescriptor(
                                                                        lead,
                                                                    ) ||
                                                                        'No location'}
                                                                </span>
                                                            </div>
                                                        </TableCell>
                                                        <TableCell>
                                                            <LeadMeta
                                                                lead={lead}
                                                            />
                                                        </TableCell>
                                                        <TableCell>
                                                            <span className="text-muted-foreground">
                                                                {lead.last_call_at ||
                                                                    'Never'}
                                                            </span>
                                                        </TableCell>
                                                        <TableCell className="text-right">
                                                            <Button
                                                                asChild
                                                                size="sm"
                                                            >
                                                                <Link
                                                                    href={callLoggerUrl(
                                                                        lead,
                                                                    )}
                                                                >
                                                                    Call
                                                                    <ArrowRight data-icon="inline-end" />
                                                                </Link>
                                                            </Button>
                                                        </TableCell>
                                                    </TableRow>
                                                ))}
                                            </TableBody>
                                        </Table>
                                    </div>
                                    <div className="flex flex-col gap-3 md:hidden">
                                        {nextToContact.map((lead) => (
                                            <div
                                                key={lead.id}
                                                className="flex flex-col gap-3 rounded-md border p-4"
                                            >
                                                <div className="flex flex-col gap-1">
                                                    <Link
                                                        className="font-medium hover:underline"
                                                        href={callLoggerUrl(
                                                            lead,
                                                        )}
                                                    >
                                                        {lead.business_name}
                                                    </Link>
                                                    <span className="text-xs text-muted-foreground">
                                                        {leadDescriptor(lead) ||
                                                            'No location'}
                                                    </span>
                                                </div>
                                                <LeadMeta lead={lead} />
                                                <div className="flex items-center justify-between gap-3">
                                                    <span className="text-xs text-muted-foreground">
                                                        Last call:{' '}
                                                        {lead.last_call_at ||
                                                            'Never'}
                                                    </span>
                                                    <Button asChild size="sm">
                                                        <Link
                                                            href={callLoggerUrl(
                                                                lead,
                                                            )}
                                                        >
                                                            Call
                                                            <ArrowRight data-icon="inline-end" />
                                                        </Link>
                                                    </Button>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                </>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

QueueIndex.layout = {
    breadcrumbs: [
        {
            title: 'Queue',
            href: index(),
        },
    ],
};
