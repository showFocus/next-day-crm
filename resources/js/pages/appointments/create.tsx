import { Head } from '@inertiajs/react';
import AppointmentController from '@/actions/App/Http/Controllers/AppointmentController';
import { RecordForm } from '@/pages/crm/record-form';
import type { LeadFormOptions } from '@/pages/crm/types';
import { index } from '@/routes/appointments';

export default function AppointmentsCreate(props: LeadFormOptions) {
    return (
        <>
            <Head title="Create appointment" />
            <div className="p-4">
                <RecordForm
                    {...props}
                    cancelHref={index.url()}
                    defaultStatus="follow_up_booked"
                    form={AppointmentController.store.form()}
                    lead={null}
                    submitLabel="Create appointment"
                    title="Create appointment"
                    workflow="appointment"
                />
            </div>
        </>
    );
}

AppointmentsCreate.layout = {
    breadcrumbs: [
        {
            title: 'Appointments',
            href: index(),
        },
        {
            title: 'Create',
            href: '#',
        },
    ],
};
