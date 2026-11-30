<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Double-entry journal posting. Posted entries are immutable (BR-03);
 * corrections happen via reversal entries.
 */
class JournalService
{
    /**
     * Post a balanced journal entry.
     *
     * @param  array<int, array{account_id:string, debit_poisha?:int, credit_poisha?:int, campus_id?:?string, memo?:?string}>  $lines
     */
    public function post(array $lines, array $meta = []): JournalEntry
    {
        $debit = array_sum(array_map(fn ($l) => (int) ($l['debit_poisha'] ?? 0), $lines));
        $credit = array_sum(array_map(fn ($l) => (int) ($l['credit_poisha'] ?? 0), $lines));

        if ($debit <= 0 || $debit !== $credit) {
            throw ValidationException::withMessages([
                'journal' => "Journal is not balanced: debit {$debit} != credit {$credit} poisha.",
            ]);
        }

        foreach ($lines as $line) {
            $d = (int) ($line['debit_poisha'] ?? 0);
            $c = (int) ($line['credit_poisha'] ?? 0);
            if (($d > 0) === ($c > 0)) {
                throw ValidationException::withMessages([
                    'journal' => 'Each journal line must have exactly one non-zero side.',
                ]);
            }
        }

        return DB::transaction(function () use ($lines, $meta, $debit, $credit) {
            $entry = JournalEntry::create([
                'institution_id' => $meta['institution_id'],
                'entry_no' => $meta['entry_no'] ?? $this->nextEntryNo($meta['institution_id']),
                'financial_year_id' => $meta['financial_year_id'] ?? null,
                'posted_on' => $meta['posted_on'] ?? now()->toDateString(),
                'source_type' => $meta['source_type'] ?? null,
                'source_id' => $meta['source_id'] ?? null,
                'memo' => $meta['memo'] ?? null,
                'status' => 'posted',
                'total_debit_poisha' => $debit,
                'total_credit_poisha' => $credit,
                'posted_by' => $meta['posted_by'] ?? auth()->id(),
                'posted_at' => now(),
            ]);

            foreach ($lines as $line) {
                JournalLine::create([
                    'entry_id' => $entry->id,
                    'account_id' => $line['account_id'],
                    'campus_id' => $line['campus_id'] ?? null,
                    'debit_poisha' => (int) ($line['debit_poisha'] ?? 0),
                    'credit_poisha' => (int) ($line['credit_poisha'] ?? 0),
                    'memo' => $line['memo'] ?? null,
                ]);
            }

            return $entry;
        });
    }

    public function accountByCode(string $institutionId, string $code): ChartOfAccount
    {
        return ChartOfAccount::where('institution_id', $institutionId)
            ->where('code', $code)->where('is_postable', true)->where('is_active', true)
            ->firstOrFail();
    }

    private function nextEntryNo(string $institutionId): string
    {
        $prefix = 'JE-'.now()->format('Ym').'-';
        $last = JournalEntry::where('institution_id', $institutionId)
            ->where('entry_no', 'like', $prefix.'%')->orderByDesc('entry_no')->lockForUpdate()->value('entry_no');
        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
