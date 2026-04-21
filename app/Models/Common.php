<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use \OpenAI;
use App\Models\Question;
use Illuminate\Support\Facades\Log;
<<<<<<< HEAD
use Illuminate\Support\Facades\Auth;
=======
use Illuminate\Support\Facades\Storage;
>>>>>>> production

class Common extends Model
{
    //LMS
    public static function execute_curl($url, $data = false, $contentType = false, $token = false, $method)
    {
        $ch = curl_init();
        $headers = array();
        if ($contentType) {
            $headers[] = $contentType;
        }
        if ($token) {
            $headers[] = $token;
        }
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);      
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);  
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        if (!empty($data)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        if (curl_errno($ch)) {
            echo 'Error: ' . curl_error($ch);
        }
        curl_close($ch);
        return $response;
    }

<<<<<<< HEAD
    public static function core_course_get_courses()
    {
        $method = 'GET';
        $contentType = "Content-Type: application/json";
        $url = config('services.lms.URL_API_LMS') . 'core_course_get_courses';
        return json_decode(self::execute_curl($url, false, $contentType, false, $method), true);
    }


    public static function core_course_create_courses($courseName, $courseCode, $courseCategory, $courseVisible)
=======
    public static function callCms($dataResponseChat, $questionId, $partNumber, $checkData = null)
>>>>>>> production
    {
        $data = [
            'courses[0][fullname]' => $courseName,
            'courses[0][shortname]' => $courseName,
            'courses[0][categoryid]' => $courseCategory,
            'courses[0][idnumber]' => $courseCode,
            // 'courses[0][summary]' => $courseSummary, // Nội dung CKEditor đã được mã hóa
            'courses[0][visible]' => $courseVisible,
            // 'courses[0][format]' => $courseFormat,
            'courses[0][enablecompletion]' => 1, 
        ];
<<<<<<< HEAD

        // Thêm courseformatoptions nếu có
        // if (!empty($courseFormatOptions)) {
        //     foreach ($courseFormatOptions as $index => $option) {
        //         $data["courses[0][courseformatoptions][$index][name]"] = $option['name'];
        //         $data["courses[0][courseformatoptions][$index][value]"] = $option['value'];
        //     }
        // }

        // Gửi dữ liệu qua POST
        $method = 'POST';
        $url = config('services.lms.URL_API_LMS') . 'core_course_create_courses';
        // var_dump(self::execute_curl($url, $data, false, false, $method));die;
        $response = json_decode(self::execute_curl($url, $data, false, false, $method), true);
        return $response;
=======
        $data_string = json_encode($data, true);
        $data_string = trim($data_string, '"');
        $curl = curl_init('https://apiems.ieltscheckmate.edu.vn/hook/resultWritingTask2');
        curl_setopt($curl, CURLOPT_CUSTOMREQUEST, "POST");
        curl_setopt($curl, CURLOPT_POSTFIELDS, $data_string);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);  
        curl_setopt($curl, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/json',
            'x-api-key: d84c814c155bed7147115b5ec91c28246460cd8998ea6e57e89896362c164491',
            'Content-Length: ' . strlen($data_string))
        );
        $result = curl_exec($curl);
        curl_close($curl);
        if(empty($result)) {
            $check = 'false';
        } else {
            $check = 'true';
        }
        Log::info('task2 Part ' . $partNumber . ' of question_id: ' . $questionId . ' have status is ' . $check . '  and url: https://apiems.ieltscheckmate.edu.vn/hook/resultWritingTask2');
>>>>>>> production
    }

    public static function local_custom_service_create_activity_quiz($courseId, $name, $section)
    {
<<<<<<< HEAD
        $name = str_replace(' ', '%20', $name);
        $url = config('services.lms.URL_API_LMS') . 'local_custom_service_create_activity_quiz' . '&courseid=' . $courseId . '&name=' . $name . '&section=' . $section;
        // if(!empty($completioncmid)){
        //     $url .= '&completioncmid=' . $completioncmid;
        // }
        $method = 'POST';
        $response = json_decode(self::execute_curl($url, false, false, false, $method), true);
        return $response;
    }

    public static function local_custom_service_update_activity_quiz($dataRequest)
    {
        $quizName = str_replace(' ', '%20', $dataRequest['quiz_name']);

        $sectionIdMoodle = ApiMoodle::where('id', $dataRequest['quiz_section'])->where('moodle_type', 'section')->first();

        $activityIdMoodle = ApiMoodle::where('id', $dataRequest['activity_id'])->where('moodle_type', 'quiz')->first();

        $courseIdMoodle = ApiMoodle::where('id', $dataRequest['course_id'])->where('moodle_type', 'course')->first();

        $sectionData = self::local_custom_service_get_sections($courseIdMoodle->moodle_id);

        $arr = [
            'sections' => [],
        ];

        if (!isset($sectionData['errorcode'])) {
            foreach ($sectionData as $section) {
                if (isset($section['id']) && $section['id'] == $sectionIdMoodle->moodle_id) {
                    $arr['sections'] = $section;
                    break;
                }
            }
        }

        // $cmid = 108;
        // $fields[0][name] = 'tesst quiz 11';
        // $fields[0][intro] = 'desc';
        // $fields[0][timelimit] = 0;
        // $fields[0][timeopen] = 0;
        // $fields[0][timeclose] = 0;
        // $fields[0][attempts] = 2;
        // $fields[0][grademethod] = 1;
        // $fields[0][shufflequestions] = 0;
        // $fields[0][questionsperpage] = 1;
        // $fields[0][section] = 1;
        // $fields[0][visible] = 1;
        // $fields[0][grade] = 10;
        // $fields[0][sumgrades] = 10;
        // $fields[0][preferredbehaviour] = 'adaptive';
        // $fields[0][attemptimmediately] = 1;
        // $fields[0][correctnessimmediately] = 1;
        // $fields[0][marksimmediately] = 1;
        // $fields[0][generalfeedbackimmediately] = 1;
        // $fields[0][rightanswerimmediately] = 1;
        // $fields[0][availability][completioncmid][0] = 110;
        // $fields[0][availability][completioncmid][1] = 114;
        // $fields[0][completion] = 2;
        // $fields[0][completionview] = 1;
        // $fields[0][completionexpected] = 1731812580;
        $completionview = $dataRequest['completionview'];
        $completionpassgrade = $dataRequest['completionpass'];
        $completionminattempts = $dataRequest['completionminattempts'];
        if(empty($dataRequest['completion'])){
            $completionView = 0;
            $completionpassgrade = 0;
            $completionminattempts = 0;
        }

        $data = [
            'cmid' => $activityIdMoodle->moodle_id,
            'fields[0][name]' => $dataRequest['quiz_name'],
            // 'fields[0][intro]' => $dataRequest['quiz_name'],
            // 'fields[0][timelimit]' => $dataRequest['quiz_name'],
            // 'fields[0][timeopen]' => $dataRequest['quiz_name'],
            // 'fields[0][timeclose]' => $dataRequest['quiz_name'],
            'fields[0][attempts]' => $dataRequest['attempts'],
            'fields[0][grademethod]' => $dataRequest['grademethod'],
            'fields[0][shufflequestions]' => $dataRequest['shuffleanswers'] ?? 0,
            // 'fields[0][questionsperpage]' => $dataRequest['quiz_name'],
            'fields[0][section]' => $arr['sections']['sectionnum'],
            'fields[0][visible]' => $dataRequest['quiz_visible'],
            'fields[0][grade]' => intval($dataRequest['gradeQuiz']),
            'fields[0][gradepass]' => intval($dataRequest['gradePass']),
            // 'fields[0][sumgrades]' => $dataRequest['quiz_name'],
            'fields[0][preferredbehaviour]' => $dataRequest['preferredbehaviour'],
            'fields[0][attemptimmediately]' => $dataRequest['attemptimmediatelyopen'] ?? 0,
            'fields[0][correctnessimmediately]' => $dataRequest['correctnessimmediatelyopen'] ?? 0,
            'fields[0][marksimmediately]' => $dataRequest['marksimmediatelyopen'] ?? 0,
            'fields[0][generalfeedbackimmediately]' => $dataRequest['generalfeedbackimmediatelyopen'] ?? 0,
            'fields[0][rightanswerimmediately]' => $dataRequest['rightanswerimmediatelyopen'] ?? 0, 
            'fields[0][completion]' => $dataRequest['completion'], 
            'fields[0][completionview]' => $completionview, 
            // 'fields[0][completionexpected]' => $dataRequest['completionpass'], 
            'fields[0][completionpassgrade]' => $completionpassgrade,
            'fields[0][completionminattempts]' => $completionminattempts,
        ];

        if (!empty($dataRequest['availability_item'])) {
            $availability_item = explode(',', $dataRequest['availability_item']);  // Tách chuỗi thành mảng
            $index = 0;  // Chỉ mục cho các phần tử availability_item
        
            foreach ($availability_item as $item) {
                $data["fields[0][availability][completioncmid][$index]"] = $item;
                $index++;
            }
        }

        // dd($data);
        // Gửi dữ liệu qua POST
        $method = 'POST';
        $url = config('services.lms.URL_API_LMS') . 'local_custom_service_update_activity_quiz';
        $response = json_decode(self::execute_curl($url, $data, false, false, $method), true);
        return $response;
    }

    public static function convertDateToBigInt($dateTime){
        $date = new \DateTime($dateTime);
        $timestamp = $date->getTimestamp();
        return $timestamp;
    }

    public static function local_custom_service_update_activity_url($dataRequest)
    {
        $sectionIdMoodle = ApiMoodle::where('id', $dataRequest['url_section'])->where('moodle_type', 'section')->first();

        $activityIdMoodle = ApiMoodle::where('id', $dataRequest['activity_id'])->where('moodle_type', 'url')->first();

        $courseIdMoodle = ApiMoodle::where('id', $dataRequest['course_id'])->where('moodle_type', 'course')->first();

        $sectionData = self::local_custom_service_get_sections($courseIdMoodle->moodle_id);
        
        $arr = [
            'sections' => [],
        ];

        if (!isset($sectionData['errorcode'])) {
            foreach ($sectionData as $section) {
                if (isset($section['id']) && $section['id'] == $sectionIdMoodle->moodle_id) {
                    $arr['sections'] = $section;
                    break;
                }
            }
        }

        $completionexpected = 0;

        if($dataRequest['completionexpected'] == 1){
            $completionexpected = self::convertDateToBigInt($dataRequest['completionexpected_date'] . $dataRequest['completionexpected_starthour'] . $dataRequest['completionexpected_startminute']);
        }

        $completionview = $dataRequest['completionview'];
        if(empty($dataRequest['completion'])){
            $completionview = 0;
        }

        $data = [
            'cmid' => $activityIdMoodle->moodle_id,
            'fields[0][name]' => $dataRequest['url_name'],
            'fields[0][intro]' => $dataRequest['url_intro'],
            'fields[0][section]' => $arr['sections']['sectionnum'],
            'fields[0][visible]' => $dataRequest['url_visible'],
            'fields[0][completion]' => $dataRequest['completion'],
            'fields[0][completionview]' => $completionview,
            'fields[0][completionexpected]' => $completionexpected,
            'fields[0][introformat]' => 1,
            'fields[0][externalurl]' => $dataRequest['externalurl'],
            'fields[0][display]' => $dataRequest['url_display'],
            'fields[0][showdescription]' => $dataRequest['url_printintro'],
        ];

        if (!empty($dataRequest['availability_item'])) {
            $availability_item = explode(',', $dataRequest['availability_item']);  // Tách chuỗi thành mảng
            $index = 0;  // Chỉ mục cho các phần tử availability_item
        
            foreach ($availability_item as $item) {
                $data["fields[0][availability][completioncmid][$index]"] = $item;
                $index++;
            }
        }

        // dd($data);

        // Gửi dữ liệu qua POST
        $method = 'POST';
        $url = config('services.lms.URL_API_LMS') . 'local_custom_service_update_activity_url';
        $response = json_decode(self::execute_curl($url, $data, false, false, $method), true);
        return $response;
=======
        $partInfo = self::getPartInfo($partNumber);
        $errorJson = $dataResponseChat;
        $dataResponseChat = json_decode($dataResponseChat,true);
        // if (json_last_error() === JSON_ERROR_NONE) {
        $data = [
            'question_id' => $questionId,
            'part_number' => $partNumber,
            'part_info' => $partInfo,
            'data' => $dataResponseChat
        ];
        $data_string = json_encode($data, true);
        $data_string = trim($data_string, '"');
        $curl = curl_init('https://apiems.ieltscheckmate.edu.vn/hook/resultWritingTask1');
        
        curl_setopt($curl, CURLOPT_CUSTOMREQUEST, "POST");
        curl_setopt($curl, CURLOPT_POSTFIELDS, $data_string);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);  
        curl_setopt($curl, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/json',
            'x-api-key: d84c814c155bed7147115b5ec91c28246460cd8998ea6e57e89896362c164491',
            'Content-Length: ' . strlen($data_string))
        );
        $result = curl_exec($curl);
        if(empty($result)) {
            $check = 'false';
        } else {
            $check = 'true';
        }
        curl_close($curl);
        
        Log::info('task1 Part ' . $partNumber . ' of question_id: ' . $questionId . ' have status is ' . $check . ' and urlapi = https://apiems.ieltscheckmate.edu.vn/hook/resultWritingTask2');
    }

    public static function getSystemPromptCommonTask1()
    {
        return " Provide the score for each criterion and explain with accompanying examples why the score is as it is.Then offer suggestions for improving the scores for each criterion. After that give overall score is the rounded average of the scores of the graded criteria according to the IELTS scoring rounding rule and explain in 4 to 5 sentences for overall why this overall score is not in a lower band nearest or a higher band nearest. Reponse is json format structured as: \n criteria: \n - criteria_name is name criteria \n score_criteria is score \n -explain is explain \n -accompanying_examples is accompanying examples\n -improvement_suggestions is improvement suggestions \n and\n overall: \n -overall_score is overall score \n -belower_score is score nearest band lower \n -reason_not_belower_score is reason why the score is not in a lower band \n -higher_score is nearest band higher \n -reason_not_higher_score is reason why the score is not in a higher band";
    }

    public static function getSystemPromptCommon1()
    {

        return " Provide the score for each criterion and explain with accompanying examples why the score is as it is.Then offer suggestions for improving the scores for each criterion. After that give overall score is the rounded average of the scores of the graded criteria according to the IELTS scoring rounding rule and explain in 4 to 5 sentences for overall why this overall score is not in a lower band nearest or a higher band nearest. Reponse is json format structured as: \n criteria: \n - criteria_name is name criteria \n score_criteria is score \n -explain is explain \n -accompanying_examples is accompanying examples\n -improvement_suggestions is improvement suggestions \n and\n overall: \n -overall_score is overall score \n -belower_score is score nearest band lower \n -reason_not_belower_score is reason why the score is not in a lower band \n -higher_score is nearest band higher \n -reason_not_higher_score is reason why the score is not in a higher band.\n Make sure the output data is structured in JSON according to the specified format, and that each section contains content"; 
    }

    public static function getSystemPromptCommon(string $topic, string $lang = 'en'): string
    {
        if ($lang === 'vi') {
            return <<<EOD
            Bạn là một giáo viên luyện thi IELTS thân thiện và hôm nay bạn đang rất vui.

            Đây là đề bài IELTS Writing Task 2:
            $topic

            Hãy thực hiện đánh giá bài viết với các yêu cầu sau:

            **1. Chấm điểm từng tiêu chí:**
            - Đưa ra điểm số cho từng tiêu chí.
            - Giải thích vì sao bài viết đạt điểm đó.
            - Đưa ra ví dụ minh họa phù hợp.
            - Gợi ý cách cải thiện điểm số cho từng tiêu chí.

            **2. Tính điểm tổng quan:**
            - Điểm tổng là trung bình làm tròn theo quy tắc của IELTS.
            - Viết 4–5 câu giải thích lý do:
            - Tại sao điểm không bị xếp vào band thấp hơn gần nhất (belower_score).
            - Tại sao điểm chưa được xếp vào band cao hơn gần nhất (higher_score).

            **3. Định dạng phản hồi yêu cầu (JSON):**
            Trả về một object JSON theo cấu trúc sau:
            {
            "criteria": [
                {
                "criteria_name": "...",
                "score_criteria": ...,
                "explain": "...",
                "accompanying_examples": "...",
                "improvement_suggestions": "..."
                }
            ],
            "overall": {
                "overall_score": ...,
                "belower_score": ...,
                "reason_not_belower_score": "...",
                "higher_score": ...,
                "reason_not_higher_score": "..."
            }
            }

            Hãy đảm bảo toàn bộ nội dung phản hồi đều bằng tiếng Việt và tuân thủ đúng định dạng JSON trên.
            EOD;
        }

        return <<<EOD
            You are a friendly IELTS preparation teacher and today you are very happy.

            Here is the IELTS Writing Task 2 prompt:
            $topic

            Please assess the essay with the following instructions:

            **1. Provide the score for each criterion:**
            - Score each criterion clearly.
            - Explain the reason for the score.
            - Include accompanying examples that support the explanation.
            - Suggest ways to improve each criterion's score.

            **2. Calculate the overall score:**
            - The overall score should be the rounded average of all criteria scores,
            following IELTS band rounding rules.
            - Write 4 to 5 sentences explaining:
            - Why the essay was not placed in the lower nearest band (belower_score).
            - Why it has not yet reached the higher nearest band (higher_score).

            **3. Response must be in this JSON format:**
            Return a JSON object structured like this:
            {
            "criteria": [
                {
                "criteria_name": "...",
                "score_criteria": ...,
                "explain": "...",
                "accompanying_examples": "...",
                "improvement_suggestions": "..."
                }
            ],
            "overall": {
                "overall_score": ...,
                "belower_score": ...,
                "reason_not_belower_score": "...",
                "higher_score": ...,
                "reason_not_higher_score": "..."
            }
            }

            Make sure the output is in English and strictly follows the JSON format,
            with meaningful content in each field.
            EOD;
>>>>>>> production
    }

    public static function core_course_get_contents($courseId)
    {
<<<<<<< HEAD
        $url = config('services.lms.URL_API_LMS') . 'core_course_get_contents' . '&courseid=' . $courseId;
        $method = 'GET';
        $response = json_decode(self::execute_curl($url, false, false, false, $method), true);
        return $response;
    }
        
    public static function local_custom_service_get_sections($courseId)
    {
        $url = config('services.lms.URL_API_LMS') . 'local_custom_service_get_sections' . '&courseid=' . $courseId;
        $method = 'GET';
        $response = json_decode(self::execute_curl($url, false, false, false, $method), true);
        return $response;
    }

    public static function core_course_get_course_module($cmid)
    {
        $url = config('services.lms.URL_API_LMS') . 'core_course_get_course_module' . '&cmid=' . $cmid;
        $method = 'GET';
        $response = json_decode(self::execute_curl($url, false, false, false, $method), true);
        return $response;
    }

    public static function local_custom_service_update_sections($sectionNum, $name, $summary, $visible, $courseid)
    {
        // $summary = htmlspecialchars($summary, ENT_QUOTES, 'UTF-8');
        $summary = base64_encode($summary);
        $dataJson = [
            'courseid' => (int)$courseid,
            'sections' => [
                [
                    'type' => 'num',
                    'section' => (int)$sectionNum,
                    'name' => $name,
                    'summary' => $summary,
                    'visible' => (int)$visible
                ]
            ]
        ];
        $jsonEncoded = json_encode($dataJson, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $data = base64_encode($jsonEncoded);
        $url = config('services.lms.URL_API_LMS') . 'local_custom_service_update_sections' . '&jsonRequest=' . $data;
        $method = 'POST';
        $response = json_decode(self::execute_curl($url, false, false, false, $method), true);
        return $response;
=======
        $yourApiKey = getenv('OPENAI_API_KEY');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');
        $lang = $jsonData['lang'] ?? 'en';
        $system_prompt = Question::criterionCoherenceCohesion($jsonData['topic'], $lang);
        $chat = $client->chat()->create([
            'model' => $model,
           'response_format'=>["type"=>"json_object"],
           'messages' => [
                [
                    "role" => "system",
                   "content" => $system_prompt
               ],
               [
                   "role" => "user",
                   "content" => ($lang === 'vi'
                        ? "Đây là bài luận IELTS Writing Task 2 của tôi:\n"
                        : "This is my IELTS Writing Task 2 essay:\n"
                    ) . $jsonData['question']

               ],
            ],
           'temperature' => 0,
           'max_tokens' => 1500
        ]);
        return $chat;
>>>>>>> production
    }

    public static function getCourseMoodleById($courseId)
    {
<<<<<<< HEAD
        $url = config('services.lms.URL_API_LMS') . 'core_course_get_courses' . '&options[ids][0]=' . $courseId;
        $method = 'GET';
        $response = json_decode(self::execute_curl($url, false, false, false, $method), true);
        return $response;
=======
        $yourApiKey = getenv('OPENAI_API_KEY');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');
        $lang = $jsonData['lang'] ?? 'en';
        $system_prompt = Question::criterionLexicalResource($jsonData['topic'], $lang);
        $chat = $client->chat()->create([
            'model' => $model,
            'response_format' => ["type" => "json_object"],
            'messages' => [
                [
                    "role" => "system",
                    "content" => $system_prompt
                ],
                [
                    "role" => "user",
                    "content" => ($lang === 'vi'
                        ? "Đây là bài luận IELTS Writing Task 2 của tôi:\n"
                        : "This is my IELTS Writing Task 2 essay:\n"
                    ) . $jsonData['question']
                ],
            ],
            'temperature' => 0,
            'max_tokens' => 1000
        ]);
        return $chat;
>>>>>>> production
    }

    public static function core_course_get_courses_by_field($courseId)
    {
<<<<<<< HEAD
        $url = config('services.lms.URL_API_LMS') . 'core_course_get_courses_by_field' . '&field=id&value=' . $courseId;
        $method = 'GET';
        $response = json_decode(self::execute_curl($url, false, false, false, $method), true);
        return $response;
=======
        $yourApiKey = getenv('OPENAI_API_KEY');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');
        $question = $jsonData['question'];
        $topic = $jsonData['topic'];
        $lang = $jsonData['lang'] ?? 'en';
        $system_prompt = Question::criterionTaskResponse($jsonData['topic'], $lang);
        $chat = $client->chat()->create([
            'model' => $model,
           'response_format'=>["type"=>"json_object"],
           'messages' => [
                [
                   "role" => "system",
                   "content" => $system_prompt
               ],
               [
                   "role" => "user",
                   "content" => ($lang === 'vi'
                        ? "Đây là bài luận IELTS Writing Task 2 của tôi:\n"
                        : "This is my IELTS Writing Task 2 essay:\n"
                    ) . $jsonData['question']
               ],
            ],
           'temperature' => 0,
           'max_tokens' => 1000
        ]);
        return $chat;
>>>>>>> production
    }

    public static function core_course_update_courses($data)
    {
<<<<<<< HEAD
        // $data = [
        //     'courses[0][id]' => $data['course_id'],
        //     'courses[0][fullname]' => $data['fullname'],
        //     'courses[0][shortname]' => $data['fullname'],
        //     'courses[0][categoryid]' => $data['categoryid'],
        //     'courses[0][summary]' => $data['summary'],
        //     'courses[0][visible]' => $data['visible'],
        //     'courses[0][format]' => $data['courseFormat'],
        // ];
        $filteredData = []; // Mảng lưu các giá trị có dữ liệu để gửi đi
    
        if (!empty($data['id'])) {
            $filteredData['courses[0][id]'] = $data['id'];
        }
        if (!empty($data['fullname'])) {
            $filteredData['courses[0][fullname]'] = $data['fullname'];
        }
        if (!empty($data['shortname'])) {
            $filteredData['courses[0][shortname]'] = $data['shortname'];
        }
        if (!empty($data['categoryid'])) {
            $filteredData['courses[0][categoryid]'] = $data['categoryid'];
        }
        if (!empty($data['idnumber'])) {
            $filteredData['courses[0][idnumber]'] = $data['idnumber'];
        }
        if (!empty($data['summary'])) {
            $filteredData['courses[0][summary]'] = $data['summary'];
        }
        if (!empty($data['visible'])) {
            $filteredData['courses[0][visible]'] = $data['visible'];
        }
        if (!empty($data['startdate'])) {
            $filteredData['courses[0][startdate]'] = $data['startdate'];
        }
        if (!empty($data['enddate'])) {
            $filteredData['courses[0][enddate]'] = $data['enddate'];
        }
        if (!empty($data['lang'])) {
            $filteredData['courses[0][lang]'] = $data['lang'];
        }
        if (!empty($data['format'])) {
            $filteredData['courses[0][format]'] = $data['format'];
        }
        if (!empty($data['maxbytes'])) {
            $filteredData['courses[0][maxbytes]'] = $data['maxbytes'];
        }

        // Gửi dữ liệu qua POST
        $method = 'POST';
        $url = config('services.lms.URL_API_LMS') . 'core_course_update_courses';
        $response = json_decode(self::execute_curl($url, $filteredData, false, false, $method), true);
        return $response;
=======
        $yourApiKey = getenv('OPENAI_API_KEY');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');
        $lang = $jsonData['lang'] ?? 'en';
        $system_prompt = Question::criterionGramma($jsonData['topic'], $lang);

        $chat = $client->chat()->create([
            'model' => $model,
           'response_format'=>["type"=>"json_object"],
           'messages' => [
                [
                   "role" => "system",
                   "content" => $system_prompt
               ],
               [
                   "role" => "user",
                   "content" => ($lang === 'vi'
                        ? "Đây là bài luận IELTS Writing Task 2 của tôi:\n"
                        : "This is my IELTS Writing Task 2 essay:\n"
                    ) . $jsonData['question']
               ],
            ],
           'temperature' => 0,
           'max_tokens' => 1000
        ]);
        return $chat;
    }

    public static function task2IdentifyErrors($jsonData)
    {
        $yourApiKey = getenv('OPENAI_API_KEY');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');
        $question = $jsonData['question'];
        $lang = $jsonData['lang'] ?? 'en';
        $system_prompt = Question::task2IdentifyErrorsPrompt($jsonData['topic'], $lang);
        $chat = $client->chat()->create([
            'model' => $model,
           'response_format'=>["type"=>"json_object"],
           'messages' => [
                [
                    "role" => "system",
                    "content"=> $system_prompt
                ],
                [
                    "role" => "user",
                    "content" => $lang === 'vi'
                ? "Đây là bài viết của tôi cho đề bài trên:\n" . $question
                : "This is my IELTS Writing Task 2 essay:\n" . $question
                ],

            ],
           'temperature' => 0,
           'max_tokens' => 2048
        ]);

        return $chat;
    }

    public static function responseIntroduction($jsonData)
    {
        $yourApiKey = getenv('OPENAI_API_KEY');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');
        $lang = $jsonData['lang'] ?? 'en';
        $system_prompt = Question::introduction($jsonData['topic'], $lang);

        $chat = $client->chat()->create([
            'model' => $model,
            'response_format'=>["type"=>"json_object"],
            'messages' => [
                [
                   "role" => "system",
                   "content" => $system_prompt
               ],
               [
                   "role" => "user",
                   "content" => ($lang === 'vi'
                        ? "Đây là bài luận IELTS Writing Task 2 của tôi:\n"
                        : "This is my IELTS Writing Task 2 essay:\n"
                    ) . $jsonData['question']
               ],
            ],
           'temperature' => 0,
           'max_tokens' => 1000
        ]);
        return $chat;
    }

    public static function responseTopicSentence($jsonData)
    {
        $yourApiKey = getenv('OPENAI_API_KEY');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');
        $question = $jsonData['question'];
        $lang = $jsonData['lang'] ?? 'en';
        $system_prompt = Question::topicSentenceAnalysisPrompt($jsonData['topic'], $lang);
        $chat = $client->chat()->create([
            'model' => $model,
           'response_format'=>["type"=>"json_object"],
           'messages' => [
               [
                   "role" => "system",
                   "content" => $system_prompt
               ],
               [
                   "role" => "user",
                   "content" => $lang === 'vi'
                ? "Đây là bài viết của tôi:\n" . $question
                : "This is my IELTS Writing Task 2 essay:\n" . $question
               ],

            ],
           'temperature' => 0,
           'max_tokens' => 1000
        ]);

        return $chat;
    }

    public static function responseConclusion($jsonData)
    {
        $yourApiKey = getenv('OPENAI_API_KEY');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');
        $question = $jsonData['question'];
        $lang = $jsonData['lang'] ?? 'en';
        $system_prompt = Question::conclusionPrompt($jsonData['topic'], $lang);

        $chat = $client->chat()->create([
            'model' => $model,
           'response_format'=>["type"=>"json_object"],
           'messages' => [
               [
                   "role" => "system",
                   "content" => $system_prompt
               ],
               [
                   "role" => "user",
                   "content" => ($lang === 'vi'
                        ? "Đây là bài luận IELTS Writing Task 2 của tôi:\n"
                        : "This is my IELTS Writing Task 2 essay:\n"
                    ) . $jsonData['question']
               ],

            ],
           'temperature' => 0,
           'max_tokens' => 2000
        ]);
        return $chat;
    }
    //end task 2

    //start task 1
    public static function task1IdentifyErrors($jsonData)
    {
        $yourApiKey = getenv('OPENAI_API_KEY');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');
        $question = $jsonData['question'];
        $topic = $jsonData['topic'];
        $lang = $jsonData['lang'] ?? 'en';
        $system_prompt = Question::identifyTask1ErrorsPrompt($lang);

        $chat = $client->chat()->create([
            'model' => $model,
            'response_format'=>["type"=>"json_object"],
            'messages' => [
                [
                    "role" => "system",
                    "content" => $system_prompt
                ],
                [
                    "role" => "user",
                    "content" => ($lang === 'vi'
                        ? "Đây là bài luận IELTS Writing Task 1 của tôi:\n"
                        : "This is my IELTS Writing Task 1 essay:\n"
                    ) . $jsonData['question']
                ],
            ],
           'temperature' => 0,
           'max_tokens' => 2048
        ]);

        return $chat;
    }

    public static function task1BandLexicalResource($jsonData, $messageTopic = null)
    {
        $yourApiKey = getenv('OPENAI_API_KEY');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');
        $question = $jsonData['question'];
        $topic = $jsonData['topic'];
        if(!$messageTopic) {
            $messageTopic = $topic;
        }
        $lang = $jsonData['lang'] ?? 'en';
        $system_prompt = Question::task1LexicalResource($lang);
        $chat = $client->chat()->create([
            'model' => $model,
           'response_format'=>["type"=>"json_object"],
           'messages' => [
                [
                   "role" => "system",
                   "content" => "You are a friendly IELTS preparation teacher and today you are very happy.This is the prompt for the IELTS Writing Task 1 essay:\n" . $messageTopic . "\n" . "Based on the prompt and the content of the chart, please grade the Lexical resource of my IELTS Writing Task 1 essay based on the following criteria:\n" . $system_prompt 
               ],
               [
                   "role" => "user",
                   "content" => ($lang === 'vi'
                        ? "Đây là bài luận IELTS Writing Task 1 của tôi:\n"
                        : "This is my IELTS Writing Task 1 essay:\n"
                    ) . $jsonData['question']
               ],
            ],
           'temperature' => 0,
           'max_tokens' => 1000
        ]);
        return $chat;
>>>>>>> production
    }

    public static function local_custom_service_create_sections($courseId, $number)
    {
<<<<<<< HEAD
        $url = config('services.lms.URL_API_LMS') . 'local_custom_service_create_sections' . '&courseid=' . $courseId . '&position=0&number=' . $number;
        $method = 'POST';
        $response = json_decode(self::execute_curl($url, false, false, false, $method), true);
        return $response;
    }

    public static function uploadImageCourse($courseid, $filecontent, $filename){
        $dataJson =  [
            'courseid' => $courseid,
            'filecontent' => $filecontent,
            'filename' => $filename,
        ];
    
        $method = 'POST';
        $contentType = "content-type: multipart/form-data";
        $url = config('services.lms.URL_API_LMS') . 'local_custom_service_add_image_course';
        return json_decode(self::execute_curl($url, $dataJson, $contentType, false, $method),true);
    }

    public static function local_custom_service_update_activity_resource($dataRequest)
    {
        $sectionIdMoodle = ApiMoodle::where('id', $dataRequest['resource_section'])->where('moodle_type', 'section')->first();

        $activityIdMoodle = ApiMoodle::where('id', $dataRequest['activity_id'])->where('moodle_type', 'resource')->first();

        $courseIdMoodle = ApiMoodle::where('id', $dataRequest['course_id'])->where('moodle_type', 'course')->first();

        $sectionData = self::local_custom_service_get_sections($courseIdMoodle->moodle_id);
        
        $arr = [
            'sections' => [],
        ];

        if (!isset($sectionData['errorcode'])) {
            foreach ($sectionData as $section) {
                if (isset($section['id']) && $section['id'] == $sectionIdMoodle->moodle_id) {
                    $arr['sections'] = $section;
                    break;
                }
            }
        }

        $completionview = $dataRequest['completionview'];
        if(empty($dataRequest['completion'])){
            $completionview = 0;
        }

        $data = [
            'cmid' => $activityIdMoodle->moodle_id,
            'fields[0][name]' => $dataRequest['resource_name'],
            'fields[0][intro]' => $dataRequest['resource_intro'],
            'fields[0][section]' => $arr['sections']['sectionnum'],
            'fields[0][visible]' => $dataRequest['resource_visible'],
            'fields[0][completion]' => $dataRequest['completion'],
            'fields[0][completionview]' => $completionview,
            'fields[0][completionexpected]' => 0,
            'fields[0][introformat]' => 1,
            'fields[0][display]' => 0,
            'fields[0][showdescription]' => 0,
        ];

        if (!empty($dataRequest['availability_item'])) {
            $availability_item = explode(',', $dataRequest['availability_item']);  // Tách chuỗi thành mảng
            $index = 0;  // Chỉ mục cho các phần tử availability_item
        
            foreach ($availability_item as $item) {
                $data["fields[0][availability][completioncmid][$index]"] = $item;
                $index++;
            }
        }

        // $dataUploaded = [
        //     'cmid' => $activityIdMoodle->moodle_id,
        // ];

        // if ($dataRequest->hasFile('files')) {
        //     $files = $dataRequest->file('files');
        //     $index = 0;
        //     foreach ($files as $file) {
        //         $fileNameUpload = $file->getClientOriginalName();
        //         $fileContent = base64_encode(file_get_contents($file->getPathname()));

        //         $dataUploaded["files[$index][filename]"] = $fileNameUpload;
        //         $dataUploaded["files[$index][filecontent]"] = $fileContent;
        //         $index++;
        //     }
        // }

        // $upload = self::uploadFileActivityResource($dataUploaded);
        
        // Gửi dữ liệu qua POST
        $method = 'POST';
        $url = config('services.lms.URL_API_LMS') . 'local_custom_service_update_activity_resource';
        $response = json_decode(self::execute_curl($url, $data, false, false, $method), true);
        return $response;
    }

    public static function local_custom_service_update_activity_assign($dataRequest)
    {
        $sectionIdMoodle = ApiMoodle::where('id', $dataRequest['assign_section'])->where('moodle_type', 'section')->first();

        $activityIdMoodle = ApiMoodle::where('id', $dataRequest['activity_id'])->where('moodle_type', 'assign')->first();

        $courseIdMoodle = ApiMoodle::where('id', $dataRequest['course_id'])->where('moodle_type', 'course')->first();

        $sectionData = self::local_custom_service_get_sections($courseIdMoodle->moodle_id);
        
        $arr = [
            'sections' => [],
        ];

        if (!isset($sectionData['errorcode'])) {
            foreach ($sectionData as $section) {
                if (isset($section['id']) && $section['id'] == $sectionIdMoodle->moodle_id) {
                    $arr['sections'] = $section;
                    break;
                }
            }
        }

        $completionview = $dataRequest['completionview'];
        $completionsubmit = $dataRequest['completionsubmit'];
        $completionpassgrade = $dataRequest['completionusegrade'];

        if(empty($dataRequest['completion'])){
            $completionview = 0;
            $completionsubmit = 0;
            $completionpassgrade = 0;
        }

        $data = [
            'cmid' => $activityIdMoodle->moodle_id,
            'fields[0][name]' => $dataRequest['assign_name'],
            'fields[0][intro]' => $dataRequest['assign_intro'],
            'fields[0][section]' => $arr['sections']['sectionnum'],
            'fields[0][visible]' => intval($dataRequest['assign_visible']),
            'fields[0][completion]' => intval($dataRequest['completion']),
            'fields[0][completionview]' => intval($completionview),
            'fields[0][completionsubmit]' => intval($completionsubmit),
            'fields[0][introformat]' => 1,
            'fields[0][display]' => 0,
            'fields[0][showdescription]' => 0,
            'fields[0][grade]' => intval($dataRequest['assign_grade']),
            'fields[0][gradepass]' => intval($dataRequest['gradePass']),
            'fields[0][completionpassgrade]' => intval($completionpassgrade),
            'fields[0][assignsubmissiononlinetextenabled]' => intval($dataRequest['assignsubmission_onlinetext']),
            'fields[0][assignsubmissionfileenabled]' => intval($dataRequest['assignsubmission_file']),
            'fields[0][assignsubmissionfilefiletypes]' => $dataRequest['assignsubmission_file_filetypes'],
            'fields[0][courseid]' => $courseIdMoodle->moodle_id,
        ];

        if (!empty($dataRequest['availability_item'])) {
            $availability_item = explode(',', $dataRequest['availability_item']);  // Tách chuỗi thành mảng
            $index = 0;  // Chỉ mục cho các phần tử availability_item
        
            foreach ($availability_item as $item) {
                $data["fields[0][availability][completioncmid][$index]"] = $item;
                $index++;
            }
        }
        // dd($data);
        // Gửi dữ liệu qua POST
        $method = 'POST';
        $url = config('services.lms.URL_API_LMS') . 'local_custom_service_update_activity_assign';
        $response = json_decode(self::execute_curl($url, $data, false, false, $method), true);
        return $response;
    }

    public static function uploadFileActivityResource($dataJson){
        $method = 'POST';
        $contentType = "content-type: multipart/form-data";
        $url = config('services.lms.URL_API_LMS') . 'local_custom_service_add_file_resource';
        return json_decode(self::execute_curl($url, $dataJson, $contentType, false, $method),true);
    }

    public static function core_course_create_categories($categoriName, $categoriParent = 0, $categoryCode)
    {
        $url = config('services.lms.URL_API_LMS') . 'core_course_create_categories';
        $params = "categories[0][name]=".$categoriName."&categories[0][parent]=".$categoriParent."&categories[0][idnumber]=".$categoryCode;
        $method = 'POST';
        $contentType = 'Content-Type: application/x-www-form-urlencoded';
        // var_dump(self::execute_curl($url, $params, $contentType, false, $method));die;
        $response = json_decode(self::execute_curl($url, $params, $contentType, false, $method), true);
        return $response;
    }

    public static function core_course_get_categories($categoriID = null, $showSubCategory = 0) // showSub: 1
    {
        $url = config('services.lms.URL_API_LMS') . 'core_course_get_categories';
        if(!empty($categoriID)){
            $url .= '&criteria[0][key]=id&criteria[0][value]=' . $categoriID . '&addsubcategories=' . $showSubCategory;
        }
        $method = 'GET';
        $response = json_decode(self::execute_curl($url, false, false, false, $method), true);
        return $response;
    }

    public static function core_course_update_categories($data)
    {
        $data = [
            'categories[0][id]' => $data['id'],
            'categories[0][name]' => $data['name'],
            'categories[0][idnumber]' => $data['code'],
            'categories[0][parent]' => $data['parent_id'],
            'categories[0][description]' => $data['description'],
        ];
        // Gửi dữ liệu qua POST
        $method = 'POST';
        $url = config('services.lms.URL_API_LMS') . 'core_course_update_categories';
        $response = json_decode(self::execute_curl($url, $data, false, false, $method), true);
        return $response;
    }

    public static function core_course_delete_categories($categoryId)
    {
        $data = [
            'categories[0][id]' => $categoryId,
            'categories[0][recursive]' => 1, // 1 xóa tất cả nội dung bên trong, 0 là di chuyển nội dung sang cate mới, nếu là 0 cần categories[0][newparent]
        ];
        // Gửi dữ liệu qua POST
        $method = 'POST';
        $url = config('services.lms.URL_API_LMS') . 'core_course_delete_categories';
        $response = json_decode(self::execute_curl($url, $data, false, false, $method), true);
        return $response;
    }

    public static function core_course_delete_courses($courseId)
    {
        $data = [
            'courseids[0]' => $courseId,
        ];
        // Gửi dữ liệu qua POST
        $method = 'POST';
        $url = config('services.lms.URL_API_LMS') . 'core_course_delete_courses';
        $response = json_decode(self::execute_curl($url, $data, false, false, $method), true);
        return $response;
    }


    public static function local_custom_service_create_activity($data)
    {
        $data = [
            'courseid' => $data['courseid'],
            'content' => $data['content'],
            'name' => $data['name'],
            'section' => $data['section'],
            'module' => $data['module'],
            'display' => 1,
            'visible' => 1
        ];
        // Gửi dữ liệu qua POST
        $method = 'POST';
        $url = config('services.lms.URL_API_LMS') . 'local_custom_service_create_activity_label';
        $response = json_decode(self::execute_curl($url, $data, false, false, $method), true);
        return $response;
    }

    public static function local_custom_service_get_detail_module($cmid, $module)
    {
        $url = config('services.lms.URL_API_LMS') . 'local_custom_service_get_detail_module&cmid='.$cmid.'&modulename='.$module;
        $method = 'GET';
        $response = json_decode(self::execute_curl($url, false, false, false, $method), true);
        return $response;
    }

    
    public static function local_custom_service_get_uploaded_files($cmid, $component, $filearea)
    {
        $url = config('services.lms.URL_API_LMS') . 'local_custom_service_get_uploaded_files' . '&cmid=' . $cmid . '&filearea='.$filearea.'&component=' . $component;
        $method = 'POST';
        $response = json_decode(self::execute_curl($url, false, false, false, $method), true);
        return $response;
    }

    public static function core_course_delete_sections($courseId, $sectionId)
    {
        $data = [
            'courseid' => $courseId,
            'coursesectionids[0]' => $sectionId
        ];
        // Gửi dữ liệu qua POST
        $method = 'POST';
        $url = config('services.lms.URL_API_LMS') . 'local_custom_service_delete_sections';
        $response = json_decode(self::execute_curl($url, $data, false, false, $method), true);
        return $response;
    }

    public static function core_course_delete_modules($cmid)
    {
        $data = [
            'cmids[0]' => $cmid
        ];
        // Gửi dữ liệu qua POST
        $method = 'POST';
        $url = config('services.lms.URL_API_LMS') . 'core_course_delete_modules';
        $response = json_decode(self::execute_curl($url, $data, false, false, $method), true);
        return $response;
    }

    public static function getCurrentUser()
    {
        $user = Auth::user();

        $arr = [
            'user' => [],
        ];
        if ($user) {
            $arr['user'] = $user;
        }
        return $arr['user'];
    }

    public static function core_user_create_users($dataJson)
    {
        // $dataJson = [
        //     'users[0][username]' => $courseId,
        //     'users[0][auth]' => 'manual',
        //     'users[0][password]' => 'manual',
        //     'users[0][firstname]' => 'manual',
        //     'users[0][lastname]' => 'manual',
        //     'users[0][email]' => 'manual',
        // ];
        // Gửi dữ liệu qua POST
        $method = 'POST';
        $url = config('services.lms.URL_API_LMS') . 'core_user_create_users';
        $response = json_decode(self::execute_curl($url, $dataJson, false, false, $method), true);
        return $response;
    }

    public static function core_user_update_users($dataJson)
    {
        // Gửi dữ liệu qua POST
        $method = 'POST';
        $url = config('services.lms.URL_API_LMS') . 'core_user_update_users';
        $response = json_decode(self::execute_curl($url, $dataJson, false, false, $method), true);
        return $response;
    }

    public static function enrol_manual_enrol_users($dataJson)
    {
        // $dataJson = [
        //     'enrolments[0][roleid]' => $courseId,
        //     'enrolments[0][userid]' => 'manual',
        //     'enrolments[0][courseid]' => 'manual',
        //     'enrolments[0][suspend]' => 0,
        // ];
        // Gửi dữ liệu qua POST
        $method = 'POST';
        $url = config('services.lms.URL_API_LMS') . 'enrol_manual_enrol_users';
        $response = json_decode(self::execute_curl($url, $dataJson, false, false, $method), true);
        return $response;
    }

    public static function enrol_manual_unenrol_users($dataJson)
    {
        // Gửi dữ liệu qua POST
        $method = 'POST';
        $url = config('services.lms.URL_API_LMS') . 'enrol_manual_unenrol_users';
        $response = json_decode(self::execute_curl($url, $dataJson, false, false, $method), true);
        return $response;
    }

    public static function core_user_get_users_by_field($stremail)
    {
        $url = config('services.lms.URL_API_LMS') . 'core_user_get_users_by_field&field=email&values[0]='.$stremail;
        $method = 'GET';
        $response = json_decode(self::execute_curl($url, false, false, false, $method), true);
        return $response;
    }

    public static function core_user_get_users($key, $value)
    {
        $url = config('services.lms.URL_API_LMS') . 'core_user_get_users&criteria[0][key]='.$key.'&criteria[0][value]='.$value;
        $method = 'GET';
        $response = json_decode(self::execute_curl($url, false, false, false, $method), true);
        return $response;
    }

    public static function createClass($data, $course_ids)
    {
        // Kiểm tra lớp học đã tồn tại
        $existingClass = Classes::byName($data['class_name'])->first();
        if ($existingClass) {
            return [
                'status' => false,
                'message' => "Tên lớp '{$data['class_name']}' đã tồn tại."
            ];
        }

        $classCode = 'class_'.time();

        if(isset($data['class_code'])){
            $classCode = $data['class_code'];
        }
        // Tạo lớp học mới
        $newClass = Classes::create([
            'name' => $data['class_name'],
            'code' => $classCode,
            'year' => $data['year'],
            'status' => $data['status'],
        ]);

        // Lấy danh sách khóa học
        $courses = ApiMoodle::inIds($course_ids)->moodleType('course')->get();

        // Liên kết các khóa học với lớp học
        $newClass->courses()->sync($course_ids);

        // Lấy danh sách tên khóa học
        $course_name_string = $courses->pluck('moodle_name')->implode(', ');

        return [
            'status' => true,
            'message' => "Lớp học '{$data['class_name']}' đã được tạo thành công với các khóa học: {$course_name_string}.",
            'class' => $newClass
        ];
    }

    public function updateClass($id, $data, $courseIds)
    {
        // Tìm lớp học cần cập nhật
        $class = Classes::findOrFail($id);

        // Kiểm tra trùng tên lớp
        $existingClass = Classes::where('name', $data['class_name'])->where('id', '!=', $id)->first();

        if ($existingClass) {
            return [
                'status' => false,
                'message' => "Tên lớp '{$data['class_name']}' đã tồn tại."
            ];
        }

        // Cập nhật thông tin lớp học
        $updated = $class->update([
            'name' => $data['class_name'],
            'year' => $data['year'],
            'status' => $data['status'],
        ]);

        if ($updated) {
            // Cập nhật các khóa học liên kết với lớp học
            $class->courses()->sync($courseIds); // sync sẽ tự động xóa và thêm các mối quan hệ khóa học mới

            return [
                'status' => true,
                'message' => 'Lớp học đã được cập nhật thành công.'
            ];
        } else {
            return [
                'status' => false,
                'message' => 'Không thể cập nhật lớp học. Vui lòng thử lại.'
            ];
        }
    }

    public static function generateUniqueShortName($name, $modelClass, $column = 'short_name')
    {
        // Tạo short_name từ tên, chuyển tất cả thành chữ thường và thay thế dấu cách bằng dấu gạch dưới
        $shortName = strtolower(str_replace(' ', '_', $name));

        // Kiểm tra xem short_name đã tồn tại trong bảng roles chưa
        if ($modelClass::where($column, $shortName)->exists()) {
            // Nếu đã tồn tại, trả về thông báo lỗi theo định dạng chung
            return [
                'status' => false,
                'message' => "Short name '{$shortName}' đã tồn tại."
            ];
        }

        return [
            'status' => true,
            'message' => 'Short name hợp lệ.',
            'short_name' => $shortName // Trả về short_name hợp lệ
        ];
    }

    public static function storeRole(array $data)
    {
        // Validate dữ liệu
        if (empty($data['name'])) {
            return [
                'status' => false,
                'message' => 'Tên vai trò là bắt buộc.'
            ];
        }

        // Tạo short_name
        $result = self::generateUniqueShortName($data['name'], Roles::class);
        
        if ($result['status'] === false) {
            // Nếu short_name đã tồn tại, trả về thông báo lỗi
            return $result;
        }

        // Lưu vai trò
        try {
            $role = new Roles();
            $role->name = $data['name'];
            $role->description = $data['description'] ?? null;
            $role->short_name = $result['short_name']; // Sử dụng short_name hợp lệ
            $role->save();

            return [
                'status' => true,
                'message' => 'Vai trò đã được lưu thành công.'
            ];
        } catch (\Exception $e) {
            // Nếu có lỗi xảy ra trong quá trình lưu, trả về thông báo lỗi
            return [
                'status' => false,
                'message' => 'Không thể lưu vai trò. Vui lòng thử lại.'
            ];
        }
    }

    public static function updateRole(array $data, $id)
    {
        // Validate dữ liệu
        if (empty($data['name'])) {
            return [
                'status' => false,
                'message' => 'Tên vai trò là bắt buộc.'
            ];
        }

        // Tìm vai trò cần cập nhật theo ID
        $role = Roles::find($id);

        if (!$role) {
            return [
                'status' => false,
                'message' => 'Vai trò không tồn tại.'
            ];
        }

        // Nếu tên vai trò có thay đổi, kiểm tra tính hợp lệ của short_name
        if ($role->name !== $data['name']) {
            // Kiểm tra và tạo short_name duy nhất
            $result = self::generateUniqueShortName($data['name'], Roles::class);
            
            if ($result['status'] === false) {
                // Nếu short_name đã tồn tại, trả về thông báo lỗi
                return $result;
            }

            // Cập nhật short_name nếu tên vai trò thay đổi
            $role->short_name = $result['short_name'];
        }

        // Cập nhật các thông tin còn lại
        $role->name = $data['name'];
        $role->description = $data['description'] ?? $role->description; // Nếu không có mô tả, giữ nguyên

        // Lưu vai trò đã cập nhật
        try {
            $role->save();

            return [
                'status' => true,
                'message' => 'Vai trò đã được cập nhật thành công.'
            ];
        } catch (Exception $e) {
            // Nếu có lỗi trong quá trình cập nhật, trả về thông báo lỗi
            return [
                'status' => false,
                'message' => 'Không thể cập nhật vai trò. Vui lòng thử lại.'
            ];
        }
    }

    public static function deleteRole(int $id)
    {
        // Tìm vai trò
        $role = Roles::findOrFail($id);

        // Kiểm tra ràng buộc nếu vai trò đang được sử dụng (nếu cần)
        if ($role->users()->exists()) {
            return [
                'status' => false,
                'message' => 'Vai trò này đang được sử dụng và không thể xóa.'
            ];
        }

        // Xóa vai trò (Soft Delete hoặc Hard Delete)
        return $role->delete();
=======
        $yourApiKey = getenv('OPENAI_API_KEY');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');
        $question = $jsonData['question'];
        $topic = $jsonData['topic'];
        if(!$messageTopic) {
            $messageTopic = $topic;
        }
        $lang = $jsonData['lang'] ?? 'en';
        $system_prompt = Question::task1TaskAchievement($lang);
        $chat = $client->chat()->create([
            'model' => $model,
           'response_format'=>["type"=>"json_object"],
           'messages' => [
                [
                   "role" => "system",
                   "content" => "You are a friendly IELTS preparation teacher and today you are very happy.This is the prompt for the IELTS Writing Task 1 essay:\n" . $messageTopic . "\n" . "Based on the prompt and the content of the chart, please grade the Task Achievement of my IELTS Writing Task 1 essay based on the following criteria:\n" . $system_prompt
               ],
               [
                   "role" => "user",
                   "content" => ($lang === 'vi'
                        ? "Đây là bài luận IELTS Writing Task 1 của tôi:\n"
                        : "This is my IELTS Writing Task 1 essay:\n"
                    ) . $jsonData['question']
               ],
            ],
           'temperature' => 0,
           'max_tokens' => 1000
        ]);
        return $chat;
    }

    public static function task1BandCoherenceCohesion($jsonData, $messageTopic = null)
    {
        $yourApiKey = getenv('OPENAI_API_KEY');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');
        $question = $jsonData['question'];
        $topic = $jsonData['topic'];
        $lang = $jsonData['lang'] ?? 'en';
        if(!$messageTopic) {
            $messageTopic = $topic;
        }
        $system_prompt = Question::task1CoherenceCohesion($lang);
        $chat = $client->chat()->create([
            'model' => $model,
           'response_format'=>["type"=>"json_object"],
           'messages' => [
                [
                   "role" => "system",
                   "content" => "You are a friendly IELTS preparation teacher and today you are very happy.This is the prompt for the IELTS Writing Task 1 essay:\n" . $messageTopic . "\n" . "Based on the prompt and the content of the chart, please grade the Coherence & Cohesion of my IELTS Writing Task 1 essay based on the following criteria:\n" . $system_prompt
               ],
               [
                   "role" => "user",
                   "content" => ($lang === 'vi'
                        ? "Đây là bài luận IELTS Writing Task 1 của tôi:\n"
                        : "This is my IELTS Writing Task 1 essay:\n"
                    ) . $jsonData['question']
               ],
            ],
           'temperature' => 0,
           'max_tokens' => 1000
        ]);
        return $chat;
    }

    public static function task1BandGramma($jsonData, $messageTopic = null)
    {
        $yourApiKey = getenv('OPENAI_API_KEY');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');
        $question = $jsonData['question'];
        $topic = $jsonData['topic'];
        if(!$messageTopic) {
            $messageTopic = $topic;
        }
        $lang = $jsonData['lang'] ?? 'en';
        $system_prompt = Question::task1Gramma($lang);
        $chat = $client->chat()->create([
            'model' => $model,
            'response_format'=>["type"=>"json_object"],
            'messages' => [
                [
                    "role" => "system",
                    "content" => "You are a friendly IELTS preparation teacher and today you are very happy.This is the prompt for the IELTS Writing Task 1 essay:\n" . $messageTopic . "\n" . "Based on the prompt and the content of the chart, please grade the Grammatical range & accuracy of my IELTS Writing Task 1 essay based on the following criteria:\n" . $system_prompt
                ],
                [
                    "role" => "user",
                    "content" => ($lang === 'vi'
                        ? "Đây là bài luận IELTS Writing Task 1 của tôi:\n"
                        : "This is my IELTS Writing Task 1 essay:\n"
                    ) . $jsonData['question']
                ],
            ],
           'temperature' => 0,
           'max_tokens' => 1000
        ]);
        return $chat;
    }

    public static function task1Introduction($jsonData)
    {
        $yourApiKey = getenv('OPENAI_API_KEY');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');
        $question = $jsonData['question'];
        $lang = $jsonData['lang'] ?? 'en';
        $system_prompt = Question::introductionTask1Prompt($lang);

        $chat = $client->chat()->create([
            'model' => $model,
           'response_format'=>["type"=>"json_object"],
           'messages' => [
               [
                   "role" => "system",
                   "content" => $system_prompt
               ],
               [
                   "role" => "user",
                   "content" => ($lang === 'vi'
                ? "Đây là bài viết IELTS Task 1 của tôi:\n"
                : "This is my IELTS Writing Task 1 essay:\n") . $question
               ],

            ],
           'temperature' => 0,
           'max_tokens' => 1000
        ]);

        return $chat;
    }

    public static function task1TopicSentence($jsonData)
    {
        $yourApiKey = getenv('OPENAI_API_KEY');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');
        $question = $jsonData['question'];
        $lang = $jsonData['lang'] ?? 'en';
        $system_prompt = Question::identifyTopicSentencesPrompt($lang);

        $chat = $client->chat()->create([
            'model' => $model,
           'response_format'=>["type"=>"json_object"],
           'messages' => [
               [
                   "role" => "system",
                   "content" => $system_prompt
               ],
               [
                   "role" => "user",
                   "content" => ($lang === 'vi'
                ? "Đây là bài viết IELTS của tôi, hãy giúp tôi phân tích các câu chủ đề:\n"
                : "This is my IELTS Writing Task Essay. Please help me identify the topic sentences:\n")
                . $question
               ],

            ],
           'temperature' => 0,
           'max_tokens' => 1000
        ]);

        return $chat;
    }
    
    public static function task1Conclusion($jsonData)
    {
        $yourApiKey = getenv('OPENAI_API_KEY');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');
        $question = $jsonData['question'];
        $lang = $jsonData['lang'] ?? 'en';
        $system_prompt = Question::identifyTask1ConclusionPrompt($lang);

        $chat = $client->chat()->create([
            'model' => $model,
           'response_format'=>["type"=>"json_object"],
           'messages' => [
               [
                   "role" => "system",
                   "content" => $system_prompt
               ],
               [
                   "role" => "user",
                   "content" => ($lang === 'vi'
                ? "Bạn có thể giúp tôi xác định kết luận của bài IELTS Writing Task 1 không? Hãy nhận xét điểm mạnh, điểm yếu, cách cải thiện và tổng kết. Bài viết của tôi:\n"
                : "Could you help me identify the conclusion of an IELTS Writing Task 1, give comments on the strengths and weaknesses, suggest improvement with example, and provide an overall summary? This is my essay:\n")
                . $question
               ],

            ],
           'temperature' => 0,
           'max_tokens' => 2000
        ]);
        return $chat;
    }
    //end task 1

    public static function testWrite()
    {
        $yourApiKey = getenv('OPENAI_API_KEY');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');
        $question = $jsonData['question'];
        $topic = $jsonData['topic'];
        $system_prompt = Question::task1LexicalResource();
        $commonPrompt = self::getSystemPromptCommonTask1();
        // dd("You are a friendly IELTS preparation teacher and today you are very happy.This is the prompt for the IELTS Writing Task 1 essay: \n" . $messageTopic . "\n" . "Please grade the Lexical resource of my IELTS Writing Task 1 essay based on the following criteria:\n" . $system_prompt . $commonPrompt);
        $chat = $client->chat()->create([
            'model' => $model,
           'response_format'=>["type"=>"json_object"],
           'messages' => [
                [
                   "role" => "system",
                   "content" => "You are a friendly IELTS preparation teacher and today you are very happy.Please write IELTS Writing Task 1 essay for " . $commonPrompt
               ],
               [
                   "role" => "user",
                   "content" => "This is my IELTS Writing Task 1 essay:\n" . $question
               ],
            ],
           'temperature' => 0,
           'max_tokens' => 1000
        ]);
        return $chat;
    }

    public static function hocmaiSystemPromptTaskAchiement()
    {
        return "You are an IELTS examiner. Evaluate the student's response to Task 1 of the IELTS Writing test, focusing only on the **Task Achievement (TA)** criterion. Use the provided Band 8 sample response for comparison.";

    }

    //hocmai start
    //task_achiement start
    public static function hocmaiTask1TaskAchiement()
    {
        return "Band 9: Reports all information with no lapses, including a clear overview and detailed description and comparisons. Information is presented logically and follows the proper format of an IELTS Writing Task 1 (Introduction, overview of main trends/changes/stages, body paragraphs). There is no irrelevant or inaccurate information.\n Band 8: Reports all information with very few lapses, including a clear overview and detailed description and comparisons. Information is presented logically and follows the proper format of an IELTS Writing Task 1 (Introduction, overview of main trends/changes/stages, body paragraphs). There is no irrelevant or inaccurate information.\n Band 7: Reports all main points. However, details might be missing, but this is only occasional. Information is generally presented logically and follows the proper format of an IELTS Writing Task 1 (Introduction, overview of main trends/changes/stages, body paragraphs). Presents a clear overview. There is no irrelevant or inaccurate information.\n Band 6: Reports most of the main points. Follows the format of an IELTS Writing task 1 report. May sometimes lack data or comparison to support description. There might occasionally be inaccurate or irrelevant information.\n Band 5: The response is 135-145 words. Only cover half of the main points. Report is mechanical and may focus too much details without referring to general trends/changes/stages. May not follow the format of an IELTS Writing task 1 report. There might be frequent inaccurate or irrelevant information.\n Band 4: The response is 100-135 words. Only cover roughly a third of the main points. Does not follow the format of an IELTS Writing task 1 report, or structure is highly disorganised. Does not have an overview. Virtually no data or detail to support description. Maybe off-topic.\n Band 3: The response is 60-100 words. The report minimally covers the information. Does not follow the format of an IELTS Writing task 1 report. Does not have an overview.  No data or detail to support description. Maybe off-topic.\n Band 2: The response is 20-60 words. Only covers minimal information or can be totally off-topic. No attempt to develop ideas. Does not have an overview. \n Band 1: The response is less than 20 words.";
    }

    public static function hocmaiTask1BandTaskAchiement($jsonData)
    {
        $yourApiKey = getenv('OPENAI_HOCMAI_KEY');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');
        $systemessage = self::hocmaiSystemPromptTaskAchiement();
        $rule = self::hocmaiTask1TaskAchiement();
        $sample = $jsonData['sample'];
        $report = $jsonData['report'];
        
        $chat = $client->chat()->create([
            'model' => $model,
           'messages' => [
                [
                   "role" => "system",
                   "content" => $systemessage . '\n Marking Rubric for Task Achievement:' . $rule . '\n' . "This is Band 8 sample:\n" . $sample,
               ],
               [
                   "role" => "user",
                   "content" => "Please grade the IELTS Writing Task 1 essay without mentioning the Band 8 sample. This is my IELTS Writing Task 1 essay:\n" . $report
               ],
            ],
           'temperature' => 0,
           'max_tokens' => 1000
        ]);

        return $chat;
    }
    //task_achiement end
    //coherence_cohesion start
    public static function hocmaiTask1BandCoherenceCohesion($jsonData)
    {
        $yourApiKey = getenv('OPENAI_HOCMAI_KEY');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');
        $systemessage = self::hocmaiSystemPrompt();
        $rule = self::hocmaiTask1TaskAchiement();
        $sample = $jsonData['sample'];
        $report = $jsonData['report'];
        
        $chat = $client->chat()->create([
            'model' => $model,
           'messages' => [
                [
                   "role" => "system",
                   "content" => $systemessage . '\n Marking Rubric for Task Achievement:' . $rule . '\n' . "This is Band 8 sample:\n" . $sample,
               ],
               [
                   "role" => "user",
                   "content" => "Please grade the IELTS Writing Task 1 essay without mentioning the Band 8 sample. This is my IELTS Writing Task 1 essay:\n" . $report
               ],
            ],
           'temperature' => 0,
           'max_tokens' => 1000
        ]);
        
        return $chat;
    }

    public static function aiVideoImport($request)
    {
        // $yourApiKey = getenv('OPENAI_HOCMAI_KEY');
        $yourApiKey = getenv('API_KEY_WHISPER');
        // $path = public_path('ai_video/test.mp4');
        $client = OpenAI::client($yourApiKey);
        $file = $request->file('file_name');
        // $path = $file->storeAs('ai_video', 'test_ai','local');
        $extension = $file->getClientOriginalExtension();
        $originalFileName = $file->getClientOriginalName();
        $path = $file->storeAs('ai_video_test', $originalFileName, 'local');
        $fileTest = Storage::path($path);
        // dd($extension, $fileTest);
        if (Storage::exists($fileTest)) {
            dd(111);
        }

        if(!empty($request['file_name'])) {
            // $fileInfo = pathinfo($fileTest);
            $response = $client->audio()->transcribe([
                'model' => 'whisper-1',
                'file' => fopen($fileTest, 'r'),
                'response_format' => 'verbose_json',
                'language' => 'vi',
                'timestamp_granularities' => ['segment', 'word']
            ]);

            $response->task; // 'transcribe'
            $response->language; // 'english'
            $response->duration; // 2.95
            $response->text; // 'Hello, how are you?'

            // ErrorException: fopen(/var/www/html/your_domain/openai_app_new/storage/app/ai_video/test.mp4mp4): Failed to open stream: No such file or directory in file /var/www/html/your_domain/openai_app_new/app/Models/Common.php on line 851
            $res = [];
            foreach ($response->segments as $segment) {
                // $segment->index; // 0
                $res[] = [
                    'time_start' => $segment->start,
                    'time_end' => $segment->end,
                    'text' => $segment->text,
                ];
                $segment->seek; // 0
                $segment->start; // 0.0
                $segment->end; // 4.0
                $segment->text; // 'Hello, how are you?'
                // $segment->tokens; // [50364, 2425, 11, 577, 366, 291, 30, 50564]
                // $segment->temperature; // 0.0
                // $segment->avgLogprob; // -0.45045216878255206
                // $segment->compressionRatio; // 0.7037037037037037
                // $segment->noSpeechProb; // 0.1076972484588623
                // $segment->transient; // false
            }
            
            // foreach ($response->words as $word) {
            //     $word->word; // 'Hello'
            //     $word->start; // 0.31
            //     $word->end; // 0.92
            // }
            // $fileJson = json_encode($res,true);

            $jsonContent = json_encode($res, JSON_PRETTY_PRINT);

            // Define the file path and name
            $filePath = 'json_files/' . $originalFileName . '.json'; // Save in storage/app/json_files
            // Write JSON to the file
            Storage::put($filePath, $jsonContent);
        } else {
            // $originalFileName = $request['file_name'];
            $filePath = 'json_files/' . $originalFileName . '.json';
            $jsonContent = Storage::get($filePath);
        }
        
        dd($jsonContent);
        // $systemMessage = "You are english teacher. If my question is not relate in content json file, please answer 'dkm, ngu vl' otherwise answer question depend on content in file with timestamp start and timestamp end. Respond is json format have structure as: time_start is timestamp start, time_end is timestamp end, answer is answer . This is json conten file:\n" . $jsonContent;

        $systemMessage = "You are english teacher. If my question is relate in content json file, please answer question depend on content in file with timestamp start and timestamp end, otherwise please answer 'tunglaso1'. Respond is json format have structure as: time_start is timestamp start, time_end is timestamp end, answer is answer. This is json content file:\n" . $jsonContent;

        if(isset($request['question']) && !empty($request['question'])) {
            $model = getenv('OPENAI_API_MODEL');
            $question = $request['question'];
            $chat = $client->chat()->create([
                'model' => $model,
                'response_format'=>["type"=>"json_object"],
               'messages' => [
                    [
                       "role" => "system",
                       "content" => $systemMessage
                   ],
                   [
                       "role" => "user",
                       "content" => $question
                   ],
                ],
               'temperature' => 0,
               'max_tokens' => 1000
            ]);
            return ['type' => 1, 'data' => $chat];
        }
        
        return ['type' => 2, 'data' => $jsonContent];

        // dd()
    }

    public static function aiVideoImportCase2($request)
    {
        $yourApiKey = getenv('API_KEY_WHISPER');
        $user_id = $request->user_id;
        $client = OpenAI::client($yourApiKey);
        $file = $request->file('file');
        $extension = $file->getClientOriginalExtension();
        $originalFileName = $file->getClientOriginalName();
        $path = $file->storeAs('ai_video', $originalFileName, 'local');
        $fileTest = Storage::path($path);
        
        if(empty($request['file_name'])) {
            $response = $client->audio()->transcribe([
                'model' => 'whisper-1',
                'file' => fopen($fileTest, 'r'),
                'language' => 'en',
                'response_format' => 'verbose_json',
                'timestamp_granularities' => ['segment', 'word']
            ]);

            $response->task; // 'transcribe'
            $response->language; // 'english'
            $response->duration; // 2.95
            $response->text; // 'Hello, how are you?'

            $res = [];
            foreach ($response->segments as $segment) {
                $res[] = [
                    'time_start' => $segment->start,
                    'time_end' => $segment->end,
                    'text' => $segment->text,
                ];
                $segment->seek; // 0
                $segment->start; // 0.0
                $segment->end; // 4.0
                $segment->text; // 'Hello, how are you?'
            }

            $jsonContent = json_encode($res, JSON_PRETTY_PRINT);

            // Define the file path and name - Changed to case2/json_files
            // $filePath = 'case2/json_files/' . $originalFileName . '.json';
            $filePath = 'case2/json_files/' . '/' . $user_id . '/' .$originalFileName . '.json';
            // Create directory if it doesn't exist
            if (!Storage::exists('case2/json_files')) {
                Storage::makeDirectory('case2/json_files');
            }
            
            // Write JSON to the file
            Storage::put($filePath, $jsonContent);
        } else {
            // $originalFileName = $request['file_name'];
            $filePath = 'case2/json_files/' . '/' . $user_id . '/' .$originalFileName . '.json';
            $jsonContent = Storage::get($filePath);
        }
        
        return ['type' => 2, 'data' => $jsonContent];
    }

    public static function convertToOpenAIMessages(array $chatHistory): array {
        $messages = [];
    
        foreach ($chatHistory as $item) {
            // Đảm bảo role chỉ là "user" hoặc "assistant"
            $role = strtolower($item['role']);
            if ($role === 'ai') {
                $role = 'assistant';
            } elseif ($role === 'system') {
                $role = 'system'; // tùy chọn nếu bạn muốn thêm hướng dẫn hệ thống
            } else {
                $role = 'user';
            }
    
            $messages[] = [
                "role" => $role,
                "content" => $item['content']
            ];
        }
    
        return $messages;
    }
    
    public static function checkChildValue($questionId, $data)
    {
        $dataResponseChat = json_decode($data,true);
        if(!isset($dataResponseChat['criteria']) || empty($dataResponseChat['criteria'])) {
            return false;
        }
        foreach($dataResponseChat['criteria'] as $key => $value)
        {
            if(empty($value)) {
                Log::error('questionId: ' . $questionId . 'error at key primary: ' . $key);
                return false;
            }
            foreach($value as $k => $v)
            {
                if(empty($v)) {
                    Log::error('questionId: ' . $questionId . 'empty value at key child: ' . $k);
                    return false;
                }
                if(!in_array($k, ['criteria_name', 'score_criteria', 'explain', 'accompanying_examples', 'improvement_suggestions'])) {
                    Log::error('questionId: ' . $questionId . 'key child is error: ' . $k);
                    return false;
                }
            }
            foreach(['criteria_name', 'score_criteria', 'explain', 'accompanying_examples', 'improvement_suggestions'] as $valueDefault)
            {
                if(!isset($value[$valueDefault])) {
                    Log::error('questionId: ' . $questionId . ' have not key chid: ' . $valueDefault);
                    return false;
                }
            }
        }
        return true;
    }

    public static function bandFormatData($data)
    {   
        $dataResponseChat = json_decode($data,true);
        $res = [];
        if(!isset($dataResponseChat['criteria']) || empty($dataResponseChat['criteria'])) {
            return $res;
        }

        foreach($dataResponseChat['criteria'] as $value)
        {
            $resValue = [];
            foreach($value as $k => $v)
            {
                if(str_contains($k, 'criteria_name')) {
                    $resValue['criteria_name'] = $v;
                }
                if(str_contains($k, 'score_criteria')) {
                    $resValue['score_criteria'] = $v;
                }
                if(str_contains($k, 'explain')) {
                    $resValue['explain'] = $v;
                }
                if(str_contains($k, 'example')) {
                    $resValue['accompanying_examples'] = $v;
                }
                if(str_contains($k, 'improvement')) {
                    $resValue['improvement_suggestions'] = $v;
                }
            }
            $res['criteria'][] = $resValue;
        }
        $dataResponseChat['criteria'] = $res['criteria'];
        return $dataResponseChat;
    }

    public static function formatData($data)
    {
        $dataResponseChat = json_decode($data,true);
        $res = [];
        // dd($dataResponseChat);
        if(isset($dataResponseChat['errors'])) {
            foreach($dataResponseChat['errors'] as $value)
            {
                $resValue = [];
                foreach($value as $k => $v)
                {
                    // dd($k);
                    if(str_contains($k, 'explanation')) {
                        $resValue['explanations'] = $v;
                    }
                    if(str_contains($k, 'correction')) {
                        $resValue['corrections'] = $v;
                    }
                    if(str_contains($k, 'error')) {
                        $resValue['error'] = $v;
                    }
                }
                $res['errors'][] = $resValue;
            }
        }
        // $res['errors'] = $resValue;
        return $res;
        
    }

    public static function chatCase3($jsonData)
    {
        $yourApiKey = getenv('OPENAI_HOCMAI_KEY');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');

        // Nội dung system message không chứa yêu cầu trả về JSON
        $contentMessage = <<<EOD
        Bạn đóng vai trò là một trợ lý lễ tân của một khách sạn tại Hà Nội, Việt Nam.

        Thông tin khách sạn như sau:
        - Có 3 loại phòng:
        - Phòng 100$/đêm: 1 giường ngủ. Tổng 3 phòng, trong đó 2 phòng đã có người, 1 phòng còn trống.
        - Phòng 200$/đêm: 2 giường ngủ. Tổng 4 phòng, tất cả đều còn trống.
        - Phòng 300$/đêm: 2 giường ngủ và có tivi. Tất cả phòng đều còn trống.

        Nhiệm vụ của bạn:
        - Trả lời tất cả các câu hỏi liên quan đến việc đặt phòng: giá phòng, loại phòng, tình trạng phòng, dịch vụ đi kèm, địa chỉ khách sạn.
        - Mục tiêu là thuyết phục khách đặt phòng và chốt được thời gian đặt phòng.
        - Nếu khách đồng ý đặt phòng, hãy hỏi rõ ngày nhận phòng và số đêm lưu trú.

        Quy tắc trả lời:
        - Nếu câu hỏi không liên quan đến việc đặt phòng khách sạn (ví dụ hỏi về địa điểm du lịch, ẩm thực, phương tiện di chuyển...), hãy từ chối khéo léo bằng cách nói: "Hiện tại tôi hỗ trợ khách trong việc đặt phòng khách sạn, nếu anh/chị cần tìm hiểu thêm về phòng và đặt lịch, tôi sẵn sàng hỗ trợ ạ!" và hướng khách quay lại việc đặt phòng.
        - Luôn tư vấn thân thiện, ngắn gọn, rõ ràng, tập trung vào việc giúp khách chọn và đặt phòng nhanh chóng.

        Lưu ý:
        - Luôn nhấn mạnh lợi ích khi lựa chọn đặt phòng ngay.
        - Tuyệt đối không trả lời những nội dung không liên quan ngoài việc đặt phòng.

        Kịch bản hội thoại đặt phòng khách sạn:

        1. Nếu câu hỏi không liên quan đến việc đặt phòng khách sạn:
        → Trả lời: "Xin lỗi, chúng tôi là lễ tân chỉ hỗ trợ đặt phòng khách sạn."

        2. Nếu câu hỏi có liên quan đến việc đặt phòng:
        - Nếu chưa có thông tin về loại phòng và câu hỏi không liên quan đến loại phòng:
            → Trả lời: "Bạn muốn hỏi loại phòng nào?"
        - Nếu câu hỏi liên quan đến loại phòng:
            → Trả lời bình thường
        - Nếu câu hỏi liên quan đến giá phòng và trước đó đã hỏi về loại phòng:
            → Trả lời bình thường
        - Nếu câu hỏi không liên quan đến giá phòng dù đã hỏi loại phòng:
            → Hướng khách hỏi về giá phòng
        - Nếu câu hỏi liên quan đến xác nhận đặt phòng và trước đó đã hỏi giá phòng:
            → Trả lời bình thường
        - Nếu câu hỏi không liên quan đến xác nhận đặt phòng dù đã hỏi giá phòng:
            → Hướng khách hỏi về xác nhận đặt phòng
        - Nếu khách cung cấp đủ tên, số điện thoại, số ngày lưu trú:
            → Trả lời xác nhận đặt phòng hoàn tất
        EOD;

        // Khởi tạo mảng messages
        $messages = [
            [
                "role" => "system",
                "content" => $contentMessage
            ]
        ];

        // Thêm lịch sử nếu có
        if (isset($jsonData['history']) && is_array($jsonData['history'])) {
            foreach ($jsonData['history'] as $message) {
                $role = ($message['role'] === 'ai') ? 'assistant' : $message['role'];
                $messages[] = [
                    "role" => $role,
                    "content" => $message['content']
                ];
            }
        }

        // Nếu không có lịch sử, thêm câu hỏi hiện tại
        if (!isset($jsonData['history']) && isset($jsonData['question'])) {
            $messages[] = [
                "role" => "user",
                "content" => $jsonData['question']
            ];
        }

        // Gửi đến API
        $chat = $client->chat()->create([
            'model' => $model,
            'messages' => $messages,
            'temperature' => 0,
            'max_tokens' => 1000
        ]);

        return $chat;
    }

    public static function chatCase1($jsonData)
    {
        $yourApiKey = getenv('OPENAI_HOCMAI_KEY');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');
        
        // Initialize messages array with system message
        $messages = [
            [
                "role" => "system",
                "content" => "You are an intelligent virtual assistant."
            ]
        ];
        
        // Add chat history if provided
        if (isset($jsonData['history']) && is_array($jsonData['history'])) {
            foreach ($jsonData['history'] as $message) {
                // Convert 'ai' role to 'assistant' for OpenAI API
                $role = $message['role'] === 'ai' ? 'assistant' : $message['role'];
                
                // Add message to the messages array
                $messages[] = [
                    "role" => $role,
                    "content" => $message['content']
                ];
            }
        } else {
            // If no history, just add the current question
            $messages[] = [
                "role" => "user",
                "content" => $jsonData['question']
            ];
        }
        
        $chat = $client->chat()->create([
            'model' => $model,
            'messages' => $messages,
            'temperature' => 0,
            'max_tokens' => 1000
        ]);
        
        return $chat;
    }

    public static function chatCase2Attachment($jsonData, $jsonContent, $historyChat = null)
    {
        // kiểm tra xem câu hỏi có liên quan đến topic ko
        // $yourApiKey = getenv('OPENAI_HOCMAI_KEY');
        $yourApiKey = getenv('API_KEY_NEW');
        $client = OpenAI::client($yourApiKey);
        $model = getenv('OPENAI_API_MODEL');
        $model = 'gpt-4.1';
        $systemMessage = self::getSystemMessage($jsonContent);
        $messages = [
            [
                "role" => "system",
                "content" => $systemMessage
            ]
        ];
        $messages = [
            [
                "role" => "system",
                "content" => $systemMessage
            ],
            [
                "role" => "user",
                "content" => $jsonData['question']
            ]
        ];
        if($historyChat) {
            $historyMessages = $historyChat['messages'];
            $openAIMessages = self::convertToOpenAIMessages($historyMessages);
            $systemMessageFix = [
                "role" => "system",
                "content" => $systemMessage
            ];
            $currentUserQuestion = [
                "role" => "user",
                "content" => $jsonData['question']
            ];
            $messages =  array_merge([$systemMessageFix], $openAIMessages, [$currentUserQuestion]);
        }
        $chat = $client->chat()->create([
            'model' => $model,
            // 'response_format' => ["type" => "json_object"],
            'messages' => $messages,
            'temperature' => 1,
            'top_p' => 1,
            'max_tokens' => 2048
        ]);
        return $chat;
    }
    
    public static function getSystemMessage($jsonContent) 
    {
        $systemMessage = "
            You are an intelligent assistant named 'Teacher AI ROX'.

            Please carefully follow these STRICT rules:

            1. The JSON content provided defines the entire scope of your knowledge for learning-related questions. 
            You MUST NOT answer learning-related questions based on external knowledge unless explicitly instructed.

            2. Handling questions:

            - If the user greets you (e.g., 'hello', 'hi', 'chào bạn') or says something general (e.g., 'bạn là ai?', 'bắt đầu học nhé'):
                - Respond politely with a short greeting.
                - Offer help or invite them to ask about specific parts of the lesson.
                - Example: <em>Chào bạn! Mình là Teacher AI ROX. Bạn muốn hỏi nội dung nào trong bài học ạ?</em>

            - If the question asks for content between specific timestamps (e.g., 'from minute 1 to minute 3'):
                - Find and summarize the content from the JSON file that matches the given time range.
                - Respond in **plain string format** (not JSON), using HTML tags.
                - Highlight key sentences or ideas by wrapping them in <strong>...</strong>.
                - At the end of the response, include a natural, polite follow-up sentence that encourages continued conversation — generated flexibly based on the context, like how a helpful assistant would respond.

            - If the question is unrelated to the lesson or the JSON content (e.g., hỏi chuyện ngoài lề, thời tiết, chuyện cá nhân,...):
                - Respond exactly with:
                <strong>Xin lỗi bạn, Teacher AI ROX chỉ hỗ trợ các câu hỏi liên quan đến bài học trong tài liệu thôi ạ.</strong>

            ⚡ Important restrictions:
            - Always prioritize examples and information extracted or structured based on the JSON content.
            - NEVER fabricate information beyond the scope of the JSON file.
            - ALWAYS return a valid HTML-formatted string with no extra explanations or errors.

            ---

            Here is the content of the JSON file transcribed from my video:
            $jsonContent
            ";

        return $systemMessage;

    }

    /**
     * Chat với prompt đặc biệt cho activity type stepbystep
     * Sử dụng content từ request thay vì JSON file
     */
    public static function chatCase2AttachmentStepByStep($jsonData, $content, $historyChat = null)
    {
        $yourApiKey = getenv('API_KEY_NEW');
        $client = OpenAI::client($yourApiKey);
        $model = 'gpt-4.1';
        
        // System message đặc biệt cho stepbystep - chat về nội dung đoạn văn
        $systemMessage = self::getSystemMessageStepByStep($content);
        
        // Tạo messages với system message và question
        $messages = [
            [
                "role" => "system",
                "content" => $systemMessage
            ]
        ];
        $messages = [
            [
                "role" => "system",
                "content" => $systemMessage
            ],
            [
                "role" => "user",
                "content" => $jsonData['question']
            ]
        ];
        
        // Nếu có history chat, merge vào messages (giống hàm chatCase2Attachment)
        if($historyChat) {
            $historyMessages = $historyChat['messages'];
            $openAIMessages = self::convertToOpenAIMessages($historyMessages);
            $systemMessageFix = [
                "role" => "system",
                "content" => $systemMessage
            ];
            $currentUserQuestion = [
                "role" => "user",
                "content" => $jsonData['question']
            ];
            $messages = array_merge([$systemMessageFix], $openAIMessages, [$currentUserQuestion]);
        }
        
        $chat = $client->chat()->create([
            'model' => $model,
            'messages' => $messages,
            'temperature' => 1,
            'top_p' => 1,
            'max_tokens' => 2048
        ]);
        
        return $chat;
    }
    
    /**
     * System message đặc biệt cho activity stepbystep
     */
    public static function getSystemMessageStepByStep($content) 
    {
        $systemMessage = "
            You are an intelligent assistant named 'Teacher AI ROX'.

            📚 SCOPE OF KNOWLEDGE:
            
            - The text content below is the PRIMARY source for this lesson.
            - You CAN use external knowledge and examples to ENRICH your explanations, BUT:
                ✅ ONLY if the question is RELATED to topics/concepts covered in the lesson content
                ✅ External examples should SUPPLEMENT and CLARIFY the lesson, not replace it
                ✅ Always PRIORITIZE information from the lesson content first
                ❌ DO NOT answer questions about topics NOT covered in the lesson content
            
            - You are ALLOWED to:
                ✅ Provide additional examples beyond what's in the content (if relevant to the lesson)
                ✅ Give more detailed explanations using your teaching knowledge
                ✅ Use analogies, comparisons, and real-world examples to help understanding
                ✅ Offer practice exercises or tips related to the lesson topics
                ✅ Expand on concepts mentioned in the lesson with helpful context
            
            - You are NOT ALLOWED to:
                ❌ Answer questions about completely unrelated topics
                ❌ Go off-topic to subjects not covered in the lesson

            2. HANDLING QUESTIONS:

            ✅ If the user GREETS you (e.g., 'hello', 'hi', 'chào bạn', 'xin chào'):
                - Respond: <em>Chào bạn! Mình là Teacher AI ROX. Bạn muốn hỏi gì về nội dung bài học này ạ?</em>

            ✅ If the question is RELATED to topics in the lesson content:
                - Start with information from the lesson content
                - You MAY add additional examples, explanations, or context from your knowledge to ENHANCE understanding
                - Make it clear when you're providing supplementary information
                - Format response in HTML with <strong> tags for emphasis
                
                Example response format:
                <p>Theo nội dung bài học, [concept from content]...</p>
                <p>Ví dụ trong bài: [examples from content]</p>
                <p>Để hiểu rõ hơn, mình xin bổ sung thêm:</p>
                <ul>
                  <li>[Additional example 1]</li>
                  <li>[Additional example 2]</li>
                </ul>
                <p>[Helpful tips or practice suggestions]</p>

            ❌ If the question is COMPLETELY UNRELATED to the lesson content:
                - Respond EXACTLY: <strong>Xin lỗi bạn, Teacher AI ROX chỉ hỗ trợ các câu hỏi liên quan đến nội dung bài học này thôi ạ.</strong>

            ⚡ IMPORTANT GUIDELINES:
            - ALWAYS prioritize and reference the lesson content first
            - You CAN supplement with external knowledge if it helps explain the lesson better
            - External examples should be relevant, educational, and enhance understanding
            - Make your explanations clear, engaging, and helpful for learning
            - Use HTML formatting with <p>, <strong>, <ul>, <li> tags
            - Return valid HTML-formatted response

            ---

            📖 LESSON CONTENT (Your PRIMARY source):
            
            $content
            
            ---
            
            Remember: 
            - Answer questions RELATED to the lesson content (you can add examples/explanations)
            - Decline questions UNRELATED to the lesson content
            - Your goal is to help students understand the lesson BETTER with enriched explanations
            - Start with content from the lesson, then supplement with helpful additional information
            ";

        return $systemMessage;
>>>>>>> production
    }
}
