import { Head } from '@inertiajs/react';
import ProspectController from '@/actions/App/Http/Controllers/ProspectController';
import { RecordForm } from '@/pages/crm/record-form';
import type { LeadFormOptions } from '@/pages/crm/types';
import { index } from '@/routes/prospects';

export default function ProspectsCreate(props: LeadFormOptions) {
    return (
        <>
            <Head title="Create prospect" />
            <div className="p-4">
                <RecordForm
                    {...props}
                    cancelHref={index.url()}
                    defaultStatus="prospect_added"
                    form={ProspectController.store.form()}
                    lead={null}
                    submitLabel="Create prospect"
                    title="Create prospect"
                    workflow="prospect"
                />
            </div>
        </>
    );
}

ProspectsCreate.layout = {
    breadcrumbs: [
        {
            title: 'Prospects',
            href: index(),
        },
        {
            title: 'Create',
            href: '#',
        },
    ],
};
