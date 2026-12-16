<?php
/** @var Router $router */

// Autentikasi
$router->get('/', ['DashboardController', 'index']);
$router->get('/login', ['AuthController', 'loginForm']);
$router->post('/login', ['AuthController', 'login']);
$router->get('/register', ['AuthController', 'registerForm']);
$router->post('/register', ['AuthController', 'register']);
$router->get('/register/done', ['AuthController', 'registerDone']);
$router->post('/logout', ['AuthController', 'logout']);

// Dashboard & umum
$router->get('/agenda', ['DashboardController', 'agenda']);
$router->get('/notifications', ['NotificationController', 'index']);
$router->get('/notifications/{id}/open', ['NotificationController', 'open']);
$router->post('/notifications/read-all', ['NotificationController', 'readAll']);
$router->get('/files/{id}', ['FileController', 'show']);
$router->get('/profile', ['ProfileController', 'edit']);
$router->post('/profile', ['ProfileController', 'update']);
$router->post('/profile/password', ['ProfileController', 'password']);

// Kelas
$router->get('/courses', ['CourseController', 'index']);
$router->get('/catalog', ['CourseController', 'catalog']);
$router->post('/courses/join', ['CourseController', 'joinByCode']);
$router->get('/courses/create', ['CourseController', 'create']);
$router->post('/courses', ['CourseController', 'store']);
$router->get('/courses/{id}', ['CourseController', 'show']);
$router->get('/courses/{id}/edit', ['CourseController', 'edit']);
$router->post('/courses/{id}/update', ['CourseController', 'update']);
$router->post('/courses/{id}/delete', ['CourseController', 'destroy']);
$router->post('/courses/{id}/enroll', ['CourseController', 'enroll']);
$router->post('/courses/{id}/leave', ['CourseController', 'leave']);
$router->post('/courses/{id}/regenerate-code', ['CourseController', 'regenerateCode']);
$router->get('/courses/{id}/members', ['CourseController', 'members']);
$router->post('/courses/{id}/members/add', ['CourseController', 'addMembers']);
$router->post('/courses/{id}/members/{uid}/remove', ['CourseController', 'removeMember']);

// Modul & materi
$router->post('/courses/{id}/modules', ['LessonController', 'storeModule']);
$router->post('/modules/{id}/update', ['LessonController', 'updateModule']);
$router->post('/modules/{id}/delete', ['LessonController', 'deleteModule']);
$router->post('/modules/{id}/move', ['LessonController', 'moveModule']);
$router->get('/modules/{id}/lessons/create', ['LessonController', 'create']);
$router->post('/modules/{id}/lessons', ['LessonController', 'store']);
$router->get('/lessons/{id}', ['LessonController', 'show']);
$router->get('/lessons/{id}/edit', ['LessonController', 'edit']);
$router->post('/lessons/{id}/update', ['LessonController', 'update']);
$router->post('/lessons/{id}/delete', ['LessonController', 'destroy']);
$router->post('/lessons/{id}/move', ['LessonController', 'move']);
$router->post('/lessons/{id}/complete', ['LessonController', 'complete']);

// Tugas
$router->get('/courses/{id}/assignments', ['AssignmentController', 'index']);
$router->get('/courses/{id}/assignments/create', ['AssignmentController', 'create']);
$router->post('/courses/{id}/assignments', ['AssignmentController', 'store']);
$router->get('/assignments/{id}', ['AssignmentController', 'show']);
$router->get('/assignments/{id}/edit', ['AssignmentController', 'edit']);
$router->post('/assignments/{id}/update', ['AssignmentController', 'update']);
$router->post('/assignments/{id}/delete', ['AssignmentController', 'destroy']);
$router->post('/assignments/{id}/submit', ['AssignmentController', 'submit']);
$router->post('/submissions/{id}/grade', ['AssignmentController', 'grade']);

// Kuis
$router->get('/courses/{id}/quizzes', ['QuizController', 'index']);
$router->get('/courses/{id}/quizzes/create', ['QuizController', 'create']);
$router->post('/courses/{id}/quizzes', ['QuizController', 'store']);
$router->get('/quizzes/{id}', ['QuizController', 'show']);
$router->get('/quizzes/{id}/edit', ['QuizController', 'edit']);
$router->post('/quizzes/{id}/update', ['QuizController', 'update']);
$router->post('/quizzes/{id}/delete', ['QuizController', 'destroy']);
$router->post('/quizzes/{id}/questions', ['QuizController', 'storeQuestion']);
$router->post('/quizzes/{id}/import', ['QuizController', 'importQuestions']);
$router->get('/questions/{id}/edit', ['QuizController', 'editQuestion']);
$router->post('/questions/{id}/update', ['QuizController', 'updateQuestion']);
$router->post('/questions/{id}/delete', ['QuizController', 'deleteQuestion']);
$router->post('/quizzes/{id}/start', ['QuizController', 'start']);
$router->get('/attempts/{id}', ['QuizController', 'attempt']);
$router->post('/attempts/{id}/submit', ['QuizController', 'submitAttempt']);
$router->post('/attempts/{id}/delete', ['QuizController', 'deleteAttempt']);

// Pengumuman & diskusi
$router->get('/courses/{id}/announcements', ['AnnouncementController', 'index']);
$router->post('/courses/{id}/announcements', ['AnnouncementController', 'store']);
$router->post('/announcements/{id}/delete', ['AnnouncementController', 'destroy']);
$router->get('/courses/{id}/discussions', ['DiscussionController', 'index']);
$router->post('/courses/{id}/discussions', ['DiscussionController', 'store']);
$router->get('/discussions/{id}', ['DiscussionController', 'show']);
$router->post('/discussions/{id}/reply', ['DiscussionController', 'reply']);
$router->post('/discussions/{id}/delete', ['DiscussionController', 'destroy']);
$router->post('/discussions/{id}/pin', ['DiscussionController', 'pin']);
$router->post('/replies/{id}/delete', ['DiscussionController', 'deleteReply']);

// Nilai
$router->get('/grades', ['GradeController', 'mine']);
$router->get('/courses/{id}/grades', ['GradeController', 'course']);
$router->get('/courses/{id}/grades/export', ['GradeController', 'export']);

// Administrasi
$router->get('/admin/users', ['AdminController', 'users']);
$router->get('/admin/users/create', ['AdminController', 'userCreate']);
$router->post('/admin/users', ['AdminController', 'userStore']);
$router->get('/admin/users/import', ['AdminController', 'importForm']);
$router->post('/admin/users/import', ['AdminController', 'import']);
$router->get('/admin/users/template', ['AdminController', 'importTemplate']);
$router->get('/admin/users/{id}/edit', ['AdminController', 'userEdit']);
$router->post('/admin/users/{id}/update', ['AdminController', 'userUpdate']);
$router->post('/admin/users/{id}/delete', ['AdminController', 'userDelete']);
$router->post('/admin/users/{id}/toggle', ['AdminController', 'userToggle']);
$router->get('/admin/registrations', ['AdminController', 'registrations']);
$router->post('/admin/registrations/bulk', ['AdminController', 'registrationBulk']);
$router->post('/admin/registrations/{id}/approve', ['AdminController', 'registrationApprove']);
$router->post('/admin/registrations/{id}/reject', ['AdminController', 'registrationReject']);
$router->post('/admin/registrations/{id}/delete', ['AdminController', 'registrationDelete']);
$router->get('/admin/categories', ['AdminController', 'categories']);
$router->post('/admin/categories', ['AdminController', 'categoryStore']);
$router->post('/admin/categories/{id}/update', ['AdminController', 'categoryUpdate']);
$router->post('/admin/categories/{id}/delete', ['AdminController', 'categoryDelete']);
$router->get('/admin/settings', ['AdminController', 'settings']);
$router->post('/admin/settings', ['AdminController', 'saveSettings']);
