import { Head } from '@inertiajs/react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { index } from '@/routes/queue';

export default function QueueIndex() {
    return (
        <>
            <Head title="Queue" />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto p-4">
                <div>
                    <h1 className="text-2xl font-semibold">Queue</h1>
                    <p className="text-sm text-muted-foreground">
                        Setter call queue
                    </p>
                </div>

                <div className="grid gap-4 lg:grid-cols-3">
                    {[
                        ['Due callbacks', 'No callbacks due.'],
                        ['Next to contact', 'No leads waiting.'],
                        ['Call focus', 'Select a lead to begin.'],
                    ].map(([section, emptyText]) => (
                        <Card key={section} className="rounded-lg">
                            <CardHeader>
                                <CardTitle>{section}</CardTitle>
                            </CardHeader>
                            <CardContent className="text-sm text-muted-foreground">
                                {emptyText}
                            </CardContent>
                        </Card>
                    ))}
                </div>
            </div>
        </>
    );
}

QueueIndex.layout = {
    breadcrumbs: [
        {
            title: 'Queue',
            href: index(),
        },
    ],
};
