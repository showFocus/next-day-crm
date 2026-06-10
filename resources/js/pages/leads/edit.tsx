import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Save } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import LeadController from '@/actions/App/Http/Controllers/LeadController';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { index, show } from '@/routes/leads';

type Option = {
    value: string;
    label: string;
};

type Lead = {
    id: number;
    business_name: string;
    website: string | null;
    phone: string | null;
    email: string | null;
    category: string;
    city: string | null;
    postcode: string | null;
    fit_notes: string | null;
    source: string;
};

type LeadForm = {
    business_name: string;
    website: string;
    phone: string;
    email: string;
    category: string;
    city: string;
    postcode: string;
    fit_notes: string;
    source: string;
    duplicate_override: boolean;
};

type DuplicateLead = {
    id: number;
    business_name: string;
    stage_label: string;
    owner_name: string | null;
    normalized_domain: string | null;
    normalized_phone: string | null;
    url: string;
};

type Props = {
    canOverrideDuplicates: boolean;
    duplicateLeads: DuplicateLead[];
    lead: Lead;
    options: {
        categories: string[];
        sources: Option[];
    };
};

function FieldError({
    errors,
    name,
}: {
    errors: Partial<Record<string, string>>;
    name: string;
}) {
    return errors[name] ? (
        <p className="text-sm text-destructive">{errors[name]}</p>
    ) : null;
}

export default function LeadsEdit({
    canOverrideDuplicates,
    duplicateLeads,
    lead,
    options,
}: Props) {
    const [duplicates, setDuplicates] =
        useState<DuplicateLead[]>(duplicateLeads);
    const { data, errors, processing, put, setData } = useForm<LeadForm>({
        business_name: lead.business_name,
        website: lead.website ?? '',
        phone: lead.phone ?? '',
        email: lead.email ?? '',
        category: lead.category,
        city: lead.city ?? '',
        postcode: lead.postcode ?? '',
        fit_notes: lead.fit_notes ?? '',
        source: lead.source,
        duplicate_override: false,
    });
    const formErrors = errors as typeof errors & {
        duplicates?: string;
    };

    const checkDuplicates = async () => {
        if (!data.website && !data.phone) {
            setDuplicates([]);

            return;
        }

        const response = await fetch(
            LeadController.duplicates.url({
                query: {
                    website: data.website,
                    phone: data.phone,
                    ignore_lead: lead.id,
                },
            }),
            {
                headers: {
                    Accept: 'application/json',
                },
            },
        );

        if (!response.ok) {
            return;
        }

        const payload = (await response.json()) as {
            duplicates: DuplicateLead[];
        };

        setDuplicates(payload.duplicates);
    };

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        put(LeadController.update.url(lead.id));
    };

    return (
        <>
            <Head title={`Edit ${lead.business_name}`} />
            <form className="flex flex-col gap-4 p-4" onSubmit={submit}>
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Edit {lead.business_name}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Keep supplier details accurate as the opportunity
                            moves through the pipeline.
                        </p>
                    </div>
                    <Button asChild variant="outline">
                        <Link href={show.url(lead.id)}>
                            <ArrowLeft data-icon="inline-start" />
                            Back to lead
                        </Link>
                    </Button>
                </div>

                {formErrors.duplicates && (
                    <Alert variant="destructive">
                        <AlertTitle>Duplicate lead blocked</AlertTitle>
                        <AlertDescription>
                            {formErrors.duplicates}
                        </AlertDescription>
                    </Alert>
                )}

                {duplicates.length > 0 && (
                    <Alert>
                        <AlertTitle>Possible duplicate</AlertTitle>
                        <AlertDescription>
                            <div className="mt-2 flex flex-col gap-2">
                                {duplicates.map((duplicate) => (
                                    <div
                                        className="flex flex-col gap-1 rounded-md border p-3 sm:flex-row sm:items-center sm:justify-between"
                                        key={duplicate.id}
                                    >
                                        <div>
                                            <div className="font-medium">
                                                <Link
                                                    className="underline-offset-4 hover:underline"
                                                    href={duplicate.url}
                                                >
                                                    {duplicate.business_name}
                                                </Link>
                                            </div>
                                            <div className="text-muted-foreground">
                                                {duplicate.normalized_domain ??
                                                    duplicate.normalized_phone ??
                                                    'No match detail'}{' '}
                                                ·{' '}
                                                {duplicate.owner_name ??
                                                    'Unowned'}
                                            </div>
                                        </div>
                                        <Badge variant="secondary">
                                            {duplicate.stage_label}
                                        </Badge>
                                    </div>
                                ))}
                            </div>
                        </AlertDescription>
                    </Alert>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle>Business</CardTitle>
                        <CardDescription>
                            These fields feed duplicate checks, lead filters,
                            and the supplier record shown to each team.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        <div className="flex flex-col gap-2">
                            <Label htmlFor="business_name">Business name</Label>
                            <Input
                                aria-invalid={Boolean(errors.business_name)}
                                id="business_name"
                                onChange={(event) =>
                                    setData('business_name', event.target.value)
                                }
                                value={data.business_name}
                            />
                            <FieldError errors={errors} name="business_name" />
                        </div>
                        <div className="flex flex-col gap-2">
                            <Label htmlFor="website">Website</Label>
                            <Input
                                aria-invalid={Boolean(errors.website)}
                                id="website"
                                onBlur={checkDuplicates}
                                onChange={(event) =>
                                    setData('website', event.target.value)
                                }
                                placeholder="https://example.com"
                                value={data.website}
                            />
                            <FieldError errors={errors} name="website" />
                        </div>
                        <div className="flex flex-col gap-2">
                            <Label htmlFor="phone">Phone</Label>
                            <Input
                                aria-invalid={Boolean(errors.phone)}
                                id="phone"
                                onBlur={checkDuplicates}
                                onChange={(event) =>
                                    setData('phone', event.target.value)
                                }
                                value={data.phone}
                            />
                            <FieldError errors={errors} name="phone" />
                        </div>
                        <div className="flex flex-col gap-2">
                            <Label htmlFor="email">Email</Label>
                            <Input
                                aria-invalid={Boolean(errors.email)}
                                id="email"
                                onChange={(event) =>
                                    setData('email', event.target.value)
                                }
                                type="email"
                                value={data.email}
                            />
                            <FieldError errors={errors} name="email" />
                        </div>
                        <div className="flex flex-col gap-2">
                            <Label>Category</Label>
                            <Select
                                onValueChange={(value) =>
                                    setData('category', value)
                                }
                                value={data.category}
                            >
                                <SelectTrigger
                                    aria-invalid={Boolean(errors.category)}
                                >
                                    <SelectValue placeholder="Category" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectGroup>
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
                            <FieldError errors={errors} name="category" />
                        </div>
                        <div className="flex flex-col gap-2">
                            <Label>Source</Label>
                            <Select
                                onValueChange={(value) =>
                                    setData('source', value)
                                }
                                value={data.source}
                            >
                                <SelectTrigger
                                    aria-invalid={Boolean(errors.source)}
                                >
                                    <SelectValue placeholder="Source" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectGroup>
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
                            <FieldError errors={errors} name="source" />
                        </div>
                        <div className="flex flex-col gap-2">
                            <Label htmlFor="city">City</Label>
                            <Input
                                aria-invalid={Boolean(errors.city)}
                                id="city"
                                onChange={(event) =>
                                    setData('city', event.target.value)
                                }
                                value={data.city}
                            />
                            <FieldError errors={errors} name="city" />
                        </div>
                        <div className="flex flex-col gap-2">
                            <Label htmlFor="postcode">Postcode</Label>
                            <Input
                                aria-invalid={Boolean(errors.postcode)}
                                id="postcode"
                                onChange={(event) =>
                                    setData('postcode', event.target.value)
                                }
                                value={data.postcode}
                            />
                            <FieldError errors={errors} name="postcode" />
                        </div>
                        <div className="flex flex-col gap-2 md:col-span-2 xl:col-span-3">
                            <Label htmlFor="fit_notes">Fit notes</Label>
                            <Textarea
                                aria-invalid={Boolean(errors.fit_notes)}
                                id="fit_notes"
                                onChange={(event) =>
                                    setData('fit_notes', event.target.value)
                                }
                                rows={5}
                                value={data.fit_notes}
                            />
                            <FieldError errors={errors} name="fit_notes" />
                        </div>
                    </CardContent>
                    <CardFooter className="flex flex-col items-stretch gap-3 sm:flex-row sm:items-center sm:justify-between">
                        {canOverrideDuplicates && duplicates.length > 0 ? (
                            <label className="flex items-center gap-2 text-sm">
                                <Checkbox
                                    checked={data.duplicate_override}
                                    onCheckedChange={(checked) =>
                                        setData(
                                            'duplicate_override',
                                            Boolean(checked),
                                        )
                                    }
                                />
                                Override duplicate warning
                            </label>
                        ) : (
                            <span />
                        )}
                        <div className="flex flex-col gap-2 sm:flex-row">
                            <Button asChild variant="outline">
                                <Link href={index.url()}>
                                    <ArrowLeft data-icon="inline-start" />
                                    Leads
                                </Link>
                            </Button>
                            <Button disabled={processing} type="submit">
                                <Save data-icon="inline-start" />
                                Save changes
                            </Button>
                        </div>
                    </CardFooter>
                </Card>
            </form>
        </>
    );
}
