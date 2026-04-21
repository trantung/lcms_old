<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Quote;

class QuoteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $quotes = [
            'Mỗi ngày học một chút, bạn sẽ tiến xa hơn bạn nghĩ.',
            'Thành công bắt đầu từ những bước nhỏ đầu tiên.',
            'Không cần học giỏi hơn ai, chỉ cần hôm nay giỏi hơn hôm qua.',
            'Kiến thức là sức mạnh – hãy tích lũy mỗi ngày.',
            'Mọi chuyên gia đều từng là người mới bắt đầu.',
            'Thất bại chỉ là bài học ngụy trang.',
            'Kiên trì là chìa khóa mở mọi cánh cửa thành công.',
            'Đừng sợ chậm, chỉ sợ dừng lại.',
            'Mỗi giờ bạn học hôm nay là tương lai bạn sau này.',
            'Tập trung hôm nay – tự hào ngày mai.',
            'Bạn không cần hoàn hảo, chỉ cần nỗ lực.',
            'Học không phải để thi, mà để trưởng thành.',
            'Một chút nỗ lực mỗi ngày tạo nên điều phi thường.',
            'Khi bạn ngừng học, bạn ngừng phát triển.',
            'Học tập là hành trình, không phải đích đến.',
            'Động lực đưa bạn đi, kỷ luật giữ bạn lại.',
            'Đừng đợi cảm hứng – hãy bắt đầu rồi cảm hứng sẽ đến.',
            'Thay vì than khó, hãy nghĩ cách làm dễ hơn.',
            'Mỗi sai lầm là một bước gần hơn đến thành công.',
            'Không ai học thay bạn được – hãy bắt đầu ngay hôm nay!',
            'Hôm nay bạn học – ngày mai bạn sẽ biết ơn chính mình.',
            'Tương lai thuộc về người không ngừng cố gắng.',
            'Học là đầu tư sinh lời cao nhất.',
            'Không ai sinh ra đã giỏi – họ chỉ luyện tập nhiều hơn bạn.',
            'Cố gắng một giờ nữa, bạn sẽ thấy khác biệt.',
            'Học vì bản thân, không vì điểm số.',
            'Mọi giấc mơ lớn đều bắt đầu bằng một buổi học nhỏ.',
            'Không có đường tắt đến tri thức.',
            'Mỗi ngày là cơ hội mới để tiến bộ.',
            'Hãy học như thể bạn sẽ sống mãi mãi.'
        ];

        foreach ($quotes as $content) {
            Quote::create([
                'content' => $content
            ]);
        }

        $this->command->info('Đã thêm ' . count($quotes) . ' quotes động lực vào database.');
    }
}
