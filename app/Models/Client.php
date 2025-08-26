<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    use HasFactory;

    // Table "clients" par défaut -> pas besoin de $table si le nom est standard

    /**
     * Colonnes autorisées (mass assignment).
     * Garde les champs *_conducteur car ton ReservationController les remplit
     * quand tu crées / mets à jour le 2ᵉ conducteur dans la table clients.
     */
    protected $fillable = [
        // Identité principale
        'first_name',
        'last_name',
        'identity_number',
        'driver_license_number',
        'address',
        'nationality',
        'mobile_number',
        'identity_date',
        'license_date',
        'date_of_birth',
        'place_of_birth',
        'gallery',            // JSON (chemins relatifs)
        'is_blocked',

        // Champs utilisés quand tu enregistres le 2ᵉ conducteur comme "Client"
        'first_name_conducteur',
        'last_name_conducteur',
        'identity_number_conducteur',
        'driver_license_number_conducteur',
        'address_conducteur',
        'nationality_conducteur',
        'mobile_number_conducteur',
        'identity_date_conducteur',
        'license_date_conducteur',
        'date_of_birth_conducteur',
        'place_of_birth_conducteur',
        'gallery_conducteur', // JSON (chemins relatifs)
    ];

    /**
     * Casts — les dates en objets Carbon, JSON en array, flags en booléen.
     * (Ne cast PAS d'heures TIME ici.)
     */
    protected $casts = [
        // dates principales
        'date_of_birth'   => 'date',
        'identity_date'   => 'date',
        'license_date'    => 'date',

        // dates 2ᵉ conducteur
        'date_of_birth_conducteur'  => 'date',
        'identity_date_conducteur'  => 'date',
        'license_date_conducteur'   => 'date',

        // JSON
        'gallery'            => 'array',
        'gallery_conducteur' => 'array',

        // flags
        'is_blocked' => 'boolean',
    ];

    /* ===========================
     |         Relations
     =========================== */

    /**
     * Si ta table reservations possède une colonne client_id (recommandé),
     * utilise plutôt cette relation :
     */
    public function reservations()
    {
        return $this->hasMany(Reservation::class, 'client_id');
    }

    /**
     * Fallback si tu relies encore via le CIN (identity_number).
     * (Eloquent va faire: reservations.identity_number == clients.identity_number)
     */
    public function reservationsByCIN()
    {
        return $this->hasMany(Reservation::class, 'identity_number', 'identity_number');
    }

    /* ===========================
     |        Helpers
     =========================== */

    // Liens publics pour la galerie principale
    public function getGalleryLinksAttribute(): array
    {
        if (is_array($this->gallery) && count($this->gallery) > 0) {
            return array_map(fn ($path) => asset('storage/' . ltrim($path, '/')), $this->gallery);
        }
        return [];
    }

    // Liens publics pour la galerie du 2ᵉ conducteur (si utilisée)
    public function getGalleryConducteurLinksAttribute(): array
    {
        if (is_array($this->gallery_conducteur) && count($this->gallery_conducteur) > 0) {
            return array_map(fn ($path) => asset('storage/' . ltrim($path, '/')), $this->gallery_conducteur);
        }
        return [];
    }

    /**
     * Résumé client + stats réservations.
     * (Garde ta méthode mais sans logique de vue ici.)
     */
    public function getClientWithReservationAndContractCounts(): array
    {
        $data = $this->only($this->fillable);

        // Si tu utilises client_id => privilégie $this->reservations()
        $reservationsQuery = $this->reservations()->exists()
            ? $this->reservations()
            : $this->reservationsByCIN();

        $data['reservations_count'] = $reservationsQuery->count();
        $data['contracts_count']    = $reservationsQuery->where('payment_status', 'payed')->count();
        $data['reservations']       = $reservationsQuery->with('car')->get();

        return $data;
    }

    /* ===========================
     |  À NE PAS FAIRE DANS UN MODEL
     =========================== */
    // La méthode dashboard() ne doit pas être dans un modèle (M de MVC).
    // Fais ça dans un Controller :
    //
    // public function dashboard()
    // {
    //     $clients = Client::all();
    //     return view('admin.dashboard', compact('clients'));
    // }
}
