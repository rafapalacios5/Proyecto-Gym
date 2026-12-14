<?php

declare(strict_types=1);

/**
 * Modelo de Asignaciones de Casilleros (locker_assignments — Módulo 2, ADR-006).
 *
 * Garantiza exclusividad de asignación mediante transacciones PDO con bloqueo
 * FOR UPDATE respaldadas por el índice único parcial uq_locker_active_assignment.
 */
class LockerAssignment
{
    private PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Database::getInstance()->getConnection();
    }

    /**
     * Obtiene el historial de asignaciones filtrable por casillero, miembro y estado.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(?int $lockerId = null, ?int $memberId = null, ?string $statusFilter = null): array
    {
        $sql = 'SELECT la.*,
                       l.code AS locker_code,
                       l.location AS locker_location,
                       l.size AS locker_size,
                       l.status AS locker_status,
                       m.name AS member_name,
                       m.email AS member_email
                FROM locker_assignments la
                INNER JOIN lockers l ON l.id = la.locker_id
                INNER JOIN members m ON m.id = la.member_id';

        $conditions = [];
        $params = [];

        if ($lockerId !== null) {
            $conditions[] = 'la.locker_id = :locker_id';
            $params['locker_id'] = $lockerId;
        }

        if ($memberId !== null) {
            $conditions[] = 'la.member_id = :member_id';
            $params['member_id'] = $memberId;
        }

        if ($statusFilter !== null && Validator::inWhitelist($statusFilter, ['active', 'released'])) {
            $conditions[] = 'la.status = :status';
            $params['status'] = $statusFilter;
        }

        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY la.assigned_at DESC, la.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Obtiene una asignación por su ID.
     *
     * @return array<string, mixed>|false
     */
    public function getById(int $id)
    {
        $sql = 'SELECT la.*,
                       l.code AS locker_code,
                       l.location AS locker_location,
                       m.name AS member_name
                FROM locker_assignments la
                INNER JOIN lockers l ON l.id = la.locker_id
                INNER JOIN members m ON m.id = la.member_id
                WHERE la.id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Obtiene la asignación activa actual de un casillero, si existe.
     *
     * @return array<string, mixed>|false
     */
    public function getActiveByLockerId(int $lockerId)
    {
        $sql = "SELECT la.*,
                       m.name AS member_name,
                       m.email AS member_email
                FROM locker_assignments la
                INNER JOIN members m ON m.id = la.member_id
                WHERE la.locker_id = :locker_id AND la.status = 'active'
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['locker_id' => $lockerId]);

        return $stmt->fetch();
    }

    /**
     * Asigna un casillero disponible a un miembro activo dentro de una transacción con FOR UPDATE.
     *
     * @throws DomainException Si el casillero no está disponible o el miembro no está activo.
     */
    public function assignLocker(
        int $lockerId,
        int $memberId,
        ?string $expectedEndDate = null,
        ?string $notes = null
    ): int {
        $this->db->beginTransaction();

        try {
            $lockerStmt = $this->db->prepare('SELECT id, code, status FROM lockers WHERE id = :id FOR UPDATE');
            $lockerStmt->execute(['id' => $lockerId]);
            $locker = $lockerStmt->fetch();

            if (!is_array($locker)) {
                throw new DomainException('El casillero seleccionado no existe.');
            }

            $lockerStatus = (string) $locker['status'];
            if ($lockerStatus === 'occupied') {
                throw new DomainException('El casillero ya se encuentra ocupado por otro miembro.');
            }
            if ($lockerStatus === 'maintenance') {
                throw new DomainException('El casillero está en mantenimiento y no puede asignarse.');
            }
            if ($lockerStatus !== 'available') {
                throw new DomainException('El casillero no está disponible para asignación.');
            }

            $memberStmt = $this->db->prepare('SELECT id, status FROM members WHERE id = :id');
            $memberStmt->execute(['id' => $memberId]);
            $member = $memberStmt->fetch();

            if (!is_array($member)) {
                throw new DomainException('El miembro seleccionado no existe.');
            }
            if ((string) $member['status'] !== 'active') {
                throw new DomainException('Solo los miembros con estado activo pueden recibir un casillero.');
            }

            $insertStmt = $this->db->prepare(
                "INSERT INTO locker_assignments (locker_id, member_id, expected_end_date, status, notes)
                 VALUES (:locker_id, :member_id, :expected_end_date, 'active', :notes)"
            );
            $insertStmt->execute([
                'locker_id' => $lockerId,
                'member_id' => $memberId,
                'expected_end_date' => ($expectedEndDate !== null && $expectedEndDate !== '')
                    ? $expectedEndDate
                    : null,
                'notes' => ($notes !== null && $notes !== '') ? $notes : null,
            ]);
            $assignmentId = (int) $this->db->lastInsertId();

            $updateStmt = $this->db->prepare(
                "UPDATE lockers
                 SET status = 'occupied', updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id"
            );
            $updateStmt->execute(['id' => $lockerId]);

            $this->db->commit();

            return $assignmentId;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($e->getCode() === '23505') {
                throw new DomainException('El casillero ya cuenta con una asignación activa.', 0, $e);
            }

            throw $e;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Libera una asignación activa registrando released_at y devolviendo el casillero a available.
     *
     * @throws DomainException Si la asignación no existe o ya fue liberada.
     */
    public function releaseLocker(int $assignmentId): bool
    {
        $this->db->beginTransaction();

        try {
            $assignStmt = $this->db->prepare(
                'SELECT id, locker_id, status FROM locker_assignments WHERE id = :id FOR UPDATE'
            );
            $assignStmt->execute(['id' => $assignmentId]);
            $assignment = $assignStmt->fetch();

            if (!is_array($assignment)) {
                throw new DomainException('La asignación de casillero no existe.');
            }
            if ((string) $assignment['status'] !== 'active') {
                throw new DomainException('Esta asignación de casillero ya fue liberada anteriormente.');
            }

            $lockerId = (int) $assignment['locker_id'];
            $lockerLock = $this->db->prepare('SELECT id FROM lockers WHERE id = :id FOR UPDATE');
            $lockerLock->execute(['id' => $lockerId]);

            $releaseStmt = $this->db->prepare(
                "UPDATE locker_assignments
                 SET status = 'released', released_at = CURRENT_TIMESTAMP
                 WHERE id = :id"
            );
            $releaseStmt->execute(['id' => $assignmentId]);

            $freeLockerStmt = $this->db->prepare(
                "UPDATE lockers
                 SET status = 'available', updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id"
            );
            $freeLockerStmt->execute(['id' => $lockerId]);

            $this->db->commit();

            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Etiqueta legible en español para el estado de una asignación.
     */
    public static function statusLabel(string $status): string
    {
        $labels = [
            'active' => 'Activa',
            'released' => 'Liberada',
        ];

        return $labels[$status] ?? 'Desconocido';
    }
}
