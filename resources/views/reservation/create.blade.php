@extends('layouts.myapp')

@section('create_reservation')
    {{-- Cette vue attend: $car, $identityNumber, optionally $client --}}
    <div class="mx-auto max-w-screen-x2 ">
        <div class="flex justify-between md:flex-row flex-col ">
            @if (session('success'))
                <div class="alert alert-success">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger">
                    {{ session('error') }}
                </div>
            @endif

            {{-- -------------------------------------------- left -------------------------------------------- --}}
            <div class="md:w-2/3  md:border-r border-gray-800 p-2 mt-8 ">

                <h2 class=" ms-4 max-w-full font-car md:text-6xl text-4xl mt-24">
                    {{ $car->brand }} {{ $car->model }} {{ $car->engine }}
                </h2>

                <div class="flex items-end mt-8 ms-4">
                    <h3 class="font-car text-gray-500 text-2xl">Prix:</h3>
                    <p>
                        <span class=" text-3xl font-bold text-pr-400 ms-3 me-1 border border-pr-400 p-2 rounded-md">
                            {{ $car->price_per_day }} DT
                        </span>
                        <span class="text-lg font-medium text-red-500 line-through">
                            {{ intval(($car->price_per_day * 100) / (100 - $car->reduce)) }} DT
                        </span>
                    </p>
                </div>

                <div class="flex items-center justify-around mt-10 me-10">
                    <div class="w-1/5 md:w-1/3 h-[0.25px] bg-gray-500 "></div>
                    <p>Informations sur la commande</p>
                    <div class="w-1/5 md:w-1/3 h-[0.25px] bg-gray-500 "></div>
                </div>

                <div class="px-6 md:me-8">
                    @php
                        $dob     = isset($client) && $client->date_of_birth   ? \Carbon\Carbon::parse($client->date_of_birth)->format('Y-m-d') : '';
                        $idDate  = isset($client) && $client->identity_date   ? \Carbon\Carbon::parse($client->identity_date)->format('Y-m-d')   : '';
                        $licDate = isset($client) && $client->license_date    ? \Carbon\Carbon::parse($client->license_date)->format('Y-m-d')    : '';
                    @endphp

                    <form action="{{ route('reservation.store', ['car_id' => $car->id]) }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <div class="mt-10 grid grid-cols-1 gap-x-6 gap-y-8 sm:grid-cols-6">
                            {{-- Nom --}}
                            <div class="sm:col-span-3">
                                <label for="first_name" class="block text-sm font-medium leading-6 text-gray-900">Nom</label>
                                <div class="mt-2">
                                    <input
                                        type="text"
                                        name="first_name"
                                        id="first_name"
                                        value="{{ old('first_name', $client->first_name ?? '') }}"
                                        class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-pr-400 sm:text-sm sm:leading-6">
                                </div>
                                @error('first_name') <span class="text-red-500">{{ $message }}</span> @enderror
                            </div>

                            {{-- Prénom --}}
                            <div class="sm:col-span-3">
                                <label for="last_name" class="block text-sm font-medium leading-6 text-gray-900">Prénom</label>
                                <div class="mt-2">
                                    <input
                                        type="text"
                                        name="last_name"
                                        id="last_name"
                                        value="{{ old('last_name', $client->last_name ?? '') }}"
                                        class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-pr-400 sm:text-sm sm:leading-6">
                                </div>
                                @error('last_name') <span class="text-red-500">{{ $message }}</span> @enderror
                            </div>

                            {{-- Date de naissance --}}
                            <div class="sm:col-span-3">
                                <label for="date_of_birth" class="block text-sm font-medium leading-6 text-gray-900">Date de naissance</label>
                                <div class="mt-2">
                                    <input
                                        type="date"
                                        name="date_of_birth"
                                        id="date_of_birth"
                                        value="{{ old('date_of_birth', $dob) }}"
                                        class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-pr-400 sm:text-sm sm:leading-6">
                                </div>
                                @error('date_of_birth') <span class="text-red-500">{{ $message }}</span> @enderror
                            </div>

                            {{-- Code de réservation --}}
                            <div class="sm:col-span-3">
                                <label for="code" class="block text-sm font-medium leading-6 text-gray-900">Code De Réservation</label>
                                <div class="mt-2">
                                    <input
                                        type="text"
                                        name="code"
                                        id="code"
                                        readonly
                                        value="{{ old('code') }}"
                                        class="bg-gray-100 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 sm:text-sm sm:leading-6">
                                </div>
                            </div>

                            <script>
                                function generateCode() {
                                    const firstName = document.getElementById('first_name').value.trim().toLowerCase();
                                    const lastName  = document.getElementById('last_name').value.trim().toLowerCase();
                                    const dob       = document.getElementById('date_of_birth').value;

                                    if (firstName && lastName && dob) {
                                        const nomPart    = firstName.substring(0, 3);
                                        const prenomPart = lastName.substring(0, 4);
                                        const datePart   = dob.split('-').reverse().join('').substring(0, 6);
                                        document.getElementById('code').value = nomPart + prenomPart + datePart;
                                    }
                                }
                                document.addEventListener('DOMContentLoaded', function() {
                                    ['first_name','last_name','date_of_birth'].forEach(id => {
                                        const el = document.getElementById(id);
                                        if (el) el.addEventListener('input', generateCode);
                                    });
                                    generateCode(); // tente de pré-remplir au chargement
                                });
                            </script>

                            {{-- Lieu de naissance --}}
                            <div class="sm:col-span-3">
                                <label for="place_of_birth" class="block text-sm font-medium leading-6 text-gray-900">Lieu de naissance</label>
                                <div class="mt-2">
                                    <input
                                        type="text"
                                        name="place_of_birth"
                                        id="place_of_birth"
                                        value="{{ old('place_of_birth', $client->place_of_birth ?? '') }}"
                                        class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-pr-400 sm:text-sm sm:leading-6">
                                </div>
                                @error('place_of_birth') <span class="text-red-500">{{ $message }}</span> @enderror
                            </div>

                            {{-- Nationalité --}}
                            <div class="sm:col-span-full">
                                <label for="nationality" class="block text-sm font-medium leading-6 text-gray-900">Nationalité</label>
                                <div class="mt-2">
                                    <input
                                        type="text"
                                        name="nationality"
                                        id="nationality"
                                        value="{{ old('nationality', $client->nationality ?? '') }}"
                                        class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-pr-400 sm:text-sm sm:leading-6">
                                </div>
                                @error('nationality') <span class="text-red-500">{{ $message }}</span> @enderror
                            </div>

                            {{-- Numéro CIN --}}
                            <div class="sm:col-span-3">
                                <label for="identity_number" class="block text-sm font-medium leading-6 text-gray-900">Numéro de carte d'identité</label>
                                <div class="mt-2">
                                    <input
                                        type="text"
                                        name="identity_number"
                                        id="identity_number"
                                        value="{{ old('identity_number', $identityNumber ?? ($client->identity_number ?? '')) }}"
                                        class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-pr-400 sm:text-sm sm:leading-6"
                                        required>
                                </div>
                                @error('identity_number') <span class="text-red-500">{{ $message }}</span> @enderror
                            </div>

                            {{-- Date CIN --}}
                            <div class="sm:col-span-3">
                                <label for="identity_date" class="block text-sm font-medium leading-6 text-gray-900">Date d'identité</label>
                                <div class="mt-2">
                                    <input
                                        type="date"
                                        name="identity_date"
                                        id="identity_date"
                                        value="{{ old('identity_date', $idDate) }}"
                                        class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-pr-400 sm:text-sm sm:leading-6">
                                </div>
                            </div>

                            {{-- N° Permis --}}
                            <div class="sm:col-span-3">
                                <label for="driver_license_number" class="block text-sm font-medium leading-6 text-gray-900">Numéro de permis de conduire</label>
                                <div class="mt-2">
                                    <input
                                        type="text"
                                        name="driver_license_number"
                                        id="driver_license_number"
                                        value="{{ old('driver_license_number', $client->driver_license_number ?? '') }}"
                                        class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-pr-400 sm:text-sm sm:leading-6">
                                </div>
                                @error('driver_license_number') <span class="text-red-500">{{ $message }}</span> @enderror
                            </div>

                            {{-- Date Permis --}}
                            <div class="sm:col-span-3">
                                <label for="license_date" class="block text-sm font-medium leading-6 text-gray-900">Date de permis</label>
                                <div class="mt-2">
                                    <input
                                        type="date"
                                        name="license_date"
                                        id="license_date"
                                        value="{{ old('license_date', $licDate) }}"
                                        class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-pr-400 sm:text-sm sm:leading-6">
                                </div>
                            </div>

                            {{-- Garantie --}}
                            <div class="sm:col-span-3">
                                <label for="garantie" class="block text-sm font-medium leading-6 text-gray-900">Garantie</label>
                                <div class="mt-2">
                                    <input
                                        type="text"
                                        name="garantie"
                                        id="garantie"
                                        value="{{ old('garantie') }}"
                                        class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-pr-400 sm:text-sm sm:leading-6">
                                </div>
                            </div>

                            {{-- Adresse --}}
                            <div class="sm:col-span-6">
                                <label for="address" class="block text-sm font-medium leading-6 text-gray-900">Adresse</label>
                                <div class="mt-2">
                                    <input
                                        type="text"
                                        name="address"
                                        id="address"
                                        value="{{ old('address', $client->address ?? '') }}"
                                        class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-pr-400 sm:text-sm sm:leading-6">
                                </div>
                                @error('address') <span class="text-red-500">{{ $message }}</span> @enderror
                            </div>

                            {{-- Téléphone --}}
                            <div class="sm:col-span-full">
                                <label for="mobile_number" class="block text-sm font-medium leading-6 text-gray-900">Numéro de téléphone</label>
                                <div class="mt-2">
                                    <input
                                        type="text"
                                        name="mobile_number"
                                        id="mobile_number"
                                        value="{{ old('mobile_number', $client->mobile_number ?? '') }}"
                                        class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-pr-400 sm:text-sm sm:leading-6">
                                </div>
                                @error('mobile_number') <span class="text-red-500">{{ $message }}</span> @enderror
                            </div>

                            {{-- Upload pièces --}}
                            <div class="sm:col-span-full">
                                <label for="gallery" class="block text-sm font-medium leading-6 text-gray-900">
                                    Télécharger carte d'identité et permis de conduire (recto et verso)
                                </label>
                                <div class="mt-2">
                                    <input
                                        type="file"
                                        name="gallery[]"
                                        id="gallery"
                                        accept="image/*"
                                        multiple
                                        class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-pr-400 sm:text-sm sm:leading-6">
                                    <small class="text-gray-500">Vous pouvez sélectionner le passeport.</small>
                                </div>
                                <div id="preview" class="mt-4 grid grid-cols-4 gap-4"></div>
                                @error('gallery') <span class="text-red-500">{{ $message }}</span> @enderror

                                <div class="flex items-center space-x-4 mt-4">
                                    <label for="second_driver_toggle" class="text-sm text-gray-700 font-medium">
                                        Ajouter un 2ᵉ conducteur ?
                                    </label>

                                    <!-- Switch -->
                                    <label class="relative inline-flex items-center cursor-pointer">
                                        <input type="checkbox" id="second_driver_toggle" class="sr-only peer"
                                               onchange="this.checked ? toggleSecondDriverForm(true) : hideSecondDriverForm()">
                                        <div class="w-12 h-6 bg-green-300 rounded-full peer-checked:bg-green-600 transition-colors duration-300"></div>
                                        <div class="absolute top-0.5 left-0.5 w-5 h-5 bg-white rounded-full shadow-md transition-all duration-300 peer-checked:translate-x-6"></div>
                                    </label>
                                </div>

                                <script>
  function toggleSecondDriverForm() {
    const box = document.getElementById('second-driver-form');
    if (box) box.style.display = 'block';
  }

  function hideSecondDriverForm() {
    const box = document.getElementById('second-driver-form');
    if (box) {
      box.style.display = 'none';
      const inner = document.getElementById('driver-form');
      if (inner) inner.innerHTML = '';
    }
    const cin = document.getElementById('second_driver_cin');
    if (cin) cin.value = '';
  }

  // Sécurise aussi le comportement si l’utilisateur recharge la page avec la case cochée/décochée
  document.addEventListener('DOMContentLoaded', () => {
    const t = document.getElementById('second_driver_toggle');
    const box = document.getElementById('second-driver-form');
    if (!t || !box) return;
    box.style.display = t.checked ? 'block' : 'none';
    t.addEventListener('change', (e) => e.target.checked ? toggleSecondDriverForm() : hideSecondDriverForm());
  });
</script>


                                {{-- Laisse ce CDN si tu l’avais déjà (ne pas mélanger avec Vite) --}}
                                <script src="https://cdn.tailwindcss.com"></script>

                                <!-- Formulaire 2e conducteur (affiché via JS) -->
                                <!-- Formulaire 2e conducteur (affiché via JS) -->
<div id="second-driver-form" style="display:none;">
  <div class="mt-4">
    <label for="second_driver_cin" class="block text-sm font-medium leading-6 text-gray-900">
      CIN du 2ᵉ conducteur
    </label>
    <div class="mt-2 flex gap-2">
      <input
        type="text"
        id="second_driver_cin"
        name="second_driver_cin"
        class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300
               placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-pr-400 sm:text-sm sm:leading-6">
      <button
        type="button"
        class="bg-green-500 hover:bg-green-600 text-white font-semibold py-2 px-4 rounded"
        onclick="showForm()">
        OK
      </button>
    </div>
  </div>

  <!-- Conteneur où showForm() va injecter les champs du 2e conducteur -->
  <div id="driver-form" class="mt-4"></div>
</div>

                                <style>
                                    #preview{display:flex;flex-wrap:wrap;gap:16px;justify-content:center;}
                                    #preview img{width:150px;height:150px;object-fit:cover;border-radius:8px;box-shadow:0 4px 8px rgba(0,0,0,0.1);transition:transform .3s,box-shadow .3s;}
                                    #preview img:hover{transform:scale(1.05);box-shadow:0 6px 12px rgba(0,0,0,0.2);}
                                </style>

                                <script>
                                    const galleryInput = document.getElementById('gallery');
                                    const previewDiv   = document.getElementById('preview');
                                    const form         = document.querySelector('form');

                                    const fields = ['first_name','last_name','date_of_birth','place_of_birth','nationality','identity_number','identity_date','driver_license_number','license_date','address','mobile_number'];

                                    if (galleryInput) {
                                        galleryInput.addEventListener('change', function () {
                                            previewDiv.innerHTML = "";
                                            if (galleryInput.files.length < 3) {
                                                alert("Vous devez sélectionner au moins 3 images.");
                                                galleryInput.value = "";
                                                return;
                                            }
                                            Array.from(galleryInput.files).forEach(file => {
                                                const fr = new FileReader();
                                                fr.onload = e => {
                                                    const img = document.createElement('img');
                                                    img.src = e.target.result;
                                                    img.className = "max-w-xs max-h-32 mx-auto mb-2";
                                                    previewDiv.appendChild(img);
                                                };
                                                fr.readAsDataURL(file);
                                            });
                                        });
                                    }

                                    if (form) {
                                        form.addEventListener('submit', function (e) {
                                            let errors = [];
                                            if (galleryInput && galleryInput.files.length < 3) {
                                                errors.push("Vous devez sélectionner au moins 3 images.");
                                            }
                                            fields.forEach(id => {
                                                const input = document.getElementById(id);
                                                if (!input || input.value.trim() === '') {
                                                    let label = id.replace(/_/g, ' ');
                                                    label = label.charAt(0).toUpperCase() + label.slice(1);
                                                    errors.push(`Le champ ${label} est obligatoire.`);
                                                }
                                            });
                                            if (errors.length > 0) {
                                                e.preventDefault();
                                                alert(errors.join('\n'));
                                            }
                                        });
                                    }
                                </script>

                                {{-- Dates & heures (hidden) --}}
                                <input type="hidden" name="start_date"    id="start_date"    value="{{ $start_date ?? request('start_date') }}">
                                <input type="hidden" name="delivery_time" id="delivery_time" value="{{ $delivery_time ?? request('delivery_time') }}">
                                <input type="hidden" name="end_date"      id="end_date"      value="{{ $end_date ?? request('end_date') }}">
                                <input type="hidden" name="return_time"   id="return_time"   value="{{ $return_time ?? request('return_time') }}">
                            </div>
                        </div>

                        <div id="additionalDrivers" class="mt-6"></div>

                        <div class="pt-6">
                            {{-- Options supplémentaires (toggle) --}}
                            <div class="space-y-5 mt-6">
                                <div class="flex items-center justify-between bg-white p-4 rounded shadow">
                                    <div class="flex items-center">
                                        <svg class="w-5 h-5 text-indigo-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-11a1 1 0 10-2 0v2H7a1 1 0 100 2h2v2a1 1 0 102 0v-2h2a1 1 0 100-2h-2V7z" clip-rule="evenodd"/>
                                        </svg>
                                        <h5 class="text-lg font-medium text-gray-700">Options supplémentaires</h5>
                                    </div>
                                    <label class="relative inline-flex items-center cursor-pointer">
                                        <input type="checkbox" id="options_toggle" class="sr-only peer" onchange="toggleOptions(this.checked)">
                                        <div class="w-12 h-6 bg-green-300 peer-checked:bg-green-600 rounded-full transition-colors duration-300"></div>
                                        <div class="absolute top-0.5 left-0.5 w-5 h-5 bg-white rounded-full shadow-md transition-all duration-300 peer-checked:translate-x-6"></div>
                                    </label>
                                </div>

                                <div id="options-supplementaires" class="space-y-5 mt-4">
                                    {{-- Chauffeur --}}
                                    <label class="flex items-start gap-4 p-3 hover:bg-gray-50 rounded-lg transition cursor-pointer border border-gray-200">
                                        <input type="hidden" name="avec_chauffeur" value="0">
                                        <input
                                            type="checkbox"
                                            id="chauffeur"
                                            name="avec_chauffeur"
                                            value="1"
                                            class="mt-1 w-5 h-5 text-indigo-500 border-gray-300 rounded focus:ring-indigo-400"
                                            @if(old('avec_chauffeur')) checked @endif
                                        >
                                        <div class="flex items-center gap-4">
                                            <div class="p-2 bg-indigo-100 text-indigo-600 rounded-lg">
                                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                                    <path d="M3 11v8a1 1 0 001 1h1a1 1 0 001-1v-1h12v1a1 1 0 001 1h1a1 1 0 001-1v-8l-2-5H5l-2 5zm4 4a1.5 1.5 0 110-3 1.5 1.5 0 010 3zm10 0a1.5 1.5 0 110-3 1.5 1.5 0 010 3z" />
                                                </svg>
                                            </div>
                                            <div>
                                                <p class="font-medium text-gray-800">Service avec chauffeur</p>
                                                <p class="text-sm text-gray-500">+15% du tarif de base</p>
                                            </div>
                                        </div>
                                    </label>

                                    {{-- Siège bébé --}}
                                    <label class="flex items-start gap-4 p-3 hover:bg-gray-50 rounded-lg transition cursor-pointer border border-gray-200">
                                        <input type="hidden" name="siege_bebe" value="0">
                                        <input
                                            type="checkbox"
                                            id="siegeBebe"
                                            name="siege_bebe"
                                            value="1"
                                            class="mt-1 w-5 h-5 text-yellow-500 border-gray-300 rounded focus:ring-yellow-400"
                                            @if(old('siege_bebe')) checked @endif
                                        >
                                        <div class="flex items-center gap-4">
                                            <div class="p-2 bg-yellow-100 text-yellow-600 rounded-lg">
                                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M10 2a3 3 0 100 6 3 3 0 000-6zM5 8a5 5 0 0110 0v1a5 5 0 01-10 0V8zm1 4.5a1.5 1.5 0 100 3 1.5 1.5 0 010 3zm8 0a1.5 1.5 0 100 3 1.5 1.5 0 010-3z" clip-rule="evenodd"/>
                                                </svg>
                                            </div>
                                            <div>
                                                <p class="font-medium text-gray-800">Siège bébé</p>
                                                <p class="text-sm text-gray-500">Gratuit (sur demande)</p>
                                            </div>
                                        </div>
                                    </label>

                                    {{-- Numéro de vol --}}
                                    <div class="flex items-start gap-4 p-3 hover:bg-gray-50 rounded-lg transition border border-gray-200">
                                        <div class="p-2 bg-blue-100 text-blue-600 rounded-lg mt-1">
                                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M2.94 2.94a1.5 1.5 0 012.12 0l12 12a1.5 1.5 0 01-2.12 2.12l-4.95-4.95-1.42 4.24a1 1 0 01-1.88.06L6.1 13.9 3.64 16.36a1.5 1.5 0 11-2.12-2.12L4.1 11.9l-1.42-1.42a1 1 0 01.06-1.88l4.24-1.42-4.95-4.95a1.5 1.5 0 010-2.12z"/>
                                            </svg>
                                        </div>
                                        <div class="flex-1">
                                            <label for="vol" class="block font-medium text-gray-800">Numéro de vol</label>
                                            <input
                                                type="text"
                                                id="vol"
                                                name="numero_vol"
                                                placeholder="Ex: TU1234"
                                                value="{{ old('numero_vol') }}"
                                                class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <script>
                                function toggleOptions(show) {
                                    const section = document.getElementById('options-supplementaires');
                                    if (section) section.style.display = show ? 'block' : 'none';
                                }
                                window.addEventListener('DOMContentLoaded', function(){ toggleOptions(false); });

                                // Maj prix si chauffeur
                                document.addEventListener('DOMContentLoaded', function() {
                                    const chauffeurCheckbox = document.getElementById('chauffeur');
                                    const totalPriceEl      = document.getElementById('total-price');
                                    const startDateInput    = document.getElementById('start_date');
                                    const endDateInput      = document.getElementById('end_date');
                                    const pricePerDay       = {{ $car->price_per_day }};

                                    function daysBetween(start, end) {
                                        const msPerDay = 1000*60*60*24;
                                        const diff = Math.ceil((end - start)/msPerDay);
                                        return Math.max(1, diff);
                                    }
                                    function currentBasePrice() {
                                        const s = new Date(startDateInput.value);
                                        const e = new Date(endDateInput.value);
                                        if (isNaN(s) || isNaN(e)) return null;
                                        return daysBetween(s, e) * pricePerDay;
                                    }
                                    if (chauffeurCheckbox && totalPriceEl) {
                                        chauffeurCheckbox.addEventListener('change', function() {
                                            const base = currentBasePrice();
                                            if (base === null) return;
                                            const isChecked = this.checked;
                                            const newPrice = isChecked ? base * 1.15 : base;
                                            totalPriceEl.textContent = newPrice.toFixed(2) + ' DT';

                                            const discountElement = document.querySelector('.line-through');
                                            if (discountElement) {
                                                const days = (currentBasePrice() ?? 0) / pricePerDay;
                                                const originalDiscount = {{ intval(($car->price_per_day * 100) / (100 - $car->reduce)) }} * days;
                                                discountElement.textContent = (isChecked ? originalDiscount * 1.15 : originalDiscount).toFixed(2) + ' DT';
                                            }
                                        });
                                    }
                                });
                            </script>

                            {{-- Submit --}}
                            <div class="pt-6">
                                <button type="submit"
                                    class="inline-flex justify-center rounded-md border border-transparent bg-red-600 py-2 px-4 text-sm font-medium text-white shadow-sm focus:outline-none focus:ring-2 focus:ring-pr-400 focus:ring-offset-2">
                                    Reserver
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            {{-- -------------------------------------------- right -------------------------------------------- --}}
            <div class="md:w-1/3 flex flex-col justify-start items-center">
                <div class="relative mx-3 mt-36 flex h-[250px] w-3/4 overflow-hidden rounded-xl shadow-lg">
                    <img loading="lazy" class="h-full w-full object-cover" src="{{ asset('storage/' . $car->image) }}" alt="product image" />
                    <span class="absolute w-36 h-8 py-1 top-0 left-0 m-2 rounded-full bg-pr-400 px-2 text-center text-sm font-medium text-white">
                        {{ $car->reduce }} % de réduction
                    </span>
                </div>
                <p class=" ms-4 max-w-full font-car text-xl mt-3 md:block hidden">
                    {{ $car->brand }} {{ $car->model }} {{ $car->engine }}
                </p>
                <div class="mt-3 ms-4 md:block hidden">
                    <div class="flex items-center">
                        @for ($i = 0; $i < $car->stars; $i++)
                            <svg aria-hidden="true" class="h-4 w-4 text-pr-300" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path>
                            </svg>
                        @endfor
                        <span class="mr-2 ml-3 rounded bg-pr-300 px-2.5 py-0.5 text-sm font-semibold">{{ $car->stars }}.0</span>
                    </div>
                </div>

                {{-- Durée estimée + prixs --}}
                @php
                    $start_date = $start_date ?? session('start_date');
                    $end_date   = $end_date   ?? session('end_date');
                    $days = null;
                    if ($start_date && $end_date) {
                        $start = \Carbon\Carbon::parse($start_date);
                        $end   = \Carbon\Carbon::parse($end_date);
                        $days  = $start->diffInDays($end);
                    }
                @endphp

                <div class="w-full mt-8 ms-8">
                    <p class="font-car text-gray-600 text-lg ms-2">
                        Durée estimée :
                        <span id="duration" class="mx-2 font-car text-md font-medium text-gray-700 border border-pr-400 p-2 rounded-md">
                            {{ $days ?? '--' }} jours
                        </span>
                    </p>
                </div>

                <div class="w-full mt-8 ms-8">
                    {{-- Prix estimé --}}
                    <div class="mb-6">
                        <p class="font-car text-gray-600 text-lg ms-2">
                            Prix estimé:
                            <span class="mx-2 font-car text-md font-medium text-gray-700 border border-pr-400 p-2 rounded-md">
                                @php $totalPrice = $days ? $car->price_per_day * $days : 0; @endphp
                                <span id="total-price" data-price-display>{{ number_format($totalPrice, 2, '.', '') }} DT</span>
                                @if($car->reduce > 0)
                                    @php $priceWithDiscount = intval(($car->price_per_day * 100) / (100 - $car->reduce)) * $days; @endphp
                                    <span class="text-sm text-red-500 line-through ml-2">{{ $priceWithDiscount }} DT</span>
                                @endif
                            </span>
                        </p>
                    </div>

                    {{-- Prix Saisonnier --}}
                    @if($car->seasonal_price)
                        <div class="mb-6">
                            <p class="font-car text-gray-600 text-lg ms-2">
                                Prix Saisonnier:
                                <span class="mx-2 font-car text-md font-medium text-gray-700 border border-pr-400 p-2 rounded-md">
                                    @php $seasonalPrice = $days ? $car->seasonal_price * $days : 0; @endphp
                                    {{ $seasonalPrice }} DT
                                </span>
                            </p>
                        </div>
                    @endif

                    {{-- Prix d'été --}}
                    @if($car->summer_price)
                        <div class="mb-6">
                            <p class="font-car text-gray-600 text-lg ms-2">
                                Prix d'été:
                                <span class="mx-2 font-car text-md font-medium text-gray-700 border border-pr-400 p-2 rounded-md">
                                    @php $summerPrice = $days ? $car->summer_price * $days : 0; @endphp
                                    {{ $summerPrice }} DT
                                </span>
                            </p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        @if (session('error'))
            <script>
                const Toast = Swal.mixin({
                    toast: true,
                    position: "top-end",
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true,
                    didOpen: (toast) => {
                        toast.onmouseenter = Swal.stopTimer;
                        toast.onmouseleave = Swal.resumeTimer;
                    }
                });
                Toast.fire({ icon: "error", title: "{{ session('error') }}" });
            </script>
        @endif
    </div>

    {{-- Calcul durée & prix dynamiques --}}
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const startDateInput = document.getElementById('start_date');
            const endDateInput   = document.getElementById('end_date');
            const durationEl     = document.getElementById('duration');
            const totalPriceEl   = document.getElementById('total-price');
            const pricePerDay    = {{ $car->price_per_day }};

            function daysBetween(start, end) {
                const msPerDay = 1000 * 60 * 60 * 24;
                const diff = Math.ceil((end - start) / msPerDay);
                return Math.max(1, diff);
            }

            function updateDurationAndPrice() {
                const s = new Date(startDateInput.value);
                const e = new Date(endDateInput.value);

                if (isNaN(s) || isNaN(e)) {
                    if (durationEl)   durationEl.textContent = '-- jours';
                    if (totalPriceEl) totalPriceEl.textContent = '-- DT';
                    return;
                }

                if (s <= e) {
                    const d = daysBetween(s, e);
                    const total = d * pricePerDay;
                    if (durationEl)   durationEl.textContent = `${d} jours`;
                    if (totalPriceEl) totalPriceEl.textContent = `${total.toFixed(2)} DT`;
                } else {
                    if (durationEl)   durationEl.textContent = '-- jours';
                    if (totalPriceEl) totalPriceEl.textContent = '-- DT';
                }
            }

            updateDurationAndPrice();
            if (startDateInput) startDateInput.addEventListener('change', updateDurationAndPrice);
            if (endDateInput)   endDateInput.addEventListener('change', updateDurationAndPrice);
        });
    </script>

<script>
/** 2e partie corrigée — gestion du 2e conducteur **/
(function () {
  // crée/retourne le conteneur d’injection à l’intérieur de #second-driver-form (qui est dans le <form>)
  function ensureDriverFormContainer() {
    const host = document.getElementById('second-driver-form');
    if (!host) return null;
    let c = document.getElementById('driver-form');
    if (!c) {
      c = document.createElement('div');
      c.id = 'driver-form';
      c.className = 'mt-6';
      host.appendChild(c);
    }
    return c;
  }

  // Affiche/masque la zone 2e conducteur
  window.toggleSecondDriverForm = function () {
    const el = document.getElementById('second-driver-form');
    if (el) el.style.display = 'block';
  };
  window.hideSecondDriverForm = function () {
    const el = document.getElementById('second-driver-form');
    if (el) {
      el.style.display = 'none';
      const c = document.getElementById('driver-form');
      if (c) c.innerHTML = '';
    }
    const cin = document.getElementById('second_driver_cin');
    if (cin) cin.value = '';
  };

  // Chargement du 2e conducteur par CIN (pré-remplissage si trouvé)
  window.showForm = function () {
    const cinInput = document.getElementById('second_driver_cin');
    const cin = (cinInput?.value || '').trim();
    if (!cin) {
      alert('Veuillez saisir le CIN.');
      return;
    }

    fetch(`/check-cin/${encodeURIComponent(cin)}`)
      .then(r => r.json())
      .then(data => {
        const container = ensureDriverFormContainer();
        if (!container) return;

        if (data.success) {
          const client = data.client || {};
          let gallery = [];
          try { gallery = client.gallery ? JSON.parse(client.gallery) : []; } catch (e) { gallery = []; }

          const imagesHtml = gallery.length
            ? `<div class="flex flex-col md:col-span-2">
                 <label class="mb-1 font-medium text-green-600">Pièces enregistrées</label>
                 <div class="flex flex-wrap gap-2">
                   ${gallery.map(src => `<img src="${src}" class="w-20 h-20 object-cover border rounded-md" alt="">`).join('')}
                 </div>
               </div>`
            : '';

          container.innerHTML = `
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 p-6 bg-gray-100 rounded-xl shadow-md text-gray-800">
              <div class="flex flex-col">
                <label class="mb-1 font-medium text-green-600">Nom</label>
                <input type="text" name="last_name_conducteur" value="${client.last_name ?? ''}" class="bg-white text-gray-800 border border-gray-300 rounded px-3 py-2" />
              </div>
              <div class="flex flex-col">
                <label class="mb-1 font-medium text-green-600">Prénom</label>
                <input type="text" name="first_name_conducteur" value="${client.first_name ?? ''}" class="bg-white text-gray-800 border border-gray-300 rounded px-3 py-2" />
              </div>
              <div class="flex flex-col">
                <label class="mb-1 font-medium text-green-600">Date de naissance</label>
                <input type="text" name="date_of_birth_conducteur" value="${client.date_of_birth ?? ''}" class="bg-white text-gray-800 border border-gray-300 rounded px-3 py-2" />
              </div>
              <div class="flex flex-col">
                <label class="mb-1 font-medium text-green-600">Lieu de naissance</label>
                <input type="text" name="place_of_birth_conducteur" value="${client.place_of_birth ?? ''}" class="bg-white text-gray-800 border border-gray-300 rounded px-3 py-2" />
              </div>
              <div class="flex flex-col">
                <label class="mb-1 font-medium text-green-600">Nationalité</label>
                <input type="text" name="nationality_conducteur" value="${client.nationality ?? ''}" class="bg-white text-gray-800 border border-gray-300 rounded px-3 py-2" />
              </div>
              <div class="flex flex-col">
                <label class="mb-1 font-medium text-green-600">Numéro CIN</label>
                <input type="text" name="identity_number_conducteur" value="${client.identity_number ?? ''}" class="bg-white text-gray-800 border border-gray-300 rounded px-3 py-2" />
              </div>
              <div class="flex flex-col">
                <label class="mb-1 font-medium text-green-600">Date CIN</label>
                <input type="text" name="identity_date_conducteur" value="${client.identity_date ?? ''}" class="bg-white text-gray-800 border border-gray-300 rounded px-3 py-2" />
              </div>
              <div class="flex flex-col">
                <label class="mb-1 font-medium text-green-600">N° Permis</label>
                <input type="text" name="driver_license_number_conducteur" value="${client.driver_license_number ?? ''}" class="bg-white text-gray-800 border border-gray-300 rounded px-3 py-2" />
              </div>
              <div class="flex flex-col">
                <label class="mb-1 font-medium text-green-600">Date Permis</label>
                <input type="text" name="license_date_conducteur" value="${client.license_date ?? ''}" class="bg-white text-gray-800 border border-gray-300 rounded px-3 py-2" />
              </div>
              <div class="flex flex-col md:col-span-2">
                <label class="mb-1 font-medium text-green-600">Adresse</label>
                <input type="text" name="address_conducteur" value="${client.address ?? ''}" class="bg-white text-gray-800 border border-gray-300 rounded px-3 py-2" />
              </div>
              ${imagesHtml}
            </div>
          `;
        } else {
          container.innerHTML = `
            <div class="p-6 bg-gray-100 rounded-xl shadow-md text-gray-800 space-y-4">
              <p class="text-lg font-semibold">Aucun client trouvé. Veuillez remplir manuellement :</p>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-2">
                <div>
                  <label class="block mb-1 text-green-600 font-medium">Nom</label>
                  <input type="text" name="last_name_conducteur" class="w-full bg-white border border-gray-300 rounded px-3 py-2" required>
                </div>
                <div>
                  <label class="block mb-1 text-green-600 font-medium">Prénom</label>
                  <input type="text" name="first_name_conducteur" class="w-full bg-white border border-gray-300 rounded px-3 py-2" required>
                </div>
                <div>
                  <label class="block mb-1 text-green-600 font-medium">Date de naissance</label>
                  <input type="date" name="date_of_birth_conducteur" class="w-full bg-white border border-gray-300 rounded px-3 py-2">
                </div>
                <div>
                  <label class="block mb-1 text-green-600 font-medium">Lieu de naissance</label>
                  <input type="text" name="place_of_birth_conducteur" class="w-full bg-white border border-gray-300 rounded px-3 py-2">
                </div>
                <div>
                  <label class="block mb-1 text-green-600 font-medium">Nationalité</label>
                  <input type="text" name="nationality_conducteur" class="w-full bg-white border border-gray-300 rounded px-3 py-2">
                </div>
                <div>
                  <label class="block mb-1 text-green-600 font-medium">Numéro de carte d'identité</label>
                  <input type="text" name="identity_number_conducteur" value="${cin}" class="w-full bg-white border border-gray-300 rounded px-3 py-2">
                </div>
                <div>
                  <label class="block mb-1 text-green-600 font-medium">Date d'identité</label>
                  <input type="date" name="identity_date_conducteur" class="w-full bg-white border border-gray-300 rounded px-3 py-2">
                </div>
                <div>
                  <label class="block mb-1 text-green-600 font-medium">Numéro de permis</label>
                  <input type="text" name="driver_license_number_conducteur" class="w-full bg-white border border-gray-300 rounded px-3 py-2" required>
                </div>
                <div>
                  <label class="block mb-1 text-green-600 font-medium">Date de permis</label>
                  <input type="date" name="license_date_conducteur" class="w-full bg-white border border-gray-300 rounded px-3 py-2">
                </div>
                <div>
                  <label class="block mb-1 text-green-600 font-medium">Adresse</label>
                  <input type="text" name="address_conducteur" class="w-full bg-white border border-gray-300 rounded px-3 py-2">
                </div>
                <div class="md:col-span-2">
                  <label class="block text-sm font-medium leading-6 text-gray-900">Télécharger carte d'identité et permis (recto/verso)</label>
                  <input type="file" name="gallery_conducteur[]" id="gallery_conducteur" accept="image/*" multiple
                         class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300">
                  <small class="text-gray-500">Vous pouvez sélectionner le passeport.</small>
                </div>
              </div>
            </div>
          `;
        }
      })
      .catch(error => {
        console.error("Erreur lors de la requête :", error);
      });
  };
})();
</script>

@endsection
