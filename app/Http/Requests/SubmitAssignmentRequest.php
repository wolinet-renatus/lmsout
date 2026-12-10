<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Submit Assignment Request
 *
 * This request validates the data for submitting an assignment.
 *
 * @package App\Http\Requests
 * @author Renatus Bernardo
 */
class SubmitAssignmentRequest extends FormRequest
{
    /**
     * Determine whether the current user is authorized to perform this request.
     */
    public function authorize(): bool
    {
        return (bool) ($this->user()?->isStudent());
    }

    /**
     * Define the validation rules applied to the incoming request.
     */
    public function rules(): array
    {
        $assignment = $this->filled('assignment_id')
            ? \App\Models\Assignment::find((int) $this->input('assignment_id'))
            : null;
        $maxFileKb = max(1, (int) ($assignment?->max_file_size_mb ?: 10)) * 1024;
        $fileRules = ['file', 'max:' . $maxFileKb];

        $accepted = $assignment?->accepted_submission_types;
        if (is_array($accepted) && ! empty($accepted)) {
            $cleanExts = array_values(array_filter(array_map(
                fn ($ext) => ltrim(strtolower(trim((string) $ext)), '.'),
                $accepted
            )));
            if (! empty($cleanExts)) {
                $fileRules[] = 'mimes:' . implode(',', $cleanExts);
            }
        }

        return [
            'assignment_id' => ['required', 'integer', 'exists:assignments,id'],
            'submission_text' => ['nullable', 'string'],
            'files' => ['nullable', 'array', 'max:10'],
            'files.*' => $fileRules,
        ];
    }

    /**
     * Define custom validation error messages for the request.
     */
    public function messages(): array
    {
        return [
            'assignment_id.required' => 'Assignment ID is required.',
            'assignment_id.exists' => 'The selected assignment does not exist.',
            'files.array' => 'Files must be an array.',
            'files.max' => 'You can upload a maximum of 10 files.',
            'files.*.file' => 'Each file must be a valid file.',
            'files.*.max' => 'Each file must not exceed 10MB.',
        ];
    }
}
