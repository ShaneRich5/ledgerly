export type PlaceType = 'physical' | 'online' | 'popup';

export type MembershipRole = 'owner' | 'editor';

export type Organization = {
    id: number;
    name: string;
    slug: string;
    description?: string | null;
};

export type OrganizationSummary = {
    id: number;
    name: string;
    slug: string;
    places_count: number;
    role: MembershipRole;
};

export type Member = {
    id: number;
    name: string;
    email: string;
    role: MembershipRole;
};

export type Place = {
    id: number;
    organization_id: number;
    name: string | null;
    type: PlaceType;
    address_line1: string | null;
    address_line2: string | null;
    city: string | null;
    state: string | null;
    postal_code: string | null;
    country: string | null;
    latitude: string | null;
    longitude: string | null;
    timezone: string | null;
    notes: string | null;
    is_primary: boolean;
};

export type PlaceTypeOption = {
    value: PlaceType;
    label: string;
};
