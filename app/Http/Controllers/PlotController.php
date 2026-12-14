<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePlotRequest;
use App\Models\Plot;
use App\Models\PlotReservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class PlotController extends Controller
{
    /**
     * Display a listing of the resource.
     * Includes Bounding Box querying for map viewport lazy loading.
     */
    public function index(Request $request)
    {
        $query = Plot::query()->withGeoJson();

        // Bounding box filter for viewport lazy loading
        if ($request->has('bbox')) {
            $bbox = explode(',', $request->query('bbox'));
            if (count($bbox) === 4) {
                $query->withinBoundingBox((float)$bbox[0], (float)$bbox[1], (float)$bbox[2], (float)$bbox[3]);
            }
        }

        // Location filters
        if ($request->filled('governorate_id')) {
            $query->where('governorate_id', $request->integer('governorate_id'));
        }

        if ($request->filled('region_id')) {
            $query->where('region_id', $request->integer('region_id'));
        }

        $plots = $query->get();

        // Format as GeoJSON FeatureCollection for Mapbox / Leaflet
        $features = $plots->map(function ($plot) {
            return [
                'type' => 'Feature',
                'id' => $plot->id,
                'geometry' => json_decode($plot->geometry_geojson),
                'properties' => [
                    'plot_number' => $plot->plot_number,
                    'status' => $plot->status,
                    'usage_type' => $plot->usage_type,
                    'direction' => $plot->direction,
                    'price' => $plot->price,
                    'calculated_area' => $plot->calculated_area,
                    'declared_area' => $plot->declared_area,
                    'governorate_id' => $plot->governorate_id,
                    'region_id' => $plot->region_id,
                    'category' => $plot->category,
                    'building_type' => $plot->building_type,
                    'images' => $plot->images ?? [],
                    'id' => $plot->id,
                ]
            ];
        });

        return response()->json([
            'type' => 'FeatureCollection',
            'features' => $features
        ]);
    }

    /**
     * Displays the tabular administration view for Plots.
     */
    public function indexAdmin(Request $request)
    {
        $query = Plot::with(['governorate', 'region'])->latest();

        // Multi-tenant Isolation: Real Estate Offices only view their designated records!
        if ($request->user()->isOffice()) {
            $query->where('user_id', $request->user()->id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('plot_number', 'like', "%{$search}%")
                  ->orWhere('usage_type', 'like', "%{$search}%")
                  ->orWhereHas('governorate', function($g) use ($search) {
                      $g->where('name', 'like', "%{$search}%");
                  })
                  ->orWhereHas('region', function($r) use ($search) {
                      $r->where('name', 'like', "%{$search}%");
                  });
            });
        }

        $plots = $query->paginate(20)->withQueryString();
        
        return \Inertia\Inertia::render('PlotsList', [
            'plots'   => $plots,
            'filters' => $request->only(['search'])
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StorePlotRequest $request)
    {
        $validated = $request->validated();

        try {
            DB::beginTransaction();

            $plot = new Plot();
            $plot->fill($validated);
            
            // 🔗 Connect Plot ownership to the creator (Admin/Office) for Multi-tenant security!
            $plot->user_id = $request->user()->id;
            
            // If the geometry is a GeoJSON string, we convert it to WKT (Well-Known Text)
            $geometryInput = $validated['geometry'];
            
            if (str_contains($geometryInput, 'coordinates')) {
                $wktResult = DB::selectOne("SELECT ST_AsText(ST_GeomFromGeoJSON(?)) as wkt", [$geometryInput]);
                $plot->geometry = $wktResult->wkt;
            } else {
                $plot->geometry = $geometryInput; 
            }

            // Handle Multiple Image Uploads securely
            if ($request->hasFile('images')) {
                $uploaded = [];
                foreach ($request->file('images') as $file) {
                    $path = $file->store('plots', 'public');
                    $uploaded[] = '/storage/' . $path; 
                }
                $plot->images = $uploaded;
            }

            $plot->save();

            DB::commit();

            return back()->with('success', 'Plot saved successfully');

        } catch (\InvalidArgumentException $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()]);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'An error occurred while saving the plot. ' . $e->getMessage()]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $plot = Plot::withGeoJson()->findOrFail($id);
        return response()->json($plot);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(StorePlotRequest $request, string $id)
    {
        $validated = $request->validated();

        try {
            DB::beginTransaction();

            $plot = Plot::findOrFail($id);
            
            // Only fill fields that were explicitly sent in the request to prevent nulling existing data
            $fillData = $request->only(array_keys($validated));
            unset($fillData['geometry']); // Handled explicitly below to prevent nulling spatial data
            $plot->fill($fillData);
            
            // Only update geometry if provided
            if (isset($validated['geometry'])) {
                $geometryInput = $validated['geometry'];
                if (str_contains($geometryInput, 'coordinates')) {
                    $wktResult = DB::selectOne("SELECT ST_AsText(ST_GeomFromGeoJSON(?)) as wkt", [$geometryInput]);
                    $plot->geometry = $wktResult->wkt;
                } else {
                    $plot->geometry = $geometryInput; 
                }
            }

            // Also allow updating status explicitly if it's sent in the request
            if ($request->has('status')) {
                $plot->status = $request->input('status');
            }

            // Handle Multiple Image Uploads securely
            if ($request->hasFile('images')) {
                $uploaded = [];
                foreach ($request->file('images') as $file) {
                    $path = $file->store('plots', 'public');
                    $uploaded[] = '/storage/' . $path; 
                }
                $plot->images = $uploaded;
            }

            $plot->save();

            DB::commit();

            return back()->with('success', 'Plot updated successfully');

        } catch (\InvalidArgumentException $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()]);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'An error occurred while updating the plot. ' . $e->getMessage()]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Plot $plot)
    {
        $plot->delete();
        
        if ($request->wantsJson()) {
            return response()->json(['message' => 'Plot deleted successfully']);
        }

        return back()->with('success', 'تم حذف المحضر بنجاح');
    }

    /**
     * Book a plot.
     */
    public function book(Request $request, Plot $plot)
    {
        // For demonstration, if no user is logged in, we can proceed or require auth
        $userId = Auth::id() ?? 1; // Assuming user 1 for guests if no auth is set up yet

        try {
            DB::beginTransaction();

            // Pessimistic lock
            $lockedPlot = Plot::where('id', $plot->id)->lockForUpdate()->first();

            if ($lockedPlot->status !== Plot::STATUS_AVAILABLE) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'هذا المحضر غير متاح للحجز'], 400);
            }

            // Create reservation
            PlotReservation::create([
                'plot_id' => $lockedPlot->id,
                'user_id' => $userId,
                'status'  => 'active',
                'expires_at' => now()->addDays(3),
            ]);

            // Update plot status
            $lockedPlot->status = Plot::STATUS_RESERVED;
            $lockedPlot->save();

            DB::commit();

            return response()->json(['success' => true, 'message' => 'تم حجز المحضر بنجاح!']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'حدث خطأ أثناء الحجز'], 500);
        }
    }
}
