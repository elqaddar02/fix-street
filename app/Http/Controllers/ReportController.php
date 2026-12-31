<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\City;
use App\Models\District;
use App\Models\Quartier;
use App\Models\Report;
use App\Services\LocationResolver;
use App\Services\PublicUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReportController extends Controller
{
    public function __construct(
        private readonly PublicUploadService $uploads,
        private readonly LocationResolver $locationResolver,
    ) {
    }

    public function index(Request $request)
    {
        $categories = Category::all();
        $cities = City::where('active', true)->get();
        $districts = District::all();
        $quartiers = Quartier::all();

        $cityCoordinates = [];
        foreach ($cities as $city) {
            $name = strtolower($city->name);
            $nameAr = strtolower($city->name_ar ?? '');

            if (str_contains($name, 'sal') || str_contains($nameAr, 'سلا')) {
                $cityCoordinates[$city->id] = ['lat' => 34.053126, 'lng' => -6.788346];
            }
        }

        $selectedCategory = $request->query('category');
        $selectedCity = $request->query('city');
        $selectedDistrict = $request->query('district');
        $selectedQuartier = $request->query('quartier');
        $selectedDate = $request->query('date');
        $sortBy = $request->query('sort', 'latest'); // 'latest', 'mostLiked', 'oldest'

        $reportsQuery = Report::with(['user', 'category', 'city', 'district', 'visibleComments.user', 'likes'])
            ->withCount('likes');

        if ($selectedCategory) {
            $reportsQuery->where('category_id', $selectedCategory);
        }

        if ($selectedCity) {
            $reportsQuery->where('city_id', $selectedCity);
        }

        if ($selectedDistrict) {
            $reportsQuery->where('district_id', $selectedDistrict);
        }

        if ($selectedQuartier) {
            $reportsQuery->where('quartier_id', $selectedQuartier);
        }

        if ($selectedDate) {
            switch ($selectedDate) {
                case 'today':
                    $reportsQuery->whereDate('created_at', today());
                    break;
                case 'week':
                    $reportsQuery->where('created_at', '>=', now()->startOfWeek());
                    break;
                case 'month':
                    $reportsQuery->where('created_at', '>=', now()->startOfMonth());
                    break;
            }
        }

        // Apply sorting
        switch ($sortBy) {
            case 'mostLiked':
                $reportsQuery->orderByDesc('likes_count');
                break;
            case 'oldest':
                $reportsQuery->oldest();
                break;
            case 'latest':
            default:
                $reportsQuery->latest();
                break;
        }

        // Across every matching report, not just the page on screen.
        $newToday = (clone $reportsQuery)->where('created_at', '>=', now()->subDay())->count();

        $reports = $reportsQuery->paginate(12)->withQueryString();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'html' => view('reports.partials.results', compact('reports'))->render(),
                'summary' => view('reports.partials.summary', compact('reports', 'newToday'))->render(),
            ]);
        }

        return view('reports.index', compact(
            'reports',
            'newToday',
            'categories',
            'cities',
            'districts',
            'quartiers',
            'cityCoordinates',
            'selectedCategory',
            'selectedCity',
            'selectedDistrict',
            'selectedQuartier',
            'selectedDate',
            'sortBy'
        ));
    }

    public function create()
    {
        // Admins moderate reports; they don't file them (store() refuses them).
        // Turn them away before the form, not after they've filled it in.
        if (auth()->user()->is_admin) {
            return redirect()->route('admin.dashboard')->with('error', 'Les comptes administrateurs ne peuvent pas créer de signalement.');
        }

        $categories = Category::all();
        $cities = City::where('active', true)->get();
        $districts = District::all();
        $quartiers = Quartier::all();

        return view('reports.create', compact('categories', 'cities', 'districts', 'quartiers'));
    }

    public function store(Request $request)
    {
        // Checked first: this used to run after the photo upload, leaving the file behind.
        if (auth()->user()->is_admin) {
            abort(403, 'Admins cannot store reports.');
        }

        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            // Only cities Madinup covers; the form lists no others, so this guards direct posts.
            'city_id'     => ['required', Rule::exists('cities', 'id')->where('active', true)],
            'district_id' => ['nullable', Rule::exists('districts', 'id')->where('city_id', $request->input('city_id'))],
            'quartier_id' => ['nullable', Rule::exists('quartiers', 'id')->where('district_id', $request->input('district_id'))],
            ...$this->pointRules(required: true),
            // A report is evidence: one photo is required.
            'image'       => 'required|image|mimes:jpeg,png,jpg|max:6144',
        ], [
            'city_id.exists' => __('validation.city_not_covered'),
            'image.required' => __('validation.image_missing'),
            'image.image' => __('validation.image_required'),
            'image.mimes' => __('validation.image_types'),
            'image.max' => __('validation.image_size'),
            'latitude.required' => __('validation.latitude_required'),
            'latitude.numeric' => __('validation.latitude_numeric'),
            'latitude.between' => __('validation.outside_morocco'),
            'longitude.required' => __('validation.longitude_required'),
            'longitude.numeric' => __('validation.longitude_numeric'),
            'longitude.between' => __('validation.outside_morocco'),
            'district_id.exists' => __('validation.district_city_mismatch'),
            'quartier_id.exists' => __('validation.quartier_district_mismatch'),
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $this->uploads->store($request->file('image'), 'reports');
        }

        // The form only asks for one piece of text; mirror it into
        // description too since reports.show/index and the admin panel
        // still render both.
        $validated['description'] = $validated['title'];

        // city_id/district_id/quartier_id arrive from the form, already
        // checked for consistency above. Where the citizen left the area
        // empty, the server works it out from the pin itself.
        $this->ensurePinInCity($validated);
        $validated = $this->fillAreaFromPin($validated);

        $validated['status'] = 'OPEN';
        $validated['user_id'] = Auth::id();

        Report::create($validated);

        return $this->saved($request, __('flash.report_created'));
    }

    public function show(Report $report)
    {
        $report->load(['visibleComments.user', 'category', 'city', 'district', 'quartier', 'user', 'likes']);
        $report->loadCount('likes');

        return view('reports.show', compact('report'));
    }

    public function edit(Report $report)
    {
        // Ensure user owns the report
        if ($report->user_id !== Auth::id()) {
            abort(403);
        }

        // Only open reports can be edited; resolved and rejected reports are part of the record.
        if ($report->status !== 'OPEN') {
            abort(403, __('report.cannot_edit_closed'));
        }

        $categories = Category::all();
        $cities = City::where('active', true)->get();
        $districts = District::all();
        $quartiers = Quartier::all();

        return view('reports.edit', compact('report', 'categories', 'cities', 'districts', 'quartiers'));
    }

    public function update(Request $request, Report $report)
    {
        // Ensure user owns the report
        if ($report->user_id !== Auth::id()) {
            abort(403);
        }

        // Only open reports can be edited; resolved and rejected reports are part of the record.
        if ($report->status !== 'OPEN') {
            abort(403, __('report.cannot_edit_closed'));
        }

        // A report in a case only shows title and category on the edit form.
        $locationEditable = ! $report->dossier_id;

        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'category_id' => 'required|exists:categories,id',
            // A report can keep a city that was switched off later, but not move into one.
            'city_id'     => [Rule::requiredIf($locationEditable), 'nullable', Rule::exists('cities', 'id')->where(fn ($q) => $q->where('active', true)->orWhere('id', $report->city_id))],
            'district_id' => ['nullable', Rule::exists('districts', 'id')->where('city_id', $request->input('city_id'))],
            'quartier_id' => ['nullable', Rule::exists('quartiers', 'id')->where('district_id', $request->input('district_id'))],
            'image'       => 'nullable|image|mimes:jpeg,png,jpg|max:6144',
            ...$this->pointRules(required: false),
        ], [
            'city_id.exists' => __('validation.city_not_covered'),
            'image.image' => __('validation.image_required'),
            'image.mimes' => __('validation.image_types'),
            'image.max' => __('validation.image_size'),
            'latitude.between' => __('validation.outside_morocco'),
            'longitude.between' => __('validation.outside_morocco'),
            'district_id.exists' => __('validation.district_city_mismatch'),
            'quartier_id.exists' => __('validation.quartier_district_mismatch'),
        ]);

        // The form collects one piece of text, mirrored into description on
        // create. Keep the mirror in step; a separately written description stays.
        if (! filled($validated['description'] ?? null)) {
            unset($validated['description']);
            if ($report->description === $report->title) {
                $validated['description'] = $validated['title'];
            }
        }

        // A report that is part of a case is evidence: its photo and location can no longer change.
        if (! $locationEditable) {
            unset($validated['image'], $validated['latitude'], $validated['longitude'], $validated['city_id'], $validated['district_id'], $validated['quartier_id']);
        } else {
            $this->ensurePinInCity($validated);
            $validated = $this->fillAreaFromPin($validated);

            if ($request->hasFile('image')) {
                $this->uploads->delete($report->image);
                $validated['image'] = $this->uploads->store($request->file('image'), 'reports');
            }
        }

        $report->update($validated);

        return $this->saved($request, __('flash.report_updated'));
    }

    public function destroy(Report $report)
    {
        // Ensure user owns the report
        if ($report->user_id !== Auth::id()) {
            abort(403);
        }

        if ($report->dossier_id) {
            abort(403, 'This report is part of a case and can no longer be deleted.');
        }

        // What was fixed stays on record; an admin can still remove it.
        if (! $report->deletableByReporter()) {
            abort(403, __('report.cannot_delete_resolved'));
        }

        // Their own report, so gone for good, photo included. Only what an
        // admin deletes can be restored.
        $this->uploads->delete($report->image);

        $report->forceDelete();

        return redirect()->route('dashboard')->with('success', __('flash.report_deleted'));
    }

    /**
     * To the dashboard with a confirmation. The report form sends itself in the
     * background, to keep the chosen photo on screen if it is refused, and is
     * told where to go instead of being redirected.
     */
    private function saved(Request $request, string $message)
    {
        if ($request->expectsJson()) {
            $request->session()->flash('success', $message);

            return response()->json(['redirect' => route('dashboard')]);
        }

        return redirect()->route('dashboard')->with('success', $message);
    }

    /**
     * Pin rules shared by store() and update(): the same box LocationResolver
     * accepts, so a point the resolver could never place is refused up front.
     *
     * @return array<string, string>
     */
    private function pointRules(bool $required): array
    {
        $presence = $required ? 'required' : 'nullable';
        [$minLat, $maxLat, $minLng, $maxLng] = LocationResolver::SUPPORTED_AREA;

        return [
            'latitude' => "{$presence}|numeric|between:{$minLat},{$maxLat}",
            'longitude' => "{$presence}|numeric|between:{$minLng},{$maxLng}",
        ];
    }

    /**
     * A city with a known boundary only takes pins inside it: the form can
     * still send "Salé" with a pin across the river in Rabat.
     */
    private function ensurePinInCity(array $validated): void
    {
        if (! isset($validated['latitude'], $validated['longitude'], $validated['city_id'])) {
            return;
        }

        $city = City::find($validated['city_id']);

        if ($city?->hasBoundary() && ! $city->contains((float) $validated['latitude'], (float) $validated['longitude'])) {
            throw ValidationException::withMessages([
                'latitude' => __('validation.outside_coverage', [
                    'cities' => City::where('active', true)->get()->pluck('display_name')->join(app()->getLocale() === 'ar' ? '، ' : ', '),
                ]),
            ]);
        }
    }

    /**
     * Fill in district and quartier from the pin when the form left them empty
     * (a pin placed by hand, or JavaScript that never ran). A choice the
     * citizen made in the dropdowns is kept: validation already checked it
     * belongs to the chosen city.
     */
    private function fillAreaFromPin(array $validated): array
    {
        if (! isset($validated['latitude'], $validated['longitude']) || filled($validated['district_id'] ?? null)) {
            return $validated;
        }

        $resolved = $this->locationResolver->resolve((float) $validated['latitude'], (float) $validated['longitude']);

        // Only when the pin really sits in the city the citizen chose.
        if ((int) $resolved['city_id'] === (int) ($validated['city_id'] ?? 0)) {
            $validated['district_id'] = $resolved['district_id'];
            $validated['quartier_id'] = $resolved['quartier_id'];
        }

        return $validated;
    }

    public function getQuartierCoordinates(Quartier $quartier)
    {
        return response()->json([
            'latitude' => $quartier->latitude,
            'longitude' => $quartier->longitude,
            'name_fr' => $quartier->name_fr,
            'name_ar' => $quartier->name_ar,
        ]);
    }

    /**
     * Reverse-lookup the admin area for a map pin, so the create form can show
     * the user which city/district/quartier their report will be filed under
     * before they submit. Uses the same resolver store() does, so the preview
     * can't drift from what actually gets saved.
     */
    public function resolveLocation(Request $request)
    {
        $validated = $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
        ]);

        $lat = (float) $validated['lat'];
        $lng = (float) $validated['lng'];

        if (!$this->locationResolver->isWithinSupportedArea($lat, $lng)) {
            return response()->json([
                'outside_area' => true,
                'city_id' => null, 'city' => null,
                'district_id' => null, 'district' => null,
                'quartier_id' => null, 'quartier' => null,
            ]);
        }

        $resolved = $this->locationResolver->resolve($lat, $lng);

        // In Morocco but in no city Madinup covers (e.g. Rabat, across the river from Salé).
        if (! $resolved['city_id']) {
            return response()->json([
                'outside_area' => true,
                'city_id' => null, 'city' => null,
                'district_id' => null, 'district' => null,
                'quartier_id' => null, 'quartier' => null,
            ]);
        }

        $city = $resolved['city_id'] ? City::find($resolved['city_id']) : null;
        $district = $resolved['district_id'] ? District::find($resolved['district_id']) : null;
        $quartier = $resolved['quartier_id'] ? Quartier::find($resolved['quartier_id']) : null;

        $isArabic = app()->getLocale() === 'ar';

        return response()->json([
            'outside_area' => false,
            'city_id' => $city?->id,
            'city' => $city?->display_name,
            'district_id' => $district?->id,
            'district' => $district ? ($isArabic ? $district->name_ar : $district->name_fr) : null,
            'quartier_id' => $quartier?->id,
            'quartier' => $quartier ? ($isArabic ? $quartier->name_ar : $quartier->name_fr) : null,
        ]);
    }

    public function storeComment(Request $request, Report $report)
    {
        // Hiding the form is not enough on its own: without this the endpoint
        // would still accept comments posted directly.
        abort_unless(config('features.comments'), 404);

        $request->validate([
            'comment' => 'required|string|max:1000',
        ]);

        $comment = $report->comments()->create([
            'user_id' => Auth::id(),
            'comment' => $request->comment,
        ]);

        // Load the comment with user relationship for response
        $comment->load('user');

        // If it's an AJAX request, return JSON
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'comment' => [
                    'id' => $comment->id,
                    'user' => $comment->user->name,
                    'text' => $comment->comment,
                    'created_at' => $comment->created_at->diffForHumans(),
                ],
            ]);
        }

        return redirect()->back()->with('success', 'Comment submitted successfully.');
    }
}
