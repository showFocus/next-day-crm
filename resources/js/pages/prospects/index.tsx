import { Head } from '@inertiajs/react';
import { RecordIndex } from '@/pages/crm/record-index';
import type { BusinessRecord } from '@/pages/crm/types';
import { create, edit, index } from '@/routes/prospects';

type Props = {
    prospects: BusinessRecord[];
    statusOptions: Record<string, string>;
};

export default function ProspectsIndex({ prospects, statusOptions }: Props) {
    return (
        <>
            <Head title="Prospects" />
            <RecordIndex
                createHref={create.url()}
                editHref={(record) => edit.url(record.id)}
                emptyText="No prospects have been added yet."
                records={prospects}
                statusOptions={statusOptions}
                title="Prospects"
                workflow="prospects"
            />
        </>
    );
}

ProspectsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Prospects',
            href: index(),
        },
    ],
};
