<?php

use App\Http\Controllers\AdController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\ProcurementController;
use App\Http\Controllers\Nalog\AutorStoryController;
use App\Http\Controllers\Nalog\BiznisAdController;
use App\Http\Controllers\Nalog\BiznisObjaveController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\StoryController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

$detailSegments = collect((array) config('resources.types'))
    ->flatMap(fn ($cfg) => array_values((array) ($cfg['segment'] ?? [])))
    ->filter()
    ->unique()
    ->all();

$baseReserved = array_merge(
    ['admin', 'build', 'storage', 'administracija', 'pismo', 'reset-lozinke', 'odrzavanje', 'robots', 'sitemap', 'nalog'],
    (array) config('locales.prefixed'),
);
$reservedSegments = array_merge($baseReserved, $detailSegments);
// Jednosegmentna stranica smije koristiti detail-segment kao slug (npr. /news lista) -
// detail rute su dvosegmentne i registruju se prije catch-all-a, pa nema kolizije.
$slugPattern = '(?!(?:'.implode('|', $baseReserved).')$)[a-z0-9\-]+';
$parentPattern = '(?!(?:'.implode('|', $reservedSegments).')(?:/|$))[a-z0-9\-]+';

$public = function (string $lang) use ($slugPattern, $parentPattern) {
    Route::get('/', [PageController::class, 'home'])->name('home');

    foreach ((array) config('resources.types') as $tip => $cfg) {
        $segment = $cfg['segment'][$lang] ?? $cfg['segment']['sr'] ?? $tip;

        Route::get('/'.$segment.'/{slug}', [$cfg['controller'], 'show'])->name($tip.'.show');
    }

    Route::post('/'.(config('resources.types.business.segment')[$lang] ?? 'biznis').'/{slug}/upit', [\App\Http\Controllers\BusinessInquiryController::class, 'send'])
        ->middleware('throttle:5,1')
        ->name('biznisi.upit');

    Route::post('/kontakt', [\App\Http\Controllers\ContactController::class, 'send'])
        ->middleware('throttle:5,1')
        ->name('kontakt.send');
    Route::get('/pridruzi-se', fn () => app(PageController::class)->show('pridruzi-se'))->name('pridruzi-se');
    $tr = fn (string $k) => app(\App\Support\Translations::class)->get($k, $lang);
    Route::get('/pridruzi-se/biznis', fn () => Inertia::render('RegisterBusiness', ['seo' => \App\Support\Seo::make($tr('seo.registerBusiness'), $tr('seo.registerBusinessDesc'), url()->current())]))->name('pridruzi-se.biznis');
    Route::get('/pridruzi-se/autor', fn () => Inertia::render('RegisterAuthor', ['seo' => \App\Support\Seo::make($tr('seo.registerAuthor'), $tr('seo.registerAuthorDesc'), url()->current())]))->name('pridruzi-se.autor');
    Route::get('/prijava', fn () => Inertia::render('Login', ['seo' => \App\Support\Seo::make($tr('seo.login'), $tr('seo.loginDesc'), url()->current())]))->name('prijava');
    Route::get('/registracija', fn () => Inertia::render('RegisterChoice', ['seo' => \App\Support\Seo::make($tr('seo.register'), $tr('seo.registerDesc'), url()->current())]))->name('registracija');
    Route::get('/zaboravljena-lozinka', fn () => Inertia::render('ForgotPassword', ['seo' => \App\Support\Seo::make($tr('seo.forgotPassword'), $tr('seo.forgotPasswordDesc'), url()->current())]))->name('zaboravljena-lozinka');
    Route::get('/pretraga', [\App\Http\Controllers\SearchController::class, 'index'])->name('pretraga');
    Route::get('/nalog-na-odobrenju', fn () => Inertia::render('StatusPanel', [
        'ikona' => 'hourglass', 'ton' => 'warning', 'naslov' => 'acc.pendingAccountTitle', 'tekst' => 'acc.pendingAccountText',
        'dugme' => ['label' => 'acc.backHome', 'url' => '/', 'ikona' => 'arrow-left'],
    ]))->name('nalog.na-odobrenju');
    Route::get('/nalog-blokiran', fn () => Inertia::render('StatusPanel', [
        'ikona' => 'lock', 'ton' => 'error', 'naslov' => 'acc.blockedTitle', 'tekst' => 'acc.blockedText',
        'dugme' => ['label' => 'acc.contactAdmin', 'url' => '/kontakt', 'ikona' => 'mail'],
    ]))->name('nalog.blokiran');

    Route::middleware('auth')->prefix('nalog')->group(function () {
        Route::put('postavke', [\App\Http\Controllers\Nalog\PostavkeController::class, 'update'])->name('nalog.postavke');

        Route::post('medij', [\App\Http\Controllers\Nalog\MedijController::class, 'store'])
            ->middleware('throttle:20,1')
            ->name('nalog.medij');

        Route::middleware('role:autor')->group(function () {
            Route::get('autor/pregled', [AutorStoryController::class, 'pregled'])->name('nalog.autor.pregled');
            Route::get('autor/price', [AutorStoryController::class, 'index'])->name('nalog.autor.price');
            Route::get('autor/nova-prica', [AutorStoryController::class, 'create'])->name('nalog.autor.nova-prica');
            Route::post('autor/price', [AutorStoryController::class, 'store']);
            Route::get('autor/price/{story}/uredi', [AutorStoryController::class, 'edit'])->name('nalog.autor.uredi');
            Route::put('autor/price/{story}', [AutorStoryController::class, 'update']);
            Route::delete('autor/price/{story}', [AutorStoryController::class, 'destroy']);
            Route::delete('autor/price/medij/{media}', [AutorStoryController::class, 'destroyMedia']);
            Route::get('autor/profil', [\App\Http\Controllers\Nalog\AutorProfilController::class, 'edit'])->name('nalog.autor.profil');
            Route::post('autor/profil', [\App\Http\Controllers\Nalog\AutorProfilController::class, 'update']);
            Route::get('autor/postavke', [\App\Http\Controllers\Nalog\PostavkeController::class, 'edit'])->name('nalog.autor.postavke');
        });

        Route::middleware('role:biznis')->group(function () {
            Route::get('biznis/pregled', [BiznisObjaveController::class, 'pregled'])->name('nalog.biznis.pregled');

            Route::get('biznis/profil', [BiznisObjaveController::class, 'profil'])->name('nalog.biznis.profil');
            Route::post('biznis/profil', [BiznisObjaveController::class, 'sacuvajProfil']);
            Route::post('biznis/profil/galerija/redoslijed', [BiznisObjaveController::class, 'redoslijedGalerije']);
            Route::get('biznis/mediji', [BiznisObjaveController::class, 'mediji'])->name('nalog.biznis.mediji');
            Route::post('biznis/mediji', [BiznisObjaveController::class, 'dodajMedije']);

            Route::get('biznis/objave', [BiznisObjaveController::class, 'index'])->name('nalog.biznis.objave');
            Route::get('biznis/objave/nova', [BiznisObjaveController::class, 'create'])->name('nalog.biznis.objave.nova');
            Route::post('biznis/objave', [BiznisObjaveController::class, 'store']);
            Route::get('biznis/objave/{business}/uredi', [BiznisObjaveController::class, 'edit'])->name('nalog.biznis.objave.uredi');
            Route::post('biznis/objave/{business}', [BiznisObjaveController::class, 'update']);
            Route::delete('biznis/objave/{business}', [BiznisObjaveController::class, 'destroy']);
            Route::delete('biznis/objave/medij/{media}', [BiznisObjaveController::class, 'destroyMedia']);

            Route::get('biznis/oglasi', [BiznisAdController::class, 'index'])->name('nalog.biznis.oglasi');
            Route::get('biznis/oglasi/novi', [BiznisAdController::class, 'create'])->name('nalog.biznis.oglasi.novi');
            Route::post('biznis/oglasi', [BiznisAdController::class, 'store']);
            Route::get('biznis/oglasi/{ad}/uredi', [BiznisAdController::class, 'edit'])->name('nalog.biznis.oglasi.uredi');
            Route::put('biznis/oglasi/{ad}', [BiznisAdController::class, 'update']);
            Route::delete('biznis/oglasi/{ad}', [BiznisAdController::class, 'destroy']);
            Route::delete('biznis/oglasi/medij/{media}', [BiznisAdController::class, 'destroyMedia']);

            Route::get('biznis/dogadjaji', [\App\Http\Controllers\Nalog\BiznisDogadjajController::class, 'index'])->name('nalog.biznis.dogadjaji');
            Route::get('biznis/dogadjaji/novi', [\App\Http\Controllers\Nalog\BiznisDogadjajController::class, 'create'])->name('nalog.biznis.dogadjaji.novi');
            Route::post('biznis/dogadjaji', [\App\Http\Controllers\Nalog\BiznisDogadjajController::class, 'store']);
            Route::get('biznis/dogadjaji/{event}/uredi', [\App\Http\Controllers\Nalog\BiznisDogadjajController::class, 'edit'])->name('nalog.biznis.dogadjaji.uredi');
            Route::put('biznis/dogadjaji/{event}', [\App\Http\Controllers\Nalog\BiznisDogadjajController::class, 'update']);
            Route::delete('biznis/dogadjaji/{event}', [\App\Http\Controllers\Nalog\BiznisDogadjajController::class, 'destroy']);
            Route::delete('biznis/dogadjaji/medij/{media}', [\App\Http\Controllers\Nalog\BiznisDogadjajController::class, 'destroyMedia']);

            Route::get('biznis/postavke', [\App\Http\Controllers\Nalog\PostavkeController::class, 'edit'])->name('nalog.biznis.postavke');
        });
    });


    Route::get('/{slug}', [PageController::class, 'show'])
        ->where('slug', $slugPattern)
        ->name('pages.show');

    Route::get('/{parent}/{slug}', [PageController::class, 'child'])
        ->where('parent', $parentPattern)
        ->where('slug', $slugPattern)
        ->name('pages.child');
};

// Serbian (default language, no URL prefix).
Route::group([], fn () => $public('sr'));

// Prefixed languages (/en, /de).
foreach ((array) config('locales.prefixed') as $prefix) {
    Route::prefix($prefix)->name($prefix.'.')->group(fn () => $public($prefix));
}

// Script toggle (Latin / Cyrillic) for Serbian — cookie based, same URL.
Route::get('/pismo/{script}', function (string $script) {
    $script = $script === 'cir' ? 'cir' : 'lat';

    return redirect()->back()->withCookie(cookie('pismo', $script, 60 * 24 * 365));
})->where('script', 'lat|cir')->name('pismo.switch');

Route::get('/reset-lozinke/{token}', function (string $token) {
    return Inertia::render('ResetPassword', [
        'token' => $token,
        'email' => (string) request('email'),
        'seo' => \App\Support\Seo::make(app(\App\Support\Translations::class)->get('seo.resetPassword'), app(\App\Support\Translations::class)->get('seo.resetPasswordDesc'), url()->current()),
    ]);
})->middleware('guest')->name('password.reset');

Route::get('/mediji/{media}/pregled', [\App\Http\Controllers\SecureMediaController::class, 'show'])
    ->middleware('signed')
    ->name('mediji.pregled');

Route::get('/sitemap.xml', [\App\Http\Controllers\SitemapController::class, 'index']);
Route::get('/robots.txt', [\App\Http\Controllers\SitemapController::class, 'robots']);

