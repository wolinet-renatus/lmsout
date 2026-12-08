<?php

namespace Tests\Unit;

use App\Models\Invoice;
use Illuminate\Support\Facades\Route;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

/**
 * Unit tests verifying retired GePG/Control Number removal and Blade route integrity.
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
}
