<?php

declare(strict_types=1);

namespace App\Draft;

class Pick
{
    public function __construct(
        public readonly PlayerId $playerId,
        public readonly PickCategory $category,
        public readonly string $pickedOption,
    ) {
    }

    public static function fromJson(array $data): self
    {
        return new self(
            PlayerId::fromString($data['player']),
            PickCategory::from($data['category']),
            $data['value'],
        );
    }

    /**
     * Human-readable version of what was picked
     */
    public function description(): string
    {
        return match($this->category) {
            PickCategory::FACTION => $this->pickedOption,
            PickCategory::SLICE => 'Slice ' . ((int) $this->pickedOption + 1),
            PickCategory::POSITION => $this->pickedOption == '0'
                ? 'Speaker'
                : ordinal((int) $this->pickedOption + 1) . ' position',
        };
    }

    public function toArray(): array
    {
        return [
            'player' => $this->playerId->value,
            'category' => $this->category->value,
            'value' => $this->pickedOption,
        ];
    }
}