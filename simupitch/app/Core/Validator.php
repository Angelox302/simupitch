<?php
declare(strict_types=1);

namespace App\Core;

class Validator {
    public function validate(array $data, array $rules): array {
        $errors = [];
        $passes = true;

        foreach ($rules as $field => $fieldRules) {
            $ruleList = explode('|', $fieldRules);
            $value = $data[$field] ?? null;

            foreach ($ruleList as $rule) {
                if ($rule === 'required') {
                    if (empty($value) && $value !== '0' && $value !== 0) {
                        $errors[$field][] = "El campo {$field} es obligatorio.";
                        $passes = false;
                    }
                } elseif ($rule === 'email' && !empty($value)) {
                    if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                        $errors[$field][] = "El campo {$field} debe ser un email válido.";
                        $passes = false;
                    }
                } elseif (str_starts_with($rule, 'min:') && !empty($value)) {
                    $min = (int) substr($rule, 4);
                    if (strlen((string)$value) < $min) {
                        $errors[$field][] = "El campo {$field} debe tener al menos {$min} caracteres.";
                        $passes = false;
                    }
                } elseif (str_starts_with($rule, 'max:') && !empty($value)) {
                    $max = (int) substr($rule, 4);
                    if (strlen((string)$value) > $max) {
                        $errors[$field][] = "El campo {$field} no debe superar los {$max} caracteres.";
                        $passes = false;
                    }
                } elseif ($rule === 'confirmed') {
                    $confirmField = $field . '_confirmation';
                    $confirmValue = $data[$confirmField] ?? null;
                    if ($value !== $confirmValue) {
                        $errors[$field][] = "La confirmación de {$field} no coincide.";
                        $passes = false;
                    }
                } elseif (str_starts_with($rule, 'unique:') && !empty($value)) {
                    $parts = explode(',', substr($rule, 7));
                    $table = $parts[0];
                    $column = $parts[1] ?? $field;
                    
                    $db = Database::getInstance()->getConnection();
                    $stmt = $db->prepare("SELECT COUNT(*) FROM {$table} WHERE {$column} = ?");
                    $stmt->execute([$value]);
                    if ($stmt->fetchColumn() > 0) {
                        $errors[$field][] = "El {$field} ya está en uso.";
                        $passes = false;
                    }
                }
            }
        }

        return [$passes, $errors];
    }
}
