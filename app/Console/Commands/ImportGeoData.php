<?php

namespace App\Console\Commands;

use App\Models\GeoDistrict;
use App\Models\GeoDivision;
use App\Models\GeoUpazila;
use App\Models\ImportBatch;
use App\Support\JobRunLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImportGeoData extends Command
{
    protected $signature = 'geo:import {file : Path to CSV file} {--type=geo_reference : Import batch type}';

    protected $description = 'Import Bangladesh geo hierarchy (division > district > upazila) from CSV';

    private const MAX_ERRORS = 50;

    public function handle(): int
    {
        $file = $this->argument('file');
        if (! is_file($file) || ! is_readable($file)) {
            $this->error("File not readable: {$file}");
            return self::FAILURE;
        }

        $batch = ImportBatch::create([
            'institution_id' => null,
            'user_id' => null,
            'type' => $this->option('type'),
            'file_path' => $file,
            'status' => 'processing',
        ]);

        $jobLog = JobRunLogger::begin('geo:import', payload: ['file' => $file]);

        try {
            $this->import($file, $batch);
            JobRunLogger::finish($jobLog);
        } catch (\Throwable $e) {
            JobRunLogger::finish($jobLog, false, Str::limit($e->getMessage(), 1000));
            $batch->update([
                'status' => 'failed',
                'completed_at' => now(),
                'errors' => [['row' => 0, 'error' => Str::limit($e->getMessage(), 500)]],
            ]);
            report($e);
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function import(string $file, ImportBatch $batch): void
    {
        $handle = fopen($file, 'r');
        $header = fgetcsv($handle);
        if ($header === false) {
            fclose($handle);
            throw new \RuntimeException('CSV file is empty.');
        }
        $cols = array_map(fn ($h) => strtolower(trim((string) $h)), $header);

        $need = ['division_en'];
        foreach ($need as $n) {
            if (! in_array($n, $cols, true)) {
                fclose($handle);
                throw new \RuntimeException("CSV missing required column: {$n}");
            }
        }

        $divisions = collect();
        $districts = collect();
        $errors = [];
        $processed = 0;
        $failed = 0;
        $rowNum = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $rowNum++;
            $data = [];
            foreach ($cols as $i => $col) {
                $data[$col] = isset($row[$i]) ? trim((string) $row[$i]) : '';
            }

            try {
                DB::transaction(function () use ($data, &$divisions, &$districts) {
                    $division = $this->upsertDivision($data, $divisions);
                    $district = null;
                    if (($data['district_en'] ?? '') !== '') {
                        $district = $this->upsertDistrict($division, $data, $districts);
                    }
                    if (($data['upazila_en'] ?? '') !== '') {
                        if (! $district) {
                            throw new \RuntimeException('upazila_en present but district_en is blank');
                        }
                        $this->upsertUpazila($district, $data);
                    }
                });
                $processed++;
            } catch (\Throwable $e) {
                $failed++;
                if (count($errors) < self::MAX_ERRORS) {
                    $errors[] = ['row' => $rowNum, 'error' => Str::limit($e->getMessage(), 300)];
                }
            }
        }
        fclose($handle);

        $batch->update([
            'status' => $failed === 0 ? 'completed' : ($processed > 0 ? 'completed' : 'failed'),
            'total_rows' => $rowNum - 1,
            'processed_rows' => $processed,
            'failed_rows' => $failed,
            'errors' => $errors ?: null,
            'completed_at' => now(),
        ]);

        $this->info("Import complete: {$processed} processed, {$failed} failed (batch {$batch->id}).");
    }

    private function upsertDivision(array $data, $cache): GeoDivision
    {
        $name = $data['division_en'] ?? '';
        if ($name === '') {
            throw new \RuntimeException('division_en is blank');
        }
        $key = Str::lower($name);
        if ($cache->has($key)) {
            return $cache->get($key);
        }
        $division = GeoDivision::firstOrCreate(
            ['name_en' => $name],
            [
                'code' => $data['division_code'] ?? Str::slug($name),
                'name_bn' => $data['division_bn'] ?? null,
            ]
        );
        if (($data['division_bn'] ?? '') !== '' && $division->name_bn !== $data['division_bn']) {
            $division->update(['name_bn' => $data['division_bn']]);
        }
        $cache->put($key, $division);
        return $division;
    }

    private function upsertDistrict(GeoDivision $division, array $data, $cache): GeoDistrict
    {
        $name = $data['district_en'] ?? '';
        $key = $division->id.'|'.Str::lower($name);
        if ($cache->has($key)) {
            return $cache->get($key);
        }
        $district = GeoDistrict::firstOrCreate(
            ['division_id' => $division->id, 'name_en' => $name],
            ['name_bn' => $data['district_bn'] ?? null]
        );
        if (($data['district_bn'] ?? '') !== '' && $district->name_bn !== $data['district_bn']) {
            $district->update(['name_bn' => $data['district_bn']]);
        }
        $cache->put($key, $district);
        return $district;
    }

    private function upsertUpazila(GeoDistrict $district, array $data): GeoUpazila
    {
        $name = $data['upazila_en'] ?? '';
        $upazila = GeoUpazila::firstOrCreate(
            ['district_id' => $district->id, 'name_en' => $name],
            ['name_bn' => $data['upazila_bn'] ?? null]
        );
        if (($data['upazila_bn'] ?? '') !== '' && $upazila->name_bn !== $data['upazila_bn']) {
            $upazila->update(['name_bn' => $data['upazila_bn']]);
        }
        return $upazila;
    }
}
