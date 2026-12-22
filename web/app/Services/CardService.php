<?php

namespace App\Services;

use App\Models\Card;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Validation\ValidationException;

/**
 * FR-15: registrasi kartu RFID. UID dinormalisasi (hex besar tanpa pemisah),
 * disimpan bersama `uid_hash`, dan kartu yang sama tidak boleh terdaftar dua kali.
 */
class CardService
{
    public function register(string $uid, string $holderType, int $holderId): Card
    {
        $normalized = Card::normalizeUid($uid);

        if ($normalized === '' || ! ctype_xdigit($normalized)) {
            throw ValidationException::withMessages(['uid' => 'UID kartu harus berisi karakter hex.']);
        }

        if (! in_array($holderType, ['vendor', 'collector'], true)) {
            throw ValidationException::withMessages(['holder_type' => 'Pemegang kartu harus vendor atau collector.']);
        }

        $holder = $holderType === 'vendor' ? Vendor::find($holderId) : User::find($holderId);

        if (! $holder) {
            throw ValidationException::withMessages(['holder_id' => 'Pemegang kartu tidak ditemukan.']);
        }

        if (Card::query()->where('uid', $normalized)->orWhere('uid_hash', Card::hashUid($normalized))->exists()) {
            throw ValidationException::withMessages(['uid' => 'Kartu sudah terdaftar.']);
        }

        return Card::create([
            'uid' => $normalized,
            'uid_hash' => Card::hashUid($normalized),
            'holder_type' => $holderType,
            'holder_id' => $holderId,
            'is_active' => true,
        ]);
    }

    /** Nonaktifkan kartu; sync perangkat berikutnya menghapusnya dari whitelist. */
    public function deactivate(Card $card): Card
    {
        $card->update(['is_active' => false]);

        return $card->refresh();
    }
}
