import { Head } from '@inertiajs/react';
import ProspectController from '@/actions/App/Http/Controllers/ProspectController';
import { RecordForm } from '@/pages/crm/record-form';
import type { BusinessRecord, LeadFormOptions } from '@/pages/crm/types';
import { index } from '@/routes/prospects';

type Props = LeadFormOptions & {
    lead: BusinessRecord;
};

export default function ProspectsEdit({ lead, ...options }: Props) {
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
