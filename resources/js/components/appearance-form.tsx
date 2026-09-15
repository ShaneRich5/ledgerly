import { Form } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Appearance } from '@/types';

function toLocalInputValue(value: string | null): string {
    if (!value) {
        return '';
    }

    // Datetime-local inputs need "YYYY-MM-DDTHH:mm" with no timezone offset.
    return value.slice(0, 16);
}

const selectClasses =
    'border-input dark:bg-input/30 h-9 w-full rounded-md border bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] disabled:cursor-not-allowed disabled:opacity-50';

type AppearanceFormProps = {
    action: { action: string; method: 'post' | 'patch' };
    places: { id: string; name: string | null }[];
    appearance?: Appearance;
    submitLabel: string;
    idPrefix: string;
};

export default function AppearanceForm({
    action,
    places,
    appearance,
    submitLabel,
    idPrefix,
}: AppearanceFormProps) {
    const fieldId = (name: string) => `${idPrefix}-${name}`;

    return (
        <Form
            {...action}
            options={{ preserveScroll: true }}
            resetOnSuccess={!appearance}
            className="space-y-4"
        >
            {({ processing, errors }) => (
                <>
                    <div className="grid gap-2">
                        <Label htmlFor={fieldId('place_id')}>
                            One of your locations
                        </Label>

                        <select
                            id={fieldId('place_id')}
                            name="place_id"
                            className={selectClasses}
                            defaultValue={appearance?.place_id ?? ''}
                        >
                            <option value="">Somewhere else</option>
                            {places.map((place) => (
                                <option key={place.id} value={place.id}>
                                    {place.name ?? 'Unnamed location'}
                                </option>
                            ))}
                        </select>

                        <InputError message={errors.place_id} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor={fieldId('location_name')}>
                            Where you'll be
                        </Label>

                        <Input
                            id={fieldId('location_name')}
                            name="location_name"
                            placeholder="Downtown street festival"
                            defaultValue={appearance?.location_name ?? ''}
                        />

                        <p className="text-muted-foreground text-sm">
                            Only needed if you picked "Somewhere else" above.
                        </p>

                        <InputError message={errors.location_name} />
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor={fieldId('starts_at')}>Starts</Label>

                            <Input
                                id={fieldId('starts_at')}
                                name="starts_at"
                                type="datetime-local"
                                required
                                defaultValue={toLocalInputValue(
                                    appearance?.starts_at ?? null,
                                )}
                            />

                            <InputError message={errors.starts_at} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor={fieldId('ends_at')}>
                                Ends (optional)
                            </Label>

                            <Input
                                id={fieldId('ends_at')}
                                name="ends_at"
                                type="datetime-local"
                                defaultValue={toLocalInputValue(
                                    appearance?.ends_at ?? null,
                                )}
                            />

                            <InputError message={errors.ends_at} />
                        </div>
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor={fieldId('notes')}>
                            Notes (optional)
                        </Label>

                        <Input
                            id={fieldId('notes')}
                            name="notes"
                            placeholder="Look for the red truck"
                            defaultValue={appearance?.notes ?? ''}
                        />

                        <InputError message={errors.notes} />
                    </div>

                    <Button disabled={processing}>{submitLabel}</Button>
                </>
            )}
        </Form>
    );
}
