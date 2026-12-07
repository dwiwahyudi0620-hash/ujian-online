<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\DeviceBinding;
use App\Services\DeviceBindingService;
use Illuminate\Http\Request;

/**
 * Perangkat & device binding (v5 §3.7): pendaftaran perangkat,
 * pengajuan pergantian perangkat, dan peninjauan Admin.
 */
class DeviceController extends Controller
{
    public function __construct(
        protected DeviceBindingService $devices,
    ) {
    }

    /**
     * Daftarkan perangkat dari browser (dipanggil JS). Mengembalikan
     * status pengikatan perangkat ini.
     */
    public function register(Request $request)
    {
        $result = $this->devices->registerDevice(
            $request->user(),
            $request,
            $request->input('device_name')
        );

        return response()->json([
            'device_id' => $result['device']->device_id,
            'device_name' => $result['device']->device_name,
            'bound' => $result['bound'],
            'is_new' => $result['is_new'],
            'message' => $result['message'],
        ]);
    }

    /**
     * Daftar perangkat + pengajuan pergantian (Admin).
     */
    public function index()
    {
        $devices = Device::with(['user', 'activeBinding'])
            ->orderByDesc('last_seen_at')
            ->paginate(25);

        $pendingSwitches = DeviceBinding::with(['user', 'device'])
            ->where('status', 'pending')
            ->orderBy('created_at')
            ->get();

        return view('devices.index', compact('devices', 'pendingSwitches'));
    }

    /**
     * Perangkat milik siswa ini + pengajuan pergantian.
     */
    public function mine(Request $request)
    {
        $user = $request->user();

        $devices = Device::where('user_id', $user->id)
            ->with('activeBinding')
            ->orderByDesc('last_seen_at')
            ->get();

        $activeBinding = $this->devices->activeBindingFor($user);

        $mySwitches = DeviceBinding::where('user_id', $user->id)
            ->with('device')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        return view('devices.mine', compact('devices', 'activeBinding', 'mySwitches'));
    }

    /**
     * Ajukan pergantian perangkat terikat ke perangkat ini.
     */
    public function requestSwitch(Request $request, Device $device)
    {
        $user = $request->user();

        if ((int) $device->user_id !== (int) $user->id) {
            abort(403, 'Perangkat ini bukan milik Anda.');
        }

        $data = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $activeBinding = $this->devices->activeBindingFor($user);
        if ($activeBinding && (int) $activeBinding->device_id === (int) $device->id) {
            return back()->withErrors('Perangkat ini sudah menjadi perangkat terikat Anda.');
        }

        $this->devices->requestSwitch($user, $device, $data['reason']);

        return back()->with('success', 'Pengajuan pergantian perangkat dikirim. Menunggu persetujuan Admin.');
    }

    /**
     * Setujui pergantian perangkat (Admin).
     */
    public function approve(Request $request, DeviceBinding $binding)
    {
        $this->devices->reviewSwitch($binding, $request->user(), true);

        return back()->with('success', 'Pergantian perangkat disetujui. Perangkat baru kini terikat.');
    }

    /**
     * Tolak pergantian perangkat (Admin).
     */
    public function reject(Request $request, DeviceBinding $binding)
    {
        $this->devices->reviewSwitch($binding, $request->user(), false);

        return back()->with('success', 'Pengajuan pergantian perangkat ditolak.');
    }
}
