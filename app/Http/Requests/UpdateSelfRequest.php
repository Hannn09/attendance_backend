<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * @property string|null $name
 * @property string|null $username
 * @property string|null $password
 * @property \Illuminate\UploadedFile|null $face_picture
 */
class UpdateSelfRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string'],
            'username' => ['nullable', 'string'],
            'password' => ['nullable', 'string', 'min:6'],
            'face_picture' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'face_embedding' => ['nullable', 'string'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.string' => 'Nama harus berupa string',
            'password.min' => 'Password minimal 6 karakter',
            'face_picture.image' => 'Face picture harus berupa gambar',
            'face_picture.mimes' => 'Face picture harus berformat jpg, jpeg, atau png',
            'face_picture.max' => 'Face picture maksimal 2MB',
        ];
    }

    /**
     * Handle a failed validation attempt.
     *
     * @throws HttpResponseException
     */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
            ], 422)
        );
    }
}
