<?php

namespace App\Http\Requests;

use App\Enums\EventCategory;
use App\Enums\EventStatus;
use App\Enums\GalleryVisibility;
use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }
        if ($this->routeIs('events.store', 'events.update')) {
            return $user->is_admin;
        }
        $event = $this->route('event');

        return $event instanceof Event && $event->user_id === $user->id;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $details = [
            'party_one_name' => ['required', 'string', 'max:100'],
            'party_two_name' => ['nullable', 'string', 'max:100'],
            'venue' => ['nullable', 'string', 'max:200'],
            'welcome_message' => ['nullable', 'string', 'max:1000'],
            'gallery_visibility' => ['required', Rule::enum(GalleryVisibility::class)],
            'theme_id' => ['nullable', 'uuid', 'exists:themes,id'],
            'use_custom_colors' => ['sometimes', 'boolean'],
            'custom_colors' => ['nullable', 'array:primary,accent,neutral'],
            'custom_colors.primary' => ['required_with:custom_colors', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'custom_colors.accent' => ['required_with:custom_colors', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'custom_colors.neutral' => ['required_with:custom_colors', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'cover' => ['nullable', 'image', 'mimetypes:image/jpeg,image/png,image/webp', 'max:8192', 'dimensions:max_width=8192,max_height=8192'],
            'remove_cover' => ['sometimes', 'boolean'],
        ];

        if (! $this->routeIs('events.store', 'events.update')) {
            return $details;
        }

        $event = $this->route('event');
        $currentPackage = $event instanceof Event ? $event->package_id : null;

        return $details + [
            'notes' => ['nullable', 'string', 'max:1000'],
            'user_id' => ['nullable', 'uuid', 'exists:users,id'],
            'package_id' => ['required', 'uuid', Rule::exists('packages', 'id')
                ->when($this->input('package_id') !== $currentPackage, fn ($rule) => $rule->where('is_active', true))],
            'category' => ['required', Rule::enum(EventCategory::class)],
            'event_date' => ['nullable', 'date'],
            'is_manual_status' => ['sometimes', 'boolean'],
            'status' => [Rule::requiredIf($this->manualStatus()), Rule::enum(EventStatus::class)],
            'is_demo' => ['sometimes', 'boolean'],
        ];
    }

    private function manualStatus(): bool
    {
        return $this->boolean('is_manual_status', $this->routeIs('events.update'));
    }

    /** @return array<string, mixed> */
    public function eventData(): array
    {
        $data = $this->validated();
        if ($this->has('use_custom_colors') && ! $this->boolean('use_custom_colors')) {
            $data['custom_colors'] = null;
        }
        unset($data['use_custom_colors']);
        if ($this->routeIs('events.store', 'events.update')) {
            $data['is_manual_status'] = $this->manualStatus();
            if (! $data['is_manual_status']) {
                unset($data['status']);
            }
        }

        return $data;
    }
}
