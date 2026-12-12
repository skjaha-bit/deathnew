<?php

namespace Modules\TradeUnion\Http\Requests\Concerns;

use Illuminate\Validation\Validator;

/**
 * A trade union (from the list or by name) is required. Payment period rules: "From" month/year are required, "To" month/year
 * are required unless still in payment, and "From" may not be later than "To".
 */
trait ValidatesPaymentPeriod
{
    /** Month names the form may send, mapped to their month number. */
    private const MONTH_NAMES = [
        'january' => 1, 'february' => 2, 'march' => 3, 'april' => 4, 'may' => 5, 'june' => 6,
        'july' => 7, 'august' => 8, 'september' => 9, 'october' => 10, 'november' => 11, 'december' => 12,
        'jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'jun' => 6, 'jul' => 7, 'aug' => 8,
        'sep' => 9, 'sept' => 9, 'oct' => 10, 'nov' => 11, 'dec' => 12,
        'janúar' => 1, 'febrúar' => 2, 'mars' => 3, 'apríl' => 4, 'maí' => 5, 'júní' => 6,
        'júlí' => 7, 'ágúst' => 8, 'október' => 10, 'nóvember' => 11, 'desember' => 12,
    ];

    public static function monthNumber(mixed $month): ?int
    {
        if (! is_scalar($month)) {
            return null;
        }

        $month = mb_strtolower(rtrim(trim((string) $month), '.'));

        if (preg_match('/^(0?[1-9]|1[0-2])$/', $month)) {
            return (int) $month;
        }

        return self::MONTH_NAMES[$month] ?? null;
    }

    protected function monthRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) {
            if (self::monthNumber($value) === null) {
                $fail('Please select a valid month.');
            }
        };
    }

    /**
     * @param  array<string, mixed>  $saved  values already stored, used for fields the request leaves out
     */
    protected function checkPaymentPeriod(Validator $validator, array $saved = []): void
    {
        $value = fn (string $key) => $this->has($key) ? $this->input($key) : ($saved[$key] ?? null);
        $filled = fn (mixed $v) => $v !== null && trim((string) $v) !== '';

        $stillInPayment = $this->has('still_in_payment')
            ? $this->boolean('still_in_payment')
            : (bool) ($saved['still_in_payment'] ?? false);

        if (! $validator->errors()->hasAny(['trade_union_id', 'union_name'])
            && ! $filled($value('trade_union_id')) && ! $filled($value('union_name'))) {
            $validator->errors()->add('trade_union_id', 'Please select a trade union.');
        }

        $required = ['from_month' => 'Please select the "From" month.', 'from_year' => 'Please enter the "From" year.'];

        if (! $stillInPayment) {
            $required += ['to_month' => 'Please select the "Till" month.', 'to_year' => 'Please enter the "Till" year.'];
        }

        foreach ($required as $key => $message) {
            if (! $validator->errors()->has($key) && ! $filled($value($key))) {
                $validator->errors()->add($key, $message);
            }
        }

        if ($stillInPayment || $validator->errors()->hasAny(['from_month', 'from_year', 'to_month', 'to_year'])) {
            return;
        }

        $from = (int) $value('from_year') * 100 + self::monthNumber($value('from_month'));
        $to = (int) $value('to_year') * 100 + self::monthNumber($value('to_month'));

        if ($from > $to) {
            $validator->errors()->add('to_year', 'The "Till" date cannot be earlier than the "From" date.');
        }
    }
}
