<?php

namespace App\Support;

final class OptionsListe
{
    public const ELEMENTS_PAR_PAGE = 10;

    public static function normaliser(
        array $query,
        array $trisAutorises,
        array $filtresAutorises,
        string $triParDefaut,
        string $sensParDefaut = 'asc'
    ): array {
        $recherche = $query['q'] ?? '';
        $recherche = is_string($recherche) ? trim(substr($recherche, 0, 100)) : '';

        $filtre = $query['filtre'] ?? '';
        if (!is_string($filtre) || !in_array($filtre, $filtresAutorises, true)) {
            $filtre = '';
        }

        $tri = $query['tri'] ?? $triParDefaut;
        if (!is_string($tri) || !in_array($tri, $trisAutorises, true)) {
            $tri = $triParDefaut;
        }

        $sens = $query['sens'] ?? $sensParDefaut;
        $sens = is_string($sens) && strtolower($sens) === 'desc'
            ? 'desc'
            : ($sensParDefaut === 'desc' ? 'desc' : 'asc');

        $page = filter_var(
            $query['page'] ?? 1,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        return [
            'recherche' => $recherche,
            'filtre' => $filtre,
            'tri' => $tri,
            'sens' => $sens,
            'page' => $page === false ? 1 : $page,
        ];
    }

    public static function creerPagination(array $options, int $total, string $chemin): array
    {
        $nombrePages = max(1, (int) ceil($total / self::ELEMENTS_PAR_PAGE));
        $page = min($options['page'], $nombrePages);

        return [
            'page' => $page,
            'nombre_pages' => $nombrePages,
            'total' => $total,
            'decalage' => ($page - 1) * self::ELEMENTS_PAR_PAGE,
            'limite' => self::ELEMENTS_PAR_PAGE,
            'url_precedente' => $page > 1
                ? self::creerUrl($chemin, $options, $page - 1)
                : null,
            'url_suivante' => $page < $nombrePages
                ? self::creerUrl($chemin, $options, $page + 1)
                : null,
        ];
    }

    public static function motifRecherche(string $recherche): string
    {
        return '%' . strtr($recherche, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    }

    private static function creerUrl(string $chemin, array $options, int $page): string
    {
        $parametres = [
            'q' => $options['recherche'],
            'filtre' => $options['filtre'],
            'tri' => $options['tri'],
            'sens' => $options['sens'],
            'page' => $page,
        ];

        return $chemin . '?' . http_build_query($parametres);
    }
}
