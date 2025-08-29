<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Client;
use App\Models\Reservation;
use Illuminate\Support\Facades\Storage;

class ClientController extends Controller
{
    /* =========================
     |         LISTES
     ========================= */

    public function index()
    {
        // Liste simple
        $clients = Client::all(); // ou ->paginate(10)
        return view('admin.clients', compact('clients'));
    }

    public function indexclient(Request $request)
    {
        // Liste + pagination + possibilité de surligner un client
        $clients = Client::orderBy('created_at', 'desc')->paginate(10);

        // ⚠️ Inutile de json_decode: $client->gallery est déjà un array via $casts (modèle Client)
        $selectedClientId = $request->input('selectedClient');

        return view('admin.users', compact('clients', 'selectedClientId'));
    }

    public function searchClients(Request $request)
    {
        $cin = $request->input('cin');

        $clients = $cin
            ? Client::where('identity_number', 'like', '%'.$cin.'%')->paginate(10)
            : Client::paginate(10);

        // ⚠️ Pas de json_decode ici non plus
        return view('admin.users', compact('clients', 'cin'));
    }

    /* =========================
     |         CRUD
     ========================= */

    public function edit($id)
    {
        $client = Client::findOrFail($id);
        return view('clients.edit', compact('client'));
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'first_name'            => 'required|string|max:255',
            'last_name'             => 'required|string|max:255',
            'date_of_birth'         => 'required|date',
            'place_of_birth'        => 'required|string|max:255',
            'nationality'           => 'required|string|max:255',
            'identity_number'       => 'required|string|max:255|unique:clients,identity_number,'.$id,
            'driver_license_number' => 'required|string|max:255|unique:clients,driver_license_number,'.$id,
            'address'               => 'required|string|max:255',
            'mobile_number'         => 'required|string|max:15',
            'gallery.*'             => 'sometimes|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        $client = Client::findOrFail($id);

        // Met à jour les champs "simples"
        $client->update($request->except('gallery', 'remove_gallery'));

        // Récupère l'état courant de la galerie (déjà un array via casts)
        $imagePaths = is_array($client->gallery) ? $client->gallery : [];

        // Suppression d’images existantes
        if ($request->filled('remove_gallery')) {
            $toRemove = (array) $request->input('remove_gallery');
            foreach ($toRemove as $removePath) {
                Storage::disk('public')->delete($removePath);
                $imagePaths = array_values(array_filter($imagePaths, fn ($p) => $p !== $removePath));
            }
        }

        // Ajout de nouvelles images
        if ($request->hasFile('gallery')) {
            foreach ($request->file('gallery') as $image) {
                $imagePaths[] = $image->store('client_gallery', 'public');
            }
        }

        // Ré-assigne l’array (Eloquent re-sérialisera en JSON)
        if ($request->filled('remove_gallery') || $request->hasFile('gallery')) {
            $client->gallery = $imagePaths;
            $client->save();
        }

        // Redirige vers la liste "users" en mettant le client à surligner
        return redirect()->route('users', ['selectedClient' => $client->id])
                         ->with('success', 'Client mis à jour avec succès');
    }

    public function store(Request $request)
    {
        $client = new Client();

        // Données du client principal
        $client->first_name            = $request->first_name;
        $client->last_name             = $request->last_name;
        $client->identity_number       = $request->identity_number;
        $client->driver_license_number = $request->driver_license_number;
        $client->identity_date         = $request->identity_date;
        $client->license_date          = $request->license_date;
        $client->date_of_birth         = $request->date_of_birth;
        $client->place_of_birth        = $request->place_of_birth;
        $client->nationality           = $request->nationality;
        $client->address               = $request->address;
        $client->mobile_number         = $request->mobile_number;

        // Galerie principale → array
        if ($request->hasFile('gallery')) {
            $images = [];
            foreach ($request->file('gallery') as $image) {
                $images[] = $image->store('client_gallery', 'public');
            }
            $client->gallery = $images; // ✅ tableau (pas json_encode)
        }

        // Données éventuelles du 2ᵉ conducteur stockées AUSSI dans la table clients
        if ($request->filled('first_name_conducteur')) {
            $client->first_name_conducteur            = $request->first_name_conducteur;
            $client->last_name_conducteur             = $request->last_name_conducteur;
            $client->identity_number_conducteur       = $request->identity_number_conducteur;
            $client->driver_license_number_conducteur = $request->driver_license_number_conducteur;
            $client->identity_date_conducteur         = $request->identity_date_conducteur;
            $client->license_date_conducteur          = $request->license_date_conducteur;
            $client->date_of_birth_conducteur         = $request->date_of_birth_conducteur;
            $client->place_of_birth_conducteur        = $request->place_of_birth_conducteur;
            $client->nationality_conducteur           = $request->nationality_conducteur;
            $client->address_conducteur               = $request->address_conducteur;
            $client->mobile_number_conducteur         = $request->mobile_number_conducteur;

            // Galerie du 2ᵉ conducteur → array
            if ($request->hasFile('gallery_conducteur')) {
                $images2 = [];
                foreach ($request->file('gallery_conducteur') as $image) {
                    $images2[] = $image->store('conducteur_gallery', 'public');
                }
                $client->gallery_conducteur = $images2; // ✅ tableau
            }
        }

        $client->save();

        return redirect()->back()->with('success', 'Client enregistré avec conducteur secondaire !');
    }

    public function deleteUser($id)
    {
        try {
            $client = Client::findOrFail($id);
            $client->delete();

            return redirect()->route('clients.index')->with('success', 'Client supprimé avec succès.');
        } catch (\Exception $e) {
            return redirect()->route('clients.index')->with('error', 'Erreur lors de la suppression du client.');
        }
    }

    /* =========================
     |         AFFICHAGE
     ========================= */

    public function show($id)
    {
        $client = Client::findOrFail($id);

        $reservationsAsMain = Reservation::where('identity_number', $client->identity_number)
            ->with('car')
            ->get();

        $reservationsAsSecondary = Reservation::where('identity_number_conducteur', $client->identity_number)
            ->with('car')
            ->get();

        $allReservations = $reservationsAsMain->merge($reservationsAsSecondary);

        return view('clients.show', [
            'client'           => $client,
            'allReservations'  => $allReservations,
        ]);
    }

    public function detailsClients($id)
    {
        $client = Client::findOrFail($id);

        $reservationsAsMain = Reservation::where('identity_number', $client->identity_number)
            ->with('car')
            ->get();

        $reservationsAsSecondary = Reservation::where('identity_number_conducteur', $client->identity_number)
            ->with('car')
            ->get();

        $allReservations = $reservationsAsMain->merge($reservationsAsSecondary);

        return view('clients.detailsclients', [
            'client'          => $client,
            'allReservations' => $allReservations,
        ]);
    }

    public function showClientByCIN($cin)
    {
        try {
            $client = Client::where('identity_number', $cin)->firstOrFail();
            return redirect()->route('users', ['selectedClient' => $client->id]);
        } catch (\Exception $e) {
            return redirect()->route('users')->with('error', 'Client introuvable.');
        }
    }

    /* =========================
     |       DIVERS
     ========================= */

    public function toggleBlock($id)
    {
        $client = Client::findOrFail($id);
        $client->is_blocked = !$client->is_blocked;
        $client->save();

        return response()->json(['success' => true, 'is_blocked' => $client->is_blocked]);
    }
}
