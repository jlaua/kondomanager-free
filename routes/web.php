<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

use App\Http\Controllers\Auth\NewUserPasswordController;
use App\Http\Controllers\Condomini\CondominioController;
use App\Http\Controllers\Import\ImportController;
use App\Http\Controllers\Condomini\FetchCondominiController;
use App\Http\Controllers\Frontend\WelcomeController;
use App\Http\Controllers\Inviti\InvitoController;
use App\Http\Controllers\Inviti\InvitoRegisteredUserController;
use App\Http\Controllers\Permissions\PermissionController;
use App\Http\Controllers\Permissions\RevokePermissionFromUserController;
use App\Http\Controllers\Roles\RevokePermissionFromRoleController;
use App\Http\Controllers\Roles\RoleController;
use App\Http\Controllers\Segnalazioni\SegnalazioniStatsController;
use App\Http\Controllers\System\SystemUpgradeController;
use App\Http\Controllers\Users\UserController;
use App\Http\Controllers\Users\UserReinviteController;
use App\Http\Controllers\Users\UserStatusController;
use App\Http\Controllers\Users\UserVerifyController;
use App\Http\Middleware\CheckExternalCron;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use App\Http\Controllers\Ateco\CercaAtecoController;
use App\Http\Controllers\Comuni\CercaComuniController;
use Illuminate\Support\Facades\Route;

Route::get('/', WelcomeController::class)
    ->name('home');

Route::get('/privacidad', [\App\Http\Controllers\Legal\PrivacyController::class, 'show'])
    ->name('privacy.show');

Route::post('/privacidad/aceptar', [\App\Http\Controllers\Legal\PrivacyController::class, 'accept'])
    ->middleware(['auth'])
    ->name('privacy.accept');

/*
|--------------------------------------------------------------------------
| User Routes
|--------------------------------------------------------------------------
*/
Route::resource('/utenti', UserController::class)->except(['show']) // `show` mai scritta (`RotteSenzaMetodiVuotiTest`)
    ->middleware(['auth', 'verified']);

Route::put('/utenti/{user}/suspend', [UserStatusController::class, 'suspend'])
    ->middleware(['auth', 'verified'])
    ->name('utenti.suspend');

Route::put('/utenti/{user}/unsuspend', [UserStatusController::class, 'unsuspend'])
    ->middleware(['auth', 'verified'])
    ->name('utenti.unsuspend');

Route::post('/utenti/reinvite/{email}', [UserReinviteController::class, 'reinviteUser'])
    ->middleware(['auth', 'verified'])
    ->name('utenti.reinvite');

Route::delete('users/{user}/permissions/{permission}', RevokePermissionFromUserController::class)
    ->middleware(['auth', 'verified'])
    ->name('users.permissions.destroy');

Route::put('/utenti/{user}/toggle-verification', UserVerifyController::class)
    ->middleware(['auth', 'verified'])
    ->name('utenti.toggle-verification');

/*
|--------------------------------------------------------------------------
| Roles Routes
|--------------------------------------------------------------------------
*/
Route::resource('/ruoli', RoleController::class)->except(['show']) // mai scritta
    ->middleware(['auth', 'verified']);

Route::delete('roles/{role}/permissions/{permission}', RevokePermissionFromRoleController::class)
    ->middleware(['auth', 'verified'])
    ->name('ruoli.permissions.destroy');

/*
|--------------------------------------------------------------------------
| Permission Routes
|--------------------------------------------------------------------------
*/
Route::get('/permessi', [PermissionController::class, 'index'])
    ->middleware(['auth', 'verified']);

Route::get('/segnalazioni/stats', SegnalazioniStatsController::class)
    ->middleware(['auth', 'verified'])
    ->name('segnalazioni.stats');

/*
|--------------------------------------------------------------------------
| Ricerca dei Comuni italiani — l'aiuto accanto al campo, che resta libero
|--------------------------------------------------------------------------
|
| ⚠️ Sta qui e non sotto `/admin` per una ragione misurata: il pulsante che la chiama vive su
| quattro schermate governate da **due sbarramenti diversi** — le due del condominio chiedono
| «Visualizza condomini» (routes/web.php, poco sotto), le due dell'unità l'accesso al pannello.
| Registrata dentro il gruppo `/admin` con il solo accesso al pannello, il pulsante compariva a chi
| poi riceveva un 403: una funzione visibile e rotta per un ruolo costruito a mano.
|
| L'elenco è dato pubblico ISTAT e non contiene niente dell'installazione: il filtro serve a
| rispettare la convenzione di casa, non a proteggere un segreto.
*/
Route::get('/comuni/cerca', CercaComuniController::class)
    ->middleware([
        'auth',
        'verified',
        'role_or_permission:amministratore|collaboratore|Accesso pannello amministratore|Visualizza condomini',
    ])
    ->name('comuni.cerca');

/*
|--------------------------------------------------------------------------
| Ricerca dei codici ATECO — l'aiuto accanto al campo, che resta libero
|--------------------------------------------------------------------------
|
| Stessa forma e stesse ragioni della ricerca dei Comuni qui sopra, compreso il motivo per cui sta
| fuori dal gruppo `/admin`: il pulsante vive sulle due schede del fornitore, governate
| dall'accesso al pannello. Registrata altrove, comparirebbe a chi poi riceve un 403.
|
| La classificazione è dato pubblico ISTAT e non contiene niente dell'installazione: il filtro serve
| a rispettare la convenzione di casa, non a proteggere un segreto.
*/
Route::get('/ateco/cerca', CercaAtecoController::class)
    ->middleware([
        'auth',
        'verified',
        'role_or_permission:amministratore|collaboratore|Accesso pannello amministratore',
    ])
    ->name('ateco.cerca');

/*
|--------------------------------------------------------------------------
| Condomini Routes
|--------------------------------------------------------------------------
*/
Route::resource('/condomini', CondominioController::class)->except(['show']) // la pagina del condominio è nel gestionale
    ->middleware(['auth', 'verified', 'role_or_permission:amministratore|collaboratore|Visualizza condomini'])
    ->parameters([
        'condomini' => 'condominio',
    ]);

/*
 * Il condominio dimostrativo.
 *
 * ⚠️ **Sotto lo stesso sbarramento della creazione**: chi non può creare un condominio non può
 * nemmeno crearne uno di prova. Sono due rotte e non una perché la seconda deve poter esistere da
 * sola — un amministratore che ha finito di guardare la demo la toglie senza passare dalla pagina
 * di creazione.
 */
Route::post('/condomini/dimostrativo', [CondominioController::class, 'creaDimostrativo'])
    ->middleware(['auth', 'verified', 'role_or_permission:amministratore|collaboratore|Visualizza condomini'])
    ->name('condomini.dimostrativo.crea');

Route::delete('/condomini/{condominio}/dimostrativo', [CondominioController::class, 'eliminaDimostrativo'])
    ->middleware(['auth', 'verified', 'role_or_permission:amministratore|collaboratore|Visualizza condomini'])
    ->name('condomini.dimostrativo.elimina');

/*
 * Solo le schermate del pannello lo chiamano (`BuildingsDropdown.vue` sulla dashboard,
 * `useCondomini.ts` nelle toolbar degli elenchi): stesso predicato di `comuni.cerca` qui sopra, non
 * il solo `auth`. Prima della 1.11.0-beta.39 restituiva l'elenco completo a chiunque avesse fatto
 * il login, condòmini e fornitori compresi.
 */
Route::get('/fetch-condomini', FetchCondominiController::class)
    ->middleware([
        'auth',
        'verified',
        'role_or_permission:amministratore|collaboratore|Accesso pannello amministratore|Visualizza condomini',
    ])
    ->name('fetch-condomini');

/*
|--------------------------------------------------------------------------
| Importazione dati da altri gestionali
|--------------------------------------------------------------------------
|
| Fuori dal gruppo `/gestionale/{condominio}` **per necessità**, non per gusto:
| l'importazione precede il condominio — il primo file che si carica è spesso
| quello che lo crea — mentre quel gruppo ha in testa un condominio esistente e
| due middleware che pretendono esercizio e piano dei conti.
|
| Il permesso è quello della creazione condomìni: chi può importare sta creando
| condomìni, anagrafiche e unità in blocco.
*/
/*
 * ⚠️ **«Importa dati», un permesso suo — deciso da Vincenzo il 30/08/2026.**
 *
 * Qui c'era `Crea condomini`, che era il permesso più vicino quando l'importatore è nato ma non
 * descrive quello che fa: l'importazione non crea un condominio, **crea un archivio** — unità,
 * persone, titolarità, tabelle, saldi — e da questa beta lo **disfa** anche.
 *
 * La prima strada era `role:amministratore`, ed è stata scartata misurandone la conseguenza:
 * avrebbe reso **codice morto** la proprietà del lotto costruita nella beta.3 (un lotto è di chi
 * l'ha caricato, e un collega non lo apre), perché fra amministratori quella guardia tace di
 * proposito. Il permesso ottiene la stessa cosa senza perdere la protezione: l'amministratore lo
 * ha per costruzione (`AMMINISTRATORE => PermissionEnum::cases()`), il collaboratore no.
 *
 * ⚠️ **Resta un cambio di comportamento da dichiarare nel changelog:** su un'installazione dove un
 * collaboratore ha «Crea condomini», da oggi non importa più finché qualcuno non gli dà «Importa
 * dati». *(Misurato su questo database: zero utenti in quella condizione.)* Alle installazioni
 * esistenti il permesso arriva con `SystemFinalizer::finalize()`, che lancia già
 * `RolesAndPermissionsSeeder` — la trappola della beta.59 qui è già chiusa.
 */
Route::middleware(['auth', 'verified', 'role_or_permission:amministratore|Importa dati'])
    ->prefix('/importa-dati')
    ->name('import.')
    ->group(function () {
        Route::get('/', [ImportController::class, 'index'])->name('index');
        Route::post('/', [ImportController::class, 'store'])->name('store');

        // Il modello vuoto da compilare a mano. Sta **prima** delle rotte con `{uuid}` per
        // ragioni di ordine — `modello` sarebbe altrimenti un uuid plausibile — e si genera a
        // ogni richiesta invece di vivere in `public/`: così non esiste il caso, che si scopre
        // sempre tardi, del file scaricato che non corrisponde più a quello che il parser legge.
        Route::get('/modello', [ImportController::class, 'modello'])->name('modello');

        Route::get('/{uuid}/riconoscimento', [ImportController::class, 'riconoscimento'])
            ->name('riconoscimento');

        Route::get('/{uuid}/verifica', [ImportController::class, 'verificaFile'])
            ->name('verifica');

        Route::get('/{uuid}/anteprima', [ImportController::class, 'anteprima'])
            ->name('anteprima');

        Route::put('/{uuid}/decisione', [ImportController::class, 'decidi'])
            ->name('decisione');

        // «Importa dentro questo condominio»: separata da `decisione` perché porta un id, e un
        // id va autorizzato contro la policy — non è una risposta a un elenco chiuso.
        Route::put('/{uuid}/destinazione', [ImportController::class, 'destinazione'])
            ->name('destinazione');

        Route::post('/{uuid}/conferma', [ImportController::class, 'conferma'])
            ->name('conferma');

        Route::get('/{uuid}/esito', [ImportController::class, 'esito'])
            ->name('esito');

        Route::get('/{uuid}/rapporto.pdf', [ImportController::class, 'rapportoPdf'])
            ->name('rapporto');

        // Chiude una sessione lasciata a metà. Non annulla ciò che è già entrato in archivio:
        // quello è l'altra rotta, qui sotto, e ha una condizione da valutare.
        Route::delete('/{uuid}', [ImportController::class, 'scarta'])->name('scarta');

        // Disfa un'importazione **completata**. Sta dopo `scarta` perché sono due cose diverse e
        // il prodotto le dice diverse: si scarta ciò che non è mai entrato, si annulla ciò che è
        // entrato. La condizione la valuta `AnnullamentoImportazione`, non questa riga.
        Route::delete('/{uuid}/annulla', [ImportController::class, 'annulla'])->name('annulla');

        Route::put('/{uuid}/file/{file}/tipo', [ImportController::class, 'forzaTipo'])
            ->name('file.tipo');

        Route::delete('/{uuid}/file/{file}', [ImportController::class, 'escludiFile'])
            ->name('file.escludi');
    });

/*
|--------------------------------------------------------------------------
| Passwords Routes
|--------------------------------------------------------------------------
*/
// `guest` su tutte e due, come per l'invito: con un altro utente collegato nello stesso browser la
// password veniva salvata e il messaggio si perdeva nel rimbalzo sulla sua dashboard (1.11.0-beta.45).
Route::get('/password/new', [NewUserPasswordController::class, 'showResetForm'])
    ->name('password.new')
    ->middleware(['guest', 'signed']);

// Il `POST` porta la stessa prova del `GET`: il modulo si manda all'URL firmato da cui è stato
// aperto. Fino alla 1.11.0-beta.44 non chiedeva né firma né limite di tentativi, e il controller
// sceglieva l'utente dall'email del corpo (Coda 222, 1.11.0-beta.45).
Route::post('/password/new', [NewUserPasswordController::class, 'reset'])
    ->name('password.create')
    ->middleware(['guest', 'signed', 'throttle:modulo']);

/*
|--------------------------------------------------------------------------
| Inviti Routes
|--------------------------------------------------------------------------
*/
// `only()` e non un `resource` intero: `InvitoController` implementa **solo** queste quattro
// azioni. Le altre tre che `Route::resource` generava — `show`, `edit`, `update` — puntavano a
// metodi inesistenti e rispondevano **500** a chiunque ci arrivasse per URL. Un invito non si
// modifica: si revoca (`destroy`) e se ne manda un altro. Rimosse nella beta.62, insieme alle
// altre quattordici trovate dalla scansione di `RotteSenzaMetodoTest`.
Route::resource('/inviti', InvitoController::class)
    ->only(['index', 'create', 'store', 'destroy'])
    ->middleware(['auth', 'verified']);

// `guest` come il `POST` di `routes/auth.php`: con un altro utente collegato nello stesso browser il
// modulo si apriva, e il salvataggio rimbalzava in silenzio sulla sua dashboard. Il limite di
// tentativi sta solo sul `POST`: il `GET` è firmato e non scrive, e contando anche lui ogni errore
// di validazione pesava due volte (1.11.0-beta.45).
Route::get('/invito/register', [InvitoRegisteredUserController::class, 'show'])
    ->name('invito.register')
    ->middleware(['guest', 'signed']);

/*
|--------------------------------------------------------------------------
| System Upgrade Routes
|--------------------------------------------------------------------------
*/

// GRUPPO 1: Rotte ibride (Manuale + Automatico)
// Queste rotte NON devono avere il middleware 'auto.update' perché servono
// anche a chi aggiorna caricando i file via FTP per lanciare le migrazioni DB.
Route::middleware(['auth', 'verified', 'role:amministratore'])
    ->prefix('system/upgrade')
    ->name('system.upgrade.')
    ->group(function () {
        // La Dashboard: Il controller gestisce internamente la vista "Disabled"
        Route::get('/', [SystemUpgradeController::class, 'index'])->name('index');

        // Pagina di conferma database (Accessibile dopo upload manuale o auto)
        Route::get('/finalize', [SystemUpgradeController::class, 'confirm'])->name('confirm');

        // Backup di sicurezza (solo database) PRIMA delle migrazioni, guidato
        // a step dal frontend come il backup normale.
        Route::post('/backup', [SystemUpgradeController::class, 'backupStart'])->name('backup');
        Route::post('/backup/{backup:uuid}/step', [SystemUpgradeController::class, 'backupStep'])->name('backup.step');

        // Esecuzione migrazioni (Deve funzionare anche in manuale!)
        Route::post('/run', [SystemUpgradeController::class, 'run'])->name('run');

        // Changelog
        Route::get('/whats-new', [SystemUpgradeController::class, 'showChangelog'])->name('changelog');
    });

// GRUPPO 2: Rotte ESCLUSIVE per Auto-Update
// Queste rotte creano il bridge e scaricano file. Devono essere bloccate se config=false.
Route::middleware(['auth', 'verified', 'auto.update', 'role:amministratore'])
    ->prefix('system/upgrade')
    ->name('system.upgrade.')
    ->group(function () {
        Route::post('/launch', [SystemUpgradeController::class, 'launch'])->name('launch');
    });

/*

|--------------------------------------------------------------------------
| Rotta per Cron Job Esterno
|--------------------------------------------------------------------------
| Questa rotta è dedicata esclusivamente all'esecuzione dello scheduler tramite un cron job esterno (es. cron-job.org).
| Il middleware CheckExternalCron gestisce la sicurezza, autorizzando solo le richieste con token valido e provenienti dagli IP di cron-job.org.
| La rotta è protetta da un token di sicurezza configurabile e da un controllo IP per garantire che solo cron-job.org possa accedervi, prevenendo abusi e accesssi non autorizzati.
*/

Route::get('/system/run-scheduler', function (Request $request) {

    // 1. ATOMIC LOCK (Protezione Anti-Sovrapposizione)
    // Se lo scheduler è lento e dura più di 1 minuto, impediamo che
    // ne parta un secondo in parallelo che impallerebbe la CPU/RAM.
    // Il lock scade automaticamente dopo 50 secondi. È lo stesso blocco del pianificatore alle richieste.
    $lock = Cache::lock('scheduler_running', 50);

    if (! $lock->get()) {
        // Se non riusciamo a prendere il lock, significa che sta già girando.
        return response()->json([
            'status' => 'skipped',
            'message' => 'Scheduler già in esecuzione (Overlap Protection).',
        ], 429);
    }

    \App\Services\RegistroModifiche\ContestoDelRegistro::apriAutore(\App\Services\RegistroModifiche\Autore::programma('pianificato', 'lavoro pianificato'));
    try {
        $inizio = microtime(true);

        // A metà di un aggiornamento (file nuovi, database non migrato) non parte niente: né lo scheduler né la coda.
        if (\App\Support\Pianificatore\AggiornamentoNonFinito::adesso()) {
            return response()->json([
                'status' => 'skipped',
                'message' => 'Aggiornamento non ancora finito: niente parte finché non è finito.',
                'coda' => 'aggiornamento',
                'timestamp' => now()->toDateTimeString(),
            ]);
        }

        // Lo scheduler, con la sorgente «webhook» nel battito: al più una volta al minuto, con lo stesso segno del pianificatore alle richieste.
        \App\Support\Pianificatore\StatoDelPianificatore::unGiroAlMinuto('webhook');

        // Poi la coda, a prescindere da SCHEDULE_QUEUE_WORKER: sotto lo stesso blocco, nel tetto dei 25 secondi della chiamata. Le email ferme da più
        // di 72 ore non partono: le trattiene l'ascoltatore della coda.
        $coda = app(\App\Services\Sistema\SvuotaLaCoda::class)->svuota(microtime(true) - $inizio);

        return response()->json([
            'status' => 'success',
            'message' => 'Scheduler eseguito (WEB).',
            'coda' => $coda['esito'],
            'timestamp' => now()->toDateTimeString(),
        ]);

    } finally {
        \App\Services\RegistroModifiche\ContestoDelRegistro::chiudiAutore();
        // Rilasciamo il blocco immediatamente dopo aver finito
        $lock->release();
    }

})->middleware([
    CheckExternalCron::class,
    'throttle:3,1',
]);

/*
|--------------------------------------------------------------------------
| Lecturas de Medidores (Agua / Luz / Gas)
|--------------------------------------------------------------------------
*/
Route::prefix('admin/medidores')
    ->as('admin.medidores.')
    ->middleware(['auth', 'verified', 'role_or_permission:amministratore|collaboratore|Accesso pannello amministratore'])
    ->group(function () {
        Route::get('/', [\App\Http\Controllers\Medidores\MedidorController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\Medidores\MedidorController::class, 'store'])->name('store');
        Route::get('/masivo', [\App\Http\Controllers\Medidores\LecturaMedidorController::class, 'bulkForm'])->name('masivo');
        Route::post('/masivo', [\App\Http\Controllers\Medidores\LecturaMedidorController::class, 'storeBatch'])->name('masivo.store');
        Route::get('/exportar', [\App\Http\Controllers\Medidores\LecturaMedidorController::class, 'exportCsv'])->name('exportar');
        Route::patch('/lecturas/{lectura}/estado', [\App\Http\Controllers\Medidores\LecturaMedidorController::class, 'updateEstado'])->name('lecturas.estado');
        Route::put('/{medidor}', [\App\Http\Controllers\Medidores\MedidorController::class, 'update'])->name('update');
        Route::delete('/{medidor}', [\App\Http\Controllers\Medidores\MedidorController::class, 'destroy'])->name('destroy');
        Route::get('/{medidor}/historial', [\App\Http\Controllers\Medidores\LecturaMedidorController::class, 'showHistory'])->name('historial');
        Route::post('/{medidor}/lecturas', [\App\Http\Controllers\Medidores\LecturaMedidorController::class, 'store'])->name('lecturas.store');
    });

Route::get('/medidores/lecturas/{lectura}/foto', [\App\Http\Controllers\Medidores\LecturaMedidorController::class, 'showPhoto'])
    ->middleware(['auth', 'verified'])
    ->name('medidores.lecturas.foto');

Route::prefix('user/medidores')
    ->as('user.medidores.')
    ->middleware(['auth', 'verified'])
    ->group(function () {
        Route::get('/', [\App\Http\Controllers\Medidores\PortalMedidoresController::class, 'index'])->name('index');
        Route::post('/{medidor}/reportar', [\App\Http\Controllers\Medidores\PortalMedidoresController::class, 'reportarLectura'])->name('reportar');
    });

/*
|--------------------------------------------------------------------------
| Reserva de Áreas Comunes (Administración y Portal de Residentes)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/areas-comunes', [\App\Http\Controllers\AreasComunes\AreaComunController::class, 'index'])->name('areas-comunes.index');
    Route::post('/areas-comunes', [\App\Http\Controllers\AreasComunes\AreaComunController::class, 'store'])->name('areas-comunes.store');
    Route::put('/areas-comunes/{areaComun}', [\App\Http\Controllers\AreasComunes\AreaComunController::class, 'update'])->name('areas-comunes.update');
    Route::delete('/areas-comunes/{areaComun}', [\App\Http\Controllers\AreasComunes\AreaComunController::class, 'destroy'])->name('areas-comunes.destroy');
    Route::post('/areas-comunes/{areaComun}/bloqueos', [\App\Http\Controllers\AreasComunes\AreaComunController::class, 'storeBloqueo'])->name('areas-comunes.bloqueos.store');
    Route::delete('/bloqueos-areas-comunes/{bloqueo}', [\App\Http\Controllers\AreasComunes\AreaComunController::class, 'destroyBloqueo'])->name('areas-comunes.bloqueos.destroy');

    Route::get('/reservas-areas-comunes', [\App\Http\Controllers\AreasComunes\ReservaAreaComunController::class, 'index'])->name('reservas-areas-comunes.index');
    Route::post('/reservas-areas-comunes', [\App\Http\Controllers\AreasComunes\ReservaAreaComunController::class, 'store'])->name('reservas-areas-comunes.store');
    Route::post('/reservas-areas-comunes/{reserva}/aprobar', [\App\Http\Controllers\AreasComunes\ReservaAreaComunController::class, 'aprobar'])->name('reservas-areas-comunes.aprobar');
    Route::post('/reservas-areas-comunes/{reserva}/rechazar', [\App\Http\Controllers\AreasComunes\ReservaAreaComunController::class, 'rechazar'])->name('reservas-areas-comunes.rechazar');
    Route::post('/reservas-areas-comunes/{reserva}/cancelar', [\App\Http\Controllers\AreasComunes\ReservaAreaComunController::class, 'cancelar'])->name('reservas-areas-comunes.cancelar');

    Route::get('/portal/reservas', [\App\Http\Controllers\AreasComunes\PortalReservasController::class, 'index'])->name('portal.reservas.index');
    Route::get('/portal/reservas/disponibilidad/{areaComun}', [\App\Http\Controllers\AreasComunes\PortalReservasController::class, 'disponibilidad'])->name('portal.reservas.disponibilidad');
    Route::post('/portal/reservas', [\App\Http\Controllers\AreasComunes\PortalReservasController::class, 'store'])->name('portal.reservas.store');
    Route::post('/portal/reservas/{reserva}/cancelar', [\App\Http\Controllers\AreasComunes\PortalReservasController::class, 'cancelar'])->name('portal.reservas.cancelar');
});

/*
|--------------------------------------------------------------------------
| Comprobantes de Pago (Vouchers) — Administración y Portal de Residentes
|--------------------------------------------------------------------------
*/
Route::prefix('admin/vouchers')
    ->as('admin.vouchers.')
    ->middleware(['auth', 'verified', 'role_or_permission:amministratore|collaboratore|Accesso pannello amministratore'])
    ->group(function () {
        Route::get('/', [\App\Http\Controllers\Vouchers\VoucherPagoController::class, 'index'])->name('index');
        Route::post('/{voucher}/procesar', [\App\Http\Controllers\Vouchers\VoucherPagoController::class, 'procesar'])->name('procesar');
        Route::post('/{voucher}/rechazar', [\App\Http\Controllers\Vouchers\VoucherPagoController::class, 'rechazar'])->name('rechazar');
    });

Route::get('/vouchers/{voucher}/comprobante', [\App\Http\Controllers\Vouchers\VoucherPagoController::class, 'showComprobante'])
    ->middleware(['auth', 'verified'])
    ->name('vouchers.comprobante');

Route::prefix('portal/vouchers')
    ->as('portal.vouchers.')
    ->middleware(['auth', 'verified'])
    ->group(function () {
        Route::get('/', [\App\Http\Controllers\Vouchers\PortalVouchersController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\Vouchers\PortalVouchersController::class, 'store'])->name('store');
    });

/*
|--------------------------------------------------------------------------
| Control de Accesos y Conserjería (Administración y Portal de Residentes)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/accesos/invitaciones', [\App\Http\Controllers\Accesos\InvitacionVisitaController::class, 'index'])
        ->name('accesos.invitaciones.index');
    Route::post('/accesos/invitaciones', [\App\Http\Controllers\Accesos\InvitacionVisitaController::class, 'store'])
        ->name('accesos.invitaciones.store');
    Route::post('/accesos/invitaciones/{invitacion}/asistencia', [\App\Http\Controllers\Accesos\InvitacionVisitaController::class, 'marcarAsistencia'])
        ->name('accesos.invitaciones.asistencia');
    Route::post('/accesos/invitaciones/{invitacion}/cancelar', [\App\Http\Controllers\Accesos\InvitacionVisitaController::class, 'cancelar'])
        ->name('accesos.invitaciones.cancelar');

    Route::get('/conserjeria/paquetes', [\App\Http\Controllers\Accesos\PaqueteConserjeriaController::class, 'index'])
        ->name('conserjeria.paquetes.index');
    Route::post('/conserjeria/paquetes', [\App\Http\Controllers\Accesos\PaqueteConserjeriaController::class, 'store'])
        ->name('conserjeria.paquetes.store');
    Route::post('/conserjeria/paquetes/{paquete}/entregar', [\App\Http\Controllers\Accesos\PaqueteConserjeriaController::class, 'marcarEntregado'])
        ->name('conserjeria.paquetes.entregar');
    Route::delete('/conserjeria/paquetes/{paquete}', [\App\Http\Controllers\Accesos\PaqueteConserjeriaController::class, 'destroy'])
        ->name('conserjeria.paquetes.destroy');

    Route::get('/portal/mi-qr', [\App\Http\Controllers\Accesos\PortalAccesosController::class, 'miQr'])
        ->name('portal.accesos.mi-qr');
    Route::post('/portal/vehiculos', [\App\Http\Controllers\Accesos\PortalAccesosController::class, 'storeVehiculo'])
        ->name('portal.accesos.vehiculos.store');
    Route::put('/portal/vehiculos/{vehiculo}', [\App\Http\Controllers\Accesos\PortalAccesosController::class, 'updateVehiculo'])
        ->name('portal.accesos.vehiculos.update');
    Route::delete('/portal/vehiculos/{vehiculo}', [\App\Http\Controllers\Accesos\PortalAccesosController::class, 'destroyVehiculo'])
        ->name('portal.accesos.vehiculos.destroy');

    Route::get('/portal/invitaciones', [\App\Http\Controllers\Accesos\PortalAccesosController::class, 'invitaciones'])
        ->name('portal.accesos.invitaciones.index');
    Route::post('/portal/invitaciones', [\App\Http\Controllers\Accesos\PortalAccesosController::class, 'storeInvitacion'])
        ->name('portal.accesos.invitaciones.store');
    Route::post('/portal/invitaciones/{invitacion}/cancelar', [\App\Http\Controllers\Accesos\PortalAccesosController::class, 'cancelarInvitacion'])
        ->name('portal.accesos.invitaciones.cancelar');

    Route::get('/portal/paquetes', [\App\Http\Controllers\Accesos\PortalAccesosController::class, 'paquetes'])
        ->name('portal.accesos.paquetes.index');
});

/*
|--------------------------------------------------------------------------
| Asistencia a Asambleas (Check-in público y consola de quórum)
|--------------------------------------------------------------------------
*/
Route::get('/asamblea/{codigo}/asistencia', [\App\Http\Controllers\Asambleas\AsambleaAsistenciaController::class, 'publicForm'])
    ->name('asamblea.asistencia.publica');
Route::post('/asamblea/{codigo}/asistencia', [\App\Http\Controllers\Asambleas\AsambleaAsistenciaController::class, 'publicStore'])
    ->name('asamblea.asistencia.store');

Route::prefix('asambleas/asistencia')
    ->as('asambleas.asistencia.')
    ->middleware(['auth', 'verified', 'role_or_permission:amministratore|collaboratore|Accesso pannello amministratore'])
    ->group(function () {
        Route::get('/', [\App\Http\Controllers\Asambleas\AsambleaAsistenciaController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\Asambleas\AsambleaAsistenciaController::class, 'store'])->name('store');
        Route::patch('/{sesion}/estado', [\App\Http\Controllers\Asambleas\AsambleaAsistenciaController::class, 'updateEstado'])->name('estado');
        Route::patch('/registros/{registro}/validar', [\App\Http\Controllers\Asambleas\AsambleaAsistenciaController::class, 'validarRegistro'])->name('validar');
        Route::get('/registros/{registro}/carta-poder', [\App\Http\Controllers\Asambleas\AsambleaAsistenciaController::class, 'descargarCartaPoder'])->name('carta-poder');
        Route::get('/{sesion}/exportar', [\App\Http\Controllers\Asambleas\AsambleaAsistenciaController::class, 'exportCsv'])->name('exportar');
    });

/*
|--------------------------------------------------------------------------
| Votaciones Electrónicas Verificables (Público + Consola)
|--------------------------------------------------------------------------
*/
Route::get('/votacion/{codigo}/escrutinio', [\App\Http\Controllers\Asambleas\AsambleaVotacionController::class, 'publicEscrutinio'])
    ->name('votacion.publica.escrutinio');
Route::get('/votacion/{codigo}/{token}', [\App\Http\Controllers\Asambleas\AsambleaVotacionController::class, 'publicVoteForm'])
    ->name('votacion.publica.form');
Route::post('/votacion/{codigo}/{token}', [\App\Http\Controllers\Asambleas\AsambleaVotacionController::class, 'publicVoteStore'])
    ->name('votacion.publica.store');

Route::prefix('asambleas/votaciones')
    ->as('asambleas.votaciones.')
    ->middleware(['auth', 'verified', 'role_or_permission:amministratore|collaboratore|Accesso pannello amministratore'])
    ->group(function () {
        Route::get('/', [\App\Http\Controllers\Asambleas\AsambleaVotacionController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\Asambleas\AsambleaVotacionController::class, 'store'])->name('store');
        Route::put('/{votacion}', [\App\Http\Controllers\Asambleas\AsambleaVotacionController::class, 'update'])->name('update');
        Route::patch('/condominio/{condominio}/modo', [\App\Http\Controllers\Asambleas\AsambleaVotacionController::class, 'updateCondominioModo'])->name('condominio.modo');
        Route::patch('/{votacion}/config', [\App\Http\Controllers\Asambleas\AsambleaVotacionController::class, 'updateConfig'])->name('config');
        Route::post('/{votacion}/electores', [\App\Http\Controllers\Asambleas\AsambleaVotacionController::class, 'storeElector'])->name('electores.store');
        Route::patch('/electores/{elector}/toggle', [\App\Http\Controllers\Asambleas\AsambleaVotacionController::class, 'toggleElector'])->name('electores.toggle');
        Route::post('/electores/{elector}/invitar', [\App\Http\Controllers\Asambleas\AsambleaVotacionController::class, 'enviarInvitacion'])->name('electores.invitar');
        Route::get('/electores/{elector}/selfie-dni', [\App\Http\Controllers\Asambleas\AsambleaVotacionController::class, 'verSelfieDni'])->name('electores.selfie-dni');
        Route::post('/{votacion}/invitar-todos', [\App\Http\Controllers\Asambleas\AsambleaVotacionController::class, 'enviarInvitacionesMasivas'])->name('invitar-todos');
        Route::get('/{votacion}/exportar', [\App\Http\Controllers\Asambleas\AsambleaVotacionController::class, 'exportCsv'])->name('exportar');
    });

/*
|--------------------------------------------------------------------------
| Settings nd Auth Routes
|--------------------------------------------------------------------------
*/
require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
require __DIR__.'/admin.php';
require __DIR__.'/user.php';
