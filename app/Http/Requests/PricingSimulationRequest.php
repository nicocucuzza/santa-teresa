<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PricingSimulationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cost' => ['required', 'numeric'],
            'price' => ['required', 'numeric'],
            'payment_method' => ['required', 'string', Rule::in(array_keys(config('pricing.payment_methods', [])))],
        ];
    }
}
