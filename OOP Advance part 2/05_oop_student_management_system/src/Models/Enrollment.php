<?php
declare(strict_types=1);

namespace App\Models;

use App\Contracts\Printable;

/** Connects one Student with one Course. */
class Enrollment implements Printable
{
    public function __construct(
        private Student $student,
        private Course $course
    ) {}

    public function getStudent(): Student { return $this->student; }

    public function getCourse(): Course { return $this->course; }

    public function render(): string
    {
        return sprintf(
            '<tr><td>%s</td><td>%s – %s</td><td>%d</td></tr>',
            htmlspecialchars($this->student->getName(), ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($this->course->getCode(), ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($this->course->getTitle(), ENT_QUOTES, 'UTF-8'),
            $this->course->getCredits()
        );
    }
}
