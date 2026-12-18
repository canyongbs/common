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

use CanyonGBS\Common\Filament\Forms\RichContentPlugins\InsertImageRichContentPlugin;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\RichEditor;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Http\UploadedFile;
use Livewire\Component;
use Livewire\Livewire;

class InsertImageRichContentPluginLivewire extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    public bool $canSearchStockImages = false;

    /**
     * @var array<string, mixed>
     */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                RichEditor::make('content')
                    ->toolbarButtons([['attachFiles']])
                    ->plugins([
                        InsertImageRichContentPlugin::make($this->canSearchStockImages ? fn (string $search, int $page): array => [
                            'data' => [[
                                'url' => "https://images.example.com/{$search}-{$page}.jpg",
                                'preview_url' => "https://images.example.com/{$search}-{$page}-preview.jpg",
                                'title' => "{$search} {$page}",
                            ]],
                            'current_page' => $page,
                            'last_page' => 5,
                            'total' => 5,
                        ] : null),
                    ]),
            ])
            ->statePath('data');
    }

    public function render(): string
    {
        return '<div>{{ $this->form }}</div>';
    }
}

$insertImage = function (array $arguments = []): TestAction {
    return TestAction::make('attachFiles')
        ->schemaComponent('content')
        ->arguments([
            'editorSelection' => ['type' => 'text', 'anchor' => 1, 'head' => 1],
            ...$arguments,
        ]);
};

$insertedImageMatches = function (Closure $matchesAttributes): Closure {
    return function (string $name, array $parameters) use ($matchesAttributes): bool {
        $command = $parameters['commands'][0] ?? [];

        return ($command['name'] ?? null) === 'insertContent'
            && ($command['arguments'][0]['type'] ?? null) === 'image'
            && $matchesAttributes($command['arguments'][0]['attrs'] ?? []);
    };
};

beforeEach(function (): void {
    Filament::setCurrentPanel('testing');
});

it('inserts the selected stock image', function () use ($insertImage, $insertedImageMatches): void {
    Livewire::test(InsertImageRichContentPluginLivewire::class, ['canSearchStockImages' => true])
        ->callAction($insertImage(), data: [
            'stockImage' => ['src' => 'https://images.example.com/photo.jpg', 'alt' => 'A photo'],
        ])
        ->assertHasNoFormErrors()
        ->assertDispatched('run-rich-editor-commands', $insertedImageMatches(
            fn (array $attributes): bool => $attributes === ['alt' => 'A photo', 'src' => 'https://images.example.com/photo.jpg'],
        ));
});

it('inserts an uploaded image', function (bool $canSearchStockImages) use ($insertImage, $insertedImageMatches): void {
    $livewire = Livewire::test(InsertImageRichContentPluginLivewire::class, ['canSearchStockImages' => $canSearchStockImages])
        ->callAction($insertImage(), data: [
            'file' => UploadedFile::fake()->image('photo.png'),
            'alt' => 'An upload',
        ])
        ->assertHasNoFormErrors()
        ->assertDispatched('run-rich-editor-commands', $insertedImageMatches(
            fn (array $attributes): bool => ($attributes['alt'] === 'An upload') && filled($attributes['id']) && filled($attributes['src']),
        ));

    expect(data_get($livewire->instance()->componentFileAttachments, 'data.content'))->toHaveCount(1);
})->with([
    'with stock images' => [true],
    'without stock images' => [false],
]);

it('validates the inputs', function (array $data, array $errors) use ($insertImage): void {
    Livewire::test(InsertImageRichContentPluginLivewire::class, ['canSearchStockImages' => true])
        ->callAction($insertImage(), data: $data)
        ->assertHasFormErrors($errors)
        ->assertNotDispatched('run-rich-editor-commands');
})->with([
    'file required without a stock image' => fn (): array => [
        [],
        ['file' => 'required'],
    ],
    'stockImage prohibits file' => fn (): array => [
        [
            'file' => UploadedFile::fake()->image('photo.png'),
            'stockImage' => ['src' => 'https://images.example.com/photo.jpg', 'alt' => 'A photo'],
        ],
        ['stockImage' => 'prohibits'],
    ],
]);

describe('stock images', function () use ($insertImage): void {
    it('offers stock images for a new image when a stock image search is set', function () use ($insertImage): void {
        Livewire::test(InsertImageRichContentPluginLivewire::class, ['canSearchStockImages' => true])
            ->mountAction($insertImage())
            ->assertSchemaComponentExists('stockImage');
    });

    it('does not offer stock images without a stock image search', function () use ($insertImage): void {
        Livewire::test(InsertImageRichContentPluginLivewire::class)
            ->mountAction($insertImage())
            ->assertSchemaComponentDoesNotExist('stockImage');
    });

    it('does not offer stock images when editing an existing image', function () use ($insertImage): void {
        Livewire::test(InsertImageRichContentPluginLivewire::class, ['canSearchStockImages' => true])
            ->mountAction($insertImage(['src' => 'https://images.example.com/existing.jpg', 'alt' => 'Existing']))
            ->assertSchemaComponentDoesNotExist('stockImage');
    });

    it('searches stock images through the Livewire component', function () use ($insertImage): void {
        $livewire = Livewire::test(InsertImageRichContentPluginLivewire::class, ['canSearchStockImages' => true])
            ->mountAction($insertImage());

        $instance = $livewire->instance();
        $pickerKey = $instance->{$instance->getMountedActionSchemaName()}->getFlatComponents(withHidden: true)['stockImage']->getKey();

        $livewire
            ->call('callSchemaComponentMethod', $pickerKey, 'searchImages', ['search' => 'campus', 'page' => 2])
            ->assertReturned(fn (?array $results): bool => ($results['data'][0]['url'] ?? null) === 'https://images.example.com/campus-2.jpg'
                && ($results['current_page'] ?? null) === 2);
    });
});
