import type { OpeningHour, Place } from '@/types';

/** Indexed by `day_of_week`, which follows Carbon: 0 is Sunday. */
export const dayNames = [
    'Sunday',
    'Monday',
    'Tuesday',
    'Wednesday',
    'Thursday',
    'Friday',
    'Saturday',
];

export const shortDayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

/** Owners think in working weeks, so hours are listed starting on Monday. */
export const mondayFirst = [1, 2, 3, 4, 5, 6, 0];

export function formatTime(value: string | null): string {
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

export function describePlace(place: Place): string {
    const parts = [place.address_line1, place.city, place.state].filter(
        Boolean,
    );

    if (parts.length > 0) {
        return parts.join(', ');
    }

    return place.notes ?? 'No address yet';
}

export function isOpenOn(hours: OpeningHour[], dayOfWeek: number): boolean {
    return hours.some(
        (hour) => hour.day_of_week === dayOfWeek && !hour.is_closed,
    );
}

function describeDay(hours: OpeningHour[], dayOfWeek: number): string | null {
    const rows = hours.filter((hour) => hour.day_of_week === dayOfWeek);

    if (rows.length === 0) {
        return null;
    }

    if (rows.some((hour) => hour.is_closed)) {
        return 'Closed';
    }

    return rows
        .map(
            (hour) =>
                `${formatTime(hour.opens_at)} – ${formatTime(hour.closes_at)}`,
        )
        .join(', ');
}

/**
 * Collapse a week into lines like "Mon–Fri · 7am – 3pm", merging neighbouring
 * days with identical hours. Days with nothing set are left out, and break a
 * run so "Mon" and "Wed" never merge across an unset Tuesday.
 */
export function summarizeWeek(
    hours: OpeningHour[],
): { days: string; hours: string }[] {
    const runs: { first: number; last: number; hours: string }[] = [];

    mondayFirst.forEach((dayOfWeek, position) => {
        const description = describeDay(hours, dayOfWeek);

        if (description === null) {
            return;
        }

        const previous = runs.at(-1);

        if (
            previous &&
            previous.hours === description &&
            previous.last === position - 1
        ) {
            previous.last = position;

            return;
        }

        runs.push({ first: position, last: position, hours: description });
    });

    return runs.map((run) => {
        const first = shortDayNames[mondayFirst[run.first]];
        const last = shortDayNames[mondayFirst[run.last]];

        return {
            days: run.first === run.last ? first : `${first}–${last}`,
            hours: run.hours,
        };
    });
}
