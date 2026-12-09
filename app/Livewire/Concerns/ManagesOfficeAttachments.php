<?php

namespace App\Livewire\Concerns;

use App\Models\OfficeAttachment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * The "Files" part of the announcement and policy forms: pick several files, see the ones already
 * attached, remove any. The component must use Livewire's WithFileUploads.
 */
trait ManagesOfficeAttachments
{
    /** Files picked in the form, stored when the form is saved. */
    public $uploads = [];

    /** Ids of files already attached that were marked for removal; they go when the form is saved. */
    public array $removeFiles = [];

    protected function resetAttachments(): void
    {
        $this->reset('uploads', 'removeFiles');
    }

    protected function attachmentRules(int $existing = 0): array
    {
        $room = max(0, OfficeAttachment::MAX_FILES - $existing);

        return [
            'uploads' => ['array', 'max:'.$room],
            'uploads.*' => ['file', 'mimes:'.OfficeAttachment::TYPES, 'max:'.OfficeAttachment::MAX_KB],
        ];
    }

    protected function attachmentMessages(): array
    {
        return [
            'uploads.max' => 'Up to '.OfficeAttachment::MAX_FILES.' files can be attached. Remove some and try again.',
            'uploads.*.max' => 'Each file must be '.(OfficeAttachment::MAX_KB / 1024).' MB or smaller.',
            'uploads.*.mimes' => 'Files must be PDF, Word, Excel, PowerPoint, text or image files.',
        ];
    }

    public function removeUpload(int $index): void
    {
        Gate::authorize('admin');
        $uploads = is_array($this->uploads) ? $this->uploads : [];
        unset($uploads[$index]);
        $this->uploads = array_values($uploads);
    }

    /** Marks an attached file for removal (or un-marks it). Nothing is deleted until the form is saved. */
    public function toggleRemoveFile(int $id): void
    {
        Gate::authorize('admin');
        $this->removeFiles = in_array($id, $this->removeFiles, true)
            ? array_values(array_diff($this->removeFiles, [$id]))
            : [...$this->removeFiles, $id];
    }

    /** How many of the record's files will remain after the marked ones are removed. */
    protected function keptCount(?Model $record): int
    {
        return $record ? $record->attachments()->whereNotIn('id', $this->removeFiles ?: [0])->count() : 0;
    }

    protected function saveAttachments(Model $record): void
    {
        // Only files that belong to this record can be removed, whatever ids were sent.
        $record->attachments()->whereIn('id', $this->removeFiles ?: [0])->get()->each->delete();

        foreach ((array) $this->uploads as $upload) {
            $record->attachments()->create([
                'path' => $upload->storeAs(OfficeAttachment::FOLDER, Str::random(40).'.'.strtolower($upload->getClientOriginalExtension() ?: $upload->extension()), 'local'),
                'original_name' => Str::limit(basename($upload->getClientOriginalName()), 180, ''),
                'mime' => $upload->getMimeType(), 'size' => $upload->getSize(), 'uploaded_by' => auth()->id(),
            ]);
        }
        $this->resetAttachments();
    }
}
