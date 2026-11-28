<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesCallDetails;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

/**
 * Validates a call I expect to be announced later. The month is approximate and the link is optional.
 */
class ExpectedCallRequest extends FormRequest
{
    use ValidatesCallDetails;

    /**
     * Ownership is checked by ExpectedCallPolicy in the controller; any signed-in user may submit.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->callDetailRules() + [
            'url' => ['nullable', 'url:http,https', 'max:2048'],
            'expected_month' => ['required', 'date_format:Y-m'],
        ];
    }

    /**
     * The validated data, with the "YYYY-MM" month turned into the first day of that month.
     *
     * @return array<string, mixed>
     */
    public function expectedCallData(): array
    {
        $data = $this->validated();
        $data['expected_month'] = Carbon::createFromFormat('!Y-m', $data['expected_month'])->toDateString();

        return $data;
    }
}
