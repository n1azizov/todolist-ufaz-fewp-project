<?php
declare(strict_types=1);

abstract class LookupOption
{
    private int $id;
    private string $name;

    public function __construct(int $id, string $name)
    {
        $this->id = $id;
        $this->name = $name;
    }

    public function getId(): int { return $this->id; }
    public function getName(): string { return $this->name; }
}

final class Priority extends LookupOption {}
final class Status extends LookupOption {}
final class Category extends LookupOption {}
final class Tag extends LookupOption {}
final class Color extends LookupOption
{
    private string $hex;
    public function __construct(int $id, string $name, string $hex) { parent::__construct($id, $name); $this->hex = $hex; }
    public function getHex(): string { return $this->hex; }
}
