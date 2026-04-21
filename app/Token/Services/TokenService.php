<?php

namespace App\Token\Services;

use App\Token\Models\TokenTransaction;
use App\Token\Models\TokenWallet;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TokenService
{
    public function __construct(
        private readonly TokenRuleResolver $ruleResolver = new TokenRuleResolver(),
    ) {}

    public function timezone(): string
    {
        return (string) config('token.timezone', 'Asia/Ho_Chi_Minh');
    }

    public function todayKey(): string
    {
        return Carbon::now($this->timezone())->toDateString(); // YYYY-MM-DD in UTC+7
    }

    /**
     * Ensure wallet exists. Optionally apply initial grant exactly once (idempotent).
     */
    public function ensureWallet(string $userId, ?int $initialGrant = null): TokenWallet
    {
        $initialGrant ??= (int) config('token.initial_grant', 0);

        return DB::transaction(function () use ($userId, $initialGrant) {
            /** @var TokenWallet|null $wallet */
            $wallet = TokenWallet::query()->where('user_id', $userId)->lockForUpdate()->first();

            if (!$wallet) {
                $wallet = TokenWallet::query()->create([
                    'user_id' => $userId,
                    'balance' => 0,
                    'lifetime_earned' => 0,
                    'lifetime_spent' => 0,
                ]);
            }

            if ($initialGrant > 0) {
                // Idempotent initial grant: ref_type=user, ref_id=userId
                $this->credit(
                    userId: $userId,
                    amount: $initialGrant,
                    reasonCode: 'initial_grant',
                    refType: 'user',
                    refId: $userId,
                    meta: ['source' => 'ensureWallet'],
                    type: 'grant'
                );
            }

            return $wallet->fresh();
        });
    }

    /**
     * Earn: daily login (+10 by rule) with strong idempotency per day (UTC+7).
     */
    public function rewardDailyLogin(string $userId, ?array $meta = null): array
    {
        $amount = $this->ruleResolver->getAmount('daily_login');

        return $this->credit(
            userId: $userId,
            amount: $amount,
            reasonCode: 'daily_login',
            refType: 'day',
            refId: $this->todayKey(),
            meta: $meta,
            type: 'earn'
        );
    }

    public function rewardShare(string $userId, string $shareEventId, ?array $meta = null): array
    {
        $amount = $this->ruleResolver->getAmount('share');

        return $this->credit(
            userId: $userId,
            amount: $amount,
            reasonCode: 'share',
            refType: 'share',
            refId: $shareEventId,
            meta: $meta,
            type: 'earn'
        );
    }

    public function rewardOpenLesson(string $userId, string $lessonId, ?array $meta = null): array
    {
        $amount = $this->ruleResolver->getAmount('open_lesson');

        return $this->credit(
            userId: $userId,
            amount: $amount,
            reasonCode: 'open_lesson',
            refType: 'lesson',
            refId: $lessonId,
            meta: $meta,
            type: 'earn'
        );
    }

    /**
     * Spend: fixed cost per question in context customer chat (default 10).
     * Provide a message/request id to make it idempotent on retries.
     */
    public function spendContextCustomerChat(string $userId, string $messageId, ?array $meta = null): array
    {
        $cost = $this->ruleResolver->getAmount('context_customer_chat');

        return $this->debit(
            userId: $userId,
            cost: $cost,
            reasonCode: 'context_customer_chat',
            refType: 'chat_message',
            refId: $messageId,
            meta: $meta,
            type: 'spend'
        );
    }

    public function spendAiGrading(string $userId, string $gradingRequestId, ?array $meta = null): array
    {
        $cost = $this->ruleResolver->getAmount('ai_grading');

        return $this->debit(
            userId: $userId,
            cost: $cost,
            reasonCode: 'ai_grading',
            refType: 'grading',
            refId: $gradingRequestId,
            meta: $meta,
            type: 'spend'
        );
    }

    /**
     * Generic credit (earn/grant/refund/adjust). Requires (refType, refId) for strict idempotency.
     * Returns: ['wallet' => TokenWallet, 'transaction' => TokenTransaction, 'created' => bool]
     */
    public function credit(
        string $userId,
        int $amount,
        string $reasonCode,
        string $refType,
        string $refId,
        ?array $meta = null,
        string $type = 'earn'
    ): array {
        if ($amount <= 0) {
            return [
                'wallet' => $this->getOrCreateWallet($userId),
                'transaction' => null,
                'created' => false,
                'skipped' => 'amount_not_positive',
            ];
        }

        return DB::transaction(function () use ($userId, $amount, $reasonCode, $refType, $refId, $meta, $type) {
            $wallet = TokenWallet::query()->where('user_id', $userId)->lockForUpdate()->first();
            if (!$wallet) {
                $wallet = TokenWallet::query()->create(['user_id' => $userId]);
                $wallet = TokenWallet::query()->where('user_id', $userId)->lockForUpdate()->first();
            }

            // If exists => idempotent no-op
            $existing = TokenTransaction::query()
                ->where('user_id', $userId)
                ->where('reason_code', $reasonCode)
                ->where('ref_type', $refType)
                ->where('ref_id', $refId)
                ->first();

            if ($existing) {
                return [
                    'wallet' => $wallet->fresh(),
                    'transaction' => $existing,
                    'created' => false,
                ];
            }

            $tx = TokenTransaction::query()->create([
                'user_id' => $userId,
                'amount' => $amount,
                'type' => $type,
                'reason_code' => $reasonCode,
                'ref_type' => $refType,
                'ref_id' => $refId,
                'meta' => $meta,
            ]);

            $wallet->balance += $amount;
            $wallet->lifetime_earned += $amount;
            $wallet->save();

            return [
                'wallet' => $wallet->fresh(),
                'transaction' => $tx,
                'created' => true,
            ];
        });
    }

    /**
     * Generic debit (spend). Requires (refType, refId) for strict idempotency.
     * Returns: ['wallet' => TokenWallet, 'transaction' => TokenTransaction|null, 'created' => bool, 'allowed' => bool]
     */
    public function debit(
        string $userId,
        int $cost,
        string $reasonCode,
        string $refType,
        string $refId,
        ?array $meta = null,
        string $type = 'spend'
    ): array {
        $cost = max(0, (int) $cost);
        if ($cost === 0) {
            return [
                'wallet' => $this->getOrCreateWallet($userId),
                'transaction' => null,
                'created' => false,
                'allowed' => true,
            ];
        }

        return DB::transaction(function () use ($userId, $cost, $reasonCode, $refType, $refId, $meta, $type) {
            $wallet = TokenWallet::query()->where('user_id', $userId)->lockForUpdate()->first();
            if (!$wallet) {
                $wallet = TokenWallet::query()->create(['user_id' => $userId]);
                $wallet = TokenWallet::query()->where('user_id', $userId)->lockForUpdate()->first();
            }

            $existing = TokenTransaction::query()
                ->where('user_id', $userId)
                ->where('reason_code', $reasonCode)
                ->where('ref_type', $refType)
                ->where('ref_id', $refId)
                ->first();

            if ($existing) {
                return [
                    'wallet' => $wallet->fresh(),
                    'transaction' => $existing,
                    'created' => false,
                    'allowed' => true,
                ];
            }

            if ($wallet->balance < $cost) {
                return [
                    'wallet' => $wallet->fresh(),
                    'transaction' => null,
                    'created' => false,
                    'allowed' => false,
                    'missing' => $cost - $wallet->balance,
                    'required' => $cost,
                ];
            }

            $tx = TokenTransaction::query()->create([
                'user_id' => $userId,
                'amount' => -$cost,
                'type' => $type,
                'reason_code' => $reasonCode,
                'ref_type' => $refType,
                'ref_id' => $refId,
                'meta' => $meta,
            ]);

            $wallet->balance -= $cost;
            $wallet->lifetime_spent += $cost;
            $wallet->save();

            return [
                'wallet' => $wallet->fresh(),
                'transaction' => $tx,
                'created' => true,
                'allowed' => true,
            ];
        });
    }

    public function refund(
        string $userId,
        int $amount,
        string $reasonCode,
        string $refType,
        string $refId,
        ?array $meta = null
    ): array {
        // Refund is just a credit with type=refund
        return $this->credit($userId, $amount, $reasonCode, $refType, $refId, $meta, 'refund');
    }

    public function getOrCreateWallet(string $userId): TokenWallet
    {
        $wallet = TokenWallet::query()->where('user_id', $userId)->first();
        if ($wallet) {
            return $wallet;
        }
        return TokenWallet::query()->create([
            'user_id' => $userId,
            'balance' => 0,
            'lifetime_earned' => 0,
            'lifetime_spent' => 0,
        ]);
    }

    /**
     * Helper to generate an idempotency key on caller side if needed.
     */
    public function newRequestId(): string
    {
        return (string) Str::uuid();
    }
}


