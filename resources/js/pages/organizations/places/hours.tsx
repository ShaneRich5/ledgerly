import { Head, router } from '@inertiajs/react';
import { Copy, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import PlaceHeader from '@/components/place-header';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useCan } from '@/hooks/use-can';
import { dayNames, mondayFirst } from '@/lib/places';
import organizations from '@/routes/organizations';
import type { OpeningHour, Organization, Place } from '@/types';

/** Tuesday to Friday, the days "Copy Monday to weekdays" overwrites. */
const weekdaysAfterMonday = [2, 3, 4, 5];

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
}: {
    organization: Organization;
    place: Place;
    hours: OpeningHour[];
}) {
    const canEdit = useCan('organization.update');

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

    const copyMondayToWeekdays = () => {
        setWeek((current) =>
            current.map((day, index) =>
                weekdaysAfterMonday.includes(index)
                    ? {
                          ...current[1],
                          shifts: current[1].shifts.map((shift) => ({
                              ...shift,
                          })),
                      }
                    : day,
            ),
        );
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
                <PlaceHeader organization={organization} place={place} />

                <div className="max-w-3xl space-y-4">
                    <div className="flex flex-wrap items-end justify-between gap-3">
                        <Heading
                            variant="small"
                            title="Weekly hours"
                            description={
                                place.timezone
                                    ? `Times are in ${place.timezone}. Leave a day blank if you're not sure yet.`
                                    : "Leave a day blank if you're not sure yet."
                            }
                        />

                        {canEdit && (
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onClick={copyMondayToWeekdays}
                            >
                                <Copy className="h-4 w-4" />
                                Copy Monday to weekdays
                            </Button>
                        )}
                    </div>

                    <div className="divide-y rounded-xl border">
                        {mondayFirst.map((dayOfWeek) => {
                            const day = week[dayOfWeek];
                            const dayName = dayNames[dayOfWeek];

                            return (
                                <div
                                    key={dayOfWeek}
                                    className="grid gap-3 p-4 sm:grid-cols-[8rem_1fr_auto] sm:items-start"
                                >
                                    <p className="font-medium sm:pt-1.5">
                                        {dayName}
                                    </p>

                                    {day.isClosed ? (
                                        canEdit ? (
                                            <Input
                                                placeholder="Optional note, e.g. Closed for the season"
                                                aria-label={`${dayName} closed note`}
                                                value={day.note}
                                                onChange={(event) =>
                                                    updateDay(dayOfWeek, {
                                                        note: event.target
                                                            .value,
                                                    })
                                                }
                                            />
                                        ) : (
                                            <p className="text-muted-foreground text-sm sm:pt-1.5">
                                                Closed
                                                {day.note && ` — ${day.note}`}
                                            </p>
                                        )
                                    ) : (
                                        <div className="space-y-2">
                                            {day.shifts.length === 0 && (
                                                <p className="text-muted-foreground text-sm sm:pt-1.5">
                                                    No hours set
                                                </p>
                                            )}

                                            {day.shifts.map(
                                                (shift, shiftIndex) => (
                                                    <div
                                                        key={shiftIndex}
                                                        className="flex items-center gap-2"
                                                    >
                                                        <Input
                                                            type="time"
                                                            aria-label={`${dayName} opens`}
                                                            value={
                                                                shift.opensAt
                                                            }
                                                            disabled={!canEdit}
                                                            onChange={(event) =>
                                                                updateShift(
                                                                    dayOfWeek,
                                                                    shiftIndex,
                                                                    {
                                                                        opensAt:
                                                                            event
                                                                                .target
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
                                                            value={
                                                                shift.closesAt
                                                            }
                                                            disabled={!canEdit}
                                                            onChange={(event) =>
                                                                updateShift(
                                                                    dayOfWeek,
                                                                    shiftIndex,
                                                                    {
                                                                        closesAt:
                                                                            event
                                                                                .target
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
                                                ),
                                            )}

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

                                    {canEdit && (
                                        <div className="flex items-center gap-2 sm:pt-2">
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
                            );
                        })}
                    </div>

                    {canEdit && (
                        <Button disabled={saving} onClick={save}>
                            Save hours
                        </Button>
                    )}
                </div>
            </div>
        </>
    );
}

OrganizationPlaceHours.layout = (props: {
    organization: Organization;
    place: Place;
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
            title: props.place.name ?? 'Location',
            href: organizations.places.edit({
                organization: props.organization.slug,
                place: props.place.id,
            }),
        },
    ],
});
