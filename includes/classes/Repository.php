<?php

declare(strict_types=1);

/**
 * Kumpulan query database yang dipakai halaman publik, admin, dan mesin diagnosis.
 */
class Repository
{
    private ?bool $punyaKolomSumber = null;

    public function __construct(private PDO $pdo)
    {
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    // ---------------------------------------------------------
    // Kategori dan gejala
    // ---------------------------------------------------------

    public function categories(): array
    {
        return $this->pdo->query('SELECT * FROM categories ORDER BY urutan, id')->fetchAll();
    }

    public function category(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM categories WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function symptomsByCategory(?int $categoryId = null, bool $aktifSaja = true): array
    {
        $sql = 'SELECT s.*, c.nama_kategori, c.slug AS kategori_slug
                FROM symptoms s
                JOIN categories c ON c.id = s.category_id
                WHERE 1 = 1';
        $params = [];
        if ($categoryId !== null) {
            $sql .= ' AND s.category_id = ?';
            $params[] = $categoryId;
        }
        if ($aktifSaja) {
            $sql .= ' AND s.aktif = 1';
        }
        $sql .= ' ORDER BY c.urutan, s.kode';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Kategori beserta daftar gejalanya, siap dipakai halaman diagnosis. */
    public function symptomsGrouped(bool $aktifSaja = true): array
    {
        $categories = $this->categories();
        $symptoms = $this->symptomsByCategory(null, $aktifSaja);
        $grouped = [];
        foreach ($categories as $category) {
            $category['symptoms'] = [];
            $grouped[$category['id']] = $category;
        }
        foreach ($symptoms as $symptom) {
            $grouped[(int) $symptom['category_id']]['symptoms'][] = $symptom;
        }
        return array_values($grouped);
    }

    public function symptomsByIds(array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (!$ids) {
            return [];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->pdo->prepare("SELECT * FROM symptoms WHERE id IN ($in) ORDER BY kode");
        $stmt->execute($ids);
        return $stmt->fetchAll();
    }

    public function allSymptoms(bool $aktifSaja = true): array
    {
        return $this->symptomsByCategory(null, $aktifSaja);
    }

    // ---------------------------------------------------------
    // Penyebab, aturan, solusi
    // ---------------------------------------------------------

    public function causes(): array
    {
        return $this->pdo->query(
            'SELECT c.*,
                    (SELECT COUNT(*) FROM rules r WHERE r.cause_id = c.id) AS jumlah_aturan,
                    (SELECT COUNT(*) FROM solutions s WHERE s.cause_id = c.id) AS jumlah_solusi
             FROM causes c ORDER BY c.kode'
        )->fetchAll();
    }

    public function cause(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM causes WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** Aturan aktif beserta daftar id gejala penyusunnya. */
    public function rulesWithSymptoms(bool $aktifSaja = true): array
    {
        $sql = 'SELECT r.*, c.nama_penyebab, c.kode AS kode_penyebab, c.tingkat_risiko, c.deskripsi
                FROM rules r
                JOIN causes c ON c.id = r.cause_id';
        if ($aktifSaja) {
            $sql .= ' WHERE r.aktif = 1';
        }
        $sql .= ' ORDER BY r.kode';
        $rules = $this->pdo->query($sql)->fetchAll();

        $map = [];
        foreach ($this->pdo->query('SELECT rule_id, symptom_id FROM rule_symptoms')->fetchAll() as $row) {
            $map[(int) $row['rule_id']][] = (int) $row['symptom_id'];
        }
        foreach ($rules as &$rule) {
            $rule['symptom_ids'] = $map[(int) $rule['id']] ?? [];
        }
        unset($rule);
        return $rules;
    }

    public function solutionsFor(int $causeId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM solutions WHERE cause_id = ? ORDER BY urutan, id'
        );
        $stmt->execute([$causeId]);
        return $stmt->fetchAll();
    }

    // ---------------------------------------------------------
    // Riwayat diagnosis
    // ---------------------------------------------------------

    public function saveDiagnosis(?int $userId, array $symptomIds, array $hasil, ?string $ringkasan = null): int
    {
        $this->pdo->beginTransaction();
        try {
            $teratas = $hasil[0]['nama_penyebab'] ?? null;
            $stmt = $this->pdo->prepare(
                'INSERT INTO diagnoses (user_id, hasil_teratas, ringkasan) VALUES (?, ?, ?)'
            );
            $stmt->execute([$userId, $teratas, $ringkasan]);
            $diagnosisId = (int) $this->pdo->lastInsertId();

            $detail = $this->pdo->prepare(
                'INSERT IGNORE INTO diagnosis_details (diagnosis_id, symptom_id, jawaban) VALUES (?, ?, 1)'
            );
            foreach ($symptomIds as $symptomId) {
                $detail->execute([$diagnosisId, (int) $symptomId]);
            }

            $result = $this->pdo->prepare(
                'INSERT INTO diagnosis_results (diagnosis_id, cause_id, skor, urutan) VALUES (?, ?, ?, ?)'
            );
            foreach (array_slice($hasil, 0, 3) as $index => $item) {
                $result->execute([$diagnosisId, (int) $item['cause_id'], (float) $item['skor'], $index + 1]);
            }

            $this->pdo->commit();
            return $diagnosisId;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function diagnosesForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT d.*,
                    (SELECT skor FROM diagnosis_results r WHERE r.diagnosis_id = d.id ORDER BY urutan LIMIT 1) AS skor_teratas,
                    (SELECT COUNT(*) FROM diagnosis_details dd WHERE dd.diagnosis_id = d.id) AS jumlah_gejala
             FROM diagnoses d
             WHERE d.user_id = ?
             ORDER BY d.waktu DESC, d.id DESC'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function diagnosis(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM diagnoses WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function diagnosisResults(int $diagnosisId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT dr.*, c.nama_penyebab, c.deskripsi, c.tingkat_risiko
             FROM diagnosis_results dr
             JOIN causes c ON c.id = dr.cause_id
             WHERE dr.diagnosis_id = ?
             ORDER BY dr.urutan, dr.id'
        );
        $stmt->execute([$diagnosisId]);
        return $stmt->fetchAll();
    }

    public function diagnosisSymptoms(int $diagnosisId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT s.*, dd.jawaban
             FROM diagnosis_details dd
             JOIN symptoms s ON s.id = dd.symptom_id
             WHERE dd.diagnosis_id = ?
             ORDER BY s.kode'
        );
        $stmt->execute([$diagnosisId]);
        return $stmt->fetchAll();
    }

    // ---------------------------------------------------------
    // Umpan balik diagnosis
    // ---------------------------------------------------------

    /** Simpan atau perbarui umpan balik untuk satu diagnosis. */
    public function saveFeedback(int $diagnosisId, ?int $userId, string $penilaian, ?string $catatan): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO diagnosis_feedback (diagnosis_id, user_id, penilaian, catatan)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                user_id = VALUES(user_id),
                penilaian = VALUES(penilaian),
                catatan = VALUES(catatan),
                waktu = CURRENT_TIMESTAMP'
        );
        $stmt->execute([$diagnosisId, $userId, $penilaian, $catatan]);
    }

    public function feedbackForDiagnosis(int $diagnosisId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM diagnosis_feedback WHERE diagnosis_id = ?'
        );
        $stmt->execute([$diagnosisId]);
        return $stmt->fetch() ?: null;
    }

    public function feedbackList(int $limit = 200): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT f.*, d.hasil_teratas, d.waktu AS waktu_diagnosis,
                    u.nama, c.nama_penyebab
             FROM diagnosis_feedback f
             JOIN diagnoses d ON d.id = f.diagnosis_id
             LEFT JOIN users u ON u.id = COALESCE(f.user_id, d.user_id)
             LEFT JOIN diagnosis_results dr
                ON dr.diagnosis_id = d.id AND dr.urutan = 1
             LEFT JOIN causes c ON c.id = dr.cause_id
             ORDER BY f.waktu DESC, f.id DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function feedbackStats(): array
    {
        $row = $this->pdo->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(penilaian = 'tepat'), 0) AS tepat,
                    COALESCE(SUM(penilaian = 'tidak_tepat'), 0) AS tidak_tepat
             FROM diagnosis_feedback"
        )->fetch() ?: [];

        $total = (int) ($row['total'] ?? 0);
        $tepat = (int) ($row['tepat'] ?? 0);

        return [
            'total'       => $total,
            'tepat'       => $tepat,
            'tidak_tepat' => (int) ($row['tidak_tepat'] ?? 0),
            'persen_tepat' => $total > 0 ? (int) round($tepat / $total * 100) : 0,
        ];
    }

    /** Penyebab yang paling sering dinilai kurang tepat oleh pengguna. */
    public function causesWithNegativeFeedback(int $limit = 5): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT c.nama_penyebab, COUNT(*) AS jumlah
             FROM diagnosis_feedback f
             JOIN diagnosis_results dr
                ON dr.diagnosis_id = f.diagnosis_id AND dr.urutan = 1
             JOIN causes c ON c.id = dr.cause_id
             WHERE f.penilaian = 'tidak_tepat'
             GROUP BY c.id, c.nama_penyebab
             ORDER BY jumlah DESC, c.nama_penyebab
             LIMIT ?"
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // ---------------------------------------------------------
    // Artikel
    // ---------------------------------------------------------

    public function articles(?int $categoryId = null): array
    {
        $sql = 'SELECT a.*, c.nama_kategori, c.slug AS kategori_slug
                FROM articles a
                LEFT JOIN categories c ON c.id = a.category_id';
        $params = [];
        if ($categoryId !== null) {
            $sql .= ' WHERE a.category_id = ?';
            $params[] = $categoryId;
        }
        $sql .= ' ORDER BY a.dibuat_pada DESC, a.id DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function articleBySlug(string $slug): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT a.*, c.nama_kategori, c.slug AS kategori_slug
             FROM articles a LEFT JOIN categories c ON c.id = a.category_id
             WHERE a.slug = ?'
        );
        $stmt->execute([$slug]);
        return $stmt->fetch() ?: null;
    }

    public function article(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM articles WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    // ---------------------------------------------------------
    // Chatbot dan statistik
    // ---------------------------------------------------------

    public function logChat(
        ?int $userId,
        string $pesan,
        string $balasan,
        bool $dikenali,
        string $sumber = 'aturan'
    ): void {
        $sumber = $sumber === 'ai' ? 'ai' : 'aturan';

        // Database lama mungkin belum menjalankan migrasi kolom sumber.
        if ($this->punyaKolomSumber()) {
            $stmt = $this->pdo->prepare(
                'INSERT INTO chat_logs (user_id, pesan, balasan, dikenali, sumber) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$userId, $pesan, $balasan, $dikenali ? 1 : 0, $sumber]);
            return;
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO chat_logs (user_id, pesan, balasan, dikenali) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $pesan, $balasan, $dikenali ? 1 : 0]);
    }

    private function punyaKolomSumber(): bool
    {
        if ($this->punyaKolomSumber === null) {
            try {
                $stmt = $this->pdo->query("SHOW COLUMNS FROM chat_logs LIKE 'sumber'");
                $this->punyaKolomSumber = (bool) $stmt->fetch();
            } catch (Throwable) {
                $this->punyaKolomSumber = false;
            }
        }

        return $this->punyaKolomSumber;
    }

    public function stats(): array
    {
        return [
            'gejala'     => (int) $this->pdo->query('SELECT COUNT(*) FROM symptoms')->fetchColumn(),
            'penyebab'   => (int) $this->pdo->query('SELECT COUNT(*) FROM causes')->fetchColumn(),
            'aturan'     => (int) $this->pdo->query('SELECT COUNT(*) FROM rules')->fetchColumn(),
            'artikel'    => (int) $this->pdo->query('SELECT COUNT(*) FROM articles')->fetchColumn(),
            'diagnosis'  => (int) $this->pdo->query('SELECT COUNT(*) FROM diagnoses')->fetchColumn(),
            'umpan_balik' => (int) $this->pdo->query('SELECT COUNT(*) FROM diagnosis_feedback')->fetchColumn(),
            'pengguna'   => (int) $this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
            'log_tidak_dikenali' => (int) $this->pdo->query('SELECT COUNT(*) FROM chat_logs WHERE dikenali = 0')->fetchColumn(),
        ];
    }

    public function topCauses(int $limit = 5): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.nama_penyebab, COUNT(*) AS jumlah
             FROM diagnosis_results dr
             JOIN causes c ON c.id = dr.cause_id
             WHERE dr.urutan = 1
             GROUP BY dr.cause_id, c.nama_penyebab
             ORDER BY jumlah DESC, c.nama_penyebab
             LIMIT ?'
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function topSymptoms(int $limit = 5): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT s.kode, s.pertanyaan, COUNT(*) AS jumlah
             FROM diagnosis_details dd
             JOIN symptoms s ON s.id = dd.symptom_id
             GROUP BY dd.symptom_id, s.kode, s.pertanyaan
             ORDER BY jumlah DESC, s.kode
             LIMIT ?'
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function unrecognizedLogs(int $limit = 100): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT l.*, u.nama
             FROM chat_logs l LEFT JOIN users u ON u.id = l.user_id
             WHERE l.dikenali = 0
             ORDER BY l.waktu DESC, l.id DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // ---------------------------------------------------------
    // Profil dan keahlian teknisi
    // ---------------------------------------------------------

    public function technicianProfile(int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT tp.*, u.nama, u.email, u.no_hp, u.kota
             FROM technician_profiles tp
             JOIN users u ON u.id = tp.user_id
             WHERE tp.user_id = ?
             LIMIT 1'
        );
        $stmt->execute([$userId]);
        return $stmt->fetch() ?: null;
    }

    public function technicianSkillIds(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT category_id FROM technician_skills WHERE technician_user_id = ? ORDER BY category_id'
        );
        $stmt->execute([$userId]);
        return array_map('intval', array_column($stmt->fetchAll(), 'category_id'));
    }

    public function technicianSkills(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.*
             FROM technician_skills ts
             JOIN categories c ON c.id = ts.category_id
             WHERE ts.technician_user_id = ?
             ORDER BY c.urutan, c.id'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /**
     * Simpan profil teknisi beserta kategorinya.
     * Profil yang sebelumnya ditolak akan kembali berstatus menunggu.
     */
    public function saveTechnicianProfile(
        int $userId,
        string $alamat,
        string $keterampilan,
        array $categoryIds,
        ?string $linkMaps = null,
        ?string $cvPath = null,
        ?string $cvNama = null,
        ?string $namaToko = null
    ): void {
        $categoryIds = array_values(array_unique(array_filter(array_map('intval', $categoryIds))));

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT status FROM technician_profiles WHERE user_id = ? FOR UPDATE');
            $stmt->execute([$userId]);
            $existing = $stmt->fetch();

            if (!$existing) {
                $status = 'menunggu';
            } elseif ($existing['status'] === 'ditolak') {
                $status = 'menunggu';
            } else {
                $status = $existing['status'];
            }

            if ($existing) {
                $update = $this->pdo->prepare(
                    'UPDATE technician_profiles
                     SET nama_toko = ?, alamat = ?, keterampilan = ?, link_maps = ?,
                         cv_path = COALESCE(?, cv_path), cv_nama = COALESCE(?, cv_nama),
                         status = ?,
                         catatan_admin = CASE WHEN ? = \'menunggu\' THEN NULL ELSE catatan_admin END,
                         diverifikasi_oleh = CASE WHEN ? = \'menunggu\' THEN NULL ELSE diverifikasi_oleh END,
                         diverifikasi_pada = CASE WHEN ? = \'menunggu\' THEN NULL ELSE diverifikasi_pada END
                     WHERE user_id = ?'
                );
                $update->execute([
                    $namaToko,
                    $alamat,
                    $keterampilan,
                    $linkMaps,
                    $cvPath,
                    $cvNama,
                    $status,
                    $status,
                    $status,
                    $status,
                    $userId,
                ]);
            } else {
                $insert = $this->pdo->prepare(
                    'INSERT INTO technician_profiles
                         (user_id, nama_toko, alamat, keterampilan, link_maps, cv_path, cv_nama, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $insert->execute([$userId, $namaToko, $alamat, $keterampilan, $linkMaps, $cvPath, $cvNama, $status]);
            }

            $this->pdo->prepare('DELETE FROM technician_skills WHERE technician_user_id = ?')->execute([$userId]);
            $skill = $this->pdo->prepare(
                'INSERT INTO technician_skills (technician_user_id, category_id) VALUES (?, ?)'
            );
            foreach ($categoryIds as $categoryId) {
                $skill->execute([$userId, $categoryId]);
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /** Daftar kota yang memiliki teknisi terverifikasi. */
    public function technicianCities(): array
    {
        $stmt = $this->pdo->query(
            "SELECT DISTINCT u.kota
             FROM technician_profiles tp
             JOIN users u ON u.id = tp.user_id
             WHERE tp.status = 'terverifikasi'
               AND u.kota IS NOT NULL AND u.kota <> ''
             ORDER BY u.kota"
        );

        return array_values(array_filter(array_map(
            static fn ($kota): string => trim((string) $kota),
            array_column($stmt->fetchAll(), 'kota')
        )));
    }

    /** Daftar teknisi terverifikasi untuk direktori publik. */
    public function verifiedTechnicians(
        ?int $categoryId = null,
        string $kota = '',
        string $q = '',
        int $limit = 60
    ): array {
        $sql = "SELECT tp.user_id, tp.nama_toko, u.nama, u.kota, tp.keterampilan,
                    (SELECT COALESCE(AVG(tr.bintang), 0) FROM technician_ratings tr
                     WHERE tr.teknisi_id = tp.user_id) AS rating_rata,
                    (SELECT COUNT(*) FROM technician_ratings tr
                     WHERE tr.teknisi_id = tp.user_id) AS rating_jumlah,
                    (SELECT GROUP_CONCAT(c.nama_kategori ORDER BY c.urutan SEPARATOR ', ')
                     FROM technician_skills ts
                     JOIN categories c ON c.id = ts.category_id
                     WHERE ts.technician_user_id = tp.user_id) AS keahlian
                FROM technician_profiles tp
                JOIN users u ON u.id = tp.user_id
                WHERE tp.status = 'terverifikasi'";
        $params = [];

        if ($categoryId !== null && $categoryId > 0) {
            $sql .= ' AND EXISTS (SELECT 1 FROM technician_skills ts
                                  WHERE ts.technician_user_id = tp.user_id AND ts.category_id = ?)';
            $params[] = $categoryId;
        }
        if ($kota !== '') {
            $sql .= ' AND u.kota LIKE ?';
            $params[] = '%' . $kota . '%';
        }
        if ($q !== '') {
            $sql .= ' AND (tp.nama_toko LIKE ? OR u.nama LIKE ? OR tp.keterampilan LIKE ?
                           OR EXISTS (SELECT 1 FROM technician_skills ts
                                      JOIN categories c ON c.id = ts.category_id
                                      WHERE ts.technician_user_id = tp.user_id AND c.nama_kategori LIKE ?))';
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql .= ' ORDER BY rating_rata DESC, rating_jumlah DESC, u.nama LIMIT ?';

        $stmt = $this->pdo->prepare($sql);
        $posisi = 1;
        foreach ($params as $nilai) {
            $stmt->bindValue($posisi++, $nilai, PDO::PARAM_STR);
        }
        $stmt->bindValue($posisi, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function technicianPublicProfile(int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT tp.*, u.nama, u.kota,
                    (SELECT COALESCE(AVG(tr.bintang), 0) FROM technician_ratings tr
                     WHERE tr.teknisi_id = tp.user_id) AS rating_rata,
                    (SELECT COUNT(*) FROM technician_ratings tr
                     WHERE tr.teknisi_id = tp.user_id) AS rating_jumlah
             FROM technician_profiles tp
             JOIN users u ON u.id = tp.user_id
             WHERE tp.user_id = ? AND tp.status = 'terverifikasi'
             LIMIT 1"
        );
        $stmt->execute([$userId]);
        return $stmt->fetch() ?: null;
    }

    public function technicianReviews(int $userId, int $limit = 20): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT tr.*, u.nama AS nama_user
             FROM technician_ratings tr
             JOIN users u ON u.id = tr.user_id
             WHERE tr.teknisi_id = ?
             ORDER BY tr.dibuat_pada DESC, tr.id DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function technicianRatingSummary(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) AS total, COALESCE(AVG(bintang), 0) AS rata,
                    COALESCE(SUM(bintang = 5), 0) AS b5,
                    COALESCE(SUM(bintang = 4), 0) AS b4,
                    COALESCE(SUM(bintang = 3), 0) AS b3,
                    COALESCE(SUM(bintang = 2), 0) AS b2,
                    COALESCE(SUM(bintang = 1), 0) AS b1
             FROM technician_ratings WHERE teknisi_id = ?'
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch() ?: [];

        return [
            'total' => (int) ($row['total'] ?? 0),
            'rata'  => (float) ($row['rata'] ?? 0),
            'b5'    => (int) ($row['b5'] ?? 0),
            'b4'    => (int) ($row['b4'] ?? 0),
            'b3'    => (int) ($row['b3'] ?? 0),
            'b2'    => (int) ($row['b2'] ?? 0),
            'b1'    => (int) ($row['b1'] ?? 0),
        ];
    }

    // ---------------------------------------------------------
    // Rekomendasi dan pengajuan teknisi
    // ---------------------------------------------------------

    public function diagnosisCategoryIds(int $diagnosisId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT DISTINCT s.category_id
             FROM diagnosis_details dd
             JOIN symptoms s ON s.id = dd.symptom_id
             WHERE dd.diagnosis_id = ?'
        );
        $stmt->execute([$diagnosisId]);
        return array_map('intval', array_column($stmt->fetchAll(), 'category_id'));
    }

    /** Kategori gejala yang terkait dengan satu penyebab melalui aturan aktif. */
    public function causeCategoryIds(int $causeId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT DISTINCT s.category_id
             FROM rules r
             JOIN rule_symptoms rs ON rs.rule_id = r.id
             JOIN symptoms s ON s.id = rs.symptom_id
             WHERE r.cause_id = ? AND r.aktif = 1'
        );
        $stmt->execute([$causeId]);
        return array_map('intval', array_column($stmt->fetchAll(), 'category_id'));
    }

    /** Teknisi terverifikasi yang paling cocok untuk satu diagnosis. */
    public function recommendedTechniciansForDiagnosis(int $diagnosisId, int $userId, int $limit = 3): array
    {
        return $this->recommendedTechniciansForCategories(
            $this->diagnosisCategoryIds($diagnosisId),
            $diagnosisId,
            $userId,
            $limit
        );
    }

    /** Teknisi terverifikasi yang cocok untuk satu penyebab tertentu. */
    public function recommendedTechniciansForCause(
        int $diagnosisId,
        int $causeId,
        int $userId,
        int $limit = 2
    ): array {
        $categoryIds = $this->causeCategoryIds($causeId);
        if (!$categoryIds) {
            $categoryIds = $this->diagnosisCategoryIds($diagnosisId);
        }

        return $this->recommendedTechniciansForCategories($categoryIds, $diagnosisId, $userId, $limit);
    }

    private function recommendedTechniciansForCategories(
        array $categoryIds,
        int $diagnosisId,
        int $userId,
        int $limit
    ): array {
        $categoryIds = array_values(array_unique(array_filter(array_map('intval', $categoryIds))));
        if (!$categoryIds || $this->activeOfferForDiagnosis($diagnosisId) !== null) {
            return [];
        }

        $stmtKota = $this->pdo->prepare('SELECT kota FROM users WHERE id = ?');
        $stmtKota->execute([$userId]);
        $kota = (string) ($stmtKota->fetchColumn() ?: '');

        $in = implode(',', array_fill(0, count($categoryIds), '?'));
        $sql = "SELECT tp.user_id, tp.nama_toko, u.nama, u.kota, tp.keterampilan,
                    (SELECT COUNT(*) FROM technician_skills ts
                     WHERE ts.technician_user_id = tp.user_id AND ts.category_id IN ($in)) AS cocok,
                    (SELECT COALESCE(AVG(tr.bintang), 0) FROM technician_ratings tr
                     WHERE tr.teknisi_id = tp.user_id) AS rating_rata,
                    (SELECT COUNT(*) FROM technician_ratings tr
                     WHERE tr.teknisi_id = tp.user_id) AS rating_jumlah,
                    (SELECT GROUP_CONCAT(c.nama_kategori ORDER BY c.urutan SEPARATOR ', ')
                     FROM technician_skills ts
                     JOIN categories c ON c.id = ts.category_id
                     WHERE ts.technician_user_id = tp.user_id) AS keahlian,
                    CASE WHEN u.kota = ? THEN 1 ELSE 0 END AS sekota
                FROM technician_profiles tp
                JOIN users u ON u.id = tp.user_id
                WHERE tp.status = 'terverifikasi'
                  AND tp.user_id <> ?
                  AND EXISTS (SELECT 1 FROM technician_skills ts
                              WHERE ts.technician_user_id = tp.user_id AND ts.category_id IN ($in))
                  AND NOT EXISTS (SELECT 1 FROM technician_offers o
                                  WHERE o.diagnosis_id = ? AND o.teknisi_id = tp.user_id)
                ORDER BY cocok DESC, rating_rata DESC, sekota DESC, rating_jumlah DESC, u.nama
                LIMIT ?";

        $params = [];
        foreach ($categoryIds as $id) {
            $params[] = [$id, PDO::PARAM_INT];
        }
        $params[] = [$kota, PDO::PARAM_STR];
        $params[] = [$userId, PDO::PARAM_INT];
        foreach ($categoryIds as $id) {
            $params[] = [$id, PDO::PARAM_INT];
        }
        $params[] = [$diagnosisId, PDO::PARAM_INT];

        $stmt = $this->pdo->prepare($sql);
        $posisi = 1;
        foreach ($params as [$nilai, $tipe]) {
            $stmt->bindValue($posisi++, $nilai, $tipe);
        }
        $stmt->bindValue($posisi, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Buat pengajuan/undangan baru. */
    public function createOffer(
        int $diagnosisId,
        int $userId,
        int $teknisiId,
        string $initiatedBy,
        ?string $pesan = null
    ): int {
        if (!in_array($initiatedBy, ['user', 'teknisi'], true)) {
            throw new InvalidArgumentException('Jenis pengajuan tidak valid.');
        }
        if ($userId === $teknisiId) {
            throw new InvalidArgumentException('Anda tidak dapat mengajukan diri pada diagnosis sendiri.');
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT user_id FROM diagnoses WHERE id = ? FOR UPDATE');
            $stmt->execute([$diagnosisId]);
            $pemilik = $stmt->fetchColumn();
            if ($pemilik === false || (int) $pemilik !== $userId) {
                throw new InvalidArgumentException('Diagnosis tidak ditemukan.');
            }

            $cekTeknisi = $this->pdo->prepare(
                "SELECT status FROM technician_profiles WHERE user_id = ? FOR UPDATE"
            );
            $cekTeknisi->execute([$teknisiId]);
            if ($cekTeknisi->fetchColumn() !== 'terverifikasi') {
                throw new InvalidArgumentException('Teknisi belum terverifikasi.');
            }

            if ($this->activeOfferForDiagnosis($diagnosisId) !== null) {
                throw new InvalidArgumentException('Diagnosis ini sudah ditangani teknisi lain.');
            }

            $cek = $this->pdo->prepare(
                'SELECT id FROM technician_offers WHERE diagnosis_id = ? AND teknisi_id = ?'
            );
            $cek->execute([$diagnosisId, $teknisiId]);
            if ($cek->fetch()) {
                throw new InvalidArgumentException('Pengajuan untuk teknisi ini sudah ada.');
            }

            $insert = $this->pdo->prepare(
                'INSERT INTO technician_offers (diagnosis_id, user_id, teknisi_id, initiated_by, pesan)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $insert->execute([$diagnosisId, $userId, $teknisiId, $initiatedBy, $pesan]);
            $offerId = (int) $this->pdo->lastInsertId();

            $this->pdo->commit();
            return $offerId;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function offer(int $offerId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT o.*, d.hasil_teratas, d.ringkasan, d.waktu AS waktu_diagnosis,
                    u.nama AS nama_user, u.no_hp AS hp_user, u.kota AS kota_user,
                    t.nama AS nama_teknisi, t.no_hp AS hp_teknisi, t.kota AS kota_teknisi,
                    tp.nama_toko AS toko_teknisi, tp.alamat AS alamat_teknisi, tp.keterampilan
             FROM technician_offers o
             JOIN diagnoses d ON d.id = o.diagnosis_id
             JOIN users u ON u.id = o.user_id
             JOIN users t ON t.id = o.teknisi_id
             LEFT JOIN technician_profiles tp ON tp.user_id = o.teknisi_id
             WHERE o.id = ?
             LIMIT 1'
        );
        $stmt->execute([$offerId]);
        return $stmt->fetch() ?: null;
    }

    public function activeOfferForDiagnosis(int $diagnosisId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT o.*, t.nama AS nama_teknisi, tp.nama_toko AS toko_teknisi
             FROM technician_offers o
             JOIN users t ON t.id = o.teknisi_id
             LEFT JOIN technician_profiles tp ON tp.user_id = o.teknisi_id
             WHERE o.diagnosis_id = ? AND o.status IN ('diterima', 'selesai')
             ORDER BY o.direspons_pada DESC, o.id DESC
             LIMIT 1"
        );
        $stmt->execute([$diagnosisId]);
        return $stmt->fetch() ?: null;
    }

    public function offersForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT o.*, d.hasil_teratas, d.waktu AS waktu_diagnosis,
                    t.nama AS nama_teknisi, t.kota AS kota_teknisi, tp.nama_toko AS toko_teknisi,
                    tp.keterampilan,
                    (SELECT COALESCE(AVG(tr.bintang), 0) FROM technician_ratings tr
                     WHERE tr.teknisi_id = o.teknisi_id) AS rating_teknisi,
                    (SELECT COUNT(*) FROM messages m
                     WHERE m.offer_id = o.id AND m.sender_id <> ? AND m.dibaca_pada IS NULL) AS belum_dibaca
             FROM technician_offers o
             JOIN diagnoses d ON d.id = o.diagnosis_id
             JOIN users t ON t.id = o.teknisi_id
             LEFT JOIN technician_profiles tp ON tp.user_id = o.teknisi_id
             WHERE o.user_id = ?
             ORDER BY o.dibuat_pada DESC, o.id DESC'
        );
        $stmt->execute([$userId, $userId]);
        return $stmt->fetchAll();
    }

    public function offersForTechnician(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT o.*, d.hasil_teratas, d.waktu AS waktu_diagnosis,
                    u.nama AS nama_user, u.kota AS kota_user, u.no_hp AS no_hp,
                    (SELECT COUNT(*) FROM messages m
                     WHERE m.offer_id = o.id AND m.sender_id <> ? AND m.dibaca_pada IS NULL) AS belum_dibaca
             FROM technician_offers o
             JOIN diagnoses d ON d.id = o.diagnosis_id
             JOIN users u ON u.id = o.user_id
             WHERE o.teknisi_id = ?
             ORDER BY o.dibuat_pada DESC, o.id DESC'
        );
        $stmt->execute([$userId, $userId]);
        return $stmt->fetchAll();
    }

    /**
     * Terima, tolak, atau batalkan pengajuan.
     * Menerima satu pengajuan otomatis menolak pengajuan lain pada diagnosis yang sama.
     */
    public function respondToOffer(int $offerId, int $actorId, string $action): array
    {
        if (!in_array($action, ['terima', 'tolak', 'batal'], true)) {
            throw new InvalidArgumentException('Aksi pengajuan tidak valid.');
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM technician_offers WHERE id = ? FOR UPDATE');
            $stmt->execute([$offerId]);
            $offer = $stmt->fetch();
            if (!$offer) {
                throw new InvalidArgumentException('Pengajuan tidak ditemukan.');
            }
            if ($offer['status'] !== 'menunggu') {
                throw new InvalidArgumentException('Pengajuan ini sudah diproses.');
            }

            // Kunci diagnosis agar dua penerimaan bersamaan tidak lolos.
            $this->pdo->prepare('SELECT id FROM diagnoses WHERE id = ? FOR UPDATE')
                ->execute([(int) $offer['diagnosis_id']]);

            $adalahUser = (int) $offer['user_id'] === $actorId;
            $adalahTeknisi = (int) $offer['teknisi_id'] === $actorId;
            if (!$adalahUser && !$adalahTeknisi) {
                throw new InvalidArgumentException('Anda bukan bagian dari pengajuan ini.');
            }

            $pengirim = $offer['initiated_by'];
            $aktorAdalahPengirim = ($pengirim === 'user' && $adalahUser)
                || ($pengirim === 'teknisi' && $adalahTeknisi);

            if ($action === 'batal') {
                if (!$aktorAdalahPengirim) {
                    throw new InvalidArgumentException('Hanya pengirim yang dapat membatalkan pengajuan.');
                }
                $status = 'dibatalkan';
            } elseif ($aktorAdalahPengirim) {
                throw new InvalidArgumentException('Pengajuan ini menunggu respons pihak lain.');
            } elseif ($action === 'terima') {
                $cek = $this->pdo->prepare(
                    "SELECT id FROM technician_offers
                     WHERE diagnosis_id = ? AND status IN ('diterima', 'selesai') AND id <> ?
                     FOR UPDATE"
                );
                $cek->execute([(int) $offer['diagnosis_id'], $offerId]);
                if ($cek->fetch()) {
                    throw new InvalidArgumentException('Diagnosis ini sudah ditangani teknisi lain.');
                }

                $update = $this->pdo->prepare(
                    "UPDATE technician_offers SET status = 'diterima', direspons_pada = NOW() WHERE id = ?"
                );
                $update->execute([$offerId]);

                $this->pdo->prepare(
                    "UPDATE technician_offers
                     SET status = 'ditolak', direspons_pada = NOW()
                     WHERE diagnosis_id = ? AND id <> ? AND status = 'menunggu'"
                )->execute([(int) $offer['diagnosis_id'], $offerId]);

                $status = 'diterima';
            } else {
                $status = 'ditolak';
            }

            if ($status !== 'diterima') {
                $update = $this->pdo->prepare(
                    'UPDATE technician_offers SET status = ?, direspons_pada = NOW() WHERE id = ?'
                );
                $update->execute([$status, $offerId]);
            }

            $this->pdo->commit();
            return $this->offer($offerId) ?? [];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function completeOffer(int $offerId, int $userId): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE technician_offers
             SET status = 'selesai', selesai_pada = NOW()
             WHERE id = ? AND user_id = ? AND status = 'diterima'"
        );
        $stmt->execute([$offerId, $userId]);
        if ($stmt->rowCount() === 0) {
            throw new InvalidArgumentException('Konsultasi tidak dapat ditandai selesai.');
        }
    }

    // ---------------------------------------------------------
    // Chat
    // ---------------------------------------------------------

    public function messagesForOffer(int $offerId, int $afterId = 0, int $limit = 200): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT m.*, u.nama AS nama_pengirim
             FROM messages m
             JOIN users u ON u.id = m.sender_id
             WHERE m.offer_id = ? AND m.id > ?
             ORDER BY m.id
             LIMIT ?'
        );
        $stmt->bindValue(1, $offerId, PDO::PARAM_INT);
        $stmt->bindValue(2, $afterId, PDO::PARAM_INT);
        $stmt->bindValue(3, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function message(int $messageId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT m.*, u.nama AS nama_pengirim
             FROM messages m JOIN users u ON u.id = m.sender_id
             WHERE m.id = ? LIMIT 1'
        );
        $stmt->execute([$messageId]);
        return $stmt->fetch() ?: null;
    }

    public function sendMessage(int $offerId, int $senderId, string $isi): int
    {
        $offer = $this->offer($offerId);
        if (!$offer) {
            throw new InvalidArgumentException('Percakapan tidak ditemukan.');
        }
        if ((int) $offer['user_id'] !== $senderId && (int) $offer['teknisi_id'] !== $senderId) {
            throw new InvalidArgumentException('Anda bukan bagian dari percakapan ini.');
        }
        if ($offer['status'] !== 'diterima') {
            throw new InvalidArgumentException('Percakapan ini sudah ditutup.');
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO messages (offer_id, sender_id, isi) VALUES (?, ?, ?)'
        );
        $stmt->execute([$offerId, $senderId, $isi]);
        return (int) $this->pdo->lastInsertId();
    }

    public function markMessagesRead(int $offerId, int $readerId): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE messages SET dibaca_pada = NOW()
             WHERE offer_id = ? AND sender_id <> ? AND dibaca_pada IS NULL'
        );
        $stmt->execute([$offerId, $readerId]);
    }

    public function unreadMessageCount(int $userId): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*)
             FROM messages m
             JOIN technician_offers o ON o.id = m.offer_id
             WHERE o.status = 'diterima'
               AND (o.user_id = ? OR o.teknisi_id = ?)
               AND m.sender_id <> ?
               AND m.dibaca_pada IS NULL"
        );
        $stmt->execute([$userId, $userId, $userId]);
        return (int) $stmt->fetchColumn();
    }

    /** Jumlah undangan chat yang masih menunggu respons pengguna aktif. */
    public function incomingOfferCount(int $userId): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*)
             FROM technician_offers
             WHERE status = 'menunggu'
               AND ((user_id = ? AND initiated_by = 'teknisi')
                    OR (teknisi_id = ? AND initiated_by = 'user'))"
        );
        $stmt->execute([$userId, $userId]);
        return (int) $stmt->fetchColumn();
    }

    public function conversationsForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT o.*, d.hasil_teratas,
                    CASE WHEN o.user_id = ? THEN t.nama ELSE u.nama END AS lawan_nama,
                    CASE WHEN o.user_id = ? THEN t.id ELSE u.id END AS lawan_id,
                    tp.nama_toko AS toko_teknisi,
                    (SELECT m.isi FROM messages m WHERE m.offer_id = o.id ORDER BY m.id DESC LIMIT 1) AS pesan_terakhir,
                    (SELECT m.dibuat_pada FROM messages m WHERE m.offer_id = o.id ORDER BY m.id DESC LIMIT 1) AS waktu_pesan_terakhir,
                    (SELECT COUNT(*) FROM messages m
                     WHERE m.offer_id = o.id AND m.sender_id <> ? AND m.dibaca_pada IS NULL) AS belum_dibaca
             FROM technician_offers o
             JOIN diagnoses d ON d.id = o.diagnosis_id
             JOIN users u ON u.id = o.user_id
             JOIN users t ON t.id = o.teknisi_id
             LEFT JOIN technician_profiles tp ON tp.user_id = o.teknisi_id
             WHERE (o.user_id = ? OR o.teknisi_id = ?)
               AND o.status IN ('diterima', 'selesai')
             ORDER BY COALESCE(waktu_pesan_terakhir, o.direspons_pada, o.dibuat_pada) DESC, o.id DESC"
        );
        $stmt->execute([$userId, $userId, $userId, $userId, $userId]);
        return $stmt->fetchAll();
    }

    // ---------------------------------------------------------
    // Rating teknisi
    // ---------------------------------------------------------

    public function ratingForOffer(int $offerId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM technician_ratings WHERE offer_id = ? LIMIT 1');
        $stmt->execute([$offerId]);
        return $stmt->fetch() ?: null;
    }

    /** Simpan rating; hanya pemilik offer dan hanya setelah konsultasi selesai. */
    public function saveRating(int $offerId, int $userId, int $bintang, ?string $ulasan): void
    {
        if ($bintang < 1 || $bintang > 5) {
            throw new InvalidArgumentException('Bintang harus antara 1 dan 5.');
        }

        $offer = $this->offer($offerId);
        if (!$offer || (int) $offer['user_id'] !== $userId) {
            throw new InvalidArgumentException('Konsultasi tidak ditemukan.');
        }
        if ($offer['status'] !== 'selesai') {
            throw new InvalidArgumentException('Rating hanya dapat diberikan setelah konsultasi selesai.');
        }

        $existing = $this->ratingForOffer($offerId);
        if ($existing) {
            $dibuat = strtotime((string) $existing['dibuat_pada']);
            if ($dibuat !== false && ($dibuat + 7 * 86400) < time()) {
                throw new InvalidArgumentException('Batas waktu mengubah rating sudah lewat.');
            }
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO technician_ratings (offer_id, teknisi_id, user_id, bintang, ulasan)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE bintang = VALUES(bintang), ulasan = VALUES(ulasan)'
        );
        $stmt->execute([$offerId, (int) $offer['teknisi_id'], $userId, $bintang, $ulasan]);
    }

    // ---------------------------------------------------------
    // Diagnosis terbuka dan verifikasi admin
    // ---------------------------------------------------------

    /** Kota unik dari diagnosis terbuka yang masih dapat dilihat teknisi. */
    public function openDiagnosisCities(int $technicianId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT DISTINCT u.kota
             FROM diagnoses d
             JOIN users u ON u.id = d.user_id
             WHERE d.user_id IS NOT NULL
               AND d.user_id <> ?
               AND d.waktu >= DATE_SUB(NOW(), INTERVAL 30 DAY)
               AND u.kota IS NOT NULL AND u.kota <> ''
               AND NOT EXISTS (SELECT 1 FROM technician_offers o
                               WHERE o.diagnosis_id = d.id AND o.status IN ('diterima', 'selesai'))
               AND NOT EXISTS (SELECT 1 FROM technician_offers o
                               WHERE o.diagnosis_id = d.id AND o.teknisi_id = ?)
             ORDER BY u.kota"
        );
        $stmt->execute([$technicianId, $technicianId]);

        return array_values(array_filter(array_map(
            static fn ($kota): string => trim((string) $kota),
            array_column($stmt->fetchAll(), 'kota')
        )));
    }

    public function openDiagnosesForTechnician(
        int $technicianId,
        ?int $categoryId = null,
        string $kota = '',
        string $q = '',
        int $limit = 50
    ): array {
        $sql = "SELECT d.id, d.waktu, d.hasil_teratas, d.ringkasan,
                    u.nama AS nama_user, u.kota,
                    (SELECT dr.skor FROM diagnosis_results dr
                     WHERE dr.diagnosis_id = d.id ORDER BY dr.urutan LIMIT 1) AS skor_teratas,
                    (SELECT COUNT(*) FROM diagnosis_details dd
                     WHERE dd.diagnosis_id = d.id) AS jumlah_gejala,
                    (SELECT GROUP_CONCAT(DISTINCT c.nama_kategori ORDER BY c.urutan SEPARATOR ', ')
                     FROM diagnosis_details dd
                     JOIN symptoms s ON s.id = dd.symptom_id
                     JOIN categories c ON c.id = s.category_id
                     WHERE dd.diagnosis_id = d.id) AS kategori,
                    (SELECT GROUP_CONCAT(s.pertanyaan SEPARATOR ' - ')
                     FROM diagnosis_details dd
                     JOIN symptoms s ON s.id = dd.symptom_id
                     WHERE dd.diagnosis_id = d.id) AS gejala
                FROM diagnoses d
                JOIN users u ON u.id = d.user_id
                WHERE d.user_id IS NOT NULL
                  AND d.user_id <> ?
                  AND d.waktu >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                  AND NOT EXISTS (SELECT 1 FROM technician_offers o
                                  WHERE o.diagnosis_id = d.id AND o.status IN ('diterima', 'selesai'))
                  AND NOT EXISTS (SELECT 1 FROM technician_offers o
                                  WHERE o.diagnosis_id = d.id AND o.teknisi_id = ?)";
        $params = [$technicianId, $technicianId];

        if ($categoryId !== null && $categoryId > 0) {
            $sql .= ' AND EXISTS (SELECT 1 FROM diagnosis_details dd
                                  JOIN symptoms s ON s.id = dd.symptom_id
                                  WHERE dd.diagnosis_id = d.id AND s.category_id = ?)';
            $params[] = $categoryId;
        }
        if ($kota !== '') {
            $sql .= ' AND u.kota LIKE ?';
            $params[] = '%' . $kota . '%';
        }
        if ($q !== '') {
            $sql .= ' AND (d.hasil_teratas LIKE ? OR d.ringkasan LIKE ?
                           OR EXISTS (SELECT 1 FROM diagnosis_details dd
                                      JOIN symptoms s ON s.id = dd.symptom_id
                                      WHERE dd.diagnosis_id = d.id AND s.pertanyaan LIKE ?))';
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql .= ' ORDER BY d.waktu DESC, d.id DESC LIMIT ?';

        $stmt = $this->pdo->prepare($sql);
        $posisi = 1;
        foreach ($params as $nilai) {
            $stmt->bindValue($posisi++, $nilai, PDO::PARAM_STR);
        }
        $stmt->bindValue($posisi, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Detail diagnosis yang boleh dilihat teknisi: masih terbuka atau milik pengajuannya. */
    public function diagnosisForTechnician(int $diagnosisId, int $technicianId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT d.*, u.nama AS nama_user, u.kota,
                    (SELECT GROUP_CONCAT(DISTINCT c.nama_kategori ORDER BY c.urutan SEPARATOR ', ')
                     FROM diagnosis_details dd
                     JOIN symptoms s ON s.id = dd.symptom_id
                     JOIN categories c ON c.id = s.category_id
                     WHERE dd.diagnosis_id = d.id) AS kategori
             FROM diagnoses d
             JOIN users u ON u.id = d.user_id
             WHERE d.id = ? AND d.user_id IS NOT NULL AND d.user_id <> ?
               AND (
                    EXISTS (SELECT 1 FROM technician_offers o
                            WHERE o.diagnosis_id = d.id AND o.teknisi_id = ?
                              AND o.status IN ('menunggu', 'diterima', 'selesai'))
                    OR (
                        d.waktu >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                        AND NOT EXISTS (SELECT 1 FROM technician_offers o
                                        WHERE o.diagnosis_id = d.id AND o.status IN ('diterima', 'selesai'))
                    )
               )
             LIMIT 1"
        );
        $stmt->execute([$diagnosisId, $technicianId, $technicianId]);
        return $stmt->fetch() ?: null;
    }

    public function offerForDiagnosisAndTechnician(int $diagnosisId, int $technicianId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM technician_offers WHERE diagnosis_id = ? AND teknisi_id = ? LIMIT 1'
        );
        $stmt->execute([$diagnosisId, $technicianId]);
        return $stmt->fetch() ?: null;
    }

    public function techniciansForAdmin(string $status = '', string $q = ''): array
    {
        $sql = 'SELECT tp.*, u.nama, u.email, u.no_hp, u.kota,
                    (SELECT COUNT(*) FROM technician_skills ts
                     WHERE ts.technician_user_id = tp.user_id) AS jumlah_keahlian,
                    (SELECT GROUP_CONCAT(c.nama_kategori ORDER BY c.urutan SEPARATOR \', \')
                     FROM technician_skills ts
                     JOIN categories c ON c.id = ts.category_id
                     WHERE ts.technician_user_id = tp.user_id) AS keahlian
                FROM technician_profiles tp
                JOIN users u ON u.id = tp.user_id
                WHERE 1 = 1';
        $params = [];

        if (in_array($status, ['menunggu', 'terverifikasi', 'ditolak'], true)) {
            $sql .= ' AND tp.status = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $sql .= ' AND (u.nama LIKE ? OR u.email LIKE ? OR tp.nama_toko LIKE ? OR tp.keterampilan LIKE ?)';
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql .= " ORDER BY FIELD(tp.status, 'menunggu', 'terverifikasi', 'ditolak'), tp.dibuat_pada DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function verifyTechnician(int $userId, int $adminId, string $status, ?string $catatan = null): void
    {
        if (!in_array($status, ['terverifikasi', 'ditolak'], true)) {
            throw new InvalidArgumentException('Status verifikasi tidak valid.');
        }
        if ($status === 'ditolak' && trim((string) $catatan) === '') {
            throw new InvalidArgumentException('Catatan wajib diisi saat menolak teknisi.');
        }

        $stmt = $this->pdo->prepare(
            'UPDATE technician_profiles
             SET status = ?, catatan_admin = ?, diverifikasi_oleh = ?, diverifikasi_pada = NOW()
             WHERE user_id = ?'
        );
        $stmt->execute([$status, $catatan, $adminId, $userId]);
        if ($stmt->rowCount() === 0) {
            throw new InvalidArgumentException('Profil teknisi tidak ditemukan.');
        }
    }

    public function technicianStats(): array
    {
        $row = $this->pdo->query(
            "SELECT
                COALESCE(SUM(status = 'menunggu'), 0) AS menunggu,
                COALESCE(SUM(status = 'terverifikasi'), 0) AS terverifikasi,
                COALESCE(SUM(status = 'ditolak'), 0) AS ditolak
             FROM technician_profiles"
        )->fetch() ?: [];

        $konsultasi = (int) $this->pdo->query(
            "SELECT COUNT(*) FROM technician_offers WHERE status IN ('diterima', 'selesai')"
        )->fetchColumn();

        $rating = $this->pdo->query(
            'SELECT COALESCE(AVG(bintang), 0) FROM technician_ratings'
        )->fetchColumn();

        return [
            'menunggu'      => (int) ($row['menunggu'] ?? 0),
            'terverifikasi' => (int) ($row['terverifikasi'] ?? 0),
            'ditolak'       => (int) ($row['ditolak'] ?? 0),
            'konsultasi'    => $konsultasi,
            'rating_rata'   => (float) $rating,
        ];
    }
}
