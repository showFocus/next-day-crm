import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Plus, Save, Trash2 } from 'lucide-react';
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
import { index } from '@/routes/leads';

type Option = {
    value: string;
    label: string;
};

type ContactForm = {
    name: string;
    role_title: string;
    phone: string;
    email: string;
    is_decision_maker: boolean;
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
    contacts: ContactForm[];
    intent: 'save' | 'submit';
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
    options: {
        categories: string[];
        defaults: {
            leadSource: string;
        };
        sources: Option[];
    };
};

const emptyContact = (): ContactForm => ({
    name: '',
    role_title: '',
    phone: '',
    email: '',
    is_decision_maker: false,
});

export default function LeadsCreate({
    canOverrideDuplicates,
    duplicateLeads,
    options,
}: Props) {
    const [duplicates, setDuplicates] =
        useState<DuplicateLead[]>(duplicateLeads);
    const { data, errors, processing, setData, post, transform } =
        useForm<LeadForm>({
            business_name: '',
            website: '',
            phone: '',
            email: '',
            category: '',
            city: '',
            postcode: '',
            fit_notes: '',
            source: options.defaults.leadSource,
            contacts: [],
            intent: 'save',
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

    const setContact = <TKey extends keyof ContactForm>(
        index: number,
        key: TKey,
        value: ContactForm[TKey],
    ) => {
        const contacts = [...data.contacts];
        contacts[index] = {
            ...contacts[index],
            [key]: value,
        };
        setData('contacts', contacts);
    };

    const removeContact = (index: number) => {
        setData(
            'contacts',
            data.contacts.filter((_, contactIndex) => contactIndex !== index),
        );
    };

    const preventEnterSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
    };

    const submit = (intent: LeadForm['intent']) => {
        transform((values) => ({
            ...values,
            intent,
        }));
        post(LeadController.store.url());
    };

    return (
        <>
            <Head title="Create lead" />
            <form
                className="flex flex-col gap-4 p-4"
                onSubmit={preventEnterSubmit}
            >
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Create lead
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Add a supplier prospect for the acquisition team.
                        </p>
                    </div>
                    <Button asChild variant="outline">
                        <Link href={index.url()}>
                            <ArrowLeft data-icon="inline-start" />
                            Back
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
                            Minimum qualification needs a name, category, and
                            either a phone number or website.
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
                            {errors.business_name && (
                                <p className="text-sm text-destructive">
                                    {errors.business_name}
                                </p>
                            )}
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
                            {errors.website && (
                                <p className="text-sm text-destructive">
                                    {errors.website}
                                </p>
                            )}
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
                            {errors.phone && (
                                <p className="text-sm text-destructive">
                                    {errors.phone}
                                </p>
                            )}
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
                            {errors.email && (
                                <p className="text-sm text-destructive">
                                    {errors.email}
                                </p>
                            )}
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
                                    className="w-full"
                                >
                                    <SelectValue placeholder="Choose category" />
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
                            {errors.category && (
                                <p className="text-sm text-destructive">
                                    {errors.category}
                                </p>
                            )}
                        </div>
                        <div className="flex flex-col gap-2">
                            <Label>Source</Label>
                            <Select
                                onValueChange={(value) =>
                                    setData('source', value)
                                }
                                value={data.source}
                            >
                                <SelectTrigger className="w-full">
                                    <SelectValue />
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
                        </div>
                        <div className="flex flex-col gap-2">
                            <Label htmlFor="city">City</Label>
                            <Input
                                id="city"
                                onChange={(event) =>
                                    setData('city', event.target.value)
                                }
                                value={data.city}
                            />
                        </div>
                        <div className="flex flex-col gap-2">
                            <Label htmlFor="postcode">Postcode</Label>
                            <Input
                                id="postcode"
                                onChange={(event) =>
                                    setData('postcode', event.target.value)
                                }
                                value={data.postcode}
                            />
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
                            {errors.fit_notes && (
                                <p className="text-sm text-destructive">
                                    {errors.fit_notes}
                                </p>
                            )}
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Contacts</CardTitle>
                        <CardDescription>
                            Add the person Team B should ask for when calling.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-4">
                        {data.contacts.length === 0 && (
                            <p className="text-sm text-muted-foreground">
                                No contacts added yet.
                            </p>
                        )}
                        {data.contacts.map((contact, contactIndex) => (
                            <div
                                className="grid gap-3 rounded-md border p-4 md:grid-cols-2 xl:grid-cols-5"
                                key={contactIndex}
                            >
                                <div className="flex flex-col gap-2">
                                    <Label>Name</Label>
                                    <Input
                                        aria-invalid={Boolean(
                                            errors[
                                                `contacts.${contactIndex}.name`
                                            ],
                                        )}
                                        onChange={(event) =>
                                            setContact(
                                                contactIndex,
                                                'name',
                                                event.target.value,
                                            )
                                        }
                                        value={contact.name}
                                    />
                                    {errors[
                                        `contacts.${contactIndex}.name`
                                    ] && (
                                        <p className="text-sm text-destructive">
                                            {
                                                errors[
                                                    `contacts.${contactIndex}.name`
                                                ]
                                            }
                                        </p>
                                    )}
                                </div>
                                <div className="flex flex-col gap-2">
                                    <Label>Role</Label>
                                    <Input
                                        onChange={(event) =>
                                            setContact(
                                                contactIndex,
                                                'role_title',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Owner"
                                        value={contact.role_title}
                                    />
                                </div>
                                <div className="flex flex-col gap-2">
                                    <Label>Phone</Label>
                                    <Input
                                        onChange={(event) =>
                                            setContact(
                                                contactIndex,
                                                'phone',
                                                event.target.value,
                                            )
                                        }
                                        value={contact.phone}
                                    />
                                </div>
                                <div className="flex flex-col gap-2">
                                    <Label>Email</Label>
                                    <Input
                                        onChange={(event) =>
                                            setContact(
                                                contactIndex,
                                                'email',
                                                event.target.value,
                                            )
                                        }
                                        type="email"
                                        value={contact.email}
                                    />
                                </div>
                                <div className="flex items-end justify-between gap-3">
                                    <label className="flex items-center gap-2 pb-2 text-sm">
                                        <Checkbox
                                            checked={contact.is_decision_maker}
                                            onCheckedChange={(checked) =>
                                                setContact(
                                                    contactIndex,
                                                    'is_decision_maker',
                                                    checked === true,
                                                )
                                            }
                                        />
                                        Decision maker
                                    </label>
                                    {data.contacts.length > 1 && (
                                        <Button
                                            onClick={() =>
                                                removeContact(contactIndex)
                                            }
                                            size="icon"
                                            type="button"
                                            variant="ghost"
                                        >
                                            <Trash2 />
                                            <span className="sr-only">
                                                Remove contact
                                            </span>
                                        </Button>
                                    )}
                                </div>
                            </div>
                        ))}
                        <Button
                            onClick={() =>
                                setData('contacts', [
                                    ...data.contacts,
                                    emptyContact(),
                                ])
                            }
                            type="button"
                            variant="outline"
                        >
                            <Plus data-icon="inline-start" />
                            Add contact
                        </Button>
                    </CardContent>
                    <CardFooter className="flex flex-col items-stretch gap-3 sm:flex-row sm:items-center">
                        {canOverrideDuplicates && duplicates.length > 0 && (
                            <label className="flex items-center gap-2 text-sm">
                                <Checkbox
                                    checked={data.duplicate_override}
                                    onCheckedChange={(checked) =>
                                        setData(
                                            'duplicate_override',
                                            checked === true,
                                        )
                                    }
                                />
                                Admin duplicate override
                            </label>
                        )}
                        <div className="flex flex-1 justify-end gap-2">
                            <Button
                                disabled={processing}
                                onClick={() => submit('save')}
                                type="button"
                                variant="outline"
                            >
                                <Save data-icon="inline-start" />
                                Save
                            </Button>
                            <Button
                                disabled={processing}
                                onClick={() => submit('submit')}
                                type="button"
                            >
                                Save and submit
                            </Button>
                        </div>
                    </CardFooter>
                </Card>
            </form>
        </>
    );
}

LeadsCreate.layout = {
    breadcrumbs: [
        {
            title: 'Leads',
            href: index(),
        },
        {
            title: 'Create',
            href: '#',
        },
    ],
};
