<?php

namespace App\Http\Controllers;

use App\Models\Restaurant;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RestaurantController extends Controller
{
    public function show(Request $request, string $slug): View
    {
        $restaurant = Restaurant::where('slug', $slug)
            ->where('is_verified', true)
            ->with(['menus' => fn ($q) => $q->orderBy('category')->orderBy('name')])
            ->firstOrFail();

        $loc = $request->session()->get('delivery_location', [
            'address' => $request->user()?->address ?? 'Jl. Ahmad Yani No. 12, Pringsewu',
            'lat' => (float) ($request->user()?->latitude ?? -5.3971400),
            'lng' => (float) ($request->user()?->longitude ?? 105.2667900),
        ]);

        $distanceKm = $restaurant->distanceKmFrom((float) $loc['lat'], (float) $loc['lng']);
        $deliveryFee = $restaurant->estimateDeliveryFee($distanceKm);
        $groupedMenus = $restaurant->menus->groupBy('category');

        return view('restaurants.show', [
            'restaurant' => $restaurant,
            'groupedMenus' => $groupedMenus,
            'distanceKm' => $distanceKm,
            'deliveryFee' => $deliveryFee,
            'estimateTime' => $restaurant->estimateMinutes($distanceKm),
        ]);
    }
}
