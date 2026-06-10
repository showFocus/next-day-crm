import { Head, useForm } from '@inertiajs/react';
import { Edit, Plus } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import UserController from '@/actions/App/Http/Controllers/UserController';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { index } from '@/routes/users';

type RoleOption = {
    value: string;
    label: string;
};

type UserRow = {
    id: number;
    name: string;
    email: string;
    role: string;
    role_label: string;
    is_active: boolean;
};

type UserFormData = {
    name: string;
    email: string;
    password: string;
    role: string;
    is_active: boolean;
};

type Props = {
    users: UserRow[];
    roles: RoleOption[];
};

function FieldError({
    errors,
    name,
}: {
    errors: Partial<Record<string, string>>;
    name: string;
}) {
    return errors[name] ? (
        <p className="text-sm text-destructive">{errors[name]}</p>
    ) : null;
}

export default function UsersIndex({ roles, users }: Props) {
    const [createOpen, setCreateOpen] = useState(false);
    const [editingUser, setEditingUser] = useState<UserRow | null>(null);
    const createForm = useForm<UserFormData>({
        name: '',
        email: '',
        password: '',
        role: 'prospector',
        is_active: true,
    });
    const editForm = useForm<UserFormData>({
        name: '',
        email: '',
        password: '',
        role: 'prospector',
        is_active: true,
    });

    const openEdit = (user: UserRow) => {
        setEditingUser(user);
        editForm.setData({
            name: user.name,
            email: user.email,
            password: '',
            role: user.role,
            is_active: user.is_active,
        });
        editForm.clearErrors();
    };

    const submitCreate = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        createForm.post(UserController.store.url(), {
            preserveScroll: true,
            onSuccess: () => {
                createForm.reset();
                setCreateOpen(false);
            },
        });
    };

    const submitEdit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (!editingUser) {
            return;
        }

        editForm.put(UserController.update.url(editingUser.id), {
            preserveScroll: true,
            onSuccess: () => {
                editForm.reset();
                setEditingUser(null);
            },
        });
    };

    return (
        <>
            <Head title="Users" />
            <div className="flex flex-col gap-4 p-4">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Users
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Staff access
                        </p>
                    </div>
                    <Dialog onOpenChange={setCreateOpen} open={createOpen}>
                        <DialogTrigger asChild>
                            <Button>
                                <Plus data-icon="inline-start" />
                                New user
                            </Button>
                        </DialogTrigger>
                        <DialogContent>
                            <DialogHeader>
                                <DialogTitle>New user</DialogTitle>
                                <DialogDescription>
                                    Create a staff account.
                                </DialogDescription>
                            </DialogHeader>
                            <UserForm
                                form={createForm}
                                onSubmit={submitCreate}
                                roles={roles}
                                submitLabel="Create user"
                            />
                        </DialogContent>
                    </Dialog>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Staff</CardTitle>
                        <CardDescription>
                            Active users can sign in and work their assigned
                            queues.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Name</TableHead>
                                    <TableHead>Email</TableHead>
                                    <TableHead>Role</TableHead>
                                    <TableHead>Status</TableHead>
                                    <TableHead className="text-right">
                                        Edit
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {users.map((user) => (
                                    <TableRow key={user.id}>
                                        <TableCell>{user.name}</TableCell>
                                        <TableCell>{user.email}</TableCell>
                                        <TableCell>{user.role_label}</TableCell>
                                        <TableCell>
                                            <Badge
                                                variant={
                                                    user.is_active
                                                        ? 'secondary'
                                                        : 'outline'
                                                }
                                            >
                                                {user.is_active
                                                    ? 'Active'
                                                    : 'Inactive'}
                                            </Badge>
                                        </TableCell>
                                        <TableCell className="text-right">
                                            <Button
                                                onClick={() => openEdit(user)}
                                                size="sm"
                                                type="button"
                                                variant="outline"
                                            >
                                                <Edit data-icon="inline-start" />
                                                Edit
                                            </Button>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
            </div>

            <Dialog
                onOpenChange={(open) =>
                    setEditingUser(open ? editingUser : null)
                }
                open={editingUser !== null}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Edit user</DialogTitle>
                        <DialogDescription>
                            {editingUser?.email}
                        </DialogDescription>
                    </DialogHeader>
                    <UserForm
                        form={editForm}
                        onSubmit={submitEdit}
                        roles={roles}
                        submitLabel="Save user"
                    />
                </DialogContent>
            </Dialog>
        </>
    );
}

function UserForm({
    form,
    onSubmit,
    roles,
    submitLabel,
}: {
    form: ReturnType<typeof useForm<UserFormData>>;
    onSubmit: (event: FormEvent<HTMLFormElement>) => void;
    roles: RoleOption[];
    submitLabel: string;
}) {
    return (
        <form className="flex flex-col gap-4" onSubmit={onSubmit}>
            <div className="grid gap-3 sm:grid-cols-2">
                <div className="flex flex-col gap-2">
                    <Label>Name</Label>
                    <Input
                        onChange={(event) =>
                            form.setData('name', event.target.value)
                        }
                        value={form.data.name}
                    />
                    <FieldError errors={form.errors} name="name" />
                </div>
                <div className="flex flex-col gap-2">
                    <Label>Email</Label>
                    <Input
                        onChange={(event) =>
                            form.setData('email', event.target.value)
                        }
                        type="email"
                        value={form.data.email}
                    />
                    <FieldError errors={form.errors} name="email" />
                </div>
            </div>
            <div className="grid gap-3 sm:grid-cols-2">
                <div className="flex flex-col gap-2">
                    <Label>Password</Label>
                    <Input
                        onChange={(event) =>
                            form.setData('password', event.target.value)
                        }
                        type="password"
                        value={form.data.password}
                    />
                    <FieldError errors={form.errors} name="password" />
                </div>
                <div className="flex flex-col gap-2">
                    <Label>Role</Label>
                    <Select
                        onValueChange={(value) => form.setData('role', value)}
                        value={form.data.role}
                    >
                        <SelectTrigger className="w-full">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectGroup>
                                {roles.map((role) => (
                                    <SelectItem
                                        key={role.value}
                                        value={role.value}
                                    >
                                        {role.label}
                                    </SelectItem>
                                ))}
                            </SelectGroup>
                        </SelectContent>
                    </Select>
                    <FieldError errors={form.errors} name="role" />
                </div>
            </div>
            <label className="flex items-center gap-2 text-sm">
                <Checkbox
                    checked={form.data.is_active}
                    onCheckedChange={(checked) =>
                        form.setData('is_active', checked === true)
                    }
                />
                Active
            </label>
            <FieldError errors={form.errors} name="is_active" />
            <DialogFooter>
                <Button disabled={form.processing} type="submit">
                    {submitLabel}
                </Button>
            </DialogFooter>
        </form>
    );
}

UsersIndex.layout = {
    breadcrumbs: [
        {
            title: 'Users',
            href: index(),
        },
    ],
};
