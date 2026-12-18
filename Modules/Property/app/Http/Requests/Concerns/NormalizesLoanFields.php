<?php

namespace Modules\Property\Http\Requests\Concerns;

/**
 * The loan section is optional, so its inputs are tidied rather than rejected:
 * the balance may arrive formatted the Icelandic way (7.777 or 1.250.000,50),
 * and an unanswered loan-protection question means "no".
 */
trait NormalizesLoanFields
{
    protected function normalizeLoanFields(): void
    {
        if ($this->has('loan_outstanding_balance') && is_string($this->loan_outstanding_balance)) {
            $this->merge(['loan_outstanding_balance' => $this->parseAmount($this->loan_outstanding_balance)]);
        }

        if ($this->has('has_loan_protection') && ($this->has_loan_protection === null || $this->has_loan_protection === '')) {
            $this->merge(['has_loan_protection' => false]);
        }
    }

    private function parseAmount(string $amount): ?string
    {
        $amount = preg_replace('/[\s\x{00A0}]|kr\.?|isk/iu', '', $amount);

        if ($amount === '') {
            return null;
        }

        // Icelandic grouping: "." between thousands, "," before decimals.
        if (preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $amount)) {
            return str_replace(['.', ','], ['', '.'], $amount);
        }

        // Comma as the only separator is a decimal comma: "7777,50".
        if (preg_match('/^\d+,\d+$/', $amount)) {
            return str_replace(',', '.', $amount);
        }

        return $amount;
    }
}
