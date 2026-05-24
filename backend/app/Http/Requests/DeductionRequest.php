<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DeductionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'reason' => ['required', 'string'],
            'category_id' => ['required', 'exists:categories,id'],
            'requested_by' => ['required', 'string', 'max:255'],
            'paid_to' => ['required', 'string', 'max:255'],
            'payment_method' => ['required', 'string', 'max:255'],
            'receipt' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:10240'],
        ];
    }
}
