<?php

namespace App\Data;

use App\Enums\ActorType;

final readonly class HistoryActor
{
    public function __construct(
        public ActorType $type,
        public ?int $id = null,
    ) {}

    public static function guest(): self
    {
        return new self(ActorType::Guest);
    }

    public static function staff(int $userId): self
    {
        return new self(ActorType::Staff, $userId);
    }

    public static function system(): self
    {
        return new self(ActorType::System);
    }
}
