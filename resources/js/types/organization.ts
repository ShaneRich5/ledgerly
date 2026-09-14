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

export type OpeningHour = {
    id: number;
    place_id: number;
    day_of_week: number;
    opens_at: string | null;
    closes_at: string | null;
    is_closed: boolean;
    note: string | null;
};

export type PlaceWithHours = Place & {
    opening_hours: OpeningHour[];
};

export type OrganizationLink = {
    label: string;
    url: string;
};

/** Business data the page blocks render, so owners never retype it. */
export type PageData = {
    name: string;
    description: string | null;
    phone: string | null;
    email: string | null;
    links: OrganizationLink[];
    places: PlaceWithHours[];
};
