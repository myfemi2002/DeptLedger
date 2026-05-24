<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MoneyReceivedRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date_received' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'source' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'payment_method' => ['required', 'string', 'max:255'],
            'reference_number' => ['nullable', 'string', 'max:255'],
            'received_by' => ['required', 'string', 'max:255'],
            'receipt' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:10240'],
        ];
    }
}
