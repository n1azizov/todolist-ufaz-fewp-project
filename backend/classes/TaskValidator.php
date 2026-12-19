<?php
declare(strict_types=1);

final class TaskValidator
{
    private TaskCatalog $catalog;
    public function __construct(TaskCatalog $catalog) { $this->catalog = $catalog; }

    public function validate(array $input): array
    {
        $errors = [];
        $title = $this->string($input, 'title');
        if ($title === null || trim($title) === '') $errors['title'] = 'Enter a task title.';
        elseif (!$this->validUtf8($title) || $this->length(trim($title)) > 255) $errors['title'] = 'The title must be valid text up to 255 characters.';

        $description = $this->optionalString($input, 'description');
        if ($description === null || !$this->validUtf8($description)) $errors['description'] = 'Enter a valid description.';

        $due = $this->string($input, 'due_date');
        if ($due === null || !$this->validDate(trim($due))) $errors['due_date'] = 'Enter a real due date in dd/mm/yyyy format.';

        $this->lookup($input, 'priority_id', 'Choose a valid priority.', function (int $id): bool { return $this->catalog->hasPriority($id); }, $errors);
        $this->lookup($input, 'status_id', 'Choose a valid status.', function (int $id): bool { return $this->catalog->hasStatus($id); }, $errors);
        $this->lookup($input, 'category_id', 'Choose a valid category.', function (int $id): bool { return $this->catalog->hasCategory($id); }, $errors);

        $color = $this->optionalString($input, 'color_id');
        if ($color === null || ($color !== '' && $color !== 'custom' && (!$this->positiveId($color) || !$this->catalog->hasColor((int)$color)))) $errors['color_id'] = 'Choose a valid color or None.';
        $newColor = $this->optionalString($input, 'new_color_hex');
        $newColorName = $this->optionalString($input, 'new_color_name');
        if ($newColor === null || $newColorName === null || ($color === 'custom' && (!preg_match('/^#[0-9a-fA-F]{6}$/', $newColor) || trim($newColorName) === '' || !$this->validUtf8($newColorName) || $this->length(trim($newColorName)) > 25)) || ($color !== 'custom' && ($newColor !== '' || $newColorName !== ''))) $errors['new_color_hex'] = 'Choose a color and give it a name.';

        $tags = $input['tag_ids'] ?? [];
        if (!is_array($tags)) $errors['tag_ids'] = 'Select tags from the list.';
        else foreach ($tags as $tag) if ((!is_string($tag) && !is_int($tag)) || !$this->positiveId((string)$tag) || !$this->catalog->hasTag((int)$tag)) { $errors['tag_ids'] = 'One or more selected tags are invalid.'; break; }

        $newTags = $input['new_tags'] ?? [];
        if (!is_array($newTags) || count($newTags) > 10) $errors['new_tags'] = 'Add up to 10 new tags at a time.';
        else foreach ($newTags as $tag) {
            if (!is_string($tag) || !$this->validUtf8($tag) || ($tag !== '' && $this->length(trim($tag)) > 25)) { $errors['new_tags'] = 'Each new tag must be valid text up to 25 characters.'; break; }
        }

        $subtasks = $this->optionalString($input, 'subtasks');
        if ($subtasks === null || !$this->validUtf8($subtasks)) $errors['subtasks'] = 'Enter valid subtask text.';
        else foreach (preg_split('/\R/u', $subtasks) ?: [] as $line) if (trim($line) !== '' && $this->length(trim($line)) > 255) { $errors['subtasks'] = 'Each subtask must be 255 characters or fewer.'; break; }

        return $errors;
    }

    private function lookup(array $input, string $field, string $message, callable $allowed, array &$errors): void
    {
        $value = $this->string($input, $field);
        if ($value === null || !$this->positiveId($value) || !$allowed((int)$value)) $errors[$field] = $message;
    }
    private function string(array $input, string $key): ?string { return isset($input[$key]) && is_string($input[$key]) ? $input[$key] : null; }
    private function optionalString(array $input, string $key): ?string { if (!array_key_exists($key, $input)) return ''; return is_string($input[$key]) ? $input[$key] : null; }
    private function positiveId(string $value): bool { return ctype_digit($value) && (int)$value > 0; }
    private function validUtf8(string $value): bool { return preg_match('//u', $value) === 1; }
    private function length(string $value): int { preg_match_all('/./us', $value, $chars); return count($chars[0]); }
    private function validDate(string $value): bool
    {
        if (!preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $value, $m) || !checkdate((int)$m[2], (int)$m[1], (int)$m[3])) return false;
        $date = DateTimeImmutable::createFromFormat('!d/m/Y', $value);
        return $date !== false && $date->format('d/m/Y') === $value;
    }
}
