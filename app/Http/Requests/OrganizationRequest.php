<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Organization;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OrganizationRequest extends FormRequest
{
    private const array RESERVED_ADDRESSES = ['admin', 'api', 'assets', 'build', 'robots', 'sitemap', 'www'];

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $organization = $this->route('organization');

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'bail',
                'required',
                'string',
                'max:255',
                'alpha_dash',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && $this->isReservedAddress($value)) {
                        $fail('That page address is already used by Ledgerly. Try another.');
                    }
                },
                Rule::unique('organizations', 'slug')
                    ->ignore($organization instanceof Organization ? $organization->id : null),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
        ];
    }

    private function isReservedAddress(string $value): bool
    {
        $slug = Str::lower($value);

        if (in_array($slug, self::RESERVED_ADDRESSES, true)) {
            return true;
        }

        $routes = Route::getRoutes()->getRoutes();

        foreach ($routes as $route) {
            $segment = Str::before($route->uri(), '/');

            // Parameterized roots are public organization addresses, not platform namespaces.
            if (str_contains($segment, '{') === false && Str::lower($segment) === $slug) {
                return true;
            }
        }

        return false;
    }
}
