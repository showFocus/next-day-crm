import { Form } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import { Button } from '@/components/ui/button';
import type { FormAction } from './types';

type Props = {
    form: FormAction;
    icon: LucideIcon;
    label: string;
    size?: 'default' | 'sm';
    variant?: 'default' | 'outline';
};

export function PipelineAction({
    form,
    icon: Icon,
    label,
    size = 'default',
    variant = 'default',
}: Props) {
    return (
        <Form {...form}>
            {({ processing }) => (
                <Button
                    type="submit"
                    variant={variant}
                    size={size}
                    disabled={processing}
                >
                    <Icon data-icon="inline-start" />
                    {label}
                </Button>
            )}
        </Form>
    );
}
