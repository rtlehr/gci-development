<?php

namespace Insite\Modules\HelloWorld\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Route middleware and ModuleSettings enforce the declared permissions.
        return true;
    }

    public function rules(): array
    {
        return ['welcome_message' => ['required', 'string', 'max:255', function ($attribute, $value, $fail): void {
            if (is_string($value) && strlen($value) > 255) {
                $fail('The welcome message must not exceed 255 bytes.');
            }
        }]];
    }
}
