<?php

namespace App\Http\Controllers;

use App\Models\BodyMeasurement;
use Illuminate\Http\Request;

class BodyMeasurementController extends Controller
{
    public function index(Request $request)
    {
        $measurements = BodyMeasurement::where('user_id', $request->user()->id)
            ->orderBy('measurement_date', 'desc')
            ->get();

        return response()->json($measurements);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'measurement_date' => 'required|date',
            'weight' => 'required|numeric|min:0|max:999',
            'biceps' => 'nullable|numeric|min:0|max:999',
            'forearm' => 'nullable|numeric|min:0|max:999',
            'chest' => 'nullable|numeric|min:0|max:999',
            'waist' => 'nullable|numeric|min:0|max:999',
            'thigh' => 'nullable|numeric|min:0|max:999',
            'calf' => 'nullable|numeric|min:0|max:999',
            'notes' => 'nullable|string|max:1000',
        ]);

        $measurement = BodyMeasurement::create([
            'user_id' => $request->user()->id,
            ...$validated,
        ]);

        return response()->json($measurement, 201);
    }

    public function update(Request $request, BodyMeasurement $bodyMeasurement)
    {
        // Ensure user owns this measurement
        if ($bodyMeasurement->user_id !== $request->user()->id) {
            abort(403);
        }

        $validated = $request->validate([
            'measurement_date' => 'required|date',
            'weight' => 'required|numeric|min:0|max:999',
            'biceps' => 'nullable|numeric|min:0|max:999',
            'forearm' => 'nullable|numeric|min:0|max:999',
            'chest' => 'nullable|numeric|min:0|max:999',
            'waist' => 'nullable|numeric|min:0|max:999',
            'thigh' => 'nullable|numeric|min:0|max:999',
            'calf' => 'nullable|numeric|min:0|max:999',
            'notes' => 'nullable|string|max:1000',
        ]);

        $bodyMeasurement->update($validated);

        return response()->json($bodyMeasurement);
    }

    public function destroy(Request $request, BodyMeasurement $bodyMeasurement)
    {
        // Ensure user owns this measurement
        if ($bodyMeasurement->user_id !== $request->user()->id) {
            abort(403);
        }

        $bodyMeasurement->delete();

        return response()->json(['message' => 'Medición eliminada exitosamente']);
    }
}
