<?php

namespace App\Support;

use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

/**
 * The validator of the console with Persian digits in the numbers of its
 * messages ("must be at least 12 characters").
 *
 * The framework takes a message from the translator and then fills the numbers
 * of a rule into it itself, with str_replace(), outside the translator: that is
 * why LocaleTranslator does not reach them. Here they are filled first, from
 * the parameters of the rule, and only for the rules whose message is about
 * them. An attribute name, an id or a value echoed into a message keeps its
 * digits, and every other language gets the framework's own message.
 *
 * AppServiceProvider registers it as the validator every form uses.
 */
final class LocaleValidator extends Validator
{
    /**
     * The rules whose parameters are the numbers their message names: min:12
     * puts 12 in ":min"; between:1,10 puts 1 in ":min" and 10 in ":max".
     */
    private const RULE_NUMBERS = [
        'between' => [':min', ':max'],
        'digits' => [':digits'],
        'digits_between' => [':min', ':max'],
        'max' => [':max'],
        'min' => [':min'],
        'size' => [':size'],
    ];

    public function makeReplacements($message, $attribute, $rule, $parameters)
    {
        return parent::makeReplacements($this->withPersianNumbers($message, $rule, $parameters), $attribute, $rule, $parameters);
    }

    private function withPersianNumbers(string $message, string $rule, array $parameters): string
    {
        $names = self::RULE_NUMBERS[Str::snake($rule)] ?? [];

        if ($names === [] || count($parameters) < count($names) || ! Locale::isPersian()) {
            return $message;
        }

        return strtr($message, Locale::localizeReplacements(array_combine($names, array_slice($parameters, 0, count($names)))));
    }
}
