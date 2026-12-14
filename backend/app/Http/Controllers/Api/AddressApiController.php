<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Address;
use Illuminate\Http\Request;

class AddressApiController extends Controller
{
    public function index(Request $request)
    {
        $addresses = Address::where('user_id', $request->user()->id)
            ->orderBy('is_default', 'desc')
            ->latest()
            ->get();

        return response()->json($addresses);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'label'          => 'required|string|max:50',
            'recipient_name' => 'required|string|max:100',
            'phone'          => 'required|string|max:20',
            'address'        => 'required|string',
            'city'           => 'required|string|max:100',
            'province'       => 'nullable|string|max:100',
            'postal_code'    => 'required|string|max:10',
            'is_default'     => 'nullable|boolean',
        ]);

        $userId = $request->user()->id;
        $isFirst = Address::where('user_id', $userId)->count() === 0;
        $isDefault = $isFirst || !empty($validated['is_default']);

        if ($isDefault) {
            Address::where('user_id', $userId)->update(['is_default' => false]);
        }

        $address = Address::create([
            'user_id'        => $userId,
            'label'          => $validated['label'],
            'recipient_name' => $validated['recipient_name'],
            'phone'          => $validated['phone'],
            'address'        => $validated['address'],
            'city'           => $validated['city'],
            'province'       => $validated['province'] ?? '',
            'postal_code'    => $validated['postal_code'],
            'is_default'     => $isDefault,
        ]);

        return response()->json($address, 201);
    }

    public function update(Request $request, $id)
    {
        $userId = $request->user()->id;
        $address = Address::where('user_id', $userId)->where('id', $id)->firstOrFail();

        $validated = $request->validate([
            'label'          => 'sometimes|required|string|max:50',
            'recipient_name' => 'sometimes|required|string|max:100',
            'phone'          => 'sometimes|required|string|max:20',
            'address'        => 'sometimes|required|string',
            'city'           => 'sometimes|required|string|max:100',
            'province'       => 'nullable|string|max:100',
            'postal_code'    => 'sometimes|required|string|max:10',
            'is_default'     => 'nullable|boolean',
        ]);

        if (!empty($validated['is_default'])) {
            Address::where('user_id', $userId)->where('id', '!=', $id)->update(['is_default' => false]);
        }

        $address->update($validated);

        return response()->json($address);
    }

    public function destroy(Request $request, $id)
    {
        $userId = $request->user()->id;
        $address = Address::where('user_id', $userId)->where('id', $id)->firstOrFail();

        $wasDefault = $address->is_default;
        $address->delete();

        // Jika alamat default dihapus, tetapkan alamat lain jika ada
        if ($wasDefault) {
            $next = Address::where('user_id', $userId)->first();
            if ($next) {
                $next->update(['is_default' => true]);
            }
        }

        return response()->json(['message' => 'Alamat berhasil dihapus.']);
    }

    public function setDefault(Request $request, $id)
    {
        $userId = $request->user()->id;
        $address = Address::where('user_id', $userId)->where('id', $id)->firstOrFail();

        Address::where('user_id', $userId)->update(['is_default' => false]);
        $address->update(['is_default' => true]);

        return response()->json(['message' => 'Alamat utama berhasil diperbarui.', 'address' => $address]);
    }
}
