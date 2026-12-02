<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\FinancialAccountType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFinancialAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'account_type' => ['required', Rule::enum(FinancialAccountType::class)],
            'currency_code' => ['nullable', 'string', 'size:3', 'exists:currencies,code'],
            'institution_name' => ['nullable', 'string', 'max:120'],
            'last_four' => ['nullable', 'digits:4'],
            'icon' => ['nullable', 'string', 'max:60'],
            'color' => ['nullable', 'string', 'max:20'],
            'opening_balance_input' => ['nullable', 'string', 'max:30'],
            'opening_date' => ['required', 'date'],
            'allow_negative' => ['boolean'],
            'low_balance_threshold_input' => ['nullable', 'string', 'max:30'],
            'include_in_net_worth' => ['boolean'],
            'include_in_available_cash' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
