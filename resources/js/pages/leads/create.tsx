import { Head } from '@inertiajs/react';
import LeadController from '@/actions/App/Http/Controllers/LeadController';
import { RecordForm } from '@/pages/crm/record-form';
import type { LeadFormOptions } from '@/pages/crm/types';
import { index } from '@/routes/leads';

export default function LeadsCreate(props: LeadFormOptions) {
    return (
        <>
            <Head title="Create lead" />
            <div className="p-4">
                <RecordForm
                    {...props}
                    cancelHref={index.url()}
                    defaultStatus="ready_to_call"
                    form={LeadController.store.form()}
                    lead={null}
                    submitLabel="Create lead"
                    title="Create lead"
                    workflow="lead"
                />
            </div>
        </>
    );
}

LeadsCreate.layout = {
    breadcrumbs: [
        {
            title: 'Leads',
            href: index(),
        },
        {
            title: 'Create',
            href: '#',
        },
    ],
};
