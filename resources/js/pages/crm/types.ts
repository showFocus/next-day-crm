export type BusinessRecord = {
    id: number;
    business_name: string;
    contact_name: string | null;
    phone: string;
    email: string | null;
    website: string | null;
    category: string | null;
    postcode: string | null;
    status: string;
    appointment_type: string | null;
    appointment_at: string | null;
    last_contacted_at: string | null;
    notes: string | null;
    caller_user_id: number | null;
    caller_user_name: string | null;
    assigned_to_user_id: number | null;
    assigned_to_user_name: string | null;
    created_by_user_name: string | null;
    updated_at: string | null;
};

export type UserOption = {
    id: number;
    name: string;
};

export type SelectOption = {
    value: string;
    label: string;
};

export type LeadFormOptions = {
    users: UserOption[];
    statusOptions: Record<string, string>;
    appointmentTypeOptions: Record<string, string>;
};

export type FormAction = {
    action: string;
    method: 'post';
};
