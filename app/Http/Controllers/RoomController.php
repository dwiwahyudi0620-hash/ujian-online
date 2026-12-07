<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Ruangan ujian (v5 §6.2 "Sesi & ruangan" & §6.7.1): CRUD ruangan
 * + penugasan Pengawas per ruangan.
 */
class RoomController extends Controller
{
    /**
     * Daftar ruangan + pengawasnya.
     */
    public function index()
    {
        $rooms = Room::with(['supervisors', 'sessions'])
            ->orderBy('name')
            ->paginate(20);

        return view('rooms.index', compact('rooms'));
    }

    /**
     * Form buat ruangan.
     */
    public function create()
    {
        return view('rooms.create');
    }

    /**
     * Simpan ruangan baru.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'location' => 'nullable|string|max:255',
            'capacity' => 'required|integer|min:1|max:500',
        ]);

        $room = Room::create($data);

        return redirect()->route('rooms.index')
            ->with('success', 'Ruangan '.$room->name.' dibuat.');
    }

    /**
     * Tugaskan Pengawas ke ruangan ini (dicari via email akun).
     */
    public function assignSupervisor(Request $request, Room $room)
    {
        $data = $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);

        $user = User::where('email', $data['email'])->firstOrFail();
        if ($user->role !== 'pengawas') {
            return back()->withErrors('Hanya akun Pengawas yang bisa ditugaskan ke ruangan.');
        }

        $room->supervisors()->syncWithoutDetaching([$user->id]);

        return back()->with('success', 'Pengawas '.$user->name.' ditugaskan ke '.$room->name.'.');
    }

    /**
     * Lepas Pengawas dari ruangan ini.
     */
    public function removeSupervisor(Room $room, User $user)
    {
        $room->supervisors()->detach($user->id);

        return back()->with('success', 'Pengawas '.$user->name.' dilepas dari '.$room->name.'.');
    }
}
