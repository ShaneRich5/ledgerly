import type { Config } from '@puckeditor/core';
import type { OpeningHour, PageData, PlaceWithHours } from '@/types';

const dayNames = [
    'Sunday',
    'Monday',
    'Tuesday',
    'Wednesday',
    'Thursday',
    'Friday',
    'Saturday',
];

function formatTime(value: string | null): string {
    if (!value) {
        return '';
    }

    const [hours, minutes] = value.split(':');
    const hour = Number(hours);
    const suffix = hour < 12 ? 'am' : 'pm';
    const displayHour = hour % 12 === 0 ? 12 : hour % 12;

    return minutes === '00'
        ? `${displayHour}${suffix}`
        : `${displayHour}:${minutes}${suffix}`;
}

function describeAddress(place: PlaceWithHours): string {
    const parts = [
        place.address_line1,
        place.address_line2,
        place.city,
        place.state,
        place.postal_code,
    ].filter(Boolean);

    return parts.join(', ');
}

function HoursList({ hours }: { hours: OpeningHour[] }) {
    const byDay = [...hours].sort((a, b) => a.day_of_week - b.day_of_week);

    if (byDay.length === 0) {
        return (
            <p className="text-sm text-neutral-500">Hours not listed yet.</p>
        );
    }

    return (
        <dl className="divide-y divide-neutral-200">
            {byDay.map((hour) => (
                <div
                    key={hour.id}
                    className="flex items-baseline justify-between gap-4 py-2"
                >
                    <dt className="font-medium">
                        {dayNames[hour.day_of_week]}
                    </dt>
                    <dd className="text-right text-neutral-600">
                        {hour.is_closed
                            ? 'Closed'
                            : `${formatTime(hour.opens_at)} – ${formatTime(hour.closes_at)}`}
                        {hour.note && (
                            <span className="block text-sm text-neutral-500">
                                {hour.note}
                            </span>
                        )}
                    </dd>
                </div>
            ))}
        </dl>
    );
}

type BlockProps = {
    Heading: { text: string; level: 'h1' | 'h2' | 'h3' };
    Text: { text: string };
    OpeningHours: { placeId: string; title: string };
    Locations: { title: string };
    UpcomingAppearances: { title: string };
    Contact: { title: string; showPhone: boolean; showEmail: boolean };
};

function formatAppearanceDate(value: string): string {
    return new Date(value).toLocaleString(undefined, {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    });
}

/**
 * The editor and the public page share one config so what an owner arranges is
 * exactly what customers see. Data-driven blocks read from `pageData` rather
 * than storing a copy, so edits to details or locations flow through.
 */
export function createPageConfig(pageData: PageData): Config<BlockProps> {
    const placeOptions = [
        { label: 'Main location', value: '' },
        ...pageData.places.map((place) => ({
            label: place.name ?? 'Unnamed location',
            value: String(place.id),
        })),
    ];

    const findPlace = (placeId: string): PlaceWithHours | undefined =>
        placeId
            ? pageData.places.find((place) => String(place.id) === placeId)
            : pageData.places[0];

    return {
        components: {
            Heading: {
                label: 'Heading',
                fields: {
                    text: { type: 'text', label: 'Heading' },
                    level: {
                        type: 'select',
                        label: 'Size',
                        options: [
                            { label: 'Large', value: 'h1' },
                            { label: 'Medium', value: 'h2' },
                            { label: 'Small', value: 'h3' },
                        ],
                    },
                },
                defaultProps: { text: pageData.name, level: 'h1' },
                render: ({ text, level }) => {
                    const sizes = {
                        h1: 'text-3xl font-semibold',
                        h2: 'text-2xl font-semibold',
                        h3: 'text-xl font-medium',
                    };
                    const Tag = level;

                    return (
                        <Tag className={`${sizes[level]} mt-8 mb-3`}>
                            {text}
                        </Tag>
                    );
                },
            },

            Text: {
                label: 'Text',
                fields: {
                    text: { type: 'textarea', label: 'Text' },
                },
                defaultProps: {
                    text:
                        pageData.description ??
                        'Tell customers about your business.',
                },
                render: ({ text }) => (
                    <p className="mb-4 leading-relaxed whitespace-pre-line text-neutral-700">
                        {text}
                    </p>
                ),
            },

            OpeningHours: {
                label: 'Opening hours',
                fields: {
                    title: { type: 'text', label: 'Title' },
                    placeId: {
                        type: 'select',
                        label: 'Location',
                        options: placeOptions,
                    },
                },
                defaultProps: { title: 'Opening hours', placeId: '' },
                render: ({ title, placeId }) => {
                    const place = findPlace(placeId);

                    return (
                        <section className="mb-8">
                            <h2 className="mb-3 text-xl font-medium">
                                {title}
                            </h2>

                            {place ? (
                                <HoursList hours={place.opening_hours ?? []} />
                            ) : (
                                <p className="text-sm text-neutral-500">
                                    Add a location to show opening hours.
                                </p>
                            )}
                        </section>
                    );
                },
            },

            Locations: {
                label: 'Locations',
                fields: {
                    title: { type: 'text', label: 'Title' },
                },
                defaultProps: { title: 'Find us' },
                render: ({ title }) => (
                    <section className="mb-8">
                        <h2 className="mb-3 text-xl font-medium">{title}</h2>

                        {pageData.places.length === 0 ? (
                            <p className="text-sm text-neutral-500">
                                No locations added yet.
                            </p>
                        ) : (
                            <ul className="space-y-4">
                                {pageData.places.map((place) => (
                                    <li key={place.id}>
                                        <p className="font-medium">
                                            {place.name ?? 'Location'}
                                        </p>

                                        {describeAddress(place) && (
                                            <p className="text-neutral-600">
                                                {describeAddress(place)}
                                            </p>
                                        )}

                                        {place.notes && (
                                            <p className="text-neutral-600">
                                                {place.notes}
                                            </p>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                ),
            },

            UpcomingAppearances: {
                label: 'Upcoming appearances',
                fields: {
                    title: { type: 'text', label: 'Title' },
                },
                defaultProps: { title: 'Where to find us next' },
                render: ({ title }) => (
                    <section className="mb-8">
                        <h2 className="mb-3 text-xl font-medium">{title}</h2>

                        {pageData.upcomingAppearances.length === 0 ? (
                            <p className="text-sm text-neutral-500">
                                No upcoming appearances scheduled yet.
                            </p>
                        ) : (
                            <ul className="space-y-3">
                                {pageData.upcomingAppearances.map(
                                    (appearance) => (
                                        <li key={appearance.id}>
                                            <p className="font-medium">
                                                {appearance.location_name ??
                                                    appearance.place?.name ??
                                                    'Location TBD'}
                                            </p>
                                            <p className="text-neutral-600">
                                                {formatAppearanceDate(
                                                    appearance.starts_at,
                                                )}
                                            </p>
                                            {appearance.notes && (
                                                <p className="text-neutral-600">
                                                    {appearance.notes}
                                                </p>
                                            )}
                                        </li>
                                    ),
                                )}
                            </ul>
                        )}
                    </section>
                ),
            },

            Contact: {
                label: 'Contact',
                fields: {
                    title: { type: 'text', label: 'Title' },
                    showPhone: {
                        type: 'radio',
                        label: 'Show phone',
                        options: [
                            { label: 'Yes', value: true },
                            { label: 'No', value: false },
                        ],
                    },
                    showEmail: {
                        type: 'radio',
                        label: 'Show email',
                        options: [
                            { label: 'Yes', value: true },
                            { label: 'No', value: false },
                        ],
                    },
                },
                defaultProps: {
                    title: 'Get in touch',
                    showPhone: true,
                    showEmail: true,
                },
                render: ({ title, showPhone, showEmail }) => (
                    <section className="mb-8">
                        <h2 className="mb-3 text-xl font-medium">{title}</h2>

                        <ul className="space-y-1 text-neutral-700">
                            {showPhone && pageData.phone && (
                                <li>
                                    <a
                                        href={`tel:${pageData.phone}`}
                                        className="underline"
                                    >
                                        {pageData.phone}
                                    </a>
                                </li>
                            )}

                            {showEmail && pageData.email && (
                                <li>
                                    <a
                                        href={`mailto:${pageData.email}`}
                                        className="underline"
                                    >
                                        {pageData.email}
                                    </a>
                                </li>
                            )}

                            {pageData.links.map((link) => (
                                <li key={link.url}>
                                    <a
                                        href={link.url}
                                        className="underline"
                                        rel="noopener noreferrer"
                                        target="_blank"
                                    >
                                        {link.label}
                                    </a>
                                </li>
                            ))}
                        </ul>

                        {!pageData.phone &&
                            !pageData.email &&
                            pageData.links.length === 0 && (
                                <p className="text-sm text-neutral-500">
                                    Add contact details under Details to show
                                    them here.
                                </p>
                            )}
                    </section>
                ),
            },
        },
    };
}
