<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Событие в хранилище: приоритет, условия срабатывания и полезная нагрузка.
 */
final readonly class StoredEvent
{
    /**
     * @param array<string, mixed> $conditions
     * @param array<string, mixed> $payload
     */
    public function __construct(
        public int $id,
        public int $priority,
        public array $conditions,
        public array $payload,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(int $id, array $data): self
    {
        $conditions = $data['conditions'] ?? [];
        if (!is_array($conditions)) {
            $conditions = [];
        }

        $payload = $data['event'] ?? $data['payload'] ?? [];
        if (!is_array($payload)) {
            $payload = [];
        }

        return new self(
            $id,
            (int) ($data['priority'] ?? 0),
            $conditions,
            $payload,
        );
    }

    /**
     * @return array{priority: int, conditions: array<string, mixed>, payload: array<string, mixed>}
     */
    public function toStorageArray(): array
    {
        return [
            'priority' => $this->priority,
            'conditions' => $this->conditions,
            'payload' => $this->payload,
        ];
    }
}