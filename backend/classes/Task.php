<?php
declare(strict_types=1);

final class Task
{
    private ?int $id;
    private string $title;
    private string $description;
    private string $dueDate;
    private string $createdAt;
    private int $priorityId;
    private int $statusId;
    private int $categoryId;
    private ?int $colorId;
    private ?string $newColorHex;
    private ?string $newColorName;
    /** @var Subtask[] */ private array $subtasks;
    /** @var TaskTag[] */ private array $tags;

    /** @param Subtask[] $subtasks @param TaskTag[] $tags */
    public function __construct(string $title, string $description, string $dueDate, string $createdAt, int $priorityId, int $statusId, int $categoryId, ?int $colorId, array $subtasks = [], array $tags = [], ?int $id = null, ?string $newColorHex = null, ?string $newColorName = null)
    {
        $this->id = $id;
        $this->title = $title;
        $this->description = $description;
        $this->dueDate = $dueDate;
        $this->createdAt = $createdAt;
        $this->priorityId = $priorityId;
        $this->statusId = $statusId;
        $this->categoryId = $categoryId;
        $this->colorId = $colorId;
        $this->newColorHex = $newColorHex;
        $this->newColorName = $newColorName;
        $this->subtasks = $subtasks;
        $this->tags = $tags;
    }

    public function getId(): ?int { return $this->id; }
    public function getTitle(): string { return $this->title; }
    public function getDescription(): string { return $this->description; }
    public function getDueDate(): string { return $this->dueDate; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getPriorityId(): int { return $this->priorityId; }
    public function getStatusId(): int { return $this->statusId; }
    public function getCategoryId(): int { return $this->categoryId; }
    public function getColorId(): ?int { return $this->colorId; }
    public function getNewColorHex(): ?string { return $this->newColorHex; }
    public function getNewColorName(): ?string { return $this->newColorName; }
    /** @return Subtask[] */ public function getSubtasks(): array { return $this->subtasks; }
    /** @return TaskTag[] */ public function getTags(): array { return $this->tags; }
    public function assignId(int $id): void { if ($this->id !== null) throw new LogicException('Task ID is already set.'); $this->id = $id; }
}
