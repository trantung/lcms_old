<?php

namespace App\Token\Support;

use App\Token\Services\TokenRuleResolver;

class TokenUtilities
{
    /**
     * Danh sách tiện ích (fix cứng) cho FE hiển thị.
     *
     * Ghi chú:
     * - token_required lấy ưu tiên từ bảng token_rules (thông qua TokenRuleResolver),
     *   nếu không có thì fallback về config('token.rules.*').
     * - status: trạng thái global của tiện ích (1=on, 0=off)
     */
    public static function getUtilityList(): array
    {
        $resolver = new TokenRuleResolver();

        return [
            [
                'id' => 1,
                'name' => 'tự chấm writing task 1',
                'description' => 'tự chấm writing task 1',
                'token_required' => $resolver->getAmount('writing_task1'),
                'status' => 1,
            ],
            [
                'id' => 2,
                'name' => 'tự chấm writing task 2',
                'description' => 'tự chấm writing task 2',
                'token_required' => $resolver->getAmount('writing_task2'),
                'status' => 1,
            ],
        ];
    }
}


