<?php

namespace App\Services;

/** Mengubah QRIS statis menjadi QRIS dengan nominal terisi. */
class Qris
{
    public static function dinamis(string $statis, int $nominal): string
    {
        $tlv = fn (string $tag, string $val) => $tag . sprintf('%02d', strlen($val)) . $val;
        $hasil = '';

        for ($i = 0; $i < strlen($statis); $i += 4 + $len) {
            $tag = substr($statis, $i, 2);
            $len = (int) substr($statis, $i + 2, 2);
            $val = substr($statis, $i + 4, $len);

            if ($tag === '54' || $tag === '63') continue;   // nominal & CRC lama
            if ($tag === '01') $val = '12';                 // tandai dinamis
            if ($tag === '58') $hasil .= $tlv('54', (string) $nominal);
            $hasil .= $tlv($tag, $val);
        }

        return $hasil . '6304' . self::crc($hasil . '6304');
    }

    private static function crc(string $data): string
    {
        $crc = 0xFFFF;
        foreach (str_split($data) as $c) {
            $crc ^= ord($c) << 8;
            for ($b = 0; $b < 8; $b++) {
                $crc = (($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1)) & 0xFFFF;
            }
        }

        return sprintf('%04X', $crc);
    }
}
