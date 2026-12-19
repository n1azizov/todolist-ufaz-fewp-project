<?php
declare(strict_types=1);

final class Subtask
{
    private ?int $id;
    private string $title;
    private bool $done;

    public function __construct(string $title, bool $done = false, ?int $id = null)
    {
        $this->title = $title;
        $this->done = $done;
        $this->id = $id;
    }

    public function getId(): ?int { return $this->id; }
    public function getTitle(): string { return $this->title; }
    public function isDone(): bool { return $this->done; }
}
