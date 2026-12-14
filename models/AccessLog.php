<?php

declare(strict_types=1);

/**
 * Modelo de Bitácora y Control de Accesos (access_logs — Módulo 5, ADR-004).
 *
 * Evalúa el estado del miembro y la vigencia real de su membresía en payments
 * (coverage_start_date .. coverage_end_date) registrando accesos autorizados
 * y denegados con su motivo auditable.
 */
class AccessLog
{
    public const STATUSES = ['allowed', 'denied'];

    private PDO $db;
    private Member $memberModel;
    private Payment $paymentModel;

    public function __construct(
        ?PDO $connection = null,
        ?Member $memberModel = null,
        ?Payment $paymentModel = null
    ) {
        $this->db = $connection ?? Database::getInstance()->getConnection();
        $this->memberModel = $memberModel ?? new Member($this->db);
        $this->paymentModel = $paymentModel ?? new Payment($this->db);
    }

    /**
     * Lista registros de acceso con filtros opcionales por miembro, estado y rango de fechas.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(
        ?int $memberId = null,
        ?string $statusFilter = null,
        ?string $dateFrom = null,
        ?string $dateTo = null
    ): array {
        $sql = 'SELECT al.*,
                       m.name AS member_name,
                       m.email AS member_email,
                       m.status AS member_status,
                       p.coverage_start_date,
                       p.coverage_end_date,
                       mt.name AS membership_type_name,
                       u.full_name AS registered_by_name
                FROM access_logs al
                INNER JOIN members m ON m.id = al.member_id
                LEFT JOIN payments p ON p.id = al.payment_id
                LEFT JOIN membership_types mt ON mt.id = p.membership_type_id
                LEFT JOIN users u ON u.id = al.registered_by_user_id';

        $conditions = [];
        $params = [];

        if ($memberId !== null) {
            $conditions[] = 'al.member_id = :member_id';
            $params['member_id'] = $memberId;
        }

        if ($statusFilter !== null && Validator::inWhitelist($statusFilter, self::STATUSES)) {
            $conditions[] = 'al.access_status = :access_status';
            $params['access_status'] = $statusFilter;
        }

        if ($dateFrom !== null && Validator::isValidDate($dateFrom)) {
            $conditions[] = 'al.entry_at::date >= :date_from';
            $params['date_from'] = $dateFrom;
        }

        if ($dateTo !== null && Validator::isValidDate($dateTo)) {
            $conditions[] = 'al.entry_at::date <= :date_to';
            $params['date_to'] = $dateTo;
        }

        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY al.entry_at DESC, al.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Obtiene los miembros actualmente dentro del gimnasio (acceso permitido sin salida).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCurrentlyInside(): array
    {
        $sql = "SELECT al.*,
                       m.name AS member_name,
                       m.email AS member_email,
                       p.coverage_end_date,
                       mt.name AS membership_type_name
                FROM access_logs al
                INNER JOIN members m ON m.id = al.member_id
                LEFT JOIN payments p ON p.id = al.payment_id
                LEFT JOIN membership_types mt ON mt.id = p.membership_type_id
                WHERE al.access_status = 'allowed'
                  AND al.exit_at IS NULL
                ORDER BY al.entry_at DESC, al.id DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Obtiene un registro de acceso por su ID.
     *
     * @return array<string, mixed>|false
     */
    public function getById(int $id)
    {
        $sql = 'SELECT al.*,
                       m.name AS member_name,
                       m.email AS member_email
                FROM access_logs al
                INNER JOIN members m ON m.id = al.member_id
                WHERE al.id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Obtiene la entrada abierta actual de un miembro, si existe.
     *
     * @return array<string, mixed>|false
     */
    public function getOpenEntryForMember(int $memberId)
    {
        $sql = "SELECT *
                FROM access_logs
                WHERE member_id = :member_id
                  AND access_status = 'allowed'
                  AND exit_at IS NULL
                ORDER BY entry_at DESC, id DESC
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['member_id' => $memberId]);

        return $stmt->fetch();
    }

    /**
     * Evalúa en servidor la elegibilidad de un miembro y persiste el evento (allowed o denied).
     *
     * @return array{
     *     id: int,
     *     access_status: string,
     *     denial_reason: ?string,
     *     payment_id: ?int
     * }
     * @throws DomainException Si el miembro no existe.
     */
    public function evaluateAndRecordCheckIn(
        int $memberId,
        ?int $registeredByUserId = null,
        ?string $notes = null,
        ?string $referenceDate = null
    ): array {
        $member = $this->memberModel->getById($memberId);
        if (!is_array($member)) {
            throw new DomainException('El miembro seleccionado no existe.');
        }

        $refDate = ($referenceDate !== null && Validator::isValidDate($referenceDate))
            ? $referenceDate
            : date('Y-m-d');

        $accessStatus = 'denied';
        $denialReason = null;
        $paymentId = null;

        $memberStatus = (string) ($member['status'] ?? '');
        if ($memberStatus === 'inactive') {
            $denialReason = 'Miembro inactivo';
        } elseif ($memberStatus === 'suspended') {
            $denialReason = 'Miembro suspendido';
        } elseif ($memberStatus !== 'active') {
            $denialReason = 'Estado de miembro no habilitado para ingreso';
        } else {
            $openEntry = $this->getOpenEntryForMember($memberId);
            if (is_array($openEntry)) {
                $denialReason = 'El miembro ya tiene una entrada abierta sin salida registrada';
            } else {
                $activeCoverage = $this->paymentModel->getActiveCoverage($memberId, $refDate);
                if (is_array($activeCoverage)) {
                    $accessStatus = 'allowed';
                    $paymentId = (int) $activeCoverage['id'];
                } else {
                    $denialReason = $this->determineMembershipDenialReason($memberId, $refDate);
                }
            }
        }

        $sql = 'INSERT INTO access_logs (
                    member_id, payment_id, registered_by_user_id, access_status, denial_reason, notes
                ) VALUES (
                    :member_id, :payment_id, :registered_by_user_id, :access_status, :denial_reason, :notes
                )';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'member_id' => $memberId,
            'payment_id' => $paymentId,
            'registered_by_user_id' => $registeredByUserId,
            'access_status' => $accessStatus,
            'denial_reason' => $denialReason,
            'notes' => ($notes !== null && $notes !== '') ? $notes : null,
        ]);

        return [
            'id' => (int) $this->db->lastInsertId(),
            'access_status' => $accessStatus,
            'denial_reason' => $denialReason,
            'payment_id' => $paymentId,
        ];
    }

    /**
     * Registra la salida (exit_at) sobre un acceso permitido que aún permanece abierto.
     *
     * @throws DomainException Si el acceso no existe, fue denegado o ya tiene salida registrada.
     */
    public function recordCheckOut(int $accessLogId): bool
    {
        $record = $this->getById($accessLogId);
        if (!is_array($record)) {
            throw new DomainException('Registro de acceso no encontrado.');
        }

        if ((string) $record['access_status'] !== 'allowed') {
            throw new DomainException('No se puede registrar salida sobre un acceso denegado.');
        }

        if ($record['exit_at'] !== null) {
            throw new DomainException('Este acceso ya cuenta con hora de salida registrada.');
        }

        $sql = "UPDATE access_logs
                SET exit_at = GREATEST(CURRENT_TIMESTAMP, entry_at)
                WHERE id = :id
                  AND access_status = 'allowed'
                  AND exit_at IS NULL";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $accessLogId]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Etiqueta legible en español para el resultado del acceso.
     */
    public static function statusLabel(string $status): string
    {
        $labels = [
            'allowed' => 'Autorizado',
            'denied' => 'Denegado',
        ];

        return $labels[$status] ?? 'Desconocido';
    }

    /**
     * Determina el motivo específico de denegación por membresía según el historial de pagos (ADR-004).
     */
    private function determineMembershipDenialReason(int $memberId, string $refDate): string
    {
        $payments = $this->paymentModel->getByMemberId($memberId);
        if (empty($payments)) {
            return 'Sin pagos de membresía registrados';
        }

        $hasAnyCoverage = false;
        $nearestFutureStart = null;

        foreach ($payments as $payment) {
            $start = is_string($payment['coverage_start_date'] ?? null) ? $payment['coverage_start_date'] : '';
            $end = is_string($payment['coverage_end_date'] ?? null) ? $payment['coverage_end_date'] : '';
            if ($start === '' || $end === '') {
                continue;
            }
            $hasAnyCoverage = true;
            if ($start > $refDate && ($nearestFutureStart === null || $start < $nearestFutureStart)) {
                $nearestFutureStart = $start;
            }
        }

        if (!$hasAnyCoverage) {
            return 'Pago histórico sin fechas de cobertura (requiere revisión manual)';
        }

        if ($nearestFutureStart !== null) {
            return 'Membresía aún no vigente (inicia el ' . $nearestFutureStart . ')';
        }

        return 'Membresía vencida';
    }
}
