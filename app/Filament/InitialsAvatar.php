<?php

namespace App\Filament;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Illuminate\Database\Eloquent\Model;

class InitialsAvatar implements AvatarProvider
{
    public function get(Model $record): string
    {
        $names = preg_split('/\s+/u', trim($record->name ?: 'GREECO'));
        $letters = collect($names)->take(-2)->map(fn ($word) => mb_substr($word, 0, 1))->implode('');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="80" height="80">'
            .'<rect width="80" height="80" fill="#10634f"/>'
            .'<text x="40" y="51" font-family="sans-serif" font-weight="600" font-size="30" text-anchor="middle" fill="white">'
            .e(mb_strtoupper($letters)).'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
