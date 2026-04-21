<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
<<<<<<< HEAD
use App\Http\Controllers\HomeController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\ICANIDController;
use App\Http\Controllers\ApiEmsController;
=======
use App\Http\Controllers\ChatAiCase1Controller;
use App\Http\Controllers\ChatAiCase2Controller;
use App\Http\Controllers\ChatAiCase3Controller;
use App\Http\Controllers\ApiFe\ContextCategoryController;
use App\Http\Controllers\ApiFe\ContextController;
use App\Http\Controllers\MoodleCategoryController;
use App\Http\Controllers\ApiMoodle\ApiMoodleController;
use App\Http\Controllers\ApiMoodle\CourseLessonController;
use App\Http\Controllers\CourseTypeController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\SsoSessionController;
use App\Http\Controllers\CourseContentExportController;
use App\Http\Controllers\QuoteController;
use OpenAI\OpenAI;
use App\Token\Http\Controllers\TokenController;
use App\Token\Http\Controllers\WritingTask2AiController;
use App\Http\Controllers\StationAnalysisController;
use App\Http\Controllers\DomainMaintenanceController;

>>>>>>> production

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

<<<<<<< HEAD
Route::get("lms/course/list", [App\Http\Controllers\ProductController::class,'core_course_get_courses']);
Route::get("lms/category/list", [App\Http\Controllers\ProductController::class,'getCategoryMoodles']);

Route::post("lms/category/create", [App\Http\Controllers\ProductController::class,'createCategoryMoodles']);
Route::post("lms/category/update", [App\Http\Controllers\ProductController::class,'updateCategoryMoodles']);
Route::post("lms/category/delete", [App\Http\Controllers\ProductController::class,'deleteCategoryMoodles']);
Route::post("lms/category/detail", [App\Http\Controllers\ProductController::class,'detailCategoryMoodles']);
=======

// User Authentication APIs
Route::prefix('user')->group(function () {
    Route::post('/register', [App\Http\Controllers\Lumos\LumosUserController::class, 'register']);
    Route::post('/login', [App\Http\Controllers\Lumos\LumosUserController::class, 'login']);
    Route::post('/logout', [App\Http\Controllers\Lumos\LumosUserController::class, 'logout'])->middleware('auth:sanctum');
    Route::get('/me', [App\Http\Controllers\Lumos\LumosUserController::class, 'me'])->middleware('auth:sanctum');
    Route::post('/profile', [App\Http\Controllers\Lumos\LumosUserController::class, 'updateProfile'])->middleware('auth:sanctum');
});

Route::post("openai/test", [App\Http\Controllers\ApiTestController::class,'test']);
//all
Route::post("/ielts/write_task_2", [App\Http\Controllers\ApiController::class,'ieltsWriteTask2']);

// Token (Point) APIs - standalone (does not modify existing flows)
Route::prefix('token')->group(function () {
    Route::get('/utilities', [TokenController::class, 'utilities']);
    Route::post('/daily-tasks', [TokenController::class, 'dailyTasks']);
    Route::get('/wallet', [TokenController::class, 'wallet']);
    Route::get('/transactions', [TokenController::class, 'transactions']);

    // Earn
    Route::post('/daily-login', [TokenController::class, 'dailyLogin']);
    Route::post('/earn/share', [TokenController::class, 'earnShare']);
    Route::post('/earn/open-lesson', [TokenController::class, 'earnOpenLesson']);

    // Spend
    Route::post('/spend/context-customer-chat', [TokenController::class, 'spendContextCustomerChat']);
    Route::post('/spend/ai-grading', [TokenController::class, 'spendAiGrading']);

    // Writing Task 2 (AI evaluate)
    Route::post('/writing/task2/evaluate', [WritingTask2AiController::class, 'evaluate']);
    // Writing Task 2 (AI evaluate) - async (recommended to avoid timeout)
    Route::post('/writing/task2/submit', [WritingTask2AiController::class, 'submit']);
    Route::get('/writing/task2/result', [WritingTask2AiController::class, 'result']);
    Route::post('/writing/task2/histories', [WritingTask2AiController::class, 'histories']);

    // Writing Task 1 (AI grade) - similar to IeltsWritingTask1Controller but under token module
    Route::post('/writing/task1/grade', [TokenController::class, 'gradeGemini']);

    // Writing Task 1 (AI grade) - async (recommended to avoid timeout)
    Route::post('/writing/task1/submit', [TokenController::class, 'writingTask1Submit']);
    Route::get('/writing/task1/result', [TokenController::class, 'writingTask1Result']);
    Route::post('/writing/task1/histories', [TokenController::class, 'writingTask1Histories']);
});

//cuc 1: introduction
Route::post("openai/test/introduction", [App\Http\Controllers\ApiTestController::class,'introductionTest']);
Route::post("openai/test/task2IdentifyErrors", [App\Http\Controllers\ApiTestController::class,'task2IdentifyErrors']);
//cuc 2: topic sentence
Route::post("openai/test/topic_sentence", [App\Http\Controllers\ApiTestController::class,'topicSentence']);
Route::post("openai/test/conclusion", [App\Http\Controllers\ApiTestController::class,'conclusion']);
//cuc 3: band
Route::post("openai/test/band/task_response", [App\Http\Controllers\ApiTestController::class,'bandTaskResponse']);
//cuc 4 Coherence & Cohesion
Route::post("openai/test/band/coherence_cohesion", [App\Http\Controllers\ApiTestController::class,'coherenceCohesion']);
//cuc 5: Lexical resource
Route::post("openai/test/band/lexical_resource", [App\Http\Controllers\ApiTestController::class,'lexicalResource']);
//cuc 6: Grammatical range & accuracy
Route::post("openai/test/band/gramma", [App\Http\Controllers\ApiTestController::class,'gramma']);
//test phan tich anh
Route::post("openai/test/image", [App\Http\Controllers\ApiTestController::class,'image']);
Route::post("openai/test/task1/lexical_gramma", [App\Http\Controllers\ApiTestController::class,'task1LexicalGramma']);
Route::post("openai/test/task2/lexical_gramma", [App\Http\Controllers\ApiTestController::class,'task2LexicalGramma']);
>>>>>>> production

Route::post("lms/course/create", [App\Http\Controllers\ProductController::class,'createCourseMoodles']);
Route::post("lms/course/detail", [App\Http\Controllers\ProductController::class,'detailCourseMoodles']);
Route::post("lms/course/update", [App\Http\Controllers\ProductController::class,'updateCourseMoodles']);
Route::post("lms/course/delete", [App\Http\Controllers\ProductController::class,'deleteCourseMoodles']);

Route::post("lms/section/create", [App\Http\Controllers\ProductController::class,'createSectionCourse']);
Route::post("lms/section/update", [App\Http\Controllers\ProductController::class,'updateSectionCourse']);
Route::post("lms/section/list", [App\Http\Controllers\ProductController::class,'getSectionCourse']);
Route::post("lms/section/detail", [App\Http\Controllers\ProductController::class,'detailSectionCourse']);
Route::post("lms/section/delete", [App\Http\Controllers\ProductController::class,'deleteSection']);

Route::post("lms/activity/create", [App\Http\Controllers\ProductController::class,'createActivityMoodles']);
Route::post("lms/activity/update", [App\Http\Controllers\ProductController::class,'updateActivityMoodles']);
Route::post("lms/activity/detail", [App\Http\Controllers\ProductController::class,'detailActivityMoodles']);
Route::post("lms/activity/delete", [App\Http\Controllers\ProductController::class,'deleteModule']);

Route::post("lms/availablity/detail", [App\Http\Controllers\ProductController::class,'detailAvailabilityMoodles']);

Route::post("products/search", [App\Http\Controllers\ProductController::class,'search']);
Route::post("productdetail/search", [App\Http\Controllers\ProductController::class,'searchProductDetail']);

Route::get("ielts/exam/list", [App\Http\Controllers\ProductController::class,'listContestIelts']);

Route::post("chat/sendMessage", [App\Http\Controllers\HomeController::class,'sendMessage']);

Route::get("class/teacher/search", [App\Http\Controllers\ClassController::class,'searchTeacher']);
Route::post("class/teacher/enrol", [App\Http\Controllers\ClassController::class,'enrolTeacher']);
Route::get("class/teacher/get_infor_teacher_class", [App\Http\Controllers\ClassController::class,'getInforTeacherInClass']);
Route::post("class/teacher/update_infor_teacher_class", [App\Http\Controllers\ClassController::class,'updateInforTeacherInClass']);
Route::post("class/teacher/unenrol", [App\Http\Controllers\ClassController::class,'unenrolTeacher']);


Route::post("role/assigns/search", [App\Http\Controllers\RoleController::class,'searchUserAssign']);

Route::get("teacher/get_infor_user", [App\Http\Controllers\TeacherController::class,'getInforTeacherUser']);
Route::post("teacher/update_infor_user", [App\Http\Controllers\TeacherController::class,'updateInforTeacherUser']);

//api hocmai
//task 1
Route::post("openai/hocmai/task1/all", [App\Http\Controllers\ApiController::class,'task1All']);
//Vocabulary & Grammar Correction
Route::post("openai/hocmai/task1/vocabulary_grammar", [App\Http\Controllers\ApiController::class,'hocmaiTask1VocabularyGramma']);
//task_achiement
Route::post("openai/hocmai/task1/task_achiement", [App\Http\Controllers\ApiController::class,'hocmaiTask1TaskAchiement']);
//coherence_cohesion
Route::post("openai/hocmai/task1/coherence_cohesion", [App\Http\Controllers\ApiController::class,'hocmaiTask1CoherenceCohesion']);
//lexical_resource
Route::post("openai/hocmai/task1/lexical_resource", [App\Http\Controllers\ApiController::class,'hocmaiTask1LexicalResource']);
//grammatical_range_accuracy
Route::post("openai/hocmai/task1/grammatical_range_accuracy", [App\Http\Controllers\ApiController::class,'hocmaiTask1GrammaRange']);

//task 2
Route::post("openai/hocmai/task2/all", [App\Http\Controllers\ApiController::class,'task2All']);
//Vocabulary & Grammar Correction
Route::post("openai/hocmai/task2/vocabulary_grammar", [App\Http\Controllers\ApiController::class,'hocmaiTask2VocabularyGramma']);
//task_achiement
Route::post("openai/hocmai/task2/task_response", [App\Http\Controllers\ApiController::class,'hocmaiTask2TaskResponse']);
//coherence_cohesion
Route::post("openai/hocmai/task2/coherence_cohesion", [App\Http\Controllers\ApiController::class,'hocmaiTask2CoherenceCohesion']);
//lexical_resource
Route::post("openai/hocmai/task2/lexical_resource", [App\Http\Controllers\ApiController::class,'hocmaiTask2LexicalResource']);
//grammatical_range_accuracy
Route::post("openai/hocmai/task2/grammatical_range_accuracy", [App\Http\Controllers\ApiController::class,'hocmaiTask2GrammaRange']);
//Improved essay
Route::post("openai/hocmai/task2/improve_essay", [App\Http\Controllers\ApiController::class,'hocmaiTask2ImprovedEssay']);

//get log
Route::post("openai/hocmai/task2/getlog", [App\Http\Controllers\ApiController::class,'getLog']);

// Route::post("test/upload/pdf", [App\Http\Controllers\ApiController::class,'uploadPDFLms']);
//EMS
Route::post('fe/student/get-info-user-by-token', [ICANIDController::class, 'getInfoUserByToken'])->name('getInfoUserByToken');
//danh sach de thi
Route::get("ems/exam/list", [ApiEmsController::class,'examList']);
Route::get("ems/exam/list/detail", [ApiEmsController::class,'examListDetail']);
//Sale
Route::post('student/create-with-course', [ICANIDController::class, 'createStudentWithCourse'])->name('createStudentWithCourse');
Route::get("course/list", [App\Http\Controllers\ProductController::class,'listCourseHocmai']);

<<<<<<< HEAD
=======
//lms: update video status(1: hoan thanh, 0: khong hoan thanh)
Route::post("lms/update_video", [App\Http\Controllers\LmsCompletionActivityController::class,'updateVideo']);
//lms: update exercise(1: hoan thanh, 0: khong hoan thanh)
Route::post("lms/update_exercise", [App\Http\Controllers\LmsCompletionActivityController::class,'updateExercise']);
//lms: update quiz test(1: hoan thanh, 0: khong hoan thanh)
Route::post("lms/update_quiz", [App\Http\Controllers\LmsCompletionActivityController::class,'updateQuiz']);
//lms: get process course = average of list video(1 video has many exercise) and quiz
Route::post("lms/process_course", [App\Http\Controllers\LmsCompletionActivityController::class,'processCourse']);
//lms: update course information
Route::post("lms/update_course", [App\Http\Controllers\LmsCompletionActivityController::class,'updateCourse']);
//lms: get status video, quiz, excersie of student. Video = average of list excersie(1 video has many exercise) of student.
Route::post("lms/activity/status", [App\Http\Controllers\LmsCompletionActivityController::class,'getStatusActivity']);
//lms: get course dashboard statistics and course list with progress
Route::post("lms/course/dashboard", [App\Http\Controllers\LmsCompletionActivityController::class,'getCourseDashboard']);


//api task 1 2 all
Route::post("openai/task1Test", [App\Http\Controllers\ApiTestController::class,'task1Test']);
Route::post("openai/test/task1/8", [App\Http\Controllers\ApiTestController::class,'task1Test8']);

Route::post("openai/task1/all", [App\Http\Controllers\ApiController::class,'task1All']);
Route::post("openai/task2/all", [App\Http\Controllers\ApiController::class,'task2All']);
Route::post("openai/task1/analyze", [App\Http\Controllers\ApiController::class,'imageTask1']);
//api tinh chinh anh
Route::post("openai/task1/analyze/chat", [App\Http\Controllers\ApiController::class,'imageTask1Chat']);

//api hocmai
//Vocabulary & Grammar Correction
Route::post("openai/hocmai/task1/vocabulary_grammar", [App\Http\Controllers\ApiTestController::class,'hocmaiTask1VocabularyGramma']);
//task_achiement
Route::post("openai/hocmai/task1/task_achiement", [App\Http\Controllers\ApiTestController::class,'hocmaiTask1TaskAchiement']);
//coherence_cohesion
Route::post("openai/hocmai/task1/coherence_cohesion", [App\Http\Controllers\ApiTestController::class,'hocmaiTask1CoherenceCohesion']);
//lexical_resource
Route::post("openai/hocmai/task1/lexical_resource", [App\Http\Controllers\ApiTestController::class,'hocmaiTask1LexicalResource']);
//grammatical_range_accuracy
Route::post("openai/hocmai/task1/grammatical_range_accuracy", [App\Http\Controllers\ApiTestController::class,'hocmaiTask1GrammaRange']);
Route::post("openai/test/task1/identifyError", [App\Http\Controllers\ApiTestController::class,'task2IdentifyErrors']);

//office export file
// Route::post("office/export/result", [App\Http\Controllers\ApiTestController::class,'exportResult']);
Route::post("office/export/test/result_test/word_file", [App\Http\Controllers\ApiTestController::class,'exportResultWordFile']);
Route::post("office/export/result/word_file", [App\Http\Controllers\ApiController::class,'exportResultWordFile']);
Route::get("office/download/{filename}", [App\Http\Controllers\ApiController::class,'downloadFile']);
// Route::get("export/test/result/word_file", function () {
//     return response()->json(['error' => 'Wrong method! Please use POST']);
// });
Route::post("ai_video/import", [App\Http\Controllers\AiVideoController::class,'aiVideoImport']);

Route::post("checkmate/upload/pdf", [App\Http\Controllers\ApiController::class,'uploadPDFLms']);

Route::prefix('chat/case1')->group(function () {
    Route::post('/create', [ChatAiCase1Controller::class, 'createChat']);
    Route::get('/history', [ChatAiCase1Controller::class, 'getChatHistory']);
    Route::get('/{chatId}', [ChatAiCase1Controller::class, 'getChat']);
    Route::post('/send', [ChatAiCase1Controller::class, 'sendMessage']);
});

Route::prefix('chat/case2')->group(function () {
    Route::post('/create', [ChatAiCase2Controller::class, 'createChat']);
    Route::get('/history', [ChatAiCase2Controller::class, 'getChatHistory']);
    Route::get('/json-files', [ChatAiCase2Controller::class, 'getJsonFiles']); // <-- Đưa lên trước
    Route::get('/{chatId}', [ChatAiCase2Controller::class, 'getChat']);
    Route::post('/send', [ChatAiCase2Controller::class, 'sendMessage']);
    Route::post('/feedback', [ChatAiCase2Controller::class, 'updateFeedback']);
    Route::post('/video-import', [ChatAiCase2Controller::class, 'aiVideoImport']);
    Route::post('/chat-test', [ChatAiCase2Controller::class, 'test']);
});

// ✅ FE Checkmate APIs dùng prefix riêng
Route::prefix('chat/fe')->group(function () {
    Route::post('/get-suggestion-question', [App\Http\Controllers\ApiFe\ApiStudentController::class, 'getSuggestionQuestion']);

    Route::post('/create-chat', [ChatAiCase2Controller::class, 'createChatFeCheckmate']);
    Route::get('/history-chat', [ChatAiCase2Controller::class, 'getChatHistoryFeCheckmate']);
    Route::get('/{chatId}', [ChatAiCase2Controller::class, 'getChatFeCheckmate']);
    Route::post('/send-message', [ChatAiCase2Controller::class, 'sendMessageFeCheckmate']);
    Route::post('/feedback', [ChatAiCase2Controller::class, 'updateFeedbackFeCheckmate']);
});

// Activity Suggestion API - Xử lý suggestions cho activity steps
Route::post('/lms/activity/process-suggestions', [App\Http\Controllers\ApiFe\ActivitySuggestionController::class, 'processActivitySuggestions']);
Route::post('/lms/activity/get-suggestions', [App\Http\Controllers\ApiFe\ActivitySuggestionController::class, 'getActivitySuggestions']);

// Video Generation API - Tạo video episodes từ ảnh và text
Route::prefix('video')->group(function () {
    Route::post('/generate-episode', [App\Http\Controllers\VideoGenerationController::class, 'generateEpisode']);
    Route::post('/process-multiple-episodes', [App\Http\Controllers\VideoGenerationController::class, 'processMultipleEpisodes']);
    Route::get('/episodes', [App\Http\Controllers\VideoGenerationController::class, 'getEpisodes']);
});

Route::prefix('chat/case3')->group(function () {

    Route::post('/create', [ChatAiCase3Controller::class, 'createChat']);
    Route::get('/history', [ChatAiCase3Controller::class, 'getChatHistory']);
    Route::get('/json-files', [ChatAiCase3Controller::class, 'getJsonFiles']); // <-- Đưa lên trước
    Route::get('/templates', [ChatAiCase3Controller::class, 'getTemplates']); // <-- Đưa lên trước
    Route::post('/send', [ChatAiCase3Controller::class, 'sendMessage']);
    Route::post('/video-import', [ChatAiCase3Controller::class, 'aiVideoImport']);
    Route::post('/test', [ChatAiCase3Controller::class, 'test']);
    Route::get('/{chatId}', [ChatAiCase3Controller::class, 'getChat']);
    
});

//api for context
Route::prefix('context')->group(function () {
    //danh sách ngữ cảnh(context)
    Route::post('/list', [ContextController::class, 'index']);

    //chi tiết 1 context
    Route::post('/detail', [ContextController::class, 'detail']);

    //danh sách category(tag) ở bên trên
    Route::post('/category/list', [ContextCategoryController::class, 'index']);

    //lưu số lượt học của customer + lịch sử vào ngữ cảnh của customer : field gửi lên: user_id, context_id và response trả về có context_customer_id(FE click vào 1 context)-->serve return noi dung greeting message
    Route::post('/customer/chat/new', [ContextController::class, 'chatNew']);

    //Lưu nội dung làm bài trong context của 1 customer: field gửi lên: user_id, context_customer_id, message: noi dung chat
    Route::post('/customer/chat', [ContextController::class, 'contextCustomerChat']);

    //lịch sử chat với ngữ cảnh của customer: user_id
    Route::post('/customer/chat/history', [ContextController::class, 'contextCustomerHistory']);
    
    //chi tiết 1 lần chat của customer và 1 context: context_customer_id
    Route::post('/customer/chat/context/detail', [ContextController::class, 'contextCustomerDetail']);

    //Sửa bài 1 lần chat của customer và 1 context: context_customer_id, context_customer_id_uid, user_id
    Route::post('/customer/chat/context/fix', [ContextController::class, 'contextCustomerFix']);

    //Dịch message sang tiếng việt
    Route::post('/customer/message/translate', [ContextController::class, 'contextCustomerMessageTranslate']);

    //hoàn tất và đánh giá
    Route::post('/customer/context/finish', [ContextController::class, 'contextCustomerContextFinish']);

    //Xem đánh giá
    Route::post('/customer/context/report', [ContextController::class, 'contextCustomerContextReport']);
    Route::post("/conversion/audio", [ContextController::class,'testConversion']);

    //Lấy số lượng phòng user đã kích hoạt
    Route::post('/customer/activated-rooms-count', [ContextController::class, 'getActivatedRoomsCount']);

});

Route::prefix('test/chat/case1')->group(function () {
    Route::post('/create', [ChatAiCase1Controller::class, 'createChatTest']);
    Route::post('/show', [ChatAiCase1Controller::class, 'showChatContext']);
    Route::post('/update', [ChatAiCase1Controller::class, 'updateChatContext']);
    
});

Route::post('/speech-to-text', [App\Http\Controllers\SpeechController::class, 'transcribe']);
Route::post('/gemini/speech-to-text', [App\Http\Controllers\SpeechController::class, 'geminiSpeechToText']);
Route::post('/delete/user', [App\Http\Controllers\ApiController::class, 'deleteUser']);

// Moodle Category Management API Routes (for mobile/external apps)
Route::prefix('moodle-category')->middleware('auth:sanctum')->group(function () {
    Route::get('/categories', [MoodleCategoryController::class, 'getCategories']);
    Route::get('/courses/{categoryId}', [MoodleCategoryController::class, 'getCoursesByCategory']);
    Route::post('/category', [MoodleCategoryController::class, 'createCategory']);
    Route::post('/create-category', [MoodleCategoryController::class, 'createCategory']);
    Route::post('/create-course', [MoodleCategoryController::class, 'createCourse']);
    Route::put('/category/{categoryId}', [MoodleCategoryController::class, 'updateCategory']);
    Route::post('/course/update/{courseId}', [MoodleCategoryController::class, 'updateCourseMoodle']);
    Route::delete('/category/{categoryId}', [MoodleCategoryController::class, 'deleteCategory']);
    Route::delete('/course/{courseId}', [MoodleCategoryController::class, 'deleteCourse']);
    Route::get('/course/{courseId}', [MoodleCategoryController::class, 'getCourseDetails']);
    Route::get('/course/{courseId}/refresh', [MoodleCategoryController::class, 'refreshCourseData']);
    Route::post('/create-section', [MoodleCategoryController::class, 'createSectionCourse']);
    Route::get('/exercises', [MoodleCategoryController::class, 'getExerciseList']);
    Route::post('/create-activity-quiz', [MoodleCategoryController::class, 'createActivityQuiz']);
    Route::post('/move-section', [MoodleCategoryController::class, 'updateSectionPosition']);
    Route::post('/move-activity', [MoodleCategoryController::class, 'updateActivityPosition']);
    Route::get('/activity/{activityId}/exercises', [MoodleCategoryController::class, 'getActivityExercises']);
    Route::post('/activity/exercises/update-order', [MoodleCategoryController::class, 'updateExerciseOrder']);
    Route::delete('/activity/exercises/remove', [MoodleCategoryController::class, 'removeExerciseFromActivity']);
    Route::post('/activity/exercises/add', [MoodleCategoryController::class, 'addExercisesToActivity']);
    Route::post('/activity/detail', [MoodleCategoryController::class, 'detailActivityMoodles']);
    Route::post('/availability/detail', [MoodleCategoryController::class, 'detailAvailabilityMoodles']);
    Route::post('/activity/update-quiz', [MoodleCategoryController::class, 'updateActivityQuiz']);
    Route::get('/test-exam/list', [MoodleCategoryController::class, 'getTestExamList']);
    Route::post('/test-exam/create-activity', [MoodleCategoryController::class, 'createTestExamActivity']);
    Route::post('/test-exam/details', [MoodleCategoryController::class, 'getTestExamDetails']);
    Route::delete('/test-exam/remove', [MoodleCategoryController::class, 'removeTestExamFromActivity']);
    Route::post('/test-exam/change', [MoodleCategoryController::class, 'changeTestExamForActivity']);
    Route::post('/quickquiz/list', [MoodleCategoryController::class, 'getQuickQuizList']);
    Route::post('/quickquiz/create-activity', [MoodleCategoryController::class, 'createQuickQuizActivity']);
    Route::post('/quickquiz/details', [MoodleCategoryController::class, 'getQuickQuizDetails']);
    Route::delete('/quickquiz/remove', [MoodleCategoryController::class, 'removeQuickQuizFromActivity']);
    Route::post('/quickquiz/change', [MoodleCategoryController::class, 'changeQuickQuizForActivity']);

    // Reading Flow Routes
    Route::get('/readingflow/list', [MoodleCategoryController::class, 'getReadingFlowList']);
    Route::post('/readingflow/create-activity', [MoodleCategoryController::class, 'createReadingFlowActivity']);
    Route::get('/readingflow/details', [MoodleCategoryController::class, 'getReadingFlowDetails']);
    Route::delete('/readingflow/remove', [MoodleCategoryController::class, 'removeReadingFlowFromActivity']);
    Route::post('/readingflow/change', [MoodleCategoryController::class, 'changeReadingFlowForActivity']);
    Route::get('/courses/structure', [MoodleCategoryController::class, 'getCourseStructure']);
    Route::post('/course/{courseId}/sync-ems', [MoodleCategoryController::class, 'syncCourseToEms']);
    Route::delete('/section/delete', [MoodleCategoryController::class, 'deleteSection']);
    Route::delete('/activity/delete', [MoodleCategoryController::class, 'deleteActivity']);
    Route::get('/section/{sectionId}/details', [MoodleCategoryController::class, 'getSectionDetails']);
    Route::post('/section/{sectionId}/update-free', [MoodleCategoryController::class, 'updateSectionIsFree']);
});

Route::get('/courses/course-type/list', [MoodleCategoryController::class, 'getCourseTypes']);

Route::post('openai/analyze-image', [App\Http\Controllers\SpeechController::class, 'analyzeImageWithOpenAI'])->name('analyzeImageWithOpenAI');

Route::post('import_ems_question', [App\Http\Controllers\SpeechController::class, 'importEmsQuestion'])->name('importEmsQuestion');
Route::post('update_ems_question', [App\Http\Controllers\SpeechController::class, 'updateEmsQuestion'])->name('updateEmsQuestion');
Route::post('import_ems_exam', [App\Http\Controllers\SpeechController::class, 'importEmsExam'])->name('importEmsExam');

// Moodle APIs
Route::prefix('moodle')->group(function () {
    // Export course content (Tên khóa - tên chủ đề - tên các activity của chủ đề)
    Route::post('/export-course-content', [CourseContentExportController::class, 'export']);
    
    //api moodle vocabulary
    Route::post('/generate-vocalbulary', [ApiMoodleController::class, 'moodleGenerateVocalbulary']);
    Route::get('/topic', [ApiMoodleController::class, 'topic']);
    Route::post('/sync', [ApiMoodleController::class, 'syncMoodle']);
    Route::post('/sync-phonetic', [ApiMoodleController::class, 'syncPhonetic']);
    // Generate questions from text content
    Route::post('/generate-question-from-text', [ApiMoodleController::class, 'moodleGenerateQuestionFromText']);
    // Generate course lessons using OpenAI
    Route::post('/generate-lessons', [CourseLessonController::class, 'generateCourseLessons']);
    // Generate lesson steps for lessons (async via jobs)
    Route::post('/generate-lesson-steps', [CourseLessonController::class, 'generateLessonSteps']);
    // Get lesson steps from database
    Route::post('/get-lesson-steps', [CourseLessonController::class, 'getLessonSteps']);
    
    // MongoDB Vocabulary Management APIs
    Route::post('/generate-vocalbulary-mongodb', [ApiMoodleController::class, 'moodleGenerateVocalbularyMongoDB']);
    Route::get('/vocabulary', [ApiMoodleController::class, 'listMoodleVocabulary']);
    Route::get('/vocabulary/{id}', [ApiMoodleController::class, 'getMoodleVocabularyById']);
    Route::delete('/vocabulary/{id}', [ApiMoodleController::class, 'deleteMoodleVocabulary']);
    
    // EMS Question Prepare Update API
    Route::post('/ems-question/fix-data', [ApiMoodleController::class, 'fixEmsQuestionData']);
    Route::post('/ems-question/update-to-ems', [ApiMoodleController::class, 'updateFixedDataToEms']);
});

Route::get('/courses/structure', [MoodleCategoryController::class, 'getCourseStructure']);

// Course Type Management APIs
Route::prefix('course-types')->group(function () {
    Route::get('/', [CourseTypeController::class, 'index']);
    Route::post('/', [CourseTypeController::class, 'store']);
    Route::get('/select', [CourseTypeController::class, 'getForSelect']);
    Route::get('/{courseType}', [CourseTypeController::class, 'show']);
    Route::put('/{courseType}', [CourseTypeController::class, 'update']);
    Route::delete('/{courseType}', [CourseTypeController::class, 'destroy']);
    Route::patch('/{courseType}/toggle-status', [CourseTypeController::class, 'toggleStatus']);
});

Route::prefix('fe/contact')->group(function () {
    Route::post('/create-new', [ContactController::class, 'create']);
});

Route::prefix('fe/student')->group(function () {
    Route::post('/create', [App\Http\Controllers\ApiFe\StudentController::class, 'createStudent']);
    Route::post('/assignments', [App\Http\Controllers\ApiFe\StudentController::class, 'getStudentAssignments']);
    Route::post('/assignments/extended', [App\Http\Controllers\ApiFe\StudentController::class, 'getStudentAssignmentsExtended']);
});

Route::prefix('fe/course')->group(function () {
    Route::post('/sync', [App\Http\Controllers\ApiFe\CourseController::class, 'syncCourses']);
    Route::post('/sync-student-courses', [App\Http\Controllers\ApiFe\CourseController::class, 'syncStudentCourses']);
});

// SSO Session Management APIs
Route::prefix('sso')->group(function () {
    Route::post('/session', [SsoSessionController::class, 'store']);
    Route::get('/session/{session_id}', [SsoSessionController::class, 'show']);
    Route::post('/session/{session_id}', [SsoSessionController::class, 'destroy']);
    Route::get('/session/{session_id}/validate', [SsoSessionController::class, 'validateSession']);
    Route::get('/sessions', [SsoSessionController::class, 'index']);
});

// Quote Motivation APIs - Public
Route::get('/quotes/today', [QuoteController::class, 'today']);

// Quote Management APIs - Admin
Route::prefix('admin/quotes')->group(function () {
    Route::get('/', [QuoteController::class, 'index']);
    Route::post('/', [QuoteController::class, 'store']);
    Route::put('/{id}', [QuoteController::class, 'update']);
    Route::delete('/{id}', [QuoteController::class, 'destroy']);
});

// Domain Maintenance Check API - Public (for third-party integration)
Route::prefix('domain-maintenance')->group(function () {
    Route::post('/check', [DomainMaintenanceController::class, 'apiCheck']);
    Route::get('/check', [DomainMaintenanceController::class, 'apiCheck']); // Support GET method too
});

// Image Render APIs
Route::post('/image-render/process', [App\Http\Controllers\ImageRenderController::class, 'renderFromImages']); // Short Answer
Route::post('/image-render/single-choice', [App\Http\Controllers\ImageRenderController::class, 'renderFromImagesSingleChoice']); // Single Choice
Route::post('/image-render/re-render', [App\Http\Controllers\ImageRenderController::class, 'reRenderQuestions']); // Re-render existing questions

Route::post('/fe/student/stats/learningInsight', [App\Http\Controllers\ApiFe\ApiStudentController::class, 'learningInsight']); // Get learning insight with OpenAI
Route::post('/fe/student/stats/learningInsightFromDB', [App\Http\Controllers\ApiFe\ApiStudentController::class, 'getLearningInsightFromDB']); // Get cached learning insight from database

// SEO Article API (sử dụng session từ web)
Route::prefix('fe/seo')->middleware('web', 'auth')->group(function () {
    Route::post('/generate-article', [App\Http\Controllers\Seo\SeoArticleController::class, 'generateArticle']); // Generate SEO optimized article
});

//test gemini
Route::post('/gemini/test', [App\Http\Controllers\ApiTestController::class, 'testGemini']);
Route::post('/openai/test/seo/generate-article', [App\Http\Controllers\Seo\SeoArticleController::class, 'generateArticle']); // Generate SEO optimized article

// Lumos API Routes
Route::prefix('lumos')->group(function () {
    // curl examples for /readings/step-multiple:
    // - Step 2 (multiple):
    //   curl -X POST http://localhost/api/lumos/readings/step-multiple \
    //     -H "Content-Type: application/json" \
    //     -d '{"idStudent":"EMS_ID","reading_id":10,"step_id":2,"data_list":[{"passage_id":55,"role_id":3},{"passage_id":56,"role_id":4}]}'
    //   Response: {"code":200,"data":{"reading_id":10,"step_id":2,"results":[{"history_id":1,"is_valid":true,"message":"Validation passed"},...]}, "message":"Reading step items saved successfully"}
    //
    // - Step 3 (multiple):
    //   curl -X POST http://localhost/api/lumos/readings/step-multiple \
    //     -H "Content-Type: application/json" \
    //     -d '{"idStudent":"EMS_ID","reading_id":10,"step_id":3,"data_list":[{"lumos_request_id":77,"is_order":1},{"lumos_request_id":78,"is_order":0}]}'
    //   Response: {"code":200,"data":{"reading_id":10,"step_id":3,"results":[{"history_id":2,"is_valid":true,"message":"Validation passed"},...]}, "message":"Reading step items saved successfully"}
    //
    // - Step 4 (multiple):
    //   curl -X POST http://localhost/api/lumos/readings/step-multiple \
    //     -H "Content-Type: application/json" \
    //     -d '{"idStudent":"EMS_ID","reading_id":10,"step_id":4,"data_list":[{"lumos_request_id":77,"answer":"Answer 77"},{"lumos_request_id":78,"answer":"Answer 78"}]}'
    //   Response: {"code":200,"data":{"reading_id":10,"step_id":4,"results":[{"history_id":3,"is_valid":true,"message":"Validation passed"},...]}, "message":"Reading step items saved successfully"}
    //
    // - Step 5 (multiple):
    //   curl -X POST http://localhost/api/lumos/readings/step-multiple \
    //     -H "Content-Type: application/json" \
    //     -d '{"idStudent":"EMS_ID","reading_id":10,"step_id":5,"data_list":[{"lumos_request_id":77,"answer":"Answer 77"},{"lumos_request_id":78,"answer":"Answer 78"}]}'
    //   Response: {"code":200,"data":{"reading_id":10,"step_id":5,"results":[{"history_id":4,"is_valid":true,"message":"Validation passed"},...]}, "message":"Reading step items saved successfully"}
    //
    // Ghi chú: API trả về is_valid/message cho từng phần tử; validation theo step gốc.
    Route::post('/import-es', [App\Http\Controllers\Lumos\ApiController::class, 'importFromEs']);
    Route::post('/create-reading', [App\Http\Controllers\Lumos\ApiController::class, 'manualInput']); // Renamed from manual-input
    Route::get('/readings', [App\Http\Controllers\Lumos\ApiController::class, 'listReadings']);
    // Specific routes must come before parameterized routes
    Route::post('/readings/step', [App\Http\Controllers\Lumos\ApiController::class, 'postReadingStepByStepId']);
    Route::post('/readings/steps', [App\Http\Controllers\Lumos\ApiController::class, 'postReadingSteps']);
    Route::post('/readings/step-multiple', [App\Http\Controllers\Lumos\ApiController::class, 'postReadingStepMultiple']);
    Route::get('/readings/{reading_id}/step/{step_id}', [App\Http\Controllers\Lumos\ApiController::class, 'getReadingStepDetail']);
    Route::post('/readings/{reading_id}/user-history', [App\Http\Controllers\Lumos\ApiController::class, 'getUserReadingHistory']);
    Route::get('/readings/{slug}', [App\Http\Controllers\Lumos\ApiController::class, 'getReadingBySlug']);
    Route::post('/backend/readings/step2', [App\Http\Controllers\Lumos\ApiController::class, 'processReadingStep2']);
    Route::post('/backend/readings/step3', [App\Http\Controllers\Lumos\ApiController::class, 'processReadingStep3']);
});

// Station Analysis APIs - Phân tích ảnh trạm viễn thông
Route::prefix('station-analysis')->group(function () {
    // POST /api/station-analysis/test-single-image - Test upload 1 ảnh để kiểm tra prompt (KHÔNG lưu vào database)
    Route::post('/test-single-image', [StationAnalysisController::class, 'testSingleImage']);
    
    // POST /api/station-analysis/analyze - Upload nhiều ảnh và mã trạm để phân tích
    Route::post('/analyze', [StationAnalysisController::class, 'analyze']);
    
    // GET /api/station-analysis - Lấy danh sách phân tích (có thể filter theo station_code)
    Route::get('/', [StationAnalysisController::class, 'apiIndex']);

    // GET /api/station-analysis/{id} - Lấy thông tin chi tiết một phân tích
    Route::get('/{id}', [StationAnalysisController::class, 'apiShow']);

    // DELETE /api/station-analysis/{id} - Xóa một bản ghi phân tích
    Route::delete('/{id}', [StationAnalysisController::class, 'apiDestroy']);
});


// ==========================================
// HEAT USER - STUDY SESSION TRACKING ROUTES
// ==========================================
Route::prefix('heat-user')->group(function () {
    Route::prefix('study-session')->controller(\App\Http\Controllers\HeatUser\StudySessionController::class)->group(function () {
        
        /**
         * 1. Bắt đầu session học mới
         * POST /api/heat-user/study-session/start
         * 
         * Input:
         * - id_history_contest (required): ID contest từ EMS (từ API mockcontest/session/start)
         * - id_history (required): ID history của phần thi (từ API exam/start)  
         * - id_bai_kiem_tra (required): ID bài kiểm tra
         * 
         * Example:
         * {
         *   "id_history_contest": 100,
         *   "id_history": 200,
         *   "id_bai_kiem_tra": 456
         * }
         * 
         * Response Success:
         * {
         *   "success": true,
         *   "type": "new",
         *   "session_id": 1,
         *   "message": "Bắt đầu session mới"
         * }
         * 
         * Response Need Continue:
         * {
         *   "success": false,
         *   "type": "need_continue",
         *   "session_id": 1,
         *   "status": "auto_ended",
         *   "message": "Có bài làm chưa hoàn thành"
         * }
         */
        Route::post('/start', 'start')->name('heat-user.study-session.start');
        
        /**
         * 2. Tiếp tục session đã tạm dừng (sau khi đóng browser)
         * POST /api/heat-user/study-session/continue
         * 
         * Input:
         * - session_id (required): ID session cũ cần tiếp tục (từ localStorage hoặc check-existing API)
         * 
         * Example:
         * {
         *   "session_id": 1
         * }
         * 
         * Response:
         * {
         *   "success": true,
         *   "session_id": 2,
         *   "old_session_id": 1,
         *   "old_session_duration_minutes": 15.0,
         *   "message": "Tiếp tục làm bài"
         * }
         */
        Route::post('/continue', 'continue')->name('heat-user.study-session.continue');
        
        /**
         * 3. Gửi heartbeat để báo session còn active
         * POST /api/heat-user/study-session/heartbeat
         * 
         * ⚠️ FE phải gọi mỗi 5 phút một lần!
         * 
         * Input:
         * - session_id (required): ID session hiện tại
         * 
         * Example:
         * {
         *   "session_id": 1
         * }
         * 
         * Response:
         * {
         *   "success": true,
         *   "message": "Heartbeat updated"
         * }
         */
        Route::post('/heartbeat', 'heartbeat')->name('heat-user.study-session.heartbeat');
        
        /**
         * 4. Nộp bài và kết thúc session
         * POST /api/heat-user/study-session/submit
         * 
         * Input:
         * - session_id (required): ID session hiện tại
         * 
         * Example:
         * {
         *   "session_id": 1
         * }
         * 
         * Response:
         * {
         *   "success": true,
         *   "duration_minutes": 25.5,
         *   "message": "Đã nộp bài thành công"
         * }
         * 
         * Note: Sau khi gọi API này, FE cần gọi tiếp API EMS để submit exam
         */
        Route::post('/submit', 'submit')->name('heat-user.study-session.submit');
        
        /**
         * 5. Dừng hẳn session (không thể continue, phải start mới)
         * POST /api/heat-user/study-session/stop
         * 
         * Input:
         * - session_id (required): ID session hiện tại
         * 
         * Example:
         * {
         *   "session_id": 1
         * }
         * 
         * Response:
         * {
         *   "success": true,
         *   "session_id": 1,
         *   "duration_minutes": 15.0,
         *   "message": "Đã dừng session thành công. Lần sau cần start mới."
         * }
         * 
         * Note: Khác với close browser, stop sẽ không thể continue
         */
        Route::post('/stop', 'stop')->name('heat-user.study-session.stop');
        
        /**
         * 6. Check xem có session cũ chưa hoàn thành không (để recover session_id)
         * POST /api/heat-user/study-session/check-existing
         * 
         * Use case: FE clear localStorage hoặc user đổi device
         * 
         * Input (chọn 1 trong 2):
         * - id_history (optional): Check theo ID phần thi cụ thể
         * - id_history_contest (optional): Check theo ID contest
         * 
         * Example 1 (Check by id_history):
         * {
         *   "id_history": 200
         * }
         * 
         * Example 2 (Check by id_history_contest):
         * {
         *   "id_history_contest": 100
         * }
         * 
         * Response - Has Existing:
         * {
         *   "success": true,
         *   "data": {
         *     "has_existing": true,
         *     "session_id": 1,
         *     "id_history": 200,
         *     "id_history_contest": 100,
         *     "status": "auto_ended",
         *     "started_at": "2025-12-04T10:00:00Z",
         *     "last_heartbeat_at": "2025-12-04T10:10:00Z",
         *     "message": "Found existing session that can be continued"
         *   }
         * }
         * 
         * Response - No Existing:
         * {
         *   "success": true,
         *   "data": {
         *     "has_existing": false,
         *     "session_id": null,
         *     "message": "No existing session found"
         *   }
         * }
         */
        Route::post('/check-existing', 'checkExistingSession')->name('heat-user.study-session.check-existing');
        
        /**
         * 7. Lấy thống kê thời gian học theo ngày
         * GET /api/heat-user/study-session/statistics
         * 
         * Input (Query params):
         * - from_date (required): Ngày bắt đầu (format: Y-m-d)
         * - to_date (required): Ngày kết thúc (format: Y-m-d)
         * - student_id (optional): ID học sinh (default: current user)
         * 
         * Example:
         * GET /api/heat-user/study-session/statistics?from_date=2025-01-01&to_date=2025-12-31&student_id=123
         * 
         * Response:
         * {
         *   "success": true,
         *   "data": {
         *     "student_id": 123,
         *     "from_date": "2025-01-01",
         *     "to_date": "2025-12-31",
         *     "total_days": 180,
         *     "total_minutes": 5400,
         *     "total_hours": 90,
         *     "total_sessions": 250,
         *     "daily_breakdown": [
         *       {
         *         "date": "2025-12-04",
         *         "total_minutes": 74,
         *         "total_hours": 1.23,
         *         "formatted_time": "01:14",
         *         "session_count": 4
         *       }
         *     ]
         *   }
         * }
         */
        Route::get('/statistics', 'statistics')->name('heat-user.study-session.statistics');
        
        /**
         * 8. Lấy thông tin session active hiện tại (deprecated - dùng check-existing thay thế)
         * GET /api/heat-user/study-session/active
         * 
         * Input (Query params):
         * - id_history (required): ID phần thi
         * 
         * Example:
         * GET /api/heat-user/study-session/active?id_history=200
         * 
         * Response:
         * {
         *   "success": true,
         *   "data": {
         *     "session_id": 1,
         *     "status": "active",
         *     "started_at": "2025-12-04T10:00:00Z",
         *     "last_heartbeat_at": "2025-12-04T10:10:00Z"
         *   }
         * }
         */
        Route::get('/active', 'getActiveSession')->name('heat-user.study-session.active');
        
        /**
         * 9. Lấy tổng thời gian học của 1 phần thi cụ thể (by id_history)
         * GET /api/heat-user/study-session/history-time
         * 
         * Use case: "Học sinh này làm phần Reading mất bao lâu?"
         * 
         * Input (Query params):
         * - id_history (required): ID phần thi
         * - student_id (optional): ID học sinh (default: current user)
         * 
         * Example:
         * GET /api/heat-user/study-session/history-time?id_history=201&student_id=123
         * 
         * Response:
         * {
         *   "success": true,
         *   "data": {
         *     "student_id": 123,
         *     "id_history": 201,
         *     "total_minutes": 35.0,
         *     "formatted_time": "00:35",
         *     "session_count": 2,
         *     "status": "completed",
         *     "first_started_at": "2025-12-04T09:00:00Z",
         *     "completed_at": "2025-12-04T14:20:00Z"
         *   }
         * }
         * 
         * Note: Bao gồm cả các session continue (tổng cộng nhiều sessions)
         */
        Route::get('/history-time', 'getHistoryStudyTime')->name('heat-user.study-session.history-time');
        
        /**
         * 10. Lấy tổng thời gian hoàn thành toàn bộ contest (by id_history_contest)
         * GET /api/heat-user/study-session/contest-time
         * 
         * Use case: "Học sinh này làm bộ đề IELTS mất bao lâu?"
         * 
         * Input (Query params):
         * - id_history_contest (required): ID contest
         * - student_id (optional): ID học sinh (default: current user)
         * 
         * Example:
         * GET /api/heat-user/study-session/contest-time?id_history_contest=100&student_id=123
         * 
         * Response:
         * {
         *   "success": true,
         *   "data": {
         *     "student_id": 123,
         *     "id_history_contest": 100,
         *     "contest_type": 30,
         *     "total_minutes": 120.5,
         *     "formatted_time": "02:00",
         *     "total_sessions": 7,
         *     "parts_completed": 4,
         *     "total_parts": 4,
         *     "completion_percentage": 100,
         *     "status": "completed",
         *     "first_started_at": "2025-12-04T09:00:00Z",
         *     "completed_at": "2025-12-04T16:30:00Z"
         *   }
         * }
         * 
         * Note: Tổng hợp tất cả parts (Reading + Listening + Writing + Speaking)
         */
        Route::get('/contest-time', 'getContestStudyTime')->name('heat-user.study-session.contest-time');
        
        /**
         * 11. Lấy dữ liệu heatmap cho 12 tháng gần nhất
         * GET /api/heat-user/study-session/heatmap
         * 
         * Use case: Hiển thị heatmap calendar với dữ liệu thời gian học theo ngày
         * 
         * Input (Query params):
         * - student_id (optional): ID học sinh (default: from bearer token)
         * 
         * Headers:
         * - Authorization: Bearer {token} (optional, nếu có sẽ lấy student_id từ token)
         * - x-tenant-code: {tenant_code} (optional, nếu có sẽ dùng tenant connection)
         * 
         * Example:
         * GET /api/heat-user/study-session/heatmap
         * GET /api/heat-user/study-session/heatmap?student_id=123
         * 
         * Response:
         * {
         *   "success": true,
         *   "data": {
         *     "student_id": 123,
         *     "from_date": "2024-11-01",
         *     "to_date": "2025-11-30",
         *     "daily_data": [
         *       {
         *         "date": "2024-11-01",
         *         "total_seconds": 3600,
         *         "total_minutes": 60
         *       },
         *       {
         *         "date": "2024-11-02",
         *         "total_seconds": 0,
         *         "total_minutes": 0
         *       }
         *     ]
         *   }
         * }
         * 
         * Note:
         * - Luôn trả về đủ tất cả các ngày trong 12 tháng (từ tháng hiện tại trở về trước)
         * - Ngày không có data sẽ có total_seconds = 0
         * - total_seconds = floor(total_minutes * 60) để đảm bảo tính nhất quán
         * - FE sẽ dùng total_seconds để phân bucket màu và hiển thị tooltip
         */
        Route::get('/heatmap', 'getHeatmapData')->name('heat-user.study-session.heatmap');
        
        /**
         * 12. Debug method: Get raw data for heatmap calculation verification
         * GET /api/heat-user/study-session/heatmap-debug
         * 
         * Input (Query params):
         * - student_id (required): ID học sinh
         * - start_date (required): Ngày bắt đầu (format: Y-m-d)
         * - end_date (required): Ngày kết thúc (format: Y-m-d)
         * 
         * Headers:
         * - x-tenant-code: {tenant_code} (optional)
         * 
         * Example:
         * GET /api/heat-user/study-session/heatmap-debug?student_id=22&start_date=2025-12-06&end_date=2025-12-07
         * 
         * Response:
         * {
         *   "success": true,
         *   "data": {
         *     "student_id": 22,
         *     "date_range": {
         *       "start_date": "2025-12-06",
         *       "end_date": "2025-12-07"
         *     },
         *     "student_scores": {
         *       "count": 5,
         *       "records": [...]
         *     },
         *     "contest_ids": ["69325c4d919d6cbb3dc08719", ...],
         *     "contest_study_times": {
         *       "count": 3,
         *       "records": [...]
         *     },
         *     "daily_data": [...]
         *   }
         * }
         */
        Route::get('/heatmap-debug', 'getDebugHeatmapData')->name('heat-user.study-session.heatmap-debug');
        
        /**
         * 13. Auto-end inactive sessions manually (admin/utility endpoint)
         * POST /api/heat-user/study-session/auto-end-inactive
         * 
         * Use case: Manually trigger the auto-end process for inactive sessions
         * Usually called by cron job, but can also be called manually via API
         * 
         * Headers:
         * - x-tenant-code: {tenant_code} (optional, if not provided will process default connection)
         * 
         * Example:
         * POST /api/heat-user/study-session/auto-end-inactive
         * Headers:
         *   x-tenant-code: tenant1
         * 
         * Response Success:
         * {
         *   "success": true,
         *   "message": "Auto-ended 5 inactive session(s)",
         *   "count": 5,
         *   "tenant_connection": "tenant1"
         * }
         * 
         * Response - No sessions to end:
         * {
         *   "success": true,
         *   "message": "Auto-ended 0 inactive session(s)",
         *   "count": 0,
         *   "tenant_connection": "tenant1"
         * }
         * 
         * Note:
         * - This endpoint uses a cache lock to prevent concurrent execution
         * - If another process is running, it will return count 0 with success true
         * - Sessions are ended based on HEARTBEAT_TIMEOUT_MINUTES (default 10 minutes)
         */
        Route::post('/auto-end-inactive', 'autoEndInactiveSessions')->name('heat-user.study-session.auto-end-inactive');
    });
});
>>>>>>> production
