<?php

namespace App\Domains\Communication\Models;

use Illuminate\Database\Eloquent\Model;

class CommunicationTemplate extends Model
{
    protected $fillable = [
        'name',
        'category',
        'channel',
        'subject',
        'body',
        'created_by',
    ];

    /**
     * Render dynamic template variables like {{nama_anggota}}, {{nama_proyek}}, etc.
     *
     * @param  array<string, string>  $variables
     */
    public static function renderBody(string $body, array $variables): string
    {
        $replacements = [];
        foreach ($variables as $key => $val) {
            $replacements['{{'.$key.'}}'] = $val;
        }

        return strtr($body, $replacements);
    }
}
