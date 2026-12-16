<?php

declare(strict_types=1);

/**
 * Modelo de Miembro (acceso a datos PostgreSQL vía PDO).
 */
class Member
{
    private PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Database::getInstance()->getConnection();
    }

    /**
     * Obtiene todos los miembros con su fecha máxima de cobertura de membresía.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        $sql = 'SELECT m.*,
                       MAX(p.coverage_end_date) AS latest_coverage_end
                FROM members m
                LEFT JOIN payments p ON p.member_id = m.id
                GROUP BY m.id
                ORDER BY m.created_at DESC, m.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Obtiene un miembro por su ID.
     *
     * @return array<string, mixed>|false
     */
    public function getById(int $id)
    {
        $stmt = $this->db->prepare('SELECT * FROM members WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Crea un nuevo miembro en PostgreSQL.
     *
     * @param array{name: string, email: string, phone: ?string, registration_date: string} $data
     */
    public function create(array $data): int
    {
        $sql = 'INSERT INTO members (name, email, phone, registration_date)
                VALUES (:name, :email, :phone, :registration_date)';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'phone' => $data['phone'] !== '' ? $data['phone'] : null,
            'registration_date' => $data['registration_date'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Actualiza un miembro existente.
     *
     * @param array{name: string, email: string, phone: ?string, registration_date: string, status: string} $data
     */
    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE members
                SET name = :name,
                    email = :email,
                    phone = :phone,
                    registration_date = :registration_date,
                    status = :status
                WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'phone' => $data['phone'] !== '' ? $data['phone'] : null,
            'registration_date' => $data['registration_date'],
            'status' => $data['status'],
        ]);
    }

    /**
     * Elimina un miembro por ID.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM members WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Verifica si un email ya existe en la tabla members.
     */
    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM members WHERE LOWER(email) = LOWER(:email)';
        $params = ['email' => $email];

        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params['exclude_id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Obtiene estadísticas reales para el panel de Miembros (últimos 12 meses y accesos recientes).
     *
     * @return array{
     *     monthly: array<int, array{month_key: string, label: string, count: int, cumulative: int}>,
     *     weekly_access: array<int, array{day_key: string, label: string, allowed: int, denied: int}>,
     *     summary: array{
     *         total_members: int,
     *         active_members: int,
     *         inactive_members: int,
     *         active_coverage_members: int,
     *         active_rate: int,
     *         current_month_registrations: int,
     *         last_12_months_registrations: int,
     *         peak_month_label: string,
     *         peak_month_count: int,
     *         peak_month_index: int,
     *         weekly_allowed_total: int,
     *         weekly_denied_total: int
     *     }
     * }
     */
    public function getDashboardStats(): array
    {
        $monthNames = [
            1 => 'Ene',
            2 => 'Feb',
            3 => 'Mar',
            4 => 'Abr',
            5 => 'May',
            6 => 'Jun',
            7 => 'Jul',
            8 => 'Ago',
            9 => 'Sep',
            10 => 'Oct',
            11 => 'Nov',
            12 => 'Dic',
        ];
        $dayNames = [
            1 => 'Lun',
            2 => 'Mar',
            3 => 'Mié',
            4 => 'Jue',
            5 => 'Vie',
            6 => 'Sáb',
            7 => 'Dom',
        ];

        $summarySql = "SELECT COUNT(*)::INT AS total_members,
                              COUNT(*) FILTER (WHERE status = 'active')::INT AS active_members,
                              COUNT(*) FILTER (WHERE status <> 'active')::INT AS inactive_members,
                              COUNT(*) FILTER (
                                  WHERE registration_date < (
                                      DATE_TRUNC('month', CURRENT_DATE::TIMESTAMP) - INTERVAL '11 months'
                                  )::DATE
                              )::INT AS prior_members
                       FROM members";
        $summaryStmt = $this->db->prepare($summarySql);
        $summaryStmt->execute();
        $summaryRow = $summaryStmt->fetch();

        $totalMembers = is_array($summaryRow) ? (int) ($summaryRow['total_members'] ?? 0) : 0;
        $activeMembers = is_array($summaryRow) ? (int) ($summaryRow['active_members'] ?? 0) : 0;
        $inactiveMembers = is_array($summaryRow) ? (int) ($summaryRow['inactive_members'] ?? 0) : 0;
        $runningCumulative = is_array($summaryRow) ? (int) ($summaryRow['prior_members'] ?? 0) : 0;

        $coverageSql = 'SELECT COUNT(DISTINCT member_id)::INT
                        FROM payments
                        WHERE coverage_start_date <= CURRENT_DATE
                          AND coverage_end_date >= CURRENT_DATE';
        $coverageStmt = $this->db->prepare($coverageSql);
        $coverageStmt->execute();
        $activeCoverageMembers = (int) $coverageStmt->fetchColumn();

        $monthlySql = "SELECT TO_CHAR(gs.month_start, 'YYYY-MM') AS month_key,
                              EXTRACT(MONTH FROM gs.month_start)::INT AS month_num,
                              COUNT(m.id)::INT AS total
                       FROM generate_series(
                           DATE_TRUNC('month', CURRENT_DATE::TIMESTAMP) - INTERVAL '11 months',
                           DATE_TRUNC('month', CURRENT_DATE::TIMESTAMP),
                           INTERVAL '1 month'
                       ) AS gs(month_start)
                       LEFT JOIN members m
                         ON DATE_TRUNC('month', m.registration_date::TIMESTAMP) = gs.month_start
                       GROUP BY gs.month_start
                       ORDER BY gs.month_start ASC";
        $monthlyStmt = $this->db->prepare($monthlySql);
        $monthlyStmt->execute();
        $monthlyRows = $monthlyStmt->fetchAll();

        $monthly = [];
        $peakCount = -1;
        $peakLabel = '';
        $peakIndex = 0;
        $last12Total = 0;
        $currentMonthCount = 0;

        foreach ($monthlyRows as $idx => $row) {
            $monthNum = (int) ($row['month_num'] ?? 1);
            $label = $monthNames[$monthNum] ?? 'Mes';
            $count = (int) ($row['total'] ?? 0);
            $runningCumulative += $count;
            $last12Total += $count;
            $currentMonthCount = $count;

            if ($count >= $peakCount) {
                $peakCount = $count;
                $peakLabel = $label;
                $peakIndex = (int) $idx;
            }

            $monthly[] = [
                'month_key' => (string) ($row['month_key'] ?? ''),
                'label' => $label,
                'count' => $count,
                'cumulative' => $runningCumulative,
            ];
        }

        if ($peakCount < 0) {
            $peakCount = 0;
        }

        $weeklySql = "SELECT TO_CHAR(gs.day_start, 'YYYY-MM-DD') AS day_key,
                             EXTRACT(ISODOW FROM gs.day_start)::INT AS iso_dow,
                             COUNT(al.id) FILTER (WHERE al.access_status = 'allowed')::INT AS allowed_count,
                             COUNT(al.id) FILTER (WHERE al.access_status = 'denied')::INT AS denied_count
                      FROM generate_series(
                          (CURRENT_DATE - INTERVAL '6 days')::TIMESTAMP,
                          CURRENT_DATE::TIMESTAMP,
                          INTERVAL '1 day'
                      ) AS gs(day_start)
                      LEFT JOIN access_logs al
                        ON al.entry_at >= gs.day_start
                       AND al.entry_at < gs.day_start + INTERVAL '1 day'
                      GROUP BY gs.day_start
                      ORDER BY gs.day_start ASC";
        $weeklyStmt = $this->db->prepare($weeklySql);
        $weeklyStmt->execute();
        $weeklyRows = $weeklyStmt->fetchAll();

        $weeklyAccess = [];
        $weeklyAllowedTotal = 0;
        $weeklyDeniedTotal = 0;

        foreach ($weeklyRows as $row) {
            $isoDow = (int) ($row['iso_dow'] ?? 1);
            $allowed = (int) ($row['allowed_count'] ?? 0);
            $denied = (int) ($row['denied_count'] ?? 0);
            $weeklyAllowedTotal += $allowed;
            $weeklyDeniedTotal += $denied;

            $weeklyAccess[] = [
                'day_key' => (string) ($row['day_key'] ?? ''),
                'label' => $dayNames[$isoDow] ?? 'Día',
                'allowed' => $allowed,
                'denied' => $denied,
            ];
        }

        $activeRate = $totalMembers > 0
            ? (int) round(($activeMembers / $totalMembers) * 100)
            : 0;

        return [
            'monthly' => $monthly,
            'weekly_access' => $weeklyAccess,
            'summary' => [
                'total_members' => $totalMembers,
                'active_members' => $activeMembers,
                'inactive_members' => $inactiveMembers,
                'active_coverage_members' => $activeCoverageMembers,
                'active_rate' => $activeRate,
                'current_month_registrations' => $currentMonthCount,
                'last_12_months_registrations' => $last12Total,
                'peak_month_label' => $peakLabel,
                'peak_month_count' => $peakCount,
                'peak_month_index' => $peakIndex,
                'weekly_allowed_total' => $weeklyAllowedTotal,
                'weekly_denied_total' => $weeklyDeniedTotal,
            ],
        ];
    }
}
