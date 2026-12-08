<?php

    $allMapping = collect($mapping_pertemuan ?? [])->values();
    $globalTotalBobotMentah = collect($groupsCpmk)->map(fn($p) => collect($p)->sum('bobot'))->sum() ?: 1;
    $daftarCpmk = collect($groupsCpmk)->keys()->toArray();

    $seriesData = [];
    foreach ($daftarCpmk as $kode) {
        $seriesData[$kode] = [
            'name' => $kode,
            'data' => [],
        ];
    }

    $daftarNim = [];
    // $index = 0;
    foreach ($users as $user) {
        $daftarNim[] = $user->identity1;

        $arrayNilai = is_array($user->mhs_nilai_array)
            ? $user->mhs_nilai_array
            : json_decode($user->mhs_nilai_array ?? '[]', true);
        $bobotCpmkArray = is_array($user->mhs_bobot_array)
            ? $user->mhs_bobot_array
            : json_decode($user->mhs_bobot_array ?? '[]', true);

        foreach ($groupsCpmk as $kodeCpmk => $pertemuans) {
            $skorMurniCpmk = 0;

            $bobotMentahCpmkIni = collect($pertemuans)->sum('bobot');
            $bobotNormalisasiGlobalCpmk = ($bobotMentahCpmkIni / $globalTotalBobotMentah) * 100;

            foreach ($pertemuans as $pertemuan) {
                $originalIndex = $allMapping->search(
                    fn($item) => $item['kode_scpmk'] === $pertemuan['kode_scpmk'] &&
                        $item['kode_cpmk'] === $pertemuan['kode_cpmk'],
                );

                $nilaiPertemuan = $arrayNilai[$originalIndex] ?? 0;
                // $rasioBobotDiCpmk = $bobotCpmkArray[$originalIndex] ?? 0;
                // $skorMurniCpmk += $nilaiPertemuan * $rasioBobotDiCpmk;
                $rasioBobot = $pertemuan['bobot'] / 100;
                $skorMurniCpmk += $nilaiPertemuan * $rasioBobot;
            }
            $totalNilaiKontribusiCpmk = ($skorMurniCpmk / $bobotNormalisasiGlobalCpmk) * 100;
            $seriesData[$kodeCpmk]['data'][] = round($totalNilaiKontribusiCpmk, 1);
        }

        // if ($index === 0) {
        //     dump('Mapping:', $allMapping->toArray());
        //     dump('Nilai User:', $arrayNilai);
        //     dump('Bobot User:', $bobotCpmkArray);
        // }
        // $index++;
        // if ($nilaiPertemuan * $rasioBobotDiCpmk > 100) {
        //     dump('Anomali pada User: ' . $user->id);
        //     dump('Nilai: ' . $nilaiPertemuan);
        //     dump('Rasio Bobot: ' . $rasioBobotDiCpmk);
        // }
    }

    $bobotCpmkLegend = [];
    $rataKeberhasilanCpmk = [];
    $batasKelulusan = config('rps.batas_kelulusan', 65);

    foreach ($groupsCpmk as $kodeCpmk => $pertemuans) {
        $bobotMentah = collect($pertemuans)->sum('bobot');
        $bobotNormalisasi = ($bobotMentah / $globalTotalBobotMentah) * 100;
        $bobotCpmkLegend[$kodeCpmk] = number_format($bobotNormalisasi, 2, '.', '');

        $semuaNilaiCpmk = $seriesData[$kodeCpmk]['data'];
        $totalMahasiswa = count($semuaNilaiCpmk);

        // Hitung jumlah mahasiswa yang nilainya >= 65 (gunakan > 65 jika harus murni di atas 65)
        $jumlahBerhasil = count(array_filter($semuaNilaiCpmk, fn($nilai) => $nilai >= $batasKelulusan));

        // Persentase mahasiswa yang berhasil
        $rataKeberhasilanCpmk[$kodeCpmk] =
            $totalMahasiswa > 0 ? round(($jumlahBerhasil / $totalMahasiswa) * 100, 1) : 0;
    }

    // foreach ($groupsCpmk as $kodeCpmk => $pertemuans) {
    //     $bobotMentah = collect($pertemuans)->sum('bobot');
    //     $bobotNormalisasi = ($bobotMentah / $globalTotalBobotMentah) * 100;

    //     $bobotCpmkLegend[$kodeCpmk] = number_format($bobotNormalisasi, 2, '.', '');

    //     $semuaNilaiCpmk = $seriesData[$kodeCpmk]['data'];
    //     $totalMahasiswa = count($semuaNilaiCpmk);
    //     $totalSkorMahasiswa = array_sum($semuaNilaiCpmk);

    //     $rataKeberhasilanCpmk[$kodeCpmk] = $totalMahasiswa > 0 ? round($totalSkorMahasiswa / $totalMahasiswa, 1) : 0;

    //     // --- DUMP DIAGNOSTIK ---
    //     dump('Diagnostik untuk CPMK: ' . $kodeCpmk);
    //     dump([
    //         'Bobot Mentah CPMK' => $bobotMentah,
    //         'Global Total Bobot Mentah' => $globalTotalBobotMentah,
    //         'Bobot Normalisasi (Pembagi)' => $bobotNormalisasi,
    //         'Total Mahasiswa' => $totalMahasiswa,
    //         'Total Skor dari Semua Mahasiswa' => $totalSkorMahasiswa,
    //         'Rata-rata Keberhasilan (Hasil)' => $rataKeberhasilanCpmk[$kodeCpmk],
    //     ]);
    // }
    $finalSeries = array_values($seriesData);

    $colorPalette = [
        '#3b82f6', // Blue-500
        '#8b5cf6', // Violet-500
        '#ef4444', // Red-500
        '#f59e0b', // Amber-500
        '#10b981', // Emerald-500
        '#ec4899', // Pink-500
        '#14b8a6', // Teal-500
        '#f97316', // Orange-500
        '#6366f1', // Indigo-500
        '#a855f7', // Purple-500
        '#d946ef', // Fuchsia-500
        '#84cc16', // Lime-500
        '#06b6d4', // Cyan-500
        '#e11d48', // Rose-600
        '#facc15', // Yellow-400
        '#64748b', // Slate-500
    ];
    $totalMahasiswa = count($daftarNim);
    $calculatedWidth = max($totalMahasiswa * 160, 800);