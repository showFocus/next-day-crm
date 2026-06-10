import { Head } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import ProspectController from '@/actions/App/Http/Controllers/ProspectController';
import { PipelineAction } from '@/pages/crm/pipeline-action';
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
                pipelineAction={(record) => (
                    <PipelineAction
                        form={ProspectController.convertToLead.form(record.id)}
                        icon={ArrowRight}
                        label="Convert to lead"
                        size="sm"
                    />
                )}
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
