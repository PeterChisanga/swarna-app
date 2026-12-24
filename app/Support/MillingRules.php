<?php

namespace App\Support;

use App\Models\AssayElement;
use Illuminate\Validation\Rule;

/** Validation for the Milling forms (PRD section 6). Field names equal column names. */
class MillingRules
{
    // These upper limits only protect the column sizes until Production supplies plausible ranges (open item 4).
    private const MAX_4  = 999999;           // DECIMAL(10,4)
    private const MAX_12 = 99999999;         // DECIMAL(12,4)
    private const MAX_20 = 99999999999999;   // DECIMAL(20,6)

    /** Ball charge form: ball size in mm => form field. */
    public const BALL_FIELDS = ['40' => 'qty_40', '60' => 'qty_60', '80' => 'qty_80'];

    private static function stamp(): array
    {
        return [
            'reading_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'reading_time' => ['required', 'date_format:H:i'],
        ];
    }

    private static function mill(): array
    {
        return ['mill' => ['required', Rule::in(['BM1', 'BM2'])]];
    }

    private static function num(int $max, bool $required = false, array $extra = []): array
    {
        return array_merge([$required ? 'required' : 'nullable'], $extra, ['numeric', 'min:0', 'max:' . $max]);
    }

    /** Active stream in the Milling section, stored as text like Crushing's moisture stream. */
    private static function millingStream(): array
    {
        return ['stream_name' => [
            'required', 'string', 'max:100',
            Rule::exists('streams', 'stream_name')
                ->where('is_active', true)
                ->where(fn ($q) => $q->whereIn('section_id', function ($s) {
                    $s->select('section_id')->from('sections')->where('section_name', 'Milling');
                })),
        ]];
    }

    /** At least one of $fields must be filled in. */
    private static function atLeastOne(array $fields, int $max): array
    {
        $rules = [];

        foreach ($fields as $field) {
            $rules[$field] = self::num($max, false, ['required_without_all:' . implode(',', array_diff($fields, [$field]))]);
        }

        return $rules;
    }

    public static function density(): array
    {
        return self::stamp() + self::mill() + [
            'ball_mill_density'  => self::num(self::MAX_4, true),
            'classifier_density' => self::num(self::MAX_4, true),
            'water_flowrate_m3h' => self::num(self::MAX_12),
            'water_totalizer_m3' => self::num(self::MAX_20),
            'notes'              => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** Hourly screen: the hourly row plus an optional density block. Filling any density field makes both densities required. */
    public static function hourly(): array
    {
        $block = ['ball_mill_density', 'classifier_density', 'water_flowrate_m3h', 'water_totalizer_m3'];
        $with  = fn (string $self) => 'required_with:' . implode(',', array_diff($block, [$self]));

        return self::stamp() + self::mill() + [
            'feed_rate_tph'      => self::num(self::MAX_12, true),
            'feed_totalizer_t'   => self::num(self::MAX_20, true),
            'belt_speed_ms'      => self::num(self::MAX_4),
            'ball_mill_density'  => self::num(self::MAX_4, false, [$with('ball_mill_density')]),
            'classifier_density' => self::num(self::MAX_4, false, [$with('classifier_density')]),
            'water_flowrate_m3h' => self::num(self::MAX_12),
            'water_totalizer_m3' => self::num(self::MAX_20),
            'notes'              => ['nullable', 'string', 'max:2000'],
        ];
    }

    public static function feedAnalysis(iterable $extraElements = []): array
    {
        $elements = [];

        foreach (array_keys(AssayElement::DEFAULTS) as $column) {
            $elements[$column] = self::num(100, $column === 'tcu_pct');
        }

        // Admin-added elements arrive as extra_<id>. A % element is 0 to 100, any other unit only needs to be 0 or more.
        foreach ($extraElements as $el) {
            $elements['extra_' . $el->id] = self::num($el->unit === '%' ? 100 : self::MAX_4);
        }

        return self::stamp() + self::mill() + self::millingStream() + $elements + [
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public static function particleSize(): array
    {
        return self::stamp() + self::mill() + self::millingStream()
            + self::atLeastOne(['passing_75um_pct', 'passing_106um_pct', 'retained_pct'], 100)
            + ['notes' => ['nullable', 'string', 'max:2000']];
    }

    public static function ballCharge(): array
    {
        return self::stamp() + self::mill()
            + self::atLeastOne(array_values(self::BALL_FIELDS), self::MAX_12)
            + ['notes' => ['nullable', 'string', 'max:2000']];
    }

    public static function messages(): array
    {
        return [
            'reading_date.required'            => 'Select the reading date.',
            'reading_date.before_or_equal'     => 'The reading date cannot be in the future.',
            'reading_time.required'            => 'Select the reading time.',
            'mill.required'                    => 'Select the mill (BM1 or BM2).',
            'mill.in'                          => 'Select the mill (BM1 or BM2).',
            'ball_mill_density.required'       => 'Ball mill density is required.',
            'ball_mill_density.required_with'  => 'Ball mill density is required when any density or water value is entered.',
            'classifier_density.required'      => 'Classifier density is required.',
            'classifier_density.required_with' => 'Classifier density is required when any density or water value is entered.',
            'feed_rate_tph.required'           => 'Feed rate is required.',
            'feed_totalizer_t.required'        => 'Feed totalizer is required.',
            'stream_name.required'             => 'Select the sampled stream.',
            'stream_name.exists'               => 'Choose an active Milling stream from the list.',
            'tcu_pct.required'                 => 'Total copper (TCu) is required.',
            '*.required_without_all'           => 'Fill in at least one value.',
            '*.numeric'                        => 'Enter a number only (for example 2.5).',
            '*.min'                            => 'The value cannot be negative.',
            '*.max'                            => 'The value is above the possible range. Check it.',
            '*.date_format'                    => 'Enter a valid date or time.',
        ];
    }

    public static function millEvent(): array
    {
        return self::stamp() + self::mill() + [
            'event'  => ['required', Rule::in(['Stopped', 'Started'])],
            'reason' => ['required_if:event,Stopped', 'nullable', 'string', 'max:255'],
            'notes'  => ['nullable', 'string', 'max:2000'],
        ];
    }
}
