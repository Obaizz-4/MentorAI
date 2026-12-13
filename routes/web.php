<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/
use App\Http\Controllers\UserrController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TutorController;
// Route::get('/', function () {
//     return view('landingPage');
// });
use App\Http\Controllers\LandingController;
Route::get('/', [\App\Http\Controllers\LandingController::class, 'index'])->name('landing');



Route::get('/quiz',[UserrController::class,'quiz'])->name('student.quiz-analysis');

Route::get('/login',[UserrController::class,'get_login'])->name('Auth.loginpage');
Route::post('/reg', [UserrController::class, 'store'])->name('user.register');
Route::post('/loginn', [UserrController::class, 'loginn'])->name('user.login');

Route::get('/alogin', [UserrController::class, 'AdminLogin'])->name('admin.login');
Route::get('/Tlogin', [TutorController::class, 'TutorLogin'])->name('tutor.login');
Route::get('/Slogin', [StudentController::class, 'StudentLogin'])->name('student.login');
Route::get('/logout', [UserrController::class, 'logout'])->name('logout');



Route::prefix('tutor')->group(function () {
    Route::get('/profiles', [TutorController::class, 'TutorProfile'])->name('tutor.profiles');
    Route::post('/profiles', [TutorController::class, 'store'])->name('tutor.profiles.store');
    Route::get('/profiles/{id}', [TutorController::class, 'show'])->name('tutor.profiles.show');
    Route::put('/profiles/{id}', [TutorController::class, 'update'])->name('tutor.profiles.update');
    Route::delete('/profiles/{id}', [TutorController::class, 'destroy'])->name('tutor.profiles.destroy');
    Route::get('/my-profiles', [TutorController::class, 'getMyProfiles'])->name('tutor.my-profiles');
});

use App\Http\Controllers\AdminController;
// Admin Tutor Verification Routes



// Admin Tutor Verification Routes
Route::prefix('admin')->group(function () {
    // FIXED: Remove duplicate 'admin' from these paths
    Route::get('/tutor-verification', [AdminController::class, 'tutorVerification'])->name('admin.tutor.verification');
    Route::post('/tutor/{id}/approve', [AdminController::class, 'approveTutor'])->name('admin.tutor.approve');
    Route::post('/tutor/{id}/reject', [AdminController::class, 'rejectTutor'])->name('admin.tutor.reject');
    Route::get('/tutor/{id}/view', [AdminController::class, 'viewTutorDetails'])->name('admin.tutor.view');
});




// student see and book tutor
Route::get('/student/find-tutorss', [StudentController::class, 'findTutorss'])->name('Student_all-profiles');
Route::get('/student/find-tutors', [StudentController::class, 'findTutors'])->name('Student_find-tutors');
Route::get('/student/tutor-details/{id}', [StudentController::class, 'getTutorDetails'])->name('student.tutor.details');
Route::post('/student/book-tutor', [StudentController::class, 'bookTutor'])->name('student.book.tutor');
Route::get('/student/my-bookings', [StudentController::class, 'myBookings'])->name('student.my.bookings');
Route::post('/student/cancel-booking/{id}', [StudentController::class, 'cancelBooking'])->name('student.cancel.booking');
// In routes/web.php - Add this route
Route::get('/student/tutor-reviews/{tutorId}', [StudentController::class, 'getTutorReviews'])->name('student.tutor.reviews');


// tutor see booking requests in 
// Tutor routes (no auth middleware)
Route::get('/tutor/bookings-requests', [TutorController::class, 'bookingRequests'])->name('tutor.bookings_requests');
Route::get('/tutor/booking-details/{id}', [TutorController::class, 'getBookingDetails'])->name('tutor.booking.details');
Route::post('/tutor/booking-accept/{id}', [TutorController::class, 'acceptBooking'])->name('tutor.booking.accept');
Route::post('/tutor/booking-reject/{id}', [TutorController::class, 'rejectBooking'])->name('tutor.booking.reject');



// tutor see his booked profiles in my booking tab


// Tutor My Bookings Routes
Route::get('/tutor/my-bookings', [TutorController::class, 'myBookings'])->name('tutor.my_bookings');
Route::get('/tutor/booking-detail/{id}', [TutorController::class, 'getBookingDetail'])->name('tutor.booking.detail');
Route::post('/tutor/booking-cancel/{id}', [TutorController::class, 'cancelBooking'])->name('tutor.booking.cancel');
Route::post('/tutor/booking-complete/{id}', [TutorController::class, 'completeBooking'])->name('tutor.booking.complete');






// Student session routes

// student see my session tab
Route::get('/student/my-sessions', [StudentController::class, 'mySessions'])->name('Student_my-sessions');
Route::post('/student/cancel-booking/{id}', [StudentController::class, 'cancelBookingg'])->name('student.cancel-booking');
Route::get('/student/booking-details/{id}', [StudentController::class, 'getBookingDetails'])->name('student.booking-details');



// Add these to your routes file
Route::get('/tutor/class-timing/{id}', [TutorController::class, 'getClassTiming'])->name('tutor.class.timing');
Route::post('/tutor/start-session-track/{id}', [TutorController::class, 'startSessionTrack'])->name('tutor.start.session.track');







// student message to tutor

use App\Http\Controllers\MessagesController;

// Student Routes
Route::prefix('student')->group(function () {
    // Messages - Student specific
    Route::get('/messages', [MessagesController::class, 'index'])->name('student.messages');
    Route::get('/messages/get-messages', [MessagesController::class, 'getMessages']);
    Route::post('/messages/send', [MessagesController::class, 'sendMessage']);
    Route::post('/messages/start-conversation', [MessagesController::class, 'startConversation']);
    Route::get('/messages/unread-count', [MessagesController::class, 'getUnreadCount']);
    Route::get('/messages/unread-counts', [MessagesController::class, 'getUnreadCounts']);
    Route::get('/messages/unread-conversations', [MessagesController::class, 'getUnreadConversations']);
    Route::post('/messages/mark-read', [MessagesController::class, 'markMessagesAsRead']);
    Route::get('/messages/search', [MessagesController::class, 'searchMessages']);
    Route::delete('/messages/{messageId}', [MessagesController::class, 'deleteMessage']);
});

// Tutor Routes
Route::prefix('tutor')->group(function () {
    // Messages - Tutor specific (using same controller)
    Route::get('/messages', [MessagesController::class, 'index'])->name('tutor.messages');
    Route::get('/messages/get-messages', [MessagesController::class, 'getMessages']);
    Route::post('/messages/send', [MessagesController::class, 'sendMessage']);
    Route::get('/messages/unread-count', [MessagesController::class, 'getUnreadCount']);
    Route::get('/messages/unread-counts', [MessagesController::class, 'getUnreadCounts']);
    Route::get('/messages/unread-conversations', [MessagesController::class, 'getUnreadConversations']);
    Route::post('/messages/mark-read', [MessagesController::class, 'markMessagesAsRead']);
    Route::get('/messages/search', [MessagesController::class, 'searchMessages']);
    Route::delete('/messages/{messageId}', [MessagesController::class, 'deleteMessage']);
});




// student give reviews to tutor
Route::get('/student/review-form/{bookingId}', [App\Http\Controllers\ReviewController::class, 'showReviewForm']);
Route::post('/student/submit-review/{bookingId}', [App\Http\Controllers\ReviewController::class, 'storeReview']);
Route::get('/student/get-review/{bookingId}', [App\Http\Controllers\ReviewController::class, 'getReview']);
// Review routes (updated)
Route::get('/student/review-data/{bookingId}', [App\Http\Controllers\ReviewController::class, 'getReviewData']);
Route::post('/student/submit-review/{bookingId}', [App\Http\Controllers\ReviewController::class, 'storeOrUpdateReview']);
Route::delete('/student/delete-review/{bookingId}', [App\Http\Controllers\ReviewController::class, 'deleteReview']); // Optional














// routes/web.php



// Tutor routes (no auth middleware) yeh use ni horhy actually yeh dashbord ka liye hain 
Route::get('/tutor/dashboard', [TutorController::class, 'TutorLogin'])->name('tutor.logi');
Route::get('/tutor/reviews-data', [TutorController::class, 'getReviewsData'])->name('tutor.reviews.data');
Route::get('/tutor/profile-reviews/{profileId}', [TutorController::class, 'getProfileReviews'])->name('tutor.profile.reviews');
Route::get('/tutor/review-booking-details/{reviewId}', [TutorController::class, 'getReviewBookingDetails'])->name('tutor.review.booking.details');


// tutor review tab routes
Route::get('/tutor/reviews', [TutorController::class, 'showReviews'])->name('tutor.reviews');
Route::get('/tutor/reviews/json', [TutorController::class, 'getReviewsJson'])->name('tutor.reviews.json');

// tutor earning tab routes
Route::get('/tutor/earning', [TutorController::class, 'earning'])->name('tutor.earning');


// Admin manage users usermangementtabs

Route::get('/admin/users-management', [AdminController::class, 'usersManagement'])->name('admin.users_magement');

Route::delete('/admin/users/student/{id}', [AdminController::class, 'deleteStudent'])->name('admin.delete.student');
Route::delete('/admin/users/tutor/{id}', [AdminController::class, 'deleteTutor'])->name('admin.delete.tutor');
Route::get('/admin/users/chart-data', [AdminController::class, 'getChartData'])->name('admin.chart.data');
Route::get('/admin/users/stats', [AdminController::class, 'getUserStats'])->name('admin.user.stats');



Route::get('/student/payments', [StudentController::class, 'index'])->name('student.payments');
Route::get('/student/invoice/{id}', [StudentController::class, 'downloadInvoice'])->name('student.invoice');
Route::post('/student/cancel-booking', [StudentController::class, 'cancelBookinggg'])->name('student.cancel-booking');
Route::get('/student/payments/chart-data', [StudentController::class, 'getChartData'])->name('student.payments.chart');


Route::get('/verify-email/{token}', [UserrController::class, 'verifyEmail'])
     ->name('email.verify');

Route::post('/resend-verification', [UserrController::class, 'resendVerification'])
     ->name('verification.resend');




    //  yeh student chatbot ka routes hain 
    use App\Http\Controllers\ChatbotController;

// Chatbot Routes
Route::post('/chatbot/message', [ChatbotController::class, 'processMessage'])->name('chatbot.message');
Route::post('/chatbot/clear',   [ChatbotController::class, 'clearHistory'])->name('chatbot.clear');
Route::get('/chatbot/test',     [ChatbotController::class, 'testConnection'])->name('chatbot.test');
Route::get('/chatbot/history',  [ChatbotController::class, 'getChatHistory'])->name('chatbot.history');



// quiz 
use App\Http\Controllers\QuizController;

// Quiz Routes
Route::get('/student/quiz', [QuizController::class, 'index'])->name('student.quiz');
Route::post('/quiz/start', [QuizController::class, 'start'])->name('quiz.start');
Route::post('/quiz/submit', [QuizController::class, 'submit'])->name('quiz.submit');
Route::get('/quiz/history', [QuizController::class, 'history'])->name('quiz.history');
Route::get('/quiz/chart-data', [QuizController::class, 'chartData'])->name('quiz.chart-data');
Route::get('/quiz/subjects', [QuizController::class, 'getSubjects'])->name('quiz.subjects');
Route::post('/quiz/clear-history', [QuizController::class, 'clearHistory'])->name('quiz.clear-history');



// recomendation routes
// ====== routes/web.php ke END mein paste karein ======

use App\Http\Controllers\RecommendationController;

// AI Hybrid Tutor Recommendation
Route::get('/student/recommendations', [RecommendationController::class, 'index'])->name('student.recommendations');
Route::get('/student/recommendations/data', [RecommendationController::class, 'data'])->name('student.recommendations.data');

use App\Http\Controllers\StudentProfileController;

Route::get('/student/profile', [StudentProfileController::class, 'show'])->name('student.profile');
Route::post('/student/profile', [StudentProfileController::class, 'update'])->name('student.profile.update');



// ====== routes/web.php ke END mein paste karein (Complaint Module se pehle ya baad, koi farq nahi) ======

use App\Http\Controllers\FieldRecommendationController;

// AI Field Recommendation (student)
Route::get('/student/field-recommendation', [FieldRecommendationController::class, 'index'])->name('student.field.recommendation');
Route::get('/student/field-recommendation/data', [FieldRecommendationController::class, 'data'])->name('student.field.recommendation.data');
Route::post('/student/field-recommendation/explain', [FieldRecommendationController::class, 'explain'])->name('student.field.recommendation.explain');





















/*
|--------------------------------------------------------------------------
| Complaint Module (no auth middleware - the session is checked inside the controller)
|--------------------------------------------------------------------------
*/

// Student + Tutor
Route::get('/complaints', [\App\Http\Controllers\ComplaintController::class, 'index'])->name('complaints.index');
Route::get('/complaints/create', [\App\Http\Controllers\ComplaintController::class, 'create'])->name('complaints.create');
Route::post('/complaints', [\App\Http\Controllers\ComplaintController::class, 'store'])->name('complaints.store');
Route::get('/complaints/{id}', [\App\Http\Controllers\ComplaintController::class, 'show'])->name('complaints.show');
Route::post('/complaints/{id}/reply', [\App\Http\Controllers\ComplaintController::class, 'reply'])->name('complaints.reply');

// Admin
Route::get('/admin/complaints', [\App\Http\Controllers\AdminComplaintController::class, 'index'])->name('admin.complaints.index');
Route::get('/admin/complaints/{id}', [\App\Http\Controllers\AdminComplaintController::class, 'show'])->name('admin.complaints.show');
Route::post('/admin/complaints/{id}', [\App\Http\Controllers\AdminComplaintController::class, 'update'])->name('admin.complaints.update');







use App\Http\Controllers\VideoSessionController;

// ===== Video classes (Daily.co) - no auth middleware, session is checked inside the controller =====
Route::post('/tutor/video/start/{id}', [\App\Http\Controllers\VideoSessionController::class, 'start'])->name('video.start');
Route::post('/tutor/video/end/{id}',   [\App\Http\Controllers\VideoSessionController::class, 'end'])->name('video.end');
Route::get('/session/room/{id}',       [\App\Http\Controllers\VideoSessionController::class, 'room'])->name('video.room');
Route::get('/session/status/{id}',     [\App\Http\Controllers\VideoSessionController::class, 'status'])->name('video.status');






use App\Http\Controllers\PaymentController;
use App\Http\Controllers\AdminPaymentController;
// ===== Payments (Safepay) - no auth middleware, session is checked inside the controllers =====
Route::get('/student/pay/{booking}',  [\App\Http\Controllers\PaymentController::class, 'show'])->name('student.pay.show');
Route::post('/student/pay/{booking}', [\App\Http\Controllers\PaymentController::class, 'start'])->name('student.pay.start');
Route::match(['get', 'post'], '/safepay/return', [\App\Http\Controllers\PaymentController::class, 'gatewayReturn'])->name('safepay.return');
Route::get('/safepay/cancel',   [\App\Http\Controllers\PaymentController::class, 'gatewayCancel'])->name('safepay.cancel');
Route::get('/student/payments/sync', [\App\Http\Controllers\PaymentController::class, 'sync'])->name('student.payments.sync');
Route::post('/safepay/webhook', [\App\Http\Controllers\PaymentController::class, 'webhook'])->name('safepay.webhook');
Route::get('/student/payments/receipt/{payment}', [\App\Http\Controllers\PaymentController::class, 'receipt'])->name('student.receipt');
 
// ===== Admin: Payments & Revenue =====
Route::get('/admin/payments',          [\App\Http\Controllers\AdminPaymentController::class, 'index'])->name('admin.payments');
Route::post('/admin/payments/settings', [\App\Http\Controllers\AdminPaymentController::class, 'updateSettings'])->name('admin.payments.settings');
Route::get('/admin/payments/export',   [\App\Http\Controllers\AdminPaymentController::class, 'export'])->name('admin.payments.export');


use App\Http\Controllers\AdminBookingController;

// ---------------- Admin: Bookings (auth middleware nahi, admin check controller ke andar) ----------------
Route::get('/admin/bookings',       [\App\Http\Controllers\AdminBookingController::class, 'index'])->name('admin.bookings');
Route::get('/admin/bookings/{id}',  [\App\Http\Controllers\AdminBookingController::class, 'show'])->whereNumber('id')->name('admin.bookings.show');


use App\Http\Controllers\AdminReviewController;
Route::get('/admin/reviews',        [\App\Http\Controllers\AdminReviewController::class, 'index'])->name('admin.reviews');
 
 
 use App\Http\Controllers\TutorStudentController;
Route::get('/tutor/my-students', [TutorStudentController::class, 'index'])->name('tutor.my_students');



Route::get('/debug-session', function () {
    session(['count' => session('count', 0) + 1]);

    return response()->json([
        'count' => session('count'),
        'env' => app()->environment(),
        'https' => request()->isSecure(),
        'driver' => config('session.driver'),
        'cookies_received' => array_keys(request()->cookies->all()),
        'headers_already_sent' => headers_sent(),
    ]);
});

