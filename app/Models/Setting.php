<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $primaryKey = 'key';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = ['key', 'value'];

    /**
     * คืนค่า setting — ถ้าค่าเป็น null หรือ empty string ให้ return $default
     * (ป้องกันกรณี form submit ส่ง empty string มา)
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $setting = static::find($key);
        if (!$setting || $setting->value === null || $setting->value === '') {
            return $default;
        }
        return $setting->value;
    }

    public static function set(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public static function allAsArray(): array
    {
        return static::all()->pluck('value', 'key')->toArray();
    }

    /**
     * อ่าน setting เป็น array (เก็บใน DB เป็น comma-separated string)
     * แยกชัด:
     *   - คีย์ยังไม่เคยตั้งค่า  → คืน $default
     *   - คีย์ถูกตั้งเป็น empty → คืน [] (admin ตั้งใจปิดทั้งหมด)
     *   - คีย์มีค่า "A,B"      → คืน ['A','B']
     */
    public static function getArray(string $key, array $default = []): array
    {
        $setting = static::find($key);
        if (!$setting) return $default;                  // never set → default

        $val = (string) ($setting->value ?? '');
        if ($val === '') return [];                      // explicitly empty → none

        return array_values(array_filter(array_map('trim', explode(',', $val))));
    }

    /**
     * บันทึก setting จาก array → comma-separated string
     */
    public static function setArray(string $key, array $values): void
    {
        static::set($key, implode(',', array_values(array_filter($values))));
    }
}
