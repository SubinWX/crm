<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

/** A file attached to an announcement or a policy. Kept on the private disk and opened through FileController. */
class OfficeAttachment extends Model
{
    public const FOLDER = 'office-files';

    /** File types that may be attached, and the size limit for each file (in kilobytes). */
    public const TYPES = 'pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,png,jpg,jpeg,webp';

    public const MAX_KB = 10240;

    public const MAX_FILES = 10;

    protected $guarded = [];

    protected static function booted(): void
    {
        // The stored file goes when its record does.
        static::deleted(fn (self $attachment) => Storage::disk('local')->delete($attachment->path));
    }

    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    public function sizeLabel(): string
    {
        return $this->size >= 1048576 ? round($this->size / 1048576, 1).' MB' : max(1, (int) round($this->size / 1024)).' KB';
    }
}
