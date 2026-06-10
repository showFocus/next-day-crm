import { Head } from '@inertiajs/react';
import AppointmentController from '@/actions/App/Http/Controllers/AppointmentController';
import { RecordForm } from '@/pages/crm/record-form';
import type { BusinessRecord, LeadFormOptions } from '@/pages/crm/types';
import { index } from '@/routes/appointments';

type Props = LeadFormOptions & {
    lead: BusinessRecord;
};

export default function AppointmentsEdit({ lead, ...options }: Props) {
    return (
        <>
            <Head title={`Edit ${lead.business_name}`} />
            <div className="p-4">
                <RecordForm
                    {...options}
                    cancelHref={index.url()}
                    defaultStatus="follow_up_booked"
                    form={AppointmentController.update.form(lead.id)}
                    lead={lead}
                    submitLabel="Save appointment"
                    title={`Edit ${lead.business_name}`}
                    workflow="appointment"
                />
            </div>
        </>
    );
}

AppointmentsEdit.layout = {
    breadcrumbs: [
        {
            title: 'Appointments',
            href: index(),
        },
        {
            title: 'Edit',
            href: '#',
        },
    ],
};
