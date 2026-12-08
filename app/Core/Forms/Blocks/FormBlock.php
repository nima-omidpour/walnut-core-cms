<?php

declare(strict_types=1);

namespace App\Core\Forms\Blocks;

use App\Core\Content\Blocks\BlockType;
use App\Core\Content\Blocks\BlockView;
use App\Core\Content\Blocks\Field;
use App\Core\Forms\Actions\FindPublicForm;

/** Puts a form on a page. The block holds only the form's id; the admin offers a picker. */
final class FormBlock extends BlockType
{
    public function name(): string
    {
        return 'form';
    }

    public function label(): string
    {
        return __('Form');
    }

    public function category(): string
    {
        return 'widgets';
    }

    protected function defineFields(): array
    {
        return [
            Field::integer('form_id')->min(1)->label(__('Form')),
        ];
    }

    /** Rendered every time, so a changed form shows at once. */
    public function isDynamic(): bool
    {
        return true;
    }

    public function isEmpty(BlockView $block): bool
    {
        return app(FindPublicForm::class)->byId($block->integer('form_id')) === null;
    }

    public function viewData(BlockView $block): array
    {
        return ['publicForm' => app(FindPublicForm::class)->byId($block->integer('form_id'))];
    }
}
