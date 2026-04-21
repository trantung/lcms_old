<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class ImportQuestion extends Model
{
    use HasFactory;
    protected $table = "ems_import_questions";
    public $fillable = ['data_import', 'question_id', 'status', 'ems_question_id', 'openai_response'];
    public $timestamps = true;

    /**
     * Convert raw question data into import format structure.
     */
    public static function convertDataQuestionImportTrueFalse($question, $options, $correctAnswer, $explanation, $title)
    {
        $listSelectOption = [];
        foreach ($options as $index => $optionText) {
            $listSelectOption[] = [
                'answerContent' => (string) $optionText,
                'answerImage' => null,
                'answerAudio' => null,
                'answerVideo' => null,
                'isTrue' => ($index === $correctAnswer),
            ];
        }

        return [
            'quizType' => 1,
            'name' => $title,
            'description' => 'chú thích câu hỏi',
            'descriptionImage' => null,
            'descriptionAudio' => null,
            'descriptionVideo' => null,
            'content' => (string) $question,
            'image' => null,
            'audio' => null,
            'video' => null,
            'answerType' => 0,
            'listSelectOption' => $listSelectOption,
            'solution' => $explanation,
            'solutionImage' => null,
            'solutionAudio' => null,
            'solutionVideo' => null,
            'level' => 0,
            'listClass' => [12],
            'listSubject' => [3],
            'listTag' => [486]
        ];
    }

    
    public static function convertDataQuestionImport($questionContent, $options, $correctAnswer, $explanation, $title)
    {
        // Chuẩn hóa đáp án đúng (ví dụ: "A, C, F" => ["A", "C", "F"])
        $correctAnswer = trim($correctAnswer);
        $correctAnswers = preg_split('/[,;|]/', $correctAnswer);
        $correctAnswers = array_map('trim', $correctAnswers);
        $correctAnswers = array_map('strtoupper', $correctAnswers);

        // Kiểm tra xem có nhiều đáp án đúng không
        $answerType = count($correctAnswers) > 1 ? 1 : 0; // 0: một đáp án, 1: nhiều đáp án

        // Tạo listSelectOption
        $listSelectOption = [];
        foreach ($options as $option) {
            $cleanOption = trim(strip_tags($option));

            // Tách nhãn nếu có (A., B., C., D.)
            preg_match('/^([A-F])[\.\)]?\s*/i', $cleanOption, $matches);
            $optionLabel = isset($matches[1]) ? strtoupper($matches[1]) : null;

            // Xác định đáp án đúng
            $isTrue = false;

            // Nếu correctAnswer là nhãn (A, B, C...) → so sánh theo label
            if ($optionLabel && in_array($optionLabel, $correctAnswers)) {
                $isTrue = true;
            } 
            // Nếu correctAnswer là nội dung → so sánh theo text
            else {
                foreach ($correctAnswers as $ca) {
                    if (stripos($cleanOption, $ca) !== false) {
                        $isTrue = true;
                        break;
                    }
                }
            }

            $listSelectOption[] = [
                "answerContent" => "<p>{$option}</p>",
                "answerImage" => "",
                "answerAudio" => null,
                "answerVideo" => null,
                "isTrue" => $isTrue,
                "idCheck" => null,
            ];
        }

        // Tạo cấu trúc output hoàn chỉnh
        return [
            "name" => $title,
            "description" => "",
            "descriptionImage" => "",
            "descriptionAudio" => "",
            "descriptionVideo" => "",
            "content" => "<p>{$questionContent}</p>",
            "image" => "",
            "audio" => "",
            "video" => "",
            "quizType" => 1, // multiple choice
            "answerType" => $answerType, // 0 = single, 1 = multiple
            "listSelectOption" => $listSelectOption,
            "listShortAnswer" => null,
            "listPairOption" => null,
            "listSortOption" => null,
            "speakElsa" => null,
            "listCheckOption" => null,
            "listAnswerDecoy" => [],
            "listAnswerDrag" => [],
            "speakLCAT" => null,
            "solution" => "<p>{$explanation}</p>",
            "solutionImage" => "",
            "solutionAudio" => "",
            "solutionVideo" => "",
            "listClass" => [12],
            "listSubject" => [3],
            "listTag" => [486],
            "level" => 0,
            "isDelete" => false,
            "listChildQuestion" => [],
        ];
    }
    
    public static function convertDataQuestionImportFix($aiResponse, $title)
    {
        if(!isset($aiResponse['question']) || !isset($aiResponse['explanation']) || !is_array($aiResponse)) {
            Log::info('aiResponse: '. json_encode($aiResponse));
            return false;
        }
        $converted = [
            "name" => $title,
            "description" => "",
            "descriptionImage" => "",
            "descriptionAudio" => "",
            "descriptionVideo" => "",
            "content" => "<p>{$aiResponse['question']}</p>",
            "image" => "",
            "audio" => "",
            "video" => "",
            "quizType" => 1,
            "answerType" => 0,
            "listSelectOption" => [],
            "listShortAnswer" => null,
            "listPairOption" => null,
            "listSortOption" => null,
            "speakElsa" => null,
            "listCheckOption" => null,
            "listAnswerDecoy" => [],
            "listAnswerDrag" => [],
            "speakLCAT" => null,
            "solution" => "<p>{$aiResponse['explanation']}</p>",
            "solutionImage" => "",
            "solutionAudio" => "",
            "solutionVideo" => "",
            "listClass" => [12],
            "listSubject" => [3],
            "listTag" => [486],
            "level" => 0,
            "isDelete" => false,
            "listChildQuestion" => []
        ];
        foreach ($aiResponse['options'] as $option) {
            $isTrue = trim($option) === trim($aiResponse['correct_answer']);
        
            $converted['listSelectOption'][] = [
                "answerContent" => "<p>{$option}</p>",
                "answerImage" => "",
                "answerAudio" => null,
                "answerVideo" => null,
                "isTrue" => $isTrue,
                "idCheck" => null
            ];
        }
        return $converted;
    }
    
    public static function formatQuestionShortAnswer($data)
    {
        if (isset($data['content'])) {
            $content = $data['content'];
    
            // 1️⃣ Thay "____" thành " ___ "
            $content = str_replace('____', ' ___ ', $content);
    
            // 2️⃣ Nếu "___" không có space hai bên -> thêm vào
            $content = preg_replace('/(?<!\s)___(?!\s)/', ' ___ ', $content);
    
            // 3️⃣ Chuẩn hóa nếu có nhiều khoảng trắng dư quanh "___"
            $content = preg_replace('/\s{2,}___\s{2,}/', ' ___ ', $content);
    
            // 4️⃣ Xử lý các biến thể khác (_ dư hoặc thiếu)
            $content = preg_replace('/_+/', ' ___ ', $content);
    
            // 5️⃣ Loại bỏ khoảng trắng dư thừa
            $content = preg_replace('/\s{2,}/', ' ', $content);
    
            $data['content'] = trim($content);
        }
    
        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    public static function formatShortAnswerResponse($aiResponse, $title = '')
    {
        // Giả sử $aiResponse là JSON string từ OpenAI trả về
        $data = json_decode($aiResponse, true);

        // Xử lý nếu AI trả về sai format hoặc thiếu dữ liệu
        $question = $data['question'] ?? '';
        $explanation = $data['explanation'] ?? '';
        $correctAnswers = $data['correct_answer'] ?? [];

        // Nếu correct_answer là string thay vì array → convert về array
        if (!is_array($correctAnswers)) {
            $correctAnswers = [$correctAnswers];
        }

        // Xây format đầu ra
        $formatted = [
            "name" => $title,
            "description" => "",
            "descriptionImage" => "",
            "descriptionAudio" => "",
            "descriptionVideo" => "",
            "content" => "<p>{$question}</p>",
            "image" => "",
            "audio" => "",
            "video" => "",
            "quizType" => 4, // short answer
            "answerType" => 0,
            "listShortAnswer" => [
                "listKeyword" => $correctAnswers,
                "isExact" => false,
                "isCapital" => false
            ],
            "listPairOption" => null,
            "listSortOption" => null,
            "speakElsa" => null,
            "listCheckOption" => null,
            "listAnswerDecoy" => [],
            "listAnswerDrag" => [],
            "speakLCAT" => null,
            "solution" => "<p>{$explanation}</p>",
            "solutionImage" => "",
            "solutionAudio" => "",
            "solutionVideo" => "",
            "listClass" => [12],
            "listSubject" => [3],
            "listTag" => [486],
            "level" => 0,
        ];

        return $formatted;
    }


    // public static function convertDataQuestionImport($questionContent, $options, $correctAnswer, $explanation, $title)
    // {
    //     // Chuẩn hóa danh sách đáp án đúng (có thể là 1 hoặc nhiều)
    //     $correctAnswers = array_map('trim', preg_split('/[;|,]/', $correctAnswer));
    //     $correctAnswers = array_filter($correctAnswers); // loại bỏ chuỗi rỗng

    //     // Tạo listSelectOption
    //     $listSelectOption = [];
    //     foreach ($options as $option) {
    //         // Kiểm tra nếu option nằm trong danh sách correctAnswers (so sánh không phân biệt hoa thường)
    //         $isTrue = false;
    //         foreach ($correctAnswers as $ans) {
    //             if (strcasecmp(trim($option), trim($ans)) === 0) {
    //                 $isTrue = true;
    //                 break;
    //             }
    //         }

    //         $listSelectOption[] = [
    //             "answerContent" => "<p>{$option}</p>",
    //             "answerImage" => "",
    //             "answerAudio" => null,
    //             "answerVideo" => null,
    //             "isTrue" => $isTrue,
    //             "idCheck" => null,
    //         ];
    //     }

    //     // Tạo cấu trúc output hoàn chỉnh
    //     return [
    //         "name" => $title,
    //         "description" => "",
    //         "descriptionImage" => "",
    //         "descriptionAudio" => "",
    //         "descriptionVideo" => "",
    //         "content" => "<p>{$questionContent}</p>",
    //         "image" => "",
    //         "audio" => "",
    //         "video" => "",
    //         "quizType" => 1, // 1 = multiple choice
    //         "answerType" => count($correctAnswers) > 1 ? 1 : 0, // 1 = multiple correct answers
    //         "listSelectOption" => $listSelectOption,
    //         "listShortAnswer" => null,
    //         "listPairOption" => null,
    //         "listSortOption" => null,
    //         "speakElsa" => null,
    //         "listCheckOption" => null,
    //         "listAnswerDecoy" => [],
    //         "listAnswerDrag" => [],
    //         "speakLCAT" => null,
    //         "solution" => "<p>{$explanation}</p>",
    //         "solutionImage" => "",
    //         "solutionAudio" => "",
    //         "solutionVideo" => "",
    //         "listClass" => [12],
    //         "listSubject" => [3],
    //         "listTag" => [486],
    //         "level" => 0,
    //         "isDelete" => false,
    //         "listChildQuestion" => [],
    //     ];
    // }

    // public static function convertDataQuestionImport($questionContent, $options, $correctAnswer, $explanation, $title)
    // {
    //     // Normalize inputs
    //     $questionContent = $questionContent ?? '';
    //     $options = is_array($options) ? $options : [];
    //     $correctAnswer = trim($correctAnswer ?? '');
    //     $explanation = $explanation ?? '';
    //     $title = $title ?? '';

    //     // 1) Parse letter keys from correct_answer_key-like strings if present inside correctAnswer
    //     // e.g. "B, C, F" => ['B','C','F']
    //     preg_match_all('/[A-Z]/i', $correctAnswer, $mLetters);
    //     $correctKeys = array_map('strtoupper', $mLetters[0] ?? []);
    //     $correctKeys = array_values(array_unique($correctKeys));

    //     // 2) Prepare options with extracted key and text
    //     $preparedOptions = [];
    //     foreach ($options as $idx => $optRaw) {
    //         $optTrim = trim($optRaw);
    //         $optText = $optTrim;

    //         // Try to extract prefix like "A. " or "A) " or "A - "
    //         if (preg_match('/^\s*([A-Z])\s*[\.\)\-:]\s*(.*)$/i', $optTrim, $m)) {
    //             $optKey = strtoupper($m[1]);
    //             $optText = trim($m[2]);
    //         } else {
    //             // fallback key by position: A, B, C...
    //             $optKey = chr(65 + $idx);
    //             // remove any leading "A " if present
    //             $optText = preg_replace('/^\s*[A-Z]\s*[\.\)\-:]\s*/i', '', $optText);
    //         }

    //         // normalize text for comparisons: strip tags, collapse spaces, remove punctuation for robust compare
    //         $normText = strtolower(trim(strip_tags($optText)));
    //         $normText = preg_replace('/\s+/', ' ', $normText);
    //         $normTextNoPunct = preg_replace('/[^\p{L}\p{N}\s]/u', '', $normText);

    //         $preparedOptions[] = [
    //             'raw' => $optRaw,
    //             'key' => $optKey,
    //             'text' => $optText,
    //             'norm' => $normText,
    //             'norm_no_punct' => $normTextNoPunct,
    //             'index' => $idx,
    //             'isTrue' => false,
    //         ];
    //     }

    //     // Helper: split correctAnswer content into candidate texts
    //     $answerParts = array_filter(array_map('trim', preg_split('/\s*(?:,|;|\/|\band\b|\&|\bvs\b)\s*/i', $correctAnswer)));
    //     // Also if correctAnswer includes "B and C" without comma, above will split "B and C" into ["B", "C"] due to regex 'and' token.

    //     // 3) First pass: if we have letter keys from correctAnswer, map by option.key
    //     if (!empty($correctKeys)) {
    //         foreach ($preparedOptions as &$p) {
    //             if (in_array($p['key'], $correctKeys, true)) {
    //                 $p['isTrue'] = true;
    //             }
    //         }
    //         unset($p);
    //     }

    //     // Check if we already found any true
    //     $foundTrue = false;
    //     foreach ($preparedOptions as $p) {
    //         if (!empty($p['isTrue'])) { $foundTrue = true; break; }
    //     }

    //     // 4) Second pass: if none found or we want robust mapping, try matching by content
    //     if (!$foundTrue && !empty($answerParts)) {
    //         // Normalize answerParts similarly
    //         $normParts = [];
    //         foreach ($answerParts as $part) {
    //             $np = strtolower(strip_tags($part));
    //             $np = preg_replace('/\s+/', ' ', trim($np));
    //             $npNoPunct = preg_replace('/[^\p{L}\p{N}\s]/u', '', $np);
    //             $normParts[] = ['raw' => $part, 'norm' => $np, 'norm_no_punct' => $npNoPunct];
    //         }

    //         // Try exact or substring matching
    //         foreach ($preparedOptions as &$p) {
    //             foreach ($normParts as $part) {
    //                 // direct equality (no punctuation)
    //                 if ($part['norm_no_punct'] === $p['norm_no_punct']) {
    //                     $p['isTrue'] = true;
    //                     break;
    //                 }
    //                 // substring match
    //                 if ($part['norm_no_punct'] !== '' && strpos($p['norm_no_punct'], $part['norm_no_punct']) !== false) {
    //                     $p['isTrue'] = true;
    //                     break;
    //                 }
    //                 if ($p['norm_no_punct'] !== '' && strpos($part['norm_no_punct'], $p['norm_no_punct']) !== false) {
    //                     $p['isTrue'] = true;
    //                     break;
    //                 }
    //             }
    //         }
    //         unset($p);
    //     }

    //     // 5) Third pass fallback: map by letter positions A->0, B->1 if correctAnswer contains letters but options are weird
    //     $foundTrue = false;
    //     foreach ($preparedOptions as $p) {
    //         if (!empty($p['isTrue'])) { $foundTrue = true; break; }
    //     }
    //     if (!$foundTrue && !empty($correctKeys)) {
    //         foreach ($correctKeys as $k) {
    //             $pos = ord(strtoupper($k)) - 65;
    //             if (isset($preparedOptions[$pos])) {
    //                 $preparedOptions[$pos]['isTrue'] = true;
    //             }
    //         }
    //     }

    //     // Final check: count true
    //     $trueCount = 0;
    //     foreach ($preparedOptions as $p) {
    //         if (!empty($p['isTrue'])) $trueCount++;
    //     }

    //     // If still zero (cannot determine), leave all false (or optionally set first as true) - we'll keep all false and let upstream handle it.
    //     // Build listSelectOption in your desired format (without idAnswer)
    //     $listSelectOption = [];
    //     foreach ($preparedOptions as $p) {
    //         $listSelectOption[] = [
    //             "answerContent" => "<p>" . trim($p['raw']) . "</p>",
    //             "answerImage" => "",
    //             "answerAudio" => null,
    //             "answerVideo" => null,
    //             "isTrue" => (bool)$p['isTrue'],
    //             "idCheck" => null,
    //         ];
    //     }

    //     // answerType: multiple-correct if trueCount > 1
    //     $answerType = $trueCount > 1 ? 1 : 0;

    //     // Return final structure
    //     return [
    //         "name" => $title,
    //         "description" => "",
    //         "descriptionImage" => "",
    //         "descriptionAudio" => "",
    //         "descriptionVideo" => "",
    //         "content" => "<p>{$questionContent}</p>",
    //         "image" => "",
    //         "audio" => "",
    //         "video" => "",
    //         "quizType" => 1, // multiple choice
    //         "answerType" => $answerType,
    //         "listSelectOption" => $listSelectOption,
    //         "listShortAnswer" => null,
    //         "listPairOption" => null,
    //         "listSortOption" => null,
    //         "speakElsa" => null,
    //         "listCheckOption" => null,
    //         "listAnswerDecoy" => [],
    //         "listAnswerDrag" => [],
    //         "speakLCAT" => null,
    //         "solution" => "<p>{$explanation}</p>",
    //         "solutionImage" => "",
    //         "solutionAudio" => "",
    //         "solutionVideo" => "",
    //         "listClass" => [12],
    //         "listSubject" => [3],
    //         "listTag" => [486],
    //         "level" => 0,
    //         "isDelete" => false,
    //         "listChildQuestion" => [],
    //     ];
    // }

}
