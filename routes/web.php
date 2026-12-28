<?php

use App\Http\Controllers\Admin\ContactMessageController as AdminContactMessageController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EnrollmentController as AdminEnrollmentController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\AccountController as AdminAccountController;
use App\Http\Controllers\Admin\InvoiceController as AdminInvoiceController;
use App\Http\Controllers\Admin\PlanController as AdminPlanController;
use App\Http\Controllers\Admin\PromoCodeController as AdminPromoCodeController;
use App\Http\Controllers\Admin\ReferralController as AdminReferralController;
use App\Http\Controllers\Admin\AssistantChatController as AdminAssistantChatController;
use App\Http\Controllers\Admin\AttemptGradeController;
use App\Http\Controllers\Admin\FormationPlanController as AdminFormationPlanController;
use App\Http\Controllers\Admin\LessonController as AdminLessonController;
use App\Http\Controllers\Admin\TestActivityController;
use App\Http\Controllers\Admin\QuestionBankController;
use App\Http\Controllers\Admin\SearchController as AdminSearchController;
use App\Http\Controllers\Api\V1\AttemptController as ApiAttemptController;
use App\Http\Controllers\Api\V1\MeController as ApiMeController;
use App\Http\Controllers\Api\V1\TestController as ApiTestController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AssistantController;
use App\Http\Controllers\AvatarController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DodoWebhookController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GiftPaymentController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PromoCodeController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\MopayCheckoutController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\QuestionMediaController;
use App\Http\Controllers\TestRunnerController;
use App\Http\Controllers\TrialTestController;
use App\Http\Middleware\EnsureMember;
use App\Support\SubjectArchive;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home', ['title' => 'Réussir son TCF & TEF Canada'])->name('home');
Route::view('/entrainement', 'practice', ['title' => 'Tests d’entraînement'])->name('practice');
Route::view('/simulateur', 'simulator', ['title' => 'Simulateur TCF Canada'])->name('simulator');

Route::get('/avatars/{user}', AvatarController::class)->name('avatars.show');

Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/llms.txt', [SeoController::class, 'llms'])->name('seo.llms');
Route::get('/llms-full.txt', [SeoController::class, 'llmsFull'])->name('seo.llms.full');
Route::get('/.well-known/security.txt', [SeoController::class, 'securityTxt'])->name('seo.security');

Route::get('/comprehension-orale-test-{series}', [TrialTestController::class, 'listening'])
    ->whereIn('series', ['1', '2', '3'])->name('listening.test');
Route::get('/comprehension-ecrite-test-{series}', [TrialTestController::class, 'reading'])
    ->whereIn('series', ['1', '2', '3'])->name('reading.test');
Route::get('/entrainement-gratuit/{test:slug}/media/{question}/{kind}', [QuestionMediaController::class, 'trial'])
    ->whereIn('kind', ['image', 'audio'])->name('trials.media');

/* Public payment links: let a third party pay a member's selected plan. */
Route::get('/payer/{token}', [GiftPaymentController::class, 'show'])->where('token', '[A-Za-z0-9]{20,80}')->name('payment.link.show');
Route::post('/payer/{token}/checkout', [GiftPaymentController::class, 'store'])->middleware('throttle:12,1')->where('token', '[A-Za-z0-9]{20,80}')->name('payment.link.checkout');
Route::get('/payer/{token}/succes', [GiftPaymentController::class, 'success'])->where('token', '[A-Za-z0-9]{20,80}')->name('payment.link.success');
Route::get('/payer/{token}/annule', [GiftPaymentController::class, 'cancel'])->where('token', '[A-Za-z0-9]{20,80}')->name('payment.link.cancel');

/*
|--------------------------------------------------------------------------
| Accounts
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/connexion', [LoginController::class, 'create'])->name('login');
    Route::post('/connexion', [LoginController::class, 'store'])->name('login.store');
    Route::post('/admin/connexion', [LoginController::class, 'storeAdmin'])->name('admin.login.store');
    Route::get('/inscription', [RegisterController::class, 'create'])->name('registration');
    Route::post('/inscription', [RegisterController::class, 'store'])->middleware('throttle:6,1')->name('registration.store');
    Route::get('/mot-de-passe-oublie', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/mot-de-passe-oublie', [PasswordResetController::class, 'sendLink'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reinitialiser-mot-de-passe/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reinitialiser-mot-de-passe', [PasswordResetController::class, 'reset'])->middleware('throttle:6,1')->name('password.update');
});

Route::get('/admin/connexion', [LoginController::class, 'createAdmin'])
    ->middleware('single.device')
    ->name('admin.login');

Route::post('/deconnexion', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Member area, payments and tests
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'single.device'])->group(function () {
    Route::prefix('mon-compte')->middleware(EnsureMember::class)->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('/tests', [DashboardController::class, 'tests'])->name('member.tests');
        Route::get('/resultats', [DashboardController::class, 'results'])->name('member.results');
        Route::get('/profil-tcf', [DashboardController::class, 'profile'])->name('member.profile');
        Route::get('/resultats/{attempt}', [DashboardController::class, 'result'])->middleware('enrolled')->name('member.result');
        Route::get('/resultats/{attempt}/attestation', [DashboardController::class, 'certificate'])->middleware('enrolled')->name('member.certificate');
        Route::get('/forfaits', [DashboardController::class, 'plans'])->name('member.plans');
        Route::get('/cours', [DashboardController::class, 'lessons'])->name('member.lessons');
        Route::get('/facturation', [DashboardController::class, 'billing'])->name('member.billing');
        Route::get('/parrainage', [ReferralController::class, 'index'])->name('member.referrals');
        Route::get('/compte', [AccountController::class, 'show'])->name('member.account');
        Route::post('/compte/profil', [AccountController::class, 'updateProfile'])->name('member.account.profile');
        Route::post('/compte/mot-de-passe', [AccountController::class, 'updatePassword'])->middleware('throttle:10,1')->name('member.account.password');
        Route::delete('/compte/appareils/{device}', [AccountController::class, 'revokeDevice'])->name('member.account.devices.destroy');
        Route::post('/facturation/{enrollment}/verifier', [DashboardController::class, 'refreshPayment'])
            ->middleware('throttle:10,1')->name('member.payments.refresh');
        Route::post('/facturation/{enrollment}/reprendre', [CheckoutController::class, 'resumePayment'])
            ->middleware('throttle:10,1')->name('member.payments.resume');
        Route::get('/facturation/{enrollment}/facture', [InvoiceController::class, 'download'])
            ->name('member.invoices.download');
        Route::get('/facturation/{enrollment}/facture/apercu', [InvoiceController::class, 'preview'])
            ->name('member.invoices.preview');
    });

    Route::post('/paiement/{plan:slug}/checkout', [CheckoutController::class, 'store'])->middleware('throttle:12,1')->name('checkout');
    Route::post('/paiement/{plan:slug}/promo', [PromoCodeController::class, 'redeem'])->middleware('throttle:10,1')->name('checkout.promo');
    Route::post('/paiement/{plan:slug}/mopay', [MopayCheckoutController::class, 'store'])->middleware('throttle:8,1')->name('mopay.start');
    Route::get('/paiement/mopay/{enrollment}', [MopayCheckoutController::class, 'show'])->name('mopay.payment');
    Route::post('/paiement/mopay/{enrollment}/verifier', [MopayCheckoutController::class, 'refresh'])->middleware('throttle:12,1')->name('mopay.refresh');
    Route::post('/paiement/mopay/{enrollment}/statut', [MopayCheckoutController::class, 'status'])->middleware('throttle:30,1')->name('mopay.status');
    Route::get('/paiement/succes', [PaymentController::class, 'success'])->name('payment.success');
    Route::get('/paiement/annule', [PaymentController::class, 'cancel'])->name('payment.cancel');

    Route::get('/tests/{test:slug}', [TestRunnerController::class, 'show'])
        ->middleware('enrolled')
        ->name('tests.show');
    Route::get('/tests/{test:slug}/media/{question}/{kind}', QuestionMediaController::class)
        ->whereIn('kind', ['image', 'audio'])->middleware('enrolled')->name('tests.media');
});

Route::middleware(['auth', 'single.device'])->prefix('admin/lecons')->name('admin.lessons.')->group(function () {
    Route::get('/', [AdminLessonController::class, 'index'])->name('index');
    Route::post('/inscriptions/{enrollment}', [AdminLessonController::class, 'store'])->name('store');
    Route::post('/{lesson}/terminer', [AdminLessonController::class, 'complete'])->name('complete');
    Route::post('/{lesson}/annuler', [AdminLessonController::class, 'cancel'])->name('cancel');
    Route::post('/{lesson}/reporter', [AdminLessonController::class, 'reschedule'])->name('reschedule');
});

Route::post('/analytique/duree', [\App\Http\Controllers\AnalyticsBeaconController::class, 'duration'])
    ->middleware('throttle:120,1')->name('analytics.duration');

Route::post('/assistant/chat', [AssistantController::class, 'chat'])
    ->middleware('throttle:20,1')->name('assistant.chat');

Route::post('/dodo/webhook', DodoWebhookController::class)->name('dodo.webhook');
Route::post('/stripe/webhook', StripeWebhookController::class)->name('stripe.webhook');

/*
|--------------------------------------------------------------------------
| Testing API (same-origin session authentication)
|--------------------------------------------------------------------------
*/
Route::prefix('api/v1')->name('api.')->middleware(['auth', 'single.device', 'throttle:60,1'])->group(function () {
    Route::get('/health', function () {
        return response()->json([
            'status' => 'ok',
            'time' => now()->toIso8601String(),
        ]);
    })->withoutMiddleware(['auth', 'single.device', 'throttle:60,1'])->name('health');

    Route::get('/me', ApiMeController::class)->name('me');

    Route::middleware('enrolled')->group(function () {
        Route::get('/tests', [ApiTestController::class, 'index'])->name('tests.index');
        Route::get('/tests/{test:slug}', [ApiTestController::class, 'show'])->name('tests.show');
        Route::get('/attempts', [ApiAttemptController::class, 'index'])->name('attempts.index');
        Route::post('/tests/{test:slug}/attempts', [ApiAttemptController::class, 'store'])->name('attempts.store');
        Route::get('/attempts/{attempt}', [ApiAttemptController::class, 'show'])->name('attempts.show');
        Route::patch('/attempts/{attempt}/answers', [ApiAttemptController::class, 'updateAnswers'])->name('attempts.answers');
        Route::post('/attempts/{attempt}/submit', [ApiAttemptController::class, 'submit'])->name('attempts.submit');
        Route::get('/attempts/{attempt}/results', [ApiAttemptController::class, 'results'])->name('attempts.results');
    });

    Route::post('/attempts/{attempt}/grade', [ApiAttemptController::class, 'grade'])->name('attempts.grade');
});

/*
|--------------------------------------------------------------------------
| Administration
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'single.device', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', AdminDashboardController::class)->name('dashboard');
    Route::get('/analytique', [\App\Http\Controllers\Admin\AnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('/analytique/visiteur/{visitor}', [\App\Http\Controllers\Admin\AnalyticsController::class, 'visitor'])->name('analytics.visitor');
    Route::get('/recherche', AdminSearchController::class)->middleware('throttle:90,1')->name('search');
    Route::get('/reglages', [AdminPaymentController::class, 'settings'])->name('settings');
    Route::get('/profil', [AdminAccountController::class, 'show'])->name('account');
    Route::post('/profil', [AdminAccountController::class, 'updateProfile'])->name('account.profile');
    Route::post('/profil/mot-de-passe', [AdminAccountController::class, 'updatePassword'])->middleware('throttle:10,1')->name('account.password');
    Route::post('/deconnexion', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/clients', [AdminCustomerController::class, 'index'])->name('customers');
    Route::patch('/clients/{customer}', [AdminCustomerController::class, 'update'])->name('customers.update');
    Route::delete('/clients/{customer}', [AdminCustomerController::class, 'destroy'])->name('customers.destroy');
    Route::get('/messages', [AdminContactMessageController::class, 'index'])->name('messages');
    Route::get('/discussions', [AdminAssistantChatController::class, 'index'])->name('chats.index');
    Route::get('/discussions/{conversation}', [AdminAssistantChatController::class, 'show'])->name('chats.show');
    Route::delete('/discussions/{conversation}', [AdminAssistantChatController::class, 'destroy'])->name('chats.destroy');
    Route::delete('/discussions/{conversation}/messages/{message}', [AdminAssistantChatController::class, 'destroyMessage'])->name('chats.messages.destroy');
    Route::get('/paiements', [AdminPaymentController::class, 'index'])->name('payments');
    Route::get('/paiements/transactions', [AdminPaymentController::class, 'transactions'])->name('payments.transactions');
    Route::get('/paiements/codes-promo', [AdminPromoCodeController::class, 'index'])->name('promos.index');
    Route::post('/codes-promo', [AdminPromoCodeController::class, 'store'])->name('promos.store');
    Route::delete('/codes-promo/{promo}', [AdminPromoCodeController::class, 'destroy'])->name('promos.destroy');
    Route::get('/parrainage', [AdminReferralController::class, 'index'])->name('referrals');
    Route::patch('/parrainage/reglages', [AdminReferralController::class, 'updateSettings'])->name('referrals.settings');
    Route::patch('/parrainage/commissions/{commission}', [AdminReferralController::class, 'updateCommission'])->name('referrals.commissions.update');
    Route::get('/forfaits', [AdminPlanController::class, 'index'])->name('plans.index');
    Route::get('/forfaits/formation', [AdminFormationPlanController::class, 'index'])->name('formation-plans.index');
    Route::get('/forfaits/formation/creer', [AdminFormationPlanController::class, 'create'])->name('formation-plans.create');
    Route::post('/forfaits/formation', [AdminFormationPlanController::class, 'store'])->name('formation-plans.store');
    Route::get('/forfaits/formation/{plan}/modifier', [AdminFormationPlanController::class, 'edit'])->name('formation-plans.edit');
    Route::patch('/forfaits/formation/{plan}', [AdminFormationPlanController::class, 'update'])->name('formation-plans.update');
    Route::post('/forfaits/formation/{plan}/dupliquer', [AdminFormationPlanController::class, 'duplicate'])->name('formation-plans.duplicate');
    Route::post('/forfaits/formation/{plan}/basculer', [AdminFormationPlanController::class, 'toggle'])->name('formation-plans.toggle');
    Route::delete('/forfaits/formation/{plan}', [AdminFormationPlanController::class, 'destroy'])->name('formation-plans.destroy');
    Route::get('/forfaits/{plan}/modifier', [AdminPlanController::class, 'edit'])->name('plans.edit');
    Route::patch('/forfaits/{plan}', [AdminPlanController::class, 'update'])->name('plans.update');
    Route::delete('/forfaits/{plan}', [AdminPlanController::class, 'destroy'])->name('plans.destroy');
    Route::patch('/paiements/mopay', [AdminPaymentController::class, 'updateMopayReceiver'])->name('payments.mopay.update');
    Route::post('/paiements/{enrollment}/verifier', [AdminPaymentController::class, 'refresh'])->middleware('throttle:20,1')->name('payments.refresh');
    Route::get('/paiements/{enrollment}/facture', [AdminInvoiceController::class, 'download'])->name('invoices.download');
    Route::get('/paiements/{enrollment}/facture/apercu', [AdminInvoiceController::class, 'preview'])->name('invoices.preview');
    Route::post('/paiements/{enrollment}/facture/envoyer', [AdminInvoiceController::class, 'email'])->middleware('throttle:20,1')->name('invoices.email');
    Route::get('/tests', TestActivityController::class)->name('tests');
    Route::post('/resultats/{attempt}/corriger', AttemptGradeController::class)->name('results.grade');
    Route::get('/tests/creer', [QuestionBankController::class, 'create'])->name('tests.new');
    Route::post('/tests/creer', [QuestionBankController::class, 'store'])->name('tests.create');
    Route::get('/tests/{test}/editeur', [QuestionBankController::class, 'edit'])->name('tests.editor');
    Route::post('/tests/{test}/reviser', [QuestionBankController::class, 'revise'])->name('tests.revise');
    Route::post('/tests/{test}/publier', [QuestionBankController::class, 'publish'])->name('tests.publish');
    Route::get('/tests/{test}/questions/ajouter', [QuestionBankController::class, 'question'])->name('questions.create');
    Route::post('/tests/{test}/questions', [QuestionBankController::class, 'save'])->name('questions.store');
    Route::get('/tests/{test}/questions/{question}', [QuestionBankController::class, 'question'])->name('questions.edit');
    Route::patch('/tests/{test}/questions/{question}', [QuestionBankController::class, 'save'])->name('questions.update');
    Route::delete('/tests/{test}/questions/{question}', [QuestionBankController::class, 'destroy'])->name('questions.destroy');
    Route::post('/tests/{test}/questions/{question}/image', [QuestionBankController::class, 'image'])->name('questions.image');
    Route::patch('/tests/{test}/forfaits', [TestActivityController::class, 'updatePlans'])->name('tests.plans.update');
    Route::get('/inscriptions', [AdminEnrollmentController::class, 'index'])->name('enrollments');
    Route::patch('/inscriptions/{enrollment}', [AdminEnrollmentController::class, 'update'])->name('enrollments.update');
});

/*
|--------------------------------------------------------------------------
| Public content (unchanged)
|--------------------------------------------------------------------------
*/
Route::get('/forfaits/{plan:slug}', [CheckoutController::class, 'show'])->name('forfait');

Route::get('/{year}/{month}/{day}/{post}', function (string $year, string $month, string $day, string $post) {
    $published = "$year-$month-$day";

    foreach (config('library.blog') as $index => [$date, $heading, $summary, $slug]) {
        if ($post === $slug && $published === $date) {
            return view('post', ['title' => $heading, 'summary' => $summary, 'date' => $date, 'slug' => $post, 'image' => 'media/blog-'.($index + 1).'.jpg']);
        }
    }

    abort(404);
})->whereNumber(['year', 'month', 'day'])->name('post');

Route::post('/{slug}', [ContactController::class, 'store'])
    ->whereIn('slug', ['contactez-nous', 'consultation-tcf-canada'])
    ->middleware('throttle:10,1')
    ->name('contact.preview');

Route::redirect('/nos-formations', '/page-formation', 301);
Route::redirect('/index.php/nos-formations', '/page-formation', 301);
Route::redirect('/index.php/page-formation', '/page-formation', 301);

Route::get('/{slug}', function (Request $request, string $slug) {
    $page = config('tcf.pages.'.$slug);
    $data = ['page' => $page, 'slug' => $slug, 'title' => $page['title']];

    if ($page['view'] === 'archive') {
        $data['archives'] = SubjectArchive::forSkill($page['skill']);
        $year = $request->query('annee', '');
        $data['yearFilter'] = is_string($year) && array_key_exists($year, $data['archives']) ? $year : '';
    }

    return view($page['view'], $data);
})->whereIn('slug', array_keys(config('tcf.pages')))->name('page');

Route::get('/{topic}', function (string $topic) {
    $month = SubjectArchive::find($topic);
    abort_if($month === null, 404);

    return view('topic', [
        'title' => config('tcf.skills.'.$month['skill'].'.title').' – '.$month['label'],
        'month' => $month,
        'guide' => config('library.practice.'.$month['skill']),
    ]);
})->where('topic', '[a-z0-9_-]+')->name('topic');
