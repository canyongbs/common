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
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Adds a limit on the combined size of all files in a multiple Filament file upload (such as
 * `SpatieMediaLibraryFileUpload`). Filament runs custom rules against each file individually, so the
 * total is validated by extending `getValidationRules()` on the whole list instead.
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

        if ($this->getMaxTotalSize() === null) {
            return $rules;
        }

        $rules[] = function (string $attribute, mixed $value, Closure $fail): void {
            $maxTotalSizeInKilobytes = $this->getMaxTotalSize();

            if ($maxTotalSizeInKilobytes === null) {
                return;
            }

            $files = Arr::wrap($value);
            $storedFiles = collect($files)->contains(fn (mixed $file): bool => is_string($file))
                ? ($this->getUploadedFiles() ?? [])
                : [];

            $totalSizeInBytes = collect($files)
                ->sum(fn (mixed $file, int | string $key): int => match (true) {
                    $file instanceof TemporaryUploadedFile => (int) $file->getSize(),
                    is_string($file) => (int) ($storedFiles[$key]['size'] ?? 0),
                    default => 0,
                });

            if ($totalSizeInBytes <= ($maxTotalSizeInKilobytes * 1024)) {
                return;
            }

            $fail('The files must not be larger than ' . round($maxTotalSizeInKilobytes / 1024, 2) . ' MB in total.');
        };

        return $rules;
    }
}
