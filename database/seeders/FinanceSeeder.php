<?php

namespace Database\Seeders;

use App\Models\ChartOfAccount;
use App\Models\Institution;
use App\Models\PaymentGateway;
use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class FinanceSeeder extends Seeder
{
    public function run(): void
    {
        $methods = [
            ['cash', 'Cash', 'নগদ'],
            ['bank_transfer', 'Bank Transfer', 'ব্যাংক ট্রান্সফার'],
            ['cheque', 'Cheque', 'চেক'],
            ['bkash', 'bKash', 'বিকাশ'],
            ['nagad', 'Nagad', 'নগদ'],
            ['rocket', 'Rocket', 'রকেট'],
            ['card', 'Card', 'কার্ড'],
        ];

        foreach ($methods as [$key, $en, $bn]) {
            PaymentMethod::updateOrCreate(['key' => $key], [
                'name_en' => $en, 'name_bn' => $bn, 'is_active' => true,
            ]);
        }

        PaymentGateway::updateOrCreate(['key' => 'manual'], [
            'method_id' => PaymentMethod::where('key', 'cash')->value('id'),
            'is_active' => true,
        ]);

        // Minimal chart of accounts per institution (postable leaves only;
        // headers can be added later via the accounts UI).
        $coa = [
            ['1000', 'Cash in Hand', 'নগদ'],
            ['1100', 'Bank Accounts', 'ব্যাংক হিসাব'],
            ['1200', 'Accounts Receivable', 'পাওনা হিসাব'],
            ['2000', 'Accounts Payable', 'প্রদেয় হিসাব'],
            ['2100', 'Accrued Expenses', 'উন্নত ব্যয়'],
            ['2200', 'Student Fee Advances', 'শিক্ষার্থী অগ্রিম ফি'],
            ['3000', 'Retained Earnings', 'অগ্রসর আয়'],
            ['3100', 'Owner Equity', 'মালিকানা ইক্যুইটি'],
            ['4000', 'Tuition & Fee Income', 'টিউশন ও ফি আয়'],
            ['4100', 'Other Income', 'অন্যান্য আয়'],
            ['5000', 'Salaries & Wages', 'বেতন ও মজুরি'],
            ['5100', 'Administrative Expenses', 'প্রশাসনিক ব্যয়'],
            ['5200', 'Utilities & Operations', 'ইউটিলিটি ও অপারেশন'],
        ];

        foreach (Institution::all() as $institution) {
            foreach ($coa as [$code, $en, $bn]) {
                ChartOfAccount::updateOrCreate(
                    ['institution_id' => $institution->id, 'code' => $code],
                    [
                        'name_en' => $en, 'name_bn' => $bn,
                        'type' => match (true) {
                            str_starts_with($code, '1') => 'asset',
                            str_starts_with($code, '2') => 'liability',
                            str_starts_with($code, '3') => 'equity',
                            str_starts_with($code, '4') => 'income',
                            default => 'expense',
                        },
                        'is_postable' => true, 'is_active' => true,
                    ]
                );
            }
        }
    }
}
