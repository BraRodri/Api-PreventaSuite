<?php

namespace App\Http\Controllers\Concerns;

trait ApiResponder
{
    protected function success(string $message = 'SUCCESS', array $data = [], int $status = 200)
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'errors'  => null,
            'data'    => $data,
        ], $status);
    }

    protected function fail(string $message, array $errors = [], int $status = 400)
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors'  => $errors ?: null,
            'data'    => null,
        ], $status);
    }
}
