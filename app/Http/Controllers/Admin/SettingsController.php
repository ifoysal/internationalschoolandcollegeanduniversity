<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GradingScale;
use App\Models\Institution;
use App\Models\InstitutionSetting;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Tab → field specs. Each field:
     *  name   – request key / institution_settings key (or Institution column)
     *  label  – lang key under portal.settings.*
     *  type   – text|email|url|number|textarea|toggle|select|grading_scale
     *  store  – 'model' writes the institutions table, otherwise institution_settings
     *  rules  – optional validation override
     *  options– static [value => label] for select
     */
    private function tabSpecs(): array
    {
        return [
            'general' => [
                'label' => 'portal.settings.tabs.general',
                'fields' => [
                    ['name' => 'name_en', 'label' => 'portal.settings.f_name_en', 'type' => 'text', 'store' => 'model', 'rules' => ['nullable', 'string', 'max:255']],
                    ['name' => 'name_bn', 'label' => 'portal.settings.f_name_bn', 'type' => 'text', 'store' => 'model', 'rules' => ['nullable', 'string', 'max:255']],
                    ['name' => 'eiin', 'label' => 'portal.settings.f_eiin', 'type' => 'text', 'store' => 'model', 'rules' => ['nullable', 'string', 'max:50']],
                    ['name' => 'registration_no', 'label' => 'portal.settings.f_registration_no', 'type' => 'text', 'store' => 'model', 'rules' => ['nullable', 'string', 'max:100']],
                    ['name' => 'contact_phone', 'label' => 'portal.settings.f_contact_phone', 'type' => 'text'],
                    ['name' => 'contact_email', 'label' => 'portal.settings.f_contact_email', 'type' => 'email'],
                    ['name' => 'contact_address', 'label' => 'portal.settings.f_contact_address', 'type' => 'textarea'],
                    ['name' => 'contact_website', 'label' => 'portal.settings.f_contact_website', 'type' => 'url'],
                ],
            ],
            'academic' => [
                'label' => 'portal.settings.tabs.academic',
                'fields' => [
                    ['name' => 'academic_attendance_min_percent', 'label' => 'portal.settings.f_attendance_min_percent', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0', 'max:100']],
                    ['name' => 'academic_default_grading_scale_id', 'label' => 'portal.settings.f_default_grading_scale', 'type' => 'grading_scale'],
                    ['name' => 'academic_auto_promote', 'label' => 'portal.settings.f_auto_promote', 'type' => 'toggle'],
                    ['name' => 'academic_result_publish_notify', 'label' => 'portal.settings.f_result_publish_notify', 'type' => 'toggle'],
                ],
            ],
            'finance' => [
                'label' => 'portal.settings.tabs.finance',
                'fields' => [
                    ['name' => 'finance_late_fee_percent', 'label' => 'portal.settings.f_late_fee_percent', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0', 'max:100']],
                    ['name' => 'finance_invoice_due_days', 'label' => 'portal.settings.f_invoice_due_days', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0', 'max:365']],
                    ['name' => 'finance_receipt_prefix', 'label' => 'portal.settings.f_receipt_prefix', 'type' => 'text'],
                    ['name' => 'finance_expense_approval_threshold', 'label' => 'portal.settings.f_expense_approval_threshold', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0']],
                    ['name' => 'finance_allow_partial_payment', 'label' => 'portal.settings.f_allow_partial_payment', 'type' => 'toggle'],
                ],
            ],
            'attendance' => [
                'label' => 'portal.settings.tabs.attendance',
                'fields' => [
                    ['name' => 'attendance_late_after_minutes', 'label' => 'portal.settings.f_late_after_minutes', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0', 'max:1440']],
                    ['name' => 'attendance_half_day_after_minutes', 'label' => 'portal.settings.f_half_day_after_minutes', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0', 'max:1440']],
                    ['name' => 'attendance_correction_window_days', 'label' => 'portal.settings.f_correction_window_days', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0', 'max:365']],
                    ['name' => 'attendance_auto_mark_absent', 'label' => 'portal.settings.f_auto_mark_absent', 'type' => 'toggle'],
                ],
            ],
            'notifications' => [
                'label' => 'portal.settings.tabs.notifications',
                'fields' => [
                    ['name' => 'notifications_in_app_enabled', 'label' => 'portal.settings.f_in_app_enabled', 'type' => 'toggle'],
                    ['name' => 'notifications_email_enabled', 'label' => 'portal.settings.f_email_enabled', 'type' => 'toggle'],
                    ['name' => 'notifications_sms_enabled', 'label' => 'portal.settings.f_sms_enabled', 'type' => 'toggle'],
                    ['name' => 'notifications_digest', 'label' => 'portal.settings.f_digest', 'type' => 'select', 'options' => [
                        'immediate' => 'portal.settings.opt_immediate',
                        'daily' => 'portal.settings.opt_daily',
                        'weekly' => 'portal.settings.opt_weekly',
                    ]],
                ],
            ],
            'security' => [
                'label' => 'portal.settings.tabs.security',
                'fields' => [
                    ['name' => 'security_session_timeout_minutes', 'label' => 'portal.settings.f_session_timeout', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:5', 'max:10080']],
                    ['name' => 'security_password_min_length', 'label' => 'portal.settings.f_password_min_length', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:6', 'max:64']],
                    ['name' => 'security_login_max_attempts', 'label' => 'portal.settings.f_login_max_attempts', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:1', 'max:20']],
                    ['name' => 'security_require_strong_password', 'label' => 'portal.settings.f_require_strong_password', 'type' => 'toggle'],
                ],
            ],
        ];
    }

    private function defaultRules(string $type): array
    {
        return match ($type) {
            'email' => ['nullable', 'email', 'max:255'],
            'url' => ['nullable', 'url', 'max:255'],
            'number' => ['nullable', 'integer', 'min:0'],
            'textarea' => ['nullable', 'string', 'max:2000'],
            'toggle' => ['nullable', 'boolean'],
            'select' => ['nullable', 'string', 'max:50'],
            'grading_scale' => ['nullable', Rule::exists('grading_scales', 'id')],
            default => ['nullable', 'string', 'max:255'],
        };
    }

    private function rulesFor(string $tab): array
    {
        $rules = [];
        foreach ($this->tabSpecs()[$tab]['fields'] as $field) {
            $rules[$field['name']] = $field['rules'] ?? $this->defaultRules($field['type']);
        }

        return $rules;
    }

    private function institution(Request $request): Institution
    {
        $institution = $request->user()->institution;
        abort_if($institution === null, 403);

        return $institution;
    }

    private function settingsMap(Institution $institution): array
    {
        return InstitutionSetting::where('institution_id', $institution->id)
            ->pluck('value', 'key')
            ->all();
    }

    public function index(Request $request): View
    {
        $institution = $this->institution($request);
        $settings = $this->settingsMap($institution);
        $specs = $this->tabSpecs();
        $tab = array_key_exists($request->query('tab'), $specs) ? $request->query('tab') : 'general';

        $gradingScales = GradingScale::orderBy('name')->get(['id', 'name']);

        $fields = [];
        foreach ($specs[$tab]['fields'] as $field) {
            $field['value'] = ($field['store'] ?? 'setting') === 'model'
                ? $institution->{$field['name']}
                : ($settings[$field['name']] ?? '');

            if ($field['type'] === 'grading_scale') {
                $field['options'] = $gradingScales->mapWithKeys(fn ($s) => [$s->id => $s->name])->all();
            } elseif (isset($field['options'])) {
                $field['options'] = collect($field['options'])
                    ->mapWithKeys(fn ($label, $value) => [$value => __($label)])->all();
            }

            $fields[] = $field;
        }

        return view('admin.settings.index', [
            'institution' => $institution,
            'tab' => $tab,
            'tabs' => collect($specs)->map(fn ($s) => __($s['label']))->all(),
            'fields' => $fields,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $institution = $this->institution($request);
        $specs = $this->tabSpecs();
        $tab = $request->input('tab');
        abort_unless(array_key_exists($tab, $specs), 422);

        $validated = $request->validate($this->rulesFor($tab));

        $old = [];
        $new = [];
        $modelData = [];

        foreach ($specs[$tab]['fields'] as $field) {
            $name = $field['name'];
            $isModel = ($field['store'] ?? 'setting') === 'model';

            if ($field['type'] === 'toggle') {
                $value = $request->boolean($name) ? '1' : '0';
            } else {
                $value = $validated[$name] ?? null;
            }

            if ($isModel) {
                $modelData[$name] = $value;
                $old[$name] = $institution->{$name};
                $new[$name] = $value;
                continue;
            }

            $existing = InstitutionSetting::where('institution_id', $institution->id)
                ->where('key', $name)->first();
            $old[$name] = $existing?->value;
            $new[$name] = $value === null ? null : (string) $value;

            InstitutionSetting::updateOrCreate(
                ['institution_id' => $institution->id, 'key' => $name],
                ['value' => $new[$name]],
            );
        }

        if ($modelData !== []) {
            $institution->update($modelData);
        }

        Audit::record('settings.update', $institution, $old, $new);

        return redirect()->route('admin.settings.index', ['tab' => $tab])
            ->with('status', __('portal.settings.saved'));
    }
}
