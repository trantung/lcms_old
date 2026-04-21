<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
<<<<<<< HEAD
use \OpenAI;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class CommonEms extends Model
{
    //const task1
    const VOCABULARY_GRAMMA_TASK_1 = 1;
    const TASK_ACHIEMENT_TASK_1 = 2;
    const COHERENCE_COHESION_TASK_1 = 3;
    const LEXICAL_RESOURCE_TASK_1 = 4;
    const GRAMMA_RANGE_TASK_1 = 5;

    public static function connectEms($apiUrl, $method, $contentType = null, $token = null)
    {
        $ch = curl_init();
        $headers = array();
        if ($contentType) {
            $headers[] = $contentType;
        }
        if ($token) {
            $headers[] = $token;
        }
        $domain = getenv('EMS_API_DOMAIN');
        $apiKey = getenv('EMS_API_KEY');
        $url = $domain . '/' . $apiUrl . '?apikey=' . $apiKey;
        // /api_server/thirdparty/lmsnew/mockContest/all?apikey=qxR8Hi6TlwVKR6LLdXryKe3FpXXdDH6r

        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);      
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);  
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        if (!empty($data)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
=======
use Illuminate\Support\Facades\Log;

class CommonEms extends Model
{
    public static function connectEms($apiUrl, $method, $customHeaders = [], $data = null)
    {
        $ch = curl_init();
        $headers = [];
        // dd($customHeaders);
        // Thêm các headers từ mảng truyền vào
        foreach ($customHeaders as $key => $value) {
            $headers[] = "$key: $value";
        }
        // dd(json_encode($data));
        Log::info('data before call connectEms: ' . json_encode($data));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_URL, $apiUrl);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        if (!empty($data)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            $headers[] = 'Content-Type: application/json'; // Đảm bảo gửi JSON nếu có dữ liệu
>>>>>>> production
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
<<<<<<< HEAD
        if (curl_errno($ch)) {
            echo 'Error: ' . curl_error($ch);
        }
=======

        if (curl_errno($ch)) {
            echo 'Error: ' . curl_error($ch);
        }

>>>>>>> production
        curl_close($ch);
        return $response;
    }

<<<<<<< HEAD
    //get list exam
    public static function getListExam()
    {
        $apiUrl = getenv('EMS_API_URL_ALL');
        $data = self::connectEms($apiUrl, 'GET');
        if($data) {
            return $data;
        }
        return false;
    }

=======
    public static function getListExercise($idExercise = null, $name = null, $limit = null, $page = null, $search = null)
    {
        $domain = getenv('EMS_API_DOMAIN');

        $url = $domain . '/api_server/exercise';
        
        // Build query parameters
        $params = [];
        if ($idExercise !== null) {
            $params['idExercise'] = $idExercise;
        }
        if ($name !== null) {
            $params['name'] = $name;
        }
        if ($limit !== null) {
            $params['limit'] = $limit;
        }
        if ($page !== null) {
            $params['page'] = $page;
        }
        
        // Handle search parameter - can be either ID or name
        if ($search !== null && $search !== '') {
            // Check if search is numeric (ID) or string (name)
            if (is_numeric($search)) {
                $params['idExercise'] = $search;
            } else {
                $params['name'] = $search;
            }
        }
        
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }

        $xApiKey = getenv('EMS_API_KEY');
        // Truyền headers vào mảng
        $headers = [
            'x-api-key' => $xApiKey
        ];

        $data = self::connectEms($url, 'GET', $headers);

        if ($data) {
            $decodeData = json_decode($data, true);
            return json_encode($decodeData, JSON_PRETTY_PRINT);
        }

        return false;
    }

    public static function getListTestExam($idTestExam = null, $name = null, $limit = null, $page = null, $search = null)
    {
        $domain = getenv('EMS_API_DOMAIN');
        
        $url = $domain . '/api_server/testExam';
        
        // Build query parameters
        $params = [];
        if ($idTestExam !== null) {
            $params['idTestExam'] = $idTestExam;
        }
        if ($name !== null) {
            $params['name'] = $name;
        }
        if ($limit !== null) {
            $params['limit'] = $limit;
        }
        if ($page !== null) {
            $params['page'] = $page;
        }
        
        // Handle search parameter - can be either ID or name
        if ($search !== null && $search !== '') {
            // Check if search is numeric (ID) or string (name)
            if (is_numeric($search)) {
                $params['idTestExam'] = $search;
            } else {
                $params['name'] = $search;
            }
        }
        
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }

        $xApiKey = getenv('EMS_API_KEY');
        // Truyền headers vào mảng
        $headers = [
            'x-api-key' => $xApiKey
        ];

        $data = self::connectEms($url, 'GET', $headers);

        if ($data) {
            $decodeData = json_decode($data, true);
            return json_encode($decodeData, JSON_PRETTY_PRINT);
        }

        return false;
    }

    public static function getListQuickQuiz($idQuickQuiz = null, $name = null, $limit = null, $page = null, $search = null)
    {
        $domain = getenv('EMS_API_DOMAIN');
        
        $url = $domain . '/api_server/quickquiz';
        
        // Build query parameters
        $params = [];
        if ($idQuickQuiz !== null) {
            $params['idQuickQuiz'] = $idQuickQuiz;
        }
        if ($name !== null) {
            $params['name'] = $name;
        }
        if ($limit !== null) {
            $params['limit'] = $limit;
        }
        if ($page !== null) {
            $params['page'] = $page;
        }
        
        // Handle search parameter - can be either ID or name
        if ($search !== null && $search !== '') {
            // Check if search is numeric (ID) or string (name)
            if (is_numeric($search)) {
                $params['idQuickQuiz'] = $search;
            } else {
                $params['name'] = $search;
            }
        }
        
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }
        
        $xApiKey = getenv('EMS_API_KEY');
        // Truyền headers vào mảng
        $headers = [
            'x-api-key' => $xApiKey
        ];

        $data = self::connectEms($url, 'GET', $headers);

        if ($data) {
            $decodeData = json_decode($data, true);
            return json_encode($decodeData, JSON_PRETTY_PRINT);
        }

        return false;
    }

    public static function updateCourseType($courseId, $typeCourse)
    {
        $domain = getenv('EMS_API_DOMAIN');
        
        $url = $domain . '/api_server/course/' . $courseId;
        
        $xApiKey = getenv('EMS_API_KEY');
        $headers = [
            'x-api-key' => $xApiKey,
            'Content-Type' => 'application/json'
        ];
        
        $data = [
            'typeCourse' => (int)$typeCourse
        ];
        
        Log::info('Updating course type for course ID: ' . $courseId . ' with type: ' . $typeCourse);
        
        $response = self::connectEms($url, 'PATCH', $headers, $data);
        
        if ($response) {
            $decodeData = json_decode($response, true);
            Log::info('Course type update response: ' . json_encode($decodeData));
            return $decodeData;
        }
        
        Log::error('Failed to update course type for course ID: ' . $courseId);
        return false;
    }

    public static function syncCourseToEms($courseId)
    {
        $domain = getenv('EMS_API_DOMAIN');
        
        $url = $domain . '/api_server/course';
        
        $xApiKey = getenv('EMS_API_KEY');
        $headers = [
            'x-api-key' => $xApiKey,
            'Content-Type' => 'application/json'
        ];
        
        $data = [
            'idCourse' => (int)$courseId
        ];
        
        Log::info('Syncing course to EMS for course ID: ' . $courseId);
        
        $response = self::connectEms($url, 'POST', $headers, $data);
        
        if ($response) {
            $decodeData = json_decode($response, true);
            Log::info('Course sync to EMS response: ' . json_encode($decodeData));
            return $decodeData;
        }
        
        Log::error('Failed to sync course to EMS for course ID: ' . $courseId);
        return false;
    }
>>>>>>> production
}
