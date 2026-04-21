<?php

namespace App\Token\Services;

use App\Token\Models\TokenRule;

class TokenRuleResolver
{
    /**
     * Resolve amount from DB rules first; fallback to config('token.rules').
     *
     * Convention:
     * - If direction=debit, return a positive "cost" number (caller will subtract).
     * - If direction=credit, return a positive "earn" number (caller will add).
     */
    public function getAmount(string $code): int
    {
        $rule = TokenRule::query()
            ->where('code', $code)
            ->where('enabled', true)
            ->first();

        if ($rule) {
            return (int) $rule->amount;
        }

        $fallback = (int) (config('token.rules.' . $code) ?? 0);
        return $fallback;
    }

    public function isDebit(string $code): bool
    {
        $rule = TokenRule::query()
            ->where('code', $code)
            ->first();

        if ($rule) {
            return ($rule->direction ?? 'credit') === 'debit';
        }

        // Defaults: treat known spend codes as debit
        return in_array($code, ['context_customer_chat', 'ai_grading', 'writing_task1', 'writing_task2'], true);
    }
}


