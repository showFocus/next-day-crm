import { Head } from '@inertiajs/react';
import { CheckCircle2 } from 'lucide-react';
import AppointmentController from '@/actions/App/Http/Controllers/AppointmentController';
import { PipelineAction } from '@/pages/crm/pipeline-action';
import { RecordIndex } from '@/pages/crm/record-index';
import type { BusinessRecord } from '@/pages/crm/types';
import { create, edit, index } from '@/routes/appointments';

type Props = {
    appointments: BusinessRecord[];
    statusOptions: Record<string, string>;
};

export default function AppointmentsIndex({
    appointments,
    statusOptions,
}: Props) {
    return (
        <>
            <Head title="Appointments" />
            <RecordIndex
                createHref={create.url()}
                editHref={(record) => edit.url(record.id)}
                emptyText="No appointments are booked yet."
                pipelineAction={(record) =>
                    record.status !== 'meeting_completed' && (
                        <PipelineAction
                            form={AppointmentController.complete.form(
                                record.id,
                            )}
                            icon={CheckCircle2}
                            label="Mark completed"
                            size="sm"
                            variant="outline"
                        />
                    )
                }
                records={appointments}
                statusOptions={statusOptions}
                title="Appointments"
                workflow="appointments"
            />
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
