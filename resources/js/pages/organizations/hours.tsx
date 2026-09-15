import { Head, Link, router } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import organizations from '@/routes/organizations';
import type { OpeningHour, Organization } from '@/types';

const dayNames = [
    'Sunday',
    'Monday',
    'Tuesday',
    'Wednesday',
    'Thursday',
    'Friday',
    'Saturday',
];

type Shift = { opensAt: string; closesAt: string };

type DayState = {
    isClosed: boolean;
    note: string;
    shifts: Shift[];
};

function emptyDay(): DayState {
    return { isClosed: false, note: '', shifts: [] };
}

function buildWeek(hours: OpeningHour[]): DayState[] {
    const week = Array.from({ length: 7 }, emptyDay);

    for (const hour of hours) {
        const day = week[hour.day_of_week];

        if (hour.is_closed) {
            day.isClosed = true;
            day.note = hour.note ?? '';
            continue;
        }

        day.shifts.push({
            opensAt: hour.opens_at ?? '',
            closesAt: hour.closes_at ?? '',
        });
    }

    return week;
}

type HoursPayloadRow = {
    day_of_week: number;
    is_closed: boolean;
    opens_at?: string;
    closes_at?: string;
    note?: string;
};

function toPayload(week: DayState[]): HoursPayloadRow[] {
    return week.flatMap((day, dayOfWeek): HoursPayloadRow[] => {
        if (day.isClosed) {
            return [
                {
                    day_of_week: dayOfWeek,
                    is_closed: true,
                    note: day.note || undefined,
                },
            ];
        }

        return day.shifts
            .filter((shift) => shift.opensAt && shift.closesAt)
            .map((shift) => ({
                day_of_week: dayOfWeek,
                is_closed: false,
                opens_at: shift.opensAt,
                closes_at: shift.closesAt,
            }));
    });
}

export default function OrganizationPlaceHours({
    organization,
    place,
    hours,
    canEdit,
}: {
    organization: Organization;
    place: { id: string; name: string | null };
    hours: OpeningHour[];
    canEdit: boolean;
}) {
    const [week, setWeek] = useState<DayState[]>(() => buildWeek(hours));
    const [saving, setSaving] = useState(false);

    const updateDay = (dayOfWeek: number, patch: Partial<DayState>) => {
        setWeek((current) =>
            current.map((day, index) =>
                index === dayOfWeek ? { ...day, ...patch } : day,
            ),
        );
    };

    const addShift = (dayOfWeek: number) => {
        updateDay(dayOfWeek, {
            shifts: [...week[dayOfWeek].shifts, { opensAt: '', closesAt: '' }],
        });
    };

    const updateShift = (
        dayOfWeek: number,
        shiftIndex: number,
        patch: Partial<Shift>,
    ) => {
        updateDay(dayOfWeek, {
            shifts: week[dayOfWeek].shifts.map((shift, index) =>
                index === shiftIndex ? { ...shift, ...patch } : shift,
            ),
        });
    };

    const removeShift = (dayOfWeek: number, shiftIndex: number) => {
        updateDay(dayOfWeek, {
            shifts: week[dayOfWeek].shifts.filter(
                (_, index) => index !== shiftIndex,
            ),
        });
    };

    const save = () => {
        setSaving(true);

        router.put(
            organizations.places.hours.update({
                organization: organization.slug,
                place: place.id,
            }).url,
            { hours: toPayload(week) },
            { preserveScroll: true, onFinish: () => setSaving(false) },
        );
    };

    return (
        <>
            <Head title={`${place.name ?? 'Location'} hours`} />

            <div className="space-y-6 p-4">
                <Heading
                    variant="small"
                    title={`Hours for ${place.name ?? 'this location'}`}
                    description="Leave a day with no shifts and not marked closed if you're not sure yet."
                />

                <div className="space-y-4">
                    {dayNames.map((dayName, dayOfWeek) => {
                        const day = week[dayOfWeek];

                        return (
                            <div
                                key={dayOfWeek}
                                className="space-y-3 rounded-xl border p-4"
                            >
                                <div className="flex items-center justify-between gap-3">
                                    <p className="font-medium">{dayName}</p>

                                    {canEdit && (
                                        <div className="flex items-center gap-2">
                                            <Checkbox
                                                id={`closed-${dayOfWeek}`}
                                                checked={day.isClosed}
                                                onCheckedChange={(checked) =>
                                                    updateDay(dayOfWeek, {
                                                        isClosed:
                                                            checked === true,
                                                    })
                                                }
                                            />
                                            <Label
                                                htmlFor={`closed-${dayOfWeek}`}
                                            >
                                                Closed
                                            </Label>
                                        </div>
                                    )}
                                </div>

                                {day.isClosed ? (
                                    canEdit ? (
                                        <Input
                                            placeholder="Optional note, e.g. Closed for the season"
                                            value={day.note}
                                            onChange={(event) =>
                                                updateDay(dayOfWeek, {
                                                    note: event.target.value,
                                                })
                                            }
                                        />
                                    ) : (
                                        <p className="text-muted-foreground text-sm">
                                            Closed
                                            {day.note && ` — ${day.note}`}
                                        </p>
                                    )
                                ) : (
                                    <div className="space-y-2">
                                        {day.shifts.length === 0 && (
                                            <p className="text-muted-foreground text-sm">
                                                No hours set
                                            </p>
                                        )}

                                        {day.shifts.map((shift, shiftIndex) => (
                                            <div
                                                key={shiftIndex}
                                                className="flex items-center gap-2"
                                            >
                                                <Input
                                                    type="time"
                                                    aria-label={`${dayName} opens`}
                                                    value={shift.opensAt}
                                                    disabled={!canEdit}
                                                    onChange={(event) =>
                                                        updateShift(
                                                            dayOfWeek,
                                                            shiftIndex,
                                                            {
                                                                opensAt:
                                                                    event.target
                                                                        .value,
                                                            },
                                                        )
                                                    }
                                                    className="w-32"
                                                />
                                                <span className="text-muted-foreground text-sm">
                                                    to
                                                </span>
                                                <Input
                                                    type="time"
                                                    aria-label={`${dayName} closes`}
                                                    value={shift.closesAt}
                                                    disabled={!canEdit}
                                                    onChange={(event) =>
                                                        updateShift(
                                                            dayOfWeek,
                                                            shiftIndex,
                                                            {
                                                                closesAt:
                                                                    event.target
                                                                        .value,
                                                            },
                                                        )
                                                    }
                                                    className="w-32"
                                                />

                                                {canEdit && (
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="icon"
                                                        aria-label={`Remove this ${dayName} shift`}
                                                        onClick={() =>
                                                            removeShift(
                                                                dayOfWeek,
                                                                shiftIndex,
                                                            )
                                                        }
                                                    >
                                                        <Trash2 className="h-4 w-4" />
                                                    </Button>
                                                )}
                                            </div>
                                        ))}

                                        {canEdit && (
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                onClick={() =>
                                                    addShift(dayOfWeek)
                                                }
                                            >
                                                <Plus className="h-4 w-4" />
                                                Add a shift
                                            </Button>
                                        )}
                                    </div>
                                )}
                            </div>
                        );
                    })}
                </div>

                {canEdit && (
                    <div className="flex items-center gap-2">
                        <Button disabled={saving} onClick={save}>
                            Save hours
                        </Button>

                        <Button variant="ghost" asChild>
                            <Link
                                href={organizations.places.index(
                                    organization.slug,
                                )}
                            >
                                Back to locations
                            </Link>
                        </Button>
                    </div>
                )}
            </div>
        </>
    );
}

OrganizationPlaceHours.layout = (props: {
    organization: Organization;
    place: { id: string; name: string | null };
}) => ({
    breadcrumbs: [
        { title: 'Businesses', href: organizations.index() },
        {
            title: props.organization.name,
            href: organizations.edit(props.organization.slug),
        },
        {
            title: 'Locations',
            href: organizations.places.index(props.organization.slug),
        },
        {
            title: props.place.name ?? 'Hours',
            href: organizations.places.hours.edit({
                organization: props.organization.slug,
                place: props.place.id,
            }),
        },
    ],
});
