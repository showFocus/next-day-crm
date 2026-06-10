import { Head } from '@inertiajs/react';
import LeadController from '@/actions/App/Http/Controllers/LeadController';
import { RecordForm } from '@/pages/crm/record-form';
import type { BusinessRecord, LeadFormOptions } from '@/pages/crm/types';
import { index } from '@/routes/leads';

type Props = LeadFormOptions & {
    lead: BusinessRecord;
};

export default function LeadsEdit({ lead, ...options }: Props) {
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
