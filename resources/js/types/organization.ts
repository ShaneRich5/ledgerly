export type PlaceType = 'physical' | 'online' | 'popup';

export type MembershipRole = 'owner' | 'admin' | 'editor';

/** Mirrors App\Enums\Permission. */
export type Permission =
    | 'organization.update'
    | 'organization.delete'
    | 'members.manage'
    | 'owners.manage';

export type MembershipRoleOption = {
    value: MembershipRole;
    label: string;
    description: string;
};

export type Organization = {
    id: string;
    name: string;
    slug: string;
    description?: string | null;
    phone?: string | null;
    email?: string | null;
};

/** The lightweight shape shared on every page for the sidebar's business switcher. */
export type OrganizationOption = {
    id: string;
    name: string;
    slug: string;
};

export type OrganizationSummary = {
    id: string;
    name: string;
    slug: string;
    places_count: number;
    role: MembershipRole;
};

export type DashboardBusiness = {
    id: string;
    name: string;
    slug: string;
    role: MembershipRole;
    is_profile_complete: boolean;
    is_page_published: boolean;
};

export type Member = {
    id: string;
    name: string;
    email: string;
    role: MembershipRole;
    is_current_user: boolean;
    can_update: boolean;
    can_remove: boolean;
};

export type Place = {
    id: string;
    organization_id: string;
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
    id: string;
    place_id: string;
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

export type Appearance = {
    id: string;
    organization_id: string;
    place_id: string | null;
    place?: { id: string; name: string | null } | null;
    location_name: string | null;
    starts_at: string;
    ends_at: string | null;
    notes: string | null;
};

/** Business data the page blocks render, so owners never retype it. */
export type PageData = {
    name: string;
    description: string | null;
    phone?: string | null;
    email?: string | null;
    links: OrganizationLink[];
    places: PlaceWithHours[];
    upcomingAppearances: Appearance[];
};
