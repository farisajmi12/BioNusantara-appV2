<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserRestriction;
use App\Services\RestrictionService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RestrictionController extends Controller
{
    /** Mute atau ban manual dengan lama yang diatur admin. */
    public function store(Request $request, RestrictionService $restrictions)
    {
        $permanent = $request->boolean('permanent');

        $validated = $request->validate([
            'user_id'        => ['required', 'integer', 'exists:users,id'],
            'type'           => ['required', Rule::in([UserRestriction::TYPE_MUTE, UserRestriction::TYPE_BAN])],
            'permanent'      => ['required', 'boolean'],
            'duration_value' => $permanent ? ['nullable'] : ['required', 'integer', 'min:1', 'max:3650'],
            'duration_unit'  => $permanent ? ['nullable'] : ['required', Rule::in(['hours', 'days'])],
            'reason'         => ['required', 'string', 'max:500'],
            'hide_comments'  => ['sometimes', 'boolean'],
        ], [
            'reason.required'         => 'Alasan wajib diisi.',
            'duration_value.required' => 'Lama hukuman wajib diisi.',
        ]);

        $endsAt = null;
        if (! $permanent) {
            $value  = (int) $validated['duration_value'];
            $endsAt = $validated['duration_unit'] === 'hours' ? now()->addHours($value) : now()->addDays($value);
        }

        $user = User::findOrFail($validated['user_id']);

        $restrictions->impose(
            $user,
            $validated['type'],
            $endsAt,
            $validated['reason'],
            $request->user(),
            $request->boolean('hide_comments')
        );

        $label = $validated['type'] === UserRestriction::TYPE_BAN ? 'diban' : 'di-mute';

        return back()->with('success', "{$user->name} berhasil {$label}.");
    }

    /** Cabut hukuman sebelum waktunya habis. */
    public function destroy(Request $request, UserRestriction $restriction, RestrictionService $restrictions)
    {
        if (! $restriction->isActive()) {
            return back()->with('error', 'Hukuman ini sudah tidak berlaku.');
        }

        $restrictions->lift($restriction, $request->user());

        return back()->with('success', 'Hukuman dicabut.');
    }
}
