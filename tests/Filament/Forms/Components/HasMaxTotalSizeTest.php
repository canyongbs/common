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

use CanyonGBS\Common\Filament\Forms\Components\Concerns\HasMaxTotalSize;
use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class MaxTotalSizeFileUpload extends FileUpload
{
    use HasMaxTotalSize;
}

class MaxTotalSizeFileUploadLivewire extends Component implements HasSchemas
{
    use InteractsWithSchemas;

    /**
     * @var array<string, mixed>
     */
    public array $data = [];
}
/**
 * @param array<int, int> $fileSizesInKilobytes
 *
 * @return array<int, TemporaryUploadedFile>
 */
$temporaryUploads = function (array $fileSizesInKilobytes): array {
    return array_map(
        fn (int $kilobytes): TemporaryUploadedFile => new class ($kilobytes) extends TemporaryUploadedFile {
            public function __construct(private int $kilobytes) {}

            public function getSize(): int
            {
                return $this->kilobytes * 1024;
            }
        },
        $fileSizesInKilobytes,
    );
};

/**
 * @param array<int|string, mixed> $files
 */
$maxTotalSizeFailure = function (MaxTotalSizeFileUpload $upload, array $files): ?string {
    $failure = null;
    $upload->getMaxTotalSizeValidationRule()('files', $files, function (string $message) use (&$failure): void {
        $failure = $message;
    });

    return $failure;
};

it('adds no total size rule until a maximum is set', function (): void {
    $upload = MaxTotalSizeFileUpload::make('files')->multiple();

    expect($upload->getMaxTotalSizeValidationRule())->toBeNull()
        ->and($upload->getValidationRules())->toHaveCount(count(FileUpload::make('files')->multiple()->getValidationRules()));
});

it('adds the total size rule to the validation rules once a maximum is set', function (): void {
    $upload = MaxTotalSizeFileUpload::make('files')->multiple();
    $rulesWithoutMaximum = count($upload->getValidationRules());

    expect($upload->maxTotalSize(100)->getValidationRules())->toHaveCount($rulesWithoutMaximum + 1);
});

it('passes when the combined size is within the maximum', function () use ($maxTotalSizeFailure, $temporaryUploads): void {
    $upload = MaxTotalSizeFileUpload::make('files')->multiple()->maxTotalSize(100);

    expect($maxTotalSizeFailure($upload, $temporaryUploads([40, 60])))->toBeNull();
});

it('fails when the combined size exceeds the maximum even though each file is under it', function () use ($maxTotalSizeFailure, $temporaryUploads): void {
    $upload = MaxTotalSizeFileUpload::make('files')->multiple()->maxTotalSize(100);

    expect($maxTotalSizeFailure($upload, $temporaryUploads([60, 60])))
        ->toBe('The files must not be larger than 0.1 MB in total.');
});

it('counts files that are already stored alongside new uploads', function (bool $shouldFetchFileInformation) use ($maxTotalSizeFailure, $temporaryUploads): void {
    Storage::fake('public');
    Storage::disk('public')->put('stored-file.pdf', str_repeat('a', 60 * 1024));

    $upload = MaxTotalSizeFileUpload::make('files')
        ->disk('public')
        ->multiple()
        ->maxTotalSize(100)
        ->fetchFileInformation($shouldFetchFileInformation)
        ->container(Schema::make(new MaxTotalSizeFileUploadLivewire())->statePath('data'));

    $files = ['stored-file' => 'stored-file.pdf'];
    $upload->rawState($files);

    expect($maxTotalSizeFailure($upload, [...$files, ...$temporaryUploads([60])]))->not->toBeNull()
        ->and($maxTotalSizeFailure($upload, [...$files, ...$temporaryUploads([30])]))->toBeNull();
})->with([
    'fetching file information' => [true],
    'not fetching file information' => [false],
]);

it('resolves the maximum from a closure', function () use ($maxTotalSizeFailure, $temporaryUploads): void {
    $upload = MaxTotalSizeFileUpload::make('files')->multiple()->maxTotalSize(fn (): int => 50);

    expect($maxTotalSizeFailure($upload, $temporaryUploads([60])))->not->toBeNull();
});

it('uses a custom validation message when one is set', function () use ($maxTotalSizeFailure, $temporaryUploads): void {
    $upload = MaxTotalSizeFileUpload::make('files')
        ->multiple()
        ->maxTotalSize(100)
        ->validationMessages(['max_total_size' => 'Attachments are too large.']);

    expect($maxTotalSizeFailure($upload, $temporaryUploads([60, 60])))->toBe('Attachments are too large.');
});
