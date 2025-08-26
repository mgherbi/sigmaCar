<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

use App\Http\Controllers\CarController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\RadarController;

use App\Http\Controllers\clientCarController;
use App\Http\Controllers\adminDashboardController;
use App\Http\Controllers\usersController;
use App\Http\Controllers\addNewAdminController;
use App\Http\Controllers\invoiceController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\AdminAuth\LoginAdminController;
use App\Http\Controllers\NonameController;
use App\Http\Controllers\ClientController;

// Ces contrôleurs sont référencés dans tes routes plus bas
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\AssuranceController;
use App\Http\Controllers\EntretienController;
use App\Http\Controllers\VisiteTechniqueController;
// variantes mentionnées dans tes routes :
use App\Http\Controllers\EntretiensController;
use App\Http\Controllers\VisitesTechniquesController;
// utilisé pour /total-clients-admins
use App\Http\Controllers\UserController;

// ------------------- guest routes --------------------------------------- //
Route::get('/', function () {
    $cars = \App\Models\Car::take(6)->where('status', 'available')->get();
    return view('home', compact('cars'));
})->name('home');

Route::get('/cars', [clientCarController::class, 'index'])->name('cars');

Route::get('location', fn () => view('location'))->name('location');
Route::get('contact_us', fn () => view('contact_us'))->name('contact_us');

Route::get('admin/login', [LoginAdminController::class, 'showLoginForm'])->name('admin.login');
Route::post('admin/login', [LoginAdminController::class, 'login'])->name('admin.login.submit');
Route::redirect('/admin', 'admin/login');

Route::get('/privacy_policy', fn () => view('Privacy_Policy'))->name('privacy_policy');
Route::get('/terms_conditions', fn () => view('Terms_Conditions'))->name('terms_conditions');

// -------------------------------------------------------------------------//


// ------------------- admin routes --------------------------------------- //
Route::prefix('admin')->middleware('admin')->group(function () {
    Route::get('/dashboard', adminDashboardController::class)->name('adminDashboard');

    Route::get('/formulaire/{id}', [adminDashboardController::class, 'afficherFormulaire'])->name('admin.formulaire');

    Route::resource('cars', CarController::class);

    Route::get('/client-details/{id}', [ReservationController::class, 'showClientDetails'])->name('admin.client.details');

    Route::get('/users', function () {
        $admins = \App\Models\User::where('role', 'admin')->get();
        $clients = \App\Models\User::where('role', 'client')->paginate(5);
        return view('admin.users', compact('admins', 'clients'));
    })->name('users');

    Route::get('/updatePayment/{reservation}', [ReservationController::class, 'editPayment'])->name('editPayment');
    Route::put('/updatePayment/{reservation}', [ReservationController::class, 'updatePayment'])->name('updatePayment');

    Route::get('/updateReservation/{reservation}', [ReservationController::class, 'editStatus'])->name('editStatus');
    Route::put('/updateReservation/{reservation}', [ReservationController::class, 'updateStatus'])->name('updateStatus');

    Route::get('/addAdmin', [usersController::class, 'create'])->name('addAdmin');
    Route::post('/addAdmin', [addNewAdminController::class, 'register'])->name('addNewAdmin');

    Route::get('/userDetails/{user}', [usersController::class, 'show'])->name('userDetails');
    Route::post('/admin/search', [CarController::class, 'search'])->name('car.search');

    Route::get('/active-departures', [adminDashboardController::class, 'activeDepartures'])->name('admin.active_departures');
});

Route::get('/reservation/{id}/generate-pdf', [ReservationController::class, 'generatePDF'])->name('reservation.generatePDF');
Route::put('/reservation/{reservation}/update-payment', [PaymentController::class, 'updatePayment'])->name('reservation.updatePayment');

Route::get('/api/reserved-dates', [ReservationController::class, 'getReservedDates'])->name('api.reserved-dates');

// --------------------------------------------------------------------------//


// ------------------- client routes --------------------------------------- //
Route::get('/users/cin/{cin}', [ClientController::class, 'showClientByCIN'])->name('users.byCIN');
Route::get('/users', [ClientController::class, 'indexclient'])->name('users');

Route::get('/clients', [ClientController::class, 'indexclient'])->name('clients.list'); // renommé pour éviter conflit
Route::delete('/client/{id}', [ClientController::class, 'deleteUser'])->name('deleteUser');

// ✅ UNE SEULE route login (optionnel car_id)
Route::post('/login/{car_id?}', [LoginController::class, 'login'])->name('login');

// Entrée CIN
Route::get('/cin/{car_id}', [LoginController::class, 'enterCin'])->name('cin');
Route::post('/cin/{car_id}', [LoginController::class, 'enterCin'])->name('cin.post');
Route::post('/cin/login/{car_id}', [LoginController::class, 'login'])->name('cin.login');

Route::put('reservation/update/{reservation}', [ReservationController::class, 'update'])->name('reservation.update');

Route::prefix('reservations')->group(function () {

    // Facture
    Route::get('invoice/{reservation}', [invoiceController::class, 'invoice'])->name('invoice');

    // Formulaire de création d'une réservation pour une voiture spécifique
    Route::get('/create/{car_id}', [ReservationController::class, 'create'])->name('reservations.create');

    // Liste côté client (si utilisée)
    Route::get('/reservations', [ReservationController::class, 'index'])->name('clientReservation');

    // Paiement
    Route::get('/payment/edit/{reservation}', [ReservationController::class, 'editPayment'])->name('reservations.editPayment');
    Route::post('/payment/update/{reservation}', [ReservationController::class, 'updatePayment'])->name('reservations.updatePayment');

    // Statut
    Route::get('/status/edit/{reservation}', [ReservationController::class, 'editStatus'])->name('reservations.editStatus');
    Route::post('/status/update/{reservation}', [ReservationController::class, 'updateStatus'])->name('reservations.updateStatus');

    // Détails / Edition / Suppression
    Route::get('/show/{reservation}', [ReservationController::class, 'show'])->name('reservations.show');
    Route::get('/edit/{reservation}', [ReservationController::class, 'edit'])->name('reservations.edit');
    Route::delete('/destroy/{reservation}', [ReservationController::class, 'destroy'])->name('reservations.destroy');

    // 🔁 Toujours rediriger vers le bon formulaire de création
    Route::get('car/reservation/{car}', function (\App\Models\Car $car) {
        return redirect()->route('reservations.create', ['car_id' => $car->id]);
    })->name('car.reservation');

    // Enregistrer une réservation
    Route::post('/reservation/{car_id}', [ReservationController::class, 'store'])->name('reservation.store');
});

// Endpoints d'aide réservation
Route::get('/cars/{car_id}/reserved-dates', [ReservationController::class, 'getReservedDates'])->name('cars.reservedDates');
Route::get('/api/check-availability', [ReservationController::class, 'checkAvailability'])->name('api.check-availability');

// Recherche / filtres voitures
Route::get('/car-search', [CarController::class, 'filterCars'])->name('carSearch');
Route::get('/cars/filter', [CarController::class, 'filterByMatricule'])->name('cars.filter');

// ✅ Garde UNE SEULE route "available"
Route::get('/cars/available', [CarController::class, 'availableCars'])->name('cars.available');

// Alias "reserve" vers le même écran de création
Route::get('/car/{id}/reserve', function ($id) {
    return redirect()->route('reservations.create', ['car_id' => $id]);
})->name('car.reserve');

// Autres utilitaires
Route::get('/search-cars', [CarController::class, 'searchCars'])->name('cars.search');

Route::get('/clients/search', [ClientController::class, 'searchClients'])->name('clients.search');

Auth::routes();

Route::get('/check-driver', [DriverController::class, 'check'])->name('check-driver');

Route::get('/check-in', function () {
    $cin = request('cin');
    $driver = \Illuminate\Support\Facades\DB::table('conducteurs')->where('cin', $cin)->first();
    return response()->json($driver);
});

Route::get('/formulaire', [ReservationController::class, 'showForm'])->name('formulaire');
Route::post('/formulaire', [ReservationController::class, 'handleCIN'])->name('formulaire.post');
Route::get('/check-cin/{cin}', [ReservationController::class, 'checkCin'])->name('checkCin');

Route::post('/reservation/toggle-status/{id}', [ReservationController::class, 'toggleStatus'])->name('reservation.toggle-status');

// (⚠️ supprimé le doublon statique "admin.client.details")

Route::put('/admin/formulaire/{id}', [ReservationController::class, 'update'])->name('admin.formulaire');

// Contrat côté admin (même contrôleur utilisé plus haut)
Route::get('/admin/contrat/{id}', [adminDashboardController::class, 'showContrat'])->name('reservation.showContrat');

// Clients CRUD
Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
Route::get('/clients/{client}', [ClientController::class, 'show'])->name('clients.show');
Route::get('clients/{client}/edit', [ClientController::class, 'edit'])->name('clients.edit');
Route::put('clients/{client}', [ClientController::class, 'update'])->name('clients.update');

// Prix réservation
Route::post('/reservations/{reservation}/update-price', [ReservationController::class, 'updatePrice'])
    ->name('reservations.update-price')
    ->middleware('auth');

Route::put('/admin/formulaire/{id}', [adminDashboardController::class, 'update'])->name('admin.formulaire.update');
Route::put('/admin/reservation/{id}', [ReservationController::class, 'update'])->name('admin.update');

// API diverses
Route::get('/reservations/{carId}/active', [ReservationController::class, 'getActiveReservations'])->name('reservations.active');
Route::get('/admin/reservations-depart', function (Request $request) {
    $date = $request->query('date'); // format : YYYY-MM-DD
    return \App\Models\Reservation::whereDate('start_date', $date)->with('voiture')->get();
})->name('admin.reservations-depart');

Route::get('/cars/{car}', [CarController::class, 'displayCarDetails'])->name('cars.details');

// Entités : assurances / entretiens / visites techniques
Route::post('/assurances', [AssuranceController::class, 'store'])->name('assurances.store');
Route::post('/entretiens', [EntretienController::class, 'store'])->name('entretiens.store');
Route::post('/visites-techniques', [VisiteTechniqueController::class, 'store'])->name('visites-techniques.store');

Route::get('assurances/create/{car}', [AssuranceController::class, 'create'])->name('assurances.create');
Route::get('entretiens/create/{car}', [EntretiensController::class, 'create'])->name('entretiens.create');
Route::get('visites-techniques/create/{car}', [VisitesTechniquesController::class, 'create'])->name('visites-techniques.create');

Route::resource('entretiens', EntretienController::class)->except(['index', 'show']);
Route::resource('visites-techniques', VisiteTechniqueController::class)->except(['index', 'show']);
Route::resource('assurances', AssuranceController::class);

Route::delete('/reservation/{id}', [ReservationController::class, 'destroy'])->name('reservation.destroy');

Route::get('/voiture/{id}', [CarController::class, 'viewCar'])->name('admin.voiture');

Route::get('/reservations/actives', [ReservationController::class, 'actives'])->name('reservations.actives');

Route::put('/cars/{id}/edit', [CarController::class, 'editCar'])->name('cars.editCar');

Route::post('/reservation/prolong/{id}', [ReservationController::class, 'prolong'])->name('reservation.prolong');

Route::post('/clients/{id}/toggle-block', [ClientController::class, 'toggleBlock'])->name('clients.toggle-block');

Route::get('/verify-code', [ReservationController::class, 'verifyCode'])->name('verify.code');
Route::post('/reservation/verifier', [ReservationController::class, 'verifierCode'])->name('reservation.verifier');

Route::get('/reservation/{id}', [ReservationController::class, 'show'])->name('reservation.show');

Route::get('/admin/reservations/impayees', [adminDashboardController::class, 'reservationsImpayees'])->name('admin.reservationsImpayees');

Route::get('/cars/{id}/radar', [CarController::class, 'Radar'])->name('cars.radar');
Route::get('/radars', [RadarController::class, 'show'])->name('admin.radar');
Route::post('/cars/radars', [RadarController::class, 'store'])->name('cars.radars.store');
Route::get('/radars/create', [RadarController::class, 'create'])->name('radars.create');
Route::get('/radars', [RadarController::class, 'index'])->name('cars.radar.index');
Route::put('/radars/{id}', [RadarController::class, 'update'])->name('radars.update');

Route::get('/total-clients-admins', [UserController::class, 'totalClientsAdmins'])->name('total-clients-admins');

Route::get('/radars/cars-by-date', [RadarController::class, 'getCarsByDate'])->name('radars.cars-by-date');

Route::get('/noname', [NonameController::class, 'show'])->name('noname');

Route::get('/voitures/dispo', fn () => view('admin.cardi'))->name('voitures.dispo');

Route::get('/admin/clients', [ClientController::class, 'index'])->name('clients.index');
Route::get('/clients/details/{id}', [ClientController::class, 'detailsClients'])->name('clients.details');

Route::get('/admin/calendrier/{car}', [CarController::class, 'showCalendar'])->name('admin.calendrier');

Route::get('/thankyou/{reservation}', [ReservationController::class, 'thankyou'])->name('thankyou');

Route::get('/about', fn () => view('about'));
Route::get('/contact', fn () => view('contact'));

Route::get('/car-list', function () {
    $cars = \App\Models\Car::paginate(12);
    return view('car-list', compact('cars'));
})->name('car-list');
