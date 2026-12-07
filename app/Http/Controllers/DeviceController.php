<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\Attempt;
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

    /**
     * Heartbeat perangkat (v5 §6.7.4): status berkala dari perangkat /
     * browser siswa — baterai, jaringan, versi aplikasi, status
     * aplikasi depan/latar, dan deteksi root. Yang dipantau hanya
     * status terkait ujian, BUKAN isi HP siswa.
     */
    public function heartbeat(Request $request)
    {
        $data = $request->validate([
            'battery_level' => 'nullable|integer|min:0|max:100',
            'network_type' => 'nullable|string|max:32',
            'app_version' => 'nullable|string|max:32',
            'app_state' => 'nullable|in:foreground,background',
            'is_rooted' => 'nullable|boolean',
        ]);

        $device = $this->devices->deviceFromRequest($request);
        if (! $device || (int) $device->user_id !== (int) $request->user()->id) {
            return response()->json(['ok' => false, 'message' => 'Perangkat belum terdaftar.'], 404);
        }

        $device->fill([
            'battery_level' => $data['battery_level'] ?? $device->battery_level,
            'network_type' => $data['network_type'] ?? $device->network_type,
            'app_version' => $data['app_version'] ?? $device->app_version,
            'app_state' => $data['app_state'] ?? $device->app_state,
            'is_rooted' => $data['is_rooted'] ?? $device->is_rooted,
            'last_heartbeat_at' => now(),
            'last_seen_at' => now(),
        ]);
        $device->save();

        // Peringatan perangkat (v5 §6.7.4).
        $hasActiveAttempt = Attempt::where('user_id', $request->user()->id)
            ->where('status', 'started')->exists();

        if ($hasActiveAttempt && $device->battery_level !== null && $device->battery_level < 15) {
            Alert::raise(
                'perangkat', 'waspada',
                'Baterai di bawah 15% saat ujian: '.($request->user()->name ?? ('siswa #'.$request->user()->id)),
                'Perangkat '.($device->device_name ?? $device->device_id).' baterai '.$device->battery_level.'% saat ujian berjalan. Ingatkan siswa untuk mengisi daya.',
                'device', $device->id
            );
        }

        if ($device->is_rooted) {
            Alert::raise(
                'perangkat', 'kritis',
                'Perangkat ter-root terdeteksi: '.($request->user()->name ?? ('siswa #'.$request->user()->id)),
                'Perangkat '.($device->device_name ?? $device->device_id).' melaporkan status root. Perlu dicek proktor/teknisi.',
                'device', $device->id
            );
        }

        $minVersion = config('app.min_app_version', '1.0.0');
        if ($device->app_version && version_compare($device->app_version, $minVersion, '<')) {
            Alert::raise(
                'perangkat', 'waspada',
                'Versi aplikasi lama: '.($request->user()->name ?? ('siswa #'.$request->user()->id)),
                'Perangkat memakai versi aplikasi '.$device->app_version.' (minimum '.$minVersion.'). Minta siswa memperbarui aplikasi.',
                'device', $device->id
            );
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Peristiwa perangkat dari klien (v5 §6.7.2): pindah aplikasi,
     * aplikasi ke latar/depan — dipakai deteksi anomali.
     */
    public function event(Request $request)
    {
        $data = $request->validate([
            'type' => 'required|in:app_switch,app_background,app_foreground',
            'detail' => 'nullable|string|max:500',
        ]);

        $device = $this->devices->deviceFromRequest($request);
        if (! $device || (int) $device->user_id !== (int) $request->user()->id) {
            return response()->json(['ok' => false, 'message' => 'Perangkat belum terdaftar.'], 404);
        }

        $this->devices->logEvent($device, $request->user(), $data['type'], [
            'detail' => $data['detail'] ?? null,
        ]);

        if (in_array($data['type'], ['app_switch', 'app_background'], true)) {
            $device->increment('switch_count');
        }

        $device->update(['last_seen_at' => now()]);

        return response()->json(['ok' => true]);
    }
}
