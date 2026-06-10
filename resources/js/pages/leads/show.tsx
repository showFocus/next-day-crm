import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    CalendarPlus,
    Check,
    CircleDollarSign,
    ClipboardList,
    Pencil,
    Phone,
    RotateCcw,
    UserPlus,
    X,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import LeadController from '@/actions/App/Http/Controllers/LeadController';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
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
import { edit, index } from '@/routes/leads';

type Option = {
    value: string;
    label: string;
};

type UserOption = {
    id: number;
    name: string;
};

type Contact = {
    id: number;
    name: string;
    role_title: string | null;
    phone: string | null;
    email: string | null;
    is_decision_maker: boolean;
};

type Activity = {
    id: number;
    type_label: string;
    outcome_label: string | null;
    body: string | null;
    user_name: string | null;
    occurred_at: string | null;
};

type Appointment = {
    id: number;
    scheduled_label: string | null;
    format_label: string;
    location_notes: string | null;
    outcome: string | null;
    outcome_label: string | null;
    set_by_name: string | null;
    assigned_to_name: string | null;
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
    stage_label: string;
    source_label: string;
    owner_name: string | null;
    creator_name: string | null;
    lost_reason_label: string | null;
    revisit_at: string | null;
    contacts: Contact[];
    activities: Activity[];
    appointments: Appointment[];
};

type Actions = {
    submitForQualification: boolean;
    claimForContacting: boolean;
    bookAppointment: boolean;
    markWon: boolean;
    markLost: boolean;
    reopen: boolean;
    addContact: boolean;
    editLead: boolean;
};

type Props = {
    lead: Lead;
    options: {
        activityTypes: Option[];
        callOutcomes: Option[];
        appointmentFormats: Option[];
        appointmentOutcomes: Option[];
        defaults: {
            activityType: string;
            callActivityType: string;
            callbackRequestedOutcome: string;
            appointmentFormat: string;
            appointmentOutcome: string;
        };
        lostReasons: Option[];
    };
    fieldReps: UserOption[];
    actions: Actions;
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

export default function LeadShow({ actions, fieldReps, lead, options }: Props) {
    const [contactOpen, setContactOpen] = useState(false);
    const [appointmentOpen, setAppointmentOpen] = useState(false);
    const [lostOpen, setLostOpen] = useState(false);
    const [outcomeAppointment, setOutcomeAppointment] =
        useState<Appointment | null>(null);

    const activityForm = useForm({
        type: options.defaults.activityType,
        outcome: '',
        body: '',
        callback_due_at: '',
        callback_notes: '',
    });
    const contactForm = useForm({
        name: '',
        role_title: '',
        phone: '',
        email: '',
        is_decision_maker: false,
    });
    const appointmentForm = useForm({
        assigned_to: '',
        scheduled_at: '',
        format: options.defaults.appointmentFormat,
        location_notes: '',
    });
    const lostForm = useForm({
        lost_reason: '',
        lost_reason_notes: '',
        revisit_at: '',
    });
    const outcomeForm = useForm({
        outcome: options.defaults.appointmentOutcome,
        outcome_notes: '',
        rescheduled_scheduled_at: '',
    });

    const postAction = (url: string) => {
        router.post(url, {}, { preserveScroll: true });
    };

    const submitActivity = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        activityForm.post(LeadController.storeActivity.url(lead.id), {
            preserveScroll: true,
            onSuccess: () =>
                activityForm.reset(
                    'body',
                    'outcome',
                    'callback_due_at',
                    'callback_notes',
                ),
        });
    };

    const submitContact = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        contactForm.post(LeadController.storeContact.url(lead.id), {
            preserveScroll: true,
            onSuccess: () => {
                contactForm.reset();
                setContactOpen(false);
            },
        });
    };

    const submitAppointment = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        appointmentForm.post(LeadController.bookAppointment.url(lead.id), {
            preserveScroll: true,
            onSuccess: () => {
                appointmentForm.reset();
                setAppointmentOpen(false);
            },
        });
    };

    const submitLost = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        lostForm.post(LeadController.markLost.url(lead.id), {
            preserveScroll: true,
            onSuccess: () => setLostOpen(false),
        });
    };

    const submitOutcome = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (!outcomeAppointment) {
            return;
        }

        outcomeForm.post(
            LeadController.recordAppointmentOutcome.url([
                lead.id,
                outcomeAppointment.id,
            ]),
            {
                preserveScroll: true,
                onSuccess: () => {
                    outcomeForm.reset();
                    setOutcomeAppointment(null);
                },
            },
        );
    };

    return (
        <>
            <Head title={lead.business_name} />
            <div className="flex flex-col gap-4 p-4">
                <div className="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                    <div className="flex flex-col gap-2">
                        <Button
                            asChild
                            className="w-fit"
                            size="sm"
                            variant="outline"
                        >
                            <Link href={index.url()}>
                                <ArrowLeft data-icon="inline-start" />
                                Leads
                            </Link>
                        </Button>
                        <div>
                            <div className="flex flex-wrap items-center gap-2">
                                <h1 className="text-2xl font-semibold tracking-tight">
                                    {lead.business_name}
                                </h1>
                                <Badge variant="secondary">
                                    {lead.stage_label}
                                </Badge>
                            </div>
                            <p className="text-sm text-muted-foreground">
                                {[lead.category, lead.city, lead.postcode]
                                    .filter(Boolean)
                                    .join(' · ')}
                            </p>
                        </div>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        {actions.editLead && (
                            <Button asChild size="sm" variant="outline">
                                <Link href={edit.url(lead.id)}>
                                    <Pencil data-icon="inline-start" />
                                    Edit
                                </Link>
                            </Button>
                        )}
                        {actions.submitForQualification && (
                            <Button
                                onClick={() =>
                                    postAction(
                                        LeadController.submitForQualification.url(
                                            lead.id,
                                        ),
                                    )
                                }
                                size="sm"
                                type="button"
                            >
                                <Check data-icon="inline-start" />
                                Qualify
                            </Button>
                        )}
                        {actions.claimForContacting && (
                            <Button
                                onClick={() =>
                                    postAction(
                                        LeadController.claimForContacting.url(
                                            lead.id,
                                        ),
                                    )
                                }
                                size="sm"
                                type="button"
                            >
                                <Phone data-icon="inline-start" />
                                Claim
                            </Button>
                        )}
                        {actions.bookAppointment && (
                            <BookAppointmentDialog
                                fieldReps={fieldReps}
                                form={appointmentForm}
                                onSubmit={submitAppointment}
                                open={appointmentOpen}
                                options={options}
                                setOpen={setAppointmentOpen}
                            />
                        )}
                        {actions.markWon && (
                            <Button
                                onClick={() =>
                                    postAction(
                                        LeadController.markWon.url(lead.id),
                                    )
                                }
                                size="sm"
                                type="button"
                            >
                                <CircleDollarSign data-icon="inline-start" />
                                Won
                            </Button>
                        )}
                        {actions.markLost && (
                            <LostDialog
                                form={lostForm}
                                onSubmit={submitLost}
                                open={lostOpen}
                                options={options}
                                setOpen={setLostOpen}
                            />
                        )}
                        {actions.reopen && (
                            <Button
                                onClick={() =>
                                    postAction(
                                        LeadController.reopen.url(lead.id),
                                    )
                                }
                                size="sm"
                                type="button"
                            >
                                <RotateCcw data-icon="inline-start" />
                                Reopen
                            </Button>
                        )}
                    </div>
                </div>

                {lead.lost_reason_label && (
                    <Alert>
                        <AlertDescription>
                            Lost: {lead.lost_reason_label}
                            {lead.revisit_at
                                ? ` · revisit ${lead.revisit_at}`
                                : ''}
                        </AlertDescription>
                    </Alert>
                )}

                <div className="grid gap-4 xl:grid-cols-[minmax(0,1fr)_360px]">
                    <div className="flex flex-col gap-4">
                        <Card id="call-logger">
                            <CardHeader>
                                <CardTitle>Quick log</CardTitle>
                                <CardDescription>
                                    {lead.owner_name ?? 'Unowned'} ·{' '}
                                    {lead.source_label}
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <form
                                    className="grid gap-3 md:grid-cols-4"
                                    onSubmit={submitActivity}
                                >
                                    <Select
                                        onValueChange={(value) =>
                                            activityForm.setData('type', value)
                                        }
                                        value={activityForm.data.type}
                                    >
                                        <SelectTrigger className="w-full">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectGroup>
                                                {options.activityTypes.map(
                                                    (type) => (
                                                        <SelectItem
                                                            key={type.value}
                                                            value={type.value}
                                                        >
                                                            {type.label}
                                                        </SelectItem>
                                                    ),
                                                )}
                                            </SelectGroup>
                                        </SelectContent>
                                    </Select>
                                    {activityForm.data.type ===
                                        options.defaults.callActivityType && (
                                        <Select
                                            onValueChange={(value) =>
                                                activityForm.setData(
                                                    'outcome',
                                                    value,
                                                )
                                            }
                                            value={activityForm.data.outcome}
                                        >
                                            <SelectTrigger className="w-full">
                                                <SelectValue placeholder="Outcome" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectGroup>
                                                    {options.callOutcomes.map(
                                                        (outcome) => (
                                                            <SelectItem
                                                                key={
                                                                    outcome.value
                                                                }
                                                                value={
                                                                    outcome.value
                                                                }
                                                            >
                                                                {outcome.label}
                                                            </SelectItem>
                                                        ),
                                                    )}
                                                </SelectGroup>
                                            </SelectContent>
                                        </Select>
                                    )}
                                    <Textarea
                                        className="md:col-span-2"
                                        onChange={(event) =>
                                            activityForm.setData(
                                                'body',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Note"
                                        value={activityForm.data.body}
                                    />
                                    {activityForm.data.outcome ===
                                        options.defaults
                                            .callbackRequestedOutcome && (
                                        <>
                                            <Input
                                                onChange={(event) =>
                                                    activityForm.setData(
                                                        'callback_due_at',
                                                        event.target.value,
                                                    )
                                                }
                                                type="datetime-local"
                                                value={
                                                    activityForm.data
                                                        .callback_due_at
                                                }
                                            />
                                            <Input
                                                className="md:col-span-2"
                                                onChange={(event) =>
                                                    activityForm.setData(
                                                        'callback_notes',
                                                        event.target.value,
                                                    )
                                                }
                                                placeholder="Callback notes"
                                                value={
                                                    activityForm.data
                                                        .callback_notes
                                                }
                                            />
                                        </>
                                    )}
                                    <Button
                                        disabled={activityForm.processing}
                                        type="submit"
                                    >
                                        <ClipboardList data-icon="inline-start" />
                                        Log
                                    </Button>
                                    <FieldError
                                        errors={activityForm.errors}
                                        name="callback_due_at"
                                    />
                                </form>
                            </CardContent>
                        </Card>

                        <Timeline activities={lead.activities} />
                    </div>

                    <div className="flex flex-col gap-4">
                        <BusinessCard lead={lead} />
                        <ContactsCard
                            actions={actions}
                            contactForm={contactForm}
                            contacts={lead.contacts}
                            leadId={lead.id}
                            onSubmit={submitContact}
                            open={contactOpen}
                            setOpen={setContactOpen}
                        />
                        <AppointmentsCard
                            appointments={lead.appointments}
                            onRecordOutcome={setOutcomeAppointment}
                        />
                    </div>
                </div>

                <AppointmentOutcomeDialog
                    appointment={outcomeAppointment}
                    form={outcomeForm}
                    onSubmit={submitOutcome}
                    options={options}
                    setAppointment={setOutcomeAppointment}
                />
            </div>
        </>
    );
}

function BookAppointmentDialog({
    fieldReps,
    form,
    onSubmit,
    open,
    options,
    setOpen,
}: {
    fieldReps: UserOption[];
    form: ReturnType<
        typeof useForm<{
            assigned_to: string;
            scheduled_at: string;
            format: string;
            location_notes: string;
        }>
    >;
    onSubmit: (event: FormEvent<HTMLFormElement>) => void;
    open: boolean;
    options: Props['options'];
    setOpen: (open: boolean) => void;
}) {
    return (
        <Dialog onOpenChange={setOpen} open={open}>
            <DialogTrigger asChild>
                <Button size="sm" type="button">
                    <CalendarPlus data-icon="inline-start" />
                    Book
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Book appointment</DialogTitle>
                    <DialogDescription>
                        Assign a field rep and date.
                    </DialogDescription>
                </DialogHeader>
                <form className="flex flex-col gap-4" onSubmit={onSubmit}>
                    <div className="flex flex-col gap-2">
                        <Label>Field rep</Label>
                        <Select
                            onValueChange={(value) =>
                                form.setData('assigned_to', value)
                            }
                            value={form.data.assigned_to}
                        >
                            <SelectTrigger className="w-full">
                                <SelectValue placeholder="Choose rep" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    {fieldReps.map((rep) => (
                                        <SelectItem
                                            key={rep.id}
                                            value={String(rep.id)}
                                        >
                                            {rep.name}
                                        </SelectItem>
                                    ))}
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                        <FieldError errors={form.errors} name="assigned_to" />
                    </div>
                    <div className="flex flex-col gap-2">
                        <Label htmlFor="scheduled_at">Date and time</Label>
                        <Input
                            id="scheduled_at"
                            onChange={(event) =>
                                form.setData('scheduled_at', event.target.value)
                            }
                            type="datetime-local"
                            value={form.data.scheduled_at}
                        />
                        <FieldError errors={form.errors} name="scheduled_at" />
                    </div>
                    <div className="flex flex-col gap-2">
                        <Label>Format</Label>
                        <Select
                            onValueChange={(value) =>
                                form.setData('format', value)
                            }
                            value={form.data.format}
                        >
                            <SelectTrigger className="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    {options.appointmentFormats.map(
                                        (format) => (
                                            <SelectItem
                                                key={format.value}
                                                value={format.value}
                                            >
                                                {format.label}
                                            </SelectItem>
                                        ),
                                    )}
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                    </div>
                    <div className="flex flex-col gap-2">
                        <Label htmlFor="location_notes">Location notes</Label>
                        <Textarea
                            id="location_notes"
                            onChange={(event) =>
                                form.setData(
                                    'location_notes',
                                    event.target.value,
                                )
                            }
                            value={form.data.location_notes}
                        />
                    </div>
                    <DialogFooter>
                        <Button disabled={form.processing} type="submit">
                            Book appointment
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function LostDialog({
    form,
    onSubmit,
    open,
    options,
    setOpen,
}: {
    form: ReturnType<
        typeof useForm<{
            lost_reason: string;
            lost_reason_notes: string;
            revisit_at: string;
        }>
    >;
    onSubmit: (event: FormEvent<HTMLFormElement>) => void;
    open: boolean;
    options: Props['options'];
    setOpen: (open: boolean) => void;
}) {
    return (
        <Dialog onOpenChange={setOpen} open={open}>
            <DialogTrigger asChild>
                <Button size="sm" type="button" variant="outline">
                    <X data-icon="inline-start" />
                    Lost
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Mark lost</DialogTitle>
                    <DialogDescription>
                        Record the reason and optional revisit date.
                    </DialogDescription>
                </DialogHeader>
                <form className="flex flex-col gap-4" onSubmit={onSubmit}>
                    <div className="flex flex-col gap-2">
                        <Label>Reason</Label>
                        <Select
                            onValueChange={(value) =>
                                form.setData('lost_reason', value)
                            }
                            value={form.data.lost_reason}
                        >
                            <SelectTrigger className="w-full">
                                <SelectValue placeholder="Choose reason" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    {options.lostReasons.map((reason) => (
                                        <SelectItem
                                            key={reason.value}
                                            value={reason.value}
                                        >
                                            {reason.label}
                                        </SelectItem>
                                    ))}
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                        <FieldError errors={form.errors} name="lost_reason" />
                    </div>
                    <Input
                        onChange={(event) =>
                            form.setData('revisit_at', event.target.value)
                        }
                        type="date"
                        value={form.data.revisit_at}
                    />
                    <Textarea
                        onChange={(event) =>
                            form.setData(
                                'lost_reason_notes',
                                event.target.value,
                            )
                        }
                        placeholder="Notes"
                        value={form.data.lost_reason_notes}
                    />
                    <DialogFooter>
                        <Button disabled={form.processing} type="submit">
                            Mark lost
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function Timeline({ activities }: { activities: Activity[] }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Timeline</CardTitle>
            </CardHeader>
            <CardContent className="flex flex-col gap-3">
                {activities.map((activity) => (
                    <div className="rounded-md border p-3" key={activity.id}>
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div className="flex items-center gap-2">
                                <Badge variant="secondary">
                                    {activity.type_label}
                                </Badge>
                                {activity.outcome_label && (
                                    <span className="text-sm text-muted-foreground">
                                        {activity.outcome_label}
                                    </span>
                                )}
                            </div>
                            <span className="text-sm text-muted-foreground">
                                {activity.occurred_at}
                            </span>
                        </div>
                        {activity.body && (
                            <p className="mt-2 text-sm">{activity.body}</p>
                        )}
                        <p className="mt-2 text-xs text-muted-foreground">
                            {activity.user_name ?? 'System'}
                        </p>
                    </div>
                ))}
                {activities.length === 0 && (
                    <p className="text-sm text-muted-foreground">
                        No activity yet.
                    </p>
                )}
            </CardContent>
        </Card>
    );
}

function BusinessCard({ lead }: { lead: Lead }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Business</CardTitle>
            </CardHeader>
            <CardContent className="flex flex-col gap-3 text-sm">
                {[
                    ['Website', lead.website ?? 'Missing'],
                    ['Phone', lead.phone ?? 'Missing'],
                    ['Email', lead.email ?? 'Missing'],
                    ['Created by', lead.creator_name ?? 'Unknown'],
                ].map(([label, value]) => (
                    <div key={label}>
                        <div className="text-muted-foreground">{label}</div>
                        <div className="font-medium">{value}</div>
                    </div>
                ))}
                {lead.fit_notes && (
                    <div>
                        <div className="text-muted-foreground">Fit notes</div>
                        <div>{lead.fit_notes}</div>
                    </div>
                )}
            </CardContent>
        </Card>
    );
}

function ContactsCard({
    actions,
    contactForm,
    contacts,
    leadId,
    onSubmit,
    open,
    setOpen,
}: {
    actions: Actions;
    contactForm: ReturnType<
        typeof useForm<{
            name: string;
            role_title: string;
            phone: string;
            email: string;
            is_decision_maker: boolean;
        }>
    >;
    contacts: Contact[];
    leadId: number;
    onSubmit: (event: FormEvent<HTMLFormElement>) => void;
    open: boolean;
    setOpen: (open: boolean) => void;
}) {
    const [editOpen, setEditOpen] = useState(false);
    const [editingContact, setEditingContact] = useState<Contact | null>(null);
    const editForm = useForm({
        name: '',
        role_title: '',
        phone: '',
        email: '',
        is_decision_maker: false,
    });

    const editContact = (contact: Contact) => {
        setEditingContact(contact);
        editForm.clearErrors();
        editForm.setData({
            name: contact.name,
            role_title: contact.role_title ?? '',
            phone: contact.phone ?? '',
            email: contact.email ?? '',
            is_decision_maker: contact.is_decision_maker,
        });
        setEditOpen(true);
    };

    const submitEdit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (!editingContact) {
            return;
        }

        editForm.put(
            LeadController.updateContact.url([leadId, editingContact.id]),
            {
                preserveScroll: true,
                onSuccess: () => {
                    setEditOpen(false);
                    setEditingContact(null);
                },
            },
        );
    };

    return (
        <Card>
            <CardHeader className="flex-row items-center justify-between">
                <CardTitle>Contacts</CardTitle>
                {actions.addContact && (
                    <Dialog onOpenChange={setOpen} open={open}>
                        <DialogTrigger asChild>
                            <Button size="sm" type="button" variant="outline">
                                <UserPlus data-icon="inline-start" />
                                Add
                            </Button>
                        </DialogTrigger>
                        <DialogContent>
                            <DialogHeader>
                                <DialogTitle>Add contact</DialogTitle>
                                <DialogDescription>
                                    Add a person for this lead.
                                </DialogDescription>
                            </DialogHeader>
                            <form
                                className="flex flex-col gap-4"
                                onSubmit={onSubmit}
                            >
                                <Input
                                    onChange={(event) =>
                                        contactForm.setData(
                                            'name',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Name"
                                    value={contactForm.data.name}
                                />
                                <FieldError
                                    errors={contactForm.errors}
                                    name="name"
                                />
                                <Input
                                    onChange={(event) =>
                                        contactForm.setData(
                                            'role_title',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Role"
                                    value={contactForm.data.role_title}
                                />
                                <Input
                                    onChange={(event) =>
                                        contactForm.setData(
                                            'phone',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Phone"
                                    value={contactForm.data.phone}
                                />
                                <Input
                                    onChange={(event) =>
                                        contactForm.setData(
                                            'email',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Email"
                                    type="email"
                                    value={contactForm.data.email}
                                />
                                <label className="flex items-center gap-2 text-sm">
                                    <Checkbox
                                        checked={
                                            contactForm.data.is_decision_maker
                                        }
                                        onCheckedChange={(checked) =>
                                            contactForm.setData(
                                                'is_decision_maker',
                                                checked === true,
                                            )
                                        }
                                    />
                                    Decision maker
                                </label>
                                <DialogFooter>
                                    <Button
                                        disabled={contactForm.processing}
                                        type="submit"
                                    >
                                        Add contact
                                    </Button>
                                </DialogFooter>
                            </form>
                        </DialogContent>
                    </Dialog>
                )}
            </CardHeader>
            <CardContent className="flex flex-col gap-3">
                {contacts.map((contact) => (
                    <div className="rounded-md border p-3" key={contact.id}>
                        <div className="flex items-center justify-between gap-2">
                            <div className="font-medium">{contact.name}</div>
                            <div className="flex items-center gap-2">
                                {contact.is_decision_maker && (
                                    <Badge variant="secondary">
                                        Decision maker
                                    </Badge>
                                )}
                                {actions.addContact && (
                                    <Button
                                        onClick={() => editContact(contact)}
                                        size="sm"
                                        type="button"
                                        variant="ghost"
                                    >
                                        <Pencil data-icon="inline-start" />
                                        Edit
                                    </Button>
                                )}
                            </div>
                        </div>
                        <p className="text-sm text-muted-foreground">
                            {contact.role_title ?? 'Contact'}
                        </p>
                        <div className="mt-2 flex flex-col gap-1 text-sm">
                            {contact.phone && <span>{contact.phone}</span>}
                            {contact.email && <span>{contact.email}</span>}
                        </div>
                    </div>
                ))}
                {contacts.length === 0 && (
                    <p className="text-sm text-muted-foreground">
                        No contacts yet.
                    </p>
                )}
            </CardContent>
            <Dialog
                onOpenChange={(nextOpen) => {
                    setEditOpen(nextOpen);

                    if (!nextOpen) {
                        setEditingContact(null);
                    }
                }}
                open={editOpen}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Edit contact</DialogTitle>
                        <DialogDescription>
                            Update the person tied to this lead.
                        </DialogDescription>
                    </DialogHeader>
                    <form className="flex flex-col gap-4" onSubmit={submitEdit}>
                        <Input
                            onChange={(event) =>
                                editForm.setData('name', event.target.value)
                            }
                            placeholder="Name"
                            value={editForm.data.name}
                        />
                        <FieldError errors={editForm.errors} name="name" />
                        <Input
                            onChange={(event) =>
                                editForm.setData(
                                    'role_title',
                                    event.target.value,
                                )
                            }
                            placeholder="Role"
                            value={editForm.data.role_title}
                        />
                        <Input
                            onChange={(event) =>
                                editForm.setData('phone', event.target.value)
                            }
                            placeholder="Phone"
                            value={editForm.data.phone}
                        />
                        <Input
                            onChange={(event) =>
                                editForm.setData('email', event.target.value)
                            }
                            placeholder="Email"
                            type="email"
                            value={editForm.data.email}
                        />
                        <label className="flex items-center gap-2 text-sm">
                            <Checkbox
                                checked={editForm.data.is_decision_maker}
                                onCheckedChange={(checked) =>
                                    editForm.setData(
                                        'is_decision_maker',
                                        checked === true,
                                    )
                                }
                            />
                            Decision maker
                        </label>
                        <DialogFooter>
                            <Button
                                disabled={editForm.processing}
                                type="submit"
                            >
                                Save contact
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </Card>
    );
}

function AppointmentsCard({
    appointments,
    onRecordOutcome,
}: {
    appointments: Appointment[];
    onRecordOutcome: (appointment: Appointment) => void;
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Appointments</CardTitle>
            </CardHeader>
            <CardContent className="flex flex-col gap-3">
                {appointments.map((appointment) => (
                    <div className="rounded-md border p-3" key={appointment.id}>
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div className="font-medium">
                                {appointment.scheduled_label}
                            </div>
                            <Badge variant="secondary">
                                {appointment.outcome_label ??
                                    appointment.format_label}
                            </Badge>
                        </div>
                        <p className="text-sm text-muted-foreground">
                            {appointment.assigned_to_name} · set by{' '}
                            {appointment.set_by_name}
                        </p>
                        {appointment.location_notes && (
                            <p className="mt-2 text-sm">
                                {appointment.location_notes}
                            </p>
                        )}
                        {!appointment.outcome && (
                            <Button
                                className="mt-3"
                                onClick={() => onRecordOutcome(appointment)}
                                size="sm"
                                type="button"
                                variant="outline"
                            >
                                Record outcome
                            </Button>
                        )}
                    </div>
                ))}
                {appointments.length === 0 && (
                    <p className="text-sm text-muted-foreground">
                        No appointments yet.
                    </p>
                )}
            </CardContent>
        </Card>
    );
}

function AppointmentOutcomeDialog({
    appointment,
    form,
    onSubmit,
    options,
    setAppointment,
}: {
    appointment: Appointment | null;
    form: ReturnType<
        typeof useForm<{
            outcome: string;
            outcome_notes: string;
            rescheduled_scheduled_at: string;
        }>
    >;
    onSubmit: (event: FormEvent<HTMLFormElement>) => void;
    options: Props['options'];
    setAppointment: (appointment: Appointment | null) => void;
}) {
    return (
        <Dialog
            onOpenChange={(open) => setAppointment(open ? appointment : null)}
            open={appointment !== null}
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Appointment outcome</DialogTitle>
                    <DialogDescription>
                        {appointment?.scheduled_label}
                    </DialogDescription>
                </DialogHeader>
                <form className="flex flex-col gap-4" onSubmit={onSubmit}>
                    <div className="flex flex-col gap-2">
                        <Label>Outcome</Label>
                        <Select
                            onValueChange={(value) =>
                                form.setData('outcome', value)
                            }
                            value={form.data.outcome}
                        >
                            <SelectTrigger className="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    {options.appointmentOutcomes.map(
                                        (outcome) => (
                                            <SelectItem
                                                key={outcome.value}
                                                value={outcome.value}
                                            >
                                                {outcome.label}
                                            </SelectItem>
                                        ),
                                    )}
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                    </div>
                    {form.data.outcome === 'rescheduled' && (
                        <div className="flex flex-col gap-2">
                            <Label>New appointment time</Label>
                            <Input
                                onChange={(event) =>
                                    form.setData(
                                        'rescheduled_scheduled_at',
                                        event.target.value,
                                    )
                                }
                                type="datetime-local"
                                value={form.data.rescheduled_scheduled_at}
                            />
                            <FieldError
                                errors={form.errors}
                                name="rescheduled_scheduled_at"
                            />
                        </div>
                    )}
                    <Textarea
                        onChange={(event) =>
                            form.setData('outcome_notes', event.target.value)
                        }
                        placeholder="Notes"
                        value={form.data.outcome_notes}
                    />
                    <DialogFooter>
                        <Button disabled={form.processing} type="submit">
                            Save outcome
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

LeadShow.layout = {
    breadcrumbs: [
        {
            title: 'Leads',
            href: index(),
        },
        {
            title: 'Detail',
            href: '#',
        },
    ],
};
