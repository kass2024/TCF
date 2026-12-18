<?php

use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EnrollmentController as AdminEnrollmentController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\PlanController as AdminPlanController;
use App\Http\Controllers\Admin\TestActivityController;
use App\Http\Controllers\Admin\QuestionBankController;
use App\Http\Controllers\Admin\SearchController as AdminSearchController;
use App\Http\Controllers\Api\V1\AttemptController as ApiAttemptController;
use App\Http\Controllers\Api\V1\MeController as ApiMeController;
use App\Http\Controllers\Api\V1\TestController as ApiTestController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\MopayCheckoutController;
use App\Services\Payments\MopayClient;
use App\Services\Payments\RwandanFrancQuote;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\QuestionMediaController;
use App\Http\Controllers\TestRunnerController;
use App\Http\Middleware\EnsureMember;
use App\Models\PaymentSetting;
use App\Models\Plan;
use App\Support\SubjectArchive;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home', ['title' => 'Réussir son TCF Canada'])->name('home');
Route::view('/entrainement', 'practice', ['title' => 'Tests d’entraînement'])->name('practice');
Route::view('/simulateur', 'simulator', ['title' => 'Simulateur TCF Canada'])->name('simulator');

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
    Route::post('/inscription', [RegisterController::class, 'store'])->name('registration.store');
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
        Route::get('/resultats/{attempt}', [DashboardController::class, 'result'])->middleware('enrolled')->name('member.result');
        Route::get('/forfaits', [DashboardController::class, 'plans'])->name('member.plans');
        Route::get('/facturation', [DashboardController::class, 'billing'])->name('member.billing');
        Route::post('/facturation/{enrollment}/verifier', [DashboardController::class, 'refreshPayment'])
            ->middleware('throttle:10,1')->name('member.payments.refresh');
        Route::post('/facturation/{enrollment}/reprendre', [CheckoutController::class, 'resumePayment'])
            ->middleware('throttle:10,1')->name('member.payments.resume');
    });

    Route::post('/paiement/{plan:slug}/checkout', [CheckoutController::class, 'store'])->middleware('throttle:12,1')->name('checkout');
    Route::post('/paiement/{plan:slug}/mopay', [MopayCheckoutController::class, 'store'])->middleware('throttle:8,1')->name('mopay.start');
    Route::get('/paiement/mopay/{enrollment}', [MopayCheckoutController::class, 'show'])->name('mopay.payment');
    Route::post('/paiement/mopay/{enrollment}/verifier', [MopayCheckoutController::class, 'refresh'])->middleware('throttle:12,1')->name('mopay.refresh');
    Route::get('/paiement/succes', [PaymentController::class, 'success'])->name('payment.success');
    Route::get('/paiement/annule', [PaymentController::class, 'cancel'])->name('payment.cancel');

    Route::get('/tests/{test:slug}', [TestRunnerController::class, 'show'])
        ->middleware('enrolled')
        ->name('tests.show');
    Route::get('/tests/{test:slug}/media/{question}/{kind}', QuestionMediaController::class)
        ->whereIn('kind', ['image', 'audio'])->middleware('enrolled')->name('tests.media');

    Route::get('/comprehension-orale-test-{series}', function (string $series) {
        abort_unless(in_array($series, ['1', '2', '3'], true), 404);

        return redirect()->route('tests.show', ['test' => 'comprehension-orale-'.$series]);
    })->name('listening.test');

    Route::get('/comprehension-ecrite-test-{series}', function (string $series) {
        abort_unless(in_array($series, ['1', '2', '3'], true), 404);

        return redirect()->route('tests.show', ['test' => 'comprehension-ecrite-'.$series]);
    })->name('reading.test');
});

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
});

/*
|--------------------------------------------------------------------------
| Administration
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'single.device', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', AdminDashboardController::class)->name('dashboard');
    Route::get('/recherche', AdminSearchController::class)->middleware('throttle:90,1')->name('search');
    Route::get('/reglages', [AdminPaymentController::class, 'settings'])->name('settings');
    Route::post('/deconnexion', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/clients', [AdminCustomerController::class, 'index'])->name('customers');
    Route::get('/paiements', [AdminPaymentController::class, 'index'])->name('payments');
    Route::get('/forfaits', [AdminPlanController::class, 'index'])->name('plans.index');
    Route::get('/forfaits/{plan}/modifier', [AdminPlanController::class, 'edit'])->name('plans.edit');
    Route::patch('/forfaits/{plan}', [AdminPlanController::class, 'update'])->name('plans.update');
    Route::patch('/paiements/mopay', [AdminPaymentController::class, 'updateMopayReceiver'])->name('payments.mopay.update');
    Route::post('/paiements/{enrollment}/verifier', [AdminPaymentController::class, 'refresh'])->middleware('throttle:20,1')->name('payments.refresh');
    Route::get('/tests', TestActivityController::class)->name('tests');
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
Route::get('/forfaits/{plan:slug}', function (Plan $plan, MopayClient $mopay, RwandanFrancQuote $quote) {
    abort_unless($plan->active, 404);
    $member = auth()->user();
    $currentEnrollment = $member?->activeEnrollment();
    if ($member?->isAdmin() || ! $plan->canBePurchased($currentEnrollment)) {
        return redirect()->route('dashboard');
    }

    $mopayAvailable = $mopay->configured() && PaymentSetting::mopayReceiver() !== null;

    return view('checkout', [
        'title' => 'Forfait '.$plan->name,
        'plan' => $plan,
        'currentEnrollment' => $currentEnrollment,
        'mopayAvailable' => $mopayAvailable,
        'mopayQuote' => $mopayAvailable && auth()->check() ? $quote->amountFor($plan) : null,
    ]);
})->name('forfait');

Route::get('/{year}/{month}/{day}/{post}', function (string $year, string $month, string $day, string $post) {
    $published = "$year-$month-$day";

    foreach (config('library.blog') as $index => [$date, $heading, $summary, $slug]) {
        if ($post === $slug && $published === $date) {
            return view('post', ['title' => $heading, 'summary' => $summary, 'date' => $date, 'slug' => $post, 'image' => 'media/blog-'.($index + 1).'.jpg']);
        }
    }

    abort(404);
})->whereNumber(['year', 'month', 'day'])->name('post');

Route::post('/{slug}', function (Request $request, string $slug) {
    $request->validate([
        'name' => ['required', 'string', 'max:100'],
        'email' => ['required', 'email', 'max:254'],
        'subject' => ['required', 'string', 'max:120'],
        'message' => ['required', 'string', 'max:1500'],
    ]);

    return redirect()->route('page', $slug)->with('contact_preview', true);
})->whereIn('slug', ['contactez-nous', 'consultation-tcf-canada'])->name('contact.preview');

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
