<?php

namespace App\Http\Requests\Api\V1\Auth;

use App\Http\Requests\Api\V1\ApiFormRequest;

class RegisterStudentRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'nis' => ['required', 'string', 'max:20', 'unique:students,nis'],
            'gender' => ['required', 'in:male,female'],
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'parent_email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'face_image' => [
                'required',
                'string',
                'max:' . (config('ai.image_size_limit', 50000) * 4 / 3),
            ],
            'nisn' => ['nullable', 'string', 'max:20', 'unique:students,nisn'],
            'birth_date' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:20'],
            'parent_phone' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama siswa wajib diisi.',
            'name.string' => 'Nama siswa harus berupa teks.',
            'name.max' => 'Nama siswa tidak boleh melebihi 255 karakter.',
            'nis.required' => 'NIS wajib diisi.',
            'nis.string' => 'NIS harus berupa teks.',
            'nis.max' => 'NIS tidak boleh melebihi 20 karakter.',
            'nis.unique' => 'NIS sudah terdaftar.',
            'gender.required' => 'Jenis kelamin wajib diisi.',
            'gender.in' => 'Jenis kelamin harus male atau female.',
            'class_id.required' => 'Kelas wajib dipilih.',
            'class_id.integer' => 'Kelas harus berupa angka.',
            'class_id.exists' => 'Kelas yang dipilih tidak ditemukan.',
            'parent_email.required' => 'Email orang tua wajib diisi.',
            'parent_email.email' => 'Email orang tua harus berupa email yang valid.',
            'parent_email.max' => 'Email orang tua tidak boleh melebihi 255 karakter.',
            'password.required' => 'Password wajib diisi.',
            'password.string' => 'Password harus berupa teks.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'face_image.required' => 'Gambar wajah wajib diunggah.',
            'face_image.string' => 'Gambar wajah harus berupa teks.',
            'nisn.unique' => 'NISN sudah terdaftar.',
        ];
    }
}
