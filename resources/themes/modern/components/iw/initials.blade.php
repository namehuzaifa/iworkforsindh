@props(['name' => ''])
{{ collect(preg_split('/\s+/', trim(str_replace('*', '', (string) $name))))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('') ?: '?' }}
