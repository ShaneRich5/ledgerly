import { Form } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Place, PlaceTypeOption } from '@/types';

const selectClasses =
    'border-input dark:bg-input/30 h-9 w-full rounded-md border bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] disabled:cursor-not-allowed disabled:opacity-50';

type PlaceFormProps = {
    action: { action: string; method: 'post' | 'patch' };
    placeTypes: PlaceTypeOption[];
    place?: Place;
    submitLabel: string;
    idPrefix: string;
};

export default function PlaceForm({
    action,
    placeTypes,
    place,
    submitLabel,
    idPrefix,
}: PlaceFormProps) {
    const fieldId = (name: string) => `${idPrefix}-${name}`;

    return (
        <Form
            {...action}
            options={{ preserveScroll: true }}
            resetOnSuccess={!place}
            className="space-y-4"
        >
            {({ processing, errors }) => (
                <>
                    <div className="grid gap-2">
                        <Label htmlFor={fieldId('name')}>Location name</Label>

                        <Input
                            id={fieldId('name')}
                            name="name"
                            defaultValue={place?.name ?? ''}
                            placeholder="Downtown storefront"
                        />

                        <InputError message={errors.name} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor={fieldId('type')}>Kind of place</Label>

                        <select
                            id={fieldId('type')}
                            name="type"
                            className={selectClasses}
                            defaultValue={place?.type ?? 'physical'}
                        >
                            {placeTypes.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </select>

                        <p className="text-muted-foreground text-sm">
                            Choose "Popup" if you move around, and describe
                            where to find you below.
                        </p>

                        <InputError message={errors.type} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor={fieldId('address_line1')}>
                            Street address
                        </Label>

                        <Input
                            id={fieldId('address_line1')}
                            name="address_line1"
                            defaultValue={place?.address_line1 ?? ''}
                        />

                        <InputError message={errors.address_line1} />
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor={fieldId('city')}>City</Label>

                            <Input
                                id={fieldId('city')}
                                name="city"
                                defaultValue={place?.city ?? ''}
                            />

                            <InputError message={errors.city} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor={fieldId('state')}>State</Label>

                            <Input
                                id={fieldId('state')}
                                name="state"
                                defaultValue={place?.state ?? ''}
                            />

                            <InputError message={errors.state} />
                        </div>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor={fieldId('postal_code')}>
                                Postal code
                            </Label>

                            <Input
                                id={fieldId('postal_code')}
                                name="postal_code"
                                defaultValue={place?.postal_code ?? ''}
                            />

                            <InputError message={errors.postal_code} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor={fieldId('country')}>
                                Country code
                            </Label>

                            <Input
                                id={fieldId('country')}
                                name="country"
                                maxLength={2}
                                placeholder="US"
                                defaultValue={place?.country ?? ''}
                            />

                            <InputError message={errors.country} />
                        </div>
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor={fieldId('timezone')}>Time zone</Label>

                        <Input
                            id={fieldId('timezone')}
                            name="timezone"
                            placeholder="America/New_York"
                            defaultValue={place?.timezone ?? ''}
                        />

                        <p className="text-muted-foreground text-sm">
                            Used to show customers whether you're open right
                            now.
                        </p>

                        <InputError message={errors.timezone} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor={fieldId('notes')}>
                            How to find you
                        </Label>

                        <Input
                            id={fieldId('notes')}
                            name="notes"
                            placeholder="Look for the red truck near the east entrance"
                            defaultValue={place?.notes ?? ''}
                        />

                        <InputError message={errors.notes} />
                    </div>

                    <div className="flex items-center gap-2">
                        <Checkbox
                            id={fieldId('is_primary')}
                            name="is_primary"
                            value="1"
                            defaultChecked={place?.is_primary ?? false}
                        />

                        <Label htmlFor={fieldId('is_primary')}>
                            This is my main location
                        </Label>
                    </div>

                    <InputError message={errors.is_primary} />

                    <Button disabled={processing}>{submitLabel}</Button>
                </>
            )}
        </Form>
    );
}
