<?php

use App\Http\Controllers\ApiEmsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\RubricScoreController;
use App\Http\Controllers\UserController;
<<<<<<< HEAD
use App\Http\Controllers\ProductController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\ClassController;
use App\Http\Controllers\AuthSSOController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\RubricTemplateController;
use App\Jobs\DemoJob;
use Illuminate\Support\Facades\Route;
use App\Services\ICANIDService;
use App\Http\Controllers\ICANIDController;
=======
use App\Http\Controllers\ApiController;
use App\Http\Controllers\TrainingController;
use App\Http\Controllers\ChatAiCase1Controller;
use App\Http\Controllers\ChatAiCase2Controller;
use App\Http\Controllers\ChatAiCase3Controller;
use App\Http\Controllers\OpenAiContextController;
use App\Jobs\DemoJob;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\VideoController;
use App\Http\Controllers\VideoAiController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\MoodleCategoryController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DomainMaintenanceController;
>>>>>>> production

Route::get('/', function () {
    return view('welcome');
});
Route::get('/token', function () {
    return csrf_token();
});

Route::resource('rubric-templates', RubricTemplateController::class)->middleware(['auth', 'verified'])->names('rubric_templates');
Route::get('/rubric-templates/ajax/ems-types-and-api-moodles', [RubricTemplateController::class, 'getDataInPopupRubricTemplate']);
Route::post('/rubric-templates/ajax/update-rubric-template-id-in-api-ems-and-api-moodles', [RubricTemplateController::class, 'updateDataInPopupRubricTemplate']);

Route::resource('api-ems', ApiEmsController::class)->names('api_ems');

Route::resource('rubric-scores', RubricScoreController::class)->names('rubric_scores');

Route::resource('courses', CourseController::class)->names('courses');


Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::prefix('open-ai-context')->middleware('menu.permission:context')->group(function () {
        Route::get('/', [OpenAiContextController::class, 'index'])->name('open_ai_context.index');
        Route::get('/create', [OpenAiContextController::class, 'create'])->name('open_ai_context.create');
        Route::post('/store', [OpenAiContextController::class, 'store'])->name('open_ai_context.store');
        Route::get('/{id}/edit', [OpenAiContextController::class, 'edit'])->name('open_ai_context.edit');
        Route::put('/{id}', [OpenAiContextController::class, 'update'])->name('open_ai_context.update');
        Route::delete('/{id}', [OpenAiContextController::class, 'destroy'])->name('open_ai_context.destroy');

    });
    
    // Moodle Category Management View Route
    Route::middleware('menu.permission:moodle-category')->group(function () {
        Route::get('/moodle-category', [MoodleCategoryController::class, 'index'])->name('moodle_category.index');
        Route::get('/moodle-category/course/{courseId}/detail', [MoodleCategoryController::class, 'showCourseDetail'])->name('moodle.course.detail');
    });
    
    // Quote Management Routes
    Route::prefix('quotes')->middleware('menu.permission:quotes')->name('quotes.')->group(function () {
        Route::get('/', [QuoteController::class, 'indexView'])->name('index');
        Route::post('/', [QuoteController::class, 'storeWeb'])->name('store');
        Route::put('/{id}', [QuoteController::class, 'updateWeb'])->name('update');
        Route::delete('/{id}', [QuoteController::class, 'destroyWeb'])->name('destroy');
    });
    
    // Video Generation Routes
    Route::prefix('video-generation')->name('video-generation.')->group(function () {
        Route::get('/', [App\Http\Controllers\VideoGenerationController::class, 'index'])->name('index');
        Route::post('/', [App\Http\Controllers\VideoGenerationController::class, 'store'])->name('store');
    });
    
    // Contact Management Routes (CRM)
    Route::prefix('contacts')->middleware('menu.permission:contacts')->name('contacts.')->group(function () {
        Route::get('/', [ContactController::class, 'index'])->name('index');
        Route::get('/{id}', [ContactController::class, 'show'])->name('show');
        Route::post('/{id}/mark-processed', [ContactController::class, 'markAsProcessed'])->name('mark-processed');
        Route::post('/{id}/mark-pending', [ContactController::class, 'markAsPending'])->name('mark-pending');
        Route::post('/{id}/update-note', [ContactController::class, 'updateNote'])->name('update-note');
    });

    // Station Analysis Routes - Phân tích ảnh trạm viễn thông
    Route::prefix('station-analysis')->name('station-analysis.')->group(function () {
        Route::get('/', [App\Http\Controllers\StationAnalysisController::class, 'indexView'])->name('index');
        Route::get('/create', [App\Http\Controllers\StationAnalysisController::class, 'createView'])->name('create');
        Route::post('/', [App\Http\Controllers\StationAnalysisController::class, 'storeWeb'])->name('store');
        Route::get('/{id}', [App\Http\Controllers\StationAnalysisController::class, 'showView'])->name('show');
        Route::get('/{id}/edit', [App\Http\Controllers\StationAnalysisController::class, 'editView'])->name('edit');
        Route::put('/{id}', [App\Http\Controllers\StationAnalysisController::class, 'updateWeb'])->name('update');
        Route::delete('/{id}', [App\Http\Controllers\StationAnalysisController::class, 'destroyWeb'])->name('destroy');
    });

    // Station Group Routes - Quản lý nhóm trạm
    Route::prefix('station-groups')->name('station-groups.')->group(function () {
        Route::get('/', [App\Http\Controllers\StationGroupController::class, 'index'])->name('index');
        Route::get('/create', [App\Http\Controllers\StationGroupController::class, 'create'])->name('create');
        Route::post('/', [App\Http\Controllers\StationGroupController::class, 'store'])->name('store');
        Route::get('/{id}', [App\Http\Controllers\StationGroupController::class, 'show'])->name('show');
        Route::get('/{id}/edit', [App\Http\Controllers\StationGroupController::class, 'edit'])->name('edit');
        Route::put('/{id}', [App\Http\Controllers\StationGroupController::class, 'update'])->name('update');
        Route::delete('/{id}', [App\Http\Controllers\StationGroupController::class, 'destroy'])->name('destroy');
        Route::get('/{id}/export-csv', [App\Http\Controllers\StationGroupController::class, 'exportCsv'])->name('export-csv');
    });

    // Lesson Steps Management Routes
    Route::prefix('lesson-steps')->name('lesson-steps.')->group(function () {
        Route::get('/', [App\Http\Controllers\LessonStepsController::class, 'index'])->name('index');
        Route::get('/create', [App\Http\Controllers\LessonStepsController::class, 'create'])->name('create');
        Route::post('/', [App\Http\Controllers\LessonStepsController::class, 'store'])->name('store');
        Route::get('/sample/download', [App\Http\Controllers\LessonStepsController::class, 'downloadSample'])->name('sample');
        Route::get('/{courseId}', [App\Http\Controllers\LessonStepsController::class, 'showCourse'])->name('course.show');
        Route::get('/{courseId}/lesson/{lessonId}', [App\Http\Controllers\LessonStepsController::class, 'showLesson'])->name('lesson.show');
        Route::post('/{courseId}/sync-moodle', [App\Http\Controllers\LessonStepsController::class, 'syncToMoodle'])->name('course.sync-moodle');
    });
});
Route::get('/dashboard', [HomeController::class, 'index1'])->middleware(['auth', 'verified'])->name('dashboard');

require __DIR__.'/auth.php';

// Lumos Authentication Routes
Route::middleware('guest')->prefix('lumos')->name('lumos.')->group(function () {
    Route::get('/login', [App\Http\Controllers\Lumos\LumosAuthController::class, 'create'])->name('login');
    Route::post('/login', [App\Http\Controllers\Lumos\LumosAuthController::class, 'store'])->name('login.store');
});

// Lumos Authenticated Routes
Route::middleware(['lumos.auth'])->prefix('lumos')->name('lumos.')->group(function () {
    Route::match(['get', 'post'], '/logout', [App\Http\Controllers\Lumos\LumosAuthController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', [App\Http\Controllers\Lumos\LumosDashboardController::class, 'index'])->name('dashboard');
    
    // Student routes
    Route::prefix('students')->name('students.')->group(function () {
        Route::get('/', [App\Http\Controllers\Lumos\LumosStudentController::class, 'index'])->name('index');
    });
    
    // Activity assignment
    Route::post('/assign-activities', [App\Http\Controllers\Lumos\LumosStudentController::class, 'assignActivities'])->name('assign-activities');
    Route::get('/student-courses', [App\Http\Controllers\Lumos\LumosStudentController::class, 'getStudentCourses'])->name('student-courses');
    Route::get('/course-activities', [App\Http\Controllers\Lumos\LumosStudentController::class, 'getCourseActivities'])->name('course-activities');
    
    // Reading and Mock Contest assignment
    Route::get('/readings', [App\Http\Controllers\Lumos\LumosStudentController::class, 'getReadings'])->name('readings');
    Route::get('/mock-contests', [App\Http\Controllers\Lumos\LumosStudentController::class, 'getMockContests'])->name('mock-contests');
    Route::post('/assign-reading', [App\Http\Controllers\Lumos\LumosStudentController::class, 'assignReading'])->name('assign-reading');
    Route::post('/assign-mock-contest', [App\Http\Controllers\Lumos\LumosStudentController::class, 'assignMockContest'])->name('assign-mock-contest');
    
    // Admin routes - Only for lumos admin
    Route::middleware(['lumos.role:1'])->prefix('admin')->name('admin.')->group(function () {
        Route::prefix('classes')->name('classes.')->group(function () {
            Route::get('/', [App\Http\Controllers\LumosClassController::class, 'index'])->name('index');
            Route::get('/create', [App\Http\Controllers\LumosClassController::class, 'create'])->name('create');
            Route::post('/', [App\Http\Controllers\LumosClassController::class, 'store'])->name('store');
            Route::get('/edit/{id}', [App\Http\Controllers\LumosClassController::class, 'edit'])->name('edit');
            Route::put('/{id}', [App\Http\Controllers\LumosClassController::class, 'update'])->name('update');
            Route::get('/delete/{id}', [App\Http\Controllers\LumosClassController::class, 'destroy'])->name('delete');
        });
        
        // Reading Management Routes (Admin only)
        Route::prefix('readings')->name('readings.')->group(function () {
            Route::get('/', [App\Http\Controllers\Lumos\LumosController::class, 'index'])->name('index');
            Route::get('/create', function () {
                return view('lumos.tool');
            })->name('create');
            Route::post('/', [App\Http\Controllers\Lumos\LumosController::class, 'store'])->name('store');
            Route::get('/{id}/edit', [App\Http\Controllers\Lumos\LumosController::class, 'edit'])->name('edit');
            Route::put('/{id}', [App\Http\Controllers\Lumos\LumosController::class, 'update'])->name('update');
            Route::delete('/{id}', [App\Http\Controllers\Lumos\LumosController::class, 'destroy'])->name('destroy');
            Route::get('/{id}', [App\Http\Controllers\Lumos\LumosController::class, 'show'])->name('show');
        });
    });
});
Route::middleware(['auth', 'admin'])->group(function () {

<<<<<<< HEAD
    Route::get('admin/dashboard', [HomeController::class, 'index']);

=======
    // Admin dashboard
    Route::get('admin/dashboard', [HomeController::class, 'index'])->name('admin.dashboard');
 
>>>>>>> production
    Route::get('/admin/users', [UserController::class, 'index'])->name('admin/users');
    Route::get('/admin/users/create', [UserController::class, 'create'])->name('admin/users/create');
    Route::post('/admin/users/save', [UserController::class, 'store'])->name('admin/users/save');
    Route::get('/admin/users/edit/{id}', [UserController::class, 'edit'])->name('admin/users/edit');
    Route::put('/admin/users/edit/{id}', [UserController::class, 'update'])->name('admin/users/update');
    Route::get('/admin/users/delete/{id}', [UserController::class, 'delete'])->name('admin/users/delete');

    // Token Management Routes - Only Admin
    Route::prefix('admin/token')->middleware('menu.permission:token-management')->name('token.')->group(function () {
        Route::get('/set', [App\Token\Http\Controllers\TokenController::class, 'showSetTokenForm'])->name('set-form');
        Route::post('/set', [App\Token\Http\Controllers\TokenController::class, 'setTokenWeb'])->name('set');
    });

    // Domain Maintenance Management Routes - Only Admin
    Route::prefix('admin/domain-maintenances')->name('domain-maintenances.')->group(function () {
        Route::get('/', [DomainMaintenanceController::class, 'index'])->name('index');
        Route::get('/create', [DomainMaintenanceController::class, 'create'])->name('create');
        Route::post('/', [DomainMaintenanceController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [DomainMaintenanceController::class, 'edit'])->name('edit');
        Route::put('/{id}', [DomainMaintenanceController::class, 'update'])->name('update');
        Route::delete('/{id}', [DomainMaintenanceController::class, 'destroy'])->name('destroy');
    });
    
    // Student Assignment Routes - Admin can assign activities, readings, and mock contests
    Route::prefix('admin/students')->name('admin.students.')->group(function () {
        Route::get('/', [App\Http\Controllers\Admin\AdminStudentController::class, 'index'])->name('index');
        
        // Get student courses and activities (for LMS activities)
        Route::get('/student-courses', [App\Http\Controllers\Admin\AdminStudentController::class, 'getStudentCourses'])->name('student-courses');
        Route::get('/course-activities', [App\Http\Controllers\Admin\AdminStudentController::class, 'getCourseActivities'])->name('course-activities');
        Route::post('/assign-activities', [App\Http\Controllers\Admin\AdminStudentController::class, 'assignActivities'])->name('assign-activities');
        
        // Get readings and mock contests
        Route::get('/readings', [App\Http\Controllers\Admin\AdminStudentController::class, 'getReadings'])->name('readings');
        Route::get('/mock-contests', [App\Http\Controllers\Admin\AdminStudentController::class, 'getMockContests'])->name('mock-contests');
        
        // Assign readings and mock contests (with source = 'lms')
        Route::post('/assign-reading', [App\Http\Controllers\Admin\AdminStudentController::class, 'assignReading'])->name('assign-reading');
        Route::post('/assign-mock-contest', [App\Http\Controllers\Admin\AdminStudentController::class, 'assignMockContest'])->name('assign-mock-contest');
    });
});

Route::get('/test-queue', [HomeController::class, 'testQueue'])->middleware('auth')->name('testQueue');

Route::get('/test-streaming', [HomeController::class, 'testStreaming'])->middleware('auth')->name('testStreaming');

<<<<<<< HEAD
Route::get('/test-chat', [HomeController::class, 'testChat'])->middleware('auth')->name('testChat');

Route::get('/products', [ProductController::class, 'index'])->middleware('auth')->name('course.index');
Route::get('/product/detail/{course_id}', [ProductController::class, 'detail'])->middleware('auth')->name('course.detail');

Route::get('/load-image-form', function () {
    return view('template.edit_image_form');
})->name('load.image.form');

Route::get('/teacher/index', [TeacherController::class, 'index'])->middleware('auth')->name('teacher.index');
Route::post('/teacher/delete', [TeacherController::class, 'delete'])->middleware('auth')->name('teacher.delete');

Route::get('/class/index', [ClassController::class, 'index'])->middleware('auth')->name('class.index');
Route::get('/class/add', [ClassController::class, 'add'])->middleware('auth')->name('class.add');
Route::post('/class/store', [ClassController::class, 'store'])->middleware('auth')->name('class.store');
Route::get('/class/search', [ClassController::class, 'search'])->middleware('auth')->name('class.search');
Route::get('/class/edit/{id}', [ClassController::class, 'edit'])->middleware('auth')->name('class.edit');
Route::post('/class/update/{id}', [ClassController::class, 'update'])->middleware('auth')->name('class.update');
Route::post('/class/delete', [ClassController::class, 'delete'])->middleware('auth')->name('class.delete');
Route::post('/class/import', [ClassController::class, 'import'])->middleware('auth')->name('class.import');

Route::get('/ssologin', function () {
    return Socialite::driver('keycloak')->redirect();
})->name('ssologin');

Route::get('/callback', [AuthSSOController::class, 'keycloakCallback']);

Route::post('/ssologout', function () {
    // return 'logout';
    Auth::logout(); // Đăng xuất khỏi Laravel
    session()->invalidate(); // Hủy phiên hiện tại
    session()->regenerateToken(); // Tạo token CSRF mới

    // Lấy thông tin từ .env
    $keycloakUrl = env('KEYCLOAK_BASE_URL');
    $realm = env('KEYCLOAK_REALM');
    $redirectUri = env('KEYCLOAK_REDIRECT_URI', url('/')); // Mặc định là URL của app nếu không có

    // Điều hướng người dùng về trang đăng xuất của Keycloak
    return redirect("{$keycloakUrl}/realms/{$realm}/protocol/openid-connect/logout?redirect_uri=" . urlencode($redirectUri));
})->name('ssologout');
=======
Route::get('chat/ai/case1', [ChatAiCase1Controller::class, 'index'])->middleware('auth')->name('chat.ai.index');
Route::get('chat/ai/case2', [ChatAiCase2Controller::class, 'index'])->middleware('auth')->name('chat.ai.case2.index');
Route::get('chat/ai/case3', [ChatAiCase3Controller::class, 'index'])->middleware('auth')->name('chat.ai.case3.index');

//test task 1
Route::get('chat/task1', [TrainingController::class, 'chatTask1'])->middleware('auth')->name('chat.task1');
>>>>>>> production

Route::get('/test-srt', [HomeController::class, 'srt'])->name('srt');


// Route::prefix('open-ai-context')->group(function () {

//     Route::get('/', [OpenAiContextController::class, 'index'])->name('open_ai_context.index');
//     Route::get('/create', [OpenAiContextController::class, 'create'])->name('open_ai_context.create');
//     Route::post('/store', [OpenAiContextController::class, 'store'])->name('open_ai_context.store');
//     Route::get('/{id}/edit', [OpenAiContextController::class, 'edit'])->name('open_ai_context.edit');
//     Route::put('/{id}', [OpenAiContextController::class, 'update'])->name('open_ai_context.update');
//     Route::delete('/{id}', [OpenAiContextController::class, 'destroy'])->name('open_ai_context.destroy');

// });

Route::prefix('video-ai')->middleware(['auth', 'menu.permission:video-ai'])->name('video-ai.')->group(function () {
    Route::get('/', [VideoAiController::class, 'index'])->name('index');
    Route::get('/user/{userId}', [VideoAiController::class, 'userFiles'])->name('user-files');
    Route::get('/user/{userId}/edit/{fileName}', [VideoAiController::class, 'edit'])->name('edit');
    Route::post('/user/{userId}/update/{fileName}', [VideoAiController::class, 'update'])->name('update');
});

// Category management routes
Route::prefix('categories')->name('categories.')->group(function () {
    Route::get('/', [CategoryController::class, 'index'])->name('index');
    Route::post('/', [CategoryController::class, 'store'])->name('store');
    Route::put('/{id}', [CategoryController::class, 'update'])->name('update');
    Route::delete('/{id}', [CategoryController::class, 'destroy'])->name('destroy');
    Route::get('/{id}/contexts', [CategoryController::class, 'getContextsByCategory'])->name('contexts');
});

// SEO Article Management Routes
Route::prefix('seo')->middleware('auth')->name('seo.')->group(function () {
    Route::get('/article-generator', [App\Http\Controllers\Seo\SeoArticleController::class, 'showGeneratorPage'])->name('article.generator');
    Route::get('/article-preview', [App\Http\Controllers\Seo\SeoArticleController::class, 'showPreviewPage'])->name('article.preview');
    Route::get('/articles/list', [App\Http\Controllers\Seo\SeoArticleController::class, 'listArticles'])->name('articles.list');
    Route::get('/articles/{id}', [App\Http\Controllers\Seo\SeoArticleController::class, 'showArticle'])->name('articles.show');
    Route::get('/articles/{id}/download', [App\Http\Controllers\Seo\SeoArticleController::class, 'downloadWordFile'])->name('articles.download');
    Route::post('/articles/{id}/regenerate', [App\Http\Controllers\Seo\SeoArticleController::class, 'regenerateWordFile'])->name('articles.regenerate');
    Route::post('/articles/regenerate-all', [App\Http\Controllers\Seo\SeoArticleController::class, 'regenerateAllWordFiles'])->name('articles.regenerate.all');
});

// Test Word file download page
Route::get('/test-word', function() {
    return view('test-word-download');
})->name('test.word.page');

// Test route for Word file download
Route::get('/test-word-download', function() {
    $testFile = storage_path('app/test_word_file.docx');
    
    if (!file_exists($testFile)) {
        abort(404, 'Test file not found. Run: php test_word_generation.php');
    }
    
    return response()->download($testFile, 'test_article.docx', [
        'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'Content-Disposition' => 'attachment; filename="test_article.docx"',
        'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
        'Pragma' => 'public',
        'Expires' => '0'
    ]);
})->name('test.word.download');

// Test route for REAL HTML Word file download
Route::get('/test-real-word-download', function() {
    $testFile = storage_path('app/test_real_html.docx');
    
    if (!file_exists($testFile)) {
        abort(404, 'Test file not found. Run: php test_real_html.php');
    }
    
    return response()->download($testFile, 'test_real_article.docx', [
        'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'Content-Disposition' => 'attachment; filename="test_real_article.docx"',
        'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
        'Pragma' => 'public',
        'Expires' => '0'
    ]);
})->name('test.real.word.download');

Route::get('/loginstudent', function (ICANIDService $icanidService) {
    return redirect($icanidService->login());
})->name('loginstudent');

Route::get('/callbackstudent', function (ICANIDService $icanidService) {
    $data = $icanidService->handleCallback();

    // Lưu thông tin user vào session hoặc database nếu cần
    session(['ican_user' => $data['user']]);

    return redirect('/home');
})->name('callbackstudent');

Route::get('/logoutstudent', function (ICANIDService $icanidService) {
    $icanidService->logout();
    session()->forget('ican_user');

    return redirect('/');
})->name('logoutstudent');

//sso icanid
Route::get('/login-icanid', [ICANIDController::class, 'login'])->name('loginicanid');
Route::get('/auth-callback', [ICANIDController::class, 'callback']);

Route::get('/ssouser/teacher/index', [AuthSSOController::class, 'sso_teacher'])->middleware('auth')->name('ssouser.teacher.index');
Route::get('/ssouser/teacher/search', [AuthSSOController::class, 'sso_teacher_search'])->middleware('auth')->name('ssouser.teacher.search');

Route::get('/role/index', [RoleController::class, 'index'])->middleware('auth')->name('role.index');
Route::get('/role/add', [RoleController::class, 'add'])->middleware('auth')->name('role.add');
Route::post('/role/store', [RoleController::class, 'store'])->middleware('auth')->name('role.store');
Route::get('/role/edit/{id}', [RoleController::class, 'edit'])->middleware('auth')->name('role.edit');
Route::post('/role/update/{id}', [RoleController::class, 'update'])->middleware('auth')->name('role.update');
Route::post('/role/delete', [RoleController::class, 'delete'])->middleware('auth')->name('role.delete');
Route::get('/role/assigns/{id}', [RoleController::class, 'assignsIndex'])->middleware('auth')->name('role.assigns');
Route::post('/role/assignUser', [RoleController::class, 'assignUsers'])->middleware('auth')->name('role.assignUser');

Route::get('/permission/index', [RoleController::class, 'permissionIndex'])->middleware('auth')->name('permission.index');
Route::get('/permission/add', [RoleController::class, 'permissionAdd'])->middleware('auth')->name('permission.add');
Route::post('/permission/store', [RoleController::class, 'permissionStore'])->middleware('auth')->name('permission.store');
Route::get('/permission/edit/{id}', [RoleController::class, 'permissionEdit'])->middleware('auth')->name('permission.edit');
Route::post('/permission/update/{id}', [RoleController::class, 'permissionUpdate'])->middleware('auth')->name('permission.update');
Route::post('/permission/delete', [RoleController::class, 'permissionDelete'])->middleware('auth')->name('permission.delete');
