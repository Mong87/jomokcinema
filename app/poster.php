<?php
/** Poster film: URL gambar, atau gradasi warna bila gambar tidak ada. */

function poster_url(array $film): ?string
{
    $poster = $film['poster'] ?? '';
    if ($poster === '') return null;
    if (preg_match('#^https?://#', $poster)) return $poster;
    foreach ([$poster, preg_replace('/\.(jpe?g|png|webp)$/i', '.svg', $poster)] as $kandidat) {
        if (file_exists(ROOT_PATH . '/' . $kandidat)) return url($kandidat);
    }
    return null;
}

function poster_bg(array $film): string
{
    if ($url = poster_url($film)) return "url('" . e($url) . "')";
    $warna = [['#7a1f1f', '#2b0f0f'], ['#1f4d3a', '#0d2119'], ['#5a4a1f', '#231c0a'],
              ['#4a4a52', '#18181b'], ['#6b2d3c', '#240f15']][$film['id_film'] % 5];
    return "linear-gradient(135deg,{$warna[0]},{$warna[1]})";
}

function poster_style(array $film): string { return 'background-image:' . poster_bg($film); }
