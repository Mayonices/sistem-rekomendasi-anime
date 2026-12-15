<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

/** Endpoint hanya dalam route grup auth + EnsureAdmin. */
final class ResearchEvaluationController extends Controller
{
    public function index(): Response
    {
        $file = storage_path('app/research/v8c/latest.json');
        $report = null;
        if (is_file($file) && is_readable($file)) {
            $data = json_decode((string) file_get_contents($file), true);
            if (is_array($data) && isset($data['method_metrics'], $data['summary'], $data['protocol'])) {
                // v8C report is aggregate-only. Do not return private train/test files.
                $report = $data;
            }
        }
        return Inertia::render('admin/research', ['report' => $report]);
    }
}
