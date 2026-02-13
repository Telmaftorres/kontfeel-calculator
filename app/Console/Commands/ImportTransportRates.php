<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class ImportTransportRates extends Command
{
    protected $signature = 'transport:import
        {--mode=affretement : affretement|pack30|messagerie_plus}
        {--year= : Ex: 2025}
        {--file= : Chemin vers le xlsx}';

    protected $description = 'Importe une grille de transport depuis un fichier Excel (multi-modes).';

    public function handle(): int
    {
        $mode = (string)($this->option('mode') ?? 'affretement');
        $year = (int)($this->option('year') ?? 0);
        $file = (string)($this->option('file') ?? '');

        $allowedModes = ['affretement', 'pack30', 'messagerie_plus'];

        if (!in_array($mode, $allowedModes, true)) {
            $this->error("Option --mode invalide. Valeurs possibles: " . implode(', ', $allowedModes));
            return self::FAILURE;
        }

        if (!$year) {
            $this->error("Option --year obligatoire (ex: --year=2025)");
            return self::FAILURE;
        }

        if (!$file || !is_file($file)) {
            $this->error("Option --file obligatoire et doit pointer vers un fichier existant.");
            return self::FAILURE;
        }

        $this->info("Mode: {$mode}");
        $this->info("Année: {$year}");
        $this->info("Lecture du fichier: {$file}");

        $spreadsheet = IOFactory::load($file);

        try {
            if ($mode === 'affretement') {
                $this->importAffretement($spreadsheet, $year, $mode);
            } elseif ($mode === 'pack30') {
                $this->importPack30($spreadsheet, $year, $mode);
            } else {
                // messagerie_plus
                $this->importMessageriePlus($spreadsheet, $year, $mode);
            }
        } catch (\Throwable $e) {
            $this->error("❌ Import échoué : " . $e->getMessage());
            return self::FAILURE;
        }

        $this->info("✅ Import terminé ({$mode} / {$year}).");
        return self::SUCCESS;
    }

    // ------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------

    private function sheet(Spreadsheet $spreadsheet): Worksheet
    {
        return $spreadsheet->getActiveSheet();
    }

    private function cell(Worksheet $sheet, int $col, int $row)
    {
        // compat PhpSpreadsheet : getCell([col,row])
        return $sheet->getCell([$col, $row])->getValue();
    }

    private function toFloat($val): float
    {
        if ($val === null) return 0.0;
        if (is_numeric($val)) return (float)$val;

        $s = trim((string)$val);
        $s = str_replace(["\u{00A0}", ' '], '', $s);
        $s = str_replace(',', '.', $s);

        return is_numeric($s) ? (float)$s : 0.0;
    }

    private function normalizeDept(string $dept): string
    {
        $dept = trim($dept);
        if ($dept === '') return '';
        // 1..2 chiffres -> pad
        if (preg_match('/^\d{1,2}$/', $dept)) return str_pad($dept, 2, '0', STR_PAD_LEFT);
        // "20'" -> "20"
        $dept = str_replace("'", '', $dept);
        // si toujours 2 chiffres ok
        return $dept;
    }

    // ------------------------------------------------------------
    // Import AFFRETEMENT (ton parser actuel, remis au propre)
    // ------------------------------------------------------------

    private function importAffretement(Spreadsheet $spreadsheet, int $year, string $mode): void
    {
        $sheet = $this->sheet($spreadsheet);

        $maxRow = $sheet->getHighestRow();
        $maxColIndex = Coordinate::columnIndexFromString($sheet->getHighestColumn());

        // 1) Trouver la ligne "Palettes" (colonne B)
        $palletRow = null;
        for ($r = 1; $r <= $maxRow; $r++) {
            $v = (string)($this->cell($sheet, 2, $r) ?? ''); // B
            if (stripos($v, 'Palettes') !== false) {
                $palletRow = $r;
                break;
            }
        }

        if (!$palletRow) {
            throw new \RuntimeException("Impossible de trouver la ligne 'Palettes' (colonne B).");
        }

        $tonnesRow = $palletRow - 1;

        // 2) Lire les colonnes palettes (D.. jusqu'à vide)
        $startCol = 4; // D
        $pallets = [];  // colIndex => pallet_count
        $maxKgs = [];   // colIndex => max_kg

        for ($c = $startCol; $c <= $maxColIndex; $c++) {
            $p = $this->cell($sheet, $c, $palletRow);
            if ($p === null || $p === '') break;

            $palletCount = (int)$p;

            $t = $this->cell($sheet, $c, $tonnesRow);
            $maxKg = ($t !== null && $t !== '') ? (int)round(((float)$t) * 1000) : null;

            $pallets[$c] = $palletCount;
            $maxKgs[$c] = $maxKg;
        }

        if (count($pallets) < 1) {
            throw new \RuntimeException("Aucune colonne de palettes détectée.");
        }

        // 3) Parcourir les départements
        $deptRegex = '/^(\d{2})\s+(.+)$/u';
        $rowsToUpsert = [];

        for ($r = $palletRow + 1; $r <= $maxRow; $r++) {
            $deptCell = trim((string)($this->cell($sheet, 2, $r) ?? '')); // B
            if ($deptCell === '') continue;

            if (!preg_match($deptRegex, $deptCell, $m)) {
                continue;
            }

            $deptCode = $this->normalizeDept($m[1]);
            $deptName = trim($m[2]);

            foreach ($pallets as $col => $palletCount) {
                $price = $this->cell($sheet, $col, $r);
                if ($price === null || $price === '') continue;

                $rowsToUpsert[] = [
                    'mode' => $mode,
                    'year' => $year,
                    'department_code' => $deptCode,
                    'department_name' => $deptName,
                    'pallet_count' => $palletCount,
                    'max_kg' => $maxKgs[$col],
                    'price_ht' => $this->toFloat($price),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        if (!count($rowsToUpsert)) {
            throw new \RuntimeException("Aucune ligne importable détectée (départements/prix).");
        }

        // ✅ UPSERT aligné avec ta contrainte unique
        DB::table('transport_rates')->upsert(
            $rowsToUpsert,
            ['mode', 'year', 'department_code', 'pallet_count', 'max_kg'],
            ['department_name', 'price_ht', 'updated_at']
        );

        $this->info("Affrètement: " . count($rowsToUpsert) . " lignes upsert.");
    }

    // ------------------------------------------------------------
    // Import PACK30 (zones + tranches)
    // ------------------------------------------------------------

    private function importPack30(Spreadsheet $spreadsheet, int $year, string $mode): void
    {
        $sheet = $this->sheet($spreadsheet);

        // On purge pour éviter doublons (Pack30 va générer beaucoup de lignes)
        DB::table('transport_rates')
            ->where('mode', $mode)
            ->where('year', $year)
            ->delete();

        $maxRow = $sheet->getHighestRow();
        $maxColIndex = Coordinate::columnIndexFromString($sheet->getHighestColumn());

        // Tranches connues dans ton fichier
        $brackets = [
            4  => '0 à 4 kg',
            9  => '5 à 9 kg',
            14 => '10 à 14 kg',
            19 => '15 à 19 kg',
            30 => '20 à 30 kg',
        ];

        // 1) Trouver la ligne d’en-tête contenant "0 à 4 kg"
        $headerRow = null;
        for ($r = 1; $r <= $maxRow; $r++) {
            for ($c = 1; $c <= $maxColIndex; $c++) {
                $v = (string)($this->cell($sheet, $c, $r) ?? '');
                if (stripos($v, '0 à 4') !== false && stripos($v, 'kg') !== false) {
                    $headerRow = $r;
                    break 2;
                }
            }
        }
        if (!$headerRow) {
            throw new \RuntimeException("Pack30: impossible de trouver la ligne des tranches (ex: '0 à 4 kg').");
        }

        // 2) Identifier les colonnes correspondant aux tranches (fallback sur structure observée)
        // (dans ton fichier, on avait vu un pattern de colonnes fixes)
        // On tente d’abord de détecter, sinon fallback fixe.
        $bracketCols = []; // maxKg => colIndex

        for ($c = 1; $c <= $maxColIndex; $c++) {
            $v = (string)($this->cell($sheet, $c, $headerRow) ?? '');
            foreach ($brackets as $maxKg => $label) {
                if (stripos($v, $label) !== false) {
                    // prix souvent dans la même colonne que l’en-tête
                    $bracketCols[$maxKg] = $c;
                }
            }
        }

        if (count($bracketCols) < 5) {
            // fallback colonnes fixes (à ajuster si tu changes de modèle)
            $bracketCols = [4 => 4, 9 => 7, 14 => 10, 19 => 13, 30 => 16];
        }

        // 3) Récupérer les prix Zone01 / Zone02 / Corse
        $zonesWanted = ['Zone 01', 'Zone 02', 'Corse'];
        $zonePrices = []; // zone => [maxKg => price]

        for ($r = 1; $r <= $maxRow; $r++) {
            $label = trim((string)($this->cell($sheet, 2, $r) ?? '')); // B
            if (!in_array($label, $zonesWanted, true)) continue;

            foreach ($brackets as $maxKg => $_) {
                $col = $bracketCols[$maxKg];
                $zonePrices[$label][$maxKg] = $this->toFloat($this->cell($sheet, $col, $r));
            }
        }

        foreach ($zonesWanted as $z) {
            if (!isset($zonePrices[$z])) {
                throw new \RuntimeException("Pack30: zone '$z' introuvable dans le tableau des prix.");
            }
        }

        // 4) Extraire liste de départements Zone01 et Corse
        $zoneDepts = $this->extractPack30ZoneDepartments($sheet, $maxRow);
        $zone01 = $zoneDepts['Zone 01'] ?? [];
        $corse  = $zoneDepts['Corse'] ?? ['20'];

        if (!count($zone01)) {
            throw new \RuntimeException("Pack30: impossible d’extraire les départements de Zone 01.");
        }

        // Zone02 = tous 01..95 sauf zone01 et corse
        $all = [];
        for ($d = 1; $d <= 95; $d++) $all[] = str_pad((string)$d, 2, '0', STR_PAD_LEFT);
        $zone02 = array_values(array_diff($all, $zone01, $corse));

        // 5) Générer les lignes
        $now = now();
        $rows = [];

        $rows = array_merge($rows, $this->buildPack30Rows($mode, $year, 'Zone 01', $zone01, $zonePrices['Zone 01'], $brackets, $now));
        $rows = array_merge($rows, $this->buildPack30Rows($mode, $year, 'Zone 02', $zone02, $zonePrices['Zone 02'], $brackets, $now));
        $rows = array_merge($rows, $this->buildPack30Rows($mode, $year, 'Corse',  $corse,  $zonePrices['Corse'],  $brackets, $now));

        DB::table('transport_rates')->insert($rows);

        $this->info("Pack30: " . count($rows) . " lignes importées (dept × tranches).");
    }

    private function buildPack30Rows(
        string $mode,
        int $year,
        string $zoneLabel,
        array $depts,
        array $pricesByMaxKg,
        array $brackets,
        $now
    ): array {
        $rows = [];

        foreach ($depts as $dept) {
            foreach ($brackets as $maxKg => $_label) {
                $rows[] = [
                    'mode' => $mode,
                    'year' => $year,
                    'department_code' => $dept,
                    'department_name' => $zoneLabel, // utile en admin
                    'pallet_count' => 0,             // Pack30 = colis
                    'max_kg' => (int)$maxKg,
                    'price_ht' => $pricesByMaxKg[$maxKg] ?? 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        return $rows;
    }

    private function extractPack30ZoneDepartments(Worksheet $sheet, int $maxRow): array
    {
        $out = [];

        for ($r = 1; $r <= $maxRow; $r++) {
            $zone = trim((string)($this->cell($sheet, 2, $r) ?? '')); // col B
            $list = trim((string)($this->cell($sheet, 3, $r) ?? '')); // col C

            if (!in_array($zone, ['Zone 01', 'Zone 02', 'Corse'], true)) continue;

            if ($zone === 'Zone 02') {
                // "autres départements" => calculé par complément
                continue;
            }

            if ($zone === 'Corse') {
                $out['Corse'] = ['20'];
                continue;
            }

            // Zone 01: "02 ; 14 ; 27 ; 28 ; 59-62 ; 76 ; 80"
            $parts = array_map('trim', explode(';', $list));
            $depts = [];

            foreach ($parts as $p) {
                if ($p === '') continue;

                $p = $this->normalizeDept($p);

                if (preg_match('/^(\d{2})\s*-\s*(\d{2})$/', $p, $m)) {
                    $a = (int)$m[1];
                    $b = (int)$m[2];
                    for ($d = $a; $d <= $b; $d++) {
                        $depts[] = str_pad((string)$d, 2, '0', STR_PAD_LEFT);
                    }
                    continue;
                }

                if (preg_match('/^\d{2}$/', $p)) {
                    $depts[] = $p;
                }
            }

            $out[$zone] = array_values(array_unique($depts));
        }

        return $out;
    }

    // ------------------------------------------------------------
    // Import MESSAGERIE PLUS (zones + tranches)
    // ------------------------------------------------------------

    private function importMessageriePlus(\PhpOffice\PhpSpreadsheet\Spreadsheet $spreadsheet, int $year, string $mode): void
    {
        $sheet = $this->sheet($spreadsheet);

        // On purge l'année+mode avant réimport
        DB::table('transport_rates')
            ->where('mode', $mode)
            ->where('year', $year)
            ->delete();

        $maxRow = $sheet->getHighestRow();
        $maxColIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestColumn());

        // Tranches (max_kg => label attendu dans l'Excel)
        $brackets = [
            4    => '0 à 4 kg',
            9    => '5 à 9 kg',
            14   => '10 à 14 kg',
            19   => '15 à 19 kg',
            29   => '20 à 29 kg',
            39   => '30 à 39 kg',
            49   => '40 à 49 kg',
            59   => '50 à 59 kg',
            69   => '60 à 69 kg',
            79   => '70 à 79 kg',
            89   => '80 à 89 kg',
            99   => '90 à 99 kg',
            199  => '100 à 199 kg',
            299  => '200 à 299 kg',
            499  => '300 à 499 kg',
            1000 => '500 à 1000 kg',
        ];

        // 1) Trouver la ligne d'en-tête des tranches
        $headerRow = null;
        for ($r = 1; $r <= $maxRow; $r++) {
            $rowHit = 0;
            for ($c = 1; $c <= $maxColIndex; $c++) {
                $v = trim((string)($this->cell($sheet, $c, $r) ?? ''));
                if ($v === '') continue;

                // On compte quelques labels connus
                if (stripos($v, '0 à 4') !== false && stripos($v, 'kg') !== false) $rowHit++;
                if (stripos($v, '500 à 1000') !== false && stripos($v, 'kg') !== false) $rowHit++;
            }
            if ($rowHit >= 1) { // suffit souvent, mais on pourrait mettre >=2 si ton fichier est clean
                // Vérif forte : on exige au moins "0 à 4 kg" trouvé quelque part sur cette ligne
                $found = false;
                for ($c = 1; $c <= $maxColIndex; $c++) {
                    $v = trim((string)($this->cell($sheet, $c, $r) ?? ''));
                    if (stripos($v, '0 à 4') !== false && stripos($v, 'kg') !== false) {
                        $found = true;
                        break;
                    }
                }
                if ($found) {
                    $headerRow = $r;
                    break;
                }
            }
        }

        if (!$headerRow) {
            throw new \RuntimeException("Messagerie Plus: impossible de trouver la ligne des tranches (ex: '0 à 4 kg').");
        }

        // 2) Trouver les colonnes des tranches
        $bracketCols = []; // maxKg => colIndex
        for ($c = 1; $c <= $maxColIndex; $c++) {
            $v = trim((string)($this->cell($sheet, $c, $headerRow) ?? ''));
            if ($v === '') continue;

            foreach ($brackets as $maxKg => $label) {
                // On fait un match "souple"
                // ex: "0 à 4 kg" peut être écrit "0 a 4kg" ou "0-4 kg"
                $vv = mb_strtolower($v);
                $ll = mb_strtolower($label);

                $vv = str_replace(['à', '–', '-', '  '], ['a', '-', '-', ' '], $vv);
                $ll = str_replace(['à', '–', '-', '  '], ['a', '-', '-', ' '], $ll);

                // si la cellule contient les 2 bornes et "kg"
                if (strpos($vv, 'kg') !== false) {
                    // comparaison "contient le label normalisé"
                    if (strpos($vv, $ll) !== false) {
                        $bracketCols[$maxKg] = $c;
                    }
                }
            }
        }

        if (count($bracketCols) < 10) {
            // Si on n'a pas trouvé assez de colonnes, c'est qu'on n'a pas la bonne ligne
            // ou que le fichier a un format différent (ex: multi-lignes d'en-tête).
            throw new \RuntimeException(
                "Messagerie Plus: pas assez de colonnes de tranches détectées ("
                . count($bracketCols) . "/" . count($brackets) . "). Vérifie la ligne d'en-tête."
            );
        }

        // 3) Ton mapping officiel Zones -> départements (source = toi)
        $zoneDeptSpecs = [
            'Zone 01' => '76',
            'Zone 02' => '14 ; 27 ; 60 ; 80',
            'Zone 03' => '02 ; 28 ; 59 ; 61 ; 62',
            'Zone 04' => '10 ; 35 ; 37 ; 41 ; 45 ; 49-51 ; 53 ; 72 ; 75 ; 77 ; 78 ; 91-95',
            'Zone 05' => '08 ; 18 ; 22 ; 36 ; 44 ; 52 ; 55 ; 56 ; 58 ; 86 ; 89',
            'Zone 06' => '03 ; 16 ; 17 ; 21 ; 23 ; 29 ; 54 ; 57 ; 63 ; 70 ; 79 ; 85 ; 87 ; 88',
            'Zone 07' => '01 ; 19 ; 24 ; 25 ; 33 ; 39 ; 42 ; 67-69 ; 71 ; 90',
            'Zone 08' => '15 ; 26 ; 38 ; 43 ; 46 ; 47 ; 73 ; 74',
            'Zone 09' => '07 ; 12 ; 31 ; 32 ; 40 ; 48 ; 64 ; 81 ; 82',
            'Zone 10' => '05 ; 09 ; 11 ; 13 ; 30 ; 34 ; 65 ; 84',
            'Zone 11' => '04 ; 06 ; 66 ; 83 ; 98',
        ];

        $zoneDepts = [];
        foreach ($zoneDeptSpecs as $zone => $spec) {
            $zoneDepts[$zone] = $this->deptList($spec);
        }

        // 4) Lire le tableau Excel : on cherche les lignes Zone 01..Zone 11
        // On scanne à partir de headerRow+1
        $zonePrices = []; // zone => [maxKg => price]
        for ($r = $headerRow + 1; $r <= $maxRow; $r++) {
            // On cherche "Zone xx" quelque part dans la ligne
            $zoneFound = null;

            for ($c = 1; $c <= min(8, $maxColIndex); $c++) {
                $v = trim((string)($this->cell($sheet, $c, $r) ?? ''));
                if ($v === '') continue;

                // match "Zone 01", "ZONE 01", "Zone01" etc
                if (preg_match('/^zone\s*0?(\d{1,2})$/i', $v, $m)) {
                    $z = (int)$m[1];
                    $zoneFound = 'Zone ' . str_pad((string)$z, 2, '0', STR_PAD_LEFT);
                    break;
                }
                if (preg_match('/^zone\s+0?(\d{1,2})/i', $v, $m)) {
                    $z = (int)$m[1];
                    $zoneFound = 'Zone ' . str_pad((string)$z, 2, '0', STR_PAD_LEFT);
                    break;
                }
            }

            if (!$zoneFound) continue;
            if (!isset($zoneDeptSpecs[$zoneFound])) continue;

            foreach ($brackets as $maxKg => $label) {
                $col = $bracketCols[$maxKg] ?? null;
                if (!$col) continue;

                $price = $this->cell($sheet, $col, $r);
                $zonePrices[$zoneFound][$maxKg] = $this->toFloat($price);
            }
        }

        // 5) Sécurité : il faut qu'on ait toutes les zones
        foreach (array_keys($zoneDeptSpecs) as $zone) {
            if (!isset($zonePrices[$zone]) || count($zonePrices[$zone]) < 10) {
                throw new \RuntimeException("Messagerie Plus: prix introuvables ou incomplets pour {$zone}. (tableau différent ?)");
            }
        }

        // 6) Génération des lignes dept × tranche
        $now = now();
        $rows = [];

        foreach ($zoneDeptSpecs as $zone => $_spec) {
            $depts = $zoneDepts[$zone];

            foreach ($depts as $dept) {
                foreach ($brackets as $maxKg => $_label) {
                    $rows[] = [
                        'mode' => $mode,
                        'year' => $year,
                        'department_code' => $dept,
                        'department_name' => $zone, // affichage admin
                        'pallet_count' => 0,
                        'max_kg' => (int)$maxKg,
                        'price_ht' => (float)($zonePrices[$zone][$maxKg] ?? 0),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }

        DB::table('transport_rates')->insert($rows);

        $this->info("Messagerie Plus: " . count($rows) . " lignes importées (dept × tranches).");
    }

    /**
     * Convertit un "spec" type: "14 ; 27 ; 49-51 ; 91-95" en liste ["14","27","49","50","51","91","92","93","94","95"]
     */
    private function deptList(string $spec): array
    {
        $spec = trim($spec);
        if ($spec === '') return [];

        $parts = array_map('trim', explode(';', $spec));
        $out = [];

        foreach ($parts as $p) {
            if ($p === '') continue;
            $out = array_merge($out, $this->parseDeptSpec($p));
        }

        $out = array_values(array_unique($out));
        sort($out);

        return $out;
    }

    private function parseDeptSpec(string $p): array
    {
        $p = trim($p);
        $p = str_replace(["\u{00A0}", ' '], '', $p);
        $p = str_replace("'", '', $p);

        // Range "49-51"
        if (preg_match('/^(\d{1,2})-(\d{1,2})$/', $p, $m)) {
            $a = (int)$m[1];
            $b = (int)$m[2];
            $out = [];
            for ($d = $a; $d <= $b; $d++) {
                $out[] = str_pad((string)$d, 2, '0', STR_PAD_LEFT);
            }
            return $out;
        }

        // Single "8" ou "08" -> "08"
        if (preg_match('/^\d{1,2}$/', $p)) {
            return [str_pad($p, 2, '0', STR_PAD_LEFT)];
        }

        return [];
    }

}


