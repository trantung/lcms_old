<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\CommonMoodle;

class CourseContentExportController extends Controller
{
    public function export(Request $request)
    {
        // Prefer Moodle API via CommonMoodle; otherwise expect payload in request
        $content = null;
        $courseId = $request->input('course_id');
        $page = $request->input('page');
        $perpage = $request->input('perpage');
        $content = CommonMoodle::local_custom_service_ai_get_course_content($courseId, $page, $perpage);
        if (isset($content['errorcode'])) {
            // Fallback to provided payload if Moodle returns error
            $content = $request->input('content');
        }

        if (empty($content)) {
            return response()->json([
                'success' => false,
                'error' => 'No course content available. Provide content or enable Moodle function.'
            ], 400);
        }

        if (is_string($content)) {
            $decoded = json_decode($content, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $content = $decoded;
            }
        }

        if (!is_array($content)) {
            return response()->json([
                'success' => false,
                'error' => 'Invalid content format. Must be an array of courses.'
            ], 400);
        }

        $export = [];

        foreach ($content as $course) {
            $courseId = $course['idCourse'] ?? ($course['course_id'] ?? '');

            $excludeArrayId = [11, 7, 10, 8,6 ,9];
            if (!in_array($courseId, $excludeArrayId)) {
                continue;
            }
            $courseName = $course['name'] ?? ($course['course_name'] ?? '');
            $sections = $course['listSection'] ?? ($course['list_section'] ?? []);

            $sectionsOut = [];
            foreach ($sections as $section) {
                $sectionName = $section['name'] ?? ($section['section_name'] ?? '');

                $activityNames = [];

                $collectNames = function ($items, $key = 'name') use (&$activityNames) {
                    if (!is_array($items)) return;
                    foreach ($items as $it) {
                        if (isset($it[$key]) && $it[$key] !== '') {
                            $activityNames[] = $it[$key];
                        }
                    }
                };

                // Aggregate from common lists if present
                $collectNames($section['listActivities'] ?? []);
                $collectNames($section['listVideo'] ?? []);
                $collectNames($section['listPDF'] ?? []);
                $collectNames($section['listUrl'] ?? []);
                $collectNames($section['listStepbystep'] ?? []);
                $collectNames($section['listOther'] ?? []);

                $sectionsOut[] = [
                    'section_name' => $sectionName,
                    'activities' => $activityNames,
                ];
            }

            $export[] = [
                'course_name' => $courseName,
                'sections' => $sectionsOut,
            ];
        }

        $filename = 'course_outline_' . date('Ymd_His') . '.json';
        $path = 'exports/' . $filename;
        Storage::put($path, json_encode($export, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        return response()->json([
            'success' => true,
            'file' => Storage::path($path),
            'relative_path' => $path,
            'data' => $export,
        ]);
    }
}


