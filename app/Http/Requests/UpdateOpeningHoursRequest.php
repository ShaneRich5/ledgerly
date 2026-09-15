<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateOpeningHoursRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'hours' => ['array'],
            'hours.*.day_of_week' => ['required', 'integer', 'between:0,6'],
            'hours.*.is_closed' => ['required', 'boolean'],
            'hours.*.opens_at' => ['required_if:hours.*.is_closed,false', 'nullable', 'date_format:H:i'],
            'hours.*.closes_at' => ['required_if:hours.*.is_closed,false', 'nullable', 'date_format:H:i', 'after:hours.*.opens_at'],
            'hours.*.note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * A day is either explicitly closed (one row, optionally with a note) or
     * trading (one or more timed shifts). Mixing the two on the same day would
     * make "is it open" ambiguous for both the public page and the owner.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var array<int, array{day_of_week?: int, is_closed?: bool}> $rows */
            $rows = $this->input('hours', []);

            $rowsPerDay = [];

            foreach ($rows as $row) {
                $rowsPerDay[$row['day_of_week'] ?? -1][] = $row;
            }

            foreach ($rowsPerDay as $dayRows) {
                $hasClosedRow = false;

                foreach ($dayRows as $row) {
                    if ($row['is_closed'] ?? false) {
                        $hasClosedRow = true;
                    }
                }

                if ($hasClosedRow && count($dayRows) > 1) {
                    $validator->errors()->add(
                        'hours',
                        __('A day marked closed cannot also have trading hours.'),
                    );
                }
            }
        });
    }
}
