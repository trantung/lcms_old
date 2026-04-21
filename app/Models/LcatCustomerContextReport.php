<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LcatCustomerContextReport extends Model
{
    use HasFactory;
    
    protected $table = "lcat_customer_context_reports";
    public $fillable = ['context_customer_id', 'report', 'status'];
    public $timestamps = true;

    public static function calculatePronunciation($chatData)
    {
        return $chatData;
    }

    public static function calculateVocabulary($lcatLogDatas)
    {
        $res = [
            'cert_level_full' => [
                'A1', 'A2', 'B1', 'B2', 'C1', 'C2'
            ],
            'report' => [],
            'detail' => []
        ];
        $reportCount = [];
        $detailGroup = [];
        foreach ($lcatLogDatas as $v) {
            $value = json_decode($v->lcat_response, true);
            $mockCefr = $value['vocabulary']['english_proficiency_scores']['mock_cefr']['prediction'] ?? 'Unknown';
            $transcript = $value['vocabulary']['feedback']['tagged_transcript'] ?? '';
            if (!isset($reportCount[$mockCefr])) {
                $reportCount[$mockCefr] = 0;
                $detailGroup[$mockCefr] = [];
            }
            $reportCount[$mockCefr]++;
            $detailGroup[$mockCefr][] = $transcript;
        }
        $totalCount = array_sum($reportCount);
        foreach ($reportCount as $cefr => $count) {
            $percent = $totalCount > 0 ? round(($count / $totalCount) * 100, 2) : 0;
            $res['report'][] = [
                'cefr_level' => $cefr,
                'number_percent' => $percent 
            ];
            $res['detail'][] = [
                'cefr_level' => $cefr,
                'detail' => $detailGroup[$cefr]
            ];
        }
        return $res;
    }

    public static function calculateSpeechRate($lcatLogDatas, &$chatData)
    {
        $totalSpeechRate = 0;
        $countSpeechRate = 0;
        $minSpeechRate = PHP_INT_MAX;
        $maxSpeechRate = PHP_INT_MIN;

        // Tổng số
        $totalConnectives = 0;
        $totalPauses = 0;
        $totalFillerWords = 0;
        $totalRepetitions = 0;

        $res = [];

        foreach ($lcatLogDatas as $v) {
            $value = json_decode($v->lcat_response, true);
            if (!is_array($value)) {
                continue;
            }

            $fluency = $value['fluency'] ?? [];
            $metrics = $fluency['metrics'] ?? [];
            $taggedTranscript = $fluency['feedback']['tagged_transcript'] ?? null;

            // Speech rate
            if (!empty($metrics['speech_rate'])) {
                $rate = $metrics['speech_rate'];
                $totalSpeechRate += $rate;
                $countSpeechRate++;
                $minSpeechRate = min($minSpeechRate, $rate);
                $maxSpeechRate = max($maxSpeechRate, $rate);
            }

            // Highlight parts
            $discourseMarkers = $metrics['discourse_markers'] ?? [];
            $pauseDetails = $metrics['pause_details'] ?? [];
            $repetitions = $metrics['repetitions'] ?? [];
            $fillerWordsDetails = $metrics['filler_words_details'] ?? [];

            // Tính tổng số
            $totalConnectives += count($discourseMarkers);
            $totalPauses += count($pauseDetails);
            $totalRepetitions += count($repetitions);
            $totalFillerWords += count($fillerWordsDetails);

            if (empty($taggedTranscript)) {
                $res[] = [
                    'lcat_log_id' => $v->id,
                    'discourse_markers' => $discourseMarkers,
                    'pause_details' => $pauseDetails,
                    'repetitions' => $repetitions,
                    'filler_words_details' => $fillerWordsDetails,
                    'discourse_markers_text' => null,
                    'pause_details_text' => null,
                    'repetitions_text' => null,
                    'filler_words_details_text' => null,
                ];
            } elseif (empty($discourseMarkers) && empty($pauseDetails) && empty($repetitions) && empty($fillerWordsDetails)) {
                $res[] = [
                    'lcat_log_id' => $v->id,
                    'discourse_markers' => [],
                    'pause_details' => [],
                    'repetitions' => [],
                    'filler_words_details' => [],
                    'discourse_markers_text' => $taggedTranscript,
                    'pause_details_text' => $taggedTranscript,
                    'repetitions_text' => $taggedTranscript,
                    'filler_words_details_text' => $taggedTranscript,
                ];
            } else {
                $res[] = [
                    'lcat_log_id' => $v->id,
                    'discourse_markers' => $discourseMarkers,
                    'pause_details' => $pauseDetails,
                    'repetitions' => $repetitions,
                    'filler_words_details' => $fillerWordsDetails,
                    'discourse_markers_text' => self::highlightWords($taggedTranscript, $discourseMarkers, 'discourse-marker'),
                    'pause_details_text' => self::highlightWords($taggedTranscript, $pauseDetails, 'pause'),
                    'repetitions_text' => self::highlightWords($taggedTranscript, $repetitions, 'repetition'),
                    'filler_words_details_text' => self::highlightWords($taggedTranscript, $fillerWordsDetails, 'filler'),
                ];
            }
        }

        // Tổng kết tốc độ nói
        $averageSpeechRate = $countSpeechRate > 0 ? round($totalSpeechRate / $countSpeechRate, 2) : 0;
        $minSpeechRate = $minSpeechRate === PHP_INT_MAX ? 0 : $minSpeechRate;
        $maxSpeechRate = $maxSpeechRate === PHP_INT_MIN ? 0 : $maxSpeechRate;

        $speedType = match (true) {
            $averageSpeechRate < 100 => 'slow',
            $averageSpeechRate <= 140 => 'normal',
            default => 'fast',
        };

        // Gắn vào chatData
        $chatData['speed_rate'] = $averageSpeechRate;
        $chatData['speed_type'] = $speedType;

        $chatData['lcat_fluency'] = [
            'connectives' => $totalConnectives,
            'pause' => $totalPauses,
            'filler_words' => $totalFillerWords,
            'repetitions' => $totalRepetitions,
            'detail' => array_values($res)
        ];

        // Trả về nếu cần dùng tiếp
        return [
            'average' => $averageSpeechRate,
            'min' => $minSpeechRate,
            'max' => $maxSpeechRate,
            'type' => $speedType,
            'lcat_detail' => $res,
            'total_connectives' => $totalConnectives,
            'total_pause' => $totalPauses,
            'total_filler_words' => $totalFillerWords,
            'total_repetitions' => $totalRepetitions,
        ];
    }


    public static function highlightWords($text, $items, $tagName)
    {
        if (empty($items)) {
            return null;
        }

        // Sắp xếp ngược để tránh lệch chỉ số khi chèn tag
        usort($items, fn($a, $b) => $b['start_index'] - $a['start_index']);

        foreach ($items as $item) {
            $start = $item['start_index'] ?? null;
            $end = $item['end_index'] ?? null;

            if (!is_int($start) || !is_int($end) || $start >= $end) {
                continue;
            }

            $description = $item['description'] ?? '';
            $before = mb_substr($text, 0, $start);
            $middle = mb_substr($text, $start, $end - $start);
            $after = mb_substr($text, $end);

            $replacement = "<$tagName" . ($description ? " description=\"" . htmlspecialchars($description) . "\"" : "") . ">$middle</$tagName>";
            $text = $before . $replacement . $after;
        }

        return $text;
    }

    public static function extractGrammarAnalysis(&$chatData)
    {
        foreach ($chatData['messages'] as &$message) {
            if (
                $message['role'] !== 'user'
            ) {
                continue;
            }
            $lcatResponse = LcatCustomerLog::find($message['lcat_log_id']);
            if(!$lcatResponse) {
                continue;
            }
            $response = json_decode($lcatResponse->lcat_response, true);
            if (!is_array($response)) continue;

            $grammar = $response['grammar'] ?? [];
            $metrics = $grammar['metrics'] ?? [];
            $feedback = $grammar['feedback'] ?? [];

            $taggedTranscript = $feedback['tagged_transcript'] ?? null;
            $correctedText = $feedback['corrected_text'] ?? null;
            $grammarErrors = $metrics['grammar_errors'] ?? [];
            $feedbackErrors = $feedback['grammar_errors'] ?? [];

            // if (!$taggedTranscript && empty($grammarErrors)) {
            //     continue;
            // }

            // Nếu không có taggedTranscript nhưng có content gốc → gán raw content
            $baseText = $message['content'];

            // Nếu không có taggedTranscript nhưng có lỗi → tự chèn tag highlight
            if (empty($taggedTranscript) && !empty($grammarErrors)) {
                $taggedTranscript = self::highlightWords($baseText, $grammarErrors, 'grammar-mistake');
            }
            $message['lcat_gramma'] = [
                'mistake_gramma' => array_column($grammarErrors, 'mistake'),
                'correct_gramma' => array_column($feedbackErrors, 'correction'),
                'corrected_text' => $correctedText,
                'tagged_transcript' => $taggedTranscript,
                'grammar_highlight_text' => $taggedTranscript,
                'grammar_score' => $grammar['overall_score'] ?? null,
                'mistake_count' => $metrics['mistake_count'] ?? null,
                'grammatical_complexity' => $metrics['grammatical_complexity'] ?? null,
            ];
        }

        unset($message); // cleanup reference
    }

}
