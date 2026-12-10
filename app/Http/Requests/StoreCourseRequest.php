<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Store Course Request
 *
 * This request validates the data for storing a course.
 *
 * @package App\Http\Requests
 * @author Renatus Bernardo
 */
class StoreCourseRequest extends FormRequest
{
    /**
     * Determine whether the current user is authorized to perform this request.
     */
    public function authorize(): bool
    {
        /** @var \App\Models\User|null $user */
        $user = $this->user();
        return $user !== null && ($user->role === 'admin' || $user->isApprovedInstructor());
    }

    /**
     * Normalize incoming payload fields before running validation rules.
     */
    protected function prepareForValidation(): void
    {
        $topics = $this->input('topics');
        if (! is_array($topics)) {
            return;
        }

        foreach ($topics as $tIdx => $topic) {
            if (! is_array($topic) || empty($topic['quizzes']) || ! is_array($topic['quizzes'])) {
                continue;
            }
            foreach ($topic['quizzes'] as $qIdx => $quiz) {
                if (! is_array($quiz) || empty($quiz['questions']) || ! is_array($quiz['questions'])) {
                    continue;
                }
                foreach ($quiz['questions'] as $qqIdx => $question) {
                    if (! is_array($question)) {
                        continue;
                    }
                    $rawCorrect = $question['correct_answer'] ?? 0;
                    $normalized = is_numeric($rawCorrect) ? max(0, (int) $rawCorrect) : 0;
                    $topics[$tIdx]['quizzes'][$qIdx]['questions'][$qqIdx]['correct_answer'] = $normalized;
                }
            }
        }

        $this->merge(['topics' => $topics]);
    }

    /**
     * Define the validation rules applied to the incoming request.
     */
    public function rules(): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'visibility' => ['required', Rule::in(['public', 'private', 'draft'])],
            
            'public_course' => ['nullable', 'in:0,1,true,false,on,off'],
            'max_students' => ['nullable', 'integer', 'min:1'],
            'difficulty' => ['nullable', Rule::in(['beginner', 'intermediate', 'advanced'])],
            
            'pricing_model' => ['required', Rule::in(['free', 'paid'])],
            'price_currency' => ['nullable', Rule::in(['TZS', 'TSH', 'USD', 'tzs', 'tsh', 'usd'])],
            'regular_price' => ['nullable', 'required_if:pricing_model,paid', 'numeric', 'min:0'],
            'sale_price' => array_values(array_filter([
                'nullable',
                'numeric',
                'min:0',
                ($this->input('pricing_model') === 'paid' && $this->filled('regular_price')) ? 'lt:regular_price' : null,
            ])),
            
            'schedule_enabled' => ['nullable', 'in:0,1,true,false,on,off'],
            'schedule_date' => ['nullable', 'required_if:schedule_enabled,1', 'required_if:schedule_enabled,true', 'required_if:schedule_enabled,on', 'date'],
            
            'category' => ['nullable', 'string', 'max:255'],
            'language' => ['nullable', 'string', 'max:255'],
            'course_category_id' => ['nullable', 'exists:course_categories,id'],
            'course_subcategory_id' => ['nullable', 'exists:course_categories,id'],
            'course_language_id' => ['nullable', 'exists:course_languages,id'],
            'category_label' => ['nullable', 'string', 'max:255'],
            'language_label' => ['nullable', 'string', 'max:255'],
            'tags' => ['nullable', 'string'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string'],
            'seo_tags' => ['nullable', 'string'],
            'requirements' => ['nullable', 'string'],
            'objectives' => ['nullable', 'string'],
            'status' => ['nullable', Rule::in(['draft', 'pending', 'published', 'archived'])],
            'is_live_course' => ['nullable', 'in:0,1,true,false,on,off'],
            'delivery_mode' => ['nullable', Rule::in(['online', 'face_to_face', 'hybrid'])],
            'default_branch_id' => ['nullable', 'exists:branches,id'],
            'default_venue_id' => ['nullable', 'exists:venues,id'],
            'duration_label' => ['nullable', 'string', 'max:100'],
            'attendance_threshold' => ['nullable', 'integer', 'min:0', 'max:100'],
            'has_discount' => ['nullable', 'in:0,1,true,false,on,off'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'allow_online_f2f_payment' => ['nullable', 'in:0,1,true,false,on,off'],
            'f2f_commission_enabled' => ['nullable', 'in:0,1,true,false,on,off'],
            
            'featured_image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,gif,webp', 'max:5120'], // 5MB
            'intro_video' => ['nullable', 'file', 'mimes:mp4,avi,mov,webm,mkv', 'max:512000'], // 500MB
            'intro_video_path' => ['nullable', 'string', 'max:500'],
            'intro_video_disk' => ['nullable', 'string', Rule::in(['public', 'local', 'rustfs_media'])],
            'remove_featured_image' => ['nullable', 'in:0,1,true,false,on,off'],
            'remove_intro_video' => ['nullable', 'in:0,1,true,false,on,off'],
            
            'topics' => ['nullable', 'array'],
            'topics.*.id' => ['nullable', 'integer'],
            'topics.*.title' => ['required_with:topics', 'string', 'max:255'],
            'topics.*.description' => ['nullable', 'string'],
            'topics.*.is_free' => ['nullable', 'in:0,1,true,false,on,off'],
            'topics.*.price' => ['nullable', 'numeric', 'min:0'],
            'topics.*.drip_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'topics.*.drip_date' => ['nullable', 'date'],
            'topics.*.completion_rule' => ['nullable', Rule::in(['all_items', 'any_item', 'manual'])],
            'topics.*.unlock_rule' => ['nullable'],
            'topics.*.xp_points' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'topics.*.order' => ['nullable', 'integer'],
            
            'topics.*.lessons' => ['nullable', 'array'],
            'topics.*.lessons.*.title' => ['required_with:topics.*.lessons', 'string', 'max:255'],
            'topics.*.lessons.*.lesson_type' => ['nullable', Rule::in(['video', 'rich_page', 'interactive', 'h5p', 'live', 'forum', 'table', 'board', 'checklist', 'moodle'])],
            'topics.*.lessons.*.description' => ['nullable', 'string'],
            'topics.*.lessons.*.content_text' => ['nullable', 'string'],
            'topics.*.lessons.*.interactive_config' => ['nullable'],
            'topics.*.lessons.*.video_type' => ['required_with:topics.*.lessons', Rule::in(['url', 'upload', 'rustfs', 'live', 'moodle', 'interactive', 'rich_page', 'forum', 'table', 'board', 'checklist'])],
            'topics.*.lessons.*.video_url' => ['nullable', 'url'],
            'topics.*.lessons.*.video_file' => ['nullable', 'file', 'mimes:mp4,avi,mov,webm,mkv,mp3,wav,m4a', 'max:512000'],
            'topics.*.lessons.*.video_path' => ['nullable', 'string'],
            'topics.*.lessons.*.id' => ['nullable', 'integer'],
            'topics.*.lessons.*.duration' => ['nullable', 'integer', 'min:0'],
            'topics.*.lessons.*.completion_rule' => ['nullable', Rule::in(['manual', 'view', 'min_score', 'submit'])],
            'topics.*.lessons.*.min_quiz_pass_score' => ['nullable', 'integer', 'min:0', 'max:100'],
            'topics.*.lessons.*.xp_points' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'topics.*.lessons.*.is_preview' => ['nullable', 'in:0,1,true,false,on,off'],
            'topics.*.lessons.*.is_free' => ['nullable', 'in:0,1,true,false,on,off'],
            'topics.*.lessons.*.drip_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'topics.*.lessons.*.drip_date' => ['nullable', 'date'],
            'topics.*.lessons.*.order' => ['nullable', 'integer'],
            
            'topics.*.quizzes' => ['nullable', 'array'],
            'topics.*.quizzes.*.id' => ['nullable', 'integer'],
            'topics.*.quizzes.*.title' => ['required_with:topics.*.quizzes', 'string', 'max:255'],
            'topics.*.quizzes.*.description' => ['nullable', 'string'],
            'topics.*.quizzes.*.passing_score' => ['nullable', 'integer', 'min:0', 'max:100'],
            'topics.*.quizzes.*.time_limit' => ['nullable', 'integer', 'min:0'],
            'topics.*.quizzes.*.max_attempts' => ['nullable', 'integer', 'min:1', 'max:50'],
            'topics.*.quizzes.*.shuffle_questions' => ['nullable', 'in:0,1,true,false,on,off'],
            'topics.*.quizzes.*.completion_rule' => ['nullable', Rule::in(['pass_grade', 'attempt', 'manual'])],
            'topics.*.quizzes.*.xp_points' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'topics.*.quizzes.*.order' => ['nullable', 'integer'],
            
            'topics.*.quizzes.*.questions' => ['nullable', 'array'],
            'topics.*.quizzes.*.questions.*.id' => ['nullable', 'integer'],
            'topics.*.quizzes.*.questions.*.question' => ['required_with:topics.*.quizzes.*.questions', 'string'],
            'topics.*.quizzes.*.questions.*.type' => ['required_with:topics.*.quizzes.*.questions', Rule::in(['multiple-choice', 'true-false', 'matching', 'short-answer', 'essay'])],
            'topics.*.quizzes.*.questions.*.options' => ['nullable', 'array'],
            'topics.*.quizzes.*.questions.*.options.*' => ['nullable'],
            'topics.*.quizzes.*.questions.*.correct_answer' => ['nullable', 'integer', 'min:0'],
            'topics.*.quizzes.*.questions.*.correct_answer_text' => ['nullable', 'string'],
            'topics.*.quizzes.*.questions.*.explanation' => ['nullable', 'string'],
            'topics.*.quizzes.*.questions.*.marks' => ['nullable', 'integer', 'min:1'],
            'topics.*.quizzes.*.questions.*.order' => ['nullable', 'integer'],
            
            'topics.*.assignments' => ['nullable', 'array'],
            'topics.*.assignments.*.id' => ['nullable', 'integer'],
            'topics.*.assignments.*.title' => ['required_with:topics.*.assignments', 'string', 'max:255'],
            'topics.*.assignments.*.description' => ['nullable', 'string'],
            'topics.*.assignments.*.instructions' => ['nullable', 'string'],
            'topics.*.assignments.*.rubric' => ['nullable'],
            'topics.*.assignments.*.max_score' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'topics.*.assignments.*.completion_rule' => ['nullable', Rule::in(['submit', 'graded', 'manual'])],
            'topics.*.assignments.*.xp_points' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'topics.*.assignments.*.order' => ['nullable', 'integer'],
            
            'topics.*.assignments.*.files' => ['nullable', 'array'],
            'topics.*.assignments.*.files.*' => ['file', 'mimes:pdf,doc,docx,ppt,pptx,zip,txt', 'max:10240'], // 10MB
        ];
        
        return $rules;
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Course title is required.',
            'pricing_model.required' => 'Please select a pricing model.',
            'regular_price.required_if' => 'Regular price is required for paid courses.',
            'sale_price.lt' => 'Sale price must be less than regular price.',
            'topics.*.title.required_with' => 'Topic title is required.',
            'topics.*.lessons.*.title.required_with' => 'Lesson title is required.',
            'topics.*.lessons.*.video_type.required_with' => 'Please select a video type.',
            'topics.*.lessons.*.video_url.required_if' => 'Video URL is required when video type is URL.',
            'topics.*.lessons.*.video_file.required_if' => 'Video file is required when video type is upload.',
            'topics.*.quizzes.*.title.required_with' => 'Quiz title is required.',
            'topics.*.quizzes.*.questions.*.question.required_with' => 'Question text is required.',
            'topics.*.quizzes.*.questions.*.options.required_with' => 'Question options are required.',
            'topics.*.quizzes.*.questions.*.correct_answer.required_with' => 'Correct answer is required.',
            'topics.*.assignments.*.title.required_with' => 'Assignment title is required.',
        ];
    }
}
