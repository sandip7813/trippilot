<?php

namespace App\Http\Requests\Admin;

use App\Services\Admin\PageSeo;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSeoSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(PageSeo $pageSeo): array
    {
        return [
            'page' => [
                'bail',
                'required',
                'string',
                'max:64',
                function (string $attribute, string $value, Closure $fail) use ($pageSeo): void {
                    if (! $pageSeo->isPublicPage($value)) {
                        $fail(__('This page is no longer public. Refresh and try again.'));
                    }
                },
            ],
            'title' => ['nullable', 'string', 'max:70'],
            'description' => ['nullable', 'string', 'max:200'],
        ];
    }
}
