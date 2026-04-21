<?php

namespace App\Http\Controllers\Lumos;

use App\Http\Controllers\Controller;
use App\Models\LmsQuestion;
use App\Models\LmsAnswer;
use App\Models\Hint;
use App\Models\LmsStudentHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Lumos\LumosReading;
use App\Models\Lumos\LumosAiRender;
use App\Models\Lumos\LumosRole;
use App\Models\Lumos\LumosHint;
use App\Models\Lumos\LumosReadingPassage;

class LumosController extends Controller
{
    /**
     * Hiển thị danh sách questions đã tạo
     */
    public function index(Request $request)
    {
        $query = LumosReading::with('readingStatuses')
            ->orderBy('created_at', 'desc');

        $questions = $query->paginate(15);
        
        // Tính toán status cho mỗi reading
        $questions->getCollection()->transform(function ($reading) {
            $statuses = $reading->readingStatuses->pluck('prompt_step_id')->toArray();
            $reading->prompt_statuses = $statuses;
            return $reading;
        });
        
        return view('lumos.index', compact('questions'));
    }

    /**
     * Hiển thị form sửa question
     */
    public function edit($id)
    {
        $question = LmsQuestion::findOrFail($id);
        return view('lumos.edit', compact('question'));
    }

    /**
     * Cập nhật question
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'reading_title' => 'required|string|max:255',
            'reading_content' => 'required|string'
        ]);

        $question = LmsQuestion::findOrFail($id);
        
        $question->update([
            'reading_title' => $request->reading_title,
            'content' => $request->reading_content
        ]);

        return redirect()->route('lumos.admin.readings.index')
            ->with('success', 'Cập nhật bài đọc thành công!');
    }

    /**
     * Xóa question
     */
    public function destroy($id)
    {
        $question = LmsQuestion::findOrFail($id);
        $question->delete();

        return redirect()->route('lumos.admin.readings.index')
            ->with('success', 'Xóa bài đọc thành công!');
    }

    /**
     * Hiển thị chi tiết reading
     */
    public function show($id)
    {
        $reading = LumosReading::with([
            'passages.role',
            'passages.hint',
            'requests',
            'readingStatuses'
        ])->findOrFail($id);

        return view('lumos.readings.show', compact('reading'));
    }
    
    /**
     * Store a new reading
     */
    public function store(Request $request)
    {
        try {
            // Validate input
            $request->validate([
                'reading_title' => 'required|string',
                'reading_content' => 'required|string'
            ]);

            $readingTitle = $request->input('reading_title');
            $readingContent = $request->input('reading_content');
            
            // Call AI to process Step 1
            $test = LumosAiRender::renderStep1($readingContent);
            $aiRawContentStep1 = $test->choices[0]->message->content ?? null;
            $data = json_decode($aiRawContentStep1, true);
            if (!isset($data['readings']) || !is_array($data['readings'])) {
                return redirect()->back()
                    ->with('error', 'Invalid data format: readings not found')
                    ->withInput();
            }

            DB::beginTransaction();

            // Format questions data for Step 2 (lưu vào ai_response để dùng sau)
            $questionsDataForAI = [];
            if (isset($data['questions']) && is_array($data['questions'])) {
                $index = 0;
                foreach ($data['questions'] as $question) {
                    $questionText = is_array($question['question']) 
                        ? json_encode($question['question']) 
                        : ($question['question'] ?? '');
                    
                    $questionsDataForAI[] = [
                        'tag' => 'questions',
                        'id' => (string)($index + 1),
                        'request' => $question['request'] ?? '',
                        'question' => $questionText,
                        'index' => $index
                    ];
                    $index++;
                }
            }

            // Format questions data to JSON string for storage
            $aiResponseContent = !empty($questionsDataForAI) 
                ? json_encode($questionsDataForAI, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
                : null;

            // 1. Lưu lumos_readings với title, content, ai_response (formatted questions data từ Step 1)
            //    và ai_response_step1 (raw OpenAI response cho Step 1)
            $lumosReading = LumosReading::create([
                'title' => $readingTitle,
                'content' => $readingContent,
                'ai_response' => $aiResponseContent,
                'ai_response_step1' => $aiRawContentStep1,
            ]);

            $readings = $data['readings'];
            $roleMap = []; // Map để tránh tạo duplicate roles
            $hintMap = []; // Map để tránh tạo duplicate hints

            // 2. Xử lý từng reading passage
            foreach ($readings as $reading) {
                // Lưu role nếu chưa tồn tại
                $roleId = null;
                if (isset($reading['role']) && !empty($reading['role'])) {
                    $roleKey = $reading['role'];
                    if (!isset($roleMap[$roleKey])) {
                        $role = LumosRole::firstOrCreate(
                            ['content' => $reading['role']]
                        );
                        $roleMap[$roleKey] = $role->id;
                    }
                    $roleId = $roleMap[$roleKey];
                }

                // Lưu hint nếu chưa tồn tại
                $hintId = null;
                if (isset($reading['r_hint']) && !empty($reading['r_hint'])) {
                    $hintKey = $reading['r_hint'];
                    if (!isset($hintMap[$hintKey])) {
                        $hint = LumosHint::firstOrCreate(
                            ['content' => $reading['r_hint']]
                        );
                        $hintMap[$hintKey] = $hint->id;
                    }
                    $hintId = $hintMap[$hintKey];
                }

                // Lưu reading passage
                LumosReadingPassage::create([
                    'lumos_reading_id' => $lumosReading->id,
                    'code' => $reading['id'] ?? '',
                    'content' => $reading['text'] ?? '',
                    'role_id' => $roleId,
                    'hint_id' => $hintId
                ]);
            }

            DB::commit();

            return redirect()->route('lumos.admin.readings.index')
                ->with('success', 'Reading created successfully! Passages: ' . count($readings));

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating reading: ' . $e->getMessage());
            return redirect()->back()
                ->with('error', 'Error creating reading: ' . $e->getMessage())
                ->withInput();
        }
    }
}

