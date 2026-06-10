import { Form, Head } from '@inertiajs/react';
import {
    Building2,
    CalendarClock,
    PhoneCall,
    Save,
    UserRoundPlus,
} from 'lucide-react';
import type { ReactNode } from 'react';
import BusinessLeadController from '@/actions/App/Http/Controllers/BusinessLeadController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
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
import { index } from '@/routes/business-leads';

type BusinessLead = {
    id: number;
    business_name: string;
    contact_name: string | null;
    phone: string;
    email: string | null;
    website: string | null;
    category: string | null;
    postcode: string | null;
    status: string;
    appointment_type: string | null;
    appointment_at: string | null;
    last_contacted_at: string | null;
    notes: string | null;
    caller_user_id: number | null;
    caller_user_name: string | null;
    assigned_to_user_id: number | null;
    assigned_to_user_name: string | null;
    created_by_user_name: string | null;
    updated_at: string | null;
};

type UserOption = {
    id: number;
    name: string;
};

type StatusCount = {
    label: string;
    count: number;
};

type SelectOption = {
    value: string;
    label: string;
};

type PageProps = {
    leads: BusinessLead[];
    users: UserOption[];
    statusOptions: Record<string, string>;
    appointmentTypeOptions: Record<string, string>;
    statusCounts: Record<string, StatusCount>;
    appointmentsDueToday: number;
};

export default function BusinessLeadIndex({
    leads,
    users,
    statusOptions,
    appointmentTypeOptions,
    statusCounts,
    appointmentsDueToday,
}: PageProps) {
    return (
        <>
            <Head title="Business leads" />

            <div className="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
                <div className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <Heading
                        title="Business leads"
                        description="Team A sources prospects, Team B books follow-ups, and Team C handles the meeting."
                    />

                    <div className="grid min-w-full grid-cols-2 gap-3 sm:grid-cols-3 lg:min-w-96">
                        {Object.entries(statusCounts).map(([status, item]) => (
                            <Card key={status} className="gap-1 rounded-lg p-3">
                                <CardContent className="p-0">
                                    <div className="text-2xl font-semibold">
                                        {item.count}
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {item.label}
                                    </div>
                                </CardContent>
                            </Card>
                        ))}
                        <Card className="gap-1 rounded-lg p-3">
                            <CardContent className="p-0">
                                <div className="flex items-center gap-2 text-2xl font-semibold">
                                    <CalendarClock className="size-5" />
                                    {appointmentsDueToday}
                                </div>
                                <div className="text-xs text-muted-foreground">
                                    Due today
                                </div>
                            </CardContent>
                        </Card>
                    </div>
                </div>

                <Card className="rounded-lg">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2 text-base">
                            <UserRoundPlus className="size-5" />
                            Add prospect
                        </CardTitle>
                    </CardHeader>

                    <Form
                        {...BusinessLeadController.store.form()}
                        resetOnSuccess
                        className="grid gap-4 px-6 pb-6"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                                    <Field
                                        label="Business name"
                                        error={errors.business_name}
                                    >
                                        <Input
                                            name="business_name"
                                            required
                                            placeholder="Local retailer Ltd"
                                        />
                                    </Field>

                                    <Field
                                        label="Contact"
                                        error={errors.contact_name}
                                    >
                                        <Input
                                            name="contact_name"
                                            placeholder="Decision maker"
                                        />
                                    </Field>

                                    <Field label="Phone" error={errors.phone}>
                                        <Input
                                            name="phone"
                                            required
                                            placeholder="020 0000 0000"
                                        />
                                    </Field>

                                    <Field label="Email" error={errors.email}>
                                        <Input
                                            type="email"
                                            name="email"
                                            placeholder="owner@example.com"
                                        />
                                    </Field>

                                    <Field
                                        label="Website"
                                        error={errors.website}
                                    >
                                        <Input
                                            type="url"
                                            name="website"
                                            placeholder="https://example.com"
                                        />
                                    </Field>

                                    <Field
                                        label="Category"
                                        error={errors.category}
                                    >
                                        <Input
                                            name="category"
                                            placeholder="Electronics, homeware..."
                                        />
                                    </Field>

                                    <Field
                                        label="Postcode"
                                        error={errors.postcode}
                                    >
                                        <Input
                                            name="postcode"
                                            placeholder="SW1A 1AA"
                                        />
                                    </Field>

                                    <Field
                                        label="Team B caller"
                                        error={errors.caller_user_id}
                                    >
                                        <SelectInput
                                            name="caller_user_id"
                                            defaultValue="__none"
                                            error={errors.caller_user_id}
                                            placeholder="Unassigned"
                                            options={userSelectOptions(users)}
                                        />
                                    </Field>

                                    <Field
                                        label="Team C meeting owner"
                                        error={errors.assigned_to_user_id}
                                    >
                                        <SelectInput
                                            name="assigned_to_user_id"
                                            defaultValue="__none"
                                            error={errors.assigned_to_user_id}
                                            placeholder="Unassigned"
                                            options={userSelectOptions(users)}
                                        />
                                    </Field>

                                    <Field label="Status" error={errors.status}>
                                        <SelectInput
                                            name="status"
                                            defaultValue="prospect_added"
                                            error={errors.status}
                                            placeholder="Select status"
                                            options={recordSelectOptions(
                                                statusOptions,
                                            )}
                                        />
                                    </Field>

                                    <Field
                                        label="Appointment type"
                                        error={errors.appointment_type}
                                    >
                                        <SelectInput
                                            name="appointment_type"
                                            defaultValue="__none"
                                            error={errors.appointment_type}
                                            placeholder="None booked"
                                            options={[
                                                {
                                                    value: '__none',
                                                    label: 'None booked',
                                                },
                                                ...recordSelectOptions(
                                                    appointmentTypeOptions,
                                                ),
                                            ]}
                                        />
                                    </Field>

                                    <Field
                                        label="Appointment time"
                                        error={errors.appointment_at}
                                    >
                                        <Input
                                            type="datetime-local"
                                            name="appointment_at"
                                        />
                                    </Field>

                                    <Field
                                        label="Last contacted"
                                        error={errors.last_contacted_at}
                                    >
                                        <Input
                                            type="datetime-local"
                                            name="last_contacted_at"
                                        />
                                    </Field>
                                </div>

                                <Field label="Notes" error={errors.notes}>
                                    <Textarea
                                        className="min-h-20"
                                        name="notes"
                                    />
                                </Field>

                                <div>
                                    <Button disabled={processing}>
                                        <UserRoundPlus data-icon="inline-start" />
                                        Add prospect
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                </Card>

                <Card className="gap-0 overflow-hidden rounded-lg">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2 text-base">
                            <Building2 className="size-5" />
                            Pipeline
                        </CardTitle>
                    </CardHeader>

                    {leads.length === 0 ? (
                        <CardContent className="py-12 text-center text-sm text-muted-foreground">
                            No prospects yet.
                        </CardContent>
                    ) : (
                        <div className="divide-y">
                            {leads.map((lead) => (
                                <LeadRow
                                    key={lead.id}
                                    lead={lead}
                                    users={users}
                                    statusOptions={statusOptions}
                                    appointmentTypeOptions={
                                        appointmentTypeOptions
                                    }
                                />
                            ))}
                        </div>
                    )}
                </Card>
            </div>
        </>
    );
}

function LeadRow({
    lead,
    users,
    statusOptions,
    appointmentTypeOptions,
}: {
    lead: BusinessLead;
    users: UserOption[];
    statusOptions: Record<string, string>;
    appointmentTypeOptions: Record<string, string>;
}) {
    return (
        <Form
            {...BusinessLeadController.update.form(lead.id)}
            options={{ preserveScroll: true }}
            className="grid gap-4 p-4 xl:grid-cols-[minmax(18rem,1.2fr)_minmax(28rem,2fr)]"
        >
            {({ errors, processing }) => (
                <>
                    <div className="flex flex-col gap-2">
                        <div className="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h3 className="font-semibold">
                                    {lead.business_name}
                                </h3>
                                <div className="text-sm text-muted-foreground">
                                    {lead.contact_name || 'No contact'} ·{' '}
                                    {lead.postcode || 'No postcode'}
                                </div>
                            </div>
                            <Badge variant="outline">
                                {statusOptions[lead.status]}
                            </Badge>
                        </div>

                        <div className="grid gap-2 text-sm text-muted-foreground sm:grid-cols-2">
                            <div className="flex items-center gap-2">
                                <PhoneCall className="size-4" />
                                {lead.phone}
                            </div>
                            <div>{lead.email || 'No email'}</div>
                            <div>{lead.category || 'No category'}</div>
                            <div>
                                Team B: {lead.caller_user_name || 'Unassigned'}
                            </div>
                            <div>
                                Team C:{' '}
                                {lead.assigned_to_user_name || 'Unassigned'}
                            </div>
                            <div>
                                Added by:{' '}
                                {lead.created_by_user_name || 'Unknown'}
                            </div>
                            <div>Updated {lead.updated_at}</div>
                        </div>
                    </div>

                    <div className="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                        <input
                            type="hidden"
                            name="business_name"
                            value={lead.business_name}
                        />
                        <input
                            type="hidden"
                            name="contact_name"
                            value={lead.contact_name ?? ''}
                        />
                        <input type="hidden" name="phone" value={lead.phone} />
                        <input
                            type="hidden"
                            name="email"
                            value={lead.email ?? ''}
                        />
                        <input
                            type="hidden"
                            name="website"
                            value={lead.website ?? ''}
                        />
                        <input
                            type="hidden"
                            name="category"
                            value={lead.category ?? ''}
                        />
                        <input
                            type="hidden"
                            name="postcode"
                            value={lead.postcode ?? ''}
                        />
                        <input
                            type="hidden"
                            name="last_contacted_at"
                            value={lead.last_contacted_at ?? ''}
                        />

                        <Field label="Status" error={errors.status}>
                            <SelectInput
                                name="status"
                                defaultValue={lead.status}
                                error={errors.status}
                                placeholder="Select status"
                                options={recordSelectOptions(statusOptions)}
                            />
                        </Field>

                        <Field
                            label="Team B caller"
                            error={errors.caller_user_id}
                        >
                            <SelectInput
                                name="caller_user_id"
                                defaultValue={
                                    lead.caller_user_id?.toString() ?? '__none'
                                }
                                error={errors.caller_user_id}
                                placeholder="Unassigned"
                                options={userSelectOptions(users)}
                            />
                        </Field>

                        <Field
                            label="Team C meeting owner"
                            error={errors.assigned_to_user_id}
                        >
                            <SelectInput
                                name="assigned_to_user_id"
                                defaultValue={
                                    lead.assigned_to_user_id?.toString() ??
                                    '__none'
                                }
                                error={errors.assigned_to_user_id}
                                placeholder="Unassigned"
                                options={userSelectOptions(users)}
                            />
                        </Field>

                        <Field
                            label="Appointment type"
                            error={errors.appointment_type}
                        >
                            <SelectInput
                                name="appointment_type"
                                defaultValue={lead.appointment_type ?? '__none'}
                                error={errors.appointment_type}
                                placeholder="None booked"
                                options={[
                                    {
                                        value: '__none',
                                        label: 'None booked',
                                    },
                                    ...recordSelectOptions(
                                        appointmentTypeOptions,
                                    ),
                                ]}
                            />
                        </Field>

                        <Field
                            label="Appointment time"
                            error={errors.appointment_at}
                        >
                            <Input
                                type="datetime-local"
                                name="appointment_at"
                                defaultValue={lead.appointment_at ?? ''}
                            />
                        </Field>

                        <div className="md:col-span-2 xl:col-span-3">
                            <Field label="Notes" error={errors.notes}>
                                <Textarea
                                    className="min-h-20"
                                    name="notes"
                                    defaultValue={lead.notes ?? ''}
                                />
                            </Field>
                        </div>

                        <div className="flex items-end">
                            <Button className="w-full" disabled={processing}>
                                <Save data-icon="inline-start" />
                                Save
                            </Button>
                        </div>
                    </div>
                </>
            )}
        </Form>
    );
}

function Field({
    label,
    error,
    children,
}: {
    label: string;
    error?: string;
    children: ReactNode;
}) {
    return (
        <div className="grid gap-2" data-invalid={error ? true : undefined}>
            <Label>{label}</Label>
            {children}
            <InputError message={error} />
        </div>
    );
}

function SelectInput({
    name,
    defaultValue,
    placeholder,
    options,
    error,
}: {
    name: string;
    defaultValue: string;
    placeholder: string;
    options: SelectOption[];
    error?: string;
}) {
    return (
        <Select name={name} defaultValue={defaultValue}>
            <SelectTrigger className="w-full" aria-invalid={Boolean(error)}>
                <SelectValue placeholder={placeholder} />
            </SelectTrigger>
            <SelectContent>
                <SelectGroup>
                    {options.map((option) => (
                        <SelectItem key={option.value} value={option.value}>
                            {option.label}
                        </SelectItem>
                    ))}
                </SelectGroup>
            </SelectContent>
        </Select>
    );
}

function userSelectOptions(users: UserOption[]): SelectOption[] {
    return [
        {
            value: '__none',
            label: 'Unassigned',
        },
        ...users.map((user) => ({
            value: user.id.toString(),
            label: user.name,
        })),
    ];
}

function recordSelectOptions(options: Record<string, string>): SelectOption[] {
    return Object.entries(options).map(([value, label]) => ({
        value,
        label,
    }));
}

BusinessLeadIndex.layout = {
    breadcrumbs: [
        {
            title: 'Business leads',
            href: index(),
        },
    ],
};
