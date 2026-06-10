import { Head } from '@inertiajs/react';
import { CalendarPlus } from 'lucide-react';
import LeadController from '@/actions/App/Http/Controllers/LeadController';
import { PipelineAction } from '@/pages/crm/pipeline-action';
import { RecordForm } from '@/pages/crm/record-form';
import type { BusinessRecord, LeadFormOptions } from '@/pages/crm/types';
import { index } from '@/routes/leads';

type Props = LeadFormOptions & {
    lead: BusinessRecord;
};

export default function LeadsEdit({ lead, ...options }: Props) {
    const pipelineStage = options.statusOptions[lead.status] ?? lead.status;

    return (
        <>
            <Head title={`Edit ${lead.business_name}`} />
            <div className="p-4">
                <RecordForm
                    {...options}
                    cancelHref={index.url()}
                    defaultStatus="ready_to_call"
                    form={LeadController.update.form(lead.id)}
                    lead={lead}
                    pipelineAction={
                        lead.status !== 'not_interested' && (
                            <PipelineAction
                                form={LeadController.bookAppointment.form(
                                    lead.id,
                                )}
                                icon={CalendarPlus}
                                label="Book appointment"
                            />
                        )
                    }
                    pipelineDescription="Move this lead into Team C's follow-up queue."
                    pipelineStage={pipelineStage}
                    submitLabel="Save lead"
                    title={`Edit ${lead.business_name}`}
                    workflow="lead"
                />
            </div>
        </>
    );
}

LeadsEdit.layout = {
    breadcrumbs: [
        {
            title: 'Leads',
            href: index(),
        },
        {
            title: 'Edit',
            href: '#',
        },
    ],
};
