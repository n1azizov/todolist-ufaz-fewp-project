<?php
declare(strict_types=1);

final class TaskTag
{
    private ?int $tagId;
    private ?string $newName = null;
    public function __construct(int $tagId) { $this->tagId = $tagId; }
    public static function named(string $name): self { $tag = new self(0); $tag->tagId = null; $tag->newName = $name; return $tag; }
    public function getTagId(): ?int { return $this->tagId; }
    public function getNewName(): ?string { return $this->newName; }
}
