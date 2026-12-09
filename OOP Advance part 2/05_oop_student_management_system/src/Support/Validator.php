<?php
declare(strict_types=1);

namespace App\Support;

/** Input validation helper. Every method returns a list of error messages (empty list = valid). */
class Validator
{
    public const DEPARTMENTS = ['Computer Science', 'Software Engineering', 'Information Systems', 'Networks'];

    /** @param array{id:string,name:string,email:string,department:string} $row */
    public function validateStudent(array $row): array
    {
        $errors = [];
        if (!preg_match('/^\d{4,8}$/', $row['id'])) { $errors[] = 'ID must contain 4 to 8 digits'; }
        if (mb_strlen($row['name']) < 3 || mb_strlen($row['name']) > 60) { $errors[] = 'name must contain 3 to 60 characters'; }
        if (!filter_var($row['email'], FILTER_VALIDATE_EMAIL)) { $errors[] = 'email is not valid'; }
        if (!in_array($row['department'], self::DEPARTMENTS, true)) { $errors[] = 'choose a department'; }
        return $errors;
    }

    /** @param array{code:string,title:string,credits:string} $row */
    public function validateCourse(array $row): array
    {
        $errors = [];
        if (!preg_match('/^[A-Za-z]{2,4}-?\d{2,4}$/', $row['code'])) { $errors[] = 'code must look like CS-524'; }
        if (mb_strlen($row['title']) < 3 || mb_strlen($row['title']) > 80) { $errors[] = 'title must contain 3 to 80 characters'; }
        if (filter_var($row['credits'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 6]]) === false) {
            $errors[] = 'credits must be 1 to 6';
        }
        return $errors;
    }

    /** True when every value of the row is empty (row left blank on purpose). */
    public function isBlank(array $row): bool
    {
        foreach ($row as $value) {
            if ($value !== '') { return false; }
        }
        return true;
    }
}
