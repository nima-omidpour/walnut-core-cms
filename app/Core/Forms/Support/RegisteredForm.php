<?php

declare(strict_types=1);

namespace App\Core\Forms\Support;

use App\Core\Forms\Data\FormFieldData;
use InvalidArgumentException;

/**
 * A form a module declares in code, because its theme draws it with markup of its own. Its fields
 * cannot be changed in the admin; the notification addresses and messages can.
 */
final readonly class RegisteredForm
{
    public const KEY_PATTERN = '/^[a-z][a-z0-9-]*(\.[a-z][a-z0-9-]*)+$/';

    /**
     * @param  list<FormFieldData>  $fields
     */
    public function __construct(
        /** The module's name, a dot and the form's: `golden.consultation`. */
        public string $key,
        public string $name,
        public array $fields,
        /** The thank-you shown until an editor writes another in the admin. */
        public ?string $successMessage = null,
    ) {
        if (preg_match(self::KEY_PATTERN, $key) !== 1) {
            throw new InvalidArgumentException(sprintf('Form key "%s" must look like "module.form".', $key));
        }

        $names = array_map(fn (FormFieldData $field): string => $field->name, $fields);
        foreach ($names as $fieldName) {
            if (preg_match(FormFieldData::NAME_PATTERN, $fieldName) !== 1) {
                throw new InvalidArgumentException(sprintf('Form "%s" has a bad field name "%s".', $key, $fieldName));
            }
        }
        if (count(array_unique($names)) !== count($names)) {
            throw new InvalidArgumentException(sprintf('Form "%s" has two fields with one name.', $key));
        }
    }
}
