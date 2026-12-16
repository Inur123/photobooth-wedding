<?php

namespace App\Models;

use App\Enums\ContributionType;
use Database\Factories\ContributionFactory;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $event_id
 * @property string|null $frame_id
 * @property ContributionType $type
 * @property int|null $layout
 * @property string|null $guest_name
 * @property string|null $message
 * @property string|null $file_path
 * @property string|null $thumbnail_path
 * @property string|null $mime_type
 * @property int $size_bytes
 * @property int|null $duration_seconds
 * @property bool $is_approved
 * @property string $visibility
 * @property string $file_disk
 * @property int|null $width
 * @property int|null $height
 * @property string|null $dominant_color
 * @property string $processing_status
 * @property string|null $client_upload_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Event|null $event
 * @property-read Frame|null $frame
 */
#[Fillable([
    'event_id', 'frame_id', 'type', 'layout', 'guest_name', 'message', 'file_path',
    'thumbnail_path', 'mime_type', 'size_bytes', 'duration_seconds', 'is_approved',
    'visibility', 'file_disk', 'width', 'height', 'dominant_color', 'processing_status', 'client_upload_id',
])]
#[Appends(['file_url', 'thumbnail_url'])]
#[Hidden(['file_path', 'thumbnail_path', 'file_disk'])]
class Contribution extends Model
{
    /** @use HasFactory<ContributionFactory> */
    use HasFactory, HasUuids;

    protected $attributes = [
        'is_approved' => true,
    ];

    protected function casts(): array
    {
        return [
            'type' => ContributionType::class,
            'is_approved' => 'boolean',
        ];
    }

    /** @return BelongsTo<Event, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /** @return BelongsTo<Frame, $this> */
    public function frame(): BelongsTo
    {
        return $this->belongsTo(Frame::class);
    }

    /** @return Attribute<string|null, never> */
    protected function fileUrl(): Attribute
    {
        return Attribute::get(fn () => $this->file_path ? route('contributions.media', $this) : null);
    }

    /** @return Attribute<string|null, never> */
    protected function thumbnailUrl(): Attribute
    {
        return Attribute::get(fn () => $this->thumbnail_path
            ? route('contributions.media', ['contribution' => $this, 'asset' => 'thumbnail'])
            : null);
    }
}
