<?php

declare(strict_types=1);

/**
 * Controlador del Módulo 2 — Gestión de Casilleros (Catálogo + Asignaciones Transaccionales).
 */
class LockerController
{
    private Locker $lockerModel;
    private LockerAssignment $assignmentModel;
    private Member $memberModel;

    public function __construct(
        ?Locker $lockerModel = null,
        ?LockerAssignment $assignmentModel = null,
        ?Member $memberModel = null
    ) {
        $this->lockerModel = $lockerModel ?? new Locker();
        $this->assignmentModel = $assignmentModel ?? new LockerAssignment();
        $this->memberModel = $memberModel ?? new Member();
    }

    /**
     * Lista los casilleros con estado, ocupante actual y filtros por estado y zona.
     */
    public function index(): void
    {
        Auth::requirePermission('locker', 'index');

        $rawStatus = Validator::trimmedString($_GET['status'] ?? '');
        $statusFilter = Validator::inWhitelist($rawStatus, Locker::STATUSES) ? $rawStatus : null;

        $locations = $this->lockerModel->getLocations();
        $rawLocation = Validator::trimmedString($_GET['location'] ?? '');
        $locationFilter = ($rawLocation !== '' && in_array($rawLocation, $locations, true))
            ? $rawLocation
            : null;

        $lockers = $this->lockerModel->getAll($statusFilter, $locationFilter);

        require __DIR__ . '/../views/lockers/index.php';
    }

    /**
     * Muestra el formulario para registrar un nuevo casillero.
     */
    public function create(): void
    {
        Auth::requirePermission('locker', 'create');

        $errors = [];
        $formData = [
            'code' => '',
            'location' => '',
            'size' => 'medium',
            'status' => 'available',
            'notes' => '',
        ];

        require __DIR__ . '/../views/lockers/create.php';
    }

    /**
     * Registra un nuevo casillero en el inventario (POST + CSRF).
     */
    public function store(): void
    {
        Auth::requirePermission('locker', 'store');
        Security::requirePostAndCsrf();

        $rawInput = [
            'code' => strtoupper(Validator::trimmedString($_POST['code'] ?? '')),
            'location' => Validator::trimmedString($_POST['location'] ?? ''),
            'size' => Validator::trimmedString($_POST['size'] ?? 'medium'),
            'status' => Validator::trimmedString($_POST['status'] ?? 'available'),
            'notes' => Validator::trimmedString($_POST['notes'] ?? ''),
        ];

        [$errors, $sanitized] = $this->validateLocker($rawInput, null, null);

        if (empty($errors) && $sanitized !== null) {
            $this->lockerModel->create($sanitized);
            Security::setFlash('success', 'Casillero registrado exitosamente.');
            Security::redirect('/index.php?controller=locker&action=index');
        }

        $formData = $rawInput;
        require __DIR__ . '/../views/lockers/create.php';
    }

    /**
     * Muestra el formulario para editar un casillero existente.
     */
    public function edit(): void
    {
        Auth::requirePermission('locker', 'edit');

        $id = Validator::positiveInt($_GET['id'] ?? null);
        if ($id === null) {
            Security::setFlash('error', 'Identificador de casillero inválido.');
            Security::redirect('/index.php?controller=locker&action=index');
        }

        $locker = $this->lockerModel->getById($id);
        if (!is_array($locker)) {
            Security::setFlash('error', 'Casillero no encontrado.');
            Security::redirect('/index.php?controller=locker&action=index');
        }

        $errors = [];
        $isOccupied = ((string) $locker['status'] === 'occupied');
        $formData = [
            'id' => (int) $locker['id'],
            'code' => (string) $locker['code'],
            'location' => (string) $locker['location'],
            'size' => (string) $locker['size'],
            'status' => (string) $locker['status'],
            'notes' => (string) ($locker['notes'] ?? ''),
        ];

        require __DIR__ . '/../views/lockers/edit.php';
    }

    /**
     * Actualiza un casillero existente respetando reglas de ocupación y mantenimiento (POST + CSRF).
     */
    public function update(): void
    {
        Auth::requirePermission('locker', 'update');
        Security::requirePostAndCsrf();

        $id = Validator::positiveInt($_POST['id'] ?? null);
        if ($id === null) {
            Security::setFlash('error', 'Identificador de casillero inválido.');
            Security::redirect('/index.php?controller=locker&action=index');
        }

        $existing = $this->lockerModel->getById($id);
        if (!is_array($existing)) {
            Security::setFlash('error', 'Casillero no encontrado.');
            Security::redirect('/index.php?controller=locker&action=index');
        }

        $currentStatus = (string) $existing['status'];
        $isOccupied = ($currentStatus === 'occupied');
        $submittedStatus = Validator::trimmedString($_POST['status'] ?? $currentStatus);

        $rawInput = [
            'id' => $id,
            'code' => strtoupper(Validator::trimmedString($_POST['code'] ?? '')),
            'location' => Validator::trimmedString($_POST['location'] ?? ''),
            'size' => Validator::trimmedString($_POST['size'] ?? ''),
            'status' => $isOccupied ? 'occupied' : $submittedStatus,
            'notes' => Validator::trimmedString($_POST['notes'] ?? ''),
        ];

        [$errors, $sanitized] = $this->validateLocker($rawInput, $id, $currentStatus, $submittedStatus);

        if (empty($errors) && $sanitized !== null) {
            $this->lockerModel->update($id, $sanitized);
            Security::setFlash('success', 'Casillero actualizado correctamente.');
            Security::redirect('/index.php?controller=locker&action=index');
        }

        $formData = $rawInput;
        require __DIR__ . '/../views/lockers/edit.php';
    }

    /**
     * Alterna un casillero libre entre available y maintenance (POST + CSRF).
     */
    public function toggleMaintenance(): void
    {
        Auth::requirePermission('locker', 'toggleMaintenance');
        Security::requirePostAndCsrf();

        $id = Validator::positiveInt($_POST['id'] ?? null);
        if ($id === null) {
            Security::setFlash('error', 'Identificador de casillero inválido.');
            Security::redirect('/index.php?controller=locker&action=index');
        }

        $existing = $this->lockerModel->getById($id);
        if (!is_array($existing)) {
            Security::setFlash('error', 'Casillero no encontrado.');
            Security::redirect('/index.php?controller=locker&action=index');
        }

        $targetStatus = ((string) $existing['status'] === 'maintenance') ? 'available' : 'maintenance';

        try {
            $this->lockerModel->setMaintenanceStatus($id, $targetStatus);
            Security::setFlash(
                'success',
                $targetStatus === 'maintenance'
                    ? 'Casillero marcado en mantenimiento.'
                    : 'Casillero habilitado nuevamente como disponible.'
            );
        } catch (DomainException $e) {
            Security::setFlash('error', $e->getMessage());
        }

        Security::redirect('/index.php?controller=locker&action=index');
    }

    /**
     * Muestra el formulario para asignar un casillero disponible a un miembro activo.
     */
    public function assignForm(): void
    {
        Auth::requirePermission('locker', 'assignForm');

        $availableLockers = $this->lockerModel->getAvailable();
        $activeMembers = array_values(
            array_filter(
                $this->memberModel->getAll(),
                static fn (array $m): bool => ($m['status'] ?? '') === 'active'
            )
        );

        $errors = [];
        $formData = [
            'locker_id' => Validator::trimmedString($_GET['locker_id'] ?? ''),
            'member_id' => Validator::trimmedString($_GET['member_id'] ?? ''),
            'expected_end_date' => '',
            'notes' => '',
        ];

        require __DIR__ . '/../views/lockers/assign.php';
    }

    /**
     * Registra la asignación exclusiva de un casillero en transacción (POST + CSRF).
     */
    public function assignStore(): void
    {
        Auth::requirePermission('locker', 'assignStore');
        Security::requirePostAndCsrf();

        $rawInput = [
            'locker_id' => Validator::trimmedString($_POST['locker_id'] ?? ''),
            'member_id' => Validator::trimmedString($_POST['member_id'] ?? ''),
            'expected_end_date' => Validator::trimmedString($_POST['expected_end_date'] ?? ''),
            'notes' => Validator::trimmedString($_POST['notes'] ?? ''),
        ];

        [$errors, $sanitized] = $this->validateAssignment($rawInput);

        if (empty($errors) && $sanitized !== null) {
            try {
                $this->assignmentModel->assignLocker(
                    $sanitized['locker_id'],
                    $sanitized['member_id'],
                    $sanitized['expected_end_date'],
                    $sanitized['notes']
                );
                Security::setFlash('success', 'Casillero asignado exitosamente.');
                Security::redirect('/index.php?controller=locker&action=index');
            } catch (DomainException $e) {
                $errors['locker_id'] = $e->getMessage();
            }
        }

        $availableLockers = $this->lockerModel->getAvailable();
        $activeMembers = array_values(
            array_filter(
                $this->memberModel->getAll(),
                static fn (array $m): bool => ($m['status'] ?? '') === 'active'
            )
        );
        $formData = $rawInput;

        require __DIR__ . '/../views/lockers/assign.php';
    }

    /**
     * Libera una asignación activa y devuelve el casillero a estado available (POST + CSRF).
     */
    public function release(): void
    {
        Auth::requirePermission('locker', 'release');
        Security::requirePostAndCsrf();

        $assignmentId = Validator::positiveInt($_POST['assignment_id'] ?? null);
        if ($assignmentId === null) {
            Security::setFlash('error', 'Identificador de asignación inválido.');
            Security::redirect('/index.php?controller=locker&action=index');
        }

        try {
            $this->assignmentModel->releaseLocker($assignmentId);
            Security::setFlash('success', 'Casillero liberado correctamente y disponible para nueva asignación.');
        } catch (DomainException $e) {
            Security::setFlash('error', $e->getMessage());
        }

        Security::redirect('/index.php?controller=locker&action=index');
    }

    /**
     * Muestra el historial de asignaciones filtrable por casillero, miembro y estado.
     */
    public function history(): void
    {
        Auth::requirePermission('locker', 'history');

        $selectedLockerId = Validator::positiveInt($_GET['locker_id'] ?? null);
        $selectedMemberId = Validator::positiveInt($_GET['member_id'] ?? null);
        $rawStatus = Validator::trimmedString($_GET['status'] ?? '');
        $selectedStatus = Validator::inWhitelist($rawStatus, ['active', 'released']) ? $rawStatus : null;

        $lockers = $this->lockerModel->getAll();
        $members = $this->memberModel->getAll();
        $assignments = $this->assignmentModel->getAll($selectedLockerId, $selectedMemberId, $selectedStatus);

        require __DIR__ . '/../views/lockers/history.php';
    }

    /**
     * Valida en el servidor los campos del casillero.
     *
     * @param array<string, mixed> $data
     * @return array{0: array<string, string>, 1: ?array{
     *     code: string,
     *     location: string,
     *     size: string,
     *     status: string,
     *     notes: ?string
     * }}
     */
    private function validateLocker(
        array $data,
        ?int $excludeId,
        ?string $currentStatus,
        ?string $submittedStatus = null
    ): array {
        $errors = [];

        $code = (string) ($data['code'] ?? '');
        if (!Validator::lengthBetween($code, 2, 20) || preg_match('/^[A-Z0-9-]+$/', $code) !== 1) {
            $errors['code'] = 'El código es obligatorio (2 a 20 caracteres alfanuméricos o guion, ej. L-006).';
        } elseif ($this->lockerModel->codeExists($code, $excludeId)) {
            $errors['code'] = 'Ya existe un casillero registrado con ese código.';
        }

        $location = (string) ($data['location'] ?? '');
        if (!Validator::lengthBetween($location, 2, 100)) {
            $errors['location'] = 'La ubicación o zona es obligatoria (2 a 100 caracteres).';
        }

        $size = (string) ($data['size'] ?? '');
        if (!Validator::inWhitelist($size, Locker::SIZES)) {
            $errors['size'] = 'El tamaño seleccionado no es válido.';
        }

        $status = (string) ($data['status'] ?? '');
        if ($currentStatus === 'occupied') {
            if ($submittedStatus !== null && $submittedStatus !== 'occupied') {
                $errors['status'] = 'No se puede cambiar el estado de un casillero ocupado; debes liberarlo primero.';
            }
            $status = 'occupied';
        } else {
            if ($status === 'occupied') {
                $errors['status'] = 'Un casillero solo puede marcarse como ocupado mediante una asignación formal.';
            } elseif (!Validator::inWhitelist($status, ['available', 'maintenance'])) {
                $errors['status'] = 'El estado seleccionado no es válido.';
            }
        }

        $notes = (string) ($data['notes'] ?? '');
        if (strlen($notes) > 1000) {
            $errors['notes'] = 'Las observaciones no pueden superar los 1000 caracteres.';
        }

        if (!empty($errors)) {
            return [$errors, null];
        }

        return [
            [],
            [
                'code' => $code,
                'location' => $location,
                'size' => $size,
                'status' => $status,
                'notes' => $notes,
            ],
        ];
    }

    /**
     * Valida en el servidor los campos de una nueva asignación de casillero.
     *
     * @param array<string, mixed> $data
     * @return array{0: array<string, string>, 1: ?array{
     *     locker_id: int,
     *     member_id: int,
     *     expected_end_date: ?string,
     *     notes: ?string
     * }}
     */
    private function validateAssignment(array $data): array
    {
        $errors = [];

        $lockerId = Validator::positiveInt($data['locker_id'] ?? null);
        if ($lockerId === null) {
            $errors['locker_id'] = 'Debe seleccionar un casillero disponible.';
        }

        $memberId = Validator::positiveInt($data['member_id'] ?? null);
        if ($memberId === null) {
            $errors['member_id'] = 'Debe seleccionar un miembro activo.';
        }

        $expectedEndDate = (string) ($data['expected_end_date'] ?? '');
        if ($expectedEndDate !== '') {
            if (!Validator::isValidDate($expectedEndDate)) {
                $errors['expected_end_date'] = 'La fecha estimada de liberación debe tener formato YYYY-MM-DD.';
            } elseif ($expectedEndDate < date('Y-m-d')) {
                $errors['expected_end_date'] = 'La fecha estimada de liberación no puede ser anterior a hoy.';
            }
        }

        $notes = (string) ($data['notes'] ?? '');
        if (strlen($notes) > 1000) {
            $errors['notes'] = 'Las notas no pueden superar los 1000 caracteres.';
        }

        if (!empty($errors) || $lockerId === null || $memberId === null) {
            return [$errors, null];
        }

        return [
            [],
            [
                'locker_id' => $lockerId,
                'member_id' => $memberId,
                'expected_end_date' => $expectedEndDate !== '' ? $expectedEndDate : null,
                'notes' => $notes,
            ],
        ];
    }
}
