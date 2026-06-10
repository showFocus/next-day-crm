import { Head } from '@inertiajs/react';
import { CheckCircle2 } from 'lucide-react';
import AppointmentController from '@/actions/App/Http/Controllers/AppointmentController';
import { PipelineAction } from '@/pages/crm/pipeline-action';
import { RecordForm } from '@/pages/crm/record-form';
import type { BusinessRecord, LeadFormOptions } from '@/pages/crm/types';
import { index } from '@/routes/appointments';

type Props = LeadFormOptions & {
    lead: BusinessRecord;
};

export default function AppointmentsEdit({ lead, ...options }: Props) {
    const pipelineStage = options.statusOptions[lead.status] ?? lead.status;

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
                    pipelineAction={
                        lead.status !== 'meeting_completed' && (
                            <PipelineAction
                                form={AppointmentController.complete.form(
                                    lead.id,
                                )}
                                icon={CheckCircle2}
                                label="Mark completed"
                                variant="outline"
                            />
                        )
                    }
                    pipelineDescription="Close the booked meeting once Team C has completed it."
                    pipelineStage={pipelineStage}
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
