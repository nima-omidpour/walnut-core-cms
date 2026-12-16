{{-- A form drawn from its fields. Themes may override this view, or write their own inputs and
     take the address and hidden fields from $publicForm. Works without JavaScript. --}}
@php
    $prefix = 'form-'.$publicForm->id().'-'.($uid ?? 'page');
    $formErrors = $formErrors ?? [];
    $old = $old ?? [];
    // Messages that belong to a field are written below it; the rest are listed on top.
    $fieldNames = array_map(fn ($field) => $field->name, $publicForm->fields());
    $general = array_filter($formErrors, fn ($key) => ! in_array($key, [...$fieldNames, '_answer'], true), ARRAY_FILTER_USE_KEY);
@endphp
<form class="form" method="post" action="{{ $publicForm->action() }}"@if ($publicForm->hasFiles()) enctype="multipart/form-data"@endif>
    {{ $publicForm->hiddenFields($stamp ?? null) }}

    @if ($formErrors !== [])
        <div class="form__errors" role="alert">
            @if ($general === [])
                <p>{{ __('Please fix the marked fields.') }}</p>
            @else
                <ul>
                    @foreach ($general as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    <div class="form__fields">
        @foreach ($publicForm->fields() as $field)
            @php
                $id = $prefix.'-'.$field->name;
                $type = $field->type->value;
                $value = $old[$field->name] ?? '';
                $invalid = isset($formErrors[$field->name]);
                $hint = $field->help;
                // A conditional field may be left out, so the browser must not insist on it.
                $required = $field->required && $field->only_when === null;
                if ($type === 'file') {
                    $megabytes = max(1, intdiv(\App\Core\Forms\Support\Attachments::maxBytes($field), 1024 * 1024));
                    $limit = __(':types, at most :size MB', ['types' => implode(', ', $field->fileExtensions()), 'size' => $theme->digits($megabytes)]);
                    $hint = $hint === null ? $limit : $hint.' ('.$limit.')';
                }
            @endphp
            <div class="form__field form__field--{{ $field->width->value }}">
                @if ($type === 'checkbox')
                    <label class="form__check">
                        <input type="checkbox" name="{{ $field->name }}" value="1" @checked($value !== '') @required($required)>
                        <span>{{ $field->label }}</span>
                    </label>
                @elseif ($type === 'radio')
                    <fieldset class="form__group">
                        <legend>{{ $field->label }}</legend>
                        @foreach ($field->options as $option)
                            <label class="form__check">
                                <input type="radio" name="{{ $field->name }}" value="{{ $option->value }}" @checked($value === $option->value) @required($required)>
                                <span>{{ $option->label }}</span>
                            </label>
                        @endforeach
                    </fieldset>
                @else
                    <label class="form__label" for="{{ $id }}">{{ $field->label }}@if ($required) <span aria-hidden="true">*</span>@endif</label>
                    @if ($type === 'textarea')
                        <textarea id="{{ $id }}" name="{{ $field->name }}" rows="5" maxlength="{{ $field->maxLength() }}" placeholder="{{ $field->placeholder }}" @required($required) @if ($invalid) aria-invalid="true" aria-describedby="{{ $prefix.'-'.$field->name }}-error" @endif>{{ $value }}</textarea>
                    @elseif ($type === 'select')
                        <select id="{{ $id }}" name="{{ $field->name }}" @required($required) @if ($invalid) aria-invalid="true" aria-describedby="{{ $prefix.'-'.$field->name }}-error" @endif>
                            <option value="">{{ $field->placeholder ?? '—' }}</option>
                            @foreach ($field->options as $option)
                                <option value="{{ $option->value }}" @selected($value === $option->value)>{{ $option->label }}</option>
                            @endforeach
                        </select>
                    @elseif ($type === 'file')
                        <input id="{{ $id }}" type="file" name="{{ $field->name }}" accept="{{ '.'.implode(',.', $field->fileExtensions()) }}" @required($required) @if ($invalid) aria-invalid="true" aria-describedby="{{ $prefix.'-'.$field->name }}-error" @endif>
                    @else
                        {{-- Phones and numbers are typed left to right, and may use Persian digits. --}}
                        <input id="{{ $id }}" type="{{ $type === 'number' ? 'text' : $type }}" name="{{ $field->name }}" value="{{ $value }}" maxlength="{{ $field->maxLength() }}" placeholder="{{ $field->placeholder }}"
                            @if (in_array($type, ['tel', 'email', 'number'], true)) dir="ltr" @endif
                            @if ($type === 'number') inputmode="decimal" @endif
                            @required($required) @if ($invalid) aria-invalid="true" aria-describedby="{{ $prefix.'-'.$field->name }}-error" @endif>
                    @endif
                @endif
                @if ($invalid)
                    <p class="form__error" id="{{ $prefix.'-'.$field->name }}-error">{{ $formErrors[$field->name] }}</p>
                @endif
                @if ($hint !== null && $hint !== '')
                    <p class="form__help">{{ $hint }}</p>
                @endif
            </div>
        @endforeach
        {{ $publicForm->captchaFields($prefix.'-captcha', $formErrors['_answer'] ?? null) }}
    </div>

    <button class="button form__submit" type="submit">{{ $publicForm->submitLabel() }}</button>
</form>
