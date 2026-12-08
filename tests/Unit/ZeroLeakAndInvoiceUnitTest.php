<?php

namespace Tests\Unit;

use App\Models\Invoice;
use Illuminate\Support\Facades\Route;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

/**
 * Unit tests verifying retired GePG removal, route handlers, controller views, and Blade assets.
 *
 * @author Renatus Bernardo
 */
class ZeroLeakAndInvoiceUnitTest extends TestCase
{
    public function test_invoice_model_excludes_gepg_control_number_fields(): void
    {
        $invoice = new Invoice();
        $fillable = $invoice->getFillable();

        $this->assertNotContains('control_number', $fillable);
        $this->assertNotContains('control_number_generated_at', $fillable);
        $this->assertContains('invoice_number', $fillable);
    }

    public function test_all_blade_named_routes_resolve_and_no_retired_routes_exist(): void
    {
        $registered = collect(Route::getRoutes())
            ->map(fn ($r) => $r->getName())
            ->filter()
            ->flip()
            ->all();

        $this->assertArrayNotHasKey('instructor.register', $registered);
        $this->assertArrayNotHasKey('admin.campus.invoices.control-number', $registered);
        $this->assertArrayNotHasKey('student.campus.invoices.control-number', $registered);

        $missing = [];
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views')));
        foreach ($it as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            $content = file_get_contents($file->getPathname());
            if (preg_match_all("/route\(\s*['\"]([a-zA-Z0-9._-]+)['\"]/", $content, $matches)) {
                foreach ($matches[1] as $name) {
                    if (! isset($registered[$name])) {
                        $missing[$name][] = str_replace(base_path() . '/', '', $file->getPathname());
                    }
                }
            }
        }

        $this->assertEmpty($missing, 'Missing route references in Blade views: ' . json_encode($missing));
    }

    public function test_all_registered_route_controller_methods_exist(): void
    {
        $broken = [];
        foreach (Route::getRoutes() as $route) {
            $action = $route->getActionName();
            if ($action === 'Closure' || ! str_contains($action, '@')) {
                continue;
            }
            [$class, $method] = explode('@', $action, 2);
            if (! class_exists($class) || ! method_exists($class, $method)) {
                $broken[] = $route->uri() . ' -> ' . $action;
            }
        }

        $this->assertEmpty($broken, 'Missing controller methods for routes: ' . implode(', ', $broken));
    }

    public function test_all_controller_view_targets_and_blade_assets_exist(): void
    {
        $missingViews = [];
        $appIt = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path('Http/Controllers')));
        foreach ($appIt as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }
            $content = file_get_contents($file->getPathname());
            if (preg_match_all("/\bview\(\s*['\"]([a-zA-Z0-9._-]+)['\"]/", $content, $matches)) {
                foreach ($matches[1] as $viewName) {
                    if (! view()->exists($viewName)) {
                        $missingViews[] = str_replace(base_path() . '/', '', $file->getPathname()) . ' -> ' . $viewName;
                    }
                }
            }
        }
        $this->assertEmpty($missingViews, 'Missing Blade views referenced in controllers: ' . implode(', ', $missingViews));

        $missingAssets = [];
        $viewIt = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views')));
        foreach ($viewIt as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            $content = file_get_contents($file->getPathname());
            if (preg_match_all("/asset\(\s*['\"](assets\/[a-zA-Z0-9._\/-]+)['\"]\s*\)/", $content, $matches)) {
                foreach ($matches[1] as $assetPath) {
                    if (! file_exists(public_path($assetPath))) {
                        $missingAssets[] = str_replace(base_path() . '/', '', $file->getPathname()) . ' -> ' . $assetPath;
                    }
                }
            }
        }
        $this->assertEmpty($missingAssets, 'Missing static assets referenced in Blade views: ' . implode(', ', $missingAssets));
    }
}
