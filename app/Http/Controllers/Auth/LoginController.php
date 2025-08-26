<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Car;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Support\Facades\Auth;
use App\Models\Client;


class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    // protected $redirectTo = RouteServiceProvider::HOME;

    protected function redirectTo()
    {
        if (Auth::check() && Auth::user()->role == 'admin') {
            return RouteServiceProvider::ADMIN;
        }
        return RouteServiceProvider::HOME;
    }

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }


    public function enterCin($car_id){
        //$car_id = $request->input('car_id');
        //dd($car_id);
        return view('auth.login', ['car_id' => $car_id]);
        
    }

    public function login(Request $request, $car_id = null)
{
    try {
        // 1) Validation CIN
        $request->validate([
            'identity_number' => 'required|string|max:255',
        ]);

        // 2) car_id depuis la route ou le form
        $carId = $car_id ?? $request->input('car_id');
        if (!$carId) {
            return back()->with('error', 'car_id est manquant.');
        }

        // 3) Récupérer la voiture
        $car = Car::find($carId);
        if (!$car) {
            return back()->with('error', 'La voiture spécifiée est introuvable.');
        }

        // 4) Stocker en session pour pré-remplir le formulaire de création
        $identityNumber = trim($request->input('identity_number'));
        session(['identity_number' => $identityNumber]);

        // (Optionnel) ne stocker que les valeurs envoyées (pour ne pas écraser d’anciennes)
        $maybe = [
            'start_date'    => $request->input('start_date'),
            'end_date'      => $request->input('end_date'),
            'delivery_time' => $request->input('delivery_time'),
            'return_time'   => $request->input('return_time'),
        ];
        foreach ($maybe as $key => $value) {
            if (!is_null($value) && $value !== '') {
                session([$key => $value]);
            }
        }

        // 5) Toujours rediriger vers le formulaire de création
        return redirect()->route('reservations.create', ['car_id' => $car->id]);

    } catch (\Exception $e) {
        return back()
            ->withError('Une erreur est survenue. Veuillez réessayer plus tard.')
            ->withInput();
    }
}



    

}
