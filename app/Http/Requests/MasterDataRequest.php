<?php

namespace App\Http\Requests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

abstract class MasterDataRequest extends FormRequest
{
    /**
     * Prefix permission dan gate modul master data (mis. buildings, rooms, categories).
     */
    abstract protected function moduleKey(): string;

    /**
     * Daftar field teks yang perlu dinormalisasi spasi berlebihnya sebelum validasi.
     *
     * @return list<string>
     */
    abstract protected function normalizableFields(): array;

    /**
     * Pastikan pengguna adalah Admin aktif dan memiliki hak akses aksi modul terkait.
     */
    public function authorize(): bool
    {
        $module = $this->moduleKey();
        $action = $this->isMethod('post') ? 'create' : 'update';
        $user = $this->user();

        return Gate::allows("manage-{$module}")
            && $user !== null
            && $user->hasPermission("{$module}.{$action}");
    }

    /**
     * Normalisasi spasi berlebih pada seluruh field string sebelum aturan validasi dijalankan.
     */
    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach ($this->normalizableFields() as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $normalized[$field] = preg_replace('/\s+/u', ' ', trim($value)) ?? '';
            }
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    /**
     * Aturan dasar untuk kolom teks wajib dengan batas maksimal 255 karakter.
     *
     * @return list<mixed>
     */
    protected function requiredTextRules(mixed ...$extraRules): array
    {
        return ['bail', 'required', 'string', 'max:255', ...$extraRules];
    }

    /**
     * Membangun aturan unique yang otomatis mengecualikan record yang sedang diperbarui.
     *
     * @param  class-string<Model>  $modelClass
     */
    protected function uniqueForRouteModel(
        string $table,
        string $column,
        string $routeParameter,
        string $modelClass,
        string $primaryKey
    ): Unique {
        $rule = Rule::unique($table, $column);
        $model = $this->route($routeParameter);

        if ($model instanceof $modelClass) {
            $rule->ignore($model->getKey(), $primaryKey);
        }

        return $rule;
    }

    /**
     * Menghasilkan pesan validasi Bahasa Indonesia standar untuk kolom teks.
     *
     * @return array<string, string>
     */
    protected function textFieldMessages(string $field, string $label, ?string $uniqueMessage = null): array
    {
        $messages = [
            "{$field}.required" => "{$label} wajib diisi.",
            "{$field}.string" => "{$label} harus berupa teks.",
            "{$field}.max" => "{$label} maksimal 255 karakter.",
        ];

        if ($uniqueMessage !== null) {
            $messages["{$field}.unique"] = $uniqueMessage;
        }

        return $messages;
    }
}
