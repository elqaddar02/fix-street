<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\RespondsToStatusChange;
use App\Http\Controllers\Controller;
use App\Models\City;
use Illuminate\Http\Request;

class CityController extends Controller
{
    use RespondsToStatusChange;

    public function index()
    {
        $cities = City::withCount(['reports', 'districts'])->orderBy('name')->paginate(10);

        return view('admin.cities.index', compact('cities'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255|unique:cities,name',
            'active' => 'required|boolean',
        ]);

        City::create($data);

        return redirect()->route('admin.cities.index')->with('success', __('admin.flash_city_created'));
    }

    public function edit(City $city)
    {
        return view('admin.cities.edit', compact('city'));
    }

    public function update(Request $request, City $city)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255|unique:cities,name,' . $city->id,
            'active' => 'required|boolean',
        ]);

        $city->update($data);

        return redirect()->route('admin.cities.index')->with('success', __('admin.flash_city_updated'));
    }

    public function updateStatus(Request $request, City $city)
    {
        $request->validate(['active' => 'required|boolean']);

        $city->update(['active' => (bool) $request->active]);

        return $this->statusResponse(
            $request,
            $city->active ? __('admin.flash_city_activated') : __('admin.flash_city_deactivated'),
            ['active' => $city->active]
        );
    }

    public function destroy(City $city)
    {
        // Deleting used to take every report in the city with it. A city that's
        // in use can be deactivated instead, which hides it from the report form.
        $reports = $city->reports()->withTrashed()->count();
        $dossiers = \App\Models\Dossier::where('city_id', $city->id)->count();

        if ($reports > 0 || $dossiers > 0) {
            return back()->with('error', __('admin.flash_city_in_use', ['name' => $city->name, 'reports' => $reports, 'dossiers' => $dossiers]));
        }

        $city->delete();
        logAdminAction('Delete', 'City', $city->id, "Deleted city: {$city->name}");

        return redirect()->route('admin.cities.index')->with('success', __('admin.flash_city_deleted'));
    }
}
