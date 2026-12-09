<?php

namespace App\Models\Concerns;

use App\Models\OfficeAttachment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * For announcements and policies: the files attached to them (removed together with the record),
 * and who may read them: everyone, or managers only when "Everyone can read this" is unticked.
 */
trait HasOfficeAttachments
{
    public static function bootHasOfficeAttachments(): void
    {
        // One by one, so each stored file is deleted too.
        static::deleting(fn ($model) => $model->attachments->each->delete());
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(OfficeAttachment::class, 'attachable')->orderBy('id');
    }

    /** Only what this person may read. */
    public function scopeReadableBy(Builder $query, ?User $user): Builder
    {
        return $user?->isManager() ? $query : $query->where($this->qualifyColumn('visible_to_all'), true);
    }

    public function canBeReadBy(?User $user): bool
    {
        return $user !== null && ($this->visible_to_all || $user->isManager());
    }
}
