import { Link } from '@inertiajs/react';
import { CalendarClock, Pencil, Plus } from 'lucide-react';
import type { ReactNode } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type { BusinessRecord } from './types';

type Props = {
    createHref: string;
    editHref: (record: BusinessRecord) => string;
    emptyText: string;
    pipelineAction?: (record: BusinessRecord) => ReactNode;
    records: BusinessRecord[];
    statusOptions: Record<string, string>;
    title: string;
    workflow: 'prospects' | 'leads' | 'appointments';
};

export function RecordIndex({
    createHref,
    editHref,
    emptyText,
    pipelineAction,
    records,
    statusOptions,
    title,
    workflow,
}: Props) {
    return (
        <div className="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
            <div className="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 className="text-2xl font-semibold">{title}</h1>
                    <p className="text-sm text-muted-foreground">
                        {workflowDescription[workflow]}
                    </p>
                </div>

                <Button asChild>
                    <Link href={createHref}>
                        <Plus data-icon="inline-start" />
                        Create
                    </Link>
                </Button>
            </div>

            {records.length === 0 ? (
                <Card>
                    <CardContent className="py-12 text-center text-sm text-muted-foreground">
                        {emptyText}
                    </CardContent>
                </Card>
            ) : (
                <div className="grid gap-3">
                    {records.map((record) => (
                        <Card key={record.id} className="rounded-lg">
                            <CardHeader className="flex-row items-start justify-between gap-4">
                                <div className="grid gap-1">
                                    <CardTitle className="text-base">
                                        {record.business_name}
                                    </CardTitle>
                                    <div className="text-sm text-muted-foreground">
                                        {record.contact_name || 'No contact'} ·{' '}
                                        {record.phone}
                                    </div>
                                </div>

                                <Badge variant="outline">
                                    {statusOptions[record.status]}
                                </Badge>
                            </CardHeader>

                            <CardContent className="grid gap-4 md:grid-cols-[1fr_auto]">
                                <div className="grid gap-2 text-sm text-muted-foreground sm:grid-cols-2 lg:grid-cols-4">
                                    <div>{record.email || 'No email'}</div>
                                    <div>{record.website || 'No website'}</div>
                                    <div>
                                        {record.category || 'No category'}
                                    </div>
                                    <div>
                                        {record.postcode || 'No postcode'}
                                    </div>

                                    {workflow !== 'prospects' && (
                                        <div>
                                            Team B:{' '}
                                            {record.caller_user_name ||
                                                'Unassigned'}
                                        </div>
                                    )}

                                    {workflow === 'appointments' && (
                                        <>
                                            <div>
                                                Team C:{' '}
                                                {record.assigned_to_user_name ||
                                                    'Unassigned'}
                                            </div>
                                            <div className="flex items-center gap-2">
                                                <CalendarClock className="size-4" />
                                                {record.appointment_at ||
                                                    'No appointment time'}
                                            </div>
                                        </>
                                    )}

                                    <div>Updated {record.updated_at}</div>
                                </div>

                                <div className="flex flex-wrap items-start gap-2 md:justify-end">
                                    {pipelineAction?.(record)}

                                    <Button variant="outline" size="sm" asChild>
                                        <Link href={editHref(record)}>
                                            <Pencil data-icon="inline-start" />
                                            Edit
                                        </Link>
                                    </Button>
                                </div>
                            </CardContent>
                        </Card>
                    ))}
                </div>
            )}
        </div>
    );
}

const workflowDescription = {
    prospects:
        'Team A adds businesses found online before they enter the call queue.',
    leads: 'Team B introduces Next Day and qualifies the next action.',
    appointments:
        'Team C handles scheduled follow-up calls and in-person meetings.',
};
