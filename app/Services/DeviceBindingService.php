<?php

namespace App\Services;

use App\Models\Device;
use App\Models\DeviceBinding;
use App\Models\DeviceEvent;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Device binding (v5 §3.7): satu akun terkunci ke satu perangkat
 * terdaftar; pergantian perangkat harus disetujui Admin.
 *
 * CATATAN JUJUR — BATAS DI WEB: browser tidak bisa dikunci seperti
 * aplikasi native. Di web, binding bersifat peringatan + log: attempt
 * dari perangkat tak terikat tetap bisa dimulai, tetapi dicatat sebagai
 * peristiwa perangkat dan ditampilkan sebagai peringatan ke siswa dan
 * proktor. Pemblokiran keras berlaku di aplikasi Flutter (minggu 10–11).
 */
class DeviceBindingService
{
    /**
     * Sidik perangkat dari request: hash(user-agent + id perangkat klien).
     * Id perangkat klien dikirim lewat header X-Device-Id (dibuat JS dan
     * disimpan di localStorage) atau cookie ujian_device_id.
     */
    public function fingerprintFromRequest(Request $request): string
    {
        $clientId = $request->header('X-Device-Id')
            ?: $request->cookie('ujian_device_id')
            ?: '';
        $ua = (string) $request->userAgent();

        return hash('sha256', $ua . '|' . $clientId);
    }

    /**
     * Id perangkat klien (UUID dari JS) atau turunan dari sidik bila
     * klien tidak mengirimkannya.
     */
    public function clientDeviceId(Request $request): string
    {
        $clientId = $request->header('X-Device-Id')
            ?: $request->cookie('ujian_device_id');

        if ($clientId) {
            return substr((string) $clientId, 0, 64);
        }

        return 'web-' . substr($this->fingerprintFromRequest($request), 0, 32);
    }

    /**
     * Daftarkan perangkat pengguna (dipanggil saat login / membuka
     * daftar ujian). Perangkat pertama otomatis terikat; perangkat
     * berikutnya berstatus pending dan tidak terikat.
     *
     * @return array{device: Device, bound: bool, is_new: bool, message: string}
     */
    public function registerDevice(User $user, Request $request, ?string $deviceName = null): array
    {
        $deviceId = $this->clientDeviceId($request);

        return DB::transaction(function () use ($user, $request, $deviceId, $deviceName) {
            $device = Device::firstOrCreate(
                ['user_id' => $user->id, 'device_id' => $deviceId],
                [
                    'device_name' => $deviceName ?: $this->guessDeviceName($request),
                    'user_agent' => (string) $request->userAgent(),
                    'ip_address' => $request->ip(),
                    'status' => 'active',
                    'last_seen_at' => now(),
                ]
            );

            $isNew = $device->wasRecentlyCreated;

            if (! $isNew) {
                $device->last_seen_at = now();
                $device->ip_address = $request->ip();
                $device->save();
            }

            $activeBinding = $this->activeBindingFor($user);

            if (! $activeBinding) {
                // Perangkat pertama: ikat otomatis.
                DeviceBinding::create([
                    'user_id' => $user->id,
                    'device_id' => $device->id,
                    'status' => 'active',
                    'reason' => 'Perangkat pertama — terikat otomatis.',
                ]);
                $this->logEvent($device, $user, 'device_bound', ['auto' => true]);
                $device->status = 'active';
                $device->save();

                return [
                    'device' => $device->fresh(),
                    'bound' => true,
                    'is_new' => $isNew,
                    'message' => 'Perangkat ini terikat ke akun Anda.',
                ];
            }

            if ((int) $activeBinding->device_id === (int) $device->id) {
                return [
                    'device' => $device->fresh(),
                    'bound' => true,
                    'is_new' => $isNew,
                    'message' => 'Perangkat ini adalah perangkat terikat Anda.',
                ];
            }

            // Perangkat lain: catat, tetapi tidak terikat.
            $device->status = 'pending';
            $device->save();
            $this->logEvent($device, $user, 'device_unbound_login', [
                'bound_device_id' => $activeBinding->device_id,
            ]);

            return [
                'device' => $device->fresh(),
                'bound' => false,
                'is_new' => $isNew,
                'message' => 'Perangkat ini belum terikat ke akun Anda. Minta persetujuan Admin untuk mengganti perangkat terikat.',
            ];
        });
    }

    /**
     * Binding aktif pengguna (bila ada).
     */
    public function activeBindingFor(User $user): ?DeviceBinding
    {
        return DeviceBinding::where('user_id', $user->id)
            ->where('status', 'active')
            ->first();
    }

    /**
     * Perangkat pengguna ini dari request (berdasarkan id perangkat
     * klien). Mengembalikan null bila perangkat belum terdaftar.
     */
    public function deviceFromRequest(Request $request): ?Device
    {
        $user = $request->user();
        if (! $user) {
            return null;
        }

        return Device::where('user_id', $user->id)
            ->where('device_id', $this->clientDeviceId($request))
            ->first();
    }

    /**
     * Periksa apakah perangkat pada request ini adalah perangkat terikat
     * pengguna. Di web: kembalikan peringatan + catat peristiwa bila
     * tidak terikat (bukan pemblokiran keras).
     *
     * @return array{bound: bool, warning: string|null, device: Device|null}
     */
    public function checkAttemptDevice(User $user, Request $request): array
    {
        $deviceId = $this->clientDeviceId($request);
        $device = Device::where('user_id', $user->id)
            ->where('device_id', $deviceId)
            ->first();

        $activeBinding = $this->activeBindingFor($user);

        if (! $activeBinding) {
            return ['bound' => true, 'warning' => null, 'device' => $device];
        }

        if ($device && (int) $activeBinding->device_id === (int) $device->id) {
            return ['bound' => true, 'warning' => null, 'device' => $device];
        }

        if ($device) {
            $this->logEvent($device, $user, 'attempt_unbound_device', [
                'bound_device_id' => $activeBinding->device_id,
            ]);
        }

        return [
            'bound' => false,
            'warning' => 'Anda mengerjakan dari perangkat yang tidak terikat ke akun ini. Kejadian ini dicatat dan akan terlihat oleh proktor. Bila ini perangkat Anda yang baru, ajukan pergantian perangkat ke Admin.',
            'device' => $device,
        ];
    }

    /**
     * Ajukan pergantian perangkat terikat ke perangkat ini.
     */
    public function requestSwitch(User $user, Device $device, string $reason): DeviceBinding
    {
        return DB::transaction(function () use ($user, $device, $reason) {
            $existing = DeviceBinding::where('user_id', $user->id)
                ->where('device_id', $device->id)
                ->where('status', 'pending')
                ->first();

            if ($existing) {
                return $existing;
            }

            $binding = DeviceBinding::create([
                'user_id' => $user->id,
                'device_id' => $device->id,
                'status' => 'pending',
                'reason' => $reason,
            ]);

            $this->logEvent($device, $user, 'switch_requested', [
                'binding_id' => $binding->id,
                'reason' => $reason,
            ]);

            return $binding;
        });
    }

    /**
     * Tinjau pengajuan pergantian perangkat (Admin).
     */
    public function reviewSwitch(DeviceBinding $binding, User $reviewer, bool $approve): DeviceBinding
    {
        return DB::transaction(function () use ($binding, $reviewer, $approve) {
            $binding = $binding->fresh();

            if ($binding->status !== 'pending') {
                return $binding;
            }

            if ($approve) {
                // Lepas binding aktif lama pengguna ini.
                DeviceBinding::where('user_id', $binding->user_id)
                    ->where('status', 'active')
                    ->update(['status' => 'released']);

                $binding->status = 'active';
                $device = $binding->device;
                $device->status = 'active';
                $device->save();
                $this->logEvent($device, $binding->user, 'switch_approved', [
                    'binding_id' => $binding->id,
                    'reviewed_by' => $reviewer->id,
                ]);
            } else {
                $binding->status = 'rejected';
                $this->logEvent($binding->device, $binding->user, 'switch_rejected', [
                    'binding_id' => $binding->id,
                    'reviewed_by' => $reviewer->id,
                ]);
            }

            $binding->reviewed_by = $reviewer->id;
            $binding->reviewed_at = now();
            $binding->save();

            return $binding;
        });
    }

    /**
     * Catat peristiwa perangkat.
     */
    public function logEvent(Device $device, ?User $user, string $type, array $metadata = []): DeviceEvent
    {
        return DeviceEvent::create([
            'device_id' => $device->id,
            'user_id' => $user?->id,
            'event_type' => $type,
            'metadata' => $metadata,
        ]);
    }

    /**
     * Tebak nama perangkat dari user-agent (untuk tampilan).
     */
    protected function guessDeviceName(Request $request): string
    {
        $ua = (string) $request->userAgent();

        if (str_contains($ua, 'Android')) {
            return 'Perangkat Android (web)';
        }
        if (str_contains($ua, 'iPhone') || str_contains($ua, 'iPad')) {
            return 'Perangkat iOS (web)';
        }
        if (str_contains($ua, 'Windows')) {
            return 'PC Windows (web)';
        }
        if (str_contains($ua, 'Macintosh')) {
            return 'Mac (web)';
        }
        if (str_contains($ua, 'Linux')) {
            return 'PC Linux (web)';
        }

        return 'Perangkat web';
    }
}
