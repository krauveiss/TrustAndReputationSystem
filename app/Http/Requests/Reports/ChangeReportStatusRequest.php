<?php

namespace App\Http\Requests\Reports;

use Illuminate\Foundation\Http\FormRequest;

class ChangeReportStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('moderator');
    }

    public function rules(): array
    {
        return [
            'report_id' => ['required', 'exists:reports,id'],
            'status' => ['required', 'in:pending,rejected,accepted'],
        ];
    }
}
