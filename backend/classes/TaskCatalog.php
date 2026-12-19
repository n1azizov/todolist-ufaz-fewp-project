<?php
declare(strict_types=1);

final class TaskCatalog
{
    /** @var Priority[] */ private array $priorities;
    /** @var Status[] */ private array $statuses;
    /** @var Category[] */ private array $categories;
    /** @var Color[] */ private array $colors;
    /** @var Tag[] */ private array $tags;

    public function __construct(array $priorities, array $statuses, array $categories, array $colors, array $tags)
    {
        $order = ['Very Low'=>0, 'Low'=>1, 'Medium'=>2, 'High'=>3, 'Critical'=>4];
        usort($priorities, static function (Priority $a, Priority $b) use ($order): int { return ($order[$a->getName()] ?? 99) <=> ($order[$b->getName()] ?? 99); });
        $this->priorities = $priorities; $this->statuses = $statuses; $this->categories = $categories; $this->colors = $colors; $this->tags = $tags;
    }

    public function getPriorities(): array { return $this->priorities; }
    public function getStatuses(): array { return $this->statuses; }
    public function getCategories(): array { return $this->categories; }
    public function getColors(): array { return $this->colors; }
    public function getTags(): array { return $this->tags; }
    public function hasPriority(int $id): bool { return $this->contains($this->priorities, $id); }
    public function hasStatus(int $id): bool { return $this->contains($this->statuses, $id); }
    public function hasCategory(int $id): bool { return $this->contains($this->categories, $id); }
    public function hasColor(int $id): bool { return $this->contains($this->colors, $id); }
    public function hasTag(int $id): bool { return $this->contains($this->tags, $id); }
    public function idForStatusName(string $name): ?int { foreach ($this->statuses as $row) if (strcasecmp($row->getName(), $name) === 0) return $row->getId(); return null; }
    private function contains(array $options, int $id): bool { foreach ($options as $option) if ($option->getId() === $id) return true; return false; }
}
