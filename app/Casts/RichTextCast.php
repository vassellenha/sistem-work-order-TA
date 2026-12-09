<?php

namespace App\Casts;

use App\Support\RichText;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Kolom berformat disaring DUA KALI: saat ditulis dan saat dibaca.
 *
 * Saat ditulis supaya yang tersimpan sudah bersih, dari pintu mana pun ia
 * datang (formulir, seeder). Saat dibaca supaya baris lama — teks polos
 * dari sebelum editor ini ada, atau baris yang ditulis langsung ke database —
 * sampai ke layar dalam bentuk yang sama amannya. Layar menampilkannya sebagai
 * HTML, jadi tidak boleh ada jalan yang melewati penyaring.
 *
 * @implements CastsAttributes<string|null, string|null>
 */
class RichTextCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return RichText::normalize($value === null ? null : (string) $value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = (string) $value;

        return RichText::isBlank($value) ? '' : RichText::normalize($value);
    }
}
