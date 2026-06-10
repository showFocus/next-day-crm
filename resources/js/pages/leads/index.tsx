import { Head, Link, router, useForm } from '@inertiajs/react';
import { Eye, Plus, Search } from 'lucide-react';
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

export default function LeadsIndex({
    canCreate,
    filters,
    leads,
    options,
    owners,
}: Props) {
    const { data, setData } = useForm<LeadFilters>(filters);

    const applyFilters = () => {
        router.get(
            index.url(),
            Object.fromEntries(
                Object.entries(data).filter(([, value]) => value !== ''),
            ),
            {
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const clearFilters = () => {
        router.get(index.url(), {}, { preserveScroll: true, replace: true });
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
                    {canCreate && (
                        <Button asChild>
                            <Link href={create.url()}>
                                <Plus data-icon="inline-start" />
                                New lead
                            </Link>
                        </Button>
                    )}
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

                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Business</TableHead>
                                    <TableHead>Stage</TableHead>
                                    <TableHead>Category</TableHead>
                                    <TableHead>Owner</TableHead>
                                    <TableHead>Activity</TableHead>
                                    <TableHead>Updated</TableHead>
                                    <TableHead className="text-right">
                                        Open
                                    </TableHead>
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
                                        <TableCell>
                                            {lead.owner_name ?? 'Unowned'}
                                        </TableCell>
                                        <TableCell>
                                            {lead.contacts_count} contacts ·{' '}
                                            {lead.activities_count} activities
                                        </TableCell>
                                        <TableCell>
                                            {lead.updated_at ?? 'Never'}
                                        </TableCell>
                                        <TableCell className="text-right">
                                            <Button
                                                asChild
                                                size="sm"
                                                variant="ghost"
                                            >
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
                    </CardContent>
                </Card>
            </div>
        </>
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
