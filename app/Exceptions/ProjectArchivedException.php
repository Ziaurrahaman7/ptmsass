<?php

namespace App\Exceptions;

use Illuminate\Http\Request;
use RuntimeException;

/**
 * Thrown when something tries to change the contents of an archived project.
 * Archived projects are read-only until they are unarchived.
 */
class ProjectArchivedException extends RuntimeException
{
    public function __construct(string $message = 'This project is archived. Unarchive it to make changes.')
    {
        parent::__construct($message);
    }

    public function render(Request $request)
    {
        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => $this->getMessage()], 423);
        }

        return back()->with('error', $this->getMessage());
    }
}
