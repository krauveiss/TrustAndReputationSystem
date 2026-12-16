<?php

namespace App\Http\Requests\Violations;

use Illuminate\Foundation\Http\FormRequest;

class AddViolationRequest extends FormRequest
{

    public function authorize(): bool
    {
        return $this->user()->can('moderator');
    }


    public function rules(): array
    {
        return [
            'user_id' => ['required', 'exists:users,id'],
            'type' => ['required', 'in:spam,abuse,cheating'],
            'severity' => ['required', 'in:major,minor,critical'],
            'comment' => ['string', 'max:50'],
        ];
    }
}
