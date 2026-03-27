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
            'overrides' => ['nullable', 'array'],
            'overrides.iva' => ['nullable', 'numeric'],
            'overrides.iibb' => ['nullable', 'numeric'],
            'overrides.ganancias' => ['nullable', 'numeric'],
            'overrides.gateway_fee' => ['nullable', 'numeric'],
            'overrides.financing_fee' => ['nullable', 'numeric'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'numeric' => 'El campo :attribute debe ser numerico.',
            'in' => 'El campo :attribute no es valido.',
            'array' => 'El campo :attribute debe ser una estructura valida.',
        ];
    }

    public function attributes(): array
    {
        return [
            'cost' => 'costo',
            'price' => 'precio',
            'payment_method' => 'metodo de pago',
            'overrides' => 'overrides',
            'overrides.iva' => 'IVA',
            'overrides.iibb' => 'IIBB',
            'overrides.ganancias' => 'Ganancias',
            'overrides.gateway_fee' => 'comision',
            'overrides.financing_fee' => 'financiacion',
        ];
    }
}
