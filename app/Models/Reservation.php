<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    use HasFactory;

    protected $table = 'reservations';

    protected $fillable = [
        // Liens
        'user_id',
        'car_id',
        'client_id',             // <-- utile si tu lies la résa au client
        'second_driver_id',

        // Conducteur principal
        'first_name',
        'last_name',
        'date_of_birth',
        'place_of_birth',
        'nationality',
        'identity_number',
        'identity_date',
        'driver_license_number',
        'license_date',
        'address',
        'mobile_number',
        'gallery',

        // Réservation
        'start_date',
        'end_date',
        'delivery_time',         // TIME en BDD -> reste string côté PHP
        'return_time',           // idem
        'garantie',
        'days',
        'price_per_day',
        'total_price',
        'status',
        'payment_method',
        'payment_status',
        'amount_paid',

        // Options
        'numero_vol',
        'avec_chauffeur',
        'siege_bebe',
        'code',

        // Prix / tarification
        'manual_price',
        'price_type',

        // 2e conducteur (si stocké à plat sur reservations)
        'first_name_conducteur',
        'last_name_conducteur',
        'date_of_birth_conducteur',
        'place_of_birth_conducteur',
        'nationality_conducteur',
        'identity_number_conducteur',
        'identity_date_conducteur',
        'driver_license_number_conducteur',
        'license_date_conducteur',
        'address_conducteur',
        'mobile_number_conducteur',
        'gallery_conducteur',
    ];

    // Casts propres (évite $dates sur des colonnes TIME)
    protected $casts = [
        // dates YYYY-MM-DD
        'start_date'                   => 'date',
        'end_date'                     => 'date',
        'date_of_birth'                => 'date',
        'identity_date'                => 'date',
        'license_date'                 => 'date',
        'date_of_birth_conducteur'     => 'date',
        'identity_date_conducteur'     => 'date',
        'license_date_conducteur'      => 'date',

        // options
        'avec_chauffeur' => 'boolean',
        'siege_bebe'     => 'boolean',

        // galleries JSON
        'gallery'            => 'array',
        'gallery_conducteur' => 'array',
    ];

    /* ================== Relations ================== */

    public function car()
    {
        return $this->belongsTo(Car::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function secondDriver()
    {
        return $this->belongsTo(Client::class, 'second_driver_id');
    }

    /* ================== Scopes / Accessors ================== */

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    // Lien public vers les images (si gallery contient des paths relatifs)
    public function getGalleryLinksAttribute()
    {
        if ($this->gallery && count($this->gallery) > 0) {
            return array_map(fn ($image) => asset('storage/' . $image), $this->gallery);
        }
        return [];
    }

    /* 
     * NOTE : cette méthode couplée à une vue a plutôt sa place en Controller.
     * Je la laisse si tu l’utilises, mais idéalement déplace-la.
     */
    public function showCarReservations($carId)
    {
        $car = Car::find($carId);
        $activeReservations = Reservation::where('car_id', $car->id)
                                         ->where('status', 'active')
                                         ->get();
        return view('admin.cars', compact('car', 'activeReservations'));
    }
}
