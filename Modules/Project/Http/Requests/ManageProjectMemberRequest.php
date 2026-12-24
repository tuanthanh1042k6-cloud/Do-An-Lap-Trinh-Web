<?php

namespace Modules\Project\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ManageProjectMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        // TODO: Allow only project manager to manage members and roles
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'min:1'],
            'role' => ['required', 'string', Rule::in(['manager', 'member', 'reviewer'])],
        ];
    }
}