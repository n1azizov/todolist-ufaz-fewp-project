<?php
declare(strict_types=1);

final class TaskService
{
    private TaskValidator $validator;
    private TaskRepository $repository;
    public function __construct(TaskValidator $validator, TaskRepository $repository) { $this->validator=$validator; $this->repository=$repository; }

    public function validate(array $input): array { return $this->validator->validate($input); }
    public function create(array $input): Task { $task=$this->build($input); $this->repository->insert($task); return $task; }
    public function update(Task $existing, array $input): Task
    {
        $candidate=$this->build($input, $existing->getCreatedAt(), $existing->getId());
        $doneByTitle=[];
        foreach ($existing->getSubtasks() as $subtask) $doneByTitle[$subtask->getTitle()][]=$subtask->isDone();
        $subtasks=[];
        foreach ($candidate->getSubtasks() as $subtask) {
            $done = !empty($doneByTitle[$subtask->getTitle()]) ? (bool)array_shift($doneByTitle[$subtask->getTitle()]) : false;
            $subtasks[]=new Subtask($subtask->getTitle(), $done);
        }
        $task=new Task($candidate->getTitle(),$candidate->getDescription(),$candidate->getDueDate(),$candidate->getCreatedAt(),$candidate->getPriorityId(),$candidate->getStatusId(),$candidate->getCategoryId(),$candidate->getColorId(),$subtasks,$candidate->getTags(),$candidate->getId(),$candidate->getNewColorHex(),$candidate->getNewColorName());
        $this->repository->update($task);
        return $task;
    }

    private function build(array $input, ?string $createdAt = null, ?int $id = null): Task
    {
        $errors=$this->validator->validate($input);
        if ($errors !== []) throw new InvalidArgumentException('Task values are invalid.');
        $subtasks=[];
        foreach (preg_split('/\R/u', (string)($input['subtasks'] ?? '')) ?: [] as $line) { $line=trim($line); if ($line !== '') $subtasks[]=new Subtask($line); }
        $tagIds=[];
        foreach ($input['tag_ids'] ?? [] as $tag) { $tagId=(int)$tag; $tagIds[$tagId]=new TaskTag($tagId); }
        foreach ($input['new_tags'] ?? [] as $tag) { $tag=trim((string)$tag); if ($tag !== '') $tagIds['new:' . strtolower($tag)]=TaskTag::named($tag); }
        $color=trim((string)($input['color_id'] ?? ''));
        $newColor=trim((string)($input['new_color_hex'] ?? ''));
        $newColorName=trim((string)($input['new_color_name'] ?? ''));
        $dueDate = DateTimeImmutable::createFromFormat('!d/m/Y', trim((string)$input['due_date']));
        if ($dueDate === false) throw new InvalidArgumentException('Choose a real due date.');
        return new Task(trim((string)$input['title']), trim((string)($input['description'] ?? '')), $dueDate->format('Y-m-d'), $createdAt ?? date('Y-m-d'), (int)$input['priority_id'], (int)$input['status_id'], (int)$input['category_id'], $color === '' || $color === 'custom' ? null : (int)$color, $subtasks, array_values($tagIds), $id, $newColor === '' ? null : strtoupper($newColor), $newColorName === '' ? null : $newColorName);
    }
}
