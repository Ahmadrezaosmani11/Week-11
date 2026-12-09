<?php
declare(strict_types=1);

namespace App\Models;

/** Base class: a Student "is a" Person, so inheritance is logical here. */
abstract class Person
{
    public function __construct(
        private string $name,
        private string $email
    ) {}

    public function getName(): string { return $this->name; }

    public function getEmail(): string { return $this->email; }

    abstract public function role(): string;
}
