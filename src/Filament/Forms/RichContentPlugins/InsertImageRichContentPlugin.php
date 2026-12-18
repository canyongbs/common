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

namespace CanyonGBS\Common\Filament\Forms\RichContentPlugins;

use CanyonGBS\Common\Filament\Forms\Components\StockImagePicker;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\Actions\AttachFilesAction;
use Filament\Forms\Components\RichEditor\EditorCommand;
use Filament\Forms\Components\RichEditor\Plugins\Contracts\RichContentPlugin;
use Filament\Forms\Components\RichEditor\RichEditorTool;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Tiptap\Core\Extension;

/**
 * Replaces the rich editor's built-in `attachFiles` tool and action, so an editor keeps
 * Filament's file attachment handling while offering stock images alongside uploads.
 * The stock image tab is only offered when a stock image search callback is set.
 */
class InsertImageRichContentPlugin implements RichContentPlugin
{
    /**
     * @param ?Closure $searchStockImagesUsing see `StockImagePicker::searchImagesUsing()` for its arguments and result
     */
    public function __construct(
        protected ?Closure $searchStockImagesUsing = null,
    ) {}

    public static function make(?Closure $searchStockImagesUsing = null): static
    {
        return app(static::class, [
            'searchStockImagesUsing' => $searchStockImagesUsing,
        ]);
    }

    /**
     * @return array<Extension>
     */
    public function getTipTapPhpExtensions(): array
    {
        return [];
    }

    /**
     * @return array<string>
     */
    public function getTipTapJsExtensions(): array
    {
        return [];
    }

    /**
     * @return array<RichEditorTool>
     */
    public function getEditorTools(): array
    {
        return [
            RichEditorTool::make('attachFiles')
                ->label('Insert image')
                ->action(arguments: '{ alt: $getEditor().getAttributes(\'image\')?.alt, id: $getEditor().getAttributes(\'image\')?.id, src: $getEditor().getAttributes(\'image\')?.src }')
                ->activeKey('image')
                ->icon(Heroicon::Photo),
        ];
    }

    /**
     * @return array<Action>
     */
    public function getEditorActions(): array
    {
        $action = AttachFilesAction::make();
        $uploadImageUsing = $action->getActionFunction();

        return [
            $action
                ->label('Insert image')
                ->modalHeading('Insert image')
                ->modalSubmitActionLabel('Insert')
                ->modalWidth(fn (array $arguments): Width => $this->canSelectStockImage($arguments) ? Width::ExtraLarge : Width::Large)
                ->schema(function (array $arguments, RichEditor $component): array {
                    if (! $this->canSelectStockImage($arguments)) {
                        return $this->getUploadImageSchema($arguments, $component);
                    }

                    return [
                        Tabs::make()
                            ->tabs([
                                Tab::make('Upload Image')
                                    ->schema($this->getUploadImageSchema($arguments, $component)),
                                Tab::make('Select Stock Image')
                                    ->schema([
                                        StockImagePicker::make('stockImage')
                                            ->hiddenLabel()
                                            ->searchImagesUsing($this->getSearchStockImagesUsing())
                                            ->prohibits('file')
                                            ->validationMessages([
                                                'prohibits' => 'Either upload an image or select a stock image, not both.',
                                            ]),
                                    ]),
                            ]),
                    ];
                })
                ->action(function (array $arguments, array $data, RichEditor $component, Action $action) use ($uploadImageUsing): void {
                    if (blank($data['stockImage']['src'] ?? null)) {
                        $action->evaluate($uploadImageUsing);

                        return;
                    }

                    $component->runCommands(
                        [
                            EditorCommand::make('insertContent', arguments: [[
                                'type' => 'image',
                                'attrs' => [
                                    'alt' => $data['stockImage']['alt'] ?? null,
                                    'src' => $data['stockImage']['src'],
                                ],
                            ]]),
                        ],
                        editorSelection: $arguments['editorSelection'],
                    );
                }),
        ];
    }

    public function getSearchStockImagesUsing(): ?Closure
    {
        return $this->searchStockImagesUsing;
    }

    /**
     * Mirrors the schema of Filament's `AttachFilesAction`, which cannot be reused
     * directly, adding the stock image as an alternative to a new upload.
     *
     * @param array<string, mixed> $arguments
     *
     * @return array<Component>
     */
    protected function getUploadImageSchema(array $arguments, RichEditor $component): array
    {
        $isExistingImage = filled($arguments['src'] ?? null);
        $canSelectStockImage = $this->canSelectStockImage($arguments);

        return [
            FileUpload::make('file')
                ->label($isExistingImage
                    ? __('filament-forms::components.rich_editor.actions.attach_files.modal.form.file.label.existing')
                    : __('filament-forms::components.rich_editor.actions.attach_files.modal.form.file.label.new'))
                ->acceptedFileTypes($component->getFileAttachmentsAcceptedFileTypes())
                ->maxSize($component->getFileAttachmentsMaxSize())
                ->storeFiles(false)
                ->preventFilePathTampering()
                ->getUploadedFileUsing(static fn (): ?array => null)
                ->required(fn (Get $get): bool => (! $isExistingImage) && blank($get('stockImage')))
                ->validationMessages($canSelectStockImage ? [
                    'required' => 'Upload an image or select a stock image.',
                ] : [])
                ->hiddenLabel(! $isExistingImage)
                ->visible($component->hasFileAttachments()),
            TextInput::make('alt')
                ->label($isExistingImage
                    ? __('filament-forms::components.rich_editor.actions.attach_files.modal.form.alt.label.existing')
                    : __('filament-forms::components.rich_editor.actions.attach_files.modal.form.alt.label.new'))
                ->maxLength(1000),
        ];
    }

    /**
     * Stock images are only offered for new images, as the modal for an existing image edits that image.
     *
     * @param array<string, mixed> $arguments
     */
    protected function canSelectStockImage(array $arguments): bool
    {
        return ($this->getSearchStockImagesUsing() instanceof Closure) && blank($arguments['src'] ?? null);
    }
}
