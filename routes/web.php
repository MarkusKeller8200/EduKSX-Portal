<?php

use App\Http\Controllers\Admin\AdministrationController;
use App\Http\Controllers\Admin\DienstkontenController;
use App\Http\Controllers\Admin\ImportController;
use App\Http\Controllers\Admin\KlassenController;
use App\Http\Controllers\Admin\KontenController;
use App\Http\Controllers\Admin\LernendeController;
use App\Http\Controllers\Auth\AnmeldungController;
use App\Http\Controllers\Auth\KontoController;
use App\Http\Controllers\Auth\PasskeyController;
use App\Http\Controllers\Auth\PasswortController;
use App\Http\Controllers\CspReportController;
use App\Http\Controllers\DokumentController;
use App\Http\Controllers\FreigabenController;
use App\Http\Controllers\GeraeteController;
use App\Http\Controllers\GesucheController;
use App\Http\Controllers\InfoController;
use App\Http\Controllers\KindController;
use App\Http\Controllers\Lehrperson;
use App\Http\Controllers\MitteilungenController;
use App\Http\Controllers\NachrichtenController;
use App\Http\Controllers\SpracheController;
use App\Http\Controllers\StartController;
use App\Http\Controllers\UmfragenController;
use Illuminate\Support\Facades\Route;

Route::get('/', StartController::class)->name('start');

// Informationen und Unterlagen (Fusszeile)
Route::controller(InfoController::class)->group(function (): void {
    Route::get('/hilfe', 'hilfe')->name('hilfe');
    Route::get('/ki-hinweise', 'kiHinweise')->name('ki-hinweise');
    Route::get('/rechtliches', 'rechtliches')->name('rechtliches');
    Route::get('/datenschutz', 'datenschutz')->name('datenschutz');
    Route::get('/impressum', 'impressum')->name('impressum');
    Route::get('/versionen', 'versionen')->name('versionen');
    Route::get('/sitemap', 'sitemap')->name('sitemap');
    Route::get('/entwickler', 'entwickler')->name('entwickler');
});
Route::view('/api/docs', 'api-docs')->name('api.docs');

Route::post('/sprache', SpracheController::class)->middleware('throttle:30,1')->name('sprache');

// Installierte App ohne Netz: Der Service Worker legt nur diese Seite und Programmdateien ab
Route::view('/offline', 'offline')->name('offline');

// Anmeldung und eigenes Konto (PO5): keine Selbstregistrierung
Route::middleware(['guest', 'throttle:anmeldung'])->group(function (): void {
    Route::controller(AnmeldungController::class)->group(function (): void {
        Route::get('/anmelden', 'create')->name('login')->withoutMiddleware('throttle:anmeldung');
        Route::post('/anmelden', 'store')->name('anmelden');
        Route::get('/anmelden/code', 'code')->name('anmelden.code')->withoutMiddleware('throttle:anmeldung');
        Route::post('/anmelden/code', 'verify')->name('anmelden.pruefen');
    });
    Route::controller(PasskeyController::class)->group(function (): void {
        Route::post('/anmelden/passkey/optionen', 'loginOptions')->block()->name('anmelden.passkey.optionen');
        Route::post('/anmelden/passkey', 'login')->block()->name('anmelden.passkey');
    });
    Route::controller(PasswortController::class)->group(function (): void {
        Route::get('/passwort-vergessen', 'request')->name('passwort.vergessen');
        Route::post('/passwort-vergessen', 'send')->name('passwort.senden');
    });
});
// Einladung und neues Passwort gehen auch, wenn im selben Browser jemand angemeldet ist
Route::controller(PasswortController::class)->middleware('throttle:anmeldung')->group(function (): void {
    Route::get('/passwort-setzen/{token}', 'edit')->name('passwort.setzen');
    Route::post('/passwort-setzen', 'update')->name('passwort.speichern');
});
Route::middleware('auth')->group(function (): void {
    Route::post('/abmelden', [AnmeldungController::class, 'destroy'])->name('abmelden');
    Route::controller(KontoController::class)->prefix('konto')->group(function (): void {
        Route::get('/', 'show')->name('konto');
        Route::get('/meine-daten', 'data')->middleware(['zweiter-faktor', 'bestaetigt'])->name('konto.daten');
        Route::put('/passwort', 'password')->name('konto.passwort');
        Route::get('/zwei-faktor', 'secondFactor')->name('konto.zwei-faktor');
        Route::post('/zwei-faktor', 'confirmSecondFactor')->name('konto.zwei-faktor.bestaetigen');
        Route::post('/zwei-faktor/codes', 'renewCodes')->name('konto.zwei-faktor.codes');
    });
    Route::controller(FreigabenController::class)->prefix('konto/freigaben')->middleware(['zweiter-faktor', 'rolle:student'])->whereUuid('beziehung')->group(function (): void {
        Route::post('/{beziehung}', 'store')->middleware('throttle:freigaben')->name('konto.freigaben.erteilen');
        Route::delete('/{beziehung}', 'destroy')->middleware('throttle:schreiben')->name('konto.freigaben.widerrufen');
    });
    Route::controller(PasskeyController::class)->prefix('konto/passkeys')->middleware('bestaetigt')->group(function (): void {
        Route::get('/bestaetigen', 'confirmed')->name('konto.passkeys.bestaetigen');
        Route::post('/optionen', 'options')->block()->name('konto.passkeys.optionen');
        Route::post('/', 'store')->block()->name('konto.passkeys.anlegen');
        Route::delete('/{id}', 'destroy')->whereUuid('id')->name('konto.passkeys.entfernen');
    });
});

// Administration (MV1): Recht, zweiter Faktor und für heikle Schritte eine frische Bestätigung
Route::prefix('admin')->middleware(['auth', 'zweiter-faktor', 'can:administration.access'])->group(function (): void {
    Route::controller(AdministrationController::class)->group(function (): void {
        Route::get('/', 'index')->name('admin');
        Route::get('/protokoll', 'log')->name('admin.protokoll');
        Route::get('/betrieb', 'operations')->name('admin.betrieb');
    });
    Route::get('/konten', [KontenController::class, 'index'])->name('admin.konten');
    Route::get('/klassen', [KlassenController::class, 'index'])->name('admin.klassen');
    Route::get('/lernende', [LernendeController::class, 'index'])->name('admin.lernende');
    Route::get('/dienstkonten', [DienstkontenController::class, 'index'])->name('admin.dienstkonten');
    Route::middleware('bestaetigt')->group(function (): void {
        Route::put('/betrieb', [AdministrationController::class, 'saveOperations'])->name('admin.betrieb.speichern');
        Route::controller(KontenController::class)->prefix('konten')->group(function (): void {
            Route::post('/', 'store')->name('admin.konten.anlegen');
            Route::put('/{user}', 'update')->name('admin.konten.speichern');
            Route::get('/{user}/daten', 'data')->name('admin.konten.daten');
            Route::post('/{user}/einladung', 'invite')->name('admin.konten.einladen');
            Route::delete('/{user}/zwei-faktor', 'resetSecondFactor')->name('admin.konten.zwei-faktor');
        });
        Route::controller(KlassenController::class)->prefix('klassen')->group(function (): void {
            Route::post('/', 'store')->name('admin.klassen.anlegen');
            Route::put('/{klasse}', 'update')->whereUuid('klasse')->name('admin.klassen.speichern');
        });
        Route::controller(LernendeController::class)->prefix('lernende')->whereUuid(['person', 'beziehung'])->group(function (): void {
            Route::post('/', 'store')->name('admin.lernende.anlegen');
            Route::get('/import', [ImportController::class, 'show'])->name('admin.import');
            Route::post('/import', [ImportController::class, 'store'])->name('admin.import.uebernehmen');
            Route::put('/{person}', 'update')->name('admin.lernende.speichern');
            Route::put('/{person}/beziehungen', 'saveRelation')->name('admin.beziehung.speichern');
            Route::delete('/{person}/beziehungen/{beziehung}', 'removeRelation')->name('admin.beziehung.entfernen');
        });
        Route::controller(DienstkontenController::class)->prefix('dienstkonten')->group(function (): void {
            Route::post('/', 'store')->name('admin.dienstkonten.anlegen');
            Route::put('/{account}', 'status')->name('admin.dienstkonten.status');
            Route::post('/{account}/schluessel', 'token')->name('admin.dienstkonten.schluessel');
            Route::delete('/schluessel/{token}', 'revoke')->name('admin.dienstkonten.widerrufen');
        });
    });
});

Route::middleware(['auth', 'zweiter-faktor'])->group(function (): void {
    Route::controller(MitteilungenController::class)->prefix('mitteilungen')->group(function (): void {
        Route::get('/', 'index')->name('mitteilungen');
        Route::post('/gelesen', 'readAll')->name('mitteilungen.gelesen');
        Route::post('/{mitteilung}', 'open')->whereUuid('mitteilung')->name('mitteilungen.oeffnen');
    });
    Route::controller(GeraeteController::class)->prefix('konto/benachrichtigungen')->group(function (): void {
        Route::get('/', 'show')->name('benachrichtigungen');
        Route::put('/', 'update')->name('benachrichtigungen.speichern');
        Route::post('/geraete', 'store')->middleware('throttle:schreiben')->name('benachrichtigungen.geraet');
        Route::delete('/geraete/{geraet}', 'destroy')->whereUuid('geraet')->name('benachrichtigungen.geraet.entfernen');
        Route::post('/test', 'test')->middleware('throttle:testmeldung')->name('benachrichtigungen.test');
    });
});

// Inhalte: nicht für die Administration (E8). Welches Kind eine Person sieht, prüft App\Zugriff\Zugriff in jedem Aufruf.
Route::middleware(['auth', 'zweiter-faktor', 'rolle:guardian,student,teacher'])->group(function (): void {
    Route::controller(KindController::class)->prefix('kinder/{kind}')->whereUuid(['kind', 'absenz', 'aufgabe', 'eintrag'])->group(function (): void {
        Route::get('/', 'show')->name('kind');
        Route::get('/absenzen', 'absences')->name('kind.absenzen');
        Route::get('/resultate', 'results')->name('kind.resultate');
        Route::get('/journal', 'journal')->name('kind.journal');
        Route::get('/aufgaben', 'assignments')->name('kind.aufgaben');
        Route::middleware('throttle:schreiben')->group(function (): void {
            Route::post('/absenzen', 'report')->name('kind.absenzen.melden');
            Route::delete('/absenzen/{absenz}', 'withdraw')->name('kind.absenzen.zurueckziehen');
            Route::put('/aufgaben/{aufgabe}', 'complete')->name('kind.aufgaben.erledigt');
            Route::post('/{art}/{eintrag}/gesehen', 'acknowledge')->whereIn('art', ['resultate', 'journal'])->name('kind.gesehen');
        });
    });
    Route::controller(NachrichtenController::class)->prefix('nachrichten')->whereUuid('unterhaltung')->group(function (): void {
        Route::get('/', 'index')->name('nachrichten');
        Route::get('/neu', 'create')->name('nachrichten.neu');
        Route::get('/{unterhaltung}', 'show')->name('nachrichten.unterhaltung');
        Route::get('/{unterhaltung}/anhaenge/{anhang}', 'file')->whereUuid('anhang')->name('nachrichten.anhang');
        Route::middleware('throttle:nachrichten')->group(function (): void {
            Route::post('/', 'store')->name('nachrichten.senden');
            Route::post('/{unterhaltung}', 'reply')->name('nachrichten.antworten');
        });
    });
    Route::controller(UmfragenController::class)->prefix('nachrichten/{unterhaltung}')->middleware('throttle:schreiben')->whereUuid(['unterhaltung', 'antwort'])->group(function (): void {
        Route::put('/umfrage', 'answer')->middleware('rolle:guardian,student')->name('nachrichten.umfrage.antworten');
        Route::post('/umfrage/beenden', 'close')->middleware('rolle:teacher')->name('nachrichten.umfrage.beenden');
        Route::delete('/umfrage/{antwort}', 'release')->middleware('rolle:teacher')->name('nachrichten.umfrage.freigeben');
    });
});

Route::controller(DokumentController::class)->prefix('dokumente')->middleware(['auth', 'zweiter-faktor', 'rolle:guardian,student'])->whereUuid('anfrage')->group(function (): void {
    Route::get('/', 'index')->name('dokumente');
    Route::get('/{anfrage}', 'show')->name('dokument');
    Route::get('/{anfrage}/datei', 'file')->name('dokument.datei');
    Route::get('/{anfrage}/nachweis', 'proof')->name('dokument.nachweis');
    Route::post('/{anfrage}', 'answer')->middleware('throttle:schreiben')->name('dokument.antworten');
});

Route::controller(GesucheController::class)->prefix('schulleitung/gesuche')->middleware(['auth', 'zweiter-faktor', 'can:leave_requests.decide'])->whereUuid('absenz')->group(function (): void {
    Route::get('/', 'index')->name('gesuche');
    Route::put('/{absenz}', 'decide')->name('gesuche.entscheiden');
});

Route::prefix('lehrperson')->middleware(['auth', 'zweiter-faktor', 'can:class_records.edit'])->name('lehrperson.')->group(function (): void {
    Route::controller(Lehrperson\KlassenController::class)->whereUuid(['klasse', 'absenz'])->group(function (): void {
        Route::get('/klassen/{klasse}', 'show')->name('klasse');
        Route::get('/absenzen', 'absences')->name('absenzen');
        Route::put('/absenzen/{absenz}', 'decide')->name('absenzen.entscheiden');
    });
    Route::controller(Lehrperson\ResultateController::class)->prefix('resultate')->group(function (): void {
        Route::get('/', 'index')->name('resultate');
        Route::get('/erfassen', 'edit')->name('resultate.erfassen');
        Route::put('/', 'save')->name('resultate.speichern');
    });
    Route::controller(Lehrperson\JournalController::class)->prefix('journal')->whereUuid('eintrag')->group(function (): void {
        Route::get('/', 'index')->name('journal');
        Route::post('/', 'store')->name('journal.anlegen');
        Route::put('/{eintrag}', 'update')->name('journal.speichern');
        Route::delete('/{eintrag}', 'destroy')->name('journal.loeschen');
    });
    Route::controller(Lehrperson\AufgabenController::class)->prefix('aufgaben')->whereUuid('aufgabe')->group(function (): void {
        Route::get('/', 'index')->name('aufgaben');
        Route::post('/', 'store')->name('aufgaben.anlegen');
        Route::put('/{aufgabe}', 'update')->name('aufgaben.speichern');
        Route::delete('/{aufgabe}', 'destroy')->name('aufgaben.loeschen');
    });
    Route::controller(Lehrperson\DokumenteController::class)->prefix('dokumente')->whereUuid(['dokument', 'anfrage'])->group(function (): void {
        Route::get('/', 'index')->name('dokumente');
        Route::post('/', 'store')->name('dokumente.senden');
        Route::get('/{dokument}', 'show')->name('dokument');
        Route::get('/{dokument}/datei', 'file')->name('dokument.datei');
        Route::get('/{dokument}/nachweis/{anfrage}', 'proof')->name('dokument.nachweis');
        Route::post('/{dokument}/erinnern', 'remind')->name('dokument.erinnern');
        Route::post('/{dokument}/zurueckziehen', 'withdraw')->name('dokument.zurueckziehen');
    });
});

Route::post('/csp-bericht', CspReportController::class)->middleware('throttle:csp-bericht')->name('csp-bericht');

// Unbekannte Adressen laufen durch die Middleware «web», damit die Fehlerseite in der Anwendung erscheint
Route::fallback(fn () => abort(404));
