<?php

use App\Support\SubjectArchive;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home', ['title' => 'Réussir son TCF Canada'])->name('home');
Route::view('/entrainement', 'practice', ['title' => 'Tests d’entraînement'])->name('practice');
Route::view('/simulateur', 'simulator', ['title' => 'Simulateur TCF Canada'])->name('simulator');

Route::get('/comprehension-orale-test-{series}', function (string $series) {
    $test = config('listening-tests.tests.'.$series);
    abort_if($test === null, 404);

    return view('listening-test', ['title' => $test['title'], 'test' => $test, 'series' => $series]);
})->whereIn('series', ['1', '2', '3'])->name('listening.test');

Route::view('/connexion', 'account-preview', ['title' => 'Se connecter'])->name('account');
Route::view('/inscription', 'account-preview', ['title' => 'S’inscrire'])->name('registration');
Route::view('/reseaux-sociaux', 'social-preview', ['title' => 'Réseaux sociaux'])->name('social');

Route::get('/forfaits/{plan}', function (string $plan) {
    $groups = config('tcf.groups');
    foreach ($groups as $groupId => $group) {
        $selection = collect($group['plans'])->firstWhere('slug', $plan);
        if ($selection !== null) {
            return view('checkout', ['title' => 'Forfait '.$selection['name'], 'plan' => $selection, 'groupId' => $groupId]);
        }
    }

    abort(404);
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
