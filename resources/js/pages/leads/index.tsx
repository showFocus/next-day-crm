import { DndContext, useDraggable, useDroppable } from '@dnd-kit/core';
import type { DragEndEvent } from '@dnd-kit/core';
import { CSS } from '@dnd-kit/utilities';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { Eye, Kanban, Plus, Search, TableIcon } from 'lucide-react';
import { useMemo } from 'react';
import { moveStage } from '@/actions/App/Http/Controllers/LeadController';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { cn } from '@/lib/utils';
import { create, index, show } from '@/routes/leads';

type Option = {
    value: string;
    label: string;
};

type Owner = {
    id: number;
    name: string;
};

type LeadRow = {
    id: number;
    business_name: string;
    normalized_domain: string | null;
    phone: string | null;
    category: string;
    city: string | null;
    stage: string;
    stage_label: string;
    source_label: string;
    owner_name: string | null;
    contacts_count: number;
    activities_count: number;
    appointments_count: number;
    updated_at: string | null;
};

type LeadFilters = {
    stage: string;
    category: string;
    owner: string;
    source: string;
    city: string;
    search: string;
    sort: string;
    direction: string;
    view: 'table' | 'kanban';
};

type Props = {
    canCreate: boolean;
    filters: LeadFilters;
    leads: LeadRow[];
    options: {
        categories: string[];
        stages: Option[];
        sources: Option[];
    };
    owners: Owner[];
};

const filterValue = (value: string) => (value === 'all' ? '' : value);

const simpleKanbanTransitions: Record<string, string[]> = {
    prospect: ['qualified'],
    qualified: ['contacting'],
    negotiation: ['won'],
    lost: ['prospect'],
};

const queryFromFilters = (filters: LeadFilters) =>
    Object.fromEntries(
        Object.entries(filters).filter(([, value]) => value !== ''),
    );

export default function LeadsIndex({
    canCreate,
    filters,
    leads,
    options,
    owners,
}: Props) {
    const { data, setData } = useForm<LeadFilters>(filters);
    const leadsByStage = useMemo(
        () =>
            Object.fromEntries(
                options.stages.map((stage) => [
                    stage.value,
                    leads.filter((lead) => lead.stage === stage.value),
                ]),
            ) as Record<string, LeadRow[]>,
        [leads, options.stages],
    );

    const applyFilters = () => {
        router.get(index.url(), queryFromFilters(data), {
            preserveScroll: true,
            replace: true,
        });
    };

    const clearFilters = () => {
        router.get(
            index.url(),
            { view: data.view },
            { preserveScroll: true, replace: true },
        );
    };

    const switchView = (view: 'table' | 'kanban') => {
        setData('view', view);
        router.get(index.url(), queryFromFilters({ ...data, view }), {
            preserveScroll: true,
            replace: true,
        });
    };

    const canMove = (lead: LeadRow, stage: string) =>
        simpleKanbanTransitions[lead.stage]?.includes(stage) ?? false;

    const moveLead = (event: DragEndEvent) => {
        const lead = event.active.data.current?.lead as LeadRow | undefined;
        const stage = event.over?.id ? String(event.over.id) : null;

        if (!lead || !stage || lead.stage === stage || !canMove(lead, stage)) {
            return;
        }

        router.post(
            moveStage.url(lead.id),
            { stage },
            {
                preserveScroll: true,
                preserveState: true,
            },
        );
    };

    return (
        <>
            <Head title="Leads" />
            <div className="flex flex-col gap-4 p-4">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Leads
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Search, filter, and open supplier acquisition leads.
                        </p>
                    </div>
                    <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <ToggleGroup
                            onValueChange={(value) => {
                                if (value === 'table' || value === 'kanban') {
                                    switchView(value);
                                }
                            }}
                            type="single"
                            value={data.view}
                        >
                            <ToggleGroupItem aria-label="Table" value="table">
                                <TableIcon data-icon="inline-start" />
                                Table
                            </ToggleGroupItem>
                            <ToggleGroupItem aria-label="Kanban" value="kanban">
                                <Kanban data-icon="inline-start" />
                                Kanban
                            </ToggleGroupItem>
                        </ToggleGroup>
                        {canCreate && (
                            <Button asChild>
                                <Link href={create.url()}>
                                    <Plus data-icon="inline-start" />
                                    New lead
                                </Link>
                            </Button>
                        )}
                    </div>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Lead table</CardTitle>
                        <CardDescription>
                            Filters stay in the address bar so call teams can
                            share the same working list.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-4">
                        <div className="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                            <Input
                                aria-label="Search leads"
                                onChange={(event) =>
                                    setData('search', event.target.value)
                                }
                                placeholder="Business, domain, phone"
                                value={data.search}
                            />
                            <Select
                                onValueChange={(value) =>
                                    setData('stage', filterValue(value))
                                }
                                value={data.stage || 'all'}
                            >
                                <SelectTrigger className="w-full">
                                    <SelectValue placeholder="Stage" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectGroup>
                                        <SelectItem value="all">
                                            All stages
                                        </SelectItem>
                                        {options.stages.map((stage) => (
                                            <SelectItem
                                                key={stage.value}
                                                value={stage.value}
                                            >
                                                {stage.label}
                                            </SelectItem>
                                        ))}
                                    </SelectGroup>
                                </SelectContent>
                            </Select>
                            <Select
                                onValueChange={(value) =>
                                    setData('category', filterValue(value))
                                }
                                value={data.category || 'all'}
                            >
                                <SelectTrigger className="w-full">
                                    <SelectValue placeholder="Category" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectGroup>
                                        <SelectItem value="all">
                                            All categories
                                        </SelectItem>
                                        {options.categories.map((category) => (
                                            <SelectItem
                                                key={category}
                                                value={category}
                                            >
                                                {category}
                                            </SelectItem>
                                        ))}
                                    </SelectGroup>
                                </SelectContent>
                            </Select>
                            <Select
                                onValueChange={(value) =>
                                    setData('source', filterValue(value))
                                }
                                value={data.source || 'all'}
                            >
                                <SelectTrigger className="w-full">
                                    <SelectValue placeholder="Source" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectGroup>
                                        <SelectItem value="all">
                                            All sources
                                        </SelectItem>
                                        {options.sources.map((source) => (
                                            <SelectItem
                                                key={source.value}
                                                value={source.value}
                                            >
                                                {source.label}
                                            </SelectItem>
                                        ))}
                                    </SelectGroup>
                                </SelectContent>
                            </Select>
                            <Select
                                onValueChange={(value) =>
                                    setData('owner', filterValue(value))
                                }
                                value={data.owner ? String(data.owner) : 'all'}
                            >
                                <SelectTrigger className="w-full">
                                    <SelectValue placeholder="Owner" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectGroup>
                                        <SelectItem value="all">
                                            All owners
                                        </SelectItem>
                                        {owners.map((owner) => (
                                            <SelectItem
                                                key={owner.id}
                                                value={String(owner.id)}
                                            >
                                                {owner.name}
                                            </SelectItem>
                                        ))}
                                    </SelectGroup>
                                </SelectContent>
                            </Select>
                            <Input
                                aria-label="City"
                                onChange={(event) =>
                                    setData('city', event.target.value)
                                }
                                placeholder="City"
                                value={data.city}
                            />
                            <Select
                                onValueChange={(value) =>
                                    setData('sort', value)
                                }
                                value={data.sort}
                            >
                                <SelectTrigger className="w-full">
                                    <SelectValue placeholder="Sort" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectGroup>
                                        <SelectItem value="updated_at">
                                            Last updated
                                        </SelectItem>
                                        <SelectItem value="business_name">
                                            Business name
                                        </SelectItem>
                                        <SelectItem value="stage">
                                            Stage
                                        </SelectItem>
                                        <SelectItem value="category">
                                            Category
                                        </SelectItem>
                                        <SelectItem value="city">
                                            City
                                        </SelectItem>
                                    </SelectGroup>
                                </SelectContent>
                            </Select>
                            <Select
                                onValueChange={(value) =>
                                    setData('direction', value)
                                }
                                value={data.direction}
                            >
                                <SelectTrigger className="w-full">
                                    <SelectValue placeholder="Direction" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectGroup>
                                        <SelectItem value="desc">
                                            Descending
                                        </SelectItem>
                                        <SelectItem value="asc">
                                            Ascending
                                        </SelectItem>
                                    </SelectGroup>
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="flex gap-2">
                            <Button onClick={applyFilters} type="button">
                                <Search data-icon="inline-start" />
                                Apply
                            </Button>
                            <Button
                                onClick={clearFilters}
                                type="button"
                                variant="outline"
                            >
                                Reset
                            </Button>
                        </div>

                        {data.view === 'kanban' ? (
                            <DndContext onDragEnd={moveLead}>
                                <div className="hidden gap-3 overflow-x-auto pb-2 lg:grid lg:grid-cols-7">
                                    {options.stages.map((stage) => (
                                        <KanbanColumn
                                            key={stage.value}
                                            leads={
                                                leadsByStage[stage.value] ?? []
                                            }
                                            stage={stage}
                                        />
                                    ))}
                                </div>
                                <div className="lg:hidden">
                                    <LeadsTable leads={leads} />
                                </div>
                            </DndContext>
                        ) : (
                            <LeadsTable leads={leads} />
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

function LeadsTable({ leads }: { leads: LeadRow[] }) {
    return (
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead>Business</TableHead>
                    <TableHead>Stage</TableHead>
                    <TableHead>Category</TableHead>
                    <TableHead>Owner</TableHead>
                    <TableHead>Activity</TableHead>
                    <TableHead>Updated</TableHead>
                    <TableHead className="text-right">Open</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {leads.map((lead) => (
                    <TableRow key={lead.id}>
                        <TableCell>
                            <div className="flex flex-col gap-1">
                                <span className="font-medium">
                                    {lead.business_name}
                                </span>
                                <span className="text-muted-foreground">
                                    {lead.normalized_domain ??
                                        lead.phone ??
                                        'No domain or phone'}
                                </span>
                            </div>
                        </TableCell>
                        <TableCell>
                            <Badge variant="secondary">
                                {lead.stage_label}
                            </Badge>
                        </TableCell>
                        <TableCell>{lead.category}</TableCell>
                        <TableCell>{lead.owner_name ?? 'Unowned'}</TableCell>
                        <TableCell>
                            {lead.contacts_count} contacts ·{' '}
                            {lead.activities_count} activities
                        </TableCell>
                        <TableCell>{lead.updated_at ?? 'Never'}</TableCell>
                        <TableCell className="text-right">
                            <Button asChild size="sm" variant="ghost">
                                <Link href={show.url(lead.id)}>
                                    <Eye data-icon="inline-start" />
                                    Open
                                </Link>
                            </Button>
                        </TableCell>
                    </TableRow>
                ))}
                {leads.length === 0 && (
                    <TableRow>
                        <TableCell
                            className="h-24 text-center text-muted-foreground"
                            colSpan={7}
                        >
                            No leads match these filters.
                        </TableCell>
                    </TableRow>
                )}
            </TableBody>
        </Table>
    );
}

function KanbanColumn({ leads, stage }: { leads: LeadRow[]; stage: Option }) {
    const { isOver, setNodeRef } = useDroppable({ id: stage.value });

    return (
        <div
            className="flex min-h-[28rem] min-w-0 flex-col rounded-md border bg-muted/30"
            ref={setNodeRef}
        >
            <div className="flex items-center justify-between gap-2 border-b p-3">
                <h2 className="text-sm font-medium">{stage.label}</h2>
                <Badge variant="secondary">{leads.length}</Badge>
            </div>
            <div
                className={cn(
                    'flex flex-1 flex-col gap-2 p-2',
                    isOver && 'bg-accent/50',
                )}
            >
                {leads.map((lead) => (
                    <KanbanLeadCard key={lead.id} lead={lead} />
                ))}
                {leads.length === 0 && (
                    <div className="rounded-md border border-dashed p-3 text-xs text-muted-foreground">
                        No leads
                    </div>
                )}
            </div>
        </div>
    );
}

function KanbanLeadCard({ lead }: { lead: LeadRow }) {
    const { attributes, listeners, setNodeRef, transform } = useDraggable({
        id: `lead-${lead.id}`,
        data: { lead },
    });
    const style = {
        transform: CSS.Translate.toString(transform),
    };

    return (
        <div
            className="rounded-md border bg-card p-3 shadow-xs"
            ref={setNodeRef}
            style={style}
            {...listeners}
            {...attributes}
        >
            <div className="flex flex-col gap-2">
                <Link
                    className="text-sm font-medium hover:underline"
                    href={show.url(lead.id)}
                    onPointerDown={(event) => event.stopPropagation()}
                >
                    {lead.business_name}
                </Link>
                <div className="flex flex-wrap gap-1 text-xs text-muted-foreground">
                    <span>{lead.category}</span>
                    {lead.city && <span>{lead.city}</span>}
                </div>
                <div className="text-xs text-muted-foreground">
                    {lead.owner_name ?? 'Unowned'}
                </div>
            </div>
        </div>
    );
}

LeadsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Leads',
            href: index(),
        },
    ],
};
