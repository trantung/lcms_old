<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class CommonMoodle extends Model
{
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

    public static function core_course_create_categories($categoriName, $categoriParent = 0, $categoryCode)
    {
        $url = getenv('URL_API_LMS') . 'core_course_create_categories';
        $params = "categories[0][name]=".$categoriName."&categories[0][parent]=".$categoriParent."&categories[0][idnumber]=".$categoryCode;
        $method = 'POST';
        $contentType = 'Content-Type: application/x-www-form-urlencoded';
        $response = json_decode(self::execute_curl($url, $params, $contentType, false, $method), true);
        return $response;
    }

    public static function core_course_get_categories($categoriID = null, $showSubCategory = 0) // showSub: 1
    {
        $url = getenv('URL_API_LMS') . 'core_course_get_categories';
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
        $url = getenv('URL_API_LMS') . 'core_course_update_categories';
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
        $url = getenv('URL_API_LMS') . 'core_course_delete_categories';
        $response = json_decode(self::execute_curl($url, $data, false, false, $method), true);
        return $response;
    }

    public static function core_course_get_courses($courseId)
    {
        $url = getenv('URL_API_LMS') . 'core_course_get_courses' . '&options[ids][0]=' . $courseId;
        $method = 'GET';
        $response = json_decode(self::execute_curl($url, false, false, false, $method), true);
        return $response;
    }

    public static function core_course_get_courses_by_category_id($categoryId)
    {
        $url = getenv('URL_API_LMS') . 'core_course_get_courses_by_field' . '&field=category&value=' . $categoryId;
        $method = 'GET';
        $response = json_decode(self::execute_curl($url, false, false, false, $method), true);
        return $response;
    }

    public static function core_course_get_courses_by_field($courseId, $field = 'id')
    {
        $url = getenv('URL_API_LMS') . 'core_course_get_courses_by_field' . '&field=' . $field . '&value=' . $courseId;
        $method = 'GET';
        $response = json_decode(self::execute_curl($url, false, false, false, $method), true);
        return $response;
    }

    public static function core_course_get_contents($courseId)
    {
        $url = getenv('URL_API_LMS') . 'core_course_get_contents' . '&courseid=' . $courseId;
        $method = 'GET';
        $response = json_decode(self::execute_curl($url, false, false, false, $method), true);
        return $response;
    }

    public static function core_course_create_courses($courseName, $courseCode, $courseCategory, $courseVisible)
    {
        $data = [
            'courses[0][fullname]' => $courseName,
            'courses[0][shortname]' => $courseCode,
            'courses[0][categoryid]' => $courseCategory,
            'courses[0][idnumber]' => $courseCode,
            'courses[0][visible]' => $courseVisible,
            'courses[0][enablecompletion]' => 1, 
        ];

        Log::info('data create courses: ' . json_encode($data));

        // Gửi dữ liệu qua POST
        $method = 'POST';
        $url = getenv('URL_API_LMS') . 'core_course_create_courses';
        // var_dump(self::execute_curl($url, $data, false, false, $method));die;
        $response = json_decode(self::execute_curl($url, $data, false, false, $method), true);
        return $response;
    }

    public static function core_course_update_courses($data)
    {
        $filteredData = []; // Mảng lưu các giá trị có dữ liệu để gửi đi
    
        if (isset($data['id'])) {
            $filteredData['courses[0][id]'] = $data['id'];
        }
        if (isset($data['fullname'])) {
            $filteredData['courses[0][fullname]'] = $data['fullname'];
        }
        if (isset($data['shortname'])) {
            $filteredData['courses[0][shortname]'] = $data['shortname'];
        }
        if (isset($data['categoryid'])) {
            $filteredData['courses[0][categoryid]'] = $data['categoryid'];
        }
        if (isset($data['idnumber'])) {
            $filteredData['courses[0][idnumber]'] = $data['idnumber'];
        }
        if (isset($data['summary'])) {
            $filteredData['courses[0][summary]'] = $data['summary'];
        }
        if (isset($data['visible'])) {
            $filteredData['courses[0][visible]'] = $data['visible'];
        }
        if (isset($data['startdate'])) {
            $filteredData['courses[0][startdate]'] = $data['startdate'];
        }
        if (isset($data['enddate'])) {
            $filteredData['courses[0][enddate]'] = $data['enddate'];
        }
        if (isset($data['lang'])) {
            $filteredData['courses[0][lang]'] = $data['lang'];
        }
        if (isset($data['format'])) {
            $filteredData['courses[0][format]'] = $data['format'];
        }
        if (isset($data['maxbytes'])) {
            $filteredData['courses[0][maxbytes]'] = $data['maxbytes'];
        }

        // Gửi dữ liệu qua POST
        $method = 'POST';
        $url = getenv('URL_API_LMS') . 'core_course_update_courses';
        $response = json_decode(self::execute_curl($url, $filteredData, false, false, $method), true);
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
        $url = getenv('URL_API_LMS') . 'local_custom_service_add_image_course';
        return json_decode(self::execute_curl($url, $dataJson, $contentType, false, $method),true);
    }

    public static function core_course_delete_courses($courseId)
    {
        $data = [
            'courseids[0]' => $courseId,
        ];
        // Gửi dữ liệu qua POST
        $method = 'POST';
        $url = getenv('URL_API_LMS') . 'core_course_delete_courses';
        $response = json_decode(self::execute_curl($url, $data, false, false, $method), true);
        return $response;
    }

    public static function local_custom_service_create_sections($courseId, $number)
    {
        $url = getenv('URL_API_LMS') . 'local_custom_service_create_sections' . '&courseid=' . $courseId . '&position=0&number=' . $number;
        $method = 'POST';
        $response = json_decode(self::execute_curl($url, false, false, false, $method), true);
        return $response;
    }

    public static function local_custom_service_update_sections($sectionNum, $name, $summary, $visible, $courseid)
    {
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
        $url = getenv('URL_API_LMS') . 'local_custom_service_update_sections' . '&jsonRequest=' . $data;
        $method = 'POST';
        $response = json_decode(self::execute_curl($url, false, false, false, $method), true);
        return $response;
    }

    public static function local_custom_service_get_sections($courseId)
    {
        $url = getenv('URL_API_LMS') . 'local_custom_service_get_sections' . '&courseid=' . $courseId;
        $method = 'GET';
        $response = json_decode(self::execute_curl($url, false, false, false, $method), true);
        return $response;
    }

    public static function local_custom_service_create_activity_quiz($courseId, $name, $section)
    {
        $url = getenv('URL_API_LMS') . 'local_custom_service_create_activity_quiz';
        $name = urldecode($name);

        $data = [
            'courseid' => $courseId,
            'name' => $name,
            'section' => $section,
        ];

        $method = 'POST';
        $response = json_decode(self::execute_curl($url, $data, false, false, $method), true);
        return $response;
    }

    public static function local_custom_service_move_section($data)
    {
        $data = [
            'courseid' => $data['courseid'],
            'sectionnumber' => $data['sectionnumber'],
            'position' => $data['position'],
        ];
        // Gửi dữ liệu qua POST
        $method = 'POST';
        $url = getenv('URL_API_LMS') . 'local_custom_service_move_section';
        $response = json_decode(self::execute_curl($url, $data, false, false, $method), true);
        return $response;
    }

    public static function local_custom_service_move_activity_before_after($data)
    {
        $data = [
            'courseid' => $data['courseid'],
            'moduleid' => $data['moduleid'],
            'targetmoduleid' => $data['targetmoduleid'],
            'newsection' => $data['newsection'],
        ];
        // Gửi dữ liệu qua POST
        $method = 'POST';
        $url = getenv('URL_API_LMS') . 'local_custom_service_move_activity_before_after';
        $response = json_decode(self::execute_curl($url, $data, false, false, $method), true);
        return $response;
    }

    public static function core_course_get_course_module($cmid)
    {
        $url = getenv('URL_API_LMS') . 'core_course_get_course_module' . '&cmid=' . $cmid;
        $method = 'GET';
        $response = json_decode(self::execute_curl($url, false, false, false, $method), true);
        return $response;
    }

    public static function local_custom_service_update_activity_quiz($dataRequest)
    {
        $quizName = str_replace(' ', '%20', $dataRequest['quiz_name']);

        $sectionIdMoodle = $dataRequest['section_id'];

        $activityIdMoodle = $dataRequest['activity_id'];

        $courseIdMoodle = $dataRequest['course_id'];

        $sectionData = self::local_custom_service_get_sections($courseIdMoodle);

        $arr = [
            'sections' => [],
        ];

        if (!isset($sectionData['errorcode'])) {
            foreach ($sectionData as $section) {
                if (isset($section['id']) && $section['id'] == $sectionIdMoodle) {
                    $arr['sections'] = $section;
                    break;
                }
            }
        }

        $completionview = $dataRequest['completionview'];
        $completionpassgrade = $dataRequest['completionpass'];
        $completionminattempts = $dataRequest['completionminattempts'];
        if(empty($dataRequest['completion'])){
            $completionView = 0;
            $completionpassgrade = 0;
            $completionminattempts = 0;
        }

        $data = [
            'cmid' => $activityIdMoodle,
            'fields[0][name]' => $dataRequest['quiz_name'],
            'fields[0][attempts]' => $dataRequest['attempts'],
            'fields[0][grademethod]' => $dataRequest['grademethod'],
            'fields[0][shufflequestions]' => $dataRequest['shuffleanswers'] ?? 0,
            'fields[0][section]' => $arr['sections']['sectionnum'],
            'fields[0][visible]' => $dataRequest['quiz_visible'],
            'fields[0][grade]' => intval($dataRequest['gradeQuiz']),
            'fields[0][gradepass]' => intval($dataRequest['gradePass']),
            'fields[0][preferredbehaviour]' => $dataRequest['preferredbehaviour'],
            'fields[0][attemptimmediately]' => $dataRequest['attemptimmediatelyopen'] ?? 0,
            'fields[0][correctnessimmediately]' => $dataRequest['correctnessimmediatelyopen'] ?? 0,
            'fields[0][marksimmediately]' => $dataRequest['marksimmediatelyopen'] ?? 0,
            'fields[0][generalfeedbackimmediately]' => $dataRequest['generalfeedbackimmediatelyopen'] ?? 0,
            'fields[0][rightanswerimmediately]' => $dataRequest['rightanswerimmediatelyopen'] ?? 0, 
            'fields[0][completion]' => $dataRequest['completion'], 
            'fields[0][completionview]' => $completionview, 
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

        // Gửi dữ liệu qua POST
        $method = 'POST';
        $url = getenv('URL_API_LMS') . 'local_custom_service_update_activity_quiz';
        $response = json_decode(self::execute_curl($url, $data, false, false, $method), true);
        return $response;
    }

    public static function local_custom_service_get_detail_module($cmid, $module)
    {
        $url = getenv('URL_API_LMS') . 'local_custom_service_get_detail_module&cmid='.$cmid.'&modulename='.$module;
        $method = 'GET';
        $response = json_decode(self::execute_curl($url, false, false, false, $method), true);
        return $response;
    }

    public static function local_custom_service_get_h5p_embed_url($cmid, $module)
    {
        $url = getenv('URL_API_LMS') . 'local_custom_service_get_h5p_embed_url&cmid='.$cmid.'&modtype='.$module;
        $method = 'GET';
        $response = json_decode(self::execute_curl($url, false, false, false, $method), true);
        return $response;
    }

    public static function mod_testexam_create_testexam($courseId, $name, $section)
    {
        $url = getenv('URL_API_LMS') . 'mod_testexam_create_testexam';
        $name = urldecode($name);

        $data = [
            'courseid' => $courseId,
            'name' => $name,
            'section' => $section,
        ];

        $method = 'POST';
        $response = json_decode(self::execute_curl($url, $data, false, false, $method), true);
        return $response;
    }


    public static function mod_quickquiz_create_quickquiz($courseId, $name, $section)
    {
        $url = getenv('URL_API_LMS') . 'mod_quickquiz_create_quickquiz';
        $name = urldecode($name);

        $data = [
            'courseid' => $courseId,
            'name' => $name,
            'section' => $section,
        ];

        $method = 'POST';
        $response = json_decode(self::execute_curl($url, $data, false, false, $method), true);
        return $response;
    }

    public static function mod_readingflow_create_readingflow($courseId, $name, $section, $lumosReadingId, $lumosReadingSlug)
    {
        $url = getenv('URL_API_LMS') . 'mod_readingflow_create_readingflow';
        $name = urldecode($name);

        $data = [
            'courseid' => $courseId,
            'name' => $name,
            'section' => $section,
            'lumos_reading_id' => $lumosReadingId,
            'lumos_reading_slug' => $lumosReadingSlug,
        ];

        $method = 'POST';
        $response = json_decode(self::execute_curl($url, $data, false, false, $method), true);
        return $response;
    }

    public static function mod_readingflow_update_readingflow($cmid, $fields)
    {
        $url = getenv('URL_API_LMS') . 'mod_readingflow_update_readingflow';
        
        $data = [
            'cmid' => $cmid,
        ];

        // Add fields dynamically - format: fields[0][name], fields[0][section], etc.
        // All fields go into fields[0]
        foreach ($fields as $key => $value) {
            $data["fields[0][{$key}]"] = $value;
        }

        $method = 'POST';
        $response = json_decode(self::execute_curl($url, $data, false, false, $method), true);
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
        $url = getenv('URL_API_LMS') . 'local_custom_service_delete_sections';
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
        $url = getenv('URL_API_LMS') . 'core_course_delete_modules';
        $response = json_decode(self::execute_curl($url, $data, false, false, $method), true);
        return $response;
    }

    public static function local_custom_service_ai_get_course_content($courseid = null, $page = 1, $perpage = 100)
    {
        $url = getenv('URL_API_LMS') . 'local_custom_service_ai_get_course_content';
        if($courseid){
            $url .= '&courseid='.$courseid;
        }
        if($page){
            $url .= '&page='.$page;
        }
        if($perpage){
            $url .= '&perpage='.$perpage;
        }
        $method = 'GET';
        $response = json_decode(self::execute_curl($url, false, false, false, $method), true);
        return $response;
    }

    /**
     * Create stepbystep activity with contents
     * 
     * @param int $courseId Moodle course ID
     * @param string $name Activity name
     * @param int $section Section number
     * @param array $contents Array of content items. Each item should have:
     *   - type: 'text' or 'vocabulary'
     *   - For type 'text': main_title, sub_heading, content_paragraphs, response_text
     *   - For type 'vocabulary': term, phonetic, definition, example, response_text
     *   Note: LessonStep only uses 'text' type
     * @return array Moodle API response
     */
    public static function mod_stepbystep_create_stepbystep_with_contents($courseId, $name, $section, $contents)
    {
        if (empty($courseId) || empty($name) || empty($section) || empty($contents)) {
            return [
                'exception' => 'missingparam',
                'errorcode' => 'missingparam',
                'message' => 'Missing required parameters: courseId, name, section, or contents'
            ];
        }

        // Build POST data as array (curl will auto-encode to application/x-www-form-urlencoded)
        $postData = [
            'courseid' => (int)$courseId,
            'name' => $name,
            'section' => (int)$section,
        ];

        // Build contents array for Moodle webservice format
        foreach ($contents as $index => $content) {
            // Type is required
            if (isset($content['type'])) {
                $postData["contents[{$index}][type]"] = $content['type'];
            }
            
            // Fields for text type
            if (isset($content['main_title'])) {
                $postData["contents[{$index}][main_title]"] = $content['main_title'];
            }
            if (isset($content['sub_heading'])) {
                $postData["contents[{$index}][sub_heading]"] = $content['sub_heading'];
            }
            if (isset($content['content_paragraphs'])) {
                $postData["contents[{$index}][content_paragraphs]"] = $content['content_paragraphs'];
            }
            if (isset($content['response_text'])) {
                $postData["contents[{$index}][response_text]"] = $content['response_text'];
            }
            
            // Fields for vocabulary type (for future use, not used by LessonStep)
            if (isset($content['term'])) {
                $postData["contents[{$index}][term]"] = $content['term'];
            }
            if (isset($content['phonetic'])) {
                $postData["contents[{$index}][phonetic]"] = $content['phonetic'];
            }
            if (isset($content['definition'])) {
                $postData["contents[{$index}][definition]"] = $content['definition'];
            }
            if (isset($content['example'])) {
                $postData["contents[{$index}][example]"] = $content['example'];
            }
        }

        Log::info('postData: ' . json_encode($postData));

        // Endpoint
        $method = 'POST';
        $url = getenv('URL_API_LMS') . 'mod_stepbystep_create_stepbystep_with_contents';

        // Call curl with array (no contentType - curl will auto-set it)
        $response = json_decode(
            self::execute_curl($url, $postData, false, false, $method),
            true
        );

        return $response;
    }

    /**
     * Create multiple sections in a course
     * 
     * @param int $courseId Moodle course ID
     * @param array $sections Array of section data. Each item should have:
     *   - name: Section name (required)
     * @return array Moodle API response
     */
    public static function local_custom_service_create_sections_multiple($courseId, $sections)
    {
        if (empty($courseId) || empty($sections) || !is_array($sections)) {
            return [
                'exception' => 'missingparam',
                'errorcode' => 'missingparam',
                'message' => 'Missing required parameters: courseId or sections array'
            ];
        }

        // Build POST data as array (curl will auto-encode to application/x-www-form-urlencoded)
        $postData = [
            'courseid' => (int)$courseId,
        ];

        // Build sections array for Moodle webservice format
        foreach ($sections as $index => $section) {
            if (isset($section['name'])) {
                $postData["sections[{$index}][name]"] = $section['name'];
            }
        }

        // Endpoint
        $method = 'POST';
        $url = getenv('URL_API_LMS') . 'local_custom_service_create_sections_multiple';

        // Call curl with array (no contentType - curl will auto-set it)
        $response = json_decode(
            self::execute_curl($url, $postData, false, false, $method),
            true
        );

        return $response;
    }
}
