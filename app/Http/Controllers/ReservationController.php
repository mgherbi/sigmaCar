<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Car;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReservationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create($car_id)
    {
        try {
            // 1) Charger la voiture
            $car = Car::find($car_id);
            if (!$car) {
                return redirect()->route('cars')->with('error', 'Voiture introuvable.');
            }

            // 2) CIN + dates/horaires depuis la session (posés par LoginController)
            $identityNumber = session('identity_number', null);

            $startRaw      = session('start_date');
            $endRaw        = session('end_date');
            $delivery_time = session('delivery_time');
            $return_time   = session('return_time');

            // Normaliser les dates en Y-m-d pour l'UI
            $start_date = $startRaw ? Carbon::parse(str_replace('/', '-', $startRaw))->format('Y-m-d') : null;
            $end_date   = $endRaw   ? Carbon::parse(str_replace('/', '-', $endRaw))->format('Y-m-d')   : null;

            // 3) Pré-remplissage: chercher le client par CIN (s’il existe)
            $client = null;
            if ($identityNumber) {
                $client = Client::where('identity_number', $identityNumber)->first();
            }

            // 4) Générer la liste de jours déjà réservés pour CETTE voiture
            $reservations = Reservation::where('car_id', $car->id)
                ->select('start_date', 'end_date', 'delivery_time', 'return_time')
                ->get();

            $reservedDates = [];
            foreach ($reservations as $r) {
                $period = new \DatePeriod(
                    new \DateTime($r->start_date),
                    new \DateInterval('P1D'),
                    (new \DateTime($r->end_date))->modify('+1 day') // inclure end_date
                );
                foreach ($period as $d) {
                    $reservedDates[] = $d->format('Y-m-d');
                }
            }
            $reservedDates = array_values(array_unique($reservedDates));

            // 5) Toujours retourner le formulaire de création (et PAS la vue d’édition)
            return view('reservation.create', compact(
                'car',
                'client',
                'identityNumber',
                'reservedDates',
                'start_date',
                'end_date',
                'delivery_time',
                'return_time'
            ));
        } catch (\Exception $e) {
            return redirect()->route('home')->with('error', 'Une erreur est survenue. Veuillez réessayer plus tard.');
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, $car_id)
    {
        return \DB::transaction(function () use ($request, $car_id) {

            // 1) Vérifier la voiture
            $car = \App\Models\Car::findOrFail($car_id);

            // 2) Valider l'input
            $validated = $request->validate([
                // Conducteur principal (obligatoire)
                'first_name'            => 'required|string|max:255',
                'last_name'             => 'required|string|max:255',
                'date_of_birth'         => 'required|date',
                'place_of_birth'        => 'required|string|max:255',
                'nationality'           => 'required|string|max:255',
                'identity_number'       => 'required|string|max:255',
                'identity_date'         => 'required|date',
                'driver_license_number' => 'required|string|max:255',
                'license_date'          => 'required|date',
                'address'               => 'required|string|max:255',
                'mobile_number'         => 'required|string|max:255',
                'gallery'               => 'nullable|array|min:0',
                'gallery.*'             => 'image|mimes:jpeg,png,jpg,gif,svg|max:10240',

                // Réservation (obligatoire)
                'start_date'   => 'required|date|after_or_equal:today',
                'end_date'     => 'required|date|after_or_equal:start_date',
                'delivery_time'=> 'required|date_format:H:i',
                'return_time'  => 'required|date_format:H:i',
                'garantie'     => 'required|numeric|min:0',

                // Options (facultatif)
                'numero_vol'     => 'nullable|string|max:255',
                'avec_chauffeur' => 'nullable|boolean',
                'siege_bebe'     => 'nullable|boolean',
                'code'           => 'nullable|string|max:255',

                // Conducteur secondaire (facultatif)
                'first_name_conducteur'            => 'nullable|string|max:255',
                'last_name_conducteur'             => 'nullable|string|max:255',
                'date_of_birth_conducteur'         => 'nullable|date',
                'place_of_birth_conducteur'        => 'nullable|string|max:255',
                'nationality_conducteur'           => 'nullable|string|max:255',
                'identity_number_conducteur'       => 'nullable|string|max:255',
                'identity_date_conducteur'         => 'nullable|date',
                'driver_license_number_conducteur' => 'nullable|string|max:255',
                'license_date_conducteur'          => 'nullable|date',
                'address_conducteur'               => 'nullable|string|max:255',
                'mobile_number_conducteur'         => 'nullable|string|max:255',
                'gallery_conducteur'               => 'nullable|array',
                'gallery_conducteur.*'             => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:5120',
            ]);
            if (!isset($validated['mobile_number']) || $validated['mobile_number'] === null) {
                return back()
                    ->withErrors(['mobile_number' => 'Le numéro de téléphone est manquant. Vérifie name="mobile_number" et que le champ est bien dans le <form>.'])
                    ->withInput();
            }

            // 3) Normaliser dates
            $startDate     = \Carbon\Carbon::parse($request->start_date);
            $endDate       = \Carbon\Carbon::parse($request->end_date);
            $deliveryTime  = $request->delivery_time;
            $returnTime    = $request->return_time;

            // Combiner date + heure pour test de chevauchement précis
            $startDT = \Carbon\Carbon::parse($startDate->format('Y-m-d') . ' ' . $deliveryTime);
            $endDT   = \Carbon\Carbon::parse($endDate->format('Y-m-d') . ' ' . $returnTime);

            // 4) Empêcher les chevauchements (même voiture)
            $overlapExists = \App\Models\Reservation::where('car_id', $car->id)
                ->where('status', '!=', 'cancelled')
                ->whereRaw('(TIMESTAMP(start_date, delivery_time) < ?) AND (TIMESTAMP(end_date, return_time) > ?)', [
                    $endDT, $startDT
                ])
                ->exists();

            if ($overlapExists) {
                return back()
                    ->withErrors(['dates' => 'Cette voiture est déjà réservée dans l’intervalle choisi.'])
                    ->withInput();
            }

            // 5) Calcul prix
            $days = max(1, $startDate->diffInDays($endDate) ?: 1);
            $daily = (float) $car->price_per_day;
            if (isset($car->reduce)) {
                $daily = $daily * (1 - ($car->reduce / 100));
            }
            $totalPrice = round($days * $daily, 2);

            // 6) Créer la réservation (en mémoire d’abord)
            $reservation = new \App\Models\Reservation([
                'car_id'                => $car->id,
                'first_name'            => $validated['first_name'],
                'last_name'             => $validated['last_name'],
                'date_of_birth'         => \Carbon\Carbon::parse(str_replace('/', '-', $validated['date_of_birth']))->format('Y-m-d'),
                'place_of_birth'        => $validated['place_of_birth'],
                'nationality'           => $validated['nationality'],
                'identity_number'       => $validated['identity_number'],
                'identity_date'         => \Carbon\Carbon::parse(str_replace('/', '-', $validated['identity_date']))->format('Y-m-d'),
                'driver_license_number' => $validated['driver_license_number'],
                'license_date'          => \Carbon\Carbon::parse(str_replace('/', '-', $validated['license_date']))->format('Y-m-d'),
                'address'               => $validated['address'],
                'mobile_number'         => $validated['mobile_number'], // <- clé !

                // réservation
                'start_date'    => $startDate->format('Y-m-d'),
            'end_date'      => $endDate->format('Y-m-d'),
            'delivery_time' => $deliveryTime,
            'return_time'   => $returnTime,
            'garantie'      => $validated['garantie'],
            'days'          => $days,
            'price_per_day' => $car->price_per_day,
            'total_price'   => $totalPrice,
            'status'        => 'active',
            'payment_method'=> 'on_site',
            'payment_status'=> 'pending',

            'numero_vol'     => $validated['numero_vol'] ?? null,
            'avec_chauffeur' => $request->boolean('avec_chauffeur'),
            'siege_bebe'     => $request->boolean('siege_bebe'),
            'code'           => $validated['code'] ?? null,
            ]);

            // Galerie conducteur principal
            $galleryPaths = [];
            if ($request->hasFile('gallery')) {
                $galleryPaths = array_map(function ($file) {
                    return $file->store('reservations/gallery', 'public');
                }, $request->file('gallery'));
                $reservation->gallery = json_encode($galleryPaths);
            }

            // 7) Upsert Client (table clients)
            $client = \App\Models\Client::updateOrCreate(
                ['identity_number' => $validated['identity_number']],
                [
                    'first_name'            => $validated['first_name'],
                    'last_name'             => $validated['last_name'],
                    'date_of_birth'         => \Carbon\Carbon::parse(str_replace('/', '-', $validated['date_of_birth']))->format('Y-m-d'),
                    'place_of_birth'        => $validated['place_of_birth'],
                    'nationality'           => $validated['nationality'],
                    'identity_number'       => $validated['identity_number'],
                    'identity_date'         => \Carbon\Carbon::parse(str_replace('/', '-', $validated['identity_date']))->format('Y-m-d'),
                    'driver_license_number' => $validated['driver_license_number'],
                    'license_date'          => \Carbon\Carbon::parse(str_replace('/', '-', $validated['license_date']))->format('Y-m-d'),
                    'address'               => $validated['address'],
                    'mobile_number'         => $validated['mobile_number'], // <- clé !
    
                    'gallery'       => !empty($galleryPaths) ? json_encode($galleryPaths) : null,
                    'is_blocked'    => (bool) $request->boolean('is_blocked'),
                    'numero_vol'    => $validated['numero_vol'] ?? null,
                    'avec_chauffeur'=> $request->boolean('avec_chauffeur'),
                    'siege_bebe'    => $request->boolean('siege_bebe'),
                ]
            );
            // 8) Conducteur secondaire (facultatif)
            if ($request->filled('first_name_conducteur') && $request->filled('identity_number_conducteur')) {

                $gallery2Paths = [];
                if ($request->hasFile('gallery_conducteur')) {
                    $gallery2Paths = array_map(function ($file) {
                        return $file->store('reservations/gallery', 'public');
                    }, $request->file('gallery_conducteur'));
                    $reservation->gallery_conducteur = json_encode($gallery2Paths);
                }

                $clientSecondaire = \App\Models\Client::updateOrCreate(
                    ['identity_number' => $request->identity_number_conducteur],
                    [
                        'first_name'            => $request->first_name_conducteur,
                        'last_name'             => $request->last_name_conducteur,
                        'date_of_birth'         => $request->date_of_birth_conducteur ? \Carbon\Carbon::parse($request->date_of_birth_conducteur)->format('Y-m-d') : null,
                        'place_of_birth'        => $request->place_of_birth_conducteur,
                        'nationality'           => $request->nationality_conducteur,
                        'identity_number'       => $request->identity_number_conducteur,
                        'identity_date'         => $request->identity_date_conducteur ? \Carbon\Carbon::parse($request->identity_date_conducteur)->format('Y-m-d') : null,
                        'driver_license_number' => $request->driver_license_number_conducteur,
                        'license_date'          => $request->license_date_conducteur ? \Carbon\Carbon::parse($request->license_date_conducteur)->format('Y-m-d') : null,
                        'address'               => $request->address_conducteur,
                        'mobile_number'         => $request->mobile_number_conducteur,
                        'gallery_conducteur'    => !empty($gallery2Paths) ? json_encode($gallery2Paths) : null,
                    ]
                );

                // Lier dans la réservation
                $reservation->fill([
                    'first_name_conducteur'            => $clientSecondaire->first_name,
                    'last_name_conducteur'             => $clientSecondaire->last_name,
                    'identity_number_conducteur'       => $clientSecondaire->identity_number,
                    'driver_license_number_conducteur' => $clientSecondaire->driver_license_number,
                    'address_conducteur'               => $clientSecondaire->address,
                    'nationality_conducteur'           => $clientSecondaire->nationality,
                    'mobile_number_conducteur'         => $clientSecondaire->mobile_number,
                    'identity_date_conducteur'         => $clientSecondaire->identity_date,
                    'license_date_conducteur'          => $clientSecondaire->license_date,
                    'date_of_birth_conducteur'         => $clientSecondaire->date_of_birth,
                    'place_of_birth_conducteur'        => $clientSecondaire->place_of_birth,
                ]);
            }

            // 9) Sauvegarde
            $reservation->save();

            return redirect()
                ->route('home')
                ->with('success', 'Réservation créée avec succès !')
                ->with('success_reservation', [
                    'car'        => $car->brand . ' ' . $car->model,
                    'start_date' => $startDate->format('Y-m-d'),
                    'end_date'   => $endDate->format('Y-m-d'),
                    'total_price'=> number_format($totalPrice, 2, '.', ''),
                    'code'       => $request->input('code'),
                ]);
        });
    }

    public function getReservedDates(Request $request)
    {
        $carId = $request->query('car_id');

        $reservations = Reservation::where('car_id', $carId)
            ->select('start_date', 'end_date')
            ->get();

        $reservedDates = [];

        foreach ($reservations as $reservation) {
            $period = new \DatePeriod(
                new \DateTime($reservation->start_date),
                new \DateInterval('P1D'),
                (new \DateTime($reservation->end_date))->modify('+1 day')
            );

            foreach ($period as $date) {
                $reservedDates[] = $date->format('Y-m-d');
            }
        }

        return response()->json(array_values(array_unique($reservedDates)));
    }

    public function checkAvailability(Request $request)
    {
        $carId        = $request->input('car_id');
        $startDate    = $request->input('start_date');
        $endDate      = $request->input('end_date');
        $deliveryTime = $request->input('delivery_time');
        $returnTime   = $request->input('return_time');

        $reservations = Reservation::where('car_id', $carId)
            ->orderBy('start_date')
            ->get();

        foreach ($reservations as $reservation) {
            $existingStart = new \DateTime($reservation->start_date . ' ' . $reservation->delivery_time);
            $existingEnd   = new \DateTime($reservation->end_date . ' ' . $reservation->return_time);
            $newStart      = new \DateTime($startDate . ' ' . $deliveryTime);
            $newEnd        = new \DateTime($endDate . ' ' . $returnTime);

            if ($newStart < $existingEnd && $newEnd > $existingStart) {
                return response()->json([
                    'available' => false,
                    'next_available_datetime' => $existingEnd->format('Y-m-d H:i:s'),
                ]);
            }
        }

        return response()->json(['available' => true]);
    }

    public function generatePDF($id)
    {
        $reservation = Reservation::findOrFail($id);
        $car = $reservation->car;

        $html = mb_convert_encoding(view('pdf-reservation', compact('reservation','car'))->render(), 'HTML-ENTITIES', 'UTF-8');

        $pdf = app('dompdf.wrapper');
        $pdf->setPaper('A4', 'portrait');
        $pdf->getDomPDF()->set_option('isHtml5ParserEnabled', true);
        $pdf->getDomPDF()->set_option('isPhpEnabled', true);
        $pdf->loadHTML($html);

        return $pdf->download('contrat_reservation_' . $reservation->id . '.pdf');
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $reservation = Reservation::findOrFail($id);
        return view('reservation.show', compact('reservation'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Reservation $reservation)
    {
        //
    }

    // Edit and Update Payment status
    public function editPayment(Reservation $reservation)
    {
        $reservation = Reservation::find($reservation->id);
        return view('admin.updatePayment', compact('reservation'));
    }

    public function updatePayment(Request $request, $reservationId)
    {
        $request->validate([
            'payment_method' => 'required|string',
            'payment_status' => 'required|string',
            'amount_paid'    => 'required|numeric|min:0',
        ]);

        $reservation = Reservation::findOrFail($reservationId);

        if ($reservation->payment_status == 'payed') {
            return redirect()->route('adminDashboard')->with('error', 'Le paiement est déjà entièrement effectué.');
        }

        $reservation->amount_paid += $request->input('amount_paid');

        if ($reservation->amount_paid >= $reservation->total_price) {
            $reservation->payment_status = 'payed';
        } elseif ($reservation->amount_paid > 0) {
            $reservation->payment_status = 'Partiellement payé';
        } else {
            $reservation->payment_status = 'not_paid';
        }

        $reservation->payment_method = $request->input('payment_method');
        $reservation->save();

        return redirect()->route('adminDashboard')->with('success', 'Paiement mis à jour avec succès.');
    }

    // Edit and Update Reservation Status
    public function editStatus(Reservation $reservation)
    {
        $reservation = Reservation::find($reservation->id);
        return view('admin.updateStatus', compact('reservation'));
    }

    public function updateStatus(Reservation $reservation, Request $request)
    {
        $reservation = Reservation::find($reservation->id);
        $reservation->status = $request->status;
        $car = $reservation->car;
        if ($request->status == 'inactive') {
            $car->status = 'available';
            $car->save();
        }
        $reservation->save();
        return redirect()->route('adminDashboard');
    }

    public function prolong(Request $request, $id)
    {
        $reservation = Reservation::findOrFail($id);

        $reservation->start_date    = $request->start_date;
        $reservation->delivery_time = $request->start_time; // heure début
        $reservation->end_date      = $request->end_date;
        $reservation->return_time   = $request->end_time;   // heure fin
        $reservation->status        = $request->status;
        $reservation->save();

        return response()->json(['success' => true]);
    }

    public function toggleStatus(Request $request, $id)
    {
        $reservation = Reservation::findOrFail($id);
        $newStatus = strtolower(trim($request->input('status')));

        $statusFlow = ['pré-réservé', 'reserve', 'active', 'clôturé', 'prolongé'];
        if (!in_array($newStatus, $statusFlow)) {
            return response()->json([
                'success' => false,
                'message' => 'Statut invalide.',
            ]);
        }

        if ($reservation->status === 'clôturé') {
            return response()->json([
                'success' => false,
                'message' => 'La réservation est clôturée et ne peut plus être modifiée.',
            ]);
        }

        if ($newStatus === 'prolongé') {
            $newEndDate   = $request->input('end_date');
            $newReturnTime= $request->input('return_time');
            if ($newEndDate && $newReturnTime) {
                $reservation->end_date   = $newEndDate;
                $reservation->return_time= $newReturnTime;
            }
        }

        $reservation->status = $newStatus;
        $reservation->save();

        $car = $reservation->car;
        $car->status = ($newStatus === 'active' || $newStatus === 'reserve') ? 'reserved' : 'available';
        $car->save();

        return response()->json([
            'success' => true,
            'newStatus' => $newStatus,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $reservation = Reservation::find($id);
        if (!$reservation) {
            return response()->json(['success' => false, 'message' => 'Réservation introuvable.']);
        }

        $reservation->delete();
        return response()->json(['success' => true]);
    }

    public function getDriverData(Request $request)
    {
        $cin = $request->query('cin');

        $driver = \App\Models\Driver::where('cin', $cin)->first();

        if ($driver) {
            return response()->json([
                'success' => true,
                'data' => $driver
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Conducteur non trouvé'
            ]);
        }
    }

    public function check(Request $request)
    {
        $cin = $request->query('cin');
        $driver = DB::table('conducteurs')->where('cin', $cin)->first();
        return response()->json($driver);
    }

    public function showForm(Request $request)
    {
        return view('formulaire', ['data' => null]);
    }

    public function handleCIN(Request $request)
    {
        $cin = $request->input('cin');
        $reservation = Reservation::where('cin', $cin)->first();
        return view('formulaire', ['data' => $reservation]);
    }

    public function checkCin($cin)
    {
        try {
            $client = Reservation::where('identity_number', $cin)->first();

            if ($client) {
                return response()->json([
                    'success' => true,
                    'client' => $client
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Client non trouvé'
                ]);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'first_name'                    => 'required|string|max:255',
            'last_name'                     => 'required|string|max:255',
            'identity_number'               => 'nullable|string|max:255',
            'mobile_number'                 => 'nullable|string|max:255',
            'first_name_conducteur'         => 'nullable|string|max:255',
            'last_name_conducteur'          => 'nullable|string|max:255',
            'identity_number_conducteur'    => 'nullable|string|max:255',
            'mobile_number_conducteur'      => 'nullable|string|max:255',
            'start_date'                    => 'required|date',
            'end_date'                      => 'required|date|after:start_date',
            'payment_method'                => 'required|string|max:255',
            'payment_status'                => 'required|string|max:255',
            'status'                        => 'required|string|max:255',
            'gearbox_type'                  => 'required|string|in:Automatique,Manuelle',
            'pickup_location'               => 'required|string|max:255',
            'return_location'               => 'required|string|max:255',
            'garantie'                      => 'required|numeric|min:0',
        ]);

        if (strtolower(trim($validated['status'])) === 'clôturé') {
            $validated['garantie'] = 0;
        }

        $reservation = Reservation::findOrFail($id);
        $reservation->update($validated);

        if ($reservation->car) {
            $reservation->car->update([
                'gearbox_type'   => $validated['gearbox_type'],
                'pickup_location'=> $validated['pickup_location'],
                'return_location'=> $validated['return_location'],
            ]);
        }

        return redirect()->route('adminDashboard')->with('success', '');
    }

    public function showClientDetails($reservationId)
    {
        $reservation = Reservation::with([
            'user',
            'car',
            'secondDriver'
        ])->findOrFail($reservationId);

        $reservations = Reservation::where('user_id', $reservation->user_id)
                                  ->with('car')
                                  ->get();

        return view('admin.clientDetails', [
            'reservation' => $reservation,
            'user'        => $reservation->user,
            'reservations'=> $reservations,
            'secondDriver'=> $reservation->secondDriver ?? null
        ]);
    }

    public function updateManualPrice(Request $request, $id)
    {
        $validated = $request->validate([
            'manual_price' => 'required|numeric|min:0',
            'total_price'  => 'required|numeric|min:0',
            'days'         => 'required|integer|min:1'
        ]);

        $reservation = Reservation::findOrFail($id);

        if ($reservation->payment_status === 'payed') {
            return response()->json([
                'success' => false,
                'message' => 'Impossible de modifier une réservation déjà payée.'
            ], 403);
        }

        $reservation->update([
            'price_type'    => 'manual',
            'price_per_day' => $validated['manual_price'],
            'total_price'   => $validated['total_price'],
            'days'          => $validated['days'],
            'manual_price'  => true
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Prix manuel mis à jour avec succès.',
            'updatedReservation' => $reservation->fresh()
        ]);
    }

    public function updatePrice(Request $request, $reservationId)
    {
        $reservation = Reservation::findOrFail($reservationId);

        $reservation->manual_price = $request->manual_price;
        $reservation->total_price  = $request->total_price;
        $reservation->price_per_day= $request->price_per_day;
        $reservation->days         = $request->days;
        $reservation->save();

        return response()->json(['success' => true]);
    }

    public function activeDepartures()
    {
        $activeDepartures = Reservation::where('status', 'active')
            ->with('car')
            ->orderBy('start_date', 'asc')
            ->get();

        return view('admin.active_departures', ['activeDepartures' => $activeDepartures]);
    }

    public function verifierCode(Request $request)
    {
        $code = $request->input('code');

        $reservation = Reservation::where('code', $code)->first();

        if ($reservation) {
            return redirect()->route('reservation.show', $reservation->id)
                ->with('success', 'Réservation trouvée.');
        } else {
            return back()->with('error', 'Aucune réservation trouvée pour ce code.');
        }
    }

    public function actives(Request $request)
    {
        $query = \App\Models\Reservation::query();

        if ($request->filled('matricule')) {
            $query->whereHas('car', function ($q) use ($request) {
                $q->where('matricule', 'like', '%' . $request->matricule . '%');
            });
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereDate('start_date', $request->start_date)
                  ->whereDate('end_date', $request->end_date);
        } else {
            if ($request->filled('start_date')) {
                $query->whereDate('start_date', $request->start_date);
            }
            if ($request->filled('end_date')) {
                $query->whereDate('end_date', $request->end_date);
            }
        }

        $activeDepartures = $query->get();

        return view('admin.active_departures', ['activeDepartures' => $activeDepartures]);
    }

    public function thankyou(Reservation $reservation)
    {
        return view('thankyou', compact('reservation'));
    }
}
