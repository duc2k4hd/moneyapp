<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFinancialAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'institution_name' => ['nullable', 'string', 'max:120'],
            'last_four' => ['nullable', 'digits:4'],
            'icon' => ['nullable', 'string', 'max:60'],
            'color' => ['nullable', 'string', 'max:20'],
            'allow_negative' => ['boolean'],
            'low_balance_threshold_input' => ['nullable', 'string', 'max:30'],
            'include_in_net_worth' => ['boolean'],
            'include_in_available_cash' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'version' => ['required', 'integer', 'min:1'],
        ];
    }
}
