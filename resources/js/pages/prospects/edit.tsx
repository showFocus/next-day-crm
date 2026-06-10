import { Head } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import ProspectController from '@/actions/App/Http/Controllers/ProspectController';
import { PipelineAction } from '@/pages/crm/pipeline-action';
import { RecordForm } from '@/pages/crm/record-form';
import type { BusinessRecord, LeadFormOptions } from '@/pages/crm/types';
import { index } from '@/routes/prospects';

type Props = LeadFormOptions & {
    lead: BusinessRecord;
};

export default function ProspectsEdit({ lead, ...options }: Props) {
    const pipelineStage = options.statusOptions[lead.status] ?? lead.status;

    return (
        <>
            <Head title={`Edit ${lead.business_name}`} />
            <div className="p-4">
                <RecordForm
                    {...options}
                    cancelHref={index.url()}
                    defaultStatus="prospect_added"
                    form={ProspectController.update.form(lead.id)}
                    lead={lead}
                    pipelineAction={
                        <PipelineAction
                            form={ProspectController.convertToLead.form(
                                lead.id,
                            )}
                            icon={ArrowRight}
                            label="Convert to lead"
                        />
                    }
                    pipelineDescription="Move this business into Team B's calling queue."
                    pipelineStage={pipelineStage}
                    submitLabel="Save prospect"
                    title={`Edit ${lead.business_name}`}
                    workflow="prospect"
                />
            </div>
        </>
    );
}

ProspectsEdit.layout = {
    breadcrumbs: [
        {
            title: 'Prospects',
            href: index(),
        },
        {
            title: 'Edit',
            href: '#',
        },
    ],
};
