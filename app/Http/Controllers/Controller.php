<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

abstract class Controller
{
    protected function recordActivity(Request $request, string $action, string $module, string $description): void
    {
        ActivityLog::query()->create([
            'user_id' => $request->user()?->getAuthIdentifier(),
            'action' => $action,
            'module' => $module,
            'description' => $description,
            'ip_address' => $request->ip(),
        ]);
    }
}
