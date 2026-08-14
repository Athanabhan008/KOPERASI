<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Kembalikan JSON untuk request AJAX (fetch), atau redirect biasa untuk fallback non-JS.
     */
    protected function ajaxSuccess(Request $request, string $message, array $extra = [], $fallbackRedirect = null)
    {
        if ($request->expectsJson()) {
            return response()->json(array_merge(['success' => true, 'message' => $message], $extra));
        }

        return ($fallbackRedirect ?: back())->with('success', $message);
    }

    /**
     * Kembalikan JSON error untuk request AJAX, atau redirect back dengan error untuk fallback non-JS.
     */
    protected function ajaxError(Request $request, string $message, int $status = 422)
    {
        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => $message], $status);
        }

        return back()->withErrors(['error' => $message]);
    }
}
