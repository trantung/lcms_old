<?php

namespace App\Token\Support;

use App\Token\Services\TokenRuleResolver;

class TokenDailyTasks
{
    /**
     * Danh sách nhiệm vụ hàng ngày (fix cứng) cho FE hiển thị.
     *
     * Ghi chú:
     * - token lấy từ TokenRuleResolver để đảm bảo lấy từ DB (bảng token_rules)
     * - Mỗi nhiệm vụ có: code, name, description, token
     */
    public static function getDailyTasksList(): array
    {
        $ruleResolver = new TokenRuleResolver();

        return [
            [
                'code' => 'login',
                'name' => 'đăng nhập hàng ngày',
                'description' => 'đăng nhập hệ thống để nhận quà',
                'token' => $ruleResolver->getAmount('daily_login'),
            ],
            [
                'code' => 'topic_talk',
                'name' => 'hoàn thành các nhiệm vụ của 1 bài topic talk',
                'description' => 'hoàn thành tất cả các nhiệm vụ của 1 bài topic talk',
                'token' => $ruleResolver->getAmount('context_finish'),
            ],
        ];
    }
}

