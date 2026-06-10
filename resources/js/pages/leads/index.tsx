import { Head } from '@inertiajs/react';
import { RecordIndex } from '@/pages/crm/record-index';
import type { BusinessRecord } from '@/pages/crm/types';
import { create, edit, index } from '@/routes/leads';

type Props = {
    leads: BusinessRecord[];
    statusOptions: Record<string, string>;
};

export default function LeadsIndex({ leads, statusOptions }: Props) {
    return (
        <>
            <Head title="Leads" />
            <RecordIndex
                createHref={create.url()}
                editHref={(record) => edit.url(record.id)}
                emptyText="No leads are ready for Team B yet."
                records={leads}
                statusOptions={statusOptions}
                title="Leads"
                workflow="leads"
            />
        </>
    );
}

LeadsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Leads',
            href: index(),
        },
    ],
};
