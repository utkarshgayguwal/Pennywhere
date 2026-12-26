<?php

namespace App\Http\Requests\Imports;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreImportRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'bank_account_id' => ['required', 'integer', Rule::exists('bank_accounts', 'id')->where('user_id', $this->user()->id)],
            'file' => ['required', 'file', 'mimetypes:application/pdf', 'max:10240'],
            'password' => ['nullable', 'string', 'max:200', 'not_regex:/[\r\n]/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'file.uploaded' => 'The file is too large for this server. The limit is '.ini_get('upload_max_filesize').'B.',
            'file.mimetypes' => 'Choose a PDF statement.',
        ];
    }
}
