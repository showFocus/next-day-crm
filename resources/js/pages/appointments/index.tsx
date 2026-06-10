import { Head } from '@inertiajs/react';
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
