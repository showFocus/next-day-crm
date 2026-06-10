import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    CalendarDays,
    CheckCircle2,
    MapPin,
    PhoneCall,
    UserCheck,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import {
    claim,
    recordOutcome,
} from '@/actions/App/Http/Controllers/AppointmentController';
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
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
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
import { index } from '@/routes/appointments';
import { show } from '@/routes/leads';

type Option = {
    value: string;
    label: string;
};

type AppointmentLead = {
    id: number;
    business_name: string;
    stage: string;
    stage_label: string;
    phone: string | null;
    normalized_domain: string | null;
    city: string | null;
    category: string;
};

type Appointment = {
    id: number;
    scheduled_at: string;
    format: string;
    format_label: string;
    location_notes: string | null;
    can_claim: boolean;
    can_record_outcome: boolean;
    set_by_name: string | null;
    assigned_to_name: string | null;
    lead: AppointmentLead;
};

type AppointmentGroup = {
    date: string;
    label: string;
    appointments: Appointment[];
};

type Props = {
    defaultOutcome: string;
    groups: AppointmentGroup[];
    outcomes: Option[];
    rescheduledOutcome: string;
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

const leadDescriptor = (lead: AppointmentLead) =>
    [lead.city, lead.category].filter(Boolean).join(' · ');

export default function AppointmentsIndex({
    defaultOutcome,
    groups,
    outcomes,
    rescheduledOutcome,
}: Props) {
    const [selectedAppointment, setSelectedAppointment] =
        useState<Appointment | null>(null);
    const form = useForm({
        outcome: defaultOutcome,
        outcome_notes: '',
        rescheduled_scheduled_at: '',
    });

    const submitOutcome = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (!selectedAppointment) {
            return;
        }

        form.post(recordOutcome.url(selectedAppointment.id), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setSelectedAppointment(null);
            },
        });
    };

    const claimAppointment = (appointment: Appointment) => {
        router.post(claim.url(appointment.id), {}, { preserveScroll: true });
    };

    return (
        <>
            <Head title="Appointments" />
            <div className="flex flex-col gap-4 p-4">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Appointments
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Upcoming field rep meetings grouped by day.
                        </p>
                    </div>
                    <Badge variant="secondary">
                        {groups.reduce(
                            (count, group) => count + group.appointments.length,
                            0,
                        )}{' '}
                        open
                    </Badge>
                </div>

                {groups.length === 0 ? (
                    <Card>
                        <CardHeader>
                            <div className="flex items-center gap-2">
                                <CalendarDays />
                                <CardTitle>No open appointments</CardTitle>
                            </div>
                            <CardDescription>
                                New appointments booked from leads will appear
                                here.
                            </CardDescription>
                        </CardHeader>
                    </Card>
                ) : (
                    <div className="flex flex-col gap-4">
                        {groups.map((group) => (
                            <Card key={group.date}>
                                <CardHeader>
                                    <div className="flex items-center gap-2">
                                        <CalendarDays />
                                        <CardTitle>{group.label}</CardTitle>
                                    </div>
                                    <CardDescription>
                                        {group.appointments.length} appointment
                                        {group.appointments.length === 1
                                            ? ''
                                            : 's'}
                                    </CardDescription>
                                </CardHeader>
                                <CardContent className="flex flex-col gap-3">
                                    {group.appointments.map((appointment) => (
                                        <div
                                            className="flex flex-col gap-3 rounded-md border p-4 lg:flex-row lg:items-center lg:justify-between"
                                            key={appointment.id}
                                        >
                                            <div className="min-w-0 flex-1">
                                                <div className="flex flex-wrap items-center gap-2">
                                                    <Link
                                                        className="font-medium hover:underline"
                                                        href={show.url(
                                                            appointment.lead.id,
                                                        )}
                                                    >
                                                        {
                                                            appointment.lead
                                                                .business_name
                                                        }
                                                    </Link>
                                                    <Badge variant="secondary">
                                                        {
                                                            appointment.format_label
                                                        }
                                                    </Badge>
                                                    <Badge variant="outline">
                                                        {
                                                            appointment.lead
                                                                .stage_label
                                                        }
                                                    </Badge>
                                                </div>
                                                <div className="mt-2 flex flex-wrap gap-2 text-sm text-muted-foreground">
                                                    <span>
                                                        {
                                                            appointment.scheduled_at
                                                        }
                                                    </span>
                                                    {leadDescriptor(
                                                        appointment.lead,
                                                    ) && (
                                                        <span>
                                                            {leadDescriptor(
                                                                appointment.lead,
                                                            )}
                                                        </span>
                                                    )}
                                                    {appointment.lead.phone && (
                                                        <span>
                                                            {
                                                                appointment.lead
                                                                    .phone
                                                            }
                                                        </span>
                                                    )}
                                                    {appointment.lead
                                                        .normalized_domain && (
                                                        <span>
                                                            {
                                                                appointment.lead
                                                                    .normalized_domain
                                                            }
                                                        </span>
                                                    )}
                                                </div>
                                                {appointment.location_notes && (
                                                    <p className="mt-2 flex gap-2 text-sm">
                                                        <MapPin data-icon="inline-start" />
                                                        {
                                                            appointment.location_notes
                                                        }
                                                    </p>
                                                )}
                                                <p className="mt-2 text-xs text-muted-foreground">
                                                    Set by{' '}
                                                    {appointment.set_by_name ??
                                                        'Unknown'}{' '}
                                                    for{' '}
                                                    {appointment.assigned_to_name ??
                                                        'field-rep pool'}
                                                </p>
                                            </div>
                                            <div className="flex flex-col gap-2 sm:flex-row lg:flex-col xl:flex-row">
                                                <Button
                                                    asChild
                                                    size="sm"
                                                    variant="outline"
                                                >
                                                    <Link
                                                        href={show.url(
                                                            appointment.lead.id,
                                                        )}
                                                    >
                                                        <PhoneCall data-icon="inline-start" />
                                                        Open lead
                                                    </Link>
                                                </Button>
                                                {appointment.can_claim && (
                                                    <Button
                                                        onClick={() =>
                                                            claimAppointment(
                                                                appointment,
                                                            )
                                                        }
                                                        size="sm"
                                                        type="button"
                                                    >
                                                        <UserCheck data-icon="inline-start" />
                                                        Claim
                                                    </Button>
                                                )}
                                                {appointment.can_record_outcome && (
                                                    <Button
                                                        onClick={() =>
                                                            setSelectedAppointment(
                                                                appointment,
                                                            )
                                                        }
                                                        size="sm"
                                                        type="button"
                                                    >
                                                        <CheckCircle2 data-icon="inline-start" />
                                                        Outcome
                                                    </Button>
                                                )}
                                            </div>
                                        </div>
                                    ))}
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                )}
            </div>

            <Dialog
                onOpenChange={(open) =>
                    setSelectedAppointment(open ? selectedAppointment : null)
                }
                open={selectedAppointment !== null}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Record outcome</DialogTitle>
                        <DialogDescription>
                            {selectedAppointment?.lead.business_name}
                        </DialogDescription>
                    </DialogHeader>
                    <form
                        className="flex flex-col gap-4"
                        onSubmit={submitOutcome}
                    >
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
                                        {outcomes.map((outcome) => (
                                            <SelectItem
                                                key={outcome.value}
                                                value={outcome.value}
                                            >
                                                {outcome.label}
                                            </SelectItem>
                                        ))}
                                    </SelectGroup>
                                </SelectContent>
                            </Select>
                            <FieldError errors={form.errors} name="outcome" />
                        </div>
                        {form.data.outcome === rescheduledOutcome && (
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
                                form.setData(
                                    'outcome_notes',
                                    event.target.value,
                                )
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
        </>
    );
}

AppointmentsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Appointments',
            href: index(),
        },
    ],
};
