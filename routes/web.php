<?php


use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SchoolSettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Academic\AcademicSessionController;
use App\Http\Controllers\Academic\SchoolClassController;
use App\Http\Controllers\Academic\SectionController;
use App\Http\Controllers\Academic\SubjectController;
use App\Http\Controllers\Academic\ClassSubjectController;
use App\Http\Controllers\Academic\TimetableController;
use App\Http\Controllers\Staff\DepartmentController;
use App\Http\Controllers\Staff\TeacherController;
use App\Http\Controllers\Staff\StaffController;
use App\Http\Controllers\Staff\TeacherSubjectController;
use App\Http\Controllers\Staff\StaffAttendanceController;
use App\Http\Controllers\Staff\StaffLeaveController;
use App\Http\Controllers\Student\StudentController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/register', [AuthController::class, 'showRegister'])
    ->name('register');

Route::post('/register', [AuthController::class, 'register']);

Route::get('/login', [AuthController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [AuthController::class, 'login']);

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->middleware('can:dashboard.view')->name('dashboard');
    Route::get('/welcome', fn () => redirect()->route('dashboard'))->name('welcome');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    Route::resource('admin/users', UserController::class)->names('admin.users')->middleware('can:users.view');
    Route::resource('admin/roles', RoleController::class)->except('show')->names('admin.roles')->middleware('can:roles.view');
    Route::get('/admin/school-settings', [SchoolSettingsController::class, 'edit'])->middleware('can:school-settings.view')->name('admin.school-settings.edit');
    Route::put('/admin/school-settings', [SchoolSettingsController::class, 'update'])->middleware('can:school-settings.update')->name('admin.school-settings.update');

    Route::prefix('academic')->name('academic.')->group(function (): void {
        Route::patch('sessions/{session}/activate', [AcademicSessionController::class, 'activate'])->middleware('can:academic-sessions.activate')->name('sessions.activate');
        Route::resource('sessions', AcademicSessionController::class)->except('show')->names('sessions')->middleware('can:academic-sessions.view');
        Route::resource('classes', SchoolClassController::class)->except('show')->parameters(['classes' => 'schoolClass'])->names('classes')->middleware('can:classes.view');
        Route::resource('sections', SectionController::class)->except('show')->names('sections')->middleware('can:sections.view');
        Route::resource('subjects', SubjectController::class)->except('show')->names('subjects')->middleware('can:subjects.view');
        Route::get('classes/{schoolClass}/subjects', [ClassSubjectController::class, 'edit'])->middleware('can:class-subjects.manage')->name('classes.subjects.edit');
        Route::put('classes/{schoolClass}/subjects', [ClassSubjectController::class, 'update'])->middleware('can:class-subjects.manage')->name('classes.subjects.update');
        Route::get('timetables/weekly', [TimetableController::class, 'weekly'])->middleware('can:timetables.view')->name('timetables.weekly');
        Route::resource('timetables', TimetableController::class)->except('show')->names('timetables')->middleware('can:timetables.view');
    });

    Route::prefix('staff-management')->name('staff-management.')->group(function (): void {
        Route::resource('departments', DepartmentController::class)->except('show')->middleware('can:departments.view');
        Route::resource('teachers', TeacherController::class)->middleware('can:teachers.view');
        Route::get('teachers/{teacher}/assignments', [TeacherSubjectController::class, 'edit'])->middleware('can:teacher-subjects.manage')->name('teachers.assignments.edit');
        Route::put('teachers/{teacher}/assignments', [TeacherSubjectController::class, 'update'])->middleware('can:teacher-subjects.manage')->name('teachers.assignments.update');
        Route::resource('employees', StaffController::class)->middleware('can:staff.view');
        Route::resource('attendance', StaffAttendanceController::class)->only(['index','store','update','show'])->middleware('can:staff-attendance.view');
        Route::resource('leaves', StaffLeaveController::class)->only(['index','create','store','show'])->parameters(['leaves' => 'leave'])->middleware('can:staff-leaves.view');
        Route::patch('leaves/{leave}/approve', [StaffLeaveController::class, 'approve'])->middleware('can:staff-leaves.approve')->name('leaves.approve');
        Route::patch('leaves/{leave}/reject', [StaffLeaveController::class, 'reject'])->middleware('can:staff-leaves.reject')->name('leaves.reject');
        Route::patch('leaves/{leave}/cancel', [StaffLeaveController::class, 'cancel'])->middleware('can:staff-leaves.cancel')->name('leaves.cancel');
    });

    Route::get('students', [StudentController::class, 'index'])->middleware('can:students.view')->name('students.index');
    Route::get('students/create', [StudentController::class, 'create'])->middleware('can:students.create')->name('students.create');
    Route::post('students', [StudentController::class, 'store'])->middleware('can:students.create')->name('students.store');
    Route::get('students/{student}', [StudentController::class, 'show'])->middleware('can:students.view')->name('students.show');
    Route::get('students/{student}/edit', [StudentController::class, 'edit'])->middleware('can:students.update')->name('students.edit');
    Route::put('students/{student}', [StudentController::class, 'update'])->middleware('can:students.update')->name('students.update');
    Route::patch('students/{student}', [StudentController::class, 'update'])->middleware('can:students.update');
    Route::delete('students/{student}', [StudentController::class, 'destroy'])->middleware('can:students.delete')->name('students.destroy');
    Route::post('students/{student}/enrollments', [StudentController::class, 'enroll'])->middleware('can:student-enrollments.manage')->name('students.enrollments.store');
    Route::post('students/{student}/promotions', [StudentController::class, 'promote'])->middleware('can:student-promotions.manage')->name('students.promotions.store');
    Route::get('students/{student}/promotions/preview', [StudentController::class, 'promotionPreview'])->middleware('can:student-promotions.manage')->name('students.promotions.preview');
    Route::post('students/{student}/documents', [StudentController::class, 'uploadDocument'])->middleware('can:student-documents.manage')->name('students.documents.store');
    Route::get('students/{student}/documents/{document}', [StudentController::class, 'downloadDocument'])->middleware('can:students.view')->name('students.documents.download');
    Route::delete('students/{student}/documents/{document}', [StudentController::class, 'deleteDocument'])->middleware('can:student-documents.manage')->name('students.documents.destroy');

    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::post('/chat/messages', [ChatController::class, 'send'])->middleware('throttle:20,1')->name('chat.send');
    Route::delete('/chat/messages', [ChatController::class, 'clear'])->name('chat.clear');
    Route::post('/chat/conversations/select', [ChatController::class, 'select'])->name('chat.conversations.select');
});

Route::get('/admin/test', function () {
    return view('admin.test');
});
