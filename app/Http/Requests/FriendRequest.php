<?php

namespace App\Http\Requests;

use App\Models\Friend;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FriendRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('phone')) {
            $this->merge(['phone' => PhoneNumber::normalize($this->input('phone'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $friend = $this->route('friend');
        $friendId = $friend instanceof Friend ? $friend->id : null;

        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => [
                'required',
                'string',
                'regex:/^\d{8,15}$/',
                Rule::unique('friends', 'phone')->ignore($friendId),
            ],
            'active' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Usá el número completo con código de país, solo dígitos (por ejemplo 5491122334455).',
            'phone.unique' => 'Ese número ya está en la lista.',
        ];
    }
}
