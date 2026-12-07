<?php
declare(strict_types=1);

namespace App\Core;

final class Validator
{
    private array $data;
    /** @var array<string, array<int, string>> */
    private array $errors = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function validate(array $rules, array $labels = []): self
    {
        foreach ($rules as $field => $ruleString) {
            $label = $labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
            $value = $this->data[$field] ?? null;
            if (is_string($value)) {
                $value = trim($value);
            }
            $list = array_values(array_filter(explode('|', $ruleString), static fn ($r) => $r !== ''));
            $required = in_array('required', $list, true);

            if (!$required && ($value === null || $value === '')) {
                continue;
            }

            foreach ($list as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                $name = trim($name);
                $arg = $arg === null ? null : trim($arg);

                switch ($name) {
                    case 'required':
                        if ($value === null || $value === '' || (is_array($value) && $value === [])) {
                            $this->add($field, $label . ' es obligatorio.');
                        }
                        break;

                    case 'email':
                        if (!filter_var((string) $value, FILTER_VALIDATE_EMAIL)) {
                            $this->add($field, $label . ' debe ser un correo válido.');
                        }
                        break;

                    case 'integer':
                        if (filter_var($value, FILTER_VALIDATE_INT) === false) {
                            $this->add($field, $label . ' debe ser un número entero.');
                        }
                        break;

                    case 'numeric':
                        if (!is_numeric($value)) {
                            $this->add($field, $label . ' debe ser numérico.');
                        }
                        break;

                    case 'min':
                        $min = (float) $arg;
                        if (is_numeric($value) ? ((float) $value < $min) : (mb_strlen((string) $value) < $min)) {
                            $this->add($field, $label . ' debe tener al menos ' . $arg . ' caracteres.');
                        }
                        break;

                    case 'max':
                        $max = (float) $arg;
                        if (is_numeric($value) ? ((float) $value > $max) : (mb_strlen((string) $value) > $max)) {
                            $this->add($field, $label . ' no debe exceder ' . $arg . ' caracteres.');
                        }
                        break;

                    case 'in':
                        $allowed = array_map('trim', explode(',', (string) $arg));
                        if (!in_array((string) $value, $allowed, true)) {
                            $this->add($field, $label . ' contiene un valor no permitido.');
                        }
                        break;

                    case 'url':
                        if (!filter_var((string) $value, FILTER_VALIDATE_URL)) {
                            $this->add($field, $label . ' debe ser una URL válida.');
                        }
                        break;

                    case 'date':
                        if (strtotime((string) $value) === false) {
                            $this->add($field, $label . ' debe ser una fecha válida.');
                        }
                        break;

                    case 'confirmed':
                        $other = $this->data[$field . '_confirm'] ?? null;
                        if ((string) $value !== (string) $other) {
                            $this->add($field, $label . ' no coincide con la confirmación.');
                        }
                        break;

                    case 'unique':
                        $parts = array_map('trim', explode(',', (string) $arg));
                        $table = $parts[0] ?? '';
                        $column = $parts[1] ?? '';
                        $ignore = isset($parts[2]) && $parts[2] !== '' ? (int) $parts[2] : null;
                        if ($this->isIdentifier($table) && $this->isIdentifier($column)) {
                            $sql = 'SELECT COUNT(*) FROM `' . $table . '` WHERE `' . $column . '` = ?';
                            $params = [$value];
                            if ($ignore !== null) {
                                $sql .= ' AND id <> ?';
                                $params[] = $ignore;
                            }
                            if ((int) Database::value($sql, $params) > 0) {
                                $this->add($field, $label . ' ya está registrado.');
                            }
                        }
                        break;

                    case 'exists':
                        $parts = array_map('trim', explode(',', (string) $arg));
                        $table = $parts[0] ?? '';
                        $column = $parts[1] ?? 'id';
                        if ($this->isIdentifier($table) && $this->isIdentifier($column)) {
                            $count = (int) Database::value(
                                'SELECT COUNT(*) FROM `' . $table . '` WHERE `' . $column . '` = ?',
                                [$value]
                            );
                            if ($count === 0) {
                                $this->add($field, $label . ' no existe.');
                            }
                        }
                        break;
                }
            }
        }

        return $this;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /** @return array<string, array<int, string>> */
    public function errors(): array
    {
        return $this->errors;
    }

    public function validated(array $fields): array
    {
        $result = [];
        foreach ($fields as $field) {
            $value = $this->data[$field] ?? null;
            $result[$field] = is_string($value) ? trim($value) : $value;
        }
        return $result;
    }

    private function add(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }

    private function isIdentifier(string $value): bool
    {
        return (bool) preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $value);
    }
}
