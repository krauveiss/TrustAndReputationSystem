<?php

namespace App\Http\Requests\Violations;

use Illuminate\Foundation\Http\FormRequest;

class ChangeViolationStatus extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('admin');
    }

    public function rules(): array
    {
        return [
            'violation_id' => ['required', 'exists:violations,id'],
            'status' => ['required', 'string', 'in:active,canceled'],
            'comment' => ['string', 'max:50']
        ];
    }
}
