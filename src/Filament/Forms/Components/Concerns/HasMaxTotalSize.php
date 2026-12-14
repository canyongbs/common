<?php

/*
<COPYRIGHT>

    Copyright © 2016-2026, Canyon GBS LLC. All rights reserved.

    Canyon GBS Common is licensed under the Elastic License 2.0. For more details,
    see https://github.com/canyongbs/common/blob/main/LICENSE.

    Notice:

    - You may not provide the software to third parties as a hosted or managed
      service, where the service provides users with access to any substantial set of
      the features or functionality of the software.
    - You may not move, change, disable, or circumvent the license key functionality
      in the software, and you may not remove or obscure any functionality in the
      software that is protected by the license key.
    - You may not alter, remove, or obscure any licensing, copyright, or other notices
      of the licensor in the software. Any use of the licensor’s trademarks is subject
      to applicable law.
    - Canyon GBS LLC respects the intellectual property rights of others and expects the
      same in return. Canyon GBS™ and Canyon GBS Common are registered trademarks of
      Canyon GBS LLC, and we are committed to enforcing and protecting our trademarks
      vigorously.
    - The software solution, including services, infrastructure, and code, is offered as a
      Software as a Service (SaaS) by Canyon GBS LLC.
    - Use of this software implies agreement to the license terms and conditions as stated
      in the Elastic License 2.0.

    For more information or inquiries please visit our website at
    https://www.canyongbs.com or contact us via email at legal@canyongbs.com.

</COPYRIGHT>
*/

namespace CanyonGBS\Common\Filament\Forms\Components\Concerns;

use Closure;
use Illuminate\Support\Arr;
use League\Flysystem\UnableToCheckFileExistence;
use League\Flysystem\UnableToRetrieveMetadata;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Limits the combined size of all files in a multiple Filament file upload, such as a `FileUpload` or
 * `SpatieMediaLibraryFileUpload` subclass. Filament applies rules added with `rules()` to each file on its
 * own, so the total is checked by extending `getValidationRules()`, which validates the whole list.
 *
 * If the class using this trait also defines `getValidationRules()`, its own method replaces the trait's,
 * so it must add `$this->getMaxTotalSizeValidationRule()` to its rules itself.
 *
 * The failure message can be changed with `validationMessages(['max_total_size' => '...'])`.
 *
 * @phpstan-ignore trait.unused (Used by file upload components in consuming applications.)
 */
trait HasMaxTotalSize
{
    protected int | Closure | null $maxTotalSizeInKilobytes = null;

    public function maxTotalSize(int | Closure | null $kilobytes): static
    {
        $this->maxTotalSizeInKilobytes = $kilobytes;

        return $this;
    }

    public function getMaxTotalSize(): ?int
    {
        return $this->evaluate($this->maxTotalSizeInKilobytes);
    }

    /**
     * @return array<mixed>
     */
    public function getValidationRules(): array
    {
        $rules = parent::getValidationRules();

        if ($maxTotalSizeRule = $this->getMaxTotalSizeValidationRule()) {
            $rules[] = $maxTotalSizeRule;
        }

        return $rules;
    }

    public function getMaxTotalSizeValidationRule(): ?Closure
    {
        $maxTotalSizeInKilobytes = $this->getMaxTotalSize();

        if ($maxTotalSizeInKilobytes === null) {
            return null;
        }

        return function (string $attribute, mixed $value, Closure $fail) use ($maxTotalSizeInKilobytes): void {
            $files = Arr::wrap($value);
            $storedFiles = [];

            if (array_filter($files, is_string(...)) !== []) {
                $storedFiles = $this->getUploadedFiles() ?? [];
            }

            $totalSizeInBytes = 0;

            foreach ($files as $key => $file) {
                $totalSizeInBytes += match (true) {
                    $file instanceof TemporaryUploadedFile => (int) $file->getSize(),
                    is_string($file) => $this->getStoredFileSize($file, $storedFiles[$key] ?? null),
                    default => 0,
                };
            }

            if ($totalSizeInBytes <= ($maxTotalSizeInKilobytes * 1024)) {
                return;
            }

            $fail($this->getValidationMessages()['max_total_size'] ?? ('The files must not be larger than ' . round($maxTotalSizeInKilobytes / 1024, 2) . ' MB in total.'));
        };
    }

    /**
     * Uses the size Filament reports for a stored file, which `SpatieMediaLibraryFileUpload` reads from the media record.
     * A `FileUpload` reports 0 when `fetchFileInformation(false)` is set, so the size is then read from the disk instead.
     *
     * @param array<string, mixed>|null $uploadedFile
     */
    protected function getStoredFileSize(string $file, ?array $uploadedFile): int
    {
        $reportedSize = (int) ($uploadedFile['size'] ?? 0);

        if ($reportedSize > 0) {
            return $reportedSize;
        }

        try {
            return (int) $this->getDisk()->size($file);
        } catch (UnableToCheckFileExistence | UnableToRetrieveMetadata) {
            return 0;
        }
    }
}
