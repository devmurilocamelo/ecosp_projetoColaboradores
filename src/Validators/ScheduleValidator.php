<?php

declare(strict_types=1);

namespace App\Validators;

use DateTimeImmutable;

final class ScheduleValidator
{
    private const REQUIRED = 'Campo obrigatório.';
    private const MAX_WEIGHT = 999999.99;

    public function validate(array $input): array
    {
        $errors = [];
        $data = [];

        $name = $this->string($input, 'citizen_name');
        if ($name === null) {
            $errors['citizen_name'] = self::REQUIRED;
        } elseif (mb_strlen($name) > 150) {
            $errors['citizen_name'] = 'Deve ter no máximo 150 caracteres.';
        } else {
            $data['citizen_name'] = $name;
        }

        $email = $this->string($input, 'citizen_email');
        if ($email === null) {
            $errors['citizen_email'] = self::REQUIRED;
        } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email) > 150) {
            $errors['citizen_email'] = 'E-mail em formato inválido.';
        } else {
            $data['citizen_email'] = mb_strtolower($email);
        }

        foreach (['ecopoint_id', 'category_id'] as $field) {
            if ($this->isMissing($input, $field)) {
                $errors[$field] = self::REQUIRED;
                continue;
            }

            $id = $this->positiveInt($input[$field]);
            if ($id === null) {
                $errors[$field] = 'Deve ser um número inteiro maior que zero.';
            } else {
                $data[$field] = $id;
            }
        }

        if ($this->isMissing($input, 'weight_kg')) {
            $errors['weight_kg'] = self::REQUIRED;
        } else {
            $weight = $this->number($input['weight_kg']);
            if ($weight === null) {
                $errors['weight_kg'] = 'Deve ser um número.';
            } elseif (round($weight, 2) <= 0) {
                $errors['weight_kg'] = 'Deve ser maior que zero.';
            } elseif ($weight > self::MAX_WEIGHT) {
                $errors['weight_kg'] = 'Valor acima do permitido.';
            } else {
                $data['weight_kg'] = round($weight, 2);
            }
        }

        $date = $this->string($input, 'scheduled_date');
        if ($date === null) {
            $errors['scheduled_date'] = self::REQUIRED;
        } else {
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
                $errors['scheduled_date'] = 'Use o formato AAAA-MM-DD.';
            } elseif ($parsed < new DateTimeImmutable('today')) {
                $errors['scheduled_date'] = 'A data não pode ser anterior a hoje.';
            } else {
                $data['scheduled_date'] = $date;
            }
        }

        return [$data, $errors];
    }

    private function isMissing(array $input, string $field): bool
    {
        if (!array_key_exists($field, $input) || $input[$field] === null) {
            return true;
        }

        return is_string($input[$field]) && trim($input[$field]) === '';
    }

    private function string(array $input, string $field): ?string
    {
        if ($this->isMissing($input, $field) || !is_string($input[$field])) {
            return null;
        }

        return trim($input[$field]);
    }

    private function positiveInt(mixed $value): ?int
    {
        if (is_string($value)) {
            $value = trim($value);
        }

        if (!is_int($value) && !is_string($value)) {
            return null;
        }

        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $id === false ? null : $id;
    }

    private function number(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return is_finite((float) $value) ? (float) $value : null;
        }

        if (!is_string($value)) {
            return null;
        }

        $value = str_replace(',', '.', trim($value));

        if (!is_numeric($value)) {
            return null;
        }

        $number = (float) $value;

        return is_finite($number) ? $number : null;
    }
}
