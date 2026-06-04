<?php
declare(strict_types=1);

namespace App\Core;

class Model {
    protected array $attributes = [];

    public function __construct(array $attributes = []) {
        $this->attributes = $attributes;
    }

    public function toArray(): array {
        return $this->attributes;
    }

    public static function fromArray(array $data): static {
        return new static($data);
    }

    public function __get(string $name) {
        return $this->attributes[$name] ?? null;
    }

    public function __set(string $name, $value) {
        $this->attributes[$name] = $value;
    }
    
    public function __isset(string $name): bool {
        return isset($this->attributes[$name]);
    }
}
