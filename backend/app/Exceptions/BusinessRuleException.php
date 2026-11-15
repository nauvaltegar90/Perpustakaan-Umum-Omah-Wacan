<?php

namespace App\Exceptions;

use Exception;

/** Dilempar Service saat aturan bisnis dilanggar (Modul Lampiran B.4). */
class BusinessRuleException extends Exception
{
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $status = 422,
        public readonly array $extra = [],
    ) {
        parent::__construct($message);
    }

    public function render()
    {
        // $extra digabung di level atas, misalnya "similar" untuk SIMILAR_BOOK.
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode,
        ] + $this->extra, $this->status);
    }
}
