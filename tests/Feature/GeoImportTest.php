<?php

namespace Tests\Feature;

use App\Models\GeoDistrict;
use App\Models\GeoDivision;
use App\Models\GeoUpazila;
use App\Models\ImportBatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class GeoImportTest extends TestCase
{
    use RefreshDatabase;

    private function csvFile(array $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'geo').'.csv';
        $fh = fopen($path, 'w');
        fputcsv($fh, ['division_en', 'division_bn', 'district_en', 'upazila_en']);
        foreach ($rows as $r) {
            fputcsv($fh, $r);
        }
        fclose($fh);
        return $path;
    }

    public function test_import_creates_geo_hierarchy_and_batch(): void
    {
        $file = $this->csvFile([
            ['Dhaka', 'ঢাকা', 'Dhaka', 'Dhamrai'],
            ['Dhaka', 'ঢাকা', 'Dhaka', 'Savar'],
            ['Dhaka', 'ঢাকা', 'Gazipur', 'Gazipur Sadar'],
            ['Chattogram', 'চট্টগ্রাম', 'Chattogram', 'Patiya'],
        ]);

        $this->assertSame(0, Artisan::call('geo:import', ['file' => $file]));

        $this->assertSame(2, GeoDivision::count());
        $this->assertSame(3, GeoDistrict::count());
        $this->assertSame(4, GeoUpazila::count());
        $this->assertSame('ঢাকা', GeoDivision::where('name_en', 'Dhaka')->sole()->name_bn);

        $dhaka = GeoDivision::where('name_en', 'Dhaka')->sole();
        $this->assertSame($dhaka->id, GeoDistrict::where('name_en', 'Dhaka')->sole()->division_id);
        $this->assertSame('Savar', GeoUpazila::where('name_en', 'Savar')->sole()->name_en);

        $batch = ImportBatch::sole();
        $this->assertSame('geo_reference', $batch->type);
        $this->assertSame('completed', $batch->status);
        $this->assertSame(4, $batch->total_rows);
        $this->assertSame(4, $batch->processed_rows);
        $this->assertSame(0, $batch->failed_rows);
        $this->assertNull($batch->institution_id);
        unlink($file);
    }

    public function test_import_is_idempotent_and_counts_failures(): void
    {
        $rows = [
            ['Dhaka', '', 'Dhaka', 'Dhamrai'],
            ['', '', '', ''], // blank division -> failed
            ['Dhaka', '', 'Dhaka', 'Dhamrai'], // duplicate -> still processed (upsert)
            ['Dhaka', '', '', 'Narayanganj'], // upazila without district -> failed
        ];
        $file = $this->csvFile($rows);

        $this->assertSame(0, Artisan::call('geo:import', ['file' => $file]));

        $this->assertSame(1, GeoDivision::count());
        $this->assertSame(1, GeoUpazila::count());

        $batch = ImportBatch::sole();
        $this->assertSame(4, $batch->total_rows);
        $this->assertSame(2, $batch->processed_rows);
        $this->assertSame(2, $batch->failed_rows);
        $this->assertCount(2, $batch->errors);
        unlink($file);
    }

    public function test_import_missing_required_column_fails_batch(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'geo').'.csv';
        $fh = fopen($path, 'w');
        fputcsv($fh, ['foo', 'bar']);
        fputcsv($fh, ['x', 'y']);
        fclose($fh);

        $this->assertSame(1, Artisan::call('geo:import', ['file' => $path]));

        $batch = ImportBatch::sole();
        $this->assertSame('failed', $batch->status);
        unlink($path);
    }
}
