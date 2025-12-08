<?php
namespace App\Exception;

use InvalidArgumentException;

class ValidationException extends InvalidArgumentException
{
    public function __construct(string $message, private readonly array $errors = [])
    {
        parent::__construct($message);
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}

