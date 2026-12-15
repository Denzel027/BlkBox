<?php

const FIELD_RULES = [
    'fname' => ['\p{L}', 'Enter your first name using up to 50 characters.'],
    'lname' => ['\p{L}', 'Enter your last name using up to 50 characters.'],
    'phone' => ['^(?=(?:[^0-9]*[0-9]){7,15}[^0-9]*$)\+?(?:[0-9]+|\([0-9]+\))(?:[ .-]?(?:[0-9]+|\([0-9]+\)))*$', 'Use 7 to 15 digits, for example +1 (206) 427-6353. Keep the full number within 20 characters.'],
    'street' => ['^(?=.*\p{L})(?=.*[\p{L}\p{N}].*[\p{L}\p{N}])[^\p{C}<>]+$', 'Enter a street or building name and any house or unit number, for example 24 Oak Street.'],
    'city' => ['^(?=.*\p{L})[\p{L}\p{M}\p{N} .’\'(),/-]+$', 'Enter a city name, for example Seattle or Quezon City.'],
    'postal_code' => ['^(?=(?:[^A-Za-z0-9]*[A-Za-z0-9]){3})[A-Za-z0-9]+(?:[ -][A-Za-z0-9]+)*$', 'Enter 3 to 10 characters, for example 98101 or M5V 2T6. Use letters, numbers, spaces or hyphens.'],
];

function field_error(string $key, string $value, int $limit): ?string
{
    [$pattern, $message] = FIELD_RULES[$key];
    if ($value === '' && $key === 'phone') return 'Enter a phone number so we can reach you about your order.';
    if (mb_strlen($value) > $limit) return "Use no more than $limit characters.";
    return preg_match('~' . $pattern . '~u', $value) ? null : $message;
}

function field_attrs(string $id, array $errors, string $classes = 'form-control', string $help = ''): string
{
    $invalid = isset($errors[$id]);
    $classes .= $invalid ? ' is-invalid border-danger' : '';
    $described = trim("$help $id-error");
    $attrs = 'class="' . h($classes) . '" id="' . h($id) . '" aria-describedby="' . h($described) . '"';
    if ($invalid) $attrs .= ' aria-invalid="true"';
    if (isset(FIELD_RULES[$id])) {
        [$pattern, $message] = FIELD_RULES[$id];
        $attrs .= ' data-rule="' . h($pattern) . '" data-hint="' . h($message) . '"';
    }
    return $attrs;
}

function field_feedback(string $id, array $errors): string
{
    return '<div class="small text-danger" aria-live="polite" id="' . h($id) . '-error">'
        . h($errors[$id] ?? '') . '</div>';
}
