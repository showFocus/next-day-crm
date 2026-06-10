import { Form, Link } from '@inertiajs/react';
import { ArrowLeft, Save } from 'lucide-react';
import type { ReactNode } from 'react';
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
import type {
    BusinessRecord,
    FormAction,
    LeadFormOptions,
    SelectOption,
    UserOption,
} from './types';

type Workflow = 'prospect' | 'lead' | 'appointment';

type Props = LeadFormOptions & {
    cancelHref: string;
    defaultStatus: string;
    form: FormAction;
    lead: BusinessRecord | null;
    pipelineAction?: ReactNode;
    pipelineDescription?: string;
    pipelineStage?: string;
    submitLabel: string;
    title: string;
    workflow: Workflow;
};

export function RecordForm({
    appointmentTypeOptions,
    cancelHref,
    defaultStatus,
    form,
    lead,
    pipelineAction,
    pipelineDescription,
    pipelineStage,
    statusOptions,
    submitLabel,
    title,
    users,
    workflow,
}: Props) {
    return (
        <Card className="rounded-lg">
            <CardHeader>
                <CardTitle>{title}</CardTitle>
            </CardHeader>

            <CardContent>
                {pipelineStage && (
                    <div className="mb-6 flex flex-wrap items-start justify-between gap-4 rounded-lg border bg-muted/30 p-4">
                        <div className="grid gap-2">
                            <div className="text-sm font-medium">
                                Pipeline stage
                            </div>
                            <Badge variant="secondary">{pipelineStage}</Badge>
                            {pipelineDescription && (
                                <p className="text-sm text-muted-foreground">
                                    {pipelineDescription}
                                </p>
                            )}
                        </div>

                        {pipelineAction}
                    </div>
                )}

                <Form {...form} className="grid gap-6">
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                                <Field
                                    label="Business name"
                                    error={errors.business_name}
                                >
                                    <Input
                                        name="business_name"
                                        required
                                        defaultValue={lead?.business_name ?? ''}
                                        placeholder="Local retailer Ltd"
                                    />
                                </Field>

                                <Field
                                    label="Contact"
                                    error={errors.contact_name}
                                >
                                    <Input
                                        name="contact_name"
                                        defaultValue={lead?.contact_name ?? ''}
                                        placeholder="Decision maker"
                                    />
                                </Field>

                                <Field label="Phone" error={errors.phone}>
                                    <Input
                                        name="phone"
                                        required
                                        defaultValue={lead?.phone ?? ''}
                                        placeholder="020 0000 0000"
                                    />
                                </Field>

                                <Field label="Email" error={errors.email}>
                                    <Input
                                        type="email"
                                        name="email"
                                        defaultValue={lead?.email ?? ''}
                                        placeholder="owner@example.com"
                                    />
                                </Field>

                                <Field label="Website" error={errors.website}>
                                    <Input
                                        type="url"
                                        name="website"
                                        defaultValue={lead?.website ?? ''}
                                        placeholder="https://example.com"
                                    />
                                </Field>

                                <Field label="Category" error={errors.category}>
                                    <Input
                                        name="category"
                                        defaultValue={lead?.category ?? ''}
                                        placeholder="Electronics, homeware..."
                                    />
                                </Field>

                                <Field label="Postcode" error={errors.postcode}>
                                    <Input
                                        name="postcode"
                                        defaultValue={lead?.postcode ?? ''}
                                        placeholder="SW1A 1AA"
                                    />
                                </Field>

                                {workflow === 'prospect' ? (
                                    <input
                                        type="hidden"
                                        name="status"
                                        value={lead?.status ?? defaultStatus}
                                    />
                                ) : (
                                    <Field label="Status" error={errors.status}>
                                        <SelectInput
                                            name="status"
                                            defaultValue={
                                                lead?.status ?? defaultStatus
                                            }
                                            error={errors.status}
                                            placeholder="Select status"
                                            options={recordSelectOptions(
                                                statusOptions,
                                            )}
                                        />
                                    </Field>
                                )}

                                {(workflow === 'lead' ||
                                    workflow === 'appointment') && (
                                    <>
                                        <Field
                                            label="Team B caller"
                                            error={errors.caller_user_id}
                                        >
                                            <SelectInput
                                                name="caller_user_id"
                                                defaultValue={
                                                    lead?.caller_user_id?.toString() ??
                                                    '__none'
                                                }
                                                error={errors.caller_user_id}
                                                placeholder="Unassigned"
                                                options={userSelectOptions(
                                                    users,
                                                )}
                                            />
                                        </Field>

                                        <Field
                                            label="Last contacted"
                                            error={errors.last_contacted_at}
                                        >
                                            <Input
                                                type="datetime-local"
                                                name="last_contacted_at"
                                                defaultValue={
                                                    lead?.last_contacted_at ??
                                                    ''
                                                }
                                            />
                                        </Field>
                                    </>
                                )}

                                {workflow === 'appointment' && (
                                    <>
                                        <Field
                                            label="Team C meeting owner"
                                            error={errors.assigned_to_user_id}
                                        >
                                            <SelectInput
                                                name="assigned_to_user_id"
                                                defaultValue={
                                                    lead?.assigned_to_user_id?.toString() ??
                                                    '__none'
                                                }
                                                error={
                                                    errors.assigned_to_user_id
                                                }
                                                placeholder="Unassigned"
                                                options={userSelectOptions(
                                                    users,
                                                )}
                                            />
                                        </Field>

                                        <Field
                                            label="Appointment type"
                                            error={errors.appointment_type}
                                        >
                                            <SelectInput
                                                name="appointment_type"
                                                defaultValue={
                                                    lead?.appointment_type ??
                                                    'follow_up_call'
                                                }
                                                error={errors.appointment_type}
                                                placeholder="Select appointment type"
                                                options={recordSelectOptions(
                                                    appointmentTypeOptions,
                                                )}
                                            />
                                        </Field>

                                        <Field
                                            label="Appointment time"
                                            error={errors.appointment_at}
                                        >
                                            <Input
                                                type="datetime-local"
                                                name="appointment_at"
                                                defaultValue={
                                                    lead?.appointment_at ?? ''
                                                }
                                            />
                                        </Field>
                                    </>
                                )}
                            </div>

                            <Field label="Notes" error={errors.notes}>
                                <Textarea
                                    className="min-h-24"
                                    name="notes"
                                    defaultValue={lead?.notes ?? ''}
                                />
                            </Field>

                            <div className="flex flex-wrap items-center gap-3">
                                <Button disabled={processing}>
                                    <Save data-icon="inline-start" />
                                    {submitLabel}
                                </Button>

                                <Button variant="outline" asChild>
                                    <Link href={cancelHref}>
                                        <ArrowLeft data-icon="inline-start" />
                                        Cancel
                                    </Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </CardContent>
        </Card>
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
