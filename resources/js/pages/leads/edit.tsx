import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { index } from '@/routes/leads';

type Lead = {
    business_name: string;
    stage_label: string;
    category: string;
    owner_name: string | null;
    normalized_domain: string | null;
    phone: string | null;
};

type Props = {
    lead: Lead;
};

export default function LeadsEdit({ lead }: Props) {
    return (
        <>
            <Head title={lead.business_name} />
            <div className="flex flex-col gap-4 p-4">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            {lead.business_name}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Full detail, timeline, and stage actions arrive in
                            the next build step.
                        </p>
                    </div>
                    <Button asChild variant="outline">
                        <Link href={index.url()}>
                            <ArrowLeft data-icon="inline-start" />
                            Back
                        </Link>
                    </Button>
                </div>
                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            Current pipeline position
                            <Badge variant="secondary">
                                {lead.stage_label}
                            </Badge>
                        </CardTitle>
                        <CardDescription>
                            {lead.normalized_domain ??
                                lead.phone ??
                                'No contact route'}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-3 text-sm sm:grid-cols-3">
                        <div>
                            <div className="text-muted-foreground">
                                Category
                            </div>
                            <div className="font-medium">{lead.category}</div>
                        </div>
                        <div>
                            <div className="text-muted-foreground">Owner</div>
                            <div className="font-medium">
                                {lead.owner_name ?? 'Unowned'}
                            </div>
                        </div>
                        <div>
                            <div className="text-muted-foreground">Next</div>
                            <div className="font-medium">Lead detail</div>
                        </div>
                    </CardContent>
                </Card>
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
            title: 'Lead',
            href: '#',
        },
    ],
};
