<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A company paper kept in Office → Official Documents (registration, licences, tax papers, agreements).
 * Super Admins add and open all of them; an Admin opens only the ones shared with Admins; staff see none.
 */
class OfficialDocument extends Model
{
    public const FOLDER = 'official-documents';

    public const CATEGORIES = [
        'registration' => 'Company registration', 'licence' => 'Licence / certificate', 'tax' => 'Tax (GST, PAN, TDS)',
        'agreement' => 'Agreement / contract', 'bank' => 'Bank', 'insurance' => 'Insurance', 'other' => 'Other',
    ];

    protected $guarded = [];

    protected $casts = ['shared_with_admins' => 'boolean', 'size' => 'integer'];

    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    /** Who may see the section at all: Super Admins, and Admins whose account is active. */
    public static function openTo(?User $viewer): bool
    {
        return $viewer !== null && ($viewer->isSuperAdmin() || ($viewer->is_active && $viewer->isSubAdmin()));
    }

    public function scopeVisibleTo(Builder $query, ?User $viewer): Builder
    {
        if (! static::openTo($viewer)) {
            return $query->whereRaw('1 = 0');
        }

        return $viewer->isSuperAdmin() ? $query : $query->where('shared_with_admins', true);
    }

    public function canBeOpenedBy(?User $viewer): bool
    {
        return static::openTo($viewer) && ($viewer->isSuperAdmin() || $this->shared_with_admins);
    }

    public function extension(): string
    {
        return strtoupper(pathinfo($this->original_name, PATHINFO_EXTENSION) ?: 'file');
    }

    public function sizeLabel(): string
    {
        return $this->size >= 1048576 ? round($this->size / 1048576, 1).' MB' : max(1, (int) round($this->size / 1024)).' KB';
    }
}
