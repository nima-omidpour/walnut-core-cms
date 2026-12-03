<?php

declare(strict_types=1);

namespace App\Core\Content\Exceptions;

use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

/**
 * The user tried to add or change blocks that need a permission they do not hold (the HTML block
 * needs `content.html`). Answers 422 with an error on each block's `type`; the attempt is logged.
 */
final class RestrictedBlocksDenied extends ValidationException
{
    /**
     * @param  list<array{id: string, type: string, path: string}>  $blocks
     */
    public function __construct(Validator $validator, public readonly array $blocks)
    {
        parent::__construct($validator);
    }

    /**
     * @param  list<array{id: string, type: string, path: string}>  $blocks
     */
    public static function for(array $blocks): self
    {
        $messages = [];
        foreach ($blocks as $block) {
            $messages[$block['path'].'.type'] = [__('You may not add or change this kind of block.')];
        }

        $validator = validator([], []);
        foreach ($messages as $key => $list) {
            foreach ($list as $message) {
                $validator->errors()->add($key, $message);
            }
        }

        return new self($validator, $blocks);
    }
}
